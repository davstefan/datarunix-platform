<?php

namespace App\Models\Admin;

use App\Libraries\BillingPlan;
use App\Libraries\Dict;
use App\Libraries\EfacturaClient;
use App\Libraries\EfacturaXml;

/**
 * BackupBot billing, stage 1 (bank transfer only):
 *
 *   createProforma()  admin, for a license: renewal (any plan) or upgrade during the year -> orders_head status 3,
 *                     proforma number DRXP..., PDF + e-mail to the customer
 *   markPaid()        admin, after the money arrived -> status 4, then runEffects()
 *   runEffects()      license changed (once), invoice DRX... (once), invoice e-mail (once) -> status 10.
 *                     Each step is idempotent and recorded; a failed step is retried by the cron (Cron::billing).
 *   e-Factura         Cron::billing uploads new invoices and checks the answer (at most Config\Efactura::$maxAttempts).
 *
 * Numbers (proforma and invoice) are taken under a MySQL named lock, in the same transaction as the document, with a
 * conditional UPDATE of the counter (ported from ScoalaRutiera): two payments at once never get the same number.
 * Unique indexes (serie+no, one invoice per order) are the last line of defence.
 */
class Billing_model extends \CodeIgniter\Model
{
    public const STATUS_WAITING = 3;
    public const STATUS_PAID = 4;
    public const STATUS_DONE = 10;
    public const STATUS_CANCELLED = 20;
    public const PURPOSES = ['renew', 'upgrade'];
    public const MAX_EFFECT_ATTEMPTS = 10;

    protected $DBGroup = 'default';
    /** PDF files of proformas and invoices (outside public/) */
    public const DOCUMENTS_DIR = WRITEPATH . 'billing/';

    /** A billing setting (Config\Custom, group 'billing') */
    public static function setting(string $key, $default = null)
    {
        helper('general');
        $v = get_setting('billing_' . $key);
        return $v === '' || $v === null ? $default : $v;
    }

    private function currency(): string
    {
        return (string)(get_setting('app_currency_feed') ?: 'RON');
    }

    /** Where a copy of every proforma and invoice goes: the site's office address (email_ro -> to_email) */
    private function officeEmail(): string
    {
        $mail = get_setting('email_ro');
        return is_array($mail) ? (string)($mail['to_email'] ?? '') : '';
    }

    // ================================================================ reading

    /** A BackupBot license with its customer, plan and active billing address; null if missing or deleted */
    public function license(int $licenseId): ?array
    {
        $row = $this->db->table('customers_has_applications cha')
            ->select('cha.*, c.name AS customer_name, c.email AS customer_email, c.language AS customer_language,
                      ai.name AS application_name')
            ->join('customers c', 'c.customer_id = cha.customer_id')
            ->join('applications_info ai', "ai.application_id = cha.application_id AND ai.language = 'ro'", 'left')
            ->where('cha.customer_has_application_id', $licenseId)
            ->where('cha.record_status_code <>', 'delete')
            ->where('c.record_status_code <>', 'delete')
            ->get()->getRowArray();
        if (!$row) {
            return null;
        }
        $row['billing'] = $this->billingAddress((int)$row['customer_id']);
        return $row;
    }

    /** The customer's company billing address (the most recent active one), with county and city names */
    public function billingAddress(int $customerId): ?array
    {
        $row = $this->db->table('customers_billing_addresses b')
            ->select('b.*, d.name AS district_name, ct.name AS city_name')
            ->join('addresses_districts d', 'd.district_id = b.billing_district_id', 'left')
            ->join('addresses_cities ct', 'ct.city_id = b.billing_city_id', 'left')
            ->where('b.customer_id', $customerId)
            ->where('b.billing_active', 1)
            ->groupStart()->where('b.record_status_code <>', 'delete')->orWhere('b.record_status_code IS NULL', null, false)->groupEnd()
            ->orderBy("b.billing_type = 'legal'", 'DESC', false)
            ->orderBy('b.billing_id', 'DESC')
            ->get(1)->getRowArray();
        return $row ?: null;
    }

    /** What is missing on a billing address before documents can be issued (empty = complete) */
    public function billingProblems(?array $b): array
    {
        if (!$b) {
            return [Dict::t('a-billing-field-address-record')];
        }
        $missing = [];
        if (($b['billing_type'] ?? '') === 'legal') {
            if (trim((string)$b['billing_company']) === '') $missing[] = Dict::t('a-billing-field-company');
            if (trim((string)$b['billing_tax_code']) === '') $missing[] = Dict::t('a-billing-field-cui');
        } elseif (trim((string)$b['billing_name']) === '') {
            $missing[] = Dict::t('a-billing-field-name');
        }
        if (trim((string)$b['billing_address']) === '') $missing[] = Dict::t('a-billing-field-street');
        if (trim((string)($b['district_name'] ?? '')) === '' || EfacturaXml::countyCode((string)$b['district_name']) === '') $missing[] = Dict::t('a-billing-field-county');
        if (trim((string)($b['city_name'] ?? '')) === '') $missing[] = Dict::t('a-billing-field-city');
        return $missing;
    }

    /** Plans of an application: [product_id => ['name', 'monthly']] (net monthly price, RON) */
    public function plans(int $applicationId): array
    {
        $out = [];
        foreach (
            $this->db->table('products p')
                ->select('p.product_id, pi.name, pi.price')
                ->join('products_info pi', "pi.product_id = p.product_id AND pi.language = 'ro'")
                ->where('p.application_id', $applicationId)
                ->where('p.active', 1)
                ->groupStart()->where('p.record_status_code <>', 'delete')->orWhere('p.record_status_code IS NULL', null, false)->groupEnd()
                ->orderBy('pi.price', 'ASC')
                ->get()->getResultArray() as $p
        ) {
            if ((float)$p['price'] > 0) {
                $out[(int)$p['product_id']] = ['name' => (string)$p['name'], 'monthly' => (float)$p['price']];
            }
        }
        return $out;
    }

    public function vatRate(): float
    {
        $n = $this->db->table('invoices_nomenclator')->get(1)->getRowArray();
        return BillingPlan::vatPercent($n['invoice_tva'] ?? 0);
    }

    public function order(int $orderId): ?array
    {
        $o = $this->db->table('orders_head')->where('order_head_id', $orderId)
            ->where('order_purpose IS NOT NULL', null, false)->get()->getRowArray();
        return $o ?: null;
    }

    public function orderRows(int $orderId): array
    {
        return $this->db->table('orders_rows')->where('order_head_id', $orderId)
            ->groupStart()->where('record_status_code <>', 'delete')->orWhere('record_status_code IS NULL', null, false)->groupEnd()
            ->orderBy('order_row_id')->get()->getResultArray();
    }

    public function invoiceForOrder(int $orderId): ?array
    {
        $i = $this->db->table('invoices_head')->where('order_head_id', $orderId)->get()->getRowArray();
        return $i ?: null;
    }

    public function invoiceRows(int $invoiceId): array
    {
        return $this->db->table('invoices_rows')->where('invoice_head_id', $invoiceId)->orderBy('invoice_row_id')->get()->getResultArray();
    }

    // ================================================================ proforma

    /**
     * What an order would be, without saving: for the admin form preview and for createProforma().
     * ['error' => '...'] or ['net', 'vat', 'gross', 'vat_rate', 'line', 'plan', 'from_plan', 'license']
     */
    public function quote(int $licenseId, string $purpose, int $productId, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        if (!in_array($purpose, self::PURPOSES, true)) {
            return ['error' => Dict::t('a-billing-err-unknown-purpose')];
        }
        $lic = $this->license($licenseId);
        if (!$lic) {
            return ['error' => Dict::t('a-billing-err-license-missing')];
        }
        if ((int)$lic['unlimited'] === 1) {
            return ['error' => Dict::t('a-billing-err-unlimited')];
        }
        $plans = $this->plans((int)$lic['application_id']);
        if (!isset($plans[$productId])) {
            return ['error' => Dict::t('a-billing-err-plan-missing')];
        }
        $plan = $plans[$productId];
        $from = $plans[(int)$lic['product_id']] ?? null;
        $isTrial = ($lic['license_type'] ?? '') === 'trial';
        $endText = $lic['enddate'] ? date('d.m.Y', strtotime($lic['enddate'])) : '';

        if ($purpose === 'renew') {
            $net = BillingPlan::annualNet($plan['monthly']);
            $line = Dict::doc('a-billing-line-renew', ['plan' => $plan['name'], 'license' => $lic['username']]);
        } else {
            if ($isTrial || !$from) {
                return ['error' => Dict::t('a-billing-err-upgrade-trial')];
            }
            if (!$lic['enddate'] || BillingPlan::daysLeft($lic['enddate'], $today) <= 0) {
                return ['error' => Dict::t('a-billing-err-upgrade-expired')];
            }
            if ($plan['monthly'] <= $from['monthly']) {
                return ['error' => Dict::t('a-billing-err-upgrade-smaller')];
            }
            $net = BillingPlan::upgradeNet($from['monthly'], $plan['monthly'], $lic['enddate'], $today);
            $line = Dict::doc('a-billing-line-upgrade', [
                'from' => $from['name'],
                'to' => $plan['name'],
                'days' => BillingPlan::daysLeft($lic['enddate'], $today),
                'end' => $endText,
                'license' => $lic['username']
            ]);
        }
        if ($net <= 0) {
            return ['error' => Dict::t('a-billing-err-zero')];
        }
        $vatRate = $this->vatRate();
        return BillingPlan::amounts($net, $vatRate) + [
            'vat_rate' => $vatRate,
            'line' => $line,
            'plan' => $plan,
            'from_plan' => $from,
            'license' => $lic,
        ];
    }

    /** ['error' => 0, 'order_head_id', 'number'] or ['error' => 1, 'error_message'] */
    public function createProforma(int $licenseId, string $purpose, int $productId, ?int $adminUserId, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $q = $this->quote($licenseId, $purpose, $productId, $today);
        if (isset($q['error'])) {
            return ['error' => 1, 'error_message' => $q['error']];
        }
        $lic = $q['license'];
        $problems = $this->billingProblems($lic['billing']);
        if ($problems) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-billing-incomplete', ['missing' => implode(', ', $problems)])];
        }
        $pending = $this->db->table('orders_head')->where('customer_has_application_id', $licenseId)
            ->where('status_id', self::STATUS_WAITING)->countAllResults();
        if ($pending > 0) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-pending-exists')];
        }

        return $this->withLock('dr:billing:proforma', function () use ($q, $lic, $purpose, $productId, $adminUserId, $today) {
            $n = $this->db->table('invoices_nomenclator')->get(1)->getRowArray();
            $serie = trim((string)($n['proforma_serie'] ?? ''));
            $no = (string)($n['proforma_crt_no'] ?? '');
            if ($serie === '' || !ctype_digit($no) || (int)$no < 1) {
                return ['error' => 1, 'error_message' => Dict::t('a-billing-err-proforma-numbering')];
            }
            $now = date('Y-m-d H:i:s');
            $this->db->transBegin();
            try {
                $this->db->table('orders_head')->insert([
                    'language' => $lic['customer_language'] === 'en' ? 'en' : 'ro',
                    'customer_id' => $lic['customer_id'],
                    'status_id' => self::STATUS_WAITING,
                    'payment_method_id' => 2, // bank transfer
                    'billing_address_id' => $lic['billing']['billing_id'],
                    'order_products_total' => $q['net'],
                    'order_shipping_cost' => 0,
                    'order_discount' => 0,
                    'order_total' => $q['gross'],
                    'order_head_total_without_vat' => $q['net'],
                    'order_head_total_vat' => $q['vat'],
                    'order_head_total_with_vat' => $q['gross'],
                    'order_head_c_vat' => $q['vat_rate'],
                    'order_currency' => $this->currency(),
                    'order_date' => $now,
                    'order_head_code' => $this->newCode(),
                    'order_purpose' => $purpose,
                    'customer_has_application_id' => $lic['customer_has_application_id'],
                    'product_id' => $productId,
                    'from_product_id' => $lic['product_id'],
                    'license_enddate_at_order' => $lic['enddate'],
                    'proforma_serie' => $serie,
                    'proforma_no' => $no,
                    'proforma_date' => $now,
                    'proforma_due_date' => BillingPlan::date($today)->modify('+' . (int)self::setting('proforma_valid_days', 15) . ' days')->format('Y-m-d'),
                    'record_status_code' => 'insert',
                    'record_insert_user_id' => $adminUserId,
                    'record_insert_date' => $now,
                ]);
                $orderId = (int)$this->db->insertID();
                if ($orderId <= 0) {
                    throw new \RuntimeException(Dict::t('a-billing-err-save-failed'));
                }
                $this->db->table('orders_rows')->insert([
                    'order_head_id' => $orderId,
                    'order_row_type' => 'universal',
                    'product_id' => $productId,
                    'order_row_name' => $q['line'],
                    'order_row_quantity' => 1,
                    'order_row_unit_price' => $q['net'],
                    'order_row_total_without_vat' => $q['net'],
                    'order_row_total_vat' => $q['vat'],
                    'order_row_total_with_vat' => $q['gross'],
                    'order_row_c_vat' => $q['vat_rate'],
                    'record_status_code' => 'insert',
                    'record_insert_user_id' => $adminUserId,
                    'record_insert_date' => $now,
                ]);
                $this->bumpCounter('proforma_serie', $serie, 'proforma_crt_no', $no);
                if ($this->db->transStatus() === false || !$this->db->transCommit()) {
                    throw new \RuntimeException(Dict::t('a-billing-err-save-failed'));
                }
            } catch (\Throwable $e) {
                $this->db->transRollback();
                log_message('error', '[Billing] proforma: ' . $e->getMessage());
                return ['error' => 1, 'error_message' => Dict::t('a-billing-err-proforma-save')];
            }
            return ['error' => 0, 'order_head_id' => $orderId, 'number' => $serie . $no];
        });
    }

    public function cancel(int $orderId, int $adminUserId): array
    {
        $this->db->table('orders_head')
            ->where('order_head_id', $orderId)->where('status_id', self::STATUS_WAITING)
            ->update([
                'status_id' => self::STATUS_CANCELLED,
                'proforma_cancel_reason' => 'admin',
                'record_status_code' => 'update',
                'record_update_user_id' => $adminUserId,
                'record_update_date' => date('Y-m-d H:i:s')
            ]);
        return $this->db->affectedRows() === 1
            ? ['error' => 0]
            : ['error' => 1, 'error_message' => Dict::t('a-billing-err-cancel-only-waiting')];
    }

    // ================================================================ customer order page (Frontend\BackupBotOrder)

    /** The proforma of a license still waiting for its payment, or null */
    public function pendingProforma(int $licenseId): ?array
    {
        $o = $this->db->table('orders_head')->where('customer_has_application_id', $licenseId)
            ->where('status_id', self::STATUS_WAITING)->where('order_purpose IS NOT NULL', null, false)
            ->orderBy('order_head_id', 'DESC')->get(1)->getRowArray();
        return $o ?: null;
    }

    /**
     * What the customer may order himself: ['renew' => plans, 'upgrade' => plans] (product_id => plan).
     * Renewal of a running paid license: the same plan or a bigger one (a smaller plan: ask us). Trial / expired:
     * any plan. Upgrade: a bigger plan, only on a running paid license.
     */
    public function customerOptions(array $lic, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $out = ['renew' => [], 'upgrade' => []];
        if ((int)$lic['unlimited'] === 1) {
            return $out;
        }
        $plans = $this->plans((int)$lic['application_id']);
        $isTrial = ($lic['license_type'] ?? '') === 'trial';
        $running = !$isTrial && $lic['enddate'] && BillingPlan::daysLeft($lic['enddate'], $today) > 0;
        $from = $plans[(int)$lic['product_id']] ?? null;
        foreach ($plans as $id => $p) {
            if (!$running || !$from || $p['monthly'] >= $from['monthly']) {
                $out['renew'][$id] = $p;
            }
            if ($running && $from && $p['monthly'] > $from['monthly']) {
                $out['upgrade'][$id] = $p;
            }
        }
        return $out;
    }

    /** Romanian counties: [district_id => name] */
    public function districts(): array
    {
        $out = [];
        foreach (
            $this->db->table('addresses_districts')->select('district_id, name')->where('language', 'ro')
                ->groupStart()->where('record_status_code <>', 'delete')->orWhere('record_status_code IS NULL', null, false)->groupEnd()
                ->orderBy('name')->get()->getResultArray() as $d
        ) {
            $out[(int)$d['district_id']] = (string)$d['name'];
        }
        return $out;
    }

    /** Cities of a county: [city_id => name] */
    public function cities(int $districtId): array
    {
        $out = [];
        if ($districtId <= 0) {
            return $out;
        }
        foreach (
            $this->db->table('addresses_cities')->select('city_id, name')->where('district_id', $districtId)
                ->groupStart()->where('record_status_code <>', 'delete')->orWhere('record_status_code IS NULL', null, false)->groupEnd()
                ->orderBy('name')->get()->getResultArray() as $c
        ) {
            $out[(int)$c['city_id']] = (string)$c['name'];
        }
        return $out;
    }

    /** ANAF's county / city (TaxLookup::anafDetails) as our district_id / city_id; 0 when there is no sure match */
    public function matchAddress(array $details): array
    {
        $districtId = 0;
        $county = ($details['county_code'] ?? '') !== '' ? (string)$details['county_code'] : (string)($details['county'] ?? '');
        $code = $county !== '' ? EfacturaXml::countyCode($county) : '';
        if ($code !== '') {
            foreach ($this->districts() as $id => $name) {
                if (EfacturaXml::countyCode($name) === $code) {
                    $districtId = $id;
                    break;
                }
            }
        }
        $cityId = 0;
        if ($districtId && ($details['city'] ?? '') !== '') {
            $want = self::placeKey((string)$details['city']);
            foreach ($this->cities($districtId) as $id => $name) {
                if (self::placeKey($name) === $want) {
                    $cityId = $id;
                    break;
                }
            }
        }
        return ['district_id' => $districtId, 'city_id' => $cityId];
    }

    /** "Mun. Suceava" / "SUCEAVA" / "Oraş Gura Humorului" -> "SUCEAVA" / "GURA HUMORULUI" (no diacritics, no prefix) */
    public static function placeKey(string $name): string
    {
        $t = strtoupper(strtr($name, [
            'Ă' => 'A',
            'Â' => 'A',
            'Î' => 'I',
            'Ș' => 'S',
            'Ş' => 'S',
            'Ț' => 'T',
            'Ţ' => 'T',
            'ă' => 'A',
            'â' => 'A',
            'î' => 'I',
            'ș' => 'S',
            'ş' => 'S',
            'ț' => 'T',
            'ţ' => 'T'
        ]));
        $t = preg_replace('/^(MUNICIPIUL|MUN\.|ORASUL|ORAS|OR\.|COMUNA|COM\.|SATUL|SAT)\s*/', '', trim($t));
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', $t));
    }

    /**
     * The customer completes / corrects the billing address of his license (only a Romanian company: the CUI never
     * changes here). The company name and the trade register number come from ANAF when it answers ($anaf =
     * TaxLookup result), never from the browser. Returns [] or ['error' => message].
     */
    public function saveCustomerBilling(array $lic, array $in, ?array $anaf): array
    {
        $b = $lic['billing'];
        if (!$b || ($b['billing_type'] ?? '') !== 'legal' || !self::isRomanianCui((string)$b['billing_tax_code'])) {
            return ['error' => Dict::t('f-bborder-err-not-ro')];
        }
        $clean = static fn($v, int $max) => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$v))), 0, $max);
        $districtId = (int)($in['district_id'] ?? 0);
        $cityId = (int)($in['city_id'] ?? 0);
        $street = $clean($in['street'] ?? '', 255);
        $postal = preg_replace('/\D/', '', (string)($in['postal'] ?? ''));
        $reg = $clean($in['reg'] ?? '', 50);
        if (!isset($this->districts()[$districtId]) || !isset($this->cities($districtId)[$cityId]) || $street === '') {
            return ['error' => Dict::t('f-bborder-err-address')];
        }
        if ($postal !== '' && strlen($postal) !== 6) {
            return ['error' => Dict::t('f-bborder-err-postal')];
        }
        $data = [
            'billing_address' => $street,
            'billing_district_id' => $districtId,
            'billing_city_id' => $cityId,
            'billing_postal_code' => $postal !== '' ? $postal : null,
            'billing_trade_register' => $reg !== '' ? $reg : ($b['billing_trade_register'] ?? null),
            'record_status_code' => 'update',
            'record_update_date' => date('Y-m-d H:i:s'),
        ];
        if ($anaf && ($anaf['status'] ?? '') === 'found') {
            $data['billing_company'] = mb_substr((string)$anaf['name'], 0, 100);
            if (!empty($anaf['details']['reg'])) {
                $data['billing_trade_register'] = $anaf['details']['reg'];
            }
        }
        $this->db->table('customers_billing_addresses')->where('billing_id', (int)$b['billing_id'])
            ->where('customer_id', (int)$lic['customer_id'])->update($data);
        return [];
    }

    /** "12345678" or "RO12345678" (a Romanian CUI, with or without the VAT prefix) */
    public static function isRomanianCui(string $taxCode): bool
    {
        return (bool)preg_match('/^(RO)?\d{2,10}$/i', preg_replace('/\s+/', '', $taxCode));
    }

    /** The customer gives up his unpaid proforma (to choose another plan) */
    public function customerCancel(int $orderId, int $licenseId): bool
    {
        $this->db->table('orders_head')
            ->where('order_head_id', $orderId)->where('customer_has_application_id', $licenseId)
            ->where('status_id', self::STATUS_WAITING)
            ->update([
                'status_id' => self::STATUS_CANCELLED,
                'proforma_cancel_reason' => 'customer',
                'record_status_code' => 'update',
                'record_update_date' => date('Y-m-d H:i:s')
            ]);
        return $this->db->affectedRows() === 1;
    }

    /**
     * Cron: one reminder for an unpaid proforma (Config\Billing::$proformaReminderDays before its due date), then it is
     * cancelled Config\Billing::$proformaCancelAfterDays after the due date.
     */
    public function proformaHousekeeping(?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $stats = ['reminded' => 0, 'cancelled' => 0, 'errors' => 0];
        $remindOn = BillingPlan::date($today)->modify('+' . (int)self::setting('proforma_reminder_days', 3) . ' days')->format('Y-m-d');
        foreach (
            $this->db->table('orders_head')->where('status_id', self::STATUS_WAITING)
                ->where('order_purpose IS NOT NULL', null, false)->where('proforma_reminded_at IS NULL', null, false)
                ->where('proforma_due_date <=', $remindOn)->where('proforma_due_date >=', $today)
                ->get(50)->getResultArray() as $o
        ) {
            // marked first: a mail problem never turns into a reminder every hour
            $this->db->table('orders_head')->where('order_head_id', (int)$o['order_head_id'])
                ->where('proforma_reminded_at IS NULL', null, false)->update(['proforma_reminded_at' => date('Y-m-d H:i:s')]);
            if ($this->db->affectedRows() !== 1) {
                continue;
            }
            try {
                $ok = $this->mailDocument('proforma', $o, 'email_backupbot_proforma_reminder', false);
            } catch (\Throwable $e) {
                log_message('error', '[Billing] proforma reminder #' . $o['order_head_id'] . ': ' . $e->getMessage());
                $ok = false;
            }
            $stats[$ok ? 'reminded' : 'errors']++;
        }
        $cancelBefore = BillingPlan::date($today)->modify('-' . (int)self::setting('proforma_cancel_after_days', 5) . ' days')->format('Y-m-d');
        $this->db->table('orders_head')->where('status_id', self::STATUS_WAITING)
            ->where('order_purpose IS NOT NULL', null, false)->where('proforma_due_date <', $cancelBefore)
            ->update([
                'status_id' => self::STATUS_CANCELLED,
                'proforma_cancel_reason' => 'expired',
                'record_status_code' => 'update',
                'record_update_date' => date('Y-m-d H:i:s')
            ]);
        $stats['cancelled'] = $this->db->affectedRows();
        return $stats;
    }

    // ================================================================ payment

    /** The money arrived: status 4, then the license, the invoice and the e-mail (runEffects) */
    public function markPaid(int $orderId, string $paidOn, float $amount, string $reference, int $adminUserId): array
    {
        try {
            $paid = BillingPlan::date($paidOn);
        } catch (\InvalidArgumentException $e) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-paid-date-invalid')];
        }
        if ($paid > BillingPlan::date(date('Y-m-d'))) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-paid-date-future')];
        }
        $order = $this->order($orderId);
        if (!$order || (int)$order['status_id'] !== self::STATUS_WAITING) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-paid-only-waiting')];
        }
        if ($paid < BillingPlan::date(substr((string)$order['proforma_date'], 0, 10))) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-paid-before-proforma')];
        }
        if (round($amount, 2) !== round((float)$order['order_head_total_with_vat'], 2)) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-amount-differs', [
                'paid' => number_format($amount, 2, ',', '.'),
                'total' => number_format((float)$order['order_head_total_with_vat'], 2, ',', '.')
            ])];
        }
        $this->db->table('orders_head')
            ->where('order_head_id', $orderId)->where('status_id', self::STATUS_WAITING)
            ->update([
                'status_id' => self::STATUS_PAID,
                'paid_at' => $paid->format('Y-m-d'),
                'paid_amount' => round($amount, 2),
                'paid_reference' => mb_substr(trim($reference), 0, 100),
                'paid_by_user_id' => $adminUserId,
                'record_status_code' => 'update',
                'record_update_user_id' => $adminUserId,
                'record_update_date' => date('Y-m-d H:i:s'),
            ]);
        if ($this->db->affectedRows() !== 1) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-changed')];
        }
        return $this->runEffects($orderId);
    }

    /**
     * Everything a paid order causes, each step once: license, invoice, invoice e-mail. Safe to call again (cron):
     * a step already done is skipped. ['error' => 0, 'invoice_head_id'] or ['error' => 1, 'error_message'].
     */
    public function runEffects(int $orderId): array
    {
        $order = $this->order($orderId);
        if (!$order || !in_array((int)$order['status_id'], [self::STATUS_PAID, self::STATUS_DONE], true)) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-not-paid')];
        }
        try {
            if (empty($order['license_applied_at'])) {
                $this->applyLicense($orderId);
            }
            $invoiceId = $this->ensureInvoice($orderId);
            $order = $this->order($orderId);
            if (empty($order['invoice_mailed_at'])) {
                if (!$this->mailDocument('invoice', $order)) {
                    throw new \RuntimeException(Dict::t('a-billing-err-mail'));
                }
                $this->db->table('orders_head')->where('order_head_id', $orderId)->update(['invoice_mailed_at' => date('Y-m-d H:i:s')]);
            }
            $this->db->table('orders_head')->where('order_head_id', $orderId)
                ->update(['status_id' => self::STATUS_DONE, 'effects_error' => null]);
            return ['error' => 0, 'invoice_head_id' => $invoiceId];
        } catch (\Throwable $e) {
            $this->db->query(
                'UPDATE orders_head SET effects_attempts = LEAST(effects_attempts + 1, 255), effects_error = ? WHERE order_head_id = ?',
                [mb_substr($e->getMessage(), 0, 255), $orderId]
            );
            log_message('error', '[Billing] order ' . $orderId . ': ' . $e->getMessage());
            return ['error' => 1, 'error_message' => $e->getMessage()];
        }
    }

    /** Paid orders whose effects are not finished (the cron retries them) */
    public function runPendingEffects(int $limit = 20): array
    {
        $stats = ['done' => 0, 'errors' => 0];
        $ids = $this->db->table('orders_head')->select('order_head_id')
            ->where('status_id', self::STATUS_PAID)->where('order_purpose IS NOT NULL', null, false)
            ->where('effects_attempts <', self::MAX_EFFECT_ATTEMPTS)
            ->orderBy('order_head_id')->get($limit)->getResultArray();
        foreach ($ids as $r) {
            $stats[$this->runEffects((int)$r['order_head_id'])['error'] ? 'errors' : 'done']++;
        }
        return $stats;
    }

    /** The license gets the period / plan it was paid for: once (license_applied_at), under row locks */
    private function applyLicense(int $orderId): void
    {
        $this->db->transBegin();
        try {
            $order = $this->db->query('SELECT * FROM orders_head WHERE order_head_id = ? FOR UPDATE', [$orderId])->getRowArray();
            if (!empty($order['license_applied_at'])) {
                $this->db->transCommit();
                return;
            }
            $lic = $this->db->query(
                'SELECT * FROM customers_has_applications WHERE customer_has_application_id = ? FOR UPDATE',
                [(int)$order['customer_has_application_id']]
            )->getRowArray();
            if (!$lic) {
                throw new \RuntimeException(Dict::t('a-billing-err-license-gone'));
            }
            $now = date('Y-m-d H:i:s');
            $update = ['product_id' => (int)$order['product_id'], 'record_status_code' => 'update', 'record_update_date' => $now];
            if ($order['order_purpose'] === 'renew') {
                $isTrial = ($lic['license_type'] ?? '') === 'trial';
                [$start, $end] = BillingPlan::renewalPeriod($lic['enddate'], (string)$order['paid_at'], $isTrial);
                $update['enddate'] = $end;
                $update['active'] = 1;
                if ($isTrial || !$lic['enddate'] || $lic['enddate'] < $order['paid_at']) {
                    $update['startdate'] = $start;
                }
                if ($isTrial) {
                    // a paying customer: the plan's quota from now on, not the trial's
                    $update['license_type'] = 'standard';
                    $update['custom_quota_gb'] = null;
                }
            } else {
                $start = (string)$order['paid_at'];
                $end = (string)$lic['enddate'];
            }
            $this->db->table('customers_has_applications')
                ->where('customer_has_application_id', (int)$lic['customer_has_application_id'])->update($update);
            $this->db->table('orders_head')->where('order_head_id', $orderId)
                ->update(['period_start' => $start, 'period_end' => $end, 'license_applied_at' => $now]);
            if ($this->db->transStatus() === false || !$this->db->transCommit()) {
                throw new \RuntimeException(Dict::t('a-billing-err-license-update'));
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // ================================================================ invoice

    /** The invoice of a paid order: created once, numbered under the lock; returns its id */
    public function ensureInvoice(int $orderId): int
    {
        $existing = $this->invoiceForOrder($orderId);
        if ($existing) {
            return (int)$existing['invoice_head_id'];
        }
        $r = $this->withLock('dr:billing:invoice', function () use ($orderId) {
            $existing = $this->invoiceForOrder($orderId);
            if ($existing) {
                return (int)$existing['invoice_head_id'];
            }
            $order = $this->order($orderId);
            if (!$order || empty($order['license_applied_at'])) {
                throw new \RuntimeException(Dict::t('a-billing-err-invoice-after-license'));
            }
            $b = $this->db->table('customers_billing_addresses b')
                ->select('b.*, d.name AS district_name, ct.name AS city_name')
                ->join('addresses_districts d', 'd.district_id = b.billing_district_id', 'left')
                ->join('addresses_cities ct', 'ct.city_id = b.billing_city_id', 'left')
                ->where('b.billing_id', (int)$order['billing_address_id'])->get()->getRowArray();
            if ($problems = $this->billingProblems($b ?: null)) {
                throw new \RuntimeException(Dict::t('a-billing-err-billing-data', ['missing' => implode(', ', $problems)]));
            }
            $company = $this->company();
            $n = $this->db->table('invoices_nomenclator')->get(1)->getRowArray();
            $serie = trim((string)($n['invoice_serie'] ?? ''));
            $no = (string)($n['invoice_crt_no'] ?? '');
            if ($serie === '' || !ctype_digit($no) || (int)$no < 1) {
                throw new \RuntimeException(Dict::t('a-billing-err-invoice-numbering'));
            }
            // VAT of the invoice date (the proforma's rate if it was the same; a change in between is logged)
            $vatRate = BillingPlan::vatPercent($n['invoice_tva'] ?? 0);
            if ($vatRate !== BillingPlan::vatPercent($order['order_head_c_vat'])) {
                log_message('warning', "[Billing] order {$orderId}: VAT {$order['order_head_c_vat']} on the proforma, {$vatRate} on the invoice");
            }
            $period = ' ' . Dict::doc('a-billing-line-period', [
                'start' => date('d.m.Y', strtotime($order['period_start'])),
                'end' => date('d.m.Y', strtotime($order['period_end']))
            ]);
            $now = date('Y-m-d H:i:s');
            $legal = ($b['billing_type'] ?? 'legal') === 'legal';

            $rows = [];
            $totNet = $totVat = 0.0;
            foreach ($this->orderRows($orderId) as $r) {
                $a = BillingPlan::amounts((float)$r['order_row_total_without_vat'], $vatRate);
                $qty = max(1, (int)$r['order_row_quantity']);
                $rows[] = [
                    'invoice_row_type' => 'universal',
                    'product_id' => $r['product_id'],
                    'invoice_row_name' => mb_substr($r['order_row_name'] . ($order['order_purpose'] === 'renew' ? $period : ''), 0, 255),
                    'invoice_row_unit_measure' => Dict::doc('a-billing-doc-unit'),
                    'invoice_row_quantity' => $qty,
                    'invoice_row_unit_price' => round($a['net'] / $qty, 2),
                    'invoice_row_total_without_vat' => $a['net'],
                    'invoice_row_total_vat' => $a['vat'],
                    'invoice_row_total_with_vat' => $a['gross'],
                    'invoice_row_c_vat' => $vatRate,
                    'record_status_code' => 'insert',
                    'record_insert_date' => $now,
                ];
                $totNet += $a['net'];
                $totVat += $a['vat'];
            }
            if (!$rows) {
                throw new \RuntimeException(Dict::t('a-billing-err-no-lines'));
            }
            $head = [
                'order_head_id' => $orderId,
                'invoice_head_type' => $legal ? 'legal' : 'individual',
                'invoice_head_serie' => $serie,
                'invoice_head_no' => $no,
                'invoice_head_date' => $now,
                'invoice_head_c_vat' => $vatRate,
                'invoice_head_currency' => $order['order_currency'] ?: $this->currency(),
                'invoice_head_payment_method_id' => (int)self::setting('payment_means_code', 42),
                'invoice_head_vat_note' => $vatRate > 0 ? null : Dict::doc('a-invoice-not-vat-payer'),
                'invoice_head_supplier_name' => $company['company_name'] ?? '',
                'invoice_head_supplier_tax_code' => $company['company_tax_code'] ?? '',
                'invoice_head_supplier_trade_register' => $company['company_trade_register'] ?? '',
                'invoice_head_supplier_social_center' => $company['company_social_center'] ?? '',
                'invoice_head_supplier_comercial_center' => $company['company_comercial_center'] ?? '',
                'invoice_head_supplier_bank' => $company['company_bank'] ?? '',
                'invoice_head_supplier_iban' => $company['company_iban'] ?? '',
                'invoice_head_supplier_iban_eur' => $company['company_iban_eur'] ?? '',
                'invoice_head_supplier_swift' => $company['company_swift'] ?? '',
                'invoice_head_supplier_social_capital' => $company['company_social_capital'] ?? '',
                'invoice_head_supplier_phone' => $company['company_phone'] ?? '',
                'invoice_head_supplier_email' => $company['company_email'] ?? '',
                'invoice_head_supplier_web' => $company['company_web'] ?? '',
                'invoice_head_supplier_country_code' => 'RO',
                'invoice_head_supplier_region_code' => (string)self::setting('supplier_region_code', ''),
                'invoice_head_supplier_city' => (string)self::setting('supplier_city', ''),
                'invoice_head_customer_name' => $legal ? '' : (string)$b['billing_name'],
                'invoice_head_customer_cnp' => '',
                'invoice_head_customer_company_name' => $legal ? (string)$b['billing_company'] : '',
                'invoice_head_customer_company_tax_code' => $legal ? (string)$b['billing_tax_code'] : '',
                'invoice_head_customer_company_trade_register' => (string)($b['billing_trade_register'] ?? ''),
                'invoice_head_customer_address' => (string)$b['billing_address'],
                'invoice_head_customer_city' => (string)$b['city_name'],
                'invoice_head_customer_district' => (string)$b['district_name'],
                'invoice_head_customer_country_code' => 'RO',
                'invoice_head_customer_region_code' => EfacturaXml::countyCode((string)$b['district_name']),
                'invoice_head_customer_zip_code' => (string)($b['billing_postal_code'] ?? ''),
                'invoice_head_customer_phone' => (string)($b['billing_phone'] ?? ''),
                'invoice_head_total_without_vat' => round($totNet, 2),
                'invoice_head_total_vat' => round($totVat, 2),
                'invoice_head_total_with_vat' => round($totNet + $totVat, 2),
                'record_status_code' => 'insert',
                'record_insert_date' => $now,
            ];
            $this->db->transBegin();
            try {
                $this->db->table('invoices_head')->insert($head);
                $invoiceId = (int)$this->db->insertID();
                if ($invoiceId <= 0) {
                    throw new \RuntimeException(Dict::t('a-billing-err-save-failed'));
                }
                foreach ($rows as $row) {
                    $this->db->table('invoices_rows')->insert($row + ['invoice_head_id' => $invoiceId]);
                }
                $this->bumpCounter('invoice_serie', $serie, 'invoice_crt_no', $no);
                if ($this->db->transStatus() === false || !$this->db->transCommit()) {
                    throw new \RuntimeException(Dict::t('a-billing-err-save-failed'));
                }
            } catch (\Throwable $e) {
                $this->db->transRollback();
                throw $e;
            }
            return $invoiceId;
        });
        if (is_array($r)) {
            throw new \RuntimeException($r['error_message'] ?? Dict::t('a-billing-err-invoice-save'));
        }
        return (int)$r;
    }

    // ================================================================ e-Factura (cron)

    /** Upload invoices not yet sent, then check the ones ANAF is processing */
    public function efacturaRun(?EfacturaClient $client = null, int $limit = 20): array
    {
        $client = $client ?? new EfacturaClient();
        $stats = ['sent' => 0, 'ok' => 0, 'errors' => 0, 'skipped' => !$client->enabled()];
        if (!$client->enabled()) {
            return $stats;
        }
        $max = $client->maxAttempts();
        $company = $this->company();
        $env = $client->environment();

        // 0) in production, an invoice sent only to ANAF's test service was never really sent: it goes again
        if ($env === 'prod') {
            $this->db->table('invoices_head')->where('invoice_head_spv_env', 'test')->update([
                'invoice_head_spv_index' => null,
                'invoice_head_spv_index_status' => null,
                'invoice_head_spv_index_message' => null,
                'invoice_anaf_download_id' => null,
                'invoice_head_spv_attempts' => 0,
                'invoice_head_spv_env' => null,
            ]);
            if ($n = $this->db->affectedRows()) {
                log_message('warning', "[Billing] e-Factura: {$n} invoice(s) sent only to the test service will be sent to production");
            }
        }

        // 1) answers for what was uploaded (asked to the environment it was uploaded to)
        foreach (
            $this->db->table('invoices_head')->where('invoice_head_spv_index IS NOT NULL', null, false)
                ->whereIn('invoice_head_spv_index_status', ['sent', 'processing'])
                ->groupStart()->where('invoice_head_spv_env', $env)->orWhere('invoice_head_spv_env IS NULL', null, false)->groupEnd()
                ->get($limit)->getResultArray() as $inv
        ) {
            $r = $client->status((string)$inv['invoice_head_spv_index']);
            if ($r['status'] === 'success') {
                $this->efacturaUpdate((int)$inv['invoice_head_id'], [
                    'invoice_head_spv_index_status' => 'ok',
                    'invoice_head_spv_index_message' => null,
                    'invoice_anaf_download_id' => $r['download_id'] ?: null
                ]);
                $stats['ok']++;
            } elseif ($r['status'] === 'processing') {
                $this->efacturaUpdate((int)$inv['invoice_head_id'], ['invoice_head_spv_index_status' => 'processing']);
            } elseif (empty($r['transient'])) {
                // ANAF refused the invoice: it needs a look (and usually a storno + a new invoice), never a silent resend
                $this->efacturaUpdate((int)$inv['invoice_head_id'], [
                    'invoice_head_spv_index_status' => 'error',
                    'invoice_head_spv_index_message' => $r['message'] ?? ''
                ]);
                $stats['errors']++;
            }
        }

        // 2) new invoices (also the ones whose upload failed, until $max attempts)
        foreach (
            $this->db->table('invoices_head')
                ->groupStart()->where('invoice_head_spv_index IS NULL', null, false)->orWhere('invoice_head_spv_index', '')->groupEnd()
                ->groupStart()->where('invoice_head_spv_index_status IS NULL', null, false)->orWhere('invoice_head_spv_index_status', 'upload_error')->groupEnd()
                ->where('invoice_head_spv_attempts <', $max)
                ->where('order_head_id IS NOT NULL', null, false)
                ->orderBy('invoice_head_id')->get($limit)->getResultArray() as $inv
        ) {
            $id = (int)$inv['invoice_head_id'];
            $this->db->query('UPDATE invoices_head SET invoice_head_spv_attempts = invoice_head_spv_attempts + 1 WHERE invoice_head_id = ?', [$id]);
            try {
                $xml = EfacturaXml::build($inv, $this->invoiceRows($id));
            } catch (\App\Libraries\EfacturaDataError $e) {
                $this->efacturaUpdate($id, ['invoice_head_spv_index_status' => 'upload_error', 'invoice_head_spv_index_message' => $e->text()]);
                $stats['errors']++;
                continue;
            }
            $r = $client->upload($xml, (string)($company['company_tax_code'] ?? ''));
            if ($r['status'] === 'success') {
                $this->efacturaUpdate($id, [
                    'invoice_head_spv_index' => $r['index'],
                    'invoice_head_spv_index_status' => 'sent',
                    'invoice_head_spv_index_message' => null,
                    'invoice_head_spv_env' => $env,
                ]);
                $stats['sent']++;
            } else {
                $this->efacturaUpdate($id, ['invoice_head_spv_index_status' => 'upload_error', 'invoice_head_spv_index_message' => $r['message'] ?? '']);
                $stats['errors']++;
            }
        }
        return $stats;
    }

    /** Admin lists: e-Factura state of an invoice as a badge (ANAF's message on hover) */
    public static function spvBadge(?string $status, ?string $message, ?string $index = null): string
    {
        $map = [
            'ok' => ['a-billing-spv-ok', 'success'],
            'sent' => ['a-billing-spv-sent', 'info'],
            'processing' => ['a-billing-spv-processing', 'info'],
            'error' => ['a-billing-spv-error', 'danger'],
            'upload_error' => ['a-billing-spv-upload-error', 'warning']
        ];
        [$label, $cls] = $map[$status ?? ''] ?? ['a-billing-spv-waiting', 'secondary'];
        $html = '<span class="badge badge-' . $cls . '" title="' . esc((string)$message, 'attr') . '">' . esc(l($label)) . '</span>';
        // ANAF's upload index (id_incarcare): what to quote when asking ANAF or looking it up in SPV
        if (trim((string)$index) !== '') {
            $html .= '<br><small class="text-muted">' . esc(l('a-billing-spv-index')) . ': ' . esc((string)$index) . '</small>';
        }
        return $html;
    }

    /** Admin: try an invoice again (after its data was corrected) */
    public function efacturaRetry(int $invoiceId): void
    {
        $this->db->table('invoices_head')->where('invoice_head_id', $invoiceId)
            ->groupStart()->where('invoice_head_spv_index IS NULL', null, false)->orWhere('invoice_head_spv_index', '')->groupEnd()
            ->update(['invoice_head_spv_attempts' => 0, 'invoice_head_spv_index_status' => null, 'invoice_head_spv_index_message' => null]);
    }

    private function efacturaUpdate(int $invoiceId, array $data): void
    {
        $this->db->table('invoices_head')->where('invoice_head_id', $invoiceId)->update($data);
    }

    // ================================================================ documents

    /** PDF of a proforma or of an invoice: path of the file (created once, kept) */
    public function documentPdf(string $type, array $order): string
    {
        $invoice = $type === 'invoice' ? $this->invoiceForOrder((int)$order['order_head_id']) : null;
        if ($type === 'invoice' && !$invoice) {
            throw new \RuntimeException(Dict::t('a-billing-err-no-invoice'));
        }
        $number = $type === 'invoice' ? $invoice['invoice_head_serie'] . $invoice['invoice_head_no'] : $order['proforma_serie'] . $order['proforma_no'];
        $dir = self::DOCUMENTS_DIR;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException(Dict::t('a-billing-err-folder'));
        }
        // the file belongs to this very document (its number + its own random code / id): a number used again after a
        // deleted test document can never bring back the old PDF
        $path = $dir . ($type === 'invoice' ? 'factura_' : 'proforma_') . preg_replace('/[^A-Za-z0-9]/', '', $number) . '_'
            . ($type === 'invoice' ? (int)$invoice['invoice_head_id'] : preg_replace('/[^A-Za-z0-9]/', '', (string)$order['order_head_code'])) . '.pdf';
        if (is_file($path)) {
            return $path;
        }
        $html = view('admin/billing/document', $this->documentData($type, $order, $invoice));
        $pdf = \App\Libraries\DocumentPdf::render(
            $html,
            (string)($this->company()['company_name'] ?? 'DataRunix'),
            $number,
            'ro',
            Dict::doc($type === 'invoice' ? 'a-billing-doc-invoice-no' : 'a-billing-doc-proforma-no')
        );
        if (file_put_contents($path, $pdf, LOCK_EX) === false) {
            throw new \RuntimeException(Dict::t('a-billing-err-pdf-save'));
        }
        return $path;
    }

    /** Data for the PDF view: from the invoice snapshot, or from the proforma's order + billing address */
    private function documentData(string $type, array $order, ?array $invoice): array
    {
        $company = $this->company();
        if ($invoice) {
            $lines = array_map(
                fn($r) => [
                    'name' => $r['invoice_row_name'],
                    'qty' => $r['invoice_row_quantity'],
                    'unit' => $r['invoice_row_unit_measure'],
                    'price' => $r['invoice_row_unit_price'],
                    'net' => $r['invoice_row_total_without_vat'],
                    'vat' => $r['invoice_row_total_vat']
                ],
                $this->invoiceRows((int)$invoice['invoice_head_id'])
            );
            return [
                'title' => Dict::doc('a-billing-doc-invoice'),
                'number' => $invoice['invoice_head_serie'] . $invoice['invoice_head_no'],
                'date' => date('d.m.Y', strtotime($invoice['invoice_head_date'])),
                'due' => null,
                'supplier' => [
                    'name' => $invoice['invoice_head_supplier_name'],
                    'cui' => $invoice['invoice_head_supplier_tax_code'],
                    'reg' => $invoice['invoice_head_supplier_trade_register'],
                    'address' => $invoice['invoice_head_supplier_social_center'],
                    'iban' => $invoice['invoice_head_supplier_iban'],
                    'iban_eur' => (string)($invoice['invoice_head_supplier_iban_eur'] ?? ''),
                    'swift' => (string)($invoice['invoice_head_supplier_swift'] ?? ''),
                    'bank' => $invoice['invoice_head_supplier_bank'],
                    'email' => $invoice['invoice_head_supplier_email'],
                    'phone' => $invoice['invoice_head_supplier_phone']
                ],
                'customer' => [
                    'name' => $invoice['invoice_head_customer_company_name'] ?: $invoice['invoice_head_customer_name'],
                    'cui' => $invoice['invoice_head_customer_company_tax_code'],
                    'reg' => $invoice['invoice_head_customer_company_trade_register'],
                    'address' => trim($invoice['invoice_head_customer_address'] . ', ' . $invoice['invoice_head_customer_city'] . ', ' . Dict::doc('a-billing-doc-county') . ' ' . $invoice['invoice_head_customer_district'], ', ')
                ],
                'lines' => $lines,
                'vat_rate' => BillingPlan::vatPercent($invoice['invoice_head_c_vat']),
                'currency' => $invoice['invoice_head_currency'],
                'net' => $invoice['invoice_head_total_without_vat'],
                'vat' => $invoice['invoice_head_total_vat'],
                'gross' => $invoice['invoice_head_total_with_vat'],
                'vat_note' => $invoice['invoice_head_vat_note'],
                'payment_note' => null,
            ];
        }
        $b = $this->db->table('customers_billing_addresses b')
            ->select('b.*, d.name AS district_name, ct.name AS city_name')
            ->join('addresses_districts d', 'd.district_id = b.billing_district_id', 'left')
            ->join('addresses_cities ct', 'ct.city_id = b.billing_city_id', 'left')
            ->where('b.billing_id', (int)$order['billing_address_id'])->get()->getRowArray() ?: [];
        $vatRate = BillingPlan::vatPercent($order['order_head_c_vat']);
        $number = $order['proforma_serie'] . $order['proforma_no'];
        return [
            'title' => Dict::doc('a-billing-doc-proforma'),
            'number' => $number,
            'date' => date('d.m.Y', strtotime($order['proforma_date'])),
            'due' => date('d.m.Y', strtotime($order['proforma_due_date'])),
            'supplier' => [
                'name' => $company['company_name'] ?? '',
                'cui' => $company['company_tax_code'] ?? '',
                'reg' => $company['company_trade_register'] ?? '',
                'address' => $company['company_social_center'] ?? '',
                'iban' => $company['company_iban'] ?? '',
                'iban_eur' => $company['company_iban_eur'] ?? '',
                'swift' => $company['company_swift'] ?? '',
                'bank' => $company['company_bank'] ?? '',
                'email' => $company['company_email'] ?? '',
                'phone' => $company['company_phone'] ?? ''
            ],
            'customer' => [
                'name' => ($b['billing_company'] ?? '') ?: ($b['billing_name'] ?? ''),
                'cui' => $b['billing_tax_code'] ?? '',
                'reg' => $b['billing_trade_register'] ?? '',
                'address' => trim(($b['billing_address'] ?? '') . ', ' . ($b['city_name'] ?? '') . ', ' . Dict::doc('a-billing-doc-county') . ' ' . ($b['district_name'] ?? ''), ', ')
            ],
            'lines' => array_map(
                fn($r) => [
                    'name' => $r['order_row_name'],
                    'qty' => $r['order_row_quantity'],
                    'unit' => Dict::doc('a-billing-doc-unit'),
                    'price' => $r['order_row_unit_price'],
                    'net' => $r['order_row_total_without_vat'],
                    'vat' => $r['order_row_total_vat']
                ],
                $this->orderRows((int)$order['order_head_id'])
            ),
            'vat_rate' => $vatRate,
            'currency' => $order['order_currency'] ?: 'RON',
            'net' => $order['order_head_total_without_vat'],
            'vat' => $order['order_head_total_vat'],
            'gross' => $order['order_head_total_with_vat'],
            'vat_note' => $vatRate > 0 ? null : Dict::doc('a-invoice-not-vat-payer'),
            'payment_note' => Dict::doc('a-billing-doc-payment-note', [
                'iban' => $company['company_iban'] ?? '',
                'bank' => $company['company_bank'] ?? '',
                'due' => date('d.m.Y', strtotime($order['proforma_due_date'])),
                'number' => $number
            ]),
        ];
    }

    /** E-mail with the PDF to the customer, to the billing e-mail (if different) and a copy to the office */
    public function mailDocument(string $type, array $order, ?string $template = null, bool $officeCopy = true): bool
    {
        $lic = $this->license((int)$order['customer_has_application_id']);
        if (!$lic) {
            return false;
        }
        $path = $this->documentPdf($type, $order);
        $invoice = $type === 'invoice' ? $this->invoiceForOrder((int)$order['order_head_id']) : null;
        $number = $invoice ? $invoice['invoice_head_serie'] . $invoice['invoice_head_no'] : $order['proforma_serie'] . $order['proforma_no'];
        $lang = ($order['language'] ?? 'ro') === 'en' ? 'en' : 'ro';
        $company = $this->company();
        $vars = [
            'CustomerName' => esc($lic['customer_name']),
            'DocumentNumber' => esc($number),
            'LicenseUsername' => esc($lic['username']),
            'Total' => esc(number_format((float)$order['order_head_total_with_vat'], 2, ',', '.') . ' ' . ($order['order_currency'] ?: 'RON')),
            'DueDate' => esc($order['proforma_due_date'] ? date('d.m.Y', strtotime($order['proforma_due_date'])) : ''),
            'Iban' => esc((string)($company['company_iban'] ?? '')),
            'Bank' => esc((string)($company['company_bank'] ?? '')),
            'PeriodEnd' => esc($order['period_end'] ? date('d.m.Y', strtotime($order['period_end'])) : ''),
            'OrderUrl' => esc(\App\Libraries\OrderLink::url((int)$lic['customer_has_application_id'], $lang)),
        ];
        $template = $template ?? ($type === 'invoice' ? 'email_backupbot_invoice' : 'email_backupbot_proforma');
        $file = [$path => $this->documentFileName($type, $number)];
        $mailer = new \App\Libraries\BackupBotMailer();
        $ok = $mailer->send($template, $lang, (string)$lic['customer_email'], $vars, $file);
        $billingEmail = strtolower(trim((string)($lic['billing']['billing_email'] ?? '')));
        if ($ok && $billingEmail !== '' && $billingEmail !== strtolower((string)$lic['customer_email'])) {
            $mailer->send($template, $lang, $billingEmail, $vars, $file);
        }
        if ($ok && $officeCopy && $this->officeEmail() !== '') {
            $mailer->send($template, 'ro', $this->officeEmail(), $vars, $file);
        }
        return $ok;
    }

    // ================================================================ helpers

    /** The name the customer sees (attachment, download): no internal code, e.g. Factura_DRX000012.pdf */
    public function documentFileName(string $type, string $number): string
    {
        return ($type === 'invoice' ? 'Factura_' : 'Proforma_') . preg_replace('/[^A-Za-z0-9]/', '', $number) . '.pdf';
    }

    /** company_* settings (name, CUI, IBAN...) in the site language */
    public function company(): array
    {
        $out = [];
        foreach (
            $this->db->table('settings s')
                ->select('s.settings_name, si.settings_value')
                ->join('settings_info si', "si.settings_id = s.settings_id AND si.language = 'ro'", 'left')
                ->like('s.settings_name', 'company_', 'after')
                ->get()->getResultArray() as $r
        ) {
            $out[$r['settings_name']] = (string)$r['settings_value'];
        }
        return $out;
    }

    /** Next number of a series: the UPDATE only succeeds from the value just used (no number twice) */
    private function bumpCounter(string $serieColumn, string $serie, string $noColumn, string $no): void
    {
        $next = str_pad((string)((int)$no + 1), strlen($no), '0', STR_PAD_LEFT);
        $this->db->table('invoices_nomenclator')->where($serieColumn, $serie)->where($noColumn, $no)->update([$noColumn => $next]);
        if ($this->db->affectedRows() !== 1) {
            throw new \RuntimeException(Dict::t('a-billing-err-counter'));
        }
    }

    private function withLock(string $name, callable $fn)
    {
        $got = (int)($this->db->query('SELECT GET_LOCK(?, 10) AS l', [$name])->getRowArray()['l'] ?? 0) === 1;
        if (!$got) {
            return ['error' => 1, 'error_message' => Dict::t('a-billing-err-busy')];
        }
        try {
            return $fn();
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }

    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 16; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $code;
    }
}

<?php

use App\Libraries\EfacturaClient;
use App\Models\Admin\Billing_model;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Billing stage 1 end to end, against a copy of the site database with the billing migrations: proforma ->
 * paid -> license + invoice + e-mail -> e-Factura (fake ANAF). No e-mail leaves (the e-mail service is replaced),
 * nothing reaches ANAF (the HTTP function of EfacturaClient is replaced). Skipped without such a database.
 *
 * @internal
 */
final class BillingFlowTest extends CIUnitTestCase
{
    protected $db;
    private Billing_model $billing;
    private array $mails = [];
    private array $nomenclator = [];
    private int $customerId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['general', 'url', 'cookie']);
        try {
            $this->db = db_connect('default');
            $this->db->query('SELECT proforma_serie FROM invoices_nomenclator LIMIT 1');
            $this->db->query('SELECT 1 FROM efactura_tokens LIMIT 1');
            $this->db->query("SELECT 1 FROM template_email WHERE template_name = 'email_backupbot_invoice'");
        } catch (\Throwable $e) {
            $this->markTestSkipped('No database with the billing migrations: ' . $e->getMessage());
        }
        $test = $this;
        Services::injectMock('email', new class($test) {
            private $t;
            private array $m = [];
            public function __construct($t)
            {
                $this->t = $t;
            }
            public function setTo($to)
            {
                $this->m = ['to' => $to, 'files' => []];
                return $this;
            }
            public function setFrom($e, $n = '')
            {
                return $this;
            }
            public function setReplyTo($e, $n = '')
            {
                return $this;
            }
            public function attach($p, $d = '', $n = null)
            {
                $this->m['files'][] = $n;
                return $this;
            }
            public function clear($a = false)
            {
                $this->m = ['files' => []];
                return $this;
            }
            public function setSubject($s)
            {
                $this->m['subject'] = $s;
                return $this;
            }
            public function setMessage($b)
            {
                $this->m['body'] = $b;
                return $this;
            }
            public function send($auto = true)
            {
                $this->t->recordMail($this->m);
                return true;
            }
            public function printDebugger($i = [])
            {
                return '';
            }
        });
        $this->billing = model(Billing_model::class, false);
        $this->nomenclator = $this->db->table('invoices_nomenclator')->get(1)->getRowArray();
        $this->cleanup();
        $this->customerId = $this->makeCustomer();
    }

    protected function tearDown(): void
    {
        $this->cleanup();
        if ($this->nomenclator) {
            $this->db->table('invoices_nomenclator')->update(array_intersect_key(
                $this->nomenclator,
                array_flip(['invoice_crt_no', 'proforma_crt_no', 'invoice_tva'])
            ));
        }
        parent::tearDown();
    }

    public function recordMail(array $m): void
    {
        $this->mails[] = $m;
    }

    private function cleanup(): void
    {
        if (!$this->db) return;
        $customers = array_column($this->db->table('customers')->like('email', 'bbbillingtest', 'after')->get()->getResultArray(), 'customer_id');
        if ($customers) {
            $orders = array_column($this->db->table('orders_head')->whereIn('customer_id', $customers)->get()->getResultArray(), 'order_head_id');
            if ($orders) {
                foreach ($this->db->table('invoices_head')->whereIn('order_head_id', $orders)->get()->getResultArray() as $inv) {
                    $this->db->table('invoices_rows')->where('invoice_head_id', $inv['invoice_head_id'])->delete();
                    @unlink(Billing_model::DOCUMENTS_DIR . 'factura_' . $inv['invoice_head_serie'] . $inv['invoice_head_no'] . '_' . $inv['invoice_head_id'] . '.pdf');
                }
                foreach ($this->db->table('orders_head')->whereIn('order_head_id', $orders)->get()->getResultArray() as $o) {
                    @unlink(Billing_model::DOCUMENTS_DIR . 'proforma_' . $o['proforma_serie'] . $o['proforma_no'] . '_' . $o['order_head_code'] . '.pdf');
                }
                $this->db->table('invoices_head')->whereIn('order_head_id', $orders)->delete();
                $this->db->table('orders_rows')->whereIn('order_head_id', $orders)->delete();
                $this->db->table('orders_head')->whereIn('order_head_id', $orders)->delete();
            }
            $this->db->table('customers_has_applications')->whereIn('customer_id', $customers)->delete();
            $this->db->table('customers_billing_addresses')->whereIn('customer_id', $customers)->delete();
            $this->db->table('customers')->whereIn('customer_id', $customers)->delete();
        }
        $this->db->table('efactura_tokens')->where('id', 1)->where('authorized_by_user_id', 424242)->delete();
    }

    private function makeCustomer(): int
    {
        $this->db->table('customers')->insert([
            'language' => 'ro',
            'name' => 'Test Billing SRL',
            'email' => 'bbbillingtest@example.com',
            'active' => 1,
            'activated' => 1,
            'account_type' => 'no_account',
            'record_status_code' => 'insert'
        ]);
        $id = (int)$this->db->insertID();
        $this->db->table('customers_billing_addresses')->insert([
            'customer_id' => $id,
            'billing_type' => 'legal',
            'billing_company' => 'Test Billing SRL',
            'billing_tax_code' => 'RO23568248',
            'billing_address' => 'Str. Test 1',
            'billing_district_id' => 36,
            'billing_city_id' => 11433,
            'billing_email' => 'bbbillingtest-contabil@example.com',
            'billing_active' => 1,
            'record_status_code' => 'insert'
        ]);
        return $id;
    }

    private function makeLicense(array $over = []): int
    {
        $this->db->table('customers_has_applications')->insert(array_merge([
            'customer_id' => $this->customerId,
            'application_id' => 1,
            'product_id' => 1,
            'username' => 'bbbillingtest_' . bin2hex(random_bytes(3)),
            'startdate' => date('Y-m-d', strtotime('-200 days')),
            'enddate' => date('Y-m-d', strtotime('+165 days')),
            'unlimited' => 0,
            'license_type' => 'standard',
            'max_machines' => 1,
            'active' => 1,
            'record_status_code' => 'insert',
        ], $over));
        return (int)$this->db->insertID();
    }

    private function lic(int $id): array
    {
        return $this->db->table('customers_has_applications')->where('customer_has_application_id', $id)->get()->getRowArray();
    }

    public function testProformaPaidRenewsAfterTheEndAndInvoicesOnce(): void
    {
        $licId = $this->makeLicense();
        $end = $this->lic($licId)['enddate'];
        $p = $this->billing->createProforma($licId, 'renew', 2, 1);
        $this->assertSame(0, $p['error'], $p['error_message'] ?? '');
        $this->assertSame('DRXP' . $this->nomenclator['proforma_crt_no'], $p['number']);
        $order = $this->billing->order($p['order_head_id']);
        $this->assertSame('828.00', $order['order_head_total_without_vat'], 'BUSINESS 69 x 12, VAT 0');
        $this->assertSame('828.00', $order['order_head_total_with_vat']);

        $again = $this->billing->createProforma($licId, 'renew', 2, 1);
        $this->assertSame(1, $again['error'], 'one unpaid proforma per license');

        $this->assertSame(1, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 800, '', 1)['error'], 'wrong amount');
        $this->assertSame(1, $this->billing->markPaid($p['order_head_id'], date('Y-m-d', strtotime('+1 day')), 828, '', 1)['error'], 'future date');

        $r = $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 828, 'OP 12', 1);
        $this->assertSame(0, $r['error'], $r['error_message'] ?? '');
        $lic = $this->lic($licId);
        $this->assertSame(date('Y-m-d', strtotime($end . ' +1 day +1 year -1 day')), $lic['enddate'], 'one year after the old end');
        $this->assertSame('2', (string)$lic['product_id']);
        $order = $this->billing->order($p['order_head_id']);
        $this->assertSame(Billing_model::STATUS_DONE, (int)$order['status_id']);

        $inv = $this->billing->invoiceForOrder($p['order_head_id']);
        $this->assertSame('DRX' . $this->nomenclator['invoice_crt_no'], $inv['invoice_head_serie'] . $inv['invoice_head_no']);
        $this->assertSame('RO-SV', $inv['invoice_head_customer_region_code']);
        $this->assertStringContainsString('perioada', $this->billing->invoiceRows((int)$inv['invoice_head_id'])[0]['invoice_row_name']);
        $this->assertNotEmpty($inv['invoice_head_vat_note'], 'not a VAT payer: the note is on the invoice');
        $this->assertFileExists(Billing_model::DOCUMENTS_DIR . 'factura_' . $inv['invoice_head_serie'] . $inv['invoice_head_no'] . '_' . $inv['invoice_head_id'] . '.pdf');

        $to = array_column($this->mails, 'to');
        $this->assertContains('bbbillingtest@example.com', $to);
        $this->assertContains('bbbillingtest-contabil@example.com', $to, 'the billing e-mail gets it too');
        foreach ($this->mails as $m) {
            $this->assertCount(1, $m['files'], 'one attachment per e-mail, never piled up from the previous one');
            $this->assertMatchesRegularExpression('/^Factura_DRX\d+\.pdf$/', $m['files'][0], 'a clean name, no internal code');
        }

        // again: nothing twice (license, invoice, e-mail)
        $mails = count($this->mails);
        $this->assertSame(0, $this->billing->runEffects($p['order_head_id'])['error']);
        $this->assertSame($lic['enddate'], $this->lic($licId)['enddate']);
        $this->assertSame(1, $this->db->table('invoices_head')->where('order_head_id', $p['order_head_id'])->countAllResults());
        $this->assertSame($mails, count($this->mails));
        $this->assertSame(1, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 828, '', 1)['error'], 'paid only once');
    }

    public function testAReusedProformaNumberGetsItsOwnPdf(): void
    {
        $p1 = $this->billing->createProforma($this->makeLicense(), 'renew', 1, 1);
        $old = $this->billing->documentPdf('proforma', $this->billing->order($p1['order_head_id']));
        // a test proforma deleted by hand and the counter set back: the next one gets the same number
        $this->db->table('orders_rows')->where('order_head_id', $p1['order_head_id'])->delete();
        $this->db->table('orders_head')->where('order_head_id', $p1['order_head_id'])->delete();
        $this->db->table('invoices_nomenclator')->update(['proforma_crt_no' => $this->nomenclator['proforma_crt_no']]);
        $this->db->table('invoices_nomenclator')->update(['invoice_tva' => 21]);
        $p2 = $this->billing->createProforma($this->makeLicense(), 'renew', 1, 1);
        $this->assertSame($p1['number'], $p2['number']);
        $new = $this->billing->documentPdf('proforma', $this->billing->order($p2['order_head_id']));
        $this->assertNotSame($old, $new, 'its own file, not the old PDF of the deleted proforma');
        @unlink($old);
    }

    public function testExpiredLicenseRenewsFromThePayment(): void
    {
        $licId = $this->makeLicense(['enddate' => date('Y-m-d', strtotime('-20 days'))]);
        $p = $this->billing->createProforma($licId, 'renew', 1, 1);
        $this->assertSame(0, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 468, '', 1)['error']);
        $lic = $this->lic($licId);
        $this->assertSame(date('Y-m-d'), $lic['startdate']);
        $this->assertSame(date('Y-m-d', strtotime('+1 year -1 day')), $lic['enddate']);
    }

    public function testTrialBecomesAPaidLicenseFromThePayment(): void
    {
        $licId = $this->makeLicense(['license_type' => 'trial', 'custom_quota_gb' => 1, 'enddate' => date('Y-m-d', strtotime('+12 days'))]);
        $this->assertArrayHasKey('error', $this->billing->quote($licId, 'upgrade', 3), 'a trial is not upgraded');
        $p = $this->billing->createProforma($licId, 'renew', 3, 1);
        $this->assertSame(0, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 1548, '', 1)['error']);
        $lic = $this->lic($licId);
        $this->assertSame('standard', $lic['license_type']);
        $this->assertNull($lic['custom_quota_gb'], "the plan's quota, not the trial's");
        $this->assertSame(date('Y-m-d', strtotime('+1 year -1 day')), $lic['enddate'], 'from the payment, not after the trial');
    }

    public function testUpgradeChargesTheDifferenceAndKeepsTheEnd(): void
    {
        $licId = $this->makeLicense(['enddate' => date('Y-m-d', strtotime('+199 days'))]); // 200 days left with today
        $q = $this->billing->quote($licId, 'upgrade', 2);
        $this->assertSame(197.26, $q['net']);
        $this->assertArrayHasKey('error', $this->billing->quote($licId, 'upgrade', 1), 'same plan');
        $p = $this->billing->createProforma($licId, 'upgrade', 2, 1);
        $end = $this->lic($licId)['enddate'];
        $this->assertSame(0, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 197.26, '', 1)['error']);
        $this->assertSame($end, $this->lic($licId)['enddate']);
        $this->assertSame('2', (string)$this->lic($licId)['product_id']);
    }

    public function testIncompleteBillingDataIsRefused(): void
    {
        $this->db->table('customers_billing_addresses')->where('customer_id', $this->customerId)->update(['billing_district_id' => null]);
        $r = $this->billing->createProforma($this->makeLicense(), 'renew', 1, 1);
        $this->assertSame(1, $r['error']);
        $this->assertStringContainsString('județul', $r['error_message']);
    }

    public function testCancelledProformaCannotBePaid(): void
    {
        $p = $this->billing->createProforma($this->makeLicense(), 'renew', 1, 1);
        $this->assertSame(0, $this->billing->cancel($p['order_head_id'], 1)['error']);
        $this->assertSame(1, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 468, '', 1)['error']);
    }

    public function testVatRateIsAddedOnTop(): void
    {
        $this->db->table('invoices_nomenclator')->update(['invoice_tva' => 21]);
        $p = $this->billing->createProforma($this->makeLicense(), 'renew', 2, 1);
        $order = $this->billing->order($p['order_head_id']);
        $this->assertSame('173.88', $order['order_head_total_vat']);
        $this->assertSame('1001.88', $order['order_head_total_with_vat']);
        $this->assertSame(0, $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 1001.88, '', 1)['error']);
        $inv = $this->billing->invoiceForOrder($p['order_head_id']);
        $this->assertSame('1001.88', $inv['invoice_head_total_with_vat']);
        $this->assertNull($inv['invoice_head_vat_note']);
    }

    public function testEfacturaUploadAndAnswerWithAFakeAnaf(): void
    {
        $p = $this->billing->createProforma($this->makeLicense(), 'renew', 1, 1);
        $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 468, '', 1);
        $inv = $this->billing->invoiceForOrder($p['order_head_id']);

        $cfg = ['enabled' => true, 'environment' => 'test', 'client_id' => 'id', 'client_secret' => 'secret'];
        $calls = [];
        $http = function ($method, $url, $headers, $body) use (&$calls) {
            $calls[] = [$method, $url, $body];
            if (str_contains($url, '/token')) return [200, json_encode(['access_token' => 'AT', 'refresh_token' => 'RT', 'expires_in' => 3600])];
            if (str_contains($url, '/upload')) return [200, '<header xmlns="mfp:anaf:dgti:spv:respUploadFisier:v1" ExecutionStatus="0" index_incarcare="5001"/>'];
            if (str_contains($url, 'stareMesaj')) return [200, '<header xmlns="mfp:anaf:dgti:efactura:stareMesajFactura:v1" stare="ok" id_descarcare="9001"/>'];
            return [404, ''];
        };
        $client = new EfacturaClient($cfg, $this->db, $http);
        // authorized once (the callback): the tokens are stored encrypted
        $this->assertSame('success', $client->authorize('CODE', 424242)['status']);
        $stored = $this->db->table('efactura_tokens')->where('id', 1)->get()->getRowArray();
        $this->assertStringNotContainsString('RT', (string)$stored['refresh_token']);

        $r = $this->billing->efacturaRun($client);
        $this->assertGreaterThanOrEqual(1, $r['sent']);
        $this->assertSame('sent', $this->billing->invoiceForOrder($p['order_head_id'])['invoice_head_spv_index_status']);
        $upload = array_values(array_filter($calls, fn($c) => str_contains($c[1], '/upload')));
        $this->assertStringContainsString('/test/FCTEL/rest/upload?standard=UBL&cif=12345678', $upload[0][1], 'test environment, CUI digits');
        $this->assertStringContainsString('<cbc:ID>' . $inv['invoice_head_serie'] . $inv['invoice_head_no'] . '</cbc:ID>', $upload[0][2]);

        $this->billing->efacturaRun($client);
        $after = $this->billing->invoiceForOrder($p['order_head_id']);
        $this->assertSame('ok', $after['invoice_head_spv_index_status']);
        $this->assertSame('9001', $after['invoice_anaf_download_id']);
    }

    public function testInvoicesSentToTheTestServiceGoAgainToProduction(): void
    {
        $p = $this->billing->createProforma($this->makeLicense(), 'renew', 1, 1);
        $this->billing->markPaid($p['order_head_id'], date('Y-m-d'), 468, '', 1);
        $urls = [];
        $http = function ($method, $url, $headers, $body) use (&$urls) {
            $urls[] = $url;
            if (str_contains($url, '/token')) return [200, json_encode(['access_token' => 'AT', 'refresh_token' => 'RT', 'expires_in' => 3600])];
            if (str_contains($url, '/upload')) return [200, '<header ExecutionStatus="0" index_incarcare="' . (str_contains($url, '/prod/') ? '7002' : '7001') . '"/>'];
            return [200, '<header stare="in prelucrare"/>'];
        };
        $make = function (string $env) use ($http) {
            $cfg = ['enabled' => true, 'client_id' => 'id', 'client_secret' => 'secret', 'environment' => $env];
            return new EfacturaClient($cfg, $this->db, $http);
        };
        $make('test')->authorize('CODE', 424242);
        $this->billing->efacturaRun($make('test'));
        $inv = $this->billing->invoiceForOrder($p['order_head_id']);
        $this->assertSame(['test', '7001'], [$inv['invoice_head_spv_env'], $inv['invoice_head_spv_index']]);

        $this->billing->efacturaRun($make('prod'));
        $inv = $this->billing->invoiceForOrder($p['order_head_id']);
        $this->assertSame(
            ['prod', '7002', 'sent'],
            [$inv['invoice_head_spv_env'], $inv['invoice_head_spv_index'], $inv['invoice_head_spv_index_status']],
            'sent again, to the real ANAF'
        );
        $this->assertNotEmpty(array_filter($urls, fn($u) => str_contains($u, '/prod/FCTEL/rest/upload')));
        $this->assertEmpty(
            array_filter($urls, fn($u) => str_contains($u, '/prod/') && str_contains($u, 'id_incarcare=7001')),
            'the test upload index is never asked to production'
        );
    }

    public function testEfacturaOffSendsNothing(): void
    {
        $calls = 0;
        $cfg = ['enabled' => false]; // whatever the local .env says
        $client = new EfacturaClient($cfg, $this->db, function () use (&$calls) {
            $calls++;
            return [200, ''];
        });
        $this->assertTrue($this->billing->efacturaRun($client)['skipped']);
        $this->assertSame(0, $calls);
    }
}

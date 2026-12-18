<?php

namespace App\Controllers\Admin;

use App\Libraries\EfacturaClient;
use App\Models\Admin\Billing_model;

/**
 * Admin: proformas, payments, invoices, e-Factura (App\Models\Admin\Billing_model).
 * Permissions of the "invoices" module: read to see and download, write for everything that changes something.
 * Every POST must come from this site (Origin / Referer): a page elsewhere cannot make the admin's browser mark a
 * proforma paid or issue documents (the site's CSRF filter is off; the admin is logged in with cookies).
 */
class Billing extends Security_Controller
{
    protected Billing_model $billing;

    public function __construct()
    {
        parent::__construct();
        $this->billing = model(Billing_model::class);
    }

    private function page(string $view, array $data, array $js = []): void
    {
        $data['roles'] = $this->roles;
        $head = ['roles' => $this->roles, 'langs' => $this->langs, 'custom_css' => [], 'custom_js' => $js];
        $head['topright'] = view('admin/layout/top-right', $head);
        echo view('admin/layout/head', $head) . view('admin/layout/left', $head);
        echo view($view, $data);
        echo view('admin/layout/bottom') . view('admin/layout/footer', $head);
    }

    private function json(string $status, string $message, array $extra = [])
    {
        return $this->response->setJSON(['status' => $status, 'message' => esc($message)] + $extra);
    }

    /** POST from a page of this site, by an admin who may write invoices */
    private function guardWrite(): ?\CodeIgniter\HTTP\ResponseInterface
    {
        if (($this->roles['invoices']['permission_w'] ?? 0) != 1) {
            return $this->json('error', l('a-billing-no-write'));
        }
        if (strtoupper($this->request->getMethod()) !== 'POST' || !$this->sameOrigin()) {
            return $this->json('error', l('a-billing-refused'));
        }
        return null;
    }

    private function sameOrigin(): bool
    {
        $host = parse_url(base_url(), PHP_URL_HOST);
        $origin = $this->request->getHeaderLine('Origin') ?: $this->request->getHeaderLine('Referer');
        return $origin !== '' && parse_url($origin, PHP_URL_HOST) === $host;
    }

    private function adminId(): int
    {
        return (int)takeCookie('user_id');
    }

    // ---------------------------------------------------------------- list

    public function index()
    {
        verify_permission('invoices', 'permission_r');
        $client = new EfacturaClient();
        $this->page('admin/billing/index', [
            'efactura' => $client->tokenInfo() + ['enabled' => $client->enabled(), 'configured' => $client->configured(), 'env' => $client->environment()],
            'message' => (string)session()->getFlashdata('billing_msg'),
        ], ['assets/admin/js/modules/billing.js']);
    }

    /** All orders with a proforma (newest first), for the table */
    public function list_ajax()
    {
        verify_permission('invoices', 'permission_r');
        $rows = db_connect('default')->table('orders_head o')
            ->select("o.order_head_id, o.order_purpose, o.status_id, o.proforma_serie, o.proforma_no, o.proforma_date, o.proforma_due_date,
                      o.order_head_total_with_vat, o.order_currency, o.paid_at, o.period_start, o.period_end, o.effects_error,
                      o.proforma_cancel_reason, o.record_insert_user_id,
                      c.name AS customer_name, cha.username, pi.name AS plan,
                      i.invoice_head_id, i.invoice_head_serie, i.invoice_head_no, i.invoice_head_spv_index_status, i.invoice_head_spv_index_message, i.invoice_head_spv_index")
            ->join('customers c', 'c.customer_id = o.customer_id', 'left')
            ->join('customers_has_applications cha', 'cha.customer_has_application_id = o.customer_has_application_id', 'left')
            ->join('products_info pi', "pi.product_id = o.product_id AND pi.language = 'ro'", 'left')
            ->join('invoices_head i', 'i.order_head_id = o.order_head_id', 'left')
            ->where('o.order_purpose IS NOT NULL', null, false)
            ->orderBy('o.order_head_id', 'DESC')
            ->get(1000)->getResultArray();
        $canWrite = ($this->roles['invoices']['permission_w'] ?? 0) == 1;
        $statuses = [
            3 => [l('a-billing-status-waiting'), 'warning'],
            4 => [l('a-billing-status-paid'), 'info'],
            10 => [l('a-billing-status-done'), 'success'],
            20 => [l('a-billing-status-cancelled'), 'secondary']
        ];
        $data = [];
        foreach ($rows as $r) {
            $id = (int)$r['order_head_id'];
            [$label, $cls] = $statuses[(int)$r['status_id']] ?? ['?', 'secondary'];
            $status = '<span class="badge badge-' . $cls . '">' . esc($label) . '</span>';
            if ((int)$r['status_id'] === Billing_model::STATUS_CANCELLED && in_array($r['proforma_cancel_reason'], ['customer', 'expired'], true)) {
                $status .= '<br><small class="text-muted">' . esc(l('a-billing-cancel-reason-' . $r['proforma_cancel_reason'])) . '</small>';
            }
            if ($r['effects_error']) {
                $status .= '<br><small class="text-danger">' . esc($r['effects_error']) . '</small>';
            }
            $spv = '';
            if ($r['invoice_head_id']) {
                $spv = Billing_model::spvBadge($r['invoice_head_spv_index_status'], $r['invoice_head_spv_index_message'], $r['invoice_head_spv_index']);
                if ($canWrite && in_array($r['invoice_head_spv_index_status'], ['upload_error'], true)) {
                    $spv .= ' <a href="#" class="billing-action" data-billing-action="efacturaretry" data-id="' . (int)$r['invoice_head_id'] . '" title="' . esc(l('a-billing-spv-retry'), 'attr') . '">'
                        . '<i class="fal fa-redo"></i></a>';
                }
            }
            $actions = '<a class="btn btn-xs btn-outline-secondary" target="_blank" href="' . site_url('admin/billing/pdf/' . $id . '/proforma') . '">' . esc(l('a-billing-btn-proforma')) . '</a>';
            if ($r['invoice_head_id']) {
                $actions .= ' <a class="btn btn-xs btn-outline-primary" target="_blank" href="' . site_url('admin/billing/pdf/' . $id . '/invoice') . '">' . esc(l('a-billing-btn-invoice')) . '</a>';
            }
            if ($canWrite && (int)$r['status_id'] === Billing_model::STATUS_WAITING) {
                $actions .= ' <a class="btn btn-xs btn-success btn-modal-remote" href="#" data-target="#modal-remote" data-toggle="modal" data-remote="'
                    . site_url('admin/billing/payform/' . $id) . '">' . esc(l('a-billing-btn-paid')) . '</a>'
                    . ' <a href="#" class="btn btn-xs btn-outline-danger billing-action" data-billing-action="cancel" data-id="' . $id . '">' . esc(l('a-billing-btn-cancel')) . '</a>';
            }
            if ($canWrite && (int)$r['status_id'] === Billing_model::STATUS_PAID) {
                $actions .= ' <a href="#" class="btn btn-xs btn-warning billing-action" data-billing-action="retry" data-id="' . $id . '">' . esc(l('a-billing-btn-retry')) . '</a>';
            }
            $data[] = [
                esc($r['proforma_serie'] . $r['proforma_no']) . '<br><small>' . date('d.m.Y', strtotime($r['proforma_date'])) . '</small>'
                    . ($r['record_insert_user_id'] === null ? '<br><small class="text-info">' . esc(l('a-billing-by-customer')) . '</small>' : ''),
                esc((string)$r['customer_name']) . '<br><small>' . esc((string)$r['username']) . '</small>',
                esc(l($r['order_purpose'] === 'upgrade' ? 'a-billing-purpose-upgrade' : 'a-billing-purpose-renew')) . ' ' . esc((string)$r['plan'])
                    . ($r['period_end'] ? '<br><small>' . date('d.m.Y', strtotime($r['period_start'])) . ' - ' . date('d.m.Y', strtotime($r['period_end'])) . '</small>' : ''),
                number_format((float)$r['order_head_total_with_vat'], 2, ',', '.') . ' ' . esc((string)$r['order_currency']),
                $status . ($r['paid_at'] ? '<br><small>' . date('d.m.Y', strtotime($r['paid_at'])) . '</small>' : ''),
                $r['invoice_head_id'] ? esc($r['invoice_head_serie'] . $r['invoice_head_no']) : '',
                $spv,
                $actions,
            ];
        }
        return $this->response->setJSON(['data' => $data]);
    }

    // ---------------------------------------------------------------- proforma

    public function proformaform($licenseId = 0)
    {
        verify_permission('invoices', 'permission_w');
        $lic = $this->billing->license((int)$licenseId);
        if (!$lic) {
            return $this->response->setBody('<div class="modal-body p-4">' . esc(l('a-billing-err-license-missing')) . '</div>');
        }
        return view('admin/billing/proforma_form', [
            'lic' => $lic,
            'plans' => $this->billing->plans((int)$lic['application_id']),
            'problems' => $this->billing->billingProblems($lic['billing']),
            'vat' => $this->billing->vatRate(),
        ]);
    }

    public function quote_ajax()
    {
        if ($deny = $this->guardWrite()) return $deny;
        $q = $this->billing->quote(
            (int)$this->request->getPost('license_id'),
            (string)$this->request->getPost('purpose'),
            (int)$this->request->getPost('product_id')
        );
        if (isset($q['error'])) {
            return $this->json('error', $q['error']);
        }
        $f = fn($v) => number_format((float)$v, 2, ',', '.');
        return $this->response->setJSON([
            'status' => 'success',
            'line' => esc($q['line']),
            'net' => $f($q['net']),
            'vat' => $f($q['vat']),
            'gross' => $f($q['gross']),
            'vat_rate' => $q['vat_rate']
        ]);
    }

    public function create_ajax()
    {
        if ($deny = $this->guardWrite()) return $deny;
        $r = $this->billing->createProforma(
            (int)$this->request->getPost('license_id'),
            (string)$this->request->getPost('purpose'),
            (int)$this->request->getPost('product_id'),
            $this->adminId()
        );
        if ($r['error']) {
            return $this->json('error', $r['error_message']);
        }
        $sent = false;
        if ($this->request->getPost('send_email')) {
            try {
                $sent = $this->billing->mailDocument('proforma', $this->billing->order($r['order_head_id']));
            } catch (\Throwable $e) {
                log_message('error', '[Billing] proforma mail: ' . $e->getMessage());
            }
        }
        $key = !$this->request->getPost('send_email') ? 'a-billing-proforma-issued'
            : ($sent ? 'a-billing-proforma-issued-sent' : 'a-billing-proforma-issued-mail-failed');
        return $this->json('success', str_replace('{number}', $r['number'], l($key)), ['redirect_url' => site_url('admin/billing')]);
    }

    // ---------------------------------------------------------------- payment

    public function payform($orderId = 0)
    {
        verify_permission('invoices', 'permission_w');
        $order = $this->billing->order((int)$orderId);
        if (!$order || (int)$order['status_id'] !== Billing_model::STATUS_WAITING) {
            return $this->response->setBody('<div class="modal-body p-4">' . esc(l('a-billing-proforma-not-waiting')) . '</div>');
        }
        return view('admin/billing/pay_form', ['order' => $order, 'license' => $this->billing->license((int)$order['customer_has_application_id'])]);
    }

    public function pay_ajax()
    {
        if ($deny = $this->guardWrite()) return $deny;
        $amount = (float)str_replace([' ', ','], ['', '.'], (string)$this->request->getPost('amount'));
        $r = $this->billing->markPaid(
            (int)$this->request->getPost('order_id'),
            (string)$this->request->getPost('paid_at'),
            $amount,
            (string)$this->request->getPost('reference'),
            $this->adminId()
        );
        if ($r['error']) {
            $o = $this->billing->order((int)$this->request->getPost('order_id'));
            if ($o && (int)$o['status_id'] === Billing_model::STATUS_PAID) {
                // the payment is recorded; a later step failed and the cron (or "Reia") will finish it
                return $this->json('success', str_replace('{error}', $r['error_message'], l('a-billing-paid-partial')), ['reload_internal_page' => 1]);
            }
            return $this->json('error', $r['error_message']);
        }
        return $this->json('success', l('a-billing-paid-ok'), ['reload_internal_page' => 1]);
    }

    public function cancel_ajax()
    {
        if ($deny = $this->guardWrite()) return $deny;
        $r = $this->billing->cancel((int)$this->request->getPost('id'), $this->adminId());
        return $r['error'] ? $this->json('error', $r['error_message']) : $this->json('success', l('a-billing-cancelled'));
    }

    public function retry_ajax()
    {
        if ($deny = $this->guardWrite()) return $deny;
        $r = $this->billing->runEffects((int)$this->request->getPost('id'));
        return $r['error'] ? $this->json('error', $r['error_message']) : $this->json('success', l('a-billing-retry-ok'));
    }

    public function efacturaretry_ajax()
    {
        if ($deny = $this->guardWrite()) return $deny;
        $this->billing->efacturaRetry((int)$this->request->getPost('id'));
        return $this->json('success', l('a-billing-efactura-queued'));
    }

    // ---------------------------------------------------------------- PDF

    public function pdf($orderId = 0, $type = 'proforma')
    {
        verify_permission('invoices', 'permission_r');
        $order = $this->billing->order((int)$orderId);
        // a plain 404: the site's 404 page cannot be rendered inside the admin (two language helpers)
        $notFound = fn() => $this->response->setStatusCode(404)->setBody(esc(l('a-billing-doc-missing')));
        if (!$order || !in_array($type, ['proforma', 'invoice'], true)) {
            return $notFound();
        }
        $invoice = $type === 'invoice' ? $this->billing->invoiceForOrder((int)$orderId) : null;
        $number = $invoice ? $invoice['invoice_head_serie'] . $invoice['invoice_head_no'] : $order['proforma_serie'] . $order['proforma_no'];
        try {
            $path = $this->billing->documentPdf($type, $order);
        } catch (\Throwable $e) {
            return $notFound();
        }
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $this->billing->documentFileName($type, $number) . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string)file_get_contents($path));
    }

    // ---------------------------------------------------------------- e-Factura authorization (once, with the certificate)

    public function efacturaauthorize()
    {
        verify_permission('invoices', 'permission_w');
        $client = new EfacturaClient();
        if (!$client->configured()) {
            return redirect()->to(site_url('admin/billing'))->with('billing_msg', l('a-efactura-err-config'));
        }
        $state = bin2hex(random_bytes(16));
        session()->set('efactura_oauth_state', $state);
        return redirect()->to($client->authorizeUrl($state));
    }

    public function efacturacallback()
    {
        verify_permission('invoices', 'permission_w');
        $expected = (string)session()->get('efactura_oauth_state');
        session()->remove('efactura_oauth_state');
        $state = (string)$this->request->getGet('state');
        $code = (string)$this->request->getGet('code');
        if ($expected === '' || !hash_equals($expected, $state) || $code === '') {
            $msg = l('a-billing-efactura-auth-invalid');
        } else {
            $r = (new EfacturaClient())->authorize($code, $this->adminId());
            $msg = $r['status'] === 'success' ? l('a-billing-efactura-auth-ok')
                : str_replace('{error}', (string)($r['message'] ?? ''), l('a-billing-efactura-auth-failed'));
        }
        return redirect()->to(site_url('admin/billing'))->with('billing_msg', $msg);
    }
}

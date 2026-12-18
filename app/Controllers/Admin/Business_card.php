<?php

namespace App\Controllers\Admin;

use App\Controllers\Frontend\BusinessCard;

/**
 * Electronic business card: statistics of the scans and button clicks, the contacts left on the card, the QR code.
 * Reading needs the "customers" read permission; marking / deleting a contact needs write / delete.
 */
class Business_card extends Security_Controller
{
    protected $db;

    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;
        $data['custom_css'] = [];
        $data['custom_js'] = ['assets/admin/js/modules/business_card.js'];
        $data['langs'] = $this->langs;
        $data['topright'] = view('admin/layout/top-right', $data);
        echo view('admin/layout/head', $data) . view('admin/layout/left', $data);
    }

    private function load_footer()
    {
        echo view('admin/layout/bottom') . view('admin/layout/footer');
    }

    private function can(string $permission): bool
    {
        return (int)($this->roles['customers'][$permission] ?? 0) > 0;
    }

    /** The page: statistics, QR code, contacts. */
    function index()
    {
        verify_permission('customers', 'permission_r');
        $this->load_header();
        echo view('admin/business_card/index', $this->stats() + [
            'roles' => $this->roles,
            'card_url' => site_url((string)get_setting('card_slug')),
            'card_url_en' => site_url('en/' . get_setting('card_slug')),
            'card_app_url' => site_url(get_setting('card_slug') . '/qr'),
        ]);
        $this->load_footer();
    }

    /** Scans (views) today / 7 days / 30 days / total, per day for 30 days, per source, and the button clicks. */
    public function stats(): array
    {
        $views = fn(string $since = null) => (int)$this->db->table('card_events')->where('action', 'view')
            ->where($since ? "created_at >= '{$since}'" : '1 = 1', null, false)->countAllResults();

        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $daily[date('Y-m-d', strtotime("-{$i} days"))] = 0;
        }
        foreach (
            $this->db->query("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM card_events
                WHERE action = 'view' AND created_at >= ? GROUP BY DATE(created_at)", [date('Y-m-d', strtotime('-29 days'))])->getResultArray() as $r
        ) {
            $daily[$r['d']] = (int)$r['n'];
        }

        $sources = $this->db->query("SELECT source, COUNT(*) AS n, MAX(created_at) AS last FROM card_events
                WHERE action = 'view' GROUP BY source ORDER BY n DESC LIMIT 20")->getResultArray();

        $actions = array_fill_keys(array_merge(BusinessCard::ACTIONS, ['lead']), ['total' => 0, 'month' => 0]);
        foreach (
            $this->db->query("SELECT action, COUNT(*) AS total,
                SUM(created_at >= ?) AS month FROM card_events WHERE action <> 'view' GROUP BY action", [date('Y-m-d', strtotime('-29 days'))])->getResultArray() as $r
        ) {
            if (isset($actions[$r['action']])) {
                $actions[$r['action']] = ['total' => (int)$r['total'], 'month' => (int)$r['month']];
            }
        }

        return [
            'views_today' => $views(date('Y-m-d')),
            'views_7' => $views(date('Y-m-d', strtotime('-6 days'))),
            'views_30' => $views(date('Y-m-d', strtotime('-29 days'))),
            'views_total' => $views(),
            'daily' => $daily,
            'sources' => $sources,
            'actions' => $actions,
            'leads_new' => (int)$this->db->table('card_leads')->where('status', 'new')->countAllResults(),
        ];
    }

    /** The contacts left on the card. */
    function leads_server_side()
    {
        verify_permission('customers', 'permission_r');
        $aColumns = ['l.lead_id', 'l.created_at', 'l.name', 'l.company', 'l.email', 'l.interest', 'l.message', 'l.source', 'l.status'];
        $sLimit = dt_limit($_GET);
        $sOrder = dt_order($_GET, $aColumns, 'l.lead_id DESC');
        $sWhere = dt_where($_GET, $aColumns, '1 = 1');
        $sQuery = "SELECT l.* FROM card_leads AS l $sWhere";
        $rows = $this->db->query($sQuery . ' ' . $sOrder . ' ' . $sLimit)->getResultArray();
        $output = dt_output($sQuery, $_GET);

        foreach ($rows as $r) {
            $id = (int)$r['lead_id'];
            $isNew = $r['status'] === 'new';
            $buttons = '<div class="button-list text-nowrap">';
            if ($this->can('permission_w')) {
                $buttons .= '<a href="javascript:void(0)" class="btn btn-' . ($isNew ? 'success' : 'outline-secondary') . ' btn-sm btn-icon mr-1 card-lead-status"'
                    . ' data-url="' . site_url('admin/business_card/lead_status') . '" data-item_id="' . $id . '"'
                    . ' title="' . esc(l($isNew ? 'a-card-mark-contacted' : 'a-card-mark-new'), 'attr') . '">'
                    . '<i class="fal ' . ($isNew ? 'fa-check' : 'fa-undo') . '"></i></a>';
            }
            if ($this->can('permission_d')) {
                $buttons .= '<a href="javascript:void(0)" class="btn btn-danger btn-sm btn-icon card-lead-delete"'
                    . ' data-url="' . site_url('admin/business_card/lead_delete') . '" data-item_id="' . $id . '"'
                    . ' title="' . esc(l('a-simple-delete'), 'attr') . '"><i class="fal fa-trash-alt"></i></a>';
            }
            $buttons .= '</div>';

            $contact = [];
            if ($r['email']) {
                $contact[] = '<a href="mailto:' . esc($r['email'], 'attr') . '">' . esc($r['email']) . '</a>';
            }
            if ($r['phone']) {
                $contact[] = '<a href="tel:' . esc(preg_replace('/[^0-9+]/', '', $r['phone']), 'attr') . '">' . esc($r['phone']) . '</a>';
            }
            $output['aaData'][] = [
                $buttons,
                date('d.m.Y H:i', strtotime($r['created_at'])),
                '<strong>' . esc($r['name']) . '</strong>' . ($r['language'] === 'en' ? ' <span class="badge badge-light">EN</span>' : ''),
                esc((string)$r['company']),
                implode('<br>', $contact),
                esc(l('f-card-interest-' . ($r['interest'] ?: 'other'))),
                nl2br(esc((string)$r['message'])),
                esc($r['source'] !== '' ? $r['source'] : l('a-card-source-direct')),
                $isNew ? '<span class="warning-box">' . l('a-card-lead-new') . '</span>' : '<span class="active-box">' . l('a-card-lead-contacted') . '</span>',
            ];
        }
        return $this->response->setJSON($output);
    }

    /** new <-> contacted. POST item_id */
    function lead_status()
    {
        if (!$this->can('permission_w')) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-no-permission')]);
        }
        $id = (int)post_sanitize('item_id', true);
        $this->db->query("UPDATE card_leads SET status = IF(status = 'new', 'contacted', 'new') WHERE lead_id = ?", [$id]);
        return $this->response->setJSON(['status' => 'success']);
    }

    function lead_delete()
    {
        if (!$this->can('permission_d')) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-no-permission')]);
        }
        $this->db->table('card_leads')->where('lead_id', (int)post_sanitize('item_id', true))->delete();
        return $this->response->setJSON(['status' => 'success']);
    }
}

<?php

namespace App\Models\Admin;

class Dashboard_model extends Crud_model {

    protected $table = null;

    function __construct()
    {
        $this->table = 'orders';
        parent::__construct($this->table);
    }

    function GetHeaderDashboardInfo() {
        $query = $this->db->query("SELECT oh.language,
                                       SUM(oh.order_head_total_with_vat) as invoices_price_total,
                                       COUNT(oh.order_head_id) as invoices_total,
                                       (SELECT COUNT(c.customer_id) FROM customers as c WHERE c.language = oh.language) as customers_total
                                FROM orders_head as oh
                                WHERE oh.status_id < 20
                                GROUP BY oh.language");
        return $query->getResultArray();
    }



    function GetOrdersReportsForCharts($startdate,$enddate){
     $query = $this->db->query("SELECT DATE(oh.order_date) as date, 
                                       SUM(oh.order_head_total_with_vat) as invoices_price_total, 
                          				     SUM(oh2.order_head_total_with_vat) as invoices_completed_price_total,
                                       SUM(oh3.order_head_total_with_vat) as invoices_canceled_price_total,
                                       SUM(oh4.order_head_total_with_vat) as invoices_inprocessed_price_total
                                      FROM orders_head as oh
                                       LEFT JOIN orders_head as oh2 ON oh2.order_head_id = oh.order_head_id AND oh2.status_id = 10
                                       LEFT JOIN orders_head as oh3 ON oh3.order_head_id = oh.order_head_id AND oh3.status_id >= 20
                                       LEFT JOIN orders_head as oh4 ON oh4.order_head_id = oh.order_head_id AND oh4.status_id IN ('1','2','3','4','5')
                                WHERE (DATE(oh.order_date) BETWEEN '".$startdate."' AND '".$enddate."')
                                GROUP BY DATE(oh.order_date)");
     return $query->getResultArray();
   }

    function GetAllSettingsValue()
    {
        $query = $this->db->query("SELECT s.*, si.* 
                                      FROM settings as s
                                      LEFT JOIN settings_info as si ON si.settings_id = s.settings_id AND si.language = '" . get_setting('app_language') . "' 
                                      WHERE (s.record_status_code <> 'delete' AND s.settings_name != '')
                                      ORDER BY s.settings_id ASC");
        foreach ($query->getResultArray() as $setting) :
            $data[$setting['settings_name']] = $setting['settings_value'];
        endforeach;

        return $data;
    } 
   

}

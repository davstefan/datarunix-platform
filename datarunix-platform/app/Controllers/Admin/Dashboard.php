<?php
namespace App\Controllers\Admin;

use App\Models\Admin\Dashboard_model;
use App\Models\Admin\Orders_model;

class Dashboard extends Security_Controller {

    protected $db;
    protected $dashboardModel;
    protected $ordersModel;
    function __construct() {

        parent::__construct();
        $this->db = db_connect('default');
        $this->dashboardModel        = model(Dashboard_model::class);
        $this->ordersModel           = model(Orders_model::class);
    }

    private function load_header()
    {
        $data = [];
        
        $data['roles'] = (array) $this->roles;

        $data['custom_css'] = []; 

        $data['custom_js'] = [
            'assets/admin/js/plugin/highcharts/highcharts.js',
            'assets/admin/js/modules/dashboard.js',
            #'assets/admin/js/plugin/highcharts/exporting.js'
        ];
        
        $data['langs'] = $this->langs;

        $data['topright'] = view('admin/layout/top-right',$data);
        echo view('admin/layout/head',$data)
            .view('admin/layout/left',$data);                               
    }
         
    private function load_footer(){
        echo view('admin/layout/bottom')
            .view('admin/layout/footer'); 
    }

    public function index() {
        $data = [];

        $data['languages'] = get_languages();

        $this->load_header();

  $data['settings']              = $this->dashboardModel->GetAllSettingsValue();

        $data['headerinfo']                     = $this->dashboardModel->GetHeaderDashboardInfo();

        $data['current_date']                   = date('Y-m-d');
        $data['current_date_minus_1_week']      = date('Y-m-d', strtotime('-1 weeks'));
        $data['current_date_minus_1_month']     = date('Y-m-d', strtotime('-1 months'));
        $data['current_date_minus_3_month']     = date('Y-m-d', strtotime('-3 months'));
        
        
        $data['last_week_reports']  = $this->dashboardModel->GetOrdersReportsForCharts($data['current_date_minus_3_month'],$data['current_date']);
        
        
        $data['week_categories'] = array();
        $data['week_serie_1'] = array();
        $data['week_serie_2'] = array();
        $data['week_serie_3'] = array();
        $data['week_serie_4'] = array();
        $count_week_total = count($data['last_week_reports']);
        $i = 1;
        foreach($data['last_week_reports'] as $week_report) : 
            $data['week_categories'][] = custom_date_format($week_report['date']);
            $data['week_serie_1'][] = ($week_report['invoices_price_total']) ? $week_report['invoices_price_total'] : 0; 
            $data['week_serie_2'][] = ($week_report['invoices_completed_price_total']) ? $week_report['invoices_completed_price_total'] : 0; 
            $data['week_serie_3'][] = ($week_report['invoices_canceled_price_total']) ? $week_report['invoices_canceled_price_total'] : 0; 
            $data['week_serie_4'][] = ($week_report['invoices_inprocessed_price_total']) ? $week_report['invoices_inprocessed_price_total'] : 0; 
        $i++;
        endforeach;
        
        $data['last_week_chart']  = "<script type=\"text/javascript\">
                                      $(function () {
                                          $('#last_week_chart').highcharts({
                                              chart: {
                                                  type: 'column'
                                              },
                                              title: {
                                                  text: ''
                                              },
                                              subtitle: {
                                                  text: ''
                                              },
                                              xAxis: {
                                                  categories: [
                                                      '".implode("','",$data['week_categories'])."'
                                                  ],
                                                  crosshair: true
                                              },
                                              yAxis: {
                                                  min: 0,
                                                  title: {
                                                      text: '".get_setting('app_currency')."'
                                                  }
                                              },
                                              tooltip: {
                                                  headerFormat: '<span style=\"font-size:10px\">{point.key}</span><table>',
                                                  pointFormat: '<tr><td style=\"color:{series.color};padding:0\">{series.name}: </td>' +
                                                      '<td style=\"padding:0\"><b>{point.y:.1f} ".get_setting('app_currency')."</b></td></tr>',
                                                  footerFormat: '</table>',
                                                  shared: true,
                                                  useHTML: true
                                              },
                                              plotOptions: {
                                                  column: {
                                                      pointPadding: 0.2,
                                                      borderWidth: 0
                                                  }
                                              },
                                              series: [{
                                                  name: '".l('a-order-total')."',
                                                  data: [".implode(",",$data['week_serie_1'])."]
                                      
                                              }, {
                                                  name: '".l('a-order-status-completed')."',
                                                  data: [".implode(",",$data['week_serie_2'])."]
                                      
                                              }, {
                                                  name: '".l('a-order-status-canceled')."',
                                                  data: [".implode(",",$data['week_serie_3'])."]
                                      
                                              }, {
                                                  name: '".l('a-order-status-news')."',
                                                  data: [".implode(",",$data['week_serie_4'])."]
                                      
                                              }],
                                              exporting: {
                                                          buttons: {
                                                              contextButton: {
                                                                  align: 'left',
                                                                  x: 0,
                                                                  y: -10,
                                                                  verticalAlign: 'top'
                                                              }
                                                          }
                                                      }
                                          });
                                      });
                                      </script>";


        echo view('admin/dashboard/index',$data);

        $this->load_footer(); #load footer view;
    }

    function orders_server_side(){
        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('oh.order_head_id', 'oh.language', 'oh.order_head_id', 'pm.payment_method_code', 'c.name','c.email','oh.order_head_total_with_vat','oh.order_date','oh.status_id');
        } else {
            $aColumns = array('oh.order_head_id', 'oh.order_head_id', 'pm.payment_method_code', 'c.name','c.email','oh.order_head_total_with_vat','oh.order_date','oh.status_id');
        }

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET,$aColumns,'oh.order_head_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['orders']['permission_r'] == 2) ? " AND oh.record_insert_user_id = '".takeCookie('user_id')."'" : '';
        $cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND oh.language = "'.$_GET['select_language'].'"' : '';


        $where = "oh.record_status_code <> 'delete' $cond_permission $cond_language";
        $sWhere =dt_where($_GET,$aColumns,$where);

        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns)).",os.name as status_name, os.class as status_class
                    FROM   orders_head as oh
                    LEFT JOIN customers as c ON c.customer_id = oh.customer_id
                    LEFT JOIN orders_status as os ON oh.status_id = os.status_id
                    LEFT JOIN payment_methods as pm ON pm.payment_method_id = oh.payment_method_id
                    $sWhere
        "; 

        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        $numRows = count($rResult->getResultArray());

        $output = ($numRows > 100) ? dt_output($sQuery, $_GET, 100, 100) : $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['orders']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['orders']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['orders']['permission_d'] == 0) ? 'd-none' : '';

        foreach($rResult->getResultArray() as $result)
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-success btn-sm btn-icon '.$permis['read'].'" href="'.site_url('admin/orders/details/'.$result['order_head_id']).'" ><i class="fal fa-search-plus"></i></a>
                      </div>';
            if (count($languages) > 1) {
                $row[] = ($result['language']) ? l('a-language-'.$result['language']) : '';
            }
            $row[] = '<a class="'.$permis['read'].'" href="'.site_url('admin/orders/details/'.$result['order_head_id']).'" >'.$this->ordersModel->SetOrderNo($result['order_head_id']).'</a>';
            $row[] = $result['payment_method_code'];
            $row[] = $result['name'];
            $row[] = $result['email'];
            $row[] = $result['order_head_total_with_vat'];
            $row[] = (null !== $result['order_date']) ? custom_datetime($result['order_date']) : '';
            $row[] = '<span class="'.$result['status_class'].'">'.$result['status_name'].'</span>';

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

    function customers_server_side(){
        $aColumns = array('name', 'c.email', 'c.record_insert_date');

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET,$aColumns,'c.customer_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['customers']['permission_r'] == 2) ? " AND c.record_insert_user_id = '".takeCookie('user_id')."'" : '';
        #$cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND c.language = "'.$_GET['select_language'].'"' : '';


        $where = "c.record_status_code <> 'delete' $cond_permission ";
        $sWhere =dt_where($_GET,$aColumns,$where);

        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   customers as c
                    $sWhere
        ";

        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        $numRows = count($rResult->getResultArray());

        $output = ($numRows > 100) ? dt_output($sQuery, $_GET, 100, 100) : $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['customers']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['customers']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['customers']['permission_d'] == 0) ? 'd-none' : '';

        foreach($rResult->getResultArray() as $result)
        {
            $row = array();
            $row[] = $result['name'];
            $row[] = $result['email'];
            $row[] = (null !== $result['record_insert_date']) ? custom_datetime($result['record_insert_date']) : '';

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

}


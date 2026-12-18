<?php

namespace App\Controllers\Admin;

use App\Models\Admin\Orders_model;
use App\Models\Admin\Customers_model;

class Orders extends Security_Controller
{

    protected $db;
    protected $customersModel;
    protected $ordersModel;

    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');

        $this->ordersModel          = model(Orders_model::class);
        $this->customersModel       = model(Customers_model::class);
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
            'assets/admin/css/formplugins/bootstrap-datepicker/bootstrap-datepicker.css'
        ];

        $data['custom_js'] = [
            'assets/admin/js/formplugins/bootstrap-datepicker/bootstrap-datepicker.js',
            'assets/admin/js/modules/orders.js'
        ];

        $data['langs'] = $this->langs;

        $data['topright'] = view('admin/layout/top-right', $data);
        echo view('admin/layout/head', $data)
            . view('admin/layout/left', $data);
    }

    private function load_footer()
    {
        echo view('admin/layout/bottom')
            . view('admin/layout/footer');
    }

    function index()
    {
        $data = [];
        verify_permission('orders', 'permission_r');

        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $this->load_header(); #load header view;

        echo view('admin/orders/index', $data);

        $this->load_footer(); #load footer view;
    }

    function details($order_head_id)
    {
        $data = [];

        verify_permission('orders_tab_1', 'permission_r');

        $data['roles'] = $this->roles;

        $data['order_head_id'] = $order_head_id;

        if ($order_head_id > 0) :
            $data['order']              = $this->ordersModel->GetOrder($order_head_id);

            $data['customerinfo']       = $this->customersModel->GetCustomerInfo($data['order']['customer_id']);

            $data['order_statuses']     = $this->ordersModel->GetOrderStatusDropDown($data['order']['status_id']);

            $data['orders_rows']     = $this->ordersModel->GetOrderRows($order_head_id);

            $data['orders_awb']         = $this->ordersModel->GetOrderAwb($order_head_id);

            //$data['order_rows']        = $this->ordersModel->GetOrderRows($order_head_id);
            $data['status_logs']        = $this->ordersModel->GetOrderStatusLog($order_head_id);

            $data['alert']              = session()->getFlashdata('alert');
            $data['msg']                = session()->getFlashdata('msg');
        endif;

        //$proportional = $this->proportionalDiscount($data['order'],$data['order_products']);
        //dump($data['order']);
        //echo '<pre>';print_R($data['orders_rows']);echo '</pre>';


        $this->load_header(); #load header view;
        echo view('admin/orders/details', $data);
        $this->load_footer(); #load footer view; 
    }

    public function invoices()
    {
        $data = [];

        verify_permission('orders', 'permission_r');

        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $this->load_header(); #load header view;

        echo view('admin/orders/invoices', $data);

        $this->load_footer(); #load footer view;
    }

    public function createinvoiceproformapdf($order_id)
    {
        $data['order']   = $this->ordersModel->createInvoiceProformaPdf($order_id, 2, false);
    }

    public function createinvoicepdf($invoice_head_id)
    {
        // invoices issued from a proforma (Billing) have their own document
        $head = $this->ordersModel->GetInvoiceHeadByInvoiceHeadId((int)$invoice_head_id);
        if (!empty($head['order_head_id'])) {
            return redirect()->to(site_url('admin/billing/pdf/' . (int)$head['order_head_id'] . '/invoice'));
        }
        $data['order']   = $this->ordersModel->createInvoicePdf($invoice_head_id, 1, false);
    }

    public function updatestatus($order_head_id, $status_id, $redirect = null)
    {
        $update_site = $this->ordersModel->UpdateStatusInsertLog($order_head_id, $status_id);


        if ($status_id == 10) {

            #check if not exist in invoice header
            $ckeckinvoiceid = $this->ordersModel->CheckOrderIdinInvoiceHeader($order_head_id);
            if ($ckeckinvoiceid == 0) {
                $invoice = $this->ordersModel->SaveInvoice($order_head_id);
            }

            if (isset($invoice) && $invoice['invoice_id'] > 0) {
                $send_to_fgo = $this->ordersModel->SendOrderToFGO($order_head_id);
                // if ($send_to_fgo['status'] == 'success') {
                //     $this->ordersModel->UpdateInvoiceFgoUrl($order_head_id, $send_to_fgo['invoice_fgo_url']);
                // }
            }
        }

        if ($update_site['error'] == 1) {
            session()->setFlashdata('alert', 'alert-error');
            session()->setFlashdata('msg', 'Error: ' . $update_site['error_message']);
        } else {
            session()->setFlashdata('alert', 'alert-success');
            session()->setFlashdata('msg', 'Status Successfully Updated!');
        }

        if ($redirect == 2) {
            return redirect()->to(site_url('admin/orders/details/' . $order_head_id));
        }
    }

    public function sagaexport()
    {
        $data = [];
        $data['languages'] = get_languages();

        echo view('admin/orders/sagaexport', $data);
    }

    public function sagaexport_ajax()
    {
        try {

            $data = [
                'orders' => $this->request->getPost('orders'),
            ];

            $startdate  = $data['orders'][get_setting('app_language')]['startdate'];
            $enddate    = $data['orders'][get_setting('app_language')]['enddate'];

            $invoicesHead           = $this->ordersModel->getInvoicesByDateRange($startdate, $enddate);
            $companyDetails         = $this->ordersModel->getCompanyDetails();


            $dom = new \DOMDocument('1.0', 'utf-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;

            //create the main tags, without values
            $facturi = $dom->createElement('Facturi');


            foreach ($invoicesHead as $invoiceHead) {

                $factura = $dom->createElement('Factura');

                $antet = $dom->createElement('Antet');

                $FurnizorNume = $dom->createElement('FurnizorNume', $invoiceHead['invoice_head_supplier_name']);

                $FurnizorCIF = $dom->createElement('FurnizorCIF', $invoiceHead['invoice_head_supplier_tax_code']);

                $FurnizorNrRegCom = $dom->createElement('FurnizorNrRegCom', $invoiceHead['invoice_head_supplier_trade_register'] ?? '');

                //$FurnizorCapital = $dom->createElement('FurnizorCapital', $invoiceHead['invoice_head_supplier_social_capital']);
                $FurnizorCapital = $dom->createElement('FurnizorCapital', $invoiceHead['invoice_head_supplier_social_capital'] ?? '');

                $FurnizorAdresa = $dom->createElement('FurnizorAdresa', $invoiceHead['invoice_head_supplier_social_center'] ?? '');

                $FurnizorBanca = $dom->createElement('FurnizorBanca', $invoiceHead['invoice_head_supplier_bank'] ?? '');

                $FurnizorIBAN = $dom->createElement('FurnizorIBAN', $invoiceHead['invoice_head_supplier_iban'] ?? '');

                $FurnizorInformatiiSuplimentare = $dom->createElement('FurnizorInformatiiSuplimentare', '');

                $ClientNume = $dom->createElement('ClientNume', ($invoiceHead['invoice_head_type'] == 'individual') ? $invoiceHead['invoice_head_customer_name'] : $invoiceHead['invoice_head_customer_company_name']);

                $ClientInformatiiSuplimentare = $dom->createElement('ClientInformatiiSuplimentare', '');

                $ClientCIF = $dom->createElement('ClientCIF', $invoiceHead['invoice_head_customer_company_tax_code'] ?? '');

                $ClientNrRegCom = $dom->createElement('ClientNrRegCom', $invoiceHead['invoice_head_customer_company_trade_register'] ?? '');

                $ClientJudet = $dom->createElement('ClientJudet', $invoiceHead['invoice_head_customer_district'] ?? '');

                $ClientAdresa = $dom->createElement('ClientAdresa', $invoiceHead['invoice_head_customer_address'] ?? '');

                $ClientBanca = $dom->createElement('ClientBanca', $invoiceHead['invoice_head_customer_company_bank'] ?? '');

                $ClientIBAN = $dom->createElement('ClientIBAN', $invoiceHead['invoice_head_customer_company_iban'] ?? '');

                $FacturaNumar = $dom->createElement('FacturaNumar', $invoiceHead['invoice_head_serie'] . $invoiceHead['invoice_head_no']);

                $timestamp = strtotime($invoiceHead['invoice_head_date']);
                $FacturaData = $dom->createElement('FacturaData', date('d.m.Y', $timestamp));

                $FacturaScadenta = $dom->createElement('FacturaScadenta', '');

                $FacturaTaxareInversa = $dom->createElement('FacturaTaxareInversa', 'Nu');

                $FacturaTVAIncasare = $dom->createElement('FacturaTVAIncasare', 'Nu');

                $FacturaInformatiiSuplimentare = $dom->createElement('FacturaInformatiiSuplimentare', '');

                $FacturaMoneda = $dom->createElement('FacturaMoneda', 'RON');



                $facturi->appendChild($factura);

                $factura->appendChild($antet);

                $antet->appendChild($FurnizorNume);

                $antet->appendChild($FurnizorCIF);

                $antet->appendChild($FurnizorNrRegCom);

                $antet->appendChild($FurnizorCapital);

                $antet->appendChild($FurnizorAdresa);

                $antet->appendChild($FurnizorBanca);

                $antet->appendChild($FurnizorIBAN);

                $antet->appendChild($FurnizorInformatiiSuplimentare);

                $antet->appendChild($ClientNume);

                $antet->appendChild($ClientInformatiiSuplimentare);

                $antet->appendChild($ClientCIF);

                $antet->appendChild($ClientNrRegCom);

                $antet->appendChild($ClientJudet);

                $antet->appendChild($ClientAdresa);

                $antet->appendChild($ClientBanca);

                $antet->appendChild($ClientIBAN);

                $antet->appendChild($FacturaNumar);

                $antet->appendChild($FacturaData);

                $antet->appendChild($FacturaScadenta);

                $antet->appendChild($FacturaTaxareInversa);

                $antet->appendChild($FacturaTVAIncasare);

                $antet->appendChild($FacturaInformatiiSuplimentare);

                $antet->appendChild($FacturaMoneda);



                $detalii = $dom->createElement('Detalii');

                $continut = $dom->createElement('Continut');

                $factura->appendChild($detalii);

                $detalii->appendChild($continut);


                $invoices_lines = $rows = $this->ordersModel->GetInvoiceRows($invoiceHead['invoice_head_id']);

                $i = 1;
                $total_invoice_without_tva = 0;
                $total_invoice_tva = 0;
                $total_invoice = 0;

                foreach ($invoices_lines as $invoice_line) {

                    $linie = $dom->createElement('Linie');

                    #create line;
                    $LinieNrCrt = $dom->createElement('LinieNrCrt', $i);

                    $Gestiune = $dom->createElement('Gestiune', '');

                    $Descriere = $dom->createElement('Descriere', $invoice_line['invoice_row_name']);

                    $CodArticolFurnizor = $dom->createElement('CodArticolFurnizor', '');

                    $CodArticolClient = $dom->createElement('CodArticolClient', '');

                    $CodBare = $dom->createElement('CodBare', '');

                    $InformatiiSuplimentare = $dom->createElement('InformatiiSuplimentare', '');

                    $UM = $dom->createElement('UM', $invoice_line['invoice_row_unit_measure']);

                    $Cantitate = $dom->createElement('Cantitate', $invoice_line['invoice_row_quantity']);

                    $Pret = $dom->createElement('Pret', $invoice_line['invoice_row_unit_price']);

                    $Valoare = $dom->createElement('Valoare', $invoice_line['invoice_row_total_without_vat']);

                    $CotaTVA = $dom->createElement('CotaTVA', ($invoice_line['invoice_row_c_vat'] * 100));

                    $TVA = $dom->createElement('TVA', $invoice_line['invoice_row_total_vat']);


                    $total_invoice_without_tva += $invoice_line['invoice_row_total_without_vat'];

                    $total_invoice_tva         += $invoice_line['invoice_row_total_vat'];

                    $total_invoice             += $invoice_line['invoice_row_total_with_vat'];


                    $continut->appendChild($linie);

                    $linie->appendChild($LinieNrCrt);

                    $linie->appendChild($Gestiune);

                    $linie->appendChild($Descriere);

                    $linie->appendChild($CodArticolFurnizor);

                    $linie->appendChild($CodArticolClient);

                    $linie->appendChild($CodBare);

                    $linie->appendChild($InformatiiSuplimentare);

                    $linie->appendChild($UM);

                    $linie->appendChild($Cantitate);

                    $linie->appendChild($Pret);

                    $linie->appendChild($Valoare);

                    $linie->appendChild($CotaTVA);

                    $linie->appendChild($TVA);


                    $i++;
                }

                $Sumar = $dom->createElement('Sumar');

                $factura->appendChild($Sumar);


                $TotalValoare = $dom->createElement('TotalValoare', $this->NumberFormat($total_invoice_without_tva));

                $TotalTVA = $dom->createElement('TotalTVA', $this->NumberFormat($total_invoice_tva));

                $Total = $dom->createElement('Total', $this->NumberFormat($total_invoice));


                $Sumar->appendChild($TotalValoare);

                $Sumar->appendChild($TotalTVA);

                $Sumar->appendChild($Total);


                $Observatii = $dom->createElement('Observatii');

                $factura->appendChild($Observatii);


                $txtObservatii = $dom->createElement('txtObservatii', '');

                $SoldClient = $dom->createElement('SoldClient', '');


                $Observatii->appendChild($txtObservatii);

                $Observatii->appendChild($SoldClient);
            }

            $dom->appendChild($facturi);

            $xml = $dom->saveXML();

            $filename = 'F_' . str_replace(" ", "", $companyDetails['company_tax_code']) . '_multiple_' . date('YmdHis') . '.xml';

            header("Content-type: text/xml");

            header("Content-Disposition: attachment;Filename=" . $filename);

            header("Pragma: no-cache");

            header("Expires: 0");


            $ifp = fopen('upload/tmp/' . $filename, 'wb');

            fwrite($ifp, $xml);

            fclose($ifp);




            if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/public/upload/tmp/' . $filename) && !empty($filename)) {

                $json['filename'] = site_url('upload/tmp/' . $filename);

                $json['tmp_filename'] = $filename;

                $json['status']   = 'success';
            } else {

                $json['status']   = 'error';
            }


            header('Content-type: application/json');
            echo json_encode($json);
        } catch (Exception $e) {
            log_message('error', 'A apărut o eroare în sagaexport_ajax: ' . $e->getMessage());
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    function NumberFormat($number)
    {

        $this->numberformat = number_format($number, 2);

        return $this->numberformat;
    }

    public function deleteTmpFile()
    {
        $filename = $this->request->getPost('filename');
        if ($filename) {
            $path = 'upload/tmp/' . $filename;
            if (file_exists($path)) {
                unlink($path);
                return $this->response->setJSON(['status' => 'success']);
            }
        }
        return $this->response->setJSON(['status' => 'error']);
    }


    function orders_server_side()
    {
        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('oh.order_head_id', 'oh.language', 'oh.order_head_id', 'pm.payment_method_code', 'c.name', 'c.email', 'oh.order_head_total_with_vat', 'oh.order_date', 'oh.status_id');
        } else {
            $aColumns = array('oh.order_head_id', 'oh.order_head_id', 'pm.payment_method_code', 'c.name', 'c.email', 'oh.order_head_total_with_vat', 'oh.order_date', 'oh.status_id');
        }


        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'oh.order_head_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['orders']['permission_r'] == 2) ? " AND oh.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';
        $cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND oh.language = "' . $_GET['select_language'] . '"' : '';


        $where = "oh.record_status_code <> 'delete' $cond_permission $cond_language";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ",os.name as status_name, os.class as status_class
                    FROM   orders_head as oh
                    LEFT JOIN customers as c ON c.customer_id = oh.customer_id
                    LEFT JOIN orders_status as os ON oh.status_id = os.status_id
                    LEFT JOIN payment_methods as pm ON pm.payment_method_id = oh.payment_method_id
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['orders']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['orders']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['orders']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-success btn-sm btn-icon ' . $permis['read'] . '" href="' . site_url('admin/orders/details/' . $result['order_head_id']) . '" ><i class="fal fa-search-plus"></i></a>
                      </div>';

            if (count($languages) > 1) {
                $row[] = ($result['language']) ? l('a-language-' . $result['language']) : '';
            }
            $row[] = '<a class="' . $permis['read'] . '" href="' . site_url('admin/orders/details/' . $result['order_head_id']) . '" >' . $this->ordersModel->SetOrderNo($result['order_head_id']) . '</a>';
            $row[] = $result['payment_method_code'];
            $row[] = $result['name'];
            $row[] = $result['email'];
            $row[] = $result['order_head_total_with_vat'];
            $row[] = (null !== $result['order_date']) ? custom_datetime($result['order_date']) : '';
            $row[] = '<span class="' . $result['status_class'] . '">' . $result['status_name'] . '</span>';

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }
}

<?php

namespace App\Models\Admin;

//require FCPATH. '../app/ThirdParty/Mpdf/vendor/autoload.php';

use \Mpdf\Mpdf;

class Orders_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'orders';
        parent::__construct($this->table);
    }

    function GetOrder($order_head_id)
    {
        $query = $this->db->query("SELECT oh.*, 
                                    ih.invoice_head_id,ih.invoice_head_date as invoice_date, 
                                    os.status_id as status_id,
                                    os.name as status_name,
                                    os.class as status_class,
                                    pm.payment_method_code,
                                    pm.payment_method_name,
                                    c.name as customer_name,
                                    c.email as customer_email,
                                    (SELECT SUM(order_row_quantity) FROM orders_rows WHERE order_row_type IN ('universal', 'td') AND order_head_id = oh.order_head_id) AS total_products,
                                    (SELECT SUM(order_row_total_with_vat) FROM orders_rows WHERE order_row_type = 'discount' AND order_head_id = oh.order_head_id) AS total_price_discount,
                                    CONCAT_WS(' ',csa.shipping_name,csa.shipping_address,d.name,cities.name,csa.shipping_postal_code,csa.shipping_email,csa.shipping_phone) as shipping_address_concatenate,
                                    CONCAT_WS(' ',cba.billing_alias,cba.billing_name,cba.billing_company,cba.billing_tax_code,cba.billing_trade_register,cba.billing_address,d2.name,cities2.name,cba.billing_postal_code,cba.billing_email,cba.billing_phone) as billing_address_concatenate,
                                    awb.awb as awb,
                                    awb.record_insert_date as awb_date
                                FROM orders_head as oh 
                                LEFT JOIN orders_status as os ON oh.status_id = os.status_id
                                LEFT JOIN payment_methods as pm ON oh.payment_method_id = pm.payment_method_id
                                LEFT JOIN customers as c ON c.customer_id = oh.customer_id
                                LEFT JOIN customers_shipping_addresses as csa ON csa.shipping_id = oh.shipping_address_id
                                LEFT JOIN customers_billing_addresses as cba ON cba.billing_id = oh.billing_address_id
                                LEFT JOIN addresses_districts as d ON csa.shipping_district_id = d.district_id
                                LEFT JOIN addresses_cities as cities ON csa.shipping_city_id = cities.city_id
                                LEFT JOIN addresses_districts as d2 ON cba.billing_district_id = d2.district_id
                                LEFT JOIN addresses_cities as cities2 ON cba.billing_city_id = cities2.city_id
                                LEFT JOIN invoices_head as ih ON ih.order_head_id = oh.order_head_id
                                LEFT JOIN orders_awb as awb ON oh.order_head_id = awb.order_head_id AND awb.record_status_code <> 'delete'
                                WHERE oh.order_head_id = '" . $order_head_id . "' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetBillingAddressForOrder($order_head_id)
    {
        $query = $this->db->query("SELECT cba.*, ad.name as billing_district, ac.name as billing_city, 
                                 CONCAT_WS(' ',cba.billing_alias,cba.billing_name,cba.billing_company,cba.billing_tax_code,cba.billing_trade_register,cba.billing_address,ad.name,ac.name,cba.billing_postal_code,cba.billing_email,cba.billing_phone) as billing_address_concatenate
                                 FROM customers_billing_addresses as cba
                                 LEFT JOIN addresses_districts as ad ON ad.district_id = cba.billing_district_id
                                 LEFT JOIN addresses_cities as ac ON ac.city_id = cba.billing_city_id
                                 LEFT JOIN orders_head as oh ON oh.billing_address_id = cba.billing_id
                                 WHERE (oh.order_head_id = '" . $order_head_id . "' and cba.billing_active = '1' AND cba.record_status_code <> 'delete')");
        return $query->getRowArray();
    }



    function GetOrderStatuses()
    {
        $query = $this->db->query("SELECT *
                                    FROM orders_status
                                    WHERE display = 1
                                    ORDER BY status_id ASC");
        return $query->getResultArray();
    }

    function GetOrderAwb($order_head_id)
    {
        $query = $this->db->query("SELECT oa.*,'ldcont' as supplier_name
                                    FROM orders_awb as oa                                   
                                    WHERE oa.order_head_id = '" . $order_head_id . "'
                                    AND oa.courier_id = 1
                                    AND oa.record_status_code <> 'delete'");
        return $query->getResultArray();
    }

    function GetOrderStatusDropDown($status_value)
    {
        if ($status_value <= 10) {
            $query = $this->db->query("SELECT *
                                    FROM orders_status
                                    WHERE display = 1 AND status_id <= 20
                                    ORDER BY status_id ASC");
        } else {
            $query = $this->db->query("SELECT *
                                    FROM orders_status
                                    WHERE display = 1 AND status_id >= 20
                                    ORDER BY status_id ASC");
        }
        return $query->getResultArray();
    }

    function GetOrderStatusLog($order_head_id)
    {
        $query = $this->db->query("SELECT osl.*, u.displayname, os.name as status_name
                                          FROM orders_status_log as osl
                                          LEFT JOIN users as u on osl.record_insert_user_id = u.user_id
                                          LEFT JOIN orders_status as os on osl.status_id = os.status_id
                                          WHERE osl.order_head_id = '" . $order_head_id . "'
                                          ORDER BY osl.record_insert_date DESC");
        return $query->getResultArray();
    }

    public function CheckOrderIdinInvoiceHeader($order_head_id)
    {
        $query = $this->db->query("SELECT order_head_id FROM invoices_head WHERE order_head_id = " . $order_head_id);

        return $query->getNumRows();
    }

    function SaveInvoice($order_head_id)
    {
        $customersModel = new \App\Models\Admin\Customers_model();
        $order          = $this->GetOrder($order_head_id);

        $head['order_head_id']                                  = $order_head_id;
        $head['invoice_head_date ']                             = date('Y-m-d G:i:s', time());

        $companyDetails                                         = $this->getCompanyDetails();
        $head['invoice_head_supplier_name']                     = !empty($companyDetails['company_name']) ? $companyDetails['company_name'] : '';
        $head['invoice_head_supplier_tax_code']                 = !empty($companyDetails['company_tax_code']) ? $companyDetails['company_tax_code'] : '';
        $head['invoice_head_supplier_trade_register']           = !empty($companyDetails['company_trade_register']) ? $companyDetails['company_trade_register'] : '';
        $head['invoice_head_supplier_social_center']            = !empty($companyDetails['company_social_center']) ? $companyDetails['company_social_center'] : '';
        $head['invoice_head_supplier_comercial_center']         = !empty($companyDetails['company_comercial_center']) ? $companyDetails['company_comercial_center'] : '';
        $head['invoice_head_supplier_iban']                     = !empty($companyDetails['company_iban']) ? $companyDetails['company_iban'] : '';
        $head['invoice_head_supplier_bank']                     = !empty($companyDetails['company_bank']) ? $companyDetails['company_bank'] : '';
        $head['invoice_head_supplier_social_capital']           = null;
        $head['invoice_head_supplier_phone']                    = !empty($companyDetails['company_phone']) ? $companyDetails['company_phone'] : '';
        $head['invoice_head_supplier_email']                    = !empty($companyDetails['company_email']) ? $companyDetails['company_email'] : '';
        $head['invoice_head_supplier_web']                      = null;

        $invoice_nomenclator                                    = $this->GetInvoiceNomenclator();
        $head['invoice_head_serie']                             = $invoice_nomenclator['invoice_serie'];
        $head['invoice_head_no']                                = $invoice_nomenclator['invoice_crt_no'];
        $head['invoice_head_c_vat']                             = $invoice_nomenclator['invoice_tva'];

        $customerBillingInfo                                    = $customersModel->GetCustomerBillingAddress($order['billing_address_id']);
        $head['invoice_head_type']                              = (!empty($customerBillingInfo['billing_type']) ? $customerBillingInfo['billing_type'] : '');
        $head['invoice_head_customer_name']                     = (!empty($customerBillingInfo['billing_name']) ? $customerBillingInfo['billing_name'] : '');
        $head['invoice_head_customer_cnp']                      =  null;
        $head['invoice_head_customer_company_name']             = (!empty($customerBillingInfo['billing_company']) ? $customerBillingInfo['billing_company'] : '');
        $head['invoice_head_customer_company_tax_code']         = (!empty($customerBillingInfo['billing_tax_code']) ? $customerBillingInfo['billing_tax_code'] : '');
        $head['invoice_head_customer_company_trade_register']   = (!empty($customerBillingInfo['billing_trade_register']) ? $customerBillingInfo['billing_trade_register'] : '');
        $head['invoice_head_customer_company_iban']             = null;
        $head['invoice_head_customer_company_bank']             = null;
        $head['invoice_head_customer_address']                  = (!empty($customerBillingInfo['billing_address']) ? $customerBillingInfo['billing_address'] : '');
        $head['invoice_head_customer_city']                     = (!empty($customerBillingInfo['billing_city']) ? $customerBillingInfo['billing_city'] : '');
        $head['invoice_head_customer_district']                 = (!empty($customerBillingInfo['billing_district']) ? $customerBillingInfo['billing_district'] : '');
        $head['invoice_head_customer_phone']                    = (!empty($customerBillingInfo['billing_phone']) ? $customerBillingInfo['billing_phone'] : '');

        $head['record_status_code']                             = 'insert';
        $head['record_insert_user_id']                          = takeCookie('user_id');
        $head['record_insert_date']                             = date(get_setting("mysql"), time());

        $invoice['lines']                                       = $this->GetOrderRows($order_head_id);
        $resultInvoiceLines                                     = $this->processInvoiceLines($invoice['lines'], false, 'order');

        $head['invoice_head_total_without_vat']                 = $resultInvoiceLines['total_invoice_without_vat'];
        $head['invoice_head_total_vat']                         = $resultInvoiceLines['total_invoice_vat'];
        $head['invoice_head_total_with_vat']                    = $resultInvoiceLines['total_invoice'];

        $this->db->transBegin();

        //update head
        $this->db->table('invoices_head')->insert($head);
        $invoice_head_id = $this->db->insertId();

        #dumpr($resultInvoiceLines['lines']); exit;
        foreach ($resultInvoiceLines['lines'] as $line) {

            $rows = [
                'invoice_head_id '                  => $invoice_head_id,
                'invoice_row_type'                  => $line['order_row_type'],
                'product_id'                        => $line['product_id'],
                'invoice_row_name'                  => $line['product_name'],
                'invoice_row_unit_measure'          => $line['unit_measure'],
                'invoice_row_quantity'              => $line['quantity'],
                'invoice_row_unit_price'            => $line['unit_price_without_vat'],
                'invoice_row_total_without_vat'     => $line['total_price_without_vat'],
                'invoice_row_total_vat'             => $line['vatValue'],
                'invoice_row_total_with_vat'        => $line['total_price_with_vat'],
                'invoice_row_c_vat'                 => $line['vat_rate'],
                'record_status_code'                => 'insert',
                'record_insert_user_id'             => takeCookie('user_id'),
                'record_insert_date'                => date(get_setting("mysql"), time())
            ];

            //update rows
            $this->db->table('invoices_rows')->insert($rows);
        }

        //Increment invoice no
        $data['no'] = (intval($invoice_nomenclator['invoice_crt_no']) + 1);;
        $data['no'] = $this->SetInvoiceNo($data['no']);
        #dumpr($data['no']);
        $this->db->table('invoices_nomenclator')
            ->where('invoice_crt_no', $invoice_nomenclator['invoice_crt_no'])
            ->update(array('invoice_crt_no' => $data['no']));

        #print_r($this->db->getLastQuery());
        #$this->db->transRollback();
        #exit;
        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'invoice_id' => $invoice_head_id);
        }
    }

    public function UpdateStatusInsertLog($orderId, $statusId)
    {
        $data = [
            'status_id'                           => $statusId,
            'record_status_code'                  => 'update',
            'record_update_user_id'               => takeCookie('user_id'),
            'record_update_date'                  => date(get_setting("mysql"), time())
        ];

        $data_db = [
            'order_head_id'                 => $orderId,
            'status_id'                     => $statusId,
            'record_status_code'            => 'insert',
            'record_insert_user_id'         => takeCookie('user_id'),
            'record_insert_date'            => date(get_setting("mysql"), time())
        ];

        $this->db->transBegin();

        $this->db->table('orders_head')->where('order_head_id', $orderId)->update($data);

        $this->db->table('orders_status_log')->insert($data_db);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['error' => 1, 'error_message' => $this->db->error()];
        } else {
            $this->db->transCommit();
            return ['error' => 0];
        }
    }

    public function insertAWB($data)
    {
        return $this->db->table('orders_awb')->insert($data);
    }

    public function updateAWB($order_awb_id, $data)
    {
        return $this->db->table('orders_awb')
            ->where('order_awb_id', $order_awb_id)
            ->update($data);
    }

    function InsertOrderStatusLog($order_head_id, $status_id)
    {
        $data_db = [
            'order_id'                      => $order_head_id,
            'status_id'                     => $status_id,
            'record_status_code'            => 'insert',
            'record_insert_user_id'         => takeCookie('user_id'),
            'record_insert_date'            => date(get_setting("mysql"), time())
        ];

        $osl = $this->db->prefixTable('orders_status_log');

        $this->db->table($osl)->insert($data_db);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return $db_error;
        else return false;
    }

    function GetOrderRows($order_head_id)
    {
        $query = $this->db->query("SELECT o_r.*,pi.name as name,p.code,pi.name as sku,'ldcont' as supplier_name
                                           FROM orders_rows as o_r
                                           LEFT JOIN products as p ON p.product_id = o_r.product_id AND o_r.order_row_type = 'universal'
                                           LEFT JOIN products_info as pi ON p.product_id = pi.product_id AND pi.language = '" . get_setting('app_language') . "'
                                           
                                  WHERE (o_r.order_head_id = '" . $order_head_id . "' AND o_r.record_status_code <> 'delete')");
        return $query->getResultArray();
    }

    function SetOrderNo($no)
    {
        if ($no < 10)                          $this->no = '00000' . $no;
        if ($no >= 10 && $no < 100)            $this->no = '0000' . $no;
        if ($no >= 100 && $no < 1000)          $this->no = '000' . $no;
        if ($no >= 1000 && $no < 10000)        $this->no = '00' . $no;
        if ($no >= 10000 && $no < 100000)      $this->no = '0' . $no;
        if ($no >= 100000)    $this->no = $no;
        return $this->no;
    }

    public function getCompanyDetails()
    {

        $query = $this->db->query("SELECT s.settings_name, si.settings_value, si.language
                                    FROM settings AS s
                                    JOIN settings_info AS si ON s.settings_id = si.settings_id
                                    WHERE s.settings_name LIKE 'company_%' ");

        $results = $query->getResultArray();

        $companyDetails = [];
        foreach ($results as $result) {
            $companyDetails[$result['settings_name']] = $result['settings_value'];
        }
        return $companyDetails;
    }

    function GetInvoiceNomenclator()
    {
        $query = $this->db->query("SELECT * FROM invoices_nomenclator LIMIT 0,1");
        return $query->getRowArray();
    }

    private function FormatText($sir, $lungime)
    {
        return wordwrap($sir, $lungime, "\n");
    }

    function ReplaceDiacritics($text)
    {
        $original = array("\xC4\x82", "\xC4\x83", "\xC3\x82", "\xC3\xA2", "\xC3\x8E", "\xC3\xAE", "\xC8\x98", "\xC8\x99", "\xC8\x9A", "\xC8\x9B", "\xC5\x9E", "\xC5\x9F", "\xC5\xA2", "\xC5\xA3", "&icirc;", "&acirc;", "&nbsp;", "&Icirc;", "&quot;");
        $new = array("A", "a", "A", "a", "I", "i", "S", "s", "T", "t", "S", "s", "T", "t", "i", "a", " ", "I", "'");
        return str_replace($original, $new, $text);
    }

    private function SetInvoiceNo($no)
    {
        if ($no < 10)                          $this->no = '00000' . $no;
        if ($no >= 10 && $no < 100)            $this->no = '0000' . $no;
        if ($no >= 100 && $no < 1000)          $this->no = '000' . $no;
        if ($no >= 1000 && $no < 10000)        $this->no = '00' . $no;
        if ($no >= 10000 && $no < 100000)      $this->no = '0' . $no;
        if ($no >= 100000 && $no < 1000000)    $this->no = $no;
        return $this->no;
    }

    public function IncrementInvoiceCrtNo($no)
    {
        $data['no'] = (intval($no) + 1);
        $data['no'] = $this->SetInvoiceNo($data['no']);

        $this->db->table('invoices_nomenclator')->set('invoice_crt_no', $data['no'])->update();
    }

    function calculateUnitPriceWithoutVat(float $unitPriceWithVat, float $vatRate): float
    {
        return $unitPriceWithVat / (1 + $vatRate);
    }

    public function processInvoiceLines($invoices, $formatNumbers = true, $type = null)
    {

        $total_invoice_without_vat  = 0;
        $total_invoice_vat          = 0;
        $total_invoice              = 0;
        $unit_measure               = l('a-invoice-line-unit-measure');
        $i = 1;
        $processed_lines = [];

        $invoice['invoice_nomenclator'] = $this->GetInvoiceNomenclator();

        foreach ($invoices as $line) {

            //$unit_price_without_vat  = calculateUnitPriceWithoutVat($line['unit_price'], $line['vat_rate']);
            //$total_price_without_vat = ($unit_price_without_vat * $line['quantity']);
            //$vatValue = ($line['total_price'] - $total_price_without_vat);

            $line['unit_measure']               = $unit_measure;
            $line['index']                      = $i;
            $line['product_name']               = ($type == 'order') ? 'Servicii contabilitate - ' . $line['order_row_name'] : 'Servicii contabilitate - ' . $line['invoice_row_name'];
            $line['quantity']                   = ($type == 'order') ? $line['order_row_quantity'] : $line['invoice_row_quantity'];
            $line['vat_rate']                   = ($type == 'order') ? $line['order_row_c_vat'] : $line['invoice_row_c_vat'];

            if ($formatNumbers) {
                $line['unit_price_without_vat']     = ($type == 'order') ? number_format_custom($line['order_row_unit_price'] / (1 + $line['order_row_c_vat'])) : number_format_custom($line['invoice_row_unit_price'] / (1 + $line['invoice_row_c_vat']));
                $line['total_price_without_vat']    = ($type == 'order') ? number_format_custom($line['order_row_total_without_vat']) : number_format_custom($line['invoice_row_total_without_vat']);
                $line['vatValue']                   = ($type == 'order') ? number_format_custom($line['order_row_total_vat']) : number_format_custom($line['invoice_row_total_vat']);
                $line['total_price_with_vat']       = ($type == 'order') ? number_format_custom($line['order_row_total_with_vat']) : number_format_custom($line['invoice_row_total_with_vat']);
            } else {
                $line['unit_price_without_vat']     = ($type == 'order') ? ($line['order_row_unit_price'] / (1 + $line['order_row_c_vat'])) : ($line['invoice_row_unit_price'] / (1 + $line['invoice_row_c_vat']));
                $line['total_price_without_vat']    = ($type == 'order') ? $line['order_row_total_without_vat'] : $line['invoice_row_total_without_vat'];
                $line['vatValue']                   = ($type == 'order') ? $line['order_row_total_vat'] : $line['invoice_row_total_vat'];
                $line['total_price_with_vat']       = ($type == 'order') ? $line['order_row_total_with_vat'] : $line['invoice_row_total_with_vat'];
            }

            $total_invoice_without_vat += ($type == 'order') ? $line['order_row_total_without_vat'] : $line['invoice_row_total_without_vat'];
            $total_invoice_vat         += ($type == 'order') ? $line['order_row_total_vat'] : $line['invoice_row_total_vat'];
            $total_invoice             += ($type == 'order') ? $line['order_row_total_with_vat'] : $line['invoice_row_total_with_vat'];

            $processed_lines[$i] = $line;

            $i++;
        }

        $invoiceLines = $processed_lines;

        if ($formatNumbers) {
            return [
                'lines' => $invoiceLines,
                'total_invoice_without_vat' => number_format_custom($total_invoice_without_vat),
                'total_invoice_vat' => number_format_custom($total_invoice_vat),
                'total_invoice' => number_format_custom($total_invoice)
            ];
        } else {
            return [
                'lines' => $invoiceLines,
                'total_invoice_without_vat' => $total_invoice_without_vat,
                'total_invoice_vat' => $total_invoice_vat,
                'total_invoice' => $total_invoice
            ];
        }
    }

    public function getInvoicesByDateRange($startDate, $endDate)
    {

        $sql = "SELECT * FROM invoices_head WHERE invoice_head_date >= ? AND invoice_head_date <= ?";

        $query = $this->db->query($sql, [$startDate, $endDate]);

        return $query->getResultArray();
    }

    public function GetInvoiceHeadByInvoiceHeadId($invoice_head_id)
    {
        return $this->db->table('invoices_head')->where('invoice_head_id', $invoice_head_id)->get()->getRowArray();
    }

    public function GetInvoiceRows($invoice_head_id)
    {
        return $this->db->table('invoices_rows')->where('invoice_head_id', $invoice_head_id)->get()->getResultArray();
    }

    function createInvoicePdf($invoice_head_id, $output = null, $check_personal = null)
    {
        $head = $this->GetInvoiceHeadByInvoiceHeadId($invoice_head_id);
        $rows = $this->GetInvoiceRows($invoice_head_id);

        $invoice['header']['series_number_and_date'] = parse_text(l('a-invoice-series-number-and-date'), array('series' => $head['invoice_head_serie'], 'invoice_no' => $head['invoice_head_no'], 'invoice_date' => date('d-m-Y', strtotime($head['invoice_head_date']))));
        $invoice['header']['vat_message']            = parse_text(l('a-invoice-vat-message'), array('invoice_vat' => number_format(($head['invoice_head_c_vat'] * 100), 0)));

        $invoice['header']['title'] =  strtoupper(l('a-invoice'));
        $invoice['header']['logo']  =  $_SERVER['DOCUMENT_ROOT'] . '/assets/admin/img/invoice_logo.png';

        $invoice['header']['invoice_type']                              = (!empty($head['invoice_head_type']) ? $head['invoice_head_type'] : '');
        $invoice['header']['invoice_customer_name']                     = (!empty($head['invoice_head_customer_name']) ? $head['invoice_head_customer_name'] : '');
        $invoice['header']['invoice_customer_cnp']                      =  '';
        $invoice['header']['invoice_customer_company_name']             = (!empty($head['invoice_head_customer_company_name']) ? $head['invoice_head_customer_company_name'] : '');
        $invoice['header']['invoice_customer_company_tax_code']         = (!empty($head['invoice_head_customer_company_tax_code']) ? $head['invoice_head_customer_company_tax_code'] : '');
        $invoice['header']['invoice_customer_company_trade_register']   = (!empty($head['invoice_head_customer_company_trade_register']) ? $head['invoice_head_customer_company_trade_register'] : '');
        $invoice['header']['invoice_customer_company_iban']             = (!empty($head['invoice_head_customer_company_iban']) ? $head['invoice_head_customer_company_iban'] : '');
        $invoice['header']['invoice_customer_company_bank']             = (!empty($head['invoice_head_customer_company_bank']) ? $head['invoice_head_customer_company_bank'] : '');
        $invoice['header']['invoice_customer_address']                  = (!empty($head['invoice_head_customer_address']) ? $head['invoice_head_customer_address'] : '');
        $invoice['header']['invoice_customer_city']                     = (!empty($head['invoice_head_customer_city']) ? $head['invoice_head_customer_city'] : '');
        $invoice['header']['invoice_customer_district']                 = (!empty($head['invoice_head_customer_district']) ? $head['invoice_head_customer_district'] : '');
        $invoice['header']['invoice_customer_phone']                    = (!empty($head['invoice_head_customer_phone']) ? $head['invoice_head_customer_phone'] : '');

        $invoice['header']['invoice_supplier_name']             = !empty($head['invoice_head_supplier_name']) ? $head['invoice_head_supplier_name'] : '';
        $invoice['header']['invoice_supplier_tax_code']         = !empty($head['invoice_head_supplier_tax_code']) ? $head['invoice_head_supplier_tax_code'] : '';
        $invoice['header']['invoice_supplier_trade_register']   = !empty($head['invoice_head_supplier_trade_register']) ? $head['invoice_head_supplier_trade_register'] : '';
        $invoice['header']['invoice_supplier_social_center']    = !empty($head['invoice_head_supplier_social_center']) ? $head['invoice_head_supplier_social_center'] : '';
        $invoice['header']['invoice_supplier_comercial_center'] = !empty($head['invoice_head_supplier_comercial_center']) ? $head['invoice_head_supplier_comercial_center'] : '';
        $invoice['header']['invoice_supplier_iban']             = !empty($head['invoice_head_supplier_iban']) ? $head['invoice_head_supplier_iban'] : '';
        $invoice['header']['invoice_supplier_bank']             = !empty($head['invoice_head_supplier_bank']) ? $head['invoice_head_supplier_bank'] : '';
        $invoice['header']['invoice_supplier_social_capital']   = !empty($head['invoice_head_supplier_social_capital']) ? $head['invoice_head_supplier_social_capital'] : '';
        $invoice['header']['invoice_supplier_phone']            = !empty($head['invoice_head_supplier_phone']) ? $head['invoice_head_supplier_phone'] : '';
        $invoice['header']['invoice_supplier_email']            = !empty($head['invoice_head_supplier_email']) ? $head['invoice_head_supplier_email'] : '';
        $invoice['header']['invoice_supplier_web']              = !empty($head['invoice_head_supplier_web']) ? $head['invoice_head_supplier_web'] : '';

        $invoice['total']['total_invoice_without_vat']          = number_format_custom($head['invoice_head_total_without_vat']);
        $invoice['total']['total_invoice_vat']                  = number_format_custom($head['invoice_head_total_vat']);
        $invoice['total']['total_invoice']                      = number_format_custom($head['invoice_head_total_with_vat']);

        $i = 1;
        $formattedData = [];
        foreach ($rows as $row) {

            $line['product_name']               = $row['invoice_row_name'];
            $line['quantity']                   = $row['invoice_row_quantity'];
            $line['unit_measure']               = $row['invoice_row_unit_measure'];
            $line['index']                      = $i;
            $line['unit_price_without_vat']     = number_format_custom($row['invoice_row_unit_price']);
            $line['total_price_without_vat']    = number_format_custom($row['invoice_row_total_without_vat']);
            $line['vatValue']                   = number_format_custom($row['invoice_row_total_vat']);
            $line['total_price_with_vat']       = number_format_custom($row['invoice_row_total_with_vat']);

            array_push($formattedData, $line);
        }

        $invoice['lines'] = $formattedData;
        #dump_exit($invoice);
        $mpdf_options = [
            'mode' => 'utf-8',
            'format' => [210, 297],
            'orientation' => 'P',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'margin_header' => 5,
            'margin_footer' => 5,
        ];

        $mpdf = new Mpdf($mpdf_options);

        $html = view('admin/orders/pdf', $invoice);

        #dumpr_exit($html);

        $mpdf->AddPage('P');
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML($html);
        $mpdf->Output();

        exit;
    }

    function createInvoiceProformaPdf($order_head_id, $output = null, $check_personal = null)
    {

        $customersModel = new \App\Models\Admin\Customers_model();

        $data['order']              = $this->GetOrder($order_head_id);
        //dump_exit($data['order']);

        $invoice['header']['series_number_and_date'] = parse_text(l('a-invoice-proforma-number-and-date'), array('invoice_no' => $this->SetInvoiceNo($order_head_id), 'invoice_date' => date('d-m-Y', strtotime($data['order']['order_date']))));

        $invoice['invoice_nomenclator'] = $this->GetInvoiceNomenclator();

        $invoice['header']['vat_message']            = parse_text(l('a-invoice-vat-message'), array('invoice_vat' => number_format(($invoice['invoice_nomenclator']['invoice_tva'] * 100), 0)));

        $invoice['header']['title'] =  strtoupper(l('a-proforma-invoice'));
        $invoice['header']['logo']  =  $_SERVER['DOCUMENT_ROOT'] . '/assets/admin/img/invoice_logo.png';

        $customerBillingInfo        = $customersModel->GetCustomerBillingAddress($data['order']['billing_address_id']);
        $invoice['header']['invoice_type']                              = (!empty($customerBillingInfo['billing_type']) ? $customerBillingInfo['billing_type'] : '');
        $invoice['header']['invoice_customer_name']                     = (!empty($customerBillingInfo['billing_name']) ? $customerBillingInfo['billing_name'] : '');
        $invoice['header']['invoice_customer_cnp']                      =  '';
        $invoice['header']['invoice_customer_company_name']             = (!empty($customerBillingInfo['billing_company']) ? $customerBillingInfo['billing_company'] : '');
        $invoice['header']['invoice_customer_company_tax_code']         = (!empty($customerBillingInfo['billing_tax_code']) ? $customerBillingInfo['billing_tax_code'] : '');
        $invoice['header']['invoice_customer_company_trade_register']   = (!empty($customerBillingInfo['billing_trade_register']) ? $customerBillingInfo['billing_trade_register'] : '');
        $invoice['header']['invoice_customer_company_iban']             = '';
        $invoice['header']['invoice_customer_company_bank']             = '';
        $invoice['header']['invoice_customer_address']                  = (!empty($customerBillingInfo['billing_address']) ? $customerBillingInfo['billing_address'] : '');
        $invoice['header']['invoice_customer_city']                     = (!empty($customerBillingInfo['billing_city']) ? $customerBillingInfo['billing_city'] : '');
        $invoice['header']['invoice_customer_district']                 = (!empty($customerBillingInfo['billing_district']) ? $customerBillingInfo['billing_district'] : '');
        $invoice['header']['invoice_customer_postal_code']              = (!empty($customerBillingInfo['billing_postal_code']) ? $customerBillingInfo['billing_postal_code'] : '');
        $invoice['header']['invoice_customer_email']                    = (!empty($customerBillingInfo['billing_email']) ? $customerBillingInfo['billing_email'] : '');
        $invoice['header']['invoice_customer_phone']                    = (!empty($customerBillingInfo['billing_phone']) ? $customerBillingInfo['billing_phone'] : '');

        $companyDetails             = $this->getCompanyDetails();
        $invoice['header']['invoice_supplier_name']             = !empty($companyDetails['company_name']) ? $companyDetails['company_name'] : '';
        $invoice['header']['invoice_supplier_tax_code']         = !empty($companyDetails['company_tax_code']) ? $companyDetails['company_tax_code'] : '';
        $invoice['header']['invoice_supplier_trade_register']   = !empty($companyDetails['company_trade_register']) ? $companyDetails['company_trade_register'] : '';
        $invoice['header']['invoice_supplier_social_center']    = !empty($companyDetails['company_social_center']) ? $companyDetails['company_social_center'] : '';
        $invoice['header']['invoice_supplier_comercial_center'] = !empty($companyDetails['company_comercial_center']) ? $companyDetails['company_comercial_center'] : '';
        $invoice['header']['invoice_supplier_iban']             = !empty($companyDetails['company_iban']) ? $companyDetails['company_iban'] : '';
        $invoice['header']['invoice_supplier_bank']             = !empty($companyDetails['company_bank']) ? $companyDetails['company_bank'] : '';
        $invoice['header']['invoice_supplier_social_capital']   = '';
        $invoice['header']['invoice_supplier_phone']            = !empty($companyDetails['company_phone']) ? $companyDetails['company_phone'] : '';
        $invoice['header']['invoice_supplier_email']            = !empty($companyDetails['company_email']) ? $companyDetails['company_email'] : '';
        $invoice['header']['invoice_supplier_web']              = '';

        $invoice['lines'] = $this->GetOrderRows($order_head_id);
        $resultInvoiceLines = $this->processInvoiceLines($invoice['lines'], true, 'order');

        $invoice['lines'] = $resultInvoiceLines['lines'];

        $invoice['total']['total_invoice_without_vat']  = $resultInvoiceLines['total_invoice_without_vat'];
        $invoice['total']['total_invoice_vat']          = $resultInvoiceLines['total_invoice_vat'];
        $invoice['total']['total_invoice']              = $resultInvoiceLines['total_invoice'];

        #dump_exit($invoice);

        $mpdf_options = [
            'mode' => 'utf-8',
            'format' => [210, 297],
            'orientation' => 'P',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'margin_header' => 5,
            'margin_footer' => 5,
        ];

        $mpdf = new Mpdf($mpdf_options);

        $html = view('admin/orders/pdf', $invoice);

        #dumpr_exit($html);

        $mpdf->AddPage('P');
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML($html);
        $mpdf->Output();

        exit;
    }

    function SendOrderToFGO($order_head_id)
    {
        $data['order']   = $this->GetOrder($order_head_id);
        $data['billing'] = $this->GetBillingAddressForOrder($order_head_id);
        $data['products'] = $this->GetOrderRows($order_head_id);

        // echo "<pre>";
        // print_r($data['billing']);
        // echo "</pre>";
        // exit;

        $codUnic = "44927964";
        // $SecretKey = "7820BA8F150E5EDF963ADA2263A1819A"; //test
        $SecretKey = "A2A8EDBA0703970B04940B37662A08A4"; //prod
        $clientDenumire = ($data['billing']['billing_type'] == 'individual') ? $data['billing']['billing_name'] : $data['billing']['billing_company'];
        // echo "<pre>";
        // print_r($clientDenumire);
        // echo "</pre>";
        // exit;

        $hash = strtoupper(SHA1($codUnic . $SecretKey . $clientDenumire));

        // $url = 'https://api-testuat.fgo.ro/v1/factura/emitere'; //test
        $url = 'https://api.fgo.ro/v1/factura/emitere'; //prod
        $requestData = array(
            'CodUnic' => $codUnic,
            'Hash' => $hash,
            // 'Serie' => 'LDC', //test
            'Serie' => 'LDC', //prod
            'Client[Denumire]' => $clientDenumire,
            'Client[CodUnic]' => ($data['billing']['billing_type'] == 'individual') ? '' : $data['billing']['billing_tax_code'],
            'Client[Tip]' => ($data['billing']['billing_type'] == 'individual') ? 'PF' : 'PJ',
            'Client[NrRegCom]' => ($data['billing']['billing_type'] == 'legal') ? $data['billing']['billing_trade_register'] : '',
            'Client[Judet]' => $data['billing']['billing_district'],
            'Client[Localitate]' => $data['billing']['billing_city'],
            'Client[Adresa]' => $data['billing']['billing_address'],
            'Client[Tara]' => 'RO',
            //'Text' => 'Nume Delegat',
            'Explicatii' => 'Comanda ' . $order_head_id,
            'Valuta' => 'RON',
            'TipFactura' => 'Factura',
            'PlatformaUrl' => base_url(),
        );

        //data emitere;
        if (!empty($data['order']['invoice_date'])) {
            $requestData['DataEmitere'] = date("Y-m-d", strtotime($data['order']['invoice_date']));
        }

        if (!empty($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $index => $product) {
                $requestData["Continut[{$index}][Denumire]"] = 'Servicii contabilitate - ' . $product['order_row_name'];
                $requestData["Continut[{$index}][PretUnitar]"] = number_format(($product['order_row_unit_price'] / (1 + $product['order_row_c_vat'])), 2, '.', '');
                $requestData["Continut[{$index}][UM]"] = 'buc'; // Po?i schimba daca ai alta unitate de masura
                $requestData["Continut[{$index}][NrProduse]"] = $product['order_row_quantity'];
                $requestData["Continut[{$index}][CotaTVA]"] = $product['order_row_c_vat'] * 100; // Convertim �n procent (ex: 0.19 -> 19)
            }
        }

        // echo '<pre>';
        // print_r($requestData);
        // echo '</pre>';
        // exit;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($requestData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
            'User-Agent: Mozilla/5.0'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);



        // Verificam raspunsul HTTP
        if ($httpCode !== 200) {
            return [
                'status' => 'error',
                'invoice_fgo_url' => null,
                'message' => "Eroare HTTP: $httpCode"
            ];
        }

        // Decodificare JSON
        $data = json_decode($response, true);
        //echo "<pre>";
        //print_r($data);
        //echo "</pre>";
        //exit;

        if (!isset($data['Success']) || !$data['Success']) {
            return [
                'status' => 'error',
                'invoice_fgo_url' => null,
                'message' => $data['Message'] ?? 'Eroare necunoscuta'
            ];
        }

        // Returnare succes
        return [
            'status' => 'success',
            'invoice_fgo_url' => $data['Factura']['Link'] ?? null
        ];
    }
}

<?php

namespace App\Models\Admin;

class Configurations_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'template_email';
        parent::__construct($this->table);
    }

    function GetEmailTemplate($template_id)
    {
        $te = $this->db->prefixTable('template_email');

        $query = $this->db->query("SELECT * FROM $te WHERE $te.template_id = '".$template_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetEmailTemplateInfo($template_id){
        $tei = $this->db->prefixTable('template_email_info');

        $query = $this->db->query("SELECT * FROM $tei WHERE $tei.template_id = '".$template_id."'");
        return $query->getResultArray();
    }

    function EditEmailTemplate($template_id,$data)
    {
        $data_db = [
            #'template_name'             => $data['template_name'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->transBegin();

            $te = $this->db->prefixTable('template_email');
            $tei = $this->db->prefixTable('template_email_info');

            $this->db->table($te)->where('template_id', $template_id)->update($data_db);

            if(is_array($data['emailtemplates']) && count($data['emailtemplates']) > 0) :
                foreach($data['emailtemplates'] as $language => $product_value) :

                    $product_value['language'] = $language;
                    $product_value['template_id'] = $template_id;

                    if(row_exists($tei,"language = '$language' AND template_id = '$template_id'"))
                        $this->db->table($tei)->where('template_id', $template_id)->where('language', $language)->update($product_value);
                    else
                        $this->db->table($tei)->insert($product_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '','template_id' => $template_id );
        }
    }

    function EditAliasCategory($id, $data){
        $data_db = [
            'substitute_category_id'            => $data['substitute_category_id']
        ];
        $this->db->transBegin();

        $this->db->table('alias_categories')->where('id', $id)->update($data_db);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    /** COUPONS */

    function GetCoupon($coupon_id)
    {
        $c = $this->db->prefixTable('coupons');

        $query = $this->db->query("SELECT * FROM $c WHERE $c.coupon_id = '".$coupon_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function AddCoupon($data)
    {
        $data_db = [
            'language'                  => $data['language'],
            'coupon_name'               => $data['coupon_name'],
            'coupon_code'               => $data['coupon_code'],
            'coupon_type'               => $data['coupon_type'],
            'coupon_discount'           => $data['coupon_discount'],
            'coupon_start_date'         => $data['coupon_start_date'],
            'coupon_end_date'           => $data['coupon_end_date'],
            'coupon_permanent'          => $data['coupon_permanent'],
            'coupon_amount'             => $data['coupon_amount'],
            'coupon_unlimited'          => $data['coupon_unlimited'],
            'active'                    => $data['active'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $c = $this->db->prefixTable('coupons');
            $this->db->table($c)->insert($data_db);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function EditCoupon($coupon_id,$data)
    {
        $data_db = [
            'language'                  => $data['language'],
            'coupon_name'               => $data['coupon_name'],
            'coupon_code'               => $data['coupon_code'],
            'coupon_type'               => $data['coupon_type'],
            'coupon_discount'           => $data['coupon_discount'],
            'coupon_start_date'         => $data['coupon_start_date'],
            'coupon_end_date'           => $data['coupon_end_date'],
            'coupon_permanent'          => $data['coupon_permanent'],
            'coupon_amount'             => $data['coupon_amount'],
            'coupon_unlimited'          => $data['coupon_unlimited'],
            'active'                    => $data['active'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $c = $this->db->prefixTable('coupons');
            $this->db->table($c)->where('coupon_id', $coupon_id)->update($data_db);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function updateSubstituteCategoryID($subcategoryName, $substituteCategoryName)
    {
        $query = $this->db->table('products_categories_info')
            ->select('category_id')
            ->where('name', $substituteCategoryName)
            ->get();

        if ($query->getNumRows() > 0) {
            $row = $query->getRow();
            $substituteCategoryID = $row->category_id;


        }
    }

    function GetAliasCategory($id)
    {
        $ac = $this->db->prefixTable('alias_categories');
        $pci = $this->db->prefixTable('products_categories_info');

        $query = $this->db->query("SELECT $ac.*,$pci.category_id, $pci.name as category_name 
                                    FROM $ac 
                                    LEFT JOIN $pci ON $pci.category_id = $ac.substitute_category_id
                                    WHERE $ac.id = '".$id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    /** Suppliers */
    function GetSupplier($supplier_id)
    {
        $s = $this->db->prefixTable('suppliers');

        $query = $this->db->query("SELECT * FROM $s WHERE $s.supplier_id = '".$supplier_id."' LIMIT 0,1");
        return $query->getRowArray();
    }


    function EditSupplier($supplier_id,$data) {

        $this->db->transBegin();

        $this->db->table('suppliers')->where('supplier_id', $supplier_id)->update($data);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }


}
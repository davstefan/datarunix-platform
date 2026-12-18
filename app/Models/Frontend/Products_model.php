<?php

namespace App\Models\Frontend;

class Products_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'products';
        parent::__construct($this->table);
    }

    public function GetProducts($lang = null)
    {
        $builder = $this->db->table('products as p');
        $builder->select('p.*, pi.*, ai.name as application_name');

        $builder->join('products_info as pi', 'pi.product_id = p.product_id AND pi.language = ' . $this->db->escape($lang), 'left');
        $builder->join('applications_info as ai', 'ai.application_id = p.application_id AND ai.language = ' . $this->db->escape($lang), 'left');

        $builder->where('p.record_status_code <>', 'delete');
        $builder->where('p.active', '1');
        $builder->orderBy('p.product_id', 'ASC');


        $query = $builder->get();
        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return $this->db->error();
        else return $query->getResultArray();
    }
}

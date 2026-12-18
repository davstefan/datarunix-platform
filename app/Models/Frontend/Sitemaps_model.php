<?php

namespace App\Models\Frontend;

class Sitemaps_model extends Crud_model
{

   protected $table = null;

   function __construct()
   {
      $this->table = 'products';
      parent::__construct($this->table);
   }

   /*********pages*********/
   function GetListPages()
   {
      // db_date = real change date of the page record (pages.record_update_date, else its creation date)
      $query = $this->db->query("SELECT p.page_id, p.category_id,
                                       pi.url,
                                       DATE(COALESCE(p.record_update_date, p.record_insert_date)) AS db_date
                                FROM pages AS p
                                LEFT JOIN pages_info AS pi 
                                    ON pi.page_id = p.page_id 
                                    AND pi.language = '" . get_setting('app_language') . "'
                                WHERE p.record_status_code <> 'delete' 
                                 
                                  AND p.active = '1'
                                ORDER BY p.page_id ASC");

      $db_error = $this->db->error();
      if ($db_error['code'] > 0) return $this->db->error();
      else return $query->getResultArray();
   }

   public function GetListProducts()
   {
      $query = $this->db->query("SELECT p.product_id, pi.name, pi.url
                                      FROM products as p
                                      LEFT JOIN products_info as pi ON pi.product_id = p.product_id AND pi.language = '" . get_setting('app_language') . "'
                                      WHERE (p.active = '1' AND p.record_status_code <> 'delete')
                                      ORDER BY p.product_id ASC");
      $db_error = $this->db->error();
      if ($db_error['code'] > 0) return $this->db->error();
      else return $query->getResultArray();
   }
}

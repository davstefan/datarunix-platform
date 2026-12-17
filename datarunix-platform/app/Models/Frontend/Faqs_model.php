<?php

namespace App\Models\Frontend;

class Faqs_model extends Crud_model
{

   protected $table = null;

   function __construct()
   {
      $this->table = 'faqs';
      parent::__construct($this->table);
   }



   public function GetFaqs($lang = null)
   {
      $builder = $this->db->table('faqs as f');
      // category: 1-5 (titles f-faq-cat-N, FAQ page); show_home: the questions of the home page section
      $builder->select('f.faq_id,f.position, f.category, f.show_home, fi.title, fi.description');

      $builder->join('faqs_info as fi', 'fi.faq_id = f.faq_id AND fi.language = ' . $this->db->escape($lang), 'left');

      $builder->where('f.record_status_code <>', 'delete');
      $builder->where('f.active', '1');

      $builder->orderBy('f.position', 'ASC');


      $query = $builder->get();
      $db_error = $this->db->error();
      if ($db_error['code'] > 0) return $this->db->error();
      else return $query->getResultArray();
   }
}

<?php

namespace App\Models\Frontend;

class Pages_model extends Crud_model
{

   protected $table = null;

   function __construct()
   {
      $this->table = 'pages';
      parent::__construct($this->table);
   }


   public function GetPage($url, $lang = null)
   {
      $langs = get_setting('app_settings_languages');

      $builder = $this->db->table('pages as p');
      $builder->select('p.*, pi.*, 
                      (SELECT COUNT(c.comment_id) FROM comments as c WHERE c.file_id = p.page_id AND c.active = 1 AND c.type = 2 AND c.language = ' . $this->db->escape($lang) . ') as no_comments');

      // Join dinamic pentru fiecare limbă
      if (is_array($langs) && count($langs) > 0) {
         foreach ($langs as $l => $val) {
            $builder->select('pi_' . $l . '.url as url_' . $l);
            $builder->join('pages_info as pi_' . $l, 'pi_' . $l . '.page_id = p.page_id AND pi_' . $l . '.language = ' . $this->db->escape($l), 'left');
         }
      }

      // Join static pentru limba curentă
      $builder->join('pages_info as pi', 'pi.page_id = p.page_id AND pi.language = ' . $this->db->escape($lang), 'left');

      $builder->where('p.record_status_code <>', 'delete');
      $builder->where('p.active', '1');
      $builder->where('pi.url', $url);

      $query = $builder->get();
      $db_error = $this->db->error();
      if ($db_error['code'] > 0) return $this->db->error();
      else return $query->getRowArray();
   }






   public function GetPages($category_id, $limits, $lang = null)
   {
      $langs = get_setting('app_settings_languages');

      $builder = $this->db->table('pages as p');
      $builder->select('p.page_id, p.category_id, p.views, pi.name, pi.description, pi.url, pi.additional_info,
                      pci.url as url_category, pci.name as name_category');

      // Join dinamic pentru fiecare limbă
      if (is_array($langs) && count($langs) > 0) {
         foreach ($langs as $l => $val) {
            $builder->select('pi_' . $l . '.url as url_' . $l);
            $builder->join('pages_info as pi_' . $l, 'pi_' . $l . '.page_id = p.page_id AND pi_' . $l . '.language = ' . $this->db->escape($l), 'left');
         }
      }

      // Join static pentru limba curentă
      $builder->join('pages_info as pi', 'pi.page_id = p.page_id AND pi.language = ' . $this->db->escape($lang), 'left');
      $builder->join('pages_categories as pc', 'pc.category_id = p.category_id', 'left');
      $builder->join('pages_categories_info as pci', 'pci.category_id = pc.category_id AND pci.language = ' . $this->db->escape($lang), 'left');

      $builder->where('p.record_status_code <>', 'delete');
      $builder->where('p.active', '1');
      $builder->where('p.category_id', $category_id);
      $builder->orderBy('p.page_id', 'DESC');
      $builder->limit($limits, 0);

      $query = $builder->get();
      $db_error = $this->db->error();
      if ($db_error['code'] > 0) return $this->db->error();
      else return $query->getResultArray();
   }


   public function GetPageImages($page_id)
   {
      $builder = $this->db->table('pages_has_images as phi');
      $builder->select('*');
      $builder->where('phi.page_id', $page_id);

      $query = $builder->get();
      $db_error = $this->db->error();
      if ($db_error['code'] > 0) {
         return $this->db->error();
      } else {
         return $query->getResultArray();
      }
   }
}

<?php

namespace App\Models\Frontend;

class Settings_model extends Crud_model
{

  protected $table = null;

  function __construct()
  {
    $this->table = 'settings';
    parent::__construct($this->table);
  }


  /**
   * Every setting by name, in $language (the page's language); a setting with no text in that language (e.g. the
   * social links, kept only in Romanian) falls back to the site's default language. Without $language: the default.
   */
  function GetAllSettingsValue($language = null)
  {
    $default = (string)get_setting('app_language');
    $language = $language ? (string)$language : $default;
    $query = $this->db->query("SELECT s.settings_name,
                                        COALESCE(NULLIF(sl.settings_value, ''), sd.settings_value) AS settings_value
                                        FROM settings as s
                                        LEFT JOIN settings_info as sl ON sl.settings_id = s.settings_id AND sl.language = ?
                                        LEFT JOIN settings_info as sd ON sd.settings_id = s.settings_id AND sd.language = ?
                                        WHERE (s.record_status_code <> 'delete' AND s.settings_name != '')
                                        ORDER BY s.settings_id ASC", [$language, $default]);
    $data = [];
    foreach ($query->getResultArray() as $setting) :
      $data[$setting['settings_name']] = $setting['settings_value'];
    endforeach;

    return $data;
  }


  public function GetMenus($lang = null)
  {

    $builder = $this->db->table('menus as m');
    $builder->select('mi.menu_id, m.parent_id, m.type, m.icon, m.img, mi.name, m.position, mi.url');
    $builder->join('menus_info as mi', 'mi.menu_id = m.menu_id AND mi.language = ' . $this->db->escape($lang), 'left');
    $builder->where('m.active', '1');
    // $builder->where('mi.language', $lang);
    $builder->where('m.record_status_code <>', 'delete');
    $builder->orderBy('m.position', 'ASC');

    // Executarea interogarii
    $query = $builder->get();
    $menuItems = $query->getResultArray();
    // echo "<pre>";
    // print_r($menuItems);
    // echo "</pre>";
    // exit;
    $menu = [];
    $menu['top'] = [];
    $menu['sidebar'] = [];
    foreach ($menuItems as $item) {
      $menuId = $item['menu_id'];
      $parentId = $item['parent_id'];
      $type = $item['type'];

      if ($parentId === null) {
        $item['max_levels'] = $this->getMaxLevels($menuItems, $menuId); // Adaugam informatia despre numarul maxim de nivele pentru meniul curent
        $item['child_count'] = 0; // Initializati numarul de copii pentru meniul curent
        $menu[$type][$menuId] = $item;
        $childNo = 1; // Initializati numarul de copii
        $this->addChildren($menu[$type][$menuId], $menuItems, $childNo, 1); // Incepem de la nivelul 1
      }
    }

    return $menu;
  }
  private function addChildren(&$parentItem, $menuItems, &$childNo, $level)
  {
    $menuId = $parentItem['menu_id'];

    foreach ($menuItems as $item) {
      $itemId = $item['menu_id'];
      $itemParentId = $item['parent_id'];

      if ($itemParentId === $menuId) {
        $childItem = $item;
        $childItem['max_levels'] = $this->getMaxLevels($menuItems, $itemId);
        $childItem['child'] = [];
        $childItem['child_count'] = 0; // Inițializați numărul de copii pentru fiecare copil
        $childNo++; // Incrementați numărul de copii
        $this->addChildren($childItem, $menuItems, $childNo, $level + 1);
        $parentItem['child'][] = $childItem;
        $parentItem['child_count']++;

        // Actualizăm și pentru copiii copiilor (recursiv)
        $this->updateChildCounts($childItem);
      }
    }
  }

  private function updateChildCounts(&$item)
  {
    foreach ($item['child'] as &$child) {
      $item['child_count'] += $child['child_count'];
      $this->updateChildCounts($child);
    }
  }

  private function getMaxLevels($menuItems, $parentId = null, $level = 1)
  {
    $maxLevels = $level;

    foreach ($menuItems as $item) {
      if ($item['parent_id'] === $parentId) {
        $childLevels = $this->getMaxLevels($menuItems, $item['menu_id'], $level + 1);
        $maxLevels = max($maxLevels, $childLevels);
      }
    }

    return $maxLevels;
  }



  function InsertComment($data)
  {
    $this->db->table('comments')->insert($data);

    $db_error = $this->db->error();
    if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
    else return array('error' => 0, 'error_message' => '');
  }


  function InsertReview($data)
  {
    $this->db->table('reviews')->insert($data);

    $db_error = $this->db->error();
    if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
    else return array('error' => 0, 'error_message' => '');
  }


  /**
   * return comments
   *  params: file_id, type 
   *  @type (1 = posts)      ***/
  public function GetComments($file_id, $type)
  {
    $query = $this->db->query("SELECT c.* 
                                      FROM comments as c
                                      WHERE (c.language = '" . get_setting('app_language') . "' AND c.file_id = '" . $file_id . "' AND c.type = '" . $type . "' AND c.active = '1')");
    return $query->getResultArray();
  }


  public function GetDistricts()
  {
    $query = $this->db->query("SELECT district_id, name FROM addresses_districts
                                          WHERE (record_status_code <> 'delete' AND language = '" . get_setting('app_language') . "')
                                          ORDER BY name ASC");
    return $query->getResultArray();
  }


  public function GetCities($district_id)
  {
    $query = $this->db->query("SELECT city_id, name FROM addresses_cities
                                          WHERE (record_status_code <> 'delete' AND district_id = '" . $district_id . "')
                                          ORDER BY name ASC");
    return $query->getResultArray();
  }


  function GetUserPhoto($email, $provider, $uid = null, $s = 64, $d = 'mm', $r = 'g', $img = true, $atts = array())
  {
    switch ($provider) {
      case 1:
        $url = 'https://www.gravatar.com/avatar/';
        $url .= md5(strtolower(trim($email)));
        $url .= "?s=$s&d=$d&r=$r";
        if ($img) {
          #$url = '<img src="' . $url . '"';
          foreach ($atts as $key => $val)
            $url .= ' ' . $key . '="' . $val . '"';
          #$url .= '  />';
        }
        break;
      case 2:
        $url = '<img src="https://graph.facebook.com/' . str_replace(" ", "", $uid) . '/picture" width="' . $s . '" class="pull-left media-object">';
        break;
    }
    return $url;
  }
}

<?php

use App\Controllers\Frontend\App_Controller;

global $global_languages;

function set_languages(App_Controller $appController)
{
    global $global_languages;
    $global_languages = $appController->languages;
}

if ( ! function_exists('set_language'))
{
	function set_language($language = null)
	{
        
        $db = db_connect('default');
        $dictionaries_table = $db->prefixTable('dictionaries');
        $query = $db->query("SELECT $dictionaries_table.* FROM $dictionaries_table");

        if(empty($language)){
            $language = (takeCookie('language')) ? takeCookie('language') : get_setting('app_language_2');
        }
        
        
        $languages = [];
        $languages_db = $query->getResultArray();

        if(is_array($languages_db) && count($languages_db) > 0) {
            foreach($languages_db as $language_db) :
                $languages[$language_db['parameter']] = (array_key_exists($language,$language_db) && $language_db[$language]) ? $language_db[$language] : $language_db['romanian']; 
            endforeach;
        }

        $set_language = &$languages;
        return $set_language;
	}
}

if ( ! function_exists('l'))
{
	function l($parameter)
	{
        global $global_languages;
        $languages_all = $global_languages;
        $line = isset($languages_all[$parameter]) ? $languages_all[$parameter] : $parameter;
        return $line;
	}
}

if ( ! function_exists('get_languages'))
{
	function get_languages()
	{
        
        $db = db_connect('default');
        $way = (get_setting('app_language') == 'ro') ? 'desc' : 'asc';
        $query = $db->query("SELECT * FROM languages ORDER BY code ".$way."");
        return $query->getResultArray();
	}
}

if ( ! function_exists('get_languages_codes'))
{
	function get_languages_codes()
	{
        
        $db = db_connect('default');
        $way = (get_setting('app_language') == 'ro') ? 'desc' : 'asc';
        $query = $db->query("SELECT code FROM languages ORDER BY code ".$way."");
        return $query->getResultArray();
	}
}


if ( ! function_exists('parse_language_info'))
{
	function parse_language_info($infos_db)
	{
      $info = array();
      if(is_array($infos_db) && count($infos_db) > 0) :
        foreach($infos_db as $info_db) : 
          $info[$info_db['language']] = $info_db; 
        endforeach;
      endif;
      return $info;  
       
	}
}

if ( ! function_exists('multiple_parses_language_info'))
{
	function multiple_parses_language_info($infos_db)
	{
        $info = array();
        if(is_array($infos_db) && count($infos_db) > 0) :
            foreach($infos_db as $info_db) :
                $info[$info_db['language']][] = $info_db; 
            endforeach;
        endif;
        return $info;    
	}
}

// ------------------------------------------------------------------------
/* End of file language_helper.php */
/* Location: ./system/helpers/language_helper.php */

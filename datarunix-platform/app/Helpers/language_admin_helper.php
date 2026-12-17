<?php

use App\Controllers\Admin\App_Controller;

global $global_languages;

function set_languages(App_Controller $appController)
{
    global $global_languages;
    $global_languages = $appController->languages;
}

if (! function_exists('set_language')) {
    function set_language($language = null)
    {

        $db = db_connect('default');
        $dictionaries_table = $db->prefixTable('dictionaries');
        $query = $db->query("SELECT $dictionaries_table.* FROM $dictionaries_table");

        if (empty($language)) {
            $language = (takeCookie('language')) ? takeCookie('language') : 'romanian';
        }


        $languages = [];
        $languages_db = $query->getResultArray();

        if (is_array($languages_db) && count($languages_db) > 0) {
            foreach ($languages_db as $language_db) :
                $languages[$language_db['parameter']] = (array_key_exists($language, $language_db) && $language_db[$language]) ? $language_db[$language] : $language_db['romanian'];
            endforeach;
        }

        $set_language = &$languages;
        return $set_language;
    }
}

if (! function_exists('l')) {
    function l($parameter)
    {
        global $global_languages;
        $languages_all = $global_languages;
        $line = isset($languages_all[$parameter]) ? $languages_all[$parameter] : $parameter;
        return $line;
    }
}

/**
 * Get translation for a specific customer language
 * Used for documents, contracts, etc. where we need customer's language, not admin's
 *
 * @param string $parameter The dictionary parameter key (e.g., 'a-active', 'a-unlimited')
 * @param string $customer_language Customer language code ('ro', 'en')
 * @param array $replacements Optional array of placeholders to replace (e.g., ['{name}' => 'John'])
 * @return string Translated text with replacements applied
 */
if (! function_exists('lc')) {
    function lc($parameter, $customer_language = 'ro', $replacements = [])
    {
        static $customer_languages_cache = [];

        // Map customer language code to dictionary column name
        $language_map = get_setting('app_settings_languages');
        $dict_language = $language_map[$customer_language] ?? 'romanian';

        // Use cached languages if available for this language
        if (!isset($customer_languages_cache[$dict_language])) {
            $customer_languages_cache[$dict_language] = set_language($dict_language);
        }

        $languages_all = $customer_languages_cache[$dict_language];
        $text = isset($languages_all[$parameter]) ? $languages_all[$parameter] : $parameter;

        // Apply replacements if provided
        if (!empty($replacements) && is_array($replacements)) {
            $text = str_replace(array_keys($replacements), array_values($replacements), $text);
        }

        return $text;
    }
}

if (! function_exists('get_languages')) {
    function get_languages()
    {

        $db = db_connect('default');
        $way = (get_setting('app_language') == 'ro') ? 'desc' : 'asc';
        $query = $db->query("SELECT * FROM languages ORDER BY code " . $way . "");
        return $query->getResultArray();
    }
}

if (! function_exists('get_languages_codes')) {
    function get_languages_codes()
    {

        $db = db_connect('default');
        $way = (get_setting('app_language') == 'ro') ? 'desc' : 'asc';
        $query = $db->query("SELECT code FROM languages ORDER BY code " . $way . "");
        return $query->getResultArray();
    }
}


if (! function_exists('parse_language_info')) {
    function parse_language_info($infos_db)
    {
        $info = array();
        if (is_array($infos_db) && count($infos_db) > 0) :
            foreach ($infos_db as $info_db) :
                $info[$info_db['language']] = $info_db;
            endforeach;
        endif;
        return $info;
    }
}

if (! function_exists('multiple_parses_language_info')) {
    function multiple_parses_language_info($infos_db)
    {
        $info = array();
        if (is_array($infos_db) && count($infos_db) > 0) :
            foreach ($infos_db as $info_db) :
                $info[$info_db['language']][] = $info_db;
            endforeach;
        endif;
        return $info;
    }
}

// ------------------------------------------------------------------------
/* End of file language_helper.php */
/* Location: ./system/helpers/language_helper.php */

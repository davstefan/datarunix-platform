<?php

use App\Libraries\Lists;

/** how to use list library in helper */
if (!function_exists('calculatePriceAdditionvatRo')) {
    function calculatePriceAdditionVat($price, $language, $addition)
    {
        $result = null;

        $addition = 1 + $addition;

        if ($language == 'ro') {
            $vat_ro = 1 + get_setting("vat_rates_ro");

            if (isset($price) && is_numeric($price)) {
                $result = ($price) ? round(($price * $addition) * $vat_ro, 2, PHP_ROUND_HALF_UP) : null;
            } else {
                // handle the case where $price is not set or not numeric
                dump_exit($price);
            }

            // $result = ($price) ? round(($price * $addition) * $vat_ro, 2, PHP_ROUND_HALF_UP) : null;
        }

        if ($language == 'de') {
            $vat_de = 1 + get_setting("vat_rates_de");

            if (isset($price) && is_numeric($price)) {
                $result = ($price) ? round(($price * $addition) * $vat_de, 2, PHP_ROUND_HALF_UP) : null;
            } else {
                // handle the case where $price is not set or not numeric
                dump_exit($price);
            }
        }

        return $result;
    }
}

if (!function_exists('getGeneralAddition')) {
    function GetAllSettingsValue($language)
    {
        $db = db_connect('default');

        $s = $db->prefixTable('settings');
        $si = $db->prefixTable('settings_info');

        $query = $db->query("SELECT $s.*, $si.*
                                          FROM $s
                                          LEFT JOIN $si ON $si.settings_id = $s.settings_id AND $si.language = '" . $language . "' 
                                          WHERE ($s.record_status_code <> 'delete' AND $s.settings_name != '')
                                          ORDER BY $s.settings_id ASC");

        foreach ($query->getResultArray() as $setting) :
            $data[$setting['settings_name']] = $setting['settings_value'];
        endforeach;

        return $data;
    }
}

if (!function_exists('GetDefaultAddition')) {
    function GetDefaultAddition()
    {
        $languages = get_languages();

        $addition = [];
        if (is_array($languages) && count($languages) > 0) :
            foreach ($languages as $language) :
                $settings = GetAllSettingsValue($language['code']);
                $addition[$language['code']] = $settings['general_addition'];
            endforeach;
        endif;

        return $addition;
    }
}

/** verify url universal product in db */
if (!function_exists('checkUrl')) {
    function checkUrl($url, $language)
    {
        $db = db_connect('default');

        $p = $db->prefixTable('products');
        $pi = $db->prefixTable('products_info');

        $query = $db->query("SELECT $p.product_id
                                FROM $p
                                LEFT JOIN $pi ON $pi.product_id = $p.product_id   
                                WHERE $pi.`url` = '" . $url . "' 
                                AND $pi.language = '" . $language . "' 
                                AND $p.record_status_code <> 'delete'
                                LIMIT 0,1 ");

        if ($query->getNumRows() > 0)
            return ['find' => 1, 'url' => $url];
        else
            return ['find' => 0, 'url' => $url];
    }
}

/** verify url universal product in db */
if (!function_exists('checkCreateUrl')) {
    function checkCreateUrl($url, $language)
    {
        $url = trim($url);
        $check = checkUrl($url, $language);

        if ($check['find'] == 1) {
            for ($s = 1; $s <= 100; $s++) {
                $newurl = '';
                $newurl = trim($url . '-' . $s);

                $check = checkUrl($newurl, $language);

                if ($check['find'] == 1)
                    continue;
                else
                    return $newurl;
            }
        } else
            return $url;
    }
}

/** how to use list library in helper */
if (!function_exists('test')) {
    function test()
    {
        $lists = new Lists();
        $linc = $lists->link('merge');
        return $linc;
    }
}

/** verify status of external link */
if (!function_exists('checkExternalUrl')) {
    function checkExternalUrl($url)
    {
        $headers = @get_headers($url);
        $status = substr($headers[0], 9, 3);
        return ($status >= 200 && $status < 300) ? true : false;
    }
}

/** verify status of external link and if link is image */
if (!function_exists('checkLinkIsImage')) {
    function checkLinkIsImage($link)
    {
        $headers = @get_headers($link, 1);
        $status = substr($headers[0], 9, 3);

        $status = substr($headers[0], 9, 3);
        $result = ($status >= 200 && $status < 300) ? true : false;
        if ($result) :

            if (isset($headers['Content-Type']) && strpos($headers['Content-Type'], 'image/') !== false) {
                return ['result' => true, 'header' => $headers];
            }


            return ['result' => false, 'header' => ''];
        endif;
        return ['result' => false, 'header' => ''];
    }
}

/** copy file to cdn */
if (!function_exists('cdn_copy')) {
    function cdn_copy($from_file, $file_name)
    {
        $from = $_SERVER['DOCUMENT_ROOT'] . '/' . $from_file . $file_name;
        $to_file = get_setting("path_cdn") . $from_file . $file_name;

        mk_dir($to_file);

        copy($from, $to_file);

        if (file_exists($to_file) && !empty($file_name))
            unlink($from);
    }
}

/** create directory if not exist */
if (!function_exists('mk_dir')) {
    function mk_dir($path)
    {
        $path = pathinfo($path);
        if (!file_exists($path['dirname'])) {
            mkdir($path['dirname'], 0777, true);
        }
    }
}

/** create url for cdn */
if (!function_exists('cdn_url')) {
    function cdn_url($relativePath = '')
    {
        if (is_array($relativePath)) {
            $relativePath = implode('/', $relativePath);
        }

        if (get_setting("enable_cdn_copy")) {
            $path = get_setting("link_cdn") . $relativePath;
            return $path;
        }

        $path = site_url($relativePath);

        return $path;
    }
}

/** delete file */
if (!function_exists('cdn_delete')) {
    function cdn_delete($path, $file_name)
    {
        if (get_setting("enable_cdn_copy")) {
            $cdn_path = get_setting("path_cdn") . $path . $file_name;
        } else {
            $cdn_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $path . $file_name;
        }

        if (file_exists($cdn_path) && !empty($file_name))
            unlink($cdn_path);
    }
}

if (!function_exists('cdn_delete_original_img')) {
    function cdn_delete_original_img($path, $file_name)
    {
        $cdn_path = $path . $file_name;
        // print_r($cdn_path);
        if (file_exists($cdn_path) && !empty($file_name))
            unlink($cdn_path);
    }
}

/** duble triple if */
if (!function_exists('condition')) {
    function condition($v1, $v2, $v3 = '')
    {
        $result = (!empty($v1)) ? $v1 : (!empty($v2) ? $v2 : (!empty($v3) ? $v3 : ''));

        return $result;
    }
}

if (!function_exists('getlink')) {
    function getlink($link)
    {
        $base = base_url() . '/';
        //dump($base);
        $i = [];
        $i = explode(',', $link);
        if (is_array($i) && count($i) > 1)
            $link = $i;

        if (is_array($link)) :
            $l = '';
            foreach ($link as $lk) :
                $l .= url_title(convert_accented_characters($lk), '-', TRUE);
            endforeach;
            // $l = str_replace('//', '/', $l);
            $l = $base . $l;
        else :
            $link = str_replace('//', '/', $link);
            $l = $base . url_title(convert_accented_characters($link), '-', TRUE);
        endif;
        return $l;
    }
}

if (!function_exists('getlinkpagination')) {
    function getlinkpagination($url)
    {
        $char = substr($url, -2);
        //dump($char);
        //exit;
        if ($char === '/1') $url = substr_replace($url, "", -2);
        // query-string pages (?page=N): page 1 = the clean URL
        $url = preg_replace('/([?&])page=1(?![0-9])&?/', '$1', $url);
        $url = rtrim($url, '?&');

        return $url;
    }
}

/**
 * use this to print link location
 *
 * @param string $uri
 * @return print url
 */
if (!function_exists('echo_uri')) {

    function echo_uri($uri = "")
    {
        echo get_uri($uri);
    }
}

/**
 * prepare uri
 * 
 * @param string $uri
 * @return full url 
 */
if (!function_exists('get_uri')) {

    function get_uri($uri = "")
    {
        return base_url() . $uri;
    }
}

/**
 * use this to print file path
 * 
 * @param string $uri
 * @return full url of the given file path
 */
if (!function_exists('get_file_uri')) {

    function get_file_uri($uri = "")
    {
        return base_url($uri);
    }
}

/** how to use list library in helper */
if (!function_exists('prep_search')) {
    function prep_search($item)
    {
        $lists = new Lists();
        $string = $lists->prep_search($item);
        return $string;
    }
}

/**
 * redirect to a location within the app
 * 
 * @param string $url
 * @return void
 */
if (!function_exists('app_redirect')) {

    function app_redirect($url, $global_link = false)
    {
        if ($global_link) {
            header("Location:$url", true, 301);
        } else {
            header("Location:" . get_uri($url));
        }
        exit;
    }
}


if (!function_exists('app_redirect_301')) {

    function app_redirect_301($url, $global_link = false)
    {
        if ($global_link) {
            header("Location:$url", true, 301);
        } else {
            header("Location:" . get_uri($url), true, 301);
        }
        exit;
    }
}

/**
 * link the css files 
 * 
 * @param array $array
 * @return print css links
 */
if (!function_exists('load_css')) {

    function load_css(array $array)
    {
        $version = version();

        foreach ($array as $uri) {
            echo "<link rel='stylesheet' media='screen, print' href='" . base_url($uri) . "?v=$version' />";
        }
    }
}


/**
 * link the javascript files 
 * 
 * @param array $array
 * @return print js links
 */
if (!function_exists('load_js')) {

    function load_js(array $array)
    {
        $version = version();

        foreach ($array as $uri) {
            echo "<script src='" . base_url($uri) . "?v=$version'></script>";
        }
    }
}

/**
 * check the array key and return the value 
 * 
 * @param array $array
 * @return extract array value safely
 */
if (!function_exists('get_array_value')) {

    function get_array_value($array, $key)
    {
        if (is_array($array) && array_key_exists($key, $array)) {
            return $array[$key];
        }
    }
}

/* return false if any value of array in empty
*/
if (!function_exists('is_array_empty')) {
    function is_array_empty($arr)
    {
        if (is_array($arr)) {
            foreach ($arr as $value) {
                if (empty($value) || $value == NULL || $value == "") {
                    return false;
                    break; //stop the process 
                }
            }
            return true;
        }
    }
}

/**
 * check the array key and return the value 
 * 
 * @param array $array
 * @return extract array value safely
 */
if (!function_exists('version')) {

    /**
     * The ?v= of a CSS / JS link. With $file (path under public/): the time the file was last changed, so every
     * upload of a changed file reaches visitors at once (assets are cached 30 days by the browser).
     */
    function version($file = null)
    {
        if ($file !== null && is_file(FCPATH . $file)) {
            return filemtime(FCPATH . $file);
        }
        if (ENVIRONMENT == 'development') :
            return time();
        else :
            return $version = get_setting("app_version");
        endif;
    }
}

/**
 * prepare a anchor tag for any js request
 * 
 * @param string $title
 * @param array $attributes
 * @return html link of anchor tag
 */
if (!function_exists('js_anchor')) {

    function js_anchor($title = '', $attributes = '')
    {
        $title = (string) $title;
        $html_attributes = "";

        if (is_array($attributes)) {
            foreach ($attributes as $key => $value) {
                $html_attributes .= ' ' . $key . '="' . $value . '"';
            }
        }

        return '<a href="#"' . $html_attributes . '>' . $title . '</a>';
    }
}

/**

 * get the defined config value by a key

 * @param string $key

 * @return config value

 */

if (!function_exists('get_setting')) {

    function get_setting($key = "")
    {
        /**app settings config */
        $siteConfig = config('Custom')->site_config;

        if (isset($siteConfig[$key])) {
            return $siteConfig[$key];
        }

        foreach ($siteConfig as $value) {
            if (isset($value[$key])) {
                return $value[$key];
            }
        }

        if (isset(config('Custom')->$key)) {
            return config('Custom')->$key;
        }

        return "";
    }
}

if (!function_exists('row_exists')) {
    function row_exists($table, string $where)
    {

        $db = db_connect('default');

        $t = $db->prefixTable($table);

        $query = $db->query("SELECT $t.* FROM $t WHERE $where LIMIT 0,1");
        if ($query->getNumRows() > 0)
            return true;
        else
            return false;
    }
}

if (!function_exists('escapeString')) {
    function escapeString($string)
    {
        $db = db_connect('default');
        return $db->escapeString($string);
    }
}


if (!function_exists('dump')) {
    function dump($var, $label = 'Dump', $echo = TRUE)
    {
        // Store dump in variable
        ob_start();
        var_dump($var);
        $output = ob_get_clean();

        // Add formatting
        $output = preg_replace("/\]\=\>\n(\s+)/m", "] => ", $output);
        $output = '<pre style="background: #FFFEEF; color: #000; border: 1px dotted #000; padding: 10px; margin: 10px 0; text-align: left;">' . $label . ' => ' . $output . '</pre>';

        // Output
        if ($echo == TRUE) {
            echo $output;
        } else {
            return $output;
        }
    }
}

if (!function_exists('dump_exit')) {
    function dump_exit($var, $label = 'Dump', $echo = TRUE)
    {
        dump($var, $label, $echo);
        exit;
    }
}

if (!function_exists('dumpr')) {
    function dumpr($var, $label = 'PRINT_R', $echo = TRUE)
    {
        // Store dump in variable
        ob_start();
        print_r($var);
        $output = ob_get_clean();

        // Add formatting
        $output = preg_replace("/\]\=\>\n(\s+)/m", "] => ", $output);
        $output = '<pre style="background: #FFFEEF; color: #000; border: 1px dotted #000; padding: 10px; margin: 10px 0; text-align: left;">' . $label . ' => ' . $output . '</pre>';

        // Output
        if ($echo == TRUE) {
            echo $output;
        } else {
            return $output;
        }
    }
}

if (!function_exists('dumpr_exit')) {
    function dumpr_exit($var, $label = 'PRINT_R', $echo = TRUE)
    {
        dumpr($var, $label, $echo);
        exit;
    }
}

if (!function_exists('d')) {
    function d($var, $label = 'Dump', $echo = TRUE)
    {
        if ($_SERVER['REMOTE_ADDR'] == '82.77.181.76') {
            // Store dump in variable
            ob_start();
            var_dump($var);
            $output = ob_get_clean();

            // Add formatting
            $output = preg_replace("/\]\=\>\n(\s+)/m", "] => ", $output);
            $output = '<pre style="background: #FFFEEF; color: #000; border: 1px dotted #000; padding: 10px; margin: 10px 0; text-align: left;">' . $label . ' => ' . $output . '</pre>';

            // Output
            if ($echo == TRUE) {
                echo $output;
            } else {
                return $output;
            }
        }
    }
}

if (!function_exists('get_actual_controller_name')) {

    function get_actual_controller_name($router)
    {

        $controller_name = $router->controllerName();

        $controller_name = explode("\\", $controller_name);

        return end($controller_name);
    }
}

if (!function_exists('post_sanitize')) {

    /* function post_sanitize(string $dataKey, bool $escape = false): string

    {

        $request = service('request');

        $data = $request->getPost($dataKey, FILTER_SANITIZE_FULL_SPECIAL_CHARS);



        if (!empty($data) && $escape) {

            $data = escapeString($data);

        }

        return $data ?? '';

    }*/
    function post_sanitize($dataKey, bool $escape = false)
    {

        $request = service('request');
        $data = $request->getPost($dataKey, FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (!empty($value) && $escape) {
                    $data[$key] = escapeString($value);
                }
            }
        } else {
            if (!empty($data) && $escape) {
                $data = escapeString($data);
            }
        }

        return $data ?? '';
    }
}





if (!function_exists('get_sanitize')) {

    function get_sanitize($data, $escape = false)

    {

        $data = filter_var($data, FILTER_SANITIZE_URL);

        if (!empty($data) && $escape) {

            $data = escapeString($data);
        }

        return $data ?? '';
    }
}


if (!function_exists('get_sanitize_search')) {

    function get_sanitize_search($data, $escape = false)

    {
        $data = filter_var($data, FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (!empty($data) && $escape) {
            $data = escapeString($data);
        }

        return $data ?? '';
    }
}


if (!function_exists('createCookie')) {

    function createCookie(string $key, $value): void
    {
        /** @var Encrypter $encrypter */
        $encrypter = service('encrypter');

        if (isset($value) && !empty($value) && !empty($key)) {
            $ciphervalue = $encrypter->encrypt($value);
            $expireTime = (int) get_setting("rememberLength");
            #$ciphervalue = $value;
            set_cookie(
                $key,
                $ciphervalue,                       // Value
                $expireTime,      // # Seconds until it expires
                config('Cookie')->domain,
                config('Cookie')->path,
                config('Cookie')->prefix,
                config('Cookie')->secure,          // Only send over HTTPS?
                true                               // Hide from Javascript?
            );
        }
    }
}

if (!function_exists('takeCookie')) {

    function takeCookie(string $key)
    {
        /** @var Encrypter $encrypter */
        $encrypter = service('encrypter');

        $ciphervalue = null;

        if (isset($key) && !empty($key)) {
            $cookievalue = get_cookie(esc($key));
            if ($cookievalue != null || $cookievalue != '') {
                $ciphervalue = $encrypter->decrypt($cookievalue);
                #$ciphervalue = $cookievalue;
            }
        }
        return $ciphervalue;
    }
}

if (!function_exists('removeCookie')) {

    function removeCookie(string $key)
    {
        $key = config('Cookie')->prefix . esc($key);

        if (isset($_COOKIE[$key])) {
            unset($_COOKIE[$key]);
            setcookie($key, '', time() - 3600, '/');
        }
    }
}

if (!function_exists('get_active_simple')) {

    function get_active_simple($id, $a, $b)
    {

        if (null != $id && $id == 1) {
            $active = '<span class="active-box">' . $a . '</span>';
        } else {
            $active = '<span class="inactive-box">' . $b . '</span>';
        }
        return $active;
    }
}

if (!function_exists('get_active')) {

    function get_active($result, $url, $id, $datatable = null)
    {

        $url = (string) $url;

        $datatable_id = ($datatable) ? $datatable : '';

        if (is_array($result) && $result['active'] == 1) {
            $active = '<span class="active-box change-status" data-datatable_id="' . $datatable_id . '" data-url="' . site_url($url) . '" data-item_id="' . $result[$id] . '">' . l('a-active') . '</span>';
        } else {
            $active = '<span class="inactive-box change-status" data-datatable_id="' . $datatable_id . '" data-url="' . site_url($url) . '" data-item_id="' . $result[$id] . '">' . l('a-inactive') . '</span>';
        }
        return $active;
    }
}

if (!function_exists('get_activated')) {

    function get_activated($result, $url, $id, $datatable = null)
    {

        $url = (string) $url;

        $datatable_id = ($datatable) ? $datatable : '';

        if (is_array($result) && $result['activated'] == 1) {
            $activated = '<span class="active-box change-activated" data-datatable_id="' . $datatable_id . '" data-url="' . site_url($url) . '" data-item_id="' . $result[$id] . '">' . l('a-activated') . '</span>';
        } else {
            $activated = '<span class="inactive-box change-activated" data-datatable_id="' . $datatable_id . '" data-url="' . site_url($url) . '" data-item_id="' . $result[$id] . '">' . l('a-inactivated') . '</span>';
        }
        return $activated;
    }
}


if (!function_exists('page_prev')) {

    function page_prev($num_pages, $current_page, $url)
    {

        $data = array();
        if ($current_page == 2 && $current_page <= $num_pages)
            $data['prev'] = $url;
        else if ($current_page > 2 && $current_page <= $num_pages)
            $data['prev'] = $url . '/' . ($current_page - 1);
        else
            $data['prev'] = '';
        if (!empty($data['prev']))
            return $data['prev'];
    }
}


if (!function_exists('page_next')) {

    function page_next($num_pages, $current_page, $url)
    {

        $data = array();
        if ($current_page >= 1 && $current_page < $num_pages)
            $data['next'] = $url . '/' . ($current_page + 1); // url -ul trebui sa vina inchis cu /
        else
            $data['next'] = '';
        if (!empty($data['next']))
            return $data['next'];
    }
}


if (!function_exists('is_valid_captcha')) {

    function is_valid_captcha($recaptcha_response)
    {
        $data_string = array(
            'secret' => get_setting('secret_key_recaptha'),
            'response' => $recaptcha_response,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        );
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        #print_r($result);
        return json_decode($result)->success;
    }
}

if (!function_exists('is_valid_turnstile')) {

    function is_valid_turnstile($turnstile_response)
    {
        $data_string = [
            'secret'   => get_setting('secret_key_turnstile'),
            'response' => $turnstile_response,
            'remoteip' => $_SERVER['REMOTE_ADDR'],
        ];
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        return json_decode(curl_exec($ch))->success;
    }
}

if (!function_exists('parse_text')) {

    function parse_text($text, $data)
    {
        $parser = \Config\Services::parser();
        return $parser->setData($data)->renderString($text);
    }
}


if (!function_exists('parse_html')) {

    function parse_html($text, $data)
    {
        // Definim un marcaj unic pentru �nceputul ?i sf�r?itul codului HTML
        $startMarker = '<!--start-html-->';
        $endMarker = '<!--end-html-->';

        // �nlocuim codul HTML cu marcajele unice
        $textWithMarkers = str_replace('<', $startMarker . '<', $text);
        $textWithMarkers = str_replace('>', '>' . $endMarker, $textWithMarkers);

        // Parsam textul cu marcajele ?i datele furnizate
        $parsedText = \Config\Services::parser()->setData($data)->renderString($textWithMarkers);

        // �nlocuim marcajele unice cu codul HTML ini?ial
        $parsedText = str_replace($startMarker, '', $parsedText);
        $parsedText = str_replace($endMarker, '', $parsedText);

        // Dezactivam escaparea HTML pentru rezultatul final
        return html_entity_decode($parsedText);
    }
}

if (!function_exists('replaceDiacritics')) {
    function replaceDiacritics($string)
    {
        $diacritics = array(
            "À" => "A",
            "Á" => "A",
            "Â" => "A",
            "Ã" => "A",
            "Ä" => "A",
            "Å" => "A",
            "Æ" => "AE",
            "Ç" => "C",
            "È" => "E",
            "É" => "E",
            "Ê" => "E",
            "Ë" => "E",
            "Ì" => "I",
            "Í" => "I",
            "Î" => "I",
            "Ï" => "I",
            "Ð" => "D",
            "Ñ" => "N",
            "Ò" => "O",
            "Ó" => "O",
            "Ô" => "O",
            "Õ" => "O",
            "Ö" => "O",
            "Ø" => "O",
            "Ù" => "U",
            "Ú" => "U",
            "Û" => "U",
            "Ü" => "U",
            "Ý" => "Y",
            "Þ" => "Th",
            "ß" => "ss",
            "à" => "a",
            "á" => "a",
            "â" => "a",
            "ã" => "a",
            "ä" => "a",
            "å" => "a",
            "æ" => "ae",
            "ç" => "c",
            "è" => "e",
            "é" => "e",
            "ê" => "e",
            "ë" => "e",
            "ì" => "i",
            "í" => "i",
            "î" => "i",
            "ï" => "i",
            "ð" => "d",
            "ñ" => "n",
            "ò" => "o",
            "ó" => "o",
            "ô" => "o",
            "õ" => "o",
            "ö" => "o",
            "ø" => "o",
            "ù" => "u",
            "ú" => "u",
            "û" => "u",
            "ü" => "u",
            "ý" => "y",
            "þ" => "th",
            "ÿ" => "y"
        );
        return strtr($string, $diacritics);
    }
}


if (!function_exists('cleanText')) {

    function cleanText($text)
    {
        // Normalize the text using NFD (Normalization Form D) to separate diacritics from base characters
        $transliterator = Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC;');
        if ($transliterator === null) {
            throw new Exception('Transliterator not available. Please ensure the intl extension is installed and enabled.');
        }

        // Transliterate the text
        $cleanText = $transliterator->transliterate($text);

        // Remove any remaining non-alphanumeric characters and replace them with spaces
        $cleanText = preg_replace('/[^a-z0-9]+/i', ' ', $cleanText);

        // Remove any duplicate spaces and trim spaces from the start and end of the string
        $cleanText = trim(preg_replace('/\s+/', ' ', $cleanText));

        return $cleanText;
    }
}

if (!function_exists('cleanExtendedText')) {

    function cleanExtendedText($text)
    {
        // Replace non-breaking space with regular space
        $text = str_replace("\xC2\xA0", ' ', $text);

        // Remove diacritics and clean the text
        $cleanText = cleanText($text);

        return $cleanText;
    }
}



if (!function_exists('encrypt_id')) {

    function encrypt_id($id)
    {
        $encrypter = \Config\Services::encrypter();

        if (isset($id) && !empty($id)) {
            return bin2hex($encrypter->encrypt($id));
        }
    }
}

if (!function_exists('decrypt_id')) {

    function decrypt_id($id)
    {
        $encrypter = \Config\Services::encrypter();

        $id_info = array();
        if (!empty($id)) {
            $id_decrypt = $encrypter->decrypt(hex2bin($id));
        }

        return $id_decrypt;
    }
}

if (!function_exists('encrypt_ids')) {

    function encrypt_ids($ids)
    {
        $encrypter = \Config\Services::encrypter();

        if (is_array($ids)) {
            return bin2hex($encrypter->encrypt(serialize($ids)));
        }
    }
}


if (!function_exists('decrypt_ids')) {

    function decrypt_ids($ids)
    {
        $encrypter = \Config\Services::encrypter();

        $ids_info = array();
        if ($ids != null || $ids != '') {
            $ids_decrypt = $encrypter->decrypt(hex2bin($ids));
            $ids_info = unserialize($ids_decrypt);
        }

        return $ids_info;
    }
}



if (!function_exists('get_product_info')) {
    function get_product_info($product_id, $product_type)
    {
        $db = db_connect('default');

        switch ($product_type) {
            case 'universal':
                $query = $db->query("SELECT 
                                    'universal' as type,
                                    p.product_id as product_id, 
                                    p.code as code, 
                                    pi.name as name,
                                    pi.price,
                                    pi.url as url,
                                    p.img as img
                                    FROM products as p
                                    LEFT JOIN products_info as pi ON p.product_id = pi.product_id AND pi.language = '" . get_setting('app_language') . "'                                   
                                    WHERE p.product_id = '" . $product_id . "'
                                    LIMIT 0,1");
                break;
        }


        $product = array();
        $data['product'] = array();

        if ($query->getNumRows() == 1) {
            $product = $query->getRowArray();
        }

        #echo '<pre>';print_r($product);echo '</pre>';

        if (!empty($product)) {
            switch ($product['type']) {
                case 'universal':
                    $data['product'] = array(
                        'type' => 'universal',
                        'product_id' => $product['product_id'],
                        'code' => $product['name'],
                        'img' => ($product['img']) ? cdn_url(get_setting('img_path_product_thumb') . '/' . $product['img']) : cdn_url(get_setting('img_product_default')),
                        'url' => site_url($product['url'] . '.html'),
                        'price' => $product['price'],
                        'currency' => get_setting('app_currency'),
                    );
                    break;
            }
        }

        #echo '<pre>';print_r($data['product']);echo '</pre>';

        return $data['product'];
    }
}

if (!function_exists('number_format_custom')) {
    function number_format_custom($number)
    {
        if (!empty($number)) {
            $number = str_replace(',', '', $number);
            $number = floatval($number);
            return number_format($number, 2, ',', ' ');
        } else
            return number_format(0, 2, ',', ' ');
    }
}


if (!function_exists('custom_password_hash')) {
    function custom_password_hash($password)
    {
        if (!empty($password)) {
            $password_peppered = hash_hmac("sha256", $password, get_setting('app_encrypt_key'));
            $password_hashed = password_hash($password_peppered, PASSWORD_DEFAULT);
            return $password_hashed;
        }
    }
}


if (!function_exists('custom_password_verify')) {
    function custom_password_verify($password, $db_password)
    {
        if (!empty($password) && !empty($db_password)) {
            $password_peppered = hash_hmac("sha256", $password, get_setting('app_encrypt_key'));
            if (password_verify($password_peppered, $db_password)) {
                return true;
            } else {
                return false;
            }
        }
    }
}


if (!function_exists('money_to_decimal')) {
    function money_to_decimal($money)
    {
        $cleanString = preg_replace('/([^0-9\.,])/i', '', $money);
        $onlyNumbersString = preg_replace('/([^0-9])/i', '', $money);

        $separatorsCountToBeErased = strlen($cleanString) - strlen($onlyNumbersString) - 1;

        $stringWithCommaOrDot = preg_replace('/([,\.])/', '', $cleanString, $separatorsCountToBeErased);
        $removedThousandSeparator = preg_replace('/(\.|,)(?=[0-9]{3,}$)/', '',  $stringWithCommaOrDot);

        return (float) str_replace(',', '.', $removedThousandSeparator);
    }
}

if (!function_exists('calculateUnitPriceWithoutVat')) {
    /**
     * Calculates the unit price without VAT.
     *
     * @param float $unitPriceWithVat The unit price with VAT.
     * @param float $vatRate The VAT rate.
     * @return float The unit price without VAT.
     */
    function calculateUnitPriceWithoutVat(float $unitPriceWithVat, float $vatRate): float
    {
        return $unitPriceWithVat / (1 + $vatRate);
    }
}

if (!function_exists('plans_currency')) {
    /**
     * Currency (RON|EUR|USD) the plan prices are shown in: the requested one when every plan has a price in it,
     * otherwise RON (all plans stay in the same currency).
     */
    function plans_currency(array $products, string $currency): string
    {
        if ($currency === 'EUR' || $currency === 'USD') {
            $key = $currency === 'EUR' ? 'price_eur_value' : 'price_usd_value';
            foreach ($products as $p) {
                if (!isset($p[$key]) || (float) $p[$key] <= 0) {
                    return 'RON';
                }
            }
            return $products ? $currency : 'RON';
        }
        return 'RON';
    }
}

if (!function_exists('plan_month_price')) {
    /** Monthly price of a plan (array built in Home/Pages) in RON|EUR|USD. */
    function plan_month_price(array $p, string $currency): float
    {
        if ($currency === 'EUR') {
            return (float) ($p['price_eur_value'] ?? 0);
        }
        if ($currency === 'USD') {
            return (float) ($p['price_usd_value'] ?? 0);
        }
        return (float) ($p['price_value'] ?? 0);
    }
}

if (!function_exists('price_text')) {
    /**
     * Plain-text price: RON "39 lei", EUR "8 €" (ro) / "€8" (en), USD "$9". Whole amounts without decimals.
     * Not escaped: pass through esc() when printing.
     */
    function price_text(float $amount, string $currency, string $lang, string $ronLabel = 'lei'): string
    {
        $dec = abs($amount - round($amount)) < 0.005 ? 0 : 2;
        $n = number_format($amount, $dec, $lang === 'en' ? '.' : ',', $lang === 'en' ? ',' : '.');
        if ($currency === 'USD') {
            return '$' . $n;
        }
        if ($currency === 'EUR') {
            return $lang === 'en' ? '€' . $n : $n . ' €';
        }
        return $n . ' ' . $ronLabel;
    }
}

if (!function_exists('currency_switcher')) {
    /**
     * RON / EUR / USD links for the pricing areas; the active one has aria-current. site.js changes the amounts
     * (currency_span) in place and saves the choice via POST home/currency_ajax; without JS the ?cur= link reloads the page.
     * data-eff = the currency really shown for that choice (plans_currency: RON if a plan has no price in it).
     * $anchor e.g. '#tarife'.
     */
    function currency_switcher(string $active, string $anchor = '', array $products = []): string
    {
        $out = '<div class="curs" data-url="' . esc(site_url('home/currency_ajax'), 'attr') . '"><span class="cl" id="curs-l">' . esc(l('f-currency-label')) . '</span>'
            . '<div class="cg" role="group" aria-labelledby="curs-l">';
        foreach (['RON', 'EUR', 'USD'] as $c) {
            $eff = $products ? plans_currency($products, $c) : $c;
            $out .= '<a href="?cur=' . $c . esc($anchor, 'attr') . '" data-cur="' . $c . '" data-eff="' . $eff . '"'
                . ($c === $active ? ' aria-current="true"' : '')
                . ' aria-label="' . esc(l('f-currency-show-' . strtolower($c)), 'attr') . '" rel="nofollow">' . $c . '</a>';
        }
        return $out . '</div></div>';
    }
}

if (!function_exists('currency_span')) {
    /**
     * Price text of a plan in the active currency, with the same text for RON / EUR / USD in data-ron|eur|usd
     * (site.js swaps them when the currency changes). $text(float $amount, string $currency): plain text, escaped here.
     * $months: 1 = monthly price, 12 = annual total.
     */
    function currency_span(array $plan, int $months, array $products, string $active, callable $text): string
    {
        $attrs = '';
        foreach (['RON', 'EUR', 'USD'] as $c) {
            $eff = plans_currency($products, $c);
            $attrs .= ' data-' . strtolower($c) . '="' . esc($text(plan_month_price($plan, $eff) * $months, $eff), 'attr') . '"';
        }
        return '<span class="cv"' . $attrs . '>' . esc($text(plan_month_price($plan, $active) * $months, $active)) . '</span>';
    }
}

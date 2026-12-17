<?php

use App\Libraries\Lists;

/** prep_search */
if (!function_exists('prep_search'))
{
    function prep_search($item)
    {
    	$invalid_characters = array(" ","/", ",", ".", "-", "|","_","+","(",")","&","$", "%", "#", "<", ">");
        $item = str_replace($invalid_characters, "", $item);
        return trim(strtoupper($item));
    }
}

if (!function_exists('get_mainproductequivalent')) {

    function get_mainproductequivalent($result, $url,$id,$equivid,$datatable = null) {

        $url = (string) $url;

        $datatable_id = ($datatable) ? $datatable : '';

        if(is_array($result) && $result['principal'] == 1)
        {
            $principal = '<span class="active-box change-status-equivalent" data-datatable_id="'.$datatable_id.'" data-url="'.site_url($url).'" data-item_id="'.$result[$id].'" data-item_equiv_id="'.$result[$equivid].'">'.l('a-yes').'</span>';
        }
        else
        {
            $principal = '<span class="inactive-box change-status-equivalent" data-datatable_id="'.$datatable_id.'" data-url="'.site_url($url).'" data-item_id="'.$result[$id].'" data-item_equiv_id="'.$result[$equivid].'">'.l('a-no').'</span>';
        }   
        return $principal;
    }
}
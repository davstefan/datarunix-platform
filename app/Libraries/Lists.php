<?php

namespace App\Libraries;

class Lists {
    
    
    
    
    
    public function get_tecdoc_info($language = null, $function = null,$params = null){
    
      if(!empty($language) && !empty($function)) {
          
          $global_settings = get_setting('tecdoc_'.$language);
          $params_global = array(
            "country" => $global_settings['tecdoc_country'],
            "lang" => $global_settings['tecdoc_lang'],
            "provider" => $global_settings['tecdoc_provider'],
          );
          
          $params_complete = array_merge($params_global,$params);
            
          $params_request = array($function => $params_complete);
          
          $url = $global_settings['tecdoc_webservice'].'?api_key='.$global_settings['tecdoc_apikey'];
          
          
          //echo '<pre>';print_r($params_request);echo '</pre>';//exit;
          #echo '<pre>';print_r($url);echo '</pre>';
        #  exit;
          
          // Create a new cURL resource
          $ch = curl_init($url);
          
          curl_setopt($ch, CURLOPT_TIMEOUT, 30);
          curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
          curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
          #curl_setopt($ch, CURLOPT_HTTPHEADER, array('api_key: '.$apiKey, 'Content-Type: application/x-www-form-urlencoded'));
          #curl_setopt($ch, CURLOPT_USERPWD, "$apiUser:$apiPass");
          curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
          curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params_request));
  
          $result = curl_exec($ch);
          
          curl_close($ch);
  
          $response = json_decode($result);
          #echo '<pre>';print_r($response);echo '</pre>';exit;
          
          if ($response->status <> 200) {
              $response_array['error'] = true;
              $response_array['response'] = $response->statusText;
              #echo "cURL Error #:" . $err;
            } else {
              $response_array['error'] = false;
              $response_array['response'] = $response;
            } 
      }else{
           $response_array['error'] = true;
           $response_array['response'] = 'Trebuie sa apelati o functie!';
      
      }  
      #print_R($response_array);    
      return $response_array;             
  	}
    
    
    public function get_tecdoc_info1($language = null, $function = null,$params = null){
    
    if(!empty($language) && !empty($function)) {
    
        $global_settings = get_setting('tecdoc_'.$language);
        $client = new SoapClient($global_settings['tecdoc_webservice']);
    
        $params_global = array(
            "country" => $global_settings['tecdoc_country'],
            "lang" => $global_settings['tecdoc_lang'],
            "provider" => $global_settings['tecdoc_provider'],
        );
        $response = $client->__soapCall($function, array(array_merge($params_global,$params)));
        
        echo '<pre>';print_r($response);echo '</pre>';
        
        if ($response->status <> 200) {
            $response_array['error'] = true;
            $response_array['response'] = $response->statusText;
            #echo "cURL Error #:" . $err;
          } else {
            $response_array['error'] = false;
            $response_array['response'] = $response;
          } 
    }else{
         $response_array['error'] = true;
         $response_array['response'] = 'Trebuie sa apelati o functie!';
    
    }      
    return $response_array;             
	}
  
  
  
  
  public function array_sort_by_column(&$arr, $col, $dir = SORT_ASC) {
    $sort_col = array();
    foreach ($arr as $key=> $row) {
        $sort_col[$key] = $row[$col]; 
    }   
    
            

    array_multisort($sort_col, $dir, $arr);
    return $arr;
    
 }
 
 
 
 
 function multi_array_search_with_condition($array, $condition)
  {
      #echo '<pre>';print_r($condition);echo '</pre>';
      $foundItems = array();
  
      foreach($array as $item)
      {
          $find = TRUE;
          foreach($condition as $key => $value)
          {
              #print_r($value);
              if(isset($item[$key]) && in_array($item[$key],explode(",",$value)))
              {
                  $find = TRUE;
              } else {
                  $find = FALSE;
              }
          }
          if($find)
          {
              array_push($foundItems, $item);
          }
      }
      return $foundItems;
  }
 
 
 
 function array_unique($array,$key)
    {
       $temp_array = [];
       foreach ($array as &$v) {
           if (!isset($temp_array[$v[$key]]))
           $temp_array[$v[$key]] =& $v;
       }
       $array = array_values($temp_array);
       return $array;

    }
 
 
    public function gettdtitle($arr){
        if(is_array($arr)) $title = $arr[0]->genericArticleDescription;
        else $title = $arr->genericArticleDescription;
        
        return $title;
        
     }
     
    public function gettdid($arr){
        if(is_array($arr)) $title = $arr[0]->genericArticleId;
        else $title = $arr->genericArticleId;
        
        return $title;
    }
    
    public function groupArray($arr, $group, $preserveGroupKey = false, $preserveSubArrays = false) {
      $temp = array();
      foreach($arr as $key => $value) {
          $groupValue = $value[$group];
          if(!$preserveGroupKey)
          {
              unset($arr[$key][$group]);
          }
          if(!array_key_exists($groupValue, $temp)) {
              $temp[$groupValue] = array();
          }
  
          if(!$preserveSubArrays){
              $data = count($arr[$key]) == 1? array_pop($arr[$key]) : $arr[$key];
          } else {
              $data = $arr[$key];
          }
          $temp[$groupValue][] = $data;
      }
      return $temp;
  	}
    
    function getgtins($gtins){
    		if(isset($gtins)){
    			if(is_array($gtins)) {
    				$arr = array();
    				foreach ($gtins as $key => $gtin) {
    					$arr[] = $gtin;
    				}
    				$string = implode(',', $arr);
    			} else $string = $gtins;
    		} else $string = 0;
        	return $string;
     	} 
 
    
    function prep_search(?string $item): ?string
    {
        $invalid_characters = [' ', '/', ',', '.', '-', '|', '_', '+', '(', ')', '&', '$', '%', '#', '<', '>'];
        $string = str_replace($invalid_characters, '', $item ?? '');
        $string = preg_replace('/\s+/', '', $string);
        return strtoupper($string);
    }
         
    
    public function curata_text($item,$nr='NULL'){
		$invalid_characters = array("$", "%", "#", "<", ">", "|","/",",","'","`","&");
		$item = str_replace($invalid_characters, " ", $item);

		$original = array("\xC4\x82", "\xC4\x83", "\xC3\x82", "\xC3\xA2", "\xC3\x8E", "\xC3\xAE", "\xC8\x98", "\xC8\x99", "\xC8\x9A", "\xC8\x9B", "\xC5\x9E", "\xC5\x9F", "\xC5\xA2", "\xC5\xA3", "&icirc;", "&acirc;", "&nbsp;", "&Icirc;", "&quot;","Ä","Ö");
		$new = array("A", "a", "A", "a", "I", "i", "S", "s", "T", "t", "S", "s", "T", "t", "i", "a"," ", "I", "'","A","O");
		$item = str_replace($original, $new, $item);

		return $item;
    }

    
    public function link($link)
    {
        $base = base_url();
        $i = array();
        $i = explode(',', $link);
        if (count($i) > 1)
            $link = $i;

        if (is_array($link)) :
            $l = '';
            foreach ($link as $lk) :
                $l .= url_title(convert_accented_characters($lk), '-', TRUE);
            endforeach
            ;
            // $l = str_replace('//', '/', $l);
            $l = $base . $l;
        else :
            $link = str_replace('//', '/', $link);
            $l = $base .'/'. url_title(convert_accented_characters($link), '-', TRUE);
        endif;
        return $l;
    }   
    
     public function engine_link($str){
       if(strpos($str, '(') > 0) $str = strstr($str, '(', true);
       $str = trim($str);
  	   $str = str_replace(".","-",$str);
       $str = url_title(convert_accented_characters($str),'-',TRUE);
       return $str;
       
     }
     
      
    function replace_br($string) {
        return preg_replace("/(<br\s*\/?>\s*)+/i", "<br />", $string);
    }

}


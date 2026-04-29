<?php
// PHP 7 compatible functions
if (!function_exists('array_key_first')) {
    function array_key_first(array $arr) {
if (is_array($arr) and count($arr) > 0) foreach ($arr as $key => $unused) {
      return $key;
    }
   return null;
  }
}

if (! function_exists("array_key_last")) {
    function array_key_last($array) {
        if (!is_array($array) || empty($array)) {
            return NULL;
        }
        return array_keys($array)[count($array)-1];
    }
}

if(!function_exists("array_column"))
{
    function array_column($array,$column_name)
    {
        return array_map(function($element) use($column_name){return $element[$column_name];}, $array);
    }
}

if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) {
        return $needle !== '' && mb_strpos($haystack, $needle) !== false;
    }
}

//End php 7 compatibles
?>

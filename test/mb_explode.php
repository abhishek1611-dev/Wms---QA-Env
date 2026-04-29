<?php
echo "<pre>";

$data=<<<TEXT
Special order from vendor PA1: 2 KAR 5156, DIRECT IGNITION COIL UNIT\nSpecial order: 1 FPS BLAH, TEST NIF PART
TEXT;

$data=str_replace("\n","~~",$data);
$sep=chr(27);
$data=str_replace("~~",$sep,$data);
//$d=mb_str_split("~~",$data);
$d=explode($sep,$data);
print_r($d);

//if( !function_exists('mb_str_split')){
function mb_str_split(  $string = '', $length = 1 , $encoding = null ){
        if(!empty($string)){
            $split = array();
            $mb_strlen = mb_strlen($string,$encoding);
            for($pi = 0; $pi < $mb_strlen; $pi += $length){
                $substr = mb_substr($string, $pi,$length,$encoding);
                if( !empty($substr)){
                    $split[] = $substr;
                }
            }
        }
        return $split;
    }
//}

<?php
require "../include/cl_pwpost.php";

echo "<pre>";
$auth=array(
"apiKey"=> "1c3cb461-14b9-4a4b-8198-46f122c69d20",
"partnerId"=> "RWMS",
"systemId"=> "FPS"
);
$baseurl="http://pwdevapp2.partswatch.com/dev2_58_05_00_app/RestApi/External/rwms/v1";
$baseurl="http://zeus4a.partswatch.com/pw_apps/RestApi/External/rwms/v1";
$turl="{$baseurl}/token";

$post=<<<TEXT
{"SOH":{"OrderType":"O","OrderId":"123495","Company":"1","Date":"06\/09\/2023 03:05:56","shipVia":"UPS"},"SOD":[{"OrderId":"123495","line_num":"1","user_id":"1","p_l":"WIX","part_number":"51064","qty_ship":"1","uom":"EA","location":"B-04-12-B","inv_code":"0"}],"SOE":{"OrderId":"123495","Sent":1}}
TEXT;


$post1=<<<TEXT
{"SOH":{"OrderType":"O","OrderId":"466644","Company":"1","Date":"08\/01\/2023 12:21:11","shipVia":""},"SOD":[{"OrderId":"466644","line_num":"1","user_id":"User not found","p_l":"WIX","part_number":"51515","qty_ship":"2","uom":"EA","location":"A-07-16-B","inv_code":"0"}],"SOE":{"OrderId":"466644","Sent":1}}
TEXT;

echo "URL: {$baseurl}\n\n";
echo "Sending: {$post}\n\n";
echo "Result:";

$pw=new TPOST;
//$pw->init($baseurl,$auth);
//$rc=$pw->getToken();
//print_r($pw);
//$rc=getToken($turl,$auth);
$rc=$pw->Send("Ship",$post);
print_r($rc);
print_r($pw);

// END of test program

?>


<?php
//require "../include/cl_pwpost.php";
require "cl_pwpost.php";

echo "<pre>";
//"systemId"=> "DEV"
$auth=array(
"apiKey"=> "1c3cb461-14b9-4a4b-8198-46f122c69d20",
"partnerId"=> "RWMS",
"systemId"=> "FPS"
);
$baseurl="http://zeus4a.partswatch.com/pw_apps/RestApi/External/rwms/v1";
//$baseurl="http://pwdevapp2.partswatch.com/dev2_58_05_00_app/RestApi/External/rwms/v1";
//$baseurl="http://pwdevapp2.partswatch.com/dev2_59_00_00_app/RestApi/External/rwms/v1";

$turl="{$baseurl}";

$post=<<<TEXT
{
  "INVT": [ {
    "company": 1,
    "p_l": "LQM",
    "partNumber": "2331"
    },{
    "company": 1,
    "p_l": "LQM",
    "partNumber": "2332"
    } ]
}
TEXT;

$tmp=json_decode($post);
print_r($tmp);

$dt=json_encode(date("Y/m/d h:i:s"));
$adjust=<<<JSON
{"ADJ":[{"taskId":0,"DateTime":{$dt},"userId":"*WMS","company":1,"PL":"WIX","PartNumber":"51515","PartUOM":"EA","Bin":"C W 036","Qty":"-1","Lot":"","MdseType":" ","PrevMdseType":" ","Reason":"Adjustment"}]}
JSON;
//echo $adjust;
echo "Sending to {$baseurl}\n";
echo "Request\n";
echo "{$post}\n";


$pw=new TPOST;
//$pw->init($baseurl,$auth);
//$rc=$pw->getToken();
$pw->url=$baseurl;
$pw->auth=$auth;
//print_r($pw);
//exit;
//$rc=getToken($turl,$auth);
//$rc=$pw->Send("Adjust",$adjust);
$rc=$pw->Send("StkChk",$post);
echo "Response\n";
print_r($rc);

echo "Class contents\n";
print_r($pw);

// END of test program

?>

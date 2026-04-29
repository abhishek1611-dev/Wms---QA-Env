<?php
require "../include/cl_pwpost.php";

echo "<pre>";
$auth=array(
"apiKey"=> "c49cb504-cc9b-49c7-8f2e-dab3d165f943",
"partnerId"=> "RWMS",
"systemId"=> "FPS"
);
$baseurl="http://escan.partswatch.com/pw_apps/RestApi/External/rwms/v1";
$turl="{$baseurl}/token";

$post=<<<TEXT
{
    "ADJ": [
        {
            "taskId": 26,
            "DateTime": "2024\/04\/29 02:14:07",
            "userId": "Danny S",
            "company": 1,
            "PL": "INA",
            "PartNumber": "5320623100",
            "PartUOM": "EA",
            "Bin": "L C 4 ",
            "Qty": "-1",
            "Lot": "",
            "MdseType": " ",
            "PrevMdseType": " ",
            "Reason": "Adjustment"
        }
    ]
}
TEXT;


echo "URL: {$baseurl}\n\n";
echo "Sending: {$post}\n\n";
echo "Result:";

$pw=new TPOST;
//$pw->init($baseurl,$auth);
//$rc=$pw->getToken();
//print_r($pw);
//$rc=getToken($turl,$auth);
$rc=$pw->Send("Adjust",$post);
print_r($rc);
echo $pw->httpStatus;

// END of test program

?>

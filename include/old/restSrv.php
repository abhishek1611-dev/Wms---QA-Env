<?php
// restSrv.php - REST service, convert array to json and send via curl
/*
 pass in url and array of fldnames=>values

$f=array("action"=>"fetchall",
"numRows"=>10,
"startRec"=>1,
"company"=>1,
"custname"=>"");
$rc=restSrv("http://localhost/nwms/servers/PICK_srv.php",$f);
echo $rc; // echo's json
// or 
echo "<pre>";
print_r(json_decode($rc,true)); // dumps array
*/

function restSrv($url,$fields)
{
 $json="";
 if (!is_array($fields)) return false;
 if (count($fields))
 {
  $w=json_encode($fields);
  if ($w) $json=$w;
 } // end count fields

 $ch = curl_init();
 curl_setopt($ch, CURLOPT_URL, $url);
 curl_setopt($ch, CURLOPT_POST, 1);
 curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
 curl_setopt ($ch, CURLOPT_SSL_VERIFYPEER, 0);
 curl_setopt ($ch, CURLOPT_SSL_VERIFYHOST, 0);
 $result = curl_exec($ch);
 curl_close($ch);
 return $result;
}
?>

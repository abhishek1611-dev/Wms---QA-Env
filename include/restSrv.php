<?php
// restSrv.php - REST service, convert array to json and send via curl
/*
 07/21/22 dse add master server processor
 12/05/24 dse add calledFrom to every request

 pass in url and array of fldnames=>values

$f=array("action"=>"fetchall",
"numRows"=>10,
"startRec"=>1,
"company"=>1,
"custname"=>"");
$rc=restSrv("http://localhost/wms/servers/PICK_srv.php",$f);
echo $rc; // echo's json
// or
echo "<pre>";
print_r(json_decode($rc,true)); // dumps array
*/

function restSrv($url, $fields)
{
    $srvName = basename($url);
    $json = "";
    if (!is_array($fields)) { return false; }
    if (count($fields)) 
     {
      if (!isset($fields["calledFrom"])) $fields["calledFrom"]=basename($_SERVER["PHP_SELF"]);
      if (!isset($fields["userId"]) and isset($_SESSION["wms"]["UserID"])) $fields["userId"]=$_SESSION["wms"]["UserID"];

      $w = json_encode($fields);
      if ($w) { $json = $w; }
     }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    $result = curl_exec($ch);

    // Check for cURL errors
    if ($result === false) 
     {
        $error = curl_error($ch);
        error_log("cURL Error: $error");
        echo "cURL Error: $error";
     }

    curl_close($ch);
    return $result;
}
?>

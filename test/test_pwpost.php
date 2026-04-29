<?php
echo "<pre>";

$auth=array(
"apiKey"=> "3e3cc1b9-b397-4de2-b9d6-f36487a356cd",
"partnerId"=> "RWMS",
"systemId"=> "DEV"
);
$baseurl="http://pwdevapp2.partswatch.com/dev2_58_05_00_app/RestApi/External/rwms/v1";
$turl="{$baseurl}/token";
$surl="{$baseurl}/orderShipped";
$rurl="{$baseurl}/OrderReceived";

$post=<<<TEXT
{"SOH":{"OrderType":"O","OrderId":"123495","Company":"1","Date":"06\/09\/2023 03:05:56","shipVia":"UPS"},"SOD":[{"OrderId":"123495","line_num":"1","user_id":"1","p_l":"WIX","part_number":"51064","qty_ship":"1","uom":"EA","location":"B-04-12-B","inv_code":"0"}],"SOE":{"OrderId":"123495","Sent":1}}
TEXT;

echo "{$surl}\n";
//$rc=getToken($turl,$auth);
$rc=token_sspost($turl,$surl,$auth,$post);
print_r($rc);



function token_sspost($turl,$url,$auth, $post) 
{
 /* turl = get token url
    url  = post url
    auth = is an array of apiKey, partnerId, systemId from config
    post = the json data to post
 */
 
 // post is an array of fields to post
 $data = json_encode($post); // Encode the data array into a JSON string
 $token=getToken($turl,$auth);
 if ($token === false) return false;
 $ch = curl_init($url); // Initialise cURL
 $authorization = "Authorization: Bearer {$token}"; // Prepare the authorisation token

 $options=array(
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_POST => 1,
  CURLOPT_POSTFIELDS =>$post,
  CURLOPT_SSL_VERIFYPEER => 0,
  CURLOPT_SSL_VERIFYHOST => 0
 );
 $rc=curl_setopt_array($ch, $options);
 curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json' , $authorization )); // Inject the token into the header


 $result = curl_exec($ch); // Execute the cURL statement
 curl_close($ch); // Close the cURL connection
 return json_decode($result,true); // Return the received data
} // end token_sspost

function getToken($url,$auth)
{
 // auth is an array of apiKey, partnerId, systemId from config
 if (is_array($auth)) $post=json_encode($auth);
                      else return false;
 $ch = curl_init($url);
 $options=array(
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'POST',
  CURLOPT_POSTFIELDS =>$post,
  CURLOPT_SSL_VERIFYPEER => 0,
  CURLOPT_SSL_VERIFYHOST => 0,
  CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
 );
 $rc=curl_setopt_array($ch, $options);
 $response = curl_exec($ch);
 curl_close($ch);
 $result = json_decode($response,true);
 if (json_last_error() === JSON_ERROR_NONE) {
    // JSON is valid
  return $result["token"];
 }
 else return false;
} // end getToken
?>

<?php

function token_sspost($url,$token, $post) 
{
 // post is an array of fields to post
 $ch = curl_init($url); // Initialise cURL
 $data = json_encode($post); // Encode the data array into a JSON string
 $token=getToken($url,$auth)
 $authorization = "Authorization: Bearer {$token}"; // Prepare the authorisation token
 curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json' , $authorization )); // Inject the token into the header
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
 curl_setopt($ch, CURLOPT_POST, 1); // Specify the request method as POST
 curl_setopt($ch, CURLOPT_POSTFIELDS, $data); // Set the posted fields
 curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
 curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
 curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
 $result = curl_exec($ch); // Execute the cURL statement
 curl_close($ch); // Close the cURL connection
 return json_decode($result,true); // Return the received data
} // end token_sspost

function getToken($url,$auth)
{
 // auth is an array of apiKey, partnerId, systemId from config
 if (is_array($auth)) $post=json_encode($auth);
                      else return false;
 $curl = curl_init();
 $options=array(
  CURLOPT_URL => $url,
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
 curl_setopt_array($curl, $options);
 $response = curl_exec($curl);
 curl_close($curl);
 return $response;
} // end getToken
?>

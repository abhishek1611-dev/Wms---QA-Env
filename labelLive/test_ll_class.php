<?php
// Test Program for class **********************************************
// works with Mikes machine 1/9/25

echo "<pre>";

$copies=1;
$comp=1;
$labelId=1;

//Print the Label
$ll = new LabelLive;
$ll->init($comp,$labelId,$copies);
$rc=$ll->getData("10157","iship");
//echo "here";
//print_r($ll);
//print_r($rc);
//exit;
$rc1=$ll->llprint($rc,$copies);
print_r($ll);
print_r($rc);

echo "Sending to {$ll->pc_ip} port: {$ll->pc_port} api: {$ll->api}\n";
echo "\nResult {$ll->status}\n";

//print_r($ll);

// End Test Program for class ******************************************

// test_ll_class.php ***************************************************
//
// Class to post data stream for LabelLive using curl
//
// To check communication with PC and if label prints,
// switch the $api, $pc_ip and $pc_port variables below to the
// labelLive api and the ip and port of the PC

class LabelLive
{
var $comp=0;
var $labelId=0;
//var $printer="preview";
var $orderNum=0;
var $copies=1;
var $labelFileName="wmsLabelLive";
var $labelType="ship";
var $labelData="";
var $api="api/v1/print";
//var $api="/wms/labelLive/tll.php"; // testing to this host
var $pc_ip     ="192.168.168.65"; // Put you PC ip address here
var $pc_port   ="11180";     // put port label live is listening on here
//var $pc_port   ="80";    // testing to this host
//var $pc_printer="Preview";   // put Preview or PC's printer name here
var $pc_printer="System-Brother TD-4550DNWB (Copy 1)";
var $pc_window="hide";       // put show, hide or minimize here
var $status="";
var $views=array(
        "ship"=>"shipLabel",
        "shipDtl"=>"shipDtl",
        "upc"=>"upcLabel",
        "part"=>"partt:abel",
        "bin"=>"binLabel",
        "tote"=>"toteLabel",
        "zone"=>"zoneLabel"
        );

function init($comp,$lid,$copies=1)
 {
  if ($copies > 0) $this->copies=$copies;
  $this->comp=$comp;
  $this->labelId=$lid;
  $this->getLabel();
 } // end function init

function llprint($data,$copies)
 {
   $this->llpost($data,$copies);
 }
function getLabel()
 {
  $rjson=<<<JSON
{
    "label_id": "1",
    "label_desc": "Shipping Label",
    "company": "1",
    "labelType": "ship",
    "labelFileName": "{$this->labelFileName}",
    "pc_ip": "$this->pc_ip",
    "pc_port": "{$this->pc_port}",
    "pc_printer": "{$this->pc_printer}",
    "pc_window": "{$this->pc_window}"
}
JSON;
  $this->labelData=json_decode($rjson,true);
 } // end getLabel

function getData($key,$func)
 { // getData
  $rjson=<<<JSON
{
"order": {
"order_num": "10157",
"host_order_num": "85202",
"cust_po_num": "PO545",
"customer_id": "1010",
"pic_done": "2024-08-16 10:04:54",
"ship_via": "VIA",
"shipping_instr": "ShipIn",
"special_instr": "SpecIn",
"customer_name": "ARDEN HIGH TECH AUTO REPAIR ",
"Address": "2620 ARDEN WAY N10",
"city": "SACRAMENTO, CA 95825-1364",
"company_address": "456 Main",
"company_city": "AnyTown",
"company_state": "CA",
"company_zip": "91123",
"company_abbr": "JD1",
"company_logo": "/wms/images/Dev_Ap.png"
},
"items": [
  {
"p_l": "WIX",
"part_number": "24314",
"part_desc": " ",
"qty_ord": "1"
}
]
}
JSON;
  $w=json_decode($rjson,true);
  $ret=array(
   "ITEM_COUNT"=> count($w["items"]),
    "IS_NOT_ORDER_ONLY"=> "False",
    "PO_NUMBER"=> $this->escapeHtml($w["order"]["cust_po_num"]),
    "CUSTOMER_NUMBER"=> $this->escapeHtml($w["order"]["customer_id"]),
    "ITEM_DESCRIPTION"=> $this->escapeHtml($w["items"][0]["part_desc"]),
    "CUSTOMER_NAME"=> $this->escapeHtml($w["order"]["customer_name"]),
    "CUSTOMER_ADDRESS"=> $this->escapeHtml($w["order"]["Address"]),
    "CITY_STATE_ZIP"=> $this->escapeHtml($w["order"]["city"]),
    "PART_NUMBER"=> $this->escapeHtml($w["items"][0]["part_number"]),
    "LINE_CODE"=> $this->escapeHtml($w["items"][0]["p_l"]),  // should be Line code not order
    "ORDER_NUMBER"=> $this->escapeHtml($w["order"]["host_order_num"]),
    "LOGO_URL"=> "",
    "SHIPPING_SPECIAL_INSTRUCTIONS"=> $this->escapeHtml($w["order"]["shipping_instr"])
    . "<br>" . $this->escapeHtml($w["order"]["special_instr"]),
    "ORDER_DATE"=> $this->escapeHtml($this->eur_to_usa($w["order"]["pic_done"],false)),
    "ITEM_INDEX" => 1,
    "TOTAL_ITEMS_IN_ORDER" => 1
);

  return $ret;
 } // end getData

function eur_to_usa($inDate,$incTime=true) // convert ISO date to usa
 {
  $frmt="m/d/Y";
  if ($incTime) $frmt="m/d/Y H:i:s";
  return(date($frmt,strtotime($inDate)));
 } // end eur_to_usa

function escapeHtml($in)
 {
  $human = array("&","<", ">","|",'"',"'");
  $machine   = array("&amp;","&lt;", "&gt;", "!","&quot;","&apos;");
  $out=str_replace($human, $machine,$in);
  return $out;
 } // end escapeHtml

function llpost($vars,$copies)
 {
  $API=$this->api;
  $design =$this->labelData["labelFileName"];
  $printer=urlencode($this->labelData["pc_printer"]);
  $window =$this->labelData["pc_window"];
  $pcurl  =$this->labelData["pc_ip"] . ":" . $this->labelData["pc_port"];

  $data=urlencode(json_encode($vars));
  $url="http://{$pcurl}/{$API}?design={$design}&variables={$data}&printer={$printer}&window={$window}&copies={$copies}";
  $dataFields="";

  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_POST, 1);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $dataFields);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  //curl_setopt($ch, CURLOPT_VERBOSE, 1);
  curl_setopt ($ch, CURLOPT_SSL_VERIFYPEER, 0);
  curl_setopt ($ch, CURLOPT_SSL_VERIFYHOST, 0);
  $result = curl_exec($ch);
  $this->status=$result;
  $errstr=null;
  if(curl_errno($ch)){
     $errstr = curl_errno($ch).": ".curl_error($ch);
     $this->status="{$errstr}";
  }
  curl_close ($ch);
  if(isset($errstr)){
     return $errstr;
  }
  else return $this->status;
 } // end llpost

} // end class *********************************************************
?>

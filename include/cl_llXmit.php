<?php
// cl_llXmit.php
//
// Class to post data stream using curl for LabelLive
// 12/10/24 dse initial
// 01/09/25 dse correct some urlencodes
// 02/12/26 dse reformat for new fields in ship label
// 03/25/26 dse don't process if order is not found

//error_reporting(E_ALL);

class LabelLive
{
var $db;
var $comp=0;
var $labelId=0;
var $orderNum=0;
var $copies=1;
var $api="api/v1/print";
var $labelType="ship";
var $labelData="";
var $views=array(
	"ship"=>"shipLabel",
	"shipDtl"=>"shipDtl",
	"upc"=>"upcLabel",
	"part"=>"partt:abel",
	"bin"=>"binLabel",
	"tote"=>"toteLabel",
	"zone"=>"zoneLabel"
	);

function init($db,$comp,$lid,$copies=1)
 {
  if ($copies > 0) $this->copies=$copies;
  $this->db=$db;
  $this->comp=$comp;
  $this->getLabel($lid);
 } // end function init

function llprint($data,$copies)
{
//echo "running llpost\n";
   $this->llpost($data,$copies);
}
function getLabel($lid)
{
 $SQL=<<<SQL
 select 
	label_id,
	label_desc,
	company,
	labelType,
	labelFileName,
	pc_ip,
	pc_port,
	pc_printer,
	pc_window
 from LABELS
 where label_id = {$lid}

SQL;
 
$rc=$this->db->query($SQL);
  $numrows=$this->db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $this->db->next_record();
     if ($numrows and $this->db->Record)
     {
      foreach ($this->db->Record as $key=>$data)
       {
        if (!is_numeric($key)) { $this->labelData["$key"]=htmlspecialchars($data); }
       }
     }
    $i++;
  } // while i < numrows
} // end getLabel

function getData($key,$func)
{ // getData
 $SQL="";
 $ret=array();
 if ($this->comp < 1) $this->comp=1;
 switch ($func)
 {
  case "ship": // get by internal order#
  case "iship": // get by internal order#
  case "hship": // get by hostOrder#
   {
     /* ship  return
    [company] => 1
    [company_name] => The Warehouse of Parts
    [company_address] => 456 Main
    [company_city] => AnyTown, CA 91123
    [ctry] => USA
    [order_num] => 10157
    [priority] => 1
    [enter_by] => Sys
    [enter_date] => 01/05/2024
    [ship_via] => VIA
    [copies] => 1
    [CUSTOMER_NUMBER] => 1010
    [CUSTOMER_ADDRESS] => Mr Fixit
12345 Main Street  
Anytown, CA 90211
    [ITEM_COUNT] => 2
    [IS_NOT_ORDER_ONLY] => False
    [PO_NUMBER] => PO545
    [ORDER_NUMBER] => 241267
    [SHIPPING_SPECIAL_INSTRUCTIONS] => SpecIn
ShipIn
    [ORDER_DATE] => 08/16/2024
    [ITEM_DESCRIPTION] =>  
    [PART_NUMBER] =>  
    [LINE_CODE] =>  
    [LOGO_URL] =>  
*/
    if ($func == "iship") $where="where order_num = {$key}\n"; // internal
    else $where="where host_order_num = \"{$key}\"\n";
    $SQL=<<<SQL
select * from {$this->views["ship"]}
{$where}
and company = {$this->comp}
SQL;
    $ret=$this->db->gData($SQL);
    if (isset($ret[1])) $ret=$ret[1];
    if (count($ret) > 0)
    {
    if (isset($ret["addr1"]) and isset($ret["addr2"]))
     {
      $ret["addr1"].=" " . $ret["addr2"];
      unset($ret["addr2"]);
     }
    if (isset($ret["city"]) and isset($ret["state"]))
     { 
      $ret["city"].=", " . $ret["state"] . " " . $ret["zip"];
      if (trim($ret["city"]) == ",") $ret["city"]="";
      unset($ret["state"]);
      unset($ret["zip"]);
     }
    if (isset($ret["company_city"]) and isset($ret["company_state"]))
     { 
      $ret["company_city"].=", " . $ret["company_state"] . " " . $ret["company_zip"];
      unset($ret["company_state"]);
      unset($ret["company_zip"]);
     }
    if (isset($ret["enter_date"]) and isset($ret["pic_done"]))
    {
     $ret["enter_date"]=$this->eur_to_usa($ret["enter_date"],false) ;
     $ret["pic_done"]=$this->eur_to_usa($ret["pic_done"],false) ;
     $ret["copies"]=$this->copies;
    }
    $ret=$this->chkDropShip($ret);
    //remap to conform to test label
      $ret["CUSTOMER_NUMBER"]=$ret["customer_id"];
      unset($ret["customer_id"]);
      $ret["CUSTOMER_NAME"]="{$ret["name"]}";
      $ret["CUSTOMER_ADDR"]="{$ret["addr1"]}";
      $ret["CUSTOMER_CITY"]="{$ret["city"]}";
      //$ret["CUSTOMER_ADDRESS"]="{$ret["name"]}\r\n{$ret["addr1"]}\r\n{$ret["city"]}";
      unset($ret["name"]);
      unset($ret["addr1"]);
      unset($ret["city"]);
      $ret["ITEM_COUNT"]="{$ret["num_lines"]}";
      unset($ret["num_lines"]);
      $ret["IS_NOT_ORDER_ONLY"]="False";
      $ret["PO_NUMBER"]="{$ret["cust_po_num"]}";
      unset($ret["cust_po_num"]);
      $ret["ORDER_NUMBER"]="{$ret["host_order_num"]}";
      unset($ret["host_order_num"]);
      $ret["SHIPPING_SPECIAL_INSTRUCTIONS"]="{$ret["special_instr"]}\r\n{$ret["shipping_instr"]}";
      $ret["SHIPPING_INSTRUCTIONS"]="{$ret["special_instr"]}";
      $ret["SPECIAL_INSTRUCTIONS"]="{$ret["shipping_instr"]}";
      unset($ret["special_instr"]);
      unset($ret["shipping_instr"]);
      $ret["ORDER_DATE"]="{$ret["pic_done"]}";
      unset($ret["pic_done"]);
      $ret["ITEM_DESCRIPTION"]=" ";
      $ret["PART_NUMBER"]=" ";
      $ret["LINE_CODE"]=" ";
      $ret["LOGO_URL"]=" ";
    } // end count ret > 0
   else $ret=false;
    
    break;
   } // end ship
  case "shipDtl":
  case "upc":
  case "part":
  case "bin":
  case "tote":
  case "zone":
   {
    $SQL="";       // set these up when needed
   }
 } // end switch func
   return $ret;
} // end getData

function chkDropShip($in)
{
 if (isset($in[1])) $data=$in[1]; else $data = $in;
 if (!isset($in["order_num"])) return $in;
 $SQL=<<<SQL
  select
name,
addr1,
addr2,
city,
state,
zip,
ctry,
phone,
email
from DROPSHIP
where order_num = {$data["order_num"]}

SQL;
  
  $rc=$this->db->query($SQL);
  $numrows=$this->db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $this->db->next_record();
     if ($numrows)
     {
        $data["name"]=$this->db->f("name");
        $data["addr1"]=$this->db->f("addr1");
        $data["addr1"].=" " . $this->db->f("addr2");
        $data["city"]=$this->db->f("city");
        $data["city"].=", " . $this->db->f("state");
        $data["city"].=" " . $this->db->f("zip");
        $data["ctry"]=$this->db->f("ctry");
     }
     $i++;
   } // while i < numrows
  return $data;
}

function eur_to_usa($inDate,$incTime=true) // convert ISO date to usa
{
 $frmt="m/d/Y";
 if ($incTime) $frmt="m/d/Y H:i:s";
 return(date($frmt,strtotime($inDate)));
}


/*
setup labelType table

create table LABELS
(
        label_id integer auto_increment primary key,
        label_desc varchar(30) NULL DEFAULT "",
        company smallint default 0,
        labelType varchar(12) NULL DEFAULT "", -- ship, shipDtl, upc, part, bin, tote, zone
        labelFileName varchar(128) NULL DEFAULT "", -- name of label design file
        pc_ip varchar(128) NULL DEFAULT "",
        pc_port smallint default 0,
        pc_printer varchar(128) NULL DEFAULT "", -- name of printer or preview
        pc_preview varchar(8) NULL DEFAULT "show" -- show, hide, minimize
)
;



setup view for each label type with data defined

arguments to PC
PC with labelLive on it full url with port#
$llapi="/api/v1/print";

printer url:  {$ip}::{$port}/{$api}

$templateName="wmsLabelLive";  // template filename on PC
?design=wmsLabelLive

&variables=%7B%22ITEM_COUNT%22%3A1%2C%22IS_NOT_ORDER_ONLY%22%3A%22False%22%2C%22ITEM_DESCRIPTION%22%3A%22%20%22%2C%22PART_NUMBER%22%3A%227401%22%2C%22LINE_CODE%22%3A%2210175%22%2C%22ORDER_NUMBER%22%3A%2210175%22%2C%22LOGO_URL%22%3A%22logo.png%22%2C%22ORDER_DATE%22%3A%222024-11-08%22%7D

&printer=Preview

&window=show

&copies=1

*/

function llpost($vars,$copies)
 {
  $API=$this->api;
  $design =urlencode($this->labelData["labelFileName"]);
  $printer=urlencode($this->labelData["pc_printer"]);
  $window =$this->labelData["pc_window"];
  $pcurl  =$this->labelData["pc_ip"] . ":" . $this->labelData["pc_port"];

  $data=urlencode(json_encode($vars));
  $url="http://{$pcurl}/{$API}?design={$design}&variables={$data}&printer={$printer}&window={$window}&copies={$copies}";
  $dataFields="";
//echo "URL={$url}\n";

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
//echo $result;
  $errstr=null;
  if(curl_errno($ch)){
     $errstr = curl_errno($ch).": ".curl_error($ch);
     $this->status="{$errstr}";
  }
//echo $errstr;
  curl_close ($ch);
  if(isset($errstr)){
     return $errstr;
  }
  else return $this->status;
 } // end llpost

} // end class *********************************************************
?>

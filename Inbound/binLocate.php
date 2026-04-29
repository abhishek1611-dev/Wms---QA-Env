<?php
//binLocate.php -- Query a part and return qty and locations
//11/13/24 dse initial


/*TODO
Add company convert


*/
$LOGFILE="/tmp/binLocate.log";
$debug=false;

$setConfig=true;
require("config.php");

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/wr_log.php");
require_once("{$wmsInclude}/restSrv.php");

$RESTSRV="http://{$wmsIp}{$wmsServer}/COMPANY_srv.php";

$db=new WMS_DB;
$pr=new PARTS;
// set_time_limit(0);

if (!isset($_REQUEST["rwms"]))
{
 $newcode=401;
 header('X-PHP-Response-Code: '.$newcode, true, $newcode);
 exit;
}

// Application Specific Variables -------------------------------------

//temp
$inputdata = file_get_contents("php://input");
wr_log($LOGFILE,$inputdata);
$in=json_decode($inputdata,true);
// if ($in === null) exit with error
/*
 $in=array("WhseLoc"=>array(
   0=>array("Company"=>1,"PL"=>"BSH","PartNumber"=>"7401"),
   1=>array("Company"=>1,"PL"=>"BSH","PartNumber"=>"7405")
  )
 );
 $in=array("WhseLoc"=>array("Company"=>9,"PL"=>"BSH","PartNumber"=>"7401"));
*/
if (isset($in["WhseLoc"]["PL"])) $inType=0;
else  $inType=count($in["WhseLoc"]);
// end temp

/*
inputdata should be array
WhseLoc[
 0=>Company, PL, PartNumber
 ...
 ]
*/

if (isset($in["WhseLoc"]) and $inType > 0)
{ // it's an array of parts
 $i=0;
 foreach($in["WhseLoc"] as $key=>$p)
 {
  // check if these are set
  $comp=$p["Company"];
  $pl=$p["PL"];
  $part=$p["PartNumber"];
  $ret[$i]=getWhseLoc($pr,$comp,$pl,$part);
  $i++;
 }
} // end it's an array of parts
else
{ // single part
 $p=$in["WhseLoc"];
  $comp=$p["Company"];
 $pl=$p["PL"];
 $part=$p["PartNumber"];
 $ret=getWhseLoc($pr,$comp,$pl,$part);
} // single part

$rstat=200;
header("X-PHP-Response-Code: {$rstat}", true, $rstat);
$r=array("WhseLoc"=>$ret);
$x=json_encode($r);

if ($inType < 1) $s="Single Part"; else $s="Multiple Parts";
 header('Content-Type: application/json');
//echo "<pre>Single {$s}\n</pre>" ;
//echo  json_encode($in,JSON_PRETTY_PRINT);
//echo "<pre>\nResponse\n</pre>" ;
//echo  json_encode($r,JSON_PRETTY_PRINT);
echo $x;
//print_r($r);


function getWhseLoc($pr,$hcomp,$pl,$part)
{
 $ret=array();
 $comp=convert_comp($hcomp);
 if ($comp == 0 or $comp == "")
 { // invalid company
  $ret["Error"]=-2;
  $ret["Company"]=$hcomp;
  $ret["PL"]="{$pl}";
  $ret["PartNum"]="{$part}";
  $ret["Message"]="Invalid Company Requested";
  $ret["status"]=401;
  return $ret;
 } // invalid company

 $scaninput=trim($pl) . trim($part);
 $pnum=trim(strtoupper($scaninput));
 $parts=$pr->chkPart($pnum,$comp);
 $ret["status"]=200;
 if (isset($parts["status"]))
 { // status is set
  if ($parts["status"] == -35)
   {
    $ret["Error"]=-1;
    $ret["Company"]=$hcomp;
    $ret["PL"]="{$pl}";
    $ret["PartNum"]="{$part}";
    $ret["Message"]="Part Not Found";
    $ret["status"]=401;
   } // part not found
  else
   { // part found
    $ret["Company"]=$hcomp;
    $ret["PL"]=$pl;
    $ret["PartNumber"]=$part;
    $ret["Description"]=$parts["Result"]["part_desc"];
    $ret["UOM"]=$parts["Result"]["unit_of_measure"];
    $qty=0;
    if (isset($parts["WhseQty"][1]["qty_avail"])) $qty=$parts["WhseQty"][1]["qty_avail"];
    $ret["QtyAvail"]=$qty;
    $qty=0;
    if (isset($parts["WhseQty"][1]["qty_alloc"])) $qty=$parts["WhseQty"][1]["qty_alloc"];
    //$ret["QtyOnPick"]=$qty;
    $pb="";
    if (isset($parts["WhseQty"][1]["primary_bin"])) $pb=$parts["WhseQty"][1]["primary_bin"];
    $ret["PrimaryBin"]=$pb;
    $ret["WhseLoc"]=array();
    if (isset($parts["WhseLoc"]) and count($parts["WhseLoc"]) > 0)
    {
     $i=0;
     foreach($parts["WhseLoc"] as $key=>$bin)
     {
      if ($bin["whs_qty"] > 0 or $bin["whs_alloc"] > 0)
      {
       $ret["WhseLoc"][$i]["Location"]=$bin["whs_location"];
       $ret["WhseLoc"][$i]["Qty"]=$bin["whs_qty"];
       //$ret["WhseLoc"][$i]["OnPick"]=$bin["whs_alloc"];
       $ret["WhseLoc"][$i]["UOM"]=$bin["whs_uom"];
       $ret["WhseLoc"][$i]["BinType"]=$bin["whs_code"];
       $i++;
      }
     } // end foreach whseloc 
    } // end WhseLoc is set and count > 0
   } // part found
 } // status is set
 //else
 //if (isset($($parts
 
//print_r($ret);
//print_r($parts);
 return $ret;
} // end function getWhseLoc

function convert_comp($hostcomp)
{
 global $RESTSRV;
 $r=array("action"=>"convert","host_company"=>$hostcomp);
 $rc=restSrv($RESTSRV,$r);
 $w=(json_decode($rc,true));
 $ret=$w["company_number"];
 if ($ret == "") $ret=0;
 return $ret;
} // end convert_comp

 
?>

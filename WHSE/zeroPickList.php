<?php
// zeroPickList.php - generate list of items to be inventoried
// 8/8/22 dse initial
// 01/23/26 dse initalize comp to company_num

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

session_start();

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

if (isset($_SESSION["wms"])) require($_SESSION["wms"]["wmsConfig"]);
else require("{$wmsDir}/config.php");

$thisprogram="zeroPickList.php";
if (!isset($wmsInclude)) $wmsInclude="{$wmsDir}/include";
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_Bluejay.php");

$excel="";
if (isset($_REQUEST["excel"])) $excel=$_REQUEST["excel"]; else $excel="";
if (isset($_REQUEST["criteria"])) $criteria=$_REQUEST["criteria"]; else $criteria="";
if (isset($_REQUEST["referer"])) $REFER=$_REQUEST["referer"]; else $REFER="{$top}/webmenu.php";
if ($REFER == "0" or $REFER=="") $REFER="{$top}/webmenu.php";
if (isset($_REQUEST["SORT"])) $SORT=$_REQUEST["SORT"]; else $SORT=0;
//echo "<pre>";
//echo "SORT={$SORT}\n";
//print_r($_REQUEST);
//exit;
if (isset($_REQUEST["floathdr"])) $floathdr=$_REQUEST["floathdr"]; else $floathdr="";
$y="";
$yr=date("Y");
//$yr=$yr - 1;
$fdd=$yr . date("/m/") . "01";
isset($_REQUEST["fdate"]) ? $fdate=$_REQUEST["fdate"] : $fdate=$fdd;
isset($_REQUEST["tdate"]) ? $tdate=$_REQUEST["tdate"] : $tdate=date("Y/m/d");
isset($_REQUEST["vtype"]) ? $vtype=$_REQUEST["vtype"] : $vtype=3;

if (isset($_REQUEST["B1"])) $B1=$_REQUEST["B1"]; else $B1="";

//Search Criteria and passed variables
isset($_REQUEST["loc"]) ? $loc=strtoupper($_REQUEST["loc"]) : $loc="";
isset($_REQUEST["PL"]) ? $PL=strtoupper($_REQUEST["PL"]) : $PL="";
isset($_REQUEST["comp"]) ? $comp=$_REQUEST["comp"] : $comp=$company_num;
isset($_REQUEST["numRecs"]) ? $numRecs=$_REQUEST["numRecs"] : $numRecs=0;

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/cl_rpt.php");


//Start report
$need_input_before_find=false;
$report=new Report;
$report->init();
$report->B1=$B1;
$report->B1="Run Report";
$report->excel=$excel;
$report->REFER=$REFER;
$report->showpipe=true;
$report->fieldDelimiter="       ";
$B1="Run Report";

$fd=date("m/d/y",strtotime($fdate));
$td=date("m/d/y",strtotime($tdate));

$report->title="Zero Picked Report {$fd} - {$td}";
// Custom Report Settings
// Fields [name]="align,mask,title,class (if not 0)"
$report->fields["Name"]="L,";
$report->fields["OrderNum"]="L,";
$report->fields["OrderDate"]="L,";
$report->fields["PickDate"]="L,";
$report->fields["OrderStatus"]="L,";
$report->fields["Bin"]="L,";
$report->fields["PL"]="L,";
$report->fields["PartNumber"]="L,";
$report->fields["PartDesc"]="L,";
$report->fields["QtyToPick"]="R,";
$report->fields["QtyAvail"]="R,,'Qty Available at time Pick was Released'";
$report->fields["QtyPicked"]="R,";
$report->fields["TimesZeroPicked"]="R,";

$prevPart="";

//for computed fields, use BeforeShowRecord else comment it out
function BeforeShowRecord($record,$fields)
{
//Calculate all the fields needed here
global $prevPart;
global $report;

 // ditto certain fields when part has multiple bins unless exporting
 if ($report->pipe > 0 or $report->excel > 0) return $record;
 $w=setStatSO($record["OrderStatus"]);
 $record["OrderStatus"]=$w;
 if ($record["PartNumber"] == $prevPart)
 {
  $record["PL"]="\"";
  //$record["PartDesc"]="\"";
  // $record["BinQty"]="\"";
  // $record["OnPick"]="\"";
 }

return $record ;
} // end function BeforeShowRecord


//xtra - Special considerations for fields
// first char is when, B=before,A=After
// if more than 1 action, add array for field name
// when,form,action
// when,link,href,target
// when,popup,href
// when,checkbox,cb_name,checked
// when,hidden,
// when submit, button value, button name
$report->other_hidden="";

//Set up Sort
$report->SORT=$SORT;
$report->sort[0]["SQL"]=<<<SQL
order by zpuser, order_num, p_l
SQL;

$report->sort[1]["SQL"]=<<<SQL
order by p_l,part_number
SQL;

$report->sort[2]["SQL"]=<<<SQL
order by A.whse_loc,p_l,part_number
SQL;
$report->sort[0]["Desc"]="User, Date, P/L";
$report->sort[1]["Desc"]="P/L Part Number";
$report->sort[2]["Desc"]="Bin, P/L, Part Number";

$order_by=$report->sort[0]["SQL"];
if (isset($SORT)) $order_by=$report->sort[$SORT]["SQL"];


//set criteria
$fd=date("Y-m-d",strtotime($fdate));
$td=date("Y-m-d",strtotime($tdate));
$report->criteria=$criteria;
$report->criteria["types"]["fdate"]="date";
$report->criteria["fdate"]["prompt"]="From Date";
$report->criteria["fdate"]["value"]="{$fd}";
$report->criteria["types"]["tdate"]="date";
$report->criteria["tdate"]["prompt"]="Thru Date";
$report->criteria["tdate"]["value"]="{$td}";
$report->criteria["types"]["PL"]="text";
$report->criteria["PL"]["prompt"]="P/L";
$report->criteria["PL"]["value"]="{$PL}";
$report->criteria["types"]["loc"]="utext";
$report->criteria["loc"]["prompt"]="Bin Location";
$report->criteria["loc"]["value"]="{$loc}";
$report->criteria["types"]["numRecs"]="text";
$report->criteria["numRecs"]["prompt"]="Max # of Parts";
$report->criteria["numRecs"]["value"]="{$numRecs}";

/* Don't have company yet, rem it out ************************************
$db=new WMS_DB;
$cmp=get_companys($db,0);
$report->criteria["types"]["comp"]="select";
$report->criteria["comp"]["prompt"]="Company";
foreach ($cmp as $c=>$cdata)
 {
  $j=strpos($cdata["company_city"],",");
  $d=$c . " - " . substr($cdata["company_city"],0,$j) . " " . $cdata["company_abbr"];
  $report->criteria["comp"][$c]["Desc"]=$d;
  $report->criteria["comp"][$c]["selected"]="";
  if ($comp == $c) $report->criteria["comp"][$c]["selected"]=" selected";
 } // end foreach cmp
// end company ************************************************************ */

/* sample drop down *********************************************************
$report->criteria["types"]["stko"]="select";
$report->criteria["stko"]["prompt"]="Stocking Parts Only";
$report->criteria["stko"][1]["Desc"]="Yes";
$report->criteria["stko"][1]["selected"]="";
$report->criteria["stko"][2]["Desc"]="No";
$report->criteria["stko"][1]["selected"]="";
$report->criteria["stko"][$stko]["selected"]=" selected";

// end sample dropdown **************************************************** */

//Totals section
// Totals [name]="align,#of Dec"
// In Align field, S=SubTotal D=Total Prompt Display

//$report->Totals["PL"]="S,";
//$report->Totals["Date"]="D,";
//$report->Totals["Amount"]="R,2";

// Limit records ---------------------------------------------------------
$limit="";
if ($numRecs > 0) $limit=" LIMIT {$numRecs}";
// end Limit records -----------------------------------------------------

//Set SQL
$where=<<<SQL
where (enter_date between "{$fdate} 00:00:00" and "{$tdate} 12:59:59"
or wms_complete between "{$fdate} 00:00:00" and "{$tdate} 12:59:59")
SQL;
$extra="";
$extra="and p_l like \"{$PL}%\"";
if (trim($loc) <> "") $extra.=" and whs_location like \"{$loc}%\"";

$report->SQL=<<<SQL
select
 CONCAT(first_name," ", last_name) as Name,
 host_order_num as OrderNum,
 DATE_FORMAT(wms_date, "%m/%d/%Y") as OrderDate,
 DATE_FORMAT(wms_complete, "%m/%d/%Y") as PickDate,
 order_stat as OrderStatus,
 A.whse_loc as Bin,
 p_l as PL,
 part_number as PartNumber,
 qtytopick as QtyToPick,
 qty_avail as QtyAvail,
 qty_picked as QtyPicked,
 zero_picked as TimesZeroPicked
from ITEMPULL A,WEB_USERS B, ORDERS, ITEMS C
{$where}
and zero_picked > 0
and B.user_id = zpuser
and C.shadow = A.shadow
and order_num = A.ord_num
and C.ord_num = A.ord_num

{$extra}
{$order_by}
{$limit}
SQL;
// End Custom Report Settings

//Run it

//Add any extra html required here if needed
$dhtm="";
$report->dhtm=$dhtm;

if ($need_input_before_find and $loc == "" and $PL == "")
{
  unset($B1);
  unset($report->B1);
} // prompt user
else
$report->B1="Run Report";
 $report->Run();
//echo "<pre>";
//print_r($report->SQL);
//print_r($report);


function setStatSO($in)
{
 $w="";
 switch ($in)
  {
   case -1:
    $w="Awaiting Product";
    break;
   case 0:
    $w="Not Released";
    break;
   case 1:
    $w="Awaiting Pick";
    break;
   case -2:
    $w="Zero Picked";
    break;
   case 2:
    $w="Being Picked";
    break;
   case 3:
    $w="Being Packed";
    break;
   case 4:
    $w="In Shipping";
    break;
   case 5:
   case 6:
   case 7:
    $w="Complete";
    break;
   case 9:
    $w="Done/Delete";
    break;
  } // end switch in
 return $w;
} // end setStat
?>

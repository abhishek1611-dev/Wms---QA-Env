<?php
// BinCount.php - report of items with more than 1 bin
// 04/18/25 dse initial
// 09/05/25 dse correct justification of BT and Bin
// 10/01/25 dse set mem limit
// 01/23/26 dse initalize comp to company_num

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);
ini_set('memory_limit', '-1');

session_start();

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

if (isset($_SESSION["wms"])) require($_SESSION["wms"]["wmsConfig"]);
else require("{$wmsDir}/config.php");

$thisprogram="cust_list.php";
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

if (isset($_REQUEST["B1"])) $B1=$_REQUEST["B1"]; else $B1="";

//Search Criteria and passed variables
isset($_REQUEST["loc"]) ? $loc=strtoupper($_REQUEST["loc"]) : $loc="";
isset($_REQUEST["noTotes"]) ? $noTotes=1 : $noTotes=0;
isset($_REQUEST["PL"]) ? $PL=strtoupper($_REQUEST["PL"]) : $PL="";
isset($_REQUEST["comp"]) ? $comp=$_REQUEST["comp"] : $comp=$company_num;

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/cl_rpt.php");


//Start report
$need_input_before_find=true;
$report=new Report;
$report->init();
$report->B1=$B1;
$report->B1="Run Report";
$report->excel=$excel;
$report->REFER=$REFER;
$report->showpipe=true;
$report->fieldDelimiter="       ";
$B1="Run Report";

$report->title="Parts with Multiple Bins List";
// Custom Report Settings
// Fields [name]="align,mask,title,class (if not 0)"
$report->fields["PL"]="L,";
$report->fields["PartNumber"]="L,";
$report->fields["PartDesc"]="L,";
$report->fields["UOM"]="L,";
$report->fields["Avail"]="R,";
$report->fields["OnPick"]="R,";
$report->fields["Defect"]="R,";
$report->fields["QtyCore"]="R,";
$report->fields["BT"]="L,,Bin Type";
$report->fields["Bin"]="L,";
$report->fields["BinQty"]="R,";
$report->fields["BinOnPick"]="R,";
$report->fields["BinUOM"]="L,";
$report->fields["BinCount"]="R,";

$prevPart="";

//for computed fields, use BeforeShowRecord else comment it out
function BeforeShowRecord($record,$fields)
{
//Calculate all the fields needed here
global $prevPart;
global $report;

 // ditto certain fields when part has multiple bins unless exporting
 if ($report->pipe > 0 or $report->excel > 0) return $record;
 if ($record["PartNumber"] == $prevPart)
 {
  $record["PartNumber"]="\"";
  $record["Avail"]="\"";
  $record["PartDesc"]="\"";
  $record["UOM"]="\"";
  $record["OnPick"]="\"";
 }
 if ($record["PartNumber"] <> "\"") $prevPart=$record["PartNumber"];
 $report->fields["BT"]="L,,Bin Type";
 $report->fields["Bin"]="L,";
 $report->fields["BinQty"]="R,";
 if ($record["BT"]=="O") $record["BT"]=" ";
 if ($record["BT"]=="P")
 {
  $report->fields["BT"]="L,,,Alt5DataTD";
  $report->fields["Bin"]="L,,,Alt5DataTD";
  $report->fields["BinQty"]="R,,,Alt5DataTD";
  if ($record["BinQty"] < 1) $report->fields["BinQty"]="R,,,Alt2DataTD";
  if ($record["BinQty"] < 0) $report->fields["BinQty"]="R,,,Alt7DataTD";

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
order by p_l,part_seq_num,part_number
SQL;

$report->sort[1]["SQL"]=<<<SQL
order by whs_location , p_l,part_seq_num,part_number
SQL;
$report->sort[0]["Desc"]="P/L Part Number";
$report->sort[1]["Desc"]="Bin, P/L, Part Number";

$order_by=$report->sort[0]["SQL"];
if (isset($SORT)) $order_by=$report->sort[$SORT]["SQL"];


//set criteria
$report->criteria=$criteria;

$report->criteria["types"]["PL"]="text";
$report->criteria["PL"]["prompt"]="P/L";
$report->criteria["PL"]["value"]="{$PL}";

$report->criteria["types"]["loc"]="utext";
$report->criteria["loc"]["prompt"]="Bin Location";
$report->criteria["loc"]["value"]="{$loc}";

$report->criteria["types"]["noTotes"]="checkbox";
$report->criteria["noTotes"]["prompt"]="Ignore Totes";
$report->criteria["noTotes"]["value"]="{$noTotes}";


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


//Set SQL
$where="and p_l like \"{$PL}%\"";
$extra="";
if (trim($loc) <> "") $extra=" and whs_location like \"{$loc}%\"";

$table="BinCount";
if ($noTotes > 0)
{
 $table="BinCount1";
 $extra.=' and whs_location not like "!%"';
}

$report->SQL=<<<SQL

select
p_l as PL,
part_number as PartNumber,
unit_of_measure as UOM,
part_desc as PartDesc,
whs_code as BT ,
whs_location as Bin,
whs_qty as BinQty ,
whs_alloc as BinOnPick,
whs_uom as BinUOM,
qty_avail as Avail,
qty_alloc as OnPick,
binCount
from {$table}, WHSELOC A, PARTS, WHSEQTY C
where company = {$comp}
and  whs_shadow = shadow
{$where}
and shadow_number = shadow
and whs_company = company
and ms_shadow = shadow
and ms_company = company
{$extra}
{$order_by}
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
?>

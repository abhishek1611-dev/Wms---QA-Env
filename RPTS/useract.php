<?php
// useract.php - report of user activity
// 04/14/26 Dse initial

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);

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
isset($_REQUEST["fdate"]) ? $fdate=strtoupper($_REQUEST["fdate"]) : $fdate="";
isset($_REQUEST["tdate"]) ? $tdate=strtoupper($_REQUEST["tdate"]) : $tdate="";
isset($_REQUEST["comp"]) ? $comp=$_REQUEST["comp"] : $comp=$company_num;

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

$report->title="User Activity";
// Custom Report Settings
// Fields [name]="align,mask,title,class (if not 0)"
$report->fields["Comp"]="R,";
$report->fields["user_id"]="R,";
$report->fields["Name"]="L,";
$report->fields["activity_type"]="R,";
$report->fields["activity_date"]="R,";
$report->fields["activity_hour"]="R,";
$report->fields["parts_scanned"]="R,";
$report->fields["parts_not_scanned"]="R,";
$report->fields["part_qty_scanned"]="R,";
$report->fields["part_qty_not_scanned"]="R,";
$report->fields["bins_scanned"]="R,";
$report->fields["bins_not_scanned"]="R,";
$report->fields["errors"]="R,";
$report->fields["errors_resolved"]="R,";
$report->fields["upcs_added"]="R,";

$prevPart="";

//for computed fields, use BeforeShowRecord else comment it out
function BeforeShowRecord($record,$fields)
{
//Calculate all the fields needed here
global $report;
if ($record["parts_scanned"] == 0) $record["parts_scanned"]="";
if ($record["parts_not_scanned"] == 0) $record["parts_not_scanned"]="";
if ($record["part_qty_scanned"] == 0) $record["part_qty_scanned"]="";
if ($record["part_qty_not_scanned"] == 0) $record["part_qty_not_scanned"]="";
if ($record["bins_scanned"] == 0) $record["bins_scanned"]="";
if ($record["bins_not_scanned"] == 0) $record["bins_not_scanned"]="";
if ($record["errors"] == 0) $record["errors"]="";
if ($record["errors_resolved"] == 0) $record["errors_resolved"]="";
if ($record["upcs_added"] == 0) $record["upcs_added"]="";


 // ditto certain fields when part has multiple bins unless exporting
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
$order_by="";
$report->SORT=$SORT;
$report->sort[0]["SQL"]=<<<SQL
order by activity_date desc, activity_hour,activity_type, A.user_id
SQL;
//$report->sort[1]["SQL"]=<<<SQL
//order by wb_location
//SQL;
$report->sort[0]["Desc"]="Pick Path, Bin";
//$report->sort[1]["Desc"]="Bin";

$order_by=$report->sort[0]["SQL"];
if (isset($SORT)) $order_by=$report->sort[$SORT]["SQL"];


//set criteria
$report->criteria=$criteria;
$report->criteria["types"]["fdate"]="date";
$report->criteria["fdate"]["prompt"]="From Date";
$report->criteria["fdate"]["value"]="{$fdate}";
$report->criteria["types"]["tdate"]="date";
$report->criteria["tdate"]["prompt"]="To Date";
$report->criteria["tdate"]["value"]="{$tdate}";
/*
$report->criteria["types"]["Z"]="text";
$report->criteria["Z"]["prompt"]="Zone";
$report->criteria["Z"]["value"]="{$Z}";
*/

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


//Set SQL
$where="";
$where="where company = {$comp}";
$extra="";
if (trim($fdate) <> "")
{
  if (trim($tdate) == "") $extra=" and activity_date = \"{$fdate}\"";
  else $extra =<<<SQL
 and activity_date between "{$fdate}" and "{$tdate}"

SQL;
}

$report->SQL=<<<SQL
select
company,
A.user_id,
CONCAT(first_name," ",last_name) as Name,
activity_type,
activity_date,
activity_hour,
parts_scanned,
parts_not_scanned,
part_qty_scanned,
part_qty_not_scanned,
bins_scanned,
bins_not_scanned,
errors,
errors_resolved,
upcs_added
from USER_ACTIVITY A,WEB_USERS B
{$where}
and B.user_id = A.user_id
{$extra}
{$order_by}
SQL;
// End Custom Report Settings

//Run it

//Add any extra html required here if needed
$dhtm="";
$report->dhtm=$dhtm;

if ($need_input_before_find and $fdate == "")
{
  unset($B1);
  unset($report->B1);
} // prompt user
else
$report->B1="Run Report";
 $report->Run();
//echo "<pre>{$report->SQL}\n";

?>

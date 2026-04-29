<?php
// binList.php - report of Bins with no parts
// 10/27/23 Dse initial
// 12/20/24 Dse Add Pick Path
// 01/23/26 dse initalize comp to company_num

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
isset($_REQUEST["floc"]) ? $floc=strtoupper($_REQUEST["floc"]) : $floc="";
isset($_REQUEST["tloc"]) ? $tloc=strtoupper($_REQUEST["tloc"]) : $tloc="";
isset($_REQUEST["Z"]) ? $Z=strtoupper($_REQUEST["Z"]) : $Z="";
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

$report->title="Empty Bins Report -- Bins with no Parts";
// Custom Report Settings
// Fields [name]="align,mask,title,class (if not 0)"
$report->fields["Comp"]="R,";
$report->fields["Bin"]="L,";
$report->fields["Zone"]="L,";
$report->fields["Aisle"]="L,";
$report->fields["Section"]="L,";
$report->fields["Shelf"]="L,";
$report->fields["SubBin"]="L,";
$report->fields["Width"]="R,";
$report->fields["Depth"]="R,";
$report->fields["Height"]="R,";
$report->fields["Volume"]="R,%1.2f";
$report->fields["PicPath"]="R,";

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
  $record["Putaway"]="\"";
  $record["Defect"]="\"";
  $record["QtyCore"]="\"";
 }
 if ($record["PartNumber"] <> "\"") $prevPart=$record["PartNumber"];
 if ($record["BT"]=="O") $record["BT"]=" ";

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
order by wb_picPath,wb_location
SQL;
$report->sort[1]["SQL"]=<<<SQL
order by wb_location
SQL;
$report->sort[0]["Desc"]="Pick Path, Bin";
$report->sort[1]["Desc"]="Bin";

$order_by=$report->sort[0]["SQL"];
if (isset($SORT)) $order_by=$report->sort[$SORT]["SQL"];


//set criteria
$report->criteria=$criteria;
$report->criteria["types"]["Z"]="text";
$report->criteria["Z"]["prompt"]="Zone";
$report->criteria["Z"]["value"]="{$Z}";
$report->criteria["types"]["floc"]="utext";
$report->criteria["floc"]["prompt"]="From Bin Location";
$report->criteria["floc"]["value"]="{$floc}";
$report->criteria["types"]["tloc"]="utext";
$report->criteria["tloc"]["prompt"]="To Bin Location";
$report->criteria["tloc"]["value"]="{$tloc}";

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
$where="where wb_location like \"%\"";
$extra="";
if (trim($floc) <> "")
{
  if (trim($tloc) == "") $extra=" and wb_location like \"{$floc}%\"";
  else $extra =<<<SQL
 and wb_location between "{$floc}" and "{$tloc}"

SQL;
}

$report->SQL=<<<SQL
select
wb_company as Comp,
wb_location as Bin,
wb_zone as Zone,
wb_aisle as Aisle,
wb_section as Section,
wb_level as Shelf,
wb_subin as SubBin,
wb_width as Width,
wb_depth as Depth,
wb_height as Height,
wb_volume as Volume,
wb_picPath as PicPath

from WHSEBINS
{$where}
and wb_company = {$comp}
{$extra}
{$order_by}
SQL;
// End Custom Report Settings

//Run it

//Add any extra html required here if needed
$dhtm="";
$report->dhtm=$dhtm;

if ($need_input_before_find and $floc == "" and $Z == "")
{
  unset($B1);
  unset($report->B1);
} // prompt user
else
$report->B1="Run Report";
 $report->Run();
?>

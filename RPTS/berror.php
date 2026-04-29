<?php
// berror.php - report of items in inventory
// 12/02/25 dse initial
// 01/26/26 dse ass time stamp

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);
ini_set('memory_limit', '-1');

session_start();

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

if (isset($_SESSION["wms"])) require($_SESSION["wms"]["wmsConfig"]);
else require("{$wmsDir}/config.php");

$thisprogram="berror.php";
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
if (isset($_REQUEST["floathdr"])) $floathdr=$_REQUEST["floathdr"]; else $floathdr=1;

if (isset($_REQUEST["B1"])) $B1=$_REQUEST["B1"]; else $B1="";

//Search Criteria and passed variables
//isset($_REQUEST["loc"]) ? $loc=strtoupper($_REQUEST["loc"]) : $loc="";
//isset($_REQUEST["UPC"]) ? $UPC=strtoupper($_REQUEST["UPC"]) : $UPC="%";

isset($_REQUEST["loc"]) ? $loc=$_REQUEST["loc"] : $loc="";
isset($_REQUEST["UPC"]) ? $UPC=$_REQUEST["UPC"] : $UPC="%";
isset($_REQUEST["cNum"]) ? $cNum=strtoupper($_REQUEST["cNum"]) : $cNum=0;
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

$report->title="Errors Found by Bin Assign";
// Custom Report Settings
// Fields [name]="align,mask,title,class (if not 0)"
$report->fields["Session"]="R,";
$report->fields["Bin"]="L,";
$report->fields["UPC"]="L,";
$report->fields["Error"]="L,";
$report->fields["TimeStamp"]="L,";
$report->fields["Info"]="H,";

//$report->fields["UOM"]="L,";
//$report->fields["BinQty"]="R,";
//$report->fields["Avail"]="R,";
//$report->fields["UserId"]="R,";

$prevPart="";

//for computed fields, use BeforeShowRecord else comment it out
function BeforeShowRecord($record,$fields)
{
//Calculate all the fields needed here
global $prevPart;
global $report;
 if ($record["Error"] == "NOF") $record["Error"]="UPC or Part Number not Found";
 if ($record["Error"] == "NUPC") $record["Error"]="A Part with No UPC was Found in this Bin";

 // ditto certain fields when part has multiple bins unless exporting
 //if ($report->pipe > 0 or $report->excel > 0) return $record;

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
order by this_bin,upc
SQL;
$report->sort[1]["SQL"]=<<<SQL
order by A.count_num,this_bin, upc
SQL;

$report->sort[0]["Desc"]="Bin, UPC";
$report->sort[1]["Desc"]="Session,Bin, P/L, Part Number";

$order_by=$report->sort[0]["SQL"];
if (isset($SORT)) $order_by=$report->sort[$SORT]["SQL"];


//set criteria
$report->criteria=$criteria;
$report->criteria["types"]["loc"]="text";
$report->criteria["loc"]["prompt"]="Bin Location";
$report->criteria["loc"]["value"]="{$loc}";
$report->criteria["types"]["UPC"]="text";
$report->criteria["UPC"]["prompt"]="UPC";
$report->criteria["UPC"]["value"]="{$UPC}";
$report->criteria["types"]["cNum"]="text";
$report->criteria["cNum"]["prompt"]="Count #";
$report->criteria["cNum"]["value"]="{$cNum}";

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
$where="where this_bin like \"{$loc}%\"";
$extra="";
if (trim($UPC) <> "") $extra=" and upc like \"{$UPC}%\"";
if ($cNum > 0) $extra.=" and A.count_num = {$cNum}";

$report->SQL=<<<SQL
select
A.count_num as Session,
this_bin as Bin,
upc as UPC,
part_number as Error,
p_l as Info,
ts as TimeStamp

from BA_ERROR A, BA_BATCH B

{$where}
and B.count_num = A.count_num
and B.company = {$comp}
{$extra}
{$order_by}


SQL;
// End Custom Report Settings

//Run it

//Add any extra html required here if needed
$dhtm="";
$report->dhtm=$dhtm;

if ($need_input_before_find and $loc == "" and $UPC == "")
{
  unset($B1);
  unset($report->B1);
} // prompt user
else
$report->B1="Run Report";
 $report->Run();
// echo "<pre>{$report->SQL}\n</pre>";
?>

<?php

// stockchk.php -- Stock Check a Pat and retrieve all inventory and location
// 03/03/22 dse initial
/*TODO
display tote info,
do an ITEMPULLSelect from $pr for the shadow
possible move the TOTESElect to the same instead of always getting it in chkPart
*/

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_Bluejay.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");

// Application Specific Variables -------------------------------------
$comp=$wmsDefComp;
$temPlate="scanpart";
$title="Stock Check";
$panelTitle="Part";
//$SRVPHP="{$wmsServer}/COMPANY_srv.php";
//$DRPSRV="{$wmsServer}/dropdowns.php";
// end application specific variables ---------------------------------

 $db=new WMS_DB;
$pg=new Bluejay;
$js="";

if (!isset($msg)) $msg="";
$firstField="docNum";
if (!isset($invnum)) $invnum=141;

if (isset($docNum) and isset($docType))
{
 // check vendor/customer
 $ent="C";
 if ($docType == "P") $ent="V";
 $rc=getEntity($db,$ent,$vendCust);
 if ($rc == "")
 {
  $cvt="Customer";
  if ($docType == "P") $cvt="Vendor";
  $msg="Invalid {$cvt}, Please Re-enter";
  $vendCust="";
  $firstField="vendCust";
 } // invalid Customer or Vendor
else
 { // ok to create the export file
  $cdate=date("m/d/Y");
  $lines=count($item);
  switch ($docType)
  {
   case "P":
    $filePrefix="PO";
    $output=<<<TXT
POH|{$comp}|{$docNum}|P|{$vendCust}|{$cdate}|{$lines}|1|{$cdate}| |{$cdate}|0|0| |0|0| |

TXT;
  $i=0;
  foreach ($item as $key=>$lineItem)
  {
   $i++;
   $w=explode('|',$lineItem);
   // set desc to blank for now, may have to either passit or look it up
   $desc=" ";
   $output.=<<<TXT
POD|{$docNum}|{$i}|{$w[0]}|{$w[1]}|{$desc}|{$w[2]}|{$qty[$key]}|{$w[3]}|{$w[4]}|0|{$w[2]}|1|1| | | | | |1

TXT;
  } // end foreach item
    break;
   case "O":
 // format order file 
    $filePrefix="ORDER";
/*
ORD|O|123500|200145|A1|F150|11/21/2022|2|11/21/2022|PO5|1|Y|0|UPS|||N|Special Instr|Ship Inst|
ITM|123500|2|WIX|24013|Cabin Filter|EA|1|1|1|0||1.2||||3|
ITM|123500|3|WIX|24029|Fuel Filter|EA|1|1|1|0||1.2||||3|
ITM|123500|4|WIX|24071|Coolant Filter|EA|1|1|1|0||1.2||||3|
ORL|123500|
*/
    $output=<<<TXT
ORD|O|{$docNum}|{$vendCust}|{$comp}|{$cdate}|Sys|{$cdate}|TESTPO{$docNum}|1|N|0| | | |N| | | 

TXT;
  $i=0;
  foreach ($item as $key=>$lineItem)
  {
   $i++;
   $w=explode('|',$lineItem);
   // set desc to blank for now, may have to either passit or look it up
   $desc=" ";
   $output.=<<<TXT
ITM|{$docNum}|{$i}|{$w[0]}|{$w[1]}|{$desc}|{$w[2]}|{$qty[$key]}|{$qty[$key]}|1|0| |0.00| | | | | 

TXT;
  } // end foreach item
  $output.=<<<TXT
ORL|{$docNum}| 

TXT;

    break;
  } // end switch docType

// write file here
require("{$wmsDir}/Inbound/config.php");
$fname="{$filePrefix}_{$docNum}.txt";
$rc=file_put_contents("{$inDir}/{$fname}",$output);
 $msg="{$rc} bytes written in file {$inDir}/{$fname}";
 $docNum="";
 $vendCust="";
 $docType="P";
 } // ok to create the export file
} // end docnum and type is set
else
{
 $docNum="";
 $vendCust="";
 $docType="P";
}

$dtSel=array("P"=>"","O"=>"");
$dtSel[$docType]="selected";


 $SQL=<<<SQL
select
A.count_line,
p_l,
part_number,
part_desc,
A.qty,
cost,
core,
A.uom

from INV_SCAN A, PARTS B
where count_num = {$invnum}
and shadow_number = A.shadow

SQL;
 $data=$db->gData($SQL);
//echo "<pre>";
//print_r($data);

$msghtm="";
if ($msg <> "") $msghtm=<<<HTML
 <tr>
  <td colspan="5" class="wms-red">{$msg}</td>
 </tr>

HTML;


$htm=<<<HTML
<form name="form1" action="{$thisprogram}" method="post">
<input type="hidden" name="count" value="{$invnum}">
<table class="table table-bordered table-striped">
{$msghtm}
 <tr>
  <td class="FormSubHeaderFont">&nbsp;</td>
  <td colspan="1" class="FormSubHeaderFont">
  <label for "docNum">Document#</label>
  </td>
  <td class="FormSubHeaderFont">
   <input type="text" name="docNum" value="{$docNum}" onchange="allow_submit()">
  </td>
  <td class="FormSubHeaderFont">
 <select name="docType">
  <option {$dtSel["P"]} value="P">Purchase Order</option>
  <option {$dtSel["O"]} value="O">Sales Order</option>
 </select>
  </td>
  <td colspan="1" class="FormSubHeaderFont">
   <input type="text" name="vendCust" value="{$vendCust}" onchange="allow_submit()">
</td>
 </tr>
 <tr>
  <th width="2%" class="FieldCaption">Select</th>
  <th width="2%" class="FieldCaption">P/L</th>
  <th width="20%" class="FieldCaption">Part Number</th>
  <th width="5%" class="FieldCaption">Qty</th>
  <th width="30%" class="FieldCaption">Description</th>
 </tr>

HTML;

foreach ($data as $key=>$p)
{
 $plPart="{$p["p_l"]}|{$p["part_number"]}|{$p["uom"]}|{$p["cost"]}|{$p["core"]}";
  $htm.=<<<HTML
 <tr>
  <td><input checked type="checkbox" name="item[{$key}]" value="{$plPart}"></td>
  <td>{$p["p_l"]}</td>
  <td>{$p["part_number"]}</td>
  <td><input type="number" name="qty[{$key}]" value="{$p["qty"]}"</td>
  <td>{$p["part_desc"]}</td>
 </tr>

HTML;
} // end foreach data

 $htm.=<<<HTML
 <tr>
 <td colspan="5">
<input class="binbutton" type="submit" name="B1" value="Submit">
</td>
 </tr>
</table>
</form>

<script>
 document.form1.{$firstField}.focus();
 document.form1.B1.disabled=true;

function allow_submit()
{
 var ok=false;
 if (document.form1.docNum.value !== "" && document.form1.vendCust.value !== "") ok=true;
 if (ok) document.form1.B1.disabled=false;
}
</script>
</body>
</html>

HTML;
 
$title="Create Test PO or Sales Order";
$pg->title=$title;
$pg->js=$js;
$pg->Display();
echo $htm;

function getEntity($db,$etype,$vendCust)
{
  $ret="";
    $SQL=<<<SQL
select host_id, entity_type
from ENTITY
 where entity_type = "{$etype}"
 and host_id = "{$vendCust}"
SQL;

  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f("host_id");
     }
     $i++;
   } // while i < numrows
 return $ret;

} // end getOneField


?>

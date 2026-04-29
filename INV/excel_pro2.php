<?php
//05/31/2017 dse Add min gp
//10/16/18 dse fix fieldname of part_long_desc
//12/20/24 dse add Pick Path
//02/27/25 dse add remove fname and PL vars

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);
 
session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$wmsInclude}/cl_Bluejay.php");
$wmsHome = $_SESSION['wms']['wmsHome'];

$nextprog = "$wmsHome/INV/schedule_excel_pro.php";
$thisprog = "$wmsHome/INV/schedule_bin_upl.php";

$pg=new Bluejay;

if (isset($_REQUEST["Error"])) $Error=$_REQUEST["Error"]; else $Error="";
if (isset($_REQUEST["referer"])) $referer=$_REQUEST["referer"]; else $referer="";




$pg->title="";
$title=$pg->title;
$pg->js=<<<HTML

HTML;
$pg->Display();
$UserPriv=$spriv_thru;
$UserOper=$operator;
$hidden="";
$fldname="";
$fvals="";
$allfields=load_fields();
$d1field=array();
if (isset($pfield))
{
 foreach($pfield as $fld)
 {
  $hdr=$allfields[$fld]["hdr"];
  $prompt=$allfields[$fld]["prompt"];
  $d1field[$fld]=$allfields[$fld];
  $hidden.=<<<HTML
<input type="hidden"  name="pfields[]" value="{$fld}"/>

HTML;
  $fldname.=<<<HTML
   <th nowrap>{$hdr}</th>

HTML;
  $fvals.=<<<HTML
    <td><i>value</i></td>

HTML;
 } // end foreach pfield
} // isset pfield
else $pfield[0]="mfg_pop_class";

$dis_flds=<<<HTML
   <p style="margin-left:40px">Check the fields below to Upload</p>
   <table class="FormTABLE" cellspacing="2" cellpadding="2" style="margin-left:40px">
    
   <tr>
     <td width="2%" class="ColumnTD"></td>
     <td width="25%" class="ColumnTD">Field</td>
     <td width="50%" class="ColumnTD">Sample Values</td>
    </tr>
    <tr>
     <td width="2%" class="DataTD"><input  type="checkbox" name="" checked disabled></td>
     <td width="25%" class="DataTD">Company No</td>
     <td width="50%" class="DataTD"><strong>REQUIRED</strong></td>
    </tr>
    <tr>
     <td width="2%" class="DataTD"><input  type="checkbox" name="" checked disabled></td>
     <td width="25%" class="DataTD">P/L</td>
     <td width="50%" class="DataTD"><strong>REQUIRED</strong></td>
    </tr>
    <tr>
    <tr>
     <td width="2%" class="DataTD"><input  type="checkbox" name="" checked disabled></td>
     <td width="25%" class="DataTD">Part Number</td>
     <td width="50%" class="DataTD"><strong>REQUIRED</strong></td>
    </tr>
    <tr>
  
   

HTML;
foreach ($allfields as $fld=>$p)
{
 $prompt=$p["hdr"];
 $title=$p["prompt"];
 $sel="";
 if (isset($d1field[$fld])) $sel = "checked";
 $dis_flds.=<<<HTML
  <tr title="{$title}">
   <td><input {$sel} onclick="document.setfield.submit();" class="DataTD" type="checkbox" name="pfield[]" value="{$fld}"></td>
   <td class="DataTD">{$prompt}</td>
   <td class="DataTD">{$title}</td>
  </tr>

HTML;
} // end foreach allfields

$dis_flds.=<<<HTML
   </table>

HTML;
$file_upload=<<<HTML
{$hidden}
<input type="file" size="48" name="FileUpload1_File" onchange="do_upload();"/>
HTML;
//if ($fldname == "") $file_upload="&nbsp;";

$htm = <<<HTML
<table width="60%">
<tr>
 <td valign="top" width="50%">

  <form name="fupload123" action="{$nextprog}" method="post" enctype="multipart/form-data" autocomplete="off">
    <!-- <font color="#666699">
      <h4>{$pg->title}</h4>
      {$file_upload}
      &nbsp;&nbsp;
    </font> -->
   
    <div style="margin-bottom: 15px;">
        <label for="schedule_name">Count Name:</label><br/>
        <input type="text" name="schedule_name" id="schedule_name" style="width: 300px;" required/>
    </div>

    <div style="margin-bottom: 15px;">
        <label for="schedule_date">Count Date:</label><br/>
        <input type="date" name="schedule_date" id="schedule_date" required/>
    </div>

    <div style="margin-bottom: 15px;">
        {$file_upload}
    </div>

    <div style="margin-bottom: 15px;">
        <button type="submit" id="getDatanew">Submit</button>
    </div>
  </form>

 </td>

 <td valign="top" width="50%">
  <br><br>
  <form name="setfield" action="{$thisprog}" method="post" enctype="multipart/form-data" autocomplete="off">
    {$dis_flds}
  </form>
 </td>
</tr>
</table>
</body>
</html>
HTML;

echo $htm;















$htm=<<<HTML
<table width="60%">
<tr>
 <td valign="top" width="50%">


  
</p>
<table border="1">
<p>File must be an Excel spreadsheet and contain the following columns<br>
    <h4 style="color:red">Columns Must be in the same order as below!</h4>
    </p>

   <tr>
    <th>Company Number</th>
    <th>PL </th>
    <th>Part Number</th>
    <!-- <th>Bin (as appears on barcode)</th> -->
   {$fldname}
   </tr>
   <tr>
    <td>1</td>
    <td>WIX</td>
    
    <td>1234</td>
    {$fvals}
   </tr>
   <tr>
    <td>1</td>
    <td>WIX</td>
   
    <td>4567</td>
    {$fvals}
   </tr>
   <tr>
    <td>...</td>
    <td>...</td>
    <td>...</td>
    {$fvals}
   </tr>
  </table>
 </td>
 <td valign="top" width="50%">
  <br><br>
  <form name="setfield" action="{$thisprog}" method="post" enctype="multipart/form-data" autocomplete="off">
  </form>
 </td>
 </tr>
</table>
</body>
</html>

HTML;
echo $htm;

function load_fields()
{
    $fields = array(
        // 4 => array("key" => "byBinZone", "hdr" => "Zone", "prompt" => "[A]-Z"),
        // 5 => array("key" => "aisle", "hdr" => "Aisle", "prompt" => "([0]-255)"),
        // 6 => array("key" => "section", "hdr" => "Section", "prompt" => "([0]-255)"),
        // 7 => array("key" => "byBinFrom", "hdr" => "Bin From", "prompt" => "(as appears on barcode)"),
        // 8 => array("key" => "byBinTo", "hdr" => "Bin To", "prompt" => "(as appears on barcode)"),
    );

    return $fields;
}
 
?>
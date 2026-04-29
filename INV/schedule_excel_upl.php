<?php
foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);

session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$_SESSION['wms']['wmsInclude']}/cl_Bluejay.php");
$wmsHome = $_SESSION['wms']['wmsHome'];

$nextprog = "$wmsHome/INV/schedule_excel_pro.php";
$thisprog = "$wmsHome/INV/schedule_bin_upl.php";

$UserPriv = $spriv_thru;
$UserOper = $operator;
$hidden = "";
$fldname = "";
$fvals = "";

$allfields = load_fields();
$d1field = array();

if (isset($pfield)) {
    foreach ($pfield as $fld) {
        $hdr = $allfields[$fld]["hdr"];
        $prompt = $allfields[$fld]["prompt"];
        $d1field[$fld] = $allfields[$fld];
        $hidden .= <<<HTML
<input type="hidden" name="pfields[]" value="{$fld}"/>

HTML;
        $fldname .= <<<HTML
<th>{$hdr}</th>

HTML;
        $fvals .= <<<HTML
<td><i>value</i></td>

HTML;
    }
} else {
    $pfield[0] = "mfg_pop_class";
}

$dis_flds = <<<HTML
<p><strong>Check the fields below to Upload</strong></p>
<table class="table table-sm table-bordered">
<tr>
    <th></th>
    <th>Field</th>
    <th>Sample Values</th>
</tr>
<tr>
    <td><input type="checkbox" name="" checked disabled></td>
    <td>Company No</td>
    <td><strong>REQUIRED</strong></td>
</tr>
<tr>
    <td><input type="checkbox" name="" checked disabled></td>
    <td>P/L</td>
    <td><strong>REQUIRED</strong></td>
</tr>
<tr>
    <td><input type="checkbox" name="" checked disabled></td>
    <td>Part Number</td>
    <td><strong>REQUIRED</strong></td>
</tr>

HTML;

foreach ($allfields as $fld => $p) {
    $prompt = $p["hdr"];
    $title = $p["prompt"];
    $sel = isset($d1field[$fld]) ? "checked" : "";
    $dis_flds .= <<<HTML
<tr title="{$title}">
    <td><input {$sel} onclick="document.setfield.submit();" type="checkbox" name="pfield[]" value="{$fld}"></td>
    <td>{$prompt}</td>
    <td>{$title}</td>
</tr>

HTML;
}

$dis_flds .= <<<HTML
</table>
HTML;

$file_upload = <<<HTML
{$hidden}
<input type="file" class="form-control-file form-control-sm" name="FileUpload1_File" onchange="do_upload();"/>
HTML;

echo <<<HTML
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<style>
  body {
    font-size: 0.85rem;
  }
  .bg-half-lightgray {
    background-color: #f8f9fa;
  }
  th, td {
    font-size: 0.85rem;
  }
  td{
    border-style: inset;
  border-width: 1px;
  background-color:rgba(255, 247, 230, 0.94);
  font-size: 13px;
  }
  th {
    border-style: outset;
  border-width: 1px;
  background-color: #B0BACE;
  color: #000000;
  font-size: 13px;
  font-weight: bold;
  }
</style>

<div class="container-fluid mt-3">
  <div class="row no-gutters">

    <!-- Left Half: Upload Form with light grey background -->
    <div class="col-md-6 bg-half-lightgray p-4">
      <form name="fupload123" action="{$nextprog}" method="post" enctype="multipart/form-data" autocomplete="off">
        <div class="form-group">
          <label for="schedule_name"><b>Count Name:</b></label>
          <input type="text" name="schedule_name" id="schedule_name" class="form-control form-control-sm" required />
        </div>

        <div class="form-group">
          <b style="padding-bottom:10px">Upload:</b>
           {$file_upload}
        </div>

        <div class="form-group">
        <button type="button" id="submitBtn" class="btn btn-primary btn-sm btn-block" onclick="submitWithLoader()">Submit</button>

        </div>
      </form>
    </div>

    <!-- Right Half: Instructions + Field Select -->
    <div class="col-md-6 p-4">

      <div class="row">
        <!-- Sample Table -->
        <div class="col-md-12 mb-3">
          <p><strong>File must be an Excel spreadsheet and contain the following columns</strong></p>
          <h6 class="text-danger">Columns Must be in the same order as below!</h6>

          <div class="table-responsive">
            <table class="table table-bordered table-sm">
              <thead>
                <tr>
                  <th>Company Number</th>
                  <th>PL</th>
                  <th>Part Number</th>
                  {$fldname}
                </tr>
              </thead>
              <tbody>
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
              </tbody>
            </table>
          </div>
        </div>

        <!-- Field Selector -->
        <div class="col-md-12">
          <form name="setfield" action="{$thisprog}" method="post" enctype="multipart/form-data" autocomplete="off">
            {$dis_flds}
          </form>
        </div>
      </div>

    </div>
  </div>
</div>
HTML;

function load_fields()
{
    return array(
        // "byBinZone"   => array("hdr" => "Zone",      "prompt" => "[A]-Z"),
        // "aisle"       => array("hdr" => "Aisle",     "prompt" => "([0]-255)"),
        // "section"     => array("hdr" => "Section",   "prompt" => "([0]-255)"),
        // "byBinFrom"   => array("hdr" => "Bin From",  "prompt" => "(as appears on barcode)"),
        // "byBinTo"     => array("hdr" => "Bin To",    "prompt" => "(as appears on barcode)"),
    );
}


?>
<script>
function submitWithLoader() {
    const btn = document.getElementById('submitBtn');
    const nameField = document.getElementById('schedule_name');
    const fileInput = document.querySelector("input[name='FileUpload1_File']");

    // Validation
    if (nameField.value.trim() === "") {
        alert("Please enter a Count Name.");
        nameField.focus();
        return;
    }

    if (!fileInput.files.length) {
        alert("Please select a file to upload.");
        fileInput.focus();
        return;
    }

    // Show loading and submit
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Uploading...';
    document.forms["fupload123"].submit();
}
</script>
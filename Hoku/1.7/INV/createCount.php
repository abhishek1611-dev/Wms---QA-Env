<?php
session_start();
// require($_SESSION["wms"]["wmsConfig"]);
// require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");



if (isset($_SESSION["wms"]["wmsConfig"])) {
    require($_SESSION["wms"]["wmsConfig"]);
} else {
    echo "Error: 'wmsConfig' not set in session.";
    exit;
}

// Check if 'wmsInclude' is set in the session
if (isset($_SESSION["wms"]["wmsInclude"])) {
    require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");
} else {
    echo "Error: 'wmsInclude' not set in session.";
    exit;
}



// Initialize all request variables
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

$thisprogram = basename($_SERVER["PHP_SELF"]);

if (get_cfg_var('wmsdir')) {
    $wmsDir = get_cfg_var('wmsdir');
} else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

$top = str_replace("/var/www", "", $wmsDir);

// Defining URLs and file paths
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsAssets = $_SESSION['wms']['wmsAssets'];

$rest_url = "{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";
$excel_filepath = "{$_SESSION['wms']['wmsHome']}/ImportExcelFile.xlsx";

$htm = <<<HTML


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Inventory Counts</title>

    <link rel="stylesheet" href="{$wmsAssets}/css/all.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/plugins/tabulator/dist/css/tabulator_bootstrap5.min.css">
    <link rel="stylesheet" href="{$wmsHome}/INV/css/create-count.css">
    <link rel="stylesheet" href="{$wmsHome}/INV/css/create-count-mobile-view.css">
    <link rel="stylesheet" href="{$wmsAssets}/vendor/daterangepicker/daterangepicker.css">
   

</head>

<body>


    <div class="px-4 container-fluid">
    <input type="hidden" id="company" value="{$_SESSION['wms']['wmsDefComp']}" />
        <input type="hidden" id="userID" value="{$_SESSION['wms']['UserID']}" />
        <input type="hidden" id="rest-url" value="{$rest_url}" />
        <input type="hidden" id="HomeDir" value="{$wmsHome}" />



        <div class="row my-2 justify-content-center align-items-center">
            <h4 style="color: #3955B8; ">Inventory Batch Counts</h>
        </div>
        <div class="row mb-2">
            <div class="offset-1 col-4">
                <div class="input-group input-group-md bg-white rounded border">
                    <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <input placeholder="Select Date Range" readonly type="text" class="form-control bg-white py-2"
                        id="daterangeselector" />

                </div>
                <input type="date" class="d-none" name="startdate1" id="startdate1" />
                <input type="date" class="d-none" name="enddate1" id="enddate1" />
            </div>
            <div class="col-4">
                <div class="input-group input-group-md bg-white rounded border">
                    <input placeholder="Search" type="text" class="form-control bg-white py-2" id="searchboxid" />
                    <span class="input-group-text text-secondary bg-white py-2" id="searchbynoid">
                        <i class="fa fa-search"></i>
                    </span>
                </div>
            </div>
            <div class="col-3">
                <a class="btn btn-secondary" id="create-new-count" href="#createCountModal" role="button"
                    style="background: #3955B8;display:none" data-bs-toggle="modal"> Create New
                    Count</a>
                <button type="button" style="background: #3955B8;display:none" id="importfiledoc"
                    class="btn btn-primary ms-4">Import</button>
            </div>
        </div>
    </div>
    <div class="row mt-2">
        <div id="create-count-table"></div>
    </div>
    </div>

    <!--Crate Count Modal -->
    <div class="modal fade Create-Count-Main" id="createCountModal" tabindex="-1" data-bs-backdrop="static"
        aria-labelledby="createCountModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class=" modal-header">
                    <h5 class="modal-title" id="createCountModalLabel">Create New Count</h5>
                    <button type="button" id="create-new-count-close" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row align-items-center">
                        <div class="col-4">
                            <div class="form-group">
                                <label for="">Count Name</label>
                                <input type="text" name="count_name" id="count-name" class="form-control" placeholder=""
                                    aria-describedby="helpId">
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="mb-3">
                                <label for="occurance" class="form-label">Occurance</label>
                                <select class="form-select form-select" name="" id="occurance">
                                    <option value="-1" selected>Select Occurance</option>
                                    <option value="1">One Time</option>
                                    <option value="2">Daily</option>
                                    <option value="3">Weekly</option>
                                    <option value="4">Monthly</option>
                                    <option value="5">Yearly</option>
                                </select>
                            </div>
                        </div>

                        <!-- <section id="by-part-or-bin-container"></section> -->
                        <div class="col-4 mt-3">
                            <div class="form-check form-check-inline">
                                <label class="form-check-label">
                                    <input class="form-check-input" type="radio" name="byType" id="radioByBin"
                                        value="radioByBin">
                                    By Bin
                                </label>
                            </div>
                            <div class="form-check form-check-inline mt-3">
                                <label class="form-check-label">
                                    <input class="form-check-input" type="radio" name="byType" id="radioByPart"
                                        value="radioByPart">
                                    By Parts
                                </label>
                            </div>

                        </div>
                    </div>
                    <div class="row">

                        <div id="from-date-to-date-container" class=""></div>

                        <!-- <div class="col-12" id="occurance-specific-container"></div> -->
                        <div id="dynamicCountContainer"></div>
                        <div id="from-date-to-date-rec-count-msg-container" class="my-1"></div>

                    </div>

                    <div class="row my-3">
                        <div id="dynamicCountContainer"></div>
                    </div>

                    <div class="row col-md-12">
                        <div id="Total-count-and-required-weekly"></div>
                        <div id="Total-count-and-required-day"></div>
                    </div>

                    <div class="row align-items-center mt-3">

                        <div class="row align-items-center" id="by-bin-or-part-container">

                        </div>



                        <!-- Placeholder for appending totalCountRequiredDay dynamically -->

                        <div class="row mt-3">
                            <div class="col-5">
                                <div class="input-group mb-3">
                                    <span class="input-group-text" id="basic-addon1">Per Day Count</span>
                                    <input type="number" name="countType" max="2000000000" min="1" class="form-control"
                                        id="maxCountPerDay" placeholder="Enter Per Count" />
                                </div>
                            </div>

                            <div class="col-5">
                                <div class="input-group mb-3">
                                    <span class="input-group-text" id="basic-addon1">Total Count</span>
                                    <input type="number" max="2000000000" min="1" class="form-control" name="countType"
                                        id="maxCountTotal" placeholder="Enter Total Count" />
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="'row">
                        <div id="Total-count-and-required-weekly"></div>
                        <div id="Total-count-and-required-day"></div>
                    </div>

                </div>
                <div class="modal-footer" id="buttoncontainer">
                    <button type="button" id="btncreateCount" class="btn btn-secondary" onclick="saveCreateCount()"
                        style="background: #3955B8;">Create Count</button>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!--Start Count Modal -->
    <div class="modal fade" id="startCountModal" tabindex="-1" aria-labelledby="startCountModalLabel" aria-hidden="true"
        data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="startCountModalLabel">Start / Resume Count :<span id="countid"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="container-fluid">
                        <div class="row align-items-center">
                            <div class="row align-items-center">
                                <div class="col-6">
                                    <div class="mb-3">
                                        <label for="heading-count-type" class="form-label">Type</label>
                                        <h6 id="heading-count-type">Random Count By Bin</h6>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="mb-3  ms-3">
                                        <label for="heading-count-due-date" class="form-label">Due By</label>
                                        <h6 id="heading-count-due-date">10/15/2024</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="row align-items-center">
                                <div class="col-6">
                                    <div class="mb-3">
                                        <label for="heading-max-count" class="form-label">Max Count</label>
                                        <h6 id="heading-max-count">200</h6>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="mb-3 ms-3">
                                        <label for="heading-status" class="form-label">Status</label>
                                        <h6 id="heading-status">Sheduled</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <br />
                        <section id="by-part-or-bin-container"></section>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="startCountNow($('#startCountModal #countid').text())"
                        class="btn btn-secondary" style="background: #3955B8;">Review Count</button>
                </div>
            </div>
        </div>
    </div>



    <div class="modal fade" id="fileUploadModal" tabindex="-1" aria-labelledby="fileUploadModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <!-- Use a larger modal size -->
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="fileUploadModalLabel">Upload File</h5>
                    <button type="button" class="btn-close closeModalButton" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label for="fileInput" class="form-label">Choose a file to upload</label>
                            <input class="form-control" type="file" id="fileInput" accept=".xls,.xlsx">
                            <small id="fileError" class="text-danger d-none">Please select a valid Excel file (.xls,
                                .xlsx).</small>
                        </div>
                    </form>
                    <!--  Card for the Table -->
                    <div class="card mb-3" style="margin-top: 74px !important;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="fas fa-table"></i> Data Overview</h6>
                            <a href="<?php echo $excel_filepath; ?>"> <button id="btn-excel-download"
    class="btn btn-primary btn-sm">
    Download Excel Format <i class="fas fa-download"></i>
</button>
</a>
</div>

<div class="card-body">
    <div class="table-responsive">
        <!-- Add table-responsive class for horizontal scroll -->
        <table class="table table-bordered import-table-main">
            <thead>
                <tr>
                    <th style="width: auto;">Field</th>
                    <th style="width: auto;">Sample Values</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="width: auto;">Count Name</td>
                    <td style="width: auto;">
                        <span class="required mx-2">REQUIRED </span>
                    </td>
                </tr>
                <tr>
                    <td style="width: auto;">Occurance</td>
                    <td style="width: auto;">
                        <span class="required mx-2">REQUIRED</span> - [1]=OneTime




                    </td>
                </tr>
                <tr>
                    <td style="width: auto;">Date</td>
                    <td style="width: auto;">
                        <span class="required mx-2">REQUIRED - Date Format
                            (YYYY-MM-DD)</span>

                    </td>
                </tr>
                <tr>
                    <td style="width: auto;">Count Type</td>
                    <td style="width: auto;"> <span class="required mx-2">REQUIRED</span> -
                        [0]=ByBin,
                        [1]=ByPart</td>
                </tr>

                <tr>
                    <td style="width: auto;">Bin Range</td>
                    <td style="width: auto;">
                        <span class="required mx-2">At least one of the following fields is
                            required:</span><br />
                        <ul class="list-inline mx-2">
                            <li class="list-inline-item mr-3">Bin Range Zone ,<span class="required"
                                    style="color: red;">*</span></li>
                            <li class="list-inline-item mr-3">Bin Range From ,<span class="required"
                                    style="color: red;">*</span></li>
                            <li class="list-inline-item mr-3">Bin Range To ,<span class="required"
                                    style="color: red;">*</span></li>
                            <li class="list-inline-item mr-3">Bin Range Aisle ,<span class="required"
                                    style="color: red;">*</span>
                            </li><br />
                            <li class="list-inline-item mr-3">Bin Range Section <span lass class="required"
                                    style="color: red;">*</span></li>
                        </ul>
                    </td>

                </tr>

            </tbody>
        </table>
    </div>
    <!-- Enhanced Notes Section -->
</div>
</div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary closeModalButton" data-bs-dismiss="modal">Close</button>
    <button type="button" class="btn btn-primary" id="uploadButton">Upload</button>
</div>
</div>
</div>
</div>



<script src="{$wmsAssets}/plugins/js/xlsx.full.min.js"></script>
<script src="{$wmsAssets}/plugins/jquery/jquery-3.7.min.js"></script>
<script src="{$wmsAssets}/plugins/tabulator/dist/js/tabulator.min.js"></script>
<script src="{$wmsAssets}/plugins/bootstrap/js/bootstrap.min.js"></script>
<script src="{$wmsAssets}/plugins/js/luxon.min.js"></script>
<script src="{$wmsAssets}/plugins/js/popper.min.js"></script>

<script src="{$wmsAssets}/plugins/js/moment.min.js"></script>
<!-- <script src="{$wmsAssets}/plugins/js/moment_27052016_1_live.js"></script> -->
<script src="{$wmsAssets}/vendor/daterangepicker/daterangepicker.js"></script>

<script src="{$wmsAssets}/plugins/js/sweetalert2.js"></script>
<script src="{$wmsAssets}/plugins/js/select2.full.min.js"></script>
<script src="{$wmsHome}/INV/js/craeteCount.js"></script>


</body>

</html>
HTML;

echo $htm;
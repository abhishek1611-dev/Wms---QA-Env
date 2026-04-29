<?php
session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");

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
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$rest_url = "{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";
$groupId = $_SESSION['wms']['GroupID'];
$spriv_thru = $_SESSION['wms']['spriv_thru'];

$htm = <<<HTML


<!DOCTYPE html>
<html lang="en">


<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Inventory Counts</title> 

    <link rel="stylesheet" href="{$wmsAssets}/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/plugins/tabulator/dist/css/tabulator_bootstrap5.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/all.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/select2.min.css">
    <link rel="stylesheet" href="{$wmsHome}/INV/css/inventory-dashboard.css">
    <link rel="stylesheet" href="{$wmsHome}/INV/css/create-count.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/buttons.dataTables.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/font-awesome.min.css">
    <!-- <link rel="stylesheet" href="{$wmsAssets}/css/jquery.dataTables.min.css"> -->
    <link rel="stylesheet" href="{$wmsAssets}/css/jquery.dataTables.css">
    <link rel="stylesheet" href="{$wmsAssets}/vendor/daterangepicker/daterangepicker.css">

 <style>
    /* this is assign model dashboard css */
  .small-swal {
  margin-top: 336px !important;
}
.swal2-container.center-right-toast {
      top: 50% !important;
      right: 0 !important;
      left: auto !important;
      transform: translateY(-50%);
    }
    #scanningUserModal.fade .modal-dialog {
  transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
  transform: translateY(-30px);
}
#scanningUserModal.show .modal-dialog {
  transform: none;
}



 </style>
</head>

<body>
    <div class="container my-4">
        <input type="hidden" id='companyid'  value="{$_SESSION['wms']['wmsDefComp']}" />
        <input type="hidden" id="HomeDir" value="{$wmsHome}" />
        <input type="hidden" id="wmsInv" value="{$wmsInv}" />
        <input type="hidden" id="groupId" value="{$groupId}" />
        <input type="hidden" id="spriv_thru" value="{$spriv_thru}" />

        <div class="row justify-content-end align-items-center">
            <div class="col-12 col-md-3 mb-2">
                <div class="input-group input-group-md bg-white rounded border">
                    <input placeholder="Select Date Range" readonly type="text" class="form-control bg-white py-2"
                        id="daterangeselector" />
                    <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow">
                        <i class="fa fa-calendar"></i>
                    </span>
                </div>
            </div>
            <div class="col-auto d-flex align-items-center">
                <button class="btn btn-secondary btn-sm py-1 px-3 ms-2" id="searchfilter">search</button>

                <button class="btn btn-secondary btn-sm py-1 px-3 ms-2" id="clearfilter">Clear</button>
            </div> 
        </div>

        <div class="row g-3 my-2">
            <!-- Card 1 -->

            <div class="col-md-4 col-sm-6">
                <a href="#">
                    <div class="card-with-border top-dashboard-card filterCard-progress">
                        <div class="left-border border-yellow"></div>
                        <div class="card-content">
                            <div class="card-title">Counts in Progress</div>
                            <div class="card-subtitle">Count Jobs Currently In-Progress</div>
                        </div>
                        <div class="card-value">0</div> <!-- This will be updated dynamically -->
                    </div>
                </a>
            </div>

            <!-- Card 2 -->
            <div class="col-md-4 col-sm-6">
                <a href="#">
                    <div class="card-with-border  top-dashboard-card filterCard-recount">
                        <div class="left-border border-purple"></div>
                        <div class="card-content">
                            <div class="card-title">Recounts</div>
                            <div class="card-subtitle">Recount Jobs Created So Far</div>
                        </div>
                        <div class="card-value">0</div>
                    </div>
                </a>
            </div>

            <!-- Card 3 -->
            <div class="col-md-4 col-sm-6">
                <a href="#">
                    <div class="card-with-border  top-dashboard-card filterCard-error">
                        <div class="left-border border-red"></div>
                        <div class="card-content">
                            <div class="card-title">Error</div>
                            <div class="card-subtitle">Current Job Errors</div>
                        </div>
                        <div class="card-value">0</div>
                    </div>
                </a>
            </div>

            <!-- Card 4 -->
            <div class="col-md-4 col-sm-6">
                <a href="#">
                    <div class="card-with-border  top-dashboard-card filterCard-upcoming">
                        <div class="left-border border-teal"></div>
                        <div class="card-content">
                            <div class="card-title">Upcoming Counts</div>
                            <div class="card-subtitle">Total Future Count Jobs</div>
                        </div>
                        <div class="card-value">0</div>
                    </div>
                </a>
            </div>

            <!-- Card 5 -->
            <div class="col-md-4 col-sm-6">
                <a href="#">
                    <div class="card-with-border  top-dashboard-card filterCard-complete">
                        <div class="left-border border-pink"></div>
                        <div class="card-content">
                            <div class="card-title">Completed Counts</div>
                            <div class="card-subtitle">Count Jobs Submitted Successfully</div>
                        </div>
                        <div class="card-value">0</div>
                    </div>
                </a>
            </div>

            <!-- Card 6 -->
            <div class="col-md-4 col-sm-6">
                <a href="#">
                    <div class="card-with-border  top-dashboard-card filterCard-total-count">
                        <div class="left-border border-blue"></div>
                        <div class="card-content">
                            <div class="card-title">Total Counts</div>
                            <div class="card-subtitle">Total Count Jobs Created So Far</div>
                        </div>
                        <div class="card-value">0</div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-4">

                <div class="container-fluid">
                <input type="hidden" id="company" value="{$_SESSION['wms']['wmsDefComp']}" />
        <input type="hidden" id="userID" value="{$_SESSION['wms']['UserID']}" />
        <input type="hidden" id="rest-url" value="{$rest_url}" />
        <input type="hidden" id="HomeDir" value="{$wmsHome}" />


</div>


</div>
</div>
<div class="row mx-5">
    <div class="col-md-4 d-flex justify-content-start">

        <div class="dropdown">
            <button class="btn btn-secondary dropdown-toggle btn-sm" type="button" id="dropdownMenuButton1"
                data-bs-toggle="dropdown" aria-expanded="false">
                Export To
            </button>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
                <li><a id="btn-generatePdf" class=" dropdown-item btn btn-primary" href="#">Pdf</a>
                </li>
                <li><a id="btn-generateExcel" class="dropdown-item btn btn-primary" href="#">Excel</a></li>
            </ul>
        </div>
    </div>
    <div class="col-md-4 offset-md-4 d-flex justify-content-end">
        <div class="input-group">
            <input type="text" class="form-control" id="search-box" placeholder="Search here" aria-label="Search here"
                aria-describedby="button-addon2">
            <!-- <button class="btn btn-outline-secondary" type="button" id="search-button">Search</button> -->
        </div>
    </div>
</div>

<div class="table-container m-0">

    <div class="table-responsive">
        <!-- Added this div for responsiveness ---->
       

            <div class="table-responsive">
                <table id="inventoryTable" class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Action</th>
                            <th>ID</th>
                            <th>Count Name</th>
                            <!-- <th>Description</th> -->
                             <th>Total Parts</th>
                            <th>Parts Scanned</th>
                            <th>Parts Remaining</th>
                            <th>Status</th>
                            <th>$ Discrepancy </th>
                            <th> Line Discrepancy </th>
                            <th>Assigned User</th>
                            <!-- <th>Count By</th> -->
                            <th>Create Date</th>
                            <th>Due Date</th>
                           
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Rows will be populated here by AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
</div>


<div class="modal fade" id="AssigntableModal" tabindex="-1" aria-labelledby="AssigntableModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content" style="margin-top:-140px">
        <div class="modal-header">
        <div class="d-flex justify-content-between align-items-center w-100">
  <h5 class="modal-title" id="AssigntableModalLabel">Assign Users</h5>
  <h5 id="assignStatus" class="text-muted" style="font-size: 14px; margin: 0;"></h5>
</div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
             <div style="height:350px; overflow-y:auto;">
             <table id="userDataTable" class="display table table-bordered" style="width:100%">
            <thead>
                <tr>
                <th style="width:40px; text-align:center;">
                    <input type="checkbox" id="selectAllHeader" aria-label="Select all users">
                </th>
                <th>Username</th>
                <th>First Name</th>
                <th>Last Name</th>
                </tr>
            </thead>
            <tbody></tbody>
            </table>
        </div> </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="submitSelected">Save</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
 
<!-- Start Scanning User List  -->
<!-- Modal markup in inventoryDashboard.php -->

<!-- Start Scanning User List -->
<div class="modal fade" id="scanningUserModal" tabindex="-1" aria-labelledby="scanningUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="scanningUserModalLabel">Inventory Count: Scanned User List</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
  
  <div id="scanningUserLoading" class="text-center my-3" style="display:none;">
    Loading...
  </div>

  <div id="scanningUserEmpty" class="alert alert-info d-none"></div>

  <table id="scanningUserTable" class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Username</th>
        <th>First Name</th>
        <th>Last Name</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>

</div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<!-- End Scanning User List -->


<!-- End Scanning User List  -->



<script  type="text/javascript"  src="{$wmsAssets}/plugins/jquery/jquery-3.7.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/dataTables.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/dataTables.buttons.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/buttons.dataTables.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/jszip.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/pdfmake.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/vfs_fonts.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/buttons.html5.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/buttons.print.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/popper.min.js"></script>

<script type="text/javascript" src="{$wmsAssets}/plugins/js/luxon.min.js"></script>
<script src="{$wmsAssets}/plugins/bootstrap/js/bootstrap.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/sweetalert2.js"></script>

<script type="text/javascript" src="{$wmsAssets}/plugins/tabulator/dist/js/tabulator.min.js"></script>
<script src="{$wmsAssets}/plugins/js/select2.full.min.js"></script>
<script src="{$wmsAssets}/plugins/js/moment.min.js"></script>
<script src="{$wmsAssets}/vendor/daterangepicker/daterangepicker.js"></script>

<script type="text/javascript" src="{$wmsHome}/INV/js/inventoryDashboard.js"></script>
 
</div>
</body>
  
</html>
HTML;

echo $htm;

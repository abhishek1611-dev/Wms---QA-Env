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
    $startDate = isset($_GET['startDate']) ? $_GET['startDate'] : '';
    $endDate = isset($_GET['endDate']) ? $_GET['endDate'] : '';
    echo "<script>console.log('Inventory Details.php → Start Date: " . $startDate . " | End Date: " . $endDate . "');</script>";

    // For safety, you can sanitize or validate the dates here if needed


    $top = str_replace("/var/www", "", $wmsDir);

    // Defining URLs and file paths
    $wmsAssets = $_SESSION['wms']['wmsAssets'];
    $image1 = "$wmsAssets/images/table-sort.png";
    $filterImg = "$wmsAssets/images/filter-icon.png";


    $rest_url = "{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";
    $wmsHome = $_SESSION['wms']['wmsHome'];
    $rest_url  = "{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";

    $thisProgram = $_SERVER["SCRIPT_NAME"];

    require_once "{$wmsInclude}/cl_Bluejay.php";
    require_once "{$wmsInclude}/chk_login.php";
    require_once "{$wmsInclude}/get_username.php";

    $rc = chk_login($wmsHome, $thisProgram);
    $username = get_username();
    $user_priv = isset($spriv_thru) ? $spriv_thru : -1;

    $title = "Inventory Count Desktop";
    $pg = new Bluejay;
    $pg->title = $title;
    if ($username != "") {
        $pg->User["Name"] = $username;
    }



    ?>
 <!DOCTYPE html>
 <html lang="en">

 <head>
     <meta charset="UTF-8" />
     <meta name="viewport" content="width=device-width, initial-scale=1" />
     <title>Inventory Details</title>

     <!-- Styles -->
     <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
     <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
     <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">
     <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory_details.css">

     <!-- DataTables + Buttons -->
     <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.css">
     <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/buttons.dataTables.css">
     <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/font-awesome.min.css">

     <style>
         /* Default state: any sortable header */
         .text-right {
             text-align: right;
         }

         #inventoryTable thead th.dt-orderable-asc,
         #inventoryTable thead th.dt-orderable-desc {
             background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
             background-repeat: no-repeat;
             background-position: right 8px center;
             background-size: 14px 14px;
             padding-right: 24px !important;
             font-size: 14px;
             color: #1F325E;
             /* text-align: center; */
             background-color: #4A6CBA29 !important;
         }

         /* Ascending */
         #inventoryTable thead th.dt-ordering-asc {
             background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
         }

         /* Descending */
         #inventoryTable thead th.dt-ordering-desc {
             background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
         }

         #inventoryTable tbody td {
             /* text-align: left; */
             font-size: 14px;
             color: #212529;
         }

         #inventoryTable a.no-underline {
             text-decoration: none;
             font-weight: 500;
         }
     </style>


 </head>

 <body>
     <input type="hidden" id="rest-url" value="<?php echo $rest_url; ?>" />
     <input type="hidden" id="start_date" value="<?php echo htmlspecialchars($startDate); ?>" />
     <input type="hidden" id="end_date" value="<?php echo htmlspecialchars($endDate); ?>" />
     <input type="hidden" id="wmsDefComp" value="<?php echo $_SESSION['wms']['wmsDefComp']; ?>" />
     <input type="hidden" id="HomeDirurl" value="<?php echo  $_SESSION['wms']['wmsHome'] ?>" />


     <!-- Navbar & Sidebar -->
     <?php require_once("{$wmsDir}/INV/DashBordUI/navbar.php"); ?>
     <?php require_once("{$wmsDir}/INV/DashBordUI/Sidebar.php"); ?>

     <!-- Main Content -->
     <div class="main-content" id="mainContent">
         <div class="container-fluid py-4">
             <div class="col-12 main-content-div1">

                 <!-- Start Filter Code  -->
                 <!-- Button trigger modal -->
                 <div class="d-flex flex-wrap justify-content-between align-items-center pt-1">
                     <!-- Left side -->
                     <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                         <p class="mb-0 fw-bold me-md-4 me-2" style="font-size: 1.25rem; white-space: nowrap;">Inventory
                             Counts</p>
                         <img src="<?php echo $wmsAssets; ?>/images/filter-icon.png" alt="Filter"
                             style="cursor: pointer; width: 25px;" role="button" data-bs-toggle="modal"
                             data-bs-target="#exampleModal" />
                         <p class="mb-0 fw-bold" style="font-size: 1rem;">Filter</p>
                     </div>

                     <!-- Right side -->
                     <div class="d-flex align-items-center gap-2 mt-2 mt-md-0" style="cursor: pointer;"
                         onclick="goBack()">
                         <img src="<?php echo $wmsAssets; ?>/images/left-arrow.png" alt="Back" style="width: 26px;"
                             role="button" />
                         <p class="mb-0 fw-bold" style="font-size: 1.25rem;">Back</p>
                     </div>
                 </div>

                 <!-- Modal -->
                 <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel"
                     aria-hidden="true">
                     <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                         <div class="modal-content">
                             <div class="modal-body inventoryDetails-filter-modal mx-auto">
                                 <div>
                                     <div id="inventoryDetails-filters-container" class="w-100">
                                         <div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">
                                             No Filters applied
                                         </div>
                                     </div>
                                     <button class="inventoryDetails-add-filter-btn mt-3"
                                         id="inventoryDetails-add-filter-btn" type="button">
                                         <i class="fa fa-plus"></i> Add filter
                                     </button>
                                     <div class="inventoryDetails-btn-group mt-3 d-flex justify-content-end gap-2">
                                         <button class="btn btn-outline-secondary btn-sm" type="button"
                                             data-bs-dismiss="modal" id="filterCanclebtn">CANCEL</button>
                                         <button class="btn btn-primary btn-sm" type="button"
                                             id="filterSubmitdata">OK</button>
                                     </div>
                                 </div>
                             </div>
                         </div>
                     </div>
                 </div>


                 <!-- End Filter Code  -->
                 <div class="card mt-3">
                     <div class="card-body">

                         <div class="table-responsive">
                             <table id="inventoryTable" class="table table-striped table-bordered">
                                 <thead>
                                     <tr>
                                         <th>ID</th>
                                         <th>Count Name</th>
                                         <th>Start Time</th>
                                         <th>Elapsed</th>
                                         <th>Total Parts</th>
                                         <th>Parts Scanned</th>
                                         <th>Parts Remaining</th>
                                         <th>"% Completed</th>
                                         <th>Assigned User</th>
                                         <th>Create Date</th>
                                         <th>Status</th>
                                     </tr>
                                 </thead>
                             </table>
                         </div>

                     </div>
                 </div>


                 <!-- start Scanned User List -->
                 <div class="modal fade" id="scanningUserModal" tabindex="-1" aria-labelledby="scanningUserModalLabel"
                     aria-hidden="true">
                     <div class="modal-dialog modal-lg modal-dialog-centered">
                         <div class="modal-content">
                             <div class="modal-header">
                                 <h5 class="modal-title" id="scanningUserModalLabel">Inventory Count: Scanned User List
                                 </h5>
                                 <button type="button" class="btn-close" data-bs-dismiss="modal"
                                     aria-label="Close"></button>
                             </div>
                             <div class="modal-body">
                                 <div id="scanningUserEmpty" class="alert alert-warning d-none"></div>
                                 <div class="table-responsive">
                                     <table id="scanningUserTable" class="table table-striped table-bordered">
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
                             </div>
                         </div>
                     </div>
                 </div>
                 <!-- End Scanned User List -->

             </div>
         </div>
     </div>



     <!-- JS: correct order -->
     <script type="text/javascript" src=" <?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>

     <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.js"></script>
     <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.buttons.js"></script>
     <script src="<?php echo $wmsAssets; ?>/plugins/js/buttons.dataTables.js"></script>
     <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
     <script src="<?php echo $wmsHome; ?>/INV/js/InventoryDetailCount.js"></script>

     <script>
         $(document).ready(function() {
             // Sidebar Toggle
             $('#sidebarToggle').on('click', function() {
                 $('#sidebar').toggleClass('hide');
                 $('#mainContent').toggleClass('full');
             });
         });
     </script>

 </html>

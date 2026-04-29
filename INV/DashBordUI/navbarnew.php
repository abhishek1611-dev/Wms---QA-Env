<?php
//inv_dashboard.php
// 09/16/24 dse initial
// require '../config.php';
// require '../../config.php';

if (!isset($_SESSION["wms"])) {
    header("Location: ../Login.php");
    die();
}

foreach (array_keys($_REQUEST) as $w) {
  $wa = $_REQUEST[$w];
}
//error_reporting(0);
$wmsHome = $_SESSION['wms']['wmsHome'];


$thisProgram = $_SERVER["SCRIPT_NAME"];
// session_start();
require_once "{$wmsInclude}/cl_Bluejay.php";
require_once "{$wmsInclude}/chk_login.php";
require_once "{$wmsInclude}/get_username.php";
$rc = chk_login($wmsHome, $thisProgram);
$username = get_username();
if (isset($spriv_thru)) {
    $user_priv = $spriv_thru;
} else {
    $user_priv = -1;
}

$title = "Inventory Count Desktop";
$pg = new Bluejay;
$pg->title = $title;
if ($username != "") {
    $pg->User["Name"] = $username;
}

$pg->js = "";

$pg->js = <<<HTML
<!-- <script src="/jq/jquery-1.12.4.js" type="text/javascript"></script> -->
<!-- <script src="/jq/jquery-ui.js" type="text/javascript"></script> -->
<!-- <link href="/jq/jquery-ui.css.1" type="text/css" rel="stylesheet"> -->
<!-- <script src="/jq/shortcut.js" type="text/javascript"></script> -->
<!-- <link href="/jq/tab_style.css" type="text/css" rel="stylesheet"> -->
<style>
        /* === DROPDOWN BUTTON STYLE === */
        .dashboard_navbar_new-btn {
            color: black !important;
            border: 1px solid black !important;
            background-color: transparent !important;
        }

        .dashboard_navbar_new-btn:hover,
        .dashboard_navbar_new-btn:focus {
            /* background-color: white !important; */
            color: black !important;
            border: 1px solid black !important;
        }

        /* === DROPDOWN MENU === */
        .dashboard_navbar_new-menu {
            border: 1px solid black !important;
        }

        .dashboard_navbar_new-menu .dropdown-item {
            color: black !important;
        }

        .dashboard_navbar_new-menu .dropdown-item:hover {
            background-color: black !important;
            color: white !important;
        }

        /* === DROPDOWN DIVIDER === */
        .dashboard_navbar_new-divider {
            border-top: 1px solid black !important;
        }

        .dropdown-menu {
            background-color: #f8f9fa !important;
        }
    </style>


HTML;
$pg->SystemName = "Inventory Count Operations";
$pg->Display();


$htm = <<<HTML



  

<script>
  window.scrollTo({
    top: 0,
    behavior: "smooth",
  });
  clickTab("tab1");
  
  

</script>

HTML;

$htm .= <<<HTML
</body>
</html>
HTML;
echo $htm;
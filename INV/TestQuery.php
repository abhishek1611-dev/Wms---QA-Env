<?php
session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");

// Initialize all request variables
foreach ($_REQUEST as $key => $value) {
    $$key = $value;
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
$wmsServer = $_SESSION['wms']['wmsServer'];

// $wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";
$rest_url = "{$wmsServer}/Dashboard_Srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

$groupId = $_SESSION['wms']['GroupID'];
$spriv_thru = $_SESSION['wms']['spriv_thru'];

require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

$req = [
    'action' => 'InventoryDiscrepancy',
    "companyID" => $_SESSION['wms']['wmsDefComp']
  
];

$ret = restSrv($rest_url_get_batch, $req);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Bar</title>

    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory-count.css">

    </style>
</head>

<body>



</body>

</html>
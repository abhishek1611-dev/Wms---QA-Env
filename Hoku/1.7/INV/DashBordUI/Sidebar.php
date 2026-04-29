<?php

$thisprogram = basename($_SERVER["PHP_SELF"]);

foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}
function setRData2($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}

$start_date = setRData2($_GET, 'start_date', date('Y-m-d'));
$end_date = setRData2($_GET, 'end_date', date('Y-m-d'));

$top = str_replace("/var/www", "", $wmsDir);

$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsServer = $_SESSION['wms']['wmsServer'];
// $wmsIp = $_SERVER['HTTP_HOST'];
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1; // default to zero if not set
}
$ReceivingDetail = "{$wmsHome}/INV/DashBordUI/DetailPages/ReceivingDetail.php?startDate=" . urlencode($start_date) . "&endDate=" . urlencode($end_date);
$PutAwayDetail = "{$wmsHome}/INV/DashBordUI/DetailPages/PutAwayDetail.php?startDate=" . urlencode($start_date) . "&endDate=" . urlencode($end_date);
$PickingDetails = "{$wmsHome}/INV/DashBordUI/DetailPages/PickingDetails.php?startDate=" . urlencode($start_date) . "&endDate=" . urlencode($end_date);
$PackingDetails = "{$wmsHome}/INV/DashBordUI/DetailPages/PackingDetails.php?startDate=" . urlencode($start_date) . "&endDate=" . urlencode($end_date);
$InventoryDetailCount = "{$wmsHome}/INV/DashBordUI/DetailPages/InventoryDetailCount.php?startDate=" . urlencode($start_date) . "&endDate=" . urlencode($end_date);
$EmployeeStatistics = "{$wmsHome}/INV/DashBordUI/DetailPages/EmployeeStatistics.php?startDate=" . urlencode($start_date) . "&endDate=" . urlencode($end_date);


?>
<!-- <input type="hidden" id="start_date" value="<?php echo htmlspecialchars($startDate); ?>" />
<input type="hidden" id="end_date" value="<?php echo htmlspecialchars($endDate); ?>" /> -->

<div class="sidebar" id="sidebar">
    <!-- Search box with right-aligned icon -->
    <div class="px-3 py-3">
        <div class="position-relative">
            <input type="text" class="form-control ps-3 pe-5" placeholder="Search" aria-label="Search">
            <span class="position-absolute top-50 end-0 translate-middle-y pe-3 pointer-events-none text-muted">
                <i class="fas fa-search"></i>
            </span>
        </div>
    </div>

    <nav class="sidebar-nav">

        <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/Dashboard.php" rel="noopener noreferrer"
            class="nav-link active">

            <span class="span1"><i class="fas fa-th-large me-2"></i> Dashboard</span>
        </a>
        <a href="<?= $ReceivingDetail ?>" class="nav-link">
            <i class="fas fa-truck me-2"></i> Receiving
        </a>
        <a href="<?= $PutAwayDetail ?>" class="nav-link">
            <i class="fas fa-shipping-fast me-2"></i> Putaway
        </a>
        <a href="<?= $PickingDetails ?>" class="nav-link">
            <i class="fas fa-tags me-2"></i> Picking
        </a>
        <a href="<?= $PackingDetails ?>" class="nav-link">
            <i class="fas fa-boxes  me-2"></i> Packing/Staging
        </a>
        <a href="<?= $InventoryDetailCount ?>" class="nav-link">
            <i class="fas fa-chart-bar me-2"></i> Inventory Count
        </a>
        <a href="<?= $EmployeeStatistics ?>" class="nav-link">
            <i class="fas fa-users me-2"></i> Employee Statistics
        </a>
        <!-- <a href="#" class="nav-link">
            <i class="fas fa-radio me-2"></i> RF User Menu
        </a>
        <a href="#" class="nav-link">
            <i class="fas fa-cog me-2"></i> System Setup Utilities
        </a> -->
    </nav>
</div>
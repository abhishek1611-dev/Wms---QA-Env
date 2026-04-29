<?php
// inv_dashboard.php or your PHP file

// Initialize all request variables
$thisprogram = basename($_SERVER["PHP_SELF"]);

foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}
// error_reporting(0);

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

$top = str_replace("/var/www", "", $wmsDir);

// Defining URLs and file paths
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsHome   = $_SESSION['wms']['wmsHome'];
$thisProgram = $_SERVER["SCRIPT_NAME"];
$Redirect = "{$wmsHome}/webmenu.php";
$filterImg = "$wmsAssets/images/hamburger-menu-dashboard.png";
$LogoutBtn = "{$wmsHome}/newlogin.php?action=logout";
$wmsCompany = $_SESSION['wms']['wmsCompany'];
$wmsSysLogo = $_SESSION['wms']['wmsSysLogo'];


$full_name = $_SESSION['wms']['first_name'] . ' ' . $_SESSION['wms']['last_name'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>QA Warehouse</title>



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
</head>

<body>
    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg dashboard_navbar_new"
        style="background: url('<?= $wmsHome ?>/images/hdr_bd.jpg') no-repeat center top !important; background-size: cover !important;">
        <div class="container-fluid d-flex align-items-center justify-content-between">
            <!-- Left: Hamburger, logo, and title -->
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary me-3" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="d-flex align-items-center gap-2">
                    <img src="<?= $wmsSysLogo ?>" class="img-fluid mr-1" alt="QA Logo"
                        style="width: 74px; height: 32px; margin-top:5px" />
                    <h5 class="mb-0 fw-semibold align-middle"><?= $wmsCompany ?></h5>
                </div>
            </div>

            <!-- Center: Hamburger Image -->
            <div class="d-flex justify-content-center flex-fill">
                <img src="<?= $filterImg ?>" alt="Back WebMenu" style="cursor: pointer; width:30px; height:auto;"
                    onclick="window.location.href='<?= $Redirect ?>';" />
            </div>

            <!-- Right: Date/time, bell, user dropdown -->
            <div class="d-flex align-items-center ms-auto gap-3">
                <div class="text-muted d-none d-md-block text-end" style="white-space: nowrap;">
                    <span id="dynamic-date"></span><br />
                    <small id="dynamic-time"></small>
                </div>
                <!-- <img width="28" height="28" src="https://img.icons8.com/ios/50/appointment-reminders.png"
                    alt="appointment-reminders" class="mx-1" /> -->
                <!-- User dropdown -->
                <div class="dropdown">
                    <button class="btn dropdown-toggle d-flex align-items-center dashboard_navbar_new-btn" type="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-2"></i><?= htmlspecialchars($full_name) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end dashboard_navbar_new-menu">
                        <!-- <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Settings</a></li> -->
                        <!-- <li>
                            <hr class="dropdown-divider dashboard_navbar_new-divider" />
                        </li> -->
                        <li>
                            <a class="dropdown-item" href="<?= $LogoutBtn ?>">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Navbar End -->

    <!-- Bootstrap Bundle JS -->
</body>
<script>
    const redirectUrl = "<?= $Redirect ?>";

    function updateDateTime() {
        const options = {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        };
        const now = new Date();
        const dateStr = now.toLocaleDateString(undefined, options); // respects client timezone
        const timeStr = now.toLocaleTimeString(undefined, {
            hour12: true
        });
        document.getElementById('dynamic-date').innerText = dateStr;
        document.getElementById('dynamic-time').innerText = timeStr;
    }

    setInterval(updateDateTime, 1000);
    updateDateTime(); // initial call
</script>

</html>
<?php
//require("config.php");
if(!isset($_SESSION))
{
    session_start();
}
if (!isset($wmsInclude)) $wmsInclude = getcwd() . "/include";
require_once("{$wmsInclude}/get_option.php");
require_once("{$wmsInclude}/db_main.php");
$db = new WMS_DB();

$timeout_ms = 0; // Default to 0/Disabled

if (isset($_SESSION["wms"]["company_num"])) {
    $timeout_ms = get_option($db, $_SESSION["wms"]["company_num"], 104);
}

// Only inject the JavaScript if timeout_ms is greater than 0
if ($timeout_ms > 0) {
    $js = <<<HTML
<script>
    (function() {
        let timeRemaining = {$timeout_ms};
        const tick = 60000; // 1 minute

        console.log("Session timer started: " + timeRemaining + "ms remaining.");

        const countdownInterval = setInterval(() => {
            timeRemaining -= tick;
            
            if (timeRemaining > 0) {
                let mins = Math.ceil(timeRemaining / 60000);
                console.log("Session update: " + timeRemaining + "ms (~" + mins + " min) remaining.");
            } else {
                console.log("Session expired.");
                clearInterval(countdownInterval);
            }
        }, tick);

        // Actual redirect timer
        setTimeout(function() {
            window.location.href = "/wms/logout.php";
        }, timeRemaining);
    })();
</script>
HTML;

    echo $js;
} else {
    // Optional: useful for debugging to see if the script recognized the "disabled" state
    echo "";
}
?>
<?php
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

require "srv_hdr.php";
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");
require_once("{$wmsInclude}/date_functions.php");

header('Content-Type: application/json');

function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}
function formatDurationHours($hours) {
    $totalMinutes = round($hours * 60);
    $days         = (int)($totalMinutes / 1440);
    $remaining    = $totalMinutes % 1440;
    $h            = (int)($remaining / 60);
    $m            = $remaining % 60;

    if ($days > 0) {
        return sprintf('%dd %02d:%02d', $days, $h, $m);
    } else {
        return sprintf('%02d:%02d', $h, $m);
    }
}
$db = new WMS_DB();

try {

    $action = setRData($reqdata, 'action', '');

    switch ($action) {

        // ============================
        // Active Employees OverallActivity User DrillDown
        // ============================
        case "getActiveEmployees": {

                $companyID = intval(setRData($reqdata, 'companyID', 0));
                $startDate = setRData($reqdata, 'startDate', '');
                $endDate   = setRData($reqdata, 'endDate', '');

                if ($companyID <= 0 || $startDate == '' || $endDate == '') {
                    echo json_encode([
                        "status" => "error",
                        "message" => "Missing required parameters"
                    ]);
                    exit;
                }

                $activeEmployeeSQL = "
                SELECT COUNT(*) AS cnt
                FROM (
                    SELECT wu.user_id, wu.company_num, MAX(up.last_acces) AS latest_access
                    FROM WEB_USERS wu
                    INNER JOIN USERPID up ON wu.user_id = up.user_id
                    WHERE wu.company_num = {$companyID}
                    GROUP BY wu.user_id, wu.company_num
                ) T
                WHERE latest_access BETWEEN '{$startDate} 00:00:00'
                                        AND '{$endDate} 23:59:59'
            ";

                $activeEmployeeResult = $db->gData($activeEmployeeSQL);

                $recordsActiveEmpTotal =
                    isset($activeEmployeeResult[1]['cnt'])
                    ? intval($activeEmployeeResult[1]['cnt'])
                    : 0;

                echo json_encode([
                    "status" => "success",
                    "activeEmployees" => $recordsActiveEmpTotal
                ]);

                exit;
            }




        case "InventoryCountUserDashBoard": {

                // ===============================
                // Inputs
                // ===============================
                $startDate = trim(setRData($reqdata, 'startDate', ''));
                $endDate   = trim(setRData($reqdata, 'endDate', ''));
                $today     = date("Y-m-d");
                $userId = trim(setRData($reqdata, 'userId', ''));

                // ===============================
                // Clamp future end date
                // ===============================
                if ($endDate != "" && strtotime($endDate) > strtotime($today)) {
                    $endDate = $today;
                }

                // ===============================
                // Date filter for INV_SCAN
                // ===============================
                if (
                    $startDate != "" &&
                    $endDate != "" &&
                    $startDate == $endDate &&
                    $startDate == $today
                ) {
                    $dateFilter = "WHERE DATE(isn.date_counted) <= '{$today}'";
                } elseif (
                    $startDate != "" &&
                    $endDate != "" &&
                    strtotime($endDate) >= strtotime($startDate)
                ) {
                    $sEsc = addslashes($startDate);
                    $eEsc = addslashes($endDate);
                    $dateFilter = "WHERE DATE(isn.date_counted) BETWEEN '{$sEsc}' AND '{$eEsc}'";
                } else {
                    $dateFilter = "WHERE DATE(isn.date_counted) <= '{$today}'";
                }

                $userFilter = "";
                if ($userId != "") {
                    $userEsc = addslashes($userId);
                    $userFilter = " AND isn.userId IN ({$userEsc}) ";
                }


                // ======================================================
                // Total Records Scanned
                // ======================================================


                $totalScannedRecords = "
        SELECT count(*) AS totalScannedRecords
        FROM (
            SELECT count(*) AS totalScannedRecords
            FROM INV_SCAN isn
            INNER JOIN INV_BATCH ib
                ON ib.count_num = isn.count_num
               AND ib.is_deleted = 0
               AND ib.count_status <> 0
               AND (
                    ib.count_status <> 9
                    OR DATE(ib.create_date) = '{$today}'
               )
            INNER JOIN inv_schedule_parts isp
                ON isp.inv_batch_id = isn.count_num
            {$dateFilter}
             {$userFilter}
            GROUP BY isn.shadow, isn.count_num, isn.whse_loc
        ) x
    ";

                $r = $db->gData($totalScannedRecords);
                $response['totalScannedRecords'] =
                    floatval(setRData($r[1], 'totalScannedRecords', 0));

                // ======================================================
                // Total (Parts Scanned)
                // ======================================================
                $partsCountQuery = "
        SELECT COUNT(*) AS totalPartsScanned
        FROM (
            SELECT DISTINCT(isn.shadow)
            FROM INV_SCAN isn
            INNER JOIN INV_BATCH ib
                ON ib.count_num = isn.count_num
               AND ib.is_deleted = 0
               AND ib.count_status <> 0
               AND (
                    ib.count_status <> 9
                    OR DATE(ib.create_date) = '{$today}'
               )
            INNER JOIN inv_schedule_parts isp
                ON isp.inv_batch_id = isn.count_num
            {$dateFilter}
             {$userFilter}
            GROUP BY isn.shadow, isn.count_num, isn.whse_loc
        ) x
    ";

                $r = $db->gData($partsCountQuery);
                $response['totalPartsScanned'] =
                    intval(setRData($r[1], 'totalPartsScanned', 0));



                // ======================================================
                // Total Qty Scanned (Pieces Scanned)
                // ======================================================
                $totalQtySum = "
        SELECT SUM(qty) AS totalQtySum
        FROM (
            SELECT SUM(isn.qty) AS qty
            FROM INV_SCAN isn
            INNER JOIN INV_BATCH ib
                ON ib.count_num = isn.count_num
               AND ib.is_deleted = 0
               AND ib.count_status <> 0
               AND (
                    ib.count_status <> 9
                    OR DATE(ib.create_date) = '{$today}'
               )
            INNER JOIN inv_schedule_parts isp
                ON isp.inv_batch_id = isn.count_num
            {$dateFilter}
             {$userFilter}
            GROUP BY isn.shadow, isn.count_num, isn.whse_loc
        ) x
    ";

                $r = $db->gData($totalQtySum);
                $response['totalQtySum'] =
                    floatval(setRData($r[1], 'totalQtySum', 0));

                // ===============================
                // Final Response
                // ===============================
                header('Content-Type: application/json');
                echo json_encode($response);
                break;
            }



case "OverallTrendsLine":

    $selectedUsers    = setRData($reqdata, 'selectedUsers');
    $startDate        = setRData($reqdata, 'startDate', '');
    $endDate          = setRData($reqdata, 'endDate', '');
    $exclude_weekends = setRData($reqdata, 'exclude_weekends', 0);
    $weekdays         = setRData($reqdata, 'weekdays', '');
    $view_type        = setRData($reqdata, 'view_type', '');

    if (!is_array($selectedUsers)) {
        $selectedUsers = array();
    }

    // -------------------------
    // Helper function
    // -------------------------

    // -------------------------
    // Sanitize users
    // -------------------------
    $userIds       = array_map('intval', $selectedUsers);
    $userIdsString = implode(',', $userIds);

    // Default dates
    if ($startDate == '' || $endDate == '') {
        $startDate = date('Y-m-d');
        $endDate   = date('Y-m-d');
    }

    $startTS   = strtotime($startDate);
    $endTS     = strtotime($endDate);
    $daysDiff  = floor(($endTS - $startTS) / 86400) + 1;
    $monthsDiff = (date('Y', $endTS) - date('Y', $startTS)) * 12
                + (date('m', $endTS) - date('m', $startTS));

    // -------------------------
    // Decide aggregation
    // -------------------------
    if (!empty($view_type)) {
        $stepType = ($view_type == 'daily') ? 'day'
                  : (($view_type == 'weekly') ? 'week' : 'month');
    } else {
        if ($daysDiff <= 30)       $stepType = "day";
        elseif ($daysDiff <= 90)   $stepType = "week";
        elseif ($monthsDiff <= 12) $stepType = "month";
        else                       $stepType = "year";
    }

    // -------------------------
    // Fetch raw data
    // -------------------------
    $query = "
        SELECT activity_date, activity_type, 
          SUM(COALESCE(parts_scanned,0)) + 
        SUM(COALESCE(parts_not_scanned,0)) AS total_parts_scanned
       
        FROM USER_ACTIVITY
        WHERE activity_date BETWEEN '$startDate' AND '$endDate'
    ";

    if ($userIdsString != '') {
        $query .= " AND user_id IN ($userIdsString)";
    }

    $query .= "
        GROUP BY activity_date, activity_type
        ORDER BY activity_date ASC
    ";

    $result = $db->gData($query);

    // -------------------------
    // Build filtered dateMap
    // ONLY allowed dates go in here
    // -------------------------
    $dateMap = [];
    $tempDate = $startTS;

    while ($tempDate <= $endTS) {
        if (isDateAllowed($tempDate, $weekdays, $exclude_weekends)) {
            $dateStr           = date("Y-m-d", $tempDate);
            $dateMap[$dateStr] = ["PIC" => 0, "REC" => 0, "PUT" => 0, "INV" => 0];
        }
        $tempDate = strtotime("+1 day", $tempDate);
    }

    // -------------------------
    // Merge DB data into dateMap
    // -------------------------
    if (is_array($result)) {
        foreach ($result as $row) {
            $date = $row['activity_date'];
            if (!isset($dateMap[$date])) continue; // skip non-allowed dates

            $typeRaw = strtoupper($row['activity_type']);

            switch ($typeRaw) {
                case "REC":
                case "RCV": $type = "REC"; break;
                case "PUT":
                case "MOV": $type = "PUT"; break;
                case "PIC": $type = "PIC"; break;
                case "INV": $type = "INV"; break;
                default: continue 2;
            }

            $dateMap[$date][$type] += intval($row['total_parts_scanned']);
        }
    }

    // -------------------------
    // Aggregation
    // Build periods using ONLY allowed dates
    // -------------------------
    $finalPeriods  = [];
    $allowedDates  = array_keys($dateMap); // already filtered dates only
    sort($allowedDates);

    if ($stepType == "day") {

        // Each allowed date = one period
        foreach ($allowedDates as $date) {
       
            $finalPeriods[] = [
           "label" => date("M d, y", strtotime($date)),
"full_label" => date("l M d", strtotime($date)),
                "data"  => $dateMap[$date]
            ];
        }

    } 
    elseif ($stepType == "week") {

    // Group allowed dates into calendar weeks
    $weekBuckets = [];

    foreach ($allowedDates as $date) {
        $dateTS = strtotime($date);

        // Week start = Monday
        $weekStart = strtotime('monday this week', $dateTS);
        if (date('w', $dateTS) == 1) $weekStart = $dateTS;

        $weekKey = date('Y-m-d', $weekStart);

        if (!isset($weekBuckets[$weekKey])) {
            $weekBuckets[$weekKey] = [
                "dates" => [],
                "data"  => ["PIC"=>0,"REC"=>0,"PUT"=>0,"INV"=>0]
            ];
        }

        $weekBuckets[$weekKey]["dates"][] = $date;

        foreach ($dateMap[$date] as $type => $value) {
            $weekBuckets[$weekKey]["data"][$type] += $value;
        }
    }

    foreach ($weekBuckets as $weekKey => $bucket) {

        $firstDate = reset($bucket["dates"]);
        $lastDate  = end($bucket["dates"]);

        $first = strtotime($firstDate);
        $last  = strtotime($lastDate);

        $finalPeriods[] = [
            "label" => date("M d, y", $first),

            // ✅ FIX: Add full_label
            "full_label" => date("M d", $first) . " - " . date("M d", $last),

            "data"  => $bucket["data"]
        ];
    }

}else {
        // Month aggregation - group by Y-m
        // Month aggregation - group by Y-m
    $monthBuckets = [];

    foreach ($allowedDates as $date) {

        $monthKey = date('Y-m', strtotime($date));

        if (!isset($monthBuckets[$monthKey])) {
            $monthBuckets[$monthKey] = [
                "data" => ["PIC"=>0,"REC"=>0,"PUT"=>0,"INV"=>0]
            ];
        }

        foreach ($dateMap[$date] as $type => $value) {
            $monthBuckets[$monthKey]["data"][$type] += $value;
        }
    }

    foreach ($monthBuckets as $monthKey => $bucket) {

        $ts = strtotime($monthKey . "-01");

        $finalPeriods[] = [
            "label" => date("M y", $ts),

            // ✅ FIX: Add full_label
            "full_label" => date("F Y", $ts),

            "data"  => $bucket["data"]
        ];
    }
    }

    // -------------------------
    // Format final response
    // -------------------------
    $finalData = [];
    foreach ($finalPeriods as $period) {
        foreach ($period["data"] as $type => $value) {
            $finalData[] = [
                "period_label"        => $period["label"],
                  "period_full_label"   => $period["full_label"], 
                "activity_type"       => $type,
                "total_parts_scanned" => intval($value)
            ];
        }
    }

    echo json_encode([
        "overallTrendsData" => $finalData,
        "aggregationType"   => $stepType
    ]);

    break;







        case "employeesDrillDown": {

                $companyID = intval(setRData($reqdata, 'companyID', 0));

                if ($companyID <= 0) {
                    echo json_encode([
                        "status" => "error",
                        "message" => "Missing required parameters"
                    ]);
                    exit;
                }

                $drillDownSQL = "
                    SELECT wu.user_id, wu.first_name,wu.last_name
                    FROM WEB_USERS wu
                    INNER JOIN USERPID up ON wu.user_id = up.user_id
                    WHERE wu.company_num = {$companyID}
                    GROUP BY wu.user_id, wu.company_num
                   
                ";

                $drillDownResult = $db->gData($drillDownSQL);

                echo json_encode([
                    "status" => "success",
                    "activeEmployees" => $drillDownResult
                ]);

                exit;
            }


        case "OverallProductivity": {

                $selectedUsers = setRData($reqdata, 'selectedUsers');
                $startDate     = setRData($reqdata, 'startDate', '');
                $endDate       = setRData($reqdata, 'endDate', '');
  // ================= NEW FILTERS =================
    $exclude_weekends = setRData($reqdata, 'exclude_weekends', 0);
    $weekdays         = setRData($reqdata, 'weekdays', '');
                // ensure array
                if (!is_array($selectedUsers)) {
                    $selectedUsers = array();
                }

                // -------------------------
                // User Filter (Optional)
                // -------------------------
                $userFilter = "";

                if (!empty($selectedUsers)) {
                    $userIds = implode(",", array_map('intval', $selectedUsers));
                    $userFilter = " AND user_id IN ($userIds)";
                }
 // ================= EXTRA FILTER =================
    $extraFilter = "";

    if (!empty($weekdays)) {
        $extraFilter .= " AND DAYOFWEEK(activity_date) IN ($weekdays)";
    } elseif ($exclude_weekends == 1) {
        $extraFilter .= " AND DAYOFWEEK(activity_date) NOT IN (1,7)";
    }
                // -------------------------
                // Date Filter
                // -------------------------
                $dateFilter = "";

                if (!empty($startDate) && !empty($endDate)) {
                    $dateFilter = " AND activity_date BETWEEN '$startDate' AND '$endDate'";
                }

                // ----------------------------------------
                // Overall Productivity Query
                // ----------------------------------------

                $percentageCal = "

        SELECT 
            activity_type,

            ROUND(
                SUM(parts_scanned) * 100.0 /
                total.total_parts,
                0
            ) AS percentage

        FROM USER_ACTIVITY,

        (
            SELECT SUM(parts_scanned) AS total_parts
            FROM USER_ACTIVITY
            WHERE 1=1
            $dateFilter
            $userFilter 
             $extraFilter
        ) total

        WHERE 1=1
        $dateFilter
        $userFilter
         $extraFilter

        GROUP BY activity_type

    ";

                $percentageResult = $db->gData($percentageCal);

                // ----------------------------------------
                // USER_TASKS Query (User KPI Metrics)
                // ----------------------------------------

                $taskQuery = "

        SELECT
            COUNT(*) AS tasks_completed,
            COUNT(DISTINCT user_id) AS active_employees,
            ROUND(AVG(duration)/60000,2) AS avg_task_time,
            ROUND(SUM(duration)/3600000,2) AS hours_saved

        FROM (
            SELECT
                user_id,
                (TIMESTAMPDIFF(MICROSECOND, started_at, completed_at) / 1000) AS duration
            FROM USER_TASKS
            WHERE started_at IS NOT NULL
            AND completed_at IS NOT NULL
            $userFilter
            AND DATE(started_at) BETWEEN '$startDate' AND '$endDate'
        ) t

    ";

                $taskResult = $db->gData($taskQuery);

                // ----------------------------------------
                // Default KPI values
                // ----------------------------------------

                $taskMetrics = array(
                    "tasks_completed"  => 0,
                    "active_employees" => 0,
                    "avg_task_time"    => 0,
                    "hours_saved"      => 0
                );

                if (!empty($taskResult)) {

                    $taskMetrics['tasks_completed']  = (int)$taskResult[1]['tasks_completed'];
                    $taskMetrics['active_employees'] = (int)$taskResult[1]['active_employees'];
                    $taskMetrics['avg_task_time']    = (float)$taskResult[1]['avg_task_time'];
                    $taskMetrics['hours_saved']      = (float)$taskResult[1]['hours_saved'];
                }

                // ----------------------------------------
                // Final Response
                // ----------------------------------------

                echo json_encode([
                    "status" => "success",
                    "overallProductivity" => $percentageResult,
                    "taskMetrics" => $taskMetrics
                ]);

                exit;
            }


case "User_DrillDown_Data": {

    $selectedUsers        = setRData($reqdata, 'selectedUsers');
    $selectedActivityType = setRData($reqdata, 'activity_type');
    $startDate            = setRData($reqdata, 'startDate', '');
    $endDate              = setRData($reqdata, 'endDate', '');
    $exclude_weekends     = setRData($reqdata, 'exclude_weekends', 0);
    $weekdays             = setRData($reqdata, 'weekdays', '');

    if (!is_array($selectedUsers)) {
        $selectedUsers = array();
    }

    // -------------------------
    // Convert your weekday format → MySQL DAYOFWEEK format
    // Your format:  Sun=1, Mon=2, Tue=3, Wed=4, Thu=5, Fri=6, Sat=7
    // MySQL format: Sun=1, Mon=2, Tue=3, Wed=4, Thu=5, Fri=6, Sat=7
    // ✅ They actually match! But need to handle correctly
    // -------------------------

    // User Filter
    $userFilter = "";
    if (!empty($selectedUsers)) {
        $userIds    = implode(",", array_map('intval', $selectedUsers));
        $userFilter = " AND user_id IN ($userIds)";
    }

    // Date Filter
    $dateFilter = "";
    if (!empty($startDate) && !empty($endDate)) {
        $startDate  = date('Y-m-d', strtotime($startDate));
        $endDate    = date('Y-m-d', strtotime($endDate));
        $dateFilter = " AND activity_date BETWEEN '$startDate' AND '$endDate'";
    }

    // Activity Type Filter
    $activityFilter = "";
    if (!empty($selectedActivityType)) {
        if (is_array($selectedActivityType)) {
            $types          = array_map(function ($t) {
                return "'" . addslashes(strtoupper($t)) . "'";
            }, $selectedActivityType);
            $typeList       = implode(",", $types);
            $activityFilter = " AND activity_type IN ($typeList)";
        } else {
            $activityType   = addslashes(strtoupper($selectedActivityType));
            $activityFilter = " AND activity_type = '$activityType'";
        }
    }

    // -------------------------
    // Weekday Filter
    // Your weekday values: Sun=1,Mon=2,Tue=3,Wed=4,Thu=5,Fri=6,Sat=7
    // MySQL DAYOFWEEK():   Sun=1,Mon=2,Tue=3,Wed=4,Thu=5,Fri=6,Sat=7
    // ✅ Same mapping — use directly
    // -------------------------
    $extraFilter = "";

    if (!empty($weekdays)) {
        // Sanitize — only allow numbers and commas
        $safeDays    = implode(',', array_map('intval', explode(',', $weekdays)));
        $extraFilter = " AND DAYOFWEEK(activity_date) IN ($safeDays)";

    } elseif ($exclude_weekends == 1) {
        // Sun=1, Sat=7 in MySQL DAYOFWEEK
        $extraFilter = " AND DAYOFWEEK(activity_date) NOT IN (1,7)";
    }

    // -------------------------
    // Main Query
    // -------------------------
    $countQuery = "
        SELECT
            CAST(
                SUM(parts_scanned) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS avg_parts_per_hour,
             CAST(
                SUM(parts_not_scanned) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS avg_parts_not_scanned_per_hour,

            CAST(
                SUM(part_qty_scanned) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS avg_pieces_per_hour,
          CAST(
                SUM(part_qty_not_scanned) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS avg_pieces_not_scanned_per_hour,

            CAST(
                COUNT(*) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS avg_scans_per_hour

        FROM USER_ACTIVITY
        WHERE 1=1
        $activityFilter
        $userFilter
        $dateFilter
        $extraFilter
    ";

    $countResult = $db->gData($countQuery);

    // -------------------------
    // Default Response
    // -------------------------
    $response = array(
        "avg_parts_per_hour"  => 0,
        "avg_pieces_per_hour" => 0,
        "avg_scans_per_hour"  => 0,
        "avg_parts_not_scanned_per_hour" => 0,
        "avg_pieces_not_scanned_per_hour" => 0
    );

    // ✅ Bug fix: index is 0 not 1
   if (!empty($countResult) && isset($countResult[1])) {

    // ✅ Parts = scanned + not scanned
    $response['avg_parts_per_hour'] =
        (int)$countResult[1]['avg_parts_per_hour'] +
        (int)$countResult[1]['avg_parts_not_scanned_per_hour'];

    // ✅ Pieces = scanned + not scanned
    $response['avg_pieces_per_hour'] =
        (int)$countResult[1]['avg_pieces_per_hour'] +
        (int)$countResult[1]['avg_pieces_not_scanned_per_hour'];

    // unchanged
    $response['avg_scans_per_hour'] =
        (int)$countResult[1]['avg_scans_per_hour'];

    // optional: keep separate values too
    $response['avg_parts_not_scanned_per_hour'] =
        (int)$countResult[1]['avg_parts_not_scanned_per_hour'];

    $response['avg_pieces_not_scanned_per_hour'] =
        (int)$countResult[1]['avg_pieces_not_scanned_per_hour'];
}
    echo json_encode([
        "status" => "success",
        "data"   => $response
    ]);

    break;
}


            //   COUNT(*) AS total_scans,
            // ROUND(
            //     100 - (
            //         (SUM(oa.errors) - SUM(oa.errors_resolved)) /
            //         NULLIF(SUM(oa.parts_scanned) + SUM(oa.parts_not_scanned), 0)
            //     ) * 100
            // ) AS accuracy_percentage,



case "UserAnalyticsDetailsData": {

    $selectedUsers        = setRData($reqdata, 'selectedUsers');
    $selectedActivityType = setRData($reqdata, 'activity_type');
    $startDate            = setRData($reqdata, 'startDate', '');
    $endDate              = setRData($reqdata, 'endDate', '');
    $exclude_weekends     = setRData($reqdata, 'exclude_weekends', 0);
    $weekdays             = setRData($reqdata, 'weekdays', '');
    $view_type            = setRData($reqdata, 'view_type', '');

    // DataTable Server Side Params
    $start       = isset($reqdata['start'])       ? intval($reqdata['start'])   : 0;
    $length      = isset($reqdata['length'])      ? intval($reqdata['length'])  : 10;
    $orderColumn = isset($reqdata['orderColumn']) ? $reqdata['orderColumn']     : "full_name";
    $orderDir    = isset($reqdata['orderDir'])    ? $reqdata['orderDir']        : "ASC";
    $draw        = isset($reqdata['draw'])        ? intval($reqdata['draw'])    : 1;

    if (!is_array($selectedUsers)) {
        $selectedUsers = array();
    }

    // ── Detect OVERALL mode ────────────────────────────────────
    // Overall = all 6 types sent together → single row per user, no grouping by type
    $allTypes    = ["REC", "RCV", "PUT", "MOV", "PIC", "INV"];
    $isOverall   = false;

    if (is_array($selectedActivityType)) {
        $sentTypes  = array_map('strtoupper', $selectedActivityType);
        sort($sentTypes);
        $checkTypes = $allTypes;
        sort($checkTypes);
        $isOverall  = ($sentTypes === $checkTypes);
    }

    // ── User Filter ────────────────────────────────────────────
    $userFilter     = "";
    $userMainFilter = "";

    if (!empty($selectedUsers)) {
        $userIds        = implode(",", array_map('intval', $selectedUsers));
        $userFilter     = " AND oa.user_id IN ($userIds)";
        $userMainFilter = " AND user_id IN ($userIds)";
    }

    // ── Date Filter ────────────────────────────────────────────
    $dateFilter     = "";
    $dateMainFilter = "";

    if (!empty($startDate) && !empty($endDate)) {
        $startDate      = date('Y-m-d', strtotime($startDate));
        $endDate        = date('Y-m-d', strtotime($endDate));
        $dateFilter     = " AND oa.activity_date BETWEEN '$startDate' AND '$endDate'";
        $dateMainFilter = " AND activity_date BETWEEN '$startDate' AND '$endDate'";
    }

    // ── Weekday Filter ─────────────────────────────────────────
    $extraFilter = "";

    if (!empty($weekdays)) {    
        $extraFilter .= " AND DAYOFWEEK(activity_date) IN ($weekdays)";
    } elseif ($exclude_weekends == 1) {
        $extraFilter .= " AND DAYOFWEEK(activity_date) NOT IN (1,7)";
    }

    // ── Activity Filter ────────────────────────────────────────
    // Overall mode: NO activity filter, NO grouping by type
    // Specific mode: filter + group by type
    $activityFilter     = "";
    $activityMainFilter = "";

    if (!$isOverall && !empty($selectedActivityType)) {

        if (is_array($selectedActivityType)) {
            $types = array_map(function ($t) {
                return "'" . addslashes(strtoupper($t)) . "'";
            }, $selectedActivityType);
            $typeList           = implode(",", $types);
            $activityFilter     = " AND oa.activity_type IN ($typeList)";
            $activityMainFilter = " AND activity_type IN ($typeList)";
        } else {
            $activityType       = addslashes(strtoupper($selectedActivityType));
            $activityFilter     = " AND oa.activity_type = '$activityType'";
            $activityMainFilter = " AND activity_type = '$activityType'";
        }
    }

    // ── GROUP BY clause ────────────────────────────────────────
    // Overall:  group only by user  → one combined row per user
    // Specific: group by user + normalized activity_type
    if ($isOverall) {

        $groupByClause       = "oa.user_id";
        $selectActivityType  = "'ALL' AS activity_type";
        $joinActivityMatch   = "1=1"; // join all task types for this user

    } else {

        $groupByClause = "
            oa.user_id,
            CASE
                WHEN oa.activity_type IN ('REC','RCV') THEN 'REC'
                WHEN oa.activity_type IN ('PUT','MOV') THEN 'PUT'
                ELSE oa.activity_type
            END
        ";

        $selectActivityType = "
            CASE
                WHEN oa.activity_type IN ('REC','RCV') THEN 'REC'
                WHEN oa.activity_type IN ('PUT','MOV') THEN 'PUT'
                ELSE oa.activity_type
            END AS activity_type
        ";

        $joinActivityMatch = "
            ut.task_type =
                CASE
                    WHEN oa.activity_type IN ('REC','RCV') THEN 'REC'
                    WHEN oa.activity_type IN ('PUT','MOV') THEN 'PUT'
                    ELSE oa.activity_type
                END
        ";
    }

    // ── TOTAL RECORDS QUERY ────────────────────────────────────
    if ($isOverall) {

        $totalQuery = "
            SELECT COUNT(DISTINCT oa.user_id) AS total
            FROM USER_ACTIVITY oa
            WHERE 1=1
            $userFilter
            $dateFilter
            $extraFilter
        ";

    } else {

        $totalQuery = "
            SELECT COUNT(*) AS total FROM (
                SELECT
                    oa.user_id,
                    CASE
                        WHEN oa.activity_type IN ('REC','RCV') THEN 'REC'
                        WHEN oa.activity_type IN ('PUT','MOV') THEN 'PUT'
                        ELSE oa.activity_type
                    END AS activity_type
                FROM USER_ACTIVITY oa
                WHERE 1=1
                $activityFilter
                $userFilter
                $dateFilter
                $extraFilter
                GROUP BY
                    oa.user_id,
                    CASE
                        WHEN oa.activity_type IN ('REC','RCV') THEN 'REC'
                        WHEN oa.activity_type IN ('PUT','MOV') THEN 'PUT'
                        ELSE oa.activity_type
                    END
            ) t
        ";
    }

    $totalResult  = $db->gData($totalQuery);
    $totalRecords = 0;

    if (!empty($totalResult) && isset($totalResult[1]['total'])) {
        $totalRecords = (int)$totalResult[1]['total'];
    }

    // ── DURATION SUBQUERY ──────────────────────────────────────
    // Overall: sum duration across ALL task types per user
    // Specific: match by normalized task_type
    if ($isOverall) {

        $durationSubquery = "
            LEFT JOIN (
                SELECT
                    user_id,
                    ROUND(
                        SUM(
                            TIMESTAMPDIFF(
                                MINUTE,
                                GREATEST(started_at, CONCAT('$startDate',' 00:00:00')),
                                LEAST(IFNULL(completed_at, NOW()), CONCAT('$endDate',' 23:59:59'))
                            )
                        ) / 60
                    , 1) AS duration
                FROM USER_TASKS
                WHERE
                    started_at  <= CONCAT('$endDate',' 23:59:59')
                    AND completed_at >= CONCAT('$startDate',' 00:00:00')
                    AND completed_at IS NOT NULL
                GROUP BY user_id
            ) ut ON ut.user_id = oa.user_id
        ";

    } else {

        $durationSubquery = "
            LEFT JOIN (
                SELECT
                    user_id,
                    CASE
                        WHEN task_type IN ('REC','RCV') THEN 'REC'
                        WHEN task_type IN ('PUT','MOV') THEN 'PUT'
                        ELSE task_type
                    END AS task_type,
                    ROUND(
                        SUM(
                            TIMESTAMPDIFF(
                                MINUTE,
                                GREATEST(started_at, CONCAT('$startDate',' 00:00:00')),
                                LEAST(IFNULL(completed_at, NOW()), CONCAT('$endDate',' 23:59:59'))
                            )
                        ) / 60
                    , 1) AS duration
                FROM USER_TASKS
                WHERE
                    started_at  <= CONCAT('$endDate',' 23:59:59')
                    AND completed_at >= CONCAT('$startDate',' 00:00:00')
                    AND completed_at IS NOT NULL
                GROUP BY
                    user_id,
                    CASE
                        WHEN task_type IN ('REC','RCV') THEN 'REC'
                        WHEN task_type IN ('PUT','MOV') THEN 'PUT'
                        ELSE task_type
                    END
            ) ut
            ON  ut.user_id   = oa.user_id
            AND $joinActivityMatch
        ";
    }

    // ── MAIN DATA QUERY ────────────────────────────────────────
    $countQuery = "
        SELECT
            oa.user_id,
            CONCAT(wu.first_name, ' ', wu.last_name) AS full_name,
            $selectActivityType,

           SUM(oa.parts_scanned) + SUM(oa.parts_not_scanned) AS total_parts,
            SUM(oa.parts_not_scanned)      AS total_parts_not_scanned,
            SUM(oa.part_qty_scanned) + SUM(oa.part_qty_not_scanned) AS total_pieces,
            SUM(oa.part_qty_not_scanned)   AS total_pieces_not_scanned,
            SUM(oa.errors)                 AS total_accuracy,
            SUM(oa.errors_resolved)        AS accuracy_percentage,
            SUM(oa.upcs_added)             AS total_upc_added,
            SUM(oa.bins_scanned)             AS total_bins_scanned,
            SUM(oa.bins_not_scanned)             AS total_bins_not_scanned,
            COUNT(*)                       AS total_scans,

            CAST(
                SUM(oa.parts_scanned) /
                NULLIF(COUNT(DISTINCT CONCAT(oa.activity_date,'-',oa.activity_hour,'-',oa.user_id)), 0)
            AS UNSIGNED) AS avg_parts_per_hour,

            CAST(
                SUM(oa.part_qty_scanned) /
                NULLIF(COUNT(DISTINCT CONCAT(oa.activity_date,'-',oa.activity_hour,'-',oa.user_id)), 0)
            AS UNSIGNED) AS avg_pieces_per_hour,

            CAST(
                COUNT(*) /
                NULLIF(COUNT(DISTINCT CONCAT(oa.activity_date,'-',oa.activity_hour,'-',oa.user_id)), 0)
            AS UNSIGNED) AS avg_scans_per_hour,

            CAST(
                (
                    (SUM(oa.errors) - SUM(IFNULL(oa.errors_resolved,0))) /
                    NULLIF(SUM(oa.parts_scanned), 0)
                ) /
                NULLIF(COUNT(DISTINCT CONCAT(oa.activity_date,'-',oa.activity_hour,'-',oa.user_id)), 0)
            AS DECIMAL(10,2)) AS fill_rate,

            IFNULL(ut.duration, 0) AS duration

        FROM USER_ACTIVITY oa

        LEFT JOIN WEB_USERS wu
            ON wu.user_id = oa.user_id

        $durationSubquery

        WHERE 1=1
        $activityFilter
        $userFilter
        $dateFilter
        $extraFilter

        GROUP BY $groupByClause

        ORDER BY $orderColumn $orderDir
        LIMIT $start, $length
    ";

    $countResult = $db->gData($countQuery);

    // ── INVENTORY ACCURACY QUERY ───────────────────────────────
    $inventoryAccuracyQuery = "
        SELECT
            ROUND(AVG(user_accuracy), 2) AS inventory_accuracy
        FROM (
            SELECT
                oa.user_id,
                ROUND(
                    100 - (
                        (SUM(oa.errors) - SUM(IFNULL(oa.errors_resolved,0))) /
                        NULLIF(SUM(oa.parts_scanned) + SUM(oa.parts_not_scanned), 0)
                    ) * 100
                , 2) AS user_accuracy
            FROM USER_ACTIVITY oa
            WHERE 1=1
            $activityFilter
            $userFilter
            $dateFilter
            $extraFilter
            GROUP BY
                oa.user_id,
                CASE
                    WHEN oa.activity_type IN ('REC','RCV') THEN 'REC'
                    WHEN oa.activity_type IN ('PUT','MOV') THEN 'PUT'
                    ELSE oa.activity_type
                END
        ) t
    ";

    $inventoryResult    = $db->gData($inventoryAccuracyQuery);
    $inventory_accuracy = 0;

    if (!empty($inventoryResult) && isset($inventoryResult[1]['inventory_accuracy'])) {
        $inventory_accuracy = (float)$inventoryResult[1]['inventory_accuracy'];
    }

    // ── BUILD RESPONSE DATA ────────────────────────────────────
    $userData = [];

    if (!empty($countResult)) {
        foreach ($countResult as $row) {
            $userData[] = [
                "user_id"                  => (int)$row['user_id'],
                "activity_type"            => $row['activity_type'],
                "full_name"                => $row['full_name'],
               "duration" => formatDurationHours((float)$row['duration']),

                "total_parts"              => (int)$row['total_parts'],
                "total_pieces"             => (int)$row['total_pieces'],
                "total_scans"              => (int)$row['total_scans'],
                "avg_parts_per_hour"       => (int)$row['avg_parts_per_hour'],
                "avg_pieces_per_hour"      => (int)$row['avg_pieces_per_hour'],
                "avg_scans_per_hour"       => (int)$row['avg_scans_per_hour'],
                "total_parts_not_scanned"  => (int)$row['total_parts_not_scanned'],
                "accuracy_percentage"      => (float)$row['accuracy_percentage'],
                "pick_accurancy"           => 0,
                "total_pieces_not_scanned" => (int)$row['total_pieces_not_scanned'],
                "total_accuracy"           => (int)$row['total_accuracy'],
                "total_upc_added"          => (int)$row['total_upc_added'],
                "fill_rate"                => (float)$row['fill_rate'],
                "lines_not_scanned"        => (int)$row['total_parts_not_scanned'],
                "zero_picks"               => (int)$row['total_accuracy'],
                "zero_picks_found"         => (int)$row['accuracy_percentage'],
                "pick_accuracy"            => 0,
                "variance"                 => (int)$row['total_accuracy'],
                "variance_found"           => (int)$row['accuracy_percentage'],
                "total_bins_scanned"           => (int)$row['total_bins_scanned'],
                "total_bins_not_scanned"           => (int)$row['total_bins_not_scanned']
            ];
        }
    }

    // ── SUMMARY QUERY  removed the + IFNULL(bins_scanned,0)) ──────────────────────────────────────────
    $countMainQuery = "
        SELECT
            CAST(
                SUM(IFNULL(parts_scanned,0) ) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS main_avg_parts_per_hour,
            CAST(
                SUM(IFNULL(parts_not_scanned,0) ) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS main_avg_parts_not_scanned_per_hour,

            CAST(
                SUM(IFNULL(part_qty_scanned,0) ) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS main_avg_pieces_per_hour,
              CAST(
                SUM(IFNULL(part_qty_not_scanned,0) ) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS main_avg_pieces_not_scanned_per_hour,

            CAST(
                SUM(IFNULL(parts_scanned,0) ) /
                NULLIF(COUNT(DISTINCT CONCAT(activity_date,'-',activity_hour,'-',user_id)), 0)
            AS UNSIGNED) AS main_avg_scans_per_hour

        FROM USER_ACTIVITY oa
        WHERE 1=1
        $activityMainFilter
        $userMainFilter
        $dateMainFilter
        $extraFilter
    ";

    $countMainResult = $db->gData($countMainQuery);

    $summary = [
        "main_avg_parts_per_hour"  => 0,
        "main_avg_pieces_per_hour" => 0,
        "main_avg_scans_per_hour"  => 0,
        "main_avg_parts_not_scanned_per_hour" => 0,
        "main_avg_pieces_not_scanned_per_hour" => 0
    ];

 if (!empty($countMainResult) && isset($countMainResult[1])) {

    $row = $countMainResult[1];

    // ✅ Parts = scanned + not scanned
    $summary['main_avg_parts_per_hour'] =
        (int)setRData($row, 'main_avg_parts_per_hour', 0) +
        (int)setRData($row, 'main_avg_parts_not_scanned_per_hour', 0);

    // ✅ Pieces = scanned + not scanned
    $summary['main_avg_pieces_per_hour'] =
        (int)setRData($row, 'main_avg_pieces_per_hour', 0) +
        (int)setRData($row, 'main_avg_pieces_not_scanned_per_hour', 0);

    // unchanged
    $summary['main_avg_scans_per_hour'] =
        (int)setRData($row, 'main_avg_scans_per_hour', 0);

    // optional (keep separate values if needed)
    $summary['main_avg_parts_not_scanned_per_hour'] =
        (int)setRData($row, 'main_avg_parts_not_scanned_per_hour', 0);

    $summary['main_avg_pieces_not_scanned_per_hour'] =
        (int)setRData($row, 'main_avg_pieces_not_scanned_per_hour', 0);
}

    // ── TOTAL FILL RATE QUERY ──────────────────────────────────
    $totalFillRateQuery = "
        SELECT
            CAST(
                GREATEST(
                    (
                        100 - (
                            (SUM(oa.parts_scanned) / NULLIF(SUM(oa.errors), 0)) * 10
                        )
                    )
                    /
                    NULLIF(COUNT(DISTINCT CONCAT(oa.activity_date,'-',oa.activity_hour,'-',oa.user_id)), 0),
                    0
                )
            AS DECIMAL(10,2)) AS total_fill_rate
        FROM USER_ACTIVITY oa
        WHERE 1=1
        $activityFilter
        $userFilter
        $dateFilter
        $extraFilter
    ";

    $totalFillRateResult = $db->gData($totalFillRateQuery);
    $total_fill_rate     = 0;

    if (!empty($totalFillRateResult) && isset($totalFillRateResult[1]['total_fill_rate'])) {
        $total_fill_rate = (float)$totalFillRateResult[1]['total_fill_rate'];
    }

    // ── FINAL RESPONSE ─────────────────────────────────────────
    echo json_encode([
        "draw"               => $draw,
        "recordsTotal"       => $totalRecords,
        "recordsFiltered"    => $totalRecords,
        "data"               => $userData,
        "summary"            => $summary,
        "inventory_accuracy" => $inventory_accuracy,
        "total_fill_rate"    => $total_fill_rate,
        "is_overall"         => $isOverall  // helpful for JS debugging
    ]);

    break;
}





        case "insertupdateUserActivity": {

                $count_num      = setRData($reqdata, 'scan_count_num');
                $company        = setRData($reqdata, 'company');
                $user_id        = setRData($reqdata, 'user_id');
                $activity_type  = setRData($reqdata, 'activity_type');

                // =========================
                // 1. TOTAL VALUES (ONCE)
                // =========================
                $totalQuery = "
        SELECT 
            COUNT(*) AS total_parts,
            SUM(qty) AS total_qty_parts,
            COUNT(DISTINCT wb_location) AS total_bins
        FROM inv_schedule_parts
        WHERE inv_batch_id = '$count_num'
    ";

                $totalResult = $db->gData($totalQuery);
                $totalRow = $totalResult[1];

                $total_parts      = (int) setRData($totalRow, 'total_parts', 0);
                $total_qty_parts  = (int) setRData($totalRow, 'total_qty_parts', 0);
                $total_bins       = (int) setRData($totalRow, 'total_bins', 0);

                // =========================
                // 2. HOUR-WISE SCAN DATA
                // =========================
                $aggQuery = "
        SELECT 
            DATE(date_counted) AS activity_date,
            HOUR(date_counted) AS activity_hour,
            COUNT(*) AS parts_scanned,
            SUM(qty) AS part_qty_scanned,
            COUNT(DISTINCT whse_loc) AS bins_scanned
        FROM INV_SCAN
        WHERE count_num = '$count_num'
        GROUP BY DATE(date_counted), HOUR(date_counted)
        ORDER BY activity_hour
    ";

                $aggResult = $db->gData($aggQuery);

                $total_scanned_parts = 0;
                $total_scanned_qty   = 0;
                $total_scanned_bins  = 0;

                $last_activity_date = null;
                $last_activity_hour = null;

                $overallStatus = true;

                $batchQuery = "
    SELECT 
        error_recount,
        error_recount_resolved
    FROM INV_BATCH
    WHERE count_num = '$count_num'
    LIMIT 1
";

                $batchResult = $db->gData($batchQuery);
                $batchRow = isset($batchResult[1]) ? $batchResult[1] : [];

                $error_recount = (int) setRData($batchRow, 'error_recount', 0);
                $error_resolved = (int) setRData($batchRow, 'error_recount_resolved', 0);

                // =========================
                // 3. INSERT/UPDATE PER HOUR
                // =========================
                foreach ($aggResult as $row) {

                    $activity_date     = setRData($row, 'activity_date');
                    $activity_hour     = (int) setRData($row, 'activity_hour');

                    $parts_scanned     = (int) setRData($row, 'parts_scanned', 0);
                    $part_qty_scanned  = (int) setRData($row, 'part_qty_scanned', 0);
                    $bins_scanned      = (int) setRData($row, 'bins_scanned', 0);

                    // accumulate totals
                    $total_scanned_parts += $parts_scanned;
                    $total_scanned_qty   += $part_qty_scanned;
                    $total_scanned_bins  += $bins_scanned;

                    // track last row
                    $last_activity_date = $activity_date;
                    $last_activity_hour = $activity_hour;

                    // initially insert with 0 remaining
                    $parts_not_scanned    = 0;
                    $part_qty_not_scanned = 0;
                    $bins_not_scanned     = 0;

                    $errors = 0;
                    $errors_resolved = 0;
                    $upcs_added = 0;

                    // check existing
                    $checkQuery = "
            SELECT id 
            FROM USER_ACTIVITY
            WHERE 
                user_id = '$user_id'
                AND activity_type = '$activity_type'
                AND activity_date = '$activity_date'
                AND activity_hour = '$activity_hour'
            LIMIT 1
        ";

                    $checkResult = $db->gData($checkQuery);
                    $existingId = setRData($checkResult[1], 'id');

                    if (!empty($existingId)) {

                        // 🔹 Fetch existing values
                        $prevQuery = "
        SELECT 
            parts_scanned,
            part_qty_scanned,
            bins_scanned
        FROM USER_ACTIVITY
        WHERE id = '$existingId'
        LIMIT 1
    ";

                        $prevResult = $db->gData($prevQuery);
                        $prevRow = isset($prevResult[1]) ? $prevResult[1] : [];

                        $prev_parts_scanned    = (int) setRData($prevRow, 'parts_scanned', 0);
                        $prev_qty_scanned      = (int) setRData($prevRow, 'part_qty_scanned', 0);
                        $prev_bins_scanned     = (int) setRData($prevRow, 'bins_scanned', 0);

                        // 🔹 Add previous + current
                        $new_parts_scanned = $prev_parts_scanned + $parts_scanned;
                        $new_qty_scanned   = $prev_qty_scanned + $part_qty_scanned;
                        $new_bins_scanned  = $prev_bins_scanned + $bins_scanned;

                        // 🔹 Update with accumulated values
                        $query = "
        UPDATE USER_ACTIVITY SET
            parts_scanned = '$new_parts_scanned',
            part_qty_scanned = '$new_qty_scanned',
            bins_scanned = '$new_bins_scanned'
        WHERE id = '$existingId'
    ";
                    } else {

                        $query = "
                INSERT INTO USER_ACTIVITY (
                    company,
                    user_id,
                    activity_type,
                    activity_date,
                    activity_hour,
                    parts_scanned,
                    parts_not_scanned,
                    part_qty_scanned,
                    part_qty_not_scanned,
                    bins_scanned,
                    bins_not_scanned,
                    errors,
                    errors_resolved,
                    upcs_added
                ) VALUES (
                    '$company',
                    '$user_id',
                    '$activity_type',
                    '$activity_date',
                    '$activity_hour',
                    '$parts_scanned',
                    '0',
                    '$part_qty_scanned',
                    '0',
                    '$bins_scanned',
                    '0',
                    '0',
                    '0',
                    '$upcs_added'
                )
            ";
                    }

                    $result = $db->Update($query);
                    if (!$result) $overallStatus = false;
                }

                // =========================
                // 4. UPDATE LAST ROW ONLY
                // =========================
                $final_parts_not_scanned    = max(0, $total_parts - $total_scanned_parts);
                $final_qty_not_scanned      = max(0, $total_qty_parts - $total_scanned_qty);
                $final_bins_not_scanned     = max(0, $total_bins - $total_scanned_bins);

                $updateLastQuery = "
        UPDATE USER_ACTIVITY SET
            parts_not_scanned = '$final_parts_not_scanned',
            part_qty_not_scanned = '$final_qty_not_scanned',
            bins_not_scanned = '$final_bins_not_scanned',
             errors = '$error_recount',
        errors_resolved = '$error_resolved'
        WHERE 
            user_id = '$user_id'
            AND activity_type = '$activity_type'
            AND activity_date = '$last_activity_date'
            AND activity_hour = '$last_activity_hour'
    ";

                $db->Update($updateLastQuery);

                // =========================
                // 5. RESPONSE
                // =========================
                echo json_encode([
                    "status" => $overallStatus ? "success" : "error",
                    "message" => "Hour-wise inserted + last row updated",
                    "last_hour_updated" => $last_activity_hour,
                    "remaining" => [
                        "parts_not_scanned" => $final_parts_not_scanned,
                        "qty_not_scanned" => $final_qty_not_scanned,
                        "bins_not_scanned" => $final_bins_not_scanned
                    ]
                ]);

                break;
            }


            case "WeekdaysValues": {

    $coptNumber = 221;
    $companyID  = intval(setRData($reqdata, 'companyID', 0));

    $query = "
        SELECT co.cop_flag
        FROM COPTDESC cd
        JOIN COPTIONS co 
            ON co.cop_option = cd.copt_number
        WHERE cd.copt_number = $coptNumber
        AND co.cop_company = $companyID
        LIMIT 1
    ";

    $result = $db->gData($query);

    $row = [];
    if (!empty($result)) {
        $row = $result[1];
    }

    echo json_encode([
    "cop_flag" => intval(setRData($row, 'cop_flag', 0))
]);
    exit;
}



        default:
            echo json_encode([
                "status" => "error",
                "message" => "Invalid action"
            ]);
            exit;
    }
} catch (Exception $ex) {

    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $ex->getMessage()
    ]);
}
function isDateAllowed($dateTS, $weekdays, $exclude_weekends) {
    $phpDay    = date('w', $dateTS); // 0=Sun, 1=Mon ... 6=Sat
    $dayOfWeek = ($phpDay == 0) ? 1 : $phpDay + 1;
    // Sun=1, Mon=2, Tue=3, Wed=4, Thu=5, Fri=6, Sat=7

    if (!empty($weekdays)) {
        $allowedDays = array_map('trim', explode(',', $weekdays));
        if (!in_array((string)$dayOfWeek, $allowedDays)) {
            return false;
        }
    }

    if ($exclude_weekends == 1) {
        if ($dayOfWeek == 1 || $dayOfWeek == 7) {
            return false;
        }
    }

    return true;
}
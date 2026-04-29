<?php
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}
//error_reporting(0);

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

function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}

function parseElapsedToMinutes($input)
{
    $input = strtolower(trim($input));

    // Initialize all parts
    $days = 0;
    $hours = 0;
    $minutes = 0;
    $seconds = 0;

    // Try regex for 'Xd HH:MM' pattern, e.g. '381d 04:37'
    if (preg_match('/(?:(\d+)d)?\s*(?:(\d+):(\d+))?/', $input, $matches)) {
        if (isset($matches[1])) $days = intval($matches[1]);
        if (isset($matches[2])) $hours = intval($matches[2]);
        if (isset($matches[3])) $minutes = intval($matches[3]);
        // Seconds assumed 0 in this pattern
    }
    // Else try alternative formats for minutes or seconds like '31 min', '31 sec'
    elseif (preg_match('/(\d+)\s*(d|day|days)/', $input, $dayMatch)) {
        $days = intval($dayMatch[1]);
    } elseif (preg_match('/(\d+)\s*(h|hr|hrs|hour|hours)/', $input, $hourMatch)) {
        $hours = intval($hourMatch[1]);
    } elseif (preg_match('/(\d+)\s*(m|min|mins|minute|minutes)/', $input, $minMatch)) {
        $minutes = intval($minMatch[1]);
    } elseif (preg_match('/(\d+)\s*(s|sec|secs|second|seconds)/', $input, $secMatch)) {
        $seconds = intval($secMatch[1]);
    }
    // If only a plain number (e.g. '31'), treat as minutes
    elseif (preg_match('/^\d+$/', $input)) {
        $minutes = intval($input);
    } else {
        // If unrecognized format, fallback to parse digits only (minutes)
        preg_match('/\d+/', $input, $digits);
        $minutes = isset($digits[0]) ? intval($digits[0]) : 0;
    }

    // Convert total time into minutes as float (seconds converted to decimal fraction)
    $totalMinutes = $days * 1440 + $hours * 60 + $minutes + ($seconds / 60);

    return $totalMinutes;
}

$db = new WMS_DB();
// Must be at the very start
$rawBody = file_get_contents("php://input");
$reqdata = json_decode($rawBody, true);

// Debug: Check what came in
error_log("RAW JSON: $rawBody");
error_log("Parsed POST: ".json_encode($reqdata));

// Now, rest of your switch...
$startDate = isset($reqdata['startDate']) ? $reqdata['startDate'] : '';
$endDate   = isset($reqdata['endDate']) ? $reqdata['endDate'] : '';
$page   = isset($reqdata['page']) ? $reqdata['page'] : '';
$draw   = isset($reqdata['draw']) ? $reqdata['draw'] : '';

// Handle both direct $_REQUEST and $reqdata (for compatibility)
if (isset($reqdata) && is_array($reqdata)) {
    $action = setRData($reqdata, 'action');
    $company = setRData($reqdata, 'companyID', 0);
    $startDate = setRData($reqdata, 'startDate');
    $endDate = setRData($reqdata, 'endDate');
} else {
    // Handle direct AJAX requests
    $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
    $company = isset($_REQUEST['companyID']) ? $_REQUEST['companyID'] : 0;
    $startDate = isset($_REQUEST['startDate']) ? $_REQUEST['startDate'] : '';
    $endDate = isset($_REQUEST['endDate']) ? $_REQUEST['endDate'] : '';
}

try {
    switch ($action) {

        case "InventoryCount": {

                // ===============================
                // Inputs
                // ===============================
                $startDate = trim(setRData($reqdata, 'startDate', ''));
                $endDate   = trim(setRData($reqdata, 'endDate', ''));
                $today     = date("Y-m-d");

                // ===============================
                // Clamp future end date
                // ===============================
                if ($endDate != "" && strtotime($endDate) > strtotime($today)) {
                    $endDate = $today;
                }

                // ===============================
                // Date filter for inv_schedule_parts
                // ===============================
                if (
                    $startDate != "" &&
                    $endDate != "" &&
                    $startDate == $endDate &&
                    $startDate == $today
                ) {
                    $where = "WHERE DATE(isp.created_at) <= '{$today}'";
                } elseif (
                    $startDate != "" &&
                    $endDate != "" &&
                    strtotime($endDate) >= strtotime($startDate)
                ) {
                    $sEsc = addslashes($startDate);
                    $eEsc = addslashes($endDate);
                    $where = "WHERE DATE(isp.created_at) BETWEEN '{$sEsc}' AND '{$eEsc}'";
                } else {
                    $where = "WHERE DATE(isp.created_at) <= '{$today}'";
                }

                // ===============================
                // Inventory Scheduled Totals
                // ===============================
                $sqlPerBatch = "
        SELECT
            COALESCE(SUM(b.totalBin), 0)        AS totalBin,
            COALESCE(SUM(b.totalParts), 0)      AS totalParts,
            COALESCE(SUM(b.totalPartsQty), 0)   AS totalPartsQty
        FROM (
            SELECT
                isp.inv_batch_id,
                COUNT(DISTINCT isp.wb_location) AS totalBin,
                COUNT(isp.part_number)          AS totalParts,
                COALESCE(SUM(isp.qty), 0)       AS totalPartsQty
            FROM inv_schedule_parts isp
            INNER JOIN INV_BATCH ib
                ON ib.count_num = isp.inv_batch_id
               AND ib.is_deleted = 0
               AND ib.count_status <> 0
               AND (
                    ib.count_status <> 9
                    OR DATE(ib.create_date) = '{$today}'
               )
            {$where}
            GROUP BY isp.inv_batch_id
        ) b
    ";

                $result = $db->gData($sqlPerBatch);

                $response = array(
                    'totalBin'              => intval(setRData($result[1], 'totalBin', 0)),
                    'totalParts'            => intval(setRData($result[1], 'totalParts', 0)),
                    'totalPartQty'          => intval(setRData($result[1], 'totalPartsQty', 0)),
                    'totalBinScanned'       => 0,
                    'totalPartsScanned'     => 0,
                    'totalPartsQtyScanned'  => 0
                );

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

                // ======================================================
                // Total Parts Qty Scanned
                // ======================================================
                $partsQtyQuery = "
        SELECT SUM(qty) AS totalPartsQtyScanned
        FROM (
            SELECT MAX(isn.qty) AS qty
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
            GROUP BY isn.shadow, isn.count_num, isn.whse_loc
        ) x
    ";

                $r = $db->gData($partsQtyQuery);
                $response['totalPartsQtyScanned'] =
                    floatval(setRData($r[1], 'totalPartsQtyScanned', 0));

                // ======================================================
                // Total Parts Scanned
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
            GROUP BY isn.shadow, isn.count_num, isn.whse_loc
        ) x
    ";

                $r = $db->gData($partsCountQuery);
                $response['totalPartsScanned'] =
                    intval(setRData($r[1], 'totalPartsScanned', 0));

                // ======================================================
                // Total Bins Scanned
                // ======================================================
                $binQuery = "
        SELECT COUNT(*) AS totalBinScanned
        FROM (
            SELECT DISTINCT(isn.whse_loc)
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
            GROUP BY isn.shadow, isn.count_num, isn.whse_loc
        ) x
    ";

                $r = $db->gData($binQuery);
                $response['totalBinScanned'] =
                    intval(setRData($r[1], 'totalBinScanned', 0));

                // ======================================================
                // Total Bins Scanned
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



        case "getTotalScannedPartsAndBins": {

                $response = array(
                    "totalBinScanned"      => 0,
                    "totalPartsScanned"    => 0,
                    "totalPartsQtyScanned" => 0
                );

                // ======================================================
                // 1. Read Dates (Start + End)
                // ======================================================
                $startDate = isset($reqdata['startDate']) ? trim($reqdata['startDate']) : "";
                $endDate   = isset($reqdata['endDate']) ? trim($reqdata['endDate']) : "";

                $today = date("Y-m-d");

                // Prevent future end date
                if ($endDate != "" && strtotime($endDate) > strtotime($today)) {
                    $endDate = $today;
                }

                // ======================================================
                // 2. Build Date Filter
                // ======================================================
                $dateFilter = "";  // default no filter

                if ($startDate != "" && $endDate != "") {

                    // Valid range?
                    if (strtotime($endDate) >= strtotime($startDate)) {
                        $startEsc = addslashes($startDate);
                        $endEsc   = addslashes($endDate);
                        $dateFilter = "WHERE DATE(date_counted) BETWEEN '" . $startEsc . "' AND '" . $endEsc . "'";
                    } else {
                        // If invalid (end < start) fallback to <= end only
                        $endEsc = addslashes($endDate);
                        $dateFilter = "WHERE DATE(date_counted) <= '" . $endEsc . "'";
                    }
                } elseif ($startDate != "") {

                    $startEsc = addslashes($startDate);
                    $dateFilter = "WHERE DATE(date_counted) >= '" . $startEsc . "'";
                } elseif ($endDate != "") {

                    $endEsc = addslashes($endDate);
                    $dateFilter = "WHERE DATE(date_counted) <= '" . $endEsc . "'";
                }

                // ======================================================
                // 3. Excluded count_num list (status 0,9)
                // ======================================================
                $excludeSql = "SELECT count_num FROM INV_BATCH WHERE count_status IN (0, 9)";
                $excludeRes = $db->gData($excludeSql);

                $excludeIds = array();
                if (is_array($excludeRes)) {
                    foreach ($excludeRes as $er) {
                        if (is_array($er) && isset($er['count_num'])) {
                            $excludeIds[] = "'" . addslashes($er['count_num']) . "'";
                        }
                    }
                }

                // Build NOT IN (...)
                $excludeCondition = "";
                if (count($excludeIds) > 0) {
                    $excludeCondition = " AND count_num NOT IN (" . implode(",", $excludeIds) . ")";
                }

                // ======================================================
                // 4. Total Parts Qty Scanned
                // ======================================================
                $partsQtyQuery = "
        SELECT SUM(qty) AS totalPartsQtyScanned
        FROM (
            SELECT MAX(qty) AS qty
            FROM INV_SCAN
            $dateFilter
            $excludeCondition
            GROUP BY shadow, count_num
        ) AS derived_parts
    ";

                $partsQtyResult = $db->gData($partsQtyQuery);

                if (
                    is_array($partsQtyResult) &&
                    isset($partsQtyResult[1]['totalPartsQtyScanned']) &&
                    $partsQtyResult[1]['totalPartsQtyScanned'] !== null
                ) {

                    $response['totalPartsQtyScanned'] =
                        floatval($partsQtyResult[1]['totalPartsQtyScanned']);
                }

                // ======================================================
                // 5. Total Parts Scanned (Count)
                // ======================================================
                $partsCountQuery = "
        SELECT COUNT(*) AS totalPartsScanned
        FROM (
            SELECT shadow, count_num
            FROM INV_SCAN
            $dateFilter
            $excludeCondition
            GROUP BY shadow, count_num
        ) AS derived_count
    ";

                $partsCountResult = $db->gData($partsCountQuery);

                if (
                    is_array($partsCountResult) &&
                    isset($partsCountResult[1]['totalPartsScanned']) &&
                    $partsCountResult[1]['totalPartsScanned'] !== null
                ) {

                    $response['totalPartsScanned'] = intval($partsCountResult[1]['totalPartsScanned']);
                }

                // ======================================================
                // 6. Total Bins Scanned
                // ======================================================
                $binQuery = "
        SELECT COUNT(*) AS totalBinScanned
        FROM (
            SELECT shadow, whse_loc
            FROM INV_SCAN
            $dateFilter
            $excludeCondition
            GROUP BY shadow, whse_loc
        ) AS derived_bins
    ";

                $binResult = $db->gData($binQuery);

                if (
                    is_array($binResult) &&
                    isset($binResult[1]['totalBinScanned']) &&
                    $binResult[1]['totalBinScanned'] !== null
                ) {

                    $response['totalBinScanned'] = intval($binResult[1]['totalBinScanned']);
                }

                // ======================================================
                // 7. Return JSON
                // ======================================================
                header("Content-Type: application/json");
                echo json_encode($response);
                break;
            }


        case "Putaway": {
                $startDate = '2020-05-26';
                $endDate = '2025-08-08';
                $whereClause = "";
                if (!empty($startDate) && !empty($endDate)) {
                    $whereClause = "WHERE DATE(paud_date) BETWEEN '" . addslashes($startDate) . "' AND '" . addslashes($endDate) . "'";
                }

                // 1. PutawayReceived by date
                $putawayReceivedByDateQuery = "
                SELECT
                    DISTINCT paud_type,
                    DATE_FORMAT(paud_date, '%b %y') AS Month,
                    COUNT(*) AS Records,
                    SUM(paud_qty) AS Qty
                FROM PARTHIST
                $whereClause
                GROUP BY paud_type, Month
                ORDER BY paud_date DESC
            ";
                $putawayReceivedByDate = $db->gData($putawayReceivedByDateQuery);
                if ($putawayReceivedByDate && isset($putawayReceivedByDate[0]) && is_numeric($putawayReceivedByDate[0])) {
                    unset($putawayReceivedByDate[0]);
                    $putawayReceivedByDate = array_values($putawayReceivedByDate);
                }

                // 2. Total PutawayReceived (no date filter)
                $totalPutawayReceivedQuery = "
                SELECT
                    DISTINCT paud_type,
                    DATE_FORMAT(paud_date, '%b %y') AS Month,
                    COUNT(*) AS Records,
                    SUM(paud_qty) AS Qty
                FROM PARTHIST
                GROUP BY paud_type, Month
                ORDER BY paud_date DESC
            ";
                $totalPutawayReceived = $db->gData($totalPutawayReceivedQuery);
                if ($totalPutawayReceived && isset($totalPutawayReceived[0]) && is_numeric($totalPutawayReceived[0])) {
                    unset($totalPutawayReceived[0]);
                    $totalPutawayReceived = array_values($totalPutawayReceived);
                }

                // 3. ToBePutaway by date
                $toBePutawayQtyByDateQuery = "
                SELECT SUM(tote_qty) AS TotalToteQty
                FROM TOTEHDR A
                JOIN TOTEDTL B ON B.tote_id = A.tote_id
                JOIN PARTS C ON shadow_number = tote_shadow
                WHERE tote_company = 1
                AND tote_type IN ('RET', 'PUT', 'MOV', 'RCV', 'RCS')
                AND EXISTS (
                    SELECT 1 FROM PARTHIST P
                    WHERE P.paud_date BETWEEN '" . addslashes($startDate) . "' AND '" . addslashes($endDate) . "'
                )
            ";
                $toBePutawayByDateResult = $db->gData($toBePutawayQtyByDateQuery);
                $toBePutawayQtyByDate = 0;
                if (isset($toBePutawayByDateResult[1]['TotalToteQty'])) {
                    $toBePutawayQtyByDate = floatval($toBePutawayByDateResult[1]['TotalToteQty']);
                }

                // 4. Total ToBePutaway (no date filter)
                $totalToBePutawayQuery = "
                SELECT SUM(tote_qty) AS TotalToteQty
                FROM TOTEHDR A
                JOIN TOTEDTL B ON B.tote_id = A.tote_id
                JOIN PARTS C ON shadow_number = tote_shadow
                WHERE tote_company = 1
                AND tote_type IN ('RET', 'PUT', 'MOV', 'RCV', 'RCS')
            ";
                $totalToBePutawayResult = $db->gData($totalToBePutawayQuery);
                $totalToBePutawayQty = 0;
                if (isset($totalToBePutawayResult[1]['TotalToteQty'])) {
                    $totalToBePutawayQty = floatval($totalToBePutawayResult[1]['TotalToteQty']);
                }

                // Final response
                $response = array(
                    "putawayReceivedByDate" => $putawayReceivedByDate ? count($putawayReceivedByDate) : 0,
                    "totalPutawayReceived"  => $totalPutawayReceived ? count($totalPutawayReceived) : 0,
                    "toBePutawayQtyByDate"  => $toBePutawayQtyByDate,
                    "totalToBePutawayQty"   => $totalToBePutawayQty
                );

                header('Content-Type: application/json');
                echo json_encode($response);
                break;
            }


        case "putaway_DrillDown": {

                $startDate  = isset($reqdata['start_date']) ? $reqdata['start_date'] : '';
                $endDate    = isset($reqdata['end_date']) ? $reqdata['end_date'] : '';
                $company_d  = isset($reqdata['comapny_d']) ? $reqdata['comapny_d'] : '1';

                // -----------------------------------------
                // 1) Get Received Parts (Receiving first)
                // -----------------------------------------
                $sql = "
        SELECT 
            paud_type,
            paud_tloc,
            paud_shadow,
            SUM(paud_qty) AS totalQty
        FROM PARTHIST
        WHERE DATE(paud_date) BETWEEN '{$startDate}' AND '{$endDate}'
          AND paud_type IN ('RCV','RCS','RET','MOV')
        GROUP BY paud_type, paud_tloc, paud_shadow
    ";

                $rdata = $db->gData($sql);

                $totParts = 0;
                $totQty   = 0;

                if (is_array($rdata)) {
                    foreach ($rdata as $data) {
                        if (!is_array($data)) continue;
                        $totParts++;
                        $totQty += intval($data['totalQty']);
                    }
                }

                // -----------------------------------------
                // 2) Putaway / Tote Details (NO tote filter)
                // -----------------------------------------
                $toteDetails = array();

                $detailSql = "
        SELECT
            TOTEHDR.tote_code       AS Tote,
            TOTEHDR.tote_type       AS Type,
            TOTEHDR.tote_ref        AS Ref,
            primary_bin     AS MainBin,
            PARTS.p_l               AS PL,
            PARTS.part_number       AS PartNumber,
            PARTS.part_desc         AS PartDesc,
            TOTEDTL.tote_shadow     AS tote_shadow,
            TOTEDTL.tote_qty        AS Qty,
            unit_of_measure AS partUOM
        FROM TOTEHDR, TOTEDTL, PARTS, WHSEQTY
        WHERE TOTEHDR.tote_type IN ('RCV','PUT','MOV','RCS','RET')
          AND TOTEDTL.tote_id = TOTEHDR.tote_id
          AND PARTS.shadow_number = TOTEDTL.tote_shadow
          AND WHSEQTY.ms_shadow = TOTEDTL.tote_shadow
          AND WHSEQTY.ms_company = '" . addslashes($company_d) . "'
          AND PARTS.p_l LIKE '%'
        ORDER BY
            TOTEHDR.tote_code,
            primary_bin,
            PARTS.p_l,
            PARTS.part_number
    ";

                $detailRes = $db->gData($detailSql);
                $toteDetails = array();
                $toPutAwaySumCount = 0;

                $detailRes = $db->gData($detailSql);

                if (is_array($detailRes)) {
                    foreach ($detailRes as $row) {
                        if (!is_array($row)) continue;

                        $toteDetails[] = $row;

                        if (isset($row['Qty'])) {
                            $toPutAwaySumCount += intval($row['Qty']);
                        }
                    }
                }

                // -----------------------------------------
                // Final JSON Response
                // -----------------------------------------
                $response = array(
                    "totalQtyReceived"    => $totQty,
                    "totalPartsReceived"  => $totParts,
                    "toPutaway"           => count($toteDetails),   // 👈 count = 8
                    "toPutAwaySumCount"   => $toPutAwaySumCount
                );

                header('Content-Type: application/json');
                echo json_encode($response);




                exit;
            }



        case "putAway_Dashboard": {

                $page = intval(setRData($reqdata, 'page', 1));
                $size = intval(setRData($reqdata, 'size', 10));
                $search = trim(setRData($reqdata, 'search', ''));


                $company = intval(setRData($reqdata, 'company', 1));
                $toPutAwaySumCount = intval(setRData($reqdata, 'toPutAwaySumCount', 0));
                $putawayPercentWithDecimal = (float) setRData($reqdata, 'putawayPercentWithDecimal', 0);

                $totalQtyReceived = intval(setRData($reqdata, 'totalQtyReceived', 0));

                $orderColumn = setRData($reqdata, 'orderColumn', 'tote_id');
                $orderDir = (strtolower(setRData($reqdata, 'orderDir', 'asc')) === 'desc') ? 'DESC' : 'ASC';

                $filtersRaw = setRData($reqdata, 'filters', []);
                $filters = is_array($filtersRaw) ? $filtersRaw : [];
                $ReceivingSumQty = 0;

                if ($startDate !== "" && $endDate !== "") {
                    $sqlRec = "
        SELECT SUM(paud_qty) AS totalQty
        FROM PARTHIST
        WHERE DATE(paud_date) BETWEEN '{$startDate}' AND '{$endDate}'
          AND paud_type IN ('RCV','RCS','RET','MOV')
    ";

                    $recData = $db->gData($sqlRec);
                    if (!empty($recData[1]['totalQty'])) {
                        $ReceivingSumQty = intval($recData[1]['totalQty']);
                    }
                }
                $validColumns = [
                    "tote_id",
                    "tote_type",
                    "tote_location",
                    "tote_lastused",
                    "zone",
                    "zone_desc",
                    "toteQtySum",
                    "toteItemSum"
                ];

                $columnMap = [
                    "tote_id" => "A.tote_id",
                    "tote_type" => "B.tote_type",
                    "tote_location" => "B.tote_location",
                    "tote_lastused" => "B.tote_lastused",
                    "zone" => "Z.zone",
                    "zone_desc" => "Z.zone_desc",
                    "toteQtySum" => null,
                    "toteItemSum" => null
                ];

                if (!isset($columnMap[$orderColumn]) || $columnMap[$orderColumn] === null) {
                    $orderColumnSql = "A.tote_id";
                } else {
                    $orderColumnSql = $columnMap[$orderColumn];
                }

                $baseWhere = "B.tote_type <> '' 
                  AND B.tote_type <> 'PIC' 
                  AND B.tote_company = 1 
                  AND B.tote_code NOT LIKE 'JUNK%'";

                $whereClauses = [$baseWhere];
                $phpFilters = [];

                foreach ($filters as $f) {
                    $field = isset($f['field']) ? $f['field'] : '';
                    $type = strtolower(isset($f['type']) ? $f['type'] : '');
                    $value = isset($f['value']) ? $f['value'] : '';

                    if (in_array($field, ["toteQtySum", "toteItemSum", "zone", "zone_desc", "everyToteCount"])) {
                        $phpFilters[] = $f;
                        continue;
                    }

                    if (!isset($columnMap[$field])) continue;

                    $fieldDb = $columnMap[$field];
                    $valEsc = addslashes($value);

                    if ($type === "contains") $whereClauses[] = "$fieldDb LIKE '%$valEsc%'";
                    elseif ($type === "equals") $whereClauses[] = "$fieldDb = '$valEsc'";
                    elseif ($type === "startswith") $whereClauses[] = "$fieldDb LIKE '$valEsc%'";
                    elseif ($type === "endswith") $whereClauses[] = "$fieldDb LIKE '%$valEsc'";
                }

                $whereSql = implode(" AND ", $whereClauses);



                $query = "
SELECT
B.tote_code as totecode,
    B.tote_id,
    COALESCE(SUM(A.tote_qty), 0) AS toteQtySum,
    COALESCE(SUM(A.tote_item), 0) AS toteItemSum,
    COALESCE(C.everyToteCount, 0) AS everyToteCount,
    B.tote_type,
    B.tote_location,
    B.tote_lastused,
    Z.zone,
    Z.zone_desc,

    (
        SELECT MIN(ph.paud_date)
        FROM PARTHIST ph
        JOIN TOTEDTL td ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
        AND ph.paud_type IN ('RCV','PUT','MOV','RCS','RET')
        AND ph.paud_tloc = td.tote_id
    ) AS starting_date,

    (
        SELECT MAX(ph.paud_date)
        FROM PARTHIST ph
        JOIN TOTEDTL td ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
        AND ph.paud_type IN ('RCV','PUT','MOV','RCS','RET')
        AND ph.paud_tloc = td.tote_id
    ) AS ending_date,

    COALESCE((
        SELECT TIMESTAMPDIFF(
            SECOND,
            MIN(ph.paud_date),
            MAX(ph.paud_date)
        )
        FROM PARTHIST ph
        JOIN TOTEDTL td ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
        AND ph.paud_type IN ('RCV','PUT','MOV','RCS','RET')
        AND ph.paud_tloc = td.tote_id
    ),0) AS elapsed_seconds,

    CONCAT(
        FLOOR((
            SELECT TIMESTAMPDIFF(
                SECOND,
                MIN(ph.paud_date),
                MAX(ph.paud_date)
            )
            FROM PARTHIST ph
            JOIN TOTEDTL td ON td.tote_shadow = ph.paud_shadow
            WHERE td.tote_id = B.tote_id
            AND ph.paud_type IN ('RCV','PUT','MOV','RCS','RET')
            AND ph.paud_tloc = td.tote_id
        ) / 86400), 'd ',
        DATE_FORMAT(
            SEC_TO_TIME((
                SELECT TIMESTAMPDIFF(
                    SECOND,
                    MIN(ph.paud_date),
                    MAX(ph.paud_date)
                )
                FROM PARTHIST ph
                JOIN TOTEDTL td ON td.tote_shadow = ph.paud_shadow
                WHERE td.tote_id = B.tote_id
                AND ph.paud_type IN ('RCV','PUT','MOV','RCS','RET')
                AND ph.paud_tloc = td.tote_id
            ) % 86400),
        '%H:%i')
    ) AS elapsed_time,

    COALESCE(
        (
            SELECT SUM(ph.paud_qty)
            FROM PARTHIST ph
            JOIN TOTEDTL td ON td.tote_shadow = ph.paud_shadow
            WHERE td.tote_id = B.tote_id
            AND ph.paud_type IN ('RCV','PUT','MOV','RCS','RET')
            AND ph.paud_tloc = td.tote_id
        ),
        0
    ) AS paud_qty_sum,

    ROUND(
     (
        (
            SELECT COALESCE(SUM(A2.tote_qty), 0)
            FROM TOTEDTL A2
            WHERE A2.tote_id = B.tote_id
        ) / NULLIF($toPutAwaySumCount, 0) * 100
    ),
0
) AS paud_percent





FROM TOTEDTL A
JOIN TOTEHDR B 
    ON B.tote_id = A.tote_id
    AND B.tote_company = 1
    AND B.tote_code NOT LIKE 'JUNK%'

LEFT JOIN (
    SELECT tote_id, COUNT(*) AS everyToteCount
    FROM TOTEDTL
    GROUP BY tote_id
) C ON C.tote_id = B.tote_id

LEFT JOIN WHSEZONES Z 
    ON Z.zone = B.tote_location

WHERE $whereSql
AND B.tote_type IN ('RCV','PUT','MOV','RCS','RET')

GROUP BY
    B.tote_id,
    B.tote_type,
    B.tote_location,
    B.tote_lastused,
    Z.zone,
    Z.zone_desc,
    C.everyToteCount

ORDER BY B.tote_id DESC
";


                // RUN QUERY
                $result = $db->gData($query);
                foreach ($result as &$row) {
                    $row["ReceivingSumQty"] = $ReceivingSumQty;
                }

                // GLOBAL SEARCH
                if ($search !== "") {
                    $searchLower = strtolower($search);
                    $result = array_filter($result, function ($row) use ($searchLower, $validColumns) {
                        foreach ($validColumns as $col) {
                            if (stripos(setRData($row, $col, ''), $searchLower) !== false) return true;
                        }
                        return false;
                    });
                }

                // PHP FILTERS
                foreach ($phpFilters as $pf) {
                    $field = $pf['field'];
                    $type = strtolower($pf['type']);
                    $value = strtolower($pf['value']);

                    $result = array_filter($result, function ($row) use ($field, $type, $value) {
                        $cell = strtolower(setRData($row, $field, ''));

                        if ($type === "contains") return strpos($cell, $value) !== false;
                        if ($type === "equals") return $cell == $value;
                        if ($type === "startswith") return strpos($cell, $value) === 0;
                        if ($type === "endswith") return substr($cell, -strlen($value)) === $value;

                        return true;
                    });
                }

                // SORT
                if (in_array($orderColumn, ["toteQtySum", "toteItemSum", "zone", "zone_desc"])) {
                    usort($result, function ($a, $b) use ($orderColumn, $orderDir) {

                        $valA = setRData($a, $orderColumn, '');
                        $valB = setRData($b, $orderColumn, '');

                        if (is_numeric($valA) && is_numeric($valB)) {
                            $valA = floatval($valA);
                            $valB = floatval($valB);
                        } else {
                            $valA = strtolower($valA);
                            $valB = strtolower($valB);
                        }

                        if ($valA == $valB) return 0;

                        return ($orderDir == "DESC")
                            ? (($valA < $valB) ? 1 : -1)
                            : (($valA > $valB) ? 1 : -1);
                    });
                }

                $recordsFiltered = count($result);
                $result = array_slice($result, 0, $size);

                echo json_encode([
                    "recordsTotal" => $recordsFiltered,
                    "recordsFiltered" => $recordsFiltered,
                    "data" => array_values($result)
                ]);

                break;
            }


            // Start Picking Details 

        case "pickingDetails": {
                $company   = isset($reqdata['company']) ? intval($reqdata['company']) : 0;
                $startDate = isset($reqdata['start_date']) ? $reqdata['start_date'] : '';
                $endDate   = isset($reqdata['end_date']) ? $reqdata['end_date'] : '';
                $orderStatRaw = isset($reqdata['order_stat']) ? $reqdata['order_stat'] : null;
                $pickingUser = isset($reqdata['pickingUser']) ? $reqdata['pickingUser'] : false;
                $packingUser = isset($reqdata['packingUser']) ? $reqdata['packingUser'] : false;
                $orderStatSql = ''; // default: no restriction
                $orderStatSql1 = ''; // default: no restriction
                $dateFilterSql = '';
                $user_analytics_dash        = isset($reqdata['user_analytics_dash']) ? intval($reqdata['user_analytics_dash']) : 0;
                $user_id        = isset($reqdata['user_id']) ? intval($reqdata['user_id']) : 0;



                // if ($user_analytics_dash > 0) {
                //     $orderStatSql = " AND (o.order_stat BETWEEN 1 AND 7 OR o.order_stat = -2) ";
                // } else if ($orderStatRaw !== null && is_numeric($orderStatRaw)) {
                //     $orderStatInt = intval($orderStatRaw);

                //     switch ($orderStatInt) {

                //         // This is Packing Main If JS sends 2 → "order_stat between 3 and 3"
                //         case 2:
                //             // $orderStatSql = " AND (o.order_stat BETWEEN 3 AND 3) ";
                //             $orderStatSql = " AND o.order_stat IN (-2, 3) ";
                //             break;

                //         // This is Picking Main If JS sends 3 → "order_stat between 1 and 2 or order_stat = -2"
                //         case 3:
                //             $orderStatSql = " AND o.order_stat BETWEEN 1 AND 2 or order_stat = -2";
                //             break;

                //         // This is Other If JS sends any other value → simple filter
                //         default:
                //             $orderStatSql = " AND o.order_stat = {$orderStatInt} ";
                //             break;
                //     }
                // }
                if ($user_analytics_dash > 0) {

                    // Analytics Picking Table
                    if ($pickingUser) {
                        $orderStatSql = " AND o.order_stat IN (1,2,-2,4,5,6,7,8,9) ";
                    }

                    // Analytics Packing Table
                    else if ($packingUser) {
                        $orderStatSql = " AND o.order_stat = 3 ";
                    }
                } else if ($orderStatRaw !== null && is_numeric($orderStatRaw)) {

                    $orderStatInt = intval($orderStatRaw);

                    switch ($orderStatInt) {

                        // Main Packing Dashboard
                        case 2:
                            $orderStatSql = " AND o.order_stat = 3 ";
                            break;

                        // Main Picking Dashboard
                        case 3:
                            $orderStatSql = " AND (o.order_stat BETWEEN 1 AND 2 OR o.order_stat = -2) ";
                            break;

                        default:
                            $orderStatSql = " AND o.order_stat = {$orderStatInt} ";
                            break;
                    }
                }


                $page  = isset($reqdata['page']) ? max(1, intval($reqdata['page'])) : 1;
                $size  = isset($reqdata['size']) ? max(1, intval($reqdata['size'])) : 10;
                $orderColumn = isset($reqdata['orderColumn']) ? $reqdata['orderColumn'] : 'wms_date';
                $orderDir    = (isset($reqdata['orderDir']) && strtolower($reqdata['orderDir']) === 'desc') ? 'DESC' : 'ASC';

                $filters = isset($reqdata['filters']) && is_array($reqdata['filters']) ? $reqdata['filters'] : [];
                $search  = isset($reqdata['search']) ? trim($reqdata['search']) : '';

                if ($company === 0 || $startDate === '' || $endDate === '') {
                    header('Content-Type: application/json');
                    echo json_encode(["error" => "Missing or invalid parameters"]);
                    break;
                }

                $startDateEsc = addslashes($startDate);
                $endDateEsc   = addslashes($endDate);
                $offset       = ($page - 1) * $size;

                // --- status map for order_stat_text -> numeric order_stat ---
                $statusMap = [
                    -1 => "Awaiting Product",
                    0 => "Not Released",
                    1 => "Awaiting Pick",
                    -2 => "Zero Picked",
                    2 => "Being Picked",
                    3 => "Being Packed",
                    4 => "In Shipping",
                    5 => "Whse Done",
                    6 => "Sent to Host",
                    7 => "Complete",
                    9 => "Done/Delete",
                ];

                // Valid outer column names (aliases created by the inner query)
                $validColumns = [
                    "qty_picked"      => "qty_picked",
                    "zero_picked"     => "zero_picked",
                    "qtyPickedTotal"  => "qtyPickedTotal",
                    "pct_completion"  => "pct_completion",
                    "company"         => "company",
                    "order_num"       => "order_num",
                    "host_order_num"  => "host_order_num",
                    "order_type"      => "order_type",
                    "order_stat_text"      => "order_stat_text",
                    "priority"        => "priority",
                    "num_lines"       => "num_lines",
                    "date_required"   => "date_required",
                    "wms_date"        => "wms_date",
                    "pic_done"        => "pic_done",
                    "enter_date"      => "enter_date",
                    "wms_complete"    => "wms_complete",
                    "enter_by"        => "enter_by",
                    "ship_complete"   => "ship_complete",
                    "ship_via"        => "ship_via",
                    "cust_po_num"     => "cust_po_num",
                    "customer_id"     => "customer_id",
                    "name"            => "name", // alias from inner query for c.name
                    "mdse_type"       => "mdse_type",
                    "drop_ship_flag"  => "drop_ship_flag",
                    "zones"           => "zones",
                    "special_instr"   => "special_instr",
                    "shipping_instr"  => "shipping_instr",
                    "elapsed_minutes" => "elapsed_minutes",
                    "elapsed"         => "elapsed",
                    // special: allow order_stat_text for front-end field, we'll treat specially
                    // "order_stat_text" => "order_stat_text"
                ];

                if ($orderColumn === "elapsed") {
                    $orderColumn = "elapsed_minutes";
                }
                $orderColumnSql = isset($validColumns[$orderColumn]) ? 't.' . $validColumns[$orderColumn] : 't.wms_date';

                // --- inner query: group + aggregates (returns alias columns used by outer query) ---
                //o.company = {$company} AND - remove this from where clause 
                //o.wms_date BETWEEN '{$startDateEsc}' AND
                if ($user_analytics_dash == 1 && $user_id > 0) {
                    $orderStatSql1 = " AND ip.user_id = '{$user_id}' ";
                    $dateFilterSql = " AND o.wms_date BETWEEN '{$startDateEsc}' AND '{$endDateEsc}' ";
                }
                $innerQuery = "
                SELECT 
                    o.company, o.order_num, o.host_order_num, o.order_type, o.order_stat,
                    o.priority, o.num_lines, o.date_required, o.wms_date, o.pic_done,
                    o.enter_date, o.wms_complete, o.enter_by, o.ship_complete,
                    o.ship_via, o.cust_po_num, o.customer_id,
                    COALESCE(SUM(ip.qtytopick), 0) as qtytopick,
                    COALESCE(SUM(ip.qty_picked), 0) as qty_picked,
                    COALESCE(SUM(ip.zero_picked), 0) as zero_picked,
                    (CASE WHEN COALESCE(SUM(ip.qtytopick), 0) > 0 
                        THEN ROUND(COALESCE(SUM(ip.qty_picked), 0) / COALESCE(SUM(ip.qtytopick), 0) * 100, 2)
                        ELSE 0 END) AS pct_completion,
                    CONCAT(COALESCE(SUM(ip.qty_picked), 0), '/', COALESCE(SUM(ip.qtytopick), 0)) AS qtyPickedTotal,
                    c.name,
                    o.mdse_type, o.drop_ship_flag, o.zones, o.special_instr, o.shipping_instr,
                    COALESCE(SUM(ip.qtytopick + ip.qty_picked + ip.zero_picked), 0) AS total,
                    TIMESTAMPDIFF(MINUTE, o.wms_date, NOW()) AS elapsed_minutes
                FROM ORDERS o
                JOIN CUSTOMERS c ON o.customer_id = c.customer
                LEFT JOIN ITEMPULL ip ON ip.ord_num = o.order_num  
                WHERE o.company = {$company} 
                 
                {$orderStatSql1}
                {$dateFilterSql}
                 {$orderStatSql}
                GROUP BY 
                    o.company, o.order_num, o.host_order_num, o.order_type, o.order_stat,
                    o.priority, o.num_lines, o.date_required, o.wms_date, o.pic_done,
                    o.enter_date, o.wms_complete, o.enter_by, o.ship_complete,
                    o.ship_via, o.cust_po_num, o.customer_id,
                    c.name,
                    o.mdse_type, o.drop_ship_flag, o.zones, o.special_instr, o.shipping_instr
            ";

                // --- Outer WHERE (search + filters applied against inner query aliases) ---
                $outerWhereParts = [];

                // SEARCH: build OR group that checks both raw aliases and aggregates
                if ($search !== '') {
                    $sEsc = addslashes($search);
                    $searchOr = [];
                    $searchOr[] = "t.order_num LIKE '%{$sEsc}%'";
                    $searchOr[] = "t.elapsed LIKE '%{$sEsc}%'";

                    $searchOr[] = "t.host_order_num LIKE '%{$sEsc}%'";

                    $searchOr[] = "t.name LIKE '%{$sEsc}%'";
                    $searchOr[] = "t.cust_po_num LIKE '%{$sEsc}%'";
                    $searchOr[] = "t.qtyPickedTotal LIKE '%{$sEsc}%'";
                    $searchOr[] = "CAST(t.pct_completion AS CHAR) LIKE '%{$sEsc}%'";
                    // also check qty_picked / zero_picked numeric aliases as text matches
                    $searchOr[] = "CAST(t.qty_picked AS CHAR) LIKE '%{$sEsc}%'";
                    $searchOr[] = "CAST(t.zero_picked AS CHAR) LIKE '%{$sEsc}%'";

                    // If search text matches any status label (partial match), include those numeric codes
                    $matchedStatusCodes = [];
                    foreach ($statusMap as $code => $label) {
                        if (stripos($label, $search) !== false) {
                            $matchedStatusCodes[] = intval($code);
                        }
                    }
                    if (!empty($matchedStatusCodes)) {
                        $searchOr[] = "t.order_stat IN (" . implode(',', array_map('intval', $matchedStatusCodes)) . ")";
                    }

                    $outerWhereParts[] = "(" . implode(" OR ", $searchOr) . ")";
                }

                // FILTERS: translate filters into outer conditions; special-case order_stat_text
                foreach ($filters as $filter) {
                    $field = isset($filter['field']) ? $filter['field'] : '';
                    $type  = isset($filter['type']) ? strtolower($filter['type']) : '';
                    $value = isset($filter['value']) ? $filter['value'] : '';
                    if ($value === '') continue;

                    // Convert elapsed filter values like "400d" into minutes
                    if ($field === 'elapsed') {
                        $field = 'elapsed_minutes';
                        $value = parseElapsedToMinutes($value);
                    }

                    // Handle order_stat_text filters: map text to numeric codes
                    if ($field === 'order_stat_text') {
                        $val = strtolower(trim($value));
                        $matched = [];
                        foreach ($statusMap as $code => $label) {
                            $labelLower = strtolower($label);
                            switch ($type) {
                                case 'equals':
                                    if ($labelLower === $val) $matched[] = intval($code);
                                    break;
                                case 'contains':
                                    if (strpos($labelLower, $val) !== false) $matched[] = intval($code);
                                    break;
                                case 'startswith':
                                    if (strpos($labelLower, $val) === 0) $matched[] = intval($code);
                                    break;
                                case 'endswith':
                                    if (substr_compare($labelLower, $val, -strlen($val)) === 0) $matched[] = intval($code);
                                    break;
                            }
                        }
                        $matched = array_unique($matched);
                        if (empty($matched)) {
                            $outerWhereParts[] = "0 = 1";
                        } else {
                            $outerWhereParts[] = "t.order_stat IN (" . implode(',', $matched) . ")";
                        }
                        continue;
                    }

                    // Other normal filters
                    if (!isset($validColumns[$field])) continue;
                    $aliasCol = 't.' . $validColumns[$field];
                    $vEsc = addslashes($value);
                    switch ($type) {
                        case 'contains':
                            $outerWhereParts[] = "CAST({$aliasCol} AS CHAR) LIKE '%{$vEsc}%'";
                            break;
                        case 'equals':
                            $outerWhereParts[] = "CAST({$aliasCol} AS CHAR) = '{$vEsc}'";
                            break;
                        case 'startswith':
                            $outerWhereParts[] = "CAST({$aliasCol} AS CHAR) LIKE '{$vEsc}%'";
                            break;
                        case 'endswith':
                            $outerWhereParts[] = "CAST({$aliasCol} AS CHAR) LIKE '%{$vEsc}'";
                            break;
                        case 'gte':
                            $outerWhereParts[] = "{$aliasCol} >= '{$vEsc}'";
                            break;
                        case 'lte':
                            $outerWhereParts[] = "{$aliasCol} <= '{$vEsc}'";
                            break;
                    }
                }


                $outerWhereSql = count($outerWhereParts) ? 'WHERE ' . implode(' AND ', $outerWhereParts) : '';

                // Final queries
                // main result (paginated)
                $mainQuery = "
                SELECT *
                FROM ({$innerQuery}) t
                {$outerWhereSql}
                ORDER BY {$orderColumnSql} {$orderDir}
                LIMIT {$offset}, {$size}
            ";

                // filtered count
                $countSql = "SELECT COUNT(*) as cnt FROM ({$innerQuery}) t {$outerWhereSql}";

                $result = $db->gData($mainQuery);
                $countResult = $db->gData($countSql);
                $recordsFiltered = isset($countResult[1]['cnt']) ? intval($countResult[1]['cnt']) : 0;

                // total count without filters (for pagination info)
                //     $totalCountSql = "
                //     SELECT COUNT(DISTINCT o.order_num) as cnt
                //     FROM ORDERS o
                //     WHERE o.company = {$company}
                // ";
                $totalCountSql = "
    SELECT COUNT(*) as cnt
    FROM (
        SELECT 
            o.order_num
        FROM ORDERS o
        JOIN CUSTOMERS c ON o.customer_id = c.customer
        LEFT JOIN ITEMPULL ip ON ip.ord_num = o.order_num
        WHERE o.company = {$company}
        
        {$orderStatSql1}
        {$dateFilterSql}
        {$orderStatSql}

        GROUP BY o.order_num
    ) t
";
                $totalCountResult = $db->gData($totalCountSql);
                $recordsTotal = isset($totalCountResult[1]['cnt']) ? intval($totalCountResult[1]['cnt']) : 0;

                // helpers & post-processing
                require_once("{$wmsInclude}/date_functions.php");

                function setStat($in)
                {
                    switch ($in) {
                        case -1:
                            return "Awaiting Product";
                        case 0:
                            return "Not Released";
                        case 1:
                            return "Awaiting Pick";
                        case -2:
                            return "Zero Picked";
                        case 2:
                            return "Being Picked";
                        case 3:
                            return "Being Packed";
                        case 4:
                            return "In Shipping";
                        case 5:
                            return "Whse Done";
                        case 6:
                            return "Sent to Host";
                        case 7:
                            return "Complete";
                        case 9:
                            return "Done/Delete";
                        default:
                            return "Unknown";
                    }
                }

                if (!function_exists('mdiff')) {
                    function mdiff($datetime)
                    {
                        if (empty($datetime)) return '';
                        $then = new DateTime($datetime);
                        $now = new DateTime();
                        $diff = $now->diff($then);
                        if ($diff->d > 0) return $diff->d . 'd ' . $diff->h . 'h';
                        if ($diff->h > 0) return $diff->h . 'h ' . $diff->i . 'm';
                        if ($diff->i > 0) return $diff->i . 'm';
                        return $diff->s . 's';
                    }
                }

                foreach ($result as &$row) {
                    $qtytopick = intval($row['qtytopick']);
                    $qtyPicked = intval($row['qty_picked']);
                    $row['qtyPickedTotal'] = "{$qtyPicked}/{$qtytopick}";
                    $row['pct_completion'] = $qtytopick > 0 ? round(($qtyPicked / $qtytopick) * 100, 2) : 0;
                    $row['order_stat_text'] = setStat(intval($row['order_stat']));
                    $row['elapsed'] = mdiff($row['wms_date']);
                    $row['elapsed_minutes'] = intval($row['elapsed_minutes']);
                }

                header('Content-Type: application/json');
                echo json_encode([
                    $recordsTotal = isset($totalCountResult[1]['cnt']) ? intval($totalCountResult[1]['cnt']) : 0,
                    "recordsFiltered" => $recordsFiltered,
                    "data"            => array_values($result)
                ]);
                break;
            }



            // End Picking


            // Start PutAwayToteList

        case "PutAwayToteList": {

                $page = intval(setRData($reqdata, 'page', 1));
                $size = intval(setRData($reqdata, 'size', 10));
                $search = trim(setRData($reqdata, 'search', ''));
                $orderColumn = setRData($reqdata, 'orderColumn', 'Tote');
                $orderDir = (strtolower(setRData($reqdata, 'orderDir', 'asc')) === 'desc') ? 'DESC' : 'ASC';

                $filtersRaw = setRData($reqdata, 'filters', []);
                $filters = is_array($filtersRaw) ? $filtersRaw : [];

                $tote_id = trim(setRData($reqdata, 'tote_id', ''));
                if ($tote_id === '') {
                    echo json_encode(["error" => "tote_id is required"]);
                    break;
                }

                // VALID COLUMNS (Matches EXACT SQL)
                $validColumns = [
                    "Tote",
                    "Type",
                    "Ref",
                    "MainBin",
                    "PL",
                    "PartNumber",
                    "PartDesc",
                    "tote_shadow",
                    "Qty",
                    "partUOM"
                ];

                $columnMap = [
                    "Tote" => "tote_code",
                    "Type" => "tote_type",
                    "Ref" => "tote_ref",
                    "MainBin" => "primary_bin",
                    "PL" => "p_l",
                    "PartNumber" => "part_number",
                    "PartDesc" => "part_desc",
                    "tote_shadow" => "tote_shadow",
                    "Qty" => "tote_qty",
                    "partUOM" => "unit_of_measure"
                ];

                // Pagination
                $offset = ($page - 1) * $size;

                // Sorting
                $orderColumnSql = isset($columnMap[$orderColumn]) ? $columnMap[$orderColumn] : "tote_code";

                // WHERE conditions (based on your original SQL)
                $whereClauses = [
                    "tote_type IN ('RCV','PUT','MOV','RCS','RET')",
                    "TOTEDTL.tote_id = TOTEHDR.tote_id",
                    "shadow_number = tote_shadow",
                    "ms_shadow = tote_shadow",
                    "ms_company = 1",
                    "TOTEHDR.tote_id = '" . addslashes($tote_id) . "'"
                ];

                // COLUMN FILTERS
                foreach ($filters as $f) {
                    $field = $f['field'];
                    $type = strtolower($f['type']);
                    $value = $f['value'];

                    if (!isset($columnMap[$field]) || $value === '') continue;

                    $fieldDb = $columnMap[$field];
                    $valEsc = addslashes($value);

                    switch ($type) {
                        case "contains":
                            $whereClauses[] = "$fieldDb LIKE '%$valEsc%'";
                            break;
                        case "equals":
                            $whereClauses[] = "$fieldDb = '$valEsc'";
                            break;
                        case "startswith":
                            $whereClauses[] = "$fieldDb LIKE '$valEsc%'";
                            break;
                        case "endswith":
                            $whereClauses[] = "$fieldDb LIKE '%$valEsc'";
                            break;
                    }
                }

                // GLOBAL SEARCH
                if ($search !== '') {
                    $searchEsc = addslashes($search);
                    $searchConds = [];
                    foreach ($columnMap as $alias => $fieldDb) {
                        $searchConds[] = "$fieldDb LIKE '%$searchEsc%'";
                    }
                    $whereClauses[] = "(" . implode(" OR ", $searchConds) . ")";
                }

                $whereSql = "WHERE " . implode(" AND ", $whereClauses);

                // MAIN QUERY (Your SQL rewritten for dynamic inputs)
                $query = "
SELECT
    tote_code AS Tote,
    tote_type AS Type,
    tote_ref AS Ref,
    primary_bin AS MainBin,
    p_l AS PL,
    part_number AS PartNumber,
    part_desc AS PartDesc,
    tote_shadow,
    tote_qty AS Qty,
    unit_of_measure AS partUOM
FROM TOTEHDR, TOTEDTL, PARTS, WHSEQTY
{$whereSql}
ORDER BY {$orderColumnSql} {$orderDir}
LIMIT {$offset}, {$size}
";

                $result = $db->gData($query);

                // COUNT QUERY
                $countSql = "
SELECT COUNT(*) AS total
FROM TOTEHDR, TOTEDTL, PARTS, WHSEQTY
{$whereSql}
";

                $countResult = $db->gData($countSql);
                $recordsTotal = intval($countResult[1]['total']);

                echo json_encode([
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => array_values($result)
                ]);

                break;
            }


        case "employeeStatistics": {


                $employeedetailsListFlag = isset($reqdata['employeedetailsListFlag']) ? $reqdata['employeedetailsListFlag'] : '';
                $user_id  = isset($reqdata['user_id']) ? intval($reqdata['user_id']) : 0;

                $startDate = isset($reqdata['startDate']) ? trim($reqdata['startDate']) : '';
                $endDate   = isset($reqdata['endDate']) ? trim($reqdata['endDate']) : '';

                $page   = intval(setRData($reqdata, 'page', 1));
                $size   = intval(setRData($reqdata, 'size', 10));
                $search = trim(setRData($reqdata, 'search', ''));
                $companyID = intval(setRData($reqdata, 'companyID', 1));
                $activeOnly = !empty($reqdata['activeOnly']) ? true : false;

                $orderColumn = trim(setRData($reqdata, 'orderColumn', ''));
                $hasOrder = $orderColumn !== "";
                $orderDirInput = strtolower(setRData($reqdata, 'orderDir', ''));
                $offset = ($page - 1) * $size;


                $dateWhere = "";
                if ($activeOnly && !empty($startDate) && !empty($endDate)) {

                    $today = date("Y-m-d");
        if (strtotime($endDate) > strtotime($today)) {
            $endDate = $today;
                    }

                    $startEsc = addslashes($startDate) . " 00:00:00";
                    $endEsc   = addslashes($endDate)   . " 23:59:59";

                    $dateWhere = "B.last_acces BETWEEN '{$startEsc}' AND '{$endEsc}'";
                }

                $baseWhere = [];
                $baseWhere[] = "A.company_num = {$companyID}";

                if ($activeOnly && $dateWhere !== "") {
                    $baseWhere[] = $dateWhere;
                }


                $validColumns = [
                    "user_id",
                    "username",
                    "first_name",
                    "last_name",
                    "status_flag"
    ];

                $havingClauses = [];

                if (!empty($search)) {
                    $s = addslashes($search);

                    $baseWhere[] = "(A.username LIKE '%{$s}%' 
                     OR CONCAT(A.first_name,' ',A.last_name) LIKE '%{$s}%')";

                    $havingClauses[] = "last_acces LIKE '%{$s}%'";
                    $havingClauses[] = "paud_type LIKE '%{$s}%'";
                }


                $filtersRaw = setRData($reqdata, 'filters', []);
                $filters = is_array($filtersRaw) ? $filtersRaw : [];

                foreach ($filters as $filter) {

                    $f   = setRData($filter, 'field', '');
                    $val = setRData($filter, 'value', '');

                    if ($val === '') continue;

                    $valEsc = addslashes($val);

                    if ($f === 'fullname') {
                        $baseWhere[] = "CONCAT(A.first_name,' ',A.last_name) LIKE '%{$valEsc}%'";
                    } elseif ($f === 'paud_type') {
                        $havingClauses[] = "paud_type LIKE '%{$valEsc}%'";
                    } elseif ($f === 'last_acces') {
                        // IMPORTANT FIX: last_acces belongs to alias B
                        $baseWhere[] = "B.last_acces LIKE '%{$valEsc}%'";
                    } elseif (in_array($f, $validColumns, true)) {
                        $baseWhere[] = "A.{$f} LIKE '%{$valEsc}%'";
        }
    }

                $whereSql  = implode(" AND ", $baseWhere);
                $havingSql = !empty($havingClauses)
                    ? "HAVING " . implode(" AND ", $havingClauses)
                    : "";


                if (!$hasOrder || $orderColumn === "") {
                    $orderColumnSql = "B.last_acces";
                    $orderDir = "DESC";
                } else {
                    if ($orderColumn === "fullname") {
                        $orderColumnSql = "CONCAT(A.first_name,' ',A.last_name)";
                    } elseif ($orderColumn === "last_acces") {
                        $orderColumnSql = "B.last_acces";
                    } elseif ($orderColumn === "paud_type") {
                        $orderColumnSql = "P.paud_type";
                    } elseif (in_array($orderColumn, $validColumns)) {
                        $orderColumnSql = "A.{$orderColumn}";
                    } else {
                        $orderColumnSql = "B.last_acces";
                    }
                    $orderDir = $orderDirInput === "asc" ? "ASC" : "DESC";
                }

                $innerBase = "
        SELECT
            A.user_id,
            A.username,
            A.first_name,
            A.last_name,
            A.status_flag,
            B.last_acces,
            CONCAT(A.first_name, ' ', A.last_name) AS fullname,
            P.paud_date,
            P.paud_type,
             ug.group_desc 
        FROM WEB_USERS A
        LEFT JOIN (
            SELECT user_id, MAX(last_acces) AS last_acces
            FROM USERPID
            GROUP BY user_id
        ) B ON A.user_id = B.user_id
        LEFT JOIN (
            SELECT ph.paud_user, ph.paud_date, ph.paud_type
            FROM PARTHIST ph
            INNER JOIN (
                SELECT paud_user, MAX(paud_date) AS max_date
                FROM PARTHIST
                GROUP BY paud_user
            ) latest
              ON ph.paud_user = latest.paud_user
             AND ph.paud_date = latest.max_date
        ) P ON A.user_id = P.paud_user
          LEFT JOIN web_usergrp ug          -- ✅ JOIN ADDED
        ON A.user_id = ug.user_id
    ";

                $totalCountSQL = "
        SELECT COUNT(*) AS cnt
        FROM WEB_USERS A
        WHERE A.company_num = {$companyID}
    ";
                $totalCountResult = $db->gData($totalCountSQL);
                $recordsTotal = intval($totalCountResult[1]['cnt']);


                $filteredCountSQL = "
        SELECT COUNT(*) AS cnt
        FROM (
            {$innerBase}
            WHERE {$whereSql}
            GROUP BY A.user_id, A.username, A.first_name, A.last_name, fullname, A.status_flag
            {$havingSql}
        ) X
    ";
                $filteredCountResult = $db->gData($filteredCountSQL);
                $recordsFiltered = intval($filteredCountResult[1]['cnt']);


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
                $recordsActiveEmpTotal = intval($activeEmployeeResult[1]['cnt']);


                $paudSQL = "
        {$innerBase}
        WHERE {$whereSql}
        GROUP BY A.user_id, A.username, A.first_name, A.last_name, fullname, A.status_flag
        {$havingSql}
    ";
                $paudData = $db->gData($paudSQL);

                $paudTypeCount = array();

                if (is_array($paudData)) {
                    foreach ($paudData as $r) {

                        $pt = '';
                        if (isset($r['paud_type'])) {
                            $pt = trim($r['paud_type']);
                        }

                        if ($pt === '') {
                            $pt = 'NONE';
                        }

                        if (!isset($paudTypeCount[$pt])) {
                            $paudTypeCount[$pt] = 0;
                        }

                        $paudTypeCount[$pt]++;
                    }
                }



                $dataSQL = "
        {$innerBase}
        WHERE {$whereSql}
        GROUP BY A.user_id, A.username, A.first_name, A.last_name, fullname, A.status_flag
        {$havingSql}
        ORDER BY {$orderColumnSql} {$orderDir}
        LIMIT {$offset}, {$size}
    ";
                $data = $db->gData($dataSQL);


                $employeedetailsListFlagData = [];

                $empFlag = strtolower(trim($employeedetailsListFlag));
                $isTrueFlag = ($empFlag === "true" || $empFlag === "1" || $empFlag === "yes");

                if ($isTrueFlag && $user_id > 0) {
                    foreach ($data as $record) {
                        if (intval($record['user_id']) === $user_id) {
                            $employeedetailsListFlagData[] = $record;
            }
        }
    }


                header('Content-Type: application/json');
                echo json_encode([
                    "draw" => intval(setRData($reqdata, 'draw', 0)),
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsFiltered,
                    "data" => is_array($data) ? array_values($data) : [],
                    "recordsActiveEmpTotal" => $recordsActiveEmpTotal,
                    "employeedetailsListFlagData" => $employeedetailsListFlagData,
                    "paudTypeCount" => $paudTypeCount
                ]);

                break;
}









        case "employeeStatisticsList": {

                $user_id   = isset($reqdata['user_id']) ? intval($reqdata['user_id']) : 0;
                $companyID = intval(setRData($reqdata, 'companyID', 1));
                $startDate = trim(setRData($reqdata, 'startDate', ''));
                $endDate   = trim(setRData($reqdata, 'endDate', ''));

                // Fallback safety for dates
                if ($startDate === '' || $endDate === '') {
                    $startDate = date('Y-m-d 00:00:00');
                    $endDate   = date('Y-m-d 23:59:59');
                }
                $dataSQL = "
    SELECT
        wu.user_id,
        wu.username,
        ug.group_desc,              -- ✅ NEW FIELD
        ph.paud_type,

        MIN(ph.paud_date) AS start_paud_date,
        MAX(ph.paud_date) AS end_paud_date,

        CONCAT(
            FLOOR(TIMESTAMPDIFF(MINUTE, MIN(ph.paud_date), MAX(ph.paud_date)) / 1440), 'd ',
            LPAD(FLOOR((TIMESTAMPDIFF(MINUTE, MIN(ph.paud_date), MAX(ph.paud_date)) % 1440) / 60), 2, '0'),
            ':',
            LPAD(TIMESTAMPDIFF(MINUTE, MIN(ph.paud_date), MAX(ph.paud_date)) % 60, 2, '0')
        ) AS elapsed_time,

        SUM(ph.paud_qty) AS total_paud_qty,
        COUNT(DISTINCT ph.paud_shadow) AS total_parts_item

    FROM PARTHIST ph
    INNER JOIN WEB_USERS wu
        ON ph.paud_user = wu.user_id

    LEFT JOIN web_usergrp ug           -- ✅ JOIN ADDED
        ON wu.group_id = ug.group_id

    WHERE wu.user_id = {$user_id}
      AND ph.paud_company = {$companyID}
      AND ph.paud_date BETWEEN '{$startDate}' AND '{$endDate}'

    GROUP BY
        wu.user_id,
        wu.username,
        ug.group_desc,
        ph.paud_type

    ORDER BY
        wu.user_id,
        ph.paud_type
";


                $data = $db->gData($dataSQL);

                header('Content-Type: application/json');
                echo json_encode([
                    "data" => is_array($data) ? array_values($data) : []
                ]);

                break;
            }

















        case "BatchUserList": {
                header('Content-Type: application/json');

                $batch_num = isset($reqdata['batch_num']) ? $reqdata['batch_num'] : '';

                if ($batch_num == "") {
                    $response = [
                        "status" => "error",
                        "message" => "Missing batch_num parameter"
                    ];
                    echo json_encode($response);
                    exit;
                }

                // Step 1: Find all user_ids associated with the batch_num
                $sql = "SELECT user_id FROM RCPT_USER WHERE batch_num = '{$batch_num}'";
                $userIDs = $db->gData($sql);

                if (!is_array($userIDs) || count($userIDs) == 0) {
                    $response = [
                        "status" => "success",
                        "batch_num" => $batch_num,
                        "user_count" => 0,
                        "users" => []
                    ];
                    echo json_encode($response);
                    exit;
                }

                // Step 2: Build a comma-separated list of integer ids (PHP5-compatible)
                $userIdArray = array();
                foreach ($userIDs as $row) {
                    // ensure index exists and is integer-safe
                    if (isset($row['user_id']) && $row['user_id'] !== '') {
                        $userIdArray[] = intval($row['user_id']);
                    }
                }

                // If no valid IDs after filtering, return empty result
                if (count($userIdArray) == 0) {
                    $response = [
                        "status" => "success",
                        "batch_num" => $batch_num,
                        "user_count" => 0,
                        "users" => []
                    ];
                    echo json_encode($response);
                    exit;
                }

                $idString = implode(',', $userIdArray);

                // Step 3: Get user info from WEB_USERS for each user_id
                $sql2 = "
        SELECT user_id, username, first_name, last_name
        FROM WEB_USERS
        WHERE user_id IN ($idString)
    ";
                $userData = $db->gData($sql2);

                // Step 4: Prepare clean response array
                $users = array();
                if (is_array($userData) && count($userData) > 0) {
                    foreach ($userData as $u) {
                        $users[] = array(
                            "user_id" => isset($u['user_id']) ? $u['user_id'] : '',
                            "username" => isset($u['username']) ? $u['username'] : '',
                            "first_name" => isset($u['first_name']) ? $u['first_name'] : '',
                            "last_name" => isset($u['last_name']) ? $u['last_name'] : ''
                        );
                    }
                }

                // Step 5: Return JSON response
                $response = array(
                    "status" => "success",
                    "batch_num" => $batch_num,
                    "user_count" => count($users),
                    "users" => $users
                );

                echo json_encode($response);
                break;
            }



            //End  Employee Statistics
        default: {
                header('Content-Type: application/json');
                echo json_encode(array("error" => "Invalid action: " . $action));
                break;
            }
    }
} catch (Exception $ex) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(array("error" => $ex->getMessage()));
}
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
                $whereClause = "";
                // if (!empty($startDate) && !empty($endDate)) {
                //     if (strtotime($endDate) > strtotime($startDate)) {
                //         $whereClause = "WHERE DATE(create_date) BETWEEN '" . addslashes($startDate) . "' AND '" . addslashes($endDate) . "'";
                //     }
                // }
                if (!empty($startDate) && !empty($endDate)) {
                    $today = date("Y-m-d");

                    // if endDate > today → set endDate = today
                    if (strtotime($endDate) > strtotime($today)) {
                        $endDate = $today;
                    }

                    // apply filter only if more than 1 day
                    if (strtotime($endDate) > strtotime($startDate)) {
                        $whereClause = "WHERE DATE(create_date) BETWEEN '" . addslashes($startDate) . "' AND '" . addslashes($endDate) . "'";
                    }
                }

                $query = "
                SELECT 
                    SUM(`totalBin`) AS total_bin_sum,
                    SUM(`totalParts`) AS total_parts_sum,
                    SUM(`totalPartsQty`) AS total_parts_qty_sum
                FROM `INV_BATCH`
                $whereClause
            ";

                $InventoryCountresult = $db->gData($query);
                if ($InventoryCountresult && count($InventoryCountresult) > 0) {
                    // Remove the first element if it's the count (common in some DB classes)
                    if (isset($InventoryCountresult[0]) && is_numeric($InventoryCountresult[0])) {
                        unset($InventoryCountresult[0]);
                        $InventoryCountresult = array_values($InventoryCountresult);
                    }

                    $row = isset($InventoryCountresult[0]) ? $InventoryCountresult[0] : $InventoryCountresult[1];
                    $response = array(
                        "totalBin" => isset($row['total_bin_sum']) && $row['total_bin_sum'] !== null ? $row['total_bin_sum'] : "0",
                        "totalParts" => isset($row['total_parts_sum']) && $row['total_parts_sum'] !== null ? $row['total_parts_sum'] : "0",
                        "totalPartQty" => isset($row['total_parts_qty_sum']) && $row['total_parts_qty_sum'] !== null ? $row['total_parts_qty_sum'] : "0"
                    );
                } else {
                    $response = array(
                        "totalBin" => "0",
                        "totalParts" => "0",
                        "totalPartQty" => "0"
                    );
                }

                header('Content-Type: application/json');
                echo json_encode($response);
                break;
            }

        case "getTotalScannedPartsAndBins": {
                $dateFilter = "";
                // if (!empty($startDate) && !empty($endDate)) {
                //     if (strtotime($endDate) > strtotime($startDate)) {
                //         $dateFilter = "WHERE DATE(date_counted) BETWEEN '" . addslashes($startDate) . "' AND '" . addslashes($endDate) . "'";
                //     }
                // }
                if (!empty($startDate) && !empty($endDate)) {
                    $today = date("Y-m-d");

                    // if endDate > today → set endDate = today
                    if (strtotime($endDate) > strtotime($today)) {
                        $endDate = $today;
                    }

                    // apply filter only if more than 1 day
                    if (strtotime($endDate) > strtotime($startDate)) {
                        $dateFilter = "WHERE DATE(date_counted) BETWEEN '" . addslashes($startDate) . "' AND '" . addslashes($endDate) . "'";
                    }
                }

                $response = array(
                    "totalBinScanned" => 0,
                    "totalPartsScanned" => 0,
                    "totalPartsQtyScanned" => 0
                );

                // Get total parts quantity scanned
                $partsQtyQuery = "
                SELECT SUM(qty) AS totalPartsQtyScanned
                FROM (
                    SELECT MAX(qty) AS qty
                    FROM INV_SCAN
                    $dateFilter
                    GROUP BY shadow, count_num
                ) AS derived_parts
            ";

                $partsQtyResult = $db->gData($partsQtyQuery);
                if ($partsQtyResult && count($partsQtyResult) > 0) {
                    // Remove count element if exists
                    if (isset($partsQtyResult[0]) && is_numeric($partsQtyResult[0])) {
                        unset($partsQtyResult[0]);
                        $partsQtyResult = array_values($partsQtyResult);
                    }

                    $qtyRow = isset($partsQtyResult[0]) ? $partsQtyResult[0] : (isset($partsQtyResult[1]) ? $partsQtyResult[1] : null);
                    if ($qtyRow && isset($qtyRow['totalPartsQtyScanned']) && $qtyRow['totalPartsQtyScanned'] !== null) {
                        $response['totalPartsQtyScanned'] = floatval($qtyRow['totalPartsQtyScanned']);
                    }
                }

                // Get total parts scanned count
                $partsCountQuery = "
                SELECT COUNT(*) AS totalPartsScanned
                FROM (
                    SELECT shadow, count_num
                    FROM INV_SCAN
                    $dateFilter
                    GROUP BY shadow, count_num
                ) AS derived_count
            ";

                $partsCountResult = $db->gData($partsCountQuery);
                if ($partsCountResult && count($partsCountResult) > 0) {
                    // Remove count element if exists
                    if (isset($partsCountResult[0]) && is_numeric($partsCountResult[0])) {
                        unset($partsCountResult[0]);
                        $partsCountResult = array_values($partsCountResult);
                    }

                    $countRow = isset($partsCountResult[0]) ? $partsCountResult[0] : (isset($partsCountResult[1]) ? $partsCountResult[1] : null);
                    if ($countRow && isset($countRow['totalPartsScanned']) && $countRow['totalPartsScanned'] !== null) {
                        $response['totalPartsScanned'] = intval($countRow['totalPartsScanned']);
                    }
                }

                // Get total bins scanned
                $binQuery = "
                SELECT COUNT(*) AS totalBinScanned
                FROM (
                    SELECT shadow, whse_loc
                    FROM INV_SCAN
                    $dateFilter
                    GROUP BY shadow, whse_loc
                ) AS derived_bins
            ";

                $binResult = $db->gData($binQuery);
                if ($binResult && count($binResult) > 0) {
                    // Remove count element if exists
                    if (isset($binResult[0]) && is_numeric($binResult[0])) {
                        unset($binResult[0]);
                        $binResult = array_values($binResult);
                    }

                    $binRow = isset($binResult[0]) ? $binResult[0] : (isset($binResult[1]) ? $binResult[1] : null);
                    if ($binRow && isset($binRow['totalBinScanned']) && $binRow['totalBinScanned'] !== null) {
                        $response['totalBinScanned'] = intval($binRow['totalBinScanned']);
                    }
                }

                header('Content-Type: application/json');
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


        case "putAway_Dashboard": {
                $page = intval(setRData($reqdata, 'page', 1));
                $size = intval(setRData($reqdata, 'size', 10));
                $search = trim(setRData($reqdata, 'search', ''));
                $orderColumn = setRData($reqdata, 'orderColumn', 'tote_id');
                $orderDir = (strtolower(setRData($reqdata, 'orderDir', 'asc')) === 'desc') ? 'DESC' : 'ASC';
                // $filters = is_array(setRData($reqdata, 'filters', [])) ? $reqdata['filters'] : [];
                $filtersRaw = setRData($reqdata, 'filters', []);
                $filters = is_array($filtersRaw) ? $filtersRaw : [];

                // Columns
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
                    // Aggregated fields, handle sorting in PHP
                    "toteQtySum" => null,
                    "toteItemSum" => null
                ];

                $offset = ($page - 1) * $size;

                // Determine SQL order column (fallback to tote_id)
                if (!isset($columnMap[$orderColumn]) || $columnMap[$orderColumn] === null) {
                    $orderColumnSql = "A.tote_id";
                } else {
                    $orderColumnSql = $columnMap[$orderColumn];
                }

                // Base where clause
                $baseWhere = "B.tote_type <> '' AND B.tote_type <> 'PIC' AND B.tote_company = 1 AND B.tote_code NOT LIKE 'JUNK%'";
                $whereClauses = [$baseWhere];
                $phpFilters = [];

                // Build where clauses for SQL filters only (non-aggregate fields)
                if (!empty($filters)) {
                    foreach ($filters as $f) {
                        $field = isset($f['field']) ? $f['field'] : '';
                        $type = strtolower(isset($f['type']) ? $f['type'] : '');
                        $value = isset($f['value']) ? $f['value'] : '';

                        // Move filters on aggregate/joined fields to PHP filters
                        // Handle aggregate/subquery filters in PHP
                        if (in_array($field, ["toteQtySum", "toteItemSum", "zone", "zone_desc", "everyToteCount"])) {
                            $phpFilters[] = $f; // ✅ include everyToteCount
                            continue;
                        }


                        if (!isset($columnMap[$field]) || $columnMap[$field] === null) continue;

                        $fieldDb = $columnMap[$field];
                        $valEsc = addslashes($value);

                        switch ($type) {
                            case "contains":
                                $whereClauses[] = "{$fieldDb} LIKE '%{$valEsc}%'";
                                break;
                            case "equals":
                                $whereClauses[] = "{$fieldDb} = '{$valEsc}'";
                                break;
                            case "startswith":
                                $whereClauses[] = "{$fieldDb} LIKE '{$valEsc}%'";
                                break;
                            case "endswith":
                                $whereClauses[] = "{$fieldDb} LIKE '%{$valEsc}'";
                                break;
                        }
                    }
                }

                $whereSql = implode(" AND ", $whereClauses);

                // Count total filtered distinct tote_id
                $countSQL = "SELECT COUNT(DISTINCT A.tote_id) as cnt FROM TOTEDTL A LEFT JOIN TOTEHDR B ON B.tote_id = A.tote_id WHERE {$whereSql}";
                $countResult = $db->gData($countSQL);
                $recordsFiltered = isset($countResult[1]['cnt']) ? intval($countResult[1]['cnt']) : 0;


                //     $query = "
                //     SELECT 
                //         B.tote_id,
                //         COALESCE(SUM(A.tote_qty), 0) AS toteQtySum,
                //         COALESCE(SUM(A.tote_item), 0) AS toteItemSum,
                //         COALESCE(C.everyToteCount, 0) AS everyToteCount,
                //         B.tote_type,
                //         B.tote_location,
                //         B.tote_lastused,
                //         Z.zone,
                //         Z.zone_desc
                //     FROM TOTEDTL A
                //     JOIN TOTEHDR B 
                //         ON B.tote_id = A.tote_id
                //         AND B.tote_company = 1
                //         AND B.tote_code NOT LIKE 'JUNK%'
                //     LEFT JOIN (
                //         SELECT tote_id, COUNT(*) AS everyToteCount
                //         FROM TOTEDTL
                //         GROUP BY tote_id
                //     ) C ON C.tote_id = B.tote_id
                //     LEFT JOIN WHSEZONES Z 
                //         ON Z.zone = B.tote_location
                //     WHERE {$whereSql}
                //       AND B.tote_type IN ('RCV','PUT','MOV','RCS')
                //     GROUP BY 
                //         B.tote_id,
                //         B.tote_type,
                //         B.tote_location,
                //         B.tote_lastused,
                //         Z.zone,
                //         Z.zone_desc,
                //         C.everyToteCount
                //     ORDER BY B.tote_id DESC

                // ";
                $query = "
SELECT 
    B.tote_id,
    COALESCE(SUM(A.tote_qty), 0) AS toteQtySum,
    COALESCE(SUM(A.tote_item), 0) AS toteItemSum,
    COALESCE(C.everyToteCount, 0) AS everyToteCount,
    B.tote_type,
    B.tote_location,
    B.tote_lastused,
    Z.zone,
    Z.zone_desc,
    COALESCE((
        SELECT MIN(ph.paud_date)
        FROM PARTHIST ph
        JOIN TOTEDTL td 
            ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
          AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
          AND ph.paud_tloc = td.tote_id
    ), NULL) AS starting_date,
    COALESCE((
        SELECT MAX(ph.paud_date)
        FROM PARTHIST ph
        JOIN TOTEDTL td 
            ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
          AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
          AND ph.paud_tloc = td.tote_id
    ), NULL) AS ending_date,
    COALESCE((
        SELECT TIMESTAMPDIFF(
                   SECOND,
                   MIN(ph.paud_date),
                   MAX(ph.paud_date)
               )
        FROM PARTHIST ph
        JOIN TOTEDTL td 
            ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
          AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
          AND ph.paud_tloc = td.tote_id
    ), 0) AS elapsed_seconds,
    CONCAT(
        FLOOR((
            SELECT TIMESTAMPDIFF(
                       SECOND,
                       MIN(ph.paud_date),
                       MAX(ph.paud_date)
                   )
            FROM PARTHIST ph
            JOIN TOTEDTL td 
                ON td.tote_shadow = ph.paud_shadow
            WHERE td.tote_id = B.tote_id
              AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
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
                JOIN TOTEDTL td 
                    ON td.tote_shadow = ph.paud_shadow
                WHERE td.tote_id = B.tote_id
                  AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
                  AND ph.paud_tloc = td.tote_id
            ) % 86400),
            '%H:%i'
        )
    ) AS elapsed_time,
    COALESCE((
        SELECT SUM(ph.paud_qty)
        FROM PARTHIST ph
        JOIN TOTEDTL td 
            ON td.tote_shadow = ph.paud_shadow
        WHERE td.tote_id = B.tote_id
          AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
          AND ph.paud_tloc = td.tote_id
    ), 0) AS paud_qty_sum,
    COALESCE((
        ROUND((
            (
                SELECT COALESCE(SUM(A2.tote_qty), 0)
                FROM TOTEDTL A2
                WHERE A2.tote_id = B.tote_id
            )
            /
            NULLIF((
                SELECT SUM(ph.paud_qty)
                FROM PARTHIST ph
                JOIN TOTEDTL td 
                    ON td.tote_shadow = ph.paud_shadow
                WHERE td.tote_id = B.tote_id
                  AND ph.paud_type IN ('RCV','PUT','MOV','RCS')
                  AND ph.paud_tloc = td.tote_id
            ), 0)
        ) * 100, 2) + 0
    ), 0) AS paud_percent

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

WHERE {$whereSql}
  AND B.tote_type IN ('RCV','PUT','MOV','RCS')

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


                $result = $db->gData($query);

                // Global search filter - safely handle nulls with setRData helper
                if ($search !== '') {
                    $searchLower = strtolower($search);
                    $result = array_filter($result, function ($row) use ($searchLower, $validColumns) {
                        foreach ($validColumns as $col) {
                            $val = setRData($row, $col, '');
                            if (stripos($val, $searchLower) !== false) {
                                return true;
                            }
                        }
                        return false;
                    });
                }

                // PHP filtering for aggregate and zone fields (safe strtolower)
                foreach ($phpFilters as $pf) {
    $field = isset($pf['field']) ? $pf['field'] : '';
    $type = strtolower(isset($pf['type']) ? $pf['type'] : '');
    $value = strtolower(isset($pf['value']) ? $pf['value'] : '');

    $result = array_filter($result, function ($row) use ($field, $type, $value) {
        $cell = strtolower(setRData($row, $field, '')); // safely fetch value
        switch ($type) {
            case "contains":
                return strpos($cell, $value) !== false;
            case "equals":
                return $cell === $value;
            case "startswith":
                return strpos($cell, $value) === 0;
            case "endswith":
                return substr($cell, -strlen($value)) === $value;
            default:
                return true;
        }
    });
}


                // PHP sorting for aggregate and zone fields, safely handle nulls
                if (in_array($orderColumn, ["toteQtySum", "toteItemSum", "zone", "zone_desc"])) {
                    usort($result, function ($a, $b) use ($orderColumn, $orderDir) {
                        $valA = setRData($a, $orderColumn, '');
                        $valB = setRData($b, $orderColumn, '');
                        $isNumA = is_numeric($valA);
                        $isNumB = is_numeric($valB);

                        if ($isNumA && $isNumB) {
                            $valA = floatval($valA);
                            $valB = floatval($valB);
                        } else {
                            $valA = strtolower((string)$valA);
                            $valB = strtolower((string)$valB);
                        }

                        if ($valA === $valB) return 0;
                        if ($orderDir === "DESC") {
                            return ($valA < $valB) ? 1 : -1;
                        } else {
                            return ($valA > $valB) ? 1 : -1;
                        }
                    });
                }

                $recordsFiltered = count($result);

                // Pagination after filtering/sorting in PHP
                $result = array_slice($result, 0, $size);

                // Total count without filters
                $totalCountSQL = "SELECT COUNT(DISTINCT A.tote_id) as cnt FROM TOTEDTL A LEFT JOIN TOTEHDR B ON B.tote_id = A.tote_id WHERE B.tote_type <> '' AND B.tote_type <> 'PIC'  AND B.tote_type IN ('RCV','PUT','MOV','RCS')";
                $totalCountResult = $db->gData($totalCountSQL);
                $recordsTotal = isset($totalCountResult[1]['cnt']) ? intval($totalCountResult[1]['cnt']) : 0;

                header('Content-Type: application/json');
                echo json_encode([
                    "recordsTotal" => $recordsTotal,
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
                $orderStatSql = ''; // default: no restriction

                if ($orderStatRaw !== null && is_numeric($orderStatRaw)) {
                    $orderStatInt = intval($orderStatRaw);

                    // === Custom mapping rules ===
                    switch ($orderStatInt) {

                        // 🟢 If JS sends 2 → "order_stat between 3 and 3"
                        case 2:
                            $orderStatSql = " AND (o.order_stat BETWEEN 3 AND 3) ";
                            break;

                        // 🟢 If JS sends 3 → "order_stat between 1 and 2 or order_stat = -2"
                        case 3:
                            $orderStatSql = " AND (o.order_stat BETWEEN 1 AND 2 OR o.order_stat = -2) ";
                            break;

                        // 🟢 Default: fallback to simple filter if needed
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
                WHERE o.company = {$company} AND   '{$endDateEsc}'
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
                $totalCountSql = "
                SELECT COUNT(DISTINCT o.order_num) as cnt
                FROM ORDERS o
                WHERE o.company = {$company}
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
                    "recordsTotal"    => $recordsFiltered,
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
                $orderColumn = setRData($reqdata, 'orderColumn', 'tote_code');
                $orderDir = (strtolower(setRData($reqdata, 'orderDir', 'asc')) === 'desc') ? 'DESC' : 'ASC';
                $filtersRaw = setRData($reqdata, 'filters', []);
                $filters = is_array($filtersRaw) ? $filtersRaw : [];
                $comp = intval(setRData($reqdata, 'company', 1));

                $tote_id = trim(setRData($reqdata, 'tote_id', ''));
                if ($tote_id === '') {
                    header('Content-Type: application/json');
                    echo json_encode(["error" => "Parameter tote_id is required"]);
                    break;
                }

                $validColumns = [
                    "tote_code",
                    "tote_type",
                    "tote_ref",
                    "primary_bin",
                    "p_l",
                    "part_number",
                    "part_desc",
                    "tote_shadow",
                    "tote_qty",
                    "unit_of_measure"
                ];
                $columnMap = array_combine($validColumns, $validColumns);

                $offset = ($page - 1) * $size;
                $orderColumnSql = isset($columnMap[$orderColumn]) ? $columnMap[$orderColumn] : "tote_code";

                // Base conditions
                $whereClauses = [
                    "tote_type IN ('RCV','PUT','MOV','RCS')",
                    "TOTEDTL.tote_id = TOTEHDR.tote_id",
                    "shadow_number = tote_shadow",
                    "ms_shadow = tote_shadow",
                    "ms_company = {$comp}",
                    "TOTEHDR.tote_id = '" . addslashes($tote_id) . "'"
                ];

                // Apply column filters
                if (!empty($filters)) {
                    foreach ($filters as $f) {
                        $field = isset($f['field']) ? $f['field'] : '';
                        $type = strtolower(isset($f['type']) ? $f['type'] : '');
                        $value = isset($f['value']) ? $f['value'] : '';
                        if ($value === '' || !isset($columnMap[$field])) continue;

                        $fieldDb = $columnMap[$field];
                        $valEsc = addslashes($value);

                        switch ($type) {
                            case 'contains':
                                $whereClauses[] = "{$fieldDb} LIKE '%{$valEsc}%'";
                                break;
                            case 'equals':
                                $whereClauses[] = "{$fieldDb} = '{$valEsc}'";
                                break;
                            case 'startswith':
                                $whereClauses[] = "{$fieldDb} LIKE '{$valEsc}%'";
                                break;
                            case 'endswith':
                                $whereClauses[] = "{$fieldDb} LIKE '%{$valEsc}'";
                                break;
                            case 'gte':
                                $whereClauses[] = "{$fieldDb} >= '{$valEsc}'";
                                break;
                            case 'lte':
                                $whereClauses[] = "{$fieldDb} <= '{$valEsc}'";
                                break;
                        }
                    }
                }

                // ✅ Add global search across multiple columns
                if ($search !== '') {
                    $searchEsc = addslashes($search);
                    $searchConditions = [];
                    foreach ($validColumns as $col) {
                        $searchConditions[] = "{$col} LIKE '%{$searchEsc}%'";
                    }
                    $whereClauses[] = "(" . implode(" OR ", $searchConditions) . ")";
                }

                $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);
                $order_by = "ORDER BY {$orderColumnSql} {$orderDir}";
                $limitSql = "LIMIT {$offset}, {$size}";

                // ✅ Final query with search inside SQL
                $report = new stdClass();
                // Build SQL query into a single variable
                $report = "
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
        {$order_by}
        {$limitSql}
        ";

                // Execute query
                $result = $db->gData($report);


                // ✅ Count query (same WHERE, but no limit)
                // Build count query into a single variable
                $countSql = "
SELECT COUNT(*) AS total
FROM TOTEHDR, TOTEDTL, PARTS, WHSEQTY
{$whereSql}
";

                // Execute count query
                $countResult = $db->gData($countSql);
                $recordsTotal = isset($countResult[1]['total']) ? intval($countResult[1]['total']) : 0;

                header('Content-Type: application/json');
                echo json_encode([
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => array_values($result)
                ]);
                break;
            }

            // ✅ close case




            // ===============================
            // Start Employee Statistics
            // ===============================



        case "employeeStatistics": {


                $employeedetailsListFlag = isset($reqdata['employeedetailsListFlag']) ? $reqdata['employeedetailsListFlag'] : '';
                $user_id = isset($reqdata['user_id']) ? (int)$reqdata['user_id'] : 0;

                $startDate = isset($reqdata['startDate']) ? trim($reqdata['startDate']) : '';
                $endDate   = isset($reqdata['endDate']) ? trim($reqdata['endDate']) : '';

                $page   = intval(setRData($reqdata, 'page', 1));
                $size   = intval(setRData($reqdata, 'size', 10));
                $search = trim(setRData($reqdata, 'search', ''));

                $orderColumn = trim(setRData($reqdata, 'orderColumn', ''));
                $hasOrder = $orderColumn != "";
                $orderDirInput = strtolower(setRData($reqdata, 'orderDir', ''));

                $companyID = intval(setRData($reqdata, 'companyID', 1));

                $offset = ($page - 1) * $size;

                // ------------------------
                // Date Filter
                // ------------------------
                $dateFilter = '';
                if (!empty($startDate) && !empty($endDate)) {

                    $today = date("Y-m-d");
        if (strtotime($endDate) > strtotime($today)) {
            $endDate = $today;
                    }

                    $startEsc = addslashes($startDate) . " 00:00:00";
                    $endEsc   = addslashes($endDate) . " 23:59:59";

                    $dateFilter = "B.last_acces BETWEEN '{$startEsc}' AND '{$endEsc}'";
                }

                // ------------------------
                // Valid Base Columns
                // ------------------------
                $validColumns = [
                    "user_id",
                    "username",
                    "first_name",
                    "last_name",
                    "status_flag"
    ];

                // ------------------------
                // Build WHERE/HAVING
                // ------------------------
                $whereClauses = [];
                $havingClauses = [];

                // only company filter (your requirement)
                $whereClauses[] = "A.company_num = " . intval($companyID);

                // append date filter
                //         if (!empty($dateFilter)) {
                // $whereClauses[] = $dateFilter;
                //         }



                // global search
                if ($search !== '') {
                    $s = addslashes($search);

                    // normal columns
                    $whereClauses[] = "(A.username LIKE '%{$s}%' 
                           OR CONCAT(A.first_name,' ',A.last_name) LIKE '%{$s}%')";

                    // aggregated fields
                    $havingClauses[] = "last_acces LIKE '%{$s}%'";
                    $havingClauses[] = "paud_type LIKE '%{$s}%'";
                }

                // column filters
                $filtersRaw = setRData($reqdata, 'filters', array());

                $filters = is_array($filtersRaw) ? $filtersRaw : array();


                foreach ($filters as $filter) {
                    $f = setRData($filter, 'field', '');
                    $val = setRData($filter, 'value', '');

                    if ($val === '') continue;

                    $valEsc = addslashes($val);

                    if ($f === 'fullname') {
                        $whereClauses[] = "CONCAT(A.first_name,' ',A.last_name) LIKE '%{$valEsc}%'";
                    } elseif ($f === 'paud_type') {
                        $havingClauses[] = "paud_type LIKE '%{$valEsc}%'";
                    } elseif ($f === 'last_acces') {
                        $havingClauses[] = "last_acces LIKE '%{$valEsc}%'";
                    } elseif (in_array($f, $validColumns, true)) {
                        $whereClauses[] = "A.{$f} LIKE '%{$valEsc}%'";
        }
    }

                $whereSql = implode(' AND ', $whereClauses);
    $havingSql = !empty($havingClauses) ? "HAVING " . implode(' AND ', $havingClauses) : "";

                $whereSqlWithDate = $whereSql;

                if (!empty($dateFilter)) {
                    if (trim($whereSqlWithDate) === "") {
                        $whereSqlWithDate = $dateFilter;       // first condition → no AND
                    } else {
                        $whereSqlWithDate .= " AND " . $dateFilter; // additional conditions → add AND
                    }
                }
                // ------------------------
                // ORDER BY handling
                // ------------------------
                if (!$hasOrder || $orderColumn === '') {
                    $orderColumnSql = "B.last_acces";
                    $orderDir = "DESC";
                } else {
                    if ($orderColumn === "fullname") {
                        $orderColumnSql = "CONCAT(A.first_name,' ',A.last_name)";
                    } elseif ($orderColumn === "last_acces") {
                        $orderColumnSql = "B.last_acces";
                    } elseif ($orderColumn === "paud_type") {
                        $orderColumnSql = "P.paud_type";
                    } elseif (in_array($orderColumn, $validColumns, true)) {
                        $orderColumnSql = "A.{$orderColumn}";
                    } else {
                        $orderColumnSql = "B.last_acces";
                    }

                    $orderDir = ($orderDirInput === "asc") ? "ASC" : "DESC";
                }

                // ------------------------
                // Inner Base Query (used 3 times)
                // ------------------------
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
            P.paud_type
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
    ";

                // ------------------------
                // Total count without filters
                // ------------------------
                $totalCountSQL = "
        SELECT COUNT(*) AS cnt 
        FROM WEB_USERS A 
        WHERE A.company_num = " . intval($companyID);

                $totalCountResult = $db->gData($totalCountSQL);
                $recordsTotal = intval($totalCountResult[1]['cnt']);

                // ------------------------
                // Filtered count
                // ------------------------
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
                $recordsFiltered = isset($filteredCountResult[1]['cnt'])
                    ? intval($filteredCountResult[1]['cnt'])
                    : 0;


                // ------------------------
                // Active employees count
                // ------------------------
                $activeEmployeeSQL = "
    SELECT COUNT(*) AS cnt
    FROM (
        SELECT 
            wu.user_id,
            wu.company_num,
            MAX(up.last_acces) AS latest_access
        FROM WEB_USERS wu
        INNER JOIN USERPID up 
            ON wu.user_id = up.user_id
        WHERE wu.company_num = '" . addslashes($companyID) . "'
        GROUP BY wu.user_id, wu.company_num
    ) T
    WHERE T.latest_access BETWEEN '" . addslashes($startDate) . " 00:00:00'
                              AND '" . addslashes($endDate) . " 23:59:59'
";

                $activeEmployeeResult = $db->gData($activeEmployeeSQL);

                $recordsActiveEmpTotal = isset($activeEmployeeResult[1]['cnt'])
                    ? intval($activeEmployeeResult[1]['cnt'])
                    : 0;


                // ------------------------
                // For paudType count
                // ------------------------
                $getAllUserDataSQL = "
        {$innerBase}
       WHERE {$whereSqlWithDate}
        GROUP BY A.user_id, A.username, A.first_name, A.last_name, fullname, A.status_flag
        {$havingSql}
    ";

                $getAllUserData = $db->gData($getAllUserDataSQL);
                $paudTypeCount = [];
                if (is_array($getAllUserData)) {
                    foreach ($getAllUserData as $r) {

                        // paud_type safe read
                        $pt = isset($r['paud_type']) ? $r['paud_type'] : null;

                        if ($pt !== null && $pt !== '') {

                            // if key not exists, initialize with 0
                            if (!isset($paudTypeCount[$pt])) {
                                $paudTypeCount[$pt] = 0;
                            }

                            // increment
                            $paudTypeCount[$pt]++;
                        }
                    }
                }


                // ------------------------
                // Final Data Query (with LIMIT)
                // ------------------------
                $dataSQL = "
        {$innerBase}
        WHERE {$whereSql}
        GROUP BY A.user_id, A.username, A.first_name, A.last_name,  fullname, A.status_flag
        {$havingSql}
        ORDER BY {$orderColumnSql} {$orderDir}
        LIMIT {$offset}, {$size}
    ";

                $data = $db->gData($dataSQL);

                // employee details data (if requested)
                $employeedetailsListFlagData = [];

                $empFlag = strtolower(trim($employeedetailsListFlag));
                $isTrueFlag = ($empFlag === "true" || $empFlag === "1" || $empFlag === "yes");

                if ($isTrueFlag && $user_id > 0) {
                    foreach ($data as $record) {
                        if ((int)$record['user_id'] === $user_id) {
                            $employeedetailsListFlagData[] = $record;
            }
        }
    }

                // ------------------------
                // JSON Response
                // ------------------------
                header('Content-Type: application/json');
                echo json_encode(array(
                    "draw" => intval(setRData($reqdata, 'draw', 0)),
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsFiltered,
                    "data" => is_array($data) ? array_values($data) : array(),
                    "recordsActiveEmpTotal" => $recordsActiveEmpTotal,
                    "employeedetailsListFlagData" => is_array($employeedetailsListFlagData) ? array_values($employeedetailsListFlagData) : array(),
                    "paudTypeCount" => $paudTypeCount
                ));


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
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

function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}




$db     = new WMS_DB();
$action = setRData($reqdata, 'action');
$company = setRData($reqdata, 'companyID', 0);
try {
    // wr_log('/tmp/templog.log', $reqdata);

    switch ($action) {






        case "fetch_WEBUSERS": {
                $count_num = isset($reqdata['count_num']) ? (int)$reqdata['count_num'] : 0;
                // $company = isset($reqdata['company']) ? (int)$reqdata['company'] : 0;
                $priv_thru = isset($reqdata['priv']) ? (int)$reqdata['priv'] : 0;
                $group_id = isset($reqdata['group']) ? (int)$reqdata['group'] : 0;
                // Step 1: Fetch all users from WEB_USERS
                $query = "
    SELECT user_id, username, first_name, last_name
    FROM WEB_USERS
    WHERE priv_thru <= $priv_thru
      AND group_id <= $group_id
";
                $allUsers = $db->gData($query);

                // Step 2: Fetch all assigned user_ids from AssignUser_Count for the given count_num
                $assignedQuery = "
                SELECT user_id 
                FROM AssignUser_Count 
                WHERE count_num = '$count_num'
            ";
                $assignedUsers = $db->gData($assignedQuery);

                // Step 3: Create a simple array of assigned user_ids
                $assignedUserIds = [];
                foreach ($assignedUsers as $assigned) {
                    $assignedUserIds[] = $assigned['user_id'];
                }

                // Step 4: Loop over all users and add assigned = 1 or 0
                foreach ($allUsers as &$user) {
                    $user['assigned'] = in_array($user['user_id'], $assignedUserIds) ? 1 : 0;
                }
                unset($user); // Best practice after foreach by reference

                // Step 5: Output JSON
                echo json_encode($allUsers);
                // echo json_encode(["query" => $query]);


                break;
            }



        case "InsertAssignUser": {
                $results = [];

                if (!isset($reqdata['users']) || !is_array($reqdata['users'])) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid or missing users array'
                    ]);
                    break;
                }

                $company = (int)$reqdata['company'];
                $count_num = (int)$reqdata['count_num'];

                // Step 1: Get existing assigned user_ids for this count_num
                $existingQuery = "SELECT user_id FROM AssignUser_Count WHERE company = '$company' AND count_num = '$count_num'";
                $existingResult = $db->gData($existingQuery);
                $existingUserIds = array_map(function ($row) {
                    return $row['user_id'];
                }, $existingResult);

                $newUserIds = array_map(function ($user) {
                    return $user['user_id'];
                }, $reqdata['users']);

                // Step 2: Find users to delete (existing but not in new selected)
                $usersToDelete = array_diff($existingUserIds, $newUserIds);

                if (!empty($usersToDelete)) {
                    $deleteIds = implode(',', array_map('intval', $usersToDelete));
                    $deleteQuery = "DELETE FROM AssignUser_Count WHERE company = '$company' AND count_num = '$count_num' AND user_id IN ($deleteIds)";
                    $db->Update($deleteQuery);
                }

                // Step 3: Insert new users if not already assigned
                foreach ($reqdata['users'] as $user) {
                    try {
                        $user_id = setRData($user, 'user_id');
                        $username = setRData($user, 'username');

                        $get_user_data = "SELECT  first_name,last_name from WEB_USERS  WHERE user_id = '$user_id'";
                        $get_user_checkResult = $db->gData($get_user_data);

                        $first_name = $get_user_checkResult[1]['first_name'];
                        $last_name = $get_user_checkResult[1]['last_name'];

                        if (empty($user_id)) {
                            throw new Exception("Missing user_id");
                        }

                        // Check if already exists
                        $checkQuery = "SELECT COUNT(*) AS cnt FROM AssignUser_Count WHERE user_id = '$user_id' AND count_num = '$count_num'";
                        $checkResult = $db->gData($checkQuery);

                        if (!empty($checkResult[1]['cnt']) && $checkResult[1]['cnt'] > 0) {
                            $results[] = array(
                                'user_id' => $user_id,
                                'username' => $username,
                                'first_name' => $first_name,
                                'last_name' => $last_name,
                                'status' => 'already_exists'
                            );
                            continue; // Skip insertion
                        }

                        $insertQuery = "INSERT INTO `AssignUser_Count` (`user_id`, `username`, `company`, `count_num`,`first_name`,`last_name`) 
                                        VALUES ('$user_id', '$username', '$company', '$count_num','$first_name','$last_name')";
                        $rdata = $db->Update($insertQuery);

                        $results[] = array(
                            'user_id' => $user_id,
                            'username' => $username,
                            'status' => $rdata > 0 ? 'inserted' : 'failed'
                        );
                    } catch (Exception $e) {
                        $results[] = array(
                            'user_id' => isset($user['user_id']) ? $user['user_id'] : 'unknown',
                            'error' => $e->getMessage()
                        );
                    }
                }

                echo json_encode(array(
                    'success' => true,
                    'processed' => count($results),
                    'results' => $results
                ));
                break;
            }








        case "fileUpload": {
                $uploadFieData = setRData($reqdata, 'data', array());

                // Check if it's a non-empty array before proceeding
                if (!empty($uploadFieData) && is_array($uploadFieData)) {
                    $inserted_records = 0;

                    foreach ($uploadFieData as $value) {
                        $countnum           = setRData($value, 'count_num', "");
                        $company            = setRData($value, 'company', "0");
                        $create_by          = setRData($value, 'create_by', "0");
                        $create_date        = setRData($value, 'create_date', "");
                        $due_date           = setRData($value, 'due_date', "");
                        $count_status       = setRData($value, 'count_status', "0");
                        $count_type         = setRData($value, 'count_type', "0");
                        $max_count          = setRData($value, 'max_count', "0");
                        $by_bin_or_part     = setRData($value, 'by_bin_or_part', "0");
                        $count_name         = setRData($value, 'count_name', "");
                        $byBinFrom          = setRData($value, 'byBinFrom', "");
                        $byBinTo            = setRData($value, 'byBinTo', "");
                        $byBinZone          = setRData($value, 'byBinZone', "");
                        $aisle              = setRData($value, 'aisle', "");
                        $section            = setRData($value, 'section', "");
                        $byPartFrom         = setRData($value, 'byPartFrom', "");
                        $byPartTo           = setRData($value, 'byPartTo', "");
                        $byPartProductClass = setRData($value, 'byPartProductClass', "");
                        $byPartPartCategory    = setRData($reqdata, 'byPartPartCategory', "");

                        $start_date = strtotime($create_date);
                        $end_date   = strtotime($due_date);

                        if ($start_date && $end_date && ($max_count > 0)) {
                            if ($start_date === $end_date) {
                                $per_count = (int) $max_count;
                            } else {
                                switch ($count_type) {
                                    case 1:
                                        $per_count  = (int) $max_count;
                                        $days_range = 1;
                                        break;

                                    case 2:
                                        $query = "SELECT DATEDIFF('$due_date', '$create_date') + 1 AS total_days";
                                        break;

                                    case 3:
                                        $query = "SELECT CEIL(DATEDIFF('$due_date', '$create_date') / 7) AS total_weeks";
                                        break;

                                    case 4:
                                        $query = "SELECT TIMESTAMPDIFF(MONTH, '$create_date', '$due_date') + 1 AS total_months";
                                        break;

                                    case 5:
                                        $query = "SELECT TIMESTAMPDIFF(YEAR, '$create_date', '$due_date') + 1 AS total_years";
                                        break;

                                    case 6:
                                    default:
                                        $query = "SELECT DATEDIFF('$due_date', '$create_date') + 1 AS total_days";
                                        break;
                                }

                                if (!isset($days_range)) {
                                    $db->query($query);
                                    if ($db->next_record()) {
                                        switch ($count_type) {
                                            case 2:
                                                $days_range = (int) ($db->f('total_days') ? $db->f('total_days') : 0);
                                                break;
                                            case 3:
                                                $days_range = (int) ($db->f('total_weeks') ? $db->f('total_weeks') : 0);
                                                break;
                                            case 4:
                                                $days_range = (int) ($db->f('total_months') ? $db->f('total_months') : 0);
                                                break;
                                            case 5:
                                                $days_range = (int) ($db->f('total_years') ? $db->f('total_years') : 0);
                                                break;
                                            default:
                                                $days_range = (int) ($db->f('total_days') ? $db->f('total_days') : 0);
                                                break;
                                        }
                                    }
                                }

                                if (isset($days_range) && $days_range > 0) {
                                    if ($max_count > 0) {
                                        switch ($count_type) {
                                            case 2:
                                            case 3:
                                            case 4:
                                            case 5:
                                                $per_count = intval($max_count / (float) $days_range);
                                                break;
                                            default:
                                                echo json_encode(array("success" => false, "message" => "Invalid count type."));
                                                continue;
                                        }
                                    } else {
                                        echo json_encode(array("success" => false, "message" => "Max count must be greater than zero."));
                                        continue;
                                    }
                                } else {
                                    echo json_encode(array("success" => false, "message" => "Invalid date range."));
                                    continue;
                                }
                            }
                        } else {
                            echo json_encode(array("success" => false, "message" => "Invalid input data."));
                            continue;
                        }

                        $conn = $db->connect();
                        $conn = $db->Link_ID;
                        $sql  = "INSERT INTO INV_BATCH(company, create_by, create_date, due_date, count_status, count_type, max_count, by_bin_or_part, count_name, per_count, byBinFrom,byBinTo,byBinZone,aisle,section,byPartFrom,byPartTo,byPartProductClass,byPartPartCategory) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?, ?, ?, ?, ?, ?, ?,?,?)";

                        $stmt = $conn->prepare($sql);

                        $stmt->execute(array($company, $create_by, $create_date, $due_date, $count_status, $count_type, $max_count, $by_bin_or_part, $count_name, $per_count, $byBinFrom, $byBinTo, $byBinZone, $aisle, $section, $byPartFrom, $byPartTo, $byPartProductClass, $byPartPartCategory));

                        $count_num = $conn->lastInsertId();

                        if ($count_num > 0) {
                            $inserted_records += insert_schedules(
                                $db,
                                $company,
                                $count_num,
                                $create_by,
                                $create_date,
                                $due_date,
                                $count_status,
                                $count_type,
                                $max_count,
                                $by_bin_or_part,
                                $byBinFrom,
                                $byBinZone,
                                $byPartProductClass,
                                $byPartPartCategory,
                                $count_name,
                                $label,
                                $per_count
                            );
                        }
                    }

                    echo json_encode(array("success" => true, "records_created" => $inserted_records));
                } else {
                    echo json_encode(array("success" => false, "message" => "No data to process."));
                }
                break;
            }


        case "getAllCountTypeDescription": {

                $query = "SELECT countid, Description FROM CountTypeDescription";

                $rdata = $db->gData($query);

                echo json_encode($rdata);
                break;
            }



        case "getAllInvBatch": {

                $startDate  = $reqdata['startDate'];
                $endDate    = $reqdata['endDate'];
                $searchtext = $reqdata['searchtext'];
                $isInVSchedulaterCount = isset($reqdata['isInVSchedulaterCount']) ? $reqdata['isInVSchedulaterCount'] : false;
                $tableName = $isInVSchedulaterCount ? 'INV_BATCH' : 'INV_BATCH';
                $isOneTimeView = isset($reqdata['isOneTimeView']) ? $reqdata['isOneTimeView'] : false;
                $isOneTimeViewCountType = isset($reqdata['isOneTimeViewCountType']) ? (bool)$reqdata['isOneTimeViewCountType'] : false;



                $query = "
                SELECT
                    u.username AS create_by,
                    CASE 
                        WHEN ib.per_count != ib.scanned_count AND DATE(ib.due_date) > DATE(NOW()) THEN 0
                        ELSE 1 
                    END AS due_date_passed,
                    ib.count_num AS id,
                    ib.count_num AS scan_count_num,
                    ib.company,
                    ib.create_date,
                    ib.due_date,
                    DATE_FORMAT(ib.create_date, '%m/%d/%Y') AS create_date_disp,
                    DATE_FORMAT(ib.due_date, '%m/%d/%Y') AS due_date_disp,
                    ib.count_status,
                    ib.count_type,
                    ib.max_count,
                    ib.by_bin_or_part,
                    ib.count_name,
                    ib.aisle,
                    ib.section,
                    ib.byBinZone,
                    ib.byBinTo,
                    ib.byBinFrom,
                    ib.total_remaining_count,
                    ib.per_count,
                    ib.byPartPLFrom,
                    ib.byPartPLTo,
                    ib.byPartSubLineFrom,
                    ib.byPartSubLineTo,
                    ib.byPartProductClassFrom,
                    ib.byPartProductClassTo,
                    ib.byPartPartCategoryFrom,
                    ib.byPartPartCategoryTo,
                    (SELECT SUM(qty) FROM INV_SCAN ii WHERE ib.count_num = ii.count_num) AS PartsCount,
                    CONCAT(u.first_name, ' ', u.last_name) AS create_by_name,
                    cs.Description AS count_status_description,
                    oc.Description AS count_type_description
                FROM $tableName ib
                JOIN Occurance oc ON ib.count_type = oc.CountID                
                 JOIN INV_SCAD invscad ON ib.count_num = invscad.count_num /* 1. Join INV_SCAD first */
                JOIN CountStatus cs ON invscad.count_status = cs.StatusID /* 2. Now use invscad.count_status */
            
                LEFT JOIN WEB_USERS u ON u.user_id = ib.create_by
                
                WHERE 1=1 ";

                // ✅ Dynamically add WHERE clause based on the table name
                if ($tableName === 'INV_Scheduler') {
                    $query .= " AND ib.company='$company' ";
                    $query .= " AND ib.is_excel_upload = 0 ";
                    $query .= " AND ib.is_deleted = 0 ";
                    // $query .= " AND ib.pending_open_batches > 0 ";


                    // ✅ Only apply date filter if isOneTimeView is true
                    if ($isOneTimeView) {
                        $query .= " AND CURDATE() BETWEEN DATE(ib.create_date) AND DATE(ib.due_date) ";
                    }
                    if ($isOneTimeViewCountType) {
                        $query .= " AND ib.count_type > 1";
                    }
                } else if ($tableName === 'INV_BATCH') {
                    // $query .= " AND ib.is_cron_available=0 ";
                    // $query .= " AND ib.is_deleted = 0 ";
                    $query .= " AND ib.company='$company' ";
                    // $query .= " AND ib.is_excel_upload = 0 ";
                    $query .= " AND ib.is_deleted = 0 ";

                    if ($isOneTimeView) {
                        $query .= " AND CURDATE() BETWEEN DATE(ib.create_date) AND DATE(ib.due_date) ";
                    }
                    if ($isOneTimeViewCountType) {
                        $query .= " AND ib.count_type = 1 ";
                    } else {
                        $query .= " AND ib.count_type > 1 ";
                    }
                }

                if ($startDate && $endDate) {
                    $query .= " AND ib.create_date BETWEEN CAST('$startDate' AS DATE) AND CAST('$endDate' AS DATE) ";
                }

                $query .= " AND (
                    ib.count_num LIKE '%$searchtext%' OR
                    ib.count_name LIKE '%$searchtext%' OR
                    ib.company LIKE '%$searchtext%' OR
                    cs.Description LIKE '%$searchtext%' OR
                    oc.Description LIKE '%$searchtext%'
                )";
                $query .= " ORDER BY ib.count_num DESC";

                $data   = $db->gData($query);
                $result = [];
                if (is_array($data) && !empty($data)) {
                    foreach ($data as $row) {
                        array_push($result, $row);
                    }
                }
                echo json_encode($result);

                break;
            }





        case "getAllInvSchedulaterCount": {

                $startDate  = $reqdata['startDate'];
                $endDate    = $reqdata['endDate'];
                $searchtext = $reqdata['searchtext'];

                $query = "SELECT
                u.username AS create_by,
                case when ib.per_count != ib.scanned_count
                and date(ib.due_date) > date(now()) then 0
                else 1 end as due_date_passed,
                ib.count_num AS id,
                ib.count_num AS scan_count_num,
                ib.company,
                ib.create_date,
                ib.due_date,
                DATE_FORMAT(ib.create_date, '%m/%d/%Y') as create_date_disp,
                DATE_FORMAT(ib.due_date, '%m/%d/%Y') as due_date_disp,
                ib.count_status,
                ib.count_type,
                ib.max_count,
                ib.by_bin_or_part,
                ib.count_name,
                ib.total_remaining_count,
                ib.per_count,
                (SELECT SUM(qty) FROM INV_SCAN ii where ib.count_num=ii.count_num) as PartsCount,
                CONCAT(u.first_name, ' ', u.last_name) AS create_by_name,
                cs.Description AS count_status_description,
                oc.Description AS count_type_description
                FROM INV_Scheduler ib
                JOIN Occurance oc ON ib.count_type = oc.CountID
                JOIN CountStatus cs ON ib.count_status = cs.StatusID
                LEFT JOIN WEB_USERS u ON u.user_id = ib.create_by
                 WHERE ib.company='$company' ";
                //  WHERE ib.company='$company' AND ib.is_cron_available=0";

                if ($startDate and $endDate) {
                    $query .= " AND ib.create_date between
            CAST( '$startDate'  AS DATE) and CAST( '$endDate'  AS DATE) ";
                }

                $query .= " AND (
            ib.count_num like '%$searchtext%' or
            ib.count_name like '%$searchtext%' or
            ib.company like '%$searchtext%' or
            cs.Description like '%$searchtext%' or
            oc.Description like '%$searchtext%'
                            )
            Order By ib.count_num desc";

                $data   = $db->gData($query);
                $result = [];
                if (is_array($data) && !empty($data)) {
                    foreach ($data as $row) {
                        array_push($result, $row);
                    }
                }
                echo json_encode($result);

                break;
            }



        case "updateStatusOfCount": {

                $scan_count_num = $reqdata["scan_count_num"];
                $count_status   = $reqdata["count_status"];

                if (! ($scan_count_num and $count_status)) {
                    return;
                }

                $query_batch = "UPDATE `INV_BATCH` SET count_status=" . $count_status . " WHERE count_num=" . $scan_count_num;
                $rdata_batch = $db->Update($query_batch);

                $query_scad = "UPDATE `INV_SCAD` SET count_status=" . $count_status . " WHERE count_num=" . $scan_count_num;
                $rdata_scad = $db->Update($query_scad);

                echo json_encode([
                    'batch_update' => $rdata_batch,
                    'scad_update'  => $rdata_scad,
                ]);
                break;
            }


        case "RecountInsertData": {
                $selected_rows = isset($reqdata['selected_rows']) ? $reqdata['selected_rows'] : null;
                $UserID = isset($reqdata['UserID']) ? $reqdata['UserID'] : null;
                if (!$selected_rows || !is_array($selected_rows)) {
                    echo json_encode(array("success" => false, "message" => "No rows to insert"));
                    break;
                }

                // tracking arrays
                $insert_inv_scan_available     = array();
                $insert_inv_scan_not_available = array();
                $insert_inv_user_available     = array();
                $insert_inv_user_not_available = array();


                // caches
                $scan_check_cache = array();
                $user_check_cache = array();

                // ---------- PHASE 1: existence checks ----------
                foreach ($selected_rows as $row) {
                    $PL            = setRData($row, 'PL', "");
                    $inv_batch_id  = setRData($row, 'inv_batch_id', 0);
                    $PartNumber    = setRData($row, 'PartNumber', "");
                    $UOM           = setRData($row, 'UOM', "");
                    $Avail         = setRData($row, 'Avail', 0);
                    $OnPick        = setRData($row, 'OnPick', 0);
                    $Bin           = setRData($row, 'Bin', "");
                    $BinType       = setRData($row, 'BinType', "");
                    $BinQty        = setRData($row, 'BinQty', 0);
                    $BinOnPick     = setRData($row, 'BinOnPick', 0);
                    $variance      = setRData($row, 'variance', 0);
                    $shadow_number = setRData($row, 'shadow_number', 0);
                    $OldQty        = setRData($row, 'OldQty', 0);
                    $HostQty       = setRData($row, 'Host Qty', 0);
                    $recount_flag  = setRData($row, 'recount_flag', 0);
                    $is_approved   = setRData($row, 'is_approved', 0);

                    $userId = (int)$UserID;

                    // check INV_SCAN
                    $scanKey = $inv_batch_id . '|' . $Bin . '|' . $shadow_number;
                    if (!isset($scan_check_cache[$scanKey])) {
                        $checkScan = "SELECT shadow FROM INV_SCAN 
                                      WHERE whse_loc='" . addslashes($Bin) . "' 
                                        AND shadow='" . addslashes($shadow_number) . "' 
                                        AND count_num='" . addslashes($inv_batch_id) . "'";
                        $checkScanResult = $db->gData($checkScan);
                        $scan_check_cache[$scanKey] = ($checkScanResult && count($checkScanResult) > 0);
                    }
                    if ($scan_check_cache[$scanKey]) {
                        $insert_inv_scan_available[] = $row;
                    } else {
                        $insert_inv_scan_not_available[] = $row;
                    }

                    // check INV_USERS
                    $userKey = $inv_batch_id . '|' . $userId . '|' . $Bin . '|' . $PartNumber . '|' . $PL;
                    if (!isset($user_check_cache[$userKey])) {
                        $checkUser = "SELECT userId FROM INV_USERS 
                                      WHERE count_num='" . addslashes($inv_batch_id) . "' 
                                        AND userId='" . addslashes($userId) . "' 
                                        AND last_bin='" . addslashes($Bin) . "' 
                                        AND last_part='" . addslashes($PartNumber) . "' 
                                        AND last_part_pl='" . addslashes($PL) . "'";
                        $checkUserResult = $db->gData($checkUser);
                        $user_check_cache[$userKey] = ($checkUserResult && count($checkUserResult) > 0);
                    }
                    if ($user_check_cache[$userKey]) {
                        $insert_inv_user_available[] = $row;
                    } else {
                        $insert_inv_user_not_available[] = $row;
                    }
                }

                // ---------- PHASE 2: insert into INV_SCAN ----------
                $scan_inserted = 0;
                $scan_failed = array();
                $scan_inserted_keys = array();

                foreach ($insert_inv_scan_not_available as $row) {
                    $PL            = setRData($row, 'PL', "");
                    $inv_batch_id  = setRData($row, 'inv_batch_id', 0);
                    $PartNumber    = setRData($row, 'PartNumber', "");
                    $UOM           = setRData($row, 'UOM', "");
                    $Avail         = setRData($row, 'Avail', 0);
                    $OnPick        = setRData($row, 'OnPick', 0);
                    $Bin           = setRData($row, 'Bin', "");
                    $BinType       = setRData($row, 'BinType', "");
                    // $BinQty        = setRData($row, 'BinQty', 0);
                    $BinQty = 0;
                    $PartsCount     = setRData($row, 'PartsCount', 0);
                    $BinOnPick     = setRData($row, 'BinOnPick', 0);
                    $variance      = setRData($row, 'variance', 0);
                    $shadow_number = setRData($row, 'shadow_number', 0);
                    $OldQty        = setRData($row, 'OldQty', 0);
                    $HostQty       = setRData($row, 'Host Qty', 0);
                    $recount_flag  = setRData($row, 'recount_flag', 0);
                    $is_approved   = setRData($row, 'is_approved', 0);
                    $count_status  = setRData($row, 'count_status', 0);
                    $mark_as_counted = 1;
                    $userId = isset($_SESSION['userId']) ? $_SESSION['userId'] : 1;

                    $scanKey = $inv_batch_id . '|' . $Bin . '|' . $shadow_number;
                    if (isset($scan_inserted_keys[$scanKey])) {
                        continue;
                    }

                    // count_num length
                    $sql = "SELECT COUNT(*) AS count_num FROM INV_SCAN WHERE count_num = '" . addslashes($inv_batch_id) . "'";
                    $count_num_result = $db->gData($sql);
                    $count_num_total_len = 10;
                    if ($count_num_result && is_array($count_num_result)) {
                        $firstRow = reset($count_num_result);
                        $count_num_total_len = isset($firstRow['count_num']) ? $firstRow['count_num'] : 10;
                    }
                    $count_num_total_len++;

                    // get scad_id
                    $sql2 = "SELECT id FROM INV_SCAD WHERE count_num = '" . addslashes($inv_batch_id) . "'";
                    $result = $db->gData($sql2);
                    $scad_id = 0;
                    if ($result && is_array($result)) {
                        $firstRow = reset($result);
                        $scad_id  = isset($firstRow['id']) ? $firstRow['id'] : 0;
                    }

                    $sqlScan = "INSERT INTO INV_SCAN 
                        (`count_num`, `count_line`, `userId`, `whse_loc`, `bin_type`, `shadow`, 
                         `qty`, `uom`, `bin_avail`, `bin_alloc`, `qty_avail`, `qty_alloc`, 
                         `line_status`, `reason`, `actual_count`, `cnt_source`, `first_count`, 
                         `inv_scad_id`, `old_qty`, `host_qty`, `recount_flag`, `assign_to`, 
                         `is_approved`, `count_status`, `date_counted`,`mark_as_counted`) 
                    VALUES (
                        '" . addslashes($inv_batch_id) . "',
                        '" . addslashes($count_num_total_len) . "',
                        '" . addslashes($userId) . "',
                        '" . addslashes($Bin) . "',
                        '" . addslashes($BinType) . "',
                        '" . addslashes($shadow_number) . "',
                        '" . addslashes($PartsCount) . "',
                        '" . addslashes($UOM) . "',
                        '" . addslashes($Avail) . "',
                        '" . addslashes($BinOnPick) . "',
                        '" . addslashes($Avail) . "',
                        '" . addslashes($OnPick) . "',
                        '0',
                        '',
                        '" . addslashes($variance) . "',
                        '0',
                        '-1',
                        '" . addslashes($scad_id) . "',
                        '" . addslashes($OldQty) . "',
                        '" . addslashes($HostQty) . "',
                        '" . addslashes($recount_flag) . "',
                        '" . addslashes($userId) . "',
                        '" . addslashes($is_approved) . "',
                        '" . addslashes($count_status) . "',
                        NOW(),
                        '" . addslashes($mark_as_counted) . "'
                    )";

                    $res = $db->Update($sqlScan);
                    if ($res) {
                        $scan_inserted++;
                        $scan_inserted_keys[$scanKey] = true;
                    } else {
                        $scan_failed[] = array('row' => $row, 'sql' => $sqlScan);
                    }
                }

                // ---------- PHASE 3: handle INV_USERS ----------
                $user_inserted = 0;
                $user_failed = array();
                $user_inserted_keys = array();

                // merge insert_inv_user_not_available + inv_scan_qty_not_complete
                // $user_candidates = array_merge($insert_inv_user_not_available, $inv_scan_qty_not_complete);

                foreach ($insert_inv_user_not_available as $row) {
                    $PL           = setRData($row, 'PL', "");
                    $inv_batch_id = setRData($row, 'inv_batch_id', 0);
                    $PartNumber   = setRData($row, 'PartNumber', "");
                    $Bin          = setRData($row, 'Bin', "");
                    // $BinQty       = setRData($row, 'BinQty', 0);
                    $BinQty = 0;
                    $PartsCount     = setRData($row, 'PartsCount', 0);

                    $userId = isset($_SESSION['userId']) ? $_SESSION['userId'] : 1;

                    $userKey = $inv_batch_id . '|' . $userId . '|' . $Bin . '|' . $PartNumber . '|' . $PL;
                    if (isset($user_inserted_keys[$userKey])) continue;

                    $checkSql = "SELECT count_num 
                                 FROM INV_USERS 
                                 WHERE count_num = '" . addslashes($inv_batch_id) . "' 
                                   AND userId = '" . addslashes($userId) . "' 
                                 LIMIT 1";
                    $result = $db->gData($checkSql);
                    $existsRow = 0;
                    if ($result && is_array($result)) {
                        $firstRow  = reset($result);
                        $existsRow = isset($firstRow['count_num']) ? $firstRow['count_num'] : 0;
                    }

                    if ($existsRow) {
                        $sqlUser = "UPDATE INV_USERS SET
                            last_bin     = '" . addslashes($Bin) . "',
                            last_access  = NOW(),
                            scan_count   = scan_count + 1,
                            qty_count    = '" . addslashes($PartsCount) . "',
                            user_status  = '1',
                            last_part    = '" . addslashes($PartNumber) . "',
                            last_part_pl = '" . addslashes($PL) . "'
                        WHERE count_num = '" . intval($existsRow) . "'
                          AND userId    = '" . addslashes($userId) . "'";
                    } else {
                        $sqlUser = "INSERT INTO INV_USERS
                            (`count_num`, `userId`, `last_bin`, `last_access`, `scan_count`, 
                             `first_access`, `qty_count`, `user_status`, `last_part`, `last_part_pl`) 
                        VALUES (
                            '" . addslashes($inv_batch_id) . "',
                            '" . addslashes($userId) . "',
                            '" . addslashes($Bin) . "',
                            NOW(),
                            '1',
                            NOW(),
                            '" . addslashes($PartsCount) . "',
                            '1',
                            '" . addslashes($PartNumber) . "',
                            '" . addslashes($PL) . "'
                        )";
                    }

                    $res2 = $db->Update($sqlUser);
                    if ($res2) {
                        $user_inserted++;
                        $user_inserted_keys[$userKey] = true;
                    } else {
                        $user_failed[] = array('row' => $row, 'sql' => $sqlUser);
                    }
                }



                // ---------- Final response ----------
                echo json_encode(array(
                    "success" => true,
                    "scan_checked_total" => count($selected_rows),
                    "scan_available_count" => count($insert_inv_scan_available),
                    "scan_not_available_count" => count($insert_inv_scan_not_available),
                    "scan_inserted" => $scan_inserted,
                    "scan_failed" => $scan_failed,

                    "user_available_count" => count($insert_inv_user_available),
                    "user_not_available_count" => count($insert_inv_user_not_available),
                    "user_inserted" => $user_inserted,
                    "user_failed" => $user_failed,

                    // "qty_not_complete_count" => count($inv_scan_qty_not_complete),
                    // "qty_not_complete" => $inv_scan_qty_not_complete
                ));
                break;
            }







        case "checkRecountParts": {
                $scan_count_num = $reqdata["scan_count_num"];
                $selected_parts = $reqdata["selected_parts"];

                if (!$scan_count_num || empty($selected_parts)) {
                    return;
                }

                $quoted_parts = array();
                foreach ($selected_parts as $part) {
                    list($whse_loc, $shadow) = explode(':', $part);
                    $quoted_parts[] = "('$whse_loc', '$shadow')";
                }
                $selected_parts_str = implode(",", $quoted_parts);

                $already_in_recount_check_query = "
                    SELECT shadow
                    FROM INV_SCAN_Recount
                    WHERE (whse_loc, shadow) IN ({$selected_parts_str})
                      AND count_num = '{$scan_count_num}';
                ";

                $availbale_to_recount_check_query = "
                    SELECT shadow, whse_loc
                    FROM INV_SCAN
                    WHERE (whse_loc, shadow) IN ({$selected_parts_str})
                      AND count_num = '{$scan_count_num}'
                      AND (whse_loc, shadow) NOT IN (
                          SELECT whse_loc, shadow
                          FROM INV_SCAN_Recount
                          WHERE count_num = '{$scan_count_num}'
                      );
                ";

                $already_in_recount_check_query_data = $db->gData($already_in_recount_check_query);
                $availbale_to_recount_check_query_data = $db->gData($availbale_to_recount_check_query);

                // Check if the query returned data and is an array
                $already_in_recount = array();
                if (!empty($already_in_recount_check_query_data) && is_array($already_in_recount_check_query_data)) {
                    foreach ($already_in_recount_check_query_data as $item) {
                        if (isset($item['shadow'])) {
                            $already_in_recount[] = $item['shadow'];
                        }
                    }
                }

                // No change needed here, array_map is compatible with PHP 5.4
                $availbale_to_recount = array();
                if (!empty($availbale_to_recount_check_query_data) && is_array($availbale_to_recount_check_query_data)) {
                    $availbale_to_recount = array_map(function ($row) {
                        return array(
                            'shadow'   => $row['shadow'],
                            'whse_loc' => $row['whse_loc'],
                        );
                    }, $availbale_to_recount_check_query_data);
                }

                // Prepare response JSON
                $json_res = json_encode(array(
                    'already_in_recount'   => $already_in_recount,
                    'availbale_to_recount' => $availbale_to_recount,
                ));

                echo $json_res;
                break;
            }


        case "updatePartsForRecount": {
                // $selected_rows = $reqdata["selected_rows"];

                $scan_count_num = $reqdata["scan_count_num"];
                if ($scan_count_num == '') {
                    $response = [
                        "status" => "error",
                        "message" => "Missing scan_count_num parameter"
                    ];
                    echo json_encode($response);
                    exit;
                }

                // 🔹 Step 2: Check if all recount_flag = 0 for this count_num
                $checkFlagQuery = "SELECT SUM(recount_flag) AS total_flag FROM INV_SCAN WHERE count_num = '$scan_count_num'";
                $flagResult = $db->gData($checkFlagQuery);

                if (isset($flagResult[1]['total_flag']) && (int)$flagResult[1]['total_flag'] === 0) {
                    // 🔹 Step 3: If all zero → update is_recount_first_time = 1
                    $updateFlagQuery = "UPDATE INV_BATCH SET is_recount_first_time = 1 WHERE count_num = '$scan_count_num'";
                    $db->Update($updateFlagQuery);
                }


                $count_status   = 5;
                $selected_parts = $reqdata["selected_parts"];
                $parts_counts   = isset($reqdata["parts_counts"]) ? $reqdata["parts_counts"] : [];

                if (! ($scan_count_num && $count_status && ! empty($selected_parts))) {
                    return;
                }

                $selected_parts_array = array_map('trim', explode(',', str_replace("'", '', $selected_parts)));
                $selected_parts_str   = "'" . implode("','", $selected_parts_array) . "'";
                // Convert the parts_counts array (key, qty) into "key:qty,key:qty" formatted string
                $parts_counts_list = [];
                foreach ($parts_counts as $part) {
                    $key = isset($part["key"]) ? trim($part["key"]) : "";
                    $qty = isset($part["qty"]) ? (int)$part["qty"] : 0;
                    if ($key !== "") {
                        $parts_counts_list[] = $key . ":" . $qty;
                    }
                }
                $parts_counts_str = implode(",", $parts_counts_list);
                $data  = $db->execStored(
                    'sp_updatePartsForRecount',
                    [
                        ['name' => 'p_scan_count_num', 'value' => $scan_count_num, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_count_status', 'value' => $count_status, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_selected_parts', 'value' => $selected_parts_str, 'type' => 'STR', 'IO' => false],
                        ['name' => 'p_parts_counts', 'value' => $parts_counts_str, 'type' => 'STR', 'IO' => false],

                    ]
                );

                break;
            }

            // case "updatePartsForRecount": {
            //         $scan_count_num = $reqdata["scan_count_num"];
            //         $count_status   = 5;
            //         $selected_parts = $reqdata["selected_parts"];

            //         if (! ($scan_count_num && $count_status && ! empty($selected_parts))) {
            //             return;
            //         }

            //         // Process selected parts to ensure proper quoting
            //         $selected_parts_array = array_map('trim', explode(',', str_replace("'", '', $selected_parts)));
            //         $selected_parts_str   = "'" . implode("','", $selected_parts_array) . "'";

            //         // Insert into INV_SCAN_Recount
            //         $insert_query = "INSERT INTO INV_SCAN_Recount 
            //         (count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, bin_avail, bin_alloc, qty_avail, qty_alloc, 
            //         line_status, reason, actual_count, cnt_source, first_count, inv_scad_id, old_qty, host_qty, recount_flag, assign_to) 
            //         SELECT count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, bin_avail, bin_alloc, qty_avail, qty_alloc, 
            //         line_status, reason, actual_count, cnt_source, first_count, inv_scad_id, qty AS old_qty, host_qty, recount_flag, assign_to 
            //         FROM INV_SCAN 
            //         WHERE CONCAT(TRIM(whse_loc), ':', TRIM(shadow)) IN ($selected_parts_str) 
            //         AND count_num = $scan_count_num";
            //         $db->query($insert_query);

            //         // Update recount_flag in INV_SCAN_Recount
            //         $update_flag_inv_scan_recount = "UPDATE INV_SCAN_Recount 
            //         SET recount_flag = 1 
            //         WHERE CONCAT(TRIM(whse_loc), ':', TRIM(shadow)) IN ($selected_parts_str) 
            //         AND count_num = $scan_count_num";
            //         $db->Update($update_flag_inv_scan_recount);


            //         // Update recount_flag in INV_SCAN
            //         $update_flag_inv_scan = "UPDATE INV_SCAN 
            //         SET recount_flag = 1 
            //         WHERE CONCAT(TRIM(whse_loc), ':', TRIM(shadow)) IN ($selected_parts_str) 
            //         AND count_num = $scan_count_num";
            //         $db->Update($update_flag_inv_scan);

            //         // Update qty to 0 in INV_SCAN_Recount
            //         $update_qty_inv_scan_recount = "UPDATE INV_SCAN_Recount 
            //         SET qty = 0 
            //         WHERE CONCAT(TRIM(whse_loc), ':', TRIM(shadow)) IN ($selected_parts_str) 
            //         AND count_num = $scan_count_num";
            //         $db->Update($update_qty_inv_scan_recount);

            //         // Update qty to 0 in INV_SCAN
            //         $update_qty_inv_scan = "UPDATE INV_SCAN 
            //         SET qty = 0 
            //         WHERE CONCAT(TRIM(whse_loc), ':', TRIM(shadow)) IN ($selected_parts_str) 
            //         AND count_num = $scan_count_num";
            //         $db->Update($update_qty_inv_scan);

            //         // Update count_status in INV_SCAD
            //         $update_inv_scad = "UPDATE INV_SCAD 
            //         SET count_status = $count_status 
            //         WHERE count_num = $scan_count_num";
            //         $db->Update($update_inv_scad);

            //         // Update count_status in INV_BATCH
            //         $update_inv_batch = "UPDATE INV_BATCH 
            //         SET count_status = $count_status 
            //         WHERE count_num = $scan_count_num";
            //         $db->Update($update_inv_batch);

            //         break;
            //     }



        case "checkRecountPartsApprove": {
                $scan_count_num = $reqdata["scan_count_num"];
                $selected_parts = $reqdata["selected_parts"];

                if (! ($scan_count_num) || empty($selected_parts)) {
                    return;
                }

                $quoted_parts = array();
                foreach ($selected_parts as $part) {
                    list($whse_loc, $shadow) = explode(':', $part);
                    $quoted_parts[] = "('$whse_loc', '$shadow')";
                }
                $selected_parts_str = implode(",", $quoted_parts);



                $already_in_recount_check_query = "
                SELECT shadow
                FROM INV_SCAN_Recount
                WHERE (whse_loc, shadow) IN ({$selected_parts_str})
                  AND count_num = '{$scan_count_num}';
            ";

                $already_in_recount_check_query_data = $db->gData($already_in_recount_check_query);



                $already_in_recount = array();
                if (!empty($already_in_recount_check_query_data) && is_array($already_in_recount_check_query_data)) {
                    foreach ($already_in_recount_check_query_data as $item) {
                        if (isset($item['shadow'])) {
                            $already_in_recount[] = $item['shadow'];
                        }
                    }
                }



                $json_res = json_encode([
                    'already_in_recount' => $already_in_recount,
                ]);

                echo $json_res;
                break;
            }

        case "updatePartsForFinalizeApprove": {
                $scan_count_num = $reqdata["scan_count_num"];
                $comp = $reqdata["company_no"];
                $count_status   = 9;
                $selected_parts = $reqdata["selected_parts"];
                // $parts_counts   = $reqdata["parts_counts"];
                if (! ($scan_count_num && $count_status && ! empty($selected_parts))) {
                    return;
                }

                $selected_parts_array = explode(',', str_replace("'", '', $selected_parts));

                $selected_parts_str = "'" . implode("','", $selected_parts_array) . "'";

                $data = $db->execStored(
                    'sp_updatePartsForFinalizeApprove',
                    [
                        ['name' => 'p_scan_count_num', 'value' => $scan_count_num, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_count_status', 'value' => $count_status, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_selected_parts', 'value' => $selected_parts_str, 'type' => 'STR', 'IO' => false],
                    ]
                );

                // Get count_status from INV_BATCH table
                $inv_batch_count_status_result = $db->gData("SELECT count_status FROM INV_BATCH where count_num='$scan_count_num'");
                $inv_batch_count_status = isset($inv_batch_count_status_result[1]["count_status"]) ? intval($inv_batch_count_status_result[1]["count_status"]) : 1;

                // Get count_status from INV_SCAD table
                $inv_scad_count_num_status = $db->gData("SELECT count_status FROM INV_SCAD where count_num='$scan_count_num'");
                $inv_scad_count_status = isset($inv_scad_count_num_status[1]["count_status"]) ? intval($inv_scad_count_num_status[1]["count_status"]) : 1;

                if ($inv_batch_count_status == 9 && $inv_scad_count_status == 9) {
                    // set count_status 9
                    $selectQuery = "SELECT inv_scheduler_id FROM INV_SCAD WHERE count_num = '$scan_count_num'";
                    $result = $db->gData($selectQuery);

                    // Step 2: Check if any result found and get the id
                    if (isset($result[1]['inv_scheduler_id'])) {
                        $inv_scheduler_id = $result[1]['inv_scheduler_id'];

                        // Step 3: Update count_status=9 where inv_scheduler_id matches
                        $updateQuery = "UPDATE INV_Scheduler SET count_status = 9 WHERE count_num = '$inv_scheduler_id'";
                        $db->Update($updateQuery);
                    } else {

                        echo "No scheduler entry found for count_num: $scan_count_num";
                    }

                    global $RESTSRV;

                    $wmsIp = $_SERVER['SERVER_ADDR'];
                    $wmsServer = $_SESSION['wms']['wmsServer'];
                    $RESTSRV = "http://{$wmsIp}{$wmsServer}/whse_srv.php";

                    $r = array(
                        "action" => "finalizeCount",
                        "comp" => $comp,
                        "countNum" => $scan_count_num,
                        "countStat" => "Finalize",
                        "wmsServer" => $wmsServer
                    );

                    $rc = restSrv($RESTSRV, $r);
                    $w = json_decode($rc, true);
                    echo $w;
                    break;
                }
                break;
            }




        case "updatePartsForRecountApprove": {
                $scan_count_num = $reqdata["scan_count_num"];
                $count_status   = 5;                          // Assuming this is a constant value for status
                $selected_parts = $reqdata["selected_parts"]; // This is a string like "'A-03-17-A:16772','A-03-17-A:21213'"

                // Validate input
                if (! ($scan_count_num && $count_status && ! empty($selected_parts))) {
                    return;
                }

                // Ensure that selected_parts is properly formatted as a single string
                // Remove any extra spaces and ensure proper quoting
                $selected_parts_array = explode(',', str_replace("'", '', $selected_parts)); // Remove single quotes and split by comma

                // Rebuild the selected parts string with proper single quotes around each part
                $selected_parts_str = "'" . implode("','", $selected_parts_array) . "'";

                // Call the stored procedure with the selected parts
                $data = $db->execStored(
                    'sp_updatePartsForRecountApprove',
                    [
                        ['name' => 'p_scan_count_num', 'value' => $scan_count_num, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_count_status', 'value' => $count_status, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_selected_parts', 'value' => $selected_parts_str, 'type' => 'STR', 'IO' => false],
                    ]
                );

                break;
            }

        case "updatePartsForRecountIgnore": {
                $scan_count_num = $reqdata["scan_count_num"];
                $count_status   = 5;
                $selected_parts = $reqdata["selected_parts"];

                if (! ($scan_count_num && $count_status && ! empty($selected_parts))) {
                    return;
                }

                $selected_parts_array = explode(',', str_replace("'", '', $selected_parts));

                $selected_parts_str = "'" . implode("','", $selected_parts_array) . "'";

                $data = $db->execStored(
                    'sp_updatePartsForRecountIgnore',
                    [
                        ['name' => 'p_scan_count_num', 'value' => $scan_count_num, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_count_status', 'value' => $count_status, 'type' => 'INT', 'IO' => false],
                        ['name' => 'p_selected_parts', 'value' => $selected_parts_str, 'type' => 'STR', 'IO' => false],
                    ]
                );

                break;
            }

        case "updateStatusOfSchedule": {

                $scan_count_num = $reqdata["scan_count_num"];
                $scad_id        = $reqdata["scad_id"];
                $count_status   = $reqdata["count_status"];

                if (! ($scan_count_num and $scad_id and $count_status)) {
                    return;
                }

                $query_scad = "UPDATE INV_SCAD SET count_status= $count_status WHERE count_num=$scan_count_num And id=$scad_id";
                $rdata_scad = $db->query($query_scad);

                echo json_encode([
                    'scad_update' => $rdata_scad,
                ]);
            }
            // case "getAllInvSchedule": {
            //         $startDate = setRData($reqdata, 'startDate', '');
            //         $endDate   = setRData($reqdata, 'endDate', '');

            //         $query = "";
            //         if (! empty($company) && ! empty($company)) {
            //             $query .= " AND isc.company='$company' ";
            //         }


            //         $data = $db->execStored(
            //             'sp_getAllInvSchedule',
            //             [
            //                 ['p_startDate' => $startDate, 'value' => $startDate, 'type' => 'STR', 'IO' => true],
            //                 ['p_endDate' => $endDate, 'value' => $endDate, 'type' => 'STR', 'IO' => true],
            //                 ['p_companyID' => $company, 'value' => (int) $company, 'type' => 'INT', 'IO' => true],
            //             ]
            //         );

            //         $result = [];
            //         if (is_array($data) && !empty($data)) {
            //             foreach ($data as $row) {
            //                 array_push($result, $row);
            //             }
            //         }
            //         echo json_encode($result);
            //         break;
            //     }


        case "getAllInvSchedule": {
                $startDate = setRData($reqdata, 'startDate', '');
                $endDate   = setRData($reqdata, 'endDate', '');
                $company   = 1;

                $result = [];

                if (!empty($startDate) && !empty($endDate) && !empty($company)) {
                    $query = "
                    SELECT
                        isc.count_num AS scan_count_num,
                        isc.company,
                        u.username AS create_by,
                        isc.*,
                        CASE
                            WHEN isc.per_count != isc.scanned_count
                            AND DATE(isc.due_date) < DATE(NOW()) THEN 1
                            ELSE 0
                        END AS due_date_passed,
                        isc.remaining_count,
                        isc.id,
                        isc.scanned_count AS PartsCount,
                        CONCAT(
                            u.first_name,
                            ' ',
                            u.last_name
                        ) AS create_by_name,
                        cs.Description AS count_status_description,
                        oc.Description AS count_type_description,
                        ib.byBinFrom,
                        ib.byBinTo
                    FROM INV_SCAD isc
                    JOIN Occurance oc ON isc.count_type = oc.CountID
                    JOIN INV_BATCH ib ON ib.count_num = isc.count_num
                    JOIN CountStatus cs ON isc.count_status = cs.StatusID
                    LEFT JOIN WEB_USERS u ON u.user_id = isc.create_by
                    WHERE isc.company = '$company'
                      AND (
                          isc.create_date BETWEEN DATE('$startDate') AND DATE('$endDate')
                      )
                    ORDER BY scan_count_num DESC
                ";


                    $data = $db->gData($query);

                    //     if (is_array($data) && !empty($data)) {
                    //     foreach ($data as $row) {
                    //             $result[] = $row;
                    //     }
                    // }

                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {
                            $count_num = $row['count_num'];

                            // Query to get total parts quantity for this count_num
                            $subQuery = "SELECT COUNT(*) AS totalpartsqty FROM inv_schedule_parts WHERE inv_batch_id = '$count_num'";
                            $subResult = $db->gData($subQuery);

                            // Extract count if result exists
                            $totalPartsQty = isset($subResult[1]['totalpartsqty']) ? (int)$subResult[1]['totalpartsqty'] : 0;

                            // Add totalpartsqty to the current row
                            $row['totalpartsqty'] = $totalPartsQty;


                            $subQuery = "SELECT COUNT(*) AS total_scanned_partsqty FROM INV_SCAN WHERE count_num = '$count_num'";
                            $subResult = $db->gData($subQuery);
                            $totalScannedPartsQty = isset($subResult[1]['total_scanned_partsqty']) ? (int)$subResult[1]['total_scanned_partsqty'] : 0;
                            // Add total_scanned_partsqty to the current row
                            $row['total_scanned_partsqty'] = $totalScannedPartsQty;

                            $total_remaining_parts_count = $totalPartsQty - $totalScannedPartsQty;
                            $row['total_remaining_parts_count'] = $total_remaining_parts_count;
                            // Add the row to final result
                            $result[] = $row;
                        }
                    }
                }

                echo json_encode($result);
                break;
            }

        case "getAllInvScheduleDashboard": {
                $startDate = setRData($reqdata, 'startDate', '');
                $endDate   = setRData($reqdata, 'endDate', '');
                $company   = setRData($reqdata, 'company', 1);

                $result = [];

                if (!empty($startDate) && !empty($endDate) && !empty($company)) {

                    // Get total users in the system
                    $totalUserQuery = "SELECT COUNT(*) as total FROM WEB_USERS";
                    $totalUserResult = $db->gData($totalUserQuery);
                    if (isset($totalUserResult[0])) unset($totalUserResult[0]);
                    $totalUserResult = array_values($totalUserResult);
                    $total_user_qty = isset($totalUserResult[0]['total']) ? (int)$totalUserResult[0]['total'] : 0;

                    // Main query
                    $query = "
            SELECT 
                isc.count_num AS scan_count_num,
                isc.company,
                u.username AS create_by,
                isc.*,
                CASE
                    WHEN isc.per_count != isc.scanned_count
                    AND DATE(isc.due_date) < DATE(NOW()) THEN 1
                    ELSE 0
                END AS due_date_passed,
                isc.remaining_count,
                isc.id,
                isc.scanned_count AS PartsCount,
                CONCAT(u.first_name, ' ', u.last_name) AS create_by_name,
                cs.Description AS count_status_description,
                oc.Description AS count_type_description,
                ib.byBinFrom,
                ib.byBinTo
            FROM INV_SCAD isc
            JOIN Occurance oc ON isc.count_type = oc.CountID
            JOIN INV_BATCH ib ON ib.count_num = isc.count_num
            JOIN CountStatus cs ON isc.count_status = cs.StatusID
            LEFT JOIN WEB_USERS u ON u.user_id = isc.create_by
            WHERE isc.company = '$company'
              AND (isc.create_date BETWEEN DATE('$startDate') AND DATE('$endDate'))
              AND ib.is_deleted = 0
            ORDER BY scan_count_num DESC
        ";

                    $data = $db->gData($query);
                    if (isset($data[0])) unset($data[0]);
                    $data = array_values($data);

                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {

                            $count_num = $row['count_num'];

                            // --------------------------------------------
                            // NEW FEATURE: CALCULATE TOTAL DIFFERENCE
                            // --------------------------------------------
                            $differenceQuery = "
                    SELECT 
                        SUM(COALESCE(s.qty,0) - COALESCE(s.qty_avail,0)) AS total_difference
                    FROM inv_schedule_parts isp
                    LEFT JOIN INV_SCAN s
                        ON s.shadow = isp.shadow_number
                       AND s.count_num = isp.inv_batch_id
                    WHERE isp.inv_batch_id = '$count_num'
                ";

                            $differenceResult = $db->gData($differenceQuery);
                            if (isset($differenceResult[0])) unset($differenceResult[0]);
                            $differenceResult = array_values($differenceResult);

                            $row['total_difference'] =
                                isset($differenceResult[0]['total_difference'])
                                ? (float)$differenceResult[0]['total_difference']
                                : 0;
                            // --------------------------------------------


                            // Total parts
                            $subQuery = "SELECT COUNT(*) AS totalpartsqty FROM inv_schedule_parts WHERE inv_batch_id = '$count_num'";
                            $subResult = $db->gData($subQuery);
                            if (isset($subResult[0])) unset($subResult[0]);
                            $subResult = array_values($subResult);
                            $totalPartsQty = isset($subResult[0]['totalpartsqty']) ? (int)$subResult[0]['totalpartsqty'] : 0;
                            $row['totalpartsqty'] = $totalPartsQty;

                            // Scanned parts
                            $subQuery = "SELECT COUNT(*) AS total_scanned_partsqty FROM INV_SCAN WHERE count_num = '$count_num'";
                            $subResult = $db->gData($subQuery);
                            if (isset($subResult[0])) unset($subResult[0]);
                            $subResult = array_values($subResult);
                            $totalScannedPartsQty = isset($subResult[0]['total_scanned_partsqty']) ? (int)$subResult[0]['total_scanned_partsqty'] : 0;
                            $row['total_scanned_partsqty'] = $totalScannedPartsQty;

                            // Remaining
                            $row['total_remaining_parts_count'] = $totalPartsQty - $totalScannedPartsQty;

                            // Assigned Users
                            $assignQuery = "
                    SELECT wu.first_name, wu.last_name
                    FROM AssignUser_Count auc
                    JOIN WEB_USERS wu ON wu.user_id = auc.user_id
                    WHERE auc.count_num = '$count_num'
                ";
                            $assignResult = $db->gData($assignQuery);
                            if (isset($assignResult[0])) unset($assignResult[0]);
                            $assignedUsers = array_values($assignResult);
                            $assignedCount = count($assignedUsers);

                            if ($assignedCount === 0 || $assignedCount === $total_user_qty) {
                                $assignCount = "ALL";
                            } elseif ($assignedCount === 1) {
                                $firstName = $assignedUsers[0]['first_name'];
                                $lastInitial = strtoupper(substr($assignedUsers[0]['last_name'], 0, 1));
                                $assignCount = $firstName . ' ' . $lastInitial;
                            } else {
                                $assignCount = "Multiple";
                            }

                            $row['assign_count'] = $assignCount;
                            $result[] = $row;
                        }
                    }
                }

                echo json_encode($result);
                break;
            }



        case "getAllInvScheduleDashboardForDetails": {
                // Inputs
                $startDate   = isset($reqdata['startDate']) ? $reqdata['startDate'] : '';
                $endDate     = isset($reqdata['endDate']) ? $reqdata['endDate'] : '';
                $company     = setRData($reqdata, 'company', 1);

                $page        = isset($reqdata['page']) ? intval($reqdata['page']) : 1;
                $size        = isset($reqdata['size']) ? intval($reqdata['size']) : 10;
                if ($size <= 0) $size = 10;

                $search      = isset($reqdata['search']) ? trim($reqdata['search']) : '';
                $orderColumn = isset($reqdata['orderColumn']) ? $reqdata['orderColumn'] : 'scan_count_num';
                $orderDir    = (isset($reqdata['orderDir']) && strcasecmp($reqdata['orderDir'], 'desc') === 0) ? 'DESC' : 'ASC';

                $filters = isset($reqdata['filters']) ? $reqdata['filters'] : [];

                $offset = ($page - 1) * $size;

                // Whitelist orderable columns - include calculated fields here
                $allowedCols = [
                    'scan_count_num',
                    'count_name',
                    'create_date',
                    'due_date',
                    'scanned_count',
                    'remaining_count',
                    'totalpartsqty',
                    'total_scanned_partsqty',
                    'total_remaining_parts_count',
                    'scan_completed_per',    // added
                    'elapsed_minutes'        // added
                ];
                if (!in_array($orderColumn, $allowedCols)) {
                    $orderColumn = 'scan_count_num';
                }

                // Base FROM and WHERE clause
                $baseFrom = "
        FROM INV_SCAD isc
        JOIN Occurance oc ON isc.count_type = oc.CountID
        JOIN INV_BATCH ib ON ib.count_num = isc.count_num
        JOIN CountStatus cs ON isc.count_status = cs.StatusID
        LEFT JOIN WEB_USERS u ON u.user_id = isc.create_by
        WHERE isc.company = '$company'
          AND (isc.create_date BETWEEN DATE('$startDate') AND DATE('$endDate'))
    ";

                // Build search WHERE
                $whereSearch = '';
                if ($search !== '') {
                    $s = addslashes($search);
                    $whereSearch = " AND (
            isc.count_num LIKE '%$s%' OR
            isc.count_name LIKE '%$s%' OR
            oc.Description LIKE '%$s%' OR
            cs.Description LIKE '%$s%' OR
            u.username LIKE '%$s%'
        )";
                }

                // Build reusable expressions for calculated fields so both SELECT and WHERE/ORDER can use them
                // expression for total parts and scans (used inside other expressions)
                $expr_totalparts = "(SELECT COUNT(*) FROM inv_schedule_parts WHERE inv_batch_id = isc.count_num)";
                $expr_totalscanned = "(SELECT COUNT(*) FROM INV_SCAN WHERE count_num = isc.count_num)";

                // expression for scan_completed_per (as numeric percentage)
                $expr_scan_completed_per = "(
    CASE
        WHEN {$expr_totalparts} = 0 THEN 0
        ELSE ROUND(({$expr_totalscanned} / {$expr_totalparts}) * 100, 2)
    END
)";

                // expression for elapsed minutes (numeric)
                $expr_elapsed_minutes_raw = "TIMESTAMPDIFF(MINUTE,
        (SELECT MIN(date_counted) FROM INV_SCAN WHERE count_num = isc.count_num),
        (SELECT MAX(date_counted) FROM INV_SCAN WHERE count_num = isc.count_num)
    )";

                // Field map for filters (maps client field names to SQL expressions)
                $fieldMap = [
                    'scan_count_num'           => 'isc.count_num',
                    'count_name'               => 'isc.count_name',
                    'create_date'              => 'isc.create_date',
                    'due_date'                 => 'isc.due_date',
                    'scanned_count'            => 'isc.scanned_count',
                    'remaining_count'          => 'isc.remaining_count',
                    'count_status_description' => 'cs.Description',
                    'create_by_name'           => "CONCAT(u.first_name, ' ', u.last_name)",
                    'totalpartsqty'            => $expr_totalparts,
                    'total_scanned_partsqty'   => $expr_totalscanned,
                    'total_remaining_parts_count' => "({$expr_totalparts} - {$expr_totalscanned})",
                    'scan_completed_per'       => $expr_scan_completed_per,      // enable filtering/sorting by percent
                    'elapsed_minutes'          => $expr_elapsed_minutes_raw     // enable filtering/sorting by raw minutes
                ];

                // Build filter clauses
                $filterClauses = [];
                foreach ($filters as $filter) {
                    $field = isset($filter['field']) ? $filter['field'] : '';
                    $type = isset($filter['type']) ? strtolower($filter['type']) : 'contains';
                    $value = isset($filter['value']) ? $filter['value'] : '';

                    if ($field === '' || !isset($fieldMap[$field])) continue;

                    $escapedValue = addslashes($value);
                    $sqlField = $fieldMap[$field];

                    // NOTE: for numeric fields (like elapsed_minutes or scan_completed_per) user might pass numeric filters.
                    // We'll treat 'contains' as string match for safety, but if field is numeric and value is numeric, handle numeric ops.
                    $isNumericField = in_array($field, ['totalpartsqty', 'total_scanned_partsqty', 'total_remaining_parts_count', 'scan_completed_per', 'elapsed_minutes']);

                    switch ($type) {
                        case 'contains':
                        case 'like':
                            // For numeric fields, convert to string for LIKE; otherwise normal LIKE
                            $filterClauses[] = ($isNumericField)
                                ? "CAST({$sqlField} AS CHAR) LIKE '%$escapedValue%'"
                                : "{$sqlField} LIKE '%$escapedValue%'";
                            break;
                        case 'equals':
                            $filterClauses[] = ($isNumericField && is_numeric($escapedValue))
                                ? "{$sqlField} = {$escapedValue}"
                                : "{$sqlField} = '$escapedValue'";
                            break;
                        case 'startswith':
                            $filterClauses[] = ($isNumericField)
                                ? "CAST({$sqlField} AS CHAR) LIKE '$escapedValue%'"
                                : "{$sqlField} LIKE '$escapedValue%'";
                            break;
                        case 'endswith':
                            $filterClauses[] = ($isNumericField)
                                ? "CAST({$sqlField} AS CHAR) LIKE '%$escapedValue'"
                                : "{$sqlField} LIKE '%$escapedValue'";
                            break;
                        case 'gt': // greater than (support)
                            if ($isNumericField && is_numeric($escapedValue)) {
                                $filterClauses[] = "{$sqlField} > {$escapedValue}";
                            } else {
                                $filterClauses[] = "{$sqlField} > '$escapedValue'";
                            }
                            break;
                        case 'lt': // less than (support)
                            if ($isNumericField && is_numeric($escapedValue)) {
                                $filterClauses[] = "{$sqlField} < {$escapedValue}";
                            } else {
                                $filterClauses[] = "{$sqlField} < '$escapedValue'";
                            }
                            break;
                        default:
                            $filterClauses[] = ($isNumericField)
                                ? "CAST({$sqlField} AS CHAR) LIKE '%$escapedValue%'"
                                : "{$sqlField} LIKE '%$escapedValue%'";
                            break;
                    }
                }

                $whereFilters = "";
                if (!empty($filterClauses)) {
                    $whereFilters = " AND (" . implode(" AND ", $filterClauses) . ")";
                }

                // Total records
                $sqlTotal = "SELECT COUNT(*) AS cnt " . $baseFrom;
                $resTotal = $db->gData($sqlTotal);
                $recordsTotal = (is_array($resTotal) && isset($resTotal[1]['cnt'])) ? intval($resTotal[1]['cnt']) : 0;

                // Filtered count
                if ($search !== '' || !empty($filterClauses)) {
                    $sqlFiltered = "SELECT COUNT(*) AS cnt " . $baseFrom . $whereSearch . $whereFilters;
                    $resFiltered = $db->gData($sqlFiltered);
                    $recordsFiltered = (is_array($resFiltered) && isset($resFiltered[1]['cnt']))
                        ? intval($resFiltered[1]['cnt'])
                        : 0;
                } else {
                    $recordsFiltered = $recordsTotal;
                }

                // Main data query
                $selectCols = "
        SELECT
            isc.count_num AS scan_count_num,
            isc.count_name,
            isc.scanned_count,
            isc.remaining_count,
            isc.create_date,
            isc.due_date,
            isc.count_status,
            cs.Description AS count_status_description,
            oc.Description AS count_type_description,
            CONCAT(u.first_name, ' ', u.last_name) AS create_by_name,
            {$expr_totalparts} AS totalpartsqty,
            {$expr_totalscanned} AS total_scanned_partsqty,
            ({$expr_totalparts} - {$expr_totalscanned}) AS total_remaining_parts_count,

            {$expr_scan_completed_per} AS scan_completed_per,

            (SELECT MIN(date_counted) FROM INV_SCAN WHERE count_num = isc.count_num) AS first_date_counted,
            (SELECT MAX(date_counted) FROM INV_SCAN WHERE count_num = isc.count_num) AS last_date_counted,

            {$expr_elapsed_minutes_raw} AS elapsed_minutes_raw
    ";

                // Map orderColumn to proper SQL expression (allow ordering by calculated fields)
                $orderExpr = isset($fieldMap[$orderColumn]) ? $fieldMap[$orderColumn] : 'isc.count_num';

                $sqlData = $selectCols . $baseFrom . $whereSearch . $whereFilters .
                    " ORDER BY $orderExpr $orderDir LIMIT $offset, $size";

                $rows = $db->gData($sqlData);
                $result = [];

                if (is_array($rows)) {
                    foreach ($rows as $row) {
                        if (!is_array($row)) continue;

                        // Calculate elapsed time between first and last count and format like "398d 21:51"
                        $elapsed_minutes = null;
                        if (!empty($row['first_date_counted']) && !empty($row['last_date_counted'])) {
                            $start = new DateTime($row['first_date_counted']);
                            $end   = new DateTime($row['last_date_counted']);
                            $diff  = $start->diff($end);
                            $elapsed_minutes = sprintf("%dd %02d:%02d", $diff->days, $diff->h, $diff->i);
                        } else {
                            // If raw minutes available (elapsed_minutes_raw) but dates missing, still format from minutes
                            if (isset($row['elapsed_minutes_raw']) && $row['elapsed_minutes_raw'] !== null) {
                                $raw = (int)$row['elapsed_minutes_raw'];
                                if ($raw < 0) $raw = 0;
                                $days = intdiv($raw, 1440);
                                $hours = intdiv($raw % 1440, 60);
                                $mins = $raw % 60;
                                $elapsed_minutes = sprintf("%dd %02d:%02d", $days, $hours, $mins);
                            }
                        }

                        // Assigned users
                        $count_num = $row['scan_count_num'];
                        $assignSql = "
                SELECT wu.first_name, wu.last_name
                FROM AssignUser_Count auc
                JOIN WEB_USERS wu ON wu.user_id = auc.user_id
                WHERE auc.count_num = '$count_num'
            ";
                        $assignRes = $db->gData($assignSql);
                        $assignedUsers = [];
                        if (is_array($assignRes)) {
                            foreach ($assignRes as $a) {
                                if (is_array($a)) {
                                    $assignedUsers[] = $a;
                                }
                            }
                        }

                        if (count($assignedUsers) === 0) {
                            $assign_count = "ALL";
                        } elseif (count($assignedUsers) === 1) {
                            $assign_count = $assignedUsers[0]['first_name'] . ' ' . strtoupper(substr($assignedUsers[0]['last_name'], 0, 1));
                        } else {
                            $assign_count = "Multiple";
                        }

                        $result[] = [
                            'scan_count_num' => $row['scan_count_num'],
                            'count_name' => $row['count_name'],
                            'scanned_count' => $row['scanned_count'],
                            'remaining_count' => $row['remaining_count'],
                            'create_date' => $row['create_date'],
                            'due_date' => $row['due_date'],
                            'count_status' => $row['count_status'],
                            'count_status_description' => $row['count_status_description'],
                            'count_type_description' => $row['count_type_description'],
                            'create_by_name' => $row['create_by_name'],
                            'totalpartsqty' => $row['totalpartsqty'],
                            'total_scanned_partsqty' => $row['total_scanned_partsqty'],
                            'total_remaining_parts_count' => $row['total_remaining_parts_count'],
                            'scan_completed_per' => $row['scan_completed_per'],
                            'first_date_counted' => $row['first_date_counted'],
                            'elapsed_minutes' => $elapsed_minutes,
                            'assign_count' => $assign_count
                        ];
                    }
                }

                // Return JSON
                echo json_encode([
                    "recordsTotal"    => $recordsTotal,
                    "recordsFiltered" => $recordsFiltered,
                    "data"            => $result
                ]);
                break;
            }





        case "getBatchByCountNum": {
                $count_num = $reqdata['count_num'];
                if (! $count_num) {
                    return;
                }
                $isInVSchedulaterCount = isset($reqdata['isInVSchedulaterCount']) ? $reqdata['isInVSchedulaterCount'] : false;
                $tableName = $isInVSchedulaterCount ? 'INV_Scheduler' : 'INV_BATCH';

                $query = "SELECT
                u.username AS create_by,
                case when ib.per_count != ib.scanned_count
                and date(ib.due_date) > date(now()) then 0
                else 1 end as due_date_passed,
                ib.count_num AS id,
                ib.count_num AS scan_count_num,
                ib.*,
                cs.Description AS count_status_description,
                oc.Description AS count_type_description,
                CONCAT(u.first_name, ' ', u.last_name) AS create_by_name
                FROM $tableName ib
                JOIN Occurance oc ON ib.count_type = oc.CountID
                JOIN CountStatus cs ON ib.count_status = cs.StatusID
                LEFT JOIN WEB_USERS u ON u.user_id = ib.create_by
                WHERE ib.company='$company' and ib.count_num='$count_num' limit 1";

                $data = $db->gData($query);

                if (!empty($data)) {

                    reset($data);
                    $firstKey = key($data);

                    echo json_encode($data[$firstKey]);
                } else {

                    echo json_encode([]);
                }
                break;
            }

        case "getScheduleById": {
                $count_num = $reqdata['count_num'];
                $scad_id   = $reqdata['scad_id'];
                if (! $count_num) {
                    return;
                }

                $query = "SELECT
                u.username AS create_by,
                case when ib.per_count != ib.scanned_count
                and date(ib.due_date) > date(now()) then 0
                else 1 end as due_date_passed,
                ib.count_num AS id,
                ib.count_num AS scan_count_num,
                ib.company,
                ib.create_date,
                ib.due_date,
                ib.count_status,
                ib.count_type,
                ib.max_count,
                ib.by_bin_or_part,
                ib.count_name,
                ib.total_remaining_count,
                ib.per_count,
                ib.repeat_every,
                CONCAT(u.first_name, ' ', u.last_name) AS create_by_name,
                cs.Description AS count_status_description,
                oc.Description AS count_type_description
                FROM INV_BATCH ib
                JOIN INV_SCAD isc ON isc.count_num = ib.count_num
                JOIN Occurance oc ON ib.count_type = oc.CountID
                JOIN CountStatus cs ON ib.count_status = cs.StatusID
                LEFT JOIN WEB_USERS u ON u.user_id = ib.create_by
                WHERE ib.company='$company' and ib.count_num='$count_num' limit 1";

                $data = $db->gData($query);
                if (!empty($data)) {

                    reset($data);
                    $firstKey = key($data);

                    echo json_encode($data[$firstKey]);
                } else {

                    echo json_encode([]);
                }
                break;
            }

        case "dashboardCounts": {

                $startDate  = $reqdata['startDate'];
                $endDate    = $reqdata['endDate'];
                $searchtext = $reqdata['searchtext'];
                $company    = $reqdata['companyID'];

                $data = $db->execStored(
                    'sp_dashboardCountsByStatus',
                    [
                        ['p_start_date' => $startDate, 'value' => $startDate, 'type' => 'STR', 'IO' => true],
                        ['p_end_date' => $endDate, 'value' => $endDate, 'type' => 'STR', 'IO' => true],
                        ['p_company' => $company, 'value' => (int) $company, 'type' => 'STR', 'IO' => true],
                        ['p_searchtext' => $company, 'value' => (int) $searchtext, 'type' => 'STR', 'IO' => true],
                    ]
                );
                if (!empty($data)) {
                    reset($data);
                    $firstKey = key($data);
                    echo json_encode($data[$firstKey]);
                } else {

                    echo json_encode([]);
                }
                break;
            }

        case "Whsebinsdiff": {
                $from = setRData($reqdata, 'query_zone', '');
                $to   = setRData($reqdata, 'query_zone', '');
            }

        case "searchBinZone": {
                $search_query_zone = setRData($reqdata, 'query_zone', '');
                $result            = [];
                if (! empty($search_query_zone)) {

                    $query = "SELECT zone FROM WHSEZONES WHERE zone LIKE '%$search_query_zone%' AND zone_type = 'PIC'";

                    $data = $db->gData($query); // Fetch data from the database
                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }
        case "searchByBinFrom": {
                $search_query         = setRData($reqdata, 'query', '');
                $search_query_zone    = setRData($reqdata, 'query_zone', '');
                $search_query_aisle   = setRData($reqdata, 'query_aisle', '');
                $search_query_section  = setRData($reqdata, 'query_section', '');
                $result               = [];
                if (! empty($search_query)) {
                    // Construct the query to search bins based on zone, aisle, and section
                    $query = "SELECT wb_location FROM WHSEBINS WHERE wb_location LIKE '%$search_query%'";
                    if (! empty($search_query_zone)) {
                        $query .= " AND wb_zone = '$search_query_zone'";
                    }
                    if (! empty($search_query_aisle)) {
                        $query .= " AND wb_aisle = '$search_query_aisle'";
                    }
                    if (! empty($search_query_section)) {
                        // Assuming there is a relation between section and bins; adjust as necessary
                        $query .= " AND wb_section = '$search_query_section'";
                    }
                    $data = $db->gData($query); // Fetch data from the database
                    if ($data) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }
        case "searchByAisle": { // New action for searching aisles
                $search_query_aisle = setRData($reqdata, 'query_aisle', '');
                $result             = [];
                if (! empty($search_query_aisle)) {
                    // Query to search aisles based on input
                    $query = "SELECT wb_aisle FROM WHSEBINS WHERE wb_aisle LIKE '%$search_query_aisle%'";
                    $data  = $db->gData($query); // Fetch data from the database
                    if ($data) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }
        case "searchBySection": { // New action for searching sections
                $search_query_aisle = setRData($reqdata, 'query_aisle', '');

                $result             = [];
                if (! empty($search_query_aisle)) {
                    // Query to search sections based on aisle
                    $query = "SELECT wb_section FROM `WHSEBINS` WHERE wb_aisle LIKE '%$search_query_aisle%'";
                    $data  = $db->gData($query); // Fetch data from the database
                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }












        case "fetchBinData": {


                $wb_zone   = setRData($reqdata, 'zone', "");
                $byBinFrom = setRData($reqdata, 'byBinFrom', "");
                $byBinTo   = setRData($reqdata, 'byBinTo', "");
                $aisle     = setRData($reqdata, 'aisle', "");
                $section   = setRData($reqdata, 'section', "");
                $count_num = setRData($reqdata, 'count_num', "");
                $company   = setRData($reqdata, 'company', 1);
                $part_class    = setRData($reqdata, 'byPartProductClass', "");
                $part_category = setRData($reqdata, 'byPartPartCategory', "");
                $part_from     = setRData($reqdata, 'byPartFrom', "");
                $part_to       = setRData($reqdata, 'byPartTo', "");
                $is_by_bin        = setRData($reqdata, 'is_by_bin', "");
                $fetchOnlyRecount = setRData($reqdata, 'fetchOnlyRecount', "");


                $part_pl_from          = setRData($reqdata, 'byPartPLFrom', "");
                $part_pl_to            = setRData($reqdata, 'byPartPLTo', "");
                $part_subline_from     = setRData($reqdata, 'byPartSubLineFrom', "");
                $part_subline_to       = setRData($reqdata, 'byPartSubLineTo', "");
                $part_class_from       = setRData($reqdata, 'byPartProductClassFrom', "");
                $part_class_to         = setRData($reqdata, 'byPartProductClassTo', "");
                $part_category_from    = setRData($reqdata, 'byPartPartCategoryFrom', "");
                $part_category_to      = setRData($reqdata, 'byPartPartCategoryTo', "");
                $byPartFrom = setRData($reqdata, 'byPartFrom', "");
                $byPartTo = setRData($reqdata, 'byPartTo', "");
                $by_bin_or_part = setRData($reqdata, 'by_bin_or_part', "");

                //by part process code 
                $result           = array();

                // $batch = $db->gData("select * from INV_BATCH where count_num='$count_num'");

                $batch = !empty($count_num) ? $db->gData("select * from INV_BATCH where count_num='$count_num'") : [];
                // $batch = !empty($batch) ? $batch[array_key_first($batch)] : null;
                $batch = !empty($batch) ? current($batch) : null;


                $onlyRecountQuery = "";
                if ($batch && !$fetchOnlyRecount) {
                    $onlyRecountQuery = " JOIN INV_SCAN_Recount iv ON iv.shadow = p.shadow_number AND iv.count_num='$count_num' AND iv.recount_flag=1 AND iv.is_approved = 0 AND iv.whse_loc=whs_location";
                }
                $partsCountQuery = "";
                if ($batch) {
                    if ($batch['by_bin_or_part'] == 1) {
                        $partsCountQuery = "COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 AND ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,";
                    } else {
                        $partsCountQuery = "COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 OR ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,";
                    }
                }
                $partsCountQueryForInsert = "";
                if ($batch) {
                    if ($batch['by_bin_or_part'] == 1) {
                        $partsCountQueryForInsert = "JOIN INV_BATCH bb ON bb.count_num = '$count_num'";
                    } else {
                        $partsCountQueryForInsert = "";
                    }
                }


                $query = "SELECT
                p_l AS PL,
                part_number AS PartNumber,
                part_desc AS PartDesc,
                unit_of_measure AS UOM,
                w.qty_avail AS Avail,
                w.qty_alloc AS OnPick,
                whs_code AS BinType,
                whs_location AS Bin,
                whs_qty AS BinQty,
                whs_alloc AS BinOnPick,
                whs_uom AS BinUOM,
                p_l,
                part_class,
                part_category,
                p.shadow_number,
                p.cost,
                iscan1.is_approved,
                iscan1.count_status,
                COALESCE((SELECT SUM(qty) FROM INV_SCAN_Recount ii WHERE ii.shadow = p.shadow_number AND ii.count_num='$count_num' AND ii.whse_loc=whs_location), 0) AS OldQty,
                COALESCE((SELECT SUM(old_qty) FROM INV_SCAN_Recount ii WHERE ii.shadow = p.shadow_number AND ii.count_num='$count_num' AND ii.whse_loc=whs_location), 0) AS OldQty1,
                -- COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 OR ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,
                 $partsCountQuery
                (select iv1.recount_flag  from INV_SCAN iv1 where iv1.shadow = p.shadow_number AND iv1.count_num='$count_num' AND iv1.whse_loc=whs_location  limit 1) as recount_flag

                FROM PARTS p
                LEFT JOIN WHSELOC l ON l.whs_shadow=p.shadow_number
                RIGHT JOIN WHSEBINS D ON D.wb_location = whs_location
                LEFT JOIN INV_SCAN iscan1 ON iscan1.shadow = p.shadow_number AND iscan1.count_num='$count_num' AND iscan1.whse_loc=whs_location

                $onlyRecountQuery
                JOIN WHSEQTY w ON  whs_shadow = shadow_number
               $partsCountQueryForInsert
                WHERE p_l LIKE '%' AND ms_shadow = shadow_number AND ms_company = 1
                AND (w.qty_avail <> 0 OR w.qty_alloc <> 0 OR whs_qty <> 0 OR whs_alloc <> 0)
                AND whs_company = '$company' AND whs_qty > 0  ";

                if ($batch) {
                    if (! ($batch['by_bin_or_part'])) {
                        if ($batch['byBinFrom'] && $batch['byBinTo']) {
                            $query .= "  AND (whs_location BETWEEN '{$batch['byBinFrom']}' AND '{$batch['byBinTo']}')";
                        } else if ($batch['byBinZone']) {
                            $query .= "  AND wb_zone = '{$batch['byBinZone']}'";
                        }
                    } else {


                        // if ($batch['byBinFrom'] && $batch['byBinTo']) {
                        //     $query .= "  AND (whs_location BETWEEN '{$batch['byBinFrom']}' AND '{$batch['byBinTo']}')";
                        // } else if ($batch['byBinZone']) {
                        //     $query .= "  AND wb_zone = '{$batch['byBinZone']}'";
                        // }
                        // if ($batch['byPartPLFrom']) {
                        //     $query .= " AND p_l = '{$batch['byPartPLFrom']}' ";
                        // }

                        // if ($batch['byPartPLTo']) {
                        //     $query .= " AND p_l = '{$batch['byPartPLTo']}' ";
                        // }

                        // if ($batch['byPartPartCategoryFrom']) {
                        //     $query .= " AND byPartPartCategoryFrom = '{$batch['byPartPartCategoryFrom']}' ";
                        // }
                        // if ($batch['byPartPartCategoryTo']) {
                        //     $query .= " AND byPartPartCategoryTo = '{$batch['byPartPartCategoryTo']}' ";
                        // }


                        // if ($batch['byPartProductClassFrom']) {
                        //     $query .= " AND byPartProductClassFrom = '{$batch['byPartProductClassFrom']}' ";
                        // }

                        // if ($batch['byPartProductClassTo']) {
                        //     $query .= " AND byPartProductClassTo = '{$batch['byPartProductClassTo']}' ";
                        // }
                        // if ($batch['byPartSubLineFrom']) {
                        //     $query .= " AND byPartSubLineFrom = '{$batch['byPartSubLineFrom']}' ";
                        // }
                        // if ($batch['byPartSubLineTo']) {
                        //     $query .= " AND byPartSubLineTo = '{$batch['byPartSubLineTo']}' ";
                        // }
                        // if ($batch['byPartFrom'] && $batch['byPartTo']) {
                        //     $query .= "  AND (part_number BETWEEN '{$batch['byPartFrom']}' AND '{$batch['byPartTo']}')";
                        // }




                        // ✅ Check for byPartPLFrom and/or byPartPLTo
                        if (!empty($batch['byPartPLFrom']) || !empty($batch['byPartPLTo'])) {
                            if (!empty($batch['byPartPLFrom']) && !empty($batch['byPartPLTo'])) {
                                $query .= " AND (p_l BETWEEN '{$batch['byPartPLFrom']}' AND '{$batch['byPartPLTo']}')";
                            } elseif (!empty($batch['byPartPLFrom'])) {
                                $query .= " AND p_l = '{$batch['byPartPLFrom']}'";
                            } elseif (!empty($batch['byPartPLTo'])) {
                                $query .= " AND p_l = '{$batch['byPartPLTo']}'";
                            }
                        }

                        // ✅ Check for byPartPartCategoryFrom and/or byPartPartCategoryTo
                        if (!empty($batch['byPartPartCategoryFrom']) || !empty($batch['byPartPartCategoryTo'])) {
                            if (!empty($batch['byPartPartCategoryFrom']) && !empty($batch['byPartPartCategoryTo'])) {
                                $query .= " AND (part_category BETWEEN '{$batch['byPartPartCategoryFrom']}' AND '{$batch['byPartPartCategoryTo']}')";
                            } elseif (!empty($batch['byPartPartCategoryFrom'])) {
                                $query .= " AND part_category = '{$batch['byPartPartCategoryFrom']}'";
                            } elseif (!empty($batch['byPartPartCategoryTo'])) {
                                $query .= " AND part_category = '{$batch['byPartPartCategoryTo']}'";
                            }
                        }

                        // ✅ Check for byPartProductClassFrom and/or byPartProductClassTo
                        if (!empty($batch['byPartProductClassFrom']) || !empty($batch['byPartProductClassTo'])) {
                            if (!empty($batch['byPartProductClassFrom']) && !empty($batch['byPartProductClassTo'])) {
                                $query .= " AND (part_class BETWEEN '{$batch['byPartProductClassFrom']}' AND '{$batch['byPartProductClassTo']}')";
                            } elseif (!empty($batch['byPartProductClassFrom'])) {
                                $query .= " AND part_class = '{$batch['byPartProductClassFrom']}'";
                            } elseif (!empty($batch['byPartProductClassTo'])) {
                                $query .= " AND part_class = '{$batch['byPartProductClassTo']}'";
                            }
                        }

                        // ✅ Check for byPartSubLineFrom and/or byPartSubLineTo
                        if (!empty($batch['byPartSubLineFrom']) || !empty($batch['byPartSubLineTo'])) {
                            if (!empty($batch['byPartSubLineFrom']) && !empty($batch['byPartSubLineTo'])) {
                                $query .= " AND (part_subline BETWEEN '{$batch['byPartSubLineFrom']}' AND '{$batch['byPartSubLineTo']}')";
                            } elseif (!empty($batch['byPartSubLineFrom'])) {
                                $query .= " AND part_subline = '{$batch['byPartSubLineFrom']}'";
                            } elseif (!empty($batch['byPartSubLineTo'])) {
                                $query .= " AND part_subline = '{$batch['byPartSubLineTo']}'";
                            }
                        }

                        // ✅ Check for byPartFrom and byPartTo (both are required)
                        if (!empty($batch['byPartFrom']) && !empty($batch['byPartTo'])) {
                            // $query .= " AND (part_number BETWEEN '{$batch['byPartFrom']}' AND '{$batch['byPartTo']}')";
                            if (is_numeric($batch['byPartFrom']) && is_numeric($batch['byPartTo'])) {
                                // Numeric range comparison using CAST
                                $query .= " AND (CAST(SUBSTRING_INDEX(p.part_number, 'S', 1) AS UNSIGNED)
                                                 BETWEEN " . (int)$batch['byPartFrom'] . " 
                                                 AND " . (int)$batch['byPartTo'] . ")";
                            } else {
                                // Alphanumeric comparison (string range)
                                $query .= " AND (p.part_number BETWEEN '" . addslashes($batch['byPartFrom']) . "' 
                                                 AND '" . addslashes($batch['byPartTo']) . "')";
                            }
                        }







                        // if ($batch['byPartFrom']) {
                        //     $query .= " AND part_number = '{$batch['byPartFrom']}' ";
                        // }

                        // if ($batch['byPartTo']) {
                        //     $query .= " AND part_number = '{$batch['byPartTo']}' ";
                        // }
                    }
                } else {
                    if ($is_by_bin) {
                        //this is used for create schedule
                        $conditions = [];

                        // Check for Bin Range
                        if (!empty($byBinFrom) && !empty($byBinTo)) {
                            $conditions[] = "(whs_location BETWEEN '$byBinFrom' AND '$byBinTo')";
                        }

                        // Check for Zone
                        if (!empty($wb_zone)) {
                            $conditions[] = "wb_zone = '$wb_zone'";
                        }

                        // Check for Aisle
                        if (!empty($aisle)) {
                            $conditions[] = "wb_aisle = '$aisle'";
                        }

                        // Check for Section
                        if (!empty($section)) {
                            $conditions[] = "wb_section = '$section'";
                        }

                        // Combine conditions
                        if (!empty($conditions)) {
                            $query .= " AND " . implode(" AND ", $conditions);
                        }
                    } else {

                        $conditions = [];

                        if ($part_pl_from && $part_pl_to) {
                            $conditions[] = "p_l BETWEEN '$part_pl_from' AND '$part_pl_to'";
                        } elseif ($part_pl_from) {
                            $conditions[] = "p_l = '$part_pl_from'";
                        } elseif ($part_pl_to) {
                            $conditions[] = "p_l = '$part_pl_to'";
                        }

                        if ($part_subline_from && $part_subline_to) {
                            $conditions[] = "part_subline BETWEEN '$part_subline_from' AND '$part_subline_to'";
                        } elseif ($part_subline_from) {
                            $conditions[] = "part_subline = '$part_subline_from'";
                        } elseif ($part_subline_to) {
                            $conditions[] = "part_subline = '$part_subline_to'";
                        }

                        if ($part_class_from && $part_class_to) {
                            $conditions[] = "part_class BETWEEN '$part_class_from' AND '$part_class_to'";
                        } elseif ($part_class_from) {
                            $conditions[] = "part_class = '$part_class_from'";
                        } elseif ($part_class_to) {
                            $conditions[] = "part_class = '$part_class_to'";
                        }

                        if ($part_category_from && $part_category_to) {
                            $conditions[] = "part_category BETWEEN '$part_category_from' AND '$part_category_to'";
                        } elseif ($part_category_from) {
                            $conditions[] = "part_category = '$part_category_from'";
                        } elseif ($part_category_to) {
                            $conditions[] = "part_category = '$part_category_to'";
                        }

                        if ($byPartFrom && $byPartTo) {
                            $conditions[] = "part_number BETWEEN '$byPartFrom' AND '$byPartTo'";
                        } elseif ($byPartFrom) {
                            $conditions[] = "part_number = '$byPartFrom'";
                        } elseif ($byPartTo) {
                            $conditions[] = "part_number = '$byPartTo'";
                        }

                        // Combine conditions and append to the query
                        if (!empty($conditions)) {
                            $query .= " AND " . implode(" AND ", $conditions);
                        }
                    }
                }
                // print_r($query);

                // Execute distinct count query
                if ($by_bin_or_part == 1) {

                    $query .= " Order by part_number ASC";
                } else {
                    $query .= " Order by Bin ASC";
                }
                $result_batch_bin_data = $db->gData($query);



                $values = array_map(function ($item) {
                    return $item['BinQty'];
                }, $result_batch_bin_data);

                $values                = array_values($values);
                $totalPartType         = count($values);

                // if ($by_bin_or_part == 0) {

                //     $totalPartNumbers = array_sum($values);
                // } else {
                //     $totalPartNumbers = $totalPartType;
                // }

                $totalPartNumbers = array_sum($values);
                if (
                    !empty($result_batch_bin_data) && is_array($result_batch_bin_data)
                ) {
                    foreach ($result_batch_bin_data as $row) {
                        $result[] = $row;
                    }
                } else {
                    $result = []; // Initialize as empty array if no data
                }


                $batch_bin_data = [
                    'bins'                => array_values(array_unique(array_map(function ($item) {
                        return $item['Bin'];
                    }, $result_batch_bin_data))),
                    'bin_and_their_parts' => array_values($result_batch_bin_data),
                ];


                // Prepare the final response with counts and data

                $response = [
                    'inventoryData'    => $result,
                    'distinctBins'     => count($batch_bin_data['bins']),
                    'totalPartNumbers' => $totalPartNumbers,
                    'totalPartType'    => $totalPartType,

                    // 'query' => $query,
                ];

                header('Content-Type: application/json');
                echo json_encode($response);
                break;
            }









        case "fetchPartData": {
                $part_pl_from          = setRData($reqdata, 'byPartPLFrom', "");
                $part_pl_to            = setRData($reqdata, 'byPartPLTo', "");
                $part_subline_from     = setRData($reqdata, 'byPartSubLineFrom', "");
                $part_subline_to       = setRData($reqdata, 'byPartSubLineTo', "");
                $part_class_from       = setRData($reqdata, 'byPartProductClassFrom', "");
                $part_class_to         = setRData($reqdata, 'byPartProductClassTo', "");
                $part_category_from    = setRData($reqdata, 'byPartPartCategoryFrom', "");
                $part_category_to      = setRData($reqdata, 'byPartPartCategoryTo', "");
                $is_by_bin             = setRData($reqdata, 'is_by_bin', "");
                $byPartFrom = setRData($reqdata, 'byPartFrom', "");
                $byPartTo = setRData($reqdata, 'byPartTo', "");
                $result                = array();
                $conditions            = [];

                // Add conditions dynamically based on user input
                if ($part_pl_from && $part_pl_to) {
                    $conditions[] = "p_l BETWEEN '$part_pl_from' AND '$part_pl_to'";
                } elseif ($part_pl_from) {
                    $conditions[] = "p_l = '$part_pl_from'";
                } elseif ($part_pl_to) {
                    $conditions[] = "p_l = '$part_pl_to'";
                }

                if ($part_subline_from && $part_subline_to) {
                    $conditions[] = "part_subline BETWEEN '$part_subline_from' AND '$part_subline_to'";
                } elseif ($part_subline_from) {
                    $conditions[] = "part_subline = '$part_subline_from'";
                } elseif ($part_subline_to) {
                    $conditions[] = "part_subline = '$part_subline_to'";
                }

                if ($part_class_from && $part_class_to) {
                    $conditions[] = "part_class BETWEEN '$part_class_from' AND '$part_class_to'";
                } elseif ($part_class_from) {
                    $conditions[] = "part_class = '$part_class_from'";
                } elseif ($part_class_to) {
                    $conditions[] = "part_class = '$part_class_to'";
                }

                if ($part_category_from && $part_category_to) {
                    $conditions[] = "part_category BETWEEN '$part_category_from' AND '$part_category_to'";
                } elseif ($part_category_from) {
                    $conditions[] = "part_category = '$part_category_from'";
                } elseif ($part_category_to) {
                    $conditions[] = "part_category = '$part_category_to'";
                }
                if ($byPartFrom && $byPartTo) {
                    $conditions[] = "part_number BETWEEN '$byPartFrom' AND '$byPartTo'";
                } elseif ($byPartFrom) {
                    $conditions[] = "part_number = '$byPartFrom'";
                } elseif ($byPartTo) {
                    $conditions[] = "part_number = '$byPartTo'";
                }

                // Construct the WHERE clause dynamically
                $whereClause = implode(" AND ", $conditions);

                $query = "SELECT p.p_l, p.part_number, p.part_desc, p.unit_of_measure, p.part_seq_num, p.part_subline, p.part_category, p.part_group, p.part_class, p.shadow_number, l.whs_location, l.whs_code, l.whs_qty, l.whs_uom, l.whs_alloc 
                          FROM 
                          WHSEBINS D
                            JOIN WHSELOC l ON D.wb_location = l.whs_location
                            JOIN PARTS p ON l.whs_shadow = p.shadow_number
                        --   PARTS p 
                        --   JOIN WHSELOC l ON l.whs_shadow = p.shadow_number 
                          WHERE l.whs_qty > 0";

                if (!empty($whereClause)) {
                    $query .= " AND " . $whereClause;
                }

                $result_batch_bin_data = $db->gData($query);

                $values = array_map(function ($item) {
                    return $item['part_number'];
                }, $result_batch_bin_data);
                $values = array_values($values);
                sort($values);
                $totalPartType = count($values);


                if (!empty($result_batch_bin_data) && is_array($result_batch_bin_data)) {
                    foreach ($result_batch_bin_data as $row) {
                        $result[] = $row;
                    }
                } else {
                    $result = [];
                }

                $batch_bin_data = [
                    'bins' => array_values(array_unique(array_map(function ($item) {
                        return $item['whs_location'];
                    }, $result_batch_bin_data))),
                    'bin_and_their_parts' => array_values($result_batch_bin_data),
                ];

                $response = [
                    'inventoryData' => $result,
                    'distinctBins' => count($batch_bin_data['bins']),
                    'totalPartNumbers' => $totalPartType,
                    'totalPartType' => $totalPartType,
                ];

                header('Content-Type: application/json');
                echo json_encode($response);
                break;
            }





        case "fetchBinDataForView": {

                // ---------------------- inputs ----------------------
                $wb_zone   = setRData($reqdata, 'zone', "");
                $byBinFrom = setRData($reqdata, 'byBinFrom', "");
                $byBinTo   = setRData($reqdata, 'byBinTo', "");
                $aisle     = setRData($reqdata, 'aisle', "");
                $section   = setRData($reqdata, 'section', "");
                $count_num = setRData($reqdata, 'count_num', "");
                $company   = setRData($reqdata, 'company', 1);
                $is_by_bin = setRData($reqdata, 'is_by_bin', "");
                $fetchOnlyRecount = setRData($reqdata, 'fetchOnlyRecount', "");

                // other part filters
                $part_pl_from       = setRData($reqdata, 'byPartPLFrom', "");
                $part_pl_to         = setRData($reqdata, 'byPartPLTo', "");
                $part_subline_from  = setRData($reqdata, 'byPartSubLineFrom', "");
                $part_subline_to    = setRData($reqdata, 'byPartSubLineTo', "");
                $part_class_from    = setRData($reqdata, 'byPartProductClassFrom', "");
                $part_class_to      = setRData($reqdata, 'byPartProductClassTo', "");
                $part_category_from = setRData($reqdata, 'byPartPartCategoryFrom', "");
                $part_category_to   = setRData($reqdata, 'byPartPartCategoryTo', "");
                $byPartFrom         = setRData($reqdata, 'byPartFrom', "");
                $byPartTo           = setRData($reqdata, 'byPartTo', "");

                // sanitize critical numeric
                $count_num = intval($count_num);
                $company   = intval($company);

                $result = array();

                // ---------- fetch batch once ----------
                $batch = array();
                if ($count_num) {
                    $batchRaw = $db->gData("SELECT * FROM INV_BATCH WHERE count_num = '" . addslashes($count_num) . "' LIMIT 1");
                    if (is_array($batchRaw) && isset($batchRaw[0])) $batch = $batchRaw[0];
                }

                // ---------- onlyRecount join (if requested) ----------
                $onlyRecountJoin = "";
                if ($batch && !$fetchOnlyRecount) {
                    // Keep this a join so rows filter to recount-only when required
                    $onlyRecountJoin = " JOIN INV_SCAN_Recount iv ON iv.shadow = p.shadow_number 
                             AND iv.count_num = '" . addslashes($count_num) . "' 
                             AND iv.recount_flag = 1 
                             AND iv.is_approved = 0 
                             AND iv.whse_loc = isp.wb_location ";
                }

                // ---------- Prepare partsCount derived join (we will use aggregated INV_SCAN table instead) ----------
                // We'll create derived tables below; no per-row correlated SUMs.

                // ---------- Build WHERE conditions (base) ----------
                $where = " WHERE p_l LIKE '%' 
                AND ms_shadow = p.shadow_number 
                AND ms_company = 1
                AND whs_company = '" . addslashes($company) . "' 
                AND whs_qty > 0 
                AND inv_batch_id = '" . addslashes($count_num) . "' ";

                // additional filters if batch exists and batch.by_bin_or_part false
                if ($batch && !($batch['by_bin_or_part'])) {
                    if (!empty($batch['byBinFrom']) && !empty($batch['byBinTo'])) {
                        $where .= " AND (whs_location BETWEEN '" . addslashes($batch['byBinFrom']) . "' AND '" . addslashes($batch['byBinTo']) . "') ";
                    } elseif (!empty($batch['byBinZone'])) {
                        $where .= " AND wb_zone = '" . addslashes($batch['byBinZone']) . "' ";
                    }
                } elseif ($batch && $batch['by_bin_or_part']) {
                    // by_bin_or_part==1: excel upload or PL ranges
                    $inv_scheduler_id_batch = isset($batch['inv_scheduler_id']) ? $batch['inv_scheduler_id'] : '';
                    $is_excel_upload_value = 0;
                    if ($inv_scheduler_id_batch) {
                        $tmp = $db->gData("SELECT s.is_excel_upload FROM INV_Scheduler s LEFT JOIN INV_BATCH b ON s.count_num = b.inv_scheduler_id WHERE b.inv_scheduler_id = '" . addslashes($inv_scheduler_id_batch) . "' LIMIT 1");
                        if (is_array($tmp) && isset($tmp[0]['is_excel_upload'])) $is_excel_upload_value = intval($tmp[0]['is_excel_upload']);
                    }

                    if ($is_excel_upload_value == 1) {
                        if (!empty($batch['byPartPLList'])) {
                            // NB: avoid anonymous functions for PHP 5.1 — explode then clean via loop
                            $pl_list_raw = explode(',', $batch['byPartPLList']);
                            $pl_list_clean = array();
                            for ($i = 0; $i < count($pl_list_raw); $i++) {
                                $v = trim($pl_list_raw[$i]);
                                if ($v !== "") $pl_list_clean[] = addslashes($v);
                            }
                            if (!empty($pl_list_clean)) {
                                $where .= " AND p_l IN ('" . implode("','", $pl_list_clean) . "') ";
                            }
                        }
                    } else {
                        if (!empty($batch['byPartPLFrom']) || !empty($batch['byPartPLTo'])) {
                            if (!empty($batch['byPartPLFrom']) && !empty($batch['byPartPLTo'])) {
                                $where .= " AND (p_l BETWEEN '" . addslashes($batch['byPartPLFrom']) . "' AND '" . addslashes($batch['byPartPLTo']) . "') ";
                            } elseif (!empty($batch['byPartPLFrom'])) {
                                $where .= " AND p_l = '" . addslashes($batch['byPartPLFrom']) . "' ";
                            } elseif (!empty($batch['byPartPLTo'])) {
                                $where .= " AND p_l = '" . addslashes($batch['byPartPLTo']) . "' ";
                            }
                        }
                    }

                    // other batch filters (ranges etc) - kept as your logic
                    if (!empty($batch['byPartPartCategoryFrom']) || !empty($batch['byPartPartCategoryTo'])) {
                        if (!empty($batch['byPartPartCategoryFrom']) && !empty($batch['byPartPartCategoryTo'])) {
                            $where .= " AND (part_category BETWEEN '" . addslashes($batch['byPartPartCategoryFrom']) . "' AND '" . addslashes($batch['byPartPartCategoryTo']) . "') ";
                        } elseif (!empty($batch['byPartPartCategoryFrom'])) {
                            $where .= " AND part_category = '" . addslashes($batch['byPartPartCategoryFrom']) . "' ";
                        } elseif (!empty($batch['byPartPartCategoryTo'])) {
                            $where .= " AND part_category = '" . addslashes($batch['byPartPartCategoryTo']) . "' ";
                        }
                    }
                    if (!empty($batch['byPartProductClassFrom']) || !empty($batch['byPartProductClassTo'])) {
                        if (!empty($batch['byPartProductClassFrom']) && !empty($batch['byPartProductClassTo'])) {
                            $where .= " AND (part_class BETWEEN '" . addslashes($batch['byPartProductClassFrom']) . "' AND '" . addslashes($batch['byPartProductClassTo']) . "') ";
                        } elseif (!empty($batch['byPartProductClassFrom'])) {
                            $where .= " AND part_class = '" . addslashes($batch['byPartProductClassFrom']) . "' ";
                        } elseif (!empty($batch['byPartProductClassTo'])) {
                            $where .= " AND part_class = '" . addslashes($batch['byPartProductClassTo']) . "' ";
                        }
                    }
                    if (!empty($batch['byPartSubLineFrom']) || !empty($batch['byPartSubLineTo'])) {
                        if (!empty($batch['byPartSubLineFrom']) && !empty($batch['byPartSubLineTo'])) {
                            $where .= " AND (part_subline BETWEEN '" . addslashes($batch['byPartSubLineFrom']) . "' AND '" . addslashes($batch['byPartSubLineTo']) . "') ";
                        } elseif (!empty($batch['byPartSubLineFrom'])) {
                            $where .= " AND part_subline = '" . addslashes($batch['byPartSubLineFrom']) . "' ";
                        } elseif (!empty($batch['byPartSubLineTo'])) {
                            $where .= " AND part_subline = '" . addslashes($batch['byPartSubLineTo']) . "' ";
                        }
                    }
                    if (!empty($batch['byPartFrom']) && !empty($batch['byPartTo'])) {
                        if (is_numeric($batch['byPartFrom']) && is_numeric($batch['byPartTo'])) {
                            $where .= " AND (CAST(SUBSTRING_INDEX(p.part_number, 'S', 1) AS UNSIGNED) BETWEEN " . intval($batch['byPartFrom']) . " AND " . intval($batch['byPartTo']) . ") ";
                        } else {
                            $where .= " AND (p.part_number BETWEEN '" . addslashes($batch['byPartFrom']) . "' AND '" . addslashes($batch['byPartTo']) . "') ";
                        }
                    }
                } else {
                    // not batch - apply request-level filters
                    if ($is_by_bin) {
                        $conds = array();
                        if (!empty($byBinFrom) && !empty($byBinTo)) {
                            $conds[] = "(whs_location BETWEEN '" . addslashes($byBinFrom) . "' AND '" . addslashes($byBinTo) . "')";
                        }
                        if (!empty($wb_zone))    $conds[] = "wb_zone = '" . addslashes($wb_zone) . "'";
                        if (!empty($aisle))      $conds[] = "wb_aisle = '" . addslashes($aisle) . "'";
                        if (!empty($section))    $conds[] = "wb_section = '" . addslashes($section) . "'";
                        if (!empty($conds)) $where .= " AND " . implode(" AND ", $conds);
                    } else {
                        $conds = array();
                        if ($part_pl_from && $part_pl_to) {
                            $conds[] = "p_l BETWEEN '" . addslashes($part_pl_from) . "' AND '" . addslashes($part_pl_to) . "'";
                        } elseif ($part_pl_from) {
                            $conds[] = "p_l = '" . addslashes($part_pl_from) . "'";
                        } elseif ($part_pl_to) {
                            $conds[] = "p_l = '" . addslashes($part_pl_to) . "'";
                        }
                        if ($part_subline_from && $part_subline_to) {
                            $conds[] = "part_subline BETWEEN '" . addslashes($part_subline_from) . "' AND '" . addslashes($part_subline_to) . "'";
                        } elseif ($part_subline_from) {
                            $conds[] = "part_subline = '" . addslashes($part_subline_from) . "'";
                        } elseif ($part_subline_to) {
                            $conds[] = "part_subline = '" . addslashes($part_subline_to) . "'";
                        }
                        if ($part_class_from && $part_class_to) {
                            $conds[] = "part_class BETWEEN '" . addslashes($part_class_from) . "' AND '" . addslashes($part_class_to) . "'";
                        } elseif ($part_class_from) {
                            $conds[] = "part_class = '" . addslashes($part_class_from) . "'";
                        } elseif ($part_class_to) {
                            $conds[] = "part_class = '" . addslashes($part_class_to) . "'";
                        }
                        if ($part_category_from && $part_category_to) {
                            $conds[] = "part_category BETWEEN '" . addslashes($part_category_from) . "' AND '" . addslashes($part_category_to) . "'";
                        } elseif ($part_category_from) {
                            $conds[] = "part_category = '" . addslashes($part_category_from) . "'";
                        } elseif ($part_category_to) {
                            $conds[] = "part_category = '" . addslashes($part_category_to) . "'";
                        }
                        if ($byPartFrom && $byPartTo) {
                            $conds[] = "part_number BETWEEN '" . addslashes($byPartFrom) . "' AND '" . addslashes($byPartTo) . "'";
                        } elseif ($byPartFrom) {
                            $conds[] = "part_number = '" . addslashes($byPartFrom) . "'";
                        } elseif ($byPartTo) {
                            $conds[] = "part_number = '" . addslashes($byPartTo) . "'";
                        }
                        if (!empty($conds)) $where .= " AND " . implode(" AND ", $conds);
                    }
                }

                // ---------- Derived aggregated subqueries as inline views to avoid per-row correlated subselects ----------
                // scan_agg: SUM(qty) from INV_SCAN per shadow+whse_loc+count_num, also max(new_recount_qty), max(recount_flag)
                $scanAgg = " (SELECT ii.shadow, ii.whse_loc, ii.count_num,
                         COALESCE(SUM(ii.qty),0) AS scan_sum_qty,
                         COALESCE(MAX(ii.new_recount_qty),0) AS max_new_recount_qty,
                         COALESCE(MAX(ii.recount_flag),0) AS max_recount_flag
                  FROM INV_SCAN ii
                  WHERE ii.count_num = '" . addslashes($count_num) . "'
                  GROUP BY ii.shadow, ii.whse_loc, ii.count_num
                ) AS scan_agg ";

                // recount_agg: SUM(old_qty) and LAST(old_qty) (approx by MAX(id) trick if id present) from INV_SCAN_Recount
                // We'll take SUM and MAX(id) then join back to get last old_qty if needed
                $recountAgg = " (SELECT rr.shadow, rr.whse_loc, rr.count_num,
                           COALESCE(SUM(rr.old_qty),0) AS recount_sum_old_qty,
                           COALESCE(MAX(rr.id),0) AS last_recount_id
                    FROM INV_SCAN_Recount rr
                    WHERE rr.count_num = '" . addslashes($count_num) . "'
                    GROUP BY rr.shadow, rr.whse_loc, rr.count_num
                   ) AS recount_agg ";

                // Build main query with joins (note: use LEFT JOIN so non-scanned rows still appear)
                $query = "SELECT
                p_l AS PL,
                inv_batch_id,
                p.part_number AS PartNumber,
                part_desc AS PartDesc,
                unit_of_measure AS UOM,
                COALESCE(w.qty_avail,0) AS Avail,
                COALESCE(w.qty_alloc,0) AS OnPick,
                whs_code AS BinType,
                isp.wb_location AS Bin,
                COALESCE(isp.qty,0) AS BinQty,
                whs_alloc AS BinOnPick,
                whs_uom AS BinUOM,
                part_class,
                part_category,
                p.shadow_number,
                p.cost AS cost,
                iscan1.is_approved AS is_approved,
                iscan1.count_status AS count_status,
                COALESCE(recount_agg.recount_sum_old_qty, 0) AS OldQty,
                COALESCE((SELECT rr.old_qty FROM INV_SCAN_Recount rr WHERE rr.id = recount_agg.last_recount_id LIMIT 1), 0) AS OldQty1,
                COALESCE(scan_agg.scan_sum_qty, 0) AS PartsCount,
                (SELECT iv1.recount_flag FROM INV_SCAN iv1 WHERE iv1.shadow = p.shadow_number AND iv1.count_num = '" . addslashes($count_num) . "' AND iv1.whse_loc = isp.wb_location LIMIT 1) AS recount_flag,
                COALESCE(scan_agg.scan_sum_qty,0) - COALESCE(isp.qty,0) AS variance,
                scan_agg.max_new_recount_qty AS new_recount_qty,
                scan_agg.max_recount_flag AS scan_recount_flag
              FROM inv_schedule_parts isp
              LEFT JOIN WHSEBINS D ON isp.wb_location = D.wb_location
              LEFT JOIN WHSELOC l ON isp.wb_location = l.whs_location
              INNER JOIN PARTS p ON p.part_number = isp.part_number AND p.shadow_number = isp.shadow_number
              LEFT JOIN INV_SCAN iscan1 ON iscan1.shadow = isp.shadow_number AND iscan1.count_num = '" . addslashes($count_num) . "'
              LEFT JOIN WHSEQTY w ON isp.shadow_number = w.ms_shadow
              LEFT JOIN " . $scanAgg . " ON scan_agg.shadow = p.shadow_number AND scan_agg.whse_loc = isp.wb_location
              LEFT JOIN " . $recountAgg . " ON recount_agg.shadow = p.shadow_number AND recount_agg.whse_loc = isp.wb_location
              " . $onlyRecountJoin . "
              " . $where . "
              GROUP BY
                p_l, inv_batch_id, p.part_number, part_desc, unit_of_measure, isp.wb_location, part_class, part_category, p.shadow_number
             ";

                // ordering
                if ($is_by_bin == 1) {
                    $query .= " ORDER BY p.part_number ASC ";
                } else {
                    $query .= " ORDER BY Bin ASC ";
                }

                // ---------- Execute the main query (this returns grouped rows) ----------
                $result_batch_bin_data = $db->gData($query);

                // ---------- Lightweight aggregate single-row queries for summary counts (fast) ----------
                // 1) distinct bins
                $distinctBins_query = "SELECT COUNT(DISTINCT wb_location) AS distinctBins FROM inv_schedule_parts WHERE inv_batch_id = '" . addslashes($count_num) . "';";
                $distinctBins_qres = $db->gData($distinctBins_query);
                $distinctBins = 0;
                if (is_array($distinctBins_qres) && isset($distinctBins_qres[1]['distinctBins'])) {
                    $distinctBins = intval($distinctBins_qres[1]['distinctBins']);
                }

                // 2) totalPartNumbers => sum of qty across batch
                $totalPartNumbers_query = "SELECT SUM(qty) AS total_qty FROM inv_schedule_parts WHERE inv_batch_id = '" . addslashes($count_num) . "';";
                $totalPartNumbers_qres = $db->gData($totalPartNumbers_query);
                $totalPartNumbers = 0;
                if (is_array($totalPartNumbers_qres) && isset($totalPartNumbers_qres[1]['total_qty'])) {
                    // convert to int (handle NULL)
                    $totalPartNumbers = intval($totalPartNumbers_qres[1]['total_qty']);
                }

                // 3) totalPartType => count distinct (part_number,shadow,wb_location)
                $totalPartType_query = "SELECT COUNT(DISTINCT CONCAT(part_number, '-', shadow_number, '-', wb_location)) AS totalPartType FROM inv_schedule_parts WHERE inv_batch_id = '" . addslashes($count_num) . "';";
                $totalPartType_qres = $db->gData($totalPartType_query);
                $totalPartType = 0;
                if (is_array($totalPartType_qres) && isset($totalPartType_qres[1]['totalPartType'])) {
                    $totalPartType = intval($totalPartType_qres[1]['totalPartType']);
                }

                // ---------- Normalize result rows into $result (PHP 5.1 friendly) ----------
                $result = [];

                if (is_array($result_batch_bin_data) && !empty($result_batch_bin_data)) {
                    foreach ($result_batch_bin_data as $row) {

                        // skip null or empty rows
                        if (!is_array($row)) {
                            continue;
                        }

                        // ensure numeric conversions
                        foreach (['BinQty', 'PartsCount', 'OldQty', 'OldQty1', 'variance'] as $key) {
                            if (isset($row[$key])) {
                                $row[$key] = (int)$row[$key];
                            }
                        }

                        $result[] = $row;
                    }
                }


                // bins list and bin_and_their_parts
                $bins = [];

                foreach ($result as $r) {
                    if (!is_array($r)) continue;

                    $b = isset($r['Bin']) ? trim($r['Bin']) : 'NONE';
                    if (!in_array($b, $bins)) {
                        $bins[] = $b;
                    }
                }


                $batch_bin_data = array(
                    'bins' => $bins,
                    'bin_and_their_parts' => $result
                );

                // ---------- final response ----------
                $response = array(
                    'inventoryData'    => $result,
                    'distinctBins'     => $distinctBins,
                    'totalPartNumbers' => $totalPartNumbers,
                    'totalPartType'    => $totalPartType,
                    // optional: include query for debugging (disable in production)
                    // 'query' => $query,
                );

                header('Content-Type: application/json');
                echo json_encode($response);

                break;
            }








        case "fetchBinDataForReviewTable": {

                $page = isset($reqdata['page']) ? intval($reqdata['page']) : 1;
                $size = isset($reqdata['size']) ? intval($reqdata['size']) : 10;
                $offset = ($page - 1) * $size;

                $wb_zone   = setRData($reqdata, 'zone', "");
                $byBinFrom = setRData($reqdata, 'byBinFrom', "");
                $byBinTo   = setRData($reqdata, 'byBinTo', "");
                $aisle     = setRData($reqdata, 'aisle', "");
                $section   = setRData($reqdata, 'section', "");
                $count_num = setRData($reqdata, 'count_num', "");
                $company   = setRData($reqdata, 'company', 1);
                $part_class    = setRData($reqdata, 'byPartProductClass', "");
                $part_category = setRData($reqdata, 'byPartPartCategory', "");
                $part_from     = setRData($reqdata, 'byPartFrom', "");
                $part_to       = setRData($reqdata, 'byPartTo', "");
                $is_by_bin        = setRData($reqdata, 'is_by_bin', "");
                $fetchOnlyRecount = setRData($reqdata, 'fetchOnlyRecount', "");

                $part_pl_from          = setRData($reqdata, 'byPartPLFrom', "");
                $part_pl_to            = setRData($reqdata, 'byPartPLTo', "");
                $pl_list               = setRData($reqdata, 'byPartPLList', ""); // <- New input

                $part_subline_from     = setRData($reqdata, 'byPartSubLineFrom', "");
                $part_subline_to       = setRData($reqdata, 'byPartSubLineTo', "");
                $part_class_from       = setRData($reqdata, 'byPartProductClassFrom', "");
                $part_class_to         = setRData($reqdata, 'byPartProductClassTo', "");
                $part_category_from    = setRData($reqdata, 'byPartPartCategoryFrom', "");
                $part_category_to      = setRData($reqdata, 'byPartPartCategoryTo', "");
                $byPartFrom = setRData($reqdata, 'byPartFrom', "");
                $byPartTo = setRData($reqdata, 'byPartTo', "");
                $by_bin_or_part = setRData($reqdata, 'by_bin_or_part', "");
                $showVarianceOnly = setRData($reqdata, 'showVarianceOnly', false);
                $filters = isset($reqdata['filters']) ? $reqdata['filters'] : [];
                $sorters = isset($reqdata['sorters']) ? $reqdata['sorters'] : [];

                // by part process code
                $result = array();

                // fetch batch (if count_num provided)
                $batch = !empty($count_num) ? $db->gData("select * from INV_BATCH where count_num='$count_num'") : [];
                $batch = !empty($batch) ? current($batch) : null;

                $onlyRecountQuery = "";
                // NOTE: keep original logic but check intent — you might want ($batch && $fetchOnlyRecount) instead
                if ($batch && !$fetchOnlyRecount) {
                    $onlyRecountQuery = " INNER JOIN INV_SCAN_Recount iv ON iv.shadow = isp.shadow_number AND iv.count_num='$count_num' AND iv.recount_flag=1 AND iv.is_approved = 0 AND iv.whse_loc=whs_location";
                }

                $partsCountQuery = "";
                if ($batch) {
                    if ($batch['by_bin_or_part'] == 1) {
                        $partsCountQuery = "COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 AND ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,";
                    } else {
                        $partsCountQuery = "COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 OR ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,";
                    }
                }

                $partsCountQueryForInsert = "";
                if ($batch) {
                    if ($batch['by_bin_or_part'] == 1) {
                        $partsCountQueryForInsert = "JOIN INV_BATCH bb ON bb.count_num = '$count_num'";
                    } else {
                        $partsCountQueryForInsert = "";
                    }
                }

                // ---------- START SELECT block (as you provided) ----------
                $query = " SELECT
    ib.count_name,
    COALESCE(
    (
        SELECT ii.new_recount_qty
        FROM INV_SCAN ii
        WHERE ii.shadow = p.shadow_number
          AND ii.count_num = '$count_num'
          AND ii.whse_loc = whs_location
        LIMIT 1
    ),
    0
) AS new_recount_qty,
(
    CASE
        WHEN (
            (
                SELECT COALESCE(SUM(ii.old_qty), 0)
                FROM INV_SCAN_Recount ii
                WHERE ii.shadow = p.shadow_number
                  AND ii.count_num = '$count_num'
                  AND ii.whse_loc = whs_location
            ) - COALESCE(isp.qty, 0)
        ) > 0
        THEN
            (
                (
                    SELECT COALESCE(SUM(ii.old_qty), 0)
                    FROM INV_SCAN_Recount ii
                    WHERE ii.shadow = p.shadow_number
                      AND ii.count_num = '$count_num'
                      AND ii.whse_loc = whs_location
                ) - COALESCE(isp.qty, 0)
            )
            -
            COALESCE(
                (
                    SELECT ii.new_recount_qty
                    FROM INV_SCAN ii
                    WHERE ii.shadow = p.shadow_number
                      AND ii.count_num = '$count_num'
                      AND ii.whse_loc = whs_location
                    LIMIT 1
                ),
                0
            )
        WHEN (
            (
                SELECT COALESCE(SUM(ii.old_qty), 0)
                FROM INV_SCAN_Recount ii
                WHERE ii.shadow = p.shadow_number
                  AND ii.count_num = '$count_num'
                  AND ii.whse_loc = whs_location
            ) - COALESCE(isp.qty, 0)
        ) < 0
        THEN
            (
                (
                    SELECT COALESCE(SUM(ii.old_qty), 0)
                    FROM INV_SCAN_Recount ii
                    WHERE ii.shadow = p.shadow_number
                      AND ii.count_num = '$count_num'
                      AND ii.whse_loc = whs_location
                ) - COALESCE(isp.qty, 0)
            )
            +
            COALESCE(
                (
                    SELECT ii.new_recount_qty
                    FROM INV_SCAN ii
                    WHERE ii.shadow = p.shadow_number
                      AND ii.count_num = '$count_num'
                      AND ii.whse_loc = whs_location
                    LIMIT 1
                ),
                0
            )
        ELSE
            0 -
            COALESCE(
                (
                    SELECT ii.new_recount_qty
                    FROM INV_SCAN ii
                    WHERE ii.shadow = p.shadow_number
                      AND ii.count_num = '$count_num'
                      AND ii.whse_loc = whs_location
                    LIMIT 1
                ),
                0
            )
    END
) AS new_variance_field_value
,
    p_l AS PL,
    inv_batch_id,
    p.part_number AS PartNumber,
    part_desc AS PartDesc,
    unit_of_measure AS UOM,
    w.qty_avail AS Avail,
    w.qty_alloc AS OnPick,
    whs_code AS BinType,
    whs_location AS Bin,
    isp.qty AS BinQty,
    whs_alloc AS BinOnPick,
    whs_uom AS BinUOM,
    part_class,
    part_category,
    p.shadow_number,
    p.cost AS cost,
    iscan1.is_approved AS is_approved,
    iscan1.count_status AS count_status,
    iscan1.mark_as_counted AS mark_as_counted,
    COALESCE(
    (SELECT SUM(qty) FROM INV_SCAN_Recount ii WHERE ii.shadow = p.shadow_number AND ii.count_num = '$count_num' AND
    ii.whse_loc = whs_location), 0
    ) AS OldQty,
    COALESCE(
    (SELECT ii.old_qty 
     FROM INV_SCAN_Recount ii
     WHERE ii.shadow = p.shadow_number
       AND ii.count_num = '$count_num'
       AND ii.whse_loc = whs_location
     ORDER BY ii.id DESC
     LIMIT 1),
0) AS OldQty1,
    CASE
    WHEN (
    SELECT COALESCE(SUM(ii.old_qty), 0)
    FROM INV_SCAN_Recount ii
    WHERE ii.shadow = p.shadow_number
    AND ii.count_num = '$count_num'
    AND ii.whse_loc = whs_location
    ) >= 1
    THEN (
    SELECT COALESCE(SUM(ii.old_qty), 0)
    FROM INV_SCAN_Recount ii
    WHERE ii.shadow = p.shadow_number
    AND ii.count_num = '$count_num'
    AND ii.whse_loc = whs_location
    ) - COALESCE(isp.qty, 0)
    ELSE 0
    END AS variance_in_recount,
    CASE
    WHEN EXISTS (
    SELECT 1
    FROM INV_SCAN ii
    WHERE ii.shadow = p.shadow_number
    AND ii.count_num = '$count_num'
    AND ii.whse_loc = whs_location
    LIMIT 1
    ) THEN TRUE
    ELSE FALSE
    END AS is_inv_scan_count_available,
    CASE
    WHEN (
    (SELECT COUNT(*) FROM inv_schedule_parts isp2 WHERE isp2.inv_batch_id = '$count_num')
    =
    (SELECT COUNT(*) FROM INV_SCAN ii2 WHERE ii2.count_num = '$count_num')
    ) THEN TRUE
    ELSE FALSE
    END AS is_finalized_button_enable,

    $partsCountQuery

    (SELECT iv1.recount_flag FROM INV_SCAN iv1 WHERE iv1.shadow = p.shadow_number AND iv1.count_num = '$count_num' AND
    iv1.whse_loc = whs_location LIMIT 1) AS recount_flag,

    COALESCE(
    (
    SELECT SUM(qty)
    FROM INV_SCAN ii
    JOIN INV_BATCH bb ON ii.count_num = bb.count_num
    WHERE ii.shadow = p.shadow_number
    AND (ii.whse_loc = whs_location)
    AND ii.count_num = '$count_num'
    ), 0
    ) - isp.qty AS variance,

CASE 
    WHEN (
        SELECT COALESCE(ii.new_recount_qty, 0)
        FROM INV_SCAN ii
        WHERE ii.shadow = p.shadow_number
          AND ii.count_num = '$count_num'
          AND ii.whse_loc = whs_location
        LIMIT 1
    ) > 0
    THEN 
        CASE 
            WHEN isp.qty = 0 THEN 
                COALESCE(
                    (
                        SELECT ii.new_recount_qty
                        FROM INV_SCAN ii
                        JOIN INV_BATCH bb ON ii.count_num = bb.count_num
                        WHERE ii.shadow = p.shadow_number
                          AND ii.whse_loc = whs_location
                          AND ii.count_num = '$count_num'
                        LIMIT 1
                    ),
                0)
            ELSE
                COALESCE(
                    (
                        SELECT ii.new_recount_qty
                        FROM INV_SCAN ii
                        JOIN INV_BATCH bb ON ii.count_num = bb.count_num
                        WHERE ii.shadow = p.shadow_number
                          AND ii.whse_loc = whs_location
                          AND ii.count_num = '$count_num'
                        LIMIT 1
                    ) - isp.qty,
                0)
        END
END AS new_recount_qty_variance

    FROM inv_schedule_parts isp
    LEFT JOIN WHSELOC l ON isp.wb_location = l.whs_location
    LEFT JOIN WHSEBINS D ON isp.wb_location = D.wb_location
    INNER JOIN PARTS p ON p.part_number = isp.part_number
    AND p.shadow_number = isp.shadow_number
    LEFT JOIN INV_SCAN iscan1 ON iscan1.shadow = isp.shadow_number
    AND iscan1.count_num = '$count_num'
    LEFT JOIN WHSEQTY w ON isp.shadow_number = w.ms_shadow
    LEFT JOIN INV_BATCH ib ON ib.count_num = '$count_num'   
    $partsCountQueryForInsert
    $onlyRecountQuery
    WHERE p_l LIKE '%' AND ms_shadow = p.shadow_number AND ms_company = 1
    AND (w.qty_avail <> 0 OR w.qty_alloc <> 0 OR isp.qty >= 0 OR whs_alloc <> 0)
   AND whs_company = '$company' AND isp.qty >= 0 AND inv_batch_id='$count_num'
    ";

                // ---------- Append extra batch filters (bins/parts etc) ----------
                if ($batch) {
                    if (!($batch['by_bin_or_part'])) {
                        if ($batch['byBinFrom'] && $batch['byBinTo']) {
                            $query .= "  AND (whs_location BETWEEN '{$batch['byBinFrom']}' AND '{$batch['byBinTo']}')";
                        } else if ($batch['byBinZone']) {
                            $query .= "  AND wb_zone = '{$batch['byBinZone']}'";
                        }
                    } else {
                        // excel upload logic / p_l checks
                        $inv_scheduler_id_batch = $batch['inv_scheduler_id'];
                        $is_excel_upload_query = "SELECT s.is_excel_upload FROM INV_Scheduler s 
                        LEFT JOIN INV_BATCH b ON s.count_num = b.inv_scheduler_id 
                        WHERE b.inv_scheduler_id='$inv_scheduler_id_batch'";
                        $is_excel_upload_query1 = $db->gData($is_excel_upload_query);
                        // robust index check
                        $is_excel_upload_value = null;
                        if (is_array($is_excel_upload_query1) && isset($is_excel_upload_query1[0]['is_excel_upload'])) {
                            $is_excel_upload_value = $is_excel_upload_query1[0]['is_excel_upload'];
                        } elseif (isset($is_excel_upload_query1[1]['is_excel_upload'])) {
                            $is_excel_upload_value = $is_excel_upload_query1[1]['is_excel_upload'];
                        }

                        if ($is_excel_upload_value == 1) {
                            if ($batch['byPartPLList']) {
                                $pl_list = explode(',', $batch['byPartPLList']);
                                $pl_list = array_map('trim', $pl_list);
                                $query .= " AND p_l IN ('" . implode("', '", array_map('addslashes', $pl_list)) . "')";
                            }
                        } else {
                            if (!empty($batch['byPartPLFrom']) || !empty($batch['byPartPLTo'])) {
                                if (!empty($batch['byPartPLFrom']) && !empty($batch['byPartPLTo'])) {
                                    $query .= " AND (p_l BETWEEN '{$batch['byPartPLFrom']}' AND '{$batch['byPartPLTo']}')";
                                } elseif (!empty($batch['byPartPLFrom'])) {
                                    $query .= " AND p_l = '{$batch['byPartPLFrom']}'";
                                } elseif (!empty($batch['byPartPLTo'])) {
                                    $query .= " AND p_l = '{$batch['byPartPLTo']}'";
                                }
                            }
                        }

                        // byPartPartCategoryFrom/To
                        if (!empty($batch['byPartPartCategoryFrom']) || !empty($batch['byPartPartCategoryTo'])) {
                            if (!empty($batch['byPartPartCategoryFrom']) && !empty($batch['byPartPartCategoryTo'])) {
                                $query .= " AND (part_category BETWEEN '{$batch['byPartPartCategoryFrom']}' AND '{$batch['byPartPartCategoryTo']}')";
                            } elseif (!empty($batch['byPartPartCategoryFrom'])) {
                                $query .= " AND part_category = '{$batch['byPartPartCategoryFrom']}'";
                            } elseif (!empty($batch['byPartPartCategoryTo'])) {
                                $query .= " AND part_category = '{$batch['byPartPartCategoryTo']}'";
                            }
                        }

                        // byPartProductClassFrom/To
                        if (!empty($batch['byPartProductClassFrom']) || !empty($batch['byPartProductClassTo'])) {
                            if (!empty($batch['byPartProductClassFrom']) && !empty($batch['byPartProductClassTo'])) {
                                $query .= " AND (part_class BETWEEN '{$batch['byPartProductClassFrom']}' AND '{$batch['byPartProductClassTo']}')";
                            } elseif (!empty($batch['byPartProductClassFrom'])) {
                                $query .= " AND part_class = '{$batch['byPartProductClassFrom']}'";
                            } elseif (!empty($batch['byPartProductClassTo'])) {
                                $query .= " AND part_class = '{$batch['byPartProductClassTo']}'";
                            }
                        }

                        // byPartSubLineFrom/To
                        if (!empty($batch['byPartSubLineFrom']) || !empty($batch['byPartSubLineTo'])) {
                            if (!empty($batch['byPartSubLineFrom']) && !empty($batch['byPartSubLineTo'])) {
                                $query .= " AND (part_subline BETWEEN '{$batch['byPartSubLineFrom']}' AND '{$batch['byPartSubLineTo']}')";
                            } elseif (!empty($batch['byPartSubLineFrom'])) {
                                $query .= " AND part_subline = '{$batch['byPartSubLineFrom']}'";
                            } elseif (!empty($batch['byPartSubLineTo'])) {
                                $query .= " AND part_subline = '{$batch['byPartSubLineTo']}'";
                            }
                        }

                        // byPartFrom/To (special handling for numeric part numbers)
                        if (!empty($batch['byPartFrom']) && !empty($batch['byPartTo'])) {
                            if (is_numeric($batch['byPartFrom']) && is_numeric($batch['byPartTo'])) {
                                $query .= " AND (CAST(SUBSTRING_INDEX(p.part_number, 'S', 1) AS UNSIGNED)
                                             BETWEEN " . (int)$batch['byPartFrom'] . " 
                                             AND " . (int)$batch['byPartTo'] . ")";
                            } else {
                                $query .= " AND (p.part_number BETWEEN '" . addslashes($batch['byPartFrom']) . "' 
                                             AND '" . addslashes($batch['byPartTo']) . "')";
                            }
                        }
                    }
                } else {
                    // when no batch, apply request-level filters (by_bin or by_part)
                    if ($is_by_bin) {
                        $conditions = [];
                        if (!empty($byBinFrom) && !empty($byBinTo)) {
                            $conditions[] = "(whs_location BETWEEN '" . addslashes($byBinFrom) . "' AND '" . addslashes($byBinTo) . "')";
                        }
                        if (!empty($wb_zone)) {
                            $conditions[] = "wb_zone = '" . addslashes($wb_zone) . "'";
                        }
                        if (!empty($aisle)) {
                            $conditions[] = "wb_aisle = '" . addslashes($aisle) . "'";
                        }
                        if (!empty($section)) {
                            $conditions[] = "wb_section = '" . addslashes($section) . "'";
                        }
                        if (!empty($conditions)) {
                            $query .= " AND " . implode(" AND ", $conditions);
                        }
                    } else {
                        $conditions = [];
                        if ($part_pl_from && $part_pl_to) {
                            $conditions[] = "p_l BETWEEN '" . addslashes($part_pl_from) . "' AND '" . addslashes($part_pl_to) . "'";
                        } elseif ($part_pl_from) {
                            $conditions[] = "p_l = '" . addslashes($part_pl_from) . "'";
                        } elseif ($part_pl_to) {
                            $conditions[] = "p_l = '" . addslashes($part_pl_to) . "'";
                        }
                        if ($part_subline_from && $part_subline_to) {
                            $conditions[] = "part_subline BETWEEN '" . addslashes($part_subline_from) . "' AND '" . addslashes($part_subline_to) . "'";
                        } elseif ($part_subline_from) {
                            $conditions[] = "part_subline = '" . addslashes($part_subline_from) . "'";
                        } elseif ($part_subline_to) {
                            $conditions[] = "part_subline = '" . addslashes($part_subline_to) . "'";
                        }
                        if ($part_class_from && $part_class_to) {
                            $conditions[] = "part_class BETWEEN '" . addslashes($part_class_from) . "' AND '" . addslashes($part_class_to) . "'";
                        } elseif ($part_class_from) {
                            $conditions[] = "part_class = '" . addslashes($part_class_from) . "'";
                        } elseif ($part_class_to) {
                            $conditions[] = "part_class = '" . addslashes($part_class_to) . "'";
                        }
                        if ($part_category_from && $part_category_to) {
                            $conditions[] = "part_category BETWEEN '" . addslashes($part_category_from) . "' AND '" . addslashes($part_category_to) . "'";
                        } elseif ($part_category_from) {
                            $conditions[] = "part_category = '" . addslashes($part_category_from) . "'";
                        } elseif ($part_category_to) {
                            $conditions[] = "part_category = '" . addslashes($part_category_to) . "'";
                        }
                        if ($byPartFrom && $byPartTo) {
                            $conditions[] = "part_number BETWEEN '" . addslashes($byPartFrom) . "' AND '" . addslashes($byPartTo) . "'";
                        } elseif ($byPartFrom) {
                            $conditions[] = "part_number = '" . addslashes($byPartFrom) . "'";
                        } elseif ($byPartTo) {
                            $conditions[] = "part_number = '" . addslashes($byPartTo) . "'";
                        }
                        if (!empty($conditions)) {
                            $query .= " AND " . implode(" AND ", $conditions);
                        }
                    }
                }

                // ----- field map for sorting/filtering (same as you had) -----
                $fieldMap = [
                    "PartNumber"   => "p.part_number",
                    "PartDesc"     => "part_desc",
                    "PL"           => "p_l",
                    "Bin"          => "whs_location",
                    "BinQty"       => "MAX(isp.qty)",        // aggregated, so HAVING
                    "OldQty1"      => "OldQty1",
                    "is_approved"  => "MAX(iscan1.is_approved)",
                    "count_status" => "MAX(iscan1.count_status)",
                    "cost"         => "MAX(p.cost)",         // aggregated
                    "PartsCount"   => "PartsCount",          // alias from SELECT
                    "variance" => "variance",
                    "Host Qty"     => null,
                    "variance_in_recount" => "variance_in_recount",
                ];

                // ---------- Build ORDER BY from sorters ----------
                $orderClauses = [];
                foreach ($sorters as $s) {
                    if (!isset($s['field'], $s['dir'])) continue;
                    $field = $s['field'];
                    $dir = strtoupper($s['dir']) === "DESC" ? "DESC" : "ASC";
                    if (isset($fieldMap[$field]) && $fieldMap[$field] !== null) {
                        $orderClauses[] = $fieldMap[$field] . " " . $dir;
                    }
                }
                $orderBySql = "";
                if (!empty($orderClauses)) {
                    $orderBySql = " ORDER BY " . implode(", ", $orderClauses);
                }

                // ---------- Build WHERE vs HAVING from filters ----------
                $whereClauses = [];
                $havingClauses = [];
                foreach ($filters as $filter) {
                    if (!isset($filter['field'])) continue;
                    $field = $filter['field'];
                    $type = strtolower(isset($filter['type']) ? $filter['type'] : '');
                    $value = isset($filter['value']) ? $filter['value'] : '';

                    if (!isset($fieldMap[$field]) || $fieldMap[$field] === null) continue;

                    $column = $fieldMap[$field];
                    if ($field === "variance") {
                        if ((string)$value === "0") {
                            $condition = "($column <= 0)";
                        } elseif ($type === "like") {
                            $condition = "CAST($column AS CHAR) LIKE '%" . addslashes($value) . "%'";
                        } else {
                            $condition = "$column = " . (int)$value;
                        }
                    } elseif ($type === "like") {
                        $condition = "LOWER($column) LIKE LOWER('%" . addslashes($value) . "%')";
                    } else {
                        $condition = "$column = '" . addslashes($value) . "'";
                    }

                    // aggregated fields → HAVING
                    if (in_array($field, ["BinQty", "PartsCount", "variance", "cost", "OldQty1", "variance_in_recount"])) {
                        $havingClauses[] = $condition;
                    } else {
                        $whereClauses[] = $condition;
                    }
                }

                // Build WHERE string (append to $query BEFORE grouping)
                $whereSQL = $whereClauses ? " AND " . implode(" AND ", $whereClauses) : "";
                if (!empty($whereSQL)) {
                    $query .= $whereSQL; // must be before GROUP BY
                }

                // Append GROUP BY (same as original) then we'll append HAVING (merged)
                $query .= "
        GROUP BY 
        p_l,
        inv_batch_id,
        p.part_number,
        part_desc,
        unit_of_measure,
        whs_location,
        part_class,
        part_category,
        p.shadow_number
    ";

                // Merge showVarianceOnly into having clauses — do not append a second HAVING
                if ($showVarianceOnly) {
                    $showVarCond = "(
            (mark_as_counted = 0 AND PartsCount > 0 AND PartsCount <> MAX(isp.qty))
            OR
            (mark_as_counted = 1 AND PartsCount <> MAX(isp.qty))
        )";
                    $havingClauses[] = $showVarCond;
                }

                $havingSQL = $havingClauses ? " HAVING " . implode(" AND ", $havingClauses) : "";
                if (!empty($havingSQL)) {
                    $query .= $havingSQL;
                }

                // ---------- Final ORDER BY (use Tabulator if present, otherwise default) ----------
                if ($by_bin_or_part == 1) {
                    $defaultOrderBy = " ORDER BY IFNULL(D.wb_picPath, 0), whs_location, p.p_l ";
                } else {
                    $defaultOrderBy = " ORDER BY IFNULL(D.wb_picPath, 0), whs_location, p.p_l ";
                }

                if (!empty($orderBySql)) {
                    $query .= $orderBySql;
                } else {
                    $query .= $defaultOrderBy;
                }

                // ---------- Save full query (without LIMIT) for counting ----------
                $countQuery = $query;
                // Remove ORDER BY from count wrapper (so the DB doesn't choke)
                if (preg_match("/\\bORDER\\s+BY\\b/i", $countQuery)) {
                    $countQuery = preg_replace('/ORDER\s+BY\s+[^)]*$/i', '', $countQuery);
                }

                // ---------- Fetch paginated data (or full if showVarianceOnly requires full) ----------
                if ($showVarianceOnly) {
                    // For variance-only view you intentionally requested full dataset in original code.
                    $query_with_limit = $query; // no LIMIT
                } else {
                    $query_with_limit = $query . " LIMIT {$offset}, {$size}";
                }

                // Execute the selected query (paginated or full)
                $paginated_data = $db->gData($query_with_limit);

                // ---------- Extract BinQty values and compute totals from returned rows ----------
                $values = [];
                if (is_array($paginated_data)) {
                    // paginated_data may be numeric-indexed or associative — normalize later
                    // We'll try to extract BinQty values from returned rows
                    foreach ($paginated_data as $row) {
                        if (is_array($row) && isset($row['BinQty'])) {
                            $values[] = $row['BinQty'];
                        }
                    }
                }
                $values = array_values($values);
                $totalPartType   = count($values);
                $totalPartNumbers = array_sum($values);

                // ---------- Normalize paginated rows into $paginated_rows (your earlier logic) ----------
                $paginated_rows = [];
                if (is_array($paginated_data) && !empty($paginated_data)) {
                    $hasNumeric = false;
                    foreach ($paginated_data as $k => $v) {
                        if (is_int($k)) {
                            $hasNumeric = true;
                            break;
                        }
                    }
                    if (!$hasNumeric) {
                        $isRowLike = false;
                        foreach (array('Bin', 'whs_location', 'BinLocation', 'bin') as $probe) {
                            if (array_key_exists($probe, $paginated_data)) {
                                $isRowLike = true;
                                break;
                            }
                        }
                        if ($isRowLike) {
                            $paginated_rows = array($paginated_data);
                        } else {
                            foreach ($paginated_data as $k => $v) {
                                if (is_int($k) && is_array($v)) $paginated_rows[] = $v;
                            }
                        }
                    } else {
                        foreach ($paginated_data as $v) {
                            if (is_array($v)) $paginated_rows[] = $v;
                        }
                    }
                }

                // ---------------- helper to normalize bin strings (guarded) ----------------
                if (!function_exists('_norm_bin')) {
                    function _norm_bin($s)
                    {
                        if (!is_string($s)) return '';
                        $t = trim($s);
                        $t = preg_replace('/[\\s\\-]+/', '', $t);
                        return strtoupper($t);
                    }
                }

                // ---------------- decide ordered bin sequence --------------------
                // Build ordered_bins from current result set (prefer distinct bins query)
                $ordered_bins = [];
                // try to get distinct bins from a light query rather than scanning full result
                $binsQuery = "
        SELECT DISTINCT COALESCE(NULLIF(TRIM(wb_location), ''), 'NONE') AS bin
        FROM inv_schedule_parts isp
        WHERE inv_batch_id = '" . addslashes($count_num) . "'
        
    ";
                $binRows = $db->gData($binsQuery);
                if (is_array($binRows) && !empty($binRows)) {
                    foreach ($binRows as $r) {
                        if (isset($r['bin'])) $ordered_bins[] = $r['bin'];
                    }
                } else {
                    // fallback: derive from paginated_rows
                    $seen = [];
                    foreach ($paginated_rows as $p) {
                        if (!is_array($p)) continue;
                        $b = '';
                        if (isset($p['Bin'])) $b = trim($p['Bin']);
                        elseif (isset($p['whs_location'])) $b = trim($p['whs_location']);
                        if ($b === '') $b = 'NONE';
                        if (!in_array($b, $seen)) $seen[] = $b;
                    }
                    $ordered_bins = $seen;
                }

                // ---------------- group paginated rows by normalized bin -----------
                $bin_rows = [];
                foreach ($paginated_rows as $row) {
                    if (!is_array($row)) continue;
                    $rawBin = '';
                    if (isset($row['Bin'])) $rawBin = $row['Bin'];
                    elseif (isset($row['whs_location'])) $rawBin = $row['whs_location'];
                    else {
                        foreach ($row as $k => $v) {
                            if (stripos($k, 'loc') !== false || stripos($k, 'bin') !== false) {
                                $rawBin = $v;
                                break;
                            }
                        }
                    }
                    $n = _norm_bin($rawBin);
                    if ($n === '') $n = 'NONE';
                    if (!isset($bin_rows[$n])) $bin_rows[$n] = array();
                    $bin_rows[$n][] = $row;
                }

                // ---------------- build paginated_result in requested order -------
                if (empty($orderBySql)) {
                    $paginated_result = array();
                    foreach ($ordered_bins as $bin) {
                        $n = _norm_bin($bin);
                        if ($n === '') $n = 'NONE';
                        if (isset($bin_rows[$n])) {
                            foreach ($bin_rows[$n] as $r) $paginated_result[] = $r;
                            unset($bin_rows[$n]);
                        }
                    }
                    // append any remaining bins
                    if (!empty($bin_rows)) {
                        foreach ($bin_rows as $rows) {
                            foreach ($rows as $r) $paginated_result[] = $r;
                        }
                    }
                } else {
                    // if DB sorting requested, we already fetched paginated_data with ORDER BY
                    $paginated_result = $paginated_rows;
                }
                $totalCount = "SELECT COUNT(*) AS total FROM ({$countQuery}) AS totalTable";
                $totalResult = $db->gData($totalCount);
                // ---------- Total record count for pagination: wrap countQuery ----------
                $totalRecords = 0;
                if (is_array($totalResult) && isset($totalResult[0]['total'])) {
                    $totalRecords = (int)$totalResult[0]['total'];
                } elseif (isset($totalResult[1]['total'])) {
                    $totalRecords = (int)$totalResult[1]['total'];
                }
                $lastPage = ($totalRecords > 0) ? ceil($totalRecords / $size) : 1;

                // ---------- variance normalization (guarded) ----------
                if (!function_exists('normalizeVariance')) {
                    function normalizeVariance(&$items)
                    {
                        foreach ($items as &$item) {
                            $partsCount = isset($item['PartsCount']) ? (int)$item['PartsCount'] : 0;
                            $variance   = isset($item['variance']) ? (int)$item['variance'] : 0;
                            $markCount  = isset($item['mark_as_counted']) ? (int)$item['mark_as_counted'] : null;

                            if ($partsCount === 0) {
                                if (($variance <= 0) && ($markCount === 0 || $markCount === null)) {
                                    $item['variance'] = 0;
                                } elseif ($markCount === 1) {
                                    $item['variance'] = $variance;
                                } else {
                                    $item['variance'] = $variance;
                                }
                            } else {
                                $item['variance'] = $variance;
                            }
                        }
                    }
                }

                normalizeVariance($paginated_result);

                // For inventoryData (orderedParts) we will use the paginated_result grouping
                // (previous code used full dataset; to avoid heavy full queries we use paginated rows)
                $orderedParts = [];
                foreach ($paginated_result as $p) {
                    $orderedParts[] = $p;
                }


                $distinctBins_query = "SELECT COUNT(DISTINCT wb_location) AS distinctBins 
                       FROM inv_schedule_parts 
                       WHERE inv_batch_id = '$count_num';";

                $distinctBins_query_result = $db->gData($distinctBins_query);
                $distinctBins_query_result = $distinctBins_query_result[1]['distinctBins'];



                $totalPartNumbers_query = "SELECT SUM(qty) AS total_qty
                       FROM inv_schedule_parts 
                       WHERE inv_batch_id = '$count_num';";

                $totalPartNumbers_query_result = $db->gData($totalPartNumbers_query);
                $totalPartNumbers_query_result = (int)$totalPartNumbers_query_result[1]['total_qty'];



                $totalPartType_query = "SELECT COUNT(DISTINCT CONCAT(part_number, '-', shadow_number, '-', wb_location)) AS totalPartType 
                       FROM inv_schedule_parts 
                       WHERE inv_batch_id = '$count_num';";

                $totalPartType_query_result = $db->gData($totalPartType_query);
                $totalPartType_query_result = $totalPartType_query_result[1]['totalPartType'];




                // ---------- stored proc logic for updating batch status (unchanged) ----------
                $in_batch_status = "SELECT count_status FROM INV_BATCH WHERE count_num = '$count_num';";
                $inv_batch_result = $db->gData($in_batch_status);
                $batch_status = null;
                if (is_array($inv_batch_result) && isset($inv_batch_result[0]['count_status'])) {
                    $batch_status = (int)$inv_batch_result[0]['count_status'];
                } elseif (isset($inv_batch_result[1]['count_status'])) {
                    $batch_status = (int)$inv_batch_result[1]['count_status'];
                }

                $recount_query = "
        SELECT COUNT(*) AS recount_count
        FROM INV_SCAN
        WHERE recount_flag = 1
        AND count_num = '$count_num';
    ";
                $recount_result = $db->gData($recount_query);
                $recount_count = 0;
                if (is_array($recount_result) && isset($recount_result[0]['recount_count'])) {
                    $recount_count = (int)$recount_result[0]['recount_count'];
                } elseif (isset($recount_result[1]['recount_count'])) {
                    $recount_count = (int)$recount_result[1]['recount_count'];
                }

                if ($batch_status != 8 && $recount_count == 0) {
                    $inv_scan_query = "
            SELECT DISTINCT shadow, whse_loc, count_num
            FROM INV_SCAN
            WHERE count_num = '$count_num';
        ";
                    $inv_scan_result = $db->gData($inv_scan_query);
                    $inv_scan_count = is_array($inv_scan_result) ? count($inv_scan_result) : 0;

                    $inv_schedule_parts_query = "
            SELECT DISTINCT shadow_number, wb_location, inv_batch_id
            FROM inv_schedule_parts
            WHERE inv_batch_id = '$count_num';
        ";
                    $inv_schedule_parts_result = $db->gData($inv_schedule_parts_query);
                    $inv_schedule_parts_count = is_array($inv_schedule_parts_result) ? count($inv_schedule_parts_result) : 0;

                    if ($inv_scan_count > 0 && $inv_scan_count === $inv_schedule_parts_count) {
                        $result = $db->execStored('sp_updateCountStatusForInvClient', [
                            ['p_count_num' => $count_num, 'value' => $count_num, 'type' => 'INT', 'IO' => false],
                            ['p_status'    => 3,          'value' => 3,          'type' => 'INT', 'IO' => false],
                        ]);
                    }
                }


                // 1️⃣ Total INV_SCAN rows for this count_num
                $inv_scan_total_sql = "
    SELECT COUNT(*) AS total 
    FROM INV_SCAN 
    WHERE count_num = '$count_num'
";
                $inv_scan_total = $db->gData($inv_scan_total_sql);
                $inv_scan_count = isset($inv_scan_total[1]['total']) ? (int)$inv_scan_total[1]['total'] : 0;


                // 2️⃣ Total INV_SCAN rows WHERE recount_flag = 0
                $inv_scan_recount_zero_sql = "
    SELECT COUNT(*) AS total 
    FROM INV_SCAN 
    WHERE count_num = '$count_num'
      AND recount_flag = 0
";
                $inv_scan_recount_zero = $db->gData($inv_scan_recount_zero_sql);
                $inv_scan_recount_flag_zero_count = isset($inv_scan_recount_zero[1]['total']) ? (int)$inv_scan_recount_zero[1]['total'] : 0;


                // 3️⃣ Total INV_SCAN rows WHERE recount_flag = 1
                $inv_scan_recount_one_sql = "
    SELECT COUNT(*) AS total 
    FROM INV_SCAN 
    WHERE count_num = '$count_num'
      AND recount_flag = 1
";
                $inv_scan_recount_one = $db->gData($inv_scan_recount_one_sql);
                $inv_scan_recount_flag_one_count = isset($inv_scan_recount_one[1]['total']) ? (int)$inv_scan_recount_one[1]['total'] : 0;


                // ---------- Build final response ----------
                $response = [
                    "data" => $paginated_result,
                    "last_page" => $lastPage,
                    'inventoryData' => $orderedParts,
                    // 'distinctBins' => count($ordered_bins),
                    // 'totalPartNumbers' => $totalPartNumbers,
                    // 'totalPartType' => $totalPartType,
                    'distinctBins' => $distinctBins_query_result,
                    'totalPartNumbers' => $totalPartNumbers_query_result,
                    'totalPartType' => $totalPartType_query_result,
                    // NEW → Add the 3 INV_SCAN totals
                    'inv_scan_total' => $inv_scan_count,
                    'inv_scan_recount_flag_zero_count' => $inv_scan_recount_flag_zero_count,
                    'inv_scan_recount_flag_one_count' => $inv_scan_recount_flag_one_count
                ];

                header('Content-Type: application/json');
                echo json_encode($response);

                break;
            }









        case "updatecount": {
                $updatecount  = $reqdata;
                $countDetails = $reqdata['countDetails'];
                $company      = $countDetails["company"];
                $create_by    = $countDetails["create_by"];
                // Parse ISO date strings into MySQL-compatible datetime
                $create_date           = (new DateTime($countDetails["create_date"]))->format('Y-m-d H:i:s');
                $due_date              = (new DateTime($countDetails["due_date"]))->format('Y-m-d H:i:s');
                $count_status          = $countDetails["count_status"];
                $monthly_day           = isset($countDetails["monthly_day"]) ? intval($countDetails["monthly_day"]) : null;
                $weekly_days           = isset($countDetails["weekly_days"]) ? explode(',', $countDetails["weekly_days"]) : null;
                $yearly_due            = isset($countDetails["yearly_due"]) ? intval($countDetails["yearly_due"]) : null;
                $byType                = $countDetails["byType"] == "radioByPart" ? 1 : 0;
                $count_type            = intval($countDetails["count_type"]);
                $is_count_type         = $countDetails["is_count_type"] == "radioTotalCount" ? 1 : 0;
                $maxCount              = $countDetails["maxCount"];
                $countName             = $countDetails["count_name"];
                $byBinFrom              = setRData($countDetails, 'byBinFrom', "");
                $byBinTo                = setRData($countDetails, 'byBinTo', "");
                $byBinZone              = setRData($countDetails, 'byBinZone', "");
                $aisle                  = setRData($countDetails, 'aisle', "");
                $section                = setRData($countDetails, 'section', "");
                $byPartFrom             = setRData($countDetails, 'byPartFrom', "");
                $byPartTo               = setRData($countDetails, 'byPartTo', "");
                $byPartProductClass     = setRData($countDetails, 'byPartProductClass', "");
                $byPartPartCategory     = setRData($countDetails, 'byPartPartCategory', "");

                // part process
                $byPartPLFrom           = setRData($countDetails, 'byPartPLFrom', "");
                $byPartPLTo             = setRData($countDetails, 'byPartPLTo', "");
                $byPartSubLineFrom      = setRData($countDetails, 'byPartSubLineFrom', "");
                $byPartSubLineTo        = setRData($countDetails, 'byPartSubLineTo', "");
                $byPartProductClassFrom = setRData($countDetails, 'byPartProductClassFrom', "");
                $byPartProductClassTo   = setRData($countDetails, 'byPartProductClassTo', "");
                $byPartPartCategoryFrom = setRData($countDetails, 'byPartPartCategoryFrom', "");
                $byPartPartCategoryTo   = setRData($countDetails, 'byPartPartCategoryTo', "");

                $by_bin_or_part             = $countDetails["by_bin_or_part"];



                $per_count             = $countDetails["percount"];
                $repeat_every          = $countDetails["repeat_every"];
                $total_remaining_count = 0;
                // Generate a new count_num
                $count_num = $countDetails['recordid'];
                // Step 1: Insert into Master Table (INV_BATCH)
                $weekly_days = $weekly_days[0];
                $count_num_inv_scheduler = $countDetails['recordid'];

                $batch_inv_batch_query = "DELETE FROM `INV_BATCH` WHERE inv_scheduler_id = '$count_num'";
                $db->Update($batch_inv_batch_query);
                $batch_inv_scad_query = "DELETE FROM `INV_SCAD` WHERE inv_scheduler_id = '$count_num'";
                $db->Update($batch_inv_scad_query);



                $batch_query = "UPDATE INV_Scheduler
                            SET per_count = '$per_count',
                            company = '$company',
                            create_by = '$create_by',
                            create_date = '$create_date',
                            due_date = '$due_date',
                            count_status = '$count_status',
                            count_type = '$count_type',
                            max_count = '$maxCount',
                            by_bin_or_part = '$by_bin_or_part',
                            count_name = '$countName',
                            total_remaining_count = $total_remaining_count,
                            repeat_every = '$repeat_every',
                            byBinFrom = '$byBinFrom',
                            byBinTo = '$byBinTo',
                            byBinZone = '$byBinZone',
                            aisle = '$aisle',
                            section = '$section',
                            byPartFrom = '$byPartFrom',
                            byPartTo = '$byPartTo',
                            byPartProductClass = '$byPartProductClass',
                            byPartPLFrom = '$byPartPLFrom',
                            byPartPLTo = '$byPartPLTo',
                            byPartSubLineFrom = '$byPartSubLineFrom',
                            byPartSubLineTo = '$byPartSubLineTo',
                            byPartProductClassFrom = '$byPartProductClassFrom',
                            byPartProductClassTo = '$byPartProductClassTo',
                            byPartPartCategoryFrom = '$byPartPartCategoryFrom',
                            byPartPartCategoryTo = '$byPartPartCategoryTo'
                          
                            

                        WHERE count_num = $count_num;
                        ";
                $db->Update($batch_query);



                if ($by_bin_or_part == 0) {
                    $fetchReqData = [
                        'company' => $company,
                        'byBinZone' => $byBinZone,
                        'byBinFrom' => $byBinFrom,
                        'byBinTo' => $byBinTo,
                        'aisle' => $aisle,
                        'section' => $section,
                        'byPartFrom' => $byPartFrom,
                        'byPartTo' => $byPartTo,
                        'byPartProductClass' => $byPartProductClass,
                        'byPartPartCategory' => $byPartPartCategory,
                        'is_count_type' => $is_count_type,
                        'fetchOnlyRecount' => false,
                    ];

                    if (isset($fetchReqData) && !empty($fetchReqData)) {
                        $inventoryDataResponse = fetchBinData1($fetchReqData);
                    } else {

                        $inventoryDataResponse = array();

                        echo "No data provided for fetchBinData1.";
                    }
                } else {
                    $fetchReqDataforPart = [
                        'part_pl_from' => $byPartPLFrom,
                        'part_pl_to' => $byPartPLTo,
                        'part_subline_from' => $byPartSubLineFrom,
                        'part_subline_to' => $byPartSubLineTo,
                        'part_class_from' => $byPartProductClassFrom,
                        'part_class_to' => $byPartProductClassTo,
                        'part_category_from' => $byPartPartCategoryFrom,
                        'part_category_to' => $byPartPartCategoryTo,
                        'is_by_bin' => $is_by_bin,


                        'is_count_type' => $is_count_type,
                        'fetchOnlyRecount' => false,
                    ];

                    if (isset($fetchReqDataforPart) && !empty($fetchReqDataforPart)) {
                        $inventoryDataResponse = fetchBinDataForPart($fetchReqDataforPart);
                    } else {

                        $inventoryDataResponse = array();

                        echo "No data provided for fetchBinDataForPart.";
                    }
                }

                if ($inventoryDataResponse === null || !is_array($inventoryDataResponse) || !isset($inventoryDataResponse['inventoryData'])) {
                    error_log("Error: fetchBinData returned invalid data.");
                    echo json_encode(["success" => false, "error" => "Failed to retrieve inventory data."]);
                    break; // Exit the case
                }

                $distinctBins = $inventoryDataResponse['distinctBins'];
                natsort($distinctBins);




                // Re-index array to maintain numeric keys
                $distinctBins = array_values($distinctBins);
                $bins = count($distinctBins);
                // print_r($bins);
                if (empty($bins)) {
                    error_log("Error: inventoryData  empty.");
                    echo json_encode(["success" => false, "error" => " inventoryData  is Empty."]);
                    break; // Exit the case
                }

                if ($by_bin_or_part == 1) {
                    $totalPartNumbers = $inventoryDataResponse['totalPartNumbers'];
                    // Check if $totalPartNumbers is an array and not empty
                    if (is_array($totalPartNumbers) && !empty($totalPartNumbers)) {
                        //Sort the array naturally by the 'Bin' key
                        // usort($totalPartNumbers, function ($a, $b) {
                        //     return strnatcmp($a['Bin'], $b['Bin']);
                        // });

                        // Reindex the array after sorting
                        $totalPartNumbers = array_values($totalPartNumbers);
                    } else {
                        error_log("Error: inventoryData is empty or not an array.");
                        echo json_encode(["success" => false, "error" => "InventoryData is empty or invalid."]);
                        break;
                    }

                    // Get the total count of sorted elements
                    $totalPartNumbersData = count($totalPartNumbers);
                }




                // Re-index array to maintain numeric keys

                $current_date = new DateTime($create_date);
                $end_date = new DateTime($due_date);
                $inserted_records = 0;

                // Determine how many cycles exist in the date range
                $interval = '';
                switch ($count_type) {
                    case 1: // Onetime
                        $interval = null; // No interval for onetime counts
                        break;
                    case 2: // Daily
                        $interval = 'P1D';
                        break;

                    case 3: // Weekly
                        $interval = 'P7D';
                        break;
                    case 4: // Monthly
                        $interval = 'P1M';
                        break;
                    case 5: // Yearly
                        $interval = 'P1Y';
                        break;
                    default:
                        error_log("Error: Invalid count_type.");
                        echo json_encode(["success" => false, "error" => "Invalid count_type."]);
                        break 2;  // Exit switch and case
                }



                $cycles = [];
                $current_date = new DateTime($create_date);
                $end_date = new DateTime($due_date);


                if ($count_type == 1) {
                    // Onetime count, only store the create_date
                    $cycles[] = clone $current_date;
                } elseif ($count_type == 2) {
                    // 🔹 Special case for Daily (Ensure last date is included)
                    while ($current_date <= $end_date) {
                        $day_of_week = $current_date->format('w'); // 0 = Sunday, 6 = Saturday
                        if ($day_of_week != 0 && $day_of_week != 6) { // Exclude Saturday (6) and Sunday (0)
                            $cycles[] = clone $current_date;
                        }
                        $current_date->modify('+1 day');
                    }
                } else {
                    try {
                        // Adjust end_date so it does not include an extra unintended cycle
                        $adjusted_end_date = clone $end_date;

                        $period = new DatePeriod($current_date, new DateInterval($interval), $adjusted_end_date);

                        foreach ($period as $date) {
                            if ($date >= $end_date) break; // Stop if it reaches due_date

                            // Store only DateTime objects
                            $cycles[] = clone $date;
                        }
                    } catch (Exception $e) {
                        error_log("DateInterval Error: " . $e->getMessage());
                        echo json_encode(["success" => false, "error" => "Invalid DateInterval format"]);
                        exit;
                    }
                }
                $totalCycles = count($cycles);



                $binsPerCycle = $totalCycles > 0 ? ceil($bins / $totalCycles) : $bins;
                $partsPerCycle = $totalCycles > 0 ? ceil($totalPartNumbersData / $totalCycles) : $totalPartNumbersData;

                $binIndex = 0; // Track the current bin index

                for ($i = 0; $i < count($cycles); $i++) {
                    if (!isset($cycles[$i]) || !($cycles[$i] instanceof DateTime)) {
                        throw new Exception("Invalid object at cycles[$i]");
                    }

                    $current_date = clone $cycles[$i]; // Safe cloning
                    $next_due_date = clone $current_date;



                    switch ($count_type) {
                        case 1: // Onetime
                            $next_due_date = clone $end_date;
                            break;
                        case 2: // Daily
                            break; // Due date remains the same
                        case 3: // Weekly
                            $next_due_date->modify('+7 days');
                            break;
                        case 4: // Monthly
                            $next_due_date->modify('+1 month');

                            if ($next_due_date > $end_date) {
                                $next_due_date = clone $end_date;
                            }
                            break;
                        case 5: // Yearly
                            $next_due_date->modify('+1 year');
                            break;
                    }

                    if ($next_due_date > $end_date) {
                        $next_due_date = clone $end_date;
                    }

                    $count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_BATCH");
                    $count_num = isset($count_num_result[1]["count_num"]) ? intval($count_num_result[1]["count_num"]) + 1 : 1;



                    $binStartIndex = $i * $binsPerCycle;
                    $binEndIndex = min(($i + 1) * $binsPerCycle, count($distinctBins)) - 1;
                    $binsInThisCycle = ($binEndIndex - $binStartIndex) + 1;  // Corrected bin count per cycle
                    // $per_count = min($binsInThisCycle, $maxCount - $inserted_records); // Ensure we don't exceed maxCount

                    // Check if bins are available for this cycle
                    if ($binStartIndex > $binEndIndex || !isset($distinctBins[$binStartIndex]) || !isset($distinctBins[$binEndIndex])) {
                        // Skip this cycle if no bins are available
                        continue;
                    }

                    // print_r($distinctBins);
                    // print_r("start Index", $distinctBins[$binStartIndex]);
                    // print_r("end Index", $distinctBins[$binEndIndex]);

                    $byBinFrom = isset($distinctBins[$binStartIndex]) ? $distinctBins[$binStartIndex] : "";
                    $byBinTo = isset($distinctBins[$binEndIndex]) ? $distinctBins[$binEndIndex] : "";

                    // print_r("from Bin", $byBinFrom);
                    // print_r("to Bin", $byBinTo);


                    // Skip insertion if no valid bins are assigned
                    if (empty($byBinFrom) || empty($byBinTo)) {
                        continue;
                    }







                    if ($by_bin_or_part == 1) {
                        //part process  

                        $partIndex = $i * $partsPerCycle;
                        $partEndIndex = min(($i + 1) * $partsPerCycle, count($totalPartNumbers)) - 1;
                        $binsInThisCycle = ($partEndIndex - $partIndex) + 1;  // Corrected bin count per cycle

                        if ($partIndex > $partEndIndex || !isset($totalPartNumbers[$partIndex]) || !isset($totalPartNumbers[$partEndIndex])) {
                            continue;
                        }


                        $partsFrom = isset($totalPartNumbers[$partIndex]) ? $totalPartNumbers[$partIndex] : "";
                        $partsTo = isset($totalPartNumbers[$partEndIndex]) ? $totalPartNumbers[$partEndIndex] : "";

                        // $byBinFrom = (is_array($partsFrom) && isset($partsFrom['Bin'])) ? $partsFrom['Bin'] : "";
                        // $byBinTo = (is_array($partsTo) && isset($partsTo['Bin'])) ? $partsTo['Bin'] : "";

                        // if (strnatcmp($byBinFrom, $byBinTo) > 0) {
                        //     // Swap if byBinFrom is greater than byBinTo
                        //     list($byBinFrom, $byBinTo) = array($byBinTo, $byBinFrom);
                        // }

                        if (empty($partsFrom) || empty($partsTo)) {
                            continue;
                        }
                    }

                    // Fetch updated inventory data for the selected bin range

                    if ($by_bin_or_part == 0) {
                        $fetchBinData = [
                            'company' => $company,
                            'byBinFrom' => $byBinFrom,
                            'byBinTo' => $byBinTo,
                            'byBinZone' => $byBinZone,

                            'aisle' => $aisle,
                            'section' => $section,
                            'byPartFrom' => $byPartFrom,
                            'byPartTo' => $byPartTo,
                            'byPartProductClass' => $byPartProductClass,
                            'byPartPartCategory' => $byPartPartCategory,
                            'is_count_type' => $is_count_type,
                            'fetchOnlyRecount' => false
                        ];

                        $response = fetchBinData1($fetchBinData);

                        if (!isset($response['inventoryData']) || !is_array($response['inventoryData'])) {
                            error_log("Error: fetchBinData1 returned invalid inventory data.");
                            echo json_encode(["success" => false, "error" => "Failed to retrieve updated inventory data."]);
                            break; // Exit case
                        }
                    } else {

                        $fetchReqDataforPart = [
                            'byPartFrom' => $partsFrom,
                            'byPartTo' => $partsTo,
                            'part_pl_from' => $byPartPLFrom,
                            'part_pl_to' => $byPartPLTo,
                            'part_subline_from' => $byPartSubLineFrom,
                            'part_subline_to' => $byPartSubLineTo,
                            'part_class_from' => $byPartProductClassFrom,
                            'part_class_to' => $byPartProductClassTo,
                            'part_category_from' => $byPartPartCategoryFrom,
                            'part_category_to' => $byPartPartCategoryTo,
                            'is_by_bin' => $is_by_bin,
                            'is_count_type' => $is_count_type,
                            'fetchOnlyRecount' => false,
                        ];
                        $response = fetchBinDataForPart($fetchReqDataforPart);

                        if (!isset($response['inventoryData']) || !is_array($response['inventoryData'])) {
                            error_log("Error: fetchBinDataForPart returned invalid inventory data.");
                            echo json_encode(["success" => false, "error" => "Failed to retrieve updated inventory data."]);
                            break; // Exit case
                        }
                    }



                    if ($by_bin_or_part == 0) {
                        // Calculate sum of BinQty
                        $binQtyArray = array();
                        foreach ($response['inventoryData'] as $item) {
                            if (isset($item['BinQty'])) {
                                $binQtyArray[] = $item['BinQty'];
                            }
                        }

                        // Calculate sum of BinQty
                        $binQtySum = array_sum($binQtyArray);

                        // Skip insertion if bin quantity is zero
                        if ($binQtySum <= 0) {
                            continue;
                        }

                        // Assign BinQty sum to per_count
                        $per_count = $binQtySum;
                        $maxCount = $binQtySum;
                        // $is_cron_available = 1;
                        // $is_cron_available = ($count_type == 1) ? 0 : 1;
                    } else {

                        $totalPartNumbers123 = $response['inventoryData'];

                        $binQtyArray = [];
                        foreach ($response['inventoryData'] as $item) {
                            if (isset($item['whs_qty'])) {
                                $binQtyArray[] = $item['whs_qty'];
                            }
                        }


                        // Get the total count of sorted elements
                        // $totalPartNumbersData = count($totalPartNumbers123);

                        $whseQtySum = array_sum($binQtyArray);
                        $per_count = $whseQtySum;
                        //    $per_count = $totalPartNumbersData;
                        $maxCount = $whseQtySum;
                    }
                    $current_date = clone $cycles[$i];
                    $next_due_date = clone $current_date;

                    // ... existing date calculations ...

                    // Determine cron availability
                    if ($count_type == 1) {
                        $is_cron_available = 0; // Force 0 for one-time
                    } else {
                        $today = (new DateTime())->format('Y-m-d');
                        $cycle_date = $current_date->format('Y-m-d');
                        $is_cron_available = ($cycle_date == $today) ? 0 : 1;
                    }


                    $batch_query = "INSERT INTO INV_BATCH
                        (count_num, per_count, company, create_by, create_date, due_date, count_status, count_type, max_count, by_bin_or_part, count_name, total_remaining_count, repeat_every,
                        byBinFrom, byBinTo, byBinZone, aisle, section, byPartFrom, byPartTo, byPartProductClass, byPartPartCategory,is_cron_available,inv_scheduler_id,
                        byPartPLFrom,byPartPLTo,byPartSubLineFrom,byPartSubLineTo,byPartProductClassFrom,byPartProductClassTo,byPartPartCategoryFrom,byPartPartCategoryTo
                        )
                        VALUES ('$count_num', '$per_count', '$company', '$create_by', '" . $current_date->format('Y-m-d H:i:s') . "', '" . $next_due_date->format('Y-m-d H:i:s') . "',
                        '$count_status', '$count_type', '$maxCount', $by_bin_or_part, '$countName', 0, '$repeat_every',
                        '$byBinFrom', '$byBinTo', '$byBinZone', '$aisle', '$section', '$partsFrom', '$partsTo', '$byPartProductClass', '$byPartPartCategory','$is_cron_available','$count_num_inv_scheduler',
                        '$byPartPLFrom','$byPartPLTo', '$byPartSubLineFrom','$byPartSubLineTo','$byPartProductClassFrom','$byPartProductClassTo','$byPartPartCategoryFrom','$byPartPartCategoryTo')";
                    $db->Update($batch_query);

                    $label = $current_date->format('D M-d-Y') . " + {$countName}";
                    $scad_query = "INSERT INTO INV_SCAD
                        (company, count_num, create_by, create_date, due_date, count_status, count_type, max_count, by_bin_or_part, count_name, scanned_count, remaining_count, per_count, reason, label,is_cron_available,inv_scheduler_id
                        )
                        VALUES ('$company', '$count_num', '$create_by', '" . $current_date->format('Y-m-d H:i:s') . "', '" . $next_due_date->format('Y-m-d H:i:s') . "',
                        '$count_status', '$count_type', '$maxCount', $by_bin_or_part, '$countName', 0, 0, '$per_count', '', '$label','$is_cron_available','$count_num_inv_scheduler'
                        )";
                    $db->Update($scad_query);



                    //inv_scaduler_parts table 
                    // Get latest inserted count_num from INV_BATCH
                    $inv_batch_count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_BATCH");
                    $inv_batch_count_num = isset($inv_batch_count_num_result[1]["count_num"]) ? intval($inv_batch_count_num_result[1]["count_num"]) : 1;

                    // Get latest inserted count_num from INV_Scheduler
                    $inv_scheduler_count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_Scheduler");
                    $inv_scheduler_count_num = isset($inv_scheduler_count_num_result[1]["count_num"]) ? intval($inv_scheduler_count_num_result[1]["count_num"]) : 1;

                    //Delete inv_schedule_parts inv_batch_id;
                    $delete_inv_schedule_parts_query = "DELETE FROM inv_schedule_parts WHERE inv_batch_id = '$count_num'";
                    $scheduler_deleted = $db->Update($delete_inv_schedule_parts_query);

                    // Current timestamp
                    $created_at = (new DateTime())->format('Y-m-d H:i:s');


                    // Loop through inventoryData and insert each part
                    if (!empty($response['inventoryData']) && is_array($response['inventoryData'])) {
                        foreach ($response['inventoryData'] as $item) {
                            $part_number = isset($item['PartNumber']) ? addslashes($item['PartNumber']) : '';
                            $shadow_number = isset($item['shadow_number']) ? intval($item['shadow_number']) : 0;

                            $querycheck = $db->gData("select by_bin_or_part from INV_BATCH where count_num='$inv_batch_count_num'");
                            $querycheckresult = isset($querycheck[1]["by_bin_or_part"]) ? intval($querycheck[1]["by_bin_or_part"]) : 5;

                            if ($querycheckresult == 0) {
                                $wb_location = isset($item['Bin']) ? addslashes($item['Bin']) : '';
                                $qty = isset($item['BinQty']) ? intval($item['BinQty']) : 0;
                            } else {
                                $wb_location = isset($item['whs_location']) ? addslashes($item['whs_location']) : '';
                                $qty = isset($item['whs_qty']) ? intval($item['whs_qty']) : 0;
                            }

                            // Only insert if part_number exists
                            if (!empty($part_number)) {
                                $insert_query = "INSERT INTO inv_schedule_parts
                        (part_number, shadow_number, inv_batch_id, inv_scheduler_id, created_at,wb_location,qty,added_source)
                        VALUES ('$part_number', '$shadow_number', '$inv_batch_count_num', '$inv_scheduler_count_num', '$created_at','$wb_location','$qty',0)";
                                $db->Update($insert_query);
                            }
                        }
                    }






                    $inserted_records++;


                    if ($count_type > 1) {
                        // Calculate zero_count using $count_num_inv_scheduler instead of $inv_scheduler_id
                        $count_zero_sql = "SELECT COUNT(*) AS zero_count 
                                FROM `INV_BATCH` 
                                WHERE inv_scheduler_id = '$count_num_inv_scheduler' 
                                AND is_cron_available = 0;";
                        $zero_count_result = $db->gData($count_zero_sql);
                        $zero_count = isset($zero_count_result[1]['zero_count']) ? intval($zero_count_result[1]['zero_count']) : 0;

                        // Update available_open_count using $count_num_inv_scheduler
                        $update_sql = "UPDATE `INV_Scheduler` 
                                SET available_open_count = $zero_count 
                                WHERE count_num = '$count_num_inv_scheduler';";
                        $db->Update($update_sql);
                    }
                }


                echo json_encode(["success" => $inserted_records > 0, "records_created" => $inserted_records]);
                break;
            }











            // case "deleteByCountNumINVScheduler": {
            //         $count_num = $reqdata['count_num'];

            //         if (!$count_num) {
            //             echo json_encode(["success" => false, "error" => "Count number is required."]);
            //             break;
            //         }

            //         $delete_scheduler_query = "DELETE FROM INV_Scheduler WHERE count_num = '$count_num'";
            //         $scheduler_deleted = $db->Update($delete_scheduler_query);

            //         if (!$scheduler_deleted) {
            //             echo json_encode(["success" => false, "error" => "Failed to delete record from INV_Scheduler."]);
            //             break;
            //         }

            //         $delete_inv_batch_query = "DELETE FROM INV_BATCH WHERE inv_scheduler_id = '$count_num'";
            //         $db->Update($delete_inv_batch_query);

            //         $delete_inv_scad_query = "DELETE FROM INV_SCAD WHERE inv_scheduler_id = '$count_num'";
            //         $db->Update($delete_inv_scad_query);

            //         echo json_encode(["success" => true, "message" => "Record deleted successfully from INV_Scheduler, INV_BATCH, and INV_SCAD."]);
            //         break;
            //     }


        case "deleteByCountNumINVScheduler": {
                $count_num = $reqdata['count_num'];

                if (!$count_num) {
                    echo json_encode(["success" => false, "error" => "Count number is required."]);
                    break; // Exit if count_num is missing
                }

                // ✅ Step 1: Soft delete from INV_Scheduler
                $update_scheduler_query = "UPDATE INV_Scheduler SET is_deleted = 1 WHERE count_num = '$count_num'";
                $scheduler_updated = $db->Update($update_scheduler_query);


                // ✅ Step 2: Soft delete from INV_BATCH using inv_scheduler_id = count_num
                $update_inv_batch_query = "UPDATE INV_BATCH SET is_deleted = 1 WHERE count_num = '$count_num'";
                $db->Update($update_inv_batch_query);

                // ✅ Step 3: Soft delete from INV_SCAD using inv_scheduler_id = count_num
                $update_inv_scad_query = "UPDATE INV_SCAD SET is_deleted = 1 WHERE count_num = '$count_num'";
                $db->Update($update_inv_scad_query);


                // ✅ Step 5: Soft delete from inv_schedule_parts using count_num (assuming count_num field exists)
                $update_inv_schedule_parts_query = "UPDATE inv_schedule_parts SET is_deleted = 1 WHERE inv_batch_id = '$count_num'";
                $db->Update($update_inv_schedule_parts_query);

                echo json_encode(["success" => true, "message" => "Records marked as deleted (is_deleted=1) in INV_Scheduler, INV_BATCH, INV_SCAD, INV_USERS, and inv_schedule_parts."]);
                break;
            }

            //Action for fetch the parts
        case "searchPartsproductclass": {
                $search_query_part = setRData($reqdata, 'query_part', '');

                $result            = [];
                if (!empty($search_query_part)) {
                    $query = "SELECT class_id FROM PARTCLASS WHERE class_id LIKE '%$search_query_part%'";
                    $data  = $db->gData($query); // Fetch data from the database
                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }

            //Fetch the prodline data list
        case "PLRangeList": {
                $search_query_pldata = setRData($reqdata, 'query_pldata', '');

                $result              = [];
                if (! empty($search_query_pldata)) {
                    $query = "SELECT pl_code FROM PRODLINE WHERE pl_code LIKE '%$search_query_pldata%'";
                    $data  = $db->gData($query); // Fetch data from the database
                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }



            //By Part Process

            //Action for fetch the PL Data 

        case "searchPartPLFrom": {
                $search_query_part_pl = setRData($reqdata, 'query_part_pl_from', '');

                $result = [];
                if (!empty($search_query_part_pl)) {
                    $query = "SELECT pl_code FROM PRODLINE WHERE pl_code LIKE '%$search_query_part_pl%'";
                    $data  = $db->gData($query);
                    if (is_array($data) && !empty($data)) {
                        foreach ($data as $row) {
                            $result[] = $row;
                        }
                    }
                }
                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }







        case "createCronBatch": {

                $inv_Scheduler_id = isset($reqdata['inv_Scheduler_id']) ? $reqdata['inv_Scheduler_id'] : null;
                $current_date = date("Y-m-d");

                if (!$inv_Scheduler_id) {
                    echo json_encode(["success" => false, "error" => "Scheduler ID is required."]);
                    break;
                }

                // ✅ Step 1: Update INV_BATCH
                $update_inv_batch_query = "UPDATE INV_BATCH 
                                           SET is_cron_available = 0 
                                           WHERE DATE(create_date) = '$current_date' 
                                           AND inv_scheduler_id = '$inv_Scheduler_id'";
                $inv_batch_query = $db->Update($update_inv_batch_query);

                if (!$inv_batch_query) {
                    echo json_encode(["success" => false, "error" => "No user-created batch matched the current date or Scheduler ID."]);
                    break;
                }

                // ✅ Step 2: Update INV_SCAD
                $update_inv_scad_query = "UPDATE INV_SCAD 
                                          SET is_cron_available = 0 
                                          WHERE DATE(create_date) = '$current_date' 
                                          AND inv_scheduler_id = '$inv_Scheduler_id'";
                $inv_scad_query = $db->Update($update_inv_scad_query);

                if (!$inv_scad_query) {
                    echo json_encode(["success" => false, "error" => "Failed to update INV_SCAD. No records may have matched."]);
                    break;
                }

                // ✅ Step 3: Update INV_Scheduler
                $inv_batch_scad_id = "SELECT inv_scheduler_id, count_type FROM `INV_BATCH` 
                                      WHERE is_cron_available = 0 
                                      AND DATE(create_date) = '$current_date'";
                $records = $db->gData($inv_batch_scad_id);

                if ($records) {
                    foreach ($records as $record) {
                        $inv_scheduler_id = $record['inv_scheduler_id'];
                        $count_type = $record['count_type'];

                        if ($count_type > 1) {
                            $count_num = $inv_scheduler_id;

                            // Calculate zero_count
                            $count_zero_sql = "SELECT COUNT(*) AS zero_count 
                                               FROM `INV_BATCH` 
                                               WHERE inv_scheduler_id = '$inv_scheduler_id' 
                                               AND is_cron_available = 0;";
                            $zero_count_result = $db->gData($count_zero_sql);
                            $zero_count = isset($zero_count_result[1]['zero_count']) ? intval($zero_count_result[1]['zero_count']) : 0;

                            // Update available_open_count
                            $update_sql = "UPDATE `INV_Scheduler` 
                                           SET available_open_count = $zero_count 
                                           WHERE count_num = '$inv_scheduler_id';";
                            $db->Update($update_sql);
                        }
                    }
                }

                echo json_encode(["success" => true, "message" => "Inventory Batch created successfully."]);
                break;
            }









            // case "updatePartsForFinalizeApprove": {
            //         $scan_count_num = $reqdata["scan_count_num"];
            //         $count_status   = 9;
            //         $selected_parts = $reqdata["selected_parts"];

            //         if (!($scan_count_num && $count_status && !empty($selected_parts))) {
            //             return;
            //         }

            //         // Convert selected parts to an SQL-safe format
            //         $selected_parts_array = explode(',', str_replace("'", '', $selected_parts));
            //         $selected_parts_str = "'" . implode("','", $selected_parts_array) . "'";

            //         // Execute SQL Queries Directly
            //         $update_inv_scan_query = "UPDATE INV_SCAN SET is_approved = 1, recount_flag = 0, count_status = 9 
            //                 WHERE CONCAT(TRIM(whse_loc), ':', TRIM(shadow)) IN ($selected_parts_str) AND count_num = $scan_count_num";
            //         $db->query($update_inv_scan_query);

            //         $update_inv_batch_query_1 = "UPDATE INV_BATCH 
            //                 SET count_status = CASE WHEN (SELECT COUNT(*) FROM INV_SCAN WHERE recount_flag = 1 AND count_num = $scan_count_num) > 0 THEN 5 ELSE 4 END 
            //                 WHERE count_num = $scan_count_num";
            //         $db->query($update_inv_batch_query_1);

            //         $update_inv_batch_query_2 = "UPDATE INV_BATCH 
            //                 SET count_status = CASE WHEN (SELECT COUNT(*) FROM INV_SCAN WHERE is_approved = 0 AND count_num = $scan_count_num) > 0 THEN 4 ELSE 9 END 
            //                 WHERE count_num = $scan_count_num";
            //         $db->query($update_inv_batch_query_2);

            //         $update_inv_scad_query_1 = "UPDATE INV_SCAD 
            //                 SET count_status = CASE WHEN (SELECT COUNT(*) FROM INV_SCAN WHERE recount_flag = 1 AND count_num = $scan_count_num) > 0 THEN 5 ELSE 4 END 
            //                 WHERE count_num = $scan_count_num";
            //         $db->query($update_inv_scad_query_1);

            //         $update_inv_scad_query_2 = "UPDATE INV_SCAD 
            //                 SET count_status = CASE WHEN (SELECT COUNT(*) FROM INV_SCAN WHERE is_approved = 0 AND count_num = $scan_count_num) > 0 THEN 4 ELSE 9 END 
            //                 WHERE count_num = $scan_count_num";
            //         $db->query($update_inv_scad_query_2);

            //         $inv_batch_data = "SELECT per_count FROM `INV_BATCH` WHERE count_num = '$scan_count_num'";
            //         $inv_batch_data = $db->gData($inv_batch_data);
            //         $inv_batch_data = "SELECT * FROM `INV_BATCH` WHERE count_num = '$scan_count_num'";
            //         $inv_batch_data = $db->gData($inv_batch_data);

            //         break;
            //     }


            //this is working finalize



            // Scanning user list

        case "scanningUserList": {
                $count_num = setRData($reqdata, 'count_num', '');

                $query = "
                SELECT 
                i.count_num,
                w.user_id,
                w.username,
                w.first_name,
                w.last_name,
                w.priv_from,
                w.priv_thru,
                w.sales_rep,
                w.company_num,
                w.home_menu,
                w.status_flag,
                w.group_id,
                w.theme_id,
                w.operator,
                w.host_user_id
            FROM INV_SCAN i
            INNER JOIN WEB_USERS w 
                ON i.userId = w.user_id
            WHERE i.count_num = '$count_num'
            GROUP BY w.username";

                $rows = $db->gData($query);
                $result = [];
                $usernames = [];

                if (is_array($rows)) {
                    foreach ($rows as $idx => $row) {
                        if (is_array($row)) {
                            // Check if username already added
                            if (!in_array($row['username'], $usernames)) {
                                $usernames[] = $row['username'];
                                $result[] = $row;
                            }
                        }
                    }
                }


                header('Content-Type: application/json');
                echo json_encode($result);
                break;
            }











        case "createSchedule": {
                $countDetails = $reqdata['countDetails'];

                $company = setRData($countDetails, 'company', "");
                $create_by = setRData($countDetails, 'create_by', "");
                $create_date  = (new DateTime($countDetails["create_date"]))->format('Y-m-d H:i:s');
                $due_date     = (new DateTime($countDetails["due_date"]))->format('Y-m-d H:i:s');
                $count_status = $countDetails["count_status"];
                $count_type   = intval($countDetails["count_type"]);
                $maxCount     = $countDetails["maxCount"];
                $countName    = $countDetails["count_name"];
                $per_count    = $countDetails["percount"];

                $repeat_every  = setRData($countDetails, 'repeat_every', '');
                // $byBinFrom = $countDetails["byBinFrom"];
                // $byBinTo = $countDetails["byBinTo"];
                // $byBinZone = $countDetails["byBinZone"];
                // $aisle = $countDetails["aisle"];
                // $section = $countDetails["section"];

                $byBinFrom = setRData($countDetails, 'byBinFrom', "");
                $byBinTo = setRData($countDetails, 'byBinTo', "");
                $byBinZone = setRData($countDetails, 'byBinZone', "");
                $aisle = setRData($countDetails, 'aisle', "");
                $section = setRData($countDetails, 'section', "");
                $byPartFrom    = setRData($reqdata, 'byPartFrom', "");
                $byPartTo    = setRData($reqdata, 'byPartTo', "");
                $byPartProductClass    = setRData($reqdata, 'byPartProductClass', "");
                $byPartPartCategory    = setRData($reqdata, 'byPartPartCategory', "");



                // $byPartPLFrom = setRData($countDetails, 'byPartPLFrom', "");
                // $byPartPLTo = $countDetails["byPartPLTo"];
                // $byPartSubLineFrom = $countDetails["byPartSubLineFrom"];
                // $byPartSubLineTo = $countDetails["byPartSubLineTo"];
                // $byPartProductClassFrom = $countDetails["byPartProductClassFrom"];
                // $byPartProductClassTo = $countDetails["byPartProductClassTo"];
                // $byPartPartCategoryFrom = $countDetails["byPartPartCategoryFrom"];
                // $byPartPartCategoryTo = $countDetails["byPartPartCategoryTo"];
                // $by_bin_or_part = $countDetails["by_bin_or_part"];

                $byPartPLFrom = setRData($countDetails, 'byPartPLFrom', "");
                $byPartPLTo = setRData($countDetails, 'byPartPLTo', "");
                $byPartSubLineFrom = setRData($countDetails, 'byPartSubLineFrom', "");
                $byPartSubLineTo = setRData($countDetails, 'byPartSubLineTo', "");
                $byPartProductClassFrom = setRData($countDetails, 'byPartProductClassFrom', "");
                $byPartProductClassTo = setRData($countDetails, 'byPartProductClassTo', "");
                $byPartPartCategoryFrom = setRData($countDetails, 'byPartPartCategoryFrom', "");
                $byPartPartCategoryTo = setRData($countDetails, 'byPartPartCategoryTo', "");
                $by_bin_or_part = setRData($countDetails, 'by_bin_or_part', 0); // Default to 0 if not set
                $isExcelInsert = setRData($countDetails, 'isExcelInsert', false); // Default to 0 if not set
                $isInvDiscrep = setRData($countDetails, 'isInvDiscrep', false); // Default to 0 if not set
                $part_number_excel = setRData($countDetails, 'part_number_excel', 0);
                $shadow_number_discrep = setRData($countDetails, 'shadow_number_discrep', 0);
                $is_by_bin        = setRData($reqdata, 'is_by_bin', "");
                $partsFrom        = setRData($reqdata, 'partsFrom', "");
                $partsTo        = setRData($reqdata, 'partsTo', "");
                $pl_list_str        = setRData($reqdata, 'pl_list_str', "");
                // $totalPartNumbersData        = setRData($reqdata, 'totalPartNumbersData', "");


                // $byPartFrom = $countDetails["byPartFrom"];
                // $byPartTo = $countDetails["byPartTo"];
                // $byPartProductClass = $countDetails["byPartProductClass"];
                // $byPartPartCategory = $countDetails["byPartPartCategory"];
                $is_count_type = isset($countDetails["is_count_type"]) && $countDetails["is_count_type"] == "radioTotalCount" ? 1 : 0;
                $is_cron_available = 1;
                $total_remaining_count = 0;

                $total_open_count = 0;
                $available_open_count = 0;
                $pending_open_batches = 0;
                $is_excel_upload = 0;
                if ($isExcelInsert) {
                    $is_excel_upload = 1;
                }

                $count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_Scheduler");
                $count_num_inv_scheduler = isset($count_num_result[1]["count_num"]) ? intval($count_num_result[1]["count_num"]) + 1 : 1;




                $current_date = new DateTime($create_date);
                $end_date = new DateTime($due_date);
                $inserted_records = 0;

                // Determine how many cycles exist in the date range
                $interval = '';
                switch ($count_type) {
                    case 1: // Onetime
                        $interval = null; // No interval for onetime counts
                        break;
                    case 2: // Daily
                        $interval = 'P1D';
                        break;

                    case 3: // Weekly
                        $interval = 'P7D';
                        break;
                    case 4: // Monthly
                        $interval = 'P1M';
                        break;
                    case 5: // Yearly
                        $interval = 'P1Y';
                        break;
                    default:
                        error_log("Error: Invalid count_type.");
                        echo json_encode(["success" => false, "error" => "Invalid count_type."]);
                        break 2;  // Exit switch and case
                }



                $cycles = [];
                $current_date = new DateTime($create_date);
                $end_date = new DateTime($due_date);


                if ($count_type == 1) {
                    // Onetime count, only store the create_date
                    $cycles[] = clone $current_date;
                } elseif ($count_type == 2) {
                    // 🔹 Special case for Daily (Ensure last date is included)
                    while ($current_date <= $end_date) {
                        $day_of_week = $current_date->format('w'); // 0 = Sunday, 6 = Saturday
                        if ($day_of_week != 0 && $day_of_week != 6) { // Exclude Saturday (6) and Sunday (0)
                            $cycles[] = clone $current_date;
                        }
                        $current_date->modify('+1 day');
                    }
                } else {
                    try {
                        // Adjust end_date so it does not include an extra unintended cycle
                        $adjusted_end_date = clone $end_date;

                        $period = new DatePeriod($current_date, new DateInterval($interval), $adjusted_end_date);

                        foreach ($period as $date) {
                            if ($date >= $end_date) break; // Stop if it reaches due_date

                            // Store only DateTime objects
                            $cycles[] = clone $date;
                        }
                    } catch (Exception $e) {
                        error_log("DateInterval Error: " . $e->getMessage());
                        echo json_encode(["success" => false, "error" => "Invalid DateInterval format"]);
                        exit;
                    }
                }
                $totalCyclesforScheduler = count($cycles);
                if ($count_type > 1) {
                    $total_open_count = $totalCyclesforScheduler;
                    $available_open_count = 1;
                    $pending_open_batches = $total_open_count - $available_open_count;
                }




                $scheduler_query = "INSERT INTO INV_Scheduler 
        (count_num, per_count, company, create_by, create_date, due_date, count_status, count_type, max_count, 
        by_bin_or_part, count_name, total_remaining_count, repeat_every,
        byBinFrom, byBinTo, byBinZone, aisle, section, byPartFrom, byPartTo, byPartProductClass, byPartPartCategory, is_cron_available,
        byPartPLFrom,byPartPLTo,byPartSubLineFrom,byPartSubLineTo,byPartProductClassFrom,byPartProductClassTo,byPartPartCategoryFrom,byPartPartCategoryTo,
        total_open_count,available_open_count,pending_open_batches,is_excel_upload)
        VALUES 
        ('$count_num_inv_scheduler', '$per_count', '$company', '$create_by', '$create_date', '$due_date', 
        '$count_status', '$count_type', '$maxCount', $by_bin_or_part, '$countName', '$total_remaining_count', '$repeat_every', 
        '$byBinFrom', '$byBinTo', '$byBinZone', '$aisle', '$section', '$byPartFrom', '$byPartTo', '$byPartProductClass', '$byPartPartCategory', '$is_cron_available',
        '$byPartPLFrom','$byPartPLTo', '$byPartSubLineFrom','$byPartSubLineTo','$byPartProductClassFrom','$byPartProductClassTo','$byPartPartCategoryFrom','$byPartPartCategoryTo',
        '$total_open_count', '$available_open_count',$pending_open_batches,$is_excel_upload)";

                $scheduler_inserted = $db->Update($scheduler_query);

                if (!$scheduler_inserted) {
                    echo json_encode(["success" => false, "error" => "Failed to insert record into INV_Scheduler."]);
                    break;
                }
                // $per_count = $maxCount; 
                // Fetch inventory data dynamically

                if ($by_bin_or_part == 0) {
                    $fetchReqData = [
                        'company' => $company,
                        'byBinZone' => $byBinZone,
                        'byBinFrom' => $byBinFrom,
                        'byBinTo' => $byBinTo,
                        'aisle' => $aisle,
                        'section' => $section,
                        'byPartFrom' => $byPartFrom,
                        'byPartTo' => $byPartTo,
                        'byPartProductClass' => $byPartProductClass,
                        'byPartPartCategory' => $byPartPartCategory,
                        'is_count_type' => $is_count_type,
                        'fetchOnlyRecount' => false,
                    ];


                    if (isset($fetchReqData) && !empty($fetchReqData)) {
                        $inventoryDataResponse = fetchBinData1($fetchReqData);
                    } else {

                        $inventoryDataResponse = array();

                        echo "No data provided for fetchBinData1.";
                    }
                } else {
                    $fetchReqDataforPart = [
                        'part_pl_from' => $byPartPLFrom,
                        'part_pl_to' => $byPartPLTo,
                        'part_subline_from' => $byPartSubLineFrom,
                        'part_subline_to' => $byPartSubLineTo,
                        'part_class_from' => $byPartProductClassFrom,
                        'part_class_to' => $byPartProductClassTo,
                        'part_category_from' => $byPartPartCategoryFrom,
                        'part_category_to' => $byPartPartCategoryTo,
                        'is_by_bin' => $is_by_bin,


                        'is_count_type' => $is_count_type,
                        'fetchOnlyRecount' => false,
                    ];

                    if (isset($fetchReqDataforPart) && !empty($fetchReqDataforPart)) {
                        $inventoryDataResponse = fetchBinDataForPart($fetchReqDataforPart);
                    } else {

                        $inventoryDataResponse = array();

                        echo "No data provided for fetchBinDataForPart.";
                    }
                }


                if ($inventoryDataResponse === null || !is_array($inventoryDataResponse) || !isset($inventoryDataResponse['inventoryData'])) {
                    error_log("Error: fetchBinData returned invalid data.");
                    echo json_encode(["success" => false, "error" => "Failed to retrieve inventory data."]);
                    break; // Exit the case
                }

                $distinctBins = $inventoryDataResponse['distinctBins'];
                natsort($distinctBins);




                // Re-index array to maintain numeric keys
                $distinctBins = array_values($distinctBins);
                $bins = count($distinctBins);
                // print_r($bins);
                if (empty($bins)) {
                    error_log("Error: inventoryData  empty.");
                    echo json_encode(["success" => false, "error" => " inventoryData  is Empty."]);
                    break; // Exit the case
                }

                if ($by_bin_or_part == 1) {
                    $totalPartNumbers = $inventoryDataResponse['totalPartNumbers'];
                    // Check if $totalPartNumbers is an array and not empty
                    if (is_array($totalPartNumbers) && !empty($totalPartNumbers)) {
                        //Sort the array naturally by the 'Bin' key
                        // usort($totalPartNumbers, function ($a, $b) {
                        //     return strnatcmp($a['Bin'], $b['Bin']);
                        // });

                        // Reindex the array after sorting
                        $totalPartNumbers = array_values($totalPartNumbers);
                    } else {
                        error_log("Error: inventoryData is empty or not an array.");
                        echo json_encode(["success" => false, "error" => "InventoryData is empty or invalid."]);
                        break;
                    }

                    // Get the total count of sorted elements
                    $totalPartNumbersData = count($totalPartNumbers);
                }




                // Re-index array to maintain numeric keys

                $current_date = new DateTime($create_date);
                $end_date = new DateTime($due_date);
                $inserted_records = 0;

                // Determine how many cycles exist in the date range
                $interval = '';
                switch ($count_type) {
                    case 1: // Onetime
                        $interval = null; // No interval for onetime counts
                        break;
                    case 2: // Daily
                        $interval = 'P1D';
                        break;

                    case 3: // Weekly
                        $interval = 'P7D';
                        break;
                    case 4: // Monthly
                        $interval = 'P1M';
                        break;
                    case 5: // Yearly
                        $interval = 'P1Y';
                        break;
                    default:
                        error_log("Error: Invalid count_type.");
                        echo json_encode(["success" => false, "error" => "Invalid count_type."]);
                        break 2;  // Exit switch and case
                }



                $cycles = [];
                $current_date = new DateTime($create_date);
                $end_date = new DateTime($due_date);


                if ($count_type == 1) {
                    // Onetime count, only store the create_date
                    $cycles[] = clone $current_date;
                } elseif ($count_type == 2) {
                    // 🔹 Special case for Daily (Ensure last date is included)
                    while ($current_date <= $end_date) {
                        $day_of_week = $current_date->format('w'); // 0 = Sunday, 6 = Saturday
                        if ($day_of_week != 0 && $day_of_week != 6) { // Exclude Saturday (6) and Sunday (0)
                            $cycles[] = clone $current_date;
                        }
                        $current_date->modify('+1 day');
                    }
                } else {
                    try {
                        // Adjust end_date so it does not include an extra unintended cycle
                        $adjusted_end_date = clone $end_date;

                        $period = new DatePeriod($current_date, new DateInterval($interval), $adjusted_end_date);

                        foreach ($period as $date) {
                            if ($date >= $end_date) break; // Stop if it reaches due_date

                            // Store only DateTime objects
                            $cycles[] = clone $date;
                        }
                    } catch (Exception $e) {
                        error_log("DateInterval Error: " . $e->getMessage());
                        echo json_encode(["success" => false, "error" => "Invalid DateInterval format"]);
                        exit;
                    }
                }
                $totalCycles = count($cycles);



                $binsPerCycle = $totalCycles > 0 ? ceil($bins / $totalCycles) : $bins;
                $partsPerCycle = $totalCycles > 0 ? ceil($totalPartNumbersData / $totalCycles) : $totalPartNumbersData;

                $binIndex = 0; // Track the current bin index

                for ($i = 0; $i < count($cycles); $i++) {
                    if (!isset($cycles[$i]) || !($cycles[$i] instanceof DateTime)) {
                        throw new Exception("Invalid object at cycles[$i]");
                    }

                    $current_date = clone $cycles[$i]; // Safe cloning
                    $next_due_date = clone $current_date;



                    switch ($count_type) {
                        case 1: // Onetime
                            $next_due_date = clone $end_date;
                            break;
                        case 2: // Daily
                            break; // Due date remains the same
                        case 3: // Weekly
                            $next_due_date->modify('+7 days');
                            break;
                        case 4: // Monthly
                            $next_due_date->modify('+1 month');

                            if ($next_due_date > $end_date) {
                                $next_due_date = clone $end_date;
                            }
                            break;
                        case 5: // Yearly
                            $next_due_date->modify('+1 year');
                            break;
                    }

                    if ($next_due_date > $end_date) {
                        $next_due_date = clone $end_date;
                    }

                    $count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_BATCH");
                    $count_num = isset($count_num_result[1]["count_num"]) ? intval($count_num_result[1]["count_num"]) + 1 : 1;



                    $binStartIndex = $i * $binsPerCycle;
                    $binEndIndex = min(($i + 1) * $binsPerCycle, count($distinctBins)) - 1;
                    $binsInThisCycle = ($binEndIndex - $binStartIndex) + 1;  // Corrected bin count per cycle
                    // $per_count = min($binsInThisCycle, $maxCount - $inserted_records); // Ensure we don't exceed maxCount

                    // Check if bins are available for this cycle
                    if ($binStartIndex > $binEndIndex || !isset($distinctBins[$binStartIndex]) || !isset($distinctBins[$binEndIndex])) {
                        // Skip this cycle if no bins are available
                        continue;
                    }

                    // print_r($distinctBins);
                    // print_r("start Index", $distinctBins[$binStartIndex]);
                    // print_r("end Index", $distinctBins[$binEndIndex]);

                    $byBinFrom = isset($distinctBins[$binStartIndex]) ? $distinctBins[$binStartIndex] : "";
                    $byBinTo = isset($distinctBins[$binEndIndex]) ? $distinctBins[$binEndIndex] : "";

                    // print_r("from Bin", $byBinFrom);
                    // print_r("to Bin", $byBinTo);


                    // Skip insertion if no valid bins are assigned
                    if (empty($byBinFrom) || empty($byBinTo)) {
                        continue;
                    }







                    if ($by_bin_or_part == 1) {
                        //part process  

                        $partIndex = $i * $partsPerCycle;
                        $partEndIndex = min(($i + 1) * $partsPerCycle, count($totalPartNumbers)) - 1;
                        $binsInThisCycle = ($partEndIndex - $partIndex) + 1;  // Corrected bin count per cycle

                        if ($partIndex > $partEndIndex || !isset($totalPartNumbers[$partIndex]) || !isset($totalPartNumbers[$partEndIndex])) {
                            continue;
                        }

                        if (!$isExcelInsert) {
                            $partsFrom = isset($totalPartNumbers[$partIndex]) ? $totalPartNumbers[$partIndex] : "";
                            $partsTo = isset($totalPartNumbers[$partEndIndex]) ? $totalPartNumbers[$partEndIndex] : "";

                            // $byBinFrom = (is_array($partsFrom) && isset($partsFrom['Bin'])) ? $partsFrom['Bin'] : "";
                            // $byBinTo = (is_array($partsTo) && isset($partsTo['Bin'])) ? $partsTo['Bin'] : "";

                            // if (strnatcmp($byBinFrom, $byBinTo) > 0) {
                            //     // Swap if byBinFrom is greater than byBinTo
                            //     list($byBinFrom, $byBinTo) = array($byBinTo, $byBinFrom);
                            // }

                            if (empty($partsFrom) || empty($partsTo)) {
                                continue;
                            }
                        }
                    }

                    // Fetch updated inventory data for the selected bin range

                    if ($by_bin_or_part == 0) {
                        $fetchBinData = [
                            'company' => $company,
                            'byBinFrom' => $byBinFrom,
                            'byBinTo' => $byBinTo,
                            'byBinZone' => $byBinZone,
                            'aisle' => $aisle,
                            'section' => $section,
                            'byPartFrom' => $byPartFrom,
                            'byPartTo' => $byPartTo,
                            'byPartProductClass' => $byPartProductClass,
                            'byPartPartCategory' => $byPartPartCategory,



                            'is_count_type' => $is_count_type,

                            'fetchOnlyRecount' => false
                        ];

                        $response = fetchBinData1($fetchBinData);

                        if (!isset($response['inventoryData']) || !is_array($response['inventoryData'])) {
                            error_log("Error: fetchBinData1 returned invalid inventory data.");
                            echo json_encode(["success" => false, "error" => "Failed to retrieve updated inventory data."]);
                            break; // Exit case
                        }
                    } else {

                        if (!$isExcelInsert) {

                            $fetchReqDataforPart = [
                                'byPartFrom' => $partsFrom,
                                'byPartTo' => $partsTo,
                                'part_pl_from' => $byPartPLFrom,
                                'part_pl_to' => $byPartPLTo,
                                'part_subline_from' => $byPartSubLineFrom,
                                'part_subline_to' => $byPartSubLineTo,
                                'part_class_from' => $byPartProductClassFrom,
                                'part_class_to' => $byPartProductClassTo,
                                'part_category_from' => $byPartPartCategoryFrom,
                                'part_category_to' => $byPartPartCategoryTo,
                                'is_by_bin' => $is_by_bin,
                                'is_count_type' => $is_count_type,
                                // 'partNumberExcel' => $partNumberExcel,
                                'part_number_excel' => $part_number_excel,
                                'shadow_number_discrep' => $shadow_number_discrep,
                                'fetchOnlyRecount' => false,
                            ];
                            $response = fetchBinDataForPart($fetchReqDataforPart);

                            if (!isset($response['inventoryData']) || !is_array($response['inventoryData'])) {
                                error_log("Error: fetchBinDataForPart returned invalid inventory data.");
                                echo json_encode(["success" => false, "error" => "Failed to retrieve updated inventory data."]);
                                break; // Exit case
                            }
                        } else {

                            if ($isInvDiscrep) {
                                $allPartRows = isset($shadow_number_discrep[1]) ? $shadow_number_discrep[1] : array();
                            } else {
                                $allPartRows = isset($part_number_excel[1]) ? $part_number_excel[1] : array();
                            }



                            for ($partdata = 0; $partdata < count($allPartRows); $partdata++) {
                                $row = $allPartRows[$partdata];
                                $partNumber = "";
                                $shadowNumberDiscrep = "";
                                $excelData = [];

                                if ($isInvDiscrep) {
                                    $shadowNumberDiscrep = isset($row[1]) ? $row[1] : "";
                                    $excelData = array(1 => array(array('', $shadowNumberDiscrep)));
                                } else {
                                    $byPartPLFrom = isset($row[1]) ? $row[1] : "";
                                    $partNumber = isset($row[2]) ? $row[2] : "";
                                    $excelData = array(1 => array(array('', '', $partNumber)));
                                }

                                // Common fetch request data
                                $fetchReqDataforPart = [
                                    'part_pl_from' => $byPartPLFrom,
                                    'part_pl_to' => $byPartPLTo,
                                    'part_subline_from' => $byPartSubLineFrom,
                                    'part_subline_to' => $byPartSubLineTo,
                                    'part_class_from' => $byPartProductClassFrom,
                                    'part_class_to' => $byPartProductClassTo,
                                    'part_category_from' => $byPartPartCategoryFrom,
                                    'part_category_to' => $byPartPartCategoryTo,
                                    'is_by_bin' => $is_by_bin,
                                    'is_count_type' => $is_count_type,
                                    'company_number_discrep' => $company,
                                    'fetchOnlyRecount' => false,
                                ];

                                // Conditionally add the correct key
                                if ($isInvDiscrep) {
                                    $fetchReqDataforPart['shadow_number_discrep'] = $shadowNumberDiscrep;
                                } else {
                                    $fetchReqDataforPart['part_number_excel'] = $partNumber;
                                }

                                $response = fetchBinDataForPart($fetchReqDataforPart);


                                if (!isset($response['inventoryData']) || !is_array($response['inventoryData'])) {
                                    error_log("Error: fetchBinDataForPart returned invalid inventory data.");
                                    echo json_encode(["success" => false, "error" => "Failed to retrieve updated inventory data."]);
                                    break; // Exit case
                                }


                                foreach ($response['inventoryData'] as $item) {
                                    if (isset($item['whs_qty'])) {
                                        $binQtyArray[] = $item['whs_qty']; // Keep appending to main array
                                    }
                                    //  Collect entire inventory data row
                                    $allInventoryData[] = $item;
                                }
                            }

                            // ✅ Do the sum *after* all iterations
                            $whseQtySum = array_sum($binQtyArray);
                            $per_count = $whseQtySum;
                            $maxCount = $whseQtySum;
                        }
                    }




                    //waiting for inv_scheduler_parts

                    if ($by_bin_or_part == 0) {
                        // Calculate sum of BinQty
                        $binQtyArray = array();
                        foreach ($response['inventoryData'] as $item) {
                            if (isset($item['BinQty'])) {
                                $binQtyArray[] = $item['BinQty'];
                            }
                        }
                        // Initialize variables
                        $totalBin = 0;
                        $totalParts = 0;

                        // Check and assign distinctBins count
                        if (isset($response['distinctBins']) && is_array($response['distinctBins'])) {
                            $totalBin = count($response['distinctBins']);
                        }

                        // Check and assign totalPartType
                        if (isset($response['totalPartType'])) {
                            $totalParts = $response['totalPartType'];
                        }




                        //start here store 3 new variable 
                        // Calculate sum of BinQty

                        $binQtySum = array_sum($binQtyArray);

                        // Skip insertion if bin quantity is zero
                        if ($binQtySum <= 0) {
                            continue;
                        }

                        // Assign BinQty sum to per_count
                        $per_count = $binQtySum;
                        $maxCount = $binQtySum;
                        // $is_cron_available = 1;
                        // $is_cron_available = ($count_type == 1) ? 0 : 1;
                    } else {
                        if (!$isExcelInsert) {

                            $totalPartNumbers123 = $response['inventoryData'];

                            $binQtyArray = [];
                            foreach ($response['inventoryData'] as $item) {
                                if (isset($item['whs_qty'])) {
                                    $binQtyArray[] = $item['whs_qty'];
                                }
                            }


                            // Get the total count of sorted elements
                            // $totalPartNumbersData = count($totalPartNumbers123);


                            $whseQtySum = array_sum($binQtyArray);
                            $per_count = $whseQtySum;
                            //    $per_count = $totalPartNumbersData;
                            $maxCount = $whseQtySum;
                        }
                    }
                    //end max count calculation 

                    $current_date = clone $cycles[$i];
                    $next_due_date = clone $current_date;

                    // ... existing date calculations ...

                    // Determine cron availability
                    if ($count_type == 1) {
                        $is_cron_available = 0; // Force 0 for one-time
                    } else {
                        $today = (new DateTime())->format('Y-m-d');
                        $cycle_date = $current_date->format('Y-m-d');
                        $is_cron_available = ($cycle_date == $today) ? 0 : 1;
                    }
                    if ($isExcelInsert) {
                        $pl_list = [];
                        $totalParts = 0;
                        $uniqueBins = array();



                        foreach ($allInventoryData as $item) {
                            if (isset($item['p_l'])) {
                                $pl = addslashes($item['p_l']); // optional if you're later injecting into SQL
                                $pl_list[] = $pl;
                            }

                            // === Sum of whs_qty ===
                            if (isset($item['whs_qty'])) {
                                $totalParts += (float)$item['whs_qty'];
                            }

                            // === Collect distinct whs_location ===
                            if (isset($item['whs_location']) && $item['whs_location'] != '') {
                                $uniqueBins[$item['whs_location']] = true;
                            }
                        }


                        // Get only unique p_l values
                        $pl_list = array_values(array_unique($pl_list));
                        $pl_list_str = implode(',', $pl_list);
                        $totalBin = count($uniqueBins);
                    }

                    $batch_query = "INSERT INTO INV_BATCH
                    (count_num, per_count, company, create_by, create_date, due_date, count_status, count_type, max_count, by_bin_or_part, count_name, total_remaining_count, repeat_every,
                    byBinFrom, byBinTo, byBinZone, aisle, section, byPartFrom, byPartTo, byPartProductClass, byPartPartCategory,is_cron_available,inv_scheduler_id,
                    byPartPLFrom,byPartPLTo,byPartSubLineFrom,byPartSubLineTo,byPartProductClassFrom,byPartProductClassTo,byPartPartCategoryFrom,byPartPartCategoryTo,byPartPLList,totalBin,totalParts,totalPartsQty
                    )
                    VALUES ('$count_num', '$per_count', '$company', '$create_by', '" . $current_date->format('Y-m-d H:i:s') . "', '" . $next_due_date->format('Y-m-d H:i:s') . "',
                    '$count_status', '$count_type', '$maxCount', $by_bin_or_part, '$countName', 0, '$repeat_every',
                    '$byBinFrom', '$byBinTo', '$byBinZone', '$aisle', '$section', '$partsFrom', '$partsTo', '$byPartProductClass', '$byPartPartCategory','$is_cron_available','$count_num_inv_scheduler',
                    '$byPartPLFrom','$byPartPLTo', '$byPartSubLineFrom','$byPartSubLineTo','$byPartProductClassFrom','$byPartProductClassTo','$byPartPartCategoryFrom','$byPartPartCategoryTo','$pl_list_str','$totalBin','$totalParts','$maxCount')";
                    $db->Update($batch_query);

                    $label = $current_date->format('D M-d-Y') . " + {$countName}";
                    $scad_query = "INSERT INTO INV_SCAD
                    (company, count_num, create_by, create_date, due_date, count_status, count_type, max_count, by_bin_or_part, count_name, scanned_count, remaining_count, per_count, reason, label,is_cron_available,inv_scheduler_id
                    )
                    VALUES ('$company', '$count_num', '$create_by', '" . $current_date->format('Y-m-d H:i:s') . "', '" . $next_due_date->format('Y-m-d H:i:s') . "',
                    '$count_status', '$count_type', '$maxCount', $by_bin_or_part, '$countName', 0, 0, '$per_count', '', '$label','$is_cron_available','$count_num_inv_scheduler'
                    )";
                    $db->Update($scad_query);



                    //inv_scaduler_parts table 
                    // Get latest inserted count_num from INV_BATCH
                    $inv_batch_count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_BATCH");
                    $inv_batch_count_num = isset($inv_batch_count_num_result[1]["count_num"]) ? intval($inv_batch_count_num_result[1]["count_num"]) : 1;

                    // Get latest inserted count_num from INV_Scheduler
                    $inv_scheduler_count_num_result = $db->gData("SELECT MAX(count_num) AS count_num FROM INV_Scheduler");
                    $inv_scheduler_count_num = isset($inv_scheduler_count_num_result[1]["count_num"]) ? intval($inv_scheduler_count_num_result[1]["count_num"]) : 1;

                    // Current timestamp
                    $created_at = (new DateTime())->format('Y-m-d H:i:s');

                    if (!$isExcelInsert) {
                        // Loop through inventoryData and insert each part
                        if (!empty($response['inventoryData']) && is_array($response['inventoryData'])) {
                            foreach ($response['inventoryData'] as $item) {
                                $part_number = isset($item['PartNumber']) ? addslashes($item['PartNumber']) : '';
                                $shadow_number = isset($item['shadow_number']) ? intval($item['shadow_number']) : 0;


                                $querycheck = $db->gData("select by_bin_or_part from INV_BATCH where count_num='$inv_batch_count_num'");
                                $querycheckresult = isset($querycheck[1]["by_bin_or_part"]) ? intval($querycheck[1]["by_bin_or_part"]) : 5;

                                if ($querycheckresult == 0) {
                                    $wb_location = isset($item['Bin']) ? addslashes($item['Bin']) : '';
                                    $qty = isset($item['BinQty']) ? intval($item['BinQty']) : 0;
                                } else {
                                    $wb_location = isset($item['whs_location']) ? addslashes($item['whs_location']) : '';
                                    $qty = isset($item['whs_qty']) ? intval($item['whs_qty']) : 0;
                                }

                                // Only insert if part_number exists
                                if (!empty($part_number)) {
                                    $insert_query = "INSERT INTO inv_schedule_parts
                        (part_number, shadow_number, inv_batch_id, inv_scheduler_id, created_at,wb_location,qty,added_source)
                        VALUES ('$part_number', '$shadow_number', '$inv_batch_count_num', '$inv_scheduler_count_num', '$created_at','$wb_location','$qty',0)";
                                    $db->Update($insert_query);
                                }
                            }
                        }

                        $inserted_records++;
                    } else {

                        $inserted_records = 0;

                        foreach ($allInventoryData as $item) {
                            $part_number = isset($item['PartNumber']) ? addslashes($item['PartNumber']) : '';
                            $wb_location = isset($item['whs_location']) ? addslashes($item['whs_location']) : '';
                            $shadow_number = isset($item['shadow_number']) ? intval($item['shadow_number']) : 0;
                            $qty = isset($item['whs_qty']) ? intval($item['whs_qty']) : 0;

                            // Only insert if part_number exists
                            if (!empty($part_number)) {
                                $insert_query = "INSERT INTO inv_schedule_parts
                                (part_number, shadow_number, inv_batch_id, inv_scheduler_id, created_at,wb_location,qty,added_source)
                                VALUES ('$part_number', '$shadow_number', '$inv_batch_count_num', '$inv_scheduler_count_num', '$created_at','$wb_location','$qty',0)";
                                $db->Update($insert_query);


                                $inserted_records++;
                            }
                        }
                        // $inserted_records++;
                    }
                    if ($count_type > 1) {
                        // Calculate zero_count using $count_num_inv_scheduler instead of $inv_scheduler_id
                        $count_zero_sql = "SELECT COUNT(*) AS zero_count 
                            FROM `INV_BATCH` 
                            WHERE inv_scheduler_id = '$count_num_inv_scheduler' 
                            AND is_cron_available = 0;";
                        $zero_count_result = $db->gData($count_zero_sql);
                        $zero_count = isset($zero_count_result[1]['zero_count']) ? intval($zero_count_result[1]['zero_count']) : 0;

                        // Update available_open_count using $count_num_inv_scheduler
                        $update_sql = "UPDATE `INV_Scheduler` 
                            SET available_open_count = $zero_count 
                            WHERE count_num = '$count_num_inv_scheduler';";
                        $db->Update($update_sql);
                    }
                }


                echo json_encode(["success" => $inserted_records > 0, "records_created" => $inserted_records]);
                break;
            }
    }
} catch (Exception $ex) {
    http_response_code(500);
    echo json_encode(["error" => $ex->getMessage()]);
}







function fetchBinData1($reqdata)
{
    global $db;

    $wb_zone = setRData($reqdata, 'byBinZone', "");
    $byBinFrom = setRData($reqdata, 'byBinFrom', "");
    $byBinTo = setRData($reqdata, 'byBinTo', "");
    $aisle = setRData($reqdata, 'aisle', "");
    $section = setRData($reqdata, 'section', "");
    $company = setRData($reqdata, 'company', 1);
    $part_class = setRData($reqdata, 'byPartProductClass', "");
    $part_category = setRData($reqdata, 'byPartPartCategory', "");
    $part_from = setRData($reqdata, 'byPartFrom', "");
    $part_to = setRData($reqdata, 'byPartTo', "");
    $is_by_bin = setRData($reqdata, 'is_count_type', "");
    $count_num = setRData($reqdata, 'count_num', "");
    $by_bin_or_part = setRData($reqdata, 'by_bin_or_part', "");
    $partsCountEnable = setRData($reqdata, 'PartsCountEnable', false);

    $result = array();

    $partsCountQuery = "";
    if ($partsCountEnable) {
        if ($by_bin_or_part == 1) {
            $partsCountQuery = "COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 AND ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,";
        } else {
            $partsCountQuery = "COALESCE((SELECT SUM(qty) FROM INV_SCAN ii JOIN INV_BATCH bb ON ii.count_num=bb.count_num WHERE ii.shadow = p.shadow_number AND (bb.by_bin_or_part=1 OR ii.whse_loc=whs_location) AND ii.count_num='$count_num'), 0) AS PartsCount,";
        }
    }

    $query = "SELECT
    $partsCountQuery
    p_l AS PL,
    part_number AS PartNumber,
    part_desc AS PartDesc,
    unit_of_measure AS UOM,
    w.qty_avail AS Avail,
    w.qty_alloc AS OnPick,
    whs_code AS BinType,
    whs_location AS Bin,
    whs_qty AS BinQty,
    whs_alloc AS BinOnPick,
    whs_uom AS BinUOM,
    p_l,
    part_class,
    part_category,
    p.shadow_number,
    p.cost
FROM PARTS p
LEFT JOIN WHSELOC l ON l.whs_shadow=p.shadow_number
RIGHT JOIN WHSEBINS D ON D.wb_location = whs_location
LEFT JOIN INV_SCAN iscan1 ON iscan1.shadow = p.shadow_number AND iscan1.count_num='$count_num' AND iscan1.whse_loc=whs_location
JOIN WHSEQTY w ON whs_shadow = shadow_number
WHERE p_l LIKE '%' AND ms_shadow = shadow_number AND ms_company = 1
    AND (w.qty_avail <> 0 OR w.qty_alloc <> 0 OR whs_qty <> 0 OR whs_alloc <> 0)
    AND whs_company = '$company' AND whs_qty > 0";



    if (!$is_by_bin) {
        if ($byBinFrom && $byBinTo) {
            $query .= "  AND (whs_location BETWEEN '$byBinFrom' AND '$byBinTo')";
        } else if ($wb_zone or $section or $aisle) {
            if ($wb_zone) {
                $query .= "  AND wb_zone = '$wb_zone' ";
            }

            if ($section) {
                $query .= "  AND wb_section = '$section' ";
            }

            if ($aisle) {
                $query .= "  AND wb_aisle = '$aisle' ";
            }
        }
    } else {
        if ($part_class) {
            $query .= "  AND part_class = '$part_class' ";
        }
        if ($part_category) {
            $query .= "  AND part_category = '$part_category' ";
        }
        if ($part_from && $part_to) {
            $query .= "  AND p_l between '$part_from' and '$part_to' ";
        }
    }


    // Execute query
    $result_batch_bin_data = $db->gData($query);
    $values = array_map(function ($item) {
        return $item['BinQty'];
    }, $result_batch_bin_data);

    $values = array_values($values);
    $totalPartType = count($values);

    $totalPartNumbers = array_sum($values);

    // Prepare final response structure
    $result = [];
    if (!empty($result_batch_bin_data) && is_array($result_batch_bin_data)) {
        foreach ($result_batch_bin_data as $row) {
            $result[] = $row;
        }
    } else {
        $result = []; // Initialize as empty array if no data
    }


    $batch_bin_data = [
        'bins' => array_values(array_unique(array_map(function ($item) {
            return $item['Bin'];
        }, $result_batch_bin_data))),
        'bin_and_their_parts' => array_values($result_batch_bin_data),
    ];

    // Prepare the final response with counts and data
    $response = [
        'inventoryData' => $result,
        'distinctBins'     => $batch_bin_data['bins'],
        'totalPartNumbers' => $totalPartNumbers,
        'totalPartType' => $totalPartType,
    ];

    header('Content-Type: application/json');

    return $response;
}



function fetchBinDataForPart($reqdata)
{

    global $db;
    $part_pl_from = setRData($reqdata, 'part_pl_from', "");
    $part_pl_to            = setRData($reqdata, 'part_pl_to', "");
    $part_subline_from     = setRData($reqdata, 'part_subline_from', "");
    $part_subline_to       = setRData($reqdata, 'part_subline_to', "");
    $part_class_from       = setRData($reqdata, 'part_class_from', "");
    $part_class_to         = setRData($reqdata, 'part_class_to', "");
    $part_category_from    = setRData($reqdata, 'part_category_from', "");
    $part_category_to      = setRData($reqdata, 'part_category_to', "");
    $is_by_bin             = setRData($reqdata, 'is_by_bin', "");
    $byPartFrom = setRData($reqdata, 'byPartFrom', "");
    $byPartTo = setRData($reqdata, 'byPartTo', "");
    $part_number_excel = setRData($reqdata, 'part_number_excel', "");
    $shadow_number_discrep = setRData($reqdata, 'shadow_number_discrep', "");
    $company_number_discrep = setRData($reqdata, 'company_number_discrep', "");

    $result                = array();
    $conditions            = [];






    // Add conditions dynamically based on user input
    if ($part_pl_from && $part_pl_to) {
        $conditions[] = "p_l BETWEEN '$part_pl_from' AND '$part_pl_to'";
    } elseif ($part_pl_from) {
        $conditions[] = "p_l = '$part_pl_from'";
    } elseif ($part_pl_to) {
        $conditions[] = "p_l = '$part_pl_to'";
    }

    if ($part_subline_from && $part_subline_to) {
        $conditions[] = "part_subline BETWEEN '$part_subline_from' AND '$part_subline_to'";
    } elseif ($part_subline_from) {
        $conditions[] = "part_subline = '$part_subline_from'";
    } elseif ($part_subline_to) {
        $conditions[] = "part_subline = '$part_subline_to'";
    }

    if ($part_class_from && $part_class_to) {
        $conditions[] = "part_class BETWEEN '$part_class_from' AND '$part_class_to'";
    } elseif ($part_class_from) {
        $conditions[] = "part_class = '$part_class_from'";
    } elseif ($part_class_to) {
        $conditions[] = "part_class = '$part_class_to'";
    }

    if ($part_category_from && $part_category_to) {
        $conditions[] = "part_category BETWEEN '$part_category_from' AND '$part_category_to'";
    } elseif ($part_category_from) {
        $conditions[] = "part_category = '$part_category_from'";
    } elseif ($part_category_to) {
        $conditions[] = "part_category = '$part_category_to'";
    }
    // Add the bin range condition
    // if ($byPartFrom && $byPartTo) {
    //     $conditions[] = "part_number BETWEEN '$byPartFrom' AND '$byPartTo'";
    // } elseif ($byPartFrom) {
    //     $conditions[] = "part_number = '$byPartFrom'";
    // } elseif ($byPartTo) {
    //     $conditions[] = "part_number = '$byPartTo'";
    // }

    // Add the part number range condition (handles alphanumeric like 84762SX)
    if ($byPartFrom && $byPartTo) {
        if (is_numeric($byPartFrom) && is_numeric($byPartTo)) {
            // Numeric comparison
            $conditions[] = "CAST(SUBSTRING_INDEX(p.part_number, 'S', 1) AS UNSIGNED)
                             BETWEEN " . (int)$byPartFrom . " AND " . (int)$byPartTo;
        } else {
            // Alphanumeric comparison
            $conditions[] = "p.part_number BETWEEN '" . $byPartFrom . "' AND '" . $byPartTo . "'";
        }
    } elseif ($byPartFrom) {
        $conditions[] = "p.part_number LIKE '" . $byPartFrom . "%'";
    } elseif ($byPartTo) {
        $conditions[] = "p.part_number LIKE '" . $byPartTo . "%'";
    }




    if ($part_number_excel) {
        $conditions[] = "part_number = '$part_number_excel'";
    }
    if ($shadow_number_discrep) {
        $conditions[] = "shadow_number = '$shadow_number_discrep'";
    }
    if ($company_number_discrep) {
        $conditions[] = "whs_company = '$company_number_discrep'";
    }
    // Construct the WHERE clause dynamically
    $whereClause = implode(" AND ", $conditions);

    // $query = "SELECT p.p_l, p.part_number As PartNumber, p.part_desc, p.unit_of_measure, p.part_seq_num, p.part_subline, p.part_category, p.part_group, p.part_class, p.shadow_number, l.whs_location, l.whs_code, l.whs_qty, l.whs_uom, l.whs_alloc 
    // FROM PARTS p 
    // JOIN WHSELOC l ON l.whs_shadow = p.shadow_number 
    // WHERE l.whs_qty > 0";
    $query = "SELECT 
    p.p_l, 
    p.part_number AS PartNumber, 
    p.part_desc, 
    p.unit_of_measure, 
    p.part_seq_num, 
    p.part_subline, 
    p.part_category, 
    p.part_group, 
    p.part_class,
    p.shadow_number, 
    l.whs_location, 
    l.whs_code, 
    l.whs_qty, 
    l.whs_uom, 
    l.whs_alloc,
    l.whs_company
FROM 
    WHSEBINS D
    JOIN WHSELOC l ON D.wb_location = l.whs_location
    JOIN PARTS p ON l.whs_shadow = p.shadow_number
WHERE 
    l.whs_qty > 0";


    if (!empty($whereClause)) {
        $query .= " AND " . $whereClause;
    }

    $result_batch_bin_data = $db->gData($query);

    $values = array_map(function ($item) {
        return $item['PartNumber'];
    }, $result_batch_bin_data);
    $values = array_values($values);
    sort($values);
    $totalPartType = count($values);


    if (!empty($result_batch_bin_data) && is_array($result_batch_bin_data)) {
        foreach ($result_batch_bin_data as $row) {
            $result[] = $row;
        }
    } else {
        $result = [];
    }

    $batch_bin_data = [
        'bins' => array_values(array_unique(array_map(function ($item) {
            return $item['whs_location'];
        }, $result_batch_bin_data))),
        'bin_and_their_parts' => array_values($result_batch_bin_data),
    ];


    $response = [
        'inventoryData' => $result,
        'distinctBins' => $batch_bin_data['bins'],
        'totalPartNumbers' => $values,
        'totalPartType' => $totalPartType,
    ];

    //  Prepare the final response with counts and data
    // $response = [
    //     'inventoryData' => $result,
    //     'distinctBins'     => $batch_bin_data['bins'],
    //     'totalPartNumbers' => $batch_bin_data['bin_and_their_parts'],
    //     'totalPartType' => $totalPartType,
    // ];

    header('Content-Type: application/json');
    return $response;
}






function insert_schedules($db, $company, $count_num, $create_by, $create_date, $due_date, $count_status, $count_type, $maxCount, $byType, $byBinFrom, $byBinZone, $byPartProductClass, $byPartPartCategory, $countName, $label, $per_count)
{
    $inserted_records = 0;

    // Initialize date variables
    $start_date = strtotime($create_date);
    $end_date   = strtotime($due_date);

    $increamentor = '';

    switch ($count_type) {
        case 1:
        case 2:
            $increamentor = "+1 day";
            break;
        case 3:
            $increamentor = "+1 week";
            break;
        case 4:
            $increamentor = "+1 month";
            break;
        case 5:
            $increamentor = "+1 year";
            break;
    }

    for ($current_date = $start_date; $current_date <= $end_date; $current_date = strtotime($increamentor, $current_date)) {

        // Skip if the current date is Saturday (6) or Sunday (0)
        if (date('w', $current_date) == 6 || date('w', $current_date) == 0) {
            continue;
        }

        $to_date = strtotime($increamentor, $current_date);
        if ($to_date > $end_date) {
            $to_date = $end_date; // Ensure to_date does not exceed end_date
        }

        switch ($count_type) {
            case 1:
            case 2:
                $label = date('D M-d-Y', $current_date) . " + {$countName}";
                break;
            case 3:
                $to_date = strtotime("+1 week", $current_date);
                if ($to_date > $end_date) {
                    $to_date = $end_date; // Ensure to_date does not exceed end_date
                }
                $label = date('D M-d-Y', $current_date) . " to " . date('D M-d-Y', $to_date) . " + {$countName}";
                break;
            case 4:
                $next_date = strtotime("+1 month", $current_date); // Monthly interval
                if ($next_date > $end_date) {
                    $next_date = $end_date; // Ensure to_date does not exceed end_date
                }
                $label = date('M-Y', $current_date) . " + {$countName}";
                break;
            case 5:
                $next_date = strtotime("+1 year", $current_date); // Yearly interval
                if ($next_date > $end_date) {
                    $next_date = $end_date; // Ensure to_date does not exceed end_date
                }
                $label = date('Y', $current_date) . " + {$countName}";
                break;
        }

        // Insert the record
        $query = generateInsertQuery(
            $company,
            $count_num,
            $create_by,
            date('Y-m-d H:i:s', $current_date),
            date('Y-m-d H:i:s', $to_date),
            $count_status,
            $count_type,
            $maxCount,
            $byType,
            $byBinFrom,
            $byBinZone,
            $byPartProductClass,
            $byPartPartCategory,
            $countName,
            $label,
            $per_count
        );
        $rdata = $db->Update($query);
        $inserted_records += ($rdata > 0) ? 1 : 0;
    }

    return $inserted_records;
}

// Helper function to generate SQL insert query

// Helper function to generate SQL insert query
function generateInsertQuery($company, $count_number, $create_by, $create_date, $due_date, $count_status, $count_type, $maxCount, $byType, $byBinFrom, $byBinZone, $byPartProductClass, $byPartPartCategory, $countName, $label, $per_count)
{
    return "INSERT INTO `INV_SCAD` (`company`, `count_num`, `create_by`, `create_date`, `due_date`, `count_status`, `count_type`, `max_count`,`scanned_count`,`by_bin_or_part`,`count_name`,`per_count`,`label`)
            VALUES ('$company', '$count_number', '$create_by', '$create_date', '$due_date', '$count_status', '$count_type', '$maxCount', 0 ,'$byType', '$countName','$per_count','$label')";
}

// start functions
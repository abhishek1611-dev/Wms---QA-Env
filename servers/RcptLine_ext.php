<?php
//RcptLine -- fetch and update Rcpt Line
/*
 06/28/22 dse add open PO and po count to return for this item
              so user can change the PO if the system got it wrong
 08/23/22 dse change tote_id to get it from tote_code instead
 10/26/22 dse Add pref zone and aisle if bin is blank in getToteDetail
 05/29/24 dse Add recv_to on getBatchDetail
 06/05/24 dse Add shadow on getBatchDetail
 07/10/24 dse Addchange where clause of getPoForPart
TODO
add update function
If recvto from RCPT_SCAN == b, update bin inventory and PARTHIST too

*/



$logfile = "/tmp/RcptLine.log";
$update_table = "";
$query_table = "";
$u = true;
$DEBUG = true;
require("srv_hdr.php");
require("getToteId.php");


require_once("../include/quoteit.php");
require_once("../include/db_main.php");
require_once("../include/date_functions.php");
require_once("../include/cl_bins.php");
require_once("../include/cl_PARTS2.php");
require_once("../include/cl_PARTS2.php");
require_once("getUser.php");
require_once("updPoStat.php");
require_once("rcpt_utils.php");
require_once("../include/wr_log.php");
require_once("../include/get_contrl.php");
require_once("../include/get_option.php");


$inputdata = file_get_contents("php://input");
$reqdata = json_decode($inputdata, true);
$db = new WMS_DB;
$db1 = new WMS_DB;
if ($DEBUG) wr_log("/tmp/RcptLine.log", "Program={$_SERVER["PHP_SELF"]}");
if ($DEBUG) wr_log("/tmp/RcptLine.log", "inputData:\n{$inputdata}");

if (!isset($reqdata["action"])) {
    header('HTTP/1.1 400 Bad Request', true, 400);
    exit("Status: 400 Bad Request");
}

/* posArgs array of names and type of possible arguments
 types; 
	0 = numeric (default to 0)
	1 = string  (default to "")
        2 = datetime (default to now)
        3 = datetime (default to null)
*/
$posArgs = array(
    "batch" => 0,
    "userId" => 0,
    "po" => 0,
    "line" => 0,
    "origQty" => 0,
    "newQty" => 0,
    "tote_id" => 1,
    "shadow" => 0,
    "id_num" => 0,
    "userId" => 0,
    "onlyOpen" => 0,
    "task_id" => 0,
    "target_aisle" => 0,
    "POs" => 1,
    "origBin" => 1,
    "newBin" => 1,
    "newLoc" => 1,
    "zone" => 1,
    "target_zone" => 1,
    "task_type" => 1,
    "operation" => 1,
    "host_po_num" => 1,
    "vendor" => 1,
    "start_time" => 2,
    "end_time" => 3,
    "typeSearch" => 1,
    "orderBy" => 1
);
$action = $reqdata["action"];
if (isset($reqdata["comp"]))    $comp   = $reqdata["comp"];
else $comp = 1;
if (isset($reqdata["company"])) $comp   = $reqdata["company"];
if (isset($reqdata["rtype"]))   $rtype  = $reqdata["rtype"];
if (isset($reqdata["overage"])) $overage = $reqdata["overage"];

//parse args in posArgs
foreach ($posArgs as $var => $typ) {
    $defVal = 0;
    if ($typ == 1) $defVal = "";
    if ($typ == 2) $defVal = date("Y/m/d h:i:s");
    if ($typ == 3) $defVal = null;
    if (isset($reqdata[$var]))   $$var  = $reqdata[$var];
    else $$var = $defVal;
} // end foreach posArgs

$opt[27] = get_option($db, $comp, 27);
if ($DEBUG) wr_log("/tmp/RcptLine.log", "Switching={$action}");
$rdata = array();
$goodAction = false;
switch ($action) {
  

    case "getOpenBatches1_Dashboard": {

            function setRData($var, $fld, $def = "")
            {
                return isset($var[$fld]) ? $var[$fld] : $def;
            }
            $goodAction = true;

            // Inputs
            $page        = isset($reqdata['page']) ? intval($reqdata['page']) : 1;
            $size        = isset($reqdata['size']) ? intval($reqdata['size']) : 10;
            $search      = isset($reqdata['search']) ? trim($reqdata['search']) : '';
            $orderColumnReq = !empty($reqdata['orderColumn']) ? $reqdata['orderColumn'] : null;
            $orderDir    = (!empty($reqdata['orderDir']) && strtolower($reqdata['orderDir']) === 'desc') ? 'DESC' : 'ASC';
            $filters     = isset($reqdata['filters']) && is_array($reqdata['filters']) ? $reqdata['filters'] : [];
            $user_analytics_dash        = isset($reqdata['user_analytics_dash']) ? intval($reqdata['user_analytics_dash']) : 0;
            $user_id        = isset($reqdata['user_id']) ? intval($reqdata['user_id']) : 0;
            $offset = ($page - 1) * $size;

            // Allowed columns
            $validColumns = ["po_number", "host_po_num", "vendor", "name"];
            $virtualFields = ["Batches", "numBatches", "lineItems", "qty_ord", "prevRecvd", "thisRecvd", "openQty", "Stocked", "qty_completion"];

            $orderColumn = null;
            $needFullFetch = false;

            if ($orderColumnReq) {
                if (in_array($orderColumnReq, $validColumns)) {
                    $orderColumn = $orderColumnReq;
                } elseif (in_array($orderColumnReq, $virtualFields)) {
                    $needFullFetch = true; // PHP sort required
                    $orderColumn = $orderColumnReq;
                }
            }

            // ================= Base WHERE =================
            $where = " WHERE company = {$comp}
                        AND po_status IN (1, 2)
                         ";


            if ($host_po_num != "") $where .= " AND host_po_num LIKE '{$host_po_num}%' ";
            if ($vendor != "") $where .= " AND POHEADER.vendor LIKE '{$vendor}%' ";
            if ($typeSearch == "%") $typeSearch = "";
            if ($typeSearch != "") $where .= " AND po_type = '{$typeSearch}' ";

            // ================= Search =================
            if ($search !== '') {
                $s = addslashes($search);
                $where .= " AND (po_number LIKE '%{$s}%' 
                                OR host_po_num LIKE '%{$s}%'
                                OR POHEADER.vendor LIKE '%{$s}%'
                                OR name LIKE '%{$s}%') ";
            }

            // ================= Count =================
            $countSQL = "
                SELECT COUNT(DISTINCT host_po_num) as cnt
                FROM POHEADER
                $where
            ";
            $rc = $db->query($countSQL);
            $recordsFiltered = $db->next_record() ? intval($db->f("cnt")) : 0;
            $recordsTotal = $recordsFiltered;

            // ================= Main SQL =================
            if ($needFullFetch || !$orderColumnReq) {
                $SQL = "
        SELECT company, wms_po_num, host_po_num, po_type, vendor, po_date, num_lines,
               po_status, bo_flag, num_messages, est_deliv_date, ship_via,
               sched_date, xdock, disp_comment, comment, customer_id,
               ordernum, container, created_by
        FROM POHEADER
        $where
        GROUP BY host_po_num
    ";
            } else {
                if (!in_array($orderColumn, $validColumns)) $orderColumn = "po_number";
                $SQL = "
                   SELECT company, wms_po_num, host_po_num, po_type, vendor, po_date, num_lines,
       po_status, bo_flag, num_messages, est_deliv_date, ship_via,
       sched_date, xdock, disp_comment, comment, customer_id,
       ordernum, container, created_by
        FROM POHEADER

                    $where
                    GROUP BY host_po_num
                    ORDER BY $orderColumn $orderDir
                    LIMIT $offset, $size
                ";
            }

            $rdata = [];
            $rc = $db->query($SQL);
            while ($db->next_record()) {
                $row = [];
                foreach ($db->Record as $key => $val) {
                    if (!is_numeric($key)) $row[$key] = $val;
                }
                $rdata[] = $row;
            }

            // ================= Compute virtual fields =================
            foreach ($rdata as $rkey => $r) {
                // ================= Add statDesc =================
                $poStatus = intval($rdata[$rkey]["po_status"]);
                if ($poStatus == -1)
                    $rdata[$rkey]["statDesc"] = "BackOrders";
                elseif ($poStatus == 1)
                    $rdata[$rkey]["statDesc"] = "On Dock";
                elseif ($poStatus == 2)
                    $rdata[$rkey]["statDesc"] = "In Process";
                elseif ($poStatus == 3)
                    $rdata[$rkey]["statDesc"] = "In Putaway";
                elseif ($poStatus == 4)
                    $rdata[$rkey]["statDesc"] = "Updating";
                elseif ($poStatus > 4)
                    $rdata[$rkey]["statDesc"] = "Received";
                else
                    $rdata[$rkey]["statDesc"] = "";

                $hostPo = addslashes($r["host_po_num"]);
                // Batches & line items
                $batchSQL = "
                    SELECT DISTINCT batch_num, COUNT(*) as Items, SUM(totalQty) as 
                    thisRecvd, SUM(qty_stockd) as Stocked
                    FROM RCPT_SCAN A, POHEADER
                    WHERE host_po_num = '{$hostPo}' AND scan_status < 2 AND wms_po_num = po_number
                    GROUP BY batch_num
                ";
                $thisR = $thisS = $thisI = 0;
                $batches = "";
                $j = 0;
                $rc = $db->query($batchSQL);
                while ($db->next_record()) {
                    $batch = $db->f("batch_num");
                    $w1 = intval($db->f("thisRecvd"));
                    $w2 = intval($db->f("Stocked"));
                    $w3 = intval($db->f("Items"));
                    $thisR += $w1;
                    $thisS += $w2;
                    $thisI += $w3;
                    if ($batches <> "") $batches .= ",";
                    $batches .= $batch;
                    $j++;
                }
                $rdata[$rkey]["thisRecvd"] = $thisR;
                $rdata[$rkey]["Stocked"]   = $thisS;
                $rdata[$rkey]["Batches"]   = $batches;
                $rdata[$rkey]["numBatches"] = $j;
                $rdata[$rkey]["lineItems"] = $thisI;

                // PO totals
                $poSQL = "
                    SELECT SUM(qty_ord) as qtyOrd, SUM(qty_recvd) as prevRecvd
                    FROM POHEADER A, POITEMS
                    WHERE host_po_num = '{$hostPo}' AND poi_po_num = wms_po_num
                ";
                $rc = $db->query($poSQL);
                if ($db->next_record()) {
                    $qtyOrd    = intval($db->f("qtyOrd"));
                    $prevRecvd = intval($db->f("prevRecvd"));
                    $rdata[$rkey]["qty_ord"]   = $qtyOrd;
                    $rdata[$rkey]["prevRecvd"] = $prevRecvd;
                    $rdata[$rkey]["openQty"]   = $qtyOrd - ($prevRecvd + $thisR);

                    if ($qtyOrd > 0) {
                        $openRatio = $rdata[$rkey]["openQty"] / $qtyOrd;
                        $openRatio = max(0, min(1, $openRatio));
                        $completion = (1 - $openRatio) * 100;
                        $rdata[$rkey]["qty_completion"] = round($completion, 2) . '%';
                    } else $rdata[$rkey]["qty_completion"] = '0%';
                } else {
                    $rdata[$rkey]["qty_ord"] = 0;
                    $rdata[$rkey]["prevRecvd"] = 0;
                    $rdata[$rkey]["openQty"] = 0 - $thisR;
                    $rdata[$rkey]["qty_completion"] = '0%';
                }
            }


            // ================= User Analytics Filter =================
            // ================= User Analytics Filter =================
            if ($user_analytics_dash == 1 && $user_id > 0) {

                $sql = "SELECT batch_num FROM RCPT_USER WHERE user_id = '{$user_id}'";
                $userBatchRows = $db->gData($sql);  // returns array indexed from 1

                // Extract batch_num values into a flat array
                $userBatchNums = [];
                if (is_array($userBatchRows)) {
                    foreach ($userBatchRows as $ubRow) {
                        $userBatchNums[] = trim($ubRow['batch_num']);
                    }
                }

                // Filter $rdata: keep only rows where at least one batch matches
                $rdata = array_filter($rdata, function ($row) use ($userBatchNums) {
                    if (!isset($row['Batches']) || trim($row['Batches']) === '') return false;
                    $rowBatches = array_map('trim', explode(',', $row['Batches']));
                    foreach ($rowBatches as $b) {
                        if (in_array($b, $userBatchNums)) return true;
                    }
                    return false;
                });
                $rdata = array_values($rdata); // reindex to 0-based

                // Override counts after user filter
                $recordsTotal    = count($rdata);
                $recordsFiltered = $recordsTotal;
            }




            // ================= Filter Handling =================
            if (!empty($filters)) {
                $numericFields = ["numBatches", "lineItems", "qty_ord", "prevRecvd", "thisRecvd", "openQty", "Stocked"];
                $rdata = array_filter($rdata, function ($row) use ($filters, $numericFields) {
                    foreach ($filters as $filter) {
                        $field = setRData($filter, 'field', '');
                        $type  = strtolower(setRData($filter, 'type', ''));
                        $value = trim(setRData($filter, 'value', ''));
                        if (!$field || $value === '') continue;

                        $cell = setRData($row, $field, '');
                        if (in_array($field, $numericFields)) {
                            $cellVal = floatval($cell);
                            $filterVal = floatval($value);
                        } elseif ($field === 'qty_completion') {
                            $cellVal = floatval(str_replace('%', '', $cell));
                            $filterVal = floatval(str_replace('%', '', $value));
                        } else {
                            $cellVal = strtolower((string)$cell);
                            $filterVal = strtolower((string)$value);
                        }

                        $match = true; // default

                        if ($type == 'equals') {
                            $match = ($cellVal == $filterVal);
                        } elseif ($type == 'contains') {
                            $match = (strpos((string)$cellVal, (string)$filterVal) !== false);
                        } elseif ($type == 'startswith') {
                            $match = (strpos((string)$cellVal, (string)$filterVal) === 0);
                        } elseif ($type == 'endswith') {
                            $match = (substr((string)$cellVal, -strlen((string)$filterVal)) === (string)$filterVal);
                        } else {
                            $match = true;
                        }



                        if (!$match) return false;
                    }
                    return true;
                });
                $rdata = array_values($rdata); // reindex
                $recordsFiltered = count($rdata);
            }

            // ================= PHP sort for virtual fields =================
            if ($needFullFetch && $orderColumnReq) {
                $numericFields = ["numBatches", "lineItems", "qty_ord", "prevRecvd", "thisRecvd", "openQty", "Stocked"];
                usort($rdata, function ($a, $b) use ($orderColumnReq, $orderDir, $numericFields) {
                    if ($orderColumnReq === 'qty_completion') {
                        $valA = floatval(str_replace('%', '', $a['qty_completion']));
                        $valB = floatval(str_replace('%', '', $b['qty_completion']));
                    } elseif (in_array($orderColumnReq, $numericFields)) {
                        $valA = floatval($a[$orderColumnReq]);
                        $valB = floatval($b[$orderColumnReq]);
                    } else {
                        $valA = strtolower((string)$a[$orderColumnReq]);
                        $valB = strtolower((string)$b[$orderColumnReq]);
                    }
                    if ($valA == $valB) return 0;
                    return ($orderDir === 'DESC') ? (($valA < $valB) ? 1 : -1) : (($valA > $valB) ? 1 : -1);
                });
            }
            // 👉 Add this here
            // ================= Add statDesc =================

            // ================= Pagination =================
            $pagedData = $needFullFetch ? array_slice($rdata, $offset, $size) : $rdata;



            // ================= Helper Functions =================


            // ================= Helper Functions =================
            function parseElapsedToMinutes($input)
            {
                $input = strtolower(trim($input));
                $days = $hours = $minutes = $seconds = 0;

                if (preg_match('/(?:(\d+)d)?\s*(?:(\d+):(\d+))?/', $input, $matches)) {
                    if (isset($matches[1])) $days = intval($matches[1]);
                    if (isset($matches[2])) $hours = intval($matches[2]);
                    if (isset($matches[3])) $minutes = intval($matches[3]);
                } elseif (preg_match('/(\d+)\s*(d|day|days)/', $input, $dayMatch)) {
                    $days = intval($dayMatch[1]);
                } elseif (preg_match('/(\d+)\s*(h|hr|hrs|hour|hours)/', $input, $hourMatch)) {
                    $hours = intval($hourMatch[1]);
                } elseif (preg_match('/(\d+)\s*(m|min|mins|minute|minutes)/', $input, $minMatch)) {
                    $minutes = intval($minMatch[1]);
                } elseif (preg_match('/(\d+)\s*(s|sec|secs|second|seconds)/', $input, $secMatch)) {
                    $seconds = intval($secMatch[1]);
                } elseif (preg_match('/^\d+$/', $input)) {
                    $minutes = intval($input);
                } else {
                    preg_match('/\d+/', $input, $digits);
                    $minutes = isset($digits[0]) ? intval($digits[0]) : 0;
                }

                return $days * 1440 + $hours * 60 + $minutes + ($seconds / 60);
            }

            function formatElapsedTime($fromDate)
            {
                if (!$fromDate) return "";
                $from = new DateTime($fromDate);
                $now = new DateTime();
                $diff = $now->diff($from);

                $days = $diff->days;
                $hours = $diff->h;
                $minutes = $diff->i;

                // Format: 715d 22:13
                return sprintf("%dd %02d:%02d", $days, $hours, $minutes);
            }

            // ================= Fetch batch user info + elapsed time =================
            foreach ($pagedData as $key => $row) {
                if (!isset($row['Batches']) || trim($row['Batches']) === '') {
                    $pagedData[$key]['batchUsers'] = [];
                    $pagedData[$key]['elapse_time'] = '';
                    continue;
                }

                $batchList = explode(',', $row['Batches']);
                $batchUsersData = [];
                $elapsedDisplay = '';

                foreach ($batchList as $batchNum) {
                    $batchNum = trim($batchNum);
                    if ($batchNum === '') continue;

                    // Step 1: Get user IDs for this batch
                    $userSQL = "SELECT user_id FROM RCPT_USER WHERE batch_num = '{$batchNum}'";
                    $userIDs = [];
                    $rcUser = $db->query($userSQL);
                    while ($db->next_record()) {
                        $userIDs[] = intval($db->f('user_id'));
                    }

                    // Step 2: Get batch_date
                    $batchDateSQL = "SELECT batch_date FROM RCPT_BATCH WHERE batch_num = '{$batchNum}' LIMIT 1";
                    $batchDate = null;
                    $rcDate = $db->query($batchDateSQL);
                    if ($db->next_record()) {
                        $batchDate = $db->f('batch_date');
                    }

                    $elapseFormatted = $batchDate ? formatElapsedTime($batchDate) : '';

                    // Step 3: Fetch user info
                    $batchUserEntry = [
                        'batch_num' => $batchNum,
                        'elapse_time' => $elapseFormatted
                    ];

                    if (count($userIDs) > 1) {
                        // More than one user
                        $batchUserEntry['username'] = 'Multiple';
                        $batchUserEntry['first_name'] = '';
                        $batchUserEntry['last_name'] = '';
                    } elseif (count($userIDs) === 1) {
                        $singleId = $userIDs[0];
                        $infoSQL = "
                SELECT username, first_name, last_name
                FROM WEB_USERS
                WHERE user_id = {$singleId}
                LIMIT 1
            ";
                        $rcInfo = $db->query($infoSQL);
                        if ($db->next_record()) {
                            $batchUserEntry['username'] = $db->f('username');
                            $batchUserEntry['first_name'] = $db->f('first_name');
                            $batchUserEntry['last_name'] = $db->f('last_name');
                        } else {
                            $batchUserEntry['username'] = '';
                            $batchUserEntry['first_name'] = '';
                            $batchUserEntry['last_name'] = '';
                        }
                    } else {
                        // No user found
                        $batchUserEntry['username'] = '';
                        $batchUserEntry['first_name'] = '';
                        $batchUserEntry['last_name'] = '';
                    }

                    $batchUsersData[] = $batchUserEntry;

                    // For top-level (optional): take the first elapsed time found
                    if ($elapsedDisplay === '' && $elapseFormatted !== '') {
                        $elapsedDisplay = $elapseFormatted;
                    }
                }

                $pagedData[$key]['batchUsers'] = $batchUsersData;
                $pagedData[$key]['elapse_time'] = $elapsedDisplay;
            }


            // ================= Output =================
            echo json_encode([
                "recordsTotal" => $recordsTotal,
                "recordsFiltered" => $recordsFiltered,
                "data" => $pagedData
            ]);
            exit;
        }

} // end Switch action

if ($goodAction) { // return data not empty
    $x = json_encode($rdata);
    if ($DEBUG) wr_log("/tmp/RcptLine.log", "Response:\n{$x}");
    echo $x;
} // return data not empty
else { // return data is empty
    if ($DEBUG) wr_log("/tmp/RcptLine.log", "Status: 400\n");
    header('HTTP/1.1 400 Bad Request', true, 400);
    exit("Status: 400 Bad Request");
} // return data is empty

function chkPartOnPO($db, $shadow, $POs)
{
    $poitems = array();
    if (count($POs) < 1 or $shadow < 1) return $poitems;
    $POClause = frmtPOs4DB($POs);
    $where = <<<SQL
where poi_po_num {$POClause}
 and shadow = {$shadow}
 and poi_status < 2

SQL;

    $SQL = <<<SQL
select
poi_po_num,
host_po_num
from POITEMS, POHEADER
{$where}
and wms_po_num = poi_po_num
 
SQL;

    wr_log("/tmp/RcptLine.log", "chkPartOnPO:\n{$SQL}");
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 0;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows and $db->Record) {
            $poitems[$i]["po_number"] = $db->f("poi_po_num");
            $poitems[$i]["host_po_num"] = $db->f("host_po_num");
            //foreach ($db->Record as $key=>$data)
            //{
            //if (!is_numeric($key)) { $poitems[$i]["$key"]=$data; }
            //}
        }
        $i++;
    } // while i < numrows
    $ret = array();
    $ret["numRows"] = count($poitems);
    $i = 0;
    $ret["PO"] = $poitems;
    //if (count($poitems) > 0)
    //{
    //foreach($poitems as $fld=>$po) 
    //{ 
    //$ret["PO"][$i]=$po["poi_po_num"];
    //$i++;
    //}
    //}
    return $ret;
} // end chkPartOnPO

function getHostPO($db, $wmsPO)
{
    $ret = "";
    $SQL = <<<SQL
select
host_po_num
from POHEADER
where wms_po_num = "{$wmsPO}"

SQL;

    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
        }
        $i++;
    } // while i < numrows
    return $ret;
} // end getHostPO

function frmtPOs4DB($POs)
{
    $ret = "";
    $P = "";
    $comma = "";
    foreach ($POs as $p) {
        $P .= "{$comma}{$p}";
        $comma = ",";
    } // end foreach POs
    $wt = "=";
    $we = "";
    if (count($POs) > 1) {
        $wt = "in (";
        $we = ")";
    }
    $ret = <<<SQL
{$wt}{$P}{$we}
SQL;

    return $ret;
} // end frmtPOs4DB

function checkTask($db, $comp, $tote_id, $task_id, $task_type, $id_num, $userId, $zone)
{
    global $DEBUG;

    $rdata = array();
    $tote_num = getToteId($tote_id, $comp);
    $where = "where B.tote_company = {$comp} and A.task_status < 9";
    if (trim($tote_id) <> "") {
        if (is_numeric($tote_id))

            $where .= ' and ( A.tote_id= ' . $tote_num . ' or tote_code = "' . $tote_id . '" )';
        else
            $where .= ' and tote_code = "' . $tote_id . '" ';
    }
    if ($task_id > 0) $where .= "  and A.task_id = {$task_id}";
    if ($task_type <> "") $where .= "  and A.task_type = \"{$task_type}\"";
    if ($id_num > 0) $where .= "  and A.id_num = {$id_num}";
    if ($userId > 0) $where .= "  and A.user_id = {$userId}";
    if ($zone <> "") $where .= "  and A.last_zone = \"{$zone}\"";
    // need TOTEHDR to join company
    $SQL = <<<SQL
select
task_id,
task_type,
task_date,
task_status,
id_num,
user_id,
tote_code as tote_id,
last_zone,
last_loc,
target_zone,
target_aisle,
start_time,
end_time

from TASKS A,TOTEHDR B
{$where}
and B.tote_id = A.tote_id
order by task_id
SQL;
    if ($DEBUG) wr_log("/tmp/RcptLine.log", $SQL);
    $rdata = $db->gData($SQL);
    return $rdata;
} // end checkTask

function getToteDtl($db, $tote_id, $comp, $shadow = 0, $ordBy = "")
{
    // get tote contents by tote# or shadow regardless of function (RCV,PIC...)
    global $DEBUG;
    global $comp;
    $ret = array();
    $okToRun = true;
    $where = "";
    if (intval($tote_id) < 1 or trim($tote_id) == "") $okToRun = false;
    else $where = 'where ( A.tote_id= ' . $tote_id . ' or tote_code = "' . $tote_id . '" )';
    if ($shadow > 0) {
        $okToRun = true;
        $where = "where tote_shadow = {$shadow}";
    }
    if ($comp < 1) $okToRun = false;
    else $where .= " and tote_company = {$comp}";

    if (!$okToRun) return $ret;

    $orderby = "Order by primary_bin, p_l, part_seq_num, part_number";
    if ($ordBy <> "") {
        if ($ordBy == "1") $orderby = "Order by  p_l, part_seq_num, part_number, primary_bin";
        if ($ordBy == "2") $orderby = "Order by  p_l, primary_bin,  part_seq_num, part_number";
    } // end ordBy <> ""

    $SQL = <<<SQL
 select
tote_code as tote_id,
tote_status,
tote_location,
DATE_FORMAT(tote_lastused,"%m/%d/%y") as tote_lastused,
num_items,
tote_type,
tote_ref,
tote_item,
shadow_number,
p_l,
part_number,
part_desc,
tote_qty,
tote_uom,
qty_avail as totalQty,
primary_bin
from TOTEHDR A, TOTEDTL B, PARTS, WHSEQTY
{$where}
and B.tote_id = A.tote_id
and shadow_number = tote_shadow
and ms_company = tote_company
and ms_shadow = tote_shadow

{$orderby}
SQL;

    if ($DEBUG) wr_log("/tmp/RcptLine.log", $SQL);
    $ret = $db->gData($SQL);
    $ret["numRows"] = $db->NumRows;
    if ($ret["numRows"] > 0) foreach ($ret as $rec => $d) {
        if (trim($d["primary_bin"]) == "") { // get prodline pref zone/aisle
            $SQL = <<<SQL
select pl_perfered_zone , pl_perfered_aisle
from PRODLINE
where pl_company = {$comp}
and pl_code = "{$d["p_l"]}"
SQL;
            $rc = $db->query($SQL);
            $numrows = $db->num_rows();
            $i = 1;
            while ($i <= $numrows) {
                $db->next_record();
                if ($numrows) {
                    $ret[$rec]["primary_bin"] = "_" . $db->f("pl_perfered_zone") . "_" .
                        $db->f("pl_perfered_aisle");
                    //sprintf("%02d",$db->f("pl_perfered_aisle"));
                }
                $i++;
            } // while i < numrows
        } // get prodline pref zone/aisle
    } // end foreach ret
    return $ret;
} // end getToteDtl

function parseRcptDB($db, $record)
{ // parse scan rcpt data record (used is several spots)
    $rdata = array();
    foreach ($record as $key => $data) {
        if ($key == 'batch_date') {
            $rdata["batch_date"] = eur_to_usa($data, true);
        } else if (!is_numeric($key)) {
            $rdata["$key"] = $data;
        }
        if ($key == "scan_user") {
            $rdata["userName"] = getUser($db, $data);
            $tpo = $rdata["po_number"];
            $tbatch = $rdata["batch_num"];
            $tmp = sumPO($db, $tpo, $tbatch);
            $rdata["QtyOrd"] = $tmp["qOrd"];
            $rdata["totalRecvd"] = $tmp["qRec"];
            $rdata["qtyStocked"] = $tmp["sQty"];
            $rdata["inProcessRecvd"] = $tmp["cRec"];
            $rdata["num_lines"] = $tmp["lineCount"];
        }
    } // end foreach record
    return $rdata;
} // end parseRcptDB

function ldata($db, $SQL, $fld)
{
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $ret = $db->f($fld);
        }
        $i++;
    } // while i < numrows
    return $ret;
} // end ldata

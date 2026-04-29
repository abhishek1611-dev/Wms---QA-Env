<?php

// PICK.php -- Server for PICK.php
//03/11/22 dse initial
//03/15/22 dse add order to pick
//05/03/22 dse correct totedtl return
//05/30/22 modify ITEMPULL to add tote_id, then change updPickQty to insert tote_id where it updates the qty_picked
//05/30/22 dse correct LineTote return
//01/05/23 dse add skipLines
//08/16/23 dse add check of ok to release order to host (checkRel2Host)
//09/14/23 dse Allow pick zone to be % for all zones
//02/05/24 dse Allow order to be array for getPick and fetchPickOrder
//04/22/26 dse add if not function exists around all functions

// TODO

if (!function_exists('setRData')) {
function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}
}

$DEBUG = true;
require_once("srv_hdr.php");
require_once("getToteId.php");
$wmsInclude = "../include";
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/cl_ORDERS.php");
$db1 = new WMS_DB;

if (isset($_REQUEST["searcH"]))
    $srch = $_REQUEST["searcH"];
else
    $srch = "";
if ($DEBUG)
    wr_log("/tmp/PICK.log", "inputData={$inputdata}");
$action = $reqdata["action"];

if ($action == "")
    if (isset($reqdata["scaninput"]))
        $scaninput = $reqdata["scaninput"];
    else
        $scaninput = "";
if (isset($reqdata["company"]))
    $comp = $reqdata["company"];
else
    $comp = 1;
if (isset($reqdata["case"]))
    $case = $reqdata["case"];
else
    $case = "";
if (isset($reqdata["custname"]))
    $custname = $reqdata["custname"];
else
    $custname = "";
if (isset($reqdata["order_num"]))
    $order_num = $reqdata["order_num"];
else
    $order_num = "";
if (isset($reqdata["process"]))
    $process = $reqdata["process"];
else
    $process = "";
if (isset($reqdata["line_num"]))
    $line_num = $reqdata["line_num"];
else
    $line_num = "";
if (isset($reqdata["partNumber"]))
    $partNumber = $reqdata["partNumber"];
else
    $partNumber = "";
if (isset($reqdata["updqty"]))
    $updqty = $reqdata["updqty"];
else
    $updqty = 0;
if (isset($reqdata["pull_num"]))
    $pull_num = $reqdata["pull_num"];
else
    $pull_num = "";
if (isset($reqdata["user_id"]))
    $user_id = $reqdata["user_id"];
else
    $user_id = 0;
if (isset($reqdata["shadow"]))
    $shadow = $reqdata["shadow"];
else
    $shadow = "";
if (isset($reqdata["qtyPicked"]))
    $qtyPicked = $reqdata["qtyPicked"];
else
    $qtyPicked = "";
if (isset($reqdata["uom"]))
    $uom = $reqdata["uom"];
else
    $uom = "";
if (isset($reqdata["p_l"]))
    $p_l = $reqdata["p_l"];
else
    $p_l = "";
if (isset($reqdata["part_number"]))
    $part_number = $reqdata["part_number"];
else
    $part_number = "";
if (isset($reqdata["picked"]))
    $picked = $reqdata["picked"];
else
    $picked = "";
if (isset($reqdata["pickuom"]))
    $pickuom = $reqdata["pickuom"];
else
    $pickuom = "";
if (isset($reqdata["host_order_num"]))
    $host_order_num = $reqdata["host_order_num"];
else
    $host_order_num = "";
if (isset($reqdata["order_type"]))
    $order_type = $reqdata["order_type"];
else
    $order_type = "";
if (isset($reqdata["skipLines"]))
    $skipLines = $reqdata["skipLines"];
if (isset($reqdata["priority"]))
    $priority = $reqdata["priority"];
else
    $priority = "";
if (isset($reqdata["ship_via"]))
    $ship_via = $reqdata["ship_via"];
else
    $ship_via = "";
if (isset($reqdata["order_stat"]))
    $order_stat = $reqdata["order_stat"];
else
    $order_stat = "";
if (isset($reqdata["sortby"]))
    $sortby = $reqdata["sortby"];
else
    $sortby = array();
if (isset($reqdata["statRange"]))
    $statRange = $reqdata["statRange"];
else
    $statRange = "-1|1";
if (isset($reqdata["zone"]))
    $zone = $reqdata["zone"];
else
    $zone = "";
if (isset($reqdata["zones"]))
    $zones = $reqdata["zones"];
else
    $zones = array();
if (isset($reqdata["tote_id"]))
    $tote_code = $reqdata["tote_id"];
else if (isset($reqdata["tote_code"]))
    $tote_code = $reqdata["tote_code"];
else
    $tote_code = "";
if (isset($reqdata["totes"]))
    $totes = $reqdata["totes"];
else
    $totes = "";
if (isset($reqdata["whseLoc"]))
    $whseLoc = $reqdata["whseLoc"];
else
    $whseLoc = "";
if (isset($reqdata["origBin"]))
    $origBin = $reqdata["origBin"];
else
    $origBin = "";
if (isset($reqdata["newBin"]))
    $newBin = $reqdata["newBin"];
else
    $newBin = "";
if (isset($reqdata["qty"]))
    $qty = $reqdata["qty"];
else
    $qty = "";

if (isset($reqdata["numRows"]))
    $numRows = $reqdata["numRows"];
else
    $numRows = 10;
if (isset($reqdata["startRec"]))
    $startRec = $reqdata["startRec"];
else
    $startRec = 0;
if ($srch <> "")
    $comp = intval($srch);

// set table def and select and update fields
//$uFlds=setFldDef($db,$update_table);
//if ($query_table == $update_table) { $qFlds=$uFlds; }
//else                              { $qFlds=setFldDef($db,$query_table); }

//$upd_flds=setFlds($db,$uFlds);
//$sel_flds=setFlds($db,$qFlds);

if ($DEBUG)
    wr_log("/tmp/PICK.log", "Switching={$action}");
$rdata = array();
switch ($action) {
  

    case "fetchOrderDashboard": {
            $comp = intval(setRData($reqdata, 'company', 0));
            $page = max(1, intval(setRData($reqdata, 'page', 1)));
            $size = max(1, intval(setRData($reqdata, 'size', 10)));
            $search = trim(setRData($reqdata, 'search', ''));
            $orderColumn = setRData($reqdata, 'orderColumn', 'whse_loc');
            $orderDir = strtoupper(setRData($reqdata, 'orderDir', 'ASC'));
            $orderDir = ($orderDir === 'DESC') ? 'DESC' : 'ASC';
            $filtersRaw = setRData($reqdata, 'filters', []);
            $filters = is_array($filtersRaw) ? $filtersRaw : [];

            $scaninput = isset($reqdata['scaninput']) ? $reqdata['scaninput'] : "";
            $order_num = isset($reqdata['order_num']) ? $reqdata['order_num'] : "";
            $host_order_num = isset($reqdata['host_order_num']) ? $reqdata['host_order_num'] : "";
            $process = isset($reqdata['process']) ? $reqdata['process'] : "";
            $lookupBy = 0;
            $awhere = "";

            if ($scaninput != "") {
                $SQL = "select order_num from ORDERS where company = {$comp} and host_order_num = '" . addslashes($scaninput) . "'";
                // $SQL = "select order_num from ORDERS where company = {$comp} and host_order_num = '{$scaninput}";
                $order_num = gorderNum($db, $SQL);
                $tote_id = getToteId($scaninput);
                if ($order_num > 0) $lookupBy = 1;
                if ($order_num < 1) {
                    $SQL = "select order_num from ORDTOTE where tote_id = {$tote_id}";
                    $order_num = gorderNum($db, $SQL);
                    if ($order_num > 0) $lookupBy = 2;
                }
            } else {
                $lookByOrder = true;
                if ($order_num != "")
                    $awhere .= " and order_num = '" . addslashes($order_num) . "' ";
                if ($host_order_num != "")
                    $awhere .= " and host_order_num = '" . addslashes($host_order_num) . "' ";
                if (!isset($tote_id))
                    $tote_id = 0;
                if ($tote_id > 0) {
                    $lookByOrder = false;
                    $awhere = " where tote_id = '" . addslashes($tote_id) . "' ";
                }
                if ($lookByOrder) {
                    $SQL = "select order_num from ORDERS where company = {$comp} {$awhere}";
                    // $SQL = "select order_num from ORDERS where company = {$comp} ";
                } else {
                    $SQL = "select order_num from ORDTOTE {$awhere}";
                    // $SQL = "select order_num from ORDTOTE ";
                }
                $rc = $db->query($SQL);
                $numrows = $db->num_rows();
                $order_num = 0;
                $i = 1;
                while ($i <= $numrows) {
                    $db->next_record();
                    $order_num = $db->f("order_num");
                    $i++;
                }
            }

            $ret = array();

            if ($order_num > 0) {
                $ord = getOrd($db, $order_num);
                $lines = getItems($db, $order_num, 0);
                $totes = getTotes($db, $order_num);
                $open = countOpenItems($db, $order_num);
                $picked = countPickedItems($db, $order_num, $lines);

                // Working on $picked["Items"] array
                $items = $picked["Items"];

                // Filter function for one filter
                function itemMatchesFilter($item, $filter)
                {
                    $field = $filter['field'];
                    $type = strtolower($filter['type']);
                    $val = $filter['value'];
                    $itemVal = isset($item[$field]) ? (string)$item[$field] : '';

                    switch ($type) {
                        case 'contains':
                            return stripos($itemVal, $val) !== false;
                        case 'equals':
                            return strcasecmp($itemVal, $val) === 0;
                        case 'startswith':
                            return stripos($itemVal, $val) === 0;
                        case 'endswith':
                            return (strlen($itemVal) >= strlen($val)) && (strcasecmp(substr($itemVal, -strlen($val)), $val) === 0);
                        case 'gte':
                            return is_numeric($itemVal) && ((float)$itemVal >= (float)$val);
                        case 'lte':
                            return is_numeric($itemVal) && ((float)$itemVal <= (float)$val);
                        default:
                            return true;
                    }
                }

                // Apply all filters
                if (count($filters) > 0) {
                    $items = array_filter($items, function ($item) use ($filters) {
                        foreach ($filters as $filter) {
                            if (!itemMatchesFilter($item, $filter)) return false;
                        }
                        return true;
                    });
                }

                // Global search filter on whse_loc, part_number, p_l
                if ($search != '') {
                    $searchLower = strtolower($search);
                    $items = array_filter($items, function ($item) use ($searchLower) {
                        $haystack = strtolower(
                            (isset($item['whse_loc']) ? $item['whse_loc'] : '') . ' ' .
                                (isset($item['part_number']) ? $item['part_number'] : '') . ' ' .
                                (isset($item['p_l']) ? $item['p_l'] : '')
                        );
                        return strpos($haystack, $searchLower) !== false;
                    });
                }

                // Sorting
                $orderKey = $orderColumn;
                $validColumns = array('whse_loc', 'part_number', 'qty_ord', 'qty2Pick', 'qtyPicked');
                if (!in_array($orderKey, $validColumns)) $orderKey = 'whse_loc';

                usort($items, function ($a, $b) use ($orderKey, $orderDir) {
                    $aVal = isset($a[$orderKey]) ? $a[$orderKey] : null;
                    $bVal = isset($b[$orderKey]) ? $b[$orderKey] : null;

                    if (is_numeric($aVal) && is_numeric($bVal)) {
                        $cmp = $aVal - $bVal;
                    } else {
                        $cmp = strcmp((string)$aVal, (string)$bVal);
                    }
                    return strtolower($orderDir) === 'asc' ? $cmp : -$cmp;
                });

                $recordsTotal = count($picked["Items"]);
                $recordsFiltered = count($items);

                // Pagination
                $offset = ($page - 1) * $size;
                $pagedItems = array_slice($items, $offset, $size);

                $ret["by"] = $lookupBy;
                $ret["Order"] = $ord;
                $ret["Items"] = array_values($pagedItems);
                $ret["Totes"] = $totes;
                $ret["unPicked"] = $open;
                $ret["qtyOrd"] = $picked["Totals"]["qtyOrd"];
                $ret["qty2Ship"] = $picked["Totals"]["qty2Ship"];
                $ret["qty2Pick"] = $picked["Totals"]["qty2Pick"];
                $ret["qtyPicked"] = $picked["Totals"]["qtyPicked"];
                $ret["LineTote"] = array();

                if ($lookupBy == 2 and $scaninput != "" and $process == "PACK") {
                    $rc = updOrdTote($db, $order_num, $tote_id, " ", "PACK");
                }

                if (count($totes) > 0) {
                    $i = 1;
                    foreach ($totes as $key => $t) {
                        $tote_num = $t["tote_num"];
                        $tmp = getToteDtl($db, $order_num, $tote_num);
                        if (isset($tmp[1]) and count($tmp[1]) > 0) {
                            foreach ($tmp as $kkey => $ttt) {
                                $ret["LineTote"][$i] = $ttt;
                            }
                        }
                        $i++;
                    }
                }
            } else {
                // No order found, return empty records
                $ret = [
                    "by" => 0,
                    "Order" => null,
                    "Items" => [],
                    "Totes" => [],
                    "unPicked" => 0,
                    "qtyOrd" => 0,
                    "qty2Ship" => 0,
                    "qty2Pick" => 0,
                    "qtyPicked" => 0,
                    "LineTote" => []
                ];
                $recordsTotal = 0;
                $recordsFiltered = 0;
            }

            $response = [
                "draw" => intval(setRData($reqdata, 'draw', 0)),
                "recordsTotal" => $recordsTotal,
                "recordsFiltered" => $recordsFiltered,
                "data" => $ret["Items"],
                "extra" => [
                    "order" => $ret["Order"],
                    "totes" => $ret["Totes"],
                    "unPicked" => $ret["unPicked"],
                    "qtyOrd" => $ret["qtyOrd"],
                    "qty2Ship" => $ret["qty2Ship"],
                    "qty2Pick" => $ret["qty2Pick"],
                    "qtyPicked" => $ret["qtyPicked"],
                    "LineTote" => $ret["LineTote"]
                ]
            ];

            echo json_encode($response);
            break;
        }


} // end switch reqdata action
// SWITCH


if (!function_exists('setStat')) {
function setStat($in)
{
    $w = "";
    switch ($in) {
        case -1:
            $w = "Awaiting Product";
            break;
        case 0:
            $w = "Not Released";
            break;
        case 1:
            $w = "Awaiting Pick";
            break;
        case -2:
            $w = "Zero Picked";
            break;
        case 2:
            $w = "Being Picked";
            break;
        case 3:
            $w = "Being Packed";
            break;
        case 4:
            $w = "In Shipping";
            break;
        case 5:
            $w = "Whse Done";
            break;
        case 6:
            $w = "Sent to Host";
            break;
        case 7:
            $w = "Complete";
            break;
        case 9:
            $w = "Done/Delete";
            break;
    } // end switch in
    return $w;
} // end setStat
}

if (!function_exists('getItems')) {
function getItems($db, $order, $line = 0)
{
    // get items
    $awhere = "";
    if ($line > 0)
        $awhere .= " and line_num = {$line}\n";
    $SQL = <<<SQL
select
ord_num,
line_num,
shadow,
p_l,
part_number,
part_desc,
uom,
qty_ord,
qty_ship,
qty_bo,
qty_avail,
min_ship_qty,
case_qty,
inv_code,
line_status,
hazard_id,
zone,
whse_loc,
qty_in_primary,
num_messg,
part_weight,
part_subline,
part_category,
part_group,
part_class,
item_pulls,
specord_num,
inv_comp
from ITEMS
where ord_num = {$order}
{$awhere}

SQL;
    $ret = $db->gData($SQL);
    return $ret;
} // end getItems
}

if (!function_exists('getItems1')) {
function getItems1($db, $order, $line = 0, $sortby = 0)
{
    // get itempulls for a line or an order
    $where = bldOrderWhere($order, "A.ord_num");
    $awhere = "";
    if ($line > 0)
        $awhere .= " and line_num = {$line}\n";
    $orderby = "";
    if ($sortby == 1)
        $orderby = "order by whse_loc , A.ord_num, line_num";

    $SQL = <<<SQL
select 
A.ord_num,
A.line_num,
pull_num,
user_id,
company,
A.shadow,
B.p_l,
B.part_number,
B.part_desc,
A.zone,
A.whse_loc ,
qty_ord,
qtytopick,
qty_picked,
uom_picked,
qty_verified,
unit_of_measure as uom,
totes,
zero_picked,
zpuser,
qty_avail
 from ITEMPULL A, PARTS B, ITEMS C
{$where}
and shadow_number = A.shadow
and C.ord_num = A.ord_num
and C.line_num = A.line_num
{$awhere}
{$orderby}

SQL;
    wr_log("/tmp/PICK.log", $SQL);
    $ret = $db->gData($SQL);
    return $ret;
} // end getBins
}


if (!function_exists('getBins')) {
function getBins($db, $order, $line)
{
    // get itempulls for a line or an order
    $awhere = "";
    if ($line > 0)
        $awhere .= " and line_num = {$line}\n";

    $SQL = <<<SQL
select * from ITEMPULL
where ord_num = {$order}
{$awhere}

SQL;
    $ret = $db->gData($SQL);
    return $ret;
} // end getBins
}

if (!function_exists('getPick')) {
function getPick($db, $order, $line = 0, $zones = array(), $pull = 0, $user_id = 0, $zeros = 0)
{
    global $DEBUG;
    global $skipLines;
    // get itempulls for a order in Bin Sequence or an line
    $awhere = "";
    $where = bldOrderWhere($order);

    if ($line > 0)
        $awhere .= " and A.line_num = {$line}\n";
    if ($pull > 0)
        $awhere .= " and A.pull_num = {$pull}\n";
    if ($zeros > 0) { // search for zero picked regardless of user
        $awhere .= " and A.zero_picked > 0\n";
    } // search for zero picked regardless of user
    else { // only search for items that have not been zero picked
        $awhere .= <<<SQL
 and A.zero_picked = 0
-- and (user_id = 0 or user_id = {$user_id})

SQL;
    } // only search for items that have not been zero picked

    //if ($zone <> "") $awhere.=" and A.zone like \"{$zone}%\"\n";
    // select only open picks
    $awhere .= " and A.qty_picked < A.qtytopick";
    if ($DEBUG)
        wr_log("/tmp/PICK.log", "Zones: " . json_encode($zones));
    if (!empty($zones) and !isset($zones["%"])) {
        $z1 = " and A.zone in (";
        $comma = "";
        foreach ($zones as $z) {
            $z1 .= "{$comma}\"{$z}\"";
            $comma = ",";
        }
        $awhere .= "{$z1})\n";
    } // end zones not empty
    if (isset($skipLines) and is_array($skipLines) and count($skipLines) > 0) { // its a array of lines
        foreach ($skipLines as $n => $v)
            $awhere .= <<<SQL
   and (ord_num <> {$v["ordNum"]}
   and line_num <> {$v["lineNum"]}
   and pull_num <> {$v["pullNum"]})

SQL;
    } // skipLine is a array of lines


    $order_by = "order by A.whse_loc,B.p_l,B.part_number\n";

    $SQL = <<<SQL
select 
A.ord_num,
A.line_num,
A.pull_num,
A.user_id,
A.company,
A.zone,
A.whse_loc,
B.p_l,
B.part_number,
B.part_desc,
A.qtytopick,
B.uom,
B.qty_ord,
B.qty_ship,
B.qty_avail,
B.case_qty,
A.qty_picked,
A.uom_picked,
zero_picked,
zpuser,
A.shadow
from ITEMPULL A,ITEMS B
{$where}
and B.ord_num = A.ord_num
and B.line_num = A.line_num
{$awhere}
{$order_by}

SQL;
    if ($DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $ret = $db->gData($SQL);
    if (!isset($zone))
        $zone = "";
    if (!empty($zones) and count($ret) < 1)
        return array("errCode" => -35, "errText" => "No Records for Zone:{$zone}");
    else
        return $ret;
} // end getPick
}

if (!function_exists('getUnPickOrders')) {
function getUnPickOrders($db, $comp, $zone = "", $user_id = 0)
{
    // selects only open picks
    $awhere = "";
    if ($zone <> "")
        $awhere .= " and zone like \"{$zone}%\"\n";
    $order_by = "order by zone,priority,ord_num\n";
    $SQL = <<<SQL
select distinct zone,
priority,
ord_num,
count(*) as num_lines,
sum((qtytopick - qty_picked)) as units
from ITEMPULL, ORDERS
where qty_picked < qtytopick
and order_num = ord_num
and order_stat < 2
and ITEMPULL.company = {$comp}
-- and (user_id = 0 or user_id = {$user_id})
{$awhere}
group by zone,ord_num
{$order_by}

SQL;
    $ret = $db->gData($SQL);
    if ($zone <> "" and count($ret) < 1)
        return array("errCode" => -35, "errText" => "No Records for Zone:{$zone}");
    else
        return $ret;
} // end getUnPickOrders
}

if (!function_exists('getOrderZones')) {
function getOrderZones($db, $order, $user_id = 0)
{
    $SQL = <<<SQL
select distinct
ord_num,
zone,
count(*) as num_lines,
sum(qtytopick) as qtytopick,
sum(qty_picked) as qty_picked
from ITEMPULL, ORDERS
where order_num = {$order}
-- and (user_id = 0 or user_id = {$user_id})
and order_stat < 2
group by ord_num, zone

SQL;
    $ret = $db->gData($SQL);
    if (count($ret) < 1) { // no open order found, lets see if it's valid and get status
        $SQL = <<<SQL
select order_stat from ORDERS
where order_num = {$order}
SQL;
        $ret1 = $db->gData($SQL);
        if (count($ret1) < 1)
            return array("errCode" => -35, "errText" => "No Records for Order: {$order}");
        else
            return array("errCode" => 1, "errText" => "Order: {$order} has no items in this zone or is complete");
    } // no open order found, lets see if it's valid and get status
    else
        return $ret;
} // end getOrderZones
}

if (!function_exists('getOrderToPick')) {
function getOrderToPick($db, $host_order, $user_id = 0)
{
    global $case;
    global $DEBUG;
    $extraWhere = "";
    if ($case <> "" and $case <> "showAll")
        $extraWhere = "and order_stat < 3";
    else
        $extraWhere = <<<SQL
and ((user_id = 0 or user_id = {$user_id})
 or (qty_picked < qtytopick and zpuser <> {$user_id}))
SQL;
    if (is_array($host_order) and count($host_order) > 0) {
        $w = "";
        $comma = "";
        foreach ($host_order as $o) {
            $w .= "{$comma}{$o}";
            $comma = ",";
        }
        $where = "where ord_num in ({$w})";
    } // end order is array
    else {
        $where = <<<SQL
where host_order_num = "{$host_order}"

SQL;
    }

    $SQL = <<<SQL
select distinct
 ORDERS.company, order_num, host_order_num, order_type, order_stat, priority,
num_lines, date_required, enter_date, enter_by, ship_complete, ORDERS.ship_via,
customer_id,
name,
addr1,
addr2,
city,
state,
zip,
ctry,
phone,
mdse_type,
drop_ship_flag,
zones,
special_instr,
shipping_instr,
zone,
sum(qtytopick) as qtytopick,
sum(qty_picked) as qty_picked
from ITEMPULL, ORDERS, CUSTOMERS
{$where}
and ord_num = order_num
{$extraWhere}
and customer_id = customer
group by ord_num, zone

SQL;
    if ($DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $ret = $db->gData($SQL);
    if (count($ret) < 1) { // no open order found, lets see if it's valid and get status
        $SQL = <<<SQL
select order_stat,order_num from ORDERS
{$where}
SQL;
        $ret1 = $db->gData($SQL);
        if (count($ret1) < 1)
            return array("errCode" => -35, "errText" => "No Records for Order: {$host_order}");
        else
            return array("errCode" => 1, "errText" => "Order: {$host_order} has no items in this Zone or is complete");
    } // no open order found, lets see if it's valid and get status
    else {
        //correct num_lines incase there are missing line#'s
        $SQL = <<<SQL
select count(*) as cnt from ORDERS, ITEMS {$where}
and ord_num = order_num
SQL;
        $ret[1]["num_lines"] = loadCnt($db, $SQL);
        $ret[1]["zones"] = $ret[1]["zone"];
        if ($db->NumRows > 1) { //consolidate the order and sum up zones
            $zones = "";
            foreach ($ret as $rec => $w) {
                $comma = ",";
                if (!strlen($zones))
                    $comma = "";
                $zones .= "{$comma}{$w["zone"]}";
            } // end foreach ret
            $ret[1]["zones"] = $zones;
        } //consolidate the order and sum up zones
    }
    return $ret;
} // end getOrderToPick
}

if (!function_exists('getUsers')) {
function getUsers($db, $order)
{
    // get itempulls for an order
    $awhere = "group by ord_num,user_id";

    $SQL = <<<SQL
select distinct ord_num, user_id, count(*) as cnt from ITEMPULL
where ord_num = {$order}
{$awhere}

SQL;
    $ret = $db->gData($SQL);
    return $ret;
} // end getBins
}
if (!function_exists('updOrdTote')) {
function updOrdTote($db, $order, $tote, $zone, $loc)
{
    global $DEBUG;
    if ($zone == "")
        $zone = substr($loc, 0, 1);
    $SQL = <<<SQL
insert into ORDTOTE
(order_num, tote_id, last_zone, last_loc)
values ( {$order},{$tote}, "{$zone}", "{$loc}")
ON DUPLICATE KEY UPDATE
 last_loc="{$loc}"

SQL;

    if ($DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $rc = $db->Update($SQL);
    return $rc;
} // end updOrdTote
}

if (!function_exists('updOrdTote2')) {
function updOrdTote2($db, $order, $tote, $zone, $loc)
{
    global $DEBUG;
    if ($zone == "")
        $zone = substr($loc, 0, 1);
    $SQL = <<<SQL
update ORDTOTE
set last_zone="{$zone}",
    last_loc="{$loc}"
where order_num = {$order}
and tote_id = {$tote}

SQL;

    if ($DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $rc = $db->Update($SQL);
    return $rc;
} // end updOrdTote2
}


if (!function_exists('getPartBinCount')) {
function getPartBinCount($db, $comp, $shadow, $whseLoc)
{
    global $DEBUG;
    $SQL = <<<SQL
select count(*) as cnt
from WHSELOC
where whs_company = {$comp}
and whs_shadow = {$shadow}
and whs_location = "{$whseLoc}"

SQL;
    if ($DEBUG)
        wr_log("/tmp/PICK.log", "{$SQL}");
    $rc1 = $db->query($SQL);
    $cnt = $db->Row[0]["cnt"];
    return $cnt;
} // end getPartBinCount
}

if (!function_exists('getOrd')) {
function getOrd($db, $order_num)
{
    global $DEBUG;
    if (intval($order_num) < 1)
        return array();
    $SQL = <<<SQL
 select 
order_num,
company,
order_type,
host_order_num,
customer_id,
name,
addr1,
addr2,
city,
state,
zip,
ctry,
cust_po_num,
enter_by,
enter_date,
wms_date,
pic_release,
pic_done,
wms_complete,
date_required,
priority,
ship_complete,
order_stat,
num_lines,
spec_order_num,
mdse_type,
ORDERS.ship_via,
conveyor,
drop_ship_flag,
special_instr,
shipping_instr,
zones,
o_num_pieces,
messg,
track_recs
 from ORDERS, CUSTOMERS
where order_num = {$order_num}
and customer = customer_id

SQL;
    $ret = $db->gData($SQL);
    if ($DEBUG)
        wr_log("/tmp/PICK.log", "{$SQL}");
    if (isset($ret[1]))
        return $ret[1];
    else
        return array();
} // end getOrd
}

if (!function_exists('getTotes')) {
function getTotes($db, $order_num, $tote = 0)
{
    global $DEBUG;
    if (intval($order_num) < 1)
        return array();
    $awhere = "";
    if ($tote > 0)
        $awhere = "and tote_id = {$tote}";

    $SQL = <<<SQL
select  
order_num,
A.tote_id as tote_num,
tote_code as tote_id, last_zone, last_loc
from ORDTOTE A, TOTEHDR B
where order_num= {$order_num}
and B.tote_id = A.tote_id
{$awhere}

SQL;
    if ($DEBUG)
        wr_log("/tmp/PICK.log", "{$SQL}");
    $ret = $db->gData($SQL);
    return $ret;
} // end getTote
}

if (!function_exists('getToteDtl')) {
function getToteDtl($db, $order_num, $tote_id)
{
    global $DEBUG;
    if (intval($tote_id) < 1)
        return array();
    $SQL = <<<SQL
select
tote_id,
tote_item,
ord_num,
line_num,
p_l,
part_number,
part_desc,
tote_shadow,
qty_ord,
tote_qty,
tote_uom,
qty_avail,
min_ship_qty,
hazard_id,
part_weight,
specord_num
from TOTEDTL,ITEMS
where tote_id = {$tote_id}
and ord_num = {$order_num}
and shadow = tote_shadow
order by tote_id,line_num

SQL;
    if ($DEBUG)
        wr_log("/tmp/PICK.log", "{$SQL}");
    $ret = $db->gData($SQL);
    return $ret;
} // end getToteDtl
}

if (!function_exists('gorderNum')) {
function gorderNum($db, $SQL)
{
    $order_num = 0;
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $order_num = $db->f("order_num");
        }
        $i++;
    } // while i < numrows
    return $order_num;
} // end gorderNum
}

if (!function_exists('countOpenItems')) {
function countOpenItems($db, $order_num)
{
    $ret = array();
    $SQL = <<<SQL
 select distinct ifnull(zone," ") as zone,count(*) as cnt
from ITEMPULL
  where ord_num = {$order_num}
 and zone like "%"
 and qty_picked <> qtytopick

SQL;
    $stat = array();
    $nr = 0;
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $zone = $db->f("zone");
            $cnt = $db->f("cnt");
            if ($cnt > 0) {
                $stat[$i]["zone"] = $zone;
                $stat[$i]["numRows"] = $cnt;
                $nr++;
            }
        }
        $i++;
    } // while i < numrows
    $ret = $stat;
    return $ret;
} // end countOpenItems
}

if (!function_exists('verifyPack')) {
function verifyPack($db, $comp, $totes, $shadow, $order, $updqty = 0)
{
    // totes is a comma separated string of all totes to check
    // if update qty is set, update the qty after read is successful
    // returns array of records
    // or rc array of status
    // > 0  rc=number of records updated
    // -1 rc=no records found
    global $DEBUG;

    $SQL = <<<SQL
select
tote_id,
tote_qty,
line_num,
pull_num,
shadow,
qty_picked,
qty_verified
from ITEMPULL,TOTEDTL
where ord_num = {$order}
and company = {$comp}
and tote_id in ({$totes})
and tote_shadow = shadow
and qty_verified < qty_picked

SQL;

    if ($DEBUG)
        wr_log("/tmp/PICK.log", "{$SQL}");
    $ret = array();
    $sret = array();
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 0;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows and $db->Record) {
            foreach ($db->Record as $key => $data) {
                if (!is_numeric($key)) {
                    $ret[$i]["$key"] = $data;
                }
            }
        }
        $i++;
    } // while i < numrows
    $rtype = 0;
    if ($updqty <> 0 and $numrows > 0) { // update 1st record I find
        $ctrlQty = $updqty;
        foreach ($ret as $key => $data) {
            $qty1 = $data["qty_picked"];
            $qty = $data["qty_verified"];
            if ($ctrlQty > 0 and $qty <= $ctrlQty) {
                $uqty = $qty + $ctrlQty;
                if ($uqty > $qty1) {
                    $uqty = $qty1;
                    $ctrlQty = $ctrlQty - $uqty;
                }
                if ($uqty <> 0) {
                    $SQL = <<<SQL
update ITEMPULL
set qty_verified = {$uqty}
where ord_num = {$order}
and line_num = {$data["line_num"]}
and pull_num = {$data["pull_num"]}
and shadow = {$data["shadow"]}

SQL;
                    if ($DEBUG)
                        wr_log("/tmp/PICK.log", "{$SQL}");
                    $rc = $db->Update($SQL);
                    $ret1["rc"] = $rc;
                    $rtype = 1;
                } // uqty <> 0
            }
            if ($ctrlQty < 1)
                break;
        } // end foreach ret
    } // update 1st record I find
    if ($numrows < 1) {
        $ret1["rc"] = -1;
        $rtype = 2;
    }
    if ($rtype > 0)
        return $ret1;
    else
        return $ret;
} // end verifyPack
}

if (!function_exists('scanOrd')) {
function scanOrd($db, $order, $shadow, $qty, $uom, $user = 0)
{
    // see if record for this shadow is there, same part, order and user
    // if so update qty
    // else get new scan line number and insert a new record
    $totqty = $qty;
    $rcode = -35;
    $scanLine = 0;
    $msg = "";
    if (checkPartOnOrder($db, $order, $shadow) < 1)
        $msg = "The Part is not on this Order";
    $SQL = <<<SQL
select
scan_line,
qty_scan
from PACKSCAN 
where ord_number = {$order}
and shadow = {$shadow}
and checker = {$user}

SQL;
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $scanLine = $db->f("scan_line");
            $totqty = $db->f("qty_scan");
        }
        $i++;
    } // while i < numrows
    if ($scanLine > 0) { // query was succesful, update the row
        $SQL = <<<SQL
 update PACKSCAN
 set qty_scan = qty_scan + $qty
 where ord_number = {$order}
 and shadow = {$shadow}
 and checker = {$user}
 and scan_line = {$scanLine}

SQL;
        $totqty = $totqty + $qty;
        $rc = $db->Update($SQL);
    } // query was succesful, update the row
    else { // check if valid part for this order and add new scan record
        $SQL = <<<SQL
   select line_num,qty_ord
   from ITEMS
   where ord_num = {$order}
   and shadow = {$shadow}
SQL;

        $rc = $db->query($SQL);
        $numrows = $db->num_rows();
        $i = 1;
        while ($i <= $numrows) {
            $db->next_record();
            if ($numrows) {
                $lineNum = $db->f("line_num");
                $qtyOrd = $db->f("qty_ord");
            }
            $i++;
        } // while i < numrows
        if ($numrows > 0) { // line item found
            $scanLine = getMaxScanLine($db, $order, $lineNum);
            $scanLine++;
            $SQL = <<<SQL
   insert into PACKSCAN
   (ord_number, line_num, shadow, qty_scan, checker, scan_line, scan_tote, uom)
  values
   ({$order},{$lineNum},{$shadow},{$qty},{$user},{$scanLine},0,"{$uom}")

SQL;
            $rc = $db->Update($SQL);
        } // line item found
        else { // line not found, add new scan record
            // get next scan line of line_num 0
            $scanLine = getMaxScanLine($db, $order, 0);
            $scanLine++;
            $SQL = <<<SQL
   insert into PACKSCAN
   (ord_number, line_num, shadow, qty_scan, checker, scan_line, scan_tote, uom)
  values
   ({$order},0,{$shadow},{$qty},{$user},{$scanLine},0,"{$uom}")
SQL;
            $rc = $db->Update($SQL);
            $rcode = -1;
        } // line not found, add new scan record
    } // check if valid part for this order and add new scan record
    $ret = array("rc" => $rc);
    if ($rcode == -1)
        $ret["errText"] = "The Part is not on this Order";
    if ($msg <> "")
        $ret["errText"] = $msg;
    $ret["totQty"] = $totqty;
    return $ret;
} // end scanOrd
}

if (!function_exists('getMaxScanLine')) {
function getMaxScanLine($db, $order, $line)
{
    $ret = 0;
    $SQL = <<<SQL
select
max(scan_line) as sline
from PACKSCAN
where ord_number = {$order}
and line_num = {$line}

SQL;

    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $ret = $db->f("sline");
        }
        $i++;
    } // while i < numrows
    return $ret;
}
}

if (!function_exists('getPackScan')) {
function getPackScan($db, $order, $line_num = 0)
{
    $awhere = "";
    if ($order < 1)
        return -1;
    if ($line_num > 0)
        $awhere = <<<SQL
and line_num = {$line_num}
SQL;

    $SQL = <<<SQL
select
ord_number,
line_num,
p_l,
part_number,
part_desc,
shadow,
qty_scan,
checker,
scan_line,
scan_tote,
uom
from PACKSCAN,PARTS
where ord_number = {$order}
{$awhere}
and shadow_number = shadow

SQL;

    $ret = array();
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows and $db->Record) {
            $l = $db->f("line_num");
            if ($l == 0)
                $l = (9000 + intval($l)) + intval($db->f("scan_line"));
            $shadow = $db->f("shadow");
            if (isset($ret[$l]) and $ret[$l]["shadow"] == $shadow) {
                $ret[$l]["qty_scan"] = $ret[$l]["qty_scan"] + $db->f("qty_scan");
            } // lline is already set
            else { // line is not set add new
                foreach ($db->Record as $key => $data) {
                    if (!is_numeric($key)) {
                        $ret[$l]["$key"] = $data;
                    }
                }
            }  // line is not set add new
        }
        $i++;
    } // while i < numrows
    return $ret;
} // end getPackScan
}
if (!function_exists('checkPartOnOrder')) {
function checkPartOnOrder($db, $order, $shadow)
{
    $ret = -1;
    $SQL = <<<SQL
   select line_num
   from ITEMS
   where ord_num = {$order}
   and shadow = {$shadow}
SQL;

    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $ret = $db->f("line_num");
        }
        $i++;
    } // while i < numrows
    return $ret;
} // end checkPartOnOrder
}
if (!function_exists('orderDetail')) {
function orderDetail($db, $order, $order_by = "")
{
    $SQL = <<<SQL
select 
A.ord_num,
A.line_num,
A.pull_num,
A.user_id,
A.company,
A.zone,
A.whse_loc,
B.p_l,
B.part_number,
B.part_desc,
A.qtytopick,
B.uom,
B.qty_ord,
B.qty_ship,
B.qty_avail,
B.case_qty,
A.qty_picked,
A.uom_picked,
A.shadow
from ITEMPULL A,ITEMS B
where A.ord_num = {$order}
and B.ord_num = A.ord_num
and B.line_num = A.line_num
{$order_by}

SQL;
    if (isset($DEBUG) && $DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $ret = $db->gData($SQL);
} // end orderDetail
}

if (!function_exists('countPickedItems')) {
function countPickedItems($db, $order_num, $lines)
{
    // sum up total qty to pick and qty picked from ITEMPULL
    // Totals are for the order header
    // Items are added to the line item detail
    $ret = array();
    $ret["Totals"] = array();
    $ret["Totals"]["qtyOrd"] = 0;
    $ret["Totals"]["qty2Ship"] = 0;
    $ret["Totals"]["qty2Pick"] = 0;
    $ret["Totals"]["qtyPicked"] = 0;
    $Items = $lines;
    if (is_array($lines) and count($lines) > 0) {
        foreach ($lines as $lineNum => $line) {
            $ret["Totals"]["qtyOrd"] = $ret["Totals"]["qtyOrd"] + $line["qty_ord"];
            $ret["Totals"]["qty2Ship"] = $ret["Totals"]["qty2Ship"] + $line["qty_ship"];
            if (!isset($Items[$lineNum]["qty2Pick"]))
                $Items[$lineNum]["qty2Pick"] = 0;
            if (!isset($Items[$lineNum]["qtyPicked"]))
                $Items[$lineNum]["qtyPicked"] = 0;
            $toPick = $line["qty_ship"];
            $picked = 0;
            $SQL = <<<SQL
select qtytopick, qty_picked, totes
 from ITEMPULL
 where ord_num = {$line["ord_num"]}
 and line_num = {$line["line_num"]}
 and shadow = {$line["shadow"]}

SQL;

            $rc = $db->query($SQL);
            $numrows = $db->num_rows();
            $i = 1;
            while ($i <= $numrows) {
                $db->next_record();
                if ($numrows) {
                    $toPick = $db->f("qtytopick");
                    $picked = $db->f("qty_picked");
                    $totes = $db->f("totes");
                    $Items[$lineNum]["qty2Pick"] = $Items[$lineNum]["qty2Pick"] + $toPick;
                    $Items[$lineNum]["qtyPicked"] = $Items[$lineNum]["qtyPicked"] + $picked;
                    $Items[$lineNum]["totes"] = $totes;
                    $ret["Totals"]["qty2Pick"] = $ret["Totals"]["qty2Pick"] + $line["qty_ord"];
                    $ret["Totals"]["qtyPicked"] = $ret["Totals"]["qtyPicked"] + $line["qty_ord"];
                }
                $i++;
            } // while i < numrows
            $cls = "";
            if ($picked < $toPick)
                $cls = "Alt2DataTD"; // red
            if ($picked > $toPick)
                $cls = "Alt5DataTD"; // blue
            if ($picked == $toPick)
                $cls = "Alt4DataTD"; // green
            if ($toPick == 0 and $picked == 0)
                $cls = "Alt3DataTD"; // gray, no inventory
            $Items[$lineNum]["cls"] = "class=\"{$cls}\"";
        } // end foreach lines
    } // end lines is an array and not empty
    $ret["Items"] = $Items;
    return $ret;
} // end countPickedItems
}

if (!function_exists('isOrdComplete')) {
function isOrdComplete($db, $order)
{
    $ret = array("openLines" => -1);
    $SQL = <<<SQL
select count(*) as cnt 
from ITEMPULL
where ord_num = {$order}
  and qty_picked <> qtytopick

SQL;

    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $ret["openLines"] = $db->f("cnt");
        }
        $i++;
    } // while i < numrows
    return $ret;
} // end isOrdCompete
}

if (!function_exists('getAllItemsOnOrder')) {
function getAllItemsOnOrder($db, $order)
{
    global $DEBUG;
    $SQL = <<<SQL
select * from ITEMS
where ord_num = {$order}
order by line_num

SQL;

    if ($DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $rdata = array();
    $line = 0;
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows and $db->Record) {
            $line = $db->f("line_num");
            foreach ($db->Record as $key => $data) {
                if (!is_numeric($key)) {
                    $rdata[$line]["$key"] = $data;
                }
            }
        }
        $i++;
    } // while i < numrows
    return $rdata;
} // end getALlItemsOnOrder
}
if (!function_exists('loadCnt')) {
function loadCnt($db, $SQL)
{
    $cnt = 0;
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $cnt = $db->f("cnt");
        }
        $i++;
    } // while i < numrows
    return $cnt;
} // end loadCnt
}

if (!function_exists('chkToteOrder')) {
function chkToteOrder($db, $ref)
{
    global $DEBUG;

    $SQL = <<<SQL
select host_order_num from ORDERS where order_num = {$ref}
SQL;
    if ($DEBUG)
        wr_log("/tmp/PICK.log", $SQL);
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $hostnum = $db->f("host_order_num");
        }
        $i++;
    } // while i < numrows

} // end chkToteOrder
}

if (!function_exists('bldOrderWhere')) {
function bldOrderWhere($order, $fld = "A.ord_num")
{
    if (is_array($order) and count($order) > 0) {
        $w = "";
        $comma = "";
        foreach ($order as $o) {
            $w .= "{$comma}{$o}";
            $comma = ",";
        }
        $where = "where {$fld} in ({$w})";
    } // end order is array
    else
        $where = "where {$fld} = {$order}";
    return $where;
} // end bldOrderWhere
}
?>

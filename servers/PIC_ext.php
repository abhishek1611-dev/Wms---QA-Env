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
require_once(__DIR__ . '/PICK_srv.php');
if (!function_exists('setRData2')) {
    function setRData2($var, $fld, $def = "")
    {
        return isset($var[$fld]) ? $var[$fld] : $def;
    }
}

$DEBUG = true;

// Fetch action using setRData2
$action = setRData2($reqdata, 'action', '');

// Debug log
if ($DEBUG) {
    wr_log("/tmp/PICK.log", "Switching = " . $action);
}

$rdata = array();

switch ($action) {


    case "fetchOrderDashboard": {
            $comp = intval(setRData2($reqdata, 'company', 0));
            $page = max(1, intval(setRData2($reqdata, 'page', 1)));
            $size = max(1, intval(setRData2($reqdata, 'size', 10)));
            $search = trim(setRData2($reqdata, 'search', ''));
            $orderColumn = setRData2($reqdata, 'orderColumn', 'whse_loc');
            $orderDir = strtoupper(setRData2($reqdata, 'orderDir', 'ASC'));
            $orderDir = ($orderDir === 'DESC') ? 'DESC' : 'ASC';
            $filtersRaw = setRData2($reqdata, 'filters', []);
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
                "draw" => intval(setRData2($reqdata, 'draw', 0)),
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
}


?>
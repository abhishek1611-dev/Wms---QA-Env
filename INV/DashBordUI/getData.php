<!-- DashboardUI/charts  original debugger comming-->

<?php
$hii;
//$comp=1;
//test data
//echo "<pre>";
//$d=putawayDetail($db,1);
//$x=putawayTotal($db,1);
//$y=getAll($db,2,1,1);
//$po=getPOProcess($db,$comp);
//print_r($po);
//print_r($y);
//print_r($x);
//print_r($d);

function putawayDetail($db, $comp)
{
    $SQL = <<<SQL
select tote_code as Tote,
tote_type as Type,
tote_ref as Ref,
primary_bin as MainBin,
p_l as PL,
part_number as PartNumber,
part_desc as PartDesc,
tote_shadow,
tote_qty as Qty,
unit_of_measure as partUOM
from TOTEHDR, TOTEDTL,PARTS,WHSEQTY
where tote_type in ("RCV","PUT","MOV","RCS","RET")
and tote_code not like "JUNK%"
and TOTEDTL.tote_id = TOTEHDR.tote_id
and shadow_number = tote_shadow
and ms_shadow = tote_shadow
and ms_company = {$comp}
and p_l like "%"

order by tote_code,primary_bin, p_l, part_number

SQL;

    $ret = $db->gData($SQL);
    return $ret;
} // end putawayDetail

function putawayTotal($db, $comp)
{
    $SQL = <<<SQL
    SELECT 
    COUNT(DISTINCT B.tote_id) AS Records,
    SUM(A.tote_qty) AS Qty
FROM TOTEDTL A
LEFT JOIN TOTEHDR B 
    ON B.tote_id = A.tote_id 
    AND B.tote_company = {$comp} 
    AND B.tote_code NOT LIKE 'JUNK%'
WHERE B.tote_type <> ''
  AND B.tote_type <> 'PIC'
  AND B.tote_type IN ('RCV','PUT','MOV','RCS');

-- select distinct count(*) Records , sum(tote_qty) as Qty
-- from TOTEDTL A
-- LEFT JOIN TOTEHDR B on B.tote_id = A.tote_id and tote_company = {$comp} and tote_code not like "JUNK%"
-- where tote_type <> ""
-- and tote_type <> "PIC"
-- AND B.tote_type IN ('RCV','PUT','MOV','RCS')

-- group by tote_type

SQL;
    // may want to add this to the query
    //         where tote_type in ( PUT, MOV, RCV, RCS, RET )

    $toPut = $db->gData($SQL);

    $range = 2;
    $w = setDateRange($range);
    $where = $w["where"];
    $SQL = <<<SQL
select
count(*) as Records,
sum(paud_qty) as Qty
from PARTHIST
{$where}
and  paud_tloc not like "!%" 
and paud_type in ("PUT", "MOV")

SQL;

    $put = $db->gData($SQL);
    $ret = array("toPutaway" => $toPut, "Putaway" => $put);
    return $ret;
} // end putawayTotal

function getAll($db, $range, $comp, $user = 0, $start_date = null, $end_date = null)
{
    $dfld = "";
    $ret = array();
    $groupBy = "group by paud_type";
    if ($user > 0) {
        $groupBy = "group by paud_type, paud_user";
        $dfld = "paud_user,";
    }
    if (!isset($range)) return [];
    //  $range=3;
    $w = setDateRange($range, $start_date, $end_date);
    $where = $w["where"];
    // $dfld .= $w["dfld"];

    $SQL = <<<SQL
select
distinct paud_type,
{$dfld}
count(*) as Records,
sum(paud_qty) as Qty
from PARTHIST
{$where}
{$groupBy}

SQL;
    unset($w);
    $w = $db->gData($SQL);
    $i = 0;
    $totals = array();
    $cats = array(
        0 => "Picking",
        1 => "Receiving",
        2 => "Putaway",
        3 => "Inventory",
        4 => "Replenishment"
    );
    foreach ($cats as $key => $d) {
        $totals[$key]["Activity"] = $cats[$key];
        $totals[$key]["Records"] = 0;
        $totals[$key]["Qty"] = 0;
    }
    $totRecs = 0;
    $totQty = 0;
    if (count($w) > 0) {
        $totRecs = 0;
        $totQty = 0;
        foreach ($w as $key => $d) {
            switch ($d["paud_type"]) {
                case "ADJ":
                case "FIX":
                    $cat = 3;
                    $totals[$cat]["Records"] = $totals[$cat]["Records"] + $d["Records"];
                    $totals[$cat]["Qty"] = $totals[$cat]["Qty"] + $d["Qty"];
                    $totRecs = $totRecs + $d["Records"];
                    $totQty = $totQty + $d["Qty"];
                    break;
                case "PIC":
                    $cat = 0;
                    $totals[$cat]["Records"] = $totals[$cat]["Records"] + $d["Records"];
                    $totals[$cat]["Qty"] = $totals[$cat]["Qty"] + $d["Qty"];
                    $totRecs = $totRecs + $d["Records"];
                    $totQty = $totQty + $d["Qty"];
                    break;

                case "RCV":
                case "RCS":
                    $cat = 1;
                    $totals[$cat]["Records"] = $totals[$cat]["Records"] + $d["Records"];
                    $totals[$cat]["Qty"] = $totals[$cat]["Qty"] + $d["Qty"];
                    $totRecs = $totRecs + $d["Records"];
                    $totQty = $totQty + $d["Qty"];
                    break;
                case "PUT":
                    $cat = 2;
                    $totals[$cat]["Records"] = $totals[$cat]["Records"] + $d["Records"];
                    $totals[$cat]["Qty"] = $totals[$cat]["Qty"] + $d["Qty"];
                    $totRecs = $totRecs + $d["Records"];
                    $totQty = $totQty + $d["Qty"];
                    break;
                case "MOV":
                    $cat = 3;
                    $totals[$cat]["Records"] = $totals[$cat]["Records"] + $d["Records"];
                    $totals[$cat]["Qty"] = $totals[$cat]["Qty"] + $d["Qty"];
                    $totRecs = $totRecs + $d["Records"];
                    $totQty = $totQty + $d["Qty"];
                    break;
            } // end switch
        } // end foreach $w
    } // end count w > 0
    $totals["totalRecs"] = $totRecs;
    $totals["totalQty"] = $totQty;
    return $totals;
} // end getAll.

function getPOProcess($db, $comp, $user_analytics_dash = null, $user_id = null)
{
    // sumarize current incoming data for dashboard
    global $RcptSrv;

    $req = array(

        "action" => "getOpenBatches1",
        "company" => $comp,
        "vendor" => "",
        "host_po_num" => "",
        "postatus" => "< 4",
        "typeSearch" => "%",
        "user_analytics_dash" => $user_analytics_dash,
        "user_id" => $user_id
    );
    $rc = restSrv($RcptSrv, $req);
    $response = (json_decode($rc, true));

    // sum up array for thisRecvd, Stocked
    $ret = array(
        "onDock" => 0,
        "inProcess" => 0,
        "qtyOrderd" => 0,
        "qtyRecvd" => 0,
        "qtyStockd" => 0,
        "leftToStock" => 0,
        "lineItems" => 0
    );
    if (count($response) > 0) {
        foreach ($response as $key => $p) {
            $ret["inProcess"]++;
            $ret["qtyOrderd"] = $ret["qtyOrderd"] + $p["qty_ord"];
            $ret["qtyRecvd"] = $ret["qtyRecvd"] + $p["thisRecvd"];
            $ret["qtyStockd"] = $ret["qtyStockd"] + $p["Stocked"];
            $ret["lineItems"] = $ret["lineItems"]  + $p["lineItems"];
            $batch = $p["Batches"];
            // and count each batch items still in totes
            $SQL = <<<SQL
select distinct  
	IFNULL(pack_id,0) as Tote,
	IFNULL(sum(tote_qty),0) as Qty
from RCPT_SCAN,TOTEHDR, TOTEDTL
where batch_num in ({$batch})
and recv_to = "a"
 and tote_code = pack_id
 and TOTEDTL.tote_id = TOTEHDR.tote_id
 and tote_shadow = shadow
SQL;
            $put = $db->gData($SQL);
            $put[1]["batch"] = $batch;
            if (!isset($put[1]["Tote"])) unset($put);
            else if ($put[1]["Tote"] == 0 and $put[1]["Qty"] == 0) unset($put);
            if (isset($put)) {
                //sumarize data into ret's toStk
                foreach ($put as $key => $p) {
                    $ret["leftToStock"] = $ret["leftToStock"] + $p["Qty"];
                }
            }
        } // end foreach response
    } // end count response > 0
    // to get how many parts need putaway

    $ret["qtyStockd"] = $ret["qtyStockd"] - $ret["leftToStock"];

    // get total on Dock 
    $SQL = <<<SQL
select count(*) as Records
from POHEADER
where po_status in (1)
-- where po_status in (1,2)

SQL;
    $p = $db->gData($SQL);
    if (isset($p[1])) $ret["onDock"] = $p[1]["Records"];
    //return $response;
    return $ret;
}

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
            $w = "Packing";
            break;
        case 4:
            $w = "Shipping";
            $w = "Complete";
            break;
        case 5:
            $w = "Whse Done";
            $w = "Complete";
            break;
        case 6:
            $w = "Sent to Host";
            $w = "Complete";
            break;
        case 7:
            $w = "Complete";
            break;
        case 9:
            $w = "Done/Delete";
            $w = "Cancelled";
            break;
    } // end switch in
    return $w;
} // end setStat
function totOrders($db, $comp, $start_date, $end_date,    $range = 0,    $isPackingTrue = false)
{
    if ($range < 1) {
        $today = date("m/d/Y");
        $mdate = "%m/%d/%Y";
    } else {
        $today = date("m/Y");
        $mdate = "%m/%Y";
    }
    $start_date = date("Y-m-d", strtotime($start_date));
    $end_date   = date("Y-m-d", strtotime($end_date));

    // Filtered query ONLY for Picking / Packing
    if ($isPackingTrue) {
        $orderStatCondition = "AND (order_stat = -2 OR order_stat = 3)";
    } else {
        $orderStatCondition = "AND (order_stat = 1 OR order_stat = 2)";
    }

    // -----------------------------
    // FILTERED DATA (view-specific)
    // -----------------------------
    $SQL = "
        SELECT
            IFNULL(order_type,'') AS order_type,
            IFNULL(order_stat,6) AS order_stat,
            COUNT(*) AS cnt
        FROM ORDERS
        WHERE company = {$comp}
         AND wms_date BETWEEN '{$start_date} 00:00:00'
                          AND '{$end_date} 23:59:59'
          {$orderStatCondition}
        GROUP BY order_type, order_stat
    ";

    $w = $db->gData($SQL);

    // -----------------------------
    //  DATA (TOTALS)
    // -----------------------------
    $SQL = "
    SELECT
        IFNULL(order_type,'') AS order_type,
        IFNULL(order_stat,'') AS order_stat,
        COUNT(*) AS cnt
    FROM ORDERS
    WHERE company = {$comp}
      AND (
            order_stat = -2
            OR order_stat BETWEEN -1 AND 9
          )
      AND wms_date BETWEEN '{$start_date} 00:00:00'
                          AND '{$end_date} 23:59:59'
    GROUP BY order_type, order_stat
";

    //  AND (
    //             order_stat BETWEEN -1 AND 3
    //             OR order_stat = -2
    //           )
    $w1 = $db->gData($SQL);

    $totalCnt = 0;
    if (is_array($w1) && count($w1) > 0) {
        foreach ($w1 as $row) {
            $totalCnt += (int)$row['cnt'];
        }
    }
    $ret = array();
    $ret = consolidate($w, $ret);
    $ret = consolidate($w1, $ret);
    if (!isset($ret['ORDER'])) {
        $ret['ORDER'] = array();
    }

    $ret['ORDER']['Total Orders'] = $totalCnt;

    //Picking optional order using above condition
    $SQL = "
    SELECT
        IFNULL(order_type,'') AS order_type,
        IFNULL(order_stat,6) AS order_stat,
        COUNT(*) AS cnt
    FROM ORDERS
    WHERE company = {$comp}
      AND order_stat BETWEEN 1 AND 2
       AND wms_date BETWEEN '{$start_date} 00:00:00'
                          AND '{$end_date} 23:59:59'
    GROUP BY order_type, order_stat
";

    $wPicking = $db->gData($SQL);

    $pickingTotalCnt = 0;
    if (is_array($wPicking) && count($wPicking) > 0) {
        foreach ($wPicking as $row) {
            $pickingTotalCnt += (int)$row['cnt'];
        }
    }

    $ret['ORDER']['PickingTotal'] = $pickingTotalCnt;

    //Packing  
    $SQL = "
    SELECT
        IFNULL(order_type,'') AS order_type,
        IFNULL(order_stat,6) AS order_stat,
        COUNT(*) AS cnt
    FROM ORDERS
    WHERE company = {$comp}
      AND order_stat IN (-2, 3)
      AND wms_date BETWEEN '{$start_date} 00:00:00'
                          AND '{$end_date} 23:59:59'
    GROUP BY order_type, order_stat
";

    $wPacking = $db->gData($SQL);

    $packingTotalCnt = 0;
    if (is_array($wPacking) && count($wPacking) > 0) {
        foreach ($wPacking as $row) {
            $packingTotalCnt += (int)$row['cnt'];
        }
    }

    $ret['ORDER']['PackingTotalNew'] = $packingTotalCnt;
    return $ret;
}





function consolidate($in, $ret)
{
    /* return array
   [O]
     [Not Released]
		count
     [Awaiting Pick]
		count
     [Being Picked]
		count
     ...
 */
    if (count($in) > 0) {
        foreach ($in as $key => $val) {
            $w = $val["order_type"];
            $ot = "ORDER";
            if ($w == "D") $ot = "VRETURN";
            if ($w == "T") $ot = "OTRANFR";
            $w = $val["order_stat"];
            $stat = setStat($w);
            if (!isset($ret[$ot])) $ret[$ot] = array();;
            if (!isset($ret[$ot][$stat])) $ret[$ot][$stat] = $val["cnt"];
            else $ret[$ot][$stat] = $ret[$ot][$stat] + $val["cnt"];
        }
    }

    return $ret;
} // end totOrder
function totOrder1($db, $comp, $rdate, $range = 0)
{
    //range = 0 = today, 1 = this month
    if ($range < 1) {
        $today = date("m/d/Y", strtotime($rdate));
        $mdate = "%m/%d/%Y";
    } else {
        $today = date("m/Y", strtotime($rdate));
        $mdate = "%m/%Y";
    }
    // $today=date("m/d/Y");
    $SQL = <<<SQL
select distinct order_type as Type,order_stat as Stat,
COUNT(*) as Items,
sum(qty_ord) as qtyOrd,
sum(IFNULL(qtytopick,0)) as toPick,
sum(IFNULL(qty_picked,0)) as Picked,
sum(qty_ship) as qtyShip

from ORDERS
LEFT JOIN ITEMS A ON A.ord_num = order_num
LEFT JOIN ITEMPULL B ON B.ord_num = order_num 
	and B.line_num = A.line_num
        and B.shadow = A.shadow

where (DATE_FORMAT(wms_date,"{$mdate}") = "{$today}"
or DATE_FORMAT(enter_date,"{$mdate}") = "{$today}"
or DATE_FORMAT(pic_done,"{$mdate}") = "{$today}"
or DATE_FORMAT(wms_complete,"{$mdate}") = "{$today}"
or wms_complete = "0000-00-00 00:00:00"
)
and order_stat between 0 and 6
group by order_type,order_stat

SQL;
    //echo $SQL;
    $w = $db->gData($SQL);
    return $w;
} // end totOrder1
function getRecentUsers($db)
{
    // interval should be passed in
    $accessDate = "date_sub(now(), interval 1 week)";
    $accessDate = "date_sub(now(), interval 1 month)";
    $SQL = <<<SQL
select A.user_id,first_name,last_name,group_id,
last_acces
from WEB_USERS A,USERPID B
where  A.user_id = B.user_id
and last_acces > {$accessDate}

SQL;
    $ret = $db->gData($SQL);
    return $ret;
} // end getRecentUsers

function getMenu($db, $menu = "")
{
    if ($menu == "") return;
    $SQL = <<<SQL
select * from WEB_MENU where menu_num = {$menu} and menu_num > 0

SQL;
    return $db->gData($SQL);
} // end getMenu

/*
Change line 164 from:
   if ($put[1]["Tote"] == 0 and $put[1]["Qty"] == 0) unset($put);

To:
   if (!isset($put[1]["Tote"])) unset($put);
   else if ($put[1]["Tote"] == 0 and $put[1]["Qty"] == 0) unset($put);
*/

function setDateRange($range, $start_date = null, $end_date = null)

{
    if (!isset($range)) return [];
    $where = "";
    $dfld = "";
    switch ($range) {
        case 1: // today
            $dfld .= "CURDATE() as Day";
            $where = <<<SQL
where DATE_FORMAT(paud_date,"%y/%m/%d") = DATE_FORMAT(NOW(),"%y/%m/%d")
SQL;
            break;
        case 2: // Month
            $dfld .= "DATE_FORMAT(NOW(),\"%b %y\") as Month";
            $where = <<<SQL
WHERE MONTH(paud_date) = MONTH(CURDATE()) 
AND YEAR(paud_date) = YEAR(CURDATE())
SQL;
            break;
        case 3: // Year
            $dfld .= "DATE_FORMAT(NOW(),\"%y\") as Year";
            $where = <<<SQL
WHERE YEAR(paud_date) = YEAR(CURDATE())
SQL;
            break;
        case 4: // Custom date range
            if ($start_date && $end_date) {
                // make sure dates are in Y-m-d format
                $start = date("Y-m-d", strtotime($start_date));
                $end   = date("Y-m-d", strtotime($end_date));
                $dfld .= "'{$start}' as StartDate, '{$end}' as EndDate";
                $where = <<<SQL
WHERE DATE(paud_date) BETWEEN '{$start}' AND '{$end}'
SQL;
            }
            break;

        default: // Year
    } // end switch range
    $ret = array(
        "dfld" => $dfld,
        "where" => $where
    );
    return $ret;
} // end setDateRange

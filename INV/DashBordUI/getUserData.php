<?php




function getUserProductivityTrends($db, $comp, $user = 0)
{
    // last 7 days range
    $end_date   = date("Y-m-d");
    $start_date = date("Y-m-d", strtotime("-6 days"));

    // build where
    $where = "WHERE DATE(activity_date) BETWEEN '{$start_date}' AND '{$end_date}'";

    if ($comp > 0) {
        $where .= " AND company_id = {$comp}";
    }

    if ($user > 0) {
        $where .= " AND user_id = '{$user}'";
    }

    $SQL = <<<SQL
SELECT
    activity_date,
    activity_type,
    SUM(total_quantity) AS qty
FROM user_daily_activity
{$where}
GROUP BY activity_date, activity_type
ORDER BY activity_date ASC
SQL;

    $rows = $db->gData($SQL);

    // activity mapping
    $cats = array(
        "PIC" => "Picking",
        "RCV" => "Receiving",
        "PUT" => "Putaway",
        "ADJ" => "Inventory",
        "MOV" => "Inventory"
    );

    // build 7-day skeleton (zero-fill)
    $data = array();
    for ($i = 0; $i < 7; $i++) {
        $d = date("Y-m-d", strtotime($start_date . " +{$i} days"));
        $data[$d] = array(
            "Picking"   => 0,
            "Receiving" => 0,
            "Putaway"   => 0,
            "Inventory" => 0
        );
    }

    // fill with real data
    foreach ($rows as $r) {
        $date = $r["activity_date"];
        $type = $r["activity_type"];
        $qty  = (int)$r["qty"];

        if (isset($cats[$type]) && isset($data[$date])) {
            $label = $cats[$type];
            $data[$date][$label] += $qty;
        }
    }

    return $data;
}
// output - 
// [
//   "2026-02-10" => ["Picking"=>30,"Receiving"=>12,"Putaway"=>5,"Inventory"=>3],
//   "2026-02-11" => ["Picking"=>22,"Receiving"=>18,"Putaway"=>0,"Inventory"=>7],
//   ...
// ]


function getUserProductivity($db, $range, $comp, $user = 0, $start_date = null, $end_date = null)
{
    if (!isset($range)) return [];

    // base where
    $where = "WHERE 1=1 ";

    // date filter
    if ($start_date <> "" && $end_date <> "") {
        $where .= " AND DATE(activity_date) BETWEEN '{$start_date}' AND '{$end_date}' ";
    }

    // user filter
    if ($user > 0) {
        $where .= " AND user_id = '{$user}' ";
    }

    // company filter
    if ($comp > 0) {
        $where .= " AND company_id = {$comp} ";
    }

    $SQL = <<<SQL
SELECT
    activity_date,
    activity_type,
    SUM(total_quantity) AS Records
FROM user_daily_activity
{$where}
GROUP BY activity_date, activity_type
ORDER BY activity_date ASC
SQL;

    $rows = $db->gData($SQL);

    // activity categories mapping
    $cats = array(
        "PIC" => "Picking",
        "RCV" => "Receiving",
        "PUT" => "Putaway",
        "ADJ" => "Inventory",
        "MOV" => "Inventory"
    );

    $data = array();

    foreach ($rows as $r) {
        $date  = $r["activity_date"];
        $type  = $r["activity_type"];
        $count = (int)$r["Records"];

        if (!isset($data[$date])) {
            $data[$date] = array(
                "Picking"   => 0,
                "Receiving" => 0,
                "Putaway"   => 0,
                "Inventory" => 0
            );
        }

        if (isset($cats[$type])) {
            $label = $cats[$type];
            $data[$date][$label] += $count;
        }
    }

    return $data;
}



function ReceivingUserDrillDown($db, $comp, $user, $start_date = "", $end_date = "")
{
    $where = " company_id = {$comp} ";

    if ($user <> "") {
        $where .= " AND user_id = \"{$user}\" ";
    }

    if ($start_date <> "" && $end_date <> "") {
        $where .= " AND DATE(activity_date) BETWEEN \"{$start_date}\" AND \"{$end_date}\" ";
    }

    $SQL = <<<SQL
SELECT
    COALESCE(SUM(qty), 0) AS Pieces,
    COALESCE(COUNT(DISTINCT shadow), 0) AS Parts,
    COALESCE(COUNT(*), 0) AS Scans
FROM user_daily_activity
WHERE {$where}
AND activity_type = 'RCV'
SQL;

    $r = $db->gData($SQL);

    $ret = array(
        "Pieces" => 0,
        "Parts" => 0,
        "Scans" => 0,
        "DockToShelf" => 0
    );

    if (isset($r[1])) {
        $ret["Pieces"] = (int)$r[1]["Pieces"];
        $ret["Parts"]  = (int)$r[1]["Parts"];
        $ret["Scans"]  = (int)$r[1]["Scans"];
    }

    return $ret;
}

function PickingUserDrillDown($db, $comp, $user, $start_date = "", $end_date = "")
{
    $where = " company_id = {$comp} ";

    if ($user <> "") {
        $where .= " AND user_id = \"{$user}\" ";
    }

    if ($start_date <> "" && $end_date <> "") {
        $where .= " AND DATE(activity_date) BETWEEN \"{$start_date}\" AND \"{$end_date}\" ";
    }

    $SQL = <<<SQL
SELECT
    COALESCE(SUM(qty), 0) AS Pieces,
    COALESCE(COUNT(DISTINCT shadow), 0) AS Parts,
    COALESCE(COUNT(*), 0) AS Scans
FROM user_daily_activity
WHERE {$where}
AND activity_type = 'PIC'
SQL;

    $r = $db->gData($SQL);

    $ret = array(
        "Pieces" => 0,
        "Parts" => 0,
        "Scans" => 0,
        "DockToShelf" => 0
    );

    if (isset($r[1])) {
        $ret["Pieces"] = (int)$r[1]["Pieces"];
        $ret["Parts"]  = (int)$r[1]["Parts"];
        $ret["Scans"]  = (int)$r[1]["Scans"];
    }

    return $ret;
}

function PutAwayUserDrillDown($db, $comp, $user, $start_date = "", $end_date = "")
{
    $where = " company_id = {$comp} ";

    if ($user <> "") {
        $where .= " AND user_id = \"{$user}\" ";
    }

    if ($start_date <> "" && $end_date <> "") {
        $where .= " AND DATE(activity_date) BETWEEN \"{$start_date}\" AND \"{$end_date}\" ";
    }

    $SQL = <<<SQL
SELECT
    COALESCE(SUM(qty), 0) AS Pieces,
    COALESCE(COUNT(DISTINCT shadow), 0) AS Parts,
    COALESCE(COUNT(*), 0) AS Scans
FROM user_daily_activity
WHERE {$where}
AND activity_type IN ('RCV','RCS','RET','MOV')
SQL;

    $r = $db->gData($SQL);

    $ret = array(
        "Pieces" => 0,
        "Parts" => 0,
        "Scans" => 0,
        "DockToShelf" => 0
    );

    if (isset($r[1])) {
        $ret["Pieces"] = (int)$r[1]["Pieces"];
        $ret["Parts"]  = (int)$r[1]["Parts"];
        $ret["Scans"]  = (int)$r[1]["Scans"];
    }

    return $ret;
}





?>
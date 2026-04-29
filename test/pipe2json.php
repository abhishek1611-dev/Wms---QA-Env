<?php

$data=array("ORDER"=>array(
"POH"=>array
(
    "company" => 1,
    "host_po_num" => 199,
    "po_type" => "P",
    "vendor" => "BBC",
    "po_date" => "06/21/2023",
    "num_lines" => 3,
    "bo_flag" => 1,
    "est_deliv_date" => "06/21/2023",
    "ship_via" => " ",
    "sched_date" => "06/21/2023",
    "xdock" => 0,
    "disp_comment" => 0,
    "comment" => " ",
    "customer_id" => "0",
    "ordernum" => "0",
    "container" =>"  ",
    "carton_id" =>" "
),
"POD"=>array
(
 1=>array(
    "poi_po_num" => 199,
    "poi_line_num" => 1,
    "p_l" => "DEA",
    "part_number" => "A7142",
    "part_desc" =>"  ",
    "uom" => "EA",
    "qty_ord" => 1,
    "mdse_price" => 58.540,
    "core_price" => 0.000,
    "line_type" => 0,
    "case_uom" => "EA",
    "case_qty" => 1,
    "vendor_ship_qty" => 1,
    "packing_slip" => " ",
    "tracking_num" => " ",
    "bill_lading" => " ",
    "container_id" => " ",
    "carton_id" => " "
),
 2=>array(
    "poi_po_num" => 199,
    "poi_line_num" => 2,
    "p_l" => "DEA",
    "part_number" => "A4536",
    "part_desc" => " ",
    "uom" => "EA",
    "qty_ord" => 1,
    "mdse_price" => 22.680,
    "core_price" => 0.000,
    "line_type" => 0,
    "case_uom" => "EA",
    "case_qty" => 1,
    "vendor_ship_qty" => 1,
    "packing_slip" => " ",
    "tracking_num" => " ",
    "bill_lading" => " ",
    "container_id" => " ",
    "carton_id" => " "
),
 3=>array(
    "poi_po_num" => 199,
    "poi_line_num" => 3,
    "p_l" => "DEA",
    "part_number" => "A6379",
    "part_desc" => " ",
    "uom" => "EA",
    "qty_ord" => 2,
    "mdse_price" => 17.000,
    "core_price" => 0.000,
    "line_type" => 0,
    "case_uom" => "EA",
    "case_qty" => 1,
    "vendor_ship_qty" => 1,
    "packing_slip" => " ",
    "tracking_num" => " ",
    "bill_lading" => " ",
    "container_id" =>"  ",
    "carton_id" => " "
),
),
),
);

$x=json_encode($data);
echo $x;

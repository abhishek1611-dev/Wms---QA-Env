<!-- Start Receiving Query -->
<!-- This is actual Query  -->
global $RcptSrv;

$req=array(

"action"=>"getOpenBatches1",
"company"=>$comp,
"vendor"=>"",
"host_po_num"=>"",
"postatus"=>"< 4", "typeSearch"=>"%"
    );
    $rc=restSrv($RcptSrv,$req);
    $response=(json_decode($rc,true));


    <!-- End Receiving Query -->

    <!-- Start Putaway  -->

    <!-- This is actual Query Putaway  -->


    select distinct count(*) Records , sum(tote_qty) as Qty
    from TOTEDTL A
    LEFT JOIN TOTEHDR B on B.tote_id = A.tote_id and tote_company = 1 and tote_code not like "JUNK%"
    where tote_type <> ""
        and tote_type <> "PIC"

            <!-- after removing count * -->
            <!-- this will show both table all columns with+ sum -->

            select
            A.*,
            B.*,
            sum(tote_qty) over() as TotalQty
            from TOTEDTL A
            LEFT JOIN TOTEHDR B
            on B.tote_id = A.tote_id
            and tote_company = 1
            and tote_code not like "JUNK%"
            where tote_type <> ''
                and tote_type <> 'PIC';

                    <!-- In this code Last Location,Of parts and Last Adjustment missing -->

                    <!-- End Putaway -->



                    <!-- -- Start Picking  -->
                    <!-- in this code order_stat used 1,2,3, -->
                    select distinct
                    IFNULL(order_type,"") as order_type,
                    IFNULL(order_stat,6) as order_stat,
                    IFNULL(num_lines,0) as num_lines,
                    count(*) as cnt
                    from ORDERS
                    where (DATE_FORMAT(wms_date,"%m/%d/%Y") = "09/23/2025"
                    or DATE_FORMAT(enter_date,"%m/%d/%Y") = "09/23/2025"
                    or DATE_FORMAT(pic_done,"%m/%d/%Y") = "09/23/2025"
                    or DATE_FORMAT(wms_complete,"%m/%d/%Y") = "09/23/2025"
                    )
                    and order_stat > 3

                    group by order_type,order_stat

                    <!-- after removing count * -->

                    select
                    O.*
                    from ORDERS O
                    where order_stat > 3;

                    All Fields
                    <!-- -- End Picking -->

                    <!-- -- Start Packing  -->
                    select
                    O.*
                    from ORDERS O
                    where order_stat = 3;
                    <!-- -- End Packing  -->
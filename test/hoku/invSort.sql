Regarding testing in the Texas environment, since the code hasn.t been updated yet, please test only in the QA environment using the following details:

URL: http://209.151.194.20:5235/wms/Login.php

Port Number: 5236

Yesterday, we pushed the updated code and I created a BY PART Process Count,

After adding the ORDER BY clause to the BY PART process, I noticed the bin sequence changed as follows.
The previous sequence, ordered by whs_location, was:
!CART115
!CART115
!SRETURN
!SRETURN
000
000
A A 033

After updating the ORDER BY clause per Dave.s suggestion (ORDER BY IFNULL(D.wb_picPath, 0), p.p_l, p.part_seq_num, p.part_number), the bin sequence became:
E PA 005
C N 041
C N 042
E PA 005
E S 041

Here is the current SQL query AS per Dave Requirement Changed Order By Clause:

SELECT DISTINCT
    inv_batch_id,
    whs_location,
    D.wb_location,
    p_l,
    p.shadow_number,
    p.part_number,
    qty_avail,
    qty_alloc,
    whs_qty,
    whs_alloc,
    D.wb_picPath
FROM inv_schedule_parts isp
INNER JOIN PARTS p 
    ON p.part_number = isp.part_number AND p.shadow_number = isp.shadow_number
JOIN WHSEQTY ON p.shadow_number = WHSEQTY.ms_shadow
JOIN WHSELOC ON p.shadow_number = WHSELOC.whs_shadow
LEFT JOIN WHSEBINS D ON D.wb_location = WHSELOC.whs_location
WHERE p_l LIKE '%'
    AND ms_shadow = p.shadow_number
    AND ms_company = 1
    AND (qty_avail <> 0 OR qty_alloc <> 0 OR whs_qty <> 0 OR whs_alloc <> 0)
    AND whs_shadow = p.shadow_number
    AND whs_company = 1 
ORDER BY IFNULL(D.wb_picPath, 0), p.p_l, p.part_seq_num, p.part_number


Can you please review and let me know if this ORDER BY clause provides the correct 
sequence, or if further changes are needed?

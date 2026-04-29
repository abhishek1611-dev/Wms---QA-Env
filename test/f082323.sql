-- update WHSEQTY
-- set qty_avail = 1, qty_alloc = 0
-- where ms_company = 1
-- and ms_shadow = 1233150
-- ;
-- update WHSELOC
-- set whs_qty = 1
-- where whs_company = 1
-- and whs_shadow = 1233150
-- and whs_location = "A-01-03-D"
-- ;
-- 
-- 
-- update WHSEQTY
-- set qty_avail = 1, qty_alloc = 0
-- where ms_company = 1
-- and ms_shadow = 1233201
-- ;
-- update WHSELOC
-- set whs_qty = 1
-- where whs_company = 1
-- and whs_shadow = 1233201
-- and whs_location = "A-01-03-D"
-- ;
-- 
-- 
-- update WHSEQTY
-- set qty_avail = 1, qty_alloc = 0
-- where ms_company = 1
-- and ms_shadow = 1233224
-- ;
-- update WHSELOC
-- set whs_qty = 1
-- where whs_company = 1
-- and whs_shadow = 1233224
-- and whs_location = "A-01-03-D"
-- ;
-- 
-- 
-- update WHSELOC
-- set whs_alloc = 0
-- where whs_company = 1
-- and whs_shadow = 87630
-- and whs_location = "A-02-03-C"
-- ;
-- 
-- 
-- update WHSEQTY
-- set qty_avail = 0, qty_alloc = 3
-- where ms_company = 1
-- and ms_shadow = 761759
-- ;
-- 
 update WHSEQTY
 set qty_avail = 8, qty_alloc = 0
 where ms_company = 1
 and ms_shadow = 89286
 ;
 update WHSELOC
 set whs_qty = 5, whs_alloc = 0
 where whs_company = 1
 and whs_shadow = 89286
 and whs_location = "B-04-12-B"
 ;

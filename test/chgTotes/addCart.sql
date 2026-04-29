update TOTEHDR
set tote_code =  CONCAT("CART",CONVERT(tote_id,char(10)))
where tote_id > 99
;

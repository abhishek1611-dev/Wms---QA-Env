-- gets tasks by type for current month
select
distinct paud_type,
DATE_FORMAT(paud_date,"%b %y") as Month,
count(*) as Records,
sum(paud_qty) as Qty
from PARTHIST

where  DATE_FORMAT(paud_date,"%m/%Y") = DATE_FORMAT(NOW(),"%m/%Y")
group by paud_type
;


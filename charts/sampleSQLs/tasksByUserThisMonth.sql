-- gets tasks by user this month
select
distinct paud_type,
paud_num,
paud_user,
first_name,
last_name,
DATE_FORMAT(paud_date,"%m/%d/%Y") as Date,
count(*) as Records,
sum(paud_qty) as Qty
from PARTHIST,WEB_USERS

where  DATE_FORMAT(paud_date,"%m/%Y") = DATE_FORMAT(NOW(),"%m/%Y")
and user_id = paud_user
group by paud_type,paud_user
;


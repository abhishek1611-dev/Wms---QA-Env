-- Gets tasks by user for the last month
select
distinct paud_user,
first_name,
last_name,
paud_type,
count(*) as Records,
sum(paud_qty) as Qty
from PARTHIST,WEB_USERS

where  DATE_FORMAT(paud_date,"%m/%Y") = DATE_FORMAT(NOW(),"%m/%Y") 
and user_id = paud_user
group by paud_user,paud_type


;

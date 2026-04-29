CREATE VIEW DUPEALT AS
(
select
alt_part_number as upc,alt_shadow_num as shad,count(*) as cnt
from ALTERNAT C
where alt_type_code < 0
group by alt_part_number
having count(*) > 1
)

;


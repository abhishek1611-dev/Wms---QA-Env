drop table IF EXISTS BA_ERROR;
create table BA_ERROR
(
count_num       int not null,
ex_type smallint not null, -- 0=OK, 1=no UPC, 2=Invalid UPC,3=Invalid part
last_bin        varchar(18) not null,
this_bin        varchar(18) not null,
upc     char(20) not null,
p_l char(6) default " ",
part_number char(22) default " ",
qty int not null
)
;


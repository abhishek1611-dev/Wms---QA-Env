drop table IF EXISTS BA_BATCH;

create table BA_BATCH
(
 count_num       int not null,
 company smallint not null,
 create_by int not null default 0,
 create_date       datetime not null,
 reason  varchar(40) default " ",
 due_date       datetime not null,
 count_status    smallint not null default 0,
 count_type smallint default 0 -- 0=initial inv, scan bin then all parts in it
)
;

create unique index BA_BATCH_hash on BA_BATCH
( count_num, company )
;



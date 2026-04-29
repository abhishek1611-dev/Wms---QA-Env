drop table IF EXISTS BA_USERS;

create table BA_USERS
(
 count_num       int not null,
 userId int not null default 0,
 last_bin        char(8) not null,
 last_access       datetime not null,
 scan_count int default 0
)
;

create unique index BA_USERS_hash on BA_USERS
( count_num, userId )
;



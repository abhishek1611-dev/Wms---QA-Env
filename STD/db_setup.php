<?php
// Std database setup and connection

require_once("{$wmsInclude}/db_main.php");
$db = new WMS_DB;


// Runing a query

$search=1;
$other="ABC";

$SQL=<<<SQL
select somefield, anotherfield
from thetable
where somefield = {$search}
and anotherfield = "{$other}"

SQL;

// now use 1 of the following
// sample_db.php retrieves single row data in fields
// sample1_db.php retrieves multiple rows of data in an array




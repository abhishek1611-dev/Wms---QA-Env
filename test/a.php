<?php
require_once("../include/wr_log.php");


$UserID=1;
$rc="{}";

$req=array("action"=>"setZeroPick",
                "company"=>1,
                "user_id" => $UserID,
                "p_l"=>"ABC",
                "part_number"=>"12345"
                );
wr_log("/tmp/pick_{$UserID}.json","Sent: " . json_encode($req));
wr_log("/tmp/pick_{$UserID}.json","Result: {$rc}");

?>




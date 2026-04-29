<?php

$trans=array("ADJ"=>array(
0=>array("taskId"=>100,
  	 "DateTime"=> "06/09/2023 03:13:48",
         "userId"=> "Dave Pike",
         "company"=> 1,
	 "PL"=> "WIX",
         "PartNumber"=> "51515",
         "PartUOM"=> "EA",
         "Bin"=> "A-02-03-C",
         "Qty"=> 1,
	 "Lot"=> "",
         "MdseType"=> " ",
         "PrevMdseType"=> " ",
         "Reason"=> "Cycle Count"
 )
)
);
         


$aa=json_encode($trans, true);
echo $aa;

echo "<pre>";
$output="";
foreach ($trans["ADJ"] as $rec=>$data)
 {
  $output.="ADJ";
  foreach ($data as $d)
  {
   $output.="|{$d}";
  }
 $output.="\n";
 }

echo $output;

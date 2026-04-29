<?php
function getHostInv($comp,$parts)
{
 // comp is the company#
 // parts is an array of parts with p_l and part_number fields
 global $comp;
 // opt is an array of options including 9104 and 9104
 global $opt;

 if ($opt[9105] > 0 and count($parts) > 0)
 {
 $xmit=array("INVT"=>array());
 foreach ($parts as $key=>$part)
 $xmit["INVT"][$key]=array("company"=>$comp,
                 "p_l"=>$part["p_l"],
                 "partNumber"=>$part["part_number"]
                );
 //send the request
 $p1=json_encode($xmit);
 $pw=new TPOST;
 $rc=$pw->Send("StkChk",$p1);
 return $rc;
 } // end of 9105 on and count
} // endof getHostInv
?>

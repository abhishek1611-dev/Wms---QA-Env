<?php
function getHostComp($db,$comp)
{

 $ret=$comp;
 $SQL=<<<SQL
select host_company
from COMPANY
where company_number = "{$comp}"

SQL;
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f("host_company");
     }
     $i++;
   } // while i < numrows
  return $ret;
} // end getHostComp

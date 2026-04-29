<?php
// standard get single row type query where array is not needed

  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $field=$db->f("name");
     }
     $i++;
   } // while i < numrows
?>

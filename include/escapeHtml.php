<?php
function escapeHtml($in)
{
$human = array("&","<", ">","|",'"',"'");
$machine   = array("&amp;","&lt;", "&gt;", "!","&quot;","&apos;");
$out=str_replace($human, $machine,$in);
return($out);
}
?>


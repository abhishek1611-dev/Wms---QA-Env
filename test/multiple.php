<?php

echo "<pre>";
print_r($_REQUEST);
echo "</pre>";

$htm=<<<HTML
<form name="form1" action="multiple.php" method="get" onblur="document.form1.submit();">
<select name="test[]" multiple>
    <option value="%">All</option>
    <option value="RCV">Receiving</option>
    <option value="PUT">Putaway</option>
    <option value="PIC">Picking</option>
    <option value="ADJ">Adjustment</option>
    <option value="CNT">Count</option>
    <option value="MOV">Move</option>
</select>
<input type="submit" name="B1" value="Submit">
HTML;
echo $htm;


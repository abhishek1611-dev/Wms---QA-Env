<?php
$args=array("comp"=>1,"record"=>"abc");

print render("test.htm",$args);

function render($path, $vars = array())
    {
        ob_start();
        include($path);
        return ob_get_clean();
    }
?>

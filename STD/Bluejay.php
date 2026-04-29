<?php
// cl_Bluejay example

require_once("{$wmsInclude}/cl_Bluejay.php");
$pg=new Bluejay;
$pg->Scale=1.5; // set screen scale for PC
$pg->js=""; // any extra javascript to be included in the header

$pg->Display(); // display the top section of the screen

// The body goes here...

// don't forget to end it with "</body> and </html>"

//Optional, add username (from _SESSION)
if (isset($first_name) and isset($last_name)) $username="{$first_name} {$last_name}";
if ($username <> "") $pg->User["Name"]=$username;

//Optional, don't display header (useful for tab type applications)
var $noHeader=false;

//Optional menu drop down html, relaces std dropdown on username
var $menu_drp="";

//Optional Body, useful when you need to run a function onload,
// don't include < or > signs, the class will add them
var $Body=<<<HTML
body onload="run_function();"
HTML;


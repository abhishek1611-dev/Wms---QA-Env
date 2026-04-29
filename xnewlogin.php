<?php
// 07/07/22 dse add userIP

session_start();
foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);


if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir) . "/";

$menuprog="index.php";

require_once("{$wmsDir}/include/db_main.php");
$db=new WMS_DB;
$rc=LogoutUser();
$rc=LoginUser($db,$login,$password);

 $UserLogin=$_SESSION["wms"]["UserLogin"];
 if (trim($UserLogin)=="")
 {
  $rest="ret_link=" . $_SERVER["REQUEST_URI"] . "&type=notLogged";
  $msg="?msg=Invalid Username or Password";
  $redirect=$top . "Login.php?" . $rest . $msg;
 }
 else
 {
  $redirect=$top . "{$menuprog}";
 }

 if (isset($ret_link) and $ret_link <> "")
{
  $redirect="{$ret_link}";
} 
  $htm=<<<HTML
 <html>
 <head>
 <script>
window.location.href="{$redirect}";
 </script>
 </head>
 <body>
 </body>
 </html>

HTML;
 echo $htm;
 exit;


function LoginUser($db,$login, $password)
{
 global $wmsDir;
require_once("{$wmsDir}/include/Mobile_Detect.php");
$detect = new Mobile_Detect;
$device_type = ($detect->isMobile() ? ($detect->isTablet() ? 'tablet' : 'phone') : 'computer');

$where=<<<SQL
WHERE username = "{$login}" AND passwd="{$password}"

SQL;
    $SQL=<<<SQL
 SELECT 
 user_id,
 group_id,
home_menu,
first_name,
last_name,
sales_rep,
priv_from,
priv_thru,
company_num,
operator 
FROM WEB_USERS 
{$where}
SQL;
    $db->query($SQL);
    $Result = $db->next_record();
    if($Result)
    {
        if (isset($_SESSION["wms"])) unset($_SESSION["wms"]);
        if (isset($_SESSION["rf"])) unset($_SESSION["rf"]);
        SetSession("UserID", $db->f("user_id"));
        SetSession("UserLogin", $login);
        SetSession("GroupID", $db->f("group_id"));
	SetSession("first_name", $db->f("first_name"));
	SetSession("last_name", $db->f("last_name"));
	SetSession("menu_number", $db->f("home_menu"));
	SetSession("sales_rep", $db->f("sales_rep"));
	SetSession("spriv_from", $db->f("priv_from"));
	SetSession("spriv_thru", $db->f("priv_thru"));
	SetSession("operator", $db->f("operator"));
	SetSession("company_num", $db->f("company_num"));
	SetSession("device_type", $device_type);
	SetSession("userIp", $_SERVER["REMOTE_ADDR"]);
	$setConfig=true;
	require("{$wmsDir}/config.php");
	unset($setConfig);
    }
	$SResult=$Result;
    return $SResult;
}
//End CCLoginUser

//CCLogoutUser @0-55C59DC5
function LogoutUser()
{
    SetSession("UserID", "");
    SetSession("UserLogin", "");
    SetSession("GroupID", "");
	SetSession("menu_number", "");
	SetSession("sales_rep", "");
	SetSession("spriv_from", 0);
	SetSession("spriv_thru", 0);
	SetSession("slsmclause", " = 0");
	SetSession("first_name", "");
	SetSession("last_name", "");
	SetSession("operator", "");
	SetSession("tsales_rep", "");
}
//End CCLogoutUser



function CheckSessVar($ParameterName)
{
    $ParameterValue = "";
	switch ($ParameterName)
	 {
	 case "b_salesgrp":
	 	$ParameterValue = GetSession("sales_rep");
		break;
	 case "menu_number":
	 	$ParameterValue = GetSession("menu_number");
		break;
	 case "s_b_salesgrp":
	 	$ParameterValue = GetSession("sales_rep");
		break;
	 case "spriv_from":
	 	$ParameterValue = GetSession("spriv_from");
		break;
	case "spriv_thru":
		$ParameterValue = GetSession("spriv_thru");
		break;
	 }
return($ParameterValue);
}
//CCGetSession @0-A9848448
function GetSession($parameter_name, $default_value = "")
{
    return isset($_SESSION["wms"][$parameter_name]) ? $_SESSION["wms"][$parameter_name] : $default_value;
}
//End CCGetSession

//CCSetSession @0-7889A59E
function SetSession($param_name, $param_value)
{
    $_SESSION["wms"][$param_name] = $param_value;
}
//End CCSetSession


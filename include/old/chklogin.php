<?php
// do a session start before this 
// set $thisprogram to this script name plus ay arguments

if (isset($_SESSION["wms"]["UserLogin"]))
 {
  $UserID=$_SESSION["wms"]["UserID"];
  $UserLogin=$_SESSION["wms"]["UserLogin"];
  $UserPriv=$_SESSION["wms"]["spriv_thru"];
  $UsersName="{$_SESSION["wms"]["first_name"]} {$_SESSION["wms"]["last_name"]}";
  $GroupID=$_SESSION["wms"]["GroupID"];
  $UserOper=$_SESSION["wms"]["operator"];
 }
else $UserLogin="";

if (trim($UserLogin)=="")
{
 $w=explode("/",$_SERVER["SCRIPT_NAME"]);
 $top=$w[1];
 if (!isset($top)) $top="../";
 if (!isset($thisprogram)) $thisprogram="index.php";
 $rest="ret_link={$thisprogram}&type=notLogged";
 $redirect=$top . "Login.php?" . $rest;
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
}
?>

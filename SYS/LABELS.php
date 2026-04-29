<?php
// LABELS.php -- LabelLive Setup Maintenance
// 12/09/21 dse initial
// 03/02/22 dse change to use external templates and js scripts

/*
TODO

 | Field         | Type         | Null | Key | Default | Extra          |
+---------------+--------------+------+-----+---------+----------------+
| label_id      | int(11)      | NO   | PRI | NULL    | auto_increment |
| label_desc    | varchar(30)  | YES  |     |         |                |
| company       | smallint(6)  | YES  |     | 0       |                |
| labelType     | varchar(12)  | YES  |     |         |                |
| labelFileName | varchar(128) | YES  |     |         |                |
| pc_ip         | varchar(128) | YES  |     |         |                |
| pc_port       | smallint(6)  | YES  |     | 0       |                |
| pc_printer    | varchar(128) | YES  |     |         |                |
| pc_preview    | varchar(8)   | YES  |     | show    |                |

*/

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_Bluejay.php");
require_once("{$wmsInclude}/cl_template.php");
$Bluejay=$top;

// Application Specific Variables -------------------------------------
if (isset($company_num)) $operComp=$company_num;
else $operComp=0;
$temPlate="LABELS";
$title="Label Live Label Maintenance";
$panelTitle="Printers";
$SRVPHP="{$wmsServer}/LABELS_srv.php";
$DRPSRV="{$wmsServer}/dropdowns.php";
// end application specific variables ---------------------------------

//Load html template **********************************
$parser = new parser;
$parser->theme("en");
$parser->config->show=false;
$data=array("title"=>$title,"panelTitle"=>$panelTitle);
$theVueHtm=$parser->parse($temPlate,$data);
//******************************************************

//Read the vue app script from the js directory ************
$conf=array( "extension"=>'js', "theme"=>'js');
$data=array("SRVPHP"=>"{$SRVPHP}","DRPSRV"=>"{$DRPSRV}");
$vueAppScript=$parser->parse($temPlate,$data,$conf);
//******************************************************

//load the vue header script needed for html head section
$w=$parser->parse("vueheader",$data,$conf);
$js=$w;
$js.=<<<HTML
<style>
.modal-body {
    max-height: calc(100vh - 210px);
    overflow-y: auto;
}
</style>
HTML;

//Display Bluejay Header
$pg=new Bluejay;
$pg->title=$title;
$pg->js=$js;
$pg->Display();

//Rest of page
$htm=<<<HTML
  {$theVueHtm}
<script>
  {$vueAppScript}
</script>
 </body>
</html>

HTML;
echo $htm;
?>

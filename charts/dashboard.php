<?php
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);


$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");
require_once("{$wmsInclude}/cl_Bluejay.php");
require_once("getData.php");

$db=new WMS_DB;
$pg=new Bluejay;
$RcptSrv="http://{$wmsIp}{$wmsServer}/RcptLine.php";


$comp=1;
$theDate=date("l F j, Y");


/* TODO
 1) setup 2 specific menus in WEB_MENU table menu# 1001 and 1002
 2) read Top 4 links (Red,Blue,Green and Orange) Title and Link from menu 1002
 3) read SideBar (Left Menu Items) from menu 1001
*/

$pg->js=<<<HTML
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<style>
html,body,h1,h2,h3,h4,h5 {font-family: "Raleway", sans-serif}
</style>
HTML;

$pg->noBootStrap=true;

// Create Sidebar should read the data from menu 1001
$menuData=getMenu($db,1001);

$sideBar=<<<HTML
<!-- Sidebar/menu -->
<nav class="w3-sidebar w3-collapse w3-white w3-animate-left" style="z-index:3;width:300px;" id="mySidebar">
<hr>
<div class="w3-container">
<h5>Dashboard</h5>
</div>
<div class="w3-bar-block">
<a href="#" class="w3-bar-item w3-button w3-padding-16 w3-hide-large w3-dark-grey w3-hover-black" onclick="w3_close()" title="close menu"><i class="fa fa-remove fa-fw"></i>&nbsp; Close Menu</a>
<a href="#" class="w3-bar-item w3-button w3-padding w3-blue"><i class="fa fa-users fa-fw"></i>&nbsp; Overview</a>
HTML;
if (count($menuData) > 0) foreach($menuData as $md)
 {
  $sideBar.=<<<HTML
<a href="{$md["menu_url"]}" class="w3-bar-item w3-button w3-padding"><i class="fa {$md["menu_image"]} fa-fw"></i>&nbsp; {$md["menu_desc"]}</a>

HTML;
 } // end foreach menuData

$sideBar.=<<<HTML
</div>
</nav>

<!-- Overlay effect when opening sidebar on small screens -->
<div class="w3-overlay w3-hide-large w3-animate-opacity" onclick="w3_close()" style="cursor:pointer" title="close side menu" id="myOverlay"></div>

HTML;

//Should read the data from menu 1002
$menuData=getMenu($db,1002);

$top4Boxes=<<<HTML
<!-- !PAGE CONTENT! -->
<div class="w3-main" style="margin-left:300px;margin-top:43px;">
<div class="w3-row-padding w3-margin-bottom">

HTML;
if (count($menuData) > 0) foreach($menuData as $md)
 {
  $cnt="";
  $tcolor="";
  switch ($md["menu_line"])
  {
   case 1: // Incoming
   $cnt=52; // Number of Po's being Received from DB
   $color="w3-red";
   break;
   case 2: // Outgoing
   $cnt=99; // Number of Open Orders in awaiting pick, being Pick or packing
   $color="w3-blue";
   break;
   case 3: // whse Operations
   $cnt=23; // Number of Other tasks going on in whse
   $color="w3-teal";
   break;
   case 4: // User Statistics
   $cnt=5; // Number of current users today
   $color="w3-orange";
   $tcolor="w3-text-white";
   break;
  }
  $lnk='<div class="w3-quarter">';
  if ($md["menu_url"] <> "") 
   {
    $lnk=<<<HTML
<div class="w3-quarter" onclick="window.location='/wms/Inbound/inprocess.php';">

HTML;
   }
  $top4Boxes.=<<<HTML
{$lnk}
<div class="w3-container {$color} {$tcolor} w3-padding-16">
<div class="w3-left"><i class="fa {$md["menu_image"]} w3-xxxlarge"></i></div>
<div class="w3-right">
  <h3>{$cnt}</h3>
</div>
<div class="w3-clear"></div>
<h4>{$md["menu_desc"]}</h4>
</div>
</div>

HTML;
 } // end foreach menuData


//<div class="w3-quarter" onclick="window.location='/wms/Outbound/picking.php';">
//<div class="w3-container w3-blue w3-padding-16">
//<div class="w3-left"><i class="fa fa-sign-out-alt w3-xxxlarge"></i></div>
//<div class="w3-right">
  //<h3>99</h3>
//</div>
//<div class="w3-clear"></div>
//<h4>Outgoing</h4>
//</div>
//</div>
//<div class="w3-quarter">
//<div class="w3-container w3-teal w3-padding-16">
//<div class="w3-left"><i class="fa fa-sitemap w3-xxxlarge"></i></div>
//<div class="w3-right">
  //<h3>23</h3>
//</div>
//<div class="w3-clear"></div>
//<h4>Warehouse Operations</h4>
//</div>
//</div>
//<div class="w3-quarter">
//<div class="w3-container w3-orange w3-text-white w3-padding-16">
//<div class="w3-left"><i class="fa fa-users w3-xxxlarge"></i></div>
//<div class="w3-right">
  //<h3>50</h3>
//</div>
//<div class="w3-clear"></div>
//<h4>User Statistics</h4>
//</div>
$top4Boxes.=<<<HTML
</div>
</div>

HTML;

$guages=<<<HTML
<!-- Guages -->
<div class="w3-panel" style="margin-left:300px;">
  <div class="w3-quarter">
   <span class=w3-quarter" style="margin-left: 40px;"><strong>Putaway</strong></span>
<div class="w3-clear"></div>
<iframe frameborder="0" scrolling="no" name="activity" src="/wms/charts/gauge.php?g=1"></iframe>
  </div>
  <div class="w3-quarter">
   <span class=w3-quarter" style="margin-left: 40px;"><strong>Picking</strong></span>
<div class="w3-clear"></div>
<iframe frameborder="0" scrolling="no" name="activity" src="/wms/charts/gauge.php?g=2"></iframe>
  </div>
  <div class="w3-quarter">
   <span class=w3-quarter" style="margin-left: 40px;"><strong>Packing</strong></span>
<div class="w3-clear"></div>
<iframe frameborder="0" scrolling="no" name="activity" align="center" src="/wms/charts/gauge.php?g=3"></iframe>
  </div>
  <div class="w3-quarter">
   <span class=w3-quarter" style="margin-left: 40px;"><strong>Counting</strong></span>
<div class="w3-clear"></div>
<iframe frameborder="0" scrolling="no" name="activity" align="center" src="/wms/charts/gauge.php?g=4"></iframe>
  </div>
 <div class="w3-row">
 </div>
</div>
<!-- end Guages -->
HTML;

$statistics=<<<HTML

<div class="w3-panel" style="margin-left:300px;">
<div class="w3-row-padding" style="margin:30px -16px">
<div class="w3-row">
<iframe
<iframe frameborder="0" scrolling="no" width="500" height="400" name="activity" src="/wms/charts/wmspie.php"></iframe>
<iframe frameborder="0" scrolling="no" width="500" height="400" name="wmsusers" src="/wms/charts/wmsusers.php"></iframe>
      </div>
<div class="w3-clear"></div>
      <div class="w3-twothird">
        <h5>Statistics</h5>
        <table class="w3-table w3-striped w3-white">
          <tr>
            <td><i class="fa fa-sign-out-alt w3-text-blue w3-large"></i></td>
            <td>Completed Orders</td>
            <td align="center"><i>47</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-fire-alt w3-text-red w3-large"></i></td>
            <td>Open Hot Shot Orders</td>
            <td align="center"><i>12</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-pallet w3-text-cyan w3-large"></i></td>
            <td>Open Stock Orders</td>
            <td align="center"><i>7</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-users w3-text-green w3-large"></i></td>
            <td>Open Transfers</td>
            <td align="center"><i>10</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-sign-in-alt w3-text-yellow w3-large"></i></td>
            <td>Reciepts in Process</td>
            <td align="center"><i>8</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-sitemap w3-text-blue w3-large"></i></td>
            <td>Received Items to Putaway</td>
            <td align="center"><i>178</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-undo-alt w3-text-red w3-large"></i></td>
            <td>Returned Items to Putaway</td>
            <td align="center"><i>35</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-people-carry w3-text-indigo w3-large"></i></td>
            <td>Items being Moved</td>
            <td align="center"><i>49</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-pencil-alt w3-text-green w3-large"></i></td>
            <td>Items to Inventory</td>
            <td align="center"><i>39</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-clipboard-check w3-text-orange w3-large"></i></td>
            <td>Inventoried Items to Review</td>
            <td align="center"><i>215</i></td>
          </tr>
          <tr>
            <td><i class="fa fa-fill-drip w3-text-purple w3-large"></i></td>
            <td>Items to Replenish</td>
            <td align="center"><i>32</i></td>
          </tr>
        </table>
      </div>
    </div>
  </div>
HTML;
$generalStats=<<<HTML
  <hr>
  <div class="w3-container" style="margin-left:300px;">
    <h5>General Stats</h5>
    <p>Fill Rate</p>
    <div class="w3-grey">
      <div class="w3-container w3-center w3-padding w3-red" style="width:82%">82%</div>
  </div>

    <p>Putaway</p>
    <div class="w3-grey">
      <div class="w3-container w3-center w3-padding w3-orange" style="width:50%">50%</div>
    </div>
    <p>Vendor Fill Rate</p>
    <div class="w3-grey">
      <div class="w3-container w3-center w3-padding w3-green" style="width:25%">25%</div>
    </div>
    </div>
  <hr>
HTML;

$recentUsers="";
$udata=getRecentUsers($db);
if (count($udata) > 0)
{
$i=0;
//need pictures for users or different one for group of users
$avatars=array(0=>"/wms/images/avatar1.png",
		1=>"/wms/images/avatar4.png",
		2=>"/wms/images/avatar3.png",
		3=>"/wms/images/avatar2.png",
		4=>"/wms/images/avatar5.png",
		5=>"/wms/images/avatar6.png",
);

 $uhtm="";
 foreach ($udata as $key=>$u)
 {
  $img="";
  $img=$avatars[$i];
  $i++;
  if ($i >= count($avatars)) $i=0;
  $uhtm.=<<<HTML
<li class="w3-padding-16">
        <img src="{$img}" class="w3-left w3-circle w3-margin-right" style="width:35px">
        <span class="w3-xlarge">{$u["first_name"]} {$u["last_name"]}</span><br>
      </li>

HTML;
 }

$recentUsers=<<<HTML
  <div class="w3-container" style="margin-left:300px;">
    <h5>Recent Users</h5>
    <ul class="w3-ul w3-card-4 w3-white">
     {$uhtm}
    </ul>
  </div>
  <hr>

HTML;
} // end uData count > 0

$comments=<<<HTML
  <div class="w3-container">
    <h5>Recent Comments</h5>
    <div class="w3-row">
      <div class="w3-col m2 text-center">
        <img class="w3-circle" src="/wms/images/avatar3.png" style="width:96px;height:96px">
      </div>
      <div class="w3-col m10 w3-container">
        <h4>John <span class="w3-opacity w3-medium">Sep 29, 2014, 9:12 PM</span></h4>
        <p>Keep up the GREAT work! I am cheering for you!! Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p><br>
      </div>
    </div>

    <div class="w3-row">
      <div class="w3-col m2 text-center">
        <img class="w3-circle" src="/wms/images/avatar1.png" style="width:96px;height:96px">
      </div>
      <div class="w3-col m10 w3-container">
        <h4>Bo <span class="w3-opacity w3-medium">Sep 28, 2014, 10:15 PM</span></h4>
        <p>Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p><br>
      </div>
    </div>
  </div>
  <br>

HTML;
$demographics=<<<HTML
  <div class="w3-container w3-dark-grey w3-padding-32">
    <div class="w3-row">
      <div class="w3-container w3-third">
        <h5 class="w3-bottombar w3-border-green">Demographic</h5>
        <p>Language</p>
        <p>Country</p>
        <p>City</p>
      </div>
      <div class="w3-container w3-third">
        <h5 class="w3-bottombar w3-border-red">System</h5>
        <p>Browser</p>
        <p>OS</p>
        <p>More</p>
      </div>
      <div class="w3-container w3-third">
        <h5 class="w3-bottombar w3-border-orange">Target</h5>
        <p>Users</p>
        <p>Active</p>
        <p>Geo</p>
        <p>Interests</p>
      </div>
    </div>
  </div>
HTML;


$footer=<<<HTML
  <!-- Footer -->
  <footer class="w3-container w3-padding-16 w3-light-grey">
    <h4></h4>
  </footer>

HTML;

$pageEnd=<<<HTML
  <!-- End page content -->
</div>

<script>
// Get the Sidebar
var mySidebar = document.getElementById("mySidebar");

// Get the DIV with overlay effect
var overlayBg = document.getElementById("myOverlay");

// Toggle between showing and hiding the sidebar, and add overlay effect
function w3_open() {
    if (mySidebar.style.display === 'block') {
        mySidebar.style.display = 'none';
        overlayBg.style.display = "none";
    } else {
        mySidebar.style.display = 'block';
        overlayBg.style.display = "block";
    }
}

// Close the sidebar with the close button
function w3_close() {
    mySidebar.style.display = "none";
    overlayBg.style.display = "none";
}
</script>

</body>
</html>

HTML;


$pg->Display();
$htm=<<<HTML
{$sideBar}
{$top4Boxes}
{$guages}
{$statistics}
{$generalStats}
{$recentUsers}
{$pageEnd}
{$footer}
HTML;
echo $htm;

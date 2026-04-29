<?php
//<iframe frameborder="0" scrolling="no" width="380" height="400" name="sales" src="charts/today_bytype.php?pl=1"></iframe>

/* TODO
 top black bar should be cl_Bluejay, but that may screw up the left menus
 if not, remove the Welcome

// removed from header
<button class="w3-bar-item w3-button w3-hide-large w3-hover-none w3-hover-text-light-grey" onclick="w3_open();"><i class="fa fa-bars"></i> &nbsp;Menu</button>
<span class="w3-bar-item w3-right">Logo</span>
*/
?>
<!DOCTYPE html>
<html>
<title>W3.CSS Template</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway">
<link rel="stylesheet" href="/wms/assets/css/font-awesome.min.css">
<link href="/wms/Themes/Multipads/Style.css?=time()" type="text/css" rel="stylesheet">
<link rel="stylesheet" href="/wms/assets/css/wms.css">


<style>
html,body,h1,h2,h3,h4,h5 {font-family: "Raleway", sans-serif}
</style>
<body class="w3-light-grey">

<!-- Top container -->
<div class="w3-bar w3-top w3-large" style="z-index:4; background: url(/wms/images/hdr_bd.jpg); background-size: 100% 28;background-repeat: no-repeat;">
<table cellspacing="0" cellpadding="0" width="100%" border="0">
  <tr>
   <td valign="top" width="7%">
    <img border="0" src="/wms/images/reallwmsT.png" width="74" height="28">
    <br>&nbsp;
    <input type="text" id="clock" name="clock" style="border: 0px; font-family: Tahoma, Verdana, Arial, Helvetica; font-size: 11px; filter:alpha(opacity=100); opacity:1; background-color : transparent; text-decoration:none;}" size="10" value="">
   </td> 
    <td class="FormHeaderFont hidden-mobile" valign="center" width="20%">
      &nbsp;Warehouse of Parts
    </td> 
    <td nowrap width="7%" align="left"><div class="dropdown">
  <button class="dropbtn">eScan User</button>
  <div class="dropdown-content" style="z-index:99999">
    
    <hr align="center">
    <a title="Log Off the System" href="/wms/Login.php"><strong>Logout</strong></a>
  </div>
</div>
</td> 
    <div class="w3-hide-large"><td width="10%" align="center">    <a title="Menu" href="/wms/webmenu.php"><img border="0" src="/wms/images/menu_grey.png"></a></div>
&nbsp;</td> 
    <td class="hidden-mobile" width="20%" nowrap align="right" >
     Friday September 6, 2024
    </td> 
    <td class="hidden-mobile1" align="right" width="4%">
    <img id="Image1" height="20" src="/wms/images/jds1.png" width="37" name="Image1">
   </tr>
 </table>
</div>

<!-- Sidebar/menu -->
<nav class="w3-sidebar w3-collapse w3-white w3-animate-left" style="z-index:3;width:300px;" id="mySidebar"><br>
<div class="w3-container w3-row">
<div class="w3-col s4">
<img src="/wms/images/avatar2.png" class="w3-circle w3-margin-right" style="width:46px">
</div>
<div class="w3-col s8 w3-bar">
<span>Welcome, <strong>eScan</strong></span><br>
<a href="#" class="w3-bar-item w3-button"><i class="fa fa-envelope"></i></a>
<a href="#" class="w3-bar-item w3-button"><i class="fa fa-user"></i></a>
<a href="#" class="w3-bar-item w3-button"><i class="fa fa-cog"></i></a>
</div>
</div>
<hr>
<div class="w3-container">
<h5>Dashboard</h5>
</div>
<div class="w3-bar-block">
<a href="#" class="w3-bar-item w3-button w3-padding-16 w3-hide-large w3-dark-grey w3-hover-black" onclick="w3_close()" title="close menu"><i class="fa fa-remove fa-fw"></i>&nbsp; Close Menu</a>
<a href="#" class="w3-bar-item w3-button w3-padding w3-blue"><i class="fa fa-users fa-fw"></i>&nbsp; Overview</a>
<a href="/wms/Inbound/inbound_desk.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-sign-in-alt fa-fw"></i>&nbsp; Incoming</a>
<a href="/wms/Inbound/putawayList1.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-sitemap fa-fw"></i>&nbsp; Putaway</a>
<a href="/wms/Outbound/outbound_desk.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-sign-out-alt fa-fw"></i>&nbsp; Outgoing</a>
<a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-bell fa-fw"></i>&nbsp; Adjustments</a>
<a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-fill-drip fa-fw"></i>&nbsp; Replenishment</a>
<a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-pencil-alt fa-fw"></i>&nbsp; Inventory</a>
<a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-undo-alt fa-fw"></i>&nbsp; Returns</a>
<a href="/wms/IC/stockvw.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-history fa-fw"></i>&nbsp; History</a>
<a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-cog fa-fw"></i>&nbsp; Settings</a><br><br>
</div>
</nav>


<!-- Overlay effect when opening sidebar on small screens -->
<div class="w3-overlay w3-hide-large w3-animate-opacity" onclick="w3_close()" style="cursor:pointer" title="close side menu" id="myOverlay"></div>

<!-- !PAGE CONTENT! -->
<div class="w3-main" style="margin-left:300px;margin-top:43px;">

<!-- Header -->
<header class="w3-container" style="padding-top:22px">
<h5><b><i class="fa fa-dashboard"></i> My Dashboard</b></h5>
</header>

<div class="w3-row-padding w3-margin-bottom">
<div class="w3-quarter" onclick="window.location='Inbound/inprocess.php';">
<div class="w3-container w3-red w3-padding-16">
<div class="w3-left"><i class="fa fa-sign-in-alt w3-xxxlarge"></i></div>
<div class="w3-right">
  <h3>52</h3>
</div>
<div class="w3-clear"></div>
<h4>Incoming</h4>
</div>
</div>
<div class="w3-quarter" onclick="window.location='Outbound/picking.php';">
<div class="w3-container w3-blue w3-padding-16">
<div class="w3-left"><i class="fa fa-sign-out-alt w3-xxxlarge"></i></div>
<div class="w3-right">
  <h3>99</h3>
</div>
<div class="w3-clear"></div>
<h4>Outgoing</h4>
</div>
</div>
<div class="w3-quarter">
<div class="w3-container w3-teal w3-padding-16">
<div class="w3-left"><i class="fa fa-sitemap w3-xxxlarge"></i></div>
<div class="w3-right">
  <h3>23</h3>
</div>
<div class="w3-clear"></div>
<h4>Warehouse Operations</h4>
</div>
</div>
<div class="w3-quarter">
<div class="w3-container w3-orange w3-text-white w3-padding-16">
<div class="w3-left"><i class="fa fa-users w3-xxxlarge"></i></div>
<div class="w3-right">
  <h3>50</h3>
</div>
<div class="w3-clear"></div>
<h4>User Statistics</h4>
</div>
</div>
</div>
<!-- Guages -->
<div class="w3-panel">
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

<div class="w3-panel">
<div class="w3-row-padding" style="margin:0 -16px">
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
  <hr>
  <div class="w3-container">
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

  <div class="w3-container">
    <h5>Countries</h5>
    <table class="w3-table w3-striped w3-bordered w3-border w3-hoverable w3-white">
      <tr>
        <td>United States</td>
        <td>65%</td>
      </tr>
      <tr>
        <td>UK</td>
        <td>15.7%</td>
      </tr>
      <tr>
        <td>Russia</td>
        <td>5.6%</td>
      </tr>
      <tr>
        <td>Spain</td>
        <td>2.1%</td>
      </tr>
      <tr>
        <td>India</td>
        <td>1.9%</td>
      </tr>
      <tr>
        <td>France</td>
        <td>1.5%</td>
      </tr>
    </table><br>
    <button class="w3-button w3-dark-grey">More Countries &nbsp;<i class="fa fa-arrow-right"></i></button>
  </div>
  <hr>
  <div class="w3-container">
    <h5>Recent Users</h5>
    <ul class="w3-ul w3-card-4 w3-white">
      <li class="w3-padding-16">
        <img src="/wms/images/avatar2.png" class="w3-left w3-circle w3-margin-right" style="width:35px">
        <span class="w3-xlarge">Mike</span><br>
      </li>
      <li class="w3-padding-16">
        <img src="/wms/images/avatar5.png" class="w3-left w3-circle w3-margin-right" style="width:35px">
        <span class="w3-xlarge">Jill</span><br>
      </li>
      <li class="w3-padding-16">
        <img src="/wms/images/avatar6.png" class="w3-left w3-circle w3-margin-right" style="width:35px">
        <span class="w3-xlarge">Jane</span><br>
      </li>
    </ul>
  </div>
  <hr>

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

  <!-- Footer -->
  <footer class="w3-container w3-padding-16 w3-light-grey">
    <h4></h4>
  </footer>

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

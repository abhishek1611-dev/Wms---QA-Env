<?php
// wmsusers.php - Dram user activities chart
// had to remove 3d because goggle deprieciated it

$opt="";
$comma="";
$chartype="columnchart";
$chartype="corechart";
$opt="is3D: true";
$comma=",";
// mockup data for user chart [User,Picking,Receiving,Putaway,Adjustment]
$dr="
['Irene',81, 642, 540,0,''],
['Andrew',75, 8, 8,9,''],
['Chor',641, 8, 508,125,''],
['Souyee',169, 0, 98,1,''],
['Michael',0, 0, 196,0,''],
['Xavier',19, 0, 273,0,'']";


$htm=<<<HTML
<html>
  <head>
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>

<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway">
<link rel="stylesheet" href="/wms/assets/css/font-awesome.min.css">
<link href="/wms/Themes/Multipads/Style.css?=time()" type="text/css" rel="stylesheet">
<link rel="stylesheet" href="/wms/assets/css/wms.css">
    <script type="text/javascript">
      google.load("visualization", "1", {packages:["{$chartype}"]});
      google.setOnLoadCallback(drawColumn);

function drawColumn() {
      var data = google.visualization.arrayToDataTable([
        ['User', 'Picking', 'Receiving', 'Putaway', 'Adjustment', { role: 'annotation' }],
        {$dr},

      ]);



      var options = {
        width: 500,
        height: 400,
        legend: { position: 'top', maxLines: 3 },
        bar: {groupWidth: '75%'},
        isStacked: true,
        {$opt},
      };

      var chart = new google.visualization.ColumnChart(document.getElementById('columnchart_stacked'));
      chart.draw(data, options);
  }
    </script>
  </head>
  <body>
    <span nowrap style="margin-left: 40px;"><strong>User Analysis</strong></span>

    <div id="columnchart_stacked" style="width: 400px; height: 400px;"></div>
  </body>
</html>
HTML;
echo $htm;
    //<h2>User Activities</h2>
?>

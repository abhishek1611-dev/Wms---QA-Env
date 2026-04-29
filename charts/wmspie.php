<?php

// wmspie.php  - Create pie chart of total activities in warehouse

$opt="";
$comma="";
$chartype="piechart_3d";
$opt="is3D: true";
$comma=",";
// Mockup data for pie chart
// Need to call function to get this data from DB
$dr=" ['Activity', 'Percentage'],
      ['Picking',     11],
      ['Receiving',      7],
      ['Putaway',  2],
      ['Inventory', 2],
      ['Replenishment',    2]
    ";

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
      google.load("visualization", "1", {packages:["corechart"]});
      google.setOnLoadCallback(drawPie);

      function drawPie() {

        var data = google.visualization.arrayToDataTable([
          {$dr}
        ]);

        var options = {
          {$opt}
        };

        var chart = new google.visualization.PieChart(document.getElementById('{$chartype}'));

        chart.draw(data, options);
      }


    </script>
  </head>
  <body>
    <span nowrap style="margin-left: 40px;"><strong>Today's Warehouse Activities</strong></span>
    <div id="{$chartype}" style="width: 500px; height: 500px;"></div>
  </body>
</html>
HTML;
echo $htm;
?>

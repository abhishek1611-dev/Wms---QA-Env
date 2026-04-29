<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Language" content="en-us">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="robots" content="noindex">
<meta name="viewport" content="width=device-width, initial-scale=1.5">


<link href="/wms/Themes/Multipads/Style.css?=time()" type="text/css" rel="stylesheet">
<link rel="stylesheet" href="/wms/assets/css/wms.css">
</head>

<body>
<table width="100%">
 <tr>
  <td colspan="1">&nbsp;</td>
  <td colspan="5" class="RPT FormHeaderFont" align="left">Customer List</td>
  <td class="RPT FieldCaption" align="left" colspan="1">&nbsp;</td>
 </tr>
</table>
  
 <form name="form1" action="/wms/RPTS/cust_list.php">
<input type="hidden" name="B1" value="">
<input type="hidden" name="excel" value="">
<input type="hidden" name="referer" value="/wms/webmenu.php">
<input type="hidden" name="floathdr" value="1">
<input type="hidden" name="nh" value="">
    Cust Name: <input type="text" style="text-transform:uppercase" name="cname" value="" onchange="do_submit();"> 
   Cust Id: <input type="text" name="custnum" value="" onchange="do_submit();">
<br>
<div style="margin-left: auto; margin-right: 0;">
<button onclick="document.form1.submit();" name="B1">Run Report</button>
<a href="cust_list.php"><input type="button" name="R1" value="Reset"></a>
</div>
</form>

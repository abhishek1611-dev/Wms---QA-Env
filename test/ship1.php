<?php
//<iframe class="responsive-iframe" id="prLabel" name="prLabel" frameborder="0" src="{$url}" marginheight="0px"></iframe>
$order_num=484264;
$comp=1;
   $labelLive="";
    $url="../labelLive/pShipLabel.php?orderNum={$order_num}&comp={$comp}&func=shipLabel&copies=1";
    $labelLive=<<<HTML
  <div>
<span>
<iframe id="prLabel" name="prLabel" frameborder="0" src="{$url}"></iframe>
</span>
</div>
HTML;
   echo $labelLive;

//Order: 10281 HostId: 484264 openLines:  opt25: 1
//Order: 10287 HostId: 484271 openLines:  opt25: 1
//Order: 10314 HostId: 484301 openLines:  opt25: 1
//Order: 10286 HostId: 484269 openLines:  opt25: 1

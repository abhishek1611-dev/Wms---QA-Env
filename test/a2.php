<?php

$op=5;
$np=4;
$oalloc=-1;
$nalloc=-1;

if (($np - $op) > 0)

     $nalloc=$oalloc + ($np - $op) ;
else
     $nalloc=$oalloc - ($np - $op) ;

echo "{$nalloc}\n";


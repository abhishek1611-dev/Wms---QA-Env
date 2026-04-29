<?

$date="2022-04-06 11:48:37";
echo "<pre>";
$minutes=mdiff($date);
echo "  Diff: {$minutes} Minutes\n";

function mdiff($in)
{ // return minutes from in to now
 $fdate=new DateTime($in);
 $now  =new DateTime('NOW');
 $d= $fdate->diff($now);
print_r($d);
 //return ($d->d *1440) + ($d->h * 60) + $d->i;
 $h=sprintf("%02d",$d->h);
 $i=sprintf("%02d",$d->i);
 if ($d->d > 0) return "{$d->d}d {$h}:{$i}";
 else return "{$h}:{$i}";
} // end mdiff

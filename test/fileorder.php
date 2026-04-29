<?

echo "<pre>";
$path="/usr1/wms/Outbound";
$files=getFiles($path);
print_r($files);

function getFiles($path="")
{
 $ret = array();
 if ($path == "") return $ret;
 if ($handle = opendir($path)) 
 {
  $result = array();
  while (false !== ($file = readdir($handle))) 
   {
    if ($file != "." && $file != "..")
     {
      $lastModified = date('U', filemtime("{$path}/{$file}"));
      $result[$lastModified]="{$path}/{$file}";
     } // file is not . or ..
   } // end while loop
  closedir($handle);
  ksort($result); // ascending sort by key
  $i=0;
  foreach ($result as $key=>$val)
  {
   $ret[$i]=$val;
   $i++;
  } // end foreach result
 } // end opendir success
 // reset array keys starting at 0 in current order

 return $ret;
} // end getFiles

?>


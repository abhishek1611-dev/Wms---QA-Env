<?php
//proc_bins.php -- process uploaded bins
// 12/23/21 dse adapted from proc_parts.php

foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}
//error_reporting(0);
session_start();
require($_SESSION["wms"]["wmsConfig"]);
$debug = 0;
$return = "schedule_part_upl.php";


$htm = <<<HTML
<html>
<head>
</head>
    <body marginwidth="0" marginheight="0" topmargin="0" leftmargin="2">
HTML;
echo $htm;
//change tabs and commas to pipes
// $ok = 1;
// $fname = "part_upd.csv";
// $orig_file = $_FILES["FileUpload1_File"]["name"];
// $uploaddir = '/var/www/usr1/wms/tmp/';
// $uploadfile = $uploaddir . $fname;













$ok = 1;
$uploaddir = '/var/www/usr1/wms/tmp/';
$orig_file = $_FILES["FileUpload1_File"]["name"];
$file_tmp = $_FILES["FileUpload1_File"]["tmp_name"];
$file_size = $_FILES["FileUpload1_File"]["size"];

$ext = strtolower(pathinfo($orig_file, PATHINFO_EXTENSION));
$base = pathinfo($orig_file, PATHINFO_FILENAME);

if ($ext !== 'xlsx') {
    echo "<h4 style='color:red;'>Error: Only .xlsx files are supported in this version.</h4>";
    $ok = 0;
    exit; 
} elseif ($file_size == 0) {
    echo "<h4>Please select a file to upload.</h4>";
    $ok = 0;
} else {
    $timestamp = time();
    $xls_file = $uploaddir . $base . "_" . $timestamp . "." . $ext;

    if (move_uploaded_file($file_tmp, $xls_file)) {
        chmod($xls_file, 0777);
        echo "<h4>Excel (.xlsx) file uploaded successfully.</h4>";

        $csv_file = $uploaddir . $base . "_" . $timestamp . ".csv";
        $zip = new ZipArchive;

        if ($zip->open($xls_file) === TRUE) {
            $sheet_xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sharedStrings = [];

            $strings_xml = $zip->getFromName('xl/sharedStrings.xml');
            if ($strings_xml) {
                $ss = simplexml_load_string($strings_xml);
                foreach ($ss->si as $si) {
                    $sharedStrings[] = (string)$si->t;
                }
            }

            $sheet = simplexml_load_string($sheet_xml);
            $csv = fopen($csv_file, 'w');

            $rowIndex = 0;
            $headerMap = [];

           
            function getExcelColumnIndex($col) {
                $col = strtoupper($col);
                $len = strlen($col);
                $index = 0;
            
                for ($i = 0; $i < $len; $i++) {
                    $index *= 26;
                    $index += ord($col[$i]) - ord('A') + 1;
                }
            
                return $index - 1; // zero-based index
            }

            
            

            foreach ($sheet->sheetData->row as $row) {
                $line = [];
                $cellMap = [];
            
                foreach ($row->c as $c) {
                    $cellRef = (string)$c['r']; // e.g. B2
                    $colLetter = preg_replace('/\d+/', '', $cellRef); // get only column like "B"
                    $colIndex = getExcelColumnIndex($colLetter);
            
                    $v = (string)$c->v;
                    $type = (string)$c['t'];
            
                    if ($type === 's') {
                        $v = $sharedStrings[intval($v)];
                    }
            
                    if ($rowIndex === 0) {
                        $headerMap[$colIndex] = $v;
                        $line[$colIndex] = $v;
                    } else {
                        if (isset($headerMap[$colIndex])) {
                            $colName = strtolower(trim($headerMap[$colIndex]));
                            if (in_array($colName, ['from date', 'to date']) && is_numeric($v)) {
                                $v = gmdate("Y-m-d", ($v - 25569) * 86400);
                            }
                        }
                        $line[$colIndex] = $v;
                    }
                }
            
                // Fill missing columns with empty string
                $maxCols = max(array_keys($line));
                for ($i = 0; $i <= $maxCols; $i++) {
                    if (!isset($line[$i])) $line[$i] = '';
                }
            
                ksort($line); // keep correct order
                fputcsv($csv, $line);
                $rowIndex++;
            }
            

            fclose($csv);
            chmod($csv_file, 0777);

            // echo "<h4>Excel file converted to CSV successfully.</h4>";
            $fname = basename($csv_file);
        } else {
            echo "<h4 style='color:red;'>Unable to read Excel (.xlsx) file.</h4>";
            $ok = 0;
        }
    } else {
        echo "<h4 style='color:red;'>File upload failed.</h4>";
        $ok = 0;
    }
}
















require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/get_companys.php");
require_once("{$wmsInclude}/onlyascii.php");
require_once("{$wmsInclude}/cl_addupdel.php");
require_once("{$wmsInclude}/restSrv.php");

$db = new DB_MySQL;
$upd = new AddUpdDEL;

// $j = strpos($fname, ".xls");
// $j1 = strpos($orig_file, ".xlsx");

// if ($j > 0) { 
//     $sfile = "{$uploaddir}/{$fname}";
//     $fname = str_replace(".xls", ".csv", $fname);

//     $dfile = "{$uploaddir}/{$fname}";
//     $cmd = "xls2csv -x {$sfile} -s cp1253 -d 8859-1 >{$dfile}";
//     if ($j1 > 0) $cmd = "xlsx2csv {$sfile} {$dfile}";
//     $output = exec($cmd);
//     echo $output;
// }  
$fullname = "{$uploaddir}{$fname}";
$fields = "";
$types = "";


//extra fields
if (!isset($pfields)) $pfields = array();



$bins = array();
$occurances = array();
$nofbins = array();
// $by_bin_or_part_arr1 = array();
$pl_from_arr1 = array();
$pl_to_arr1 = array();
$sub_line_from_arr1 = array();
$sub_line_to_arr1 = array();
$product_class_from_arr1 = array();
$product_class_to_arr1 = array();
$part_category_from_arr1 = array();
$part_category_to_arr1 = array();



$comp = 1;
$COMPS = get_companys($db, 0);
$rec_read = 0;
$rec_found = 0;
$rec_add = 0;
$rec_upd = 0;
$rec_nupd = 0;
$row = 1;










$types = [];

// Ensure $pfields is defined
if (!isset($pfields)) {
    $pfields = [];
}

// Store user-selected fields (ensuring they are treated as integers)
$user_select_fields = [];

if (count($pfields) > 0) {
    foreach ($pfields as $key => $fld) {
        $fld = trim($fld);
        $user_select_fields[] = (int) $fld;  // Convert to integer
    }
}

$user_selected_index = [];

if (($handle = fopen($fullname, "r")) !== FALSE) {
    $row = 0;
    $headerRow = [];

    // Get header row only
    if (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $headerRow = $data;

        // Validate selected indices exist in the header
        foreach ($user_select_fields as $selectedIndex) {
            if (!isset($headerRow[$selectedIndex])) {
                echo "Error: The sheet does not match the selected columns. Please ensure the selected columns are correct.\n";
                fclose($handle);
                exit;
            }
        }

        echo "\n";
    } else {
        echo "Error: Unable to read header row.\n";
        fclose($handle);
        exit;
    }

    // Now continue with rest of processing
    rewind($handle); // reset pointer to beginning
    $row = 1; // start fresh
}










if (($handle = fopen($fullname, "r")) !== FALSE) {
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
       



         // Manual check to skip empty rows
         $isEmpty = true;
         foreach ($data as $value) {
             if (trim($value) !== "") {
                 $isEmpty = false;
                 break;
             }
         }
         if ($isEmpty) {
             continue;
         }
 
         $num = count($data);
        if ($row > 1) {
            $rec_read++;
            $comp = $COMPS[1]['company_number']; // Correct key name
           
            $bins[$row]["wb_company"] = onlyascii($comp);
            // if (!isset($COMPS[$comp])) {
            //     echo "<pre>";
            //     echo "Invalid Wharehouse #: {$comp}\n";
            //     echo "Data record is row:{$row}\n";
            //     print_r($data);
            //     exit;
            // }
            if (!isset($data[1])) {
                $msg = "There is not enough columns in this spreadsheet, the values (column B) is empty";
                echo "<pre>";
                print_r($data);
                exit;
                disp_err($row, $data, $msg);
            }

            $theBin = isset($data[8]) ? onlyascii($data[8]) : ""; 
            $bins[$row]["wb_location"] = $theBin;
            $onFile = get_bininfo($db, $comp, $theBin);

           




            //Occurance check

            $theOccurance = isset($data[1]) ? onlyascii($data[1]) : ""; // Adjust column index if necessary 
            $theOccurance = is_numeric($theOccurance) ? intval($theOccurance) : 0; 

            $occurances[$row]["occurance"] = $theOccurance;

            // Check if the occurrence is between 1 and 5
            $onFileOccurance = get_occuranceinfo($theOccurance); 

            if ($onFileOccurance) { 
              //  echo "occurances Found: {$theOccurance} "; 
            } else {
                //echo "occurances NOT Found: {$theOccurance} \n";
            }


                           

            // $theByBinorPart = isset($data[2]) ? onlyascii(trim($data[2])) : ""; 
            // $theByBinorPart = is_numeric($theByBinorPart) ? intval($theByBinorPart) : 0; 
            // $by_bin_or_part_arr1[$row]["by_bin_or_part_arr1"] = $theByBinorPart;
            // $onFileByBinorPart = get_by_bin_or_part($theByBinorPart); 
            // if ($onFileByBinorPart) { 
            //     echo "by_bin_or_part Fount: {$theByBinorPart} "; 
            // } else {
            //     echo "by_bin_or_part NOT Found: {$theByBinorPart} \n";
            // }



                    
        // byPartPLFrom Check
        $thePLFrom = isset($data[4]) ? onlyascii($data[4]) : ""; 
        $pl_from_arr1[$row]["byPartPLFrom"] = $thePLFrom; 
        $onFileByPLFrom = get_PLInfo($db, $comp, $thePLFrom);

        if ($onFileByPLFrom) {
            //echo "PL From Found: {$thePLFrom} \n";
        } else {
            //echo "PL From NOT Found: {$thePLFrom} \n";
        }

        // byPartPLTo Check
        $thePLTo = isset($data[5]) ? onlyascii($data[5]) : ""; 
        $pl_to_arr1[$row]["byPartPLTo"] = $thePLTo; 
        $onFileByPLTo = get_PLInfo($db, $comp, $thePLTo);

        if ($onFileByPLTo) {
            //echo "PL To Found: {$thePLTo} for Company {$comp}\n";
        } else {
            //echo "PL To NOT Found: {$thePLTo} for Company {$comp}\n";
        }


        
         // byPartSubLineFrom Check
         $theSubLineFrom = isset($data[6]) ? onlyascii($data[6]) : ""; 
         $sub_line_from_arr1[$row]["byPartSubLineFrom"] = $theSubLineFrom; 
         $onFilebyPartSubLineFrom = get_SubLineInfo($db, $theSubLineFrom);
 
         if ($onFilebyPartSubLineFrom) {
             //echo "SubLine From Found: {$theSubLineFrom} \n";
         } else {
             //echo "SubLine From NOT Found: {$theSubLineFrom} \n";
         }
 
         // byPartSubLineTo Check
         $theSubLineTo = isset($data[7]) ? onlyascii($data[7]) : ""; 
         $sub_line_to_arr1[$row]["byPartSubLineTo"] = $theSubLineTo; 
         $onFilebyPartSubLineTo = get_SubLineInfo($db, $theSubLineTo);
 
         if ($onFilebyPartSubLineTo) {
             //echo "SubLine To Found: {$theSubLineTo} \n";
         } else {
             //echo "SubLine To NOT Found: {$theSubLineTo} \n";
         }
 
    
         //check byPartProductClassFrom

        $theProductClassFrom = isset($data[8]) ? onlyascii($data[8]) : ""; 
        $product_class_from_arr1[$row]["byPartProductClassFrom"] = $theProductClassFrom; 
        $onFilebyPartProductClassFrom = get_ProductClassInfo($db, $theProductClassFrom);

        if ($onFilebyPartProductClassFrom) {
            //echo "Product Class From Found: {$theProductClassFrom} \n";
        } else {
            //echo "Product Class From NOT Found: {$theProductClassFrom} \n";
        }

       

   //check byPartProductClassTo

   $theProductClassTo = isset($data[9]) ? onlyascii($data[9]) : ""; 
   $product_class_to_arr1[$row]["byPartProductClassTo"] = $theProductClassTo; 
   $onFilebyPartProductClassTo = get_ProductClassInfo($db, $theProductClassTo);

   if ($onFilebyPartProductClassTo) {
       //echo "Product Class To Found: {$theProductClassTo} \n";
   } else {
       //echo "Product Class To NOT Found: {$theProductClassTo} \n";
   }

  


   //check byPartPartCategoryFrom

   $thePartCategoryFrom = isset($data[10]) ? onlyascii($data[10]) : ""; 
   $part_category_from_arr1[$row]["byPartCategoryFrom"] = $thePartCategoryFrom; 
   $onFilebyPartCategoryFrom = get_PartCategoryInfo($db, $thePartCategoryFrom);

   if ($onFilebyPartCategoryFrom) {
       //echo "Product Class From Found: {$thePartCategoryFrom} \n";
   } else {
       //echo "Product Class From NOT Found: {$thePartCategoryFrom} \n";
   }



   //check byPartPartCategoryTo

   $thePartCategoryTo = isset($data[11]) ? onlyascii($data[11]) : ""; 
   $part_category_to_arr1[$row]["byPartCategoryTo"] = $thePartCategoryTo; 
   $onFilebyPartCategoryTo = get_PartCategoryInfo($db, $thePartCategoryTo);

   if ($onFilebyPartCategoryTo) {
       //echo "Product Class To Found: {$thePartCategoryTo} \n";
   } else {
       //echo "Product Class To NOT Found: {$thePartCategoryTo} \n";
   }

  



  


             

            if (count($onFile)) $rec_found++;
            $j = count($pfields);
            if ($j > 0) {
                for ($i = 0; $i < $j; $i++) {
                    if (isset($data[$i + 2])) {
                        $k = $i + 2;
                        $bins[$row][$pfields[$i]] = onlyascii($data[$k]);
                        if (trim($data[$k]) == "") {
                            if ($types[$pfields[$i]] > 0) $bins[$row][$pfields[$i]] = 0;
                            else $bins[$row][$pfields[$i]] = " ";
                        } // data is empty
                    } else {
                        if ($types[$pfields[$i]] > 0) $bins[$row][$pfields[$i]] = 0;
                        else $bins[$row][$pfields[$i]] = " ";
                    }
                }
            }

           

            // if (count($onFile) < 1) { // bin not found add it
                // $rec_add++;
                $comma = "";
                $dataset = "";
                // foreach ($bins[$row] as $key => $Fld) {
                //     if (strlen($dataset) > 0) $comma = ",";
                //     $val = trim($Fld);
                //     if ($key == "wb_company") $val = trim($Fld);
                //     else if ($key == "wb_location") $val = '"' . trim($Fld) . '"';
                //     else
                //         if ($types[$key] < 1) $val = '"' . trim($Fld) . '"';
                //     $dataset .= "{$comma}{$val}";
                //  } 
               
               
               
                $wmsIp = $_SERVER['HTTP_HOST'];
                $wmsServer = $_SESSION['wms']['wmsServer'];

                $CreateBatchCount_srv = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";

                $comp = $COMPS[1]['company_number'];
                $count_name = $data[0];
                $create_by = isset($_SESSION["wms"]["UserID"]) ? $_SESSION["wms"]["UserID"] : null;
                $count_type = $data[1];
                $by_bin_or_part = 1;
                $create_date = $data[2];
                

                $due_date = isset($data[3]) ? $data[3] : "";
                $byPartPLFrom = isset($data[4]) ? $data[4] : "";
                $byPartPLTo = isset($data[5]) ? $data[5] : "";
                $byPartSubLineFrom = isset($data[6]) ? $data[6] : "";
                $byPartSubLineTo = isset($data[7]) ? $data[7] : "";
                $byPartProductClassFrom = isset($data[8]) ? $data[8] : "";
                $byPartProductClassTo = isset($data[9]) ? $data[9] : "";
                $byPartPartCategoryFrom = isset($data[10]) ? $data[10] : "";
                $byPartPartCategoryTo = isset($data[11]) ? $data[11] : "";

               
              
              
                
                $count_status = 0;
                $is_by_bin='';
                if($by_bin_or_part == 0)
                {
                    $is_by_bin = true;
                }
                else 
                {
                    $is_by_bin=false;
                }

                // if (!empty($count_name) && !empty($create_date) && !empty($due_date) &&  $onFileOccurance && $onFileByBinorPart) {

                if (
                    !empty($count_name) && 
                    !empty($create_date) && 
                    !empty($due_date) &&  
                    $onFileOccurance &&                     
                    (!$byPartPLFrom || $onFileByPLFrom) && 
                    (!$byPartPLTo || $onFileByPLTo) && 
                    (!$byPartSubLineFrom || $onFilebyPartSubLineFrom) && 
                    (!$byPartSubLineTo || $onFilebyPartSubLineTo) && 
                    (!$byPartProductClassFrom || $onFilebyPartProductClassFrom) && 
                    (!$byPartProductClassTo || $onFilebyPartProductClassTo) && 
                    (!$byPartPartCategoryFrom || $onFilebyPartCategoryFrom) && 
                    (!$byPartPartCategoryTo || $onFilebyPartCategoryTo) 
                ) {
                   
                              
                $req = array(
                     "action" => "fetchPartData",
                    "company" => $comp,
                    'is_by_bin'=>$is_by_bin,
                    'by_bin_or_part'=>$by_bin_or_part,
                    'byPartPLFrom'=>$byPartPLFrom,
                    'byPartPLTo'=>$byPartPLTo,
                    'byPartSubLineFrom'=>$byPartSubLineFrom,
                    'byPartSubLineTo'=>$byPartSubLineTo,
                    'byPartProductClassFrom'=>$byPartProductClassFrom,
                    'byPartProductClassTo'=>$byPartProductClassTo,
                    'byPartPartCategoryFrom'=>$byPartPartCategoryFrom,
                    'byPartPartCategoryTo'=>$byPartPartCategoryTo,
                    "fetchOnlyRecount" => 0,
                );
            
                $result = json_decode(restSrv($CreateBatchCount_srv, $req), true);
               
                $inventoryDataCount = isset($result['totalPartNumbers']) ? $result['totalPartNumbers'] : 0;

                $per_count = $inventoryDataCount;
                $max_count = $inventoryDataCount;

                
    
                $req = [
                    "action" => "createSchedule",
                    "countDetails" => [  // Wrap the data inside "countDetails"
                        "count_name"    => $count_name,
                        "company"       => $comp,
                        "create_by"       => $create_by,
                        "count_type"    => intval($count_type), // Ensure integer type
                        "by_bin_or_part"=> $by_bin_or_part,
                        "create_date"   => (new DateTime($create_date))->format('Y-m-d H:i:s'),
                        "due_date"      => (new DateTime($due_date))->format('Y-m-d H:i:s'),
                        "percount"          => $inventoryDataCount,
                        "maxCount"          => $inventoryDataCount,
                        "count_status"          => $count_status,
                        'byPartPLFrom'=>$byPartPLFrom,
                        'byPartPLTo'=>$byPartPLTo,
                        'byPartSubLineFrom'=>$byPartSubLineFrom,
                        'byPartSubLineTo'=>$byPartSubLineTo,
                        'byPartProductClassFrom'=>$byPartProductClassFrom,
                        'byPartProductClassTo'=>$byPartProductClassTo,
                        'byPartPartCategoryFrom'=>$byPartPartCategoryFrom,
                        'byPartPartCategoryTo'=>$byPartPartCategoryTo,


                        
                    ]
                ];
            
                $result = json_decode(restSrv($CreateBatchCount_srv, $req), true);
                $rec_add++;
            }
                else {
                    echo "<h4>Skipping execution as conditions are not met for row {$row}</h4>";
                }

//                 $uSQL = <<<SQL
// insert into WHSEBINS ({$select_fields})
// values ( {$dataset} );

// SQL;
           // } 
//             else { 
//                 $comma = "";
//                 $set = "set";
//                 $dataset = "";
//                 foreach ($bins[$row] as $key => $Fld) {
//                     if ($key <> "wb_company" and $key <> "wb_location") {
//                         if (strlen($dataset) > 0) {
//                             $comma = ",";
//                             $set = "";
//                         }
//                         $val = trim($Fld);
//                         if ($val <> trim($onFile[$key])) { // field is changed
//                             if ($types[$key] < 1) $val = '"' . trim($Fld) . '"';
//                             $dataset .= "{$comma}\n{$set} {$key}={$val}";
//                         } // field is changed
//                     } // not comp or bin
//                 } // end foreach bins[row]
//                 if (strlen($dataset) > 0) {
//                     $uSQL = <<<SQL
// update WHSEBINS
// {$dataset}
// where wb_company = {$comp}
//   and wb_location = "{$theBin}"

// SQL;
//                     $rec_upd++;
//                 } else {
//                     $uSQL = "";
//                     $rec_nupd++;
//                 }
//             } 
            // if (strlen($uSQL) > 0) $rc = $db->Update($uSQL);

        } // row > 1
        if (($row % 100) == 0) {
            echo "Record# {$row} {$bins[$row]["wb_location"]}\n";
            ob_flush();
            flush();
            usleep(50000);

        }
        $row++;
    }
    fclose($handle);
}
//print_r($COMPS);
$ins = 0;
//print_r($bins);
displayStats:
$dpl = "";
// echo "All Done\n Records Read: {$rec_read}\n <br> Bins Found: {$rec_found}\n <br>Added: {$rec_add}\n <br>Updated: {$rec_upd}\n <br>Not Updated {$rec_nupd}{$dpl}";
echo "All Done\n Records Read: {$rec_read}\n <br> Added: {$rec_add}\n ";
//print_r($bins);
if (sizeof($nofbins) > 0) {
    $htm = <<<HTML
<table>
 <tr>
  <td colspan="3"><h2>Parts Not on File</h2></td>
 </tr>
 <tr>
  <th>P/L</th>
  <th>Part Number</th>
 </tr>

HTML;
    foreach ($nofbins as $key => $dat) {
        $htm .= <<<HTML
 <tr>
  <td>{$dat["pl"]}</td>
  <td>{$dat["part"]}</td>
 </tr>
HTML;
    } // end foreach nofpart
    $htm .= <<<HTML
</table>
HTML;
    echo $htm;
} // end nof

$htm = <<<HTML
<p>&nbsp;</p>
<a href="{$return}">Return</a>
 </body>
</html>
HTML;
echo $htm;

exit;

function get_bininfo($db, $comp, $bin)
{
    $ret = array();
    $SQL = <<<SQL
 select * from WHSEBINS
 where wb_company = {$comp}
   and wb_location = "{$bin}"

SQL;

    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows and $db->Record) {
            foreach ($db->Record as $key => $data) {
                if (!is_numeric($key)) {
                    $ret["$key"] = $data;
                }
            }
        }
        $i++;
    } // while i < numrows
    return ($ret);
} // end get_bin




function get_occuranceinfo($occurance)  
{
    // Convert to integer and check if it's between 1 and 5
    return ($occurance >= 1 && $occurance <= 5);
}


// function get_by_bin_or_part($occurance)  
// {
//     return ($occurance >= 0 && $occurance <= 1);
// }


function get_ByPLFrominfo($db,$comp,$pl_from_arr1) 
{
    $ret = array();
    $SQL = <<<SQL
    SELECT * FROM PRODLINE 
    WHERE pl_code = "{$pl_from_arr1}" 
      AND pl_company = "{$comp}"
SQL;
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    
    while ($db->next_record()) {
        foreach ($db->Record as $key => $data) {
            if (!is_numeric($key)) {
                $ret["$key"] = $data;
            }
        }
    }
    return $ret;
}



function get_PLInfo($db, $comp, $pl_code) 
{
    $ret = array();
    $SQL = "SELECT * FROM PRODLINE WHERE pl_code = '{$pl_code}' AND pl_company = '{$comp}'";
    
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    
    while ($db->next_record()) {
        foreach ($db->Record as $key => $data) {
            if (!is_numeric($key)) {
                $ret[$key] = $data;
            }
        }
    }
    return $ret;
}


function get_SubLineInfo($db, $subline) 
{
    $ret = array();
    $SQL = "SELECT * FROM SUBLINES WHERE subline = '{$subline}' ";
    
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    
    while ($db->next_record()) {
        foreach ($db->Record as $key => $data) {
            if (!is_numeric($key)) {
                $ret[$key] = $data;
            }
        }
    }
    return $ret;
}



function get_ProductClassinfo($db, $class_id) 
{
    $ret = array();
 $SQL = "SELECT class_id FROM PARTCLASS WHERE class_id = '{$class_id}'";
    

    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    
    while ($db->next_record()) {
        foreach ($db->Record as $key => $data) {
            if (!is_numeric($key)) {
                $ret["$key"] = $data;
            }
        }
    }
    return $ret;
}


//get_PartCategoryInfo



function get_PartCategoryInfo($db, $cat_id) 
{
    $ret = array();
    $SQL = "SELECT * FROM CATEGORYS WHERE cat_id = '{$cat_id}'";
              
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    
    while ($db->next_record()) {
        foreach ($db->Record as $key => $data) {
            if (!is_numeric($key)) {
                $ret["$key"] = $data;
            }
        }
    }
    return $ret;
}



function disp_err($row, $data, $msg)
{
    $e = "";
    $alph = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    for ($i = 0; $i <= count($data); $i++) {
        $j = $i + 1;
        $a = substr($alph, $j, 1);
        $e .= "Column {$a}=\"{$data[$i]}\" ";
    }
    $htm = <<<HTML
 <h2>{$msg}<h2><br><br>
This Data record (Row#: {$row});<br>
{$e}<br>
 Quiting...
HTML;
    echo $htm;
    exit;
} // end disp_error
function setRData($var, $fld, $def = "")
{
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}
?>
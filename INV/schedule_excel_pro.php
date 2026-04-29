<?php
//proc_bins.php -- process uploaded bins
// 12/23/21 dse adapted from proc_parts.php

foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

$schedule_name = isset($_POST['schedule_name']) ? trim($_POST['schedule_name']) : '';
// $schedule_date = isset($_POST['schedule_date']) ? trim($_POST['schedule_date']) : '';




//error_reporting(0);
session_start();
require($_SESSION["wms"]["wmsConfig"]);
$debug = 0;
$return = "schedule_excel_upl.php";


$htm = <<<HTML
<html>
<head>
</head>
    <body marginwidth="0" marginheight="0" topmargin="0" leftmargin="2">
HTML;
echo $htm;
//change tabs and commas to pipes
// $ok = 1;
// $fname = "bin_upd.csv";
// $orig_file = $_FILES["FileUpload1_File"]["name"];











$ok = 1;
$uploaddir = '/var/www/wms/tmp/';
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

            function getExcelColumnIndex($col)
            {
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

$j = strpos($fname, ".xls");
$j1 = strpos($orig_file, ".xlsx");

$fullname = "{$uploaddir}{$fname}";
$fields = "";
$types = "";
//extra fields
if (!isset($pfields)) $pfields = array();




echo "<pre>";
$bins = array();
$zones = array();
$occurances = array();
$nofbins = array();
// $by_bin_or_part_arr1 = array();
$aisle_arr1 = array();
$section_arr1 = array();
$binfrom_arr1 = array();
$binto_arr1 = array();



$comp = 1;
$COMPS = get_companys($db, 0);
$rec_read = 0;
$rec_found = 0;
$rec_add = 0;
$rec_upd = 0;
$rec_nupd = 0;
$row = 1;


// Required column indexes: 0 = Company Number, 1 = PL, 2 = Part Number
$requiredIndexes = [0, 1, 2];

if (($handle = fopen($fullname, "r")) !== FALSE) {
    $headerRow = [];

    // Get header row only
    if (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $headerRow = array_map('trim', $data); // Trim spaces

        foreach ($requiredIndexes as $index) {
            if (!isset($headerRow[$index]) || $headerRow[$index] === '') {
                // echo "Error: Required column at index $index is missing or empty. Expected at least 3 columns: Company Number, PL, and Part Number.\n";
                echo "Error: The sheet does not match the selected columns. Please ensure the selected columns are correct.\n";

                fclose($handle);
                exit;
            }
        }

        // echo "Header index validation passed.\n";
    } else {
        echo "Error: Unable to read header row.\n";
        fclose($handle);
        exit;
    }

    // Continue processing
    rewind($handle); // reset pointer
}








$allRows = array();
$row = 0;

// Required column indexes
$requiredIndexes = [0, 1, 2]; // Company Number, PL, Part Number

if (($handle = fopen($fullname, "r")) !== FALSE) {
    $isFirstRow = true;
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {

        if ($isFirstRow) {
            $isFirstRow = false;
            continue; // Skip the header row
        }
        $row++;      // CSV line number (excluding header)
         // Count only actual data rows

        // Skip completely empty rows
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

        // Check required fields
        $validRow = true;
        foreach ($requiredIndexes as $index) {
            if (!isset($data[$index]) || trim($data[$index]) === "") {
                echo "Error: Missing required value at row $row in column index $index.\n";
                $validRow = false;
                break;
            }
        }
        $rec_read++;
        

        $hostcomp = isset($data[0]) ? trim(onlyascii($data[0])) : ""; 
        //    $company_no[$row]["company_number"] = $company_no1; 
           $company_no[$row]["pl_company"] = $hostcomp; 
           $onFileCompanyinfo = convert_comp($hostcomp);
    
           if ($onFileCompanyinfo < 1) {
           // echo "Error: Invalid company at data row #{$row} (Value: '{$hostcomp}')" . "<br>";
           echo "Error: Invalid company at data row <b>#{$row}</b> (Value: '<b>{$hostcomp}</b>')" . "<br>";
           }
       // Check if PL exists in DB
       if($onFileCompanyinfo) {
       $thePL = isset($data[1]) ? trim(onlyascii($data[1])) : ""; 
       $comp1 = isset($data[0]) ? trim(onlyascii($data[0])) : ""; 
       $pl_from_arr1[$row]["byPartPLFrom"] = $thePL; 
       $onFileByPL = get_PLInfo($db, $comp1, $thePL);
       if (!$onFileByPL) {
        echo "Error: Invalid PL at data row <b>#{$row}</b> (Value: '<b>{$thePL}</b>')" . "<br>";

       }

       $part_number = isset($data[2]) ? trim(onlyascii($data[2])) : ""; 
       $part_number1[$row]["part_number"] = $part_number; 
       $onFilePartNumberinfo = get_PartNumberInfo($db,$part_number);
       if (!$onFilePartNumberinfo) {
        echo "Error: Invalid Part Number at data row <b>#{$row}</b> (Value: '<b>{$part_number}</b>')" . "<br>";
       }
     }


    
       
       // Add to allRows only if both are true
    //    if ($validRow && $onFilePartNumberinfo && $onFileCompanyinfo) {
    //        $allRows[] = $data;
    //    } else {
    //        echo "Invalid or unknown PL at row $row. Skipping.\n";
    //    }

    // Add to allRows only if both validations pass
if ($validRow) {
    if (!$onFilePartNumberinfo) {
        // echo "Invalid or unknown PL or Part Number at row $row. Skipping.\n";
    } elseif (!$onFileCompanyinfo) {
        // echo "Invalid or unknown Company at row $row. Skipping.\n";
    }elseif(!$onFileByPL)
    {
        
    } else {
        $allRows[] = $data;
    }
}

       

    }
    fclose($handle);
}


$finalData = array();
$finalData[1] = array();

foreach ($allRows as $i => $row) {
    $finalData[1][] = $row;
}


    // $rec_read++;
    $innerArray = $finalData[1];
    $lastItem = array_values($innerArray)[count($innerArray) - 1];
    $comp = $lastItem[0];

    // $bins[$rowNumber]["wb_company"] = onlyascii($comp);

   
    // $thePLFrom = $data[1];
    // $thePLFrom = onlyascii($data[1]);
    // $pl_from_arr1[$rowNumber]["byPartPLFrom"] = $thePLFrom;
    // $pl_from_arr1[$rowNumber]["byPartPLFrom"] = $thePLFrom;

    // $onFilePartNumberinfo = get_PLInfo($db, $comp, $thePLFrom);

    $company_number     =   $comp;
    $count_name         = $schedule_name;
    $create_by          = setRdata($_SESSION["wms"], "UserID", null);
    $count_type         = 1;
    $by_bin_or_part     = 1;
    // $create_date        = $schedule_date;
    // $due_date           = $schedule_date;
    // $byPartPLFrom       = setRdata($data, 1);
    $part_number_excel  = $finalData;
    $count_status       = 0;
    $is_by_bin          = ($by_bin_or_part == 0) ? true : false;

    if (!empty($company_number) && !empty($count_name) ) {
       // $wmsIp = $_SERVER['HTTP_HOST'];
        $wmsServer = $_SESSION['wms']['wmsServer'];
        $CreateBatchCount_srv = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";

       
        // Create the batch
        $req = array(
            "action" => "createSchedule", 
            "countDetails" => array(
                "count_name"        => $count_name,
                "company"           => $comp,
                "create_by"         => $create_by,
                "count_type"        => intval($count_type),
                "by_bin_or_part"    => $by_bin_or_part,
                "create_date"       =>(new DateTime())->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                "due_date"          => (new DateTime())->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
                "percount"          => 0,
                "maxCount"          => 0,
                "count_status"      => $count_status,
              
                'part_number_excel' => $part_number_excel,
                'isExcelInsert'     => true
            )
        );
       
        $result = restSrv($CreateBatchCount_srv, $req);
        $invBatches = json_decode($result, true);

        

        $no_of_data_inserted = $invBatches['records_created'];
        
        $rec_add++;
    } else {
        echo "<h4>Skipping execution: conditions not met for row {$row}</h4>";
    }

    // Progress every 100 rows
    // if (($rowNumber % 100) == 0) {
    //     // echo "Record# {$rowNumber} " . setRdata($bins[$rowNumber], "wb_location") . "\n";
    //     ob_flush();
    //     flush();
    //     usleep(50000);
    // }



//print_r($COMPS);
$ins = 0;
//print_r($bins);
displayStats:
$dpl = "";
// echo "<span style='font-size: 16px;'>All Done<br>Records Read: {$rec_read}<br>Bins Found: {$rec_found}<br>Added: {$rec_add}<br>Updated: {$rec_upd}<br>Not Updated: {$rec_nupd}{$dpl}</span>";
echo "<span style='font-size: 16px;'>All Done<br>Records Read: {$rec_read}<br>Added: {$no_of_data_inserted}</span>";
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




function convert_comp($hostcomp)
{
    global $RESTSRV;
   // $wmsIp = $_SERVER['HTTP_HOST'];
     $wmsIp = $_SESSION['wms']['wmsIp'];
        $wmsServer = $_SESSION['wms']['wmsServer'];
        $RESTSRV = "http://{$wmsIp}{$wmsServer}/COMPANY_srv.php";
        
    $r = array("action" => "convert", "host_company" => $hostcomp);
    $rc = restSrv($RESTSRV, $r);
    $w = (json_decode($rc, true));
    $ret = $w["company_number"];
    if ($ret == "") $ret = 0;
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


function get_PartNumberInfo($db, $part_number)
{
    $ret = array();
    $SQL = "SELECT * FROM PARTS WHERE part_number = '{$part_number}'";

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



function get_CompnayInfo($db, $company_no1)
{
    $ret = array();
    $SQL = "SELECT * FROM COMPANY WHERE  company_number = '{$company_no1}'";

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

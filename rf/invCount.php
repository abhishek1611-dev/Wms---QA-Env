<!-- Nov13 When user Put into Recount Fisrt TIme ScanBin Are Calling  -->

<?php

session_start();

function setRData($var, $fld, $def = "")
{
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}


if (isset($_REQUEST["B2"]) and $_REQUEST["B2"] == "cancel") {
} // end b2 is set

$dispBin = "";
$lastPart = "";
$lastScan = "";
$lastQty = "";
// Standard Program setup --------------------------------------------------------
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}
//error_reporting(0);
if (get_cfg_var('wmsdir') !== false) {
    $wmsDir = get_cfg_var('wmsdir');
} else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}
$top = str_replace("/var/www", "", $wmsDir);

if (!isset($nh)) {
    $nh = 0;
}

// print_r($_SESSION);

$thisprogram = basename($_SERVER["PHP_SELF"]);
require "{$wmsDir}/config.php";
require_once "{$wmsInclude}/chklogin.php";
require_once "{$wmsInclude}/cl_rf1.php";
require_once "{$wmsInclude}/cl_template.php";
require_once "{$wmsInclude}/db_main.php";
require_once "{$wmsInclude}/userTasks.php";

require_once "../include/restSrv.php";
// require_once("{$wmsInclude}/cl_PARTS2.php");
// require_once("{$wmsInclude}/date_functions.php");
// require_once("pb_utils.php");

// added these 2 to format display other locations for a part
require_once "../rf/dispBin.php";
require_once "../rf/collapse.php";



// $wmsIp = $_SERVER['HTTP_HOST'];
$PARTSRV = "http://{$wmsIp}{$wmsServer}/whse_client_srv.php";
$CreateBatchCount_srv = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";

$logged_user_id = $_SESSION['wms']['UserID'];

// $wmsIp = $_SESSION['wms']['wmsIp'];
// $prefix = "http://";
// if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on") {
//     $prefix = "https://";
// }
// $PARTSRV = "{$prefix}{$_SERVER['HTTP_HOST']}{$_SESSION['wms']['wmsServer']}/whse_client_srv.php";
// $CreateBatchCount_srv = "{$prefix}{$_SERVER['HTTP_HOST']}{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";


// will need these 2 when we go multi company
//$SRVPHP="{$wmsServer}/COMPANY_srv.php";
//$DRPSRV="{$wmsServer}/dropdowns.php";

$comp = $wmsDefComp;
$db = new WMS_DB;
// End Standard Program setup ---------------/\///< -------------------------------------

$temPlate = "generic1";
$title = "Inventory";

$panelTitle = "Inventory";

if (!isset($func)) {
    $func = "startInv";
}

if (!isset($msg)) {
    $msg = "";
}


if ($func == "choosePart") {
    $func = "scanPart";
    $lastScan = $partNumber;
    $lastPart = "";
    $shadow = "";
}

if ($func == "selectBin") {
    $func = "scanPart";
}


if ($func == "chooseType" and isset($R1)) {


    // if ($R1 == "-3") {
    //     $func = "scanBin";
    // }

    // if ($R1 == "-2") {
    //     $func = "scanPart";
    // }

    if ($R1 > 0) {
        $ctrlNum = $R1;
    }
} // end choosetype

// if ($func == "chooseType" and !$R1) {
//     $func = "startInv";
// }
if ($func == "chooseType" and (!isset($R1) || !$R1)) {
    $func = "startInv";
}

if ($func == "viewRecounts" and $B4) {
    ShowAllRecountPartsTable();
}

if (!isset($ctrlNum)) {
    $ctrlNum = 0;
}

if (!isset($p_l)) {
    $p_l = "";
}

$B2 = isset($B2) ? $B2 : '';

if (isset($R1)) {
    $ctrlNum = (isset($R1) and $R1 > 0) ? $R1 : 0;
    if ($func != "donePressed" && $B2 != "done") {
        // $batch = getBatch($R1 ?? $ctrlNum);
        $batch = getBatch(setRData($R1, null, $ctrlNum));
        $func = ($_SESSION['batch']['by_bin_or_part']) ? "scanPart" : "scanBin";
    }
}

// end R1 is set
// end R1 is set


if (isset($lastPart) and $lastPart != "") {
    $title = "Last Scanned Part# {$p_l} {$lastPart}";
}

// $qtyOverride ??= false;
if ($func == "enterQty" and isset($entQty)) {
    $partNumber = $lastPart;
    $qtyOverride = true;
    $func = "scanPart";
}

if ($ctrlNum < 1 and isset($R1)) {
    $ctrlNum = getCtrl($comp);
    $userId = $_SESSION["wms"]["UserID"];
    $t = -$R1;
    $rc = addBatch($db, $ctrlNum, $comp, $userId, 0, $t);
    unset($t);
    //echo "ctrlNum={$ctrlNum}";
}

if ($func == "palletToMove" and $toteId == "" and $B1 == "submit") {
    $func = "scanScreen";
}

if ($func == "movingPallet" and $newLoc == "" and $B1 == "submit") {
    $func = "palletToMove";
}

if ($func == "whatToDo") {
    if (isset($R1)) { // user answered what to do
        $func = "askPart";
    } // user answered what to do
} // end func == whatToDo

//Record noUPC part found in this bin
// Future, add new screen to record Part number and qty of part with no UPC
if ($func == "scanPart" and isset($B4) and $B4 == "noUPC") {
    if ($theBin and $theBin != "") {
        $lastPart = "";
        $rc = recordError($db, $ctrlNum, 0, $theBin, $theBin, "noUPC", "", "NUPC", 0);
    } // end NF and valid bin
}

if ($func == "donePressed" and isset($B2) and $B2 == "cancel") {
    $toteId = "";
    $title = "Inventory";
    $func = "startInv";
    update_inv_user_batch_scan($ctrlNum, 'None', 'None', 'None', 0, 0, 0);
    if ($ctrlNum > 0) {

        processUserTask($db, "update", [
            "id_num" => $ctrlNum
        ]);
    }
} //  

if ($func == "back" and isset($B2) and $B2 == "back") {
    $func = "scanBin";
} //  

//when user click on Next Bin Button 
$B5 = isset($B5) ? $B5 : '';




if ($func == "nextBinBtnClick" && isset($B5) && $B5 == "nextBin") {
    $func = "scanBin";
    nextBinBtnClickFunction();
    $batch = getBatch($_SESSION['batch']['count_num']);
    $theBin = "";
}
if (!isset($_SESSION['is_nextBinBtnClickFunction'])) {
    $_SESSION['is_nextBinBtnClickFunction'] = false;
}
//passing this session into no_next_bin_present setCurrentAndNextBin
if (!isset($_SESSION['no_next_bin_present'])) {
    $_SESSION['no_next_bin_present'] = false;
}


if ($func == "donePressed" && isset($B2) && $B2 == "done") {
    global $dispBin;
    $inv_scad_id = (int) getOneField($db, "select id from INV_SCAD where count_num = '$ctrlNum' and date(create_date)=DATE(NOW())", 'id');
    $ctrlNum = (int) trim($ctrlNum);
    // Execute stored procedure
    // Execute only if ctrlNum > 0
    if ($ctrlNum > 0 && !empty($dispBin)) {
        // Execute stored procedure
        $db->execStored('sp_updateCountStatusForInvClient', [
            ['p_countnum'    => $ctrlNum,     'value' => $ctrlNum,     'type' => 'INT', 'IO' => false],
            ['p_inv_scad_id' => $inv_scad_id, 'value' => $inv_scad_id, 'type' => 'INT', 'IO' => false],
            ['p_status'      => 3,            'value' => 3,            'type' => 'INT', 'IO' => false],
        ]);
        // Update batch scan
        update_inv_user_batch_scan($ctrlNum, 'None', 'None', 'None', 0, 0, 0);
    }

    require "{$wmsInclude}/backToMenu.php";
}

// if ($theBin and $func == "scanBin") {
if (isset($theBin) && $theBin != "" && $func == "scanBin") {

    //start inv_parts_scan
    if ($theBin) {
        $countNum = isset($_SESSION['count_num']) ? $_SESSION['count_num'] : 0;
        // Access nested "Result" values
        $p_l =  null;
        $part_number = null;
        $shadow_number =  0;

        $userid = isset($_SESSION["wms"]["UserID"]) ? $_SESSION["wms"]["UserID"] : 0;
        $last_bin = $theBin;
        $last_access = date('Y-m-d H:i:s');

        $insert_query = "INSERT INTO inv_parts_scan 
            (count_num, p_l, part_number, shadow_number, userid, last_bin, last_access,is_skipped)
            VALUES ('$countNum','$p_l','$part_number','$shadow_number','$userid','$last_bin','$last_access',0)";

        $db->Update($insert_query);
    }
    //end inv_parts_scan


    $parts = getRecountPartsList($ctrlNum);


    if (!empty($parts)) {
        $binMatched = false;

        foreach ($parts as $row) {
            if (trim($row['whse_loc']) === trim($theBin)) {
                $binMatched = true;
                break;
            }
        }

        // If no match, replace with the first row's whse_loc
        if (!$binMatched) {
            $theBin = trim($parts[1]['whse_loc']);
        }
    }

    // proceed with scan
    $result = procScan($theBin, $comp);
    $lastScan = trim($theBin);
    $_SESSION['current_bin'] = $lastScan;

    //echo "<pre> from scanBin";
    //print_r($result);
    //echo "</pre>";

    if ($result["infoType"] == "NF") {
        if (!$_SESSION['batch']['by_bin_or_part']) {
            if ($_SESSION['batch']['byBinFrom'] && $_SESSION['batch']['byBinTo']) {
                $msg = "Invalid Bin" . "<br/> Please scan between {$_SESSION['batch']['byBinFrom']} and {$_SESSION['batch']['byBinTo']}";
            } else if ($_SESSION['batch']['byBinZone']) {
                $msg = "Invalid Bin" . "<br/> Please scan bins from Zone {$_SESSION['batch']['byBinZone']}";
            } else {
                $msg = "Invalid Bin";
            }
        }
    }

    if (isset($result["infoType"])) {
        if ($result["infoType"] == "B") { // its a bin
            $binInfo = $result;
            $func = (!$_SESSION['batch']['by_bin_or_part'] && validateBinScan()) ? "scanPart" : "scanBin";
            $dispBin = $result["wb_location"];
            $isRecountFirstTime =  isRecountFirstTime();
            if ($isRecountFirstTime) {
                $func = "scanBin";
            }
            // if ($_SESSION['recount_scan_started_firstime_ran'] == 1) {
            //     $func = "scanBin";
            // }

            //$dispBin=$result["wb_zone"]
            //. "-" . sprintf("%02d",$result["wb_aisle"])
            //. "-" . sprintf("%02d",$result["wb_section"])
            //. "-" . $result["wb_level"];

            //if ($result["wb_subin"] > 0)
            //$dispBin . "-" .sprintf("%02d",$result["wb_subin"]);
        } // its a bin
    } // end infoType is set
} // end isset theBin

if (isset($partNumber) and $partNumber != "") {
    $result = procScan($partNumber, $comp);

    // echo '<pre>';
    // print_r($_SESSION);
    // echo '</pre>';
    $lastScan = $partNumber;
    if (isset($result["infoType"])) {
        if ($result["infoType"] == "B") { // its a bin
            $binInfo = $result;
            $func = (!$_SESSION['batch']['by_bin_or_part'] && validateBinScan()) ? "scanPart" : "scanBin";

            // $dispBin=$result["wb_zone"]
            //. "-" . sprintf("%02d",$result["wb_aisle"])
            //. "-" . sprintf("%02d",$result["wb_section"])
            //. "-" . $result["wb_level"];

            //if ($result["wb_subin"] > 0)
            //$dispBin . "-" .sprintf("%02d",$result["wb_subin"]);

            // $theBin = $result["wb_location"];
            // $dispBin = trim($theBin);

            $theBin = isset($result["wb_location"]) ? $result["wb_location"] : '';

            // Trim $theBin and assign it to $dispBin, or use a default value if empty
            $dispBin = !empty($theBin) ? trim($theBin) : 'No Location';
        }                                 // its a bin
        if ($result["infoType"] == "P") { // itsa part
            if (isset($result["numRows"])) {
                $nr = $result["numRows"];
            }






            $pertciularPartCountInSchedule = 0;
            $countNum = isset($_SESSION['count_num']) ? $_SESSION['count_num'] : null;
            if ($countNum && !empty($_SESSION['batch']['batch_bin_data']['bin_and_their_parts']) && is_array($_SESSION['batch']['batch_bin_data']['bin_and_their_parts'])) {
                $querydata = $_SESSION['batch']['batch_bin_data']['bin_and_their_parts'];

                foreach ($querydata as $bin => $parts) {
                    if (!empty($parts) && is_array($parts)) {
                        foreach ($parts as $part) {
                            if (isset($part['part_number']) && $part['part_number'] == $partNumber) {
                                $pertciularPartCountInSchedule++;
                            }
                        }
                    }
                }
                // echo "Total occurrences of part number '$partNumber' in count number '$countNum': " . $pertciularPartCountInSchedule;
            } else {
                // echo "Count number or batch bin data not found or is empty.";
            }





            if (isset($result['choose']) && is_array($result['choose']) && count($result['choose']) > 1) {

                global $db;
                $countNum = isset($_SESSION['count_num']) ? $_SESSION['count_num'] : null;
                $pertciularPartCountInSchedule = 0;
                $matchedShadowNumbers = []; // Store matched shadow_numbers
                $shadow = 0; // Initialize shadow variable

                $querydata = ($countNum && !empty($_SESSION['batch']['batch_bin_data']['parts']) && is_array($_SESSION['batch']['batch_bin_data']['parts']))
                    ? $_SESSION['batch']['batch_bin_data']['parts']
                    : [];

                $expandedChoose = isset($result['choose']) && is_array($result['choose']) ? $result['choose'] : [];

                $matchedChooseItem = null; // Store the first matched choose item
                //we are checking batch parts data with choose data whatevey we get
                // Loop through expandedChoose to extract p_l and shadow_number
                foreach ($expandedChoose as $chooseItem) {
                    if (isset($chooseItem['p_l']) && isset($chooseItem['shadow_number'])) {
                        $choose_p_l = $chooseItem['p_l'];
                        $choose_shadow_number = $chooseItem['shadow_number'];

                        // Compare with querydata
                        foreach ($querydata as $queryItem) {

                            if (isset($queryItem['p_l']) && isset($queryItem['shadow_number'])) {
                                if ($queryItem['p_l'] == $choose_p_l && $queryItem['shadow_number'] == $choose_shadow_number) {
                                    $pertciularPartCountInSchedule++;
                                    $matchedShadowNumbers[] = $choose_shadow_number; // Store matched shadow_number

                                    // Store the first matched chooseItem
                                    if ($matchedChooseItem === null) {
                                        $matchedChooseItem = $chooseItem;
                                    }
                                }
                            }
                        }
                    }
                }

                // Assign first matched shadow number if available
                if (!empty($matchedShadowNumbers)) {
                    $shadow = $matchedShadowNumbers[0]; // Assign only the first matched shadow number
                }

                // **Update $result['choose'] with the first matched array**
                if ($matchedChooseItem !== null) {
                    $result['choose'] = $matchedChooseItem; // Replace choose with first matched item
                }

                // Prevent undefined index error
                if (!empty($matchedShadowNumbers)) {
                    $matchNum = $matchedShadowNumbers[0];
                    $matchNumWithDot = '.' . $matchNum;
                    $result = procScan($matchNumWithDot, $comp);
                } else {
                    $matchNum = null;
                    error_log("No matched shadow numbers found.");
                }
            }

            if (isset($result["choose"]) && isset($nr) && $nr > 1) {
                $mainSection = frmtChoosePart($result, $thisprogram);
                goto Display;
            }






            // $dupCount = 0;
            // foreach ($result["choose"] as $rec => $l) {
            //     // Check if both partNumber and ctrlNum match
            //     if ($l["part_number"] == $partNumber && $l["ctrlNum"] == $ctrlNum) {
            //         $dupCount++;
            //     }
            // }

            // if ($dupCount > 1) { // If the same partNumber with the same ctrlNum is found more than once
            //     $mainSection = frmtChoosePart($result, $thisprogram);
            //     goto Display;
            // }





            else { // got 1 part

                $func = "scanPart";
                $lastPart = $partNumber;
                $lastScan = $partNumber;
                $lastQty = 1;
                $tc = $result["Result"]["alt_type_code"];
                if ($tc < 0) {
                    $lastQty = -$tc;
                }

                if (isset($entQty) and $entQty != $lastQty) {
                    $lastQty = $entQty;
                }

                if (isset($result["Result"]["shadow_number"])) {
                    $shadow = $result["Result"]["shadow_number"];
                } else {
                    $shadow = 0;
                }

                if (isset($result["Result"]["p_l"])) {
                    $p_l = $result["Result"]["p_l"];
                } else {
                    $p_l = "";
                }









                if ($shadow > 0) { // record to store

                    $tqavail = 0; // total qty avail
                    $tqalloc = 0; // total qty alloc
                    $bavail = 0; // bin avail
                    $balloc = 0; // bin alloc
                    if (isset($result["WhseQty"][$comp])) {
                        $tqavail = $result["WhseQty"][$comp]["qty_avail"];
                        $tqalloc = $result["WhseQty"][$comp]["qty_alloc"];
                    }
                    $is_valid_part_from_bin = validatePartScan();
                    if ($_SESSION['batch']['by_bin_or_part']) {
                        // setCurrentAndNextPart();
                    }
                    if ($_SESSION['batch']['by_bin_or_part'] and $is_valid_part_from_bin and isset($result["WhseLoc"]) and count($result["WhseLoc"]) > 1 and !isset($IsbinSelected)) {
                        $mainSection = frmtChoosePartFromBin($result, $thisprogram);
                        goto Display;
                    }

                    // if (isset($result["WhseLoc"]) and count($result["WhseLoc"]) > 0 and $IsbinSelected) { // whseloc isset
                    if (isset($result["WhseLoc"]) && count($result["WhseLoc"]) > 0) {
                        foreach ($result["WhseLoc"] as $key => $wl) {
                            // $theBin = 'A-02-06-B';
                            if ($wl["whs_location"] == trim($theBin)) {
                                $bavail = $wl["whs_qty"];
                                // $balloc = $wl["whs_alloc"] ?? 0;
                                $balloc = setRData($wl, "whs_alloc", 0);
                            }
                        } // end foreach whseloc    
                    } // whseloc isset

                    $tmp = getLine($db, $ctrlNum, $shadow, $theBin);
                    $btype = "O";
                    if ($result["WhseQty"][$comp]["primary_bin"] == trim($theBin)) {
                        $btype = "P";
                    }

                    if ($result["WhseQty"][$comp]["primary_bin"] == "") {
                        $btype = "P";
                    }

                    $rec = [
                        "count_num" => $ctrlNum,
                        // "scad_id" => $scad_id,
                        "scad_id" => (isset($scad_id) ? $scad_id : ''),
                        "count_line" => isset($tmp["count_line"]) ? $tmp["count_line"] : 0,
                        "userId" => $_SESSION["wms"]["UserID"],
                        "whse_loc" => $theBin,
                        "bin_type" => $btype,
                        "shadow" => $shadow,
                        "qty" => $lastQty,
                        "uom" => $result["Part"]["unit_of_measure"],
                        "bin_avail" => $bavail,
                        "bin_alloc" => $balloc,
                        "qty_avail" => $tqavail,
                        "qty_alloc" => $tqalloc,
                        "line_status" => isset($tmp["line_status"]) ? (int)$tmp["line_status"] : 0, // Ensure it exists

                        "exists" => $tmp["exists"],
                    ];
                    if ($is_valid_part_from_bin) {
                        $rc = updInv($db, $rec);
                    }
                }
            }
        }
    }

    // if ($result["infoType"] == "NF") {
    //     $msg = "Invalid Part Number or UPC";
    //     if ($theBin and $theBin != "") {
    //         $lastPart = "";
    //         $lastScan = $partNumber;
    //         $rc = recordError($db, $ctrlNum, 2, $theBin, $theBin, $partNumber, "", "NOF", 0);

    //     } 
    // } 

    // Check if $result["infoType"] is set and is equal to "NF"
    if (isset($result["infoType"]) && $result["infoType"] == "NF") {
        $msg = "Invalid Part Number or UPC";

        // Safely check if $theBin is set and not empty
        if (isset($theBin) && $theBin != "") {
            $lastPart = "";
            $lastScan = isset($partNumber) ? $partNumber : '';

            // Record error safely with all required variables
            $rc = recordError($db, $ctrlNum, 2, $theBin, $theBin, $lastScan, "", "NOF", 0);
        }
    }
}

if (isset($B3) and $B3 == "ViewQty") {
    $func = "enterQty";
}

switch ($func) {
    case "startInv": {
            if (isset($msg)) {
                $msg = "";
            }

            if (isset($msgCancel)) {
                $msg = $msgCancel;
            }

            $color = "light-blue";
            if ($msg != "") {
                $color = "green";
            }

            $mainSection = startScreen($msg, $color);
            break;
        } // end startInv

    case "scanBin": { // Display Scan Bin screen

            if (!isset($msg)) {
                $msg = "";
            }

            $color = "light-blue";
            if ($msg != "") {
                $color = "green";
            }

            // if ($msg != "" and str_contains($msg, "Invalid")) {
            //     $color = "red";
            // }
            if ($msg != "" && strpos($msg, "Invalid") !== false) {
                $color = "red";
            }

            if (isset($msgCancel)) {
                $msg = $msgCancel;
            }

            if (isset($ctrlNum) or isset($R1)) {

                if (!$_SESSION['batch']['by_bin_or_part']) {
                    setCurrentAndNextBin();
                }

                // if ($_SESSION['recount_scan_started_firstime_ran'] == 2) {
                if (isRecountFirstTime() || (isset($_SESSION['recount_scan_started_firstime_ran']) && $_SESSION['recount_scan_started_firstime_ran'] == 2)) {

                    $theBin = "";
                    $result = array();
                    $dispBin = "";
                }
                if (!$theBin) {
                    $msg = "Scan Bin: {$_SESSION['current_bin']}";
                }
                // if ($result) {
                //     $msg = "At Bin: {$dispBin}";
                // }
                if (isset($result) && $result) {
                    if (isset($dispBin)) {
                        $msg = "At Bin: {$dispBin}";
                    } else {
                        $msg = "No bin specified";
                    }
                } else {
                    // Handle the case when $result is not set or false
                }


                if (!$_SESSION['batch']['by_bin_or_part']) {
                    $is_valid_bin = validateBinScan();
                    if (!$theBin || $is_valid_bin) {
                        $msg .= " <br /> Next Scan bin: {$_SESSION['next_scan_bin']}";
                        if ($theBin) {
                            $msg .= " <br /> Parts Counted : {$_SESSION['scanned_part_count']}";
                        }
                    } else {
                        $color = "red";
                        if ($_SESSION['batch']['byBinFrom'] && $_SESSION['batch']['byBinTo']) {
                            $msg = "Invalid Bin" . "<br/> Please scan between {$_SESSION['batch']['byBinFrom']} and {$_SESSION['batch']['byBinTo']}";
                        } else if ($_SESSION['batch']['byBinZone']) {
                            $msg = "Invalid Bin" . "<br/> Please scan bins from Zone {$_SESSION['batch']['byBinZone']}";
                        } else {
                            $msg = "Invalid Bin";
                        }
                    }
                }
            }
            $_SESSION['recount_scan_started_firstime_ran'] += 1;
            $isRecountFirstTimeUpdate =  isRecountFirstTimeUpdate();
            $mainSection = scanBin(
                $msg,
                $color,
                true
            );
            break;
        } // End Display Scan screen

    case "scanPart": { // ask scan Part
            $color = "light-blue";
            if ($dispBin != "") {
                $color = "green";
            }


            if ($msg != "" && strpos($msg, "Invalid") !== false) {
                $color = "red";
            }

            if (!$theBin) {
                $msg .= "Scan Bin: {$_SESSION['current_bin']}";
            }

            // start dummy data
            $parts = getRecountPartsList($_SESSION['batch']['count_num']);
            $whseLocs = array();

            //first time when it is into recount we are checking after that we are not checking 
            if ($_SESSION['recount_scan_started_firstime_ran'] === 2) {
                if (!empty($parts)) {
                    foreach ($parts as $row) {
                        if (isset($row['whse_loc'])) {
                            $whseLocs[] = trim($row['whse_loc']);
                        }
                    }

                    $binMatchedFromArray = false;
                    $theBinTrimmed = trim($theBin);

                    // Manually check $theBin against each whse_loc
                    foreach ($whseLocs as $loc) {
                        if ($theBinTrimmed === $loc) {
                            $binMatchedFromArray = true;
                            break; // stop looping once a match is found
                        }
                    }

                    // Step 2: special rule → if last element matches, force "not matched"
                    if (count($whseLocs) > 0) {
                        $lastLoc = $whseLocs[count($whseLocs) - 1]; // last element
                        if ($theBinTrimmed === $lastLoc) {
                            $binMatchedFromArray = false;
                            // set to first element
                            global $theBin;
                            $theBin        = trim($whseLocs[0]);
                            $theBinTrimmed = $theBin;

                            $result   = procScan($theBin, $comp);
                            $lastScan = $theBin;

                            $_SESSION['current_bin'] = $theBin;
                            $_SESSION['last_bin']    = $theBin;

                            $dispBin = $theBin;
                        }
                    }

                    // if (count($whseLocs) > 0) {
                    //     $firstLoc = trim($whseLocs[0]);                        // first element
                    //     $lastLoc  = trim($whseLocs[count($whseLocs) - 1]);     // last element

                    //     // Condition 1: last element matched
                    //     // Condition 2: not equal to first element
                    //     if ($theBinTrimmed === $lastLoc || $theBinTrimmed !== $firstLoc) {
                    //         $binMatchedFromArray = false;

                    //         global $theBin;
                    //         $theBin        = $firstLoc;  // always reset to first element
                    //         $theBinTrimmed = $theBin;

                    //         $result   = procScan($theBin, $comp);
                    //         $lastScan = $theBin;

                    //         $_SESSION['current_bin'] = $theBin;
                    //         $_SESSION['last_bin']    = $theBin;

                    //         $dispBin = $theBin;
                    //     }
                    // }




                    // If not matched at all
                    if (!$binMatchedFromArray && $_SESSION['last_recount_part_message'] === false) {

                        $batch = getBatch($_SESSION['batch']['count_num']);
                        $_SESSION['check_recount_flag_data'] = true;
                        // getBinRangeFromBatch($batch);

                        // extra validation (optional)
                        $binMatched = false;
                        foreach ($parts as $row) {
                            if (trim($row['whse_loc']) === $theBinTrimmed) {
                                $binMatched = true;
                                break;
                            }
                        }

                        // If still no match and multiple parts exist, take first whse_loc
                        if (!$binMatched && count($parts) > 0) {
                            // arrays in PHP are 0-indexed, so use [0], not [1]
                            $theBin = trim($parts[1]['whse_loc']);
                            $result = procScan($theBin, $comp);
                            $lastScan = trim($theBin);
                            $_SESSION['current_bin'] = $lastScan;
                            $_SESSION['last_bin'] = $lastScan;

                            $dispBin = $lastScan;
                        }
                    }
                }
            }

            // proceed with scan
            // end dummy data

            //working   



            if ($msg == '' && $dispBin != '') {
                $msg = "At Bin: " . $dispBin;
            } else {
                if ($msg == '' && $dispBin != '') {
                    $msg = "At Bin: " . $dispBin;
                }
            }



            if (!$lastPart and $_SESSION['last_bin'] == trim($theBin) and ($_SESSION['last_bin'] or $_SESSION['last_part'])) {
                if ($_SESSION['last_bin'])
                    $msg = " Last Scanned Bin: {$_SESSION['last_bin']}";
                if ($_SESSION['last_bin'] and $_SESSION['last_part'])
                    $msg = " Last Scanned Part#: {$_SESSION['last_part_pl']} {$_SESSION['last_part']} / {$_SESSION['last_bin']}";
            }




            //working 

            // if (is_array($parts) && count($parts) > 0) {
            //     // ✅ Default: first part's whse_loc (safe even if array keys start from 1)
            //     $firstPart = reset($parts);
            //     $selectedBin = isset($firstPart['whse_loc']) ? $firstPart['whse_loc'] : '';

            //     // ✅ Check if any part matches dispBin
            //     foreach ($parts as $p) {
            //         if (isset($p['whse_loc']) && trim($p['whse_loc']) == trim($dispBin)) {
            //             $selectedBin = $p['whse_loc'];
            //             break;
            //         }
            //     }

            //     if ($msg == "" && $dispBin != "") {
            //         $msg = "At Bin: {$selectedBin}";
            //     }
            // } else {
            //     if ($msg == "" && $dispBin != "") {
            //         $msg = "At Bin: {$dispBin}";
            //     }

            //     if (
            //         !$lastPart &&
            //         $_SESSION['last_bin'] == trim($theBin) &&
            //         ($_SESSION['last_bin'] || $_SESSION['last_part'])
            //     ) {
            //         if ($_SESSION['last_bin']) {
            //             $msg = " Last Scanned Bin: {$_SESSION['last_bin']}";
            //         }
            //         if ($_SESSION['last_bin'] && $_SESSION['last_part']) {
            //             $msg = " Last Scanned Part#: {$_SESSION['last_part_pl']} {$_SESSION['last_part']} / {$_SESSION['last_bin']}";
            //         }
            //     }
            // }


            //original

            // if ($msg == "" and $dispBin != "") {
            //     $msg = "At Bin: {$dispBin}";
            // }

            // if (!$lastPart and $_SESSION['last_bin'] == trim($theBin) and ($_SESSION['last_bin'] or $_SESSION['last_part'])) {
            //     if ($_SESSION['last_bin'])
            //         $msg = " Last Scanned Bin1: {$_SESSION['last_bin']}";
            //     if ($_SESSION['last_bin'] and $_SESSION['last_part'])
            //         $msg = " Last Scanned Part#1: {$_SESSION['last_part_pl']} {$_SESSION['last_part']} / {$_SESSION['last_bin']}";
            // }





            if (!isset($p_l)) {
                $p_l = "";
            }

            if (isset($ctrlNum) or isset($R1)) {
                $resultdataforupc = $result;
                // Compare scanned part with Part array part_number
                $currentLastPart = trim(setRData($GLOBALS, 'lastPart', ''));

                if (isset($resultdataforupc["Part"]["part_number"])) {
                    $newPart = trim((string)$resultdataforupc["Part"]["part_number"]);

                    if ($currentLastPart !== $newPart) {
                        // update lastPart everywhere you use it
                        $GLOBALS['lastPart'] = $newPart;
                        $_SESSION['last_part'] = $newPart;
                    }
                }

                if (!$_SESSION['batch']['by_bin_or_part']) {
                    setCurrentAndNextBin();
                    if ($lastPart != "") {


                        if (isset($_SESSION['check_recount_flag_data']) && $_SESSION['check_recount_flag_data'] === true) {
                            $_SESSION['check_recount_flag_data'] = false;
                        } else {
                            $pl   = trim(setRData($GLOBALS, 'p_l', ''));
                            $part = trim(setRData($GLOBALS, 'lastPart', ''));
                            //  If part starts with dot (.)
                            if ($part !== '' && substr($part, 0, 1) === '.') {
                                $part = trim(setRData($_SESSION, 'last_part', ''));
                            }
                            if ($pl !== '' && $part !== '') {
                                $msg .= " Last Scanned Part#: {$pl} {$part}";
                            } else {
                                $sessPl   = trim(setRData($_SESSION, 'last_part_pl', ''));

                                $sessPart = trim(setRData($_SESSION, 'last_part', ''));

                                if ($sessPl !== '' && $sessPart !== '') {
                                    $msg .= " Last Scanned Part#: {$sessPl} {$sessPart}";
                                }
                            }

                            $_SESSION['check_recount_flag_data'] = false;
                        }
                    }
                    $msg .= " <br /> Next Scan bin: {$_SESSION['next_scan_bin']}";
                } else {
                    setCurrentAndNextPart();
                    if ($lastPart != "") {
                        $msg .= " Last Scanned Part#: {$p_l} {$lastPart} / {$_SESSION['last_scanned_bin']}";
                    }
                    if (!$partNumber) {
                        $msg .= " <br /> Scan Part: {$_SESSION['next_scan_part']} / {$_SESSION['next_scan_part_bin']}";
                    } else {
                        $msg .= " <br /> Next Scan Part: {$_SESSION['next_scan_part']} / {$_SESSION['next_scan_part_bin']}";
                    }
                }
                setCurrentAndNextRecountPart();
                calculatePartCount();
                calculatePartNotCount();
                calculatePartCountForRecount();
                $totalRemainingPartQty = $_SESSION['not_scanned_part_count'] - $_SESSION['scanned_part_count'];


                $checkRecountCount = isRecountCount();
                if ($checkRecountCount == 0) {
                    $msg .= " <br /> Parts Counted : {$_SESSION['scanned_part_count']}";
                    $msg .= " <br /> Remaining Counted Parts: {$totalRemainingPartQty}";
                } else {
                    $msg .= " <br /> Parts Counted : {$_SESSION['scanned_part_count_recount']}";
                }
                if ($_SESSION['recount_part'] && $_SESSION['recount_part_bin']) {
                    $msg .= " ";
                    // $msg .= " <br /> Re-Count Bins : {$_SESSION['recount_bin_list']}";
                }
            }

            $is_valid_part_from_bin = validatePartScan();



            if (!$_SESSION['batch']['by_bin_or_part']) {
                // Check if $result is an array and has the key "infoType"
                if (!$is_valid_part_from_bin && (is_array($result) && isset($result["infoType"]) && $result["infoType"] != "B")) {
                    $msg = "Invalid Part" . "<br/> Please scan part from {$_SESSION['current_bin']} bin";
                    $color = "red";
                }
                // If $result is not an array or infoType is not set, show the message
                elseif (!$is_valid_part_from_bin && (!is_array($result) || !isset($result["infoType"]))) {
                    $msg = "Invalid Part" . "<br/> Please scan part from {$_SESSION['current_bin']} bin";
                    $color = "red";
                }
            } else {
                // If $result is an array but infoType is not set or invalid
                if (!$is_valid_part_from_bin && !empty($result)) {
                    $msg = "Invalid Part";
                    $color = "red";
                }
                // Check safely if infoType is "P"
                if ($is_valid_part_from_bin && isset($result["infoType"]) && $result["infoType"] == "P") {
                    $color = "green";
                }
            }


            $ct = getAllParts();




            $mainSection = askPart($theBin, $color, $msg);
            break;
        } // ask scan Part

    case "enterQty": {

            $IsAddQty = isset($_GET['IsAddQty']) ? $_GET['IsAddQty'] : '';


            if ($B3 == "ViewQty") {
                $mainSection = enterQty($lastPart, $msg, 'yellow');
            } else {
                if (empty($rec["qty"])) {
                    $func = "enterQty";
                    $mainSection = enterQty($lastPart, "<br /><h4 style='color: red;'>Please enter count of part.</h4>", $color = "red", $override = false);
                } else if (!isset($IsAddQty)) {
                    $func = "enterQty";
                    $mainSection = enterQty($lastPart, "<br /><h4 style='color: red;'>Please select Add or Replace current count of part.</h4>", $color = "red", $override = false);
                }
            }
            break;
        } // end enterQty

} // end switch func

Display:
// Prepare the screen using cl_rf1
$pg = new displayRF;
$pg->viewport = "1.0";
$pg->dispLogo = false;
$pg->Bootstrap = true;
if (isset($title)) {
    $pg->title = $title;
}

if (isset($color)) {
    $pg->color = $color;
} else {
    $color = "light-blue";
}

$ejs = "";
if (isset($nh) and $nh > 0) {
    $pg->noHeader = true;
}

if (!isset($otherScripts)) {
    $otherScripts = "";
}

// add any optional header javascript
$pg->jsh = <<<HTML
<script>
function openalt(url,nlns) {
        hgt=210 + (nlns * 25);
        var popup=window.open(url,"popup", "toolbar=no,left=0,top=125,status=yes,resizable=yes,scrollbars=yes,width=600,height=" + hgt );
 return(false);
     }
function doView(tote)
{
 var url="tcont.php?toteId=" + tote;
 openalt(url,10);
 return false;
}
</script>

HTML;
if (isset($js)) {
    $pg->jsh .= $js;
}

// display the header section of the page
$pg->Display();
// display the Rest of page
//$mainSection = isset($mainSection) ? $mainSection : '';

if (empty($mainSection)) {
    $mainSection = startScreen($msg, $color);
    if (!empty($_SESSION['batch']['count_num'])) {
        $updateQuery = "UPDATE inv_parts_scan SET is_skipped = 0 WHERE count_num = {$ctrlNum} AND is_skipped = 1";
        $db->update($updateQuery);
        $_SESSION['recount_execution_counter'] = 0;
        // Reset counters and first-time logic

        unset($_SESSION['recount_scan_started_firstime_ran']);
    }
}
$htm = <<<HTML
  {$mainSection}
  {$otherScripts}
 </body>
</html>

HTML;
echo $htm;

//any debug info needed
//echo "<pre>";
//print_r($w);


function frmtScreen($data, $thisprogram, $temPlate = "generic1", $incFunction = true)
{
    $ret = "";
    $parser = new parser;
    $parser->theme("en");
    $parser->config->show = false;
    $ret = $parser->parse($temPlate, $data);
    if ($incFunction) {
        $ret .= <<<HTML
<script>
function do_submit()
{
 document.{$data["formName"]}.submit();
}
function nextBinBtnClick() {
    document.getElementById('func').value = 'nextBinBtnClick';
    // optional: document.form1.submit();
}
</script>
HTML;
    }
    return $ret;
} // end frmtScreen


function setCustomButtons($flag = "D")
{
    global $lastPart;
    // args D=Done, C=Cancel
    $w = "done";
    $w1 = "Done1";
    if ($flag == "C") {
        $w = "cancel";
        $w1 = "Cancel";
    }
    if ($flag == "Exit") {
        $w = "cancel";
        $w1 = "Exit";
    }
    $buttons = [
        0 => [
            "btn_id" => "b1",
            "btn_name" => "B1",
            "btn_value" => "submit",
            "btn_onclick" => "return false;",
            "btn_prompt" => "Submit",
        ],
        1 => [
            "btn_id" => "b3",
            "btn_name" => "B3",
            "btn_value" => "ViewQty",
            "btn_onclick" => "doQty({$lastPart}); return false;",
            "btn_prompt" => "Chg Qty",
        ],
        2 => [
            "btn_id" => "b5",
            "btn_name" => "B5",
            "btn_value" => "nextBin",
            "btn_onclick" => "nextBinBtnClick();",
            "btn_prompt" => "Next Bin",
        ],
        3 => [
            "btn_id" => "b2",
            "btn_name" => "B2",
            "btn_value" => $w,
            "btn_onclick" => "do_done();",
            "btn_prompt" => $w1,
        ],


    ];
    if ($lastPart == "") {
        unset($buttons[1]);
    }
    // Remove "Next Bin" button if no next bin present flag is set
    if (isset($_SESSION['no_next_bin_present']) && $_SESSION['no_next_bin_present'] === true) {
        if (isset($buttons[2])) {
            unset($buttons[2]);
            // Reindex the array to maintain sequential keys
            $buttons = array_values($buttons);
        }
    }

    return $buttons;
}

function setStdButtons($DorC = "D", $tc = false)
{
    // args D=Done, C=Cancel
    $w = "done";
    $w1 = "Exit";
    if ($DorC == "C") {
        $w = "cancel";
        $w1 = "Cancel";
    }
    if ($DorC == "Back") {
        $w = "back";
        $w1 = "Back";
    }
    if ($DorC == "Exit") {
        $w = "exit";
        $w1 = "Exit";
    }
    $buttons = [
        0 => [
            "btn_id" => "b1",
            "btn_name" => "B1",
            "btn_value" => "submit",
            "btn_onclick" => "do_submit();",
            "btn_prompt" => "Submit",
        ],
        1 => [
            "btn_id" => "b2",
            "btn_name" => "B2",
            "btn_value" => $w,
            "btn_onclick" => ($DorC == "Back") ? "do_back();" : "do_done();",
            "btn_prompt" => $w1,
        ],
    ];
    if ($tc) {
        global $toteId;
        $b = [
            0 => $buttons[0],
            1 => [
                "btn_id" => "b1",
                "btn_name" => "B1",
                "btn_value" => "View",
                "btn_onclick" => "doView({$toteId}); return false;",
                "btn_prompt" => "View Contents",
            ],
            2 => $buttons[1],
        ];
        unset($buttons);
        $buttons = "";
        foreach ($b as $b1) {
            $buttons .= <<<HTML
<button class="binbutton-small" id="{$b1['btn_id']}" name="{$b1['btn_name']}" value="{$b1['btn_value']}" onclick="{$b1['btn_onclick']}">{$b1["btn_prompt"]}</button>
HTML;
        } // end foreach b
    } // end tc is true
    return $buttons;
} // end setStdButtons






function askPart($theBin, $color = "light-blue", $msg = "")
{
    global $thisprogram;
    global $lastPart;
    global $lastScan;
    global $lastQty;
    global $savedQty;
    global $shadow;
    global $p_l;
    global $dispBin;
    global $comp;
    global $ctrlNum;
    global $scad_id;
    global $bin_from;
    global $bin_to;
    global $bin_zone;

    global $nh;
    // if (!isset($thisprogram)) {
    //     die("Error: `\$thisprogram` is not set.");
    // }

    if (!isset($shadow)) {
        $shadow = 0;
    }

    if (!isset($p_l)) {
        $p_l = "";
    }

    $hiddens = <<<HTML
<input type="hidden" name="func" id="func" value="scanPart">
<input type="hidden" name="nh" value="{$nh}">
<input type="hidden" name="theBin" value="{$theBin}">
<input type="hidden" name="shadow" value="{$shadow}">
<input type="hidden" name="p_l" value="{$p_l}">
<input type="hidden" name="lastPart" value="{$lastPart}">
<input type="hidden" name="lastScan" value="{$lastScan}">
<input type="hidden" name="lastQty" value="{$lastQty}">
<input type="hidden" name="dispBin" value="{$dispBin}">
<input type="hidden" name="ctrlNum" value="{$ctrlNum}">
<input type="hidden" name="scad_id" value="{$scad_id}">
<input type="hidden" name="comp" value="{$comp}">
HTML;

    $fieldPrompt = "Scan Part";
    if (trim($theBin) != "") {
        $fieldPrompt = "Scan Part or New Bin";
    }

    $fieldPlaceHolder = "Scan";
    $msg2 = "Scan a Part from Bin {$theBin}";
    $fieldTitle = " title=\"{$msg2}\"";
    $buttons = setCustomButtons("Exit");

    if ($lastPart != "") {
        $buttons = setCustomButtons("Exit");
    }
    //after Removing the Next Bin Button
    $_SESSION['no_next_bin_present'] = false;

    //incrementing multiple time to execute
    $_SESSION['recount_scan_started_firstime_ran'] += 1;


    $parts = getRecountPartsList($_SESSION['batch']['count_num']);

    $whse_loc_with_data = getDynamicBatchData($_SESSION['batch']['count_num']);


    $parts = array_filter($parts, function ($row) {

        if (isset($row['whs_qty']) && is_numeric($row['whs_qty']) && isset($row['PartsCount']) && is_numeric($row['PartsCount'])) {
            return $row['whs_qty'] != $row['PartsCount'];
        } else {
            return true;
        }
    });


    $whse_loc_with_data = array_filter($whse_loc_with_data, function ($row) {

        if (isset($row['whs_qty']) && is_numeric($row['whs_qty']) && isset($row['PartsCount']) && is_numeric($row['PartsCount'])) {
            return $row['whs_qty'] != $row['PartsCount'];
        } else {
            return true;
        }
    });
    $whse_loc_with_data = array_values($whse_loc_with_data);
    $parts = array_values($parts);




    // Filter $whse_loc_with_data to remove matching records in $parts
    $existingParts = [];
    foreach ($parts as $part) {
        $key = $part['whse_loc'] . "|" . $part['part_number'];
        $existingParts[$key] = true;
    }

    $whse_loc_with_data = array_filter($whse_loc_with_data, function ($row) use ($existingParts) {
        $key = $row['Bin'] . "|" . $row['PartNumber'];
        return !isset($existingParts[$key]); // Exclude matching records
    });

    $whse_loc_with_data = array_values($whse_loc_with_data);



    if ($parts and count($parts) > 0) {
        $viewRecuntButton = [4 => [
            "btn_id" => "b4",
            "btn_name" => "B4",
            "btn_value" => "viewRecount",
            "btn_onclick" => "viewRecounts();",
            "btn_prompt" => "View RC",
        ]];
        $index = count($buttons) - 1;
        array_splice($buttons, $index, 0, $viewRecuntButton);
    }
    $db1 = new WMS_DB;

    $recount_query_parts = "SELECT 
    COALESCE((SELECT SUM(qty) FROM INV_SCAN ii 
              WHERE ii.shadow = p.shadow_number 
                AND ii.count_num='$ctrlNum' 
                AND ii.whse_loc=trim('$theBin')), 0) AS PartsCount,
    r.whse_loc, 
    p.p_l, 
    p.part_desc, 
    p.part_number,
    (SELECT l.whs_qty 
     FROM WHSELOC l 
     WHERE l.whs_shadow = p.shadow_number AND l.whs_location = trim('$theBin')
     ORDER BY l.whs_shadow DESC LIMIT 1) AS whs_qty  -- Fetch Last Record
FROM INV_SCAN r 
LEFT JOIN PARTS p ON p.shadow_number = r.shadow 
WHERE r.recount_flag = 1 
  AND r.count_num = '$ctrlNum' 
  AND r.whse_loc = trim('$theBin') 
GROUP BY r.whse_loc, p.p_l, p.part_desc, p.part_number, p.shadow_number
HAVING 
    PartsCount != whs_qty OR
    PartsCount IS NULL OR
    whs_qty IS NULL
ORDER BY p.p_l LIMIT 5";
    $recount_parts = $db1->gData($recount_query_parts);


    global $recount_table_rows;

    $recount_table_rows = "";

    if (!empty($recount_parts) && is_array($recount_parts)) {
        foreach ($recount_parts as $part) {
            $recount_table_rows .= <<<HTML
             <tr>
                <td class="FormSubHeaderFont " style="vertical-align: middle;">{$part['whse_loc']}</td>
                <td class="FormSubHeaderFont " style="vertical-align: middle;">{$part['p_l']}</td>
                <td class="FormSubHeaderFont " style="vertical-align: middle;">{$part['part_number']}</td>
                <!-- <td class="FormSubHeaderFont " style="vertical-align: middle;">{$part['PartsCount']}</td> -->
                <td class="FormSubHeaderFont " style="vertical-align: middle;">{$part['part_desc']}</td>
            </tr>
HTML;
        }

        if (!empty($recount_table_rows)) {
            $recount_table_rows = <<<HTML
        <div class="content">
            <h4>Recount Parts In This Bin</h4>
            <table class="table table-bordered table-striped invchildtable">
                <tr>
                <td width="2%" class="FieldCaptionTD">Bin</td>
                <td width="5%" class="FieldCaptionTD">P/L</td>
                <td width="5%" class="FieldCaptionTD">Part#</td>
                <!-- <td width="5%" class="FieldCaptionTD">Qty</td> -->
                <td width="5%" class="FieldCaptionTD">Description</td>
                </tr>
                {$recount_table_rows}
            </table>
        </div>
HTML;
        }
    }




    //whse loc wise data table 





    global $whse_loc_with_table_rows;

    $whse_loc_with_table_rows = "";

    if (!empty($whse_loc_with_data) && is_array($whse_loc_with_data)) {
        foreach ($whse_loc_with_data as $part) {
            $whse_loc_with_table_rows .= <<<HTML
        <tr>
            <td class="FormSubHeaderFont" style="vertical-align: middle;">{$part['Bin']}</td>
            <td class="FormSubHeaderFont" style="vertical-align: middle;">{$part['PL']}</td>
            <td class="FormSubHeaderFont" style="vertical-align: middle;">{$part['PartNumber']}</td>
            <td class="FormSubHeaderFont" style="vertical-align: middle;">{$part['PartsCount']}</td>
            <td class="FormSubHeaderFont" style="vertical-align: middle;">{$part['PartDesc']}</td>
        </tr>
HTML;
        }

        if (!empty($whse_loc_with_table_rows)) {
            $whse_loc_with_table_rows = <<<HTML
        <div class="content">
            <h4>Parts in This Bin</h4>
            <table class="table table-bordered table-striped invchildtable">
                <tr>
                    <td width="5%" class="FieldCaptionTD">Bin</td>
                    <td width="5%" class="FieldCaptionTD">P/L</td>
                    <td width="5%" class="FieldCaptionTD">Part#</td>
                    <td width="5%" class="FieldCaptionTD">Qty Counted</td>
                    <td width="15%" class="FieldCaptionTD">Description</td>
                </tr>
                {$whse_loc_with_table_rows}
            </table>
        </div>
HTML;
        }
    }

    $check_bin_or_part = $_SESSION['batch']['by_bin_or_part_name'];


    $data = [
        "formName" => "form1",
        "formAction" => $thisprogram,
        "hiddens" => $hiddens,
        "color" => "w3-{$color}",
        "onChange" => "do_submit();",
        "fieldType" => "text",
        "fieldValue" => "",
        "fieldPrompt" => $fieldPrompt,
        "fieldPlaceHolder" => $fieldPlaceHolder,
        "fieldName" => "partNumber",
        "fieldId" => "",
        "fieldTitle" => $fieldTitle,
        "lastScan" => "Last Scan: {$lastScan}",
        "msg" => $msg,
        "msg2" => $msg2,
        "buttons" => $buttons,
        "function" => "",
        // "recount_table" => $recount_table_rows,
        "recount_table" => count($recount_parts) > 0 ? $recount_table_rows : '',
        "whse_loc_table" => count($whse_loc_with_data) > 0 && $check_bin_or_part == 'part' ? $whse_loc_with_table_rows : '',
        // "whse_loc_table" => (count($recount_parts) === 0 && count($whse_loc_with_data) > 0) ? $whse_loc_with_table_rows : '',


    ];

    return frmtScreen($data, $thisprogram, "generic3invclient");
}







function startScreen($msg, $color = "blue", $override = false)
{
    global $thisprogram;
    global $nh;
    global $db;
    global $scad_id;
    global $ctrlNum;
    global $PARTSRV;
    global $comp;
    global $RecountOnly;
    global $logged_user_id;

    if ($ctrlNum) {

        $updateQuery = "UPDATE inv_parts_scan SET is_skipped = 0 WHERE count_num = {$ctrlNum} AND is_skipped = 1";
        $db->update($updateQuery);
        $_SESSION['recount_execution_counter'] = 0;
        // Reset counters and first-time logic

        unset($_SESSION['recount_scan_started_firstime_ran']);
    }

    $req = [
        "action" => "getOpenInvBatches",
        "company" => $comp,
        "logged_user_id" => $logged_user_id
    ];
    $ret = restSrv($PARTSRV, $req);
    $invBatches = json_decode($ret, true);


    if ($RecountOnly && is_array($invBatches)) {
        $invBatches = array_filter($invBatches, function ($b) {
            // Check if 'count_status' key exists to avoid undefined index notice
            return isset($b['count_status']) && $b['count_status'] == 5;
        });
    }


    if ($msg != "" and !$override) {
        $color = "red";
    }

    $hiddens = <<<HTML
  <input type="hidden" name="func" id="func" value="chooseType">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="scanBin" value="">
HTML;
    $fieldPrompt = "Please Choose";
    $fieldPlaceHolder = "";
    $fieldId = "";
    $msg2 = "";
    $fieldTitle = "";
    $extra_js = "";
    $buttons = setStdButtons("D");
    $data = [
        "formName" => "form1",
        "formAction" => $thisprogram,
        "hiddens" => $hiddens,
        "color" => "w3-{$color}",
        "onChange" => "do_submit();",
        "fieldType" => "text",
        "fieldValue" => "",
        "fieldPrompt" => $fieldPrompt,
        "fieldPlaceHolder" => $fieldPlaceHolder,
        "fieldName" => "invType",
        "fieldId" => $fieldId,
        "fieldTitle" => $fieldTitle,
        "curcounts" => $invBatches,
        "msg" => $msg,
        "msg2" => $msg2,
        "buttons" => $buttons,
        "function" => "",
        'RecountOnlyChecked' => $RecountOnly == 'on' ? 'checked' : '',
    ];
    $ret = frmtScreen($data, $thisprogram, "invStart");
    return $ret;
}





function getBatch($count_num)
{
    global $theBin;
    global $func;
    global $B2;

    $db1 = new WMS_DB;
    $batch = $db1->gData("SELECT * from INV_BATCH where count_num='$count_num'");

    // Ensure $batch is an array and not empty before accessing its first element
    if (is_array($batch) && !empty($batch)) {
        reset($batch); // Move internal pointer to the first element
        $firstKey = key($batch);
        $batch = $batch[$firstKey];
    } else {
        return null;
    }

    if (is_array($batch)) {
        getBinRangeFromBatch($batch);
    } else {
        $B2 = null;
    }

    $last_scan_details = get_user_last_scan_details($count_num);

    if (is_array($last_scan_details) && !empty($last_scan_details)) {
        reset($last_scan_details);
        $lastKey = key($last_scan_details);

        $last_bin = isset($last_scan_details[$lastKey]['last_bin']) ? trim((string)$last_scan_details[$lastKey]['last_bin']) : '';
        $last_part = isset($last_scan_details[$lastKey]['last_part']) ? trim((string)$last_scan_details[$lastKey]['last_part']) : '';
        $last_part_pl = isset($last_scan_details[$lastKey]['last_part_pl']) ? trim((string)$last_scan_details[$lastKey]['last_part_pl']) : '';
    } else {
        $last_bin = '';
        $last_part = '';
        $last_part_pl = '';
    }

    if (!$theBin || $theBin != "") {
        $func = "scanBin";
        $theBin = $_SESSION['last_bin'] = $last_bin;
        $_SESSION['last_part'] = $last_part;
        $_SESSION['last_part_pl'] = $last_part_pl;
    }

    return $batch;
}


function getBinRangeFromBatch($batch)
{
    global $B2;
    global $ctrlNum;
    $db1 = new WMS_DB;
    $theBin = isset($_SESSION['current_bin']) ? $_SESSION['current_bin'] : '';
    $_SESSION['check_recount_flag_data'] = false;
    $parts = getRecountPartsList($ctrlNum);
    // 🔹 Set session flag based on recount parts availability
    if (!empty($parts) && count($parts) > 0) {
        $_SESSION['last_recount_part_message'] = true;
    } else {
        $_SESSION['last_recount_part_message'] = false;
    }
    $query = "SELECT DISTINCT
     inv_batch_id,
    whs_location,
    D.wb_location,
    p_l,
    p.shadow_number,
    p.part_number,
    WHSELOC.whs_qty AS qty_avail,
    qty_alloc,
    whs_qty,
    whs_alloc
    FROM inv_schedule_parts isp
    INNER JOIN PARTS p 
    ON p.part_number = isp.part_number AND p.shadow_number = isp.shadow_number
    JOIN WHSEQTY ON p.shadow_number = WHSEQTY.ms_shadow
    JOIN WHSELOC ON p.shadow_number = WHSELOC.whs_shadow
    RIGHT JOIN WHSEBINS D ON D.wb_location = WHSELOC.whs_location
    WHERE p_l LIKE '%'
    AND ms_shadow = p.shadow_number
    AND ms_company = 1
    AND (WHSEQTY.qty_alloc <> 0  OR qty_alloc <> 0 OR whs_qty <> 0 OR whs_alloc <> 0)
    AND whs_shadow = p.shadow_number
    AND whs_company = 1 
    AND inv_batch_id='" . $ctrlNum . "'";

    // ✅ Add EXISTS only if $parts has rows
    // ✅ Only add EXISTS if parts are not empty AND theBin matches a whse_loc
    $addExists = false;
    if (!empty($parts) && !empty($theBin)) {
        foreach ($parts as $p) {
            if (isset($p['whse_loc']) && trim(strtoupper($p['whse_loc'])) == trim(strtoupper($theBin))) {
                $addExists = true;
                break;
            }
        }
    }

    if ($addExists) {
        $query .= " AND EXISTS (
            SELECT 1
            FROM INV_SCAN s
            WHERE s.recount_flag = 1
              AND s.shadow = isp.shadow_number
              AND TRIM(UPPER(s.whse_loc)) = TRIM(UPPER(isp.wb_location))
              AND s.count_num = isp.inv_batch_id
        )";
    }



    if (!isset($_SESSION['batch'])) {
        $_SESSION['batch'] = $batch;
    }

    if ($batch["by_bin_or_part"] == 0) {
        $batch["by_bin_or_part_name"] = "bin";
    } else {
        $batch["by_bin_or_part_name"] = "part";
    }
    $_SESSION['batch'] = $batch;

    //    if (!isset($_SESSION['batch']['by_bin_or_part']) || !$_SESSION['batch']['by_bin_or_part'] and (isset($_SESSION['batch']['by_bin_or_part_name']) && $_SESSION['batch']['by_bin_or_part_name'] === "bin")) {
    // ✅ Check for both byBinFrom and byBinTo
    if (isset($_SESSION['batch']['by_bin_or_part']) || !$_SESSION['batch']['by_bin_or_part'] and (isset($_SESSION['batch']['by_bin_or_part_name']) && $_SESSION['batch']['by_bin_or_part_name'] === "bin")) {

        if (
            isset($batch['byBinFrom'], $batch['byBinTo']) && $batch['byBinFrom'] !== "" &&
            $batch['byBinTo'] !== ""
        ) {
            $query .= " AND (whs_location BETWEEN '{$batch['byBinFrom']}' AND '{$batch['byBinTo']}')";
        }

        // ✅ Check for byBinZone
        if (isset($batch['byBinZone']) && $batch['byBinZone'] !== "") {
            $query .= " AND wb_zone = '{$batch['byBinZone']}'";
        }
    } else {
        // ✅ Check for byPartPLFrom and/or byPartPLTo

        $inv_scheduler_id_batch = $batch['inv_scheduler_id'];
        $is_excel_upload_query = "SELECT s.is_excel_upload FROM INV_Scheduler s 
        LEFT JOIN INV_BATCH b ON s.count_num = b.inv_scheduler_id 
        WHERE b.inv_scheduler_id='$inv_scheduler_id_batch'";

        $is_excel_upload_query1 =  $db1->gData($is_excel_upload_query);
        $is_excel_upload_value = $is_excel_upload_query1[1]['is_excel_upload'];

        if ($is_excel_upload_value == 1) {
            if ($batch['byPartPLList']) {
                $pl_list = explode(',', $batch['byPartPLList']); // Split the comma-separated string into an array
                $pl_list = array_map('trim', $pl_list); // Remove any leading/trailing spaces

                // Use IN operator to check if p_l is in the list
                $query .= " AND p_l IN ('" . implode("', '", $pl_list) . "')";
            }
        } else {
            if (
                (isset($batch['byPartPLFrom']) && $batch['byPartPLFrom'] !== "") ||
                (isset($batch['byPartPLTo']) && $batch['byPartPLTo'] !== "")
            ) {
                if ($batch['byPartPLFrom'] !== "" && $batch['byPartPLTo'] !== "") {
                    $query .= " AND (p_l BETWEEN '{$batch['byPartPLFrom']}' AND '{$batch['byPartPLTo']}')";
                } elseif ($batch['byPartPLFrom'] !== "") {
                    $query .= " AND (p_l = '{$batch['byPartPLFrom']}')";
                } elseif ($batch['byPartPLTo'] !== "") {
                    $query .= " AND (p_l = '{$batch['byPartPLTo']}')";
                }
            }
        }
        // ✅ Check for byPartFrom and byPartTo (both are required)
        if (
            isset($batch['byPartFrom'], $batch['byPartTo']) &&
            $batch['byPartFrom'] !== "" &&
            $batch['byPartTo'] !== ""
        ) {
            // $query .= " AND (p.part_number BETWEEN '{$batch['byPartFrom']}' AND '{$batch['byPartTo']}')";
            {
                // Check if both inputs are purely numeric
                if (is_numeric($batch['byPartFrom']) && is_numeric($batch['byPartTo'])) {
                    // Use numeric comparison on prefix before 'S'
                    $query .= " AND (CAST(SUBSTRING_INDEX(p.part_number, 'S', 1) AS UNSIGNED) 
                                     BETWEEN " . (int)$batch['byPartFrom'] . " 
                                     AND " . (int)$batch['byPartTo'] . ")";
                } else {
                    // Use normal string comparison for alphanumeric part numbers
                    $query .= " AND (p.part_number BETWEEN '" . addslashes($batch['byPartFrom']) . "' 
                                     AND '" . addslashes($batch['byPartTo']) . "')";
                }
            }
        }

        // ✅ Check for byPartSubLineFrom and/or byPartSubLineTo
        if (
            (isset($batch['byPartSubLineFrom']) && $batch['byPartSubLineFrom'] !== "") ||
            (isset($batch['byPartSubLineTo']) && $batch['byPartSubLineTo'] !== "")
        ) {
            if ($batch['byPartSubLineFrom'] !== "" && $batch['byPartSubLineTo'] !== "") {
                $query .= " AND (part_subline BETWEEN '{$batch['byPartSubLineFrom']}' AND '{$batch['byPartSubLineTo']}')";
            } elseif ($batch['byPartSubLineFrom'] !== "") {
                $query .= " AND (part_subline = '{$batch['byPartSubLineFrom']}')";
            } elseif ($batch['byPartSubLineTo'] !== "") {
                $query .= " AND (part_subline = '{$batch['byPartSubLineTo']}')";
            }
        }

        // ✅ Check for byPartProductClassFrom and/or byPartProductClassTo
        if (
            (isset($batch['byPartProductClassFrom']) && $batch['byPartProductClassFrom'] !== "") ||
            (isset($batch['byPartProductClassTo']) && $batch['byPartProductClassTo'] !== "")
        ) {
            if ($batch['byPartProductClassFrom'] !== "" && $batch['byPartProductClassTo'] !== "") {
                $query .= " AND (part_class BETWEEN '{$batch['byPartProductClassFrom']}' AND '{$batch['byPartProductClassTo']}')";
            } elseif ($batch['byPartProductClassFrom'] !== "") {
                $query .= " AND (part_class = '{$batch['byPartProductClassFrom']}')";
            } elseif ($batch['byPartProductClassTo'] !== "") {
                $query .= " AND (part_class = '{$batch['byPartProductClassTo']}')";
            }
        }

        // ✅ Check for byPartPartCategoryFrom and/or byPartPartCategoryTo
        if (
            (isset($batch['byPartPartCategoryFrom']) && $batch['byPartPartCategoryFrom'] !== "") ||
            (isset($batch['byPartPartCategoryTo']) && $batch['byPartPartCategoryTo'] !== "")
        ) {
            if ($batch['byPartPartCategoryFrom'] !== "" && $batch['byPartPartCategoryTo'] !== "") {
                $query .= " AND (part_category BETWEEN '{$batch['byPartPartCategoryFrom']}' AND '{$batch['byPartPartCategoryTo']}')";
            } elseif ($batch['byPartPartCategoryFrom'] !== "") {
                $query .= " AND (part_category = '{$batch['byPartPartCategoryFrom']}')";
            } elseif ($batch['byPartPartCategoryTo'] !== "") {
                $query .= " AND (part_category = '{$batch['byPartPartCategoryTo']}')";
            }
        }
    }


    if ($batch["by_bin_or_part"] == 0) {
        $query .= "ORDER BY IFNULL(D.wb_picPath, 0), whs_location,p.p_l, p.part_seq_num, p.part_number";
    } else {
        $query .= "ORDER BY IFNULL(D.wb_picPath, 0), whs_location,p.p_l, p.part_seq_num, p.part_number";
    }




    $result_batch_bin_data = $db1->gData($query);



    // Fetch skipped records dynamically
    $query = "SELECT * FROM inv_parts_scan WHERE count_num = $ctrlNum AND is_skipped = 1";
    $skippedRecords = $db1->gData($query);

    if (count($skippedRecords) > 0) {
        $skipBins = array();

        // Build skip bins from $skippedRecords
        foreach ($skippedRecords as $skip) {
            $bin = trim($skip['last_bin']); // or adjust if column name differs
            if ($bin !== '') {
                $skipBins[$bin] = true;
            }
        }

        // ✅ Before skipping, check if last $result_batch_bin_data whs_location 
        //    matches last $skipBins key
        if (!empty($result_batch_bin_data) && !empty($skipBins)) {
            // Get last record's whs_location
            $lastBatchBin = end($result_batch_bin_data);
            $lastWhsLocation = isset($lastBatchBin['whs_location']) ? trim($lastBatchBin['whs_location']) : '';

            // Get last key of $skipBins
            end($skipBins);
            $lastSkipKey = key($skipBins);
            $lastSkipKey = trim($lastSkipKey);

            // Compare both
            if ($lastWhsLocation !== '' && strcasecmp($lastWhsLocation, $lastSkipKey) === 0) {
                $_SESSION['nextBinBtnclickLastPartPresent'] = true;
            } else {
                $_SESSION['nextBinBtnclickLastPartPresent'] = false;
            }
        }

        // ✅ Now filter $result_batch_bin_data to exclude bins in $skipBins
        $result_batch_bin_data = array_filter($result_batch_bin_data, function ($item) use ($skipBins) {
            $bin = trim($item['whs_location']);
            return !isset($skipBins[$bin]);
        });

        // Re-index array
        $result_batch_bin_data = array_values($result_batch_bin_data);
    }






    $bins = array();
    $bin_and_their_parts = array();
    $has_none = false;

    // ✅ Decide which dataset to use
    $sourceData = !empty($parts) ? $parts : $result_batch_bin_data;

    if (!empty($sourceData)) {
        foreach ($sourceData as $item) {
            // $parts[] has "whse_loc", $result_batch_bin_data[] has "whs_location"
            $whs_location = trim(
                setRData($item, 'whse_loc', setRData($item, 'whs_location', ''))
            );

            // Track if we saw NONE
            if ($whs_location === 'NONE') {
                $has_none = true;
            }

            // Add unique bins (skip NONE for now)
            if ($whs_location !== 'NONE' && !in_array($whs_location, $bins, true)) {
                $bins[] = $whs_location;
            }

            // Group parts under bins
            if (!isset($bin_and_their_parts[$whs_location])) {
                $bin_and_their_parts[$whs_location] = array();
            }
            $bin_and_their_parts[$whs_location][] = $item;
        }
    }

    // ✅ Append NONE only if it was present
    if ($has_none) {
        $bins[] = 'NONE';
    }

    // ✅ Reorder bin_and_their_parts according to $bins
    $ordered_bin_and_their_parts = array();
    $ordered_parts = array();
    foreach ($bins as $bin) {
        if (isset($bin_and_their_parts[$bin])) {
            $ordered_bin_and_their_parts[$bin] = $bin_and_their_parts[$bin];
            foreach ($bin_and_their_parts[$bin] as $part) {
                $ordered_parts[] = $part; // append parts in correct order
            }
        }
    }

    $batch_bin_data = array(
        'bins' => $bins,
        'bin_and_their_parts' => $ordered_bin_and_their_parts,
        'parts' => $ordered_parts,
    );

    $batch['batch_bin_data'] = $batch_bin_data;





    // Ensure there are bins before accessing them
    if (!empty($batch_bin_data['bins'])) {
        reset($batch_bin_data['bins']);
        $batch['byBinFrom'] = current($batch_bin_data['bins']);

        end($batch_bin_data['bins']);
        $batch['byBinTo'] = current($batch_bin_data['bins']);
    } else {
        // Handle empty case to avoid errors
        $batch['byBinFrom'] = null;
        $batch['byBinTo'] = null;
    }


    $batch["by_bin_or_part"] = 0;
    $_SESSION['batch'] = $batch;

    // Ensure count_num exists before setting it in the session
    $_SESSION['count_num'] = isset($batch['count_num']) ? $batch['count_num'] : null;


    setCurrentAndNextRecountPart();
}

function setCurrentAndNextBin()
{
    global $theBin;

    setCurrentAndNextRecountPart();


    try {
        // Only when flag is exactly false
        if (isset($_SESSION['check_recount_flag_data']) && $_SESSION['check_recount_flag_data'] === true) {
            if (isset($_SESSION['current_bin'])) {
                $theBin = trim($_SESSION['current_bin']);  // update global $theBin

            }
        }
        $parts = getRecountPartsList($_SESSION['count_num']);

        $bins = $_SESSION['batch']['batch_bin_data']['bins'];

        //when user click on Next Bin Buutton 
        if (isset($_SESSION['is_nextBinBtnClickFunction']) && $_SESSION['is_nextBinBtnClickFunction'] === true) {
            $_SESSION['current_bin'] = $_SESSION['next_scan_bin'];
            $next_scan_index = array_search($_SESSION['current_bin'], array_values($bins)) + 1;
            unset($_SESSION['is_nextBinBtnClickFunction']);
        } else {
            $_SESSION['current_bin'] = trim($theBin) ?: $bins[0];
            $next_scan_index = array_search($_SESSION['current_bin'], array_values($bins)) + 1;
        }




        // --- Run once, first time only ---
        if ($_SESSION['recount_scan_started_firstime_ran'] === 2) {
            if (is_array($parts) && count($parts) > 0) {
                $first_part = reset($parts);
                if (isset($first_part['whse_loc'])) {
                    $_SESSION['current_bin'] = trim($first_part['whse_loc']);
                    $next_scan_index = array_search($_SESSION['current_bin'], array_values($bins)) + 1;
                    $dispBin =  trim($first_part['whse_loc']);
                    $_SESSION['last_bin'] = trim($first_part['whse_loc']);
                }
            }
        }


        // End Recount Coding To Set First Bin Run Only One time

        //main logic dont touch
        if ($next_scan_index < count($bins)) {
            $_SESSION['next_scan_bin'] = $bins[$next_scan_index];
        } else {
            if (!empty($parts)) {
                $_SESSION['next_scan_bin'] = "All Recount Parts Are Completed";
            } elseif (isset($_SESSION['last_recount_part_message']) && $_SESSION['last_recount_part_message'] === true) {
                $_SESSION['next_scan_bin'] = "All Recount Parts Are Completed";
            } else {
                $_SESSION['next_scan_bin'] = "All bins are Completed";
            }
        }

        if (
            isset($_SESSION['batch']['batch_bin_data']['bins'])
            && is_array($_SESSION['batch']['batch_bin_data']['bins'])
        ) {
            // Move pointer to last element
            end($_SESSION['batch']['batch_bin_data']['bins']);
            // Get last key
            $last_key = key($_SESSION['batch']['batch_bin_data']['bins']);
            // Get last value
            $last_value = current($_SESSION['batch']['batch_bin_data']['bins']);
            if (isset($_SESSION['current_bin']) && isset($last_value) && $_SESSION['current_bin'] === $last_value) {
                $_SESSION['no_next_bin_present'] = true;
            } else {
                $_SESSION['no_next_bin_present'] = false;
            }
        }
    } catch (Exception $error) {
        var_dump($error);
    }
}

function setCurrentAndNextPart()
{
    global $theBin;
    global $partNumber;
    global $lastPart;

    setCurrentAndNextRecountPart();

    try {
        global $nextPart;
        global $lastPartObj;
        global $next_scan_index;
        global $last_scan_index;
        $parts = $_SESSION['batch']['batch_bin_data']['parts'];
        foreach ($parts as $key => $p) {
            if ($p['part_number'] == trim($partNumber)) {
                $nextPart = $p;
                $next_scan_index = $key;
                break;
            }
        }

        foreach ($parts as $key => $p) {
            if ($p['part_number'] == trim($lastPart)) {
                $lastPartObj = $p;
                $last_scan_index = $key;
                break;
            }
        }

        $next_scan_index += 1;

        $_SESSION['next_scan_part'] = ($next_scan_index < count($parts)) ? $parts[$next_scan_index]['part_number'] : "None";
        $_SESSION['next_scan_part_bin'] = ($next_scan_index < count($parts)) ? $parts[$next_scan_index]['whs_location'] : "None";
        $theBin = $_SESSION['last_scanned_bin'] = ($last_scan_index <= count($parts)) ? $parts[$last_scan_index]['whs_location'] : "None";
    } catch (Exception $error) {
        var_dump($error);
    }
}




function resetSessionFeildsOnpageReload()
{
    $_SESSION['count_num'] = 0;
    $_SESSION['current_bin'] = 0;
}

function undoLastPartScan() {}

function setCurrentAndNextRecountPart()
{
    global $partNumber;
    global $lastPart;
    global $theBin;

    try {
        global $firstRecountPart;
        global $first_recount_index;
        global $next_recount_index;

        $parts = getRecountPartsList($_SESSION['batch']['count_num']);
        $parts = array_filter($parts, function ($row) {
            if (isset($row['whs_qty']) && is_numeric($row['whs_qty']) && isset($row['PartsCount']) && is_numeric($row['PartsCount'])) {
                return $row['whs_qty'] != $row['PartsCount']; // Keep if they are NOT equal
            } else {
                return true; // Keep if either value is not set or not numeric, modify as per your requirement
            }
        });

        // Re-index the array after filtering (optional but recommended)
        $parts = array_values($parts);

        if (!$parts or count($parts) < 1) {
            $_SESSION['next_recount_part_bin'] = null;
            $_SESSION['next_recount_part'] = null;
            $_SESSION['recount_part_bin'] = null;
            $_SESSION['recount_part'] = null;
            return;
        }

        foreach ($parts as $key => $p) {
            if ($p['part_number'] == trim(setRData($partNumber, null, $lastPart)) && $p['whse_loc'] == trim(setRData($theBin, null, $_SESSION['last_bin']))) {
                $firstRecountPart = $p;
                $first_recount_index = $key;
                $next_recount_index = $key + 1;
                break;
            }
        }

        //initial recount part
        if (!$firstRecountPart) {
            reset($parts); // Move internal pointer to first element
            $first_recount_index = key($parts); // Get first key
            $firstRecountPart = $parts[$first_recount_index];

            $_SESSION['recount_part_bin'] = $firstRecountPart['whse_loc'];
            $_SESSION['recount_part'] = $firstRecountPart['part_number'];

            ++$first_recount_index;

            $next_recount_avl = count($parts) >= 2;

            $_SESSION['next_recount_part_bin'] = $next_recount_avl ? $parts[$first_recount_index]['whse_loc'] : "None";
            $_SESSION['next_recount_part'] = $next_recount_avl ? $parts[$first_recount_index]['part_number'] : "None";
        } else {
            $current = $firstRecountPart;

            $_SESSION['recount_part_bin'] = $current['whse_loc'];
            $_SESSION['recount_part'] = $current['part_number'];


            $next_recount_avl = $next_recount_index < count($parts);

            $_SESSION['next_recount_part_bin'] = ($next_recount_avl && isset($parts[$next_recount_index]['whse_loc']))
                ? $parts[$next_recount_index]['whse_loc']
                : "None";

            $_SESSION['next_recount_part'] = ($next_recount_avl && isset($parts[$next_recount_index]['part_number']))
                ? $parts[$next_recount_index]['part_number']
                : "None";
        }
        // $_SESSION['recount_bin_list'] = implode(", ", array_unique(array_values(array_column($parts, "whse_loc"))));

        $whse_locs = array_map(function ($item) {
            return $item['whse_loc'];
        }, $parts);

        $_SESSION['recount_bin_list'] = implode(", ", array_unique(array_values($whse_locs)));
    } catch (Exception $error) {
        var_dump($error);
    }
}

//When user Click on Next Bin Button Function
function nextBinBtnClickFunction()
{
    global $db;
    $theBin = isset($_SESSION['current_bin']) ? $_SESSION['current_bin'] : '';
    $countNum = isset($_SESSION['batch']['count_num']) ? (int)$_SESSION['batch']['count_num'] : 0;
    if ($countNum > 0 && $theBin !== '') {
        //     $updateQuery = "
        //     UPDATE inv_parts_scan
        //     SET is_skipped = 1
        //     WHERE id = (
        //         SELECT id FROM (
        //             SELECT id 
        //             FROM inv_parts_scan 
        //             WHERE count_num = {$countNum} AND last_bin = '{$theBin}'
        //             ORDER BY last_access DESC 
        //             LIMIT 1
        //         ) AS subquery
        //     )
        // ";
        //     $db->update($updateQuery);

        // Use HEREDOC for cleaner SQL formatting
        $SQL = <<<SQL
     UPDATE inv_parts_scan
     SET is_skipped = 1
     WHERE id = (
         SELECT id FROM (
             SELECT id 
             FROM inv_parts_scan 
             WHERE count_num = {$countNum} 
             AND last_bin = '{$theBin}'
             ORDER BY last_access DESC 
             LIMIT 1
         ) AS subquery
     )
SQL;

        $db->update($SQL);
    }
    // $query = "SELECT * FROM inv_parts_scan WHERE count_num = {$countNum} ORDER BY id DESC ";
    // $last_part_result = $db->gData($query);
    // $bins = $_SESSION['batch']['batch_bin_data'];
    // return count($last_part_result);
    $_SESSION['is_nextBinBtnClickFunction'] = true;
}

function ShowAllRecountPartsTable()
{
    global $thisprogram;
    global $_REQUEST;
    global $mainSection;
    global $ctrlNum;
    global $CreateBatchCount_srv;
    global $comp;
    global $title;

    $hiddens = "";
    foreach (array_keys($_REQUEST) as $w) {
        $val = $_REQUEST[$w];
        if ($w === 'func') {
            $val = "viewRecounts";
        }
        $hiddens .= '<input type="hidden" name="' . htmlspecialchars($w, ENT_QUOTES, 'UTF-8') . '" id="' . htmlspecialchars($w, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '">';
    }

    $req = array(
        "action" => "fetchBinDataForView",
        "company" => $comp,
        "count_num" => $ctrlNum,
        "fetchOnlyRecount" => 0,
        "showRecountDataOnly" => 1,
    );

    $result = json_decode(restSrv($CreateBatchCount_srv, $req), true);

    if (is_array($result) && isset($result['inventoryData'])) {
        $recount_parts = $result['inventoryData'];
    } else {
        $recount_parts = array();
    }


    $recount_parts = array_filter($recount_parts, function ($item) {
        return isset($item['BinQty']) && isset($item['PartsCount']) && $item['BinQty'] != $item['PartsCount'];
    });


    $recount_parts = array_values($recount_parts);

    $result["inventoryData"] = $recount_parts;

    $mapped_recount_parts = array_map(function ($part) {
        $partsCount = isset($part['PartsCount']) ? (int)$part['PartsCount'] : 0;
        $binQty = isset($part['BinQty']) ? (int)$part['BinQty'] : 0;

        $variance = ($partsCount >= 1) ? $partsCount - $binQty : 0;
        $isEqual = ($partsCount === $binQty);

        $backgroundColor = '';
        if ($isEqual) {
            $backgroundColor = "#A9F5BC";
        } elseif ($variance < 0) {
            $backgroundColor = "#FFAAAA";
        } elseif ($variance > 0) {
            $backgroundColor = "#FFFF99";
        }

        $part['Variance'] = $variance;
        $part['backgroundColor'] = $backgroundColor ? 'background-color: ' . $backgroundColor : '';

        return $part;
    }, $recount_parts);

    $all_recount_parts_table = $mapped_recount_parts;

    $data = array(
        "formName" => "form1",
        "formAction" => $thisprogram,
        "hiddens" => $hiddens,
        "curcounts" => $all_recount_parts_table,
        "color" => "w3-blue",
        "buttons" => array(
            array(
                "btn_id" => "b4",
                "btn_name" => "B4",
                "btn_value" => "viewRecountBack",
                "btn_onclick" => "viewRecountBack();",
                "btn_prompt" => "Back",
            )
        ),
    );

    $mainSection = frmtScreen($data, $thisprogram, "genericviewrecount");
}

function getRecountPartsList($count_num)
{
    $db1 = new WMS_DB;
    $theBin = isset($_SESSION['current_bin']) ? $_SESSION['current_bin'] : '';



    $query = "SELECT 
    s.whse_loc,
    MIN(s.count_num) AS count_num,  -- Pick the lowest count_num
    MIN(s.shadow) AS shadow,  -- Pick one shadow value
    MIN(p.p_l) AS p_l,
    MIN(p.part_desc) AS part_desc,
    MIN(p.part_number) AS part_number,
    COALESCE(MIN(l.whs_qty), 0) AS whs_qty,  -- Ensure no NULL values
    COALESCE((SELECT SUM(ii.qty) 
              FROM INV_SCAN ii 
              WHERE ii.shadow = s.shadow 
                AND ii.whse_loc = s.whse_loc 
                AND ii.count_num = '{$count_num}'), 0) AS PartsCount  -- Sum qty from INV_SCAN
  FROM INV_SCAN s
  JOIN PARTS p ON s.shadow = p.shadow_number
  LEFT JOIN WHSELOC l 
    ON l.whs_shadow = p.shadow_number 
    AND l.whs_location = s.whse_loc  -- Ensure correct warehouse location matching
  WHERE s.count_num = '{$count_num}'
    AND s.recount_flag = 1
    AND COALESCE(l.whs_qty, 0) != s.qty  -- Ensure non-matching quantities
  GROUP BY s.whse_loc, s.shadow  -- Group by location and shadow
  HAVING PartsCount != whs_qty  -- Filter after aggregation
  ORDER BY s.whse_loc  
  LIMIT 5";

    $db1 = new WMS_DB;
    $recount_part_result = $db1->gData($query);

    $query = "SELECT * FROM inv_parts_scan WHERE count_num = $count_num AND is_skipped = 1";
    $skippedRecords = $db1->gData($query);
    if (count($skippedRecords) > 0) {
        $skipBins = array();

        // Build skip bins from $skippedRecords based on whse_loc (or last_bin equivalent)
        foreach ($skippedRecords as $skip) {
            $bin = trim($skip['last_bin']);  // adapt key if needed
            if ($bin !== '') {
                $skipBins[$bin] = true;
            }
        }

        // Filter $recount_part_result to exclude bins in $skipBins
        $recount_part_result = array_filter($recount_part_result, function ($item) use ($skipBins) {
            $bin = trim($item['whse_loc']);
            return !isset($skipBins[$bin]);
        });

        // Re-index array
        $recount_part_result = array_values($recount_part_result);
    }

    // --- Initialize session flag if not exists ---
    if (!isset($_SESSION['recount_scan_started_firstime_ran'])) {
        $_SESSION['recount_scan_started_firstime_ran'] = 0;
        if ($_SESSION['recount_scan_started_firstime_ran'] == 0) {
            $_SESSION['recount_scan_started_firstime_ran'] = 1;
        }
    }

    // Start Recount Coding To Set First Bin Run Only One time
    // --- Detect first-time recount start ---
    if (
        $_SESSION['recount_scan_started_firstime_ran'] == 1 &&
        is_array($recount_part_result) && count($recount_part_result) > 0
    ) {

        $current_bin = isset($_SESSION['current_bin']) ? trim($_SESSION['current_bin']) : '';
        $found_current_bin = false;
        $first_whse_loc = '';

        foreach ($recount_part_result as $row) {
            if ($first_whse_loc == '') {
                $first_whse_loc = isset($row['whse_loc']) ? trim($row['whse_loc']) : '';
            }

            if ($current_bin != '' && isset($row['whse_loc']) && trim($row['whse_loc']) == $current_bin) {
                $found_current_bin = true;
                break;
            }
        }

        if (!$found_current_bin || $current_bin != $first_whse_loc) {
            $_SESSION['recount_scan_started_firstime_ran'] = 2;
        }
    }





    return $recount_part_result;
}





function getDynamicBatchData($count_num)
{
    $db1 = new WMS_DB;
    $inv_batch_query = "SELECT * FROM INV_BATCH WHERE count_num='$count_num'";
    $inv_batch_query_result = $db1->gData($inv_batch_query);

    $batch = isset($inv_batch_query_result[1]) ? $inv_batch_query_result[1] : [];


    $by_bin_or_part = setRData($batch, 'by_bin_or_part', null);

    $conditions = [];
    $whse_loc = isset($_SESSION['current_bin']) ? $_SESSION['current_bin'] : '';

    // Bin-based conditions
    if ($by_bin_or_part == 0) {
        if (!empty($batch['byBinFrom']) && !empty($batch['byBinTo'])) {
            $conditions[] = "l.whs_location BETWEEN '{$batch['byBinFrom']}' AND '{$batch['byBinTo']}'";
        } elseif (!empty($batch['byBinFrom'])) {
            $conditions[] = "l.whs_location = '{$batch['byBinFrom']}'";
        } elseif (!empty($batch['byBinTo'])) {
            $conditions[] = "l.whs_location = '{$batch['byBinTo']}'";
        }

        if (!empty($batch['byBinZone'])) {
            $conditions[] = "l.whs_code = '{$batch['byBinZone']}'";
        }
    }

    // Part-based conditions
    if ($by_bin_or_part == 1) {

        $inv_scheduler_id_batch = $batch['inv_scheduler_id'];
        $is_excel_upload_query = "SELECT s.is_excel_upload FROM INV_Scheduler s 
        LEFT JOIN INV_BATCH b ON s.count_num = b.inv_scheduler_id 
        WHERE b.inv_scheduler_id='$inv_scheduler_id_batch'";

        $is_excel_upload_query1 = $db1->gData($is_excel_upload_query);
        $is_excel_upload_value = $is_excel_upload_query1[1]['is_excel_upload'];

        if ($is_excel_upload_value == 1) {
            if ($batch['byPartPLList']) {
                $pl_list = explode(',', $batch['byPartPLList']); // Split the comma-separated string into an array
                $pl_list = array_map('trim', $pl_list); // Remove any leading/trailing spaces

                // Use IN operator to check if p_l is in the list
                $conditions[] = "  p_l IN ('" . implode("', '", $pl_list) . "')";
            }
        } else {


            if (!empty($batch['byPartPLFrom']) && !empty($batch['byPartPLTo'])) {
                $conditions[] = "p.p_l BETWEEN '{$batch['byPartPLFrom']}' AND '{$batch['byPartPLTo']}'";
            } elseif (!empty($batch['byPartPLFrom'])) {
                $conditions[] = "p.p_l = '{$batch['byPartPLFrom']}'";
            } elseif (!empty($batch['byPartPLTo'])) {
                $conditions[] = "p.p_l = '{$batch['byPartPLTo']}'";
            }
        }

        if (!empty($batch['byPartPartCategoryFrom']) && !empty($batch['byPartPartCategoryTo'])) {
            $conditions[] = "p.part_category BETWEEN '{$batch['byPartPartCategoryFrom']}' AND '{$batch['byPartPartCategoryTo']}'";
        } elseif (!empty($batch['byPartPartCategoryFrom'])) {
            $conditions[] = "p.part_category = '{$batch['byPartPartCategoryFrom']}'";
        } elseif (!empty($batch['byPartPartCategoryTo'])) {
            $conditions[] = "p.part_category = '{$batch['byPartPartCategoryTo']}'";
        }

        if (!empty($batch['byPartProductClassFrom']) && !empty($batch['byPartProductClassTo'])) {
            $conditions[] = "p.part_class BETWEEN '{$batch['byPartProductClassFrom']}' AND '{$batch['byPartProductClassTo']}'";
        } elseif (!empty($batch['byPartProductClassFrom'])) {
            $conditions[] = "p.part_class = '{$batch['byPartProductClassFrom']}'";
        } elseif (!empty($batch['byPartProductClassTo'])) {
            $conditions[] = "p.part_class = '{$batch['byPartProductClassTo']}'";
        }

        if (!empty($batch['byPartSubLineFrom']) && !empty($batch['byPartSubLineTo'])) {
            $conditions[] = "p.part_number BETWEEN '{$batch['byPartSubLineFrom']}' AND '{$batch['byPartSubLineTo']}'";
        } elseif (!empty($batch['byPartSubLineFrom'])) {
            $conditions[] = "p.part_number = '{$batch['byPartSubLineFrom']}'";
        } elseif (!empty($batch['byPartSubLineTo'])) {
            $conditions[] = "p.part_number = '{$batch['byPartSubLineTo']}'";
        }

        if (!empty($batch['byPartFrom']) && !empty($batch['byPartTo'])) {
            // $conditions[] = "p.part_number BETWEEN '{$batch['byPartFrom']}' AND '{$batch['byPartTo']}'";
            if (is_numeric($batch['byPartFrom']) && is_numeric($batch['byPartTo'])) {
                // Numeric prefix comparison: single line, no extra spaces or line breaks
                $conditions[] = "CAST(SUBSTRING_INDEX(p.part_number,'S',1) AS UNSIGNED) BETWEEN "
                    . (int)$batch['byPartFrom'] . " AND " . (int)$batch['byPartTo'];
            } else {
                // Alphanumeric: single-line string comparison
                $conditions[] = "p.part_number BETWEEN '" . addslashes($batch['byPartFrom']) . "' AND '"
                    . addslashes($batch['byPartTo']) . "'";
            }
        }
    }

    // Build the WHERE clause
    $where_clause = implode(" AND ", $conditions);

    $query = "SELECT
        p.p_l AS PL,
        inv_batch_id,
        p.part_number AS PartNumber,
        p.part_desc AS PartDesc,
        p.unit_of_measure AS UOM,
        -- w.qty_avail AS Avail,
        l.whs_qty AS Avail,
        w.qty_alloc AS OnPick,
        l.whs_code AS BinType,
        l.whs_location AS Bin,
        l.whs_qty AS BinQty,
        l.whs_alloc AS BinOnPick,
        l.whs_uom AS BinUOM,
        p.part_class,
        p.part_category,
        p.shadow_number,
        p.cost,
        iscan1.is_approved, 
        iscan1.count_status, 
         iscan1.recount_flag,
        COALESCE((SELECT SUM(qty) 
          FROM INV_SCAN ii 
          JOIN INV_BATCH bb ON ii.count_num = bb.count_num 
          WHERE ii.shadow = p.shadow_number 
            AND (bb.by_bin_or_part = 1 AND ii.whse_loc = whs_location) 
            AND ii.count_num = '$count_num'), 0) AS PartsCount
    FROM inv_schedule_parts isp
    INNER JOIN PARTS p 
    ON p.part_number = isp.part_number AND p.shadow_number = isp.shadow_number
    LEFT JOIN WHSELOC l ON l.whs_shadow = p.shadow_number
    LEFT JOIN WHSEBINS D ON D.wb_location = l.whs_location
    LEFT JOIN INV_SCAN iscan1 ON iscan1.shadow = p.shadow_number 
                               AND iscan1.count_num = '$count_num' 
                               AND iscan1.whse_loc = '$whse_loc'
    JOIN WHSEQTY w ON w.ms_shadow = p.shadow_number
    WHERE p.p_l LIKE '%'
      AND w.ms_shadow = p.shadow_number
      AND w.ms_company = 1
      AND (l.whs_qty <> 0 OR w.qty_alloc <> 0 OR l.whs_qty <> 0 OR l.whs_alloc <> 0)
      AND l.whs_qty > 0
      AND (iscan1.recount_flag = 0 OR iscan1.recount_flag IS NULL)
      AND l.whs_location = '$whse_loc' AND  inv_batch_id='$count_num'";

    // Append dynamic conditions if present
    if (!empty($where_clause)) {
        $query .= " AND " . $where_clause;
    }

    $query .= " GROUP BY 
        l.whs_location, p.p_l, p.part_number, p.part_desc, p.unit_of_measure,
        l.whs_qty, w.qty_alloc, l.whs_code, l.whs_qty, l.whs_alloc, l.whs_uom,
        p.part_class, p.part_category, p.shadow_number, p.cost, iscan1.is_approved, iscan1.count_status, iscan1.recount_flag
    HAVING PartsCount != whs_qty ORDER BY p.part_number ASC;";

    // Execute the query and get the data
    $result = $db1->gData($query);
    return $result;
}


function isRecountCount()
{
    global $ctrlNum;
    $db1 = new WMS_DB;


    $query = "
        SELECT COUNT(*) AS total_recount
        FROM INV_SCAN
        WHERE count_num = '{$ctrlNum}'
          AND recount_flag = 1
    ";

    $result = $db1->gData($query);
    return $result[1]['total_recount'];
}




function calculatePartCount()
{
    $query = "SELECT sum(qty) as scanned_part_count from `INV_SCAN` s
                join INV_BATCH b on s.count_num=b.count_num
                where b.count_num='{$_SESSION['batch']['count_num']}'
                and (whse_loc=trim('{$_SESSION['current_bin']}'))";
    //  and (by_bin_or_part=1 or whse_loc=trim('{$_SESSION['current_bin']}'))";

    $db1 = new WMS_DB;
    $scanned_part_count_result = $db1->gData($query);
    reset($scanned_part_count_result); // Move internal pointer to the first element
    $firstKey = key($scanned_part_count_result);

    $scanned_part_count = isset($scanned_part_count_result[$firstKey]['scanned_part_count'])
        ? (int) $scanned_part_count_result[$firstKey]['scanned_part_count']
        : 0;

    $_SESSION['scanned_part_count'] = $scanned_part_count;
}
function calculatePartCountForRecount()
{
    $countNum  = $_SESSION['batch']['count_num'];
    $bin       = trim($_SESSION['current_bin']);

    $query = "
        SELECT sum(new_recount_qty) AS scanned_part_count_recount
        FROM INV_SCAN
        WHERE count_num = '{$countNum}'
          AND whse_loc = '{$bin}'
          AND recount_flag = '1'
        LIMIT 1
    ";

    $db1 = new WMS_DB;
    $result = $db1->gData($query);

    // gData returns array of rows, so check first row
    if (!empty($result) && isset($result[1]['scanned_part_count_recount'])) {
        $scanned_part_count_recount = (int)$result[1]['scanned_part_count_recount'];
    } else {
        $scanned_part_count_recount = 0;
    }

    $_SESSION['scanned_part_count_recount'] = $scanned_part_count_recount;
}

function calculatePartNotCount()
{
    // $query = "SELECT qty as not_scanned_part_count from `inv_schedule_parts` s
    //             join INV_BATCH b on s.inv_batch_id=b.count_num
    //             where b.count_num='{$_SESSION['batch']['count_num']}'
    //             and (wb_location=trim('{$_SESSION['current_bin']}'))";


    // $db1 = new WMS_DB;
    // $not_scanned_part_count = $db1->gData($query);
    // reset($not_scanned_part_count); // Move internal pointer to the first element
    // $firstKey = key($not_scanned_part_count);

    // $not_scanned_part_count = isset($not_scanned_part_count[$firstKey]['not_scanned_part_count'])
    //     ? (int) $not_scanned_part_count[$firstKey]['not_scanned_part_count']
    //     : 0;

    // $_SESSION['not_scanned_part_count'] = $not_scanned_part_count;

    // $query = "SELECT SUM(qty) AS not_scanned_part_count 
    // FROM inv_schedule_parts s
    // JOIN INV_BATCH b ON s.inv_batch_id = b.count_num
    // WHERE b.count_num = '{$_SESSION['batch']['count_num']}'
    // AND wb_location = TRIM('{$_SESSION['current_bin']}')";

    $query = "
    SELECT COALESCE(SUM(x.part_qty), 0) AS not_scanned_part_count
    FROM (
        SELECT 
            COALESCE(l.whs_qty, 0) AS part_qty
        FROM inv_schedule_parts isp
        LEFT JOIN WHSELOC l
            ON l.whs_location = isp.wb_location
           AND l.whs_shadow   = isp.shadow_number
        WHERE isp.inv_batch_id = '{$_SESSION['batch']['count_num']}'
          AND isp.wb_location = TRIM('{$_SESSION['current_bin']}')
        GROUP BY isp.shadow_number, isp.wb_location
    ) x
";





    $db1 = new WMS_DB;
    $result = $db1->gData($query);

    $_SESSION['not_scanned_part_count'] = isset($result[1]['not_scanned_part_count'])
        ? (int)$result[1]['not_scanned_part_count']
        : 0;
}
function validateBinScan()
{
    global $theBin;

    // Check if the session batch bin data is available
    if (!isset($_SESSION['batch']['batch_bin_data']['bins'])) {
        error_log("validateBinScan failed: batch_bin_data is missing");
        return false;
    }

    $bins = $_SESSION['batch']['batch_bin_data']['bins'];
    //$is_scanned_bin_in_range = in_array(trim($theBin), $bins, true);
    $is_scanned_bin_in_range = in_array(trim($theBin), array_map('trim', $bins), true);


    if ($is_scanned_bin_in_range) {
        $updateStatus = update_inv_user_batch_scan(
            $_SESSION['batch']["count_num"],
            trim($theBin),
            'None',
            'None',
            1,
            0,
            0
        );

        if (!$updateStatus) {
            error_log("validateBinScan failed: update_inv_user_batch_scan() returned false");
        }
    }

    return $is_scanned_bin_in_range;
}



function validatePartScan()
{
    global $result;
    global $theBin;
    global $db;

    $is_valid_part = false;

    $part_number = isset($result['Part']['part_number']) ? trim($result['Part']['part_number']) : '';
    $last_part_pl = isset($result['Part']['p_l']) ? trim($result['Part']['p_l']) : '';

    // Start inv_parts_scan
    if ($theBin) {
        $countNum = isset($_SESSION['count_num']) ? $_SESSION['count_num'] : 0;
        // Access nested "Result" values
        $p_l = isset($result['Result']['p_l']) ? $result['Result']['p_l'] : null;
        $part_number = isset($result['Result']['part_number']) ? $result['Result']['part_number'] : null;
        $shadow_number = isset($result['Result']['shadow_number']) ? $result['Result']['shadow_number'] : 0;

        $userid = isset($_SESSION["wms"]["UserID"]) ? $_SESSION["wms"]["UserID"] : 0;
        $last_bin = $theBin;
        $last_access = date('Y-m-d H:i:s');

        $insert_query = "INSERT INTO inv_parts_scan 
            (count_num, p_l, part_number, shadow_number, userid, last_bin, last_access,is_skipped)
            VALUES ('$countNum','$p_l','$part_number','$shadow_number','$userid','$last_bin','$last_access',0)";

        $db->Update($insert_query);
    }
    // End inv_parts_scan

    // Safely get bin_and_their_parts
    $bin_and_their_parts = (!$_SESSION['batch']['by_bin_or_part'])
        ? setRData($_SESSION['batch']['batch_bin_data']['bin_and_their_parts'], trim($theBin), [])
        : setRData($_SESSION['batch']['batch_bin_data'], 'parts', []);


    foreach ($bin_and_their_parts as $item) {
        if ($part_number === $item['part_number']) {
            $is_valid_part = true;
            break;
        }
    }

    // Step 2: If not found in bin data, check in PARTS table using WMS_DB object
    if (
        !$is_valid_part
        && $part_number !== ''
        && isset($_SESSION['batch']['by_bin_or_part_name'])
        && $_SESSION['batch']['by_bin_or_part_name'] === 'bin'
    ) {
        $query = "SELECT shadow_number,cost FROM PARTS WHERE part_number = '" . $part_number . "'";
        $resultdata = $db->gData($query);

        // gData() returns an array of result rows. Check if it has data.
        if (is_array($resultdata) && count($resultdata) > 0) {
            $is_valid_part = true;

            // Extract shadow_number from the first matching part record
            $shadow_number = $resultdata[1]['shadow_number'];
            $cost = $resultdata[1]['cost'];

            // Fetch last matching record from inv_schedule_parts for the given batch
            $query2 = "SELECT * FROM inv_schedule_parts WHERE inv_batch_id = '" . $_SESSION['batch']['count_num'] . "' ORDER BY id DESC";
            $schedule_data = $db->gData($query2);

            $inv_scheduler_id = 0; // default value if no schedule record found
            if (is_array($schedule_data) && count($schedule_data) > 0) {
                // Get last record (array keys start at 1)
                $last_schedule_record = $schedule_data[count($schedule_data)];
                $inv_scheduler_id = $last_schedule_record['inv_scheduler_id'];
            }
            $check_query = "SELECT id FROM inv_schedule_parts WHERE 
    part_number = '" . $part_number . "' AND 
    shadow_number = '" . $shadow_number . "' AND 
    inv_batch_id = '" . $_SESSION['batch']['count_num'] . "' AND 
    inv_scheduler_id = '" . $inv_scheduler_id . "' AND 
    wb_location = '" . $theBin . "' LIMIT 1";

            $existing_record = $db->gData($check_query);



            // Prepare insert query
            $created_at = date('Y-m-d H:i:s'); // current timestamp in required format
            if (!is_array($existing_record) || count($existing_record) == 0) {

                $get_qty_whseloc = "
    SELECT whs_qty
    FROM WHSELOC
    WHERE whs_shadow = '$shadow_number'
    LIMIT 1
";

                $get_qty_whseloc_val = $db->gData($get_qty_whseloc);

                $get_qty_whseloc_val = isset($get_qty_whseloc_val[1]['whs_qty'])
                    ? $get_qty_whseloc_val[1]['whs_qty']
                    : 0;



                // No existing record found, perform insert
                $insert_query = "INSERT INTO inv_schedule_parts 
                    (part_number, shadow_number, inv_batch_id, inv_scheduler_id, created_at, wb_location, qty,added_source,cost)
                    VALUES 
                    ('" . $part_number . "', 
                     '" . $shadow_number . "', 
                     '" . $_SESSION['batch']['count_num'] . "', 
                     '" . $inv_scheduler_id . "', 
                     '" . $created_at . "', 
                     '" . $theBin . "',
                     '" . 0 . "',
                     1,
                      '" . $cost . "'
                     )";

                $db->Update($insert_query);
            }
        }
    }
    if ($is_valid_part) {
        update_inv_user_batch_scan($_SESSION['batch']["count_num"], trim($theBin), $part_number, $last_part_pl, 1, 0, 0);
    }

    return $is_valid_part;
}

function scanBin($msg, $color = "blue", $override = false)
{
    global $thisprogram;
    global $nh;
    global $ctrlNum;
    global $R1;
    global $scad_id;


    if ($msg != "" and !$override) {
        $color = "red";
    }

    $hiddens = <<<HTML
  <input type="hidden" name="func" id="func" value="scanBin">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="scad_id" value="{$scad_id}">
  <input type="hidden" name="scanBin" value="">
HTML;
    $fieldPrompt = "Scan Bin";
    $fieldPlaceHolder = "Scan Bin to Inventory";
    $fieldId = " id=\"bin\"";
    $msg2 = "Scan Bin to Inventory";
    $fieldTitle = " title=\"{$msg2}\"";
    $extra_js = "";
    $buttons = setStdButtons("Exit");

    $data = [
        "formName" => "form1",
        "formAction" => $thisprogram,
        "hiddens" => $hiddens,
        "color" => "w3-{$color}",
        "onChange" => "do_submit();",
        "fieldType" => "text",
        "fieldValue" => "",
        "fieldPrompt" => $fieldPrompt,
        "fieldPlaceHolder" => $fieldPlaceHolder,
        "fieldName" => "theBin",
        "fieldId" => $fieldId,
        "fieldTitle" => $fieldTitle,
        "msg" => $msg,
        "msg2" => $msg2,
        "buttons" => $buttons,
        "function" => "",
    ];

    $ret = frmtScreen($data, $thisprogram, "generic2invclient");
    return $ret;
} // end scanBin

function procScan($searchStr, $comp)
{
    global $PARTSRV;
    $searchStr = trim($searchStr); // ✅ Remove leading/trailing whitespace


    $req = [
        "action" => "findIt",
        "comp" => $comp,
        "Search" => $searchStr,
    ];
    $ret = restSrv($PARTSRV, $req);

    $result = (json_decode($ret, true));
    // print_r($ $result);


    return $result;
} // end procScan






function enterQty($lastPart, $message, $color = "yellow", $override = false)
{
    global $thisprogram;
    global $lastPart;
    global $lastQty;
    global $theBin;
    global $dispBin;
    global $ctrlNum;
    global $shadow;
    global $p_l;
    global $comp;
    global $nh;
    global $func;

    if (!isset($shadow)) {
        $shadow = 0;
    }

    if (!isset($p_l)) {
        $p_l = "";
    }

    $hiddens = <<<HTML
  <input type="hidden" name="func" id="func" value="enterQty">
  <input type="hidden" name="qtyOverride" id="qtyOverride" value="true">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="theBin" value="{$theBin}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="shadow" value="{$shadow}">
  <input type="hidden" name="p_l" value="{$p_l}">
  <input type="hidden" name="lastPart" value="{$lastPart}">
  <input type="hidden" name="lastQty" value="{$lastQty}">
  <input type="hidden" name="dispBin" value="{$dispBin}">
  <input type="hidden" name="comp" value="{$comp}">
HTML;

    $msg = "Part # {$lastPart} ___ Bin: {$theBin}";
    $fieldPrompt = "Enter Total Qty in this Bin";
    $fieldPlaceHolder = "Enter Inventory Qty";
    $fieldId = ' id="entQty"';
    $msg2 = "Enter Inventory Qty " . htmlspecialchars($message, ENT_QUOTES);
    $fieldTitle = " title=\"{$msg2}\"";
    $extra_js = "";
    $buttons = setStdButtons("Back");

    $db1 = new WMS_DB;
    $current_count_result = $db1->gData("
        SELECT i.qty AS current_count 
        FROM `INV_SCAN` i 
        WHERE count_num='{$_SESSION['batch']['count_num']}' 
          AND shadow='$shadow' 
          AND (whse_loc=TRIM('{$_SESSION['current_bin']}') OR 1=1)
    ");


    $current_count = 0;
    if (!empty($current_count_result)) {
        end($current_count_result); // Move pointer to last element
        $lastKey = key($current_count_result); // Get last key

        if (isset($current_count_result[$lastKey]['current_count'])) {
            $current_count = (int) $current_count_result[$lastKey]['current_count'];
        }
    }

    $change_qty_radios = <<<HTML
    <td colspan="5">
        <div class="content" style="display: flex; gap: 10px; align-items: center;">
            <label>
                <input type="radio" style="height: 35px; width: 35px; vertical-align: middle;" value="false" name="IsAddQty" checked />
                Replace Count
            </label>
            <label>
                <input type="radio" style="height: 35px; width: 35px; vertical-align: middle;" value="true" name="IsAddQty" />
                Add To Count
            </label>
        </div>
    </td>
HTML;

    $data = [
        "formName" => "form1",
        "formAction" => $thisprogram,
        "hiddens" => $hiddens,
        "color" => "w3-" . htmlspecialchars($color, ENT_QUOTES),
        "onChange" => "",
        "fieldType" => "number",
        "fieldValue" => htmlspecialchars($lastQty, ENT_QUOTES),
        "fieldPrompt" => $fieldPrompt,
        "fieldPlaceHolder" => $fieldPlaceHolder,
        "fieldName" => "entQty",
        "fieldId" => $fieldId,
        "fieldTitle" => $fieldTitle,
        "msg" => $msg,
        "msg2" => $msg2,
        "buttons" => $buttons,
        "function" => "",
        "change_qty_radios" => $change_qty_radios,
        "currentQtyOfPart" => "Current Count : $current_count",
    ];

    return frmtScreen($data, $thisprogram, "generic2invclient");
}







function getCtrl($comp)
{
    global $PARTSRV;
    $req = [
        "action" => "getControlNum",
        "ctrlComp" => $comp,
        "ctrlKey" => "PHYSINV",
    ];
    $ret = restSrv($PARTSRV, $req);
    $ctrl = json_decode($ret, true);
    unset($ret);
    $ret = 0;
    if (isset($ctrl["controlNum"])) {
        $ret = $ctrl["controlNum"];
    }

    return $ret;
} // end getCtrl

function getLine($db, $ctrlNum, $shadow, $bin)
{
    $ret = ["count_line" => 0, "exists" => 0];

    $SQL = <<<SQL
select count_line from INV_SCAN
where count_num = {$ctrlNum}
and shadow = {$shadow}
and whse_loc = "{$bin}"

SQL;
    $rc = getOneField($db, $SQL, "count_line");
    if ($rc == "") { // shadow not found
        $SQL = <<<SQL
  select (IFNULL(max(count_line),0) + 1) as count_line
  from INV_SCAN
  where count_num = {$ctrlNum}

SQL;
        $rc = getOneField($db, $SQL, "count_line");
    } // shadow not found
    else {
        $ret["exists"] = 1;
    }

    if ($rc != "") {
        $ret["count_line"] = $rc;
    }

    return $ret;
} // end getLine

function getOneField($db, $SQL, $fname)
{
    $ret = "";
    $rc = $db->query($SQL);
    $numrows = $db->num_rows();
    $i = 1;
    while ($i <= $numrows) {
        $db->next_record();
        if ($numrows) {
            $ret = $db->f($fname);
        }
        $i++;
    } // while i < numrows
    return $ret;
} // end getOneField


function changeCountInInvScad($db, $count_num)
{
    try {
        $result = $db->execStored('sp_updateStatusAndIncCount', [
            ['name' => 'countnum', 'value' => $count_num, 'type' => 'INT', 'IO' => true]
        ]);

        return true;
    } catch (PDOException $e) {
        error_log("Error in changeCountInInvScad: " . $e->getMessage());
        return false;
    }
}

function reviewStatusSend($db, $count_num)
{
    try {
        global $db;
        // --- Get total distinct parts from INV_SCAN ---
        $inv_scan_query = "
            SELECT DISTINCT shadow, whse_loc, count_num
            FROM INV_SCAN
            WHERE count_num = '$count_num';
        ";
        $inv_scan_result = $db->gData($inv_scan_query);
        $inv_scan_count = count($inv_scan_result);

        // --- Get total distinct parts from inv_schedule_parts ---
        $inv_schedule_parts_query = "
            SELECT DISTINCT shadow_number, wb_location, inv_batch_id
            FROM inv_schedule_parts
            WHERE inv_batch_id = '$count_num';
        ";
        $inv_schedule_parts_result = $db->gData($inv_schedule_parts_query);
        $inv_schedule_parts_count = count($inv_schedule_parts_result);

        // --- Get batch status from INV_BATCH ---
        $in_batch_status_query = "
            SELECT count_status FROM INV_BATCH WHERE count_num = '$count_num';
        ";
        $inv_batch_result = $db->gData($in_batch_status_query);
        $batch_status = isset($inv_batch_result[1]['count_status'])
            ? (int)$inv_batch_result[1]['count_status']
            : null;

        // --- Check for recounts ---
        $recount_query = "
            SELECT COUNT(*) AS recount_count
            FROM INV_SCAN
            WHERE recount_flag = 1
              AND count_num = '$count_num';
        ";
        $recount_result = $db->gData($recount_query);
        $recount_count = isset($recount_result[1]['recount_count'])
            ? (int)$recount_result[1]['recount_count']
            : 0;

        // --- Condition: Only update if status != 8 and no recounts ---
        if ($batch_status != 8 && $recount_count == 0) {
            // Update only if record counts match
            if ($inv_scan_count > 0 && $inv_scan_count === $inv_schedule_parts_count) {
                $result = $db->execStored('sp_updateCountStatusForInvClient', [
                    ['p_count_num' => $count_num, 'value' => $count_num, 'type' => 'INT', 'IO' => false],
                    ['p_status'    => 3,          'value' => 3,          'type' => 'INT', 'IO' => false],
                ]);
                return true;
            }
        }

        // --- Default fallback ---
        return false;
    } catch (PDOException $e) {
        error_log("Error in reviewStatusSend (count_num=$count_num): " . $e->getMessage());
        return false;
    }
}





function updInv($db, $rec)
{
    global $qtyOverride;
    global $func;
    global $theBin;
    global $result;
    $part_number = $result['Part']['part_number'];
    $last_part_pl = $result['Part']['p_l'];

    // this may cause problems because it will override the existing qty
    if ($qtyOverride) {
        $IsAddQty = $_GET['IsAddQty'];
        if (!isset($IsAddQty)) {
            $func = "enterQty";
            return;
        }

        if (!isset($rec["qty"]) || empty($rec["qty"])) {
            $func = "enterQty";
            return;
        }

        if (filter_var($IsAddQty, FILTER_VALIDATE_BOOLEAN)) {
            $setQty = ",   qty = qty + {$rec["qty"]}";
        } else {
            $setQty = ",   qty = {$rec["qty"]}";
        }
    } else {
        $setQty = ",   qty = qty + 1";
    }


    if ($rec["exists"] > 0) { //update
        $SQL = <<<SQL
    update INV_SCAN
    set qty_avail = {$rec["qty_avail"]},
    qty_alloc = {$rec["qty_alloc"]},
    bin_avail = {$rec["bin_avail"]},
    bin_alloc = {$rec["bin_alloc"]},
    old_qty = {$rec["bin_avail"]}
    {$setQty}
    where count_num = {$rec["count_num"]}
    and count_line = {$rec["count_line"]}
SQL;

        $count_num = $rec["count_num"];
        $shadow    = $rec["shadow"];
        $bin       = $rec["whse_loc"];
        $qty       = $rec["qty"];

        // Start Code of new_recount_qty Step 1: Check recount_flag
        $SQL_CHECK = <<<SQL
SELECT recount_flag 
FROM INV_SCAN 
WHERE count_num = {$count_num}
  AND shadow = {$shadow}
  AND whse_loc = "{$bin}"
SQL;

        $recount_flag = getOneField($db, $SQL_CHECK, 'recount_flag');

        // Step 2: Update based on recount_flag and qtyOverride
        if ($recount_flag == 1) {
            if ($qtyOverride) {
                // --- Replace mode ---
                $SQL_UPDATE_RECOUNT = <<<SQL
        UPDATE INV_SCAN 
        SET new_recount_qty = {$qty}
        WHERE count_num = {$count_num}
          AND shadow = {$shadow}
          AND whse_loc = "{$bin}"
SQL;
            } else {
                // --- Add mode ---
                $SQL_UPDATE_RECOUNT = <<<SQL
        UPDATE INV_SCAN 
        SET new_recount_qty = COALESCE(new_recount_qty, 0) + {$qty}
        WHERE count_num = {$count_num}
          AND shadow = {$shadow}
          AND whse_loc = "{$bin}"
SQL;
            }

            $db->Update($SQL_UPDATE_RECOUNT);
        }
        //End the Code of new_recount_qty
    }      //update
    else {
        // $inv_scad_id = $rec['scad_id']; based on date we are getting 
        $rdata = $rec["count_num"];
        $SQL = <<<SQL
        SELECT id FROM INV_SCAD WHERE count_num = "{$rdata}" AND DATE(create_date) = DATE(NOW())
SQL;

        $inv_scad_id = (int) getOneField($db,  $SQL, 'id');
        $date_counted = date('Y-m-d H:i:s');

        // Insert task record using reusable function
        processUserTask($db, "insert", [
            "company"   => $_SESSION["wms"]['company_num'],
            "user_id"   => $_SESSION["wms"]["UserID"],
            "task_type" => "INV",
            "id_num"    => $rec["count_num"],
            "tote_id"   => 0
        ]);


        //Hello 
        $SQL = <<<SQL
INSERT INTO INV_SCAN
(count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, bin_avail, bin_alloc, qty_avail, qty_alloc, line_status, inv_scad_id,date_counted,old_qty)
VALUES (
"{$rec['count_num']}",
"{$rec['count_line']}",
"{$rec['userId']}",
"{$rec['whse_loc']}",
"{$rec['bin_type']}",
"{$rec['shadow']}",
"{$rec['qty']}",
"{$rec['uom']}",
"{$rec['bin_avail']}",
"{$rec['bin_alloc']}",
"{$rec['qty_avail']}",
"{$rec['qty_alloc']}",
{$rec['line_status']},  -- Ensure this is valid
$inv_scad_id,  -- No extra comma before this
"$date_counted",
"{$rec['bin_avail']}"
)

SQL;
    }
    //echo "<pre>{$SQL}</pre>";
    $ret = $db->Update($SQL);



    changeCountInInvScad($db, $rec["count_num"]);
    update_inv_user_batch_scan($rec["count_num"], $theBin, $part_number, $last_part_pl, 1, 1, $rec["qty"]);
    reviewStatusSend($db, $rec["count_num"]);
    return $ret;
}

function addBatch($db, $countNum, $comp, $user, $stat, $type)
{
    $reason = "Random Count by Part";
    if ($type == 3) {
        $reason = "Random Count by Bin";
    }

    $SQL = <<<SQL
 insert into INV_BATCH
 (company, create_by, reason, create_date, due_date, count_status, count_type)
 values (
{$comp},
{$user},
"{$reason}",
NOW(),
NOW() + INTERVAL 1 DAY,
{$stat},
{$type}
)

SQL;

    $ret = $db->Update($SQL);
    return $ret;
} // end addBatch
function recordError($db, $ctrlNum, $typ, $theBin, $the, $partNumber, $pl, $pn, $qty)
{
    $SQL = <<<SQL
insert into INV_ERROR
(count_num, ex_type, bin, upc, p_l, part_number, qty,last_bin,this_bin)
values ( {$ctrlNum},{$typ},"{$theBin}","{$partNumber}","{$pl}","{$pn}",{$qty},"{$theBin}","{$theBin}")

SQL;
    $ret = $db->Update($SQL);
    return $ret;
} // end recordError




function update_inv_user_batch_scan($count_num, $last_bin, $last_part, $last_part_pl, $user_status, $scan_count, $qty_count)
{
    global $db;
    $user = $_SESSION["wms"]["UserID"];

    try {
        $result = $db->execStored('sp_manageInvUsers', [
            ['name' => 'p_count_num', 'value' => $count_num, 'type' => 'INT', 'IO' => true],
            ['name' => 'p_userId', 'value' => $user, 'type' => 'STR', 'IO' => true],
            ['name' => 'p_last_bin', 'value' => trim($last_bin), 'type' => 'STR', 'IO' => true],
            ['name' => 'p_last_part', 'value' => trim($last_part), 'type' => 'STR', 'IO' => true],
            ['name' => 'p_last_part_pl', 'value' => trim($last_part_pl), 'type' => 'STR', 'IO' => true],
            ['name' => 'p_scan_count', 'value' => $scan_count, 'type' => 'INT', 'IO' => true],
            ['name' => 'p_qty_count', 'value' => $qty_count, 'type' => 'INT', 'IO' => true],
            ['name' => 'p_user_status', 'value' => $user_status, 'type' => 'INT', 'IO' => true],
        ]);

        // ✅ Do not check for array/empty — just verify no error occurred
        if ($result === false) {
            error_log("Stored procedure sp_manageInvUsers execution failed (returned false)");
            return false;
        }

        return true;
    } catch (Exception $e) {
        error_log("Database error in update_inv_user_batch_scan: " . $e->getMessage());
        return false;
    }
}



function get_user_last_scan_details($count_num)
{
    global $db;
    $user = $_SESSION["wms"]["UserID"];

    $query = "SELECT 
    u.count_num,
    u.first_access, 
    u.last_access,
    case when u.last_bin='None' then '' else u.last_bin end as last_bin,
    case when u.last_part='None' then '' else u.last_part end as last_part,
    case when u.last_part_pl='None' then '' else u.last_part_pl end as last_part_pl,
    u.qty_count,
    u.scan_count,
    u.userId,
    u.user_status
    FROM `INV_USERS` u WHERE count_num = '$count_num' AND userId = '$user';";
    $data = $db->gData($query);

    return $data;
}

function frmtChoosePart($part, $thisprogram)
{
    global $_REQUEST;
    $hiddens = "";
    foreach (array_keys($_REQUEST) as $w) {
        if ($w != "func" and $w != "B1" and $w != "partNumber") {
            $val = $_REQUEST[$w];
            if ($w == "shadow") {
                $val = "";
            }

            $hiddens .= <<<HTML
      <input type="hidden" name="{$w}" id="{$w}" value="{$val}">

HTML;
        }
    }

    $cnt = $part["numRows"];
    $upc = "";
    $detail = "";
    $htm = <<<HTML
 <div class="w3-clear"></div>
  <div class="w3-half">
   <div class="panel panel-default">
    <div class="panel-heading">
     <div class="row">
      <div class="col-md-6">
       <h3 class="panel-title">Found {$cnt} Parts matching "{$upc}"</h3>
      </div>
     </div>
    </div>
    <div class="panel-body">
     <div class="table-responsive">
      <form name="form2" action="{$thisprogram}" method="get">
      <input type="hidden" name="func" value="choosePart">
    {$hiddens}
      <input type="hidden" name="partNumber" value="">
      <table class="table table-bordered table-striped">
       <tr>
        <td width="1%" class="FieldCaptionTD">&nbsp;</td>
        <td width="3%" class="FieldCaptionTD">P/L</td>
        <td width="10%" class="FieldCaptionTD">Part Number</td>
        <td width="25%" class="FieldCaptionTD">Part Desc</td>
        <td align="right" width="10%" class="FieldCaptionTD">Avail</td>
       </tr>
    _DETAIL_
      </table>
      </form>
     </div>
    </div>
   </div>
  </div>
 </div>
<br />
<script>
function do_sel(shadow)
{
 document.form2.partNumber.value='.' + shadow;
 document.form2.submit();
}
function clearSearch()
{
 document.form1.partNumber.value="";
 windowClose();
 document.form1.submit();
}
</script>
HTML;
    if (count($part["choose"]) > 0) {
        foreach ($part["choose"] as $rec => $l) {
            $cls = "";
            $t = "Click here to select Part Number: {$l["p_l"]} {$l["part_number"]}";
            if ($l["qty_avail"] > 0) {
                $cls = " class=\"bg-success\"";
            }

            $detail .= <<<HTML
       <tr onclick="do_sel({$l['shadow_number']});">
        <td title="{$t}"><input type="checkbox" name="UPCs[]" value="{$l['shadow_number']}"></td>
        <td>{$l["p_l"]}</td>
        <td>{$l["part_number"]}</td>
        <td>{$l["part_desc"]}</td>
        <td align="right"{$cls}>{$l["qty_avail"]}</td>
       </tr>

HTML;
        } // end foreach part
    } // end choose count > 0
    $htm = str_replace("_DETAIL_", $detail, $htm);
    return $htm;
} // end frmtChoosePart









function frmtChoosePartFromBin($part, $thisprogram)
{
    global $_REQUEST;
    global $partNumber;
    global $func;

    $hiddens = "";
    foreach (array_keys($_REQUEST) as $w) {
        if ($w != "func" && $w != "B1" && $w != "partNumber") {
            $val = setRData($_REQUEST, $w);
            if ($w == "shadow") {
                $val = "";
            }

            $hiddens .= <<<HTML
<input type="hidden" name="{$w}" id="{$w}" value="{$val}">
HTML;
        }
    }

    $cnt = count(setRData($part, "WhseLoc", []));
    $partNumberEscaped = htmlspecialchars($partNumber, ENT_QUOTES);

    $detail = "";
    $htm = <<<HTML
<div class="w3-clear"></div>
<div class="w3-half">
    <div class="panel panel-default">
        <div class="panel-heading">
            <div class="row">
                <div class="col-md-6">
                    <h3 class="panel-title">Found {$cnt} Bins having part# "{$partNumberEscaped}"</h3>
                </div>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <form name="form2" action="{$thisprogram}" method="get">
                    <input type="hidden" name="func" value="selectBin">
                    <input type="hidden" name="partNumber" value="{$partNumberEscaped}">
                    <input type="hidden" name="theBin" value="">
                    <input type="hidden" name="IsbinSelected" value="0">
                    {$hiddens}
                    <table class="table table-bordered table-striped">
                        <tr>
                            <td width="1%" class="FieldCaptionTD">&nbsp;</td>
                            <td width="3%" class="FieldCaptionTD">Bin</td>
                            <td width="10%" class="FieldCaptionTD">Part Number</td>
                        </tr>
                        _DETAIL_
                    </table>
                </form>
            </div>
        </div>
    </div>
</div>
<br />
<script>
function do_sel(whs_location)
{
    document.form2.theBin.value = whs_location;
    document.form2.IsbinSelected.value = 1;
    document.form2.submit();
}
function clearSearch()
{
    document.form1.partNumber.value = "";
    windowClose();
    document.form1.submit();
}
</script>
HTML;

    if (!empty($part["WhseLoc"])) {
        foreach ($part["WhseLoc"] as $rec => $l) {
            $cls = "";
            $t = "Click here to select Part Number: " . htmlspecialchars($l["p_l"] . " " . $l["part_number"], ENT_QUOTES);

            if ($l["qty_avail"] > 0) {
                $cls = ' class="bg-success"';
            }

            $tmpwhs_location = htmlspecialchars($l['whs_location'], ENT_QUOTES);

            $detail .= <<<HTML
<tr onclick="do_sel('{$tmpwhs_location}');">
    <td title="{$t}">
        <input type="checkbox" name="theBin" value="{$tmpwhs_location}">
    </td>
    <td>{$tmpwhs_location}</td>
    <td>{$partNumberEscaped}</td>
</tr>
HTML;
        }
    }

    $htm = str_replace("_DETAIL_", $detail, $htm);
    return $htm;
} // end frmtChoosePartFromBin



function getAllParts()
{
    global $ctrlNum;
    global $db;

    $query = "SELECT * FROM INV_SCAN s JOIN PARTS p ON   s.shadow=p.shadow_number where count_num='{$ctrlNum}'  and recount_flag = 1 order by p_l";
    $recount_part_result = $db->gData($query);
    return count($recount_part_result);
}

function isRecountFirstTime()
{
    global $ctrlNum;
    global $db;

    // Query to get the sum of is_recount_first_time for the given count_num
    $query = "SELECT SUM(is_recount_first_time) AS total FROM INV_BATCH WHERE count_num = '{$ctrlNum}'";
    $result = $db->gData($query);

    // Assuming $result is an array of associative arrays from the DB
    $sum = isset($result[1]['total']) ? (int)$result[1]['total'] : 0;

    // Return true if sum > 0, false otherwise
    return $sum > 0;
}
function isRecountFirstTimeUpdate()
{
    global $ctrlNum;
    global $db;

    // Query to get the sum of is_recount_first_time for the given count_num
    $query = "SELECT SUM(is_recount_first_time) AS total FROM INV_BATCH WHERE count_num = '{$ctrlNum}'";
    $result = $db->gData($query);

    $sum = isset($result[1]['total']) ? (int)$result[1]['total'] : 0;

    if ($sum > 0) {
        // Update is_recount_first_time to 0 for the given count_num
        $updateQuery = "UPDATE INV_BATCH SET is_recount_first_time = 0 WHERE count_num = '{$ctrlNum}'";
        $db->update($updateQuery);
        return true; // Indicate update was performed
    }
    return false; // No update needed
}
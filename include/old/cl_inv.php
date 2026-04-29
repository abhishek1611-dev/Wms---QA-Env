<?php

//cl_inv.php -- Update Qty, book history, update bin records
/*
 * cl_inv.php
 * 02/28/22 Dave Erlenbach initial
 * 03/02/22 dse add option opt_qoh - if on, set primary bin if not qoh
// 06/22/22 dse change paud_bin to paud_floc and add paud_tloc
 *
*/

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

$wmsInclude="{$wmsDir}/include"; // main incude for this system
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/wr_log.php");

$rev_pos = strpos (strrev(__FILE__), strrev("/"));
$incDir=substr(__FILE__,0, strlen(__FILE__) - $rev_pos - strlen("/"));
require_once("{$incDir}/get_option.php");
unset($rev_pos);
unset($incDir);

class invUpdate
{
 public $numRows;
 public $opt_qoh;
 private $db;
 private $logfile;
 private $debug;

 public function __construct()
 {
  $this->db = new WMS_DB;
  $this->logfile="/tmp/cl_invUpd.log";
  $this->debug=false;
  $this->numRows=0;
  $this->opt_qoh=false;
 } // end contruct

 function updQty($tran)
 {
  /* tran is an array of the following;
(
                            IN wms_trans_id   int,
                            IN shadow     int,
                            IN company    smallint,
                            IN psource      char(  10 ),
                            IN user_id     int,
                            IN host_id   char(  20 ),
                            IN ext_ref  char( 20 ),
                            IN trans_type char(  3 ),
                            IN in_qty   int,
                            IN uom char(  3 ),
                            IN floc  varchar(18), 
                            IN tloc  varchar(18), 
                            IN inv_code  char(  1 ),
                            IN mdse_price numeric (10,3),
                            IN core_price numeric (10,3),
                            IN in_qty_core   smallint,
                            IN in_qty_def smallint,
                            IN bin_type char(1) )

  */
   // Update or insert WHSEQTY, WHSELOC and PARTHIST
   // bin types P=Primary Bin,S=Secondary,O=Overstock, M=Moveable, ...

    $old_qoh=0;
    $whsQty=0;
    $today=$this->db->dbDate();

    //check variables
    if (!is_array($tran)) return false ;
    foreach (array_keys($tran) as $w) { $$w=$tran[$w]; }
    if (isset($company) and $company < 1) return false ;
    if (isset($shadow) and $shadow < 1) return false ;
    //finish validation and make sure vaiable is set
    $primary_bin=$floc;
    $SQL=<<<SQL
    select qty_avail + qty_alloc as old_qoh,
    primary_bin
    from WHSEQTY
    where ms_company = {$company}
    and ms_shadow = {$shadow}
SQL;
    $w=$this->gData($SQL);
    if (isset($w["old_qoh"])) $old_qoh=$w["old_qoh"];
    if (isset($w["primary_bin"])) $primary_bin=$w["primary_bin"];
    $pbinSQL="";
    $opt=get_option($this->db,$company,21);
    $bin_type=substr($opt,1,1);
    if ($old_qoh == 0 and $this->opt_qoh) $primary_bin="";
    if (trim($primary_bin) == "" and trim($floc) <> "")
     {
      $primary_bin=$floc;
      $bin_type=substr($opt,0,1);
      $pbinSQL=<<<SQL
, primary_bin = "{$primary_bin}"
SQL;
     }

    $SQLS=array();
    $SQLS[0]=<<<SQL
    insert into WHSELOC ( whs_company, whs_location, whs_shadow, whs_code, whs_qty, whs_uom)
     values ({$company},"{$floc}",{$shadow},"{$bin_type}", {$in_qty}, "{$uom}")
    ON DUPLICATE KEY UPDATE whs_qty = whs_qty + {$in_qty}

SQL;
    $SQLS[1]=<<<SQL

   insert into WHSEQTY ( ms_shadow, ms_company, primary_bin, qty_avail,qty_core,qty_defect)
   values ({$shadow},{$company},"{$floc}",{$in_qty},{$in_qty_core},{$in_qty_def})
    ON DUPLICATE KEY UPDATE qty_avail = qty_avail + {$in_qty},
                            qty_core = qty_core + {$in_qty_core},
                            qty_defect = qty_defect + {$in_qty_def}{$pbinSQL}

SQL;
    $fbin=$floc;
    $tbin=$tloc;
    if ($tbin == "Received")
    {
     $tbin=$floc;
     $fbin=$tloc;
    }

    $SQLS[2]=<<<SQL
   INSERT INTO PARTHIST
         ( paud_id,                     -- order#       receiver#
           paud_shadow,
           paud_company,
           paud_date,
           paud_source,                 -- cust#        vendor          oper
           paud_user,
           paud_ref,                    -- invoice#     po#
           paud_ext_ref,                -- cust po#     vendor invc#
           paud_type,
           paud_qty,
           paud_uom,
           paud_floc,
           paud_tloc,
           paud_prev_qty,
           paud_inv_code,
           paud_price,
           paud_core_price,
           paud_qty_core,
           paud_qty_def )
        VALUES
         ( "{$wms_trans_id}",
           {$shadow},
           {$company},
           "{$today}",
           "{$psource}",
           {$user_id},
           "{$host_id}",
           "{$ext_ref}",
           "{$trans_type}",
           {$in_qty},
           "{$uom}",
           "{$fbin}",
           "{$tbin}",
           {$old_qoh},
           "{$inv_code}",
           {$mdse_price},
           {$core_price},
           {$in_qty_core},
           {$in_qty_def} );

SQL;

   $rc=array();
   //Start Transaction
   $rc["start"]=$this->db->startTrans();
   //run each SQL in Transaction
//echo "<pre>";
   foreach($SQLS as $k=>$SQL)
   {
//print "{$SQL}\n";
    $rc[$k]=$this->db->updTrans($SQL);
   } // end foreach SQLS
   // commit or Rollback Transaction
   $rc["end"]=$this->db->endTrans($rc[$k]);
//echo "<pre>RC=";
//print_r($rc);
//exit;
  return $rc["end"];
 } // end updQty

 private function gData($SQL)
 {
  $tmp=array();
  $ret=array();
  $this->numRows=0;
  $rc=$this->db->query($SQL);
  $numrows=$this->db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $this->db->next_record();
     if ($numrows and $this->db->Record)
     {
      foreach ($this->db->Record as $key=>$data)
       {
        if (!is_numeric($key)) { $tmp[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
  if ($numrows == 1) $ret=$tmp[1]; else $ret=$tmp;
  $this->numRows=$numrows;
  return $ret ;
 } // end gData
} // end class invUpd
?>

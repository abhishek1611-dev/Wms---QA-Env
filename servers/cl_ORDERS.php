<?php
// cl_orders.php -- Retreive Order Info
//
// 03/08/23 dse add loadWhseOrder to load items in whse sequence 
// 03/08/23 dse add get Bill and ship to info
// 08/16/24 dse add Delete
// 12/20/24 dse add pick Path on ITEMPULL
// 05/28/25 dse add change WHSEBINS to left join

require_once("../include/quoteit.php");
require_once("../include/db_main.php");
require_once("../include/wr_log.php");

class ORDERS
{
 public $ordNumber;
 public $Order;
 public $Items;
 public $ItemPull;
 public $OrdTotes;
 public $BillTo;
 public $ShipTo;
 public $whseSeq;
 public $Messg;
 private $logfile;
 private $debug;
 private $Defs;
 private $db;
 private $ORDERS;
 private $ITEMS;
 private $ITEMPULL;

 public function __construct()
 {
  $this->db = new WMS_DB;
  $t="ORDERS";
  $this->Defs=array();
  $this->Defs[$t]=$this->setDef($this->db,$t);
  $t="ITEMS";
  $this->Defs[$t]=$this->setDef($this->db,$t);
  $t="ITEMPULL";
  $this->Defs[$t]=$this->setDef($this->db,$t);
  $t="ORDTOTE";
  $this->Defs[$t]=$this->setDef($this->db,$t);
  $this->logfile="/tmp/clorders.log";
  $this->debug=false;
  $this->Messg="";
 } // end contruct

 public function load($order)
 {
  $this->ordNumber=$order;
  foreach (array_keys($this->Defs) as $d)
   {
    $this->{$d}=$this->doSelect($d);
   } // end foreach array_keys
  // load cust info if found
  if (count($this->Order) > 0) $this->getShipTo();
 } // end load

 public function loadWhseOrder($order)
 {
  $this->ordNumber=$order;
  foreach (array_keys($this->Defs) as $d)
   {
    $this->{$d}=$this->doSelect($d);
    if ($d == "ITEMS")
    {
     if (count($this->Items))
     {
      $whseSeq=array();
      foreach($this->Items as $key=>$item)
      {
       $loc=$item["whse_loc"];
       $nkey="{$loc}!{$key}";
       $whseSeq[$nkey]=$item;
      } // end foreach items
      ksort($whseSeq);
      $this->whseSeq=$whseSeq;
     } // end count items > 0
    } // end ITEMS
   } // end foreach array_keys
  if (count($this->Order) > 0) $this->getShipTo();
 } // end load
 
 private function doSelect($table)
 {
  if (isset($this->Defs[$table]))
  {
   $where="";
   $orderby="";
   $SQL="";
   $m=true;
   switch ($table)
   {
    case "ORDERS":
     $where="where order_num = {$this->ordNumber} ";
     $m=false;
     break;
    case "ITEMS":
     $where="where ord_num = {$this->ordNumber} ";
     $m=true;
     $orderby="order by ord_num,line_num";
     break;
    case "ITEMPULL":
     $where="where ord_num = {$this->ordNumber} ";
     $m=true;
     $orderby="order by ord_num, whse_loc, line_num";
     break;
    case "ORDTOTE":
     $where="where order_num = {$this->ordNumber} ";
     $m=true;
     $orderby="order by order_num, tote_id";
     break;
   } // end switch table
 $tableJoin="";
 $wherext="";
if ($table == "ITEMPULL")
{
  $tableJoin="left join WHSEBINS on wb_location = whse_loc";
  $orderby="order by ord_num, wb_picPath, whse_loc, line_num";
}
   if ($where <> "")
   {
    $SQL=<<<SQL
 select {$this->Defs[$table]["Select"]}
 from {$table}
 {$tableJoin}
 {$where}
 {$orderby}

SQL;
   } // $where is set
  if ($SQL <> "")
  {
wr_log("/tmp/clORDERS.log",$SQL);
   $ret=$this->gData($SQL,$m);
   if ($table == "ORDERS") $this->Order=$ret;
   if ($table == "ITEMS") $this->Items=$ret;
   if ($table == "ITEMPULL") $this->ItemPull=$ret;
   if ($table == "ORDTOTE") 
   {
    $this->OrdTotes=$ret;
    if (count($ret) > 0)
    {
     foreach($ret as $key=>$d)
     {
      $tote=$d["tote_id"];
      $SQL=<<<SQL
select * from TOTEDTL where tote_id = {$tote}

SQL;
   $tmp=$this->gData($SQL,$m);
    $this->OrdTotes[$key]["toteDtl"]=$tmp;
  
     }
    }
   }
  } // SQL<> ""
  } // table defs set
 } // end doSelect

 public function getShipTo()
 {
  $et="C";
  if ($this->Order["order_type"] == "D") $et="V";
  $SQL=<<<SQL
 select 
host_id,
name,
addr1,
addr2,
city,
state,
zip,
ctry,
phone,
email
 from ENTITY 
 where  entity_type = "{$et}"
 and host_id = "{$this->Order["customer_id"]}"

SQL;
   $tmp=$this->gData($SQL,false);
   $this->BillTo=$tmp;
   if ($this->Order["drop_ship_flag"] > 0)
   { // it's a dropship
     $SQL=<<<SQL
  select 
name,
addr1,
addr2,
city,
state,
zip,
ctry,
phone,
email
from DROPSHIP
where order_num = {$this->ordNumber}

SQL;
    $tmp1=$this->gData($SQL,false);
    if (count($tmp1) > 0) $this->ShipTo=$tmp1;
     else $this->ShipTo=$tmp;
   } // it's a dropship
   else
   { // it's not a dropship
     $this->ShipTo=$tmp;
   } // it's not a dropship
   unset($tmp);
   unset($tmp1);
 } // end getShipTo

 public function Delete($order)
 {
  $o=$order;
  $tote_id=$this->loadTote($o);
  $i=1;
  $SQL[$i]="update ORDERS set order_stat = 9 where order_num = {$o}";
  $i++;
  $SQL[$i]="update ITEMS set qty_ship = 0 where ord_num = {$o} and qty_ship <> 0";
  $i++;
  $SQL[$i]="update ITEMPULL set qtytopick = 0 where ord_num = {$o} and qtytopick <> 0";
  $i++;
  $SQL[$i]="delete from ITEMPULL where ord_num = {$o}";
  $i++;
  $SQL[$i]="delete from ITEMS where ord_num = {$o}";
  $i++;
  $SQL[$i]="delete from DROPSHIP where order_num = {$o}";
  $i++;
  $SQL[$i]="delete from ORDPACK where order_num = {$o}";
  $i++;
  $SQL[$i]="delete from ORDQUE where order_num = {$o}";
  $i++;
  if ($tote_id > 0)
  {
   /* 
  if tote is not empty or items have been pulled

 updating qty_ship to 0  inventory is put back In original bin

    Move each part in tote from the ItemPull bin to the tote
{"action":"movePart","comp":1,"userId":"1","shadow":"162336","qty":"1","sourceBin":"BIN","destBin":"!TOTE"}

    then change the tote hdr to MOV tote to put in putaway queue
  Right now, it just puts the parts back in the bin
 */ 
   $SQL[$i]="delete from ORDTOTE where order_num = {$o}";
  $i++;
   $SQL[$i]="delete from TOTEDTL where tote_id = {$tote_id}";
  $i++;
   $SQL[$i]=<<<SQL
update TOTEHDR
set tote_status = 0,
    tote_type = " ",
    tote_location = " ",
    tote_ref = 0,
    tote_lastused = NOW()
where tote_id = {$tote_id}
and 0 = (select count(*) from TOTEDTL where tote_id = {$tote_id})

SQL;
  $i++;

  } // tote > 0
  $SQL[$i]="delete from ORDERS where order_num = {$o}";
  $i++;

  $ret="";
  foreach ($SQL as $key=> $S)
  {
   $rc=$this->db->Update($S);
   $ret.="{$rc}";
  }
 return $ret;
 } // end Delete

 private function setDef($db,$table)
 {
  $ret=array();
  // set table def and select and update fields
  $ret["Defs"]=$this->setFldDef($db,$table);
  $ret["Select"]=$this->setFlds($db,$ret["Defs"]);
  return $ret;
 } // end setDef

 private function setFldDef($db,$table)
 {
 //Get Update table definition
 $u=$db->MetaData($table);
 $ret=array();
 foreach ($u as $key=>$v)
  {
   $qote=0;
   if(preg_match('(CHAR|DATE|TIME)', strtoupper($v["Type"])) === 1) { $qote=1;}
   $ret[$v["Field"]]=$qote;
  } // end foreach u
  return $ret;
 } // end getFldDef

 private function setFlds($db,$Flds)
 {
  //set update fields and types to find which fields need quotes
  $ret="";
  $comma="";
  foreach ($Flds as $f=>$val)
  {
     if (strlen($ret) > 0) $comma=",";
     $ret.="{$comma}{$f}";
  }
  return $ret;
 } // end setFlds

 private function gData($SQL,$multi=true)
{
 $db=$this->db;
 // multi=expected to return multiple records, false=just 1
 $ret=array();
 $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
     $db->next_record();
     if ($numrows and $db->Record)
     {
      foreach ($db->Record as $key=>$data)
      {
       if (!is_numeric($key))
        {
         if ($multi) $ret[$i][$key]=$data;
         else $ret[$key]=$data;
        } // key is not numeric
       }
     }
    $i++;
  } // while i < numrows
 return $ret;
} // end gData

function loadTote($o)
{
  $tote=0;
  $SQL=<<<SQL
select tote_id
from ORDTOTE
where order_num = {$o}

SQL;
  $rc=$this->db->query($SQL);
  $numrows=$this->db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $this->db->next_record();
     if ($numrows) { $tote=$this->db->f("tote_id"); }
     $i++;
   } // while i < numrows
  return $tote;
} // end loadCnt
} // end class Orders

?>

<?php
// userActivity.php inserrt/update USER_ACTIVITY record
/*

Class considerations;

add var db, company, user, task
add init function where you pass it $db, $company,$user and $task type
Then $data does not need those fields passed in anymore
3/27/26 JRS Added closeOpenTaskMethod
4/3/26 JRS Added id_num to accept arrays for multiple orders
4/9/2026 JRS Added checkOnDock method to close ODK tasks when starting RCV task for same order
*/

class UserAnalytics
{
private $db;
private $company;
private $user_id;
private $task_type;
public  $id_nums = [];
public  $tote_id;  
  
public function __construct($db, $company, $user_id, $task_type='', $id_nums= [0], $tote_id=0) {
$this->db = $db;
$this->company   = $company;
$this->user_id   = $user_id;
$this->task_type = $task_type;
$this->tote_id = $tote_id;
$this->id_nums = array_filter((array)$id_nums) ?: [0];
}

public function recordUserActivity($data) 
{
 // 1. Setup Variables
 $currentDate = isset($data['activity_date']) ? $data['activity_date'] : date('Y-m-d');
 $currentHour = isset($data['activity_hour']) ? (int)$data['activity_hour'] : (int)date('H');

 if (!isset($data['parts_scanned']))        $data['parts_scanned']=0;
 if (!isset($data['parts_not_scanned']))    $data['parts_not_scanned']=0;
 if (!isset($data['part_qty_scanned']))     $data['part_qty_scanned']=0;
 if (!isset($data['part_qty_not_scanned'])) $data['part_qty_not_scanned']=0;
 if (!isset($data['bins_scanned']))         $data['bins_scanned']=0;
 if (!isset($data['bins_not_scanned']))     $data['bins_not_scanned']=0;
 if (!isset($data['errors']))               $data['errors']=0;
 if (!isset($data['errors_resolved']))      $data['errors_resolved']=0;
 if (!isset($data['upcs_added']))           $data['upcs_added']=0;
 // print_r($data);
  // 2. CHECK: Does the record exist?
  $SQL = <<<SQL
SELECT id FROM USER_ACTIVITY 
WHERE company = {$this->company}
AND user_id = {$this->user_id}
AND activity_date = "{$currentDate}"
AND activity_hour = {$currentHour}
AND activity_type = "{$this->task_type}"
LIMIT 1
SQL;

 
 $this->db->query($SQL);
 $id = ($this->db->next_record()) ? $this->db->f("id") : 0;
 
 if ($id > 0) {
 // --- UPDATE EXISTING ---
 $SQL = <<<SQL
UPDATE USER_ACTIVITY 
SET 
parts_scanned        = parts_scanned        + {$data['parts_scanned']},
parts_not_scanned    = parts_not_scanned    + {$data['parts_not_scanned']},
part_qty_scanned     = part_qty_scanned     + {$data['part_qty_scanned']},
part_qty_not_scanned = part_qty_not_scanned + {$data['part_qty_not_scanned']},
bins_scanned         = bins_scanned         + {$data['bins_scanned']},
bins_not_scanned     = bins_not_scanned     + {$data['bins_not_scanned']},
errors               = errors               + {$data['errors']},
errors_resolved      = errors_resolved      + {$data['errors_resolved']},
upcs_added           = upcs_added           + {$data['upcs_added']}
WHERE id = {$id}

SQL;

// echo "{$SQL}\n";
     return $this->db->Update($SQL);
 
 } // end rowCount > 0
 else {
 // --- INSERT NEW ---
 $SQL = <<<SQL
INSERT INTO USER_ACTIVITY (
company, user_id, activity_type, activity_date, activity_hour, 
parts_scanned, parts_not_scanned, part_qty_scanned, 
part_qty_not_scanned, bins_scanned, bins_not_scanned, 
errors, errors_resolved, upcs_added
) 
VALUES (
{$this->company}, 
{$this->user_id}, 
"{$this->task_type}", 
"{$currentDate}", 
{$currentHour}, 
{$data['parts_scanned']}, 
{$data['parts_not_scanned']}, 
{$data['part_qty_scanned']}, 
{$data['part_qty_not_scanned']}, 
{$data['bins_scanned']}, 
{$data['bins_not_scanned']}, 
{$data['errors']}, 
{$data['errors_resolved']}, 
{$data['upcs_added']}
)
SQL;
// echo "{$SQL}\n";
  return $this->db->Update($SQL);
 } // end insert new
} // end function recordUserActivity

public function startTask()
 {
  
  

	$started_at = date('Y-m-d H:i:s');
	$existing_task = "";
  
  $toteId=$this->getToteId($this->tote_id, $this->company);
 
  foreach ($this->id_nums as $idnum) 
  {
	$SQL_CHECK = <<<SQL
SELECT task_id
FROM USER_TASKS
WHERE id_num = {$idnum}
AND company = {$this->company}
AND user_id = {$this->user_id}
AND task_type = "{$this->task_type}"
AND tote_id = {$toteId}
AND started_at is not null
AND completed_at is null 
LIMIT 1
SQL;

	$existing_task = $this->getTaskId($SQL_CHECK);

	if (!$existing_task) {
    if ($this->task_type === 'RCV') {
            $this->checkOnDock($idnum);
    }
	$SQL_INSERT = <<<SQL
INSERT INTO USER_TASKS
(company, user_id, task_type, id_num, tote_id, started_at)
VALUES
("{$this->company}", "{$this->user_id}", "{$this->task_type}", "{$idnum}", "{$toteId}", "{$started_at}")
SQL;

	$this->db->Update($SQL_INSERT);

	}  //end !existing task
  } // end foreach idnum
	return true;
 } /* end startTask -------------------------------------------------------*/

  /*-------------------------------------------------------------------------
  endTask 
  -------------------------------------------------------------------------*/
 public function endTask()
   {
    $eWhere="";
    
    $completed_at = date('Y-m-d H:i:s');
    
    if (isset($this->user_id))
     {
      $eWhere="AND user_id = {$this->user_id}";
     }
   
     if (isset($_SESSION) and isset($_SESSION["wms"]["user_task"]))
      {
       $this->task_id=$_SESSION["wms"]["user_task"];
      }
  
  foreach ($this->id_nums as $idnum) 
  { 
     $SQL_UPDATE = <<<SQL
UPDATE USER_TASKS
SET completed_at = "{$completed_at}"
WHERE id_num = "{$idnum}"
AND company = {$this->company}
AND completed_at is null 
{$eWhere}
SQL;

$this->db->Update($SQL_UPDATE);
  }  // end foreach idnum
     // since task is complete, unset task id in SESSION
     if(isset($_SESSION["wms"]["user_task"]))
      {
       unset($_SESSION["wms"]["user_task"]);
      }
 // echo "{$SQL_UPDATE}\n";
    // return $this->db->Update($SQL_UPDATE);
    } /* end endTask --------------------------------------------------------*/

 /*--------------------------------------------------------------------------
  getTaskId
 --------------------------------------------------------------------------*/
 private function getTaskId($SQL)
 {
    $this->db->query($SQL);
    return ($this->db->next_record()) ? $this->db->f("task_id") : 0;
 } /* end getTaskId --------------------------------------------------------*/
 /*--------------------------------------------------------------------------
closekOpenTasks
  --------------------------------------------------------------------------*/
  public function closeOpenTasks()
  {
   
    $SQL_UPDATE = <<<SQL
UPDATE USER_TASKS t
INNER JOIN USERPID p ON t.user_id = p.user_id
SET t.completed_at = p.last_acces
WHERE  
t.user_id = {$this->user_id}
AND t.started_at is not null
AND t.completed_at is null 
SQL;
    
    return $this->db->Update($SQL_UPDATE);

  } /* end closeOpenTask--------------------------------------------------------*/
  public function getToteId($tote_code,$comp=0)
  {
  
   $ret=-1;
   $awhere="";
   $where=<<<SQL
 where tote_code = "{$tote_code}"
SQL;
   if (is_numeric($tote_code)) $where=<<<SQL
 where tote_id = {$tote_code}
SQL;
  
   if ($comp > 0) $awhere = "and tote_company = {$comp}";
   $SQL=<<<SQL
 select tote_id from TOTEHDR
 {$where}
 {$awhere}
 
SQL;
   $this->db->query($SQL);
        return ($this->db->next_record()) ? $this->db->f("tote_id") : 0;
  } // end getToteId

  /*--------------------------------------------------------------------------
checkOnDock - For RCV tasks, check if there's an open ODK for the same order/id and close it if found
  --------------------------------------------------------------------------*/
private function checkOnDock($idnum)
{
   $completed_at = date('Y-m-d H:i:s');

    // Single SQL to find and update the ODK task for this specific ID
    $SQL_UPDATE_ODK = <<<SQL
UPDATE USER_TASKS
SET completed_at = "{$completed_at}"
WHERE id_num = {$idnum}
AND company = {$this->company}
AND task_type = 'ODK'
AND started_at is not null
AND completed_at IS NULL
SQL;

    return $this->db->Update($SQL_UPDATE_ODK);
}//End checkOnDock
} /* End of UserAnalytics class -------------------------------------------*/

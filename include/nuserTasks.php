<?php

/*
|--------------------------------------------------------------------------
| USER_TASKS Handler (Insert / Update)
|--------------------------------------------------------------------------
| $action = insert | update
3/6/26 dse added more fields to update and set/get/unset session user_task
*/

function processUserTask($db, $action, $data)
{

    if ($action == "insert") {

        $company   = $data["company"];
        $user_id   = $data["user_id"];
        $task_type = $data["task_type"];
        $id_num    = $data["id_num"];
        $tote_id   = isset($data["tote_id"]) ? $data["tote_id"] : 0;

        $started_at = date('Y-m-d H:i:s');

        $existing_task = "";

        $SQL_CHECK = <<<SQL
SELECT task_id
FROM USER_TASKS
WHERE id_num = "{$id_num}"
AND company = {$company}
AND user_id = {$user_id}
and task_type = {$task_type}
and tote_id = {$tote_id}
LIMIT 1
SQL;

$existing_task = getTaskId($db,$SQL_CHECK);

        if (!$existing_task) {

            $SQL_INSERT = <<<SQL
INSERT INTO USER_TASKS
(company, user_id, task_type, id_num, tote_id, started_at)
VALUES
("{$company}", "{$user_id}", "{$task_type}", "{$id_num}", "{$tote_id}", "{$started_at}")
SQL;

            $rc=$db->Update($SQL_INSERT);
            $SQL_CHECK = <<<SQL
SELECT task_id
FROM USER_TASKS
WHERE id_num = "{$id_num}"
AND company = {$company}
AND user_id = {$user_id}
and task_type = {$task_type}
and tote_id = {$tote_id}
and started_at = {$started_at}
LIMIT 1
SQL;
            $task_id = getTaskId($db,$SQL_CHECK);
            if (isset($_SESSION))
             {
               $_SESSION["wms"]["user_task"]=$task_id;
             }
            return $task_id;

        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE completed_at
    |--------------------------------------------------------------------------
    */
    if ($action == "update") {

        $eWhere="";
        $id_num = $data["id_num"];
        if (isset($data["user_id"]))
        {
         $user_id   = $data["user_id"];
         $eWhere="AND user_id = {$user_id}";
        }
        $completed_at = date('Y-m-d H:i:s');

        if (isset($_SESSION) and isset($_SESSION["wms"]["user_task"]))
         {
          $task_id=$_SESSION["wms"]["user_task"];
          if ($task_id > 0) $ewhere.="\n and task_id = {$task_id}";
         }

        $SQL_UPDATE = <<<SQL
UPDATE USER_TASKS
SET completed_at = "{$completed_at}"
WHERE id_num = "{$id_num}"
{$eWhere}
SQL;
        // since task is complete, unset task id in SESSION
        unset($_SESSION["wms"]["user_task"]);
        return $db->Update($SQL_UPDATE);
    }

}

function getTaskId($db,$SQL)
{
 $ret=0;
 $db->query($SQL);
 $numrows = $db->num_rows();

 $i = 1;
 while ($i <= $numrows) 
 {
  $db->next_record();
  if ($numrows) { $ret = $db->f("task_id"); }
  $i++;
 }
 return $ret;
} // end getTaskId

?>

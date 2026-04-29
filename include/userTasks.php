<?php

/*
|--------------------------------------------------------------------------
| USER_TASKS Handler (Insert / Update)
|--------------------------------------------------------------------------
| $action = insert | update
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
LIMIT 1
SQL;

        $db->query($SQL_CHECK);
        $numrows = $db->num_rows();

        $i = 1;
        while ($i <= $numrows) {
            $db->next_record();
            if ($numrows) {
                $existing_task = $db->f("task_id");
            }
            $i++;
        }

        if (!$existing_task) {

            $SQL_INSERT = <<<SQL
INSERT INTO USER_TASKS
(company, user_id, task_type, id_num, tote_id, started_at)
VALUES
("{$company}", "{$user_id}", "{$task_type}", "{$id_num}", "{$tote_id}", "{$started_at}")
SQL;

            return $db->Update($SQL_INSERT);
        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE completed_at
    |--------------------------------------------------------------------------
    */
    if ($action == "update") {

        $id_num = $data["id_num"];
        $completed_at = date('Y-m-d H:i:s');

        $SQL_UPDATE = <<<SQL
UPDATE USER_TASKS
SET completed_at = "{$completed_at}"
WHERE id_num = "{$id_num}"
SQL;

        return $db->Update($SQL_UPDATE);
    }

}

?>

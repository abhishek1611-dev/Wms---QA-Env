<?php
// inv_dashboard.php — WMS Database Migration Runner
// Executes SQL files in order: tables → indexes → stored-procedures
// Compatible with legacy WMS_DB layer (no direct PDO access)

// ─── Bootstrap ────────────────────────────────────────────────────────────────
header('Content-Type: text/html; charset=UTF-8');

function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}
session_start();

if (!isset($_SESSION["wms"])) {
    header("Location: /wms/Login.php");
    exit;
}

$thisprogram = basename($_SERVER["PHP_SELF"]);
$thisProgram  = $_SERVER["SCRIPT_NAME"];

$wmsDir = get_cfg_var('wmsdir');
if (!$wmsDir) {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

require("{$wmsDir}/config.php");
$wmsSession = isset($_SESSION['wms']) ? $_SESSION['wms'] : [];

$wmsInclude = setRData($wmsSession, 'wmsInclude', null);
$wmsHome    = setRData($wmsSession, 'wmsHome', null);
$wmsAssets  = setRData($wmsSession, 'wmsAssets', null);

if (!$wmsInclude || !$wmsHome) {
    die("Invalid session configuration.");
}

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");
require_once("{$wmsInclude}/cl_Bluejay.php");
require_once("{$wmsInclude}/chk_login.php");
require_once("{$wmsInclude}/get_username.php");

$db = new WMS_DB();

$rc = chk_login($wmsHome, $thisProgram);
if ($rc !== true) {
    header("Location: /wms/Login.php");
    exit;
}

if (!$db) {
    die("Database not initialized");
}


// ─── Config ───────────────────────────────────────────────────────────────────

// Execution order: tables must exist before indexes or procedures
// Triggers folder intentionally removed
$migrationFolders = [
    'tables'            => 'table',
    'indexs'            => 'index',
    'stored-procedures' => 'procedure',
];

$logFile = __DIR__ . "/setup_log.txt";


// ─── Logging ──────────────────────────────────────────────────────────────────

function logMessage($msg, $logFile)
{
    $date = date("Y-m-d H:i:s");
    file_put_contents($logFile, "[$date] $msg\n", FILE_APPEND);
}


// ─── Existence checks (all use gData — no direct PDO) ─────────────────────────

function getCurrentDb($db)
{
    $row = $db->gData("SELECT DATABASE() AS db");
    return isset($row[1]) 
        ? addslashes(setRData($row[1], 'db', '')) 
        : '';
}

function tableExists($db, $tableName)
{
    $safe      = addslashes($tableName);
    $currentDb = getCurrentDb($db);
    $result    = $db->gData("SHOW TABLES FROM `$currentDb` LIKE '$safe'");
    return !empty($result);
}

function indexExists($db, $tableName, $indexName)
{
    $safeT     = addslashes($tableName);
    $safeI     = addslashes($indexName);
    $currentDb = getCurrentDb($db);
    $result    = $db->gData("SHOW INDEX FROM `$currentDb`.`$safeT` WHERE Key_name = '$safeI'");
    return !empty($result);
}

function procedureExists($db, $procName)
{
    $safe      = addslashes($procName);
    $currentDb = getCurrentDb($db);
    $result    = $db->gData("SHOW PROCEDURE STATUS WHERE Db = '$currentDb' AND Name = '$safe'");
    return !empty($result);
}


// ─── Extract actual procedure name from SQL content ───────────────────────────
// Filename (e.g. sp_getAllContacts.sql) may differ from the name inside the file
// (e.g. CREATE PROCEDURE GetAllContacts). We parse the real name from the SQL.

function extractProcedureName($content)
{
    // Matches variants:
    //   CREATE PROCEDURE ProcName
    //   CREATE PROCEDURE `ProcName`
    //   CREATE DEFINER=`root`@`%` PROCEDURE `ProcName`
    if (preg_match('/CREATE\s+(?:DEFINER\s*=\s*\S+\s+)?PROCEDURE\s+`?(\w+)`?/i', $content, $m)) {
        return $m[1];
    }
    return null;
}


// ─── DELIMITER-aware SQL parser ────────────────────────────────────────────────
// Handles stored procedures that use DELIMITER $$ blocks.
// Returns an array of clean, executable SQL statements.


function parseSqlStatements($content)
{
    $statements = [];
    $delimiter  = ';';
    $buffer     = '';

    foreach (explode("\n", $content) as $line) {
        $trimmed = trim($line);

        // Detect DELIMITER directive — update delimiter but do NOT reset automatically
        if (preg_match('/^DELIMITER\s+(\S+)/i', $trimmed, $m)) {
            $delimiter = $m[1];
            continue; // skip this line, don't add to buffer
        }

        $buffer .= $line . "\n";

        // Flush buffer when line ends with the active delimiter
        $rtrimmed = rtrim($buffer);
        if ($delimiter !== '' && substr($rtrimmed, -strlen($delimiter)) === $delimiter) {
            $stmt = trim(substr($rtrimmed, 0, -strlen($delimiter)));
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $buffer = '';
        }
    }

    $leftover = trim($buffer);
    if ($leftover !== '') {
        $statements[] = $leftover;
    }

    return $statements;
}


// ─── Index file processor ─────────────────────────────────────────────────────
// Handles index files with the pattern:
//   DROP INDEX IF EXISTS <index> ON <table>;
//   CREATE INDEX <index> ON <table> (...);
//
// MySQL <8.0 does not support "DROP INDEX IF EXISTS" syntax.
// We replace it with a manual existence check + ALTER TABLE DROP INDEX.

function processIndexFile($db, $content, $logFile)
{
    $created  = 0;
    $skipped  = 0;
    $errors   = 0;
    $messages = [];

    // Split on semicolons to get individual statements
    $rawStatements = array_filter(
        array_map('trim', explode(';', $content)),
       function($s) { return $s !== ''; }
    );

    // Track per-index skip flags set by the DROP pass
    $skipIndex = [];

    foreach ($rawStatements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') continue;

        // ── DROP INDEX IF EXISTS <indexName> ON <tableName> ──────────────────
        if (preg_match('/^DROP\s+INDEX\s+IF\s+EXISTS\s+(`?\w+`?)\s+ON\s+(`?\w+`?)/i', $stmt, $m)) {
            $indexName = trim($m[1], '`');
            $tableName = trim($m[2], '`');

            // 1. Check parent table exists
            if (!tableExists($db, $tableName)) {
                $messages[] = "&nbsp;&nbsp;&nbsp;⚠️ Table <strong>$tableName</strong> does not exist — skipping index <strong>$indexName</strong><br>";
                logMessage("DEPENDENCY MISSING: table '$tableName' not found — skipping index '$indexName'", $logFile);
                $skipIndex[$indexName] = true;
                $skipped++;
                continue;
            }

            // 2. If index exists, drop it safely via ALTER TABLE
            if (indexExists($db, $tableName, $indexName)) {
                try {
                    ob_start();
                    $db->Update("ALTER TABLE `$tableName` DROP INDEX `$indexName`");
                    ob_end_clean();
                    $messages[] = "&nbsp;&nbsp;&nbsp;🗑️ Dropped existing index <strong>$indexName</strong> on <strong>$tableName</strong><br>";
                    logMessage("DROPPED index: $indexName on $tableName", $logFile);
                } catch (Exception $e) {
                    ob_end_clean();
                    $errMsg = $e->getMessage();

                    // MySQL DDL throws "no active transaction" when the db layer
                    // tries to commit/rollback after a DDL statement — DDL always
                    // auto-commits, so the DROP already succeeded. Treat as success.
                    if (strpos($errMsg, 'There is no active transaction') !== false) {
                        $messages[] = "&nbsp;&nbsp;&nbsp;🗑️ Dropped existing index <strong>$indexName</strong> on <strong>$tableName</strong><br>";
                        logMessage("DROPPED index (auto-commit DDL): $indexName on $tableName", $logFile);
                        // do NOT set $skipIndex — let CREATE proceed normally
                    } else {
                        $messages[] = "&nbsp;&nbsp;&nbsp;❌ Failed to drop index <strong>$indexName</strong>: $errMsg<br>";
                        logMessage("ERROR dropping index '$indexName': $errMsg", $logFile);
                        $errors++;
                        $skipIndex[$indexName] = true; // don't attempt CREATE either
                    }
                }
            }
            // else: index doesn't exist — nothing to drop, proceed to CREATE

            continue;
        }

        // ── CREATE INDEX <indexName> ON <tableName> (...) ────────────────────
        if (preg_match('/^CREATE\s+(?:UNIQUE\s+)?INDEX\s+(`?\w+`?)\s+ON\s+(`?\w+`?)/i', $stmt, $m)) {
            $indexName = trim($m[1], '`');
            $tableName = trim($m[2], '`');

            // Skip if DROP pass flagged this index
            if (!empty($skipIndex[$indexName])) {
                continue;
            }

            // Safety: verify table exists (handles CREATE without prior DROP)
            if (!tableExists($db, $tableName)) {
                $messages[] = "&nbsp;&nbsp;&nbsp;⚠️ Table <strong>$tableName</strong> does not exist — skipping CREATE INDEX <strong>$indexName</strong><br>";
                logMessage("DEPENDENCY MISSING: table '$tableName' not found — skipping CREATE INDEX '$indexName'", $logFile);
                $skipped++;
                continue;
            }

            // Safety: if index already exists after DROP, skip
            if (indexExists($db, $tableName, $indexName)) {
                $messages[] = "&nbsp;&nbsp;&nbsp;⚠️ Index <strong>$indexName</strong> already exists on <strong>$tableName</strong> — skipped<br>";
                logMessage("SKIPPED index (already exists): $indexName on $tableName", $logFile);
                $skipped++;
                continue;
            }

            // Execute CREATE INDEX
            try {
                ob_start();
                $db->Update($stmt);
                ob_end_clean();
                $messages[] = "&nbsp;&nbsp;&nbsp;✅ Created index <strong>$indexName</strong> on <strong>$tableName</strong><br>";
                logMessage("SUCCESS index: $indexName on $tableName", $logFile);
                $created++;
            } catch (Exception $e) {
                ob_end_clean();
                $errMsg = $e->getMessage();

                // Treat "Duplicate key name" or "no active transaction" as soft-skip
                // (DDL auto-commits — the CREATE likely succeeded)
                if (
                    strpos($errMsg, 'Duplicate key name') !== false ||
                    strpos($errMsg, 'There is no active transaction') !== false
                ) {
                    $messages[] = "&nbsp;&nbsp;&nbsp;⚠️ Index <strong>$indexName</strong> already exists (duplicate key) — skipped<br>";
                    logMessage("SKIPPED index (duplicate key): $indexName on $tableName", $logFile);
                    $skipped++;
                } else {
                    $messages[] = "&nbsp;&nbsp;&nbsp;❌ Error creating index <strong>$indexName</strong>: $errMsg<br>";
                    logMessage("ERROR index '$indexName': $errMsg", $logFile);
                    $errors++;
                }
            }
            continue;
        }

        // Unrecognised statement in index file — silently skip
    }

    return compact('created', 'skipped', 'errors', 'messages');
}


// ─── Generic statement executor (tables / procedures) ─────────────────────────

function executeStatement($db, $sql, $logFile)
{
    try {
        ob_start();
        $db->Update($sql);
        ob_end_clean();
        return true;
    } catch (Exception $e) {
        ob_end_clean();
        $msg = $e->getMessage();

        // Non-fatal / already-applied conditions — DDL auto-commits in MySQL,
        // so "no active transaction" just means the transaction wrapper fired
        // after the statement already succeeded.
        foreach ([
            'There is no active transaction',
            'already exists',
            'Duplicate key name',
        ] as $soft) {
            if (strpos($msg, $soft) !== false) {
                return true;
            }
        }

        logMessage("ERROR executing SQL: $msg\nSQL: " . substr($sql, 0, 300), $logFile);
        return false;
    }
}


// ─── Main migration loop ──────────────────────────────────────────────────────

echo "✅ DB Ready<br><br>";
logMessage("=== Migration run started ===", $logFile);

$totalCreated = 0;
$totalSkipped = 0;
$totalErrors  = 0;

foreach ($migrationFolders as $folder => $type) {

    $folderPath = __DIR__ . "/$folder";

    if (!is_dir($folderPath)) {
        echo "⚠️ Folder not found, skipping: <strong>$folder</strong><br><br>";
        logMessage("MISSING FOLDER: $folder", $logFile);
        continue;
    }

    $sqlFiles = glob($folderPath . "/*.sql");

    if (empty($sqlFiles)) {
        echo "ℹ️ No SQL files in: <strong>$folder</strong><br><br>";
        logMessage("EMPTY FOLDER: $folder", $logFile);
        continue;
    }

    $fileCount = count($sqlFiles);
    echo "<h3>📂 Processing: <em>$folder</em> ($fileCount file" . ($fileCount !== 1 ? 's' : '') . ")</h3>";

    foreach ($sqlFiles as $file) {

        $fileName   = basename($file);
        $objectName = pathinfo($fileName, PATHINFO_FILENAME);

        echo "➡️ <strong>$objectName</strong> ($type)<br>";

        // ── Read file ─────────────────────────────────────────────────────────
        $content = file_get_contents($file);
        if ($content === false || trim($content) === '') {
            echo "&nbsp;&nbsp;&nbsp;❌ Could not read file<br><br>";
            logMessage("ERROR reading ($type): $objectName", $logFile);
            $totalErrors++;
            continue;
        }

        // ══════════════════════════════════════════════════════════════════════
        //  INDEX — special per-statement handling
        // ══════════════════════════════════════════════════════════════════════
        if ($type === 'index') {
            $result = processIndexFile($db, $content, $logFile);

            foreach ($result['messages'] as $line) {
                echo $line;
            }

            $totalCreated += $result['created'];
            $totalSkipped += $result['skipped'];
            $totalErrors  += $result['errors'];

            $status = $result['errors'] > 0 ? '⚠️ Completed with errors' : '✅ Done';
            echo "&nbsp;&nbsp;&nbsp;$status<br><br>";
            continue;
        }

        // ══════════════════════════════════════════════════════════════════════
        //  TABLE — skip if already exists
        // ══════════════════════════════════════════════════════════════════════
        if ($type === 'table') {
            if (tableExists($db, $objectName)) {
                echo "&nbsp;&nbsp;&nbsp;⚠️ Already exists — skipped<br><br>";
                logMessage("SKIPPED (table): $objectName", $logFile);
                $totalSkipped++;
                continue;
            }
        }

        // ══════════════════════════════════════════════════════════════════════
        //  PROCEDURE — skip if already exists
        //  NOTE: We parse the REAL procedure name from inside the SQL file
        //        because the filename (e.g. sp_getAllContacts.sql) often differs
        //        from the procedure name defined inside (e.g. GetAllContacts).
        // ══════════════════════════════════════════════════════════════════════
        if ($type === 'procedure') {
            $actualProcName = extractProcedureName($content);

            if ($actualProcName === null) {
                echo "&nbsp;&nbsp;&nbsp;❌ Could not detect procedure name inside file — skipped<br><br>";
                logMessage("ERROR: no CREATE PROCEDURE found in file: $objectName", $logFile);
                $totalErrors++;
                continue;
            }

            if (procedureExists($db, $actualProcName)) {
                echo "&nbsp;&nbsp;&nbsp;⚠️ Procedure <strong>$actualProcName</strong> already exists — skipped<br><br>";
                logMessage("SKIPPED (procedure): $actualProcName (file: $objectName)", $logFile);
                $totalSkipped++;
                continue;
            }
        }

        // ── Parse statements (handles DELIMITER $$ blocks) ────────────────────
        $statements = parseSqlStatements($content);

        if (empty($statements)) {
            echo "&nbsp;&nbsp;&nbsp;⚠️ No executable statements found<br><br>";
            logMessage("EMPTY ($type): $objectName", $logFile);
            continue;
        }

        // ── Execute each statement ────────────────────────────────────────────
        $fileOk = true;
        foreach ($statements as $stmt) {
            if (!executeStatement($db, $stmt, $logFile)) {
                $fileOk = false;
                $totalErrors++;
                echo "&nbsp;&nbsp;&nbsp;❌ Failed on a statement — check log for details<br>";
            }
        }

        if ($fileOk) {
            echo "&nbsp;&nbsp;&nbsp;✅ Done<br><br>";
            logMessage("SUCCESS ($type): $objectName", $logFile);
            $totalCreated++;
        } else {
            echo "&nbsp;&nbsp;&nbsp;⚠️ Completed with errors<br><br>";
            logMessage("PARTIAL ($type): $objectName", $logFile);
        }
    }
}


// ─── Summary ──────────────────────────────────────────────────────────────────

echo "<hr>";
echo "<h3>Migration Complete</h3>";
echo "✅ Created / Applied : <strong>$totalCreated</strong><br>";
echo "⚠️ Skipped           : <strong>$totalSkipped</strong><br>";
echo "❌ Errors            : <strong>$totalErrors</strong><br>";
echo "<br>📄 Full log: <code>setup_log.txt</code><br>";

logMessage(
    "=== Migration finished — created: $totalCreated, skipped: $totalSkipped, errors: $totalErrors ===",
    $logFile
);
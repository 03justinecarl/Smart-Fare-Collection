<?php
// Simply reads the log file
$logFile = '../debug_log.txt';
if (file_exists($logFile)) {
    echo "<h2>Debug Log</h2>";
    echo "<pre>" . file_get_contents($logFile) . "</pre>";
    echo "<br><br><a href='?clear=1'>Clear Log</a>";
} else {
    echo "Log file is empty or does not exist.";
}

if (isset($_GET['clear'])) {
    file_put_contents($logFile, "");
    header("Location: view_log.php");
    exit;
}
?>

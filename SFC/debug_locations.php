<?php
require_once 'config.php';
echo "<h1>Driver Locations Debugger</h1>";
echo "<p><a href='setup_db.php'>Run Setup DB again</a> (if table missing)</p>";

$res = $conn->query("SELECT NOW() as db_time");
$dbTime = $res->fetch_assoc()['db_time'];
echo "<p><b>PHP Time:</b> " . date('Y-m-d H:i:s') . "</p>";
echo "<p><b>DB Time:</b> " . $dbTime . "</p>";

echo "<h2>1. Raw driver_locations Table</h2>";
$result = $conn->query("SELECT * FROM driver_locations");
if ($result && $result->num_rows > 0) {
    echo "Found " . $result->num_rows . " raw locations.<br>";
} else {
    echo "No raw locations found.<br>";
}

echo "<h2>2. Testing Map Query JOIN</h2>";
$sql = "SELECT d.user_id, dl.latitude, dl.longitude, dl.last_updated,
               u.username, d.full_name, d.jeepney_route, d.license_number, u.last_seen,
               'active' as status
        FROM drivers d
        JOIN users u ON d.user_id = u.id
        JOIN driver_locations dl ON d.user_id = dl.user_id
        WHERE u.user_type = 'driver'
          AND dl.latitude IS NOT NULL AND dl.longitude IS NOT NULL
          AND dl.last_updated >= NOW() - INTERVAL 2 MINUTE";

$resJoin = $conn->query($sql);
if ($resJoin) {
    if ($resJoin->num_rows > 0) {
        echo "✅ SUCCESS: Map Query found " . $resJoin->num_rows . " drivers:<br>";
        while($row = $resJoin->fetch_assoc()) echo "- " . $row['full_name'] . " (ID: ".$row['user_id'].")<br>";
    } else {
        echo "❌ FAILURE: Map Query returned 0 results.<br>";
        
        // Debug components
        $uid = 6; // Example from before
        echo "<h3>Checking Driver 6 specifically:</h3>";
        $u = $conn->query("SELECT user_type FROM users WHERE id=$uid")->fetch_assoc();
        $d = $conn->query("SELECT * FROM drivers WHERE user_id=$uid")->fetch_assoc();
        $dl = $conn->query("SELECT * FROM driver_locations WHERE user_id=$uid")->fetch_assoc();
        
        echo "Users table type: " . ($u['user_type'] ?? 'MISSING') . "<br>";
        echo "Drivers table entry: " . ($d ? 'EXISTS' : 'MISSING') . "<br>";
        echo "Location table entry: " . ($dl ? 'EXISTS' : 'MISSING') . "<br>";
    }
} else {
    echo "SQL ERROR: " . $conn->error;
}
?>

<?php
require_once 'config.php';

// SQL to create the driver_locations table
$sql = "CREATE TABLE IF NOT EXISTS driver_locations (
    user_id INT(11) NOT NULL PRIMARY KEY,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'driver_locations' created successfully (or already exists).<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// Optional: Add some dummy data for testing if table is empty
$checkStr = "SELECT * FROM driver_locations";
$result = $conn->query($checkStr);

if ($result && $result->num_rows == 0) {
    echo "Adding dummy data for testing...<br>";
    // Dummy coordinates around Manila
    $dummies = [
        [1, 14.5995, 120.9842], // Rizal Park
        [2, 14.5547, 121.0244], // Makati
        [3, 14.6091, 121.0223]  // Cubao (hypothetical IDs)
    ];
    
    // Note: This might fail if users with IDs 1, 2, 3 don't exist. 
    // We strictly rely on foreign keys, so we won't force insert dummy data 
    // unless we know users exist.
    echo "Skipped dummy data to prevent Foreign Key errors. Real data will appear when drivers use the map.<br>";
}

echo "<br><strong>Database setup completed! You can now delete this file.</strong>";
?>

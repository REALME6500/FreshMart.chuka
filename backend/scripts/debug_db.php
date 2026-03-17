<?php
require_once "backend/config/database.php";

$result = $conn->query("SHOW TABLES LIKE 'contact_messages'");
if ($result->num_rows > 0) {
    echo "Table 'contact_messages' exists.\n";
    
    $cols = $conn->query("DESCRIBE contact_messages");
    echo "Columns:\n";
    while($col = $cols->fetch_assoc()) {
        echo "- " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }
    
    $count = $conn->query("SELECT COUNT(*) as total FROM contact_messages");
    echo "Total entries: " . $count->fetch_assoc()['total'] . "\n";
} else {
    echo "Table 'contact_messages' DOES NOT EXIST.\n";
}
?>

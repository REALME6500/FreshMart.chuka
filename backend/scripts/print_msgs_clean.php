<?php
require_once "backend/config/database.php";
$res = $conn->query("SELECT * FROM contact_messages");
while($row = $res->fetch_assoc()) {
    echo "ID: " . $row['id'] . " | Name: " . $row['name'] . " | Email: " . $row['email'] . " | Status: " . $row['status'] . "\n";
}
?>

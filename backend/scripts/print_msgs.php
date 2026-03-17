<?php
require_once "backend/config/database.php";
$res = $conn->query("SELECT * FROM contact_messages");
while($row = $res->fetch_assoc()) {
    print_r($row);
}
?>

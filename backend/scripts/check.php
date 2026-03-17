<?php
require 'backend/config/database.php';
$r = $conn->query('DESCRIBE products');
while ($row = $r->fetch_assoc()) {
    print_r($row);
}
?>
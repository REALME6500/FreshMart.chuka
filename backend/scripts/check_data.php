<?php
require_once "../config/database.php";

echo "--- CATEGORIES ---\n";
$res = $conn->query("SELECT * FROM categories");
while ($row = $res->fetch_assoc()) {
    echo "ID: " . $row['id'] . " | Name: [" . $row['name'] . "]\n";
}

echo "\n--- PRODUCTS (first 5) ---\n";
$res = $conn->query("SELECT id, name, category_id FROM products LIMIT 5");
while ($row = $res->fetch_assoc()) {
    echo "ID: " . $row['id'] . " | Name: [" . $row['name'] . "] | Cat ID: " . $row['category_id'] . "\n";
}
?>
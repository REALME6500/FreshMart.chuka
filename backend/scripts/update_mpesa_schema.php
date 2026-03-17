<?php
require_once __DIR__ . "/../config/database.php";

try {
    echo "Updating database schema for M-Pesa integration...\n";

    // Read the SQL file
    $sql = file_get_contents(__DIR__ . "/../database/mpesa_schema_updates.sql");

    // Split into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        if (!empty($statement)) {
            echo "Executing: " . substr($statement, 0, 50) . "...\n";
            $conn->query($statement);
        }
    }

    echo "✅ Database schema updated successfully!\n";
    echo "M-Pesa payment integration is ready.\n";

} catch (Exception $e) {
    echo "❌ Error updating database: " . $e->getMessage() . "\n";
}
?>
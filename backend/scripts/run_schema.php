<?php
require_once "../config/database.php";

echo "--- RUNNING DATABASE SCHEMA ---\n";

$schemaFile = "../../database/schema.sql";

// Read the schema file
if (!file_exists($schemaFile)) {
    die("ERROR: Schema file not found at: $schemaFile\n");
}

$schema = file_get_contents($schemaFile);
if ($schema === false) {
    die("ERROR: Could not read schema file\n");
}

// Split the schema into individual statements
$statements = array_filter(array_map('trim', explode(';', $schema)));

$successCount = 0;
$errorCount = 0;

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (empty($statement) || strpos($statement, '--') === 0) {
        continue; // Skip empty lines and comments
    }

    echo "Executing: " . substr($statement, 0, 50) . "...\n";

    if ($conn->query($statement) === TRUE) {
        $successCount++;
        echo "✓ SUCCESS\n";
    } else {
        $errorCount++;
        echo "✗ ERROR: " . $conn->error . "\n";
    }
}

echo "\n--- SCHEMA EXECUTION COMPLETE ---\n";
echo "Successful statements: $successCount\n";
echo "Failed statements: $errorCount\n";

if ($errorCount == 0) {
    echo "✓ All schema statements executed successfully!\n";
} else {
    echo "⚠ Some statements failed. Check the errors above.\n";
}

$conn->close();
?>
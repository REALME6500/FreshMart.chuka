<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../utils/response.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$data = json_decode(file_get_contents("php://input"), true);
$id = $data['id'] ?? '';
$name = $data['name'] ?? '';

if (empty($name)) {
    jsonResponse(false, 'Category name is required.');
}

try {
    if (!empty($id)) {
        // Edit
        $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $id);
    } else {
        // Add
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $name);
    }

    if ($stmt->execute()) {
        $msg = !empty($id) ? 'Category updated successfully!' : 'Category added successfully!';
        jsonResponse(true, $msg);
    } else {
        jsonResponse(false, 'Database error: ' . $stmt->error);
    }
} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
?>
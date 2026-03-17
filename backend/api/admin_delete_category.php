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

if (empty($id)) {
    jsonResponse(false, 'Category ID is required.');
}

// Check Admin Access
$user = $_SESSION['user'] ?? null;
if (!$user || $user['role'] !== 'admin') {
    jsonResponse(false, 'Unauthorized. Admin access required.');
}

try {
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            jsonResponse(true, 'Category deleted successfully!');
        } else {
            jsonResponse(false, 'Category not found or already deleted.');
        }
    } else {
        // Check for foreign key constraint error (linked products)
        if ($conn->errno == 1451) {
            jsonResponse(false, 'Cannot delete category: There are products still assigned to it. Delete or reassign the products first.');
        } else {
            jsonResponse(false, 'Failed to delete category: ' . $stmt->error);
        }
    }
} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
?>
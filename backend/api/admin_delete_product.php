<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../utils/response.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

// Get input
$data = json_decode(file_get_contents("php://input"), true);
$id = $data['id'] ?? '';

if (empty($id)) {
    jsonResponse(false, 'Product ID is required.');
}

// Check Admin Access
$user = $_SESSION['user'] ?? null;
if (!$user || $user['role'] !== 'admin') {
    jsonResponse(false, 'Unauthorized. Admin access required.');
}

try {
    // Get image path first to delete file later
    $stmt_img = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $stmt_img->bind_param("i", $id);
    $stmt_img->execute();
    $result_img = $stmt_img->get_result();

    if ($result_img->num_rows === 0) {
        jsonResponse(false, 'Product not found. It might have been already deleted.');
    }

    $old_image = $result_img->fetch_assoc()['image'] ?? '';

    // Delete from DB
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Delete file if DB delete was successful
            if (!empty($old_image)) {
                $file_path = '../../frontend/assets/images/' . $old_image;
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            jsonResponse(true, 'Product deleted successfully!');
        } else {
            jsonResponse(false, 'Product found but could not be deleted. It might be linked to existing orders.');
        }
    } else {
        // Check for foreign key constraint error specifically
        if ($conn->errno == 1451) {
            jsonResponse(false, 'Cannot delete product: It is linked to existing orders. You should mark it as out-of-stock instead.');
        } else {
            jsonResponse(false, 'Failed to delete product: ' . $stmt->error);
        }
    }
} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
?>
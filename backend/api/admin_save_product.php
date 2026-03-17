<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../utils/response.php';

// Security: Check if admin
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

try {
    $id = $_POST['id'] ?? ''; // If ID exists, we're editing
    $name = $_POST['name'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? '';
    $unit = $_POST['unit'] ?? 'per unit';
    $stock = $_POST['stock'] ?? 0;
    $description = $_POST['description'] ?? '';
    $badge = $_POST['badge'] ?? '';

    if (empty($name) || empty($category_id) || empty($price)) {
        jsonResponse(false, 'Please fill in all required fields.');
    }

    // Unified upload directory: Assets -> Images -> freshmart/
    $folder = 'freshmart';
    $upload_dir = '../../frontend/assets/images/' . $folder . '/';

    // Create folder if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Handle Image Upload
    $image_path = '';
    $is_uploading = isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;

    if ($is_uploading) {
        $file_tmp = $_FILES['image']['tmp_name'];
        // Using timestamp for unique file names
        $file_name = time() . '_' . preg_replace("/[^a-zA-Z0-9._-]/", "", basename($_FILES['image']['name']));
        $target_file = $upload_dir . $file_name;

        if (move_uploaded_file($file_tmp, $target_file)) {
            // This is the relative link stored in the DB: "freshmart/image.jpg"
            $image_path = $folder . '/' . $file_name;
        } else {
            jsonResponse(false, 'Failed to upload image.');
        }
    }

    // Determine stock status
    $stock_status = 'In Stock';
    if ($stock <= 0) {
        $stock_status = 'Out of Stock';
    } elseif ($stock < 10) {
        $stock_status = 'Low Stock';
    }

    if (!empty($id)) {
        // EDIT MODE: Get old image path first for cleanup
        $stmt_old = $conn->prepare("SELECT image FROM products WHERE id = ?");
        $stmt_old->bind_param("i", $id);
        $stmt_old->execute();
        $old_image = $stmt_old->get_result()->fetch_assoc()['image'] ?? '';

        if ($is_uploading) {
            // Delete old file if it exists
            if (!empty($old_image)) {
                $old_file_path = '../../frontend/assets/images/' . $old_image;
                if (file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
            }

            $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, unit=?, image=?, stock=?, stock_status=?, badge=? WHERE id=?");
            $stmt->bind_param("issdssissi", $category_id, $name, $description, $price, $unit, $image_path, $stock, $stock_status, $badge, $id);
        } else {
            $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, unit=?, stock=?, stock_status=?, badge=? WHERE id=?");
            $stmt->bind_param("issdsissi", $category_id, $name, $description, $price, $unit, $stock, $stock_status, $badge, $id);
        }
    } else {
        // ADD MODE
        if (!$is_uploading) {
            jsonResponse(false, 'Product image is required for new products.');
        }
        $stmt = $conn->prepare("INSERT INTO products (category_id, name, description, price, unit, image, stock, stock_status, badge) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdssiss", $category_id, $name, $description, $price, $unit, $image_path, $stock, $stock_status, $badge);
    }

    if ($stmt->execute()) {
        $msg = !empty($id) ? 'Product updated successfully!' : 'Product added successfully!';
        jsonResponse(true, $msg, ['id' => !empty($id) ? $id : $conn->insert_id]);
    } else {
        jsonResponse(false, 'Database error: ' . $stmt->error);
    }

} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
?>
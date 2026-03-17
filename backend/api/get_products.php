<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../utils/response.php';

try {
    $categories = [];
    $products = [];

    $cat_query = "SELECT id, name FROM categories";
    $cat_result = $conn->query($cat_query);
    if ($cat_result) {
        while ($row = $cat_result->fetch_assoc()) {
            $categories[] = $row;
        }
    }

    $prod_query = "SELECT id, category_id, name, description, price, unit, image, stock, stock_status, badge FROM products";
    $prod_result = $conn->query($prod_query);
    if ($prod_result) {
        while ($row = $prod_result->fetch_assoc()) {
            $products[] = $row;
        }
    }

    jsonResponse(true, "Products fetched successfully.", [
        'categories' => $categories,
        'products' => $products
    ]);

} catch (Exception $e) {
    jsonResponse(false, 'Error fetching products: ' . $e->getMessage());
}
?>
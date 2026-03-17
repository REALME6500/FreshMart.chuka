<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

// Simple auth check 
// In a real app, we'd use session/token validation
try {
    // 1. Total Sales
    $sales_result = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'Cancelled'");
    $total_sales = $sales_result->fetch_assoc()['total'] ?? 0;

    // 2. Total Orders
    $orders_result = $conn->query("SELECT COUNT(id) as total FROM orders");
    $total_orders = $orders_result->fetch_assoc()['total'] ?? 0;

    // 3. Total Products
    $products_result = $conn->query("SELECT COUNT(id) as total FROM products");
    $total_products = $products_result->fetch_assoc()['total'] ?? 0;

    // 4. Total Users
    $users_result = $conn->query("SELECT COUNT(id) as total FROM users WHERE role = 'user'");
    $total_users = $users_result->fetch_assoc()['total'] ?? 0;

    // 5. Total Categories
    $categories_result = $conn->query("SELECT COUNT(id) as total FROM categories");
    $total_categories = $categories_result->fetch_assoc()['total'] ?? 0;

    // 6. Low Stock Products (Count)
    $low_stock_result = $conn->query("SELECT COUNT(id) as total FROM products WHERE stock < 10");
    $total_low_stock = $low_stock_result->fetch_assoc()['total'] ?? 0;

    // 7. New Messages (Count)
    $messages_result = $conn->query("SELECT COUNT(id) as total FROM contact_messages WHERE status = 'New'");
    $total_messages = $messages_result->fetch_assoc()['total'] ?? 0;

    // --- ANALYTICS FOR CHARTS ---

    // A. Weekly Sales Data (Last 7 Days)
    $weekly_sales = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $q = "SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = '$date' AND status != 'Cancelled'";
        $res = $conn->query($q);
        $total = $res->fetch_assoc()['total'] ?? 0;
        $weekly_sales[] = [
            'date' => date('D, M j', strtotime($date)),
            'total' => (float)$total
        ];
    }

    // B. Top 5 Selling Products
    $top_products = [];
    $tp_query = "SELECT product_name, SUM(quantity) as total_qty 
                 FROM order_items 
                 GROUP BY product_name 
                 ORDER BY total_qty DESC 
                 LIMIT 5";
    $tp_res = $conn->query($tp_query);
    while($row = $tp_res->fetch_assoc()) {
        $top_products[] = $row;
    }

    // C. Order Status Distribution
    $status_dist = [];
    $sd_query = "SELECT status, COUNT(*) as count FROM orders GROUP BY status";
    $sd_res = $conn->query($sd_query);
    while($row = $sd_res->fetch_assoc()) {
        $status_dist[] = $row;
    }

    // D. Low Stock Detailed List
    $low_stock_list = [];
    $ls_query = "SELECT name, stock FROM products WHERE stock < 10 ORDER BY stock ASC";
    $ls_res = $conn->query($ls_query);
    while($row = $ls_res->fetch_assoc()) {
        $low_stock_list[] = $row;
    }

    jsonResponse(true, "Stats fetched", [
        "stats" => [
            "total_sales" => number_format($total_sales, 2),
            "total_orders" => $total_orders,
            "total_products" => $total_products,
            "total_users" => $total_users,
            "total_categories" => $total_categories,
            "low_stock" => $total_low_stock,
            "total_messages" => $total_messages
        ],
        "analytics" => [
            "weekly_sales" => $weekly_sales,
            "top_products" => $top_products,
            "status_dist" => $status_dist,
            "low_stock_list" => $low_stock_list
        ]
    ]);

} catch (Exception $e) {
    jsonResponse(false, "Failed to fetch admin stats: " . $e->getMessage());
}
?>
<?php
header("Content-Type: application/json");
require_once "../config/database.php";
require_once "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data['id'] ?? null;
$first_name = trim($data['first_name'] ?? '');
$last_name = trim($data['last_name'] ?? '');
$email = trim($data['email'] ?? '');

if (!$user_id || !$first_name || !$last_name || !$email) {
    jsonResponse(false, "Required fields are missing.");
}

try {
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
    $stmt->bind_param("sssi", $first_name, $last_name, $email, $user_id);
    if ($stmt->execute()) {
        jsonResponse(true, "Profile updated successfully.", [
            "user" => [
                "id" => $user_id,
                "first_name" => $first_name,
                "last_name" => $last_name,
                "full_name" => "$first_name $last_name",
                "email" => $email
            ]
        ]);
    } else {
        jsonResponse(false, "Update failed. Email might already exist.");
    }
} catch (Exception $e) {
    jsonResponse(false, "Error updating profile: " . $e->getMessage());
}
?>
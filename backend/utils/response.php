<?php
/**
 * Standardized JSON response helper for FreshMart API
 */
function jsonResponse($success, $message, $data = []) {
    // Clear any previous output buffers to ensure only JSON is sent
    if (ob_get_length()) ob_clean();
    
    header("Content-Type: application/json; charset=UTF-8");
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if (!empty($data)) {
        $response = array_merge($response, $data);
    }
    
    echo json_encode($response);
    exit;
}

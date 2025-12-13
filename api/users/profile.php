<?php
// api/users/profile.php
// Mengambil detail user yang sedang login

// --- HEADER CORS WAJIB DI ATAS ---
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { 
    http_response_code(200); 
    exit(); 
}

// FIX: Pastikan path include benar: naik dua tingkat dari /users/
include_once '../../db_config.php'; 

if (!isset($_GET['id'])) { 
    http_response_code(400); 
    echo json_encode(["message" => "ID wajib."]); 
    exit(); 
}

$user_id = $_GET['id'];

// --- PERBAIKAN KRITIS: HAPUS KOLOM 'phone' DARI QUERY ---
// Query hanya mengambil kolom yang PASTI ada (id, name, email, role)
$sql = "SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1"; 

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    // ... (Error handling)
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    http_response_code(200);
    echo json_encode($result->fetch_assoc());
} else {
    // ... (Error handling)
}
$stmt->close();
$conn->close();
exit();
?>
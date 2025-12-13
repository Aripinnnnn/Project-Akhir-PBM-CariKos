<?php
// api/kos/detail.php
// Mengambil detail kos berdasarkan ID.

// --- FIX CORS Wajib di Atas ---
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 
// --------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Pastikan path include benar: naik dua tingkat dari api/kos/
include_once '../../db_config.php'; 

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["message" => "ID Kos wajib diisi."]);
    exit();
}

$kos_id = $_GET['id'];

// Query untuk mengambil detail kos
$sql = "SELECT * FROM kos WHERE id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $kos_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $kos = $result->fetch_assoc();
    
    // Konversi tipe data untuk konsistensi Flutter
    $kos['id'] = (int)$kos['id'];
    $kos['price'] = (float)$kos['price'];

    http_response_code(200);
    echo json_encode($kos);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Kos tidak ditemukan."]);
}

$stmt->close();
$conn->close();
exit();
?>
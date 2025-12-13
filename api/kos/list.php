<?php
// api/kos/list.php
// Mengambil daftar semua kos.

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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

$sql = "SELECT * FROM kos ORDER BY id DESC";
$result = $conn->query($sql);

$kos_list = array();

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['price'] = (float)$row['price'];
        $kos_list[] = $row;
    }
    http_response_code(200);
    echo json_encode($kos_list);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Tidak ada kos ditemukan."]);
}

$conn->close();
exit();
?>
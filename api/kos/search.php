<?php
// api/kos/search.php
// Mencari kos berdasarkan kata kunci (keyword)

include_once '../../db_config.php'; 

// BARIS PALING ATAS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

// Ambil kata kunci dari URL
$keyword = $_GET['keyword'] ?? '';

if (empty($keyword)) {
    // Jika keyword kosong, kembalikan semua data kos (atau list kosong)
    http_response_code(200);
    echo json_encode([]);
    exit();
}

// Persiapkan keyword untuk digunakan di query LIKE (tambahkan wildcard)
$search_term = "%{$keyword}%";

// Query untuk mencari kos berdasarkan Title, Location, atau Description
$sql = "SELECT * FROM kos 
        WHERE title LIKE ? OR location LIKE ? OR description LIKE ?
        ORDER BY title ASC";
        
$stmt = $conn->prepare($sql);
// Bind parameter string (s) untuk setiap LIKE
$stmt->bind_param("sss", $search_term, $search_term, $search_term);

$stmt->execute();
$result = $stmt->get_result();
$kos_list = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Pastikan formatting data konsisten dengan Model Dart
        $row['id'] = (int)$row['id'];
        $row['price'] = (float)$row['price'];
        $kos_list[] = $row;
    }
    http_response_code(200);
    echo json_encode($kos_list);
} else {
    // 404 jika tidak ditemukan
    http_response_code(404);
    echo json_encode(["message" => "Tidak ada kos yang cocok dengan kata kunci '{$keyword}'."]);
}

$stmt->close();
$conn->close();
exit();
?>
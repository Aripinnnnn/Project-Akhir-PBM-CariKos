<?php
// api/favorites/list.php
// Mengambil daftar kos favorit user berdasarkan user_id.

include_once '../../db_config.php'; 

// Header CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "Metode HTTP tidak diizinkan."]);
    exit();
}

if (empty($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(["message" => "User ID wajib disertakan."]);
    exit();
}

$user_id = $_GET['user_id'];
$favorites_array = [];

// Query JOIN favorites dengan kos untuk mendapatkan semua detail kos yang difavoritkan
// Karena Flutter menggunakan Model Kos untuk FavoritePage, kita ambil semua kolom Kos (k.*)
$sql = "SELECT k.*
        FROM favorites f
        JOIN kos k ON f.kos_id = k.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC";
        
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["message" => "Gagal prepare query list favorit: " . $conn->error]);
    exit();
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Penting: Format harga dan ID ke tipe data yang benar agar Flutter tidak error parsing
        $row['id'] = (int)$row['id'];
        $row['price'] = (float)$row['price']; 
        $favorites_array[] = $row;
    }
    http_response_code(200);
    echo json_encode($favorites_array);
} else {
    // 404 jika daftar kosong
    http_response_code(404);
    echo json_encode(["message" => "Daftar favorit kosong."]);
}

$stmt->close();
$conn->close();
exit();

?>
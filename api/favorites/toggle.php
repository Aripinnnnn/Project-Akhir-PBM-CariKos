<?php
// api/favorites/toggle.php
// Menambahkan atau menghapus kos dari daftar favorit user (TOGGLE)

include_once '../../db_config.php'; 

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (empty($data->user_id) || empty($data->kos_id)) {
    http_response_code(400);
    echo json_encode(["message" => "User ID dan Kos ID wajib diisi."]);
    exit();
}

$user_id = (int)$data->user_id;
$kos_id = (int)$data->kos_id;

// 1. Cek apakah kos sudah ada di favorit
$check_sql = "SELECT id FROM favorites WHERE user_id = ? AND kos_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $user_id, $kos_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

$is_favorited = false;
$message = "";

if ($check_result->num_rows > 0) {
    // 2. Jika sudah ada, HAPUS (TOGGLE OFF)
    $delete_sql = "DELETE FROM favorites WHERE user_id = ? AND kos_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("ii", $user_id, $kos_id);
    
    if ($delete_stmt->execute()) {
        http_response_code(200);
        $message = "Kos berhasil dihapus dari favorit.";
        $is_favorited = false; // Status baru: Tidak difavoritkan
    } else {
        http_response_code(500);
        $message = "Gagal menghapus dari favorit: " . $conn->error;
    }
    $delete_stmt->close();
} else {
    // 3. Jika belum ada, TAMBAH (TOGGLE ON)
    $insert_sql = "INSERT INTO favorites (user_id, kos_id) VALUES (?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("ii", $user_id, $kos_id);
    
    if ($insert_stmt->execute()) {
        http_response_code(200);
        $message = "Kos berhasil ditambahkan ke favorit.";
        $is_favorited = true; // Status baru: Sudah difavoritkan
    } else {
        http_response_code(500);
        $message = "Gagal menambahkan ke favorit: " . $conn->error;
    }
    $insert_stmt->close();
}

$check_stmt->close();
$conn->close();

// Penting: Mengembalikan status boolean agar Flutter tahu status baru
echo json_encode(["message" => $message, "is_favorited" => $is_favorited]);
exit(); // Pastikan script berhenti di sini

?>
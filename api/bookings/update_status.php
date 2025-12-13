<?php
// api/bookings/update_status.php
// Menangani POST untuk mengubah status pemesanan.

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

if (empty($data->booking_id) || empty($data->new_status)) {
    http_response_code(400);
    echo json_encode(["message" => "ID Pemesanan dan Status baru wajib diisi."]);
    exit();
}

$booking_id = $data->booking_id;
$new_status = $data->new_status; // (confirmed atau rejected)

// Validasi status
if (!in_array($new_status, ['confirmed', 'rejected'])) {
    http_response_code(400);
    echo json_encode(["message" => "Status tidak valid."]);
    exit();
}

$sql = "UPDATE bookings SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $new_status, $booking_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200);
        echo json_encode(["message" => "Status pemesanan berhasil diubah menjadi $new_status."]);
    } else {
        http_response_code(404);
        echo json_encode(["message" => "ID Pemesanan tidak ditemukan atau status tidak berubah."]);
    }
} else {
    http_response_code(500);
    echo json_encode(["message" => "Gagal mengubah status: " . $conn->error]);
}

$stmt->close();
$conn->close();
?>
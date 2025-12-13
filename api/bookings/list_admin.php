<?php
// api/bookings/list_admin.php
// Mengambil semua pemesanan (biasanya yang berstatus 'pending').

include_once '../../db_config.php'; 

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
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

// Query join untuk mengambil detail kos dan user yang memesan
$sql = "SELECT b.id as booking_id, b.status, b.created_at, b.total_price, 
               k.title as kos_title, u.name as user_name, u.email as user_email
        FROM bookings b
        JOIN kos k ON b.kos_id = k.id
        JOIN users u ON b.user_id = u.id
        ORDER BY b.created_at DESC"; // Tampilkan yang terbaru dulu
        
$result = $conn->query($sql);
$bookings = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $booking_item = array(
            "booking_id" => (int)$row['booking_id'],
            "kos_title" => $row['kos_title'],
            "user_name" => $row['user_name'],
            "user_email" => $row['user_email'],
            "status" => $row['status'],
            "total_price" => (float)$row['total_price'],
            "created_at" => $row['created_at']
        );
        array_push($bookings, $booking_item);
    }
    http_response_code(200);
    echo json_encode($bookings);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Tidak ada pemesanan yang ditemukan."]);
}

$conn->close();
?>
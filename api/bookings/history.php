<?php
// api/bookings/history.php
// Menangani GET untuk mendapatkan riwayat pemesanan user.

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

if (!isset($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(["message" => "User ID wajib diisi."]);
    exit();
}

$user_id = $_GET['user_id'];

// Query join untuk mengambil detail kos dan status booking
$sql = "SELECT b.id as booking_id, b.status, b.created_at, b.total_price, k.title as kos_title, k.location 
        FROM bookings b
        JOIN kos k ON b.kos_id = k.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$history = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $history_item = array(
            "booking_id" => (int)$row['booking_id'],
            "kos_title" => $row['kos_title'],
            "location" => $row['location'],
            "status" => $row['status'],
            "total_price" => (float)$row['total_price'],
            "created_at" => $row['created_at']
        );
        array_push($history, $history_item);
    }
    http_response_code(200);
    echo json_encode($history);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Riwayat pemesanan kosong."]);
}

$stmt->close();
$conn->close();
?>
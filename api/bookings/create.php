<?php
// api/bookings/create.php

// Header CORS dan JSON WAJIB DI ATAS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Path include relatif dari api/bookings/ ke root CariKos/
include_once '../../db_config.php'; 

// Cek koneksi database secara eksplisit 
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["message" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

// Ambil data JSON dari body request
$data = json_decode(file_get_contents("php://input"));

// Validasi data yang diterima dari Flutter
if (empty($data->user_id) || empty($data->kos_id) || empty($data->start_date) || empty($data->duration_months) || empty($data->total_price)) {
    http_response_code(400);
    echo json_encode(["message" => "Data pemesanan wajib diisi lengkap."]);
    exit();
}

// Konversi dan sanitasi data
$user_id = (int)$data->user_id;
$kos_id = (int)$data->kos_id;
$start_date = $data->start_date; 
$duration_months = (int)$data->duration_months;
$total_price = (float)$data->total_price; 

$status = "pending";
$created_at = date('Y-m-d H:i:s'); 

$sql = "INSERT INTO bookings (user_id, kos_id, status, created_at, start_date, duration_months, total_price) 
        VALUES (?, ?, ?, ?, ?, ?, ?)";
        
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["message" => "Gagal prepare query pemesanan: " . $conn->error]);
    exit();
}

// --- BIND PARAM FINAL: iisssss ---
// Kita menggunakan 's' untuk semua data yang bukan ID kunci utama (durasi dan harga),
// karena ini adalah solusi teraman untuk menghindari error 500 yang tak terduga pada binding tipe 'i' atau 'd'.
// MySQL akan otomatis mengkonversi string ke INT/DECIMAL.
// Tipe: user_id(i), kos_id(i), status(s), created_at(s), start_date(s), duration_months(s), total_price(s)
$bind_success = $stmt->bind_param("iisssss", 
    $user_id, 
    $kos_id, 
    $status, 
    $created_at, 
    $start_date, 
    $duration_months, // Diikat sebagai string (s)
    $total_price      // Diikat sebagai string (s)
);

if ($bind_success === false) {
    http_response_code(500);
    echo json_encode(["message" => "Gagal binding parameter: " . $stmt->error]);
    exit();
}

if ($stmt->execute()) {
    http_response_code(201); // Created
    echo json_encode([
        "message" => "Pemesanan berhasil dibuat dengan status pending.", 
        "booking_id" => $conn->insert_id,
        "kos_id" => $kos_id,
        "user_id" => $user_id
    ]);
} else {
    // Menangani error saat eksekusi (misal foreign key constraint)
    http_response_code(500); 
    echo json_encode(["message" => "Gagal membuat pemesanan: " . $stmt->error]);
}

$stmt->close();
$conn->close();
exit();
// TIDAK ADA TAG PENUTUP ?>
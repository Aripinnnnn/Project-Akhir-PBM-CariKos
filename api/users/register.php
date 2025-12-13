<?php
// api/users/register.php

include_once '../../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

// Menerima data JSON dari Flutter
$data = json_decode(file_get_contents("php://input"));

// Validasi input minimal
if (empty($data->name) || empty($data->email) || empty($data->password)) {
    http_response_code(400);
    echo json_encode(["message" => "Data nama, email, dan password wajib diisi."]);
    exit();
}

$name = $data->name;
$email = $data->email;
$password = $data->password;
// Asumsikan role default adalah 'user'
$role = 'user'; 

// 1. Amankan Kata Sandi (Hashing)
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// 2. Cek apakah email sudah terdaftar
$check_sql = "SELECT id FROM users WHERE email = ?";
$stmt_check = $conn->prepare($check_sql);
$stmt_check->bind_param("s", $email);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    http_response_code(409); // Conflict
    echo json_encode(["message" => "Email sudah terdaftar."]);
    $stmt_check->close();
    $conn->close();
    exit();
}
$stmt_check->close();

// 3. Masukkan data ke Database
$insert_sql = "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($insert_sql);
$stmt->bind_param("ssss", $name, $email, $password_hash, $role);

if ($stmt->execute()) {
    http_response_code(201); // Created
    echo json_encode(["message" => "Registrasi berhasil.", "user_id" => $conn->insert_id]);
} else {
    http_response_code(500); // Internal Server Error
    echo json_encode(["message" => "Registrasi gagal."]);
}

$stmt->close();
$conn->close();
?>
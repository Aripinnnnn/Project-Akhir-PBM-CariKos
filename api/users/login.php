<?php
// api/users/login.php
// Menangani proses login user dan mengembalikan data user (ID, Role).

// --- PENTING: PENGATURAN CORS UNTUK FLUTTER WEB ---
// Izinkan akses dari semua domain (*)
header("Access-Control-Allow-Origin: *");
// Izinkan metode POST yang digunakan untuk login, dan OPTIONS (preflight)
header("Access-Control-Allow-Methods: POST, OPTIONS");
// Izinkan header yang dikirim oleh Flutter (Content-Type untuk JSON)
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 
header("Content-Type: application/json; charset=UTF-8");

include_once '../../db_config.php';

// --- HANDLE PREFLIGHT REQUEST (OPTIONS) ---
// Browser mengirim OPTIONS sebelum POST sebenarnya
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- HANDLE METHOD LAIN SELAIN POST ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

// --- AMBIL DATA INPUT ---
$data = json_decode(file_get_contents("php://input"));

if (empty($data->email) || empty($data->password)) {
    http_response_code(400);
    echo json_encode(["message" => "Email dan password wajib diisi."]);
    exit();
}

$email = $data->email;
$password = $data->password;

// 1. Ambil data pengguna berdasarkan email
$sql = "SELECT id, name, email, password_hash, role FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    // 2. Verifikasi kata sandi
    if (password_verify($password, $user['password_hash'])) {
        // Login Berhasil
        http_response_code(200);
        
        // Data yang dikirim ke Flutter (JANGAN kirim password_hash!)
        echo json_encode([
            "message" => "Login berhasil.",
            "user" => [
                "id" => $user['id'],
                "name" => $user['name'],
                "email" => $user['email'],
                "role" => $user['role'] // Penting untuk membedakan Admin di Flutter
            ]
        ]);
    } else {
        // Kata sandi salah
        http_response_code(401); // Unauthorized
        echo json_encode(["message" => "Email atau password salah."]);
    }
} else {
    // Pengguna tidak ditemukan
    http_response_code(401); // Unauthorized
    echo json_encode(["message" => "Email atau password salah."]);
}

// --- CLEANUP ---
$stmt->close();
$conn->close();
?>
<?php
// api/bookings.php
// Menangani POST (CREATE), GET (READ), PUT/PATCH (UPDATE Status), dan DELETE (Hapus) untuk Booking

include_once '../db_config.php'; 

header("Content-Type: application/json; charset=UTF-8");

// --- FUNGSI OTORISASI (Wajib untuk operasi Admin) ---
function checkAdminRole($conn, $admin_id) {
    if (!$admin_id) {
        http_response_code(401); // Unauthorized
        echo json_encode(["message" => "Admin ID wajib disertakan."]);
        exit();
    }

    $sql = "SELECT role FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if ($user['role'] === 'admin') {
            return true;
        }
    }

    http_response_code(403); // Forbidden
    echo json_encode(["message" => "Akses ditolak. Hanya Admin yang diizinkan."]);
    exit();
}
// ---------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- LOGIC: CREATE BOOKING (Oleh User) ---
    
    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->user_id) || empty($data->kos_id) || empty($data->start_date) || empty($data->duration_months) || empty($data->total_price)) {
        http_response_code(400);
        echo json_encode(["message" => "Data pemesanan wajib diisi lengkap."]);
        goto cleanup;
    }
    
    // Sanitize dan siapkan data
    $user_id = (int)$data->user_id;
    $kos_id = (int)$data->kos_id;
    $start_date = $conn->real_escape_string($data->start_date);
    $duration_months = (int)$data->duration_months;
    $total_price = (float)$data->total_price;
    $status = 'pending'; // Status awal pemesanan selalu 'pending'
    
    // Query INSERT ke tabel bookings
    $sql = "INSERT INTO bookings (user_id, kos_id, start_date, duration_months, total_price, status) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    // Tipe data: integer, integer, string (date), integer, double, string (enum)
    $stmt->bind_param("iisids", $user_id, $kos_id, $start_date, $duration_months, $total_price, $status);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(["message" => "Pemesanan berhasil didaftarkan. Menunggu konfirmasi Admin.", "booking_id" => $conn->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Gagal mendaftarkan pemesanan.", "error" => $stmt->error]);
    }
    $stmt->close();
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // --- LOGIC: READ BOOKINGS (USER dan ADMIN) ---
    
    $user_id = $_GET['user_id'] ?? null;
    $admin_id = $_GET['admin_id'] ?? null;
    $bookings_array = [];
    $sql = "";

    if ($admin_id) {
        // ADMIN: Ambil semua booking (perlu otorisasi)
        checkAdminRole($conn, $admin_id); 
        
        $sql = "SELECT b.*, u.name AS user_name, k.title AS kos_title 
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                JOIN kos k ON b.kos_id = k.id
                ORDER BY b.created_at DESC";
        $result = $conn->query($sql);
        
    } elseif ($user_id) {
        // USER: Ambil booking spesifik milik user_id
        $sql = "SELECT b.*, k.title AS kos_title, k.price AS kos_price 
                FROM bookings b
                JOIN kos k ON b.kos_id = k.id
                WHERE b.user_id = ?
                ORDER BY b.created_at DESC";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
    } else {
        http_response_code(400);
        echo json_encode(["message" => "ID Pengguna atau Admin wajib disertakan."]);
        goto cleanup;
    }

    // Memproses Hasil Query
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['total_price'] = (float)$row['total_price']; // Format harga
            $bookings_array[] = $row;
        }
        http_response_code(200);
        echo json_encode($bookings_array);
    } else {
        http_response_code(404);
        echo json_encode(["message" => "Riwayat pemesanan tidak ditemukan."]);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'PATCH') {
    // --- LOGIC: UPDATE BOOKING STATUS (Oleh Admin) ---
    
    $admin_id = $_GET['admin_id'] ?? null;
    $booking_id = $_GET['id'] ?? null;
    
    // 1. Cek Otorisasi
    checkAdminRole($conn, $admin_id); 

    if (!$booking_id) {
        http_response_code(400);
        echo json_encode(["message" => "ID Booking wajib disertakan untuk UPDATE."]);
        goto cleanup;
    }

    $data = json_decode(file_get_contents("php://input"));
    $new_status = $data->status ?? null;
    
    if (empty($new_status)) {
        http_response_code(400);
        echo json_encode(["message" => "Status baru wajib diisi."]);
        goto cleanup;
    }

    // Cek apakah status valid
    $valid_statuses = ['pending', 'confirmed', 'rejected', 'finished'];
    if (!in_array($new_status, $valid_statuses)) {
        http_response_code(400);
        echo json_encode(["message" => "Status tidak valid. Gunakan: " . implode(', ', $valid_statuses)]);
        goto cleanup;
    }
    
    // 2. Query UPDATE
    $sql = "UPDATE bookings SET status = ?, admin_notes = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    // Ambil catatan admin jika ada
    $admin_notes = $data->admin_notes ?? null; 
    
    $stmt->bind_param("ssi", $new_status, $admin_notes, $booking_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            http_response_code(200);
            echo json_encode(["message" => "Status pemesanan ID $booking_id berhasil diperbarui menjadi '$new_status'."]);
        } else {
            http_response_code(200);
            echo json_encode(["message" => "Status pemesanan ID $booking_id tidak berubah atau ID tidak ditemukan."]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Gagal memperbarui status pemesanan."]);
    }
    $stmt->close();

} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // --- LOGIC: DELETE BOOKING (Oleh Admin) ---
    
    $admin_id = $_GET['admin_id'] ?? null;
    $booking_id = $_GET['id'] ?? null;
    
    // 1. Cek Otorisasi Admin
    checkAdminRole($conn, $admin_id); 

    if (!$booking_id) {
        http_response_code(400);
        echo json_encode(["message" => "ID Booking wajib disertakan untuk DELETE."]);
        goto cleanup;
    }

    // 2. Query DELETE
    $sql = "DELETE FROM bookings WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $booking_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            http_response_code(200);
            echo json_encode(["message" => "Pemesanan ID $booking_id berhasil dihapus."]);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Pemesanan ID $booking_id tidak ditemukan."]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Gagal menghapus pemesanan.", "error" => $stmt->error]);
    }
    $stmt->close();

} else {
    // Metode HTTP tidak diizinkan
    http_response_code(405);
    echo json_encode(["message" => "Metode HTTP tidak diizinkan."]);
}

cleanup:
$conn->close();
?>
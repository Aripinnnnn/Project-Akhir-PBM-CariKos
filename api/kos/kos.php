<?php
// api/kos.php
// Menangani GET semua data kos dan GET detail kos berdasarkan ID

include_once '../db_config.php'; 

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); 
    echo json_encode(["message" => "Metode tidak diizinkan."]);
    exit();
}

// Cek apakah ada parameter 'id' di URL
if (isset($_GET['id'])) {
    // --- LOGIC DETAIL KOS (DENGAN ID) ---
    $kos_id = $_GET['id'];
    
    // Query yang mengambil SEMUA detail
    $sql = "SELECT id, title, type, price, location, address, description, image_url FROM kos WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $kos_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $kos_item = $result->fetch_assoc();
        
        // Konversi tipe data untuk respons JSON
        $kos_item['id'] = (int)$kos_item['id'];
        $kos_item['price'] = (float)$kos_item['price'];
        
        http_response_code(200);
        // Penting: Mengembalikan OBJEK tunggal (bukan array)
        echo json_encode($kos_item); 
    } else {
        http_response_code(404);
        echo json_encode(["message" => "Kos ID $kos_id tidak ditemukan."]);
    }

    $stmt->close();
    
} else {
    // --- LOGIC DAFTAR KOS (TANPA ID) ---
    $sql = "SELECT id, title, type, price, location, address, description, image_url FROM kos ORDER BY created_at DESC";
    $result = $conn->query($sql);

    $kos_array = array();

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $kos_item = array(
                "id" => $row['id'], 
                "title" => $row['title'],
                "type" => $row['type'],
                "price" => (float)$row['price'], 
                "location" => $row['location'],
                "address" => $row['address'],      
                "description" => $row['description'], 
                "image_url" => $row['image_url']
            );
            array_push($kos_array, $kos_item);
        }
        
        http_response_code(200);
        echo json_encode($kos_array);
    } else {
        http_response_code(404); 
        echo json_encode(array("message" => "Tidak ada data kos ditemukan."));
    }
}

$conn->close();
?>
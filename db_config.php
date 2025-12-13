<?php
// db_config.php

// --- FIX: MATIKAN DISPLAY ERROR AGAR TIDAK MERUSAK JSON ---
// Ini mencegah PHP mencetak peringatan atau notice yang merusak format JSON
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
// --------------------------------------------------------

define('DB_SERVER', 'localhost');  
define('DB_USERNAME', 'root');    
define('DB_PASSWORD', '');        
define('DB_NAME', 'carikos');  

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    // Biarkan script yang memanggil (create.php) yang menangani error JSON
}

// TIDAK ADA TAG PENUTUP ?>
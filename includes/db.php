<?php
// includes/db.php

$servername = "localhost";
$username = "root"; // Tên người dùng XAMPP mặc định
$password = "";     // Mật khẩu XAMPP mặc định
$dbname = "military_quiz_db";

// Tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối CSDL thất bại: " . $conn->connect_error);
}

// Bắt đầu session để quản lý đăng nhập
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
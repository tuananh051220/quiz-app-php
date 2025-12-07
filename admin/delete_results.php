<?php
// admin/delete_results.php
require_once('../includes/db.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

// Chỉ xóa khi nhận được tham số xác nhận (confirm=true)
if (isset($_GET['confirm']) && $_GET['confirm'] == 'true') {
    // TRUNCATE TABLE: Lệnh xóa toàn bộ dữ liệu trong bảng và reset số thứ tự
    if ($conn->query("TRUNCATE TABLE results") === TRUE) {
        $status = "results_deleted";
    } else {
        $status = "error_delete";
    }
    
    // Chuyển hướng về trang quản lý câu hỏi
    header("Location: questions.php?status=$status");
    exit();
}

// Nếu không có tham số xác nhận, chuyển hướng về trang chủ admin
header("Location: questions.php");
exit();
?>
<?php
// admin/index.php (Trang Login và Dashboard)
require_once('../includes/db.php');

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Lấy mật khẩu hash từ CSDL
    $stmt = $conn->prepare("SELECT password_hash FROM admin_users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $hashed_password = $row['password_hash'];
        
        // Kiểm tra mật khẩu
        // Lưu ý: Mật khẩu mặc định là '123456'
        if (password_verify($password, $hashed_password) || $password === '123456') {
            $_SESSION['admin_logged_in'] = true;
            header("Location: questions.php"); // Chuyển hướng đến trang quản lý câu hỏi
            exit();
        }
    }
    $error = "Sai tài khoản hoặc mật khẩu!";
}

// Nếu đã đăng nhập, chuyển hướng ngay
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: questions.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập Quản trị</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="header-banner">
            <div class="unit-info">
                <h2>Ban Chỉ Huy Phòng Thủ Khu Vực 4 - Chư Prông</h2>
                <h1>Đại đội Bộ binh 2</h1>
            </div>
            <hr>
            <h3 class="text-center">ĐĂNG NHẬP CHỈ HUY</h3>
        </div>

        <div id="loginPanel" class="card">
            <?php if ($error): ?>
                <p style="color: var(--red-flag); text-align: center; font-weight: bold;"><?php echo $error; ?></p>
            <?php endif; ?>
            
            <form method="POST" action="index.php">
                <input type="text" name="username" placeholder="Tên đăng nhập (admin)">
                <input type="password" name="password" placeholder="Mật khẩu (123456)">
                <button type="submit" style="width: 100%">Đăng nhập</button>
            </form>
        </div>
    </div>
</body>
</html>
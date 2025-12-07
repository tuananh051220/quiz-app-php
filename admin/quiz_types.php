<?php
// admin/quiz_types.php - Quản lý các loại bài kiểm tra động
require_once('../includes/db.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$editing_type = null;

// --- XỬ LÝ GET (XÓA) ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Cảnh báo: Cần kiểm tra xem có câu hỏi nào đang dùng loại bài này không trước khi xóa
    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM questions WHERE quiz_type = (SELECT type_name FROM quiz_types WHERE id = ?)");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_row()[0];
    
    if ($check_result > 0) {
        header("Location: quiz_types.php?status=error_in_use");
        exit();
    }
    
    $stmt = $conn->prepare("DELETE FROM quiz_types WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: quiz_types.php?status=deleted");
    exit();
}

// --- XỬ LÝ POST (THÊM / SỬA) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['type_name'])) {
    $type_name = trim($_POST['type_name']);

    if (isset($_POST['type_id'])) {
        // CHỈNH SỬA
        $id = (int)$_POST['type_id'];
        $old_name = $_POST['old_type_name'];

        // Cập nhật tên trong bảng quiz_types
        $stmt = $conn->prepare("UPDATE quiz_types SET type_name = ? WHERE id = ?");
        $stmt->bind_param("si", $type_name, $id);
        $stmt->execute();

        // Cập nhật tên trong bảng questions để đồng bộ
        $update_questions = $conn->prepare("UPDATE questions SET quiz_type = ? WHERE quiz_type = ?");
        $update_questions->bind_param("ss", $type_name, $old_name);
        $update_questions->execute();

        $status = 'edited';
    } else {
        // THÊM MỚI
        $stmt = $conn->prepare("INSERT INTO quiz_types (type_name) VALUES (?)");
        $stmt->bind_param("s", $type_name);
        $stmt->execute();
        $status = 'added';
    }
    header("Location: quiz_types.php?status=$status");
    exit();
}

// --- LOAD DỮ LIỆU ĐỂ HIỂN THỊ ---
$types_result = $conn->query("SELECT * FROM quiz_types ORDER BY id ASC");
$quiz_types = $types_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Loại Bài kiểm tra</title>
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
            <h3 class="text-center">QUẢN LÝ LOẠI BÀI KIỂM TRA</h3>
            <div style="text-align: right; margin-top: 10px;">
                <a href="questions.php"><button class="secondary" style="background: var(--army-green); margin-right: 10px;">Quản lý Câu hỏi</button></a>
                <a href="logout.php"><button style="background: var(--red-flag);">Đăng Xuất</button></a>
            </div>
        </div>
        <div style="text-align: right; margin-top: 10px; border-top: 1px solid #ccc; padding-top: 10px;">
    <a href="quiz_types.php">
        <button style="background: #e6b000; margin-right: 5px;">Quản lý Loại Bài</button>
    </a>
    
</div>
        <?php if (isset($_GET['status'])): 
            $status = $_GET['status'];
            $msg = [
                'added' => 'Đã thêm loại bài kiểm tra thành công!', 
                'edited' => 'Đã chỉnh sửa thành công!', 
                'deleted' => 'Đã xóa thành công!',
                'error_in_use' => 'LỖI: Không thể xóa vì loại bài kiểm tra này đang được sử dụng bởi các câu hỏi hiện có.'
            ];
            $style = strpos($status, 'error') !== false ? 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;' : 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;';
        ?>
            <div style="<?php echo $style; ?> padding: 10px; margin-bottom: 15px;">
                <?php echo $msg[$status] ?? 'Thao tác thành công!'; ?>
            </div>
        <?php endif; ?>

        <div class="card" style="background: #eef5e6; margin-bottom: 20px;">
            <h4><?php echo isset($_GET['edit']) ? 'CHỈNH SỬA LOẠI BÀI:' . $editing_type['type_name'] : '+ THÊM LOẠI BÀI KIỂM TRA MỚI'; ?></h4>
            <form method="POST" action="quiz_types.php">
                <?php if (isset($_GET['edit'])): 
                    $id = (int)$_GET['edit'];
                    $stmt = $conn->prepare("SELECT * FROM quiz_types WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $editing_type = $stmt->get_result()->fetch_assoc();
                ?>
                    <input type="hidden" name="type_id" value="<?php echo $editing_type['id']; ?>">
                    <input type="hidden" name="old_type_name" value="<?php echo $editing_type['type_name']; ?>">
                <?php endif; ?>
                
                <label>Tên loại bài kiểm tra:</label>
                <input type="text" name="type_name" 
                       placeholder="Ví dụ: Nhận thức, Điều lệnh..." 
                       value="<?php echo $editing_type ? htmlspecialchars($editing_type['type_name']) : ''; ?>" 
                       required>

                <button type="submit" style="width: 100%;">
                    <?php echo $editing_type ? 'LƯU CHỈNH SỬA' : 'THÊM LOẠI BÀI MỚI'; ?>
                </button>
                <?php if ($editing_type): ?>
                    <a href="quiz_types.php" style="display: block; text-align: center; margin-top: 10px;">Hủy bỏ chỉnh sửa</a>
                <?php endif; ?>
            </form>
        </div>

        <h3 style="margin-bottom: 15px;">Danh sách Loại Bài kiểm tra (Tổng: <?php echo count($quiz_types); ?>)</h3>
        
        <?php foreach ($quiz_types as $type): ?>
            <div class="card" style="border-left: 5px solid var(--army-green); display: flex; justify-content: space-between; align-items: center;">
                <strong>ID #<?php echo $type['id']; ?>:</strong> 
                <span style="font-size: 1.2em; font-weight: bold;"><?php echo htmlspecialchars($type['type_name']); ?></span>
                
                <div>
                    <a href="quiz_types.php?edit=<?php echo $type['id']; ?>">
                        <button type="button" class="secondary" style="background: var(--army-light); padding: 5px 10px; margin-right: 10px;">Sửa</button>
                    </a>
                    <a href="quiz_types.php?delete=<?php echo $type['id']; ?>" 
                       onclick="return confirm('CẢNH BÁO: Xóa loại bài kiểm tra này?')" 
                       style="color: var(--red-flag); font-weight: bold;">[Xóa]</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
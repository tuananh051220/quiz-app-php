<?php
// admin/questions.php - Mã nguồn chuẩn đã tích hợp Quản lý Loại bài động và Điều hướng
require_once('../includes/db.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

// =========================================================
// LẤY DANH SÁCH LOẠI BÀI KIỂM TRA TỪ CSDL (ĐỘNG)
// =========================================================
$types_result = $conn->query("SELECT type_name FROM quiz_types ORDER BY id ASC");
$allowed_quiz_types = [];
if ($types_result) { 
    while($row = $types_result->fetch_assoc()) {
        $allowed_quiz_types[] = $row['type_name'];
    }
}
// Đảm bảo luôn có ít nhất một loại bài để tránh lỗi
if (empty($allowed_quiz_types)) {
    $allowed_quiz_types[] = 'Mặc định'; 
}
// =========================================================

$editing_question = null;

// --- Lọc theo loại bài kiểm tra ---
$current_quiz_type = $_GET['type'] ?? $allowed_quiz_types[0]; 

// 1. XỬ LÝ GET (FETCH DỮ LIỆU CẦN CHỈNH SỬA)
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM questions WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $editing_question = $result->fetch_assoc();
        // Cập nhật loại bài kiểm tra hiện tại theo câu hỏi đang chỉnh sửa
        $current_quiz_type = $editing_question['quiz_type'];
    }
}

// 2. XỬ LÝ GET (XÓA ĐƠN LẺ)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: questions.php?status=deleted&type=$current_quiz_type");
    exit();
}

// 3. XỬ LÝ POST (THÊM, CHỈNH SỬA, XÓA HÀNG LOẠT)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- Xử lý XÓA HÀNG LOẠT ---
    if (isset($_POST['action']) && $_POST['action'] == 'delete_batch' && !empty($_POST['selected_ids'])) {
        $ids = $_POST['selected_ids'];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        $stmt = $conn->prepare("DELETE FROM questions WHERE id IN ($placeholders)");
        $types = str_repeat('i', count($ids));
        // Sử dụng call_user_func_array để bind_param với mảng tham số động
        $params = array_merge([$types], $ids);
        call_user_func_array([$stmt, 'bind_param'], $params);
        
        $stmt->execute();
        header("Location: questions.php?status=deleted&type=$current_quiz_type");
        exit();
    }

    // --- Xử lý THÊM / CHỈNH SỬA ---
    if (isset($_POST['action']) && ($_POST['action'] == 'add' || $_POST['action'] == 'edit')) {
        $q = $_POST;
        $time_minutes = (int)$q['time_minutes'];
        $correct_option = strtoupper($q['correct_option']);
        $quiz_type = $q['quiz_type']; // Loại bài kiểm tra
        $current_quiz_type = $quiz_type; // Cập nhật lại loại hiện tại

        if ($_POST['action'] == 'add') {
            // THÊM MỚI
            $stmt = $conn->prepare("INSERT INTO questions (question_text, option_a, option_b, option_c, option_d, correct_option, quiz_type, time_minutes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssi", 
                $q['question_text'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $correct_option, $quiz_type, $time_minutes);
            $stmt->execute();
            $status = 'added';

        } elseif ($_POST['action'] == 'edit' && isset($q['question_id'])) {
            // CHỈNH SỬA
            $id = (int)$q['question_id'];
            $stmt = $conn->prepare("UPDATE questions SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, quiz_type=?, time_minutes=? WHERE id=?");
            $stmt->bind_param("sssssssii", 
                $q['question_text'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $correct_option, $quiz_type, $time_minutes, $id);
            $stmt->execute();
            $status = 'edited';
        }

        // Cập nhật tất cả các câu hỏi cùng loại với thời gian mới (để đồng bộ)
        $conn->query("UPDATE questions SET time_minutes = $time_minutes WHERE quiz_type = '$current_quiz_type'");
        
        header("Location: questions.php?status=$status&type=$current_quiz_type");
        exit();
    }
}

// 4. LOAD DỮ LIỆU ĐỂ HIỂN THỊ (Thêm điều kiện WHERE dựa trên $current_quiz_type)
$questions = [];
$time_minutes = 15;
if (in_array($current_quiz_type, $allowed_quiz_types)) {
    $stmt = $conn->prepare("SELECT * FROM questions WHERE quiz_type = ? ORDER BY id DESC");
    $stmt->bind_param("s", $current_quiz_type);
    $stmt->execute();
    $result = $stmt->get_result();
    $questions = $result->fetch_all(MYSQLI_ASSOC);
    
    // Lấy thời gian làm bài mặc định cho loại bài kiểm tra hiện tại
    if (!empty($questions)) {
        $time_minutes = $questions[0]['time_minutes'];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Câu hỏi (<?php echo $current_quiz_type; ?>)</title>
    <link rel="stylesheet" href="../css/style.css">
    <script>
        function confirmBatchDelete() {
            return confirm("Đồng chí chắc chắn muốn xóa tất cả các câu hỏi đã chọn?");
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="header-banner">
            <div class="unit-info">
                <h2>Ban Chỉ Huy Phòng Thủ Khu Vực 4 - Chư Prông</h2>
                <h1>Đại đội Bộ binh 2</h1>
            </div>
            <hr>
            <h3 class="text-center">QUẢN LÝ CÂU HỎI VÀ CÀI ĐẶT (<?php echo strtoupper($current_quiz_type); ?>)</h3>
            
            <div style="text-align: right; margin-top: 10px; border-top: 1px solid #ccc; padding-top: 10px;">
                <a href="questions.php">
                    <button style="background: var(--army-green); margin-right: 5px;">Quản lý Câu hỏi</button>
                </a>
                <a href="results.php">
                    <button style="background: #333; margin-right: 5px;">Xem Kết Quả</button>
                </a>
                <a href="quiz_types.php">
                    <button style="background: #e6b000; margin-right: 5px;">Quản lý Loại Bài</button>
                </a>
                <button 
                    onclick="if(confirm('CẢNH BÁO: Thao tác này sẽ XÓA TOÀN BỘ dữ liệu bài làm (kết quả) của các chiến sĩ. Bạn có chắc chắn muốn tiếp tục không?')) { window.location.href='delete_results.php?confirm=true'; }" 
                    style="background: #e6b000; margin-right: 10px;"
                >
                    XÓA DỮ LIỆU BÀI LÀM
                </button>
                <a href="logout.php">
                    <button style="background: var(--red-flag); margin-left: 10px;">Đăng Xuất</button>
                </a>
            </div>
        </div>
        
        <?php if (isset($_GET['status'])): ?>
            <?php 
                $status = $_GET['status'];
                $msg = [
                    'added' => 'Đã thêm câu hỏi thành công!', 
                    'edited' => 'Đã chỉnh sửa thành công!', 
                    'deleted' => 'Đã xóa thành công!',
                    'results_deleted' => 'Đã XÓA TOÀN BỘ dữ liệu bài làm thành công!', 
                    'error_delete' => 'Lỗi: Không thể xóa dữ liệu bài làm!'
                ];
                $is_error = in_array($status, ['error_delete']);
                $style = $is_error ? 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;' : 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;';
            ?>
            <div style="<?php echo $style; ?> padding: 10px; margin-bottom: 15px;">
                <?php echo $msg[$status] ?? 'Thao tác thành công!'; ?>
            </div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 20px; text-align: center;">
            <p style="font-weight: bold; margin-bottom: 10px;">CHỌN LOẠI BÀI KIỂM TRA ĐỂ QUẢN LÝ:</p>
            <?php foreach ($allowed_quiz_types as $type): ?>
                <a href="questions.php?type=<?php echo $type; ?>">
                    <button style="background: <?php echo $current_quiz_type == $type ? 'var(--red-flag)' : '#ccc'; ?>; margin: 0 5px;">
                        <?php echo $type; ?>
                    </button>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card" style="background: #eef5e6; border: 2px dashed <?php echo $editing_question ? 'var(--red-flag)' : 'var(--army-green)'; ?>; margin-bottom: 20px;">
            <h4><?php echo $editing_question ? 'CHỈNH SỬA CÂU HỎI ID: ' . $editing_question['id'] : '+ Thêm câu hỏi mới'; ?></h4>
            <form method="POST" action="questions.php">
                <input type="hidden" name="action" value="<?php echo $editing_question ? 'edit' : 'add'; ?>">
                <input type="hidden" name="question_id" value="<?php echo $editing_question ? $editing_question['id'] : ''; ?>">

                <label>Loại bài kiểm tra:</label>
                <select name="quiz_type" style="width: auto; margin-bottom: 15px;">
                    <?php foreach ($allowed_quiz_types as $type): ?>
                        <option value="<?php echo $type; ?>" 
                            <?php 
                                $selected_type = $editing_question ? $editing_question['quiz_type'] : $current_quiz_type;
                                echo $selected_type == $type ? 'selected' : ''; 
                            ?>
                        >
                            <?php echo $type; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <label>Thời gian làm bài (phút):</label>
                <input type="number" name="time_minutes" value="<?php echo $editing_question ? $editing_question['time_minutes'] : $time_minutes; ?>" style="width: 100px; display: block; margin-bottom: 15px;" required>

                <textarea name="question_text" placeholder="Nội dung câu hỏi..." style="width: 100%; height: 80px; margin-bottom: 10px;" required><?php echo $editing_question ? htmlspecialchars($editing_question['question_text']) : ''; ?></textarea>
                <input type="text" name="option_a" placeholder="Phương án A" value="<?php echo $editing_question ? htmlspecialchars($editing_question['option_a']) : ''; ?>" required>
                <input type="text" name="option_b" placeholder="Phương án B" value="<?php echo $editing_question ? htmlspecialchars($editing_question['option_b']) : ''; ?>" required>
                <input type="text" name="option_c" placeholder="Phương án C" value="<?php echo $editing_question ? htmlspecialchars($editing_question['option_c']) : ''; ?>" required>
                <input type="text" name="option_d" placeholder="Phương án D" value="<?php echo $editing_question ? htmlspecialchars($editing_question['option_d']) : ''; ?>" required>
                
                <label>Đáp án đúng:</label>
                <select name="correct_option">
                    <?php 
                        $correct = $editing_question ? $editing_question['correct_option'] : 'A';
                        $options = ['A', 'B', 'C', 'D'];
                        foreach ($options as $opt) {
                            echo '<option value="'.$opt.'"'.($correct == $opt ? ' selected' : '').'>'.$opt.'</option>';
                        }
                    ?>
                </select>

                <button type="submit" style="width: 100%; background: <?php echo $editing_question ? 'var(--red-flag)' : 'var(--army-light)'; ?>;">
                    <?php echo $editing_question ? 'LƯU THAY ĐỔI' : 'LƯU CÂU HỎI MỚI'; ?>
                </button>
                <?php if ($editing_question): ?>
                    <a href="questions.php?type=<?php echo $current_quiz_type; ?>" style="display: block; text-align: center; margin-top: 10px;">Hủy bỏ chỉnh sửa</a>
                <?php endif; ?>
            </form>
        </div>

        <h3 style="display: inline-block;">Danh sách Câu hỏi (<?php echo $current_quiz_type; ?> - Tổng: <?php echo count($questions); ?>)</h3>
        
        <form method="POST" action="questions.php" onsubmit="return confirmBatchDelete()">
            <input type="hidden" name="action" value="delete_batch">
            <input type="hidden" name="type" value="<?php echo $current_quiz_type; ?>">
            
            <?php if (count($questions) > 0): ?>
            <button type="submit" style="float: right; background: #dc3545; padding: 8px 15px;">XÓA CÁC MỤC ĐÃ CHỌN</button>
            <?php endif; ?>
            <div style="clear: both;"></div>

            <?php foreach ($questions as $q): ?>
                <div class="card" style="border-left: 5px solid var(--army-green); display: flex; align-items: center;">
                    <input type="checkbox" name="selected_ids[]" value="<?php echo $q['id']; ?>" style="width: 20px; height: 20px; margin-right: 15px; display: inline-block;">
                    <div style="flex-grow: 1;">
                        <strong>ID #<?php echo $q['id']; ?>:</strong> <?php echo htmlspecialchars($q['question_text']); ?> <br>
                        <small>ĐÚNG: **<?php echo $q['correct_option']; ?>** | Loại: **<?php echo $q['quiz_type']; ?>**</small>
                    </div>
                    <a href="questions.php?edit=<?php echo $q['id']; ?>"><button type="button" class="secondary" style="background: var(--army-light); padding: 5px 10px; margin-right: 10px;">Sửa</button></a>
                    <a href="questions.php?delete=<?php echo $q['id']; ?>&type=<?php echo $current_quiz_type; ?>" onclick="return confirm('Đồng chí chắc chắn muốn xóa câu hỏi này?')" style="color: var(--red-flag); font-weight: bold;">[Xóa]</a>
                </div>
            <?php endforeach; ?>

            <?php if (empty($questions)): ?>
                <div class="card text-center" style="color: var(--red-flag);">
                    Chưa có câu hỏi nào cho loại bài kiểm tra **<?php echo $current_quiz_type; ?>**.
                </div>
            <?php endif; ?>
        </form>
    </div>
</body>
</html>
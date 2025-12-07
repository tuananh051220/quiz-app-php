<?php
// admin/results.php - ĐÃ BỎ CỘT UNIT
require_once('../includes/db.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}
// Xử lý xóa kết quả đơn lẻ
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM results WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: results.php?status=deleted");
    exit();
}
// XỬ LÝ XÓA TẤT CẢ DỮ LIỆU BÀI LÀM
if (isset($_GET['delete_all']) && $_GET['delete_all'] == 'confirm') {
    $conn->query("TRUNCATE TABLE results");
    header("Location: results.php?status=results_deleted");
    exit();
}
// === LOGIC BỘ LỌC THEO LOẠI BÀI THI ===
$quiz_type_result = $conn->query("SELECT DISTINCT quiz_type FROM results ORDER BY quiz_type");
$available_quiz_types = [];
if ($quiz_type_result) {
    while ($row = $quiz_type_result->fetch_assoc()) {
        $available_quiz_types[] = $row['quiz_type'];
    }
}
$filter_type = $_GET['filter_type'] ?? 'all'; 
$where_clause = "";
if ($filter_type !== 'all' && in_array($filter_type, $available_quiz_types)) {
    $where_clause = " WHERE quiz_type = '{$conn->real_escape_string($filter_type)}'";
}
// TRUY VẤN DỮ LIỆU CHÍNH (ĐÃ BỎ cột unit)
$query = "SELECT 
    id, 
    user_name AS name, 
    user_rank AS rank, 
    score AS raw_score, 
    final_score_10, 
    total_questions AS total, 
    quiz_type, 
    exam_date AS created_at 
FROM results {$where_clause} 
ORDER BY exam_date DESC"; 
$result = $conn->query($query);
// =========================================================================
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xem Kết Quả Kiểm Tra</title>
    <link rel="stylesheet" href="../css/style.css">
    <script>
        function filterResults() {
            var selectedType = document.getElementById('quiz_filter').value;
            if (selectedType === 'all') {
                window.location.href = 'results.php';
            } else {
                window.location.href = 'results.php?filter_type=' + encodeURIComponent(selectedType);
            }
        }
    </script>
    <style>
        .header-banner {
            background: var(--dark-green);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-banner">
            <div class="unit-info">
                <h2>Ban Chỉ Huy Phòng Thủ Khu Vực 4 - Chư Prông</h2>
                <h1>Đại đội Bộ binh 2</h1>
            </div>
            <hr>
            <h3 class="text-center" style="color: white;">XEM KẾT QUẢ KIỂM TRA</h3>
            
            <div style="text-align: right; margin-top: 10px; border-top: 1px solid #777; padding-top: 10px;">
                <a href="questions.php" style="display: inline-block; margin-right: 5px;"><button style="background: var(--army-green);">Quản lý Câu hỏi</button></a>
                <a href="results.php" style="display: inline-block; margin-right: 5px;"><button style="background: #333;">Xem Kết Quả</button></a>
                <a href="quiz_types.php" style="display: inline-block; margin-right: 5px;"><button style="background: #e6b000;">Quản lý Loại Bài</button></a>
                <a href="results.php?delete_all=confirm" onclick="return confirm('CẢNH BÁO: Thao tác này sẽ XÓA TOÀN BỘ dữ liệu bài làm (kết quả) của các chiến sĩ. Bạn có chắc chắn muốn tiếp tục không?')" style="display: inline-block; margin-right: 10px;">
                    <button style="background: #dc3545;">XÓA DỮ LIỆU BÀI LÀM</button>
                </a>
                <a href="logout.php" style="display: inline-block;"><button style="background: var(--red-flag); margin-left: 10px;">Đăng Xuất</button></a>
            </div>
        </div>

        <div style="margin: 20px 0; padding: 15px; background-color: #f0f0f0; border-radius: 5px;">
            <label for="quiz_filter" style="font-weight: bold; margin-right: 10px;">Lọc Kết Quả theo Bài Thi:</label>
            <select id="quiz_filter" onchange="filterResults()" style="padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>-- Xem Tất Cả Bài Thi --</option>
                <?php foreach ($available_quiz_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>" 
                            <?php echo $filter_type === $type ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <table border="1" style="width: 100%; border-collapse: collapse; text-align: center;">
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Thời gian</th>
                    <th>Họ và tên</th>
                    <th>Cấp bậc / Chức vụ</th>
                    <th>Loại Bài</th> 
                    <th>Điểm số</th> 
                    <th>Xóa</th>
                </tr>
            </thead>
            <tbody>
                <?php $stt = 1; if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $stt++; ?></td>
                        <td><?php echo date('d/m/Y H:i:s', strtotime($row['created_at'])); ?></td>
                        <td style="text-align: left; font-weight: bold;"><?php echo htmlspecialchars($row['name']); ?></td>
                        
                        <td style="text-align: left;"><?php echo htmlspecialchars($row['rank']); ?></td>
                        
                        <td style="font-weight: bold; color: #e6b000;"><?php echo htmlspecialchars($row['quiz_type']); ?></td>
                        
                        <td style="color: <?php echo (($row['final_score_10'] ?? 0) >= 8.0) ? 'var(--army-green)' : 'var(--red-flag)'; ?>; font-weight: bold;">
                            <?php echo number_format($row['final_score_10'] ?? 0.00, 2); ?> / 10
                            <div style="font-size: 0.8em; font-weight: normal; color: #555;">(<?php echo $row['raw_score']; ?> / <?php echo $row['total']; ?> câu đúng)</div>
                        </td>
                        <td><a href="results.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Xóa kết quả này?')">[Xóa]</a></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">Chưa có kết quả kiểm tra nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
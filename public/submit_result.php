<?php
// public/submit_result.php - ĐÃ SỬA LỖI LƯU ĐIỂM THẬP PHÂN (bind_param) & BỎ UNIT
require_once('../includes/db.php');

header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data) {
    // 1. Lấy dữ liệu từ Frontend gửi lên
    $name = $data['name'] ?? 'Ẩn danh';
    $rank = $data['rank'] ?? 'Chưa rõ';
    // $unit đã bị loại bỏ
    $rawScore = (int)($data['score'] ?? 0); // Số câu đúng
    // LẤY ĐIỂM THANG 10 (KHÔNG ÉP KIỂU, để nó là String hoặc Float)
    $finalScore10 = $data['final_score_10'] ?? 0.00; 
    $totalQuestions = (int)($data['total'] ?? 0); 
    $quiz_type = $data['quiz_type'] ?? 'Chưa xác định'; 

    // 2. Chuẩn bị câu lệnh INSERT (KHÔNG CÓ CỘT unit)
    // Cột: user_name, user_rank, score, final_score_10, total_questions, quiz_type, exam_date
    $stmt = $conn->prepare("INSERT INTO results (user_name, user_rank, score, final_score_10, total_questions, quiz_type, exam_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    
    // 3. Bind tham số: s s i s i s 
    // (name, rank, rawScore, finalScore10, totalQuestions, quiz_type)
    // Đã dùng 's' cho $finalScore10 để khắc phục lỗi thập phân
    if (!$stmt->bind_param("ssisis", $name, $rank, $rawScore, $finalScore10, $totalQuestions, $quiz_type)) { 
        error_log("Binding parameters failed: " . $stmt->error);
        echo json_encode(['success' => false, 'error' => 'Lỗi Bind Param: ' . $stmt->error]);
        exit();
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        error_log("DB Error: " . $conn->error);
        echo json_encode(['success' => false, 'error' => 'Lỗi SQL: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Không nhận được dữ liệu']);
}
$conn->close();
?>
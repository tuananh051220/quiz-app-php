<?php 
// public/index.php - Mã nguồn chuẩn đã tích hợp Chọn loại bài kiểm tra động
require_once('../includes/db.php'); 

// =========================================================
// LẤY DANH SÁCH LOẠI BÀI KIỂM TRA TỪ CSDL
// =========================================================
$types_result = $conn->query("SELECT type_name FROM quiz_types ORDER BY id ASC");
$allowed_quiz_types = [];
if ($types_result) {
    while($row = $types_result->fetch_assoc()) {
        $allowed_quiz_types[] = $row['type_name'];
    }
}
// =========================================================

// Khởi tạo các biến 
$questions = [];
$time_minutes = 15;
$current_quiz_type = ''; 

// Nếu người dùng đã chọn loại bài kiểm tra VÀ loại bài đó hợp lệ trong CSDL
if (isset($_GET['quiz_type']) && in_array($_GET['quiz_type'], $allowed_quiz_types)) {
    $current_quiz_type = $_GET['quiz_type'];
    
    // Lấy dữ liệu câu hỏi chỉ của loại bài đã chọn
    $stmt = $conn->prepare("SELECT * FROM questions WHERE quiz_type = ? ORDER BY id ASC");
    $stmt->bind_param("s", $current_quiz_type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $questions[] = $row;
            // Đặt thời gian làm bài theo câu hỏi đầu tiên tìm thấy
            if ($time_minutes === 15) { 
                $time_minutes = $row['time_minutes']; 
            }
        }
    }
}
$total_questions = count($questions);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kiểm tra Nhận thức - Đại đội Bộ binh 2</title>
    <link rel="stylesheet" href="../css/style.css">
    <script>
        // Truyền dữ liệu câu hỏi, thời gian và loại bài sang JavaScript
        const PHP_QUESTIONS = <?php echo json_encode($questions); ?>;
        const TIME_LIMIT_MINUTES = <?php echo $time_minutes; ?>;
        const QUIZ_TYPE = '<?php echo $current_quiz_type; ?>';
    </script>
</head>
<body>
    <div class="container">
        <div class="header-banner">
            <div class="unit-info">
                <h2>Ban Chỉ Huy Phòng Thủ Khu Vực 4 - Chư Prông</h2>
                <h1>Đại đội Bộ binh 2</h1>
            </div>
            <h2 style="text-align: center; color: var(--text-dark);">BÀI KIỂM TRA NHẬN THỨC CHÍNH TRỊ - QUÂN SỰ</h2>
        </div>

        <div id="welcomeScreen">
            <?php if (!isset($_GET['quiz_type'])): ?>
                <div class="card text-center" style="background: #eef5e6;">
                    <h3>CHỌN LOẠI BÀI KIỂM TRA</h3>
                    <?php if (empty($allowed_quiz_types)): ?>
                        <p style="color: var(--red-flag);">Chưa có loại bài kiểm tra nào được tạo. Vui lòng liên hệ Ban Chỉ huy.</p>
                    <?php else: ?>
                        <?php foreach ($allowed_quiz_types as $type): ?>
                            <a href="?quiz_type=<?php echo urlencode($type); ?>">
                                <button style="width: 100%; margin-bottom: 10px; background: var(--army-green);">BÀI KIỂM TRA <?php echo strtoupper($type); ?></button>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <form id="infoForm" class="card" style="background: #eef5e6;">
                    <h3 class="text-center">THÔNG TIN CHIẾN SĨ (<?php echo strtoupper($current_quiz_type); ?>)</h3>
                    <?php if ($total_questions == 0): ?>
                        <p style="color: var(--red-flag); text-align: center;">Chưa có câu hỏi nào cho bài kiểm tra **<?php echo $current_quiz_type; ?>**.</p>
                        <a href="index.php"><button type="button" style="width: 100%; background: #333;">Quay lại</button></a>
                    <?php else: ?>
                        <label>Họ và tên:</label>
                        <input type="text" id="uName" name="uName" placeholder="Nguyễn Văn A" required>
                        <label>Cấp bậc / Chức vụ:</label>
                        <input type="text" id="uRank" name="uRank" placeholder="Binh nhất / Chiến sĩ" required>
                        <button type="button" onclick="startExam()" style="background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; font-size: 1.1em; cursor: pointer;">BẮT ĐẦU KIỂM TRA</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>

        <div id="examScreen" class="hidden">
            <div style="overflow: hidden; margin-bottom: 15px; border-bottom: 1px solid #ccc; padding-bottom: 10px;">
                <span style="font-weight: bold; font-size: 18px;">Đồng chí: <span id="dispName" style="color: var(--army-green)"></span></span>
                <div class="timer-box" id="timer">00:00</div>
            </div>
            
            <div id="quizContainer"></div>
            
            <button id="submitBtn" onclick="submitExam()" class="hidden" style="width: 100%; margin-top: 20px; background: var(--red-flag);">KẾT THÚC VÀ NỘP BÀI</button>
        </div>

        <div id="resultScreen" class="hidden text-center">
            <h2 style="color: var(--army-green)">KẾT QUẢ KIỂM TRA</h2>
            <h1 style="font-size: 60px; color: var(--red-flag); margin: 20px 0;" id="finalScore"></h1>
            <p>Kết quả đã được lưu vào hệ thống.</p>
            
            <button onclick="window.location.href = 'index.php'" style="background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; font-size: 1.1em; cursor: pointer;">
                Kiểm tra Bài khác / Quay lại
            </button>
        </div>
    </div>

    <script>
        let questions = PHP_QUESTIONS;
        let timerInterval;
        let timeLeft;
        let userInfo = {};
        let currentQuestionIndex = 0;
        let userAnswers = {}; 

        function startExam() {
            const name = document.getElementById('uName').value;
            const rank = document.getElementById('uRank').value;
            
            if (!name || !rank) return alert("Đề nghị đồng chí nhập đầy đủ thông tin!");

            userInfo = { name, rank };
            document.getElementById('dispName').innerText = name;
            
            timeLeft = TIME_LIMIT_MINUTES * 60;
            
            document.getElementById('welcomeScreen').classList.add('hidden');
            document.getElementById('examScreen').classList.remove('hidden');

            currentQuestionIndex = 0;
            renderQuestion();
            startTimer();
        }

        function renderQuestion() {
            const container = document.getElementById('quizContainer');
            const submitBtn = document.getElementById('submitBtn');
            container.innerHTML = '';
            submitBtn.classList.add('hidden');

            if (currentQuestionIndex >= questions.length) {
                container.innerHTML = `<div class="card text-center"><h2>Đã hoàn thành bài kiểm tra ${QUIZ_TYPE}!</h2><p>Vui lòng nhấn nút Nộp bài để kết thúc kiểm tra.</p></div>`;
                submitBtn.classList.remove('hidden');
                return;
            }

            const q = questions[currentQuestionIndex];
            const qIndex = currentQuestionIndex + 1;
            
            const html = `
                <div class="card question-block" id="q-${q.id}">
                    <p style="font-weight: bold; font-size: 1.1em;">Bài ${QUIZ_TYPE} | Câu ${qIndex} / ${questions.length}: ${q.question_text}</p>
                    <div class="options-group">
                        <label class="option-label" data-value="A">
                            <input type="radio" name="q${q.id}" value="A" onclick="handleAnswerSelection(this, ${q.id}, 'A')"> 
                            <span class="option-text">A. ${q.option_a}</span>
                        </label>
                        <label class="option-label" data-value="B">
                            <input type="radio" name="q${q.id}" value="B" onclick="handleAnswerSelection(this, ${q.id}, 'B')"> 
                            <span class="option-text">B. ${q.option_b}</span>
                        </label>
                        <label class="option-label" data-value="C">
                            <input type="radio" name="q${q.id}" value="C" onclick="handleAnswerSelection(this, ${q.id}, 'C')"> 
                            <span class="option-text">C. ${q.option_c}</span>
                        </label>
                        <label class="option-label" data-value="D">
                            <input type="radio" name="q${q.id}" value="D" onclick="handleAnswerSelection(this, ${q.id}, 'D')"> 
                            <span class="option-text">D. ${q.option_d}</span>
                        </label>
                    </div>
                </div>
            `;
            container.innerHTML = html;
        }

        function handleAnswerSelection(radioElement, questionId, selectedOption) {
    const label = radioElement.closest('.option-label');
    label.classList.add('selected-answer-temp'); 
    
    userAnswers[questionId] = selectedOption;
    
    const labels = document.querySelectorAll('.option-label');
    labels.forEach(l => {
        l.style.pointerEvents = 'none'; // Vô hiệu hóa click sau khi chọn
    });

    const currentBlock = document.getElementById('quizContainer').querySelector('.question-block');
    
    if (currentBlock) {
        // Bước 1: Kích hoạt hiệu ứng mờ dần (fade-out) cho câu hỏi hiện tại
        currentBlock.classList.add('fade-out');
        
        // Bước 2: Chờ 300ms (phù hợp với thời gian transition) trước khi chuyển câu hỏi
        setTimeout(() => {
            currentQuestionIndex++;
            renderQuestion(); // Tải nội dung câu hỏi mới
            
            // Bước 3: Kích hoạt hiệu ứng mờ vào (fade-in) cho câu hỏi mới
            const newBlock = document.getElementById('quizContainer').querySelector('.question-block');
            if (newBlock) {
                newBlock.classList.add('fade-in'); 
                
                // Đảm bảo khối này hiển thị (opacity: 1)
                newBlock.style.opacity = '1';
                
                // Loại bỏ lớp fade-in sau 300ms để nó sẵn sàng cho lần chuyển tiếp sau
                setTimeout(() => {
                    newBlock.classList.remove('fade-in');
                }, 300); 
            }
        }, 300); 
    } else {
        // Fallback: Nếu không tìm thấy khối, chuyển câu hỏi ngay lập tức
        currentQuestionIndex++;
        renderQuestion();
    }
}
// ...
        
        function startTimer() {
            const timerEl = document.getElementById('timer');
            timerInterval = setInterval(() => {
                let m = Math.floor(timeLeft / 60);
                let s = timeLeft % 60;
                timerEl.innerText = `${m < 10 ? '0'+m : m}:${s < 10 ? '0'+s : s}`;
                
                if(timeLeft <= 0) {
                    clearInterval(timerInterval);
                    alert("Hết giờ làm bài!");
                    submitExam(true); 
                }
                timeLeft--;
            }, 1000);
        }

        async function submitExam(timeout = false) {
    clearInterval(timerInterval);
    
    if (!timeout && !confirm("Đồng chí chắc chắn muốn nộp bài?")) {
        startTimer();
        return;
    }

    let score = 0; // Số câu trả lời đúng (raw score)
    const totalQuestions = questions.length; // Tổng số câu hỏi
    
    // 1. Tính số câu đúng
    questions.forEach(q => {
        if (userAnswers[q.id] && userAnswers[q.id] === q.correct_option) {
            score++;
        }
    });

    // ===================================================
    // BẮT ĐẦU KHỐI TÍNH ĐIỂM TỶ LỆ MỚI
    // ===================================================

    // Tính điểm TỶ LỆ: (Số câu đúng / Tổng số câu) * 10
    let finalScore10 = (score / totalQuestions) * 10; 

    // Làm tròn điểm đến 2 chữ số thập phân (Ví dụ: 8.76)
    finalScore10 = Math.round(finalScore10 * 100) / 100;

    // ===================================================
    // KẾT THÚC KHỐI TÍNH ĐIỂM TỶ LỆ MỚI
    // ===================================================


    // 2. Gửi kết quả đến submit_result.php để lưu vào CSDL
    const res = await fetch('submit_result.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            name: userInfo.name,
            rank: userInfo.rank,
            unit: userInfo.unit, // Gửi Đơn vị
            score: score, // Gửi số câu đúng (raw score)
            final_score_10: finalScore10, // Gửi Điểm thang 10
            total: totalQuestions,
            quiz_type: QUIZ_TYPE 
        })
    });
    
    // 3. Hiển thị kết quả
    document.getElementById('examScreen').classList.add('hidden');
    document.getElementById('resultScreen').classList.remove('hidden');
    
    // HIỂN THỊ KẾT QUẢ TRÊN THANG 10
    document.getElementById('finalScore').innerText = `${finalScore10} điểm (${score}/${totalQuestions} câu đúng)`;
}
    </script>
</body>
</html>
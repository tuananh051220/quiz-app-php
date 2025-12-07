-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 07, 2025 lúc 02:57 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `military_quiz_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Đang đổ dữ liệu cho bảng `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password_hash`) VALUES
(1, 'admin', '$2y$10$92hA/uD9oZ4tQvJg6t1HhO4Fm9XG5Z7N6J2F8H0A1C');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) NOT NULL,
  `option_b` varchar(255) NOT NULL,
  `option_c` varchar(255) NOT NULL,
  `option_d` varchar(255) NOT NULL,
  `correct_option` char(1) NOT NULL,
  `quiz_type` varchar(50) DEFAULT 'Quân sự',
  `time_minutes` int(11) DEFAULT 15
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Đang đổ dữ liệu cho bảng `questions`
--

INSERT INTO `questions` (`id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `quiz_type`, `time_minutes`) VALUES
(6, '1. Vì sao giữ vững sự lãnh đạo của Đảng đối với Quân đội là nguyên tắc sống còn?', 'Vì để thống nhất quản lý tài chính', 'Vì để tăng năng suất lao động', 'Vì bảo đảm quân đội tuyệt đối trung thành với Tổ quốc, Nhân dân và Đảng', 'Vì thuận lợi cho huấn luyện kỹ thuật', 'C', 'Quân sự', 15),
(7, 'Để nâng cao “sức đề kháng” trước âm mưu phi chính trị hóa quân đội, cần làm gì?', 'Giảm thời gian học chính trị', 'Tăng cường giáo dục bản lĩnh chính trị, nâng cao nhận thức', 'Không sử dụng mạng xã hội', 'Chỉ tập trung vào huấn luyện chiến đấu', 'B', 'Quân sự', 15),
(8, '3. Vì sao xây dựng chính quy, rèn kỷ luật là nền tảng nâng cao sức mạnh chiến đấu?', 'Vì giúp bộ đội khỏe mạnh hơn', 'Vì tạo sự thống nhất, chặt chẽ và tăng hiệu quả chỉ huy', 'Vì giảm chi phí hoạt động', 'Vì giúp đơn vị đẹp mắt hơn', 'B', 'Quân sự', 15),
(9, 'Phẩm chất “Trung thành – Dũng cảm – Tự giác – Kỷ luật” thể hiện rõ nhất ở đâu?', 'Trong vui chơi và giải trí', 'Trong quan hệ đồng chí, đồng đội', 'Trong chấp hành nhiệm vụ, huấn luyện, SSCĐ', 'Trong nghỉ phép tại địa phương', 'C', 'Quân sự', 15),
(10, 'Vì sao vi phạm kỷ luật nhỏ cũng ảnh hưởng đến đơn vị?', 'Vì dễ bị cấp trên khiển trách', 'Vì có thể gây mất an toàn, ảnh hưởng uy tín và sức mạnh tập thể', 'Vì làm mất thời gian tổ chức học tập', 'Vì gây khó khăn cho công tác tài chính', 'B', 'Quân sự', 15),
(11, 'Ý nghĩa của đoàn kết quân – dân trong nhiệm vụ bảo vệ Tổ quốc hiện nay?', 'Giúp đơn vị được hỗ trợ vật chất', 'Là cơ sở để xây dựng thế trận lòng dân vững chắc', 'Giúp bộ đội có nơi vui chơi', 'Là nhiệm vụ phụ trong công tác dân vận', 'B', 'Quân sự', 15),
(12, 'Thực hiện Chỉ thị 05 và Kết luận 01 trong đại đội bộ binh tập trung vào nội dung nào?', 'Học các bài hát về Bác', 'Nâng cao lễ tiết tác phong quân nhân', 'Học tập, làm theo phong cách nêu gương, dân chủ, quần chúng', 'Tổ chức các cuộc thi văn nghệ', 'C', 'Quân sự', 15),
(13, 'Trách nhiệm của quân nhân khi đấu tranh phản bác quan điểm sai trái trên mạng?', 'Không được sử dụng internet', 'Chỉ báo cáo chỉ huy, không được tham gia', 'Tham gia đăng tải, chia sẻ thông tin chính thống và phản bác sai trái', 'Chỉ theo dõi, không hành động', 'C', 'Quân sự', 15),
(14, 'Huấn luyện giỏi góp phần nâng cao bản lĩnh chính trị như thế nào?', 'Vì tạo cơ hội để nghỉ ngơi', 'Vì giúp bộ đội tự tin, vững vàng, sẵn sàng chiến đấu', 'Vì tăng kỹ năng thể thao', 'Vì giảm thời gian trực nhật', 'B', 'Quân sự', 15),
(16, 'hello', 'Vì để thống nhất quản lý tài chính', '2', '2', '1', 'A', 'Điều lệnh', 15);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `quiz_types`
--

CREATE TABLE `quiz_types` (
  `id` int(11) NOT NULL,
  `type_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Đang đổ dữ liệu cho bảng `quiz_types`
--

INSERT INTO `quiz_types` (`id`, `type_name`) VALUES
(4, 'chiến sĩ'),
(1, 'Quân sự'),
(3, 'Điều lệnh');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `user_name` varchar(100) NOT NULL,
  `user_rank` varchar(100) DEFAULT NULL,
  `unit` varchar(100) NOT NULL DEFAULT 'Đơn vị chưa rõ',
  `score` int(11) NOT NULL,
  `final_score_10` float(4,2) NOT NULL DEFAULT 0.00,
  `total` int(11) NOT NULL DEFAULT 0,
  `total_questions` int(11) NOT NULL,
  `exam_date` datetime DEFAULT current_timestamp(),
  `quiz_type` varchar(100) NOT NULL DEFAULT 'Chưa xác định'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Chỉ mục cho bảng `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `quiz_types`
--
ALTER TABLE `quiz_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- Chỉ mục cho bảng `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT cho bảng `quiz_types`
--
ALTER TABLE `quiz_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

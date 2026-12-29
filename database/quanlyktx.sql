-- Database: quanlyktx
-- Nang cap day du theo mau Case Study Phong tro / Ky tuc xa (PHP & MySQL - XAMPP)

CREATE DATABASE IF NOT EXISTS `quanlyktx`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `quanlyktx`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `contracts`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `room_images`;
DROP TABLE IF EXISTS `rented_reports`;
DROP TABLE IF EXISTS `contacts`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Bang tai khoan (Admin & Nguoi dung)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` VARCHAR(200) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `status` ENUM('active', 'locked') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bang phong tro / phong KTX (tin dang)
CREATE TABLE `rooms` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `room_code` VARCHAR(30) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `room_type` ENUM('Phòng trọ', 'Ký túc xá', 'Chung cư mini', 'Ở ghép') NOT NULL DEFAULT 'Phòng trọ',
  `gender_policy` ENUM('Nam', 'Nữ', 'Nam/Nữ') NOT NULL DEFAULT 'Nam/Nữ',
  `building` VARCHAR(80) NOT NULL DEFAULT 'Khu A',
  `floor` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `area` DECIMAL(5,1) NOT NULL DEFAULT 20.0,
  `capacity` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `price_per_month` INT UNSIGNED NOT NULL DEFAULT 1500000,
  `province` VARCHAR(80) NOT NULL DEFAULT 'Nghệ An',
  `address` VARCHAR(255) NOT NULL,
  `near_vinh_uni` TINYINT(1) NOT NULL DEFAULT 0,
  `distance_to_vinh_uni` VARCHAR(50) DEFAULT NULL,
  `amenities` TEXT DEFAULT NULL COMMENT 'Danh sach tien ich phan tach bang dau phay',
  `description` TEXT DEFAULT NULL,
  `status` ENUM('available', 'rented', 'full', 'maintenance') NOT NULL DEFAULT 'available',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `note` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_code` (`room_code`),
  KEY `idx_rooms_user` (`user_id`),
  KEY `idx_rooms_public` (`approval_status`, `is_hidden`, `status`),
  KEY `idx_rooms_price` (`price_per_month`),
  KEY `idx_rooms_vinh` (`near_vinh_uni`),
  KEY `idx_rooms_created` (`created_at`),
  CONSTRAINT `fk_rooms_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Bang nhieu anh cho mot tin phong
CREATE TABLE `room_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_room_images_room` (`room_id`),
  CONSTRAINT `fk_room_images_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bang binh luan 2 cap
CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `content` TEXT NOT NULL,
  `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_room` (`room_id`),
  KEY `idx_comments_parent` (`parent_id`),
  KEY `idx_comments_user` (`user_id`),
  CONSTRAINT `fk_comments_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bang lien he
CREATE TABLE `contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `subject` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('new', 'processed') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contacts_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5b. Bang bao cao phong da thue (user gui bao cao, admin cap nhat trang thai)
CREATE TABLE `rented_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'confirmed', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reports_room` (`room_id`),
  KEY `idx_reports_status` (`status`),
  CONSTRAINT `fk_reports_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bang sinh vien noi tru KTX
CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_code` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `gender` ENUM('Nam', 'Nữ') NOT NULL DEFAULT 'Nam',
  `dob` DATE DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `id_card` VARCHAR(20) DEFAULT NULL,
  `class_name` VARCHAR(80) DEFAULT NULL,
  `hometown` VARCHAR(120) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_code` (`student_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Bang hop dong thue phong KTX
CREATE TABLE `contracts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_code` VARCHAR(30) NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE DEFAULT NULL,
  `monthly_fee` INT UNSIGNED NOT NULL,
  `deposit` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'ended') NOT NULL DEFAULT 'active',
  `note` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contracts_code` (`contract_code`),
  KEY `idx_contracts_student` (`student_id`),
  KEY `idx_contracts_room` (`room_id`),
  KEY `idx_contracts_status` (`status`),
  CONSTRAINT `fk_contracts_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_contracts_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Bang hoa don tien phong & dien nuoc
CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_code` VARCHAR(30) NOT NULL,
  `contract_id` INT UNSIGNED NOT NULL,
  `billing_month` CHAR(7) NOT NULL COMMENT 'Dinh dang YYYY-MM',
  `room_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `electricity_old` INT UNSIGNED NOT NULL DEFAULT 0,
  `electricity_new` INT UNSIGNED NOT NULL DEFAULT 0,
  `electricity_price` INT UNSIGNED NOT NULL DEFAULT 3500,
  `water_old` INT UNSIGNED NOT NULL DEFAULT 0,
  `water_new` INT UNSIGNED NOT NULL DEFAULT 0,
  `water_price` INT UNSIGNED NOT NULL DEFAULT 15000,
  `total_amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
  `paid_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_code` (`invoice_code`),
  UNIQUE KEY `uq_invoices_contract_month` (`contract_id`, `billing_month`),
  KEY `idx_invoices_status` (`status`),
  CONSTRAINT `fk_invoices_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- DU LIEU MAU (SEED DATA)
-- Admin: admin / admin123
-- User:  chutro1 / 123456 , sinhvien1 / 123456
-- =========================================================
INSERT INTO `users` (`username`, `password_hash`, `full_name`, `email`, `phone`, `address`, `role`, `status`) VALUES
('admin', '$2y$10$GjxJKiuUpNY1WoDDs1cV3uSTNZqocptNtOdFcG5kqO456AcUFdw0e', 'Trần Trọng Trung', 'admin@ktxvinh.edu.vn', '0912000001', '182 Lê Duẩn, TP Vinh, Nghệ An', 'admin', 'active'),
('chutro1', '$2y$10$fgYd1K6ROAm7Xk1z05auP.iVXBLQH/8ZbIZcaSbzMaTbLKzoMTXjK', 'Phan Bá Quân', 'quan.pb@ktxvinh.edu.vn', '0912345678', 'Ngõ 12 Bạch Liêu, Bến Thủy, TP Vinh', 'user', 'active'),
('sinhvien1', '$2y$10$fgYd1K6ROAm7Xk1z05auP.iVXBLQH/8ZbIZcaSbzMaTbLKzoMTXjK', 'Nguyễn Văn Tân', 'tan.nv@ktxvinh.edu.vn', '0987654321', 'KTX Đại học Vinh, TP Vinh', 'user', 'active');

INSERT INTO `rooms` (
  `user_id`, `room_code`, `title`, `room_type`, `gender_policy`, `building`, `floor`, `area`, `capacity`,
  `price_per_month`, `province`, `address`, `near_vinh_uni`, `distance_to_vinh_uni`, `amenities`, `description`,
  `status`, `approval_status`, `is_hidden`, `views`, `note`, `created_at`
) VALUES
(1, 'KTX-D2-104', 'Phòng KTX Nam Dãy nhà số 2 ĐH Vinh (mới nâng cấp, có điều hòa)', 'Ký túc xá', 'Nam', 'KTX Dãy số 2', 1, 24.0, 4,
 600000, 'Nghệ An', '182 Lê Duẩn, phường Bến Thủy, TP Vinh, Nghệ An', 1, '120m',
 'Điều hòa, Wi-Fi, Chỗ để xe, An ninh 24/7',
 'Phòng thuộc Dãy KTX số 2 Trường Đại học Vinh vừa nâng cấp cuối năm 2025. Trang bị giường tầng chắc chắn, bàn học có giá sách, tủ đồ cá nhân, điều hòa và wifi khuôn viên.\n- Điện nước: tính theo công tơ phòng (điện 3.000đ/kWh, nước 15.000đ/m³).\n- An ninh: bảo vệ trực cổng 24/7, nhà xe sinh viên ngay dưới tầng 1.\n- Ưu tiên tân sinh viên và sinh viên chính quy đăng ký theo học kỳ.',
 'available', 'approved', 0, 286, 'Còn 3 suất trống', '2026-08-12 09:00:00'),

(1, 'KTX-D3-202', 'Phòng KTX Dịch vụ 2 người Dãy nhà số 3 ĐH Vinh đầy đủ tiện nghi', 'Ký túc xá', 'Nam', 'KTX Dãy số 3', 2, 22.0, 2,
 950000, 'Nghệ An', '182 Lê Duẩn, phường Bến Thủy, TP Vinh, Nghệ An', 1, '150m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Chỗ để xe, An ninh 24/7',
 'Phòng KTX dịch vụ dành cho 2 sinh viên ở Dãy nhà số 3 trong khuôn viên Trường Đại học Vinh. Không gian sáng thoáng, 2 giường gỗ đơn, 2 bàn học riêng, nhà vệ sinh khép kín có bình nóng lạnh.\n- Điện: 3.000đ/kWh, nước: 15.000đ/m³.\n- Phí vệ sinh & wifi: đã gộp trong phí dịch vụ nội trú.\n- Đi bộ chưa tới 3 phút ra giảng đường nhà A.',
 'full', 'approved', 0, 342, 'Phòng dịch vụ 2 giường', '2026-08-22 10:30:00'),

(2, 'PT-BL12', 'Phòng trọ khép kín có gác lửng ngõ 12 Bạch Liêu sát cổng ĐH Vinh', 'Phòng trọ', 'Nam/Nữ', 'Nhà trọ Bạch Liêu', 2, 22.0, 2,
 1800000, 'Nghệ An', 'Ngõ 12 đường Bạch Liêu, phường Bến Thủy, TP Vinh, Nghệ An', 1, '200m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Gác lửng, Chỗ để xe, Giờ giấc tự do',
 'Phòng trọ khép kín rộng 22m² có gác lửng ốp gỗ sạch sẽ, kệ bếp nấu ăn riêng có bồn rửa inox, nhà vệ sinh riêng.\n- Giá điện: 3.500đ/kWh (công tơ riêng), nước máy: 18.000đ/m³.\n- Wi-Fi tốc độ cao: 50.000đ/phòng/tháng, để xe tầng 1 miễn phí có camera.\n- Không chung chủ, khóa vân tay, giờ giấc tự do. Cọc 1 tháng.',
 'available', 'approved', 0, 465, 'Đi bộ 3 phút ra cổng chính', '2026-09-08 14:15:00'),

(2, 'PT-PH88', 'Phòng trọ sinh viên giá rẻ ngõ 88 đường Phượng Hoàng, Trung Đô', 'Phòng trọ', 'Nam/Nữ', 'Dãy trọ Phượng Hoàng', 1, 15.0, 2,
 1200000, 'Nghệ An', 'Ngõ 88 đường Phượng Hoàng, phường Trung Đô, TP Vinh, Nghệ An', 1, '450m',
 'Wi-Fi, Nóng lạnh, Chỗ để xe, Giờ giấc tự do',
 'Phòng trọ bình dân khép kín diện tích 15m², nền gạch men sạch sẽ, có sẵn giường đơn, bàn học nhỏ, quạt treo tường và bình nóng lạnh.\n- Điện: 3.500đ/kWh, nước khoán: 70.000đ/người/tháng.\n- Đường ngõ rộng xe máy tránh nhau thoải mái, gần chợ sinh viên và quán cơm bình dân.\n- Phù hợp 1–2 sinh viên cần phòng tiết kiệm chi phí.',
 'available', 'approved', 0, 219, 'Ngõ yên tĩnh, gần chợ ĐH Vinh', '2026-09-25 08:40:00'),

(1, 'KTX-D2-305', 'Phòng KTX Nữ 4 giường tầng 3 Dãy nhà số 2 ĐH Vinh, ban công thoáng', 'Ký túc xá', 'Nữ', 'KTX Dãy số 2', 3, 25.0, 4,
 600000, 'Nghệ An', '182 Lê Duẩn, phường Bến Thủy, TP Vinh, Nghệ An', 1, '140m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Chỗ để xe, An ninh 24/7',
 'Khu ký túc xá nữ riêng biệt tầng 3, hành lang sạch đẹp, có khu phơi đồ thoáng nắng và máy giặt chung.\n- Trang bị: 2 giường tầng, 4 bàn học, điều hòa 2 chiều, bình nóng lạnh.\n- Chi phí điện nước minh bạch theo chỉ số đồng hồ phòng chia đều.\n- Giờ đóng cổng nội trú 22h30 đảm bảo an toàn tuyệt đối.',
 'available', 'approved', 0, 298, 'Còn 3 suất nữ', '2026-10-10 11:20:00'),

(2, 'CCMN-LD210', 'Chung cư mini full nội thất ban công lớn mặt ngõ 210 Lê Duẩn', 'Chung cư mini', 'Nam/Nữ', 'Chung cư mini Lê Duẩn', 3, 30.0, 2,
 2900000, 'Nghệ An', '210 Lê Duẩn, phường Trung Đô, TP Vinh, Nghệ An', 1, '600m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Máy giặt, Tủ lạnh, Chỗ để xe, An ninh 24/7, Giờ giấc tự do',
 'Căn hộ mini 30m² full đồ chỉ việc xách vali vào ở: giường gỗ 1m6, tủ quần áo lớn, điều hòa inverter, tủ lạnh 130L, máy giặt, bàn làm việc và cửa kính ban công nhiều ánh sáng.\n- Điện: 3.500đ/kWh, nước: 20.000đ/m³, wifi + rác: 100.000đ/phòng.\n- Có thang máy, hầm để xe rộng, khóa cổng từ và camera các tầng.',
 'available', 'approved', 0, 534, 'Full nội thất, có thang máy', '2026-10-28 16:00:00'),

(2, 'OG-VTS68', 'Tìm 1 bạn nữ ở ghép phòng rộng 24m² đường Võ Thị Sáu, Trường Thi', 'Ở ghép', 'Nữ', 'Nhà trọ Võ Thị Sáu', 2, 24.0, 2,
 850000, 'Nghệ An', '68 Võ Thị Sáu, phường Trường Thi, TP Vinh, Nghệ An', 1, '850m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Máy giặt, Chỗ để xe, Giờ giấc tự do',
 'Hiện phòng đang có 1 bạn nữ sinh viên năm 3 Sư phạm ở, cần tìm thêm 1 bạn nữ gọn gàng, hòa đồng ở ghép để chia tiền phòng.\n- Phòng 24m² rất thoáng, sẵn 2 giường riêng, bàn học đôi, tủ quần áo, điều hòa và máy giặt chung.\n- Tiền phòng chia đôi: 850.000đ/người/tháng. Điện 3.500đ/kWh, nước 18.000đ/m³ chia theo thực tế.',
 'available', 'approved', 0, 184, 'Ưu tiên sinh viên nữ ĐH Vinh', '2026-11-12 19:10:00'),

(2, 'PT-NVT19', 'Phòng trọ khép kín mới xây ngõ 19 Nguyễn Văn Trỗi, Bến Thủy', 'Phòng trọ', 'Nam/Nữ', 'Nhà trọ Nguyễn Văn Trỗi', 2, 20.0, 2,
 1650000, 'Nghệ An', 'Ngõ 19 đường Nguyễn Văn Trỗi, phường Bến Thủy, TP Vinh, Nghệ An', 1, '350m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Gác lửng, Chỗ để xe, Giờ giấc tự do',
 'Nhà trọ mới sơn sửa sạch sẽ, phòng 20m² có gác lửng, cửa sổ thoáng mát hướng ra sân, bệ bếp lát đá hoa cương dễ vệ sinh.\n- Điện: 3.500đ/kWh, nước máy: 15.000đ/m³, wifi miễn phí.\n- Cách cổng phụ ĐH Vinh chỉ 350m, gần tiệm photo, siêu thị mini và bến xe buýt.',
 'available', 'approved', 0, 241, 'Miễn phí wifi, giờ giấc tự do', '2026-11-26 10:05:00'),

(2, 'PT-PKV42', 'Phòng trọ rộng 25m² có gác lửng & chỗ nấu ăn đường Phạm Kinh Vĩ', 'Phòng trọ', 'Nam/Nữ', 'Khu trọ Phạm Kinh Vĩ', 2, 25.0, 3,
 2100000, 'Nghệ An', '42 Phạm Kinh Vĩ, phường Bến Thủy, TP Vinh, Nghệ An', 1, '500m',
 'Điều hòa, Nóng lạnh, Wi-Fi, Gác lửng, Máy giặt, Chỗ để xe, An ninh 24/7, Giờ giấc tự do',
 'Phòng rộng 25m² phù hợp nhóm 2–3 sinh viên ở chung tiết kiệm chi phí. Gác lửng cao đứng thoải mái, có ban công phơi đồ riêng, sẵn điều hòa và nóng lạnh.\n- Điện: 3.500đ/kWh, nước: 18.000đ/m³, gửi xe tầng trệt rộng rãi.\n- Khu vực tập trung đông sinh viên ĐH Vinh, ăn uống và sinh hoạt rất thuận tiện.',
 'available', 'approved', 0, 173, 'Ở được tối đa 3 người', '2026-12-09 15:20:00'),

(2, 'CCMN-NVX25', 'Chung cư mini 28m² đường Nguyễn Viết Xuân, Hưng Dũng (chờ duyệt)', 'Chung cư mini', 'Nam/Nữ', 'Nhà trọ Hưng Dũng', 2, 28.0, 2,
 2600000, 'Nghệ An', '25 Nguyễn Viết Xuân, phường Hưng Dũng, TP Vinh, Nghệ An', 0, '2.8km',
 'Điều hòa, Nóng lạnh, Wi-Fi, Tủ lạnh, Chỗ để xe, Giờ giấc tự do',
 'Căn hộ mini 28m² khu dân cư văn minh gần Bệnh viện Đa khoa TP Vinh và công viên. Đường ô tô vào tận cửa, có sẵn giường tủ, điều hòa, tủ lạnh và bếp nhỏ.\n- Điện: 3.500đ/kWh, nước: 18.000đ/m³. Đặt cọc 1 tháng, hợp đồng tối thiểu 6 tháng.',
 'available', 'pending', 0, 15, 'Tin mới đăng chờ Admin duyệt', '2026-12-22 15:30:00');

INSERT INTO `room_images` (`room_id`, `image_path`, `is_primary`) VALUES
(1, 'assets/rooms/ktx_dorm_4.jpg', 1),
(1, 'assets/rooms/ktx_service_2.jpg', 0),
(2, 'assets/rooms/ktx_service_2.jpg', 1),
(2, 'assets/rooms/ktx_dorm_4.jpg', 0),
(3, 'assets/rooms/phongtro_gaclung.jpg', 1),
(3, 'assets/rooms/phongtro_binhdan.jpg', 0),
(4, 'assets/rooms/phongtro_binhdan.jpg', 1),
(4, 'assets/rooms/phongtro_gaclung.jpg', 0),
(5, 'assets/rooms/ktx_dorm_4.jpg', 1),
(5, 'assets/rooms/oghep_room.jpg', 0),
(6, 'assets/rooms/ccmn_fullnoithat.jpg', 1),
(6, 'assets/rooms/phongtro_gaclung.jpg', 0),
(7, 'assets/rooms/oghep_room.jpg', 1),
(7, 'assets/rooms/phongtro_binhdan.jpg', 0),
(8, 'assets/rooms/phongtro_gaclung.jpg', 1),
(8, 'assets/rooms/oghep_room.jpg', 0),
(9, 'assets/rooms/phongtro_gaclung.jpg', 1),
(9, 'assets/rooms/ccmn_fullnoithat.jpg', 0),
(10, 'assets/rooms/ccmn_fullnoithat.jpg', 1),
(10, 'assets/rooms/ktx_service_2.jpg', 0);

INSERT INTO `comments` (`room_id`, `user_id`, `parent_id`, `content`, `is_hidden`, `created_at`) VALUES
(3, 3, NULL, 'Phòng này tiền điện nước tính bao nhiêu một số vậy anh ơi?', 0, '2026-12-18 10:15:00'),
(3, 2, 1, 'Điện 3.500đ/kWh, nước 15.000đ/m³ theo đồng hồ riêng từng phòng em nhé!', 0, '2026-12-18 10:42:00'),
(1, 3, NULL, 'Phòng KTX A101 còn trống mấy suất nữa ạ?', 0, '2026-12-19 08:20:00'),
(1, 1, 3, 'Hiện phòng A101 đang có 1 bạn ở, còn trống 3 suất em có thể đăng ký ngay nhé.', 0, '2026-12-19 09:05:00');

INSERT INTO `contacts` (`full_name`, `email`, `phone`, `subject`, `message`, `status`, `created_at`) VALUES
('Lê Minh Khôi', 'khoi.lm@example.com', '0912888999', 'Hỏi thủ tục đăng ký nội trú KTX', 'Em là tân sinh viên K66 muốn hỏi hồ sơ đăng ký phòng KTX cần giấy tờ gì ạ?', 'new', '2026-12-19 14:20:00'),
('Nguyễn Thị Lan', 'lan.nt@example.com', '0988777666', 'Hỗ trợ duyệt tin đăng phòng trọ', 'Mình mới đăng tin phòng đường Phượng Hoàng, nhờ Admin xem duyệt giúp nhé.', 'processed', '2026-12-20 09:10:00');

INSERT INTO `students` (`student_code`, `full_name`, `gender`, `dob`, `phone`, `email`, `id_card`, `class_name`, `hometown`) VALUES
('SV2024001', 'Nguyễn Văn An', 'Nam', '2005-03-15', '0912345601', 'an.nv@example.edu.vn', '036205001234', 'CNTT-K65', 'Nghệ An'),
('SV2024002', 'Trần Minh Quân', 'Nam', '2005-07-22', '0912345602', 'quan.tm@example.edu.vn', '034205002345', 'CNTT-K65', 'Hà Tĩnh'),
('SV2024003', 'Lê Hoàng Nam', 'Nam', '2004-11-08', '0912345603', 'nam.lh@example.edu.vn', '040204003456', 'KTPM-K64', 'Nghệ An'),
('SV2024004', 'Phạm Thị Hương', 'Nữ', '2005-01-30', '0912345604', 'huong.pt@example.edu.vn', '030305004567', 'KT-K65', 'Thanh Hóa');

INSERT INTO `contracts` (`contract_code`, `student_id`, `room_id`, `start_date`, `end_date`, `monthly_fee`, `deposit`, `status`, `note`) VALUES
('HD-2026-001', 1, 2, '2026-09-01', '2027-06-30', 950000, 950000, 'active', 'Học kỳ 1 năm học 2026-2027'),
('HD-2026-002', 2, 2, '2026-09-01', '2027-06-30', 950000, 950000, 'active', 'Học kỳ 1 năm học 2026-2027'),
('HD-2026-003', 3, 1, '2026-09-05', '2027-06-30', 600000, 600000, 'active', 'Đã nộp đủ tiền cọc'),
('HD-2026-004', 4, 5, '2026-09-05', '2027-06-30', 600000, 600000, 'active', 'Đã nộp đủ tiền cọc');

INSERT INTO `invoices` (`invoice_code`, `contract_id`, `billing_month`, `room_fee`, `electricity_old`, `electricity_new`, `electricity_price`, `water_old`, `water_new`, `water_price`, `total_amount`, `status`, `paid_at`) VALUES
('BILL-202611-001', 1, '2026-11', 950000, 120, 145, 3500, 10, 13, 15000, 1082500, 'paid', '2026-11-08 09:30:00'),
('BILL-202612-001', 1, '2026-12', 950000, 145, 170, 3500, 13, 16, 15000, 1082500, 'unpaid', NULL),
('BILL-202612-003', 3, '2026-12', 600000, 80, 100, 3500, 5, 7, 15000, 700000, 'unpaid', NULL);

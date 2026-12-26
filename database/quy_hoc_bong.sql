-- Quỹ học bổng sinh viên – MySQL / MariaDB (XAMPP)
-- Cách import: phpMyAdmin → tab "Nhập" → chọn file này → Thực hiện.
-- LƯU Ý: file xóa và tạo lại các bảng, dữ liệu cũ trong CSDL quy_hoc_bong sẽ mất.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
CREATE DATABASE IF NOT EXISTS quy_hoc_bong CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quy_hoc_bong;

DROP TABLE IF EXISTS news_images, news, email_log, app_settings, donation_requests, applications, user_accounts, activity_log, awards, expenses, donations, students, programs, donors, admins;
DROP TABLE IF EXISTS don_tai_tro, khoan_chi, sinh_vien;   -- bảng của phiên bản cũ

-- Tài khoản quản trị. Cột password có thể sửa trực tiếp trong phpMyAdmin bằng mật khẩu thường;
-- hệ thống tự mã hóa (bcrypt) ở lần đăng nhập kế tiếp.
CREATE TABLE admins (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  full_name  VARCHAR(100) NOT NULL DEFAULT '',
  active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_login DATETIME     NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tài khoản người dùng (sinh viên): chỉ đăng nhập để nộp hồ sơ và xem kết quả; quản trị viên duyệt.
CREATE TABLE user_accounts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username     VARCHAR(50)  NOT NULL UNIQUE,
  password     VARCHAR(255) NOT NULL,
  full_name    VARCHAR(100) NOT NULL DEFAULT '',
  student_code VARCHAR(20)  NOT NULL DEFAULT '',
  faculty      VARCHAR(100) NOT NULL DEFAULT '',
  class_name   VARCHAR(50)  NOT NULL DEFAULT '',
  email        VARCHAR(150) NOT NULL DEFAULT '',
  avatar       VARCHAR(60)  NULL,
  active       TINYINT(1)   NOT NULL DEFAULT 1,
  last_login   DATETIME     NULL,
  notif_seen_at DATETIME    NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donors (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(20)  NOT NULL UNIQUE,
  name         VARCHAR(150) NOT NULL,
  contact      VARCHAR(150) NOT NULL DEFAULT '',
  sdt          VARCHAR(20)  NOT NULL DEFAULT '',
  email        VARCHAR(150) NOT NULL DEFAULT '',
  is_anonymous TINYINT(1)   NOT NULL DEFAULT 0,
  note         TEXT         NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE programs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(150) NOT NULL,
  program_year INT          NOT NULL,
  conditions   TEXT         NULL,
  start_date   DATE         NULL,
  end_date     DATE         NULL,
  budget       DECIMAL(15,0) NOT NULL DEFAULT 0,
  slots        INT UNSIGNED NOT NULL DEFAULT 0,
  status       ENUM('sap_trien_khai','dang_trien_khai','da_ket_thuc') NOT NULL DEFAULT 'dang_trien_khai'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donations (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  donor_id      INT UNSIGNED NOT NULL,
  program_id    INT UNSIGNED NULL,
  amount        DECIMAL(15,0) NOT NULL,
  received_date DATE         NOT NULL,
  content       VARCHAR(255) NOT NULL DEFAULT '',
  status        ENUM('cam_ket','da_nhan') NOT NULL DEFAULT 'da_nhan',
  KEY idx_don_date (received_date),
  CONSTRAINT fk_don_donor   FOREIGN KEY (donor_id)   REFERENCES donors(id)   ON DELETE RESTRICT,
  CONSTRAINT fk_don_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code       VARCHAR(20)  NOT NULL UNIQUE,
  name       VARCHAR(100) NOT NULL,
  faculty    VARCHAR(100) NOT NULL DEFAULT '',
  class_name VARCHAR(50)  NOT NULL DEFAULT '',
  email      VARCHAR(150) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE awards (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  program_id INT UNSIGNED NOT NULL,
  amount     DECIMAL(15,0) NOT NULL,
  award_date DATE         NOT NULL,
  status     ENUM('phe_duyet','da_chi') NOT NULL DEFAULT 'phe_duyet',
  UNIQUE KEY uq_award (student_id, program_id),
  CONSTRAINT fk_aw_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
  CONSTRAINT fk_aw_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expenses (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  program_id   INT UNSIGNED NULL,
  amount       DECIMAL(15,0) NOT NULL,
  expense_date DATE         NOT NULL,
  content      VARCHAR(255) NOT NULL,
  KEY idx_exp_date (expense_date),
  CONSTRAINT fk_exp_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hồ sơ xin học bổng do người dùng nộp; trạng thái do quản trị viên duyệt.
CREATE TABLE applications (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  program_id    INT UNSIGNED NOT NULL,
  gpa           DECIMAL(3,2) NOT NULL DEFAULT 0,
  conduct_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  situation     TEXT NOT NULL,
  reason        TEXT NULL,
  file_name     VARCHAR(150) NULL,
  file_path     VARCHAR(60)  NULL,
  status        ENUM('cho_duyet','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_duyet',
  admin_note    VARCHAR(500) NOT NULL DEFAULT '',
  reviewed_by   INT UNSIGNED NULL,
  reviewed_at   DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_app_user (user_id),
  KEY idx_app_status (status),
  CONSTRAINT fk_app_user    FOREIGN KEY (user_id)    REFERENCES user_accounts(id) ON DELETE CASCADE,
  CONSTRAINT fk_app_program FOREIGN KEY (program_id) REFERENCES programs(id)      ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thông tin tài trợ do người ngoài gửi từ trang công khai "Nhà tài trợ"; quản trị viên duyệt mới thành khoản tài trợ.
CREATE TABLE donation_requests (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sender_name     VARCHAR(100) NOT NULL,
  donor_name      VARCHAR(150) NOT NULL,
  contact         VARCHAR(150) NOT NULL DEFAULT '',
  sdt             VARCHAR(20)  NOT NULL DEFAULT '',
  email           VARCHAR(150) NOT NULL DEFAULT '',
  is_anonymous    TINYINT(1)   NOT NULL DEFAULT 0,
  program_id      INT UNSIGNED NULL,
  amount          DECIMAL(15,0) NOT NULL,
  received_date   DATE         NOT NULL,
  content         VARCHAR(255) NOT NULL DEFAULT '',
  donation_status ENUM('cam_ket','da_nhan') NOT NULL DEFAULT 'da_nhan',
  status          ENUM('cho_duyet','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_duyet',
  admin_note      VARCHAR(500) NOT NULL DEFAULT '',
  reviewed_by     INT UNSIGNED NULL,
  reviewed_at     DATETIME     NULL,
  donation_id     INT UNSIGNED NULL,
  ip              VARCHAR(45)  NOT NULL DEFAULT '',
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dr_status (status),
  KEY idx_dr_ip (ip, created_at),
  CONSTRAINT fk_dr_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cấu hình ứng dụng (tài khoản Gmail gửi thư...) và nhật ký gửi email
CREATE TABLE app_settings (
  k VARCHAR(50) NOT NULL PRIMARY KEY,
  v TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  to_email   VARCHAR(150) NOT NULL,
  subject    VARCHAR(200) NOT NULL,
  status     ENUM('sent','failed') NOT NULL,
  error      VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS recipient_photos;
CREATE TABLE recipient_photos (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  file_path  VARCHAR(60)  NOT NULL,
  caption    VARCHAR(200) NOT NULL DEFAULT '',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(200) NOT NULL,
  summary      VARCHAR(400) NOT NULL DEFAULT '',
  content      TEXT         NOT NULL,
  image_path   VARCHAR(60)  NULL,
  program_id   INT UNSIGNED NULL,
  published_at DATE         NOT NULL,
  is_published TINYINT(1)   NOT NULL DEFAULT 1,
  views        INT UNSIGNED NOT NULL DEFAULT 0,
  author_id    INT UNSIGNED NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_news_pub (is_published, published_at),
  CONSTRAINT fk_news_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  news_id    INT UNSIGNED NOT NULL,
  file_path  VARCHAR(60)  NOT NULL,
  caption    VARCHAR(200) NOT NULL DEFAULT '',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ni_news (news_id),
  CONSTRAINT fk_ni_news FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_log (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NULL,
  action     VARCHAR(30)  NOT NULL,
  table_name VARCHAR(40)  NOT NULL DEFAULT '',
  record_id  INT UNSIGNED NULL,
  detail     VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ===== Dữ liệu mẫu =====
INSERT INTO admins (id, username, password, full_name) VALUES (1, 'admin', 'admin123', 'Quản trị viên');

INSERT INTO donors (id, code, name, email, is_anonymous, note) VALUES
 (1, 'NTT001', 'Công ty TNHH An Phát', 'contact@anphat.example', 0, ''),
 (2, 'NTT002', 'Cựu sinh viên khóa 2010', 'alumni2010@example.com', 0, ''),
 (3, 'NTT003', 'Một mạnh thường quân', '', 1, '');

INSERT INTO programs (id, name, program_year, conditions, start_date, end_date, budget, slots, status) VALUES
 (1, 'Học bổng Vượt khó', 2025, 'Hoàn cảnh khó khăn, điểm rèn luyện từ 75 trở lên', '2025-09-01', '2026-06-30', 60000000, 6, 'da_ket_thuc'),
 (2, 'Học bổng Khuyến học', 2026, 'Điểm trung bình từ 3.2/4.0', '2026-09-01', '2027-06-30', 80000000, 8, 'dang_trien_khai');

-- Chưa có dữ liệu donations: số dư ban đầu = 0 đồng

INSERT INTO students (id, code, name, faculty, class_name, email) VALUES
 (1, '21110001', 'Nguyễn Văn An',  'Công nghệ thông tin', '21CTT1', 'an@example.com'),
 (2, '21110002', 'Trần Thị Bình',  'Kinh tế',             '21KT2',  'binh@example.com'),
 (3, '22110003', 'Lê Hoàng Cường', 'Công nghệ thông tin', '22CTT2', 'cuong@example.com'),
 (4, '22110004', 'Phạm Minh Dung', 'Ngoại ngữ',           '22NN1',  'dung@example.com');

-- Danh sách nhận học bổng để trống
INSERT INTO app_settings (k, v) VALUES ('awards_backfill', '1') ON DUPLICATE KEY UPDATE v = '1';

-- Chưa có dữ liệu expenses: số dư ban đầu = 0 đồng

-- Tài khoản người dùng mẫu (mật khẩu tự mã hóa ở lần đăng nhập đầu) và một hồ sơ chờ duyệt
INSERT INTO user_accounts (id, username, password, full_name, student_code, faculty, class_name, email) VALUES
 (1, 'sinhvien01', 'sinhvien123', 'Võ Thanh Hà', '23110005', 'Công nghệ thông tin', '23CTT1', 'ha@example.com');

INSERT INTO applications (id, user_id, program_id, gpa, conduct_score, situation, reason, status) VALUES
 (1, 1, 2, 3.45, 85, 'Gia đình thuộc diện hộ cận nghèo, đạt học bổng khuyến khích học tập học kỳ trước.', 'Mong được hỗ trợ chi phí học tập.', 'cho_duyet');

-- Một thông tin tài trợ mẫu đang chờ duyệt
INSERT INTO donation_requests (sender_name, donor_name, email, is_anonymous, program_id, amount, received_date, content, donation_status) VALUES
 ('Nguyễn Minh Tâm', 'Nguyễn Minh Tâm', 'tam@example.com', 0, 2, 5000000, '2026-10-20', 'Ủng hộ học bổng Khuyến học', 'da_nhan');

-- Tin tức mẫu
INSERT INTO news (title, summary, content, published_at, is_published) VALUES
 ('Lễ trao học bổng Khuyến học năm 2026 dành cho sinh viên vượt khó', 'Quỹ học bổng sinh viên phối hợp cùng các nhà tài trợ tổ chức lễ trao học bổng đợt 1 năm 2026, tiếp sức cho các bạn sinh viên có thành tích học tập xuất sắc và hoàn cảnh khó khăn.', 'Sáng ngày 10/10/2026, tại hội trường lớn Trường Đại học Trà Vinh, Ban điều hành Quỹ học bổng sinh viên đã long trọng tổ chức Lễ trao học bổng Khuyến học năm 2026.\n\nTại buổi lễ, đại diện các doanh nghiệp, cựu sinh viên và mạnh thường quân đã trực tiếp trao các suất học bổng trị giá 10.000.000 đồng/suất đến những sinh viên có điểm trung bình tích lũy cao và nỗ lực vươn lên trong học tập.\n\nQuỹ học bổng sinh viên cam kết công khai minh bạch toàn bộ nguồn tài trợ đã tiếp nhận cũng như các khoản chi trao học bổng trên hệ thống, tạo cầu nối tin cậy giữa nhà tài trợ và sinh viên.', '2026-10-12', 1),
 ('Mở cổng tiếp nhận hồ sơ xét học bổng Khuyến học học kỳ mới', 'Sinh viên có thể đăng nhập tài khoản để nộp hồ sơ xét học bổng trực tuyến kèm minh chứng học tập và rèn luyện trước ngày kết thúc đợt xét duyệt.', 'Ban quản lý Quỹ học bổng sinh viên thông báo mở cổng tiếp nhận hồ sơ trực tuyến cho chương trình Học bổng Khuyến học năm 2026.\n\nĐối tượng áp dụng là sinh viên chính quy có điểm trung bình học tập từ 3.2/4.0 trở lên hoặc có hoàn cảnh gia đình khó khăn, điểm rèn luyện đạt loại Khá trở lên.\n\nSinh viên vui lòng đăng nhập vào mục Đăng nhập người dùng, điền đầy đủ thông tin hoàn cảnh/thành tích và đính kèm tệp minh chứng (PDF/JPG/PNG dung lượng tối đa 3 MB). Kết quả xét duyệt sẽ được cập nhật trực tiếp trên hệ thống và gửi thông báo qua email.', '2026-09-05', 1);

UPDATE news SET program_id = 2 WHERE id IN (1, 2);

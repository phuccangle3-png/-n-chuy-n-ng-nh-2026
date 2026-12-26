QUỸ HỌC BỔNG SINH VIÊN – bản PHP + MySQL chạy trên XAMPP
=========================================================

CÀI ĐẶT (5 bước)
1. Giải nén, chép thư mục "quy_hoc_bong" vào  C:\xampp\htdocs\
   Kết quả đúng:  C:\xampp\htdocs\quy_hoc_bong\index.php
2. Mở XAMPP Control Panel → Start "Apache" và "MySQL".
3. Mở  http://localhost/phpmyadmin → tab "Nhập" (Import) → chọn file
   database/quy_hoc_bong.sql → bấm "Thực hiện". (File tự tạo CSDL quy_hoc_bong và dữ liệu mẫu.)
4. Mở  http://localhost/quy_hoc_bong/   (trang công khai)
5. Đăng nhập (chung cho quản trị và người dùng):  http://localhost/quy_hoc_bong/login.php   →  admin / admin123
   Sau khi vào, vào mục "Tài khoản" để đổi mật khẩu.

Nếu MySQL của bạn có mật khẩu root hoặc dùng tên CSDL khác, sửa config/config.php.

CẤU TRÚC
  index.php, donations.php, expenses.php, scholarships.php, recipients.php   Trang công khai (không cần đăng nhập)
  login.php, logout.php, setup_admin.php                                       Đăng nhập / đăng xuất / tạo quản trị đầu tiên
  admin/        index (tổng quan, báo cáo, xuất CSV), donors, donations, programs, applications (duyệt hồ sơ), students, awards, expenses, accounts
  config/       config.php (thông tin kết nối MySQL)
  includes/     functions.php (CSDL, tiện ích), auth.php (đăng nhập), crud.php (thêm/sửa/xóa/tìm kiếm), header.php, footer.php
  donors.php    trang công khai gửi thông tin tài trợ (chờ quản trị duyệt)
  user/         register, index (hồ sơ của tôi), apply (nộp hồ sơ), logout – giao diện người dùng
  uploads/      tệp minh chứng đính kèm hồ sơ (bị chặn truy cập trực tiếp)
  assets/       css/style.css, js/app.js, campus.jpg
  database/     quy_hoc_bong.sql
  html/         bản HTML thuần chạy độc lập (xem html/README.txt)

TÀI KHOẢN NGƯỜI DÙNG & HỒ SƠ (mới)
- Quản trị viên tạo tài khoản người dùng (sinh viên) ở  admin/accounts.php  (mục "Tài khoản người dùng").
- Người dùng đăng nhập cùng trang  http://localhost/quy_hoc_bong/login.php  (mẫu: sinhvien01 / sinhvien123). Hệ thống tự nhận quản trị hay người dùng và chuyển đúng khu vực.
  Người dùng CHỈ có quyền: nộp hồ sơ xin học bổng (kèm tệp PDF/JPG/PNG ≤ 3 MB), xem trạng thái, đổi mật khẩu.
  Người dùng không vào được trang quản trị và không sửa được dữ liệu của quỹ.
- Quản trị viên duyệt ở tab "Hồ sơ xét duyệt": Duyệt (tự tạo sinh viên; không nhập số tiền, khoản học bổng nếu cần ghi nhận thì thêm ở mục "Học bổng")
  hoặc Từ chối (bắt buộc ghi lý do, sinh viên thấy lý do này).
- Hồ sơ đính kèm lưu trong thư mục uploads/ (bị chặn truy cập trực tiếp, chỉ quản trị tải qua admin/download.php).
- Nâng cấp từ bản cũ: không cần import lại SQL, lần đầu quản trị đăng nhập hệ thống tự tạo bảng user_accounts và applications
  (dữ liệu hiện có được giữ nguyên). Chỉ import lại nếu muốn có tài khoản/hồ sơ mẫu.
- Bản HTML thuần (thư mục html/) chưa có chức năng này.

NHÀ TÀI TRỢ GỬI THÔNG TIN (mới)
- Trang công khai  donors.php  (menu "Nhà tài trợ"): ai cũng điền được Họ và tên, Nhà tài trợ, Ngày nhận, Chương trình,
  Nội dung, Trạng thái, Số tiền (và liên hệ, ẩn danh). Thông tin chưa hiển thị công khai.
- Quản trị viên duyệt ở tab "Tài trợ chờ duyệt" (có số đang chờ): Duyệt → tự tạo nhà tài trợ (nếu chưa có tên đó) và khoản
  tài trợ với trạng thái do quản trị chọn; Từ chối → ghi lý do. Chỉ khoản "Đã nhận" đã duyệt mới tính vào số dư.
- Chống spam: ô ẩn cho robot, tối đa 5 lần gửi/giờ cho mỗi địa chỉ IP.
- Nâng cấp từ bản cũ: bảng donation_requests tự được tạo ở lần quản trị đăng nhập kế tiếp (không mất dữ liệu).

GỬI EMAIL QUA GMAIL (mới)
- Vào admin → tab "Email": nhập địa chỉ Gmail + "Mật khẩu ứng dụng" (App Password 16 ký tự; cần bật Xác minh 2 bước:
  myaccount.google.com/security, rồi tạo tại myaccount.google.com/apppasswords) → Lưu → "Gửi email thử".
- Khi quản trị Duyệt/Từ chối hồ sơ, hệ thống gửi email tới địa chỉ email của tài khoản người dùng (đặt ở tab Tài khoản).
- Cần máy có Internet, cổng 465 không bị chặn, PHP bật extension openssl. Lỗi chi tiết xem ở "Nhật ký gửi" trong tab Email.
- Mật khẩu ứng dụng lưu trong bảng app_settings của MySQL: đừng dùng mật khẩu Gmail chính, và đổi/thu hồi App Password nếu nghi lộ.

ẢNH NGƯỜI NHẬN HỌC BỔNG (mới)
- Quản trị viên đăng, sửa chú thích, xóa ảnh ở tab "Ảnh học bổng" (admin/photos.php). Ảnh hiện ở giữa trang chủ.
- Ảnh lưu trong thư mục anh_hoc_bong/. Khi nâng cấp, nhớ giữ lại thư mục này.
- Nâng cấp từ bản cũ: không cần import lại SQL, chỉ cần đăng nhập quản trị một lần.

SĐT, EMAIL NHÀ TÀI TRỢ & EMAIL XÁC NHẬN (mới)
- Form tài trợ yêu cầu Số điện thoại và Email; hai mục này không công khai và không đưa vào nội dung chuyển khoản.
- Khi quản trị viên duyệt, hệ thống gửi email xác nhận (khoản tài trợ, số tiền, trạng thái). Cần cấu hình Gmail ở tab "Email".
- Nâng cấp từ bản cũ: không cần import lại SQL, đăng xuất rồi đăng nhập quản trị lại (hoặc mở trang Nhà tài trợ).

THAY ĐỔI Ở BẢN V28
- Email đăng ký không còn chứa mật khẩu.
- Duyệt hồ sơ sẽ đưa sinh viên vào danh sách nhận học bổng, số tiền hiện "Trao trực tiếp".
- Tài khoản quản trị còn mật khẩu admin123 bắt buộc phải đổi trước khi dùng.

TÀI KHOẢN LƯU TRONG SQL
- Bảng "admins" trong phpMyAdmin. Muốn đổi/đặt lại mật khẩu: sửa cột "password" thành mật khẩu thường
  (VD: matkhau123); hệ thống tự mã hóa ở lần đăng nhập kế tiếp.
- Trang admin/accounts.php: thêm tài khoản, khóa/mở khóa, xóa, đặt lại mật khẩu, đổi mật khẩu của mình.
- Nếu bảng admins trống, mở setup_admin.php để tạo tài khoản đầu tiên.

QUY TẮC SỐ LIỆU
  Tổng tài trợ = các khoản trạng thái "Đã nhận" (khoản "Cam kết" chưa tính).
  Tổng đã chi  = tất cả khoản chi.   Số dư = Tổng tài trợ − Tổng đã chi.
  Không cho nhập khoản chi vượt số dư. Nhà tài trợ "Ẩn danh" hiện là "Nhà tài trợ ẩn danh" ở trang công khai.
  Mã sinh viên được che một phần ở trang công khai.

BẢO MẬT ĐÃ LÀM
  Câu lệnh SQL tham số hóa (PDO), chống CSRF, mã hóa mật khẩu bcrypt, khóa 60 giây sau 5 lần đăng nhập sai,
  kiểm tra lại tài khoản ở mỗi trang quản trị, thư mục config/includes/database bị chặn truy cập trực tiếp (.htaccess).

LỖI THƯỜNG GẶP
  "Không kết nối được cơ sở dữ liệu"  → chưa bật MySQL, chưa import file .sql, hoặc sai mật khẩu trong config/config.php.
  Mất định dạng chữ tiếng Việt         → import lại file .sql bằng phpMyAdmin (đã dùng utf8mb4).
  Trang trắng / lỗi PHP                → dùng XAMPP có PHP 7.4 trở lên.

SỐ SUẤT HỌC BỔNG & TIN TỨC – SỰ KIỆN (mới)
- Admin > Chương trình: bắt buộc nhập "Số lượng suất học bổng" khi thêm mới/sửa. Không cho đặt thấp hơn số SV đã nhận.
- Admin > Học bổng và Hồ sơ xét duyệt: không cho trao/duyệt vượt quá số suất của chương trình.
- Admin > Tin tức: chọn "Gắn với chương trình học bổng", ảnh bìa + chèn thêm nhiều ảnh (kèm chú thích), thêm/sửa/xóa.
- Trang công khai Tin tức & Sự kiện: hiển thị các chương trình (số suất / đã trao / còn lại) và bài viết kèm ảnh.
- Nâng cấp từ bản cũ: không cần import lại SQL, lần đầu quản trị đăng nhập hệ thống tự thêm cột/bảng mới.

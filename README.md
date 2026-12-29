# Hệ thống Quản Lý Phòng Trọ & Ký Túc Xá ĐH Vinh (PHP & MySQL - XAMPP)

Ứng dụng web PHP 8 (PDO) + MySQL được nâng cấp đầy đủ theo mẫu Case Study Phòng trọ / Ký túc xá, chạy trực tiếp trên XAMPP.

## Tính năng chính
- **Đăng ký, đăng nhập & phân quyền**: kiểm tra ràng buộc dữ liệu đầu vào, mã hóa mật khẩu bằng bcrypt, chống CSRF, tự động điều hướng theo quyền (`admin` vào `/admin/index.php`, `user` vào trang chủ `index.php`).
- **Trang chủ công khai (`index.php`) & Chi tiết phòng (`room_detail.php`)**:
  - Phân trang, tab **Tin mới nhất**, **Xem nhiều nhất**, **Gần ĐH Vinh**.
  - Bộ lọc tìm kiếm theo tên phòng, loại phòng, khoảng giá, địa điểm (tỉnh/địa chỉ) và tiện ích kèm theo.
  - Trang chi tiết hiển thị nhiều ảnh (gallery), giá, diện tích, tiện ích, bản đồ Google Maps theo địa chỉ, tự động tăng lượt xem và **bình luận 2 cấp** (viết, trả lời, sửa, xóa).
- **Tài khoản người dùng (`profile.php`, `post_form.php`, `my_posts.php`)**:
  - Chỉnh sửa thông tin cá nhân, tải ảnh đại diện, đổi mật khẩu.
  - Đăng tin, sửa, xóa tin phòng, tải nhiều ảnh kèm xem trước ảnh, đánh dấu đã cho thuê / mở lại phòng, quản lý bình luận (ẩn, hiện, xóa).
- **Giới thiệu & Liên hệ (`about.php`, `contact.php`)**: trang giới thiệu nhóm thực hiện và form gửi lời nhắn liên hệ.
- **Khu vực Admin (`admin/`)**:
  - **Dashboard & Thống kê (`admin/index.php`)**: tổng quan hệ thống và biểu đồ thống kê số tin đăng theo từng tháng trong năm.
  - **Quản lý tài khoản (`admin/users.php`)**: thêm, sửa, xóa và reset mật khẩu cho tài khoản.
  - **Quản lý tin đăng (`admin/rooms.php`)**: thêm, sửa, xóa, duyệt tin, ẩn tin, hiện lại tin đã ẩn, tìm kiếm & lọc.
  - **Quản lý bình luận (`admin/comments.php`)**: tìm kiếm, ẩn, hiện lại, xóa.
  - **Quản lý liên hệ (`admin/contacts.php`)**: tìm kiếm, đánh dấu đã xử lý, xóa.
  - **Nghiệp vụ KTX nội trú**: giữ nguyên quản lý sinh viên (`students.php`), hợp đồng (`contracts.php`) và hóa đơn điện nước (`invoices.php`).

## Hướng dẫn chạy trên XAMPP (Windows)
1. Mở **XAMPP Control Panel** và bật **MySQL**.
2. Import lại database mới nhất:
   ```powershell
   cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < "database\quanlyktx.sql"'
   ```
3. Chạy server PHP:
   ```powershell
   & "C:\xampp\php\php.exe" -S localhost:8000
   ```
4. Truy cập `http://localhost:8000`.
   - Tài khoản Admin mẫu: `admin` / `admin123`
   - Tài khoản User mẫu: `chutro1` / `123456` hoặc `sinhvien1` / `123456`

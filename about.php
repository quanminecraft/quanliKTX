<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Giới thiệu';
$activeNav = 'about';
require __DIR__ . '/includes/public_top.php';
?>

<div class="card">
  <h1 style="margin-top: 0;">Giới thiệu Hệ thống Phòng trọ &amp; Ký túc xá ĐH Vinh</h1>
  <p>
    Hệ thống hỗ trợ sinh viên Trường Đại học Vinh tìm kiếm phòng trọ, ký túc xá, chung cư mini và ở ghép theo khoảng giá, diện tích, địa điểm và tiện ích kèm theo. Người dùng có thể đăng tin phòng, gửi báo cáo đã thuê, còn quản trị viên kiểm duyệt tin, cập nhật trạng thái và theo dõi thống kê chi tiết.
  </p>

  <h2 style="margin-top: 22px;">Thành viên Nhóm 5</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>TT</th>
          <th>Họ và tên</th>
          <th>Nội dung thực hiện</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>1</td>
          <td><strong>Trần Trọng Trung</strong></td>
          <td>Tạo CSDL; thiết kế giao diện trang web; đăng ký, đăng nhập, CAPTCHA; quản lý tài khoản người dùng (hồ sơ, ảnh đại diện, đổi mật khẩu)</td>
        </tr>
        <tr>
          <td>2</td>
          <td><strong>Văn Bá Minh Thiên</strong></td>
          <td>Thiết kế giao diện trang web; phân trang, bộ lọc tìm kiếm (giá, địa điểm, diện tích, tiện ích); quản lý tin đăng (user) và gửi báo cáo đã thuê</td>
        </tr>
        <tr>
          <td>3</td>
          <td><strong>Cao Hoàng Phúc Thịnh</strong></td>
          <td>Thiết kế giao diện trang Admin; quản lý tài khoản (Admin), reset mật khẩu; Dashboard tổng quan, thống kê chi tiết và biểu đồ Chart.js</td>
        </tr>
        <tr>
          <td>4</td>
          <td><strong>Phan Bá Quân</strong></td>
          <td>Thiết kế giao diện trang Admin; quản lý tin đăng (Admin: thêm, sửa, xóa, duyệt, ẩn tin); tích hợp template và tối ưu giao diện</td>
        </tr>
        <tr>
          <td>5</td>
          <td><strong>Nguyễn Văn Tân</strong></td>
          <td>Thiết kế giao diện trang chủ; hiển thị tin mới nhất, xem nhiều nhất, gần ĐH Vinh; trang thông tin liên hệ và cập nhật trạng thái tin đăng</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>

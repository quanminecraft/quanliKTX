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
    Hệ thống hỗ trợ sinh viên Trường Đại học Vinh tìm kiếm phòng trọ, ký túc xá, chung cư mini và ở ghép một cách minh bạch, nhanh chóng theo khoảng giá, địa điểm và tiện ích kèm theo. Chủ trọ và ban quản lý ký túc xá có thể đăng tin nhiều ảnh, cập nhật trạng thái phòng, quản lý hợp đồng và hóa đơn điện nước trực tuyến.
  </p>

  <h2 style="margin-top: 22px;">Thành viên nhóm thực hiện</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>TT</th>
          <th>Họ và tên</th>
          <th>Vai trò / Nhiệm vụ chính</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>1</td>
          <td><strong>Phan Bá Quân</strong></td>
          <td>Tạo CSDL, kết nối CSDL, giao diện chung, đăng ký/đăng nhập, phân quyền, hồ sơ, ảnh đại diện, đổi mật khẩu</td>
        </tr>
        <tr>
          <td>2</td>
          <td><strong>Nguyễn Văn Tân</strong></td>
          <td>Trang chủ, danh sách &amp; chi tiết phòng, phân trang, bộ lọc tìm kiếm, sắp xếp, tin mới nhất, xem nhiều, gần ĐH Vinh, đếm lượt xem, bản đồ</td>
        </tr>
        <tr>
          <td>3</td>
          <td><strong>Cao Hoàng Phúc Thịnh</strong></td>
          <td>Giao diện trang Admin, quản lý tài khoản, reset mật khẩu, dashboard tổng quan và thống kê số tin theo tháng trong năm</td>
        </tr>
        <tr>
          <td>4</td>
          <td><strong>Trần Trọng Trung (NT)</strong></td>
          <td>Quản lý tin đăng phòng (Admin: thêm/sửa/xóa/duyệt/ẩn/hiện/lọc), bình luận 2 cấp, quản lý bình luận, trang giới thiệu và liên hệ</td>
        </tr>
        <tr>
          <td>5</td>
          <td><strong>Văn Bá Minh Thiên</strong></td>
          <td>Đăng tin/sửa/xóa tin (User), tải nhiều ảnh &amp; xem trước ảnh, quản lý bài đăng cá nhân, đánh dấu đã cho thuê / mở lại phòng</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>

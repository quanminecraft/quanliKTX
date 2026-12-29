<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Quản trị hệ thống';
$activeAdmin = $activeAdmin ?? '';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - Admin KTX</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-logo">KTX</div>
      <div>
        <div class="brand-title">Admin Panel</div>
        <div class="brand-sub">Phòng trọ &amp; KTX</div>
      </div>
    </div>

    <nav class="nav-menu">
      <div class="nav-section">Quản trị Case Study</div>
      <a href="index.php" class="nav-item <?= $activeAdmin === 'dashboard' ? 'active' : '' ?>">Tổng quan &amp; Thống kê</a>
      <a href="users.php" class="nav-item <?= $activeAdmin === 'users' ? 'active' : '' ?>">Quản lý tài khoản</a>
      <a href="rooms.php" class="nav-item <?= $activeAdmin === 'rooms' ? 'active' : '' ?>">Quản lý tin phòng</a>
      <a href="comments.php" class="nav-item <?= $activeAdmin === 'comments' ? 'active' : '' ?>">Quản lý bình luận</a>
      <a href="contacts.php" class="nav-item <?= $activeAdmin === 'contacts' ? 'active' : '' ?>">Quản lý liên hệ</a>

      <div class="nav-section">Nghiệp vụ Nội trú KTX</div>
      <a href="../students.php" class="nav-item">Hồ sơ sinh viên</a>
      <a href="../contracts.php" class="nav-item">Hợp đồng nội trú</a>
      <a href="../invoices.php" class="nav-item">Hóa đơn &amp; Điện nước</a>
    </nav>

    <div class="sidebar-footer">
      <div class="user-info">
        <div class="user-name"><?= e($user['full_name'] ?? 'Admin') ?></div>
        <div class="user-role">@<?= e($user['username'] ?? '') ?> (Admin)</div>
      </div>
      <div style="display:flex; gap:6px;">
        <a href="../index.php" class="btn btn-outline btn-sm" style="flex:1;">Trang chủ</a>
        <a href="../logout.php" class="btn btn-outline btn-sm" style="flex:1;">Thoát</a>
      </div>
    </div>
  </aside>

  <div class="main-area">
    <header class="topbar">
      <h1 class="page-heading"><?= e($pageTitle) ?></h1>
      <div class="topbar-meta"><?= date('d/m/Y') ?></div>
    </header>

    <main class="content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

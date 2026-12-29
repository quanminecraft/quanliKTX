<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'KTX & Phòng Trọ ĐH Vinh';
$activeNav = $activeNav ?? '';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - Phòng Trọ &amp; KTX ĐH Vinh</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="public-body">
<header class="site-header">
  <div class="container header-inner">
    <a href="index.php" class="site-brand">
      <span class="brand-logo">KTX</span>
      <span>
        <strong>Phòng Trọ &amp; KTX</strong>
        <small>Khu vực Đại học Vinh</small>
      </span>
    </a>

    <nav class="site-nav">
      <a href="index.php" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Trang chủ</a>
      <a href="index.php?near_vinh=1" class="<?= $activeNav === 'near_vinh' ? 'active' : '' ?>">Gần ĐH Vinh</a>
      <a href="about.php" class="<?= $activeNav === 'about' ? 'active' : '' ?>">Giới thiệu</a>
      <a href="contact.php" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Liên hệ</a>
    </nav>

    <div class="header-actions">
      <?php if ($user): ?>
        <a href="post_form.php" class="btn btn-primary btn-sm">+ Đăng tin</a>
        <a href="my_posts.php" class="btn btn-secondary btn-sm">Tin của tôi</a>
        <a href="profile.php" class="user-pill" title="Hồ sơ cá nhân">
          <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/../' . $user['avatar'])): ?>
            <img src="<?= e($user['avatar']) ?>" alt="Avatar" class="avatar-xs">
          <?php else: ?>
            <span class="avatar-fallback"><?= e(mb_strtoupper(mb_substr((string)$user['full_name'], 0, 1))) ?></span>
          <?php endif; ?>
          <span><?= e($user['full_name']) ?></span>
        </a>
        <?php if (is_admin()): ?>
          <a href="admin/index.php" class="btn btn-success btn-sm">Quản trị</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-secondary btn-sm">Thoát</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-secondary btn-sm">Đăng nhập</a>
        <a href="register.php" class="btn btn-primary btn-sm">Đăng ký</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="container public-main">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

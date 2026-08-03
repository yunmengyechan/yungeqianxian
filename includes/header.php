<?php
/**
 * 公共头部模板：页面开头 + 顶部导航栏
 * 使用前可设置：
 *   $page_title  页面标题（默认「云阁前线」）
 *   $active_nav  当前高亮菜单项：home / guestbook / login / register
 */
if (!isset($page_title)) { $page_title = SITE_NAME; }
if (!isset($active_nav)) { $active_nav = ''; }

$currentUser = currentUser();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="《我的世界》网易版「云阁前线」山头服官网 —— 搜打撤摸金模式，交流群 1081876344">
    <title><?= e($page_title) ?> - <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 16 16%22><rect width=%2216%22 height=%2216%22 fill=%22%239cb380%22/></svg>">
</head>
<body>
<!-- 页面加载进入动画 -->
<div class="page-loader" id="pageLoader" aria-hidden="true">
    <div class="loader-inner">
        <img src="../assets/images/图标.png" alt="" class="loader-logo">
        <div class="loader-bar"><span></span></div>
        <div class="loader-text">云阁前线</div>
    </div>
</div>
<!-- 背景装饰层 -->
<div class="bg-layer" aria-hidden="true">
    <div class="bg-grid"></div>
    <div class="bg-orb orb-cyan"></div>
    <div class="bg-orb orb-gold"></div>
</div>

<header class="site-header">
    <div class="container nav-wrap">
        <a href="index.php" class="logo"><img src="../assets/images/图标.png" alt="" class="logo-icon"><?= e(SITE_NAME) ?></a>

        <button class="nav-toggle" id="navToggle" aria-label="打开菜单" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="index.php" class="nav-link<?= $active_nav === 'home' ? ' active' : '' ?>">首页</a>
            <a href="index.php#gameplay" class="nav-link">玩法介绍</a>
            <a href="index.php#join" class="nav-link">加入我们</a>
            <a href="guestbook.php" class="nav-link<?= $active_nav === 'guestbook' ? ' active' : '' ?>">留言板</a>
<?php if (isAdmin()): ?>
            <a href="admin.php" class="nav-link<?= $active_nav === 'admin' ? ' active' : '' ?>">管理后台</a>
        <?php endif; ?>

            <?php if ($currentUser): ?>
                <!-- 已登录：显示用户信息下拉菜单 -->
                <div class="user-menu">
                    <button type="button" class="user-btn" id="userMenuBtn" aria-haspopup="true" aria-expanded="false">
                        <span class="avatar avatar-sm"><?= e(firstChar($currentUser['username'])) ?></span>
                        <span class="user-name"><?= e($currentUser['username']) ?></span>
                        <span class="caret">▾</span>
                    </button>
                    <div class="dropdown" id="userDropdown">
                        <div class="dropdown-head">
                            <span class="avatar"><?= e(firstChar($currentUser['username'])) ?></span>
                            <div>
                                <div class="dropdown-name"><?= e($currentUser['username']) ?></div>
                                <div class="dropdown-role"><?= !empty($currentUser['is_admin']) ? '管理员' : '玩家' ?></div>
                            </div>
                        </div>
                        <div class="dropdown-info"><span>游戏 ID</span><b><?= e($currentUser['game_id'] ?? '-') ?></b></div>
                        <div class="dropdown-info"><span>邮箱</span><b><?= e($currentUser['email'] ?? '-') ?></b></div>
                        <div class="dropdown-info"><span>注册时间</span><b><?= e($currentUser['created_at'] ?? '-') ?></b></div>
                        <a href="logout.php" class="dropdown-logout">退出登录</a>
                    </div>
                </div>
            <?php else: ?>
                <!-- 未登录：显示登录 / 注册 -->
                <a href="login.php" class="nav-link<?= $active_nav === 'login' ? ' active' : '' ?>">登录</a>
                <a href="register.php" class="nav-link<?= $active_nav === 'register' ? ' active' : '' ?>">注册</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="main-content">
<?php
/**
 * 登录页面：用户名 + 密码，支持「记住我」Cookie
 */
require_once __DIR__ . '/../includes/functions.php';

// 已登录用户直接跳转到留言板
if (isLoggedIn()) {
    header('Location: guestbook.php');
    exit;
}

$errors = [];
$old = ['username' => '', 'remember' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify()) {
        $errors[] = '表单校验失败，请刷新页面后重试。';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);
        $old = ['username' => $username, 'remember' => $remember];

        if ($username === '' || $password === '') {
            $errors[] = '请输入用户名和密码。';
        } else {
            $user = findUserByUsername($username);
            // password_verify 校验 password_hash 生成的哈希密码
            if ($user === null || !password_verify($password, $user['password'])) {
                $errors[] = '用户名或密码错误。';
            } else {
                // 登录成功：重建 Session（防止会话固定攻击）
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                // 勾选「记住我」则写入 30 天有效期的 Cookie
                if ($remember) {
                    setRememberMe((int)$user['id']);
                }
                header('Location: guestbook.php');
                exit;
            }
        }
    }
}

$page_title = '登录';
$active_nav = 'login';

include __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card card fade-in">
        <h2 class="auth-title">欢迎回来</h2>
        <p class="auth-sub">登录「云阁前线」玩家社区</p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <p><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="auth-form" data-validate>
            <?= csrfField() ?>
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" value="<?= e($old['username']) ?>"
                       class="form-input" placeholder="请输入用户名" autocomplete="username">
                <p class="form-hint" data-hint="username"></p>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="请输入密码" autocomplete="current-password">
                <p class="form-hint" data-hint="password"></p>
            </div>
            <label class="checkbox">
                <input type="checkbox" name="remember" value="1" <?= $old['remember'] ? 'checked' : '' ?>>
                <span>记住我（30 天内免登录）</span>
            </label>
            <button type="submit" class="btn btn-primary btn-block">登 录</button>
        </form>

        <p class="auth-switch">还没有账号？<a href="register.php">立即注册</a></p>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
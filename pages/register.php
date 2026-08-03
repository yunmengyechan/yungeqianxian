<?php
/**
 * 注册页面：用户名、密码、邮箱、游戏 ID
 */
require_once __DIR__ . '/../includes/functions.php';

// 已登录用户直接返回首页
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$old = ['username' => '', 'email' => '', 'game_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify()) {
        $errors[] = '表单校验失败，请刷新页面后重试。';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');
        $email    = trim((string)($_POST['email'] ?? ''));
        $gameId   = trim((string)($_POST['game_id'] ?? ''));
        $old = ['username' => $username, 'email' => $email, 'game_id' => $gameId];

        // ---------- 服务端校验 ----------
        if (!preg_match('/^[\w\x{4e00}-\x{9fa5}]{2,20}$/u', $username)) {
            $errors[] = '用户名需为 2-20 位字母、数字、下划线或中文。';
        } elseif (findUserByUsername($username) !== null) {
            $errors[] = '该用户名已被注册，请换一个试试。';
        }
        if (strLenSafe($password) < 6) {
            $errors[] = '密码长度至少 6 位。';
        } elseif ($password !== $confirm) {
            $errors[] = '两次输入的密码不一致。';
        } elseif (strcasecmp($password, $username) === 0) {
            $errors[] = '密码不能与用户名相同。';
        } elseif (preg_match('/^\d+$/', $password)) {
            $errors[] = '密码不能是纯数字。';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = '请输入有效的邮箱地址。';
        }
        if ($gameId === '') {
            $errors[] = '请输入游戏 ID。';
        }

        // ---------- 写入数据并自动登录 ----------
        if (!$errors) {
            $users = loadUsers();
            $users[] = [
                'id'         => getNextUserId(),
                'username'   => $username,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'email'      => $email,
                'game_id'    => $gameId,
                'is_admin'   => false,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            saveUsers($users);

            $newUser = findUserByUsername($username);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$newUser['id'];
            header('Location: index.php?registered=1');
            exit;
        }
    }
}

$page_title = '注册';
$active_nav = 'register';

include __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card card fade-in">
        <h2 class="auth-title">创建账号</h2>
        <p class="auth-sub">加入「云阁前线」玩家社区</p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <p><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" class="auth-form" data-validate>
            <?= csrfField() ?>
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" value="<?= e($old['username']) ?>"
                       class="form-input" placeholder="2-20 位字母、数字、下划线或中文" autocomplete="username">
                <p class="form-hint" data-hint="username"></p>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="至少 6 位" autocomplete="new-password">
                <p class="form-hint" data-hint="password"></p>
            </div>
            <div class="form-group">
                <label for="password_confirm">确认密码</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-input" placeholder="再次输入密码" autocomplete="new-password">
                <p class="form-hint" data-hint="password_confirm"></p>
            </div>
            <div class="form-group">
                <label for="email">邮箱</label>
                <input type="email" id="email" name="email" value="<?= e($old['email']) ?>"
                       class="form-input" placeholder="example@mail.com" autocomplete="email">
                <p class="form-hint" data-hint="email"></p>
            </div>
            <div class="form-group">
                <label for="game_id">游戏 ID</label>
                <input type="text" id="game_id" name="game_id" value="<?= e($old['game_id']) ?>"
                       class="form-input" placeholder="你在游戏中的 ID">
                <p class="form-hint" data-hint="game_id"></p>
            </div>
            <button type="submit" class="btn btn-primary btn-block">注 册</button>
        </form>

        <p class="auth-switch">已有账号？<a href="login.php">直接登录</a></p>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * 留言板：仅登录用户可访问
 * 发布留言、按时间倒序分页展示、删除自己的留言（管理员可删除所有）
 */
require_once __DIR__ . '/../includes/functions.php';

// 未登录用户跳转到登录页
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = currentUser();
$errors = [];

// ---------------- 处理表单提交 ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify()) {
        $errors[] = '表单校验失败，请刷新页面后重试。';
    } else {
        $action = $_POST['action'] ?? '';

        // 发布留言
        if ($action === 'post') {
            $content = trim((string)($_POST['content'] ?? ''));
            if ($content === '') {
                $errors[] = '留言内容不能为空。';
            } elseif (strLenSafe($content) > 500) {
                $errors[] = '留言内容最多 500 个字符。';
            } else {
                $messages = loadMessages();
                $messages[] = [
                    'id'         => getNextMessageId(),
                    'user_id'    => (int)$user['id'],
                    'username'   => $user['username'],
                    'content'    => $content,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                saveMessages($messages);
                header('Location: guestbook.php?posted=1');
                exit;
            }
        }

        // 删除留言（自己的留言，或管理员删除任意留言）
        if ($action === 'delete') {
            $messageId = (int)($_POST['message_id'] ?? 0);
            $messages = loadMessages();
            $found = false;
            foreach ($messages as $i => $msg) {
                if ((int)$msg['id'] === $messageId) {
                    $found = true;
                    if ((int)$msg['user_id'] === (int)$user['id'] || isAdmin()) {
                        array_splice($messages, $i, 1);
                        saveMessages($messages);
                        header('Location: guestbook.php?deleted=1');
                        exit;
                    }
                    $errors[] = '你没有权限删除这条留言。';
                    break;
                }
            }
            if (!$found) {
                $errors[] = '留言不存在或已被删除。';
            }
        }
    }
}

// ---------------- 读取并分页展示留言 ----------------
$messages = loadMessages();
// 按发布时间倒序排列（最新留言在前）
usort($messages, function ($a, $b) {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});

$perPage = 10;                                     // 每页 10 条
$total = count($messages);
$totalPages = max(1, (int)ceil($total / $perPage));
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, min($page, $totalPages));
$offset = ($page - 1) * $perPage;
$pageMessages = array_slice($messages, $offset, $perPage);

$page_title = '留言板';
$active_nav = 'guestbook';

include __DIR__ . '/../includes/header.php';
?>

<div class="guestbook-header">
    <h1 class="guestbook-title">留言板<small>仅登录用户可发言 · 每页 <?= $perPage ?> 条</small></h1>
    <span class="badge">共 <?= $total ?> 条留言</span>
</div>

<?php if (isset($_GET['posted'])): ?>
    <div class="alert alert-success">✅ 留言发布成功！</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">🗑 留言已删除。</div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<!-- 发布留言 -->
<div class="card post-card">
    <h3>✍ 发布留言</h3>
    <form method="post" action="guestbook.php" class="post-form" data-validate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="post">
        <textarea id="messageContent" name="content" maxlength="500" placeholder="分享你的想法、攻略或组队邀请……"></textarea>
        <p class="form-hint" data-hint="content"></p>
        <div class="post-foot">
            <span class="post-count"><span id="charCount">0 / 500</span> · 发布者：<?= e($user['username']) ?></span>
            <button type="submit" class="btn btn-primary">发布留言</button>
        </div>
    </form>
</div>

<!-- 留言列表 -->
<div class="msg-list">
    <?php if (!$pageMessages): ?>
        <div class="empty">
            <span class="empty-icon">📭</span>
            <p>还没有留言，快来抢占第一条吧！</p>
        </div>
    <?php endif; ?>

    <?php foreach ($pageMessages as $msg): ?>
        <article class="msg-card">
            <!-- 头像：用户名首字母 -->
            <div class="avatar"><?= e(firstChar($msg['username'])) ?></div>
            <div class="msg-body">
                <div class="msg-meta">
                    <span class="msg-name"><?= e($msg['username']) ?></span>
                    <?php if (isAdminUser((int)$msg['user_id'])): ?>
                        <span class="msg-tag">管理员</span>
                    <?php endif; ?>
                    <span class="msg-time"><?= e($msg['created_at']) ?></span>
                </div>
                <p class="msg-content"><?= e($msg['content']) ?></p>
            </div>
            <?php if ((int)$msg['user_id'] === (int)$user['id'] || isAdmin()): ?>
                <form method="post" action="guestbook.php" class="msg-delete"
                      onsubmit="return confirm('确定要删除这条留言吗？');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                    <button type="submit" class="btn-del" title="删除留言">🗑 删除</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

<!-- 分页 -->
<?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="guestbook.php?page=<?= $page - 1 ?>">‹ 上一页</a>
        <?php endif; ?>
        <?php
        // 智能分页：页数多时省略中间，保留首尾和当前页附近
        $pages = [];
        if ($totalPages <= 7) {
            $pages = range(1, $totalPages);
        } else {
            $pages[] = 1;
            for ($i = max(2, $page - 1); $i <= min($totalPages - 1, $page + 1); $i++) {
                $pages[] = $i;
            }
            $pages[] = $totalPages;
            $pages = array_values(array_unique($pages));
        }
        $prev = 0;
        foreach ($pages as $i):
            if ($i - $prev > 1): ?>
                <span class="page-ellipsis">…</span>
            <?php endif; ?>
            <a href="guestbook.php?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php $prev = $i; ?>
        <?php endforeach; ?>
        <?php if ($page < $totalPages): ?>
            <a href="guestbook.php?page=<?= $page + 1 ?>">下一页 ›</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * 管理后台：管理山头与邀请码（仅管理员可用）
 * 功能：添加山头、修改山头信息与邀请码、删除山头
 */
require_once __DIR__ . '/../includes/functions.php';

// 未登录：跳转到登录页
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// 已登录但不是管理员：拒绝访问
if (!isAdmin()) {
    http_response_code(403);
    $page_title = '无权访问';
    $active_nav = 'admin';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-error">⛔ 仅管理员可以访问管理后台。</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$errors = [];

// ---------------- 处理操作 ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify()) {
        $errors[] = '表单校验失败，请刷新页面后重试。';
    } else {
        $action = $_POST['action'] ?? '';

        // 添加山头
        if ($action === 'add') {
            $name       = trim((string)($_POST['name'] ?? ''));
            $leader     = trim((string)($_POST['leader'] ?? ''));
            $inviteCode = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
            $desc       = trim((string)($_POST['description'] ?? ''));

            if ($name === '') {
                $errors[] = '请输入山头名称。';
            }
            // 邀请码留空则自动生成
            if ($inviteCode === '') {
                $inviteCode = generateInviteCode();
            } elseif (!preg_match('/^[A-Z0-9]{4,10}$/', $inviteCode)) {
                $errors[] = '邀请码需为 4-10 位字母或数字。';
            }
            if (!$errors) {
                $mountains = loadMountains();
                $mountains[] = [
                    'id'          => getNextMountainId(),
                    'name'        => $name,
                    'leader'      => $leader !== '' ? $leader : '-',
                    'invite_code' => $inviteCode,
                    'description' => $desc,
                    'created_at'  => date('Y-m-d H:i:s'),
                ];
                saveMountains($mountains);
                header('Location: admin.php?saved=1');
                exit;
            }
        }

        // 更新山头（含调整邀请码）
        if ($action === 'update') {
            $id         = (int)($_POST['id'] ?? 0);
            $name       = trim((string)($_POST['name'] ?? ''));
            $leader     = trim((string)($_POST['leader'] ?? ''));
            $inviteCode = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
            $desc       = trim((string)($_POST['description'] ?? ''));

            if ($name === '') {
                $errors[] = '请输入山头名称。';
            }
            if ($inviteCode === '') {
                $inviteCode = generateInviteCode();
            } elseif (!preg_match('/^[A-Z0-9]{4,10}$/', $inviteCode)) {
                $errors[] = '邀请码需为 4-10 位字母或数字。';
            }
            if (!$errors) {
                $mountains = loadMountains();
                $updated = false;
                foreach ($mountains as &$m) {
                    if ((int)$m['id'] === $id) {
                        $m['name']        = $name;
                        $m['leader']      = $leader !== '' ? $leader : '-';
                        $m['invite_code'] = $inviteCode;
                        $m['description'] = $desc;
                        $updated = true;
                        break;
                    }
                }
                unset($m);
                if ($updated) {
                    saveMountains($mountains);
                    header('Location: admin.php?saved=2');
                    exit;
                }
                $errors[] = '山头不存在或已被删除。';
            }
        }

        // 删除山头
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $mountains = loadMountains();
            $found = false;
            foreach ($mountains as $i => $m) {
                if ((int)$m['id'] === $id) {
                    array_splice($mountains, $i, 1);
                    $found = true;
                    break;
                }
            }
            if ($found) {
                saveMountains($mountains);
                header('Location: admin.php?deleted=1');
                exit;
            }
            $errors[] = '山头不存在或已被删除。';
        }
    }
}

// ---------------- 编辑模式：?edit=ID ----------------
// 只读一次数据，编辑查找与列表展示共用
$mountains = loadMountains();
$editMountain = null;
if (isset($_GET['edit'])) {
    foreach ($mountains as $m) {
        if ((int)$m['id'] === (int)$_GET['edit']) {
            $editMountain = $m;
            break;
        }
    }
}

$page_title = '管理后台';
$active_nav = 'admin';

include __DIR__ . '/../includes/header.php';
?>

<div class="guestbook-header">
    <h1 class="guestbook-title">管理后台<small>山头与邀请码管理</small></h1>
    <span class="badge">共 <?= count($mountains) ?> 个山头</span>
</div>

<?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?>
    <div class="alert alert-success">✅ 山头添加成功！</div>
<?php elseif (isset($_GET['saved']) && $_GET['saved'] === '2'): ?>
    <div class="alert alert-success">✅ 山头信息与邀请码已更新。</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">🗑 山头已删除。</div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<!-- 添加 / 编辑山头 -->
<div class="card post-card">
    <?php if ($editMountain): ?>
        <h3>✏️ 编辑山头：<?= e($editMountain['name']) ?></h3>
        <form method="post" action="admin.php" class="post-form" data-validate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$editMountain['id'] ?>">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">山头名称</label>
                    <input type="text" id="name" name="name" value="<?= e($editMountain['name']) ?>" class="form-input" required>
                    <p class="form-hint" data-hint="name"></p>
                </div>
                <div class="form-group">
                    <label for="leader">山头首领</label>
                    <input type="text" id="leader" name="leader" value="<?= e($editMountain['leader'] ?? '') ?>" class="form-input" placeholder="首领游戏 ID">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="invite_code">山头邀请码</label>
                    <div class="code-input">
                        <input type="text" id="invite_code" name="invite_code" value="<?= e($editMountain['invite_code']) ?>" class="form-input" placeholder="留空则自动生成">
                        <button type="button" class="btn btn-outline btn-sm" data-generate-code="invite_code">随机生成</button>
                    </div>
                    <p class="form-hint" data-hint="invite_code"></p>
                </div>
                <div class="form-group">
                    <label for="description">山头介绍</label>
                    <input type="text" id="description" name="description" value="<?= e($editMountain['description'] ?? '') ?>" class="form-input" placeholder="一句话介绍山头">
                </div>
            </div>
            <div class="post-foot">
                <span class="post-count">修改后玩家可在首页看到最新邀请码</span>
                <div class="admin-actions">
                    <a href="admin.php" class="btn btn-ghost btn-sm">取消编辑</a>
                    <button type="submit" class="btn btn-primary btn-sm">保存修改</button>
                </div>
            </div>
        </form>
    <?php else: ?>
        <h3>➕ 添加山头</h3>
        <form method="post" action="admin.php" class="post-form" data-validate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">山头名称</label>
                    <input type="text" id="name" name="name" class="form-input" placeholder="如：云顶山" required>
                    <p class="form-hint" data-hint="name"></p>
                </div>
                <div class="form-group">
                    <label for="leader">山头首领</label>
                    <input type="text" id="leader" name="leader" class="form-input" placeholder="首领游戏 ID">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="invite_code">山头邀请码</label>
                    <div class="code-input">
                        <input type="text" id="invite_code" name="invite_code" class="form-input" placeholder="留空则自动生成">
                        <button type="button" class="btn btn-outline btn-sm" data-generate-code="invite_code">随机生成</button>
                    </div>
                    <p class="form-hint" data-hint="invite_code"></p>
                </div>
                <div class="form-group">
                    <label for="description">山头介绍</label>
                    <input type="text" id="description" name="description" class="form-input" placeholder="一句话介绍山头">
                </div>
            </div>
            <div class="post-foot">
                <span class="post-count">添加后立即在首页「山头招募」中展示</span>
                <button type="submit" class="btn btn-primary btn-sm">添加山头</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- 山头列表 -->
<div class="card post-card">
    <h3>📋 山头列表</h3>
    <?php if (!$mountains): ?>
        <div class="empty">
            <span class="empty-icon">⛰️</span>
            <p>还没有山头，先添加一个吧！</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>山头</th>
                        <th>首领</th>
                        <th>邀请码</th>
                        <th>介绍</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mountains as $m): ?>
                        <tr>
                            <td><?= (int)$m['id'] ?></td>
                            <td class="mountain-name">⛰️ <?= e($m['name']) ?></td>
                            <td><?= e($m['leader']) ?></td>
                            <td>
                                <button type="button" class="code-chip" data-copy="<?= e($m['invite_code']) ?>" title="点击复制"><?= e($m['invite_code']) ?></button>
                            </td>
                            <td class="mountain-desc-cell"><?= e($m['description'] ?? '') ?></td>
                            <td class="mountain-time"><?= e($m['created_at']) ?></td>
                            <td class="admin-actions">
                                <a href="admin.php?edit=<?= (int)$m['id'] ?>" class="btn btn-outline btn-sm">编辑</a>
                                <form method="post" action="admin.php" class="inline-form" onsubmit="return confirm('确定要删除山头「<?= e($m['name']) ?>」吗？');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="btn-del btn-sm">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
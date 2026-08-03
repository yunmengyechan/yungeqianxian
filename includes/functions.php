<?php
/**
 * ============================================================
 * 云阁前线 · 公共函数库
 * ============================================================
 * 包含：
 *   - JSON 数据文件读写（带 flock 文件锁）
 *   - 用户 / 留言数据操作
 *   - 登录状态判断与「记住我」Cookie 登录
 *   - CSRF 防护与 XSS 输出转义
 * 所有页面在输出内容前引入本文件即可使用。
 */

// ------------------------------------------------------------
// 会话与全局配置
// ------------------------------------------------------------

// 开启 Session（必须在任何输出之前调用）
if (session_status() === PHP_SESSION_NONE) {
    // 会话 Cookie 安全加固：HttpOnly 防 JS 窃取，SameSite 防 CSRF 携带
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// 数据目录与文件路径（基于本文件所在位置计算，任何页面引入都能正确定位）
define('DATA_DIR', __DIR__ . '/../data');
define('USERS_FILE', DATA_DIR . '/users.json');
define('MESSAGES_FILE', DATA_DIR . '/messages.json');
define('MOUNTAINS_FILE', DATA_DIR . '/mountains.json');
define('VISITS_FILE', DATA_DIR . '/visits.json');

// 数据目录防护：直接通过 URL 访问 data 目录下任何文件时拒绝
// （兼容 .htaccess 失效的 Nginx / 其他服务器环境）
if (strpos($_SERVER['SCRIPT_FILENAME'] ?? '', realpath(DATA_DIR) ?: DATA_DIR) === 0) {
    http_response_code(403);
    exit('Forbidden');
}

// 站点配置
define('SITE_NAME', '云阁前线');              // 服务器名称
define('SERVER_VERSION', '网易版');      // 支持版本
define('QQ_GROUP_NAME', '云阁前线-内测');      // 交流群群名
define('QQ_GROUP_NUMBER', '1081876344');        // 交流群群号
// 加群链接：云阁前线-内测 QQ 群一键加群
define('QQ_GROUP_LINK', 'https://qm.qq.com/q/5AgFXbFN3q');

// ------------------------------------------------------------
// JSON 文件读写（带 flock 文件锁，保证并发安全）
// ------------------------------------------------------------

/**
 * 读取 JSON 文件并解析为数组（同一请求内带缓存，避免重复读盘）
 * @param string $file 文件路径
 * @return array 解析后的数据，文件不存在或解析失败时返回空数组
 */
function readJsonFile(string $file): array
{
    // 同一请求内共享缓存：避免 isAdmin()/currentUser() 等多次调用重复读盘
    global $jsonFileCache;
    if (!is_array($jsonFileCache)) {
        $jsonFileCache = [];
    }
    $real = realpath($file);
    if ($real === false) {
        return [];
    }
    // 命中缓存直接返回（写入时缓存会同步失效）
    if (array_key_exists($real, $jsonFileCache)) {
        return $jsonFileCache[$real];
    }
    $handle = fopen($real, 'rb');
    if ($handle === false) {
        return [];
    }
    // 共享锁：允许多个进程同时读取
    flock($handle, LOCK_SH);
    $content = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    $data = json_decode($content, true);
    $jsonFileCache[$real] = is_array($data) ? $data : [];
    return $jsonFileCache[$real];
}

/**
 * 将数组写入 JSON 文件（先写临时文件再原子替换，避免中途失败损坏数据）
 * @param string $file 文件路径
 * @param array  $data 要保存的数据
 * @return bool 是否写入成功
 */
function writeJsonFile(string $file, array $data): bool
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    // 写临时文件（同目录保证同一文件系统，rename 才是原子操作）
    $tmp = $file . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }

    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }

    // 写入成功：使该文件的读取缓存失效
    global $jsonFileCache;
    if (is_array($jsonFileCache)) {
        $real = realpath($file);
        if ($real !== false) {
            unset($jsonFileCache[$real]);
        }
    }
    return true;
}

// ------------------------------------------------------------
// 用户数据操作
// ------------------------------------------------------------

/** 读取全部用户（users.json） */
function loadUsers(): array
{
    return readJsonFile(USERS_FILE);
}

/** 保存全部用户到 users.json */
function saveUsers(array $users): bool
{
    return writeJsonFile(USERS_FILE, $users);
}

/** 根据用户名查找用户（不区分大小写） */
function findUserByUsername(string $username): ?array
{
    foreach (loadUsers() as $user) {
        if (isset($user['username']) && strcasecmp((string)$user['username'], $username) === 0) {
            return $user;
        }
    }
    return null;
}

/** 根据用户 ID 查找用户 */
function findUserById(int $id): ?array
{
    foreach (loadUsers() as $user) {
        if ((int)($user['id'] ?? 0) === $id) {
            return $user;
        }
    }
    return null;
}

/** 获取下一个可用的用户 ID（当前最大 ID + 1） */
function getNextUserId(): int
{
    $max = 0;
    foreach (loadUsers() as $user) {
        if ((int)($user['id'] ?? 0) > $max) {
            $max = (int)$user['id'];
        }
    }
    return $max + 1;
}

/** 判断指定用户是否为管理员（用于留言板显示管理员标记） */
function isAdminUser(int $userId): bool
{
    $user = findUserById($userId);
    return $user !== null && !empty($user['is_admin']);
}

// ------------------------------------------------------------
// 留言数据操作
// ------------------------------------------------------------

/** 读取全部留言（messages.json） */
function loadMessages(): array
{
    return readJsonFile(MESSAGES_FILE);
}

/** 保存全部留言到 messages.json */
function saveMessages(array $messages): bool
{
    return writeJsonFile(MESSAGES_FILE, $messages);
}

/** 获取下一个可用的留言 ID */
function getNextMessageId(): int
{
    $max = 0;
    foreach (loadMessages() as $msg) {
        if ((int)($msg['id'] ?? 0) > $max) {
            $max = (int)$msg['id'];
        }
    }
    return $max + 1;
}

// ------------------------------------------------------------
// 山头数据操作
// ------------------------------------------------------------

/** 读取全部山头（mountains.json） */
function loadMountains(): array
{
    return readJsonFile(MOUNTAINS_FILE);
}

/** 保存全部山头到 mountains.json */
function saveMountains(array $mountains): bool
{
    return writeJsonFile(MOUNTAINS_FILE, $mountains);
}

/** 获取下一个可用的山头 ID */
function getNextMountainId(): int
{
    $max = 0;
    foreach (loadMountains() as $m) {
        if ((int)($m['id'] ?? 0) > $max) {
            $max = (int)$m['id'];
        }
    }
    return $max + 1;
}

/** 根据山头 ID 查找山头 */
function findMountainById(int $id): ?array
{
    foreach (loadMountains() as $m) {
        if ((int)($m['id'] ?? 0) === $id) {
            return $m;
        }
    }
    return null;
}

/**
 * 生成随机邀请码（默认 8 位大写字母 + 数字，去除易混淆字符 0/O/1/I）
 * @param int $length 邀请码长度
 * @return string
 */
function generateInviteCode(int $length = 8): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    $maxIndex = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $maxIndex)];
    }
    return $code;
}

// ------------------------------------------------------------
// 访问统计
// ------------------------------------------------------------

/** 读取访问统计（pv 总访问量 / uv 独立访客） */
function loadVisits(): array
{
    $visits = readJsonFile(VISITS_FILE);
    return [
        'pv' => (int)($visits['pv'] ?? 0),
        'uv' => (int)($visits['uv'] ?? 0),
    ];
}

/** 保存访问统计到 visits.json */
function saveVisits(array $visits): bool
{
    return writeJsonFile(VISITS_FILE, $visits);
}

/**
 * 记录一次访问：总访问量 +1；首次访问（无访客 Cookie）再记一个独立访客
 * 仅在页面输出前调用一次（所有页面共用 header.php，调用处见文件末尾）
 */
function trackVisit(): void
{
    // 避免同一请求内重复计数（如 header 被多次 include）
    static $tracked = false;
    if ($tracked) {
        return;
    }
    $tracked = true;

    $visits = loadVisits();
    $visits['pv']++;

    // 新访客：无访客 Cookie 则 UV +1，并种下 30 天 Cookie（HttpOnly）
    if (empty($_COOKIE['site_visitor'])) {
        $visits['uv']++;
        setcookie('site_visitor', '1', [
            'expires'  => time() + 30 * 24 * 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    saveVisits($visits);
}
/** 当前是否已登录（Session 中是否存在 user_id） */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/** 获取当前登录用户信息，未登录返回 null */
function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return findUserById((int)$_SESSION['user_id']);
}

/** 当前登录用户是否为管理员 */
function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && !empty($user['is_admin']);
}

// ------------------------------------------------------------
// 记住我（Cookie 自动登录）
// ------------------------------------------------------------

/**
 * 为用户生成「记住我」令牌并写入 Cookie（30 天有效）
 * Cookie 中保存令牌明文，用户记录里只存其 SHA-256 哈希，防止泄露即被盗用
 */
function setRememberMe(int $userId): void
{
    $users = loadUsers();
    foreach ($users as &$user) {
        if ((int)($user['id'] ?? 0) === $userId) {
            $token = bin2hex(random_bytes(32));
            $user['remember_token'] = hash('sha256', $token);
            // 30 天有效期，HttpOnly 防止 JS 读取
            setcookie('remember_token', $token, time() + 30 * 24 * 3600, '/', '', false, true);
            saveUsers($users);
            unset($user);
            return;
        }
    }
    unset($user);
}

/** 尝试通过 Cookie 恢复登录状态（每次页面加载时自动调用） */
function loginWithRememberCookie(): void
{
    if (isLoggedIn() || empty($_COOKIE['remember_token'])) {
        return;
    }
    $tokenHash = hash('sha256', (string)$_COOKIE['remember_token']);
    foreach (loadUsers() as $user) {
        if (isset($user['remember_token'])
            && hash_equals((string)$user['remember_token'], $tokenHash)) {
            $_SESSION['user_id'] = (int)$user['id'];
            return;
        }
    }
    // 令牌无效或已失效：清除 Cookie
    setcookie('remember_token', '', time() - 3600, '/');
}

/** 清除「记住我」Cookie（退出登录时调用） */
function clearRememberMe(): void
{
    setcookie('remember_token', '', time() - 3600, '/');
}

// ------------------------------------------------------------
// CSRF 防护
// ------------------------------------------------------------

/** 获取当前会话的 CSRF 令牌（不存在则生成） */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** 输出隐藏的 CSRF 字段，放在每个表单中 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/** 校验 POST 请求中的 CSRF 令牌 */
function csrfVerify(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token']);
}

// ------------------------------------------------------------
// 输出与文本工具
// ------------------------------------------------------------

/**
 * 安全输出：转义 HTML 特殊字符，防止 XSS 攻击
 * @param string|null $value 原始文本
 * @return string 转义后的文本
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * 获取字符串第一个字符（大写），用于头像显示
 * 优先使用 mbstring 扩展以支持中文用户名
 */
function firstChar(string $str): string
{
    if (function_exists('mb_substr')) {
        return mb_strtoupper(mb_substr($str, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return strtoupper(substr($str, 0, 1));
}

/** 安全的字符串长度（按字符数计算，中文按 1 个字符计） */
function strLenSafe(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

// 每次页面加载时尝试用「记住我」Cookie 恢复登录状态
loginWithRememberCookie();

// 每次页面加载时记录一次访问（总访问量 + 独立访客）
trackVisit();
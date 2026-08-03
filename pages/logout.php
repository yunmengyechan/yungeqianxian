<?php
/**
 * 退出登录：销毁 Session 并清除「记住我」Cookie
 */
require_once __DIR__ . '/../includes/functions.php';

// 清空 Session 数据
$_SESSION = [];

// 销毁会话 Cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

// 清除「记住我」Cookie
clearRememberMe();

header('Location: index.php');
exit;
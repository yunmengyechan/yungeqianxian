<?php
/**
 * 入口文件
 * 访问网站根目录时自动跳转到首页（pages/index.php）
 */
if (headers_sent()) {
    echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=pages/index.php"></head><body></body></html>';
    exit;
}
header('Location: pages/index.php');
exit;
<?php
/**
 * 公共底部模板：页脚 + 页面收尾
 */
?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand"><img src="../assets/images/图标.png" alt="" class="logo-icon"><?= e(SITE_NAME) ?></div>
        <p class="footer-desc">《我的世界》网易版服务器 · 山头 · 搜打撤摸金 · 交流群：<?= e(QQ_GROUP_NAME) ?>（<?= e(QQ_GROUP_NUMBER) ?>）</p>
        <p class="footer-copy">© <?= date('Y') ?> <?= e(SITE_NAME) ?> 玩家社区 · 本站为玩家社区官网，与 Mojang / Microsoft 无关</p>
        <?php $visits = loadVisits(); ?>
        <p class="footer-visits">👁 累计访问 <?= number_format($visits['pv']) ?> 次 · 访客 <?= number_format($visits['uv']) ?> 人</p>
    </div>
</footer>

<script src="../assets/js/main.js"></script>
</body>
</html>
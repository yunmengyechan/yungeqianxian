<?php
/**
 * 首页：Hero 横幅、玩法介绍、服务器信息、加入我们
 */
require_once __DIR__ . '/../includes/functions.php';

$page_title = '首页';
$active_nav = 'home';

include __DIR__ . '/../includes/header.php';
?>

<!-- 注册成功提示 -->
<?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success">🎉 注册成功，欢迎加入<?= e(SITE_NAME) ?>！</div>
<?php endif; ?>

<!-- ============ Hero 横幅 ============ -->
<section class="hero">
    <div class="hero-content">
        <p class="hero-tag"><span></span> 网易版 · 山头服 · 搜打撤摸金</p>
        <h1 class="hero-title"><?= e(SITE_NAME) ?></h1>
        <p class="hero-sub">搜刮物资、狭路相逢、满载撤离<br>进图是新手，活着出来才是老手</p>
        <div class="hero-badges">
            <span class="badge">📦 <?= e(SERVER_VERSION) ?></span>
            <span class="badge">🛡 山头 · 搜打撤摸金</span>
        </div>
        <div class="hero-actions">
            <a href="#gameplay" class="btn btn-primary">查看玩法</a>
            <a href="<?= e(QQ_GROUP_LINK) ?>" target="_blank" rel="noopener" class="btn btn-outline">加入群聊</a>
            <a href="guestbook.php" class="btn btn-ghost">前往留言板</a>
        </div>
    </div>
    <div class="hero-stats">
        <div class="stat-card card">
            <div class="stat-num text-cyan">24/7</div>
            <div class="stat-label">全天开放</div>
        </div>
        <div class="stat-card card">
            <div class="stat-num text-gold">摸金</div>
            <div class="stat-label">核心玩法</div>
        </div>
    </div>
</section>

<!-- ============ 玩法介绍 ============ -->
<section class="section" id="gameplay">
    <div class="section-head">
        <h2 class="section-title">玩法介绍</h2>
        <p class="section-sub">简单说就是：进图搜东西、路上干架、活着把货带出来。就这三步，但每步都能要你命。</p>
    </div>
    <div class="cards-grid">
        <article class="card feature-card fade-in">
            <div class="card-icon"><img src="../assets/images/搜索.png" alt="搜集" loading="lazy"></div>
            <h3>搜集</h3>
            <p>进入废墟与地牢搜刮物资、弹药、装备与珍贵「摸金」战利品，眼光决定你的收获。</p>
        </article>
        <article class="card feature-card fade-in">
            <div class="card-icon"><img src="../assets/images/战斗.png" alt="战斗" loading="lazy"></div>
            <h3>战斗</h3>
            <p>与其他玩家狭路相逢，为争夺资源而战。枪械、近战、战术与配合，都由你来决定。</p>
        </article>
        <article class="card feature-card fade-in">
            <div class="card-icon"><img src="../assets/images/撤离.png" alt="撤离" loading="lazy"></div>
            <h3>撤离</h3>
            <p>携带战利品抵达撤离点才算胜利。撤离失败一切归零——每一步都要谨慎抉择。</p>
        </article>
    </div>
</section>

<!-- ============ 服务器信息 ============ -->
<section class="section" id="server">
    <div class="section-head">
        <h2 class="section-title">服务器信息</h2>
        <p class="section-sub">没什么花里胡哨的，稳定开服，想玩就来。</p>
    </div>
    <div class="info-grid">
        <div class="card info-card fade-in"><span class="info-icon">📦</span><h3>游戏版本</h3><p><?= e(SERVER_VERSION) ?></p></div>
        <div class="card info-card fade-in"><span class="info-icon">🎮</span><h3>核心模式</h3><p>山头 · 搜打撤 · 摸金</p></div>
        <div class="card info-card fade-in"><span class="info-icon">💬</span><h3>交流群</h3><p><?= e(QQ_GROUP_NAME) ?> · <?= e(QQ_GROUP_NUMBER) ?></p></div>
    </div>
</section>

<!-- ============ 加入我们 ============ -->
<section class="section" id="join">
    <div class="join-box card fade-in">
        <div class="join-info">
            <h2 class="join-title">加入我们</h2>
            <p class="join-desc">开服时间、组队招募、活动公告都在群里喊，想找队友的直接进。</p>
            <p class="join-line">交流群：<strong class="text-gold"><?= e(QQ_GROUP_NAME) ?></strong></p>
            <p class="join-line">群号：<strong class="text-cyan"><?= e(QQ_GROUP_NUMBER) ?></strong></p>
        </div>
        <div class="join-action">
            <a href="<?= e(QQ_GROUP_LINK) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-lg">一键加群</a>
            <p class="join-tip">点击按钮跳转 QQ 加群页面</p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
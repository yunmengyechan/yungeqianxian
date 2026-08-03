# 云阁前线 · 《我的世界》网易版山头服官网

纯 PHP + JSON 实现的军事风官网，无需数据库、无需任何外部依赖。

## 快速开始

1. 安装 PHP（推荐 8.0+，需要 `mbstring` 扩展，可选）
2. 进入项目目录启动内置服务器：

   ```bash
   php -S localhost:8000
   ```

3. 浏览器访问 <http://localhost:8000>（会自动跳转到首页 `pages/index.php`）

> 也可以直接把整个 `project` 目录部署到 Apache / Nginx + PHP 环境（宝塔、XAMPP 等）。
> 确保 `data` 目录对 PHP 进程有写入权限（Linux 下可执行 `chmod -R 775 data`）。
> 根目录 `.htaccess` 已配置 Gzip 压缩与静态资源缓存（Apache 生效）；
> Nginx 部署时请在站点配置中为 `data` 目录禁止访问，并可按需开启 gzip。

## 默认管理员账号

| 项目 | 值 |
| --- | --- |
| 用户名 | `admin` |
| 密码 | 见部署方修改（默认已改） |

给其他用户设置管理权限：在 `data/users.json` 中找到该用户，将其 `"is_admin"` 改为 `true`。
## 管理后台（调整山头邀请码）

1. 使用管理员账号登录
2. 导航栏会出现「管理后台」入口
3. 后台支持：添加山头、编辑山头名称/首领/介绍、调整邀请码（可手动输入或点击「随机生成」）、删除山头
4. 修改后的邀请码会同步展示在首页「山头招募」区块，玩家点击邀请码即可复制

非管理员访问后台会提示无权访问；未登录则跳转到登录页。

## 目录结构

```
/project
  /data
    users.json        用户数据（注册账号、管理员标记）
    messages.json     留言数据
    mountains.json    山头数据（邀请码等）
    .htaccess         禁止直接访问 JSON 文件（Apache）
  /includes
    functions.php     公共函数库（JSON 读写 / 用户验证 / Session / Cookie / CSRF）
    header.php        公共头部 + 顶部导航栏
    footer.php        公共页脚
  /pages
    index.php         首页（Hero、玩法、服务器信息、加入我们）
    login.php         登录页（支持「记住我」Cookie）
    register.php      注册页（用户名 / 密码 / 邮箱 / 游戏ID）
    guestbook.php     留言板（登录后可用，分页每页 10 条）
    admin.php         管理后台（仅管理员，管理山头与邀请码）
    logout.php        退出登录
  /assets
    css/style.css     军事风样式（军绿 #9CB380 + 沙金 #C9A227）
    js/main.js        导航菜单、下拉、表单验证、动画等交互
  index.php           入口文件（跳转到首页）
```

## 核心函数（includes/functions.php）

- `loadUsers()` / `saveUsers($users)` —— 读取 / 写入 users.json
- `loadMessages()` / `saveMessages($messages)` —— 读取 / 写入 messages.json
- `findUserByUsername($username)` —— 按用户名查找用户
- `getNextUserId()` / `getNextMessageId()` —— 获取下一个 ID
- `loadMountains()` / `saveMountains($mountains)` —— 读取 / 写入 mountains.json
- `getNextMountainId()` / `findMountainById($id)` —— 山头 ID 与查找
- `generateInviteCode()` —— 随机生成邀请码
- `isLoggedIn()` / `isAdmin()` —— 登录状态与管理权限判断
- 附赠：`currentUser()`、`findUserById()`、`isAdminUser()`、`e()`（XSS 转义）、
  `csrfToken()` / `csrfField()` / `csrfVerify()`（CSRF 防护）

## 安全与设计说明

- 密码使用 `password_hash()`（bcrypt）加密，登录用 `password_verify()` 校验
- JSON 读写均使用 `flock` 文件锁（读共享锁 / 写独占锁），避免并发写入损坏数据
- 所有用户输出经 `htmlspecialchars()` 转义，防止 XSS
- 表单带 CSRF 令牌校验；Cookie 标记 HttpOnly；登录后重建 Session
- 「记住我」采用随机令牌 + 哈希存储，30 天免登录
- 留言板按时间倒序、每页 10 条分页；自己的留言可删，管理员可删任意留言
- 响应式设计：手机端汉堡菜单、卡片自适应布局、淡入动画、发光边框与按钮悬停效果

## 自定义站点信息

在 `includes/functions.php` 顶部的「站点配置」区域修改：

- `SERVER_VERSION` —— 服务器支持版本
- `QQ_GROUP_NAME` / `QQ_GROUP_NUMBER` —— 交流群名称与群号
- `QQ_GROUP_LINK` —— 加群链接（https://qm.qq.com/q/5AgFXbFN3q）

> 注：`SERVER_PLAYERS`（在线人数）已移除，不再展示伪造人数。
> 若部署在 Nginx，`includes/functions.php` 内置了 data 目录访问拦截（与 Apache `.htaccess` 等效），无需额外配置。
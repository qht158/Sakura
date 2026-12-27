# Sakura (Optimized Fork)

> **上游来源与版权声明 / Upstream Attribution**
>
> 本仓库基于 **[Mashiro](https://2heng.xin/)** 的 WordPress 主题 **[mashirozx/Sakura](https://github.com/mashirozx/Sakura)** (`v3.3.8`) 二次维护与优化。
> 上游 Sakura 主题由 Mashiro 在 **Louie** 的 **[Siren](https://github.com/louie-senpai/Siren)** 与 **Fuzzz** 的 **Akina** 基础上演进，并包含 **[@Spirit](https://github.com/spirit1431007)** 等贡献者的工作。
>
> 本项目严格保留并沿用上游的 **GNU General Public License v2.0 or later** 开源协议（详见根目录 [`LICENSE`](LICENSE)），原主题版权与署名归原作者所有。

---

## 本分支主要优化内容

针对经典 `Sakura 3.3.8` 在现代多作者博客与国内网络环境下的常见痛点，本分支做了以下最小化、向后兼容的修复与增强：

1. **多作者头像独立解析**（`inc/theme_plus.php`）
   - 修复原版 `get_avatar_profile_url()` 在开启站长封面头像（`focus_logo`）后，把所有文章底部作者名片、状态卡片及作者主页头像全部覆盖为站长头像的问题。
   - 改为优先读取当前文章 / 作者页对应的真实作者头像，仅在无法识别作者时回退 `focus_logo`；首页顶部站长封面头像不受影响。
2. **多作者简介防串台**（`layouts/authorprofile.php`、`author.php`）
   - 修复原版在某位作者未填写个人简介时，自动兜底显示站长签名（`admin_des`）的问题；未填简介时统一显示中性占位提示。
   - `author.php` 改为优先读取 `get_queried_object()`，避免零文章作者页信息读取异常。
3. **中文昵称作者页链接 404 修复**（`inc/theme_plus.php`）
   - 原版 `siren_request()` 将作者链接改写为昵称但未对 URL 编码后的中文做解码，导致点击中文昵称作者链接进入 `404`。补齐 `urldecode()` 后，英文用户名与中文昵称作者页均可正常访问。
4. **无特色封面文章列表兜底改用作者头像**（`tpl/content.php`、`tpl/content-image.php`）
   - 圆形缩略图列表样式中，若文章未单独设置特色图片，改为显示该文章作者头像，替代原版内置随机图 `images/random/d-1~10.jpg`（设置过特色图片的文章仍优先展示文章封面）。
5. **文案与失效历史外链清理**（`tpl/content*.php`、`footer.php`）
   - 列表卡片零评论英文 `NOTHING` 统一改为 `暂无评论`。
   - 清理失效第三方安全徽标链接。
6. **PHP 8.2 弃用警告日志抑制**（`functions.php`、`inc/dash-scheme.php`）
   - 将 `functions.php` 中原版硬编码的 `error_reporting(E_ALL ^ E_NOTICE)` 调整为 `E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_USER_DEPRECATED`，并注释 `inc/dash-scheme.php` 中的调试开关，避免在 PHP 8.2+ 环境下强行覆盖站点配置导致旧插件弃用警告刷爆错误日志。
7. **附带可选 MU-Plugins**（`extras/mu-plugins/`）
   - `local-user-avatar.php`：支持本地自定义用户头像优先、纯数字 QQ 邮箱直连官方 QQ 头像、其余邮箱走国内 `weavatar.com` 镜像（替代已停服的 `gravatar.2heng.xin`）。
   - `site-optimizations.php`：为未滚动的透明顶栏增加柔和毛玻璃背景，提升亮色随机封面下的文字对比度（自动适配暗黑模式），并移除失效的中科大字体镜像引用。
8. **安全加固与 PHP 8.2 兼容修补**
   - 评论 QQ 号仅允许 `5-12` 位纯数字入库，并在后台列表与前台头像输出处统一转义；评论 Markdown 改用 `$wpdb->update()` 参数化写入并适配自定义表前缀，列存在性通过 option 标记缓存，避免每次评论全表查询。
   - 私密评论开关 AJAX 移除未登录入口并增加管理员权限与 nonce 校验，仅在开启私密评论功能时写入私密标记；脱敏改挂 `comment_text` 并新增 `rest_prepare_comment` 过滤，非管理员/非作者无法经评论接口读取私密正文。
   - 全部 REST 路由显式声明 `permission_callback`；图片上传要求登录并校验扩展名、真实 MIME 与 5 MB 大小上限；manifest 更新要求管理员权限并支持 GET/POST；Meting、QQ 信息、Bilibili 接口增加参数校验、请求超时与上游异常/空数据兜底。
   - 登录与注册模板回显统一转义、密码框不回填；注册前置检查 `users_can_register`、主题开关与 nonce，修正滑块校验条件并使用 `is_wp_error()` 处理创建用户失败。
   - 修复回复邮件未加引号的 `date(Y)` 与无父评论空指针、IPv4 地址库非 IPv4 输入、未初始化变量及 `sticky_posts` 类型问题导致的 PHP 8.2 警告或致命错误。
   - 修复窄屏/触屏下悬浮播放器被负 `left` 偏移锁在屏外及折叠态歌词未隐藏的问题；修正 Google Fonts 字体族分隔符，并将已停服的 Gravatar 镜像默认项改为留空回退官方服务。
9. **P2 细节与旧外链清理**
   - APlayer 基础 CSS 仅在开启悬浮播放器（`float_player_on`）时动态加载；移除已停服的腾讯微博与 Google+ 分享渠道（按钮列表、默认 `sites` 配置与分享地址模板），分享容器通过 `data-sites` 固定可用渠道白名单。
   - 登录页移除硬编码的 2012 年旧版 CDN jQuery 1.8.2，改用 WordPress 内置 jQuery（`login_enqueue_scripts` 入队，页脚内联脚本继续使用 `jQuery` 全局对象）；移除 404 页失效的第三方访问计数上报脚本，保留干净的 404 页面与返回链接。
   - 首页 Discovery、聚焦分区标题、列表/作品卡片标题及导航站名等非页面主标题改为 `<h2>`（文章/页面正文主标题仍保留 `<h1>`），同步更新桌面、移动端、暗黑模式样式与 JS 选择器以保持外观一致；同时清理 `tpl/content-thumb.php` 中对 `the_excerpt()` 返回值调用 `substr()` 引发的 PHP 8.1+ 弃用警告。
10. **底层性能、外链自托管与隐性 Bug 修复**
   - 默认开启本地加载主题 JS/CSS 与前端库（保留后台开关、`filemtime` 防缓存与原 CDN 回退分支）；移除失效默认背景与死域名回退地址，`imgError` 失败回退本地图片并防止重复触发。
   - 经典 GIF 表情、B 站雪碧图（正文、评论面板、RSS 与邮件通知）及懒加载占位 SVG 全部本地化；表情面板默认隐藏不再预载 32 张 GIF，首次展开时再切换 `data-src`；雪碧图高度写入 `transient` 缓存，无 `{{` 文本不构建替换表。
   - 实时搜索增加前端防抖、纯字符串多关键词匹配（避免特殊字符触发正则报错）与存储容错，服务端索引写入 1 小时 `transient` 并在文章/评论变更时自动失效；评论参与搜索上限 500 条；搜索弹层打开自动聚焦输入框。
   - 文章图片懒加载改用回调按属性重写（合并 `class`、`srcset` 迁移至 `data-srcset`、内联占位 SVG 与 `<noscript>` 原图），避免同行多图结构或类名被破坏；数据表 `dbDelta` 与默认行初始化改为按版本 option 门控，配置读取合并为单次查询。
   - 清理 PJAX 下切背景与番剧分页重复绑定、剪贴板/懒加载实例与 TOC 监听累积；修复手动暗黑模式被白天背景恢复逻辑覆盖和夜间误删 Cookie 的问题；GA4 改在 PJAX 成功后按完整路径（含查询串）上报并去除评论翻页虚增 PV。
   - `header.php` 补齐 SEO 插件下 `<title>` 去重保护、meta 属性转义与 GA 参数转义，移除模板硬编码响应头并恢复移动端可缩放；同时加固代理 IP 解析与 `[show_ip]`、点赞参数/频率限制、`type_3` 头像请求超时与缓存、移除全局多余脚本并给 GitHub 卡片 iframe 做响应式懒加载，移除后台重复外链懒加载脚本。

---

## 安装与使用

1. 下载本仓库，确保主题目录命名为 **`Sakura`** 后放入 WordPress 的 `/wp-content/themes/Sakura/`，在后台「外观 → 主题」启用。
2. 主题默认本地加载主题 JS/CSS 与前端库并附带 `filemtime` 版本防缓存（在「Sakura 主题设置 → CDN」可切换回 CDN 分支）。
3. 如需启用附带的国内头像解析与磨砂顶栏优化，可将 `extras/mu-plugins/` 下的 PHP 文件按需复制到 `/wp-content/mu-plugins/`。

---

## 致谢与上游链接

- 原版 Sakura 仓库：<https://github.com/mashirozx/Sakura>
- 原版主题文档：<https://2heng.xin/theme-sakura/>
- 上游 Siren：<https://github.com/louie-senpai/Siren>
- 开源协议：[GPL-2.0-or-later](LICENSE)

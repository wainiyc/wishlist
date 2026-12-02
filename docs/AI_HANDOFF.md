# AI 接管文档

> 适用对象：零上下文的 AI 或新维护者。目标：**30 分钟内定位入口、运行、验证**。
> 本文档基于 2026-12-02 对旧项目 `D:\DeepSeekHarness\心愿清单项目` 的实际勘察生成。凡本机未验证的结论，均标注「待确认」。

## 0. 30 秒速览

- **项目**：心愿清单（Wishlist）—— 单用户个人心愿记录站。不需要注册登录，记下想要的东西、标记已买、看花了多少钱。
- **技术栈**：原生 PHP 8.1+（兼容 7.4）+ PDO + MySQL 5.7/MariaDB 10.3。**无框架、无 Composer、无 Node 构建、无前端打包**。
- **入口**：`src/index.php`（主页）、`src/install.php`（初始化引导）、`src/install_api.php`（初始化接口）、`src/api.php`（写操作）。
- **构建**：**没有构建步骤**。把 `dist/` 里的文件上传到站点根目录即运行。
- **运行**：`cd src && php -S 127.0.0.1:8000 -t .` → 浏览器打开 `http://127.0.0.1:8000/`
- **测试**：`python tests/selfcheck.py`（六场景静态自检，无需 PHP/MySQL）；人工验收清单见 `docs/部署说明.md` 第 15 节
- **数据表**：单表 `wish_items`（10 字段 + 2 索引），`sql/schema.sql` 由初始化第 2 步自动执行
- **版本**：`1.0.0`（`src/includes/bootstrap.php` 的 `WISH_VERSION`）
- **硬约束**：CSP 禁止内联脚本与 `style=""`；`config.php` 存在即视为已初始化；站点无登录机制，不能公开分享网址。

## 1. 文档来源与差异说明

| 原文档 | 判定 | 处理 |
| --- | --- | --- |
| `源码/开发说明.md`（355 行 / 11 章） | **可用，接近完整** | 迁移为 `docs/开发文档.md`；目录示意图 `源码/` 改为 `src/`；原文件保留原文未改，两份仅路径引用不同 |
| `部署/部署说明.md`（488 行 / 16 章） | **可用** | 迁移为 `docs/部署说明.md`，正文一字未改；文首加映射说明：文中 `部署/` 即本仓库 `dist/`；`dist/部署说明.md` 原样保留 |
| `源码/.gitignore` | 可用 | 保留在 `src/.gitignore` 原样；根目录另写一份仓库级 `.gitignore` |
| 缺口：README、CHANGELOG、版本总览、自动化自检、集中的已知坑清单 | — | 由 `README.md`、`CHANGELOG.md`、`docs/版本总览.md`、`tests/selfcheck.py`、本文档第 8 节补齐 |

**没有需要脱敏的内容**：`config.php` 由安装程序生成、不在包内；`uploads/` 只有 `.htaccess` 与占位 `index.html`；全项目扫不到硬编码绝对路径、真实 IP、明文密码。这是本项目与其它迁移项目最大的不同——原项目本身就很干净。

**未迁移**：`部署/部署.zip`（51 KB，与 `dist/` 内容重复的二进制包，按约定不入库）。需要时由 `dist/` 重新压缩即可。

## 2. 业务硬约束（不能改 / 改前必须确认）

1. **改代码前须获用户明确同意**（用户长期要求）。未实机验证的改动必须如实说明。
2. **CSP 禁止内联脚本与内联样式**：`bootstrap.php` 下发 `script-src 'self'`、`style-src 'self'`。在模板里写 `<script>...</script>` 或 `style="..."` 会被浏览器直接拦截且不报后端错误——这是本项目最容易踩的坑。新增 JS/CSS 一律放 `assets/` 并用 `<link>` / `<script src>` 引入。
3. **`config.php` 是唯一的初始化判据**：`is_file(WISH_ROOT . '/config.php')`。不要改成检查数据库连接或 settings 表，否则会出现「装了一半也能进主页」。
4. **`config.php` 由程序生成，绝不入库**：它含数据库密码。初始化第 4 步用 `var_export` + 临时文件 + `rename()` 原子写入，权限 `0640`，顶部有 `WISH_APP` 常量保护（直接访问返回 404）。不要手写、不要提交、不要从本机复制到服务器。
5. **无登录机制**：任何知道网址的人都能查看和修改全部数据。不要「顺手加个简单的登录」——需求明确是无账号系统；需要保护就用 Web 层 Basic Auth（`docs/部署说明.md` 第 14 节）。
6. **图片路径必须走白名单**：数据库只存 `uploads/年月日_时分秒_随机串.扩展名` 的相对路径；读写前必须过 `safe_upload_relative_path()`。不要用用户上传的原始文件名。
7. **删除即物理删除**：`delete` 动作会同时删除记录与图片文件，不可恢复。前端已有自定义确认弹窗，不要移除。
8. **移回心愿必须保留 `record_date`**：`restore` 只把 `status` 置 0 并清空购买字段，不改记录日期。这是有意的产品行为（记录的是「当初想要的时间」）。
9. **上传大小由环境决定，不由代码决定**：应用层不检查 MIME、不限制大小（有意的产品选择）。实际限制来自 `upload_max_filesize` / `post_max_size` / `client_max_body_size`。不要「顺手加个 5MB 上限」，那会改变需求。
10. **静态资源版本号**：模板引用带 `?v=WISH_VERSION`。改 CSS/JS 后必须提升 `bootstrap.php` 的 `WISH_VERSION`，否则用户看到旧样式。
11. **会话与 CSRF**：所有写操作必须 `verify_csrf_or_fail()`。Session 名 `wishlist_session`，`SameSite=Lax`，HTTPS 下自动加 `secure`。
12. **版本只增不改**：禁止覆盖 `releases/vX.Y.Z/`；归档脚本检测到同版本已存在时报错退出。
13. **旧项目零改动**：`D:\DeepSeekHarness\心愿清单项目` 保持原样作为回退源。

## 3. 代码地图

```
wishlist/
├── README.md / CHANGELOG.md / .gitignore / .gitattributes
├── src/                          站点根目录（可整体上传，15 个运行文件）
│   ├── index.php                 主页：初始化检查 → 查 4 条 SQL → 渲染 home.php
│   ├── install.php               初始化表单（已初始化则 302 回主页）
│   ├── install_api.php           action=test / action=init_step&step=1..4
│   ├── api.php                   写操作：create/update/delete/purchase/restore
│   ├── includes/
│   │   ├── bootstrap.php         WISH_ROOT/WISH_APP/WISH_VERSION、时区、Session、CSRF、6 条安全响应头
│   │   ├── helpers.php           配置读取、PDO、JSON、Flash、日期、金额、上传、日志（30 个函数）
│   │   └── icons.php             内联 SVG 图标库
│   ├── views/
│   │   ├── home.php              主界面（双面板服务端渲染）
│   │   └── error.php             数据库异常时的友好错误页
│   ├── assets/                   base.css / app.css / install.css / app.js / install.js / favicon.svg
│   ├── sql/schema.sql            建表 SQL（初始化第 2 步执行）
│   ├── uploads/                  图片目录（.htaccess 禁脚本 + index.html 防列表）
│   ├── .gitignore                排除 /config.php 与 /uploads/*
│   └── 开发说明.md               原文保留（docs/开发文档.md 为适配版）
├── dist/                         部署包 = src/ 去掉 `.gitignore` 与 `开发说明.md`，另含 `部署说明.md`
├── docs/                         AI_HANDOFF / 开发文档 / 部署说明 / 版本总览
├── tests/selfcheck.py            六场景静态自检
└── releases/v1.0.0/              源码快照 + 文档快照 + 功能说明 + SHA256SUMS
```

### 调用链

**主页（读）**

```
index.php
  → includes/bootstrap.php（Session / CSRF / 安全头 / 时区）
      → includes/helpers.php
  → is_configured()？否 → 302 install.php
  → db() 取 PDO
  → 4 条查询：心愿列表(status=0)、已购列表(status=1)、两组统计
  → views/home.php（服务端渲染两个面板，CSP 友好的外部资源）
```

**写操作（写）**

```
浏览器 fetch POST api.php (FormData)
  → bootstrap.php
  → is_configured()？否 → 409
  → 方法必须 POST，否则 405
  → CONTENT_LENGTH 超限 → 413
  → verify_csrf_or_fail() → 419
  → switch $_POST['action'] → handle_create / update / delete / purchase / restore
  → 校验 → 事务性写库（含图片文件的存/删）→ set_flash() → JSON
  → 前端 window.location.reload() → pull_flash() 显示 Toast
```

**初始化（一次性）**

```
install.php（config.php 存在则 302 回主页）
  → assets/install.js 串行发请求
      → install_api.php?action=test        测试连接（不写任何东西）
      → install_api.php?action=init_step&step=1  连接数据库
                                        &step=2  执行 sql/schema.sql 建表
                                        &step=3  检查/创建 uploads 并验证可写
                                        &step=4  原子写入 config.php（0640）
  → 全部成功后跳主页
```

## 4. 运行

### 4.1 本地（PHP 内置服务器）

```bash
# 1. 先在 MySQL 里建一个空库（utf8mb4）
# 2. 启动
cd src
php -S 127.0.0.1:8000 -t .

# 3. 浏览器打开 http://127.0.0.1:8000/
#    首次访问会自动跳到 install.php，填数据库信息 → 四步初始化
```

**预期**：初始化弹窗四步依次变绿（连接数据库 → 创建数据表 → 准备图片目录 → 写入配置文件），随后自动进主页。刷新不再出现初始化页。

`uploads/` 需对 PHP 进程可写；站点根目录在初始化阶段需可写（要生成 `config.php`）。

**本机状态**：当前机器**未安装 PHP**，以上未实机执行，标记待确认。

### 4.2 宝塔部署

见 `docs/部署说明.md`。三个必须做的动作：

1. 把 `dist/` 内全部文件上传到站点根目录（不要多套一层目录）；
2. 站点根目录与 `uploads/` 的所有者设为 `www`、权限 755；
3. Nginx 下在 `include enable-php-XX.conf;` **之前**加禁止 `uploads/` 执行脚本的规则（`.htaccess` 只对 Apache 生效）。

## 5. 测试

| 手段 | 覆盖 | 依赖 | 状态 |
| --- | --- | --- | --- |
| `python tests/selfcheck.py` | 六场景：结构完整、引用可达（含 JS 语法 `node --check`）、`dist` 与 `src` 一致、敏感信息排除、版本一致、文档归档完整 | Python 3（有 Node 时额外校验 JS 语法） | 已通过 |
| `docs/部署说明.md` 第 15 节 | 15 项部署验收（含「删除 config.php 后重新进入初始化」这类状态回归） | 真实 PHP + MySQL | 待确认（本机无 PHP） |
| 手工功能回归 | 增/改/删/标记已购/移回/统计/图片预览/移动端布局 | 真实环境 | 待确认 |

本项目**没有单元测试框架**（无 Composer，PHPUnit 用不了）。`tests/selfcheck.py` 是纯静态检查，不替代真实环境的冒烟测试。

## 6. 数据模型

单表 `wish_items`：

| 字段 | 类型 | 说明 |
| --- | --- | --- |
| `id` | INT UNSIGNED AI | 主键 |
| `name` | VARCHAR(255) NOT NULL | 心愿名称 |
| `image_path` | VARCHAR(255) NULL | 相对路径，如 `uploads/20261113_231500_ab12cd34ef56.jpg` |
| `price` | DECIMAL(10,2) DEFAULT 0.00 | 价格（元） |
| `record_date` | DATE NOT NULL | 记录日期（移回心愿时保持不变） |
| `remark` | TEXT NULL | 备注 |
| `status` | TINYINT DEFAULT 0 | `0`=心愿清单，`1`=已购买 |
| `purchase_date` | DATE NULL | 购买日期 |
| `purchase_source` | VARCHAR(255) NULL | 购买来源 |
| `created_at` / `updated_at` | DATETIME | 自动维护 |

索引：`idx_status_record_date(status, record_date)`、`idx_status_purchase_date(status, purchase_date)`。

**状态机**：`0 --purchase--> 1 --restore--> 0`。`delete` 从任一状态直接删除（含图片）。

## 7. 版本策略

- 单一版本线，语义化版本。
- 改版本要同步四处：`src/includes/bootstrap.php` 的 `WISH_VERSION`、`README.md`、`CHANGELOG.md`、`docs/版本总览.md`。
- 发布流程：升版本 → 更新 CHANGELOG → `python tests/selfcheck.py` 通过 → `python tests/selfcheck.py --archive X.Y.Z` → 提交并打 tag。
- 归档幂等：目标目录已存在时脚本以退出码 1 结束，不覆盖。

## 8. 已知坑

1. **CSP 静默拦截内联脚本**：页面看起来正常但 JS 不执行、控制台报 `Refused to execute inline script`。这是本项目出现「改了没效果」的头号原因。
2. **`config.php` 删了才能重装，但数据不会清**：重新初始化会沿用已有 `wish_items` 表。想清空必须先在 phpMyAdmin 删表。
3. **初始化第 4 步失败**：几乎都是站点根目录不可写。`chown -R www:www` 后重试，已完成的步骤会自动跳过。
4. **Nginx 下上传目录仍可能执行脚本**：`uploads/.htaccess` 只对 Apache 生效，Nginx 必须手动加规则，且必须放在 `include enable-php-*.conf;` 之前。
5. **浏览器看到宝塔默认页**：站点根目录残留 `index.html`，它优先于 `index.php`。删掉即可。
6. **上传大图失败但无明确报错**：`post_max_size` 超限时 `$_POST` 和 `$_FILES` 双双为空，`api.php` 会返回 413 提示；若调了 PHP 没调 Nginx（`client_max_body_size`），Nginx 会直接 413 且页面无提示。
7. **改了 CSS 没生效**：`?v=WISH_VERSION` 仍指向旧值，浏览器用缓存。提升 `WISH_VERSION`。
8. **`session.use_strict_mode` 导致的会话失效**：PHP 会话目录不可写时 CSRF 校验会持续 419。
9. **图片删除后列表仍显示**：`image_path` 有值但文件已不在（手工删了 `uploads/` 内容）。属数据不一致，需修数据库或重新上传。
10. **`src/开发说明.md` 与 `docs/开发文档.md` 是同一份的不同版本**：前者原文未改（路径写 `源码/`），后者适配了新路径。改技术内容时**两份都要改**，或以后只维护 `docs/` 版本。

## 9. 验收清单

交付前逐项确认：

- [x] 源码相对旧项目逐字节一致（39 文件校验通过，`部署.zip` 按约定不入库）
- [x] `dist/` 与 `src/` 的运行文件完全一致
- [x] 无硬编码绝对路径、无真实 IP、无明文凭据（`config.php` 本就不在包内）
- [x] `uploads/` 仅含 `.htaccess` 与占位 `index.html`
- [x] `python tests/selfcheck.py` 六场景全部通过
- [x] `releases/v1.0.0/` 含源码快照、文档快照、`SHA256SUMS.txt`、功能说明
- [x] 旧项目 `D:\DeepSeekHarness\心愿清单项目` 零改动
- [ ] `php -S` 启动 + 四步初始化实跑（**待确认**，本机无 PHP）
- [ ] 添加/编辑/标记已购/移回/删除的端到端功能回归（**待确认**）
- [ ] 宝塔实机部署 + Nginx 禁脚本规则生效（**待确认**）

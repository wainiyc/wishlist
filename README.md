# 心愿清单

一个不需要注册、不需要登录的个人心愿记录站。记下想要的东西、标记已买、看花了多少钱。

原生 PHP + PDO + MySQL，**无框架、无 Composer、无构建步骤**——把文件传到服务器就能跑。

> 零上下文的接管者请直接读 [`docs/AI_HANDOFF.md`](docs/AI_HANDOFF.md)，目标是在 30 分钟内定位入口、运行、验证。

## 功能

- **心愿清单**：按记录日期倒序排列，卡片显示图片、名称、价格、备注
- **标记已购买**：填写购买日期（默认今天）与来源，自动进入「已购买」面板
- **移回心愿**：购买记录可以退回心愿清单，**原记录日期保持不变**
- **图片**：每条记录一张图，服务端随机命名存本地，数据库只存相对路径
- **统计**：心愿总数与总价、已购总数与已花费总额
- **移动端优先**：底部弹窗、FAB 悬浮按钮、安全区适配；桌面端双列卡片
- **零配置启动**：首次访问进初始化页，四步向导自动建表并生成 `config.php`

## 快速开始

```bash
# 1. 准备一个空数据库（字符集 utf8mb4）
# 2. 启动（无需安装任何依赖）
cd src
php -S 127.0.0.1:8000 -t .

# 3. 浏览器打开 http://127.0.0.1:8000/
#    首次访问自动跳初始化页，填数据库信息 → 四步向导 → 进主页
```

环境要求：PHP 7.4+（推荐 8.1/8.2）+ `pdo_mysql`、`session`（`mbstring` 可选，缺失时自动回退）+ MySQL 5.7 / 8.0 / MariaDB 10.3+。

宝塔部署见 [`docs/部署说明.md`](docs/部署说明.md)（16 章，含权限、上传限制、Nginx 禁脚本规则、15 项验收清单）。

## 目录结构

```
wishlist/
├── src/                    站点根目录（直接上传即用）
│   ├── index.php           主页
│   ├── install.php         初始化页面
│   ├── install_api.php     测试数据库 / 四步初始化接口
│   ├── api.php             增删改、标记购买、移回
│   ├── includes/           bootstrap（Session/CSRF/安全头）· helpers（30 个工具函数）· icons
│   ├── views/              home.php · error.php
│   ├── assets/             base.css · app.css · install.css · app.js · install.js · favicon
│   ├── sql/schema.sql      建表 SQL（初始化自动执行）
│   └── uploads/            图片目录（.htaccess 禁脚本）
├── dist/                   部署包（= src 去掉 .gitignore 与开发说明）
├── docs/                   接管文档 · 开发文档 · 部署说明 · 版本总览
├── tests/selfcheck.py      六场景静态自检
└── releases/v1.0.0/        版本归档
```

**没有 `config.php`**——它由初始化程序在站点根目录自动生成，含数据库密码，已被 `.gitignore` 排除。

## 安全设计

| 项 | 做法 |
| --- | --- |
| CSRF | 所有写操作校验 Session token（`SameSite=Lax` + HTTPS 下 `secure`） |
| XSS | 所有输出经 `htmlspecialchars`；图片路径白名单正则 |
| SQL 注入 | 全部 PDO 预处理，不拼接用户输入 |
| 上传 | 服务端随机文件名、剥离可执行扩展名、`.htaccess` 禁脚本、Nginx 额外规则 |
| 响应头 | CSP（禁内联）、`nosniff`、`X-Frame-Options`、`Referrer-Policy: no-referrer`、`noindex` |
| 配置保护 | `config.php` 顶部常量守卫，直接访问返回 404；权限 0640 |
| 错误处理 | 详情写 PHP 日志，页面只显示通用原因 |

> ⚠️ 本项目**没有登录机制**，任何知道网址的人都能查看和操作。请勿公开分享地址；如需保护，在 Web 层配置 Basic Auth（见部署说明第 14 节）。

## 版本

当前 **1.0.0**。变更记录见 [`CHANGELOG.md`](CHANGELOG.md)。

## 文档

| 文档 | 用途 |
| --- | --- |
| [`docs/AI_HANDOFF.md`](docs/AI_HANDOFF.md) | 接管入口：代码地图、调用链、已知坑、验收清单 |
| [`docs/开发文档.md`](docs/开发文档.md) | 设计目标、请求流程、初始化机制、数据库、API、校验与上传、本地开发 |
| [`docs/部署说明.md`](docs/部署说明.md) | 宝塔部署全流程、权限、上传限制、Nginx/Apache、故障对照表 |
| [`docs/版本总览.md`](docs/版本总览.md) | 版本线与发布流程 |

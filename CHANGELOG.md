# 变更记录

格式遵循 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)，版本号遵循语义化版本。

## [1.0.0] - 2026-11-13

首个版本。

### 新增

- **心愿清单**：按记录日期倒序展示，卡片含图片、名称、价格、备注
- **已购买面板**：标记已购买时记录购买日期与来源，按购买日期倒序
- **移回心愿**：清空购买字段、保留原记录日期
- **图片上传**：每条记录一张图，服务端随机命名（`uploads/年月日_时分秒_随机串.扩展名`），数据库只存相对路径；删除或替换时同步清理旧文件
- **统计卡**：心愿总数/总价、已购总数/已花费总额
- **四步初始化向导**：连接数据库 → 执行 `sql/schema.sql` 建表 → 检查 `uploads/` 可写 → 原子写入 `config.php`（临时文件 + `rename()`，权限 0640）
- **重新初始化**：删除 `config.php` 即可重新进入初始化页，已有表与数据沿用
- **移动端适配**：底部弹窗、FAB 悬浮按钮、iPhone 安全区；桌面端双列卡片
- **交互细节**：图片本地预览、点击查看大图、自定义删除确认弹窗、Tab 键盘方向键、弹窗焦点循环与 Esc 关闭

### 安全

- 所有写操作校验 CSRF Token（Session `SameSite=Lax`，HTTPS 下自动 `secure`）
- 全部 SQL 使用 PDO 预处理
- 所有 HTML 输出经 `htmlspecialchars`；图片路径经白名单正则校验
- 响应头：CSP（`script-src 'self'`、`style-src 'self'`，禁内联）、`X-Content-Type-Options: nosniff`、`X-Frame-Options: SAMEORIGIN`、`Referrer-Policy: no-referrer`、`X-Robots-Tag: noindex`、`Cache-Control: no-store`
- `config.php` 顶部 `WISH_APP` 常量守卫，直接访问返回 404
- `uploads/.htaccess` 禁止脚本执行与目录列表；部署文档另附 Nginx 规则
- 错误详情只写 PHP 错误日志，页面显示通用原因

### 说明

- 无登录/注册机制（产品需求如此）。任何知道网址的人都能访问，部署后请勿公开分享
- 应用层不限制图片格式与大小（有意的产品选择），实际限制来自 PHP 与 Nginx 配置
- 仅在 Ubuntu + 宝塔 + Nginx/Apache 环境验证过部署流程

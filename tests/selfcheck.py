#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""心愿清单 静态自检：六场景，无需 PHP 与 MySQL。

用法：
  python tests/selfcheck.py                  运行六场景静态自检
  python tests/selfcheck.py --archive X.Y.Z  幂等归档当前版本（已存在快照则拒绝）

退出码：0 = 全部通过；1 = 存在失败。
"""
import hashlib
import os
import re
import shutil
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, "src")
DIST = os.path.join(ROOT, "dist")
DOCS = os.path.join(ROOT, "docs")
VERSION = "1.0.0"
RELEASE = os.path.join(ROOT, "releases", "v" + VERSION)

# src 与 dist 的合理差异（其余文件必须逐字节一致）
SRC_ONLY = {".gitignore", "开发说明.md"}
DIST_ONLY = {"部署说明.md"}

# src 中登录后可运行的入口与模块
ENTRIES = ["index.php", "install.php", "install_api.php", "api.php"]
INCLUDES = ["includes/bootstrap.php", "includes/helpers.php", "includes/icons.php"]
VIEWS = ["views/home.php", "views/error.php"]
ASSETS = ["assets/base.css", "assets/app.css", "assets/install.css",
          "assets/app.js", "assets/install.js", "assets/favicon.svg"]

results = []


def report(name, ok, detail=""):
    results.append((name, ok, detail))
    print("[%s] %s%s" % ("PASS" if ok else "FAIL", name, (" - " + detail) if detail else ""))


def rel(path):
    return os.path.relpath(path, ROOT).replace("\\", "/")


def read(path):
    with open(path, encoding="utf-8", errors="ignore") as fh:
        return fh.read()


def sha256(path):
    h = hashlib.sha256()
    with open(path, "rb") as fh:
        for chunk in iter(lambda: fh.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def scenario1():
    """场景1：结构完整性。"""
    issues = []
    for entry in ENTRIES:
        p = os.path.join(SRC, entry)
        if not os.path.exists(p):
            issues.append("missing: " + entry)
        elif "<?php" not in read(p):
            issues.append("not a php file: " + entry)
    for entry in INCLUDES + VIEWS + ASSETS + ["sql/schema.sql"]:
        if not os.path.exists(os.path.join(SRC, entry.replace("/", os.sep))):
            issues.append("missing: " + entry)
    for entry in ["uploads/.htaccess", "uploads/index.html"]:
        if not os.path.exists(os.path.join(SRC, entry.replace("/", os.sep))):
            issues.append("missing: " + entry)
    for entry in ENTRIES + INCLUDES + VIEWS + ASSETS + ["sql/schema.sql"]:
        if not os.path.exists(os.path.join(DIST, entry.replace("/", os.sep))):
            issues.append("dist missing: " + entry)
    # 入口文件必须以 <?php 开头（不能有 BOM 或前置空白）
    for entry in ENTRIES:
        p = os.path.join(SRC, entry)
        if os.path.exists(p):
            head = open(p, "rb").read(5)
            if not head.startswith(b"<?php"):
                issues.append("bad header: " + entry)
    report("S1 结构完整性", not issues,
           "entries=%d, modules=%d, issues=%d%s"
           % (len(ENTRIES), len(INCLUDES) + len(VIEWS) + len(ASSETS) + 1, len(issues),
              (" | " + "; ".join(issues[:6])) if issues else ""))


def scenario2():
    """场景2：引用可达性 —— PHP require、模板资源引用、JS 语法、前后端 action 对应。"""
    issues = []
    checked = 0
    php_files = []
    for dp, dn, fn in os.walk(SRC):
        for f in fn:
            if f.endswith(".php"):
                php_files.append(os.path.join(dp, f))

    # 2a. require / include 的 __DIR__ 相对路径必须存在
    for p in php_files:
        s = read(p)
        for m in re.findall(r"(?:require|include)(?:_once)?\s+__DIR__\s*\.\s*'([^']+)'", s):
            checked += 1
            target = os.path.normpath(os.path.join(os.path.dirname(p), m.lstrip("/").replace("/", os.sep)))
            if not os.path.exists(target):
                issues.append("%s: require 目标不存在 %s" % (os.path.basename(p), m))

    # 2b. 模板中引用的 assets 文件必须存在
    for p in php_files:
        for m in re.findall(r'(?:href|src)="(assets/[^"?#]+)', read(p)):
            checked += 1
            if not os.path.exists(os.path.join(SRC, m.replace("/", os.sep))):
                issues.append("%s: 资源不存在 %s" % (os.path.basename(p), m))

    # 2c. JS 语法（node --check，仅当 node 可用）
    node_ok = shutil.which("node") is not None
    js_checked = 0
    if node_ok:
        for js in ["assets/app.js", "assets/install.js"]:
            p = os.path.join(SRC, js.replace("/", os.sep))
            r = subprocess.run(["node", "--check", p], capture_output=True, text=True)
            js_checked += 1
            if r.returncode != 0:
                issues.append("%s 语法错误: %s" % (js, (r.stderr or "").strip().splitlines()[:1]))

    # 2d. 前后端 action 对应
    api_src = read(os.path.join(SRC, "api.php"))
    be_actions = set(re.findall(r"\$action\s*===\s*'([a-z_]+)'", api_src))
    fe_text = read(os.path.join(SRC, "assets", "app.js")) + read(os.path.join(SRC, "views", "home.php"))
    fe_actions = set(re.findall(r"['\"](create|update|delete|purchase|restore)['\"]", fe_text))
    missing = fe_actions - be_actions
    if missing:
        issues.append("前端用了后端未实现的 action: " + ", ".join(sorted(missing)))

    ins_src = read(os.path.join(SRC, "install_api.php"))
    ins_actions = set(re.findall(r"['\"](test|init_step)['\"]", ins_src))
    for need in ("test", "init_step"):
        if need not in ins_actions:
            issues.append("install_api.php 缺 action: " + need)

    report("S2 引用与接口可达性", not issues,
           "requires+assets=%d, js_checked=%d, backend_actions=%d, issues=%d%s"
           % (checked, js_checked, len(be_actions), len(issues),
              (" | " + "; ".join(issues[:6])) if issues else ""))


def scenario3():
    """场景3：dist 与 src 的运行文件逐字节一致。"""
    issues = []

    def collect(base):
        out = {}
        for dp, dn, fn in os.walk(base):
            for f in fn:
                p = os.path.join(dp, f)
                out[os.path.relpath(p, base).replace(os.sep, "/")] = sha256(p)
        return out

    src_files = collect(SRC)
    dist_files = collect(DIST)
    expected_in_dist = {k: v for k, v in src_files.items() if k not in SRC_ONLY}
    for k in sorted(expected_in_dist):
        if k not in dist_files:
            issues.append("dist 缺失: " + k)
        elif dist_files[k] != expected_in_dist[k]:
            issues.append("dist 内容不一致: " + k)
    extra = set(dist_files) - set(expected_in_dist) - DIST_ONLY
    for k in sorted(extra):
        issues.append("dist 多余: " + k)
    for k in sorted(SRC_ONLY):
        if k in dist_files:
            issues.append("dist 不应含: " + k)
    for k in sorted(DIST_ONLY):
        if k not in dist_files:
            issues.append("dist 缺少: " + k)
    report("S3 部署包与源码一致性", not issues,
           "src=%d, dist=%d, issues=%d%s"
           % (len(src_files), len(dist_files), len(issues),
              (" | " + "; ".join(issues[:6])) if issues else ""))


def scenario4():
    """场景4：敏感信息排除。"""
    issues = []
    gi_path = os.path.join(ROOT, ".gitignore")
    if not os.path.exists(gi_path):
        issues.append(".gitignore missing")
    else:
        g = read(gi_path)
        for token in ["config.php", "src/uploads/*", ".DS_Store"]:
            if token not in g:
                issues.append("gitignore missing: " + token)
    if not os.path.exists(os.path.join(SRC, ".gitignore")):
        issues.append("src/.gitignore missing（应排除 /config.php）")
    else:
        s = read(os.path.join(SRC, ".gitignore"))
        for token in ["/config.php", "/uploads/*"]:
            if token not in s:
                issues.append("src/.gitignore missing: " + token)

    # 4a. 初始化产物不得存在
    for p in [os.path.join(SRC, "config.php"), os.path.join(DIST, "config.php"),
              os.path.join(SRC, "install.lock")]:
        if os.path.exists(p):
            issues.append("初始化产物入库: " + rel(p))

    # 4b. uploads 只允许 .htaccess 与 index.html
    for base in (os.path.join(SRC, "uploads"), os.path.join(DIST, "uploads")):
        if os.path.isdir(base):
            for f in os.listdir(base):
                if f not in (".htaccess", "index.html"):
                    issues.append("uploads 含非占位文件: %s/%s" % (rel(base), f))

    # 4c. 疑似真实凭据
    suspicious = [
        (r"['\"]password['\"]\s*=>\s*['\"](?!数据库密码|your-password|change-me)[^'\"]{6,}['\"]",
         "疑似硬编码数据库密码"),
        (r"\b(?:\d{1,3}\.){3}\d{1,3}\b", "出现 IP 地址"),
        (r"[A-Za-z0-9+/]{40,}={0,2}", "出现超长随机串（疑似密钥）"),
    ]
    skip_dirs = {".git", "releases", "__pycache__"}
    hits = []
    for dp, dn, fn in os.walk(ROOT):
        dn[:] = [d for d in dn if d not in skip_dirs]
        for f in fn:
            if not f.endswith((".php", ".js", ".css", ".md", ".sql", ".txt", ".html")):
                continue
            p = os.path.join(dp, f)
            s = read(p)
            for pattern, label in suspicious:
                for mm in re.finditer(pattern, s):
                    frag = mm.group(0)
                    # 放行示例与文档中的占位
                    if "127.0.0.1" in frag or "0.0.0.0" in frag or "example" in frag.lower():
                        continue
                    if label == "出现 IP 地址" and re.fullmatch(r"\d+\.\d+\.\d+\.\d+", frag) is None:
                        continue
                    hits.append("%s ← %s: %s" % (rel(p), label, frag[:36]))
                    break
    for h in sorted(set(hits)):
        issues.append(h)
    report("S4 敏感信息排除", not issues,
           "issues=%d%s" % (len(issues), (" | " + "; ".join(issues[:5])) if issues else ""))


def scenario5():
    """场景5：版本号一致性。"""
    issues = []
    boot = read(os.path.join(SRC, "includes", "bootstrap.php"))
    m = re.search(r"define\('WISH_VERSION',\s*'([^']+)'\)", boot)
    if not m:
        issues.append("bootstrap.php 未找到 WISH_VERSION")
    elif m.group(1) != VERSION:
        issues.append("WISH_VERSION=%s != %s" % (m.group(1), VERSION))

    for t in ["README.md", "CHANGELOG.md", "docs/版本总览.md", "docs/AI_HANDOFF.md"]:
        p = os.path.join(ROOT, t.replace("/", os.sep))
        if not os.path.exists(p):
            issues.append("missing: " + t)
        elif VERSION not in read(p):
            issues.append("版本号未同步: " + t)

    if os.path.basename(RELEASE) != "v" + VERSION:
        issues.append("release 目录名与版本不匹配")
    report("S5 版本号一致性", not issues,
           "version=%s, issues=%d%s" % (VERSION, len(issues),
                                        (" | " + "; ".join(issues[:6])) if issues else ""))


def scenario6():
    """场景6：文档与归档完整性。"""
    issues = []
    required = ["README.md", "CHANGELOG.md", ".gitignore",
                "docs/AI_HANDOFF.md", "docs/开发文档.md",
                "docs/部署说明.md", "docs/版本总览.md", "tests/selfcheck.py"]
    for t in required:
        if not os.path.exists(os.path.join(ROOT, t.replace("/", os.sep))):
            issues.append("missing: " + t)

    h = os.path.join(DOCS, "AI_HANDOFF.md")
    if os.path.exists(h):
        s = read(h)
        for section in ["30 秒速览", "文档来源与差异说明", "业务硬约束", "代码地图",
                        "调用链", "测试", "数据模型", "版本策略", "已知坑", "验收清单"]:
            if section not in s:
                issues.append("AI_HANDOFF 缺章节: " + section)

    for f in ["SHA256SUMS.txt", "功能说明.md", "CHANGELOG.md"]:
        if not os.path.exists(os.path.join(RELEASE, f)):
            issues.append("release missing: " + f)

    sums = os.path.join(RELEASE, "SHA256SUMS.txt")
    if os.path.exists(sums):
        content = read(sums)
        for sub in ("source", "docs"):
            base = os.path.join(RELEASE, sub)
            if not os.path.isdir(base):
                issues.append("release missing dir: " + sub)
                continue
            for dp, dn, fn in os.walk(base):
                for f in fn:
                    p = os.path.join(dp, f)
                    if sha256(p) not in content:
                        issues.append("哈希未记录: " + os.path.relpath(p, RELEASE).replace("\\", "/"))
    report("S6 文档与归档完整性", not issues,
           "issues=%d%s" % (len(issues), (" | " + "; ".join(issues[:6])) if issues else ""))


def scenario_archive(version):
    """幂等归档：同版本快照已存在则拒绝覆盖。"""
    vdir = "v" + version
    target = os.path.join(ROOT, "releases", vdir)
    snap = os.path.join(target, "source")
    if os.path.isdir(snap) and os.listdir(snap):
        report("S7 归档幂等性", False, "快照已存在，拒绝覆盖: " + vdir)
        return
    os.makedirs(snap, exist_ok=True)
    os.makedirs(os.path.join(target, "docs"), exist_ok=True)
    for item in os.listdir(SRC):
        s = os.path.join(SRC, item)
        d = os.path.join(snap, item)
        if os.path.isdir(s):
            shutil.copytree(s, d, dirs_exist_ok=True)
        else:
            shutil.copy2(s, d)
    for f in ["AI_HANDOFF.md", "开发文档.md", "部署说明.md", "版本总览.md"]:
        s = os.path.join(DOCS, f)
        if os.path.exists(s):
            shutil.copy2(s, os.path.join(target, "docs", f))
    for f in ["README.md", "CHANGELOG.md"]:
        s = os.path.join(ROOT, f)
        if os.path.exists(s):
            shutil.copy2(s, os.path.join(target, f))

    lines = []
    for dp, dn, fn in os.walk(target):
        dn.sort()
        fn.sort()
        for f in fn:
            if f == "SHA256SUMS.txt":
                continue
            p = os.path.join(dp, f)
            lines.append("%s  %s" % (sha256(p), os.path.relpath(p, target).replace("\\", "/")))
    with open(os.path.join(target, "SHA256SUMS.txt"), "w", encoding="utf-8", newline="\n") as fh:
        fh.write("\n".join(lines) + "\n")
    report("S7 归档幂等性", True, "已创建 %s，记录 %d 个文件哈希" % (vdir, len(lines)))


def main():
    if len(sys.argv) >= 3 and sys.argv[1] == "--archive":
        scenario_archive(sys.argv[2])
        return 0 if results and results[-1][1] else 1
    print("心愿清单 selfcheck v%s" % VERSION)
    print("ROOT=%s" % ROOT)
    print("-" * 66)
    for fn in (scenario1, scenario2, scenario3, scenario4, scenario5, scenario6):
        try:
            fn()
        except Exception as e:
            report(fn.__name__, False, "exception: %r" % e)
    passed = sum(1 for _, ok, _ in results if ok)
    print("-" * 66)
    print("RESULT: %d/%d PASS" % (passed, len(results)))
    print("NOTE: PHP 运行与初始化流程需真实 PHP+MySQL，本机未安装，待确认")
    return 0 if passed == len(results) else 1


if __name__ == "__main__":
    sys.exit(main())

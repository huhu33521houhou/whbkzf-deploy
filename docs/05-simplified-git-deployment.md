# 武汉博科智丰 — 简化版 Git + Docker 部署文档

> **场景**：服务器已经手动跑了 nginx / php-fpm / mysql 三个 Docker 容器，运行良好。
>
> **目标**：用 Git 管理代码，本地改完 push，服务器一行命令同步主题文件，**不动现有容器**。
>
> **不在本文档范围**：完整的 docker-compose 重建容器流程（见 [04-git-docker-deployment.md](04-git-docker-deployment.md)），
> 服务器初始环境搭建（见 [03-alibaba-cloud-deployment.md](03-alibaba-cloud-deployment.md)）。

---

## 🎯 工作流总览

```
┌──────────────────────────────────────────────────────────────┐
│                                                              │
│  本地 Windows                                                │
│                                                              │
│  ┌──────────────────────────┐                                │
│  │  PHPStudy WordPress      │                                │
│  │  themes/whbkzf/  ────────┼─┐                              │
│  └──────────────────────────┘ │ 软链接(Junction)             │
│                               ▼                              │
│  ┌──────────────────────────┐ ┌────────────────────────┐    │
│  │  deploy/theme/whbkzf/  ◄─┘ │  Git 仓库               │    │
│  │  ↑ 实际文件               │  → git push             │    │
│  └──────────────────────────┘ └────────────┬───────────┘    │
│                                            │                 │
└────────────────────────────────────────────┼─────────────────┘
                                             │
                                             ▼ git pull
┌──────────────────────────────────────────────────────────────┐
│                                                              │
│  阿里云服务器                                                 │
│                                                              │
│  /data/deploy/  ◄─── git pull origin main                    │
│       │                                                       │
│       │ rsync                                                 │
│       ▼                                                       │
│  /data/www/whbkzf/wp-content/themes/whbkzf/                  │
│       ↓                                                       │
│  现有容器（nginx + php-fpm + mysql）继续运行不动              │
│                                                              │
└──────────────────────────────────────────────────────────────┘
```

**关键设计**：
- **本地软链接**：PHPStudy 主题目录指向 `deploy/theme/whbkzf/`，改一份两边同步
- **服务器 rsync**：增量同步主题文件到 WordPress，不重建容器
- **OPcache 重置**：让 PHP 立即读到新代码，不重启 PHP-FPM 容器

---

## 📦 已完成的步骤

✅ 本地 `deploy/` 目录已创建并初始化为 Git 仓库
✅ 代码已推送到 https://github.com/zhouslZ8/whbkzf-deploy
✅ 本地软链接已配置（PHPStudy 主题 → deploy/theme/whbkzf）

---

## 🚀 服务器首次配置（一次性）

### Step 1: SSH 登录服务器

```bash
ssh ubuntu@你的服务器IP
```

### Step 2: 确认现有环境

```bash
# 看现有容器
docker ps

# 应该看到 nginx、php-fpm、mysql 三个容器都在跑

# 确认 WordPress 主题目录路径（一般是 /data/www/whbkzf/wp-content/themes/whbkzf）
ls -la /data/www/whbkzf/wp-content/themes/whbkzf/style.css
```

### Step 3: 配置 GitHub 私有仓库认证

**推荐方式：SSH key**

```bash
# 1. 服务器生成 SSH key（如果还没有）
ssh-keygen -t ed25519 -C "aliyun-server"
# 一路回车，不设密码

# 2. 显示公钥
cat ~/.ssh/id_ed25519.pub
```

把输出的公钥（`ssh-ed25519 AAAA...` 整段）复制下来，
浏览器打开 https://github.com/settings/ssh/new，
- Title: `aliyun-server`
- Key: 粘贴公钥
- 点 "Add SSH key"

```bash
# 3. 测试连接
ssh -T git@github.com
# 看到 "Hi zhouslZ8! You've successfully authenticated" 就成功了
```

### Step 4: clone 仓库到服务器

```bash
cd /data
git clone git@github.com:zhouslZ8/whbkzf-deploy.git deploy
cd deploy
ls
# 应该看到 docker-compose.yml、Dockerfile、theme/、scripts/ 等
```

### Step 5: 第一次同步主题（覆盖现有的）

```bash
# 1. 备份现有主题（保险起见）
sudo cp -r /data/www/whbkzf/wp-content/themes/whbkzf \
    /data/www/whbkzf/wp-content/themes/whbkzf.bak.$(date +%Y%m%d)

# 2. 安装 rsync（如果没有）
sudo apt install -y rsync

# 3. 同步主题文件
sudo rsync -av --delete \
    /data/deploy/theme/whbkzf/ \
    /data/www/whbkzf/wp-content/themes/whbkzf/

# 4. 修复权限（PHP-FPM 容器内 www-data UID=33）
sudo chown -R 33:33 /data/www/whbkzf/wp-content/themes/whbkzf
sudo find /data/www/whbkzf/wp-content/themes/whbkzf -type d -exec chmod 755 {} \;
sudo find /data/www/whbkzf/wp-content/themes/whbkzf -type f -exec chmod 644 {} \;

# 5. 清 PHP OPcache
docker exec php-fpm php -r "opcache_reset(); echo 'OK';"
```

打开浏览器访问网站，确认正常 → 主题已通过 Git 接管。

### Step 6: 给 deploy.sh 加执行权限

```bash
cd /data/deploy
chmod +x scripts/*.sh
```

---

## 📝 日常更新流程（核心）

### 在本地（Windows）

```bash
# 1. 打开 PHPStudy，本地预览改动
# 2. 改代码（任何编辑器，任何位置改都可以，因为软链接同步）
#    可以改 D:\phpstudy_pro\...\themes\whbkzf\xxx.php
#    也可以改 d:\zhousl_work\learn_code\cms\deploy\theme\whbkzf\xxx.php
#    （两个目录是同一份文件！）

# 3. 改完后到 deploy 目录提交
cd d:\zhousl_work\learn_code\cms\deploy
git status                          # 看改了什么
git add -A
git commit -m "fix: 调整首页轮播图样式"
git push
```

### 在服务器

```bash
ssh ubuntu@你的服务器IP

cd /data/deploy
bash scripts/deploy-simple.sh
```

`deploy-simple.sh` 自动完成：
1. ✅ `git pull origin main`
2. ✅ rsync 同步 `theme/whbkzf/` 到 `/data/www/whbkzf/wp-content/themes/whbkzf/`
3. ✅ 修复文件权限
4. ✅ `docker exec php-fpm` 清 OPcache，新代码立即生效
5. ✅ 如果改了 nginx/php 配置，会提示需要手动操作

整个过程 5-10 秒。

### 一行命令版（更省事）

不用 SSH 登录，直接在本地一行：

```bash
ssh ubuntu@你的服务器IP "cd /data/deploy && bash scripts/deploy-simple.sh"
```

---

## 🔗 本地软链接说明

### 当前状态

PHPStudy 的 `themes/whbkzf` 现在是一个 **Junction 软链接**，指向 deploy 目录：

```
D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf
    └─→ d:\zhousl_work\learn_code\cms\deploy\theme\whbkzf
```

备份在：
```
D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf.bak
```

### 验证软链接

```bash
# Windows PowerShell
Get-Item "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf" | Select-Object LinkType,Target
# 应该看到 LinkType: Junction
```

### 如果想恢复（移除软链接）

```bash
# Git Bash 或 PowerShell
rmdir "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf"
mv "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf.bak" \
   "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf"
```

### 重新创建软链接（如果不小心删了）

```bash
# PowerShell
powershell -Command "New-Item -ItemType Junction -Path 'D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf' -Target 'd:\zhousl_work\learn_code\cms\deploy\theme\whbkzf'"
```

> 💡 **Junction vs SymLink**：Windows 上有两种软链接：
> - **Junction**（目录联接）：不需要管理员权限，只能链接本地目录，最适合这个场景
> - **SymLink**（符号链接）：需要管理员权限或开启开发者模式，能跨盘符、跨文件
>
> 我们用的是 Junction。

---

## 🛠️ 常见操作速查

### 查看本次部署改了什么

```bash
# 服务器上执行 deploy-simple.sh 时，会自动列出本次变更
# 也可以手动看：
cd /data/deploy
git log --oneline -10
git show HEAD --stat
```

### 回滚到上一个版本

```bash
# 服务器上
cd /data/deploy
git log --oneline -5     # 找到上一个 commit hash

# 回滚到指定版本
git reset --hard <commit-hash>

# 重新同步主题
bash scripts/deploy-simple.sh
```

### 查看 PHP 错误日志

```bash
# 服务器
tail -f /data/www/whbkzf/wp-content/php-error.log

# 或者容器日志
docker logs --tail 100 php-fpm
docker logs --tail 100 nginx
```

### Nginx 配置改了怎么办

`deploy-simple.sh` 会提示你手动操作。Nginx 配置文件路径取决于你创建容器时的挂载，常见情况：

```bash
# 如果 Nginx 容器挂载了 /data/nginx/conf.d
sudo cp /data/deploy/nginx/conf.d/whbkzf.conf /data/nginx/conf.d/

# 测试配置 + 重载
docker exec nginx nginx -t
docker exec nginx nginx -s reload
```

### PHP 配置改了怎么办

```bash
# 如果 PHP 容器挂载了 /data/php/conf.d
sudo cp /data/deploy/php/conf.d/wordpress.ini /data/php/conf.d/

# 重启 PHP-FPM
docker restart php-fpm
```

---

## ⚠️ 注意事项

### 1. 主题以外的文件改动

`deploy-simple.sh` 只同步 `theme/whbkzf/` 目录。如果你改了：

- **插件**（`wp-content/plugins/`） → 不在 Git 管理，需要手动上传
- **wp-config.php** → 不在 Git 管理（含密码），需要直接在服务器编辑
- **WordPress 核心** → 通过 WordPress 后台自动更新

### 2. 数据库改动

数据库（文章、菜单、Customizer 设置）**不通过 Git 同步**，是 WordPress 后台直接操作的。
本地和服务器的数据库各自独立。如果需要同步：

```bash
# 本地 → 服务器
mysqldump ... > local-db.sql
scp local-db.sql server:/tmp/
docker exec -i mysql mysql -u whbkzf -p whbkzf < /tmp/local-db.sql

# 服务器 → 本地
docker exec mysql mysqldump -u whbkzf -p whbkzf > server-db.sql
# 本地 phpMyAdmin 导入
```

### 3. uploads 目录

新上传的图片在 WordPress 后台直接管理，不在 Git 里。如果本地新增了图片想推到服务器：

```bash
# 仅传新增/修改的图片
rsync -avz --update \
    "D:/phpstudy_pro/phpstudy_pro/WWW/whbkzf/wp-content/uploads/" \
    ubuntu@服务器IP:/data/www/whbkzf/wp-content/uploads/
```

### 4. .env 文件

**永远不要提交 .env 到 Git！** `.gitignore` 已经排除了。
本场景下其实你不一定需要 .env（因为容器都已经启动了），仅在以后需要重建容器时才用得上。

### 5. mysql/init/whbkzf.sql

这个文件是给**首次创建 MySQL 容器时自动导入**用的。你的容器已经在跑了不会用到它。
建议处理方式：

```bash
# 选 1：保留（备份用，反正不会被自动执行）
# 选 2：从 Git 仓库删除（避免数据库密码哈希泄露）
cd d:\zhousl_work\learn_code\cms\deploy
git rm mysql/init/whbkzf.sql
git commit -m "remove initial sql dump"
git push
```

---

## 🐛 故障排查

### Q1: 服务器 `git pull` 报"权限被拒绝"

SSH key 没配好：

```bash
# 1. 测试连接
ssh -T git@github.com

# 2. 如果失败，重新生成
ssh-keygen -t ed25519 -C "aliyun-server"
cat ~/.ssh/id_ed25519.pub
# 把输出贴到 GitHub Settings → SSH keys
```

### Q2: 服务器 rsync 报错

```bash
# 安装 rsync
sudo apt install -y rsync

# 或者降级用 cp
sudo cp -r /data/deploy/theme/whbkzf/. \
    /data/www/whbkzf/wp-content/themes/whbkzf/
```

### Q3: 同步后浏览器看不到改动

PHP OPcache 缓存：

```bash
# 清 OPcache
docker exec php-fpm php -r "opcache_reset(); echo 'OK';"

# 或者重启 PHP-FPM
docker restart php-fpm

# 浏览器强刷（Ctrl+Shift+R）
```

### Q4: 本地软链接失效

如果不小心把 PHPStudy 主题目录删了：

```bash
# 1. 验证 deploy 目录还在
ls "d:/zhousl_work/learn_code/cms/deploy/theme/whbkzf/"

# 2. 重新创建软链接
powershell -Command "New-Item -ItemType Junction -Path 'D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf' -Target 'd:\zhousl_work\learn_code\cms\deploy\theme\whbkzf'"
```

### Q5: GitHub push 时报连接错误

国内访问 GitHub 不稳定，多重试几次。或者：

```bash
# 配置代理（如果有）
git config --global http.proxy http://127.0.0.1:7890
git config --global https.proxy http://127.0.0.1:7890

# 取消代理
git config --global --unset http.proxy
git config --global --unset https.proxy
```

---

## 📚 相关文档

- [03-alibaba-cloud-deployment.md](03-alibaba-cloud-deployment.md) — 服务器初始环境搭建（容器创建、防火墙、SSL）
- [04-git-docker-deployment.md](04-git-docker-deployment.md) — 完整的 docker-compose 部署方案（适合新服务器）
- [../deploy/](../deploy/) — 部署项目仓库本身

---

## 🎯 总结

| 角色 | 操作 |
|------|------|
| **本地修改** | 在 `deploy/theme/whbkzf/` 或 `PHPStudy/themes/whbkzf/`（两边同步）改代码 |
| **本地预览** | 浏览器打开 PHPStudy 站点，刷新即可看到改动 |
| **本地提交** | `cd deploy && git add -A && git commit -m "..." && git push` |
| **服务器部署** | `ssh server "cd /data/deploy && bash scripts/deploy-simple.sh"` |

整个流程从原来的 5 步（打包→SCP→解压→替换→重启）缩短为 **本地 push + 服务器一行命令**。

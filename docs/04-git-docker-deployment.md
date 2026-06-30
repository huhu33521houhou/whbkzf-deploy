# 武汉博科智丰网站 — Git + Docker Compose 部署文档

> 目标：把本地 → 服务器的部署流程从手动 SCP 上传改为 Git 推送 + 一键部署。
>
> 工作流：本地修改代码 → `git push` → 服务器 `bash deploy.sh`（自动 git pull + 重启容器）。

---

## 📐 整体架构

```
┌─────────────────────────────────────────────────────────────────┐
│                                                                 │
│   本地开发环境                       GitHub                     │
│  ┌──────────────┐    git push      ┌──────────────┐             │
│  │ deploy/      │ ───────────────► │ whbkzf-deploy│             │
│  │  - 主题文件  │                  │   私有仓库    │             │
│  │  - Docker    │                  └──────┬───────┘             │
│  │    配置      │                         │ git pull            │
│  └──────────────┘                         ▼                     │
│                                  ┌─────────────────────┐        │
│                                  │  阿里云 ECS 服务器  │        │
│                                  │  /data/deploy/      │        │
│                                  │  bash deploy.sh     │        │
│                                  │  ┌───────────────┐  │        │
│                                  │  │ Docker Compose│  │        │
│                                  │  │  ┌─────────┐  │  │        │
│                                  │  │  │  Nginx  │  │  │        │
│                                  │  │  └────┬────┘  │  │        │
│                                  │  │       │       │  │        │
│                                  │  │  ┌────▼────┐  │  │        │
│                                  │  │  │ PHP-FPM │  │  │        │
│                                  │  │  └────┬────┘  │  │        │
│                                  │  │       │       │  │        │
│                                  │  │  ┌────▼────┐  │  │        │
│                                  │  │  │  MySQL  │  │  │        │
│                                  │  │  └─────────┘  │  │        │
│                                  │  └───────────────┘  │        │
│                                  └─────────────────────┘        │
└─────────────────────────────────────────────────────────────────┘
```

**核心思路**：
- **Git 仓库只放可版本化的内容**：主题代码、Docker 配置、部署脚本
- **不进 Git 的内容**：WordPress 核心（自动下载）、uploads（一次 SCP）、密码（.env 单独管理）
- **Docker Compose 一键管理**：3 个容器一条命令启停
- **自定义 PHP 镜像**：扩展预装到镜像里，不用每次手动装

---

## 📁 项目结构

```
deploy/
├── docker-compose.yml          # 3 容器编排
├── Dockerfile                   # PHP-FPM + 扩展 + WP-CLI
├── .env.example                # 环境变量模板（提交到 Git）
├── .env                        # 真实密码（不提交！）
├── .gitignore                  # Git 忽略规则
├── .dockerignore               # Docker 构建忽略规则
│
├── nginx/conf.d/
│   └── whbkzf.conf             # Nginx 站点配置
│
├── php/conf.d/
│   └── wordpress.ini           # PHP 优化配置
│
├── theme/
│   └── whbkzf/                 # 自定义主题（全部 33 个文件）
│       ├── style.css
│       ├── functions.php
│       ├── inc/                # captcha/contact-form/customizer/job-meta
│       └── assets/             # css/js/img
│
├── mysql/init/
│   └── whbkzf.sql              # 初始数据库（首次部署自动导入）
│
└── scripts/
    ├── setup.sh                # 首次部署
    ├── deploy.sh               # 日常更新
    └── generate-wp-config.sh   # 从 .env 生成 wp-config.php
```

---

## 🚀 第一阶段：本地准备

### 1.1 项目已初始化完成

`d:\zhousl_work\learn_code\cms\deploy\` 目录下所有文件已创建完毕，Git 仓库已初始化并完成首次提交。

```bash
cd d:\zhousl_work\learn_code\cms\deploy
git log --oneline
# 应该看到：1ba6f60 feat: WordPress Docker Compose 部署项目初始化
```

### 1.2 在 GitHub 创建私有仓库

1. 打开 https://github.com/new
2. 仓库名建议 `whbkzf-deploy`
3. **必须选择 Private**（含数据库 SQL，不能公开）
4. **不要**勾选 "Initialize this repository with README/.gitignore"（已经有了）
5. 创建后复制仓库 URL（如 `https://github.com/your-username/whbkzf-deploy.git`）

### 1.3 推送代码到 GitHub

```bash
cd d:\zhousl_work\learn_code\cms\deploy

# 关联远程仓库（替换为你的实际 URL）
git remote add origin https://github.com/your-username/whbkzf-deploy.git

# 推送（首次需要登录 GitHub）
git push -u origin main
```

> 💡 **GitHub 登录方式**：
> - Windows 一般会弹出 GitHub Desktop 或浏览器登录窗口
> - 如果没有，需要在 GitHub Settings → Developer settings → Personal access tokens 创建 token，把 token 当作密码用
> - 推荐安装 [GitHub CLI](https://cli.github.com/)：`gh auth login` 一键登录

---

## 🖥️ 第二阶段：服务器首次部署

> 前置条件：服务器已经按 `docs/03-alibaba-cloud-deployment.md` 装好 Docker。
> 如果服务器已经手动跑了 nginx / php-fpm / mysql 容器，先看 [第五阶段：从已有容器迁移](#-第五阶段从已有容器迁移)。

### 2.1 SSH 到服务器

```bash
ssh ubuntu@你的服务器IP
```

### 2.2 克隆仓库

```bash
# 进入数据目录
cd /data

# 克隆仓库（替换为你的实际 URL）
git clone https://github.com/your-username/whbkzf-deploy.git deploy
cd deploy
```

> 💡 **私有仓库怎么 clone**：
> - 推荐用 SSH key：本地 `ssh-keygen -t ed25519` → 复制 `~/.ssh/id_ed25519.pub` 到 GitHub Settings → SSH keys
> - 或者用 HTTPS + Personal Access Token：clone 时密码填 token

### 2.3 配置环境变量

```bash
# 复制模板
cp .env.example .env

# 编辑（填入真实值）
nano .env
```

**必填项**：

| 变量 | 说明 | 示例 |
|------|------|------|
| `DOMAIN` | 你的域名 | `whbkzf.com` |
| `MYSQL_ROOT_PASSWORD` | MySQL root 密码 | 强密码（16+ 位） |
| `MYSQL_PASSWORD` / `DB_PASSWORD` | WordPress 数据库用户密码 | 与上面不同的强密码 |

> 💡 `AUTH_KEY` 等 8 个盐值留空即可，setup.sh 会自动从 WordPress API 获取。

> ⚠️ **保存后立即检查 .env 不会被 git 提交**：
> ```bash
> git status
> # .env 应该不出现，只有 .env.example
> ```

### 2.4 运行首次部署脚本

```bash
bash scripts/setup.sh
```

脚本会自动完成：

1. ✅ 创建 `/data/www/whbkzf/`、`/data/nginx/logs/`、`/data/cert/` 等目录
2. ✅ 下载 WordPress 中文版到 `/data/www/whbkzf/`
3. ✅ 复制主题到 `/data/www/whbkzf/wp-content/themes/whbkzf/`
4. ✅ 从 `.env` 生成 `wp-config.php`
5. ✅ 设置文件权限（www-data UID 33）
6. ✅ 创建 Docker 网络 `wp-net` 和数据卷 `mysql_data`
7. ✅ 把 Nginx 配置中的 `your-domain.com` 替换为你的域名

### 2.5 启动容器

```bash
docker compose up -d
```

**首次启动**会做这些事情：

- 拉取 `nginx:1.23` 镜像
- 拉取 `mysql:8.0` 镜像
- 根据 `Dockerfile` **构建** 自定义 PHP-FPM 镜像（约 5-15 分钟，取决于网速）
- 启动 3 个容器
- MySQL 容器首次启动会自动执行 `mysql/init/whbkzf.sql` 导入初始数据库

```bash
# 查看容器状态
docker compose ps

# 应该看到 3 个容器都是 Up
# 如果某个容器是 Exit，看日志：
docker compose logs nginx
docker compose logs php-fpm
docker compose logs mysql
```

### 2.6 上传媒体文件（仅首次）

本地 Windows 执行：

```bash
cd D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\

# 打包 uploads（202MB，几分钟）
tar -czf wp-uploads.tar.gz wp-content/uploads/

# 上传到服务器
scp wp-uploads.tar.gz ubuntu@你的服务器IP:/tmp/
```

服务器执行：

```bash
cd /data/www/whbkzf/
sudo tar -xzf /tmp/wp-uploads.tar.gz
sudo chown -R 33:33 wp-content/uploads
rm /tmp/wp-uploads.tar.gz

# 验证
ls wp-content/uploads/
# 应该看到 2026/ 等年份目录
```

### 2.7 替换数据库中的本地域名

数据库导入时是本地的 `http://whbkzf.local`，需要换成服务器域名/IP：

```bash
# 用 Dockerfile 里预装的 WP-CLI 一键替换（自动处理序列化数据）
docker exec -it php-fpm wp --allow-root --path=/var/www/html \
  search-replace 'http://whbkzf.local' 'http://你的服务器IP或域名' --all-tables
```

预期输出表格，告诉你每张表替换了多少条记录。

### 2.8 浏览器测试

打开 `http://你的服务器IP` 或 `http://你的域名`：

- ✅ 看到首页正常显示，主题样式生效
- ✅ 图片正常加载（uploads 已传）
- ❌ 如果 502：`docker compose logs nginx` 看错误
- ❌ 如果"建立数据库连接出错"：检查 `.env` 中数据库密码是否与初始 SQL 中一致

---

## 📝 第三阶段：日常更新流程

这就是你以后开发的标准节奏：

### 3.1 本地修改代码

比如改了主题里的 `front-page.php`：

```bash
cd d:\zhousl_work\learn_code\cms\deploy

# 修改主题文件
# 注意：修改的是 deploy/theme/whbkzf/front-page.php
# 不是 D:\phpstudy_pro\... 下的原文件
```

> ⚠️ **重要**：本地开发时如果要本地预览（PHPStudy 环境），需要把 `deploy/theme/whbkzf/` 里改的文件也复制到 `D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\themes\whbkzf\` 才能本地看效果。
>
> 推荐做法：以 `deploy/theme/whbkzf/` 为唯一真实来源，本地开发改这里，然后通过软链接或脚本同步到 PHPStudy 目录。或者直接在 PHPStudy 改，定期复制回 `deploy/`。具体方式可以后续优化。

### 3.2 提交并推送

```bash
cd d:\zhousl_work\learn_code\cms\deploy

git add -A
git commit -m "feat: 调整首页轮播图样式"
git push
```

### 3.3 服务器一键部署

```bash
ssh ubuntu@你的服务器IP

cd /data/deploy
bash scripts/deploy.sh
```

`deploy.sh` 会自动完成：

1. ✅ `git pull origin main`
2. ✅ 把 `theme/whbkzf/` 同步到 `/data/www/whbkzf/wp-content/themes/whbkzf/`
3. ✅ 检测 `Dockerfile` 是否变更，需要时重新构建 PHP 镜像
4. ✅ `docker compose up -d` 启动/更新容器
5. ✅ `nginx -s reload` 平滑重载 Nginx 配置

整个过程 5-30 秒（不需要重建镜像的话）。

> 💡 **更省事的做法**：在服务器上配 GitHub Actions 自动部署或 webhook，push 后自动触发 `deploy.sh`。这是后续可以优化的方向。

---

## 🔒 第四阶段：配置 HTTPS（可选）

按 `docs/03-alibaba-cloud-deployment.md` Step 10 申请并下载 SSL 证书后：

### 4.1 上传证书

```bash
# 本地
scp 你的域名_public.crt ubuntu@服务器IP:/data/cert/whbkzf.com.pem
scp 你的域名.key ubuntu@服务器IP:/data/cert/whbkzf.com.key

# 服务器：设置权限
sudo chmod 600 /data/cert/*.key
sudo chmod 644 /data/cert/*.pem
```

### 4.2 切换 Nginx 配置为 HTTPS 版本

编辑 [deploy/nginx/conf.d/whbkzf.conf](deploy/nginx/conf.d/whbkzf.conf)：

1. 注释掉文件开头的 HTTP server 块
2. 取消 HTTPS 部分（文件末尾）的注释

可以本地修改后 `git push`，再服务器 `bash scripts/deploy.sh`。

### 4.3 更新 wp-config.php

修改 [deploy/scripts/generate-wp-config.sh](deploy/scripts/generate-wp-config.sh) 中两行（搜索 `WP_HOME`）：

```php
// 把
// define('WP_HOME',    'https://${DOMAIN}');
// define('WP_SITEURL', 'https://${DOMAIN}');

// 改为（去掉 // 注释）
define('WP_HOME',    'https://${DOMAIN}');
define('WP_SITEURL', 'https://${DOMAIN}');
```

服务器上执行：

```bash
cd /data/deploy
git pull
bash scripts/generate-wp-config.sh /data/www/whbkzf
docker exec php-fpm php -r "echo 'wp-config 已更新';"
```

### 4.4 替换数据库 URL 为 HTTPS

```bash
docker exec -it php-fpm wp --allow-root --path=/var/www/html \
  search-replace 'http://你的域名' 'https://你的域名' --all-tables
```

---

## 🔄 第五阶段：从已有容器迁移

如果服务器已经按旧文档手动跑起来了 nginx / php-fpm / mysql 容器，要切换到 docker-compose 管理。

### 5.1 备份现有数据（保险）

```bash
# 备份数据库
docker exec mysql mysqldump -u root -p'你的密码' --all-databases > /data/backup/before-migrate-$(date +%Y%m%d).sql

# 备份 wp-content
sudo tar -czf /data/backup/wp-content-before-migrate-$(date +%Y%m%d).tar.gz -C /data/www/whbkzf wp-content/
```

### 5.2 检查 MySQL 数据卷

```bash
docker inspect mysql --format='{{range .Mounts}}{{.Type}}: {{.Source}} → {{.Destination}}{{println}}{{end}}'
```

**两种情况**：

- **A. 命名卷**（比如 `mysql_data`）：记下卷名，docker-compose.yml 中已声明 `external: true`，直接复用
- **B. 绑定挂载**（比如 `/data/mysql/data`）：需要修改 `docker-compose.yml` 的 mysql 服务 `volumes`：
  ```yaml
  volumes:
    - /data/mysql/data:/var/lib/mysql        # 改成你的实际路径
    - ./mysql/init:/docker-entrypoint-initdb.d:ro
  ```
  并注释掉文件末尾的 `volumes:` 段中 `mysql_data: external: true`

### 5.3 停止并删除旧容器

```bash
# 按依赖反向停止
docker stop nginx php-fpm
docker rm nginx php-fpm

# MySQL 最后停（数据在卷里，不会丢）
docker stop mysql
docker rm mysql
```

### 5.4 用 docker-compose 重新启动

```bash
cd /data/deploy
docker compose up -d
```

新容器会：
- 复用现有的 `wp-net` 网络（因为声明了 `external: true`）
- 复用现有的 `mysql_data` 卷或 `/data/mysql/data` 路径（数据保持）
- 复用现有的 `/data/www/whbkzf/` 目录
- 由于 MySQL 数据卷已存在数据，`mysql/init/whbkzf.sql` **不会**被执行（Docker 只在数据卷为空时执行 init 脚本）

### 5.5 验证

```bash
# 容器状态
docker compose ps
# 全部 Up

# 数据库还在
docker exec mysql mysql -u whbkzf -p'密码' whbkzf -e "SHOW TABLES;"

# 网站还能访问
curl -I http://localhost/
# HTTP/1.1 200 OK
```

---

## 📋 速查表

### Docker Compose 常用命令

```bash
cd /data/deploy

# 启动所有容器
docker compose up -d

# 查看状态
docker compose ps

# 查看日志（实时）
docker compose logs -f
docker compose logs -f nginx     # 只看某个

# 重启某个容器
docker compose restart php-fpm

# 停止全部（保留容器）
docker compose stop

# 停止并删除容器（数据卷不会删）
docker compose down

# 重建镜像（修改 Dockerfile 后）
docker compose build php-fpm
docker compose up -d
```

### 调试常用命令

```bash
# 进入容器
docker exec -it php-fpm bash
docker exec -it mysql mysql -u root -p

# 查看 PHP 扩展
docker exec php-fpm php -m

# 测试 PHP → MySQL 连接
docker exec php-fpm php -r "
\$m = new mysqli('mysql', 'whbkzf', '密码', 'whbkzf');
echo \$m->connect_error ?: 'OK: '.\$m->server_info;
"

# 测试 Nginx 配置
docker exec nginx nginx -t
docker exec nginx nginx -s reload

# WP-CLI 操作
docker exec -it php-fpm wp --allow-root --path=/var/www/html plugin list
docker exec -it php-fpm wp --allow-root --path=/var/www/html search-replace 'old' 'new' --all-tables
```

### Git 工作流速查

```bash
# 本地修改后
cd d:\zhousl_work\learn_code\cms\deploy
git add -A
git commit -m "描述本次改动"
git push

# 服务器更新
ssh ubuntu@服务器IP
cd /data/deploy
bash scripts/deploy.sh
```

---

## ⚠️ 重要安全提醒

1. **`.env` 永远不能提交到 Git**
   - `.gitignore` 已经排除，但每次推送前 `git status` 确认一下
   - 如果不小心提交了，立刻改密码并用 `git filter-repo` 清理历史

2. **GitHub 仓库必须是 Private**
   - 含数据库 SQL dump 和服务器配置
   - 任何时候发现仓库变成 public 立刻改回来

3. **服务器 `.env` 文件保护**
   ```bash
   chmod 600 /data/deploy/.env
   ```

4. **wp-config.php 含数据库密码**
   - setup.sh 已经设置 600 权限
   - 不要 `chmod 644` 它

5. **mysql/init/whbkzf.sql 含旧密码哈希**
   - 部署完成后建议删除这个文件，避免泄露：
     ```bash
     # 服务器上首次部署成功后
     cd /data/deploy
     git rm mysql/init/whbkzf.sql
     git commit -m "remove initial sql after deploy"
     git push
     ```

---

## 🐛 故障排查

### Q1: `docker compose up -d` 报错 "network wp-net not found"

```bash
docker network create wp-net
docker volume create mysql_data
docker compose up -d
```

或者直接重跑 `bash scripts/setup.sh`。

### Q2: 502 Bad Gateway

```bash
docker compose ps  # PHP-FPM 是不是 Up
docker compose logs php-fpm  # 看错误
docker exec nginx ping -c 2 php-fpm  # 网络通不通
```

### Q3: "建立数据库连接出错"

```bash
# 检查 wp-config.php 中的密码与 .env 是否一致
docker exec php-fpm cat /var/www/html/wp-config.php | grep DB_

# 测试连接
docker exec php-fpm php -r "
\$m = new mysqli('mysql', 'whbkzf', '你的密码', 'whbkzf');
echo \$m->connect_error ?: 'OK';
"
```

### Q4: 主题改了但页面没变

```bash
# 1. 确认服务器代码已更新
cd /data/deploy && git log -1

# 2. 确认主题文件已同步
diff /data/deploy/theme/whbkzf/front-page.php /data/www/whbkzf/wp-content/themes/whbkzf/front-page.php

# 3. 清 OPcache
docker exec php-fpm php -r "opcache_reset();"

# 4. 重启 PHP-FPM
docker compose restart php-fpm
```

### Q5: 图片 404

uploads 没传或权限不对：

```bash
# 检查文件存在
ls /data/www/whbkzf/wp-content/uploads/2026/06/ | head

# 修权限
sudo chown -R 33:33 /data/www/whbkzf/wp-content/uploads
sudo find /data/www/whbkzf/wp-content/uploads -type d -exec chmod 755 {} \;
sudo find /data/www/whbkzf/wp-content/uploads -type f -exec chmod 644 {} \;
```

### Q6: 推送 GitHub 报 "remote: Repository not found"

仓库 URL 错或没有权限：

```bash
git remote -v  # 查看当前 URL
git remote set-url origin https://github.com/正确用户名/whbkzf-deploy.git
```

---

## 📚 相关文档

- [docs/03-alibaba-cloud-deployment.md](docs/03-alibaba-cloud-deployment.md) — 服务器初始环境搭建（Docker、防火墙、SSL 证书申请等）
- [docs/02-wordpress-setup-guide.md](docs/02-wordpress-setup-guide.md) — 本地 PHPStudy 环境搭建
- [deploy/](deploy/) — 部署项目本身（Dockerfile / docker-compose.yml / 脚本）

---

## 🎯 工作流总结

```
┌─────────────────────────────────────────────────┐
│ 一次性工作（每个新项目/服务器只做一次）            │
├─────────────────────────────────────────────────┤
│ 1. GitHub 创建私有仓库 → git push                │
│ 2. 服务器 clone + 配置 .env                      │
│ 3. bash scripts/setup.sh                        │
│ 4. docker compose up -d                          │
│ 5. SCP 上传 uploads                              │
│ 6. WP-CLI 替换数据库域名                          │
│ 7. 配 SSL 证书（可选）                            │
└─────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────┐
│ 日常工作（每次改代码循环）                         │
├─────────────────────────────────────────────────┤
│ 1. 本地改代码                                    │
│ 2. git add / commit / push                       │
│ 3. SSH 服务器                                    │
│ 4. cd /data/deploy && bash scripts/deploy.sh    │
│ 5. 浏览器刷新验证                                  │
└─────────────────────────────────────────────────┘
```

整个日常更新过程从原来的"打包 → SCP → 解压 → 替换 → 重启"5 步缩短到 **本地 push + 服务器一行命令**。

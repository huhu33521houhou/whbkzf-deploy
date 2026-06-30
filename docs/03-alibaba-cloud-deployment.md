# 武汉博科智丰网站 — 阿里云服务器部署文档

> 目标：将本地开发的 WordPress 网站（主题 whbkzf）部署到阿里云 ECS 服务器上。
> 服务器已通过 Docker 安装 MySQL 8.0 和 Nginx 1.23，需补充安装 PHP-FPM 并完成整体配置。

---

## 📋 服务器环境概览

| 组件 | 版本 | 安装方式 | 状态 |
|------|------|---------|------|
| 操作系统 | **Ubuntu 24.04 LTS** 64 位 | 阿里云 ECS | ✅ 已有 |
| MySQL | 8.0 | Docker | ✅ 已有 |
| Nginx | 1.23 | Docker | ✅ 已有 |
| PHP-FPM | 8.1 | 待安装（Docker） | ❌ 待做 |
| WordPress | 6.x 中文版 | 待安装 | ❌ 待做 |

> 📝 **本文档全部命令针对 Ubuntu 24.04**，使用 `apt` 包管理器，默认有 `sudo` 命令。
> Ubuntu 24.04 (Noble Numbat) 是 LTS 长期支持版，支持到 2029 年 4 月，是阿里云 ECS 当前主推系统。

---

## 📐 部署前必读：理解架构

在动手前，先理解这个部署的整体架构：

```
                    用户浏览器
                       │ HTTPS (443)
                       ▼
            ┌──────────────────────────┐
            │  阿里云 ECS 服务器（宿主机） │
            │                          │
            │  ┌────────────────────┐  │
            │  │  Docker 网络:wp-net │  │
            │  │                    │  │
            │  │  ┌──────────────┐  │  │
            │  │  │ nginx:1.23   │  │  │ ← 已有
            │  │  │ (端口80/443) │  │  │
            │  │  └──────┬───────┘  │  │
            │  │         │fastcgi    │  │
            │  │         ▼           │  │
            │  │  ┌──────────────┐  │  │
            │  │  │ php-fpm:8.1  │  │  │ ← 新增
            │  │  │ (端口9000)   │  │  │
            │  │  └──────┬───────┘  │  │
            │  │         │SQL        │  │
            │  │         ▼           │  │
            │  │  ┌──────────────┐  │  │
            │  │  │ mysql:8.0    │  │  │ ← 已有
            │  │  │ (端口3306)   │  │  │
            │  │  └──────────────┘  │  │
            │  └────────────────────┘  │
            │                          │
            │  宿主机目录映射：           │
            │  /data/www/whbkzf  →     │
            │     容器 /var/www/html    │
            └──────────────────────────┘
```

**关键概念**：
- **3 个 Docker 容器在同一个网络 `wp-net` 里**，通过容器名互相访问（不需要走宿主机 IP）
- **网站文件存在宿主机的 `/data/www/whbkzf`**，通过 Docker 卷映射给容器内的 `/var/www/html`，方便维护
- **本地 Windows 上的开发文件通过 SCP 上传到服务器**

---

## 第 1 步：服务器基础环境配置

### 1.1 SSH 连接到服务器

在本地 Windows 用 PowerShell 或 Git Bash：

```bash
# Ubuntu 24.04 阿里云默认禁用 root 直接登录，需要用 ubuntu 用户
ssh ubuntu@你的服务器公网IP

# 如果阿里云创建实例时设置了 root 密码并启用了 root 登录，也可以用：
# ssh root@你的服务器公网IP
```

> 💡 **关于登录用户**：
> - 阿里云 Ubuntu 24.04 镜像默认创建 `ubuntu` 用户，已加入 sudo 组
> - 也可以在阿里云控制台 → ECS → 实例 → "重置实例密码"，给 root 设置密码后用 root 登录
> - 如果用密钥对登录：`ssh -i 你的密钥文件.pem ubuntu@IP`
>
> 💡 **首次连接**会提示 "Are you sure you want to continue connecting (yes/no)?"，输入 `yes` 确认指纹。
>
> 💡 **本文档后续命令**：
> - 普通命令直接执行
> - 需要管理员权限的命令前面加 `sudo`（如果你直接用 root 登录则可省略 `sudo`）

### 1.2 确认操作系统版本

```bash
cat /etc/os-release
```

预期输出：
```
PRETTY_NAME="Ubuntu 24.04.x LTS"
NAME="Ubuntu"
VERSION_ID="24.04"
VERSION="24.04.x LTS (Noble Numbat)"
VERSION_CODENAME=noble
ID=ubuntu
ID_LIKE=debian
```

确认 `VERSION_ID="24.04"`，本文档所有命令适用。

### 1.3 更新系统 & 安装基础工具

```bash
# 1. 更新软件包索引
sudo apt update

# 2. 升级已安装的软件包（推荐做一次，但耗时几分钟）
sudo apt upgrade -y

# 3. 安装本次部署需要的基础工具
sudo apt install -y \
    wget \
    curl \
    git \
    unzip \
    vim \
    nano \
    net-tools \
    htop \
    ca-certificates \
    software-properties-common
```

工具说明：
- `wget` / `curl` — 下载 WordPress 安装包
- `unzip` — 解压 zip 包
- `vim` / `nano` — 编辑配置文件（nano 更适合新手）
- `net-tools` — 提供 netstat 命令，排查端口占用
- `htop` — 进程监控，比 top 更友好
- `ca-certificates` — HTTPS 证书链，必须装
- `software-properties-common` — 后续添加 PPA 源时用得到

> 💡 **Ubuntu 24.04 不再默认安装 `apt-key`**，如果有教程让你用 `apt-key add` 添加 GPG 密钥，要改用新方式（写入 `/etc/apt/keyrings/`）。本文档不涉及，提一下避免你照搬别的旧教程时踩坑。

### 1.4 确认 Docker 已安装并运行

```bash
docker --version
# 预期输出：Docker version 24.x.x 或 25.x.x 或 27.x.x, build xxxxx

docker compose version
# 预期输出：Docker Compose version v2.x.x
# 注意 Ubuntu 24.04 的 Docker 已经把 compose 集成进来了，命令是 `docker compose`（中间有空格），不是老的 `docker-compose`

docker ps
# 应该能看到当前已运行的容器（mysql、nginx）
```

如果 `docker ps` 报 `permission denied while trying to connect to the Docker daemon socket`，说明当前用户不在 docker 组：

```bash
# 把当前用户加入 docker 组
sudo usermod -aG docker $USER

# 立即生效（不用重新登录的临时办法）
newgrp docker

# 或者断开 SSH 重新登录
exit
# 再 ssh 连接后验证：
docker ps
```

> 💡 如果 Docker 还没装，Ubuntu 24.04 安装 Docker 的官方方式：
> ```bash
> # 卸载旧版本
> for pkg in docker.io docker-doc docker-compose docker-compose-v2 podman-docker containerd runc; do sudo apt-get remove $pkg; done
>
> # 添加 Docker 官方 GPG 密钥
> sudo apt-get update
> sudo apt-get install -y ca-certificates curl
> sudo install -m 0755 -d /etc/apt/keyrings
> sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
> sudo chmod a+r /etc/apt/keyrings/docker.asc
>
> # 添加 Docker 仓库
> echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] \
>   https://download.docker.com/linux/ubuntu noble stable" | \
>   sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
>
> # 安装
> sudo apt-get update
> sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
>
> # 启动并设置开机自启
> sudo systemctl enable --now docker
> ```

### 1.5 创建项目目录结构

按"附录 F"规划的目录一次性建好：

```bash
sudo mkdir -p /data/www/whbkzf          # WordPress 根目录
sudo mkdir -p /data/nginx/conf.d        # Nginx 站点配置
sudo mkdir -p /data/nginx/logs          # Nginx 日志
sudo mkdir -p /data/php/conf.d          # PHP 自定义配置
sudo mkdir -p /data/cert                # SSL 证书
sudo mkdir -p /data/backup              # 备份目录

# 把目录归属改为当前用户，方便后续编辑
sudo chown -R $USER:$USER /data

# 验证
ls -la /data
```

预期输出（Ubuntu 不会有 `.` 后缀的 SELinux 标记）：
```
drwxr-xr-x 2 ubuntu ubuntu 4096 ... backup
drwxr-xr-x 2 ubuntu ubuntu 4096 ... cert
drwxr-xr-x 3 ubuntu ubuntu 4096 ... nginx
drwxr-xr-x 3 ubuntu ubuntu 4096 ... php
drwxr-xr-x 3 ubuntu ubuntu 4096 ... www
```

---

## 第 2 步：Docker 网络配置（关键！）

> 🎯 **本步的目的**：让 MySQL、Nginx、PHP-FPM 三个容器能够通过容器名互相访问，不用记 IP。
>
> 这是整个部署最容易踩坑的地方 — 如果跳过这一步，后续 PHP 连 MySQL、Nginx 连 PHP 都会失败。

### 2.1 查看当前已有的容器

```bash
docker ps
```

预期输出（容器名以你的实际情况为准）：
```
CONTAINER ID   IMAGE         ...  PORTS                                NAMES
abc123def456   mysql:8.0     ...  0.0.0.0:3306->3306/tcp               mysql
xyz789ghi012   nginx:1.23    ...  0.0.0.0:80->80/tcp                   nginx
```

**记下你的两个容器名**（如 `mysql` 和 `nginx`），下文统一以这两个名字举例，如果你的名字不同请替换。

### 2.2 查看当前的 Docker 网络

```bash
docker network ls
```

预期输出：
```
NETWORK ID     NAME      DRIVER    SCOPE
abc123         bridge    bridge    local
def456         host      host      local
ghi789         none      null      local
```

默认情况下所有容器都在 `bridge` 网络里，**bridge 网络不支持通过容器名互访**，必须创建自定义网络。

### 2.3 创建自定义网络 `wp-net`

```bash
docker network create wp-net
```

预期输出：一长串网络 ID（如 `5f8a3b9c2d1e...`）。

验证：
```bash
docker network ls | grep wp-net
```

### 2.4 把 MySQL 容器加入 wp-net 网络

```bash
docker network connect wp-net mysql
```

> 注意：这里的 `mysql` 是你在 2.1 步看到的实际容器名，不是镜像名。

### 2.5 把 Nginx 容器加入 wp-net 网络

```bash
docker network connect wp-net nginx
```

### 2.6 验证三个容器是否都在 wp-net 里

```bash
docker network inspect wp-net
```

在输出的 `Containers` 字段里能看到 mysql 和 nginx 两个容器（PHP-FPM 还没装，第 4 步会加进来）：

```json
"Containers": {
    "abc123...": {
        "Name": "mysql",
        "IPv4Address": "172.18.0.2/16"
    },
    "xyz789...": {
        "Name": "nginx",
        "IPv4Address": "172.18.0.3/16"
    }
}
```

> ✅ **验证容器互访**：执行 `docker exec nginx ping -c 2 mysql`，能看到 `64 bytes from mysql...` 就说明配置成功。
> 如果 nginx 容器里没有 ping 命令，可以用 `docker exec nginx getent hosts mysql`，能解析出 IP 即可。

---

## 第 3 步：MySQL 数据库配置

### 3.1 确认 MySQL 容器运行状态

```bash
docker ps | grep mysql
```

如果没有输出，说明 MySQL 容器没在运行，启动它：
```bash
docker start mysql
```

### 3.2 找出 MySQL 的 root 密码

如果你忘了 root 密码，可以查看创建容器时设置的环境变量：

```bash
docker inspect mysql | grep MYSQL_ROOT_PASSWORD
```

输出形如：`"MYSQL_ROOT_PASSWORD=你的root密码"`。

### 3.3 进入 MySQL 容器创建数据库和用户

```bash
docker exec -it mysql mysql -u root -p
```

- 系统会提示 `Enter password:`，输入 root 密码（输入时**不显示字符**，正常现象）
- 看到 `mysql>` 提示符表示已进入 MySQL 命令行

**依次执行以下 SQL**（每行末尾的分号 `;` 不要漏）：

```sql
-- 1. 创建 whbkzf 数据库，使用 utf8mb4 字符集支持完整 Unicode（包括 emoji）
CREATE DATABASE whbkzf DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. 创建一个专门给 WordPress 用的用户（不要用 root 给 WordPress）
--    把 'YourStr0ngP@ssw0rd!' 换成你自己的强密码并记下来
CREATE USER 'whbkzf'@'%' IDENTIFIED BY 'YourStr0ngP@ssw0rd!';

-- 3. 把 whbkzf 数据库的所有权限授予 whbkzf 用户
GRANT ALL PRIVILEGES ON whbkzf.* TO 'whbkzf'@'%';

-- 4. 刷新权限使配置立即生效
FLUSH PRIVILEGES;

-- 5. 验证数据库已创建
SHOW DATABASES;
-- 应该能看到 whbkzf 在列表里

-- 6. 验证用户已创建
SELECT User, Host FROM mysql.user WHERE User='whbkzf';
-- 应该看到一行 whbkzf | %

-- 7. 退出
EXIT;
```

> ⚠️ **关于密码强度**：
> - 至少 16 位
> - 包含大小写字母、数字、特殊符号
> - 不要用字典词、生日、公司名
> - 示例：`Whbkzf2024!Db@Server` 这样的不算强密码（含公司名）
> - 推荐用密码生成器：https://1password.com/password-generator/
>
> ⚠️ **关于 MySQL 8.0 的认证插件**：
> MySQL 8.0 默认使用 `caching_sha2_password` 认证插件，PHP 旧版本的 mysqli 扩展可能不支持。如果第 5 步访问 WordPress 时报"连接错误"，回到这里执行：
> ```sql
> ALTER USER 'whbkzf'@'%' IDENTIFIED WITH mysql_native_password BY 'YourStr0ngP@ssw0rd!';
> FLUSH PRIVILEGES;
> ```

### 3.4 在 PHP 容器装好前，先做一次连接预测试

虽然 PHP-FPM 还没装，但可以从 nginx 容器测试网络连通性：

```bash
docker exec nginx getent hosts mysql
# 预期输出：172.18.0.x  mysql
```

能解析出 IP 就说明 wp-net 网络配置正确，第 5 步 WordPress 用 `DB_HOST = mysql` 就能连上。

### 3.5 记录 MySQL 连接信息（重要，下一步要用）

把这些信息写在一个安全的地方：

| 项目 | 值 | 说明 |
|------|----|----|
| 主机 | `mysql` | Docker 容器名（不是 localhost 也不是 IP） |
| 端口 | `3306` | 容器内部端口，不需要变 |
| 数据库名 | `whbkzf` | 第 3.3 步创建的 |
| 用户名 | `whbkzf` | 第 3.3 步创建的 |
| 密码 | `你的强密码` | 第 3.3 步设置的 |
| 字符集 | `utf8mb4` | |
| 排序规则 | `utf8mb4_unicode_ci` | |

---

## 第 4 步：安装 PHP-FPM（Docker 方式）

> 🎯 **本步的目的**：WordPress 是 PHP 程序，Nginx 不能直接解析 PHP，需要通过 FastCGI 协议交给 PHP-FPM 处理。我们用 Docker 启动一个 PHP 8.1-FPM 容器，并安装所有 WordPress 需要的扩展。

### 4.1 选择 PHP 版本说明

- WordPress 6.x 官方推荐 PHP 7.4 或 8.0+
- 本主题（whbkzf）的代码（如验证码用 GD、表单用 session）兼容 PHP 8.x
- 我们用 **PHP 8.1-FPM**，平衡稳定性和性能

### 4.2 拉取 PHP-FPM 镜像

```bash
docker pull php:8.1-fpm
```

国内服务器拉取慢的话，先配置 Docker 镜像加速：

```bash
sudo mkdir -p /etc/docker
sudo tee /etc/docker/daemon.json <<'EOF'
{
  "registry-mirrors": [
    "https://docker.1ms.run",
    "https://docker.xuanyuan.me",
    "https://mirror.ccs.tencentyun.com"
  ]
}
EOF

# Ubuntu 24.04 用 systemd 管理 Docker
sudo systemctl daemon-reload
sudo systemctl restart docker

# 验证配置生效
docker info | grep -A 3 "Registry Mirrors"

# 重启后再次拉取
docker pull php:8.1-fpm
```

> 💡 **2026 年镜像源现状**：网上很多老教程让用 `registry.docker-cn.com`、`docker.mirrors.ustc.edu.cn`、`hub-mirror.c.163.com` 等，这些**大部分已失效**。上面列的几个是目前还能用的国内镜像。
> 阿里云 ECS 用户还可以在阿里云控制台获取**私人专属加速地址**：登录 [阿里云容器镜像服务](https://cr.console.aliyun.com/) → 左侧"镜像工具" → "镜像加速器"，复制专属地址加入 `registry-mirrors` 数组。

预期输出：
```
8.1-fpm: Pulling from library/php
... 多行下载进度 ...
Status: Downloaded newer image for php:8.1-fpm
```

### 4.3 先建一个空白的 PHP 配置目录（容器启动前需要存在）

```bash
# 第 1.5 步已经建过，这里再次确认
ls /data/php/conf.d
# 如果不存在则创建：
mkdir -p /data/php/conf.d
```

### 4.4 启动 PHP-FPM 容器

```bash
docker run -d \
  --name php-fpm \
  --network wp-net \
  --restart always \
  -v /data/www/whbkzf:/var/www/html \
  -v /data/php/conf.d:/usr/local/etc/php/conf.d \
  php:8.1-fpm
```

**参数详解**：
| 参数 | 含义 |
|------|------|
| `-d` | detached，后台运行 |
| `--name php-fpm` | 容器命名为 php-fpm，方便 Nginx 通过这个名字访问 |
| `--network wp-net` | 加入 wp-net 网络，与 MySQL、Nginx 互通 |
| `--restart always` | 服务器重启后自动启动容器 |
| `-v 宿主路径:容器路径` | 卷映射，宿主机的 `/data/www/whbkzf` 挂到容器的 `/var/www/html` |

验证容器已启动：

```bash
docker ps | grep php-fpm
```

预期输出：
```
abc123  php:8.1-fpm  ...  9000/tcp  php-fpm
```

> 💡 **9000 端口**：PHP-FPM 默认监听 9000 端口（容器内），**不需要映射到宿主机**，因为只有同一 Docker 网络内的 Nginx 才会访问它。如果暴露到公网会有严重安全问题。

### 4.5 安装 WordPress 必需的 PHP 扩展

本主题需要的扩展清单（从 `functions.php` 和 `inc/captcha.php` 分析得出）：

| 扩展 | 用途 |
|------|------|
| `mysqli` | WordPress 连接 MySQL（**必需**） |
| `gd` | 验证码图片生成（`inc/captcha.php` 用到 `imagecreatetruecolor`） |
| `mbstring` | 中文字符串处理 |
| `xml` | WordPress 核心、Feed |
| `curl` | 远程请求（更新检查、API 调用） |
| `zip` | 插件/主题上传安装 |
| `intl` | 国际化、多语言 |
| `opcache` | PHP 字节码缓存，大幅提速 |
| `exif` | 上传图片处理 EXIF 信息 |

进入 PHP-FPM 容器：

```bash
docker exec -it php-fpm bash
```

进入后命令提示符变成 `root@容器ID:/var/www/html#`，**注意：以下命令在容器内执行**。

```bash
# 1. 更新 apt 包索引
apt-get update

# 2. 安装编译 PHP 扩展所需的系统库（zlib、libpng 等）
apt-get install -y \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    libcurl4-openssl-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev

# 3. 配置 GD 扩展（带 FreeType、JPEG、WebP 支持，验证码和图片处理需要）
docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp

# 4. 编译安装扩展（-j$(nproc) 表示用所有 CPU 核心并行编译，速度更快）
docker-php-ext-install -j$(nproc) \
    mysqli \
    gd \
    mbstring \
    xml \
    curl \
    zip \
    intl \
    opcache \
    exif

# 5. 清理 apt 缓存，减小容器体积
apt-get clean
rm -rf /var/lib/apt/lists/*

# 6. 退出容器
exit
```

整个过程根据网速和服务器性能，大概需要 5-15 分钟。

> ⚠️ **常见错误**：
> - 如果某个扩展安装报"找不到头文件"，通常是步骤 2 的某个系统库没装上 — 看错误信息提示缺什么再 `apt-get install -y 缺的包`
> - `mbstring`、`session`、`mysqli` 在新版 php:8.1-fpm 镜像中可能已经默认装上了，重复安装会提示已存在 — 跳过即可

### 4.6 配置 PHP 参数

在宿主机上创建配置文件（**不在容器内**）：

```bash
cat > /data/php/conf.d/wordpress.ini << 'EOF'
; ============================================
; WordPress 优化配置
; ============================================

; 上传/POST 大小限制
upload_max_filesize = 64M
post_max_size = 64M

; 最大文件上传数
max_file_uploads = 20

; 内存限制（WordPress 后台可能需要更多内存）
memory_limit = 256M

; 执行时间限制（导入大量数据时需要）
max_execution_time = 300
max_input_time = 300

; 输入变量数量（菜单或大表单页面可能需要）
max_input_vars = 3000

; 错误处理（生产环境关闭页面显示，但记录到日志）
display_errors = Off
log_errors = On
error_log = /var/www/html/wp-content/php-error.log

; OPcache 配置 — 大幅提升 PHP 性能
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 10000
opcache.revalidate_freq = 60
opcache.validate_timestamps = 1
opcache.save_comments = 1
opcache.fast_shutdown = 1

; 时区（必须，否则 WordPress 时间会乱）
date.timezone = Asia/Shanghai

; Session 配置（whbkzf 主题验证码功能需要）
session.save_handler = files
session.save_path = "/tmp"
session.gc_maxlifetime = 1440

; 默认字符集
default_charset = "UTF-8"
EOF
```

### 4.7 重启 PHP-FPM 使配置生效

```bash
docker restart php-fpm
```

等待 3-5 秒后验证：

```bash
docker ps | grep php-fpm
# STATUS 应该是 Up X seconds
```

### 4.8 验证所有扩展安装成功

```bash
docker exec php-fpm php -m
```

会输出所有已加载的模块，确认下面这些都在列表里：
```
curl
exif
gd
intl
mbstring
mysqli
opcache (Zend OPcache)
session
xml
zip
```

精确筛查：

```bash
docker exec php-fpm php -m | grep -iE "^(mysqli|gd|mbstring|xml|curl|zip|intl|session|exif)$"
```

应输出 9 行。如果少了某个，回到 4.5 重装。

### 4.9 验证 PHP 配置已加载

```bash
docker exec php-fpm php -i | grep -E "(upload_max_filesize|memory_limit|date.timezone|opcache.enable)"
```

预期输出：
```
upload_max_filesize => 64M => 64M
memory_limit => 256M => 256M
date.timezone => Asia/Shanghai => Asia/Shanghai
opcache.enable => On => On
```

如果数值是默认的 `2M`、`128M`、`""`，说明配置文件路径不对或者没重启 — 检查 `/data/php/conf.d/wordpress.ini` 是否存在，然后 `docker restart php-fpm`。

### 4.10 验证 PHP 能连接 MySQL

```bash
docker exec php-fpm php -r "
\$mysqli = new mysqli('mysql', 'whbkzf', '你的密码', 'whbkzf');
if (\$mysqli->connect_error) {
    echo '连接失败: ' . \$mysqli->connect_error . PHP_EOL;
    exit(1);
}
echo '连接成功! MySQL 版本: ' . \$mysqli->server_info . PHP_EOL;
\$mysqli->close();
"
```

预期输出：`连接成功! MySQL 版本: 8.0.xx`

如果失败：
- `Unknown MySQL server host 'mysql'` → wp-net 网络没配好，回到第 2 步
- `Access denied for user 'whbkzf'@...` → 密码错或用户没创建，回到第 3 步
- `caching_sha2_password... cannot be loaded` → MySQL 8.0 认证插件问题，回到 3.3 步末尾的 ALTER USER 命令

---

## 第 5 步：安装 WordPress

### 5.1 下载 WordPress 中文版

```bash
cd /data/www/whbkzf

# 下载最新中文版
wget https://cn.wordpress.org/latest-zh_CN.zip

# 如果 wget 失败（防火墙等），换 curl：
# curl -O https://cn.wordpress.org/latest-zh_CN.zip
```

预期：下载约 25MB，几秒到几十秒。

### 5.2 解压并整理目录

```bash
# 解压
unzip latest-zh_CN.zip

# WordPress 默认会解压到一个 wordpress/ 子目录，我们要把内容移到当前目录
mv wordpress/* .
mv wordpress/.* . 2>/dev/null   # 移动隐藏文件（如 .htaccess），可能报错忽略即可

# 删除空目录和压缩包
rmdir wordpress
rm latest-zh_CN.zip

# 验证目录结构
ls -la
```

预期看到：
```
wp-admin/
wp-content/
wp-includes/
wp-config-sample.php
wp-load.php
wp-login.php
index.php
... 等
```

### 5.3 设置文件权限

WordPress 在 PHP-FPM 容器中以 `www-data` 用户（UID/GID 都是 33）运行，需要把文件所有者改成 33:

```bash
# 1. 改所有者为 www-data (UID 33)
sudo chown -R 33:33 /data/www/whbkzf

# 2. 目录设为 755（所有者读写执行，其他人读+执行）
sudo find /data/www/whbkzf -type d -exec chmod 755 {} \;

# 3. 文件设为 644（所有者读写，其他人只读）
sudo find /data/www/whbkzf -type f -exec chmod 644 {} \;

# 4. wp-content 目录需要可写（上传、缓存、插件需要）
sudo chmod -R 775 /data/www/whbkzf/wp-content
```

> 💡 **关于 UID 33**：不同 Linux 发行版的 www-data UID 可能不同（如 CentOS 上 nginx 用户 UID 是 996）。我们这里映射的是**容器内**的 UID 33，因为 php:8.1-fpm 镜像基于 Debian，里面的 www-data 是 UID 33。这是从宿主机看到的数字，不影响容器内的用户名。

### 5.4 生成 WordPress 密钥盐

WordPress 需要 8 组随机密钥用于会话加密，**不要手写**，从官方接口生成：

```bash
curl -s https://api.wordpress.org/secret-key/1.1/salt/
```

预期输出 8 行 `define('AUTH_KEY', '...');` 形式的内容，**复制这段输出备用**，下一步要粘贴到 wp-config.php。

### 5.5 配置 wp-config.php

```bash
cd /data/www/whbkzf

# 复制示例配置
cp wp-config-sample.php wp-config.php

# 用 vim 编辑
vim wp-config.php
```

> 📝 **vim 简易操作**：
> - 按 `i` 进入编辑模式
> - 用方向键移动，编辑内容
> - 按 `Esc` 退出编辑模式
> - 输入 `:wq` 保存并退出（`:q!` 不保存退出）
> - 不熟悉 vim 可以用 `nano wp-config.php`，操作更直观（`Ctrl+O` 保存，`Ctrl+X` 退出）

**需要修改的关键内容**：

```php
// ============================================
// 1. 数据库配置（第 3 步设置的）
// ============================================
define( 'DB_NAME',     'whbkzf' );
define( 'DB_USER',     'whbkzf' );
define( 'DB_PASSWORD', '你的MySQL密码' );
define( 'DB_HOST',     'mysql' );        // ⚠️ 关键：填 MySQL 容器名，不是 localhost！
define( 'DB_CHARSET',  'utf8mb4' );
define( 'DB_COLLATE',  'utf8mb4_unicode_ci' );

// ============================================
// 2. 密钥盐 — 把 5.4 步生成的 8 行粘贴到这里，替换原有的 put your unique phrase here
// ============================================
define('AUTH_KEY',         '...curl 输出的内容...');
define('SECURE_AUTH_KEY',  '...');
define('LOGGED_IN_KEY',    '...');
define('NONCE_KEY',        '...');
define('AUTH_SALT',        '...');
define('SECURE_AUTH_SALT', '...');
define('LOGGED_IN_SALT',   '...');
define('NONCE_SALT',       '...');

// ============================================
// 3. 表前缀（保持默认）
// ============================================
$table_prefix = 'wp_';

// ============================================
// 4. 在 "/* 好了，请不要再继续编辑！" 这一行之前，添加以下配置：
// ============================================

// 调试模式 — 生产环境关闭
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', true );        // 错误写入 wp-content/debug.log
define( 'WP_DEBUG_DISPLAY', false );   // 不在页面显示错误

// 安全设置 — 禁止后台编辑主题/插件文件
define( 'DISALLOW_FILE_EDIT', true );

// 内存限制
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );

// 自动更新策略（minor 只更新小版本，安全更新自动装）
define( 'WP_AUTO_UPDATE_CORE', 'minor' );

// 回收站清理周期（30 天）
define( 'EMPTY_TRASH_DAYS', 30 );

// 修订版本数量限制（避免数据库膨胀）
define( 'WP_POST_REVISIONS', 5 );

// SSL 反向代理修复 — 如果 Nginx 终结 SSL，传到 PHP 时是 HTTP，需要这段
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

// 站点 URL —— 部署完域名后取消注释，强制使用 HTTPS
// define('WP_HOME',    'https://你的域名');
// define('WP_SITEURL', 'https://你的域名');
```

> ⚠️ **常见坑**：
> - `DB_HOST` 一定要写 **`mysql`**（容器名），不是 `localhost`、`127.0.0.1` 或 `公网IP`！
>   因为 PHP-FPM 是在 Docker 容器里跑的，它的 `localhost` 是自己，不是宿主机。
> - `WP_HOME` 和 `WP_SITEURL` 现在**先注释掉**，等第 10 步 HTTPS 配好再启用。
>   过早设置会导致后台无法访问。

### 5.6 修正 wp-config.php 权限

```bash
sudo chown 33:33 /data/www/whbkzf/wp-config.php
sudo chmod 600 /data/www/whbkzf/wp-config.php  # 只有所有者能读写
```

> 💡 600 权限会让你（普通用户）暂时无法读取，需要 `sudo cat` 查看。这样设置是因为 wp-config.php 含数据库密码，必须严格保护。

---

## 第 6 步：上传整个 wp-content 目录（主题、插件、图片、自定义脚本）

> 🎯 **本步的目的**：把本地开发环境的全部网站内容文件一次性传到服务器。
>
> ⚠️ **重要变更**：早期版本的本文档让你只打包 `themes/`，**这是不够的**！WordPress 的内容文件分散在 `wp-content/` 下多个子目录里，必须**整个 wp-content 一锅端**，否则会出现：
> - 图片全部 404（uploads 没传）
> - 第三方插件全部消失（plugins 没传）
> - 中文界面变英文（languages 没传）
> - 你之前写的导入脚本（如 `import-content.php`）丢失

### 6.1 wp-content 目录结构说明

本地 `D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\` 下应该有：

```
wp-content/
├── themes/         ← 主题（含 whbkzf 自定义主题）— 必须传
├── uploads/        ← 全部上传的图片、附件 — 必须传（漏了会图片全 404！）
├── plugins/        ← 已装的插件 — 必须传
├── languages/      ← 中文语言包 — 必须传
├── upgrade/        ← 临时升级目录 — 可不传
├── cache/          ← 各种缓存 — 不传
├── *.log           ← 日志 — 不传
└── index.php       ← WordPress 占位文件 — 必须传
```

> 📦 **根目录的自定义脚本也别忘了**：如果你在 `D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\` 根目录写了 `import-content.php`、`import-news-content.php` 这类脚本，需要单独上传或一并打包。

### 6.2 本地打包整个 wp-content（在本地 Windows 上执行）

打开本地 Windows 的 PowerShell 或 Git Bash：

```bash
# 切换到 WordPress 根目录（wp-content 的父目录）
cd "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\"

# 打包整个 wp-content，排除缓存和临时文件
tar --exclude='wp-content/cache' \
    --exclude='wp-content/upgrade' \
    --exclude='wp-content/uploads/cache' \
    --exclude='wp-content/*.log' \
    --exclude='wp-content/debug.log' \
    --exclude='wp-content/php-error.log' \
    -czf wp-content-full.tar.gz wp-content/

# 验证包大小（含 uploads，通常几十 MB 到几百 MB）
ls -lh wp-content-full.tar.gz

# 看看里面都有什么（确认 themes、uploads、plugins、languages 都在）
tar -tzf wp-content-full.tar.gz | awk -F/ '{print $1"/"$2}' | sort -u | head -20
```

预期最后一条命令输出类似：
```
wp-content/
wp-content/index.php
wp-content/languages
wp-content/plugins
wp-content/themes
wp-content/uploads
```

> 💡 **Windows 上没有 tar**？Windows 10/11 自带 tar 命令。如果用的是老系统：
> - 安装 [Git for Windows](https://git-scm.com/download/win)，自带 tar
> - 或者用 7-Zip 打包为 zip，把后面 `tar -xzf` 改成 `unzip`

### 6.3 上传到服务器

```bash
# 本地执行：上传到服务器的 /tmp 目录
scp wp-content-full.tar.gz ubuntu@你的服务器IP:/tmp/
```

会提示输入服务器密码，输入后会显示传输进度条。**包比较大时上传可能要几分钟到几十分钟**，耐心等。

### 6.4 服务器上解压（先备份再替换）

切回服务器 SSH 终端：

```bash
# 1. 验证上传完成
ls -lh /tmp/wp-content-full.tar.gz

# 2. 备份当前的 wp-content（保险起见，确认没问题再删）
#    如果是首次部署 wp-content 目录是默认的 WordPress 自带目录，备份后再覆盖
sudo mv /data/www/whbkzf/wp-content /data/www/whbkzf/wp-content.bak

# 3. 进入 WordPress 根目录解压
cd /data/www/whbkzf/
sudo tar -xzf /tmp/wp-content-full.tar.gz

# 4. 验证关键目录都到位
ls /data/www/whbkzf/wp-content/
# 应该看到：themes/  uploads/  plugins/  languages/  index.php

# 5. 验证 uploads 目录有内容（按月份分组）
ls /data/www/whbkzf/wp-content/uploads/
# 应该看到：2023/ 2024/ 2025/ 2026/ 等年份目录

# 6. 验证主题在
ls /data/www/whbkzf/wp-content/themes/whbkzf/
# 应该看到 style.css、functions.php 等文件

# 7. 验证总体大小（应该跟本地接近）
du -sh /data/www/whbkzf/wp-content/

# 8. 清理上传包
rm /tmp/wp-content-full.tar.gz
```

### 6.5 修复整个 wp-content 的权限

```bash
# PHP-FPM 容器内 www-data 用户 UID=33
sudo chown -R 33:33 /data/www/whbkzf/wp-content
sudo find /data/www/whbkzf/wp-content -type d -exec chmod 755 {} \;
sudo find /data/www/whbkzf/wp-content -type f -exec chmod 644 {} \;
```

### 6.6 验证主题文件

```bash
head -20 /data/www/whbkzf/wp-content/themes/whbkzf/style.css
```

预期能看到主题元信息：
```
/*
Theme Name: 武汉博科智丰
Theme URI: ...
Author: ...
Version: 1.0.2
Text Domain: whbkzf
*/
```

### 6.7 验证旧目录可以安全删除

等到第 12 步完成、网站打开正常后，再删 6.4 步的备份：

```bash
# 网站验证 OK 后再执行
sudo rm -rf /data/www/whbkzf/wp-content.bak
```

> ⏳ **主题暂时不要在后台启用**，因为：
> 1. 现在还没安装数据库（第 7 步），后台还不能访问
> 2. 主题依赖的菜单、自定义字段等需要第 7 步导入数据库后才能正常显示
>
> 第 7 步完成后，会在第 12 步统一在后台启用主题。

---

## 第 6.5 步（可选）：上传根目录的自定义 PHP 脚本

如果你在 `D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\` 根目录写过自定义脚本（如 `import-content.php`、`import-news-content.php`），单独传上去：

```bash
# 本地：进入 WordPress 根目录
cd "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\"

# 上传所有 import-*.php 脚本
scp import-*.php ubuntu@你的服务器IP:/tmp/

# 服务器：移到 WordPress 根目录
sudo mv /tmp/import-*.php /data/www/whbkzf/
sudo chown 33:33 /data/www/whbkzf/import-*.php
sudo chmod 644 /data/www/whbkzf/import-*.php
```

> ⚠️ **安全提醒**：这些脚本包含数据库写入逻辑，使用完成后应该删除或重命名（避免被恶意访问）：
> ```bash
> # 用完后改名（让外部访问不到）
> sudo mv /data/www/whbkzf/import-content.php /data/www/whbkzf/import-content.php.disabled
> ```

---

## 第 7 步：迁移数据库

> 🎯 **本步的目的**：把本地开发环境（PHPStudy MySQL 5.7）的数据库内容完整迁移到服务器的 MySQL 8.0。包含：文章、页面、自定义文章类型（解决方案/案例/荣誉/发展历程/招聘）、菜单、Customizer 设置、插件配置等。

### 7.1 本地导出数据库

#### 方式 A：phpMyAdmin 导出（推荐新手）

1. 打开本地 phpMyAdmin（小皮面板 → 网站 → phpMyAdmin）
2. 左侧选择 `whbkzf` 数据库
3. 顶部点击 **"导出"** 标签
4. 选择 **"自定义 - 显示所有可用选项"**
5. 关键设置：
   - 输出 → ☑ "另存为文件"
   - 格式 → SQL
   - 对象创建选项 → ☑ "添加 DROP TABLE / VIEW / PROCEDURE / FUNCTION / EVENT 语句"
   - 对象创建选项 → ☑ "添加 IF NOT EXISTS"
   - 数据创建选项 → 选择 "INSERT"
   - 字符集 → utf8mb4
6. 点击底部 **"执行"** → 文件自动下载，保存为 `whbkzf.sql`

#### 方式 B：命令行导出（更可靠，更快）

在本地 Windows 上，打开"小皮面板 → 软件管理 → MySQL → 管理 → 打开命令行"（或者添加 MySQL 到环境变量后用 PowerShell）：

```bash
# 切换到一个方便的目录
cd D:\zhousl_work\

# 导出（参数详解：-h 主机 -u 用户 -p 密码 数据库名 > 输出文件）
mysqldump -h 127.0.0.1 -u whbkzf -pwhbkzf123456 \
  --default-character-set=utf8mb4 \
  --single-transaction \
  --quick \
  --add-drop-table \
  whbkzf > whbkzf.sql

# 验证文件
dir whbkzf.sql
# 应该看到一个几 MB 的 .sql 文件
```

> ⚠️ `-p` 和密码之间**没有空格**！`-pwhbkzf123456` 写在一起。

### 7.2 上传 SQL 文件到服务器

本地 Windows 执行：

```bash
scp whbkzf.sql root@你的服务器IP:/tmp/
```

### 7.3 把 SQL 文件传到 MySQL 容器内

服务器 SSH 执行：

```bash
# 验证文件已上传
ls -lh /tmp/whbkzf.sql

# 复制到 MySQL 容器
docker cp /tmp/whbkzf.sql mysql:/tmp/whbkzf.sql

# 验证容器内文件
docker exec mysql ls -lh /tmp/whbkzf.sql
```

### 7.4 导入到数据库

```bash
# 在宿主机执行，通过管道把 SQL 灌进 MySQL 容器
docker exec -i mysql sh -c 'exec mysql -u whbkzf -p"你的密码" whbkzf' < /tmp/whbkzf.sql
```

预期：命令执行 10 秒到几分钟（取决于数据量），无输出表示成功。

> 💡 如果数据库很大或网络中断，导入会中断。可以改用容器内执行：
> ```bash
> docker exec -it mysql mysql -u whbkzf -p whbkzf -e "source /tmp/whbkzf.sql"
> ```

### 7.5 验证导入结果

```bash
# 进入 MySQL 看下表
docker exec -it mysql mysql -u whbkzf -p whbkzf

# 在 mysql> 提示符下执行：
SHOW TABLES;
```

预期看到 WordPress 标准的 12 张表（可能更多，取决于插件）：
```
wp_commentmeta
wp_comments
wp_links
wp_options
wp_postmeta
wp_posts
wp_term_relationships
wp_term_taxonomy
wp_termmeta
wp_terms
wp_usermeta
wp_users
```

```sql
-- 看看文章数量
SELECT post_type, COUNT(*) FROM wp_posts WHERE post_status='publish' GROUP BY post_type;

-- 应该能看到 post, page, solution, case, honor, history, job 等

-- 看看当前的站点 URL
SELECT option_value FROM wp_options WHERE option_name IN ('siteurl', 'home');
-- 应该看到 http://whbkzf.local，下一步要替换

EXIT;
```

### 7.6 替换数据库中的旧域名（关键步骤）

本地开发用 `http://whbkzf.local`，服务器需要替换为 `https://你的域名`。

#### 方式 A：临时用 HTTP 域名做测试（推荐）

由于第 10 步才配 HTTPS，**先把数据库中的 URL 改成你的服务器 IP 或临时 HTTP 域名**，访问通了再改成 HTTPS。

```bash
# 1. 临时改成 HTTP（用域名或 IP）
docker exec -it mysql mysql -u whbkzf -p whbkzf
```

```sql
-- 把 NEW_URL 改成你打算先用的临时地址，如：
--   http://你的服务器IP    （没域名时）
--   http://你的域名       （域名解析好但还没 HTTPS 时）
SET @OLD_URL = 'http://whbkzf.local';
SET @NEW_URL = 'http://你的临时URL';

-- options 表
UPDATE wp_options SET option_value = REPLACE(option_value, @OLD_URL, @NEW_URL)
  WHERE option_name IN ('siteurl', 'home');

-- 文章内容、guid
UPDATE wp_posts SET post_content = REPLACE(post_content, @OLD_URL, @NEW_URL);
UPDATE wp_posts SET guid         = REPLACE(guid,         @OLD_URL, @NEW_URL);

-- 文章自定义字段（注意：含序列化数据的会被破坏，详见下方警告）
UPDATE wp_postmeta SET meta_value = REPLACE(meta_value, @OLD_URL, @NEW_URL)
  WHERE meta_value NOT LIKE 'a:%' AND meta_value NOT LIKE 's:%';

-- 评论内容
UPDATE wp_comments SET comment_content = REPLACE(comment_content, @OLD_URL, @NEW_URL);

-- 验证替换结果
SELECT option_value FROM wp_options WHERE option_name IN ('siteurl', 'home');

EXIT;
```

> ⚠️ **关于序列化数据的警告**：
> WordPress 的 `wp_options`（如 widget 配置）和 `wp_postmeta`（如 Smart Slider 3、Customizer 主题配置）经常存储 PHP 序列化数据，例如：
>
> ```
> a:2:{s:3:"url";s:20:"http://whbkzf.local";...}
> ```
>
> 这里的 `s:20` 表示字符串长度是 20。如果你直接用 `REPLACE` 把 `whbkzf.local`(12字符) 换成 `your-domain.com`(15字符)，长度变化但前面的 `s:20` 不变，**序列化数据就被破坏了**，导致部分功能（如轮播图、菜单）无法显示。
>
> 我上面的 SQL 用 `NOT LIKE 'a:%' AND NOT LIKE 's:%'` 跳过了序列化数据。**剩下的序列化数据要等第 12 步用 Better Search Replace 插件处理**。

#### 方式 B：用 WP-CLI 一键正确处理（推荐）

如果方便，可以在 PHP 容器内装 WP-CLI，它能正确处理序列化数据：

```bash
docker exec -it php-fpm bash

# 容器内执行
cd /var/www/html
curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
chmod +x wp-cli.phar
mv wp-cli.phar /usr/local/bin/wp

# 一键替换（自动处理序列化）
wp --allow-root search-replace 'http://whbkzf.local' 'http://你的临时URL' --all-tables

exit
```

预期输出表格，告诉你每张表替换了多少条记录。

### 7.7 验证数据库迁移完整性

```bash
docker exec -it mysql mysql -u whbkzf -p whbkzf -e "
SELECT 'options' AS source, option_value AS url FROM wp_options WHERE option_name='home'
UNION ALL
SELECT 'posts_count', COUNT(*) FROM wp_posts WHERE post_status='publish';
"
```

预期输出能看到 URL 已经是新地址，文章数量与本地一致。

---

## 第 8 步：配置 Nginx（Docker 方式）

> 🎯 **本步的目的**：让已有的 Nginx 容器把对 `你的域名` 的请求转发到 PHP-FPM。配置文件放在宿主机 `/data/nginx/conf.d/`，挂载进 Nginx 容器，方便修改。

### 8.1 检查 Nginx 容器现状

```bash
docker ps | grep nginx
# 记录容器名和当前的 PORTS 映射
```

```bash
# 看看当前 Nginx 容器的挂载情况
docker inspect nginx | grep -A 20 Mounts
```

如果当前 Nginx 容器**没有挂载** `/data/nginx/conf.d`、`/data/www/whbkzf`、`/data/cert`，需要在 8.5 步重建容器。

### 8.2 创建 Nginx 站点配置文件

先创建 HTTP 版本（第 10 步会替换成 HTTPS 版本）：

```bash
cat > /data/nginx/conf.d/whbkzf.conf << 'EOF'
# ============================================
# 武汉博科智丰 — Nginx 站点配置（HTTP 阶段）
# 第 10 步配置 HTTPS 后会替换为带 SSL 的版本
# ============================================

server {
    listen       80;
    listen       [::]:80;
    server_name  你的域名 www.你的域名 你的服务器IP;

    # 网站根目录（这是容器内路径，对应宿主机 /data/www/whbkzf）
    root  /var/www/html;
    index index.php index.html;

    # 字符集
    charset utf-8;

    # 上传大小限制（要 ≥ PHP 的 post_max_size）
    client_max_body_size 64m;

    # 日志（容器内路径，对应宿主机 /data/nginx/logs/）
    access_log  /var/log/nginx/whbkzf.access.log;
    error_log   /var/log/nginx/whbkzf.error.log warn;

    # ----------------------------------------
    # WordPress 固定链接重写规则
    # 让 /case/xxx/ 这样的友好 URL 能正常工作
    # ----------------------------------------
    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    # ----------------------------------------
    # PHP 文件交给 PHP-FPM 容器处理
    # ----------------------------------------
    location ~ \.php$ {
        # 关键：fastcgi_pass 指向 PHP-FPM 容器名 + 端口
        #       这里能用容器名是因为它们在同一个 wp-net 网络里
        fastcgi_pass   php-fpm:9000;
        fastcgi_index  index.php;

        # SCRIPT_FILENAME 是 PHP-FPM 容器内的路径
        fastcgi_param  SCRIPT_FILENAME  /var/www/html$fastcgi_script_name;
        include        fastcgi_params;

        # 超时设置（大文件上传、长导入操作需要）
        fastcgi_read_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_connect_timeout 60;

        # FastCGI 缓冲（避免大响应被截断）
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;
    }

    # ----------------------------------------
    # 静态资源缓存（提升性能、降低带宽）
    # ----------------------------------------
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|webp|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, no-transform, immutable";
        access_log off;
    }

    # ----------------------------------------
    # 安全规则
    # ----------------------------------------
    # 禁止访问隐藏文件（.git、.env 等）
    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }

    # 禁止访问敏感配置文件
    location ~* /(wp-config\.php|readme\.html|license\.txt|wp-config-sample\.php) {
        deny all;
    }

    # 禁止 uploads 目录执行 PHP（防止上传恶意脚本）
    location ~* /(?:uploads|files)/.*\.php$ {
        deny all;
    }

    # 禁止 xmlrpc.php（避免暴力破解、DDoS）
    location = /xmlrpc.php {
        deny all;
        access_log off;
        log_not_found off;
    }

    # 健康检查（方便监控工具）
    location = /health {
        access_log off;
        return 200 'OK';
        add_header Content-Type text/plain;
    }
}
EOF
```

**改完上面的占位符**：把 `你的域名`、`www.你的域名`、`你的服务器IP` 改成实际值。如果暂时没域名，只留 IP 也行。

### 8.3 （可选）创建 Nginx 主配置

> 这一步只在你要覆盖 Nginx 默认 `/etc/nginx/nginx.conf` 时才需要。**如果你的 Nginx 容器已经在用默认配置且工作正常，可以跳过本步**，只保留 8.2 的站点配置即可。

```bash
cat > /data/nginx/nginx.conf << 'EOF'
user  nginx;
worker_processes  auto;

error_log  /var/log/nginx/error.log warn;
pid        /var/run/nginx.pid;

events {
    worker_connections  4096;
    multi_accept on;
    use epoll;
}

http {
    include       /etc/nginx/mime.types;
    default_type  application/octet-stream;

    # 日志格式
    log_format  main  '$remote_addr - $remote_user [$time_local] "$request" '
                      '$status $body_bytes_sent "$http_referer" '
                      '"$http_user_agent" "$http_x_forwarded_for"';

    access_log  /var/log/nginx/access.log  main;

    # 性能优化
    sendfile            on;
    tcp_nopush          on;
    tcp_nodelay         on;
    keepalive_timeout   65;
    types_hash_max_size 2048;
    server_tokens       off;   # 隐藏 Nginx 版本号
    client_max_body_size 64m;

    # Gzip 压缩
    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 6;
    gzip_min_length 1000;
    gzip_types
        text/plain
        text/css
        text/xml
        text/javascript
        application/json
        application/javascript
        application/xml+rss
        application/atom+xml
        image/svg+xml;

    # 包含所有站点配置
    include /etc/nginx/conf.d/*.conf;
}
EOF
```

### 8.4 创建日志目录

```bash
sudo mkdir -p /data/nginx/logs
sudo chown -R 101:101 /data/nginx/logs   # nginx 镜像内 nginx 用户 UID 是 101
```

### 8.5 重建 Nginx 容器（让所有挂载生效）

如果 8.1 检查发现现有 Nginx 容器没挂载正确，需要删除重建：

```bash
# 1. 停止并删除旧容器（数据和配置在宿主机上，不会丢失）
docker stop nginx
docker rm nginx

# 2. 启动新容器
docker run -d \
  --name nginx \
  --network wp-net \
  --restart always \
  -p 80:80 \
  -p 443:443 \
  -v /data/www/whbkzf:/var/www/html:ro \
  -v /data/nginx/conf.d:/etc/nginx/conf.d:ro \
  -v /data/nginx/logs:/var/log/nginx \
  -v /data/cert:/etc/nginx/cert:ro \
  nginx:1.23
```

> 💡 如果你**也启用了** 8.3 的主配置文件，需要追加：
> ```
>   -v /data/nginx/nginx.conf:/etc/nginx/nginx.conf:ro \
> ```

**参数详解**：
| 参数 | 含义 |
|------|------|
| `-p 80:80 -p 443:443` | 把宿主机的 80/443 映射到容器的 80/443 |
| `-v ...:/var/www/html:ro` | 网站文件以**只读**方式挂载（Nginx 只需要读） |
| `-v ...:/etc/nginx/conf.d:ro` | 站点配置目录 |
| `-v ...:/var/log/nginx` | 日志（**可写**，去掉 :ro） |
| `-v ...:/etc/nginx/cert:ro` | SSL 证书目录（第 10 步用） |

### 8.6 验证 Nginx 配置语法

```bash
docker exec nginx nginx -t
```

预期输出：
```
nginx: the configuration file /etc/nginx/nginx.conf syntax is ok
nginx: configuration file /etc/nginx/nginx.conf test is successful
```

如果报错：
- `[emerg] host not found in upstream "php-fpm"` → PHP-FPM 容器名错或不在 wp-net 网络中（回到第 4.4 / 2.5 步）
- `[emerg] open() ".../whbkzf.conf" failed` → 站点配置文件路径不对，检查 `/data/nginx/conf.d/` 下是否有 `whbkzf.conf`
- `[emerg] cannot load certificate` → 因为 8.2 是 HTTP 版本，不应该有这个错。如果出现说明误用了 10.3 的 HTTPS 配置

### 8.7 重载 Nginx 配置

```bash
docker exec nginx nginx -s reload
```

无输出表示成功。

### 8.8 第一次访问测试

在本地浏览器访问 `http://你的服务器IP`（如果还没域名/HTTPS）：

**预期结果**：能看到 WordPress 主页（用了某个主题），或者一个引导你完成 WordPress 安装的页面。

**如果看到一堆 PHP 代码**：说明 Nginx 没把 PHP 交给 PHP-FPM 处理，检查站点配置中 `location ~ \.php$` 是否正确，并重载 Nginx。

**如果看到 502 Bad Gateway**：
```bash
# 看 Nginx 错误日志找原因
docker exec nginx tail -50 /var/log/nginx/whbkzf.error.log

# 常见原因：
# - PHP-FPM 没运行: docker ps | grep php-fpm
# - 网络不通: docker exec nginx ping -c 2 php-fpm
```

**如果看到"建立数据库连接出错"**：
- 检查 wp-config.php 中 `DB_HOST` 是 `mysql`（不是 localhost）
- 检查 4.10 步的 PHP→MySQL 连接测试是否通过

---

## 第 9 步：上传网站资源文件（uploads 目录）

> 🎯 **本步的目的**：验证第 6 步上传的 wp-content 是否完整（特别是 uploads 图片目录）。
>
> ℹ️ **本步在新版文档中是验证 + 故障排除**。早期版本让你在第 6 步只传 themes，再单独传 uploads，会出现传漏的情况。新版第 6 步已经把整个 wp-content 一锅端。

### 9.1 验证 uploads 已正确上传

```bash
# 1. 检查 uploads 目录存在
ls /data/www/whbkzf/wp-content/uploads/
# 预期看到按年份组织的子目录：2023/  2024/  2025/  2026/  等

# 2. 检查总大小（应该和本地接近）
du -sh /data/www/whbkzf/wp-content/uploads/

# 3. 抽样看几个月份目录有图
ls /data/www/whbkzf/wp-content/uploads/2026/06/ 2>/dev/null | head -5
# 应该看到 .jpg / .png 文件

# 4. 验证浏览器能访问
# 在本地浏览器打开（替换为实际的图片名）：
# http://你的服务器IP/wp-content/uploads/2026/06/某张图片.jpg
```

### 9.2 如果 uploads 缺失或不完整：重新打包整个 wp-content

**症状**：浏览器看到大量图片报 404，控制台报错形如：
```
xxx.jpg:1  Failed to load resource: the server responded with a status of 404 (Not Found)
```
或者
```
http://whbkzf.local/wp-content/uploads/...  has been blocked by CORS policy
```
（CORS 那条说明数据库里还残留本地域名 `whbkzf.local`，需要做第 7.6 步的 WP-CLI 替换）

**解决**：回到第 6 步 6.2 节重新打包整个 wp-content 上传。**不要**只单独传 uploads，因为很可能 plugins / languages 也漏了。

### 9.3 修复权限（如果浏览器访问图片报 403）

```bash
sudo chown -R 33:33 /data/www/whbkzf/wp-content/uploads
sudo find /data/www/whbkzf/wp-content/uploads -type d -exec chmod 755 {} \;
sudo find /data/www/whbkzf/wp-content/uploads -type f -exec chmod 644 {} \;
```

### 9.4 大文件优化建议（仅在 uploads 超大时考虑）

如果 uploads 目录超过 1GB，整体打包上传会很慢。可以考虑：

**方案 A：rsync 增量同步**（最高效）

需要在 Windows 装 [cwRsync](https://www.itefix.net/cwrsync) 或者用 WSL：

```bash
# 本地（WSL/Git Bash）执行
rsync -avz --progress \
  "D:/phpstudy_pro/phpstudy_pro/WWW/whbkzf/wp-content/uploads/" \
  ubuntu@你的服务器IP:/data/www/whbkzf/wp-content/uploads/

# 服务器上修复权限
sudo chown -R 33:33 /data/www/whbkzf/wp-content/uploads
```

rsync 的好处：可断点续传、只传变化的文件。

**方案 B：按年份分批**

```bash
# 本地：按年份打包
cd "D:\phpstudy_pro\phpstudy_pro\WWW\whbkzf\wp-content\uploads\"
tar -czf uploads-2024.tar.gz 2024/
tar -czf uploads-2025.tar.gz 2025/
tar -czf uploads-2026.tar.gz 2026/

# 分别上传到服务器
scp uploads-2024.tar.gz ubuntu@你的服务器IP:/tmp/
# 服务器：
cd /data/www/whbkzf/wp-content/uploads/
sudo tar -xzf /tmp/uploads-2024.tar.gz
# 然后 2025、2026 重复
```

---

## 第 10 步：配置 HTTPS（SSL 证书）

> 🎯 **本步的目的**：让网站通过 HTTPS 访问，浏览器显示绿色锁，避免传输被中间人窃听。
>
> 前置条件：必须先有**已备案的域名**（国内服务器强制要求），且域名已解析到服务器 IP（第 11 步会做，可以提前做）。

### 10.1 申请免费 SSL 证书（阿里云）

1. 浏览器登录 [阿里云 SSL 证书控制台](https://yundun.console.aliyun.com/?p=cas)
2. 顶部菜单 → **"免费证书"**
3. 点 **"立即购买"** → 选 **DV 单域名证书（个人测试型免费）** → 数量 1 → 提交订单（免费）
4. 回到 **SSL 证书列表** → 找到刚才的免费证书 → **"证书申请"**
5. 填写：
   - **域名**：填入你的域名（如 `whbkzf.com`，不要加 www）
   - **域名验证方式**：选 **DNS** 验证（如果域名也在阿里云，会自动验证；否则按提示在域名 DNS 后台添加 TXT 记录）
   - **CSR 生成**：选 **"系统生成"**
6. 提交申请 → 等待签发（自动验证一般 1-10 分钟）
7. 状态变成 **"已签发"** → 点 **"下载"** → 选 **"Nginx"** 格式
8. 下载得到一个 zip 包，解压有两个文件：
   - `你的域名_public.crt`（或 `.pem`）— 证书文件
   - `你的域名.key` — 私钥文件

### 10.2 上传证书到服务器

本地 Windows 执行：

```bash
# 进入下载和解压的目录
cd 解压目录

# 上传两个文件
scp 你的域名_public.crt root@你的服务器IP:/data/cert/你的域名.pem
scp 你的域名.key        root@你的服务器IP:/data/cert/你的域名.key
```

服务器上验证：

```bash
ls -la /data/cert/
# 预期能看到 .pem 和 .key 两个文件

# 设置严格权限（私钥必须保护）
sudo chmod 600 /data/cert/*.key
sudo chmod 644 /data/cert/*.pem
sudo chown root:root /data/cert/*

# 看证书有效期
openssl x509 -in /data/cert/你的域名.pem -noout -dates
# 预期输出：notBefore=... notAfter=... （免费证书一般 1 年有效）
```

### 10.3 更新 Nginx 配置启用 HTTPS

**先备份当前 HTTP 配置**：

```bash
cp /data/nginx/conf.d/whbkzf.conf /data/nginx/conf.d/whbkzf.conf.bak
```

**生成新的 HTTPS 配置**（注意改占位符 `你的域名`）：

```bash
cat > /data/nginx/conf.d/whbkzf.conf << 'EOF'
# ============================================
# 武汉博科智丰 — Nginx 站点配置（HTTPS 阶段）
# ============================================

# ----------------------------------------
# HTTP → HTTPS 重定向
# ----------------------------------------
server {
    listen       80;
    listen       [::]:80;
    server_name  你的域名 www.你的域名;

    # 强制 301 跳转到 HTTPS
    return 301 https://你的域名$request_uri;
}

# ----------------------------------------
# www → 非 www 重定向（HTTPS）
# ----------------------------------------
server {
    listen       443 ssl http2;
    listen       [::]:443 ssl http2;
    server_name  www.你的域名;

    ssl_certificate      /etc/nginx/cert/你的域名.pem;
    ssl_certificate_key  /etc/nginx/cert/你的域名.key;

    return 301 https://你的域名$request_uri;
}

# ----------------------------------------
# 主站点 HTTPS 配置
# ----------------------------------------
server {
    listen       443 ssl http2;
    listen       [::]:443 ssl http2;
    server_name  你的域名;

    # SSL 证书
    ssl_certificate      /etc/nginx/cert/你的域名.pem;
    ssl_certificate_key  /etc/nginx/cert/你的域名.key;

    # SSL 协议（禁用老旧不安全的协议）
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305;
    ssl_prefer_server_ciphers on;

    # SSL 会话缓存
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;
    ssl_session_tickets off;

    # OCSP Stapling（验证证书有效性，提速）
    ssl_stapling on;
    ssl_stapling_verify on;
    resolver 223.5.5.5 119.29.29.29 valid=300s;
    resolver_timeout 5s;

    # HSTS — 告诉浏览器接下来 1 年都强制走 HTTPS
    # 注意：启用后 1 年内浏览器记住这个设置，慎用！部署稳定后再启用
    # add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    # 安全 HTTP 头
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # 网站根目录
    root  /var/www/html;
    index index.php index.html;

    charset utf-8;
    client_max_body_size 64m;

    access_log  /var/log/nginx/whbkzf.access.log;
    error_log   /var/log/nginx/whbkzf.error.log warn;

    # WordPress 固定链接重写
    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    # PHP 文件交给 PHP-FPM
    location ~ \.php$ {
        fastcgi_pass   php-fpm:9000;
        fastcgi_index  index.php;
        fastcgi_param  SCRIPT_FILENAME  /var/www/html$fastcgi_script_name;
        fastcgi_param  HTTPS on;     # 关键：告诉 PHP 当前是 HTTPS 请求
        include        fastcgi_params;
        fastcgi_read_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;
    }

    # 静态资源缓存
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|webp|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, no-transform, immutable";
        access_log off;
    }

    # 安全规则
    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }
    location ~* /(wp-config\.php|readme\.html|license\.txt|wp-config-sample\.php) {
        deny all;
    }
    location ~* /(?:uploads|files)/.*\.php$ {
        deny all;
    }
    location = /xmlrpc.php {
        deny all;
        access_log off;
        log_not_found off;
    }

    # 健康检查
    location = /health {
        access_log off;
        return 200 'OK';
        add_header Content-Type text/plain;
    }
}
EOF
```

**记得**：把上面所有 `你的域名` 替换为实际域名（如 `whbkzf.com`）。

可以用 sed 批量替换：
```bash
sudo sed -i 's/你的域名/whbkzf.com/g' /data/nginx/conf.d/whbkzf.conf

# 验证替换结果
grep -c "whbkzf.com" /data/nginx/conf.d/whbkzf.conf
# 应该有 10+ 处
```

### 10.4 验证 Nginx 配置

```bash
docker exec nginx nginx -t
```

预期输出 `syntax is ok` 和 `test is successful`。

如果报错：
- `cannot load certificate` → 证书文件路径不对，检查 `/data/cert/` 下是否有对应名字的文件
- `BIO_new_file()... No such file` → 同上，路径或文件名拼写错误

### 10.5 重载 Nginx

```bash
docker exec nginx nginx -s reload
```

### 10.6 更新数据库中的 URL 为 HTTPS

之前第 7.6 步先用 HTTP，现在 HTTPS 通了，把数据库中的 URL 改成 HTTPS：

```bash
# 推荐用 WP-CLI 一键替换（处理序列化数据）
docker exec -it php-fpm wp --allow-root --path=/var/www/html \
  search-replace 'http://你的临时URL' 'https://你的域名' --all-tables

# 或者用 SQL（仅替换 wp_options 中的 URL）
docker exec -it mysql mysql -u whbkzf -p whbkzf -e "
UPDATE wp_options SET option_value = REPLACE(option_value, 'http://你的临时URL', 'https://你的域名')
  WHERE option_name IN ('siteurl', 'home');
"
```

### 10.7 启用 wp-config.php 中的 URL 强制 HTTPS

```bash
sudo vim /data/www/whbkzf/wp-config.php
```

找到之前注释掉的两行，取消注释：

```php
define('WP_HOME',    'https://你的域名');
define('WP_SITEURL', 'https://你的域名');
```

### 10.8 测试 HTTPS

在本地浏览器打开 `https://你的域名`：

**预期结果**：
- 浏览器地址栏左侧显示锁形图标
- 点击锁 → 显示"连接是安全的"
- 网站正常加载

**测试 HTTPS 安全等级**：
访问 https://myssl.com/，输入你的域名扫描，应该能拿到 A 或 A+ 评分。

**常见问题**：
- 浏览器报 `NET::ERR_CERT_AUTHORITY_INVALID` → 证书过期或域名不匹配，检查证书签发的域名是否包含 www
- 页面显示但 CSS/JS 加载报"混合内容"警告 → 数据库里还有 `http://` 资源引用，回到 10.6 用 WP-CLI 重新替换
- HTTPS 能打开但循环重定向 → wp-config.php 缺少 7.5 步底部的 `HTTP_X_FORWARDED_PROTO` 修复代码

### 10.9 启用 HSTS（可选，部署稳定后）

确认网站稳定运行 1-2 周后，可以启用 HSTS（10.3 配置中那行被注释的 `Strict-Transport-Security`）：

```bash
sudo sed -i 's|# add_header Strict-Transport-Security|add_header Strict-Transport-Security|' /data/nginx/conf.d/whbkzf.conf
docker exec nginx nginx -t && docker exec nginx nginx -s reload
```

> ⚠️ HSTS 启用后浏览器会缓存 1 年，期间**不能回退到 HTTP**。如果证书过期或想临时关 HTTPS，用户会被锁在外面。所以一定要确认证书自动续期机制可靠后再启用。

---

## 第 11 步：域名解析配置

1. 登录 [阿里云域名控制台](https://dc.console.aliyun.com/)
2. 找到你的域名 → "解析设置"
3. 添加 A 记录：

| 记录类型 | 主机记录 | 记录值 | TTL |
|---------|---------|--------|-----|
| A | @ | 服务器公网 IP | 10分钟 |
| A | www | 服务器公网 IP | 10分钟 |

4. 等待 DNS 生效（通常 1-10 分钟）

验证解析：

```bash
ping 你的域名
```

---

## 第 12 步：WordPress 后台初始化配置

访问 `https://你的域名/wp-admin/` 登录后台，完成以下配置：

### 12.1 基础设置

1. **设置 → 常规**
   - 站点地址确认为 `https://你的域名`
   - 时区选择 `上海`

2. **设置 → 固定链接**
   - 选择"文章名" → 保存

3. **设置 → 阅读**
   - 主页显示：选择"一个静态页面"
   - 主页：选择"首页"（对应 front-page.php）

### 12.2 启用主题

1. **外观 → 主题** → 找到"武汉博科智丰" → 启用

### 12.3 安装插件

**插件 → 安装插件**，搜索并安装：

| 插件名 | 用途 | 必需 |
|--------|------|------|
| Smart Slider 3 | 首页轮播图 | ✅ |
| Contact Form 7 | 在线留言表单 | ⚠️ 可选（主题自带留言功能） |
| Flamingo | 存储 CF7 留言 | ⚠️ 配合 CF7 使用 |
| Classic Editor | 经典编辑器 | ✅ |
| Better Search Replace | 数据库域名替换 | ✅ 部署时用 |
| Wordfence Security | 安全防护 | ✅ 推荐 |
| WP Super Cache | 页面缓存加速 | ✅ 推荐 |

### 12.4 配置菜单

**外观 → 菜单**：
- 创建"主导航"菜单，分配到"Primary Menu"位置
- 创建"底部导航"菜单，分配到"Footer Menu"位置

### 12.5 自定义主题设置

**外观 → 自定义**：
- 首页轮播图（5 张）
- 公司联系信息（电话、地址、邮箱、QQ、微信）
- 内页默认 Banner 图
- 底部版权信息和 ICP 备案号

---

## 第 13 步：服务器安全加固

### 13.1 防火墙配置（Ubuntu ufw）

```bash
# 安装 ufw（Ubuntu 24.04 一般已默认安装）
sudo apt install -y ufw

# 默认策略：拒绝入站、允许出站
sudo ufw default deny incoming
sudo ufw default allow outgoing

# 放行必要端口
sudo ufw allow 22/tcp    comment 'SSH'
sudo ufw allow 80/tcp    comment 'HTTP'
sudo ufw allow 443/tcp   comment 'HTTPS'

# 启用 ufw（会提示是否会中断 SSH 连接，输入 y）
sudo ufw enable

# 查看规则
sudo ufw status verbose
```

> ⚠️ **重要**：启用 ufw **前**先确认 22 端口已放行，否则会立刻断开 SSH 而无法重连！上面的命令顺序是正确的，按这个顺序执行没问题。
>
> ⚠️ **不要**放行 3306 端口（MySQL）到公网！Docker 容器内的 MySQL 通过 Docker 网络访问，外部不需要直接连。

### 13.2 阿里云安全组（云端层防火墙）

ufw 是服务器层防火墙，阿里云安全组是云端层防火墙，**两层都要放行**才能访问。

在阿里云控制台 → ECS → 实例详情 → 安全组 → 配置规则，添加入方向规则：

| 协议 | 端口范围 | 授权对象 | 优先级 | 说明 |
|------|---------|---------|--------|------|
| TCP | 22 | 你的本地公网IP/32 | 1 | SSH（强烈建议限制 IP） |
| TCP | 80 | 0.0.0.0/0 | 1 | HTTP |
| TCP | 443 | 0.0.0.0/0 | 1 | HTTPS |
| ICMP | -1/-1 | 0.0.0.0/0 | 10 | 允许 ping（可选） |

> 💡 查自己的本地公网 IP：浏览器访问 https://ip.cn 或 https://myip.ipip.net
> ⚠️ 居民宽带 IP 会变，如果限制 IP 后无法 SSH，回到阿里云控制台临时改成 0.0.0.0/0 再用新 IP 收紧。

### 13.3 SSH 安全加固

```bash
# 编辑 SSH 配置（Ubuntu 24.04 路径不变）
sudo nano /etc/ssh/sshd_config
```

建议修改的关键项：

```ini
# 修改默认端口（防止扫描器爆破，记得在阿里云安全组放行新端口）
Port 2222

# 禁止 root 直接登录（必须先确认 ubuntu 用户能 sudo）
PermitRootLogin no

# 禁用密码登录，只允许密钥（必须先配置好你的公钥）
PasswordAuthentication no
PubkeyAuthentication yes

# 最大尝试次数
MaxAuthTries 3

# 登录超时
LoginGraceTime 30
```

修改后重启 SSH（Ubuntu 24.04 服务名是 `ssh`，不是 `sshd`）：

```bash
# Ubuntu 24.04 标准做法
sudo systemctl restart ssh

# 验证服务状态
sudo systemctl status ssh
```

> ⚠️ **改 SSH 前必做**：
> 1. **先开新窗口测试新配置能登录**，再关掉原窗口，避免被自己锁死
> 2. **公钥要先放好**：本地执行 `ssh-copy-id ubuntu@服务器IP` 把公钥传到服务器
> 3. **改端口前先在阿里云安全组放行新端口**，否则 22 关了新端口又没开就完蛋
>
> ⚠️ Ubuntu 24.04 还有一个 **socket-based activation** 机制，如果改端口不生效，需要额外执行：
> ```bash
> sudo systemctl disable --now ssh.socket
> sudo systemctl enable --now ssh.service
> ```

### 13.4 安装 Fail2ban（防 SSH 暴力破解）

```bash
# 安装
sudo apt install -y fail2ban

# 创建本地配置（不要直接改默认配置，升级会被覆盖）
sudo tee /etc/fail2ban/jail.local <<'EOF'
[DEFAULT]
# 封禁时长（秒）
bantime = 3600
# 检测时间窗口
findtime = 600
# 失败次数阈值
maxretry = 5
# 忽略的 IP（加上你的常用 IP 防止误封）
ignoreip = 127.0.0.1/8 ::1

[sshd]
enabled = true
port = 22       # 如果改了 SSH 端口，这里也改成 2222
EOF

# 启动并设置开机自启
sudo systemctl enable --now fail2ban

# 查看运行状态
sudo systemctl status fail2ban

# 查看 SSH 拦截统计
sudo fail2ban-client status sshd
```

---

## 第 14 步：配置 ICP 备案

国内服务器网站必须完成 ICP 备案，否则阿里云会拦截访问。

1. 登录 [阿里云 ICP 备案系统](https://beian.aliyun.com/)
2. 按流程提交备案申请（需要营业执照、法人身份证等材料）
3. 备案审核通常需要 7-20 个工作日
4. 备案通过后，在网站底部显示备案号并链接到工信部网站

底部模板代码（主题已内置，在 Customizer 中配置）：
```html
<a href="https://beian.miit.gov.cn/" target="_blank">鄂ICP备XXXXXXXX号-X</a>
```

---

## 第 15 步：验证部署

### 15.1 功能验证清单

- [ ] 访问 `https://你的域名` 能正常显示首页
- [ ] 首页轮播图正常显示和切换
- [ ] 解决方案 Coverflow 轮播正常
- [ ] 业绩案例分类 Tab 切换正常
- [ ] 新闻列表和详情页正常
- [ ] 各自定义文章类型页面正常（解决方案、案例、荣誉、发展历程）
- [ ] 在线留言表单提交正常
- [ ] 验证码图片正常显示
- [ ] 搜索功能正常
- [ ] 404 页面正常
- [ ] 手机端响应式显示正常

### 15.2 性能检查

```bash
# 检查页面响应时间
curl -o /dev/null -s -w "Time: %{time_total}s\n" https://你的域名/

# 检查 PHP-FPM 进程
docker exec php-fpm ps aux | grep php-fpm

# 检查 Nginx 错误日志
docker exec nginx tail -50 /var/log/nginx/whbkzf.error.log

# 检查 PHP 错误日志
tail -50 /data/www/whbkzf/wp-content/php-error.log
```

---

## 📎 附录

### A. Docker 容器管理常用命令

```bash
# 查看所有容器状态
docker ps -a

# 查看容器日志
docker logs --tail 100 <容器名>

# 进入容器
docker exec -it <容器名> bash

# 重启容器
docker restart <容器名>

# 查看容器资源使用
docker stats
```

### B. WordPress 维护常用操作

```bash
# 开启维护模式
docker exec php-fpm touch /var/www/html/.maintenance

# 关闭维护模式
docker exec php-fpm rm /var/www/html/.maintenance

# 修复文件权限
sudo chown -R 33:33 /data/www/whbkzf
sudo find /data/www/whbkzf -type d -exec chmod 755 {} \;
sudo find /data/www/whbkzf -type f -exec chmod 644 {} \;

# WordPress 数据库备份
docker exec <mysql容器名> mysqldump -u whbkzf -p'密码' whbkzf > /data/backup/whbkzf_$(date +%Y%m%d).sql
```

### C. SSL 证书自动续期（Let's Encrypt / 阿里云免费证书）

阿里云免费证书有效期 1 年（2025 年起新申请的免费证书有效期缩短为 3 个月，到期需手动续期）。建议设置日历提醒。

也可以改用 Let's Encrypt + certbot 实现自动续期（推荐）：

```bash
# Ubuntu 24.04 推荐用 snap 安装 certbot（官方文档方式）
sudo apt install -y snapd
sudo snap install core
sudo snap refresh core
sudo snap install --classic certbot

# 创建命令链接
sudo ln -sf /snap/bin/certbot /usr/bin/certbot

# 或者用 apt 安装（版本可能略旧但更简单）
# sudo apt install -y certbot

# 申请证书（需先停止 Nginx 容器以释放 80 端口）
docker stop nginx
sudo certbot certonly --standalone -d 你的域名 -d www.你的域名 \
    --email 你的邮箱 --agree-tos --no-eff-email
docker start nginx

# 证书路径（替换 Nginx 配置中的证书路径）
# /etc/letsencrypt/live/你的域名/fullchain.pem  → ssl_certificate
# /etc/letsencrypt/live/你的域名/privkey.pem    → ssl_certificate_key

# 把 Let's Encrypt 证书目录也挂载进 Nginx 容器（重建容器时加这一条）：
# -v /etc/letsencrypt:/etc/letsencrypt:ro

# 设置自动续期（crontab）
sudo crontab -e
# 添加以下行（每天凌晨 3 点检查，到期前 30 天自动续期）：
0 3 * * * certbot renew --quiet --deploy-hook "docker exec nginx nginx -s reload"

# 手动测试续期流程（dry-run 不实际签发，只测试流程）
sudo certbot renew --dry-run
```

### D. 定时备份脚本

```bash
cat > /data/backup.sh << 'SCRIPT'
#!/bin/bash
# 备份目录
BACKUP_DIR="/data/backup"
DATE=$(date +%Y%m%d_%H%M%S)
KEEP_DAYS=30

# 创建备份目录
mkdir -p $BACKUP_DIR

# 备份数据库
docker exec <mysql容器名> mysqldump -u whbkzf -p'密码' whbkzf | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# 备份网站文件
tar -czf $BACKUP_DIR/www_$DATE.tar.gz -C /data/www/whbkzf wp-content/

# 删除旧备份
find $BACKUP_DIR -name "*.gz" -mtime +$KEEP_DAYS -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +$KEEP_DAYS -delete

echo "Backup completed: $DATE"
SCRIPT

chmod +x /data/backup.sh

# 添加到 crontab（每天凌晨 2 点执行）
crontab -e
# 添加：
0 2 * * * /data/backup.sh >> /data/backup/backup.log 2>&1
```

### E. 完整容器启动顺序速查

```bash
# 1. MySQL（已有，确保运行中）
docker start <mysql容器名>

# 2. PHP-FPM
docker start php-fpm

# 3. Nginx（最后启动，依赖 PHP-FPM）
docker start nginx
```

### F. 项目目录结构速查

```
/data/
├── www/whbkzf/              # WordPress 根目录
│   ├── wp-admin/
│   ├── wp-content/
│   │   ├── themes/whbkzf/   # 自定义主题
│   │   ├── plugins/         # 插件
│   │   └── uploads/         # 上传文件
│   ├── wp-includes/
│   └── wp-config.php        # WordPress 配置
├── nginx/
│   ├── nginx.conf           # Nginx 主配置
│   ├── conf.d/
│   │   └── whbkzf.conf      # 站点配置
│   └── logs/                # Nginx 日志
├── php/conf.d/
│   └── custom.ini           # PHP 自定义配置
├── cert/                    # SSL 证书
└── backup/                  # 备份文件
```

---

## ⚠️ 常见问题

### Q1：访问域名显示 502 Bad Gateway
- 检查 PHP-FPM 容器是否运行：`docker ps | grep php-fpm`
- 检查 Nginx 和 PHP-FPM 是否在同一 Docker 网络中：`docker network inspect wp-net`
- 检查 Nginx 配置中 `fastcgi_pass` 是否指向正确的容器名

### Q2：访问域名显示"建立数据库连接出错"
- 检查 MySQL 容器是否运行：`docker ps | grep mysql`
- 检查 `wp-config.php` 中 `DB_HOST` 是否为 MySQL 容器名（不是 localhost）
- 确认 MySQL 用户权限：`docker exec -it <mysql容器名> mysql -u whbkzf -p -e "SHOW DATABASES;"`

### Q3：页面样式错乱 / CSS 加载 404
- 检查 Nginx 的 root 路径是否正确挂载
- 检查文件权限：`ls -la /data/www/whbkzf/wp-content/themes/whbkzf/assets/css/`
- 清除浏览器缓存

### Q4：固定链接 404
- 确认 Nginx 配置中有 `try_files $uri $uri/ /index.php?$args;`
- 确认 WordPress 后台"固定链接"已设置为"文章名"
- 重载 Nginx：`docker exec nginx nginx -s reload`

### Q5：验证码图片不显示
- 确认 PHP GD 扩展已安装：`docker exec php-fpm php -m | grep gd`
- 确认 PHP session 已启用：`docker exec php-fpm php -m | grep session`
- 检查 PHP 错误日志

### Q6：上传文件失败
- 检查 `uploads` 目录权限：`sudo chown -R 33:33 /data/www/whbkzf/wp-content/uploads`
- 检查 PHP 配置 `upload_max_filesize` 和 `post_max_size`
- 检查 Nginx 配置 `client_max_body_size`

#!/bin/bash
# ============================================
# 首次服务器部署脚本
# 在服务器上运行一次即可
# ============================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"

# 加载 .env
if [ ! -f "${PROJECT_DIR}/.env" ]; then
    echo "❌ .env 文件不存在！"
    echo "请先执行："
    echo "  cp .env.example .env"
    echo "  nano .env  # 填入真实密码和域名"
    exit 1
fi
set -a; source "${PROJECT_DIR}/.env"; set +a

WP_ROOT="${WP_ROOT:-/data/www/whbkzf}"
DATA_DIR="${DATA_DIR:-/data}"

echo "=========================================="
echo " WordPress Docker 部署 - 首次初始化"
echo "=========================================="
echo "WordPress 目录: ${WP_ROOT}"
echo "域名:           ${DOMAIN}"
echo "数据目录:       ${DATA_DIR}"
echo "=========================================="

# -------------------------------------------
# 1. 创建目录结构
# -------------------------------------------
echo ""
echo "[1/8] 创建目录结构..."
sudo mkdir -p "${WP_ROOT}"
sudo mkdir -p "${DATA_DIR}/nginx/logs"
sudo mkdir -p "${DATA_DIR}/cert"
sudo mkdir -p "${DATA_DIR}/backup"
sudo chown -R "$(id -u):$(id -g)" "${DATA_DIR}"
echo "  ✅ 目录已创建"

# -------------------------------------------
# 2. 下载 WordPress 核心
# -------------------------------------------
echo ""
echo "[2/8] 检查 WordPress..."
if [ -f "${WP_ROOT}/wp-load.php" ]; then
    echo "  ✅ WordPress 核心已存在，跳过下载"
else
    echo "  📥 下载 WordPress 中文版..."
    cd /tmp
    wget -q https://cn.wordpress.org/latest-zh_CN.zip -O wordpress.zip
    cd "${WP_ROOT}"
    unzip -q /tmp/wordpress.zip
    mv wordpress/* .
    mv wordpress/.* . 2>/dev/null || true
    rmdir wordpress
    rm /tmp/wordpress.zip
    echo "  ✅ WordPress 下载完成"
fi

# -------------------------------------------
# 3. 复制主题到 WordPress
# -------------------------------------------
echo ""
echo "[3/8] 安装主题..."
cp -r "${PROJECT_DIR}/theme/whbkzf" "${WP_ROOT}/wp-content/themes/whbkzf"
echo "  ✅ 主题已复制"

# -------------------------------------------
# 4. 生成 wp-config.php
# -------------------------------------------
echo ""
echo "[4/8] 生成 wp-config.php..."
bash "${SCRIPT_DIR}/generate-wp-config.sh" "${WP_ROOT}"

# -------------------------------------------
# 5. 确保 wp-content 子目录存在
# -------------------------------------------
echo ""
echo "[5/8] 创建 wp-content 子目录..."
mkdir -p "${WP_ROOT}/wp-content/uploads"
mkdir -p "${WP_ROOT}/wp-content/plugins"
mkdir -p "${WP_ROOT}/wp-content/languages"
mkdir -p "${WP_ROOT}/wp-content/upgrade"
echo "  ✅ 子目录已创建"

# -------------------------------------------
# 6. 设置文件权限
# -------------------------------------------
echo ""
echo "[6/8] 设置文件权限..."
sudo chown -R 33:33 "${WP_ROOT}"
sudo find "${WP_ROOT}" -type d -exec chmod 755 {} \;
sudo find "${WP_ROOT}" -type f -exec chmod 644 {} \;
sudo chmod -R 775 "${WP_ROOT}/wp-content"
sudo chmod 600 "${WP_ROOT}/wp-config.php"
echo "  ✅ 权限已设置"

# -------------------------------------------
# 7. 创建 Docker 网络和数据卷
# -------------------------------------------
echo ""
echo "[7/8] 确保 Docker 资源存在..."
if ! docker network ls --format '{{.Name}}' | grep -q '^wp-net$'; then
    docker network create wp-net
    echo "  ✅ 网络 wp-net 已创建"
else
    echo "  ✅ 网络 wp-net 已存在"
fi

if ! docker volume ls --format '{{.Name}}' | grep -q '^mysql_data$'; then
    docker volume create mysql_data
    echo "  ✅ 数据卷 mysql_data 已创建"
else
    echo "  ✅ 数据卷 mysql_data 已存在"
fi

# -------------------------------------------
# 8. 替换 Nginx 配置中的域名占位符
# -------------------------------------------
echo ""
echo "[8/8] 配置 Nginx 域名..."
if grep -q "your-domain.com" "${PROJECT_DIR}/nginx/conf.d/whbkzf.conf"; then
    sed -i "s/your-domain.com/${DOMAIN}/g" "${PROJECT_DIR}/nginx/conf.d/whbkzf.conf"
    echo "  ✅ 域名已替换为 ${DOMAIN}"
else
    echo "  ✅ Nginx 配置中域名已设置"
fi

echo ""
echo "=========================================="
echo " 🎉 初始化完成！"
echo "=========================================="
echo ""
echo "下一步操作："
echo ""
echo "1️⃣  启动容器："
echo "   cd ${PROJECT_DIR}"
echo "   docker compose up -d"
echo ""
echo "2️⃣  上传媒体文件（仅首次，从本地 Windows 执行）："
echo "   cd D:\\phpstudy_pro\\phpstudy_pro\\WWW\\whbkzf\\"
echo "   tar -czf wp-uploads.tar.gz wp-content/uploads/"
echo "   scp wp-uploads.tar.gz user@server:/tmp/"
echo "   # 服务器上："
echo "   cd ${WP_ROOT} && tar -xzf /tmp/wp-uploads.tar.gz"
echo "   sudo chown -R 33:33 wp-content/uploads"
echo ""
echo "3️⃣  替换数据库中的域名（如果从本地迁移）："
echo "   docker exec -it php-fpm wp --allow-root search-replace \\"
echo "     'http://whbkzf.local' 'http://${DOMAIN}' --all-tables"
echo ""
echo "4️⃣  配好 SSL 证书后，切换 Nginx 为 HTTPS 版本："
echo "   编辑 nginx/conf.d/whbkzf.conf，取消 HTTPS 部分注释"
echo "   docker exec nginx nginx -t && docker exec nginx nginx -s reload"
echo ""

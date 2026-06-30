#!/bin/bash
# ============================================
# 简化版日常部署脚本 - 适用于已有容器的场景 已有容器无需执行deploy.sh
# 只做：git pull + 同步主题 + reload 容器（不动 docker-compose）
# ============================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"

# WordPress 根目录（按你服务器的实际路径修改）
WP_ROOT="${WP_ROOT:-/data/www/whbkzf}"

echo "=========================================="
echo " 🚀 同步代码到 WordPress"
echo "=========================================="

# -------------------------------------------
# 1. 拉取最新代码
# -------------------------------------------
echo ""
echo "[1/3] 拉取最新代码..."
cd "${PROJECT_DIR}"
BEFORE=$(git rev-parse HEAD)
git pull origin main
AFTER=$(git rev-parse HEAD)

if [ "$BEFORE" = "$AFTER" ]; then
    echo "  ℹ️  代码没有变化，无需部署"
    exit 0
fi

echo "  ✅ 代码已更新"
echo ""
echo "  本次变更："
git diff --name-only "$BEFORE" "$AFTER" | sed 's/^/    /'

# -------------------------------------------
# 2. 同步主题文件到 WordPress
# -------------------------------------------
echo ""
echo "[2/3] 同步主题文件..."
if [ ! -d "${WP_ROOT}/wp-content/themes/whbkzf" ]; then
    echo "  ⚠️  目标目录不存在: ${WP_ROOT}/wp-content/themes/whbkzf"
    echo "  请先确认 WP_ROOT 配置正确"
    exit 1
fi

# 用 rsync 增量同步（只复制变更的文件）
if command -v rsync >/dev/null 2>&1; then
    sudo rsync -av --delete \
        "${PROJECT_DIR}/theme/whbkzf/" \
        "${WP_ROOT}/wp-content/themes/whbkzf/"
else
    sudo cp -r "${PROJECT_DIR}/theme/whbkzf/." "${WP_ROOT}/wp-content/themes/whbkzf/"
fi

# 修复权限
sudo chown -R 33:33 "${WP_ROOT}/wp-content/themes/whbkzf"
sudo find "${WP_ROOT}/wp-content/themes/whbkzf" -type d -exec chmod 755 {} \;
sudo find "${WP_ROOT}/wp-content/themes/whbkzf" -type f -exec chmod 644 {} \;
echo "  ✅ 主题已同步"

# -------------------------------------------
# 3. 重载 PHP OPcache + Nginx
# -------------------------------------------
echo ""
echo "[3/3] 重载缓存..."

# 清 PHP OPcache（不重启 PHP-FPM，避免中断）
if docker ps --format '{{.Names}}' | grep -q '^php-fpm$'; then
    docker exec php-fpm php -r "if (function_exists('opcache_reset')) { opcache_reset(); echo 'OPcache cleared'; } else { echo 'OPcache not enabled'; }"
    echo ""
fi

# Reload Nginx 配置（仅在 nginx 配置变更时需要）
CHANGES=$(git diff --name-only "$BEFORE" "$AFTER")
if echo "$CHANGES" | grep -q "nginx/conf.d/"; then
    echo "  📝 Nginx 配置有变更，需要手动复制到容器并 reload："
    echo "     1) 将 ${PROJECT_DIR}/nginx/conf.d/whbkzf.conf 同步到 Nginx 容器挂载的目录"
    echo "     2) docker exec nginx nginx -t && docker exec nginx nginx -s reload"
fi

if echo "$CHANGES" | grep -q "php/conf.d/"; then
    echo "  📝 PHP 配置有变更，需要手动复制到容器并重启："
    echo "     1) 将 ${PROJECT_DIR}/php/conf.d/wordpress.ini 同步到 PHP-FPM 容器挂载的目录"
    echo "     2) docker restart php-fpm"
fi

echo ""
echo "=========================================="
echo " ✅ 部署完成！"
echo "=========================================="

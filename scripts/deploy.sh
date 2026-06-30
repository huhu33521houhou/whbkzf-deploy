#!/bin/bash
# ============================================
# 日常部署脚本
# 在服务器上 git pull 后执行
# ============================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"

# 加载 .env
if [ ! -f "${PROJECT_DIR}/.env" ]; then
    echo "❌ .env 文件不存在！"
    exit 1
fi
set -a; source "${PROJECT_DIR}/.env"; set +a

WP_ROOT="${WP_ROOT:-/data/www/whbkzf}"

echo "=========================================="
echo " 🚀 部署 WordPress 站点"
echo "=========================================="

# -------------------------------------------
# 1. 拉取最新代码
# -------------------------------------------
echo ""
echo "[1/4] 拉取最新代码..."
cd "${PROJECT_DIR}"
BEFORE=$(git rev-parse HEAD)
git pull origin main
AFTER=$(git rev-parse HEAD)

if [ "$BEFORE" = "$AFTER" ]; then
    echo "  ℹ️  代码没有变化"
else
    echo "  ✅ 代码已更新"
fi

# -------------------------------------------
# 2. 同步主题文件到 WordPress
# -------------------------------------------
echo ""
echo "[2/4] 同步主题文件..."
cp -r "${PROJECT_DIR}/theme/whbkzf/." "${WP_ROOT}/wp-content/themes/whbkzf/"
# 修复权限
sudo chown -R 33:33 "${WP_ROOT}/wp-content/themes/whbkzf" 2>/dev/null || true
echo "  ✅ 主题已同步"

# -------------------------------------------
# 3. 检查是否需要重新构建 PHP 镜像
# -------------------------------------------
echo ""
echo "[3/4] 检查配置变更..."
if [ "$BEFORE" != "$AFTER" ]; then
    CHANGES=$(git diff --name-only "$BEFORE" "$AFTER")
    if echo "$CHANGES" | grep -q "Dockerfile"; then
        echo "  📦 Dockerfile 有变更，重新构建 PHP-FPM 镜像..."
        docker compose build php-fpm
    else
        echo "  ℹ️  Dockerfile 无变更"
    fi

    if echo "$CHANGES" | grep -q "nginx/conf.d/"; then
        echo "  📝 Nginx 配置有变更"
    fi

    if echo "$CHANGES" | grep -q "php/conf.d/"; then
        echo "  📝 PHP 配置有变更"
    fi

    if echo "$CHANGES" | grep -q "docker-compose.yml"; then
        echo "  📝 docker-compose.yml 有变更"
    fi
fi

# -------------------------------------------
# 4. 重启容器
# -------------------------------------------
echo ""
echo "[4/4] 重启容器..."
cd "${PROJECT_DIR}"
docker compose up -d

# 非中断式重载 Nginx 配置
docker exec nginx nginx -t 2>/dev/null && docker exec nginx nginx -s reload 2>/dev/null || true

echo ""
echo "=========================================="
echo " ✅ 部署完成！"
echo "=========================================="
echo "  🌐 站点: https://${DOMAIN}"
echo "  🔧 后台: https://${DOMAIN}/wp-admin/"
echo ""
docker compose ps

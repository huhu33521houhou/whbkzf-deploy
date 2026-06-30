#!/bin/bash
# ============================================
# 从 .env 生成 wp-config.php
# 用法: ./scripts/generate-wp-config.sh /data/www/whbkzf
# ============================================
set -euo pipefail

WP_ROOT="${1:?用法: $0 <wordpress_root_path>}"
ENV_FILE="$(cd "$(dirname "$0")/.." && pwd)/.env"

if [ ! -f "$ENV_FILE" ]; then
    echo "ERROR: .env 文件不存在: $ENV_FILE"
    echo "请先复制 .env.example 为 .env 并填入真实值"
    exit 1
fi

# 加载 .env
set -a; source "$ENV_FILE"; set +a

# 如果盐值为空，从 WordPress API 获取
if [ -z "${AUTH_KEY:-}" ] || [ "${AUTH_KEY:-}" = "change_me_1" ]; then
    echo "从 api.wordpress.org 获取认证密钥..."
    SALTS=$(curl -s https://api.wordpress.org/secret-key/1.1/salt/)
else
    SALTS="define('AUTH_KEY',         '${AUTH_KEY}');
define('SECURE_AUTH_KEY',  '${SECURE_AUTH_KEY}');
define('LOGGED_IN_KEY',    '${LOGGED_IN_KEY}');
define('NONCE_KEY',        '${NONCE_KEY}');
define('AUTH_SALT',        '${AUTH_SALT}');
define('SECURE_AUTH_SALT', '${SECURE_AUTH_SALT}');
define('LOGGED_IN_SALT',   '${LOGGED_IN_SALT}');
define('NONCE_SALT',       '${NONCE_SALT}');"
fi

cat > "${WP_ROOT}/wp-config.php" << WPCONFIG
<?php
/**
 * WordPress 配置 - 由 .env 自动生成
 * 不要手动编辑！修改请编辑 .env 后重新运行 scripts/generate-wp-config.sh
 */

// 数据库
define( 'DB_NAME',     '${DB_NAME}' );
define( 'DB_USER',     '${DB_USER}' );
define( 'DB_PASSWORD', '${DB_PASSWORD}' );
define( 'DB_HOST',     '${DB_HOST}' );
define( 'DB_CHARSET',  '${DB_CHARSET}' );
define( 'DB_COLLATE',  '${DB_COLLATE}' );

// 认证密钥
${SALTS}

// 表前缀
\$table_prefix = '${TABLE_PREFIX}';

// 调试模式（生产环境关闭）
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );

// 安全设置 - 禁止后台编辑主题/插件文件
define( 'DISALLOW_FILE_EDIT', true );

// 内存限制
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );

// 自动更新策略（只自动更新小版本）
define( 'WP_AUTO_UPDATE_CORE', 'minor' );

// 修订版本数量限制
define( 'WP_POST_REVISIONS', 5 );

// 回收站清理周期（30 天）
define( 'EMPTY_TRASH_DAYS', 30 );

// SSL 反向代理修复
if (isset(\$_SERVER['HTTP_X_FORWARDED_PROTO']) && \$_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    \$_SERVER['HTTPS'] = 'on';
}

// 站点 URL（HTTPS 配好后取消注释）
// define('WP_HOME',    'https://${DOMAIN}');
// define('WP_SITEURL', 'https://${DOMAIN}');

/* 好了！请不要再继续编辑。请保存本文件。 */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
WPCONFIG

# 设置安全权限
chmod 600 "${WP_ROOT}/wp-config.php"
chown 33:33 "${WP_ROOT}/wp-config.php" 2>/dev/null || true

echo "✅ wp-config.php 已生成: ${WP_ROOT}/wp-config.php"

<?php
/**
 * 页头模板 - 所有页面共用
 *
 * 包含：DOCTYPE、<head>、顶部 Logo + 主导航
 */
if (!defined('ABSPATH')) exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <link rel="icon" href="<?php echo esc_url(home_url('/favicon.ico')); ?>" sizes="any">
    <link rel="icon" type="image/png" href="<?php echo esc_url(home_url('/favicon.png')); ?>">
    <link rel="apple-touch-icon" href="<?php echo esc_url(home_url('/apple-touch-icon.png')); ?>">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header" id="site-header">
    <div class="container header-inner">
        <!-- 左：Logo -->
        <div class="site-branding">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="custom-logo-link" rel="home">
                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo.png'); ?>"
                     alt="<?php bloginfo('name'); ?>"
                     width="136" height="59"
                     class="custom-logo">
            </a>
        </div>

        <!-- 中：主导航 -->
        <nav class="main-nav" id="main-nav" aria-label="主菜单">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'menu_id'        => 'primary-menu',
                'container'      => false,
                'menu_class'     => 'primary-menu',
                'fallback_cb'    => 'whbkzf_default_menu',
                'depth'          => 2,
            ]);
            ?>
        </nav>

        <!-- 右：电话 -->
        <div class="header-contact">
            <span class="header-contact-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>
                </svg>
            </span>
            <a href="tel:<?php echo esc_attr(get_theme_mod('whbkzf_contact_phone', '027-87855388')); ?>" class="header-contact-phone">
                <?php echo esc_html(get_theme_mod('whbkzf_contact_phone', '027-87855388')); ?>
            </a>
        </div>

        <!-- 搜索按钮（最右侧，深蓝方块） -->
        <button class="header-search-toggle" type="button" aria-label="打开搜索" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <line x1="21" y1="21" x2="16.5" y2="16.5"/>
            </svg>
        </button>

        <!-- 移动菜单按钮 -->
        <button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false" aria-label="切换菜单">
            <span></span><span></span><span></span>
        </button>
    </div>

    <!-- 搜索弹出层（点击搜索按钮后显示） -->
    <div class="header-search-overlay" id="header-search-overlay" aria-hidden="true">
        <form role="search" method="get" class="header-search-form" action="<?php echo esc_url(home_url('/')); ?>">
            <input type="search" name="s" class="header-search-input"
                   placeholder="请输入搜索内容"
                   value="<?php echo esc_attr(get_search_query()); ?>"
                   aria-label="搜索关键词">
            <button type="submit" class="header-search-submit" aria-label="搜索">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/>
                    <line x1="21" y1="21" x2="16.5" y2="16.5"/>
                </svg>
            </button>
            <button type="button" class="header-search-close" aria-label="关闭搜索">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </form>
    </div>
</header>

<?php
/** 没设置菜单时显示的默认菜单（保证主题刚启用就能用） */
function whbkzf_default_menu() {
    echo '<ul class="primary-menu">';
    echo '<li><a href="' . esc_url(home_url('/')) . '">网站首页</a></li>';
    echo '<li><a href="#">走进博科</a></li>';
    echo '<li><a href="#">新闻动态</a></li>';
    echo '<li><a href="' . esc_url(get_post_type_archive_link('solution')) . '">解决方案</a></li>';
    echo '<li><a href="' . esc_url(get_post_type_archive_link('honor')) . '">荣誉资质</a></li>';
    echo '<li><a href="' . esc_url(get_post_type_archive_link('case')) . '">业绩案例</a></li>';
    echo '<li><a href="#">联系我们</a></li>';
    echo '</ul>';
}
?>

<main class="site-main" id="site-main">

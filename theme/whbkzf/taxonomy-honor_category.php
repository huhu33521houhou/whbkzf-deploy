<?php
/**
 * 荣誉资质分类页 - 专用模板
 *
 * 布局参考业绩案例：左侧深蓝色分类导航 + 右侧内容区
 */
if (!defined('ABSPATH')) exit;
get_header();

$current_term = get_queried_object();
$all_terms = get_terms([
    'taxonomy'   => 'honor_category',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
]);
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">荣誉资质</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <a href="<?php echo esc_url(get_post_type_archive_link('honor')); ?>">荣誉资质</a>
            <span class="sep">›</span>
            <span class="current"><?php echo esc_html($current_term->name); ?></span>
        </nav>
    </div>
</div>

<section class="honor-tax-archive">
    <div class="honor-tax-layout">

        <!-- 左侧分类导航 -->
        <aside class="honor-tax-sidebar">
            <h3 class="honor-tax-sidebar-title">荣誉资质</h3>
            <ul class="honor-tax-sidebar-list">
                <?php if (!is_wp_error($all_terms)) : foreach ($all_terms as $term) :
                    $is_active = ($current_term && $term->term_id === $current_term->term_id);
                ?>
                    <li class="<?php echo $is_active ? 'is-active' : ''; ?>">
                        <a href="<?php echo esc_url(get_term_link($term)); ?>">
                            <?php echo esc_html($term->name); ?>
                        </a>
                    </li>
                <?php endforeach; endif; ?>
            </ul>
        </aside>

        <!-- 右侧内容区 -->
        <div class="honor-tax-main">
            <nav class="honor-tax-breadcrumb" aria-label="面包屑">
                <span class="honor-tax-breadcrumb-icon" aria-hidden="true">📍</span>
                您现在的位置：
                <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
                <span class="sep">/</span>
                <a href="<?php echo esc_url(get_post_type_archive_link('honor')); ?>">荣誉资质</a>
                <span class="sep">/</span>
                <span class="current"><?php echo esc_html($current_term->name); ?></span>
            </nav>

            <?php if (have_posts()) : ?>
                <div class="honor-tax-grid">
                    <?php while (have_posts()) : the_post(); ?>
                        <a href="<?php the_permalink(); ?>" class="honor-tax-card">
                            <?php if (has_post_thumbnail()) : ?>
                                <div class="honor-tax-card-thumb">
                                    <?php the_post_thumbnail('medium'); ?>
                                </div>
                            <?php endif; ?>
                            <h3 class="honor-tax-card-title"><?php the_title(); ?></h3>
                        </a>
                    <?php endwhile; ?>
                </div>

                <div class="pagination">
                    <?php the_posts_pagination([
                        'prev_text' => '‹ 上一页',
                        'next_text' => '下一页 ›',
                    ]); ?>
                </div>
            <?php else : ?>
                <p class="no-content">该分类暂无荣誉资质</p>
            <?php endif; ?>
        </div>

    </div>
</section>

<style>
.honor-tax-archive { padding: 50px 0 80px; background: #f4f6f8; }
.honor-tax-layout {
    max-width: 1680px;
    margin: 0 auto;
    padding: 0 20px;
    display: grid;
    grid-template-columns: 280px minmax(0, 1fr);
    gap: 30px;
    align-items: start;
}

/* 左侧分类导航 */
.honor-tax-sidebar {
    background: #fff;
    box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
    overflow: hidden;
}
.honor-tax-sidebar-title {
    background: #1a3a6e; color: #fff;
    text-align: center;
    padding: 22px 16px;
    font-size: 22px; font-weight: 600;
    margin: 0; letter-spacing: 2px;
}
.honor-tax-sidebar-list {
    list-style: none; padding: 10px 0; margin: 0;
}
.honor-tax-sidebar-list li {
    border-bottom: 1px solid #f0f1f4;
}
.honor-tax-sidebar-list li:last-child {
    border-bottom: none;
}
.honor-tax-sidebar-list a {
    display: block;
    padding: 16px 28px;
    font-size: 15px; color: #444;
    text-decoration: none;
    transition: all .2s;
}
.honor-tax-sidebar-list a:hover {
    color: #1a3a6e;
    background: #f7f8fa;
}
.honor-tax-sidebar-list .is-active a {
    color: #1a3a6e;
    background: #f0f4fa;
    font-weight: 600;
    border-left: 3px solid #1a3a6e;
    padding-left: 25px;
}

/* 右侧内容区 */
.honor-tax-main {
    background: #fff;
    padding: 24px 30px 40px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
}
.honor-tax-breadcrumb {
    font-size: 13px; color: #888;
    padding: 4px 0 20px;
    border-bottom: 1px solid #f0f1f4;
    margin-bottom: 24px;
}
.honor-tax-breadcrumb-icon {
    color: #c9a44d;
    margin-right: 4px;
}
.honor-tax-breadcrumb a {
    color: #666; text-decoration: none;
    transition: color .2s;
}
.honor-tax-breadcrumb a:hover { color: #1a3a6e; }
.honor-tax-breadcrumb .sep { margin: 0 8px; color: #ccc; }
.honor-tax-breadcrumb .current { color: #1a3a6e; }

.honor-tax-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}
.honor-tax-card {
    background: #fff;
    border: 1px solid #f0f1f4;
    overflow: hidden;
    display: flex; flex-direction: column;
    text-decoration: none;
    transition: box-shadow .3s, transform .3s;
}
.honor-tax-card:hover {
    box-shadow: 0 10px 30px rgba(26, 58, 110, .1);
    transform: translateY(-5px);
    border-color: transparent;
}
.honor-tax-card-thumb {
    aspect-ratio: 4 / 3;
    overflow: hidden;
    background: #f4f6f8;
}
.honor-tax-card-thumb img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform .3s;
}
.honor-tax-card:hover .honor-tax-card-thumb img {
    transform: scale(1.05);
}
.honor-tax-card-title {
    text-align: center;
    color: #222;
    padding: 20px 16px;
    font-size: 15px; font-weight: 500;
    margin: 0;
}

/* 响应式 */
@media (max-width: 1100px) {
    .honor-tax-layout {
        grid-template-columns: 220px minmax(0, 1fr);
        gap: 20px;
    }
    .honor-tax-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
    .honor-tax-archive { padding: 30px 0 60px; }
    .honor-tax-layout {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    .honor-tax-sidebar-title { font-size: 18px; padding: 16px; }
    .honor-tax-sidebar-list a { padding: 12px 20px; }
    .honor-tax-sidebar-list .is-active a { padding-left: 17px; }
    .honor-tax-main { padding: 16px 16px 30px; }
    .honor-tax-grid { grid-template-columns: 1fr; gap: 16px; }
}
</style>

<?php get_footer(); ?>

<?php
/**
 * 业绩案例 - 入口页（分类卡片列表）
 *
 * 排版参考原站：4 列网格，每张卡片显示一个 case_category，
 *   - 封面图：取该分类下最新一条案例的特色图
 *   - 标题：分类名
 *   - "查看更多" 按钮 → 跳到该分类的归档页（taxonomy-case_category.php / archive.php）
 *
 * 模板层级：只有访问 /cases/ 入口时触发；点进具体分类页（/case-category/xxx/）
 * 仍由通用 archive.php 处理。
 */
if (!defined('ABSPATH')) exit;
get_header();

$categories = get_terms([
    'taxonomy'   => 'case_category',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
]);
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">业绩案例</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <span class="current">业绩案例</span>
        </nav>
    </div>
</div>

<section class="case-archive">
    <div class="container">

        <?php if (!is_wp_error($categories) && $categories) : ?>
            <div class="case-archive-grid">
                <?php foreach ($categories as $term) :
                    // 取该分类下最新一条案例的封面图作为分类封面
                    $cover_url = '';
                    $latest = get_posts([
                        'post_type'      => 'case',
                        'posts_per_page' => 1,
                        'tax_query'      => [[
                            'taxonomy' => 'case_category',
                            'field'    => 'term_id',
                            'terms'    => $term->term_id,
                        ]],
                    ]);
                    if ($latest && has_post_thumbnail($latest[0]->ID)) {
                        $cover_url = get_the_post_thumbnail_url($latest[0]->ID, 'whbkzf-card');
                    }
                ?>
                    <a href="<?php echo esc_url(get_term_link($term)); ?>" class="case-archive-card">
                        <div class="case-archive-thumb">
                            <?php if ($cover_url) : ?>
                                <img src="<?php echo esc_url($cover_url); ?>" alt="<?php echo esc_attr($term->name); ?>" loading="lazy">
                            <?php else : ?>
                                <div class="thumb-placeholder">暂无图片</div>
                            <?php endif; ?>
                        </div>
                        <h3 class="case-archive-title"><?php echo esc_html($term->name); ?></h3>
                        <span class="case-archive-btn">查看更多</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p class="no-content">暂无案例分类</p>
        <?php endif; ?>

    </div>
</section>

<?php get_footer(); ?>

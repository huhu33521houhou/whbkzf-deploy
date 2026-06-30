<?php
/**
 * 业绩案例分类页 - 专用模板（case_category 分类法）
 *
 * 排版参考原站：
 *   - 左侧深藍色头 + 8 个分类纵向列表（高亮当前分类）
 *   - 右侧：面包屑 + 3 列卡片网格（图 + 居中标题，无简介）
 *
 * WordPress 模板层级会自动用此文件覆盖通用 archive.php
 * 处理 /case-category/{slug}/ 这类页面。
 */
if (!defined('ABSPATH')) exit;
get_header();

$current_term = get_queried_object();
$all_terms = get_terms([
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
            <a href="<?php echo esc_url(get_post_type_archive_link('case')); ?>">业绩案例</a>
            <span class="sep">›</span>
            <span class="current"><?php echo esc_html($current_term->name); ?></span>
        </nav>
    </div>
</div>

<section class="case-tax-archive">
    <div class="case-tax-layout">

        <!-- 左侧分类导航 -->
        <aside class="case-tax-sidebar">
            <h3 class="case-tax-sidebar-title">业绩案例</h3>
            <ul class="case-tax-sidebar-list">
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
        <div class="case-tax-main">
            <nav class="case-tax-breadcrumb" aria-label="面包屑">
                <span class="case-tax-breadcrumb-icon" aria-hidden="true">📍</span>
                您现在的位置：
                <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
                <span class="sep">/</span>
                <a href="<?php echo esc_url(get_post_type_archive_link('case')); ?>">业绩案例</a>
                <span class="sep">/</span>
                <span class="current"><?php echo esc_html($current_term->name); ?></span>
            </nav>

            <?php if (have_posts()) : ?>
                <div class="case-tax-grid">
                    <?php while (have_posts()) : the_post(); ?>
                        <a href="<?php the_permalink(); ?>" class="case-tax-card">
                            <div class="case-tax-card-thumb">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('whbkzf-card'); ?>
                                <?php else : ?>
                                    <div class="thumb-placeholder">暂无图片</div>
                                <?php endif; ?>
                            </div>
                            <h3 class="case-tax-card-title"><?php the_title(); ?></h3>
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
                <p class="no-content">该分类暂无案例</p>
            <?php endif; ?>
        </div>

    </div>
</section>

<?php get_footer(); ?>

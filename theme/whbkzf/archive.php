<?php
/**
 * 归档列表模板 - 解决方案/案例/荣誉/新闻 的列表页
 *
 * 表现为卡片网格 + 分页 + 左侧分类筛选
 */
if (!defined('ABSPATH')) exit;
get_header();

$post_type = get_post_type() ?: 'post';
if (is_post_type_archive()) $post_type = get_query_var('post_type');

$archive_titles = [
    'solution' => '解决方案',
    'case'     => '业绩案例',
    'honor'    => '荣誉资质',
    'history'  => '发展历程',
    'post'     => '新闻动态',
];
$archive_title = is_tax() ? single_term_title('', false) : ($archive_titles[$post_type] ?? get_the_archive_title());

// 该 CPT 对应的分类法
$tax_map = [
    'solution' => 'solution_category',
    'case'     => 'case_category',
    'honor'    => 'honor_category',
];
$tax = $tax_map[$post_type] ?? '';
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title"><?php echo esc_html($archive_title); ?></h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <span class="current"><?php echo esc_html($archive_title); ?></span>
        </nav>
    </div>
</div>

<div class="container page-container archive-page">
    <?php if ($tax) :
        $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false]);
        if (!is_wp_error($terms) && $terms) : ?>
            <aside class="archive-sidebar">
                <h3 class="sidebar-title">分类导航</h3>
                <ul class="category-list">
                    <li class="<?php echo is_post_type_archive($post_type) ? 'active' : ''; ?>">
                        <a href="<?php echo esc_url(get_post_type_archive_link($post_type)); ?>">全部</a>
                    </li>
                    <?php foreach ($terms as $term) : ?>
                        <li class="<?php echo (is_tax($tax, $term->slug)) ? 'active' : ''; ?>">
                            <a href="<?php echo esc_url(get_term_link($term)); ?>">
                                <?php echo esc_html($term->name); ?>
                                <span class="count">(<?php echo intval($term->count); ?>)</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </aside>
    <?php endif; endif; ?>

    <div class="archive-main">
        <?php if (have_posts()) : ?>
            <div class="card-grid card-grid-<?php echo esc_attr($post_type); ?>">
                <?php while (have_posts()) : the_post(); ?>
                    <a href="<?php the_permalink(); ?>" class="grid-card">
                        <div class="grid-card-thumb">
                            <?php if (has_post_thumbnail()) : ?>
                                <?php the_post_thumbnail('whbkzf-card'); ?>
                            <?php else : ?>
                                <div class="thumb-placeholder">暂无图片</div>
                            <?php endif; ?>
                        </div>
                        <div class="grid-card-info">
                            <h3 class="grid-card-title"><?php the_title(); ?></h3>
                            <?php if ($post_type === 'post') : ?>
                                <span class="grid-card-date"><?php echo get_the_date('Y-m-d'); ?></span>
                                <p class="grid-card-excerpt"><?php echo wp_trim_words(get_the_excerpt(), 30, '...'); ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>

            <div class="pagination">
                <?php
                the_posts_pagination([
                    'prev_text' => '‹ 上一页',
                    'next_text' => '下一页 ›',
                ]);
                ?>
            </div>
        <?php else : ?>
            <p class="no-content">暂无内容，待阶段 4 导入</p>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>

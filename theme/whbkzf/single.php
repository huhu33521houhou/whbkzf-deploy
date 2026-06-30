<?php
/**
 * 文章/案例/解决方案/荣誉详情页 - 统一模板
 *
 * 对应内容类型：post（新闻）、solution、case、honor、history
 * 通过 get_post_type() 自适应展示风格
 */
if (!defined('ABSPATH')) exit;
get_header();

$post_type = get_post_type();
$type_label = [
    'post'     => '新闻动态',
    'solution' => '解决方案',
    'case'     => '业绩案例',
    'honor'    => '荣誉资质',
    'history'  => '发展历程',
][$post_type] ?? '文章';

// 对于新闻文章，取第一个分类作为"返回列表"的目标链接
if ($post_type === 'post') {
    $categories = get_the_category();
    if (!empty($categories)) {
        $primary_cat  = $categories[0];
        $archive_link = get_category_link($primary_cat);
        $archive_name = $primary_cat->name;
    } else {
        $archive_link = home_url('/news/');
        $archive_name = '新闻动态';
    }
} else {
    $archive_link = get_post_type_archive_link($post_type);
    $archive_name = $type_label;
}
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title"><?php the_title(); ?></h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <a href="<?php echo esc_url($archive_link); ?>"><?php echo esc_html($archive_name); ?></a>
            <span class="sep">›</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>
    </div>
</div>

<div class="container page-container">
    <article class="single-detail single-<?php echo esc_attr($post_type); ?>">
        <?php while (have_posts()) : the_post(); ?>

            <header class="detail-header">
                <h1 class="detail-title"><?php the_title(); ?></h1>
                <div class="detail-meta">
                    <span class="meta-date">发布时间：<?php echo get_the_date('Y-m-d'); ?></span>
                    <?php if ($post_type === 'post') : ?>
                        <span class="meta-author">作者：<?php the_author(); ?></span>
                    <?php endif; ?>
                </div>
            </header>

            <?php if (in_array($post_type, ['case', 'honor']) && has_post_thumbnail()) : ?>
                <div class="detail-featured-image">
                    <?php the_post_thumbnail('whbkzf-large'); ?>
                </div>
            <?php endif; ?>

            <div class="entry-content">
                <?php the_content(); ?>
            </div>

            <?php
            // 上一篇/下一篇导航
            $prev_post = get_previous_post();
            $next_post = get_next_post();
            if ($prev_post || $next_post) :
            ?>
                <nav class="post-navigation">
                    <?php if ($prev_post) : ?>
                        <a href="<?php echo esc_url(get_permalink($prev_post)); ?>" class="nav-prev">
                            <span class="nav-label">上一篇</span>
                            <span class="nav-title"><?php echo esc_html(get_the_title($prev_post)); ?></span>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url($archive_link); ?>" class="nav-back">返回「<?php echo esc_html($archive_name); ?>」列表</a>
                    <?php if ($next_post) : ?>
                        <a href="<?php echo esc_url(get_permalink($next_post)); ?>" class="nav-next">
                            <span class="nav-label">下一篇</span>
                            <span class="nav-title"><?php echo esc_html(get_the_title($next_post)); ?></span>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

        <?php endwhile; ?>
    </article>
</div>

<?php get_footer(); ?>

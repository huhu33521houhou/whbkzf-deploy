<?php
/**
 * 解决方案列表页 - 专用模板
 *
 * 排版参考原站 http://www.whbkzf.cn/news/10/：
 *   - 第 1 条：左大图 + 右文字（金色标记线 + 标题 + 简介 + 查看详情按钮）
 *   - 第 2 条起：3 列网格，每张卡片为图 + 藏蓝标题条 + 简介
 *
 * WordPress 模板层级会自动用此文件覆盖通用 archive.php 处理 solution 归档。
 */
if (!defined('ABSPATH')) exit;
get_header();

// 取所有解决方案（按 menu_order 升序，与后台拖拽排序一致；同序时按标题）
$solutions = new WP_Query([
    'post_type'      => 'solution',
    'posts_per_page' => -1,
    'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
]);
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">解决方案</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <span class="current">解决方案</span>
        </nav>
    </div>
</div>

<section class="solution-archive">
    <div class="container">

        <?php if ($solutions->have_posts()) :
            $index = 0;
            $featured_post = null;
            $other_posts   = [];
            while ($solutions->have_posts()) :
                $solutions->the_post();
                if ($index === 0) {
                    $featured_post = get_post();
                } else {
                    $other_posts[] = get_post();
                }
                $index++;
            endwhile;
            wp_reset_postdata();
        ?>

        <?php if ($featured_post) :
            setup_postdata($GLOBALS['post'] =& $featured_post);
        ?>
            <!-- 第 1 条：左图右文，大图横向布局 -->
            <a href="<?php echo esc_url(get_permalink($featured_post)); ?>" class="solution-featured">
                <div class="solution-featured-thumb">
                    <?php if (has_post_thumbnail($featured_post)) : ?>
                        <?php echo get_the_post_thumbnail($featured_post, 'whbkzf-large'); ?>
                    <?php else : ?>
                        <div class="thumb-placeholder">暂无图片</div>
                    <?php endif; ?>
                </div>
                <div class="solution-featured-info">
                    <h2 class="solution-featured-title"><span class="solution-featured-mark"></span><?php echo esc_html(get_the_title($featured_post)); ?></h2>
                    <p class="solution-featured-desc">
                        <?php
                        $excerpt = get_the_excerpt($featured_post);
                        if (!$excerpt) $excerpt = wp_trim_words(wp_strip_all_tags($featured_post->post_content), 60, '…');
                        echo esc_html($excerpt);
                        ?>
                    </p>
                    <span class="solution-featured-btn">查看详情 <i aria-hidden="true">→</i></span>
                </div>
            </a>
        <?php
            wp_reset_postdata();
        endif; ?>

        <?php if ($other_posts) : ?>
            <!-- 第 2 条起：3 列网格 -->
            <div class="solution-grid">
                <?php foreach ($other_posts as $post) : setup_postdata($GLOBALS['post'] =& $post); ?>
                    <a href="<?php echo esc_url(get_permalink($post)); ?>" class="solution-card">
                        <div class="solution-card-thumb">
                            <?php if (has_post_thumbnail($post)) : ?>
                                <?php echo get_the_post_thumbnail($post, 'whbkzf-card'); ?>
                            <?php else : ?>
                                <div class="thumb-placeholder">暂无图片</div>
                            <?php endif; ?>
                        </div>
                        <div class="solution-card-info">
                            <h3 class="solution-card-title"><?php echo esc_html(get_the_title($post)); ?></h3>
                            <p class="solution-card-desc">
                                <?php
                                $excerpt = get_the_excerpt($post);
                                if (!$excerpt) $excerpt = wp_trim_words(wp_strip_all_tags($post->post_content), 30, '…');
                                echo esc_html($excerpt);
                                ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach;
                wp_reset_postdata(); ?>
            </div>
        <?php endif; ?>

        <?php else : ?>
            <p class="no-content">暂无解决方案内容</p>
        <?php endif; ?>

    </div>
</section>

<?php get_footer(); ?>

<?php
/**
 * 新闻聚合页模板 - 所有新闻按时间倒序展示
 *
 * Layout: 左图（可选） + 中标题+简介 + 右侧日期（日 + 年/月）
 *
 * Usage: 后台新建页面，slug=news，模板选此文件
 */
if (!defined('ABSPATH')) exit;
get_header();

$all_posts = new WP_Query([
    'post_type'      => 'post',
    'posts_per_page' => -1,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);
?>

<div class="page-banner has-bg-image" style="background-image:url(<?php echo esc_url(get_theme_mod('whbkzf_inner_banner_default')); ?>);">
    <div class="container">
        <h1 class="page-banner-title">新闻动态</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <span class="current">新闻动态</span>
        </nav>
    </div>
</div>

<section class="news-archive">
    <div class="container">

        <?php if ($all_posts->have_posts()) : ?>
            <div class="news-list">
                <?php while ($all_posts->have_posts()) : $all_posts->the_post();
                    $day   = get_the_date('d');
                    $ym    = get_the_date('Y/m');
                    $cats  = get_the_category();
                    $cat   = $cats ? $cats[0]->name : '新闻';
                    $cat_class = $cats ? 'cat-' . $cats[0]->slug : 'cat-default';
                ?>
                    <a href="<?php the_permalink(); ?>" class="news-item <?php echo esc_attr($cat_class); ?>">
                        <?php if (has_post_thumbnail()) : ?>
                            <div class="news-item-thumb">
                                <?php the_post_thumbnail('medium'); ?>
                            </div>
                        <?php else : ?>
                            <div class="news-item-thumb"></div>
                        <?php endif; ?>

                        <div class="news-item-content">
                            <h3 class="news-item-title"><?php the_title(); ?></h3>
                            <p class="news-item-excerpt">
                                <?php
                                $excerpt = get_the_excerpt();
                                if (!$excerpt) $excerpt = wp_trim_words(get_the_content(), 50, '...');
                                echo esc_html($excerpt);
                                ?>
                            </p>
                        </div>

                        <div class="news-item-date">
                            <span class="news-day"><?php echo esc_html($day); ?></span>
                            <span class="news-ym"><?php echo esc_html($ym); ?></span>
                        </div>
                    </a>
                <?php endwhile;
                wp_reset_postdata(); ?>
            </div>
        <?php else : ?>
            <p class="no-content">暂无新闻内容</p>
        <?php endif; ?>

    </div>
</section>

<?php get_footer(); ?>

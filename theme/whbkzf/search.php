<?php
/**
 * 搜索结果页模板
 *
 * 显示搜索关键词 + 按内容类型分组的结果
 */
if (!defined('ABSPATH')) exit;
get_header();

$query = trim(get_search_query());
$total = $wp_query->found_posts;
$has_results = have_posts();

// 内容类型中文标签
$type_labels = [
    'post'     => '新闻动态',
    'page'     => '页面',
    'solution' => '解决方案',
    'case'     => '业绩案例',
    'honor'    => '荣誉资质',
    'history'  => '发展历程',
];
$type_urls = [
    'post'     => home_url('/?post_type=post'),
    'solution' => get_post_type_archive_link('solution'),
    'case'     => get_post_type_archive_link('case'),
    'honor'    => get_post_type_archive_link('honor'),
    'history'  => get_post_type_archive_link('history'),
];
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">搜索结果</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <span class="current">
                关键词「<?php echo esc_html($query); ?>」<?php echo $total > 0 ? '共 ' . intval($total) . ' 条结果' : ''; ?>
            </span>
        </nav>
    </div>
</div>

<div class="container page-container<?php echo $has_results ? '' : ' search-empty-page-container'; ?>">
    <div class="search-results-area">

        <?php if ($has_results) : ?>
            <!-- 顶部再放一个搜索框，方便重新搜索 -->
            <form role="search" method="get" class="search-page-form" action="<?php echo esc_url(home_url('/')); ?>">
                <input type="search" name="s" class="search-page-input"
                       placeholder="请输入关键词重新搜索"
                       value="<?php echo esc_attr($query); ?>"
                       required>
                <button type="submit" class="search-page-submit">搜索</button>
            </form>

            <p class="search-summary">为您找到 <strong><?php echo intval($total); ?></strong> 条与「<?php echo esc_html($query); ?>」相关的内容</p>

            <div class="search-results-list">
                <?php while (have_posts()) : the_post();
                    $pt = get_post_type();
                    $label = $type_labels[$pt] ?? $pt;
                ?>
                    <article class="search-result-item">
                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="search-result-thumb">
                                <?php the_post_thumbnail('whbkzf-card'); ?>
                            </a>
                        <?php endif; ?>
                        <div class="search-result-info">
                            <span class="search-result-type"><?php echo esc_html($label); ?></span>
                            <h2 class="search-result-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h2>
                            <?php if ($pt === 'post' || $pt === 'history') : ?>
                                <span class="search-result-date"><?php echo get_the_date('Y-m-d'); ?></span>
                            <?php endif; ?>
                            <p class="search-result-excerpt">
                                <?php
                                $excerpt = get_the_excerpt();
                                if (!$excerpt) $excerpt = wp_trim_words(wp_strip_all_tags(get_the_content()), 50, '...');
                                // 高亮关键词
                                if ($query) {
                                    $excerpt = preg_replace(
                                        '/(' . preg_quote($query, '/') . ')/iu',
                                        '<mark>$1</mark>',
                                        esc_html($excerpt)
                                    );
                                    echo $excerpt;
                                } else {
                                    echo esc_html($excerpt);
                                }
                                ?>
                            </p>
                        </div>
                    </article>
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
            <div class="search-empty-message">
                <h2>没有找到与「<?php echo esc_html($query); ?>」相关的内容</h2>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>

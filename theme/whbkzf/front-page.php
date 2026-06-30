<?php
/**
 * 首页模板 - 公司官网门面
 *
 * 板块顺序：
 *   1. 顶部轮播图（5 张幻灯片）
 *   2. 公司简介摘要 + 4 个业务入口图标
 *   3. 解决方案展示（最新 6 条）
 *   4. 业绩案例（最新 8 条横向排列）
 *   5. 公司新闻（最新 3 条 + 行业咨询 3 条）
 */
if (!defined('ABSPATH')) exit;

get_header();
?>

<!-- =============== 1. 首页轮播图 =============== -->
<section class="home-slider">
    <div class="slider-container">
        <?php
        $has_slide = false;
        for ($i = 1; $i <= 5; $i++) :
            $img      = get_theme_mod("whbkzf_slide_{$i}_image");
            $title    = get_theme_mod("whbkzf_slide_{$i}_title");
            $subtitle = get_theme_mod("whbkzf_slide_{$i}_subtitle");
            $link     = get_theme_mod("whbkzf_slide_{$i}_link");
            if (!$img) continue;
            $has_slide = true;
        ?>
            <div class="slide" style="background-image: url('<?php echo esc_url($img); ?>');">
                <div class="slide-overlay"></div>
                <div class="slide-content container">
                    <?php if ($title) : ?><h2 class="slide-title"><?php echo esc_html($title); ?></h2><?php endif; ?>
                    <?php if ($subtitle) : ?><p class="slide-subtitle"><?php echo esc_html($subtitle); ?></p><?php endif; ?>
                    <?php if ($link) : ?>
                        <a href="<?php echo esc_url($link); ?>" class="slide-btn">了解更多 →</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endfor; ?>

        <?php if (!$has_slide) : ?>
            <!-- 未配置时的占位 -->
            <div class="slide slide-placeholder">
                <div class="slide-content container">
                    <h2 class="slide-title">武汉博科智丰建设工程有限公司</h2>
                    <p class="slide-subtitle">专业的音视频系统工程、建筑声学设计服务商</p>
                    <p style="margin-top:1em;font-size:14px;opacity:.8">请在「外观 → 自定义 → 首页轮播图」中设置幻灯片</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- 导航按钮 -->
        <button class="slider-prev" aria-label="上一张">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <button class="slider-next" aria-label="下一张">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
        <div class="slider-dots"></div>
    </div>
</section>

<!-- =============== 2. （原站首页无"关于博科智丰"区块，已按需移除） =============== -->

<!-- =============== 3. 解决方案（Coverflow 轮播：中间高亮 + 两侧虚化 + 下方描述） =============== -->
<section class="home-solutions">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">解决方案</h2>
            <p class="section-subtitle">具有较大影响工程的声光电系统设计与施工，均获得了良好的赞誉，并积累了丰富的经验。</p>
        </div>
    </div>

    <?php
    $solutions = new WP_Query([
        'post_type'      => 'solution',
        'posts_per_page' => 20,
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
    ]);
    if ($solutions->have_posts()) :
    ?>
        <!-- swiper 容器放在 container 外，使用全屏宽度 -->
        <div class="swiper solution-swiper">
            <div class="swiper-wrapper">
                <?php while ($solutions->have_posts()) : $solutions->the_post(); ?>
                    <div class="swiper-slide solution-slide">
                        <a href="<?php the_permalink(); ?>" class="solution-slide-link">
                            <div class="solution-slide-image">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('whbkzf-large'); ?>
                                <?php else : ?>
                                    <div class="thumb-placeholder">暂无图片</div>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="solution-slide-info">
                            <h3 class="solution-slide-title"><?php the_title(); ?></h3>
                            <div class="solution-slide-divider"></div>
                            <p class="solution-slide-desc">
                                <?php
                                $excerpt = get_the_excerpt();
                                if (!$excerpt) $excerpt = wp_trim_words(wp_strip_all_tags(get_the_content()), 60, '...');
                                echo esc_html($excerpt);
                                ?>
                            </p>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <!-- 圆点导航 -->
            <div class="swiper-pagination solution-swiper-pagination"></div>
            <!-- 左右按钮 -->
            <button class="swiper-button-prev solution-swiper-prev" aria-label="上一张"></button>
            <button class="swiper-button-next solution-swiper-next" aria-label="下一张"></button>
        </div>
    <?php
        wp_reset_postdata();
    else :
        echo '<div class="container"><p class="no-content">暂无解决方案内容</p></div>';
    endif;
    ?>
</section>

<!-- =============== 4. 业绩案例（顶部分类 Tab + 下方网格） =============== -->
<section class="home-cases">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">业绩案例</h2>
        </div>

        <?php
        // 取所有案例分类，按业绩案例 8 个二级栏目顺序排
        $case_cat_order = ['acoustic-design', 'acoustic-test', 'theater-art', 'multi-hall', 'hotel', 'stadium', 'command-center', 'cinema'];
        $case_terms = [];
        foreach ($case_cat_order as $slug) {
            $t = get_term_by('slug', $slug, 'case_category');
            if ($t && $t->count > 0) $case_terms[] = $t;
        }
        ?>

        <?php if (!empty($case_terms)) : ?>
            <!-- 顶部分类 Tab 按钮 -->
            <div class="case-tabs" role="tablist">
                <?php foreach ($case_terms as $i => $term) : ?>
                    <button type="button"
                            class="case-tab <?php echo $i === 0 ? 'is-active' : ''; ?>"
                            role="tab"
                            aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"
                            data-cat="<?php echo esc_attr($term->slug); ?>">
                        <?php echo esc_html($term->name); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- 各分类的案例面板 -->
            <div class="case-panels">
                <?php foreach ($case_terms as $i => $term) :
                    $cases = new WP_Query([
                        'post_type'      => 'case',
                        'posts_per_page' => 8,
                        'tax_query'      => [[
                            'taxonomy' => 'case_category',
                            'field'    => 'slug',
                            'terms'    => $term->slug,
                        ]],
                    ]);
                ?>
                    <div class="case-panel <?php echo $i === 0 ? 'is-active' : ''; ?>"
                         role="tabpanel"
                         data-cat="<?php echo esc_attr($term->slug); ?>">
                        <?php if ($cases->have_posts()) : ?>
                            <div class="case-grid">
                                <?php while ($cases->have_posts()) : $cases->the_post(); ?>
                                    <a href="<?php the_permalink(); ?>" class="case-card">
                                        <div class="case-thumb">
                                            <?php if (has_post_thumbnail()) : ?>
                                                <?php the_post_thumbnail('whbkzf-card'); ?>
                                            <?php else : ?>
                                                <div class="thumb-placeholder">暂无图片</div>
                                            <?php endif; ?>
                                            <div class="case-overlay">
                                                <span class="case-view">查看详情 →</span>
                                            </div>
                                        </div>
                                        <h3 class="case-title"><?php the_title(); ?></h3>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                            <div class="case-panel-more">
                                <a href="<?php echo esc_url(get_term_link($term)); ?>" class="btn-outline">查看更多「<?php echo esc_html($term->name); ?>」案例 →</a>
                            </div>
                        <?php else : ?>
                            <p class="no-content">该分类下暂无案例</p>
                        <?php endif;
                        wp_reset_postdata(); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p class="no-content">暂无案例内容</p>
        <?php endif; ?>
    </div>
</section>

<!-- =============== 5. 新闻资讯（顶部精选 + 下方横向轮播） =============== -->
<section class="home-news">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">新闻资讯</h2>
        </div>

        <?php
        // 顶部：取最新一条新闻作为精选
        $featured_query = new WP_Query([
            'post_type'      => 'post',
            'posts_per_page' => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);
        if ($featured_query->have_posts()) :
            $featured_query->the_post();
            $featured_id = get_the_ID();
        ?>
            <a href="<?php the_permalink(); ?>" class="news-featured">
                <div class="news-featured-thumb">
                    <?php if (has_post_thumbnail()) : ?>
                        <?php the_post_thumbnail('whbkzf-large'); ?>
                    <?php else : ?>
                        <div class="thumb-placeholder">暂无图片</div>
                    <?php endif; ?>
                </div>
                <div class="news-featured-info">
                    <h3 class="news-featured-title"><?php the_title(); ?></h3>
                    <span class="news-featured-date">发布时间：<?php echo get_the_date('Y-m-d'); ?></span>
                    <p class="news-featured-excerpt">
                        <?php echo wp_trim_words(wp_strip_all_tags(get_the_content()), 120, '...'); ?>
                    </p>
                    <span class="news-featured-more">查看详情 →</span>
                </div>
            </a>
        <?php
            wp_reset_postdata();
        endif;

        // 下方：所有新闻横向轮播（排除已置顶的那一条，但如果新闻少就不排除）
        $news = new WP_Query([
            'post_type'      => 'post',
            'posts_per_page' => 12,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);
        if ($news->have_posts() && $news->found_posts > 1) :
        ?>
            <div class="swiper news-swiper">
                <div class="swiper-wrapper">
                    <?php while ($news->have_posts()) : $news->the_post(); ?>
                        <a href="<?php the_permalink(); ?>" class="swiper-slide news-card">
                            <div class="news-card-thumb">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('whbkzf-card'); ?>
                                <?php else : ?>
                                    <div class="thumb-placeholder">暂无图片</div>
                                <?php endif; ?>
                            </div>
                            <div class="news-card-info">
                                <h3 class="news-card-title"><?php the_title(); ?></h3>
                                <span class="news-card-date"><?php echo get_the_date('Y-m-d'); ?></span>
                                <p class="news-card-excerpt">
                                    <?php echo wp_trim_words(wp_strip_all_tags(get_the_content()), 40, '...'); ?>
                                </p>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
                <!-- 左右切换箭头 -->
                <button class="news-swiper-prev" aria-label="上一组">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button class="news-swiper-next" aria-label="下一组">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        <?php
            wp_reset_postdata();
        endif;
        ?>

        <div class="section-more">
            <a href="<?php echo esc_url(get_category_link(get_term_by('slug', 'company-news', 'category')->term_id ?? 0)); ?>" class="btn-outline">查看全部新闻 →</a>
        </div>
    </div>
</section>

<?php get_footer(); ?>

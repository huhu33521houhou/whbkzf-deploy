<?php
/**
 * 发展历程归档页 - 垂直时间轴版式
 *
 * Layout: 居中一条灰色竖线，左侧年份标签 + 右侧内容，逐行往下
 *   - 最上面：标题 "发展历程" + 蓝色小横线
 *   - 每一行：左年份标签（最近一年深蓝色 / 其他米白） + 中间红色圆点 + 右内容
 */
if (!defined('ABSPATH')) exit;
get_header();

// 取所有发展历程，按年份倒序（最新在上）
$history_query = new WP_Query([
    'post_type'      => 'history',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'DESC',
]);
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">发展历程</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <a href="#">走进博科</a>
            <span class="sep">›</span>
            <span class="current">发展历程</span>
        </nav>
    </div>
</div>

<section class="history-vertical-section">
    <div class="container">

        <div class="history-header">
            <h2 class="history-title">发展历程</h2>
            <div class="history-title-line"></div>
        </div>

        <?php if ($history_query->have_posts()) : ?>
            <div class="history-vertical-timeline">
                <?php $i = 0; while ($history_query->have_posts()) : $history_query->the_post(); ?>
                    <div class="history-vertical-item <?php echo $i === 0 ? 'is-latest' : ''; ?>">
                        <!-- 左侧：年份标签 -->
                        <div class="history-year-badge">
                            <?php the_title(); ?>
                        </div>

                        <!-- 中间：竖线 + 圆点 -->
                        <div class="history-vertical-line">
                            <span class="history-dot"></span>
                        </div>

                        <!-- 右侧：内容 -->
                        <div class="history-content">
                            <div class="history-content-text">
                                <?php the_content(); ?>
                            </div>
                        </div>
                    </div>
                <?php $i++; endwhile;
                wp_reset_postdata(); ?>
            </div>
        <?php else : ?>
            <p class="no-content">暂无发展历程内容</p>
        <?php endif; ?>

    </div>
</section>

<style>
.history-vertical-section {
    padding: 70px 0 100px;
    background: #f4f4f4;
}
.history-header {
    text-align: center;
    margin-bottom: 60px;
}
.history-title {
    font-size: 36px; color: #222; font-weight: 700;
    margin: 0 0 16px;
}
.history-title-line {
    width: 50px; height: 3px;
    background: #1a3a6e;
    margin: 0 auto;
}

/* 垂直时间轴容器 */
.history-vertical-timeline {
    max-width: 900px; margin: 0 auto;
    position: relative;
}
/* 竖线：在年份标签和内容区之间，贯穿所有红点 */
.history-vertical-timeline::before {
    content: "";
    position: absolute; top: 0; bottom: 0; left: 284px; /* 竖线往左移，不与箭头重合 */
    width: 2px; background: #ccc;
}

/* 每一行：flex 三栏布局 */
.history-vertical-item {
    display: flex; align-items: flex-start;
    position: relative;
    margin-bottom: 50px;
}
.history-vertical-item:last-child {
    margin-bottom: 0;
}

/* 左侧年份标签 */
.history-year-badge {
    flex: 0 0 250px;
    display: inline-block;
    padding: 10px 30px;
    border-radius: 30px;
    background: #fff;
    color: #333;
    font-size: 18px; font-weight: 600;
    border: 1px solid #ddd;
    position: relative;
    text-align: center;
    margin-right: 30px;
    transition: all .3s ease; /* 平滑过渡 */
}
/* 高亮年份：深蓝色背景 + 放大 */
.history-vertical-item.is-latest .history-year-badge {
    background: #1a3a6e;
    color: #fff;
    border-color: #1a3a6e;
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(26,58,110,.3);
}
/* 年份标签右边的小箭头（指向圆点） */
.history-year-badge::after {
    content: "";
    position: absolute; right: -6px; top: 50%; transform: translateY(-50%);
    width: 0; height: 0;
    border-top: 6px solid transparent;
    border-bottom: 6px solid transparent;
    border-left: 6px solid #ddd;
}
.history-vertical-item.is-latest .history-year-badge::after {
    border-left-color: #1a3a6e;
}

/* 金色圆点：在箭头尖上，正好在竖线上 */
.history-dot {
    display: block;
    width: 12px; height: 12px;
    background: #c9a44d;
    border-radius: 50%;
    position: absolute; left: 278px; top: 14px; /* 正好在竖线上，不与箭头重合 */
    z-index: 2;
    box-shadow: 0 0 0 4px #f4f4f4;
}

/* 右侧内容区 */
.history-content {
    flex: 1;
    padding-top: 8px;
    padding-left: 40px; /* 文字往右挪 */
}
.history-content-text {
    font-size: 16px; color: #444; line-height: 1.9;
}
.history-content-text p { margin: 0; }

/* 响应式 */
@media (max-width: 900px) {
    .history-vertical-timeline::before { left: 60px; }
    .history-vertical-item { display: block; }
    .history-year-badge {
        width: auto; display: inline-block;
        margin-left: 80px; padding-right: 0; padding: 8px 20px;
        text-align: left; margin-bottom: 12px;
    }
    .history-year-badge::after { display: none; }
    .history-vertical-line {
        position: absolute; left: 50px; top: 0; bottom: 0; width: 2px;
    }
    .history-dot { left: -5px; }
    .history-content { padding-left: 80px; }
}
</style>

<script>
// 年份自动循环高亮
(function(){
    var $items = document.querySelectorAll('.history-vertical-item');
    if (!$items.length) return;

    var currentIdx = 0;
    var interval = 3000; // 3秒切换一次

    function highlightNext() {
        // 清除所有高亮
        $items.forEach(function(el){
            el.classList.remove('is-latest');
        });
        // 高亮当前
        $items[currentIdx].classList.add('is-latest');
        // 下一个，循环
        currentIdx = (currentIdx + 1) % $items.length;
    }

    // 启动
    setInterval(highlightNext, interval);

    // 鼠标悬停暂停，离开继续
    var $timeline = document.querySelector('.history-vertical-timeline');
    var timer;
    if ($timeline) {
        $timeline.addEventListener('mouseenter', function(){
            clearInterval(timer);
        });
        $timeline.addEventListener('mouseleave', function(){
            timer = setInterval(highlightNext, interval);
        });
    }
})();
</script>

<?php get_footer(); ?>

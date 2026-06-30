<?php
/**
 * 人才招聘页面模板（slug = hr 自动应用）
 *
 * 布局参考原站 hr.html：
 *   1. Banner + 面包屑导航
 *   2. 左插图 + 右公司介绍/福利待遇
 *   3. 招聘职位列表（可展开折叠）
 */
if (!defined('ABSPATH')) exit;
get_header();
?>

<style>
/* ===== 人才招聘页面专属样式 ===== */
.hr-banner { background: linear-gradient(135deg, #1a3a6e 0%, #2a4a85 100%); position: relative; overflow: hidden; }
.hr-banner::before { content: ''; position: absolute; inset: 0; background-image: radial-gradient(circle at 80% 50%, rgba(201,164,77,.1), transparent 60%); pointer-events: none; }

/* 上半部分：左插图 + 右文字 */
.hr-intro-section { padding: 64px 0 46px; background: #fff; }
.hr-intro-grid { display: grid; grid-template-columns: minmax(360px, 520px) minmax(420px, 1fr); gap: 46px; align-items: stretch; max-width: 1180px; margin: 0 auto; padding: 0 20px; }
.hr-intro-img { border-radius: 10px; overflow: hidden; box-shadow: 0 14px 36px rgba(26,58,110,.12); background: #f4f6f8; min-height: 360px; }
.hr-intro-img img { width: 100%; height: 100%; min-height: 360px; object-fit: cover; display: block; }
.hr-intro-text { display: flex; flex-direction: column; justify-content: center; padding: 34px 38px; border: 1px solid #e7edf5; border-radius: 10px; background: linear-gradient(180deg, #fff 0%, #f8fafc 100%); box-shadow: 0 12px 30px rgba(26,58,110,.06); }
.hr-intro-title { font-size: 26px; color: #1a3a6e; font-weight: 700; margin-bottom: 8px; }
.hr-intro-subtitle { font-size: 18px; color: #1a3a6e; font-weight: 600; margin-bottom: 20px; }
.hr-intro-desc { font-size: 15px; color: #696969; line-height: 2; margin-bottom: 16px; }
.hr-intro-welfare, .hr-intro-address, .hr-intro-phone { font-size: 15px; color: #696969; line-height: 2; margin-bottom: 6px; }
.hr-intro-welfare strong, .hr-intro-address strong, .hr-intro-phone strong { color: #1a3a6e; font-weight: 700; }
.hr-intro-phone a { color: #696969; }
.hr-intro-phone a:hover { color: #c9a44d; }

/* 招聘列表区域 */
.hr-jobs-section { padding: 30px 0 90px; background: #fff; }
.hr-jobs-container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

/* 表头 */
.hr-jobs-header { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 50px; gap: 0; background: #1a3a6e; color: #fff; border-radius: 4px 4px 0 0; padding: 14px 20px; font-size: 15px; font-weight: 600; align-items: center; }
.hr-jobs-header span { text-align: center; }
.hr-jobs-header .hjh-name { text-align: left; padding-left: 10px; }

/* 单个职位条目 */
.hr-job-item { border: 1px solid #e8e8e8; border-top: none; transition: all .2s; }
.hr-job-item:first-of-type { border-top: 1px solid #e8e8e8; }
.hr-job-item:last-of-type { border-radius: 0 0 4px 4px; overflow: hidden; }
.hr-job-item:hover { border-color: #c9a44d; }

.hr-job-top { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 50px; gap: 0; padding: 14px 20px; cursor: pointer; align-items: center; transition: background .15s; }
.hr-job-top:hover { background: #fafbfc; }
.hr-job-top .hjt-name { font-size: 15px; color: #1a3a6e; font-weight: 500; text-align: left; padding-left: 10px; }
.hr-job-top .hjt-edu,
.hr-job-top .hjt-count,
.hr-job-top .hjt-time { font-size: 14px; color: #666; text-align: center; }
.hr-job-top .hjt-btn {
    text-align: center;
    width: 32px; height: 32px; margin: 0 auto;
    border: 1px solid #ccc; border-radius: 50%;
    background: #fff; color: #999;
    font-size: 18px; line-height: 30px;
    cursor: pointer; transition: all .25s;
    display: inline-flex; align-items: center; justify-content: center;
    position: relative;
}
.hr-job-top .hjt-btn:hover { border-color: #1a3a6e; color: #1a3a6e; }
.hr-job-item.is-open .hr-job-top .hjt-btn { border-color: #1a3a6e; background: #1a3a6e; color: #fff; }
.hr-job-top .hjt-btn .icon-plus { display: inline; }
.hr-job-top .hjt-btn .icon-minus { display: none; }
.hr-job-item.is-open .hr-job-top .hjt-btn .icon-plus { display: none; }
.hr-job-item.is-open .hr-job-top .hjt-btn .icon-minus { display: inline; }
.hr-job-item.is-open .hr-job-top { background: #f4f6f8; }

/* 展开详情 */
.hr-job-detail { display: none; padding: 10px 30px 30px; background: #fafbfc; border-top: 1px solid #eee; }
.hr-job-item.is-open .hr-job-detail { display: block; }

.hr-job-meta { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; padding: 16px 0; border-bottom: 1px dashed #e0e0e0; font-size: 13px; color: #888; }
.hr-job-meta span { display: inline-flex; align-items: center; gap: 6px; }
.hr-job-meta .meta-label { color: #1a3a6e; font-weight: 500; }
.hr-job-summry { font-size: 14px; color: #555; line-height: 2; }
.hr-job-summry strong { color: #1a3a6e; }

/* 响应式 */
@media (max-width: 1024px) {
    .hr-intro-grid { grid-template-columns: 1fr; gap: 30px; }
    .hr-intro-img { max-width: 560px; width: 100%; margin: 0 auto; min-height: 300px; }
    .hr-intro-img img { min-height: 300px; }
    .hr-intro-text { max-width: 760px; margin: 0 auto; }
    .hr-jobs-header { grid-template-columns: 1fr 80px 70px 90px 40px; font-size: 13px; padding: 12px 10px; }
    .hr-job-top { grid-template-columns: 1fr 80px 70px 90px 40px; padding: 12px 10px; }
    .hr-job-top .hjt-name { font-size: 14px; }
    .hr-job-top .hjt-edu,
    .hr-job-top .hjt-count,
    .hr-job-top .hjt-time { font-size: 12px; }
}
@media (max-width: 768px) {
    .hr-intro-section { padding: 40px 0 20px; }
    .hr-intro-text { padding: 26px 22px; }
    .hr-jobs-section { padding: 20px 0 60px; }
    .hr-intro-title { font-size: 20px; }
    .hr-intro-subtitle { font-size: 15px; }
    /* 移动端简化表头，隐藏学历/发布时间列 */
    .hr-jobs-header { grid-template-columns: 1fr 50px 50px; font-size: 13px; }
    .hr-jobs-header .hjh-edu,
    .hr-jobs-header .hjh-time { display: none; }
    .hr-job-top { grid-template-columns: 1fr 50px 50px; font-size: 13px; }
    .hr-job-top .hjt-edu,
    .hr-job-top .hjt-time { display: none; }
    .hr-job-detail { padding: 10px 16px 20px; }
    .hr-job-meta { flex-direction: column; gap: 8px; }
}
</style>

<!-- ===== Banner + 面包屑 ===== -->
<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner hr-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">人才招聘</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <a href="#">联系我们</a>
            <span class="sep">›</span>
            <span class="current">人才招聘</span>
        </nav>
    </div>
</div>

<!-- ===== 上半部分：左插图 + 右公司介绍 ===== -->
<section class="hr-intro-section">
    <div class="hr-intro-grid">
        <!-- 左：招聘插图 -->
        <div class="hr-intro-img">
            <img src="//img202.yun300.cn/img/zp.jpg?tenantId=228460&viewType=1&k=1721295694000"
                 alt="人才招聘" loading="lazy">
        </div>

        <!-- 右：文字内容 -->
        <div class="hr-intro-text">
            <h2 class="hr-intro-title">欢迎与我们一起创造未来</h2>
            <p class="hr-intro-subtitle">我们将赋予您更具挑战性的工作</p>
            <p class="hr-intro-desc">武汉博科智丰建设工程有限公司专业从事音视频系统工程、电子与智能化工程、机电设备安装工程、钢结构工程、环保工程、建筑装饰装修工程的设计、施工；智能化系统设计；计算机系统集成；会议会展设计与施工的公司。</p>
            <p class="hr-intro-welfare">
                <strong>福利待遇：</strong>缴纳五险，提供餐补、生日慰问、重大节日福利物等
            </p>
            <p class="hr-intro-address">
                <strong>公司地址：</strong>武汉市洪山区书城路56号昊天大厦405
            </p>
            <p class="hr-intro-phone">
                <strong>联系电话：</strong><a href="tel:027-50167170">027-50167170</a>
            </p>
        </div>
    </div>
</section>

<!-- ===== 招聘职位列表 ===== -->
<section class="hr-jobs-section">
    <div class="hr-jobs-container">
        <!-- 表头 -->
        <div class="hr-jobs-header">
            <span class="hjh-name">职位名称</span>
            <span class="hjh-edu">学历</span>
            <span class="hjh-count">招聘人数</span>
            <span class="hjh-time">发布时间</span>
            <span><!-- 展开箭头 --></span>
        </div>

        <!-- 职位列表 -->
        <div class="hr-jobs-list">

            <?php
            $jobs = new WP_Query([
                'post_type'      => 'job',
                'posts_per_page' => 50,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ]);

            if ($jobs->have_posts()) :
                while ($jobs->have_posts()) : $jobs->the_post();
                    $education  = get_post_meta(get_the_ID(), 'job_education',  true) ?: '—';
                    $count      = get_post_meta(get_the_ID(), 'job_count',      true) ?: '—';
                    $location   = get_post_meta(get_the_ID(), 'job_location',   true) ?: '—';
                    $experience = get_post_meta(get_the_ID(), 'job_experience', true) ?: '—';
                    $salary     = get_post_meta(get_the_ID(), 'job_salary',     true) ?: '—';
                    $email      = get_post_meta(get_the_ID(), 'job_email',      true) ?: '';
            ?>
            <div class="hr-job-item">
                <div class="hr-job-top">
                    <span class="hjt-name"><?php the_title(); ?></span>
                    <span class="hjt-edu"><?php echo esc_html($education); ?></span>
                    <span class="hjt-count"><?php echo esc_html($count); ?>人</span>
                    <span class="hjt-time"><?php echo get_the_date('Y-m-d'); ?></span>
                    <span class="hjt-btn"><span class="icon-plus">+</span><span class="icon-minus">−</span></span>
                </div>
                <div class="hr-job-detail">
                    <div class="hr-job-meta">
                        <span><span class="meta-label">工作地点：</span><?php echo esc_html($location); ?></span>
                        <span><span class="meta-label">工作年限：</span><?php echo esc_html($experience); ?></span>
                        <span><span class="meta-label">学历：</span><?php echo esc_html($education); ?></span>
                        <span><span class="meta-label">招聘人数：</span><?php echo esc_html($count); ?>人</span>
                        <span><span class="meta-label">薪资：</span><?php echo esc_html($salary); ?></span>
                    </div>
                    <div class="hr-job-summry">
                        <?php the_content(); ?>
                        <?php if ($email) : ?>
                            <p style="margin-top:16px;"><strong>★ 简历发送至：<?php echo esc_html($email); ?></strong></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
                endwhile;
                wp_reset_postdata();
            else :
            ?>
                <div class="hr-job-item" style="padding:40px;text-align:center;color:#999;">
                    暂无招聘职位，敬请期待。
                </div>
            <?php endif; ?>

        </div><!-- /.hr-jobs-list -->
    </div>
</section>

<!-- 职位折叠交互增强：点击展开一个时，关闭其他 -->
<script>
(function() {
    var jobItems = document.querySelectorAll('.hr-job-item');
    jobItems.forEach(function(item) {
        item.querySelector('.hr-job-top').addEventListener('click', function() {
            var isOpen = item.classList.contains('is-open');
            // 关闭所有
            jobItems.forEach(function(j) { j.classList.remove('is-open'); });
            // 如果之前是关闭的，则打开当前
            if (!isOpen) {
                item.classList.add('is-open');
            }
        });
    });
})();
</script>

<?php get_footer(); ?>

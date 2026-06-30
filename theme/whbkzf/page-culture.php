<?php
/**
 * 企业文化页面模板 - 按原站截图排版
 */
if (!defined('ABSPATH')) exit;
get_header();
?>

<style>
.culture-page { background: #fff; padding-bottom: 100px; }

/* 顶部深蓝色大卡片 */
.culture-top-card {
    max-width: 1200px; margin: 60px auto 0;
    background: #1a237e; /* 深蓝 */
    border-radius: 30px;
    padding: 60px 40px 200px; /* 底部留空给5个卡片穿出来 */
    color: #fff;
    text-align: center;
    position: relative;
}
.culture-top-card h2 {
    font-size: 36px; font-weight: 700;
    margin: 0 0 24px;
}
.culture-quote {
    font-size: 18px; line-height: 1.9;
    max-width: 800px; margin: 0 auto;
}

/* 5个白色卡片容器：从深蓝卡片下方穿出来 */
.culture-cards-overlay {
    max-width: 1200px; margin: -150px auto 60px;
    position: relative; z-index: 10;
}
.culture-cards-row {
    display: grid; grid-template-columns: repeat(5, 1fr); gap: 0;
}
.culture-card {
    background: #f8f9fc; /* 浅白 */
    border-radius: 30px;
    margin: 0 10px;
    padding: 35px 20px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(0,0,0,.08);
    transition: transform .3s, box-shadow .3s;
}
.culture-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,.12);
}
.culture-card-icon {
    width: 60px; height: 60px; margin: 0 auto 20px;
    display: flex; align-items: center; justify-content: center;
    font-size: 40px; color: #1a237e;
}
/* 用简单的CSS图标替代emoji，更像截图 */
.culture-card-icon svg { width: 48px; height: 48px; fill: #1a237e; }
.culture-card-title {
    font-size: 20px; font-weight: 700; color: #1a237e;
    margin: 0 0 12px;
}
.culture-card-subtitle {
    font-size: 15px; color: #555; line-height: 1.6;
    margin: 0;
}

/* 底部6个理念文字 */
.culture-values-section {
    max-width: 1200px; margin: 0 auto;
    padding: 0 20px;
}
.culture-values-row {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px 60px;
}
.culture-value-item {
    font-size: 16px; line-height: 1.8;
}
.culture-value-item strong {
    color: #1a237e; font-weight: 700;
}

/* 响应式 */
@media (max-width: 1024px) {
    .culture-cards-row { grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .culture-card { margin-bottom: 20px; }
    .culture-values-row { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .culture-top-card { padding: 40px 20px 240px; }
    .culture-top-card h2 { font-size: 28px; }
    .culture-cards-overlay { margin-top: -200px; }
    .culture-cards-row { grid-template-columns: 1fr; gap: 20px; }
    .culture-card { max-width: 300px; margin: 0 auto 20px; }
    .culture-values-row { grid-template-columns: 1fr; gap: 20px; }
}
</style>

<!-- 顶部 banner（可设置背景图） -->
<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner culture-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title">企业文化</h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <a href="#">走进博科</a>
            <span class="sep">›</span>
            <span class="current">企业文化</span>
        </nav>
    </div>
</div>

<section class="culture-page">

    <!-- 顶部深蓝色卡片 -->
    <div class="culture-top-card">
        <h2>企业文化</h2>
        <div class="culture-quote">
            《论语·子张》有文：博学而笃志，切问而近思，仁在其中矣。<br>
            博以致用、科以专攻、智以为业、丰以有硕。
        </div>
    </div>

    <!-- 5个白色卡片从深蓝卡片下方穿出来 -->
    <div class="culture-cards-overlay">
        <div class="culture-cards-row">

            <div class="culture-card">
                <div class="culture-card-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26.59-.59 1.13-.96 1.64l-1.3-1.3c.24-.57.36-1.19.36-1.84 0-.59-.13-1.15-.35-1.67l1.65-1.65c.8 1.17 1.3 2.57 1.3 4.12 0 .98-.17 1.92-.5 2.8z"/>
                    </svg>
                </div>
                <h3 class="culture-card-title">愿景</h3>
                <p class="culture-card-subtitle">最具竞争力企业</p>
            </div>

            <div class="culture-card">
                <div class="culture-card-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                    </svg>
                </div>
                <h3 class="culture-card-title">使命</h3>
                <p class="culture-card-subtitle">服务品质视听空间</p>
            </div>

            <div class="culture-card">
                <div class="culture-card-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zM6 4h5v8l-2.5-1.5L6 12V4z"/>
                    </svg>
                </div>
                <h3 class="culture-card-title">企业理念</h3>
                <p class="culture-card-subtitle">博采众长.科技引领</p>
            </div>

            <div class="culture-card">
                <div class="culture-card-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>
                    </svg>
                </div>
                <h3 class="culture-card-title">经营理念</h3>
                <p class="culture-card-subtitle">诚信待人，以质取胜</p>
            </div>

            <div class="culture-card">
                <div class="culture-card-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/>
                    </svg>
                </div>
                <h3 class="culture-card-title">质量理念</h3>
                <p class="culture-card-subtitle">持续改进，力求更好</p>
            </div>

        </div>
    </div>

    <!-- 底部6个理念 -->
    <div class="culture-values-section">
        <div class="culture-values-row">
            <div class="culture-value-item">
                <strong>管理理念：</strong>科学管理 精简高效 优胜劣汰
            </div>
            <div class="culture-value-item">
                <strong>工作理念：</strong>只为成功找方法 不为失败找理由
            </div>
            <div class="culture-value-item">
                <strong>人才理念：</strong>发现人才 培养人才 成就人才
            </div>
            <div class="culture-value-item">
                <strong>团队理念：</strong>人人实现价值 团队铸就梦想
            </div>
            <div class="culture-value-item">
                <strong>服务理念：</strong>始于客户需求 着于客户满意
            </div>
            <div class="culture-value-item">
                <strong>员工职责：</strong>坚守诚信品质 严格履行职责 高效完成任务 持续做出贡献
            </div>
        </div>
    </div>

</section>

<?php get_footer(); ?>

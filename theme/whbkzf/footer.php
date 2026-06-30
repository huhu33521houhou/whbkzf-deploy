<?php
/**
 * 页脚模板 - 布局参考原站
 *
 * 结构：3 个快速入口卡片 → 主信息区（Logo+联系方式 / 导航链接 / 二维码）→ 版权栏
 */
if (!defined('ABSPATH')) exit;

$contact_phone   = trim(get_theme_mod('whbkzf_contact_phone',   '027-5687988'));
$contact_mobile  = trim(get_theme_mod('whbkzf_contact_mobile',  '15827148550'));
$contact_email   = get_theme_mod('whbkzf_contact_email',   '');
$contact_address = get_theme_mod('whbkzf_contact_address', '湖北省武汉市洪山区野芷湖西路16号创意天地高层办公楼四号楼803室');
$contact_wechat  = get_theme_mod('whbkzf_contact_wechat',  '');
$footer_copyright = get_theme_mod('whbkzf_footer_copyright', 'Copyright © 武汉博科智丰科技有限公司');
$footer_icp      = get_theme_mod('whbkzf_footer_icp',      '鄂ICP备2021005472号-2');
?>

</main><!-- #site-main -->

<!-- ========== 页脚顶部：3 个快速入口卡片 ========== -->
<section class="footer-quick-entries">
    <div class="quick-entries-grid">
        <a href="<?php echo esc_url(get_permalink(get_page_by_path('company'))); ?>" class="quick-entry quick-entry-1">
            <div class="quick-entry-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="8" y="14" width="32" height="28" rx="2"/>
                    <path d="M16 14V8a2 2 0 012-2h12a2 2 0 012 2v6"/>
                    <line x1="14" y1="22" x2="34" y2="22"/>
                    <line x1="14" y1="28" x2="34" y2="28"/>
                    <line x1="14" y1="34" x2="26" y2="34"/>
                </svg>
            </div>
            <h3 class="quick-entry-title">公司介绍</h3>
            <p class="quick-entry-subtitle">COMPANY</p>
        </a>

        <a href="<?php echo esc_url(get_post_type_archive_link('honor')); ?>" class="quick-entry quick-entry-2">
            <div class="quick-entry-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="24" cy="18" r="10"/>
                    <path d="M16 26L12 42l12-6 12 6-4-16"/>
                    <path d="M20 18l3 3 6-6"/>
                </svg>
            </div>
            <h3 class="quick-entry-title">资质荣誉</h3>
            <p class="quick-entry-subtitle">HONORS</p>
        </a>

        <a href="<?php echo esc_url(get_permalink(get_page_by_path('hr'))); ?>" class="quick-entry quick-entry-3">
            <div class="quick-entry-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="18" cy="16" r="6"/>
                    <path d="M6 40c0-6.6 5.4-12 12-12s12 5.4 12 12"/>
                    <circle cx="34" cy="14" r="4"/>
                    <path d="M42 34c0-4.4-3.6-8-8-8"/>
                </svg>
            </div>
            <h3 class="quick-entry-title">加入我们</h3>
            <p class="quick-entry-subtitle">JOIN US</p>
        </a>
    </div>
</section>

<!-- ========== 页脚主信息区 ========== -->
<footer class="site-footer" id="site-footer">
    <div class="footer-main">
        <div class="container footer-main-inner">
            <!-- 左侧：Logo + 电话 + 地址 -->
            <div class="footer-col footer-col-brand">
                <?php
                $custom_logo_id = get_theme_mod('custom_logo');
                if ($custom_logo_id) {
                    $logo_url = wp_get_attachment_image_url($custom_logo_id, 'full');
                    echo '<img src="' . esc_url($logo_url) . '" alt="' . esc_attr(get_bloginfo('name')) . '" class="footer-logo">';
                } else {
                    echo '<div class="footer-site-title">' . esc_html(get_bloginfo('name')) . '</div>';
                }
                ?>
                <?php if ($contact_phone !== '' || $contact_mobile !== '') : ?>
                    <div class="footer-hotline">
                        <span class="footer-hotline-label">全国服务热线</span>
                        <?php if ($contact_phone !== '') : ?>
                            <a href="tel:<?php echo esc_attr($contact_phone); ?>" class="footer-hotline-num" style="display:flex;align-items:baseline;gap:6px;white-space:nowrap;line-height:1.5;">
                                <svg class="footer-hotline-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.86 19.86 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.86 19.86 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.35 1.9.66 2.81a2 2 0 0 1-.45 2.11L8.05 9.91a16 16 0 0 0 6.04 6.04l1.27-1.27a2 2 0 0 1 2.11-.45c.91.31 1.85.53 2.81.66A2 2 0 0 1 22 16.92z"/>
                                </svg><span class="footer-hotline-value" style="font-size:22px;font-weight:700;letter-spacing:1px;white-space:nowrap;"><?php echo esc_html($contact_phone); ?></span>
                            </a>
                        <?php endif; ?>
                        <?php if ($contact_mobile !== '') : ?>
                            <a href="tel:<?php echo esc_attr($contact_mobile); ?>" class="footer-hotline-num footer-hotline-mobile" style="display:flex;align-items:baseline;gap:6px;white-space:nowrap;line-height:1.5;margin-top:2px;">
                                <svg class="footer-hotline-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <rect x="7" y="2" width="10" height="20" rx="2"/>
                                    <line x1="11" y1="18" x2="13" y2="18"/>
                                </svg><span class="footer-hotline-value" style="font-size:22px;font-weight:700;letter-spacing:1px;white-space:nowrap;"><?php echo esc_html($contact_mobile); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="footer-address-simple">
                    <?php echo esc_html($contact_address); ?>
                </div>
            </div>

            <!-- 底部导航：4 个栏目 -->
            <div class="footer-col footer-col-links">
                <div class="footer-links-grid">
                    <!-- 栏目1：走进博科 -->
                    <div class="footer-link-col">
                        <h4 class="footer-col-title">走进博科</h4>
                        <ul class="footer-nav-list">
                            <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('company'))); ?>">公司简介</a></li>
                            <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('organization'))); ?>">组织结构</a></li>
                            <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('culture'))); ?>">企业文化</a></li>
                            <li><a href="<?php echo esc_url(get_post_type_archive_link('history')); ?>">发展历程</a></li>
                        </ul>
                    </div>
                    <!-- 栏目2：新闻动态 -->
                    <div class="footer-link-col">
                        <h4 class="footer-col-title">新闻动态</h4>
                        <ul class="footer-nav-list">
                            <li><a href="<?php echo esc_url(get_category_link(get_term_by('slug', 'company-news', 'category')->term_id ?? 0)); ?>">公司新闻</a></li>
                            <li><a href="<?php echo esc_url(get_category_link(get_term_by('slug', 'industry-news', 'category')->term_id ?? 0)); ?>">行业咨询</a></li>
                            <li><a href="<?php echo esc_url(get_category_link(get_term_by('slug', 'announcement', 'category')->term_id ?? 0)); ?>">内部公告</a></li>
                        </ul>
                    </div>
                    <!-- 栏目3：业绩案例 -->
                    <div class="footer-link-col">
                        <h4 class="footer-col-title">业绩案例</h4>
                        <ul class="footer-nav-list">
                            <?php
                            // 按一级菜单顺序排列
                            $case_cat_order = ['acoustic-design', 'acoustic-test', 'theater-art', 'multi-hall', 'hotel', 'stadium', 'command-center', 'cinema'];
                            $case_terms_all = get_terms(['taxonomy' => 'case_category', 'hide_empty' => false]);
                            $case_terms_sorted = [];
                            if (!is_wp_error($case_terms_all)) {
                                foreach ($case_terms_all as $t) { $case_terms_sorted[$t->slug] = $t; }
                                foreach ($case_cat_order as $slug) {
                                    if (isset($case_terms_sorted[$slug])) {
                                        echo '<li><a href="' . esc_url(get_term_link($case_terms_sorted[$slug])) . '">' . esc_html($case_terms_sorted[$slug]->name) . '</a></li>';
                                    }
                                }
                            }
                            ?>
                        </ul>
                    </div>
                    <!-- 栏目4：联系我们 -->
                    <div class="footer-link-col">
                        <h4 class="footer-col-title">联系我们</h4>
                        <ul class="footer-nav-list">
                            <?php
                            $contact_page = get_page_by_path('contact');
                            $hr_page = get_page_by_path('hr');
                            ?>
                            <?php if ($contact_page): ?><li><a href="<?php echo esc_url(get_permalink($contact_page)); ?>">联系方式</a></li><?php endif; ?>
                            <?php if ($hr_page): ?><li><a href="<?php echo esc_url(get_permalink($hr_page)); ?>">人才招聘</a></li><?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 右侧：微信二维码 -->
            <div class="footer-col footer-col-wechat">
                <?php if ($contact_wechat) : ?>
                    <img src="<?php echo esc_url($contact_wechat); ?>" alt="微信二维码" class="footer-wechat-qr">
                <?php else : ?>
                    <div class="footer-wechat-placeholder">
                        <img src="//img202.yun300.cn/img/bkwx.jpg?tenantId=228460&viewType=1&k=1721295694000"
                             alt="微信二维码" class="footer-wechat-qr" style="background:#fff;padding:6px;">
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 版权区 -->
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span><?php echo esc_html($footer_copyright); ?></span>
            <a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow noopener">
                <?php echo esc_html($footer_icp); ?>
            </a>
        </div>
    </div>
</footer>

<!-- 返回顶部按钮 -->
<button class="back-to-top" id="back-to-top" aria-label="返回顶部" title="返回顶部">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 15 12 9 18 15"/>
    </svg>
</button>

<?php wp_footer(); ?>
</body>
</html>

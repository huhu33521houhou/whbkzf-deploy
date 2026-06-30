<?php
/**
 * 武汉博科智丰主题 - 核心功能配置
 *
 * 职责：
 *   1. 注册主题特性（菜单、缩略图、自定义 Logo）
 *   2. 注册自定义内容类型（CPT）：solution / case / honor
 *   3. 注册自定义分类法
 *   4. 加载样式和脚本
 *   5. 注册侧边栏 widget
 */

if (!defined('ABSPATH')) exit; // 防止直接访问

// ============================================================
// 1. 主题基础设置
// ============================================================
function whbkzf_theme_setup() {
    // 让 WordPress 自动管理 <title>
    add_theme_support('title-tag');
    // 启用文章缩略图
    add_theme_support('post-thumbnails');
    // 启用自定义 Logo
    add_theme_support('custom-logo', [
        'height'      => 80,
        'width'       => 240,
        'flex-height' => true,
        'flex-width'  => true,
    ]);
    // 启用 HTML5 标签
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    // 注册导航菜单位置
    register_nav_menus([
        'primary' => '主导航菜单（顶部）',
        'footer'  => '页脚菜单',
    ]);
    // 设置缩略图默认尺寸
    set_post_thumbnail_size(800, 600, true);
    // 案例/解决方案大图
    add_image_size('whbkzf-large', 1200, 800, true);
    // 案例/新闻列表缩略图
    add_image_size('whbkzf-card', 600, 400, true);
}
add_action('after_setup_theme', 'whbkzf_theme_setup');

// ============================================================
// 2. 加载样式和脚本
// ============================================================
function whbkzf_enqueue_assets() {
    $theme_uri  = get_template_directory_uri();
    $theme_path = get_template_directory();
    $ver        = wp_get_theme()->get('Version');

    // Swiper.js（MIT 许可，免费开源）—— 用于解决方案 Coverflow 轮播
    wp_enqueue_style('swiper-css', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', [], '11.0.0');
    wp_enqueue_script('swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', [], '11.0.0', true);

    // 主样式（用文件修改时间做版本号，避免浏览器缓存旧 CSS）
    $main_css_path = $theme_path . '/assets/css/main.css';
    $main_css_ver  = file_exists($main_css_path) ? filemtime($main_css_path) : $ver;
    wp_enqueue_style('whbkzf-main', $theme_uri . '/assets/css/main.css', ['swiper-css'], $main_css_ver);

    // 主脚本
    wp_enqueue_script('whbkzf-main', $theme_uri . '/assets/js/main.js', ['jquery', 'swiper-js'], $ver, true);
}
add_action('wp_enqueue_scripts', 'whbkzf_enqueue_assets');

function whbkzf_body_classes($classes) {
    if (is_page('organization')) {
        $classes[] = 'page-organization';
    }
    return $classes;
}
add_filter('body_class', 'whbkzf_body_classes');


// ============================================================
// 3. 注册自定义内容类型（CPT）
// ============================================================
function whbkzf_register_post_types() {
    // 解决方案
    register_post_type('solution', [
        'labels' => [
            'name'               => '解决方案',
            'singular_name'      => '解决方案',
            'add_new'            => '新增解决方案',
            'add_new_item'       => '新增解决方案',
            'edit_item'          => '编辑解决方案',
            'view_item'          => '查看解决方案',
            'all_items'          => '所有解决方案',
            'search_items'       => '搜索解决方案',
            'menu_name'          => '解决方案',
        ],
        'public'        => true,
        'has_archive'   => 'solutions',
        'menu_icon'     => 'dashicons-lightbulb',
        'menu_position' => 5,
        'supports'      => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'],
        'rewrite'       => ['slug' => 'solution'],
        'show_in_rest'  => true,
    ]);

    // 业绩案例
    register_post_type('case', [
        'labels' => [
            'name'               => '业绩案例',
            'singular_name'      => '案例',
            'add_new'            => '新增案例',
            'add_new_item'       => '新增案例',
            'edit_item'          => '编辑案例',
            'view_item'          => '查看案例',
            'all_items'          => '所有案例',
            'search_items'       => '搜索案例',
            'menu_name'          => '业绩案例',
        ],
        'public'        => true,
        'has_archive'   => 'cases',
        'menu_icon'     => 'dashicons-portfolio',
        'menu_position' => 6,
        'supports'      => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'],
        'rewrite'       => ['slug' => 'case'],
        'show_in_rest'  => true,
    ]);

    // 荣誉资质
    register_post_type('honor', [
        'labels' => [
            'name'               => '荣誉资质',
            'singular_name'      => '荣誉',
            'add_new'            => '新增荣誉',
            'add_new_item'       => '新增荣誉资质',
            'edit_item'          => '编辑荣誉资质',
            'menu_name'          => '荣誉资质',
        ],
        'public'        => true,
        'has_archive'   => 'honors',
        'menu_icon'     => 'dashicons-awards',
        'menu_position' => 7,
        'supports'      => ['title', 'editor', 'thumbnail', 'excerpt'],
        'rewrite'       => ['slug' => 'honor'],
        'show_in_rest'  => true,
    ]);

    // 发展历程（按年份）
    register_post_type('history', [
        'labels' => [
            'name'               => '发展历程',
            'singular_name'      => '历程',
            'add_new'            => '新增年份',
            'menu_name'          => '发展历程',
        ],
        'public'        => true,
        'has_archive'   => 'history',
        'menu_icon'     => 'dashicons-clock',
        'menu_position' => 8,
        'supports'      => ['title', 'editor', 'thumbnail'],
        'rewrite'       => ['slug' => 'history'],
        'show_in_rest'  => true,
    ]);
}
add_action('init', 'whbkzf_register_post_types');

// ============================================================
// 4. 注册自定义分类法
// ============================================================
function whbkzf_register_taxonomies() {
    // 案例分类
    register_taxonomy('case_category', 'case', [
        'label'             => '案例分类',
        'hierarchical'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'case-category'],
        'show_in_rest'      => true,
    ]);
    // 解决方案分类
    register_taxonomy('solution_category', 'solution', [
        'label'             => '解决方案分类',
        'hierarchical'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'solution-category'],
        'show_in_rest'      => true,
    ]);
    // 荣誉分类
    register_taxonomy('honor_category', 'honor', [
        'label'             => '荣誉分类',
        'hierarchical'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'honor-category'],
        'show_in_rest'      => true,
    ]);
}
add_action('init', 'whbkzf_register_taxonomies');

// ============================================================
// 5. 注册页脚 widget 区域
// ============================================================
function whbkzf_register_sidebars() {
    register_sidebar([
        'name'          => '页脚 - 联系方式',
        'id'            => 'footer-contact',
        'description'   => '页脚左侧联系方式区',
        'before_widget' => '<div class="footer-widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="footer-widget-title">',
        'after_title'   => '</h4>',
    ]);
    register_sidebar([
        'name'          => '页脚 - 快速链接',
        'id'            => 'footer-links',
        'description'   => '页脚中间快速导航区',
        'before_widget' => '<div class="footer-widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="footer-widget-title">',
        'after_title'   => '</h4>',
    ]);
}
add_action('widgets_init', 'whbkzf_register_sidebars');

// ============================================================
// 6. 自定义节选长度
// ============================================================
function whbkzf_excerpt_length($length) {
    return 50; // 50 字
}
add_filter('excerpt_length', 'whbkzf_excerpt_length');

function whbkzf_excerpt_more($more) {
    return '...';
}
add_filter('excerpt_more', 'whbkzf_excerpt_more');

// ============================================================
// 7. 自定义首页轮播图选项（用 WP Customizer）
// ============================================================
require_once get_template_directory() . '/inc/customizer.php';

// ============================================================
// 8. 后台支持中文标题作为 slug（便于阶段4导入）
// ============================================================
function whbkzf_unique_post_slug($slug, $post_ID, $post_status, $post_type, $post_parent, $original_slug) {
    // 中文 slug 在 URL 中可能引起问题，导入时统一用 ID 或英文
    return $slug;
}
add_filter('wp_unique_post_slug', 'whbkzf_unique_post_slug', 10, 6);

// ============================================================
// 9. 在线留言功能（不依赖第三方插件）
// ============================================================
require_once get_template_directory() . '/inc/captcha.php';
require_once get_template_directory() . '/inc/contact-form.php';

// ============================================================
// 9+. 招聘职位 CPT + 后台信息框
// ============================================================
require_once get_template_directory() . '/inc/job-meta.php';

// ============================================================
// 10. 让搜索包含所有自定义内容类型（CPT）
// ============================================================
function whbkzf_search_include_cpts($query) {
    if (!is_admin() && $query->is_search() && $query->is_main_query()) {
        $query->set('post_type', ['post', 'page', 'solution', 'case', 'honor', 'history', 'job']);
    }
    // 业绩案例分类页：每页 9 条，3 行 3 列
    if (!is_admin() && $query->is_tax('case_category') && $query->is_main_query()) {
        $query->set('posts_per_page', 9);
    }
    return $query;
}
add_action('pre_get_posts', 'whbkzf_search_include_cpts');

// ============================================================
// 11. 把"特色图像"面板改名为更易懂的"封面图"
//     并对案例/方案/荣誉/新闻在后台编辑页置顶显示，提醒用户必填
// ============================================================
function whbkzf_rename_featured_image_box() {
    $types_label = [
        'case'     => '案例封面图',
        'solution' => '方案封面图',
        'honor'    => '荣誉证书图',
        'history'  => '年份配图',
        'post'     => '新闻封面图',
    ];
    foreach ($types_label as $type => $label) {
        remove_meta_box('postimagediv', $type, 'side');
        add_meta_box('postimagediv', $label . '（推荐 800×600px）', 'post_thumbnail_meta_box', $type, 'side', 'high');
    }
}
add_action('add_meta_boxes', 'whbkzf_rename_featured_image_box', 20);

// 自定义"设置特色图像"按钮文案，更友好
function whbkzf_featured_image_link_text($content, $post_id) {
    $post_type = get_post_type($post_id);
    $map = [
        'case'     => ['set' => '上传案例封面图', 'remove' => '移除封面图'],
        'solution' => ['set' => '上传方案封面图', 'remove' => '移除封面图'],
        'honor'    => ['set' => '上传荣誉证书图', 'remove' => '移除证书图'],
        'history'  => ['set' => '上传年份配图',   'remove' => '移除配图'],
        'post'     => ['set' => '上传新闻封面图', 'remove' => '移除封面图'],
    ];
    if (!isset($map[$post_type])) return $content;
    $content = str_replace('设置特色图像', $map[$post_type]['set'], $content);
    $content = str_replace('移除特色图像', $map[$post_type]['remove'], $content);
    $content = str_replace('Set featured image', $map[$post_type]['set'], $content);
    $content = str_replace('Remove featured image', $map[$post_type]['remove'], $content);
    return $content;
}
add_filter('admin_post_thumbnail_html', 'whbkzf_featured_image_link_text', 10, 2);

// ============================================================
// 12. 内页 Banner 背景图 - 每个页面/文章可单独设置
//     - 后台：在编辑页右侧加 meta box，可上传图片
//     - 前台：whbkzf_get_page_banner_image() 按优先级返回：
//        当前 post meta → customizer 默认图 → 空（回退纯藍色背景）
// ============================================================
function whbkzf_register_banner_meta_box() {
    // 所有需要 banner 的内容类型
    $types = ['page', 'post', 'solution', 'case', 'honor', 'history', 'job'];
    foreach ($types as $type) {
        add_meta_box(
            'whbkzf_page_banner',
            'Banner 背景图',
            'whbkzf_render_banner_meta_box',
            $type,
            'side',
            'low'
        );
    }
}
add_action('add_meta_boxes', 'whbkzf_register_banner_meta_box');

function whbkzf_render_banner_meta_box($post) {
    wp_nonce_field('whbkzf_banner_save', 'whbkzf_banner_nonce');
    $image_id  = get_post_meta($post->ID, '_whbkzf_banner_image_id', true);
    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';
    ?>
    <p style="font-size:12px;color:#666;margin:0 0 10px;">
        覆盖该页面顶部 Banner 的背景图。留空则使用「外观→自定义→内页 Banner」中设置的默认图。建议尺寸 1920×400px。
    </p>
    <div class="whbkzf-banner-preview" style="margin-bottom:10px;">
        <?php if ($image_url) : ?>
            <img src="<?php echo esc_url($image_url); ?>" style="max-width:100%;height:auto;display:block;border:1px solid #ddd;">
        <?php else : ?>
            <div style="background:#f4f6f8;padding:20px;text-align:center;color:#999;font-size:12px;border:1px dashed #ccc;">尚未设置</div>
        <?php endif; ?>
    </div>
    <input type="hidden" id="whbkzf_banner_image_id" name="whbkzf_banner_image_id" value="<?php echo esc_attr($image_id); ?>">
    <p>
        <button type="button" class="button whbkzf-banner-upload">选择/上传图片</button>
        <button type="button" class="button whbkzf-banner-remove" style="<?php echo $image_id ? '' : 'display:none;'; ?>">移除</button>
    </p>
    <script>
    (function($){
        $(document).ready(function(){
            var frame;
            $('.whbkzf-banner-upload').on('click', function(e){
                e.preventDefault();
                if (frame) { frame.open(); return; }
                frame = wp.media({
                    title: '选择 Banner 背景图',
                    button: { text: '使用此图' },
                    multiple: false
                });
                frame.on('select', function(){
                    var att = frame.state().get('selection').first().toJSON();
                    $('#whbkzf_banner_image_id').val(att.id);
                    $('.whbkzf-banner-preview').html('<img src="'+att.url+'" style="max-width:100%;height:auto;display:block;border:1px solid #ddd;">');
                    $('.whbkzf-banner-remove').show();
                });
                frame.open();
            });
            $('.whbkzf-banner-remove').on('click', function(e){
                e.preventDefault();
                $('#whbkzf_banner_image_id').val('');
                $('.whbkzf-banner-preview').html('<div style="background:#f4f6f8;padding:20px;text-align:center;color:#999;font-size:12px;border:1px dashed #ccc;">尚未设置</div>');
                $(this).hide();
            });
        });
    })(jQuery);
    </script>
    <?php
}

// 编辑页面时确保加载 WP 媒体库 JS
function whbkzf_banner_enqueue_media($hook) {
    if (in_array($hook, ['post.php', 'post-new.php'])) {
        wp_enqueue_media();
    }
}
add_action('admin_enqueue_scripts', 'whbkzf_banner_enqueue_media');

function whbkzf_save_banner_meta($post_id) {
    if (!isset($_POST['whbkzf_banner_nonce']) ||
        !wp_verify_nonce($_POST['whbkzf_banner_nonce'], 'whbkzf_banner_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['whbkzf_banner_image_id'])) {
        $id = absint($_POST['whbkzf_banner_image_id']);
        if ($id) {
            update_post_meta($post_id, '_whbkzf_banner_image_id', $id);
        } else {
            delete_post_meta($post_id, '_whbkzf_banner_image_id');
        }
    }
}
add_action('save_post', 'whbkzf_save_banner_meta');

/**
 * 取当前页面应使用的 Banner 背景图 URL
 *  - 单文章/单页面：先取本 post 的 meta
 *  - 都没有：取 customizer 默认图
 *  - 还没有：返回空字符串（模板回退到原藍色背景）
 */
function whbkzf_get_page_banner_image() {
    $url = '';
    if (is_singular()) {
        $image_id = get_post_meta(get_the_ID(), '_whbkzf_banner_image_id', true);
        if ($image_id) {
            $url = wp_get_attachment_image_url($image_id, 'full');
        }
    }
    if (!$url) {
        $url = get_theme_mod('whbkzf_inner_banner_default', '');
    }
    return $url;
}

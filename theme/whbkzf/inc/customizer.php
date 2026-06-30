<?php
/**
 * WP Customizer 配置 - 让用户在后台「外观→自定义」里可视化配置
 *
 *  - 首页 5 张轮播图（图片 + 文字 + 链接）
 *  - 公司联系方式（电话、地址、邮箱）
 *  - 备案号、版权信息
 */

if (!defined('ABSPATH')) exit;

function whbkzf_customize_register($wp_customize) {

    // ============================================================
    // 板块 1：首页轮播图
    // ============================================================
    $wp_customize->add_section('whbkzf_slider', [
        'title'    => '首页轮播图',
        'priority' => 30,
    ]);

    for ($i = 1; $i <= 5; $i++) {
        // 图片
        $wp_customize->add_setting("whbkzf_slide_{$i}_image", [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
        ]);
        $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, "whbkzf_slide_{$i}_image", [
            'label'    => "第 {$i} 张幻灯片 - 图片",
            'section'  => 'whbkzf_slider',
        ]));
        // 标题
        $wp_customize->add_setting("whbkzf_slide_{$i}_title", [
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        $wp_customize->add_control("whbkzf_slide_{$i}_title", [
            'label'   => "第 {$i} 张 - 主标题",
            'section' => 'whbkzf_slider',
            'type'    => 'text',
        ]);
        // 副标题
        $wp_customize->add_setting("whbkzf_slide_{$i}_subtitle", [
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        $wp_customize->add_control("whbkzf_slide_{$i}_subtitle", [
            'label'   => "第 {$i} 张 - 副标题",
            'section' => 'whbkzf_slider',
            'type'    => 'text',
        ]);
        // 链接
        $wp_customize->add_setting("whbkzf_slide_{$i}_link", [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
        ]);
        $wp_customize->add_control("whbkzf_slide_{$i}_link", [
            'label'   => "第 {$i} 张 - 跳转链接（可选）",
            'section' => 'whbkzf_slider',
            'type'    => 'url',
        ]);
    }

    // ============================================================
    // 板块 2：公司联系信息
    // ============================================================
    $wp_customize->add_section('whbkzf_contact', [
        'title'    => '公司联系信息',
        'priority' => 40,
    ]);

    $contact_fields = [
        'phone'   => ['电话', '027-5687988'],
        'mobile'  => ['手机', '15827148550'],
        'email'   => ['邮箱', ''],
        'address' => ['地址', '湖北省武汉市洪山区野芷湖西路16号创意天地高层办公楼四号楼803室'],
        'qq'      => ['QQ', ''],
        'wechat'  => ['微信二维码图片 URL', ''],
    ];
    foreach ($contact_fields as $key => $info) {
        $wp_customize->add_setting("whbkzf_contact_{$key}", [
            'default'           => $info[1],
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        $wp_customize->add_control("whbkzf_contact_{$key}", [
            'label'   => $info[0],
            'section' => 'whbkzf_contact',
            'type'    => $key === 'wechat' ? 'url' : 'text',
        ]);
    }

    // ============================================================
    // 板块 2.5：内页 Banner 背景图（兜底默认图，单个页面可在编辑页覆盖）
    // ============================================================
    $wp_customize->add_section('whbkzf_inner_banner', [
        'title'       => '内页 Banner',
        'description' => '设置除首页外其他页面顶部 Banner 的默认背景图。每个页面/文章/方案/案例的编辑页右侧"Banner 背景图"字段可单独覆盖此默认值。',
        'priority'    => 45,
    ]);

    $wp_customize->add_setting('whbkzf_inner_banner_default', [
        'default'           => '',
        'sanitize_callback' => 'esc_url_raw',
    ]);
    $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'whbkzf_inner_banner_default', [
        'label'       => '默认内页 Banner 背景图',
        'description' => '建议尺寸 1920×400px。所有内页未单独设置背景图时，使用此图。',
        'section'     => 'whbkzf_inner_banner',
    ]));

    // ============================================================
    // 板块 3：页脚版权信息
    // ============================================================
    $wp_customize->add_section('whbkzf_footer', [
        'title'    => '页脚版权信息',
        'priority' => 50,
    ]);

    $wp_customize->add_setting('whbkzf_footer_copyright', [
        'default'           => 'Copyright © 武汉博科智丰建设工程有限公司',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    $wp_customize->add_control('whbkzf_footer_copyright', [
        'label'   => '版权文字',
        'section' => 'whbkzf_footer',
        'type'    => 'text',
    ]);

    $wp_customize->add_setting('whbkzf_footer_icp', [
        'default'           => '鄂ICP备2021005472号-2',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    $wp_customize->add_control('whbkzf_footer_icp', [
        'label'   => 'ICP 备案号',
        'section' => 'whbkzf_footer',
        'type'    => 'text',
    ]);
}
add_action('customize_register', 'whbkzf_customize_register');

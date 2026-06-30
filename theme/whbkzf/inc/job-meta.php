<?php
/**
 * 招聘职位 - 自定义内容类型 + 后台信息框
 *
 * 注册 CPT "job"，并为每一条招聘信息提供：
 *   学历要求、招聘人数、工作地点、工作年限、薪资待遇、简历邮箱 等字段
 */
if (!defined('ABSPATH')) exit;

// ============================================================
// 1. 注册 CPT
// ============================================================
function whbkzf_register_job_cpt() {
    register_post_type('job', [
        'labels' => [
            'name'               => '招聘职位',
            'singular_name'      => '招聘职位',
            'add_new'            => '新增职位',
            'add_new_item'       => '新增招聘职位',
            'edit_item'          => '编辑招聘职位',
            'view_item'          => '查看职位',
            'all_items'          => '所有职位',
            'search_items'       => '搜索职位',
            'menu_name'          => '招聘职位',
        ],
        'public'        => true,
        'has_archive'   => false,
        'menu_icon'     => 'dashicons-groups',
        'menu_position' => 9,
        'supports'      => ['title', 'editor'],
        'rewrite'       => ['slug' => 'job'],
        'show_in_rest'  => true,
    ]);
}
add_action('init', 'whbkzf_register_job_cpt');

// ============================================================
// 2. 注册后台信息框（meta box）
// ============================================================
function whbkzf_job_add_metabox() {
    add_meta_box(
        'whbkzf_job_info',
        '招聘信息',
        'whbkzf_job_metabox_html',
        'job',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'whbkzf_job_add_metabox');

function whbkzf_job_metabox_html($post) {
    wp_nonce_field('whbkzf_job_save', 'whbkzf_job_nonce');

    $fields = [
        'job_education'  => '学历要求',
        'job_count'      => '招聘人数',
        'job_location'   => '工作地点',
        'job_experience' => '工作年限',
        'job_salary'     => '薪资待遇',
        'job_email'      => '简历邮箱',
    ];

    echo '<style>
        .whbkzf-job-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 20px; padding: 8px 0; }
        .whbkzf-job-field { display: flex; flex-direction: column; gap: 4px; }
        .whbkzf-job-field label { font-weight: 600; font-size: 13px; color: #1a3a6e; }
        .whbkzf-job-field input { width: 100%; padding: 8px 10px; border: 1px solid #dcdcde; border-radius: 3px; font-size: 14px; }
        .whbkzf-job-field input:focus { border-color: #1a3a6e; box-shadow: 0 0 0 1px #1a3a6e; outline: none; }
    </style>';

    echo '<div class="whbkzf-job-fields">';
    foreach ($fields as $key => $label) {
        $value = get_post_meta($post->ID, $key, true);
        echo '<div class="whbkzf-job-field">';
        echo '<label for="' . esc_attr($key) . '">' . esc_html($label) . '</label>';
        echo '<input type="text" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '"
                     value="' . esc_attr($value) . '"
                     placeholder="请输入' . esc_html($label) . '">';
        echo '</div>';
    }
    echo '</div>';
    echo '<p style="color:#888;margin-top:10px;font-size:12px;">岗位的详细要求与职责请在下方「正文编辑器」中填写。</p>';
}

// ============================================================
// 3. 保存自定义字段
// ============================================================
function whbkzf_job_save_metabox($post_id) {
    // 安全检查
    if (!isset($_POST['whbkzf_job_nonce']) ||
        !wp_verify_nonce($_POST['whbkzf_job_nonce'], 'whbkzf_job_save')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $fields = ['job_education', 'job_count', 'job_location', 'job_experience', 'job_salary', 'job_email'];
    foreach ($fields as $key) {
        if (isset($_POST[$key])) {
            update_post_meta($post_id, $key, sanitize_text_field($_POST[$key]));
        }
    }
}
add_action('save_post', 'whbkzf_job_save_metabox');

// ============================================================
// 4. 后台列表页新增列（学历 / 人数 / 地点）
// ============================================================
function whbkzf_job_admin_columns($columns) {
    $new = [];
    foreach ($columns as $k => $v) {
        $new[$k] = $v;
        if ($k === 'title') {
            $new['job_education']  = '学历要求';
            $new['job_count']      = '招聘人数';
            $new['job_location']   = '工作地点';
        }
    }
    return $new;
}
add_filter('manage_job_posts_columns', 'whbkzf_job_admin_columns');

function whbkzf_job_admin_column_value($column, $post_id) {
    echo esc_html(get_post_meta($post_id, $column, true) ?: '—');
}
add_action('manage_job_posts_custom_column', 'whbkzf_job_admin_column_value', 10, 2);

<?php
/**
 * 在线留言功能 - 原生实现，不依赖第三方插件
 *
 * 功能：
 *   1. 用一个 CPT「message」存储留言（仅后台可见）
 *   2. 短代码 [whbkzf_contact_form] 在任意页面显示表单
 *   3. AJAX 提交，简单防垃圾（蜜罐字段 + 时间间隔）
 *   4. 后台菜单「留言管理」查看所有留言
 *
 * 使用：在「联系方式」页面正文里写入 [whbkzf_contact_form] 即可
 */

if (!defined('ABSPATH')) exit;

// ============================================================
// 1. 注册留言 CPT（仅后台可见，不公开）
// ============================================================
function whbkzf_register_message_cpt() {
    register_post_type('whbkzf_message', [
        'labels' => [
            'name'          => '在线留言',
            'singular_name' => '留言',
            'menu_name'     => '在线留言',
            'all_items'     => '所有留言',
            'view_item'     => '查看留言',
            'search_items'  => '搜索留言',
        ],
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_icon'           => 'dashicons-email-alt',
        'menu_position'       => 4,
        'capability_type'     => 'post',
        'capabilities'        => [
            'create_posts' => 'do_not_allow', // 后台不允许手动创建
        ],
        'map_meta_cap'        => true,
        'supports'            => ['title'],
        'show_in_rest'        => false,
    ]);
}
add_action('init', 'whbkzf_register_message_cpt');

// ============================================================
// 2. 后台留言列表显示更多字段
// ============================================================
function whbkzf_message_columns($cols) {
    return [
        'cb'              => $cols['cb'] ?? '',
        'title'           => '姓名',
        'msg_phone'       => '电话',
        'msg_email'       => '邮箱',
        'msg_content'     => '留言内容',
        'msg_ip'          => '来源 IP',
        'date'            => '提交时间',
    ];
}
add_filter('manage_whbkzf_message_posts_columns', 'whbkzf_message_columns');

function whbkzf_message_column_data($col, $post_id) {
    switch ($col) {
        case 'msg_phone':   echo esc_html(get_post_meta($post_id, '_phone',   true)); break;
        case 'msg_email':   echo esc_html(get_post_meta($post_id, '_email',   true)); break;
        case 'msg_content':
            $c = get_post_meta($post_id, '_content', true);
            echo esc_html(mb_strimwidth($c, 0, 120, '...'));
            break;
        case 'msg_ip':      echo esc_html(get_post_meta($post_id, '_ip',      true)); break;
    }
}
add_action('manage_whbkzf_message_posts_custom_column', 'whbkzf_message_column_data', 10, 2);

// 详情页显示所有字段
function whbkzf_message_detail_meta_box() {
    add_meta_box('whbkzf_msg_detail', '留言详情', function ($post) {
        $phone   = get_post_meta($post->ID, '_phone',   true);
        $email   = get_post_meta($post->ID, '_email',   true);
        $content = get_post_meta($post->ID, '_content', true);
        $ip      = get_post_meta($post->ID, '_ip',      true);
        $ua      = get_post_meta($post->ID, '_ua',      true);
        ?>
        <style>.whbkzf-field{margin:10px 0;padding:8px 0;border-bottom:1px solid #eee}.whbkzf-field b{display:inline-block;width:80px;color:#666}</style>
        <div class="whbkzf-field"><b>姓名：</b><?php echo esc_html($post->post_title); ?></div>
        <div class="whbkzf-field"><b>电话：</b><a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($phone); ?></a></div>
        <div class="whbkzf-field"><b>邮箱：</b><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></div>
        <div class="whbkzf-field"><b>留言：</b><div style="margin-top:8px;padding:10px;background:#f6f7f7;border-radius:3px;white-space:pre-wrap"><?php echo esc_html($content); ?></div></div>
        <div class="whbkzf-field"><b>来源 IP：</b><?php echo esc_html($ip); ?></div>
        <div class="whbkzf-field"><b>User-Agent：</b><span style="font-size:12px;color:#888"><?php echo esc_html($ua); ?></span></div>
        <?php
    }, 'whbkzf_message', 'normal', 'high');
}
add_action('add_meta_boxes', 'whbkzf_message_detail_meta_box');

// ============================================================
// 3. 前端表单短代码 [whbkzf_contact_form]
// ============================================================
function whbkzf_contact_form_shortcode() {
    $nonce = wp_create_nonce('whbkzf_msg_submit');
    $ts = time();
    ob_start();
    ?>
    <form class="whbkzf-contact-form" id="whbkzf-contact-form" novalidate>
        <div class="whbkzf-form-row">
            <label for="wcf-name">您的姓名 <span class="required">*</span></label>
            <input type="text" id="wcf-name" name="name" required maxlength="50" placeholder="请输入您的姓名">
        </div>
        <div class="whbkzf-form-row whbkzf-form-row-2">
            <div>
                <label for="wcf-phone">联系电话 <span class="required">*</span></label>
                <input type="tel" id="wcf-phone" name="phone" required maxlength="20" placeholder="请输入联系电话">
            </div>
            <div>
                <label for="wcf-email">电子邮箱</label>
                <input type="email" id="wcf-email" name="email" maxlength="100" placeholder="请输入邮箱（选填）">
            </div>
        </div>
        <div class="whbkzf-form-row">
            <label for="wcf-content">留言内容 <span class="required">*</span></label>
            <textarea id="wcf-content" name="content" required rows="5" maxlength="1000" placeholder="请简要描述您的需求或问题，我们会尽快与您联系"></textarea>
        </div>
        <div class="whbkzf-form-row whbkzf-form-row-captcha">
            <label for="wcf-captcha">验证码 <span class="required">*</span></label>
            <div class="whbkzf-captcha-wrap">
                <input type="text" id="wcf-captcha" name="captcha" required maxlength="4" autocomplete="off" placeholder="请输入右侧 4 位验证码">
                <img src="<?php echo esc_url(home_url('/?whbkzf_captcha=1')); ?>"
                     alt="点击刷新验证码"
                     class="whbkzf-captcha-img"
                     id="wcf-captcha-img"
                     title="看不清？点击换一张">
            </div>
        </div>
        <!-- 蜜罐字段（防机器人，正常用户看不到） -->
        <div style="position:absolute;left:-9999px" aria-hidden="true">
            <label>请勿填写此项：<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
        </div>
        <input type="hidden" name="ts" value="<?php echo esc_attr($ts); ?>">
        <input type="hidden" name="_wpnonce" value="<?php echo esc_attr($nonce); ?>">
        <input type="hidden" name="action" value="whbkzf_submit_message">
        <div class="whbkzf-form-row">
            <button type="submit" class="whbkzf-form-submit">提交留言</button>
        </div>
        <div class="whbkzf-form-msg" id="whbkzf-form-msg" role="status" aria-live="polite"></div>
    </form>

    <script>
    (function () {
        var form = document.getElementById('whbkzf-contact-form');
        if (!form) return;
        var msgBox = document.getElementById('whbkzf-form-msg');
        var captchaImg = document.getElementById('wcf-captcha-img');

        // 点击验证码图片 → 刷新
        function refreshCaptcha() {
            if (captchaImg) {
                captchaImg.src = '<?php echo esc_url(home_url('/?whbkzf_captcha=1')); ?>&_=' + Date.now();
            }
        }
        if (captchaImg) captchaImg.addEventListener('click', refreshCaptcha);

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            msgBox.textContent = '提交中...';
            msgBox.className = 'whbkzf-form-msg whbkzf-form-msg-loading';
            var data = new FormData(form);
            fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
            }).then(function (r) { return r.json(); }).then(function (j) {
                if (j && j.success) {
                    msgBox.textContent = j.data || '✓ 留言已提交，我们会尽快与您联系！';
                    msgBox.className = 'whbkzf-form-msg whbkzf-form-msg-ok';
                    form.reset();
                    refreshCaptcha();
                } else {
                    msgBox.textContent = '✗ ' + ((j && j.data) || '提交失败，请稍后再试');
                    msgBox.className = 'whbkzf-form-msg whbkzf-form-msg-err';
                    refreshCaptcha();
                }
            }).catch(function () {
                msgBox.textContent = '✗ 网络错误，请稍后再试';
                msgBox.className = 'whbkzf-form-msg whbkzf-form-msg-err';
                refreshCaptcha();
            });
        });
    })();
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('whbkzf_contact_form', 'whbkzf_contact_form_shortcode');

// ============================================================
// 4. AJAX 处理器（已登录 + 未登录都支持）
// ============================================================
function whbkzf_handle_message_submit() {
    // 蜜罐检查
    if (!empty($_POST['website'])) {
        wp_send_json_error('提交异常');
    }
    // 4.2 nonce 检查（防 CSRF）
    if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'whbkzf_msg_submit')) {
        wp_send_json_error('安全验证失败，请刷新页面后重试');
    }

    // 4.3 图形验证码校验
    $captcha_input = $_POST['captcha'] ?? '';
    if (!$captcha_input) {
        wp_send_json_error('请输入图形验证码');
    }
    if (!whbkzf_verify_captcha($captcha_input)) {
        wp_send_json_error('验证码错误或已过期，请重新输入');
    }
    // 时间检查（提交太快肯定是机器人，太慢可能是过期表单）
    $ts = intval($_POST['ts'] ?? 0);
    if ($ts < 1 || time() - $ts < 3) {
        wp_send_json_error('提交过于频繁，请稍候');
    }
    if (time() - $ts > 3600) {
        wp_send_json_error('表单已过期，请刷新页面后重新填写');
    }
    if ($ts > time() + 60) {
        wp_send_json_error('提交时间异常');
    }

    // 获取真实 IP（兼容反向代理场景）
    $ip = $_SERVER['HTTP_X_REAL_IP']
        ?? (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : '')
        ?: ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

    // 同 IP 每分钟最多 6 次（约 10 秒一次）
    $minute_key = 'whbkzf_msg_min_' . md5($ip);
    $minute_count = (int)get_transient($minute_key);
    if ($minute_count >= 6) {
        wp_send_json_error('您的提交过于频繁，请 1 分钟后再试');
    }

    // 同 IP 每小时最多 20 次（防止持续刷接口）
    $hour_key = 'whbkzf_msg_hour_' . md5($ip);
    $hour_count = (int)get_transient($hour_key);
    if ($hour_count >= 20) {
        wp_send_json_error('当前 IP 留言次数过多，请稍后再试');
    }

    $name    = sanitize_text_field($_POST['name']    ?? '');
    $phone   = sanitize_text_field($_POST['phone']   ?? '');
    $email   = sanitize_email($_POST['email']        ?? '');
    $content = sanitize_textarea_field($_POST['content'] ?? '');

    // 必填字段校验
    if (!$name || !$phone || !$content) {
        wp_send_json_error('请填写完整的姓名、电话和留言内容');
    }
    // 长度限制（最小 + 最大）
    if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
        wp_send_json_error('姓名长度应在 2-50 字之间');
    }
    if (mb_strlen($phone) < 7 || mb_strlen($phone) > 20) {
        wp_send_json_error('请输入有效的联系电话');
    }
    if (mb_strlen($content) < 5 || mb_strlen($content) > 1000) {
        wp_send_json_error('留言内容长度应在 5-1000 字之间');
    }
    // 电话格式：仅允许数字、横线、空格、加号、括号
    if (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
        wp_send_json_error('请输入有效的联系电话（仅限数字、+、-、空格、括号）');
    }
    // 内容过滤：拦截常见垃圾/广告关键词和可疑链接
    $spam_keywords = ['http://', 'https://', 'www.', '.com', '.cn', '.net', '黑客', '代刷', '色情', '赌博', 'casino', 'viagra', '微信号', 'QQ群', 'qq群'];
    $spam_hits = 0;
    foreach ($spam_keywords as $kw) {
        if (mb_stripos($content, $kw) !== false) $spam_hits++;
    }
    if ($spam_hits >= 2) {
        wp_send_json_error('留言内容包含可疑信息，无法提交');
    }
    // 防 HTML/脚本注入（虽然 sanitize_textarea_field 已经处理，再加一道保险）
    if (preg_match('/<\s*(script|iframe|object|embed|form)/i', $content . $name)) {
        wp_send_json_error('留言内容包含非法字符');
    }

    $post_id = wp_insert_post([
        'post_type'   => 'whbkzf_message',
        'post_title'  => $name,
        'post_status' => 'publish',
        'post_content' => '', // 详情存到 meta
    ]);
    if (is_wp_error($post_id) || !$post_id) {
        wp_send_json_error('保存失败，请联系管理员');
    }

    update_post_meta($post_id, '_phone',   $phone);
    update_post_meta($post_id, '_email',   $email);
    update_post_meta($post_id, '_content', $content);
    update_post_meta($post_id, '_ip',      $ip);
    update_post_meta($post_id, '_ua',      sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''));

    set_transient($minute_key, $minute_count + 1, 60); set_transient($hour_key, $hour_count + 1, 3600);

    // 可选：发送邮件给管理员
    $admin_email = get_option('admin_email');
    if ($admin_email) {
        $subject = '[' . get_bloginfo('name') . '] 新留言：' . $name;
        $body = "您收到一条新的网站留言：\n\n"
              . "姓名: {$name}\n电话: {$phone}\n邮箱: {$email}\n\n留言内容:\n{$content}\n\n"
              . "查看：" . admin_url('edit.php?post_type=whbkzf_message');
        @wp_mail($admin_email, $subject, $body);
    }

    wp_send_json_success('✓ 留言已提交！我们会尽快与您联系，感谢您的关注。');
}
add_action('wp_ajax_whbkzf_submit_message',        'whbkzf_handle_message_submit');
add_action('wp_ajax_nopriv_whbkzf_submit_message', 'whbkzf_handle_message_submit');

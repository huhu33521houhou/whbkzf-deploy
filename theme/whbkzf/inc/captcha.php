<?php
/**
 * 图形验证码 - GD 库实现
 */
if (!defined('ABSPATH')) exit;

function whbkzf_start_session() {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
}

function whbkzf_make_captcha_code() {
    $chars = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < 4; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function whbkzf_render_captcha_image() {
    whbkzf_start_session();
    if (!function_exists('imagecreatetruecolor')) {
        header('Content-Type: text/plain');
        echo 'GD extension not enabled';
        exit;
    }
    $code = whbkzf_make_captcha_code();
    $_SESSION['whbkzf_captcha'] = strtolower($code);
    $_SESSION['whbkzf_captcha_ts'] = time();

    $width = 120; $height = 40;
    $img = imagecreatetruecolor($width, $height);
    $bg = imagecolorallocate($img, 250, 251, 252);
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);

    for ($i = 0; $i < 5; $i++) {
        $lc = imagecolorallocate($img, random_int(150,220), random_int(150,220), random_int(180,230));
        imageline($img, random_int(0,$width), random_int(0,$height), random_int(0,$width), random_int(0,$height), $lc);
    }
    for ($i = 0; $i < 80; $i++) {
        $pc = imagecolorallocate($img, random_int(180,230), random_int(180,230), random_int(180,230));
        imagesetpixel($img, random_int(0,$width-1), random_int(0,$height-1), $pc);
    }

    $blue = imagecolorallocate($img, 26, 58, 110);
    $gold = imagecolorallocate($img, 201, 164, 77);
    for ($i = 0; $i < 4; $i++) {
        $color = ($i % 2 === 0) ? $blue : $gold;
        $x = 12 + $i * 25 + random_int(-3, 3);
        $y = 10 + random_int(-3, 8);
        imagestring($img, 5, $x, $y, $code[$i], $color);
    }

    header('Content-Type: image/png');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    imagepng($img);
    imagedestroy($img);
    exit;
}

/** 校验用户输入是否正确，不区分大小写，5 分钟有效 */
function whbkzf_verify_captcha($input) {
    whbkzf_start_session();
    if (empty($_SESSION['whbkzf_captcha'])) return false;
    if (empty($_SESSION['whbkzf_captcha_ts'])) return false;
    if (time() - $_SESSION['whbkzf_captcha_ts'] > 300) return false;
    $ok = strtolower(trim($input)) === $_SESSION['whbkzf_captcha'];
    unset($_SESSION['whbkzf_captcha'], $_SESSION['whbkzf_captcha_ts']);
    return $ok;
}

/** 路由：访问 /?whbkzf_captcha=1 时输出图片 */
function whbkzf_captcha_endpoint() {
    if (isset($_GET['whbkzf_captcha'])) {
        whbkzf_render_captcha_image();
    }
}
add_action('init', 'whbkzf_captcha_endpoint');

<?php
/**
 * 404 错误页
 */
if (!defined('ABSPATH')) exit;
get_header();
?>

<div class="container page-container" style="text-align:center;padding:80px 20px;">
    <h1 style="font-size:80px;color:#1a3a6e;margin-bottom:20px;">404</h1>
    <h2 style="font-size:24px;color:#555;margin-bottom:16px;">页面未找到</h2>
    <p style="color:#888;margin-bottom:30px;">您访问的页面可能已被删除、名称已被更改，或暂时不可用。</p>
    <a href="<?php echo esc_url(home_url('/')); ?>" class="btn-primary">返回首页</a>
</div>

<?php get_footer(); ?>

<?php
/**
 * 单页面模板 - 用于 WordPress 的「页面」类型（公司简介、企业文化、联系我们等）
 */
if (!defined('ABSPATH')) exit;
get_header();
?>

<?php $whbkzf_banner_img = whbkzf_get_page_banner_image(); ?>
<div class="page-banner<?php echo $whbkzf_banner_img ? ' has-bg-image' : ''; ?>"<?php echo $whbkzf_banner_img ? ' style="background-image:url(' . esc_url($whbkzf_banner_img) . ');"' : ''; ?>>
    <div class="container">
        <h1 class="page-banner-title"><?php the_title(); ?></h1>
        <nav class="breadcrumb" aria-label="面包屑">
            <a href="<?php echo esc_url(home_url('/')); ?>">首页</a>
            <span class="sep">›</span>
            <span class="current"><?php the_title(); ?></span>
        </nav>
    </div>
</div>

<div class="container page-container">
    <article class="single-page">
        <?php while (have_posts()) : the_post(); ?>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        <?php endwhile; ?>
    </article>
</div>

<?php get_footer(); ?>

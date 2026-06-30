/**
 * 武汉博科智丰主题 - 主脚本
 *
 * 实现：
 *   1. 首页轮播图（自动播放 + 手动切换 + 圆点导航）
 *   2. 移动端菜单切换
 *   3. 顶部导航滚动效果
 */
(function ($) {
    'use strict';

    $(function () {

        // ============ 1. 首页轮播 ============
        var $slides = $('.home-slider .slide');
        var $prev = $('.slider-prev');
        var $next = $('.slider-next');
        var $dotsBox = $('.slider-dots');
        var current = 0;
        var total = $slides.length;
        var autoTimer = null;

        if (total > 0) {
            // 初始化第一张
            $slides.eq(0).addClass('active');

            // 生成圆点
            for (var i = 0; i < total; i++) {
                $dotsBox.append('<span data-index="' + i + '"' + (i === 0 ? ' class="active"' : '') + '></span>');
            }

            function goTo(idx) {
                if (idx < 0) idx = total - 1;
                if (idx >= total) idx = 0;
                $slides.removeClass('active').eq(idx).addClass('active');
                $dotsBox.find('span').removeClass('active').eq(idx).addClass('active');
                current = idx;
            }

            function startAuto() {
                stopAuto();
                if (total <= 1) return;
                autoTimer = setInterval(function () { goTo(current + 1); }, 5000);
            }
            function stopAuto() {
                if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
            }

            $prev.on('click', function () { goTo(current - 1); startAuto(); });
            $next.on('click', function () { goTo(current + 1); startAuto(); });
            $dotsBox.on('click', 'span', function () {
                goTo(parseInt($(this).data('index'), 10));
                startAuto();
            });

            // 鼠标悬停暂停
            $('.home-slider').on('mouseenter', stopAuto).on('mouseleave', startAuto);

            // 触摸滑动切换（移动端）
            var touchStartX = 0;
            $('.slider-container').on('touchstart', function (e) {
                touchStartX = e.originalEvent.touches[0].clientX;
            }).on('touchend', function (e) {
                var touchEndX = e.originalEvent.changedTouches[0].clientX;
                var dx = touchEndX - touchStartX;
                if (Math.abs(dx) < 40) return; // 误触阈值
                if (dx < 0) { goTo(current + 1); } else { goTo(current - 1); }
                startAuto();
            });

            startAuto();
        }

        // ============ 2. 移动端菜单切换 ============
        $('.menu-toggle').on('click', function () {
            var expanded = $(this).attr('aria-expanded') === 'true';
            $(this).attr('aria-expanded', !expanded);
            $('.main-nav').toggleClass('is-open');
        });

        // ============ 3. 顶部导航滚动效果（可选） ============
        var lastScroll = 0;
        $(window).on('scroll', function () {
            var now = $(window).scrollTop();
            if (now > 100) {
                $('.site-header').addClass('is-scrolled');
            } else {
                $('.site-header').removeClass('is-scrolled');
            }
            lastScroll = now;
        });

        // ============ 4. 案例图片懒加载（原生 loading=lazy 兜底） ============
        if ('loading' in HTMLImageElement.prototype) {
            $('img:not([loading])').attr('loading', 'lazy');
        }

        // ============ 6. 顶部搜索按钮弹出层 ============
        var $searchToggle = $('.header-search-toggle');
        var $searchOverlay = $('#header-search-overlay');
        var $searchInput = $('.header-search-input');
        var $searchClose = $('.header-search-close');

        function openSearch() {
            $searchOverlay.addClass('is-open').attr('aria-hidden', 'false');
            $searchToggle.attr('aria-expanded', 'true');
            setTimeout(function () { $searchInput.trigger('focus'); }, 150);
        }
        function closeSearch() {
            $searchOverlay.removeClass('is-open').attr('aria-hidden', 'true');
            $searchToggle.attr('aria-expanded', 'false');
        }

        $searchToggle.on('click', function (e) {
            e.preventDefault();
            if ($searchOverlay.hasClass('is-open')) closeSearch();
            else openSearch();
        });
        $searchClose.on('click', closeSearch);

        // ESC 关闭
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $searchOverlay.hasClass('is-open')) closeSearch();
        });
        // 点击弹层外部空白处关闭
        $(document).on('click', function (e) {
            if (!$searchOverlay.hasClass('is-open')) return;
            if ($(e.target).closest('.header-search-overlay, .header-search-toggle').length === 0) {
                closeSearch();
            }
        });

        // ============ 5. 解决方案 Coverflow 轮播（Swiper.js） ============
        if (typeof Swiper !== 'undefined' && document.querySelector('.solution-swiper')) {
            new Swiper('.solution-swiper', {
                effect: 'coverflow',
                grabCursor: true,
                centeredSlides: true,
                slidesPerView: 2.2,      // 满屏宽度下，中间 1 大 + 两侧各露 60%
                spaceBetween: 30,
                loop: true,
                speed: 700,
                coverflowEffect: {
                    rotate: 0,
                    stretch: 0,
                    depth: 200,          // 两侧明显置后
                    modifier: 1,
                    slideShadows: false,
                },
                autoplay: {
                    delay: 4000,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true,
                },
                pagination: {
                    el: '.solution-swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    prevEl: '.solution-swiper-prev',
                    nextEl: '.solution-swiper-next',
                },
                breakpoints: {
                    320:  { slidesPerView: 1,    spaceBetween: 0,  coverflowEffect: { depth: 0 } },
                    768:  { slidesPerView: 1.4,  spaceBetween: 20, coverflowEffect: { depth: 100 } },
                    1024: { slidesPerView: 1.8,  spaceBetween: 25, coverflowEffect: { depth: 150 } },
                    1440: { slidesPerView: 2.2,  spaceBetween: 30, coverflowEffect: { depth: 200 } },
                },
            });
        }

        // ============ 7. 业绩案例 Tab 切换 + 自动循环 ============
        var $caseTabs = $('.case-tab');
        if ($caseTabs.length > 1) {
            var caseIndex = 0;
            var caseTimer = null;

            function switchToCaseTab(idx) {
                $caseTabs.removeClass('is-active').attr('aria-selected', 'false');
                $caseTabs.eq(idx).addClass('is-active').attr('aria-selected', 'true');
                var cat = $caseTabs.eq(idx).data('cat');
                $('.case-panel').removeClass('is-active');
                $('.case-panel[data-cat="' + cat + '"]').addClass('is-active');
            }

            function startCaseAuto() {
                stopCaseAuto();
                caseTimer = setInterval(function () {
                    caseIndex = (caseIndex + 1) % $caseTabs.length;
                    switchToCaseTab(caseIndex);
                }, 4000);
            }

            function stopCaseAuto() {
                if (caseTimer) { clearInterval(caseTimer); caseTimer = null; }
            }

            // 点击切换
            $caseTabs.on('click', function () {
                caseIndex = $caseTabs.index(this);
                switchToCaseTab(caseIndex);
                startCaseAuto();
            });

            // 鼠标悬停暂停
            $('.case-tabs').on('mouseenter', stopCaseAuto).on('mouseleave', startCaseAuto);

            startCaseAuto();
        }

        // ============ 8. 新闻资讯横向轮播 ============
        if (typeof Swiper !== 'undefined' && document.querySelector('.news-swiper')) {
            new Swiper('.news-swiper', {
                slidesPerView: 4,        // PC 端 4 张同时显示
                spaceBetween: 20,
                loop: true,
                speed: 600,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true,
                },
                pagination: {
                    el: '.news-swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    prevEl: '.news-swiper-prev',
                    nextEl: '.news-swiper-next',
                },
                breakpoints: {
                    320:  { slidesPerView: 1,   spaceBetween: 10 },
                    640:  { slidesPerView: 2,   spaceBetween: 14 },
                    1024: { slidesPerView: 3,   spaceBetween: 18 },
                    1280: { slidesPerView: 4,   spaceBetween: 20 },
                },
            });
        }
        // ============ 9. 返回顶部按钮 ============
        var $backToTop = $('#back-to-top');
        $(window).on('scroll', function () {
            if ($(window).scrollTop() > 400) $backToTop.addClass('is-visible');
            else $backToTop.removeClass('is-visible');
        });
        $backToTop.on('click', function () {
            $('html, body').animate({ scrollTop: 0 }, 500);
        });
    });
})(jQuery);

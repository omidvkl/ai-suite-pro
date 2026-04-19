/**
 * AI Suite Pro - Header Widgets JavaScript
 * بدون نیاز به refresh - Real-time credit update
 */
(function($) {
    'use strict';

    const AISPWidgets = {

        refreshTimer: null,
        isRefreshing: false,
        currentCredits: 0,

        init() {
            this.currentCredits = parseInt(
                $('#aisp-live-credits, #aisp-cb-credits, #aisp-panel-credits')
                    .first().text().replace(/,/g, '') || '0'
            );

            this.bindHeaderWidget();
            this.bindLoginModal();
            this.bindLogout();
            this.bindRefreshButtons();
            this.startAutoRefresh();
        },

        // ==========================================
        // HEADER WIDGET DROPDOWN
        // ==========================================
        bindHeaderWidget() {

            // باز/بسته کردن dropdown
            $(document).on('click', '#aisp-hw-trigger', (e) => {
                e.stopPropagation();
                const $widget = $('#aisp-header-widget');
                const $dd     = $('#aisp-hw-dropdown');
                const isOpen  = $widget.hasClass('dropdown-open');

                if (isOpen) {
                    this.closeDropdown();
                } else {
                    this.openDropdown();
                }
            });

            // بستن با کلیک خارج
            $(document).on('click', (e) => {
                if (!$(e.target).closest('#aisp-header-widget').length) {
                    this.closeDropdown();
                }
            });

            // بستن با ESC
            $(document).on('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closeDropdown();
                    this.closeLoginModal();
                }
            });
        },

        openDropdown() {
            const $widget = $('#aisp-header-widget');
            const $dd     = $('#aisp-hw-dropdown');

            $widget.addClass('dropdown-open');
            $dd.stop(true).fadeIn(180);

            // آپدیت کردیت هنگام باز شدن
            this.refreshCredits(false);
        },

        closeDropdown() {
            const $widget = $('#aisp-header-widget');
            const $dd     = $('#aisp-hw-dropdown');

            $widget.removeClass('dropdown-open');
            $dd.stop(true).fadeOut(150);
        },

        // ==========================================
        // LOGIN MODAL
        // ==========================================
        bindLoginModal() {

            // باز کردن modal
            $(document).on('click', '#aisp-open-login-modal', () => {
                this.openLoginModal();
            });

            // بستن modal
            $(document).on('click', '#aisp-close-modal, #aisp-modal-overlay', () => {
                this.closeLoginModal();
            });
        },

        openLoginModal() {
            $('#aisp-login-modal').fadeIn(200);
            $('body').css('overflow', 'hidden');
            setTimeout(() => $('#aisp-mobile').focus(), 300);
        },

        closeLoginModal() {
            $('#aisp-login-modal').fadeOut(200);
            $('body').css('overflow', '');
        },

        // ==========================================
        // LOGOUT
        // ==========================================
        bindLogout() {

            $(document).on('click', '#aisp-hw-logout, #aisp-up-logout', () => {
                const $btn = $(event.currentTarget);
                $btn.text('در حال خروج...').prop('disabled', true);

                $.post(aisp_widget.ajax_url, {
                    action: 'aisp_logout',
                    nonce:  aisp_widget.nonce,
                }, (res) => {
                    if (res.success) {
                        // انیمیشن خروج
                        $('#aisp-header-widget, #aisp-user-panel').fadeOut(300, () => {
                            window.location.reload();
                        });
                    } else {
                        window.location.reload();
                    }
                }).fail(() => {
                    window.location.reload();
                });
            });
        },

        // ==========================================
        // REFRESH BUTTONS
        // ==========================================
        bindRefreshButtons() {

            // دکمه refresh در dropdown
            $(document).on('click', '#aisp-refresh-credits', () => {
                this.refreshCredits(true);
            });

            // دکمه refresh در badge
            $(document).on('click', '#aisp-cb-refresh-btn, #aisp-up-refresh', () => {
                this.refreshCredits(true);
            });
        },

        // ==========================================
        // REAL-TIME CREDIT REFRESH
        // ==========================================
        startAutoRefresh() {
            if (!aisp_widget.is_logged_in) return;

            const interval = parseInt(aisp_widget.refresh_interval) || 30000;

            this.refreshTimer = setInterval(() => {
                // فقط اگر صفحه فعال است refresh کن
                if (!document.hidden) {
                    this.refreshCredits(false);
                }
            }, interval);

            // Visibility API - وقتی tab برگشت فعال
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    this.refreshCredits(false);
                }
            });
        },

        refreshCredits(showSpinner = false) {
            if (this.isRefreshing) return;
            this.isRefreshing = true;

            if (showSpinner) {
                $('#aisp-refresh-credits, #aisp-cb-refresh-btn, #aisp-up-refresh')
                    .addClass('spinning');
            }

            $.ajax({
                url:     aisp_widget.ajax_url,
                type:    'POST',
                timeout: 10000,
                data: {
                    action: 'aisp_get_live_credits',
                    nonce:  aisp_widget.nonce,
                },
                success: (res) => {
                    if (res.success) {
                        this.updateAllCreditDisplays(res.data);
                    }
                },
                complete: () => {
                    this.isRefreshing = false;

                    if (showSpinner) {
                        setTimeout(() => {
                            $('#aisp-refresh-credits, #aisp-cb-refresh-btn, #aisp-up-refresh')
                                .removeClass('spinning');
                        }, 500);
                    }
                }
            });
        },

        // ==========================================
        // UPDATE ALL DISPLAYS
        // ==========================================
        updateAllCreditDisplays(data) {
            const newCredits  = data.credits;
            const formatted   = data.formatted;
            const percent     = data.percent;
            const hasChanged  = newCredits !== this.currentCredits;

            // همه المان‌های نمایش کردیت را آپدیت کن
            const $creditEls = $(
                '#aisp-live-credits, #aisp-dropdown-credits, ' +
                '#aisp-cb-credits, #aisp-panel-credits'
            );

            if (hasChanged) {
                // انیمیشن شمارش
                $creditEls.each(function() {
                    AISPWidgets.animateNumber($(this), AISPWidgets.currentCredits, newCredits);
                });

                // flash animation
                $creditEls.addClass('aisp-credit-updated');
                setTimeout(() => $creditEls.removeClass('aisp-credit-updated'), 700);

                this.currentCredits = newCredits;
            } else {
                $creditEls.text(formatted);
            }

            // آپدیت progress bar
            $('#aisp-credit-bar-fill, #aisp-cb-bar-fill, #aisp-up-bar-fill')
                .css('width', percent + '%');

            // آپدیت درصد
            $('#aisp-credit-percent, #aisp-cb-percent, #aisp-up-percent')
                .text(percent + '%');

            // آپدیت رنگ plan
            if (data.plan_color) {
                $('#aisp-credit-bar-fill, #aisp-up-bar-fill')
                    .css('background', data.plan_color);
            }

            // بروزرسانی status dot
            const $dot = $('.aisp-hw-status-dot');
            if (data.has_plan) {
                $dot.removeClass('inactive').addClass('active');
            } else {
                $dot.removeClass('active').addClass('inactive');
            }
        },

        // ==========================================
        // NUMBER ANIMATION (شمارش انیمیشن)
        // ==========================================
        animateNumber($el, from, to) {
            const duration = 600;
            const steps    = 30;
            const stepTime = duration / steps;
            const diff     = to - from;
            let current    = from;
            let step       = 0;

            const timer = setInterval(() => {
                step++;
                // easing
                const progress = step / steps;
                const eased    = 1 - Math.pow(1 - progress, 3);
                current        = Math.round(from + diff * eased);

                $el.text(current.toLocaleString('fa-IR'));

                if (step >= steps) {
                    clearInterval(timer);
                    $el.text(to.toLocaleString('fa-IR'));
                }
            }, stepTime);
        },
    };

    // ==========================================
    // INTEGRATION با سیستم Auth موجود
    // ==========================================

    // پس از ورود موفق (از auth.js)
    $(document).on('aisp:login:success', function(e, data) {
        // بستن modal
        AISPWidgets.closeLoginModal();
        // reload برای نمایش widget کاربر لاگین شده
        setTimeout(() => window.location.reload(), 500);
    });

    // هک برای intercept پاسخ verify_otp موجود
    const originalAjax = $.ajax;
    $.ajax = function(options) {
        if (options.data && options.data.action === 'aisp_verify_otp') {
            const originalSuccess = options.success;
            options.success = function(res) {
                if (res.success) {
                    $(document).trigger('aisp:login:success', [res.data]);
                }
                if (originalSuccess) originalSuccess(res);
            };
        }
        return originalAjax.apply(this, arguments);
    };

    // اجرا
    $(document).ready(() => {
        if (aisp_widget.is_logged_in || $('#aisp-open-login-modal').length) {
            AISPWidgets.init();
        }
    });

})(jQuery);
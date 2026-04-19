/**
 * AI Suite Pro - Main JavaScript
 * توابع مشترک بین همه ماژول‌ها
 */
(function($) {
    'use strict';

    window.AISPCore = {

        init() {
            this.applyCSSVariables();
            this.initAuthForm();
        },

        // اعمال رنگ‌بندی
        applyCSSVariables() {
            if (aisp_vars.primary_color) {
                document.documentElement.style.setProperty(
                    '--aisp-primary', aisp_vars.primary_color
                );
            }
        },

        // فرم Auth
        initAuthForm() {
            if (!$('#aisp-mobile-form').length) return;

            // این توسط auth.js مدیریت می‌شود
        },

        // Nonce دریافت
        getNonce() {
            return aisp_vars.nonce;
        },

        // نمایش toast
        showToast(message, type = 'success') {
            const $toast = $(`
                <div class="aisp-toast aisp-toast-${type}">
                    <span class="aisp-toast-icon">${type === 'success' ? '✓' : '⚠️'}</span>
                    <span>${message}</span>
                </div>`);

            if (!$('#aisp-toast-container').length) {
                $('body').append('<div id="aisp-toast-container"></div>');
            }

            $('#aisp-toast-container').append($toast);
            setTimeout(() => $toast.addClass('show'), 10);
            setTimeout(() => {
                $toast.removeClass('show');
                setTimeout(() => $toast.remove(), 300);
            }, 3000);
        },

        // فرمت عدد فارسی
        formatNumber(num) {
            return Number(num).toLocaleString('fa-IR');
        },
    };

    $(document).ready(() => AISPCore.init());

})(jQuery);
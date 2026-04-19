/**
 * AI Suite Pro - Authentication JavaScript
 */
(function($) {
    'use strict';

    const AISPAuth = {

        timer: null,
        timerSeconds: 0,
        mobile: '',

        init() {
            this.bindEvents();
        },

        bindEvents() {
            // فرم موبایل
            $('#aisp-mobile-form').on('submit', (e) => {
                e.preventDefault();
                this.sendOTP();
            });

            // فرم OTP
            $('#aisp-otp-form').on('submit', (e) => {
                e.preventDefault();
                this.verifyOTP();
            });

            // ورودی‌های OTP
            this.initOTPInputs();

            // تغییر شماره
            $('#aisp-change-mobile-btn').on('click', () => this.goToMobileStep());

            // ارسال مجدد
            $('#aisp-resend-btn').on('click', () => {
                if (!$(this).prop('disabled')) this.sendOTP(true);
            });

            // فقط اعداد در فیلد موبایل
            $('#aisp-mobile').on('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 11) this.value = this.value.slice(0, 11);
            });
        },

        // ==========================================
        // OTP INPUT BOXES
        // ==========================================
        initOTPInputs() {
            const inputs = $('.aisp-otp-input');

            inputs.on('input', function() {
                const val = $(this).val();

                // فقط عدد
                $(this).val(val.replace(/[^0-9]/g, '').slice(0, 1));

                if ($(this).val()) {
                    $(this).addClass('filled');
                    // رفتن به input بعدی
                    const next = $(this).next('.aisp-otp-input');
                    if (next.length) next.focus();
                } else {
                    $(this).removeClass('filled');
                }

                AISPAuth.updateOTPValue();
            });

            inputs.on('keydown', function(e) {
                if (e.key === 'Backspace' && !$(this).val()) {
                    $(this).removeClass('filled');
                    const prev = $(this).prev('.aisp-otp-input');
                    if (prev.length) {
                        prev.focus().val('').removeClass('filled');
                        AISPAuth.updateOTPValue();
                    }
                }

                // Arrow keys
                if (e.key === 'ArrowRight') {
                    const prev = $(this).prev('.aisp-otp-input');
                    if (prev.length) prev.focus();
                }
                if (e.key === 'ArrowLeft') {
                    const next = $(this).next('.aisp-otp-input');
                    if (next.length) next.focus();
                }
            });

            // Paste
            inputs.on('paste', function(e) {
                e.preventDefault();
                const paste = (e.originalEvent.clipboardData || window.clipboardData)
                    .getData('text')
                    .replace(/[^0-9]/g, '')
                    .slice(0, 6);

                if (paste) {
                    inputs.each(function(i) {
                        const char = paste[i] || '';
                        $(this).val(char);
                        if (char) $(this).addClass('filled');
                        else $(this).removeClass('filled');
                    });
                    AISPAuth.updateOTPValue();
                    inputs.last().focus();
                }
            });
        },

        updateOTPValue() {
            let otp = '';
            $('.aisp-otp-input').each(function() {
                otp += $(this).val();
            });
            $('#aisp-otp-value').val(otp);
        },

        // ==========================================
        // SEND OTP
        // ==========================================
        sendOTP(isResend = false) {
            const mobile = isResend ? this.mobile : $('#aisp-mobile').val().trim();

            // اعتبارسنجی
            if (!mobile || !/^09[0-9]{9}$/.test(mobile)) {
                this.showError('شماره موبایل معتبر نیست (مثال: 09123456789)');
                return;
            }

            this.mobile = mobile;
            this.setLoading('#aisp-send-otp-btn', true);
            this.hideMessages();

            $.ajax({
                url: aisp_vars.ajax_url,
                type: 'POST',
                data: {
                    action: 'aisp_send_otp',
                    nonce: $('#aisp-nonce').val() || $('[name="aisp_nonce"]').val(),
                    mobile: mobile,
                },
                success: (res) => {
                    this.setLoading('#aisp-send-otp-btn', false);

                    if (res.success) {
                        this.showSuccess(res.data.message);
                        this.goToOTPStep(mobile, res.data.expiry || 5);

                        // حالت debug
                        if (res.data.debug_otp) {
                            console.warn('DEBUG OTP:', res.data.debug_otp);
                            this.autoFillOTP(res.data.debug_otp);
                        }
                    } else {
                        this.showError(res.data?.message || 'خطا در ارسال کد تایید');
                    }
                },
                error: () => {
                    this.setLoading('#aisp-send-otp-btn', false);
                    this.showError('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.');
                }
            });
        },

        // ==========================================
        // VERIFY OTP
        // ==========================================
        verifyOTP() {
            const otp = $('#aisp-otp-value').val();

            if (!otp || otp.length !== 6) {
                this.showError('لطفاً کد ۶ رقمی را کامل وارد کنید');
                return;
            }

            this.setLoading('#aisp-verify-otp-btn', true);
            this.hideMessages();

            $.ajax({
                url: aisp_vars.ajax_url,
                type: 'POST',
                data: {
                    action: 'aisp_verify_otp',
                    nonce: $('#aisp-otp-nonce').val() || $('[name="aisp_otp_nonce"]').val(),
                    mobile: this.mobile,
                    otp: otp,
                },
                success: (res) => {
                    this.setLoading('#aisp-verify-otp-btn', false);

                    if (res.success) {
                        this.showSuccess(res.data.message || 'ورود موفق!');
                        this.stopTimer();

                        // انیمیشن موفقیت
                        $('.aisp-auth-card').addClass('aisp-success-animation');

                        // ریدایرکت
                        setTimeout(() => {
                            const redirect = res.data.redirect || window.location.href;
                            window.location.href = redirect;
                        }, 1200);

                    } else {
                        this.showError(res.data?.message || 'کد وارد شده اشتباه است');

                        // لرزش ورودی‌ها هنگام خطا
                        $('.aisp-otp-inputs').addClass('aisp-shake');
                        setTimeout(() => $('.aisp-otp-inputs').removeClass('aisp-shake'), 500);
                    }
                },
                error: () => {
                    this.setLoading('#aisp-verify-otp-btn', false);
                    this.showError('خطا در ارتباط با سرور');
                }
            });
        },

        // ==========================================
        // STEPS
        // ==========================================
        goToOTPStep(mobile, expiryMinutes) {
            $('#aisp-mobile-display').text(this.maskMobile(mobile));
            $('#aisp-mobile-hidden').val(mobile);

            $('#aisp-step-mobile').fadeOut(200, () => {
                $('#aisp-step-otp').fadeIn(200);
                $('.aisp-otp-input').first().focus();
            });

            this.startTimer(expiryMinutes * 60);
        },

        goToMobileStep() {
            this.stopTimer();
            this.clearOTPInputs();
            this.hideMessages();

            $('#aisp-step-otp').fadeOut(200, () => {
                $('#aisp-step-mobile').fadeIn(200);
                $('#aisp-mobile').focus();
            });
        },

        // ==========================================
        // TIMER
        // ==========================================
        startTimer(seconds) {
            this.stopTimer();
            this.timerSeconds = seconds;
            this.updateTimerDisplay();
            $('#aisp-resend-btn').prop('disabled', true);
            $('#aisp-timer-countdown').removeClass('expired');

            this.timer = setInterval(() => {
                this.timerSeconds--;
                this.updateTimerDisplay();

                if (this.timerSeconds <= 0) {
                    this.stopTimer();
                    $('#aisp-timer-countdown').text('منقضی شد').addClass('expired');
                    $('#aisp-resend-btn').prop('disabled', false);
                    $('#aisp-timer-text').text('');
                }
            }, 1000);
        },

        stopTimer() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
        },

        updateTimerDisplay() {
            const m = Math.floor(this.timerSeconds / 60).toString().padStart(2, '0');
            const s = (this.timerSeconds % 60).toString().padStart(2, '0');
            $('#aisp-timer-countdown').text(`${m}:${s}`);
        },

        // ==========================================
        // HELPERS
        // ==========================================
        clearOTPInputs() {
            $('.aisp-otp-input').val('').removeClass('filled');
            $('#aisp-otp-value').val('');
        },

        autoFillOTP(otp) {
            const inputs = $('.aisp-otp-input');
            otp.toString().split('').forEach((char, i) => {
                inputs.eq(i).val(char).addClass('filled');
            });
            this.updateOTPValue();
        },

        maskMobile(mobile) {
            if (mobile.length < 8) return mobile;
            return mobile.slice(0, 4) + '***' + mobile.slice(-4);
        },

        setLoading(selector, loading) {
            const btn = $(selector);
            if (loading) {
                btn.prop('disabled', true);
                btn.find('.aisp-btn-text').hide();
                btn.find('.aisp-btn-loader').show();
            } else {
                btn.prop('disabled', false);
                btn.find('.aisp-btn-text').show();
                btn.find('.aisp-btn-loader').hide();
            }
        },

        showError(msg) {
            $('#aisp-auth-error').html(`<span>⚠️</span> ${msg}`).fadeIn(200);
            $('#aisp-auth-success').hide();
        },

        showSuccess(msg) {
            $('#aisp-auth-success').html(`<span>✓</span> ${msg}`).fadeIn(200);
            $('#aisp-auth-error').hide();
        },

        hideMessages() {
            $('#aisp-auth-error, #aisp-auth-success').hide();
        },
    };

    // اجرا پس از لود DOM
    $(document).ready(() => AISPAuth.init());

})(jQuery);
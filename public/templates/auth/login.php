<?php
if (!defined('ABSPATH')) exit;

$login_title    = aisp_get_option('msg_login_title', 'ورود به سیستم');
$login_subtitle = aisp_get_option('msg_login_subtitle', 'برای استفاده از ابزارهای هوش مصنوعی وارد شوید');
$primary_color  = aisp_get_option('primary_color', '#6366f1');
?>

<div class="aisp-auth-wrapper" dir="rtl">
    <div class="aisp-auth-card">

        <!-- آیکون و هدر -->
        <div class="aisp-auth-header">
            <div class="aisp-auth-logo">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                    <circle cx="24" cy="24" r="24" fill="<?php echo esc_attr($primary_color); ?>" opacity="0.1"/>
                    <path d="M24 12C17.373 12 12 17.373 12 24s5.373 12 12 12 12-5.373 12-12S30.627 12 24 12z"
                          fill="<?php echo esc_attr($primary_color); ?>"/>
                    <path d="M20 20h8M20 24h6M20 28h4" stroke="white" stroke-width="2"
                          stroke-linecap="round"/>
                </svg>
            </div>
            <h2 class="aisp-auth-title"><?php echo esc_html($login_title); ?></h2>
            <p class="aisp-auth-subtitle"><?php echo esc_html($login_subtitle); ?></p>
        </div>

        <!-- پیام خطا/موفقیت -->
        <div class="aisp-alert aisp-alert-error" id="aisp-auth-error" style="display:none"></div>
        <div class="aisp-alert aisp-alert-success" id="aisp-auth-success" style="display:none"></div>

        <!-- فرم شماره موبایل -->
        <div class="aisp-auth-step" id="aisp-step-mobile">
            <form id="aisp-mobile-form" novalidate>
                <?php wp_nonce_field('aisp_send_otp', 'aisp_nonce'); ?>

                <div class="aisp-form-group">
                    <label class="aisp-label" for="aisp-mobile">
                        شماره موبایل
                    </label>
                    <div class="aisp-input-wrapper">
                        <div class="aisp-input-icon">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <input
                            type="tel"
                            id="aisp-mobile"
                            name="mobile"
                            class="aisp-input"
                            placeholder="09123456789"
                            maxlength="11"
                            autocomplete="tel"
                            dir="ltr"
                        />
                    </div>
                    <span class="aisp-field-hint">شماره موبایل ۱۱ رقمی وارد کنید</span>
                </div>

                <button type="submit" class="aisp-btn aisp-btn-primary aisp-btn-full" id="aisp-send-otp-btn">
                    <span class="aisp-btn-text">دریافت کد تایید</span>
                    <span class="aisp-btn-loader" style="display:none">
                        <span class="aisp-spinner"></span>
                        در حال ارسال...
                    </span>
                </button>
            </form>
        </div>

        <!-- فرم OTP -->
        <div class="aisp-auth-step" id="aisp-step-otp" style="display:none">
            <form id="aisp-otp-form" novalidate>
                <?php wp_nonce_field('aisp_verify_otp', 'aisp_otp_nonce'); ?>
                <input type="hidden" id="aisp-mobile-hidden" name="mobile" value="">

                <div class="aisp-otp-info">
                    <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p>کد ۶ رقمی به شماره <strong id="aisp-mobile-display"></strong> ارسال شد</p>
                </div>

                <div class="aisp-form-group">
                    <label class="aisp-label">کد تایید</label>
                    <div class="aisp-otp-inputs" dir="ltr">
                        <input type="text" class="aisp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]">
                        <input type="text" class="aisp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]">
                        <input type="text" class="aisp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]">
                        <input type="text" class="aisp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]">
                        <input type="text" class="aisp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]">
                        <input type="text" class="aisp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]">
                    </div>
                    <input type="hidden" id="aisp-otp-value" name="otp" value="">
                </div>

                <!-- تایمر -->
                <div class="aisp-otp-timer">
                    <span id="aisp-timer-text">اعتبار کد: </span>
                    <strong id="aisp-timer-countdown">05:00</strong>
                </div>

                <button type="submit" class="aisp-btn aisp-btn-primary aisp-btn-full" id="aisp-verify-otp-btn">
                    <span class="aisp-btn-text">تایید و ورود</span>
                    <span class="aisp-btn-loader" style="display:none">
                        <span class="aisp-spinner"></span>
                        در حال تایید...
                    </span>
                </button>

                <div class="aisp-auth-links">
                    <button type="button" class="aisp-link-btn" id="aisp-resend-btn" disabled>
                        ارسال مجدد کد
                    </button>
                    <span class="aisp-divider">|</span>
                    <button type="button" class="aisp-link-btn" id="aisp-change-mobile-btn">
                        تغییر شماره
                    </button>
                </div>
            </form>
        </div>

        <!-- لینک ووکامرس -->
        <?php if (function_exists('wc_get_cart_url')): ?>
        <div class="aisp-auth-footer">
            <p>با ورود، <a href="<?php echo esc_url(home_url('/privacy-policy')); ?>">قوانین و مقررات</a> را می‌پذیرید</p>
        </div>
        <?php endif; ?>

    </div>
</div>
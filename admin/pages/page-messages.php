<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_messages']) && check_admin_referer('aisp_messages_settings')) {
    $current = get_option('aisp_settings', []);
    $msg_fields = [
        'msg_login_title', 'msg_login_subtitle', 'msg_register_title',
        'msg_upgrade_title', 'msg_upgrade_subtitle', 'msg_upgrade_btn',
        'msg_no_credit_title', 'msg_no_credit_subtitle', 'msg_no_credit_btn',
        'msg_otp_text', 'chatbot_placeholder', 'chatbot_welcome_message',
        'chatbot_system_prompt',
    ];
    foreach ($msg_fields as $field) {
        if ($field === 'chatbot_system_prompt') {
            $current[$field] = sanitize_textarea_field($_POST[$field] ?? '');
        } else {
            $current[$field] = sanitize_text_field($_POST[$field] ?? '');
        }
    }
    update_option('aisp_settings', $current);
    $saved = true;
}
?>

<div class="aisp-admin-wrap" dir="rtl">

    <?php AISP_Admin::render_page_header('مدیریت متن‌ها', 'ویرایش تمام متن‌های نمایشی سیستم', '✉️'); ?>

    <?php if (!empty($saved)): ?>
        <?php AISP_Admin::render_notice('متن‌ها با موفقیت ذخیره شدند ✓'); ?>
    <?php endif; ?>

    <form method="post">
        <?php wp_nonce_field('aisp_messages_settings'); ?>
        <input type="hidden" name="aisp_save_messages" value="1">

        <div class="aisp-tabs">
            <button type="button" class="aisp-tab active" data-tab="auth-msgs">🔐 ورود و ثبت‌نام</button>
            <button type="button" class="aisp-tab" data-tab="upgrade-msgs">⬆️ ارتقا پلن</button>
            <button type="button" class="aisp-tab" data-tab="chat-msgs">💬 چت‌بات</button>
            <button type="button" class="aisp-tab" data-tab="sms-msgs">📱 پیامک</button>
        </div>

        <!-- متن‌های ورود -->
        <div class="aisp-tab-content active" id="tab-auth-msgs">
            <div class="aisp-card">
                <div class="aisp-card-header"><h3>🔐 صفحه ورود</h3></div>
                <div class="aisp-card-body">
                    <div class="aisp-form-group">
                        <label>عنوان صفحه ورود</label>
                        <input type="text" name="msg_login_title"
                               value="<?php echo esc_attr(aisp_get_option('msg_login_title', 'ورود به سیستم')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>زیرعنوان صفحه ورود</label>
                        <input type="text" name="msg_login_subtitle"
                               value="<?php echo esc_attr(aisp_get_option('msg_login_subtitle')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>عنوان صفحه ثبت‌نام</label>
                        <input type="text" name="msg_register_title"
                               value="<?php echo esc_attr(aisp_get_option('msg_register_title', 'ثبت‌نام رایگان')); ?>"
                               class="aisp-input">
                    </div>
                </div>
            </div>
        </div>

        <!-- متن‌های ارتقا -->
        <div class="aisp-tab-content" id="tab-upgrade-msgs">
            <div class="aisp-card">
                <div class="aisp-card-header"><h3>⬆️ صفحه ارتقا پلن</h3></div>
                <div class="aisp-card-body">
                    <div class="aisp-form-group">
                        <label>عنوان اصلی</label>
                        <input type="text" name="msg_upgrade_title"
                               value="<?php echo esc_attr(aisp_get_option('msg_upgrade_title')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>توضیحات</label>
                        <input type="text" name="msg_upgrade_subtitle"
                               value="<?php echo esc_attr(aisp_get_option('msg_upgrade_subtitle')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>متن دکمه خرید</label>
                        <input type="text" name="msg_upgrade_btn"
                               value="<?php echo esc_attr(aisp_get_option('msg_upgrade_btn', 'مشاهده پلن‌ها')); ?>"
                               class="aisp-input">
                    </div>
                    <hr>
                    <div class="aisp-form-group">
                        <label>عنوان پیام کردیت ناکافی</label>
                        <input type="text" name="msg_no_credit_title"
                               value="<?php echo esc_attr(aisp_get_option('msg_no_credit_title')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>توضیح کردیت ناکافی</label>
                        <input type="text" name="msg_no_credit_subtitle"
                               value="<?php echo esc_attr(aisp_get_option('msg_no_credit_subtitle')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>متن دکمه خرید کردیت</label>
                        <input type="text" name="msg_no_credit_btn"
                               value="<?php echo esc_attr(aisp_get_option('msg_no_credit_btn', 'خرید کردیت')); ?>"
                               class="aisp-input">
                    </div>
                </div>
            </div>
        </div>

        <!-- متن‌های چت‌بات -->
        <div class="aisp-tab-content" id="tab-chat-msgs">
            <div class="aisp-card">
                <div class="aisp-card-header"><h3>💬 تنظیمات چت‌بات</h3></div>
                <div class="aisp-card-body">
                    <div class="aisp-form-group">
                        <label>متن placeholder ورودی</label>
                        <input type="text" name="chatbot_placeholder"
                               value="<?php echo esc_attr(aisp_get_option('chatbot_placeholder', 'پیام خود را بنویسید...')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>پیام خوش‌آمدگویی</label>
                        <input type="text" name="chatbot_welcome_message"
                               value="<?php echo esc_attr(aisp_get_option('chatbot_welcome_message', 'سلام! چطور می‌تونم کمکتون کنم؟ 🤖')); ?>"
                               class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>System Prompt پیش‌فرض</label>
                        <textarea name="chatbot_system_prompt" rows="5" class="aisp-textarea"
                                  placeholder="شما یک دستیار هوشمند هستید..."
                        ><?php echo esc_textarea(aisp_get_option('chatbot_system_prompt')); ?></textarea>
                        <p class="aisp-field-hint">این متن رفتار کلی چت‌بات را تعریف می‌کند</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- متن‌های پیامک -->
        <div class="aisp-tab-content" id="tab-sms-msgs">
            <div class="aisp-card">
                <div class="aisp-card-header"><h3>📱 متن پیامک OTP</h3></div>
                <div class="aisp-card-body">
                    <div class="aisp-form-group">
                        <label>متن پیامک</label>
                        <input type="text" name="msg_otp_text"
                               value="<?php echo esc_attr(aisp_get_option('msg_otp_text', 'کد تایید شما: {otp}')); ?>"
                               class="aisp-input">
                        <p class="aisp-field-hint">
                            از <code>{otp}</code> برای جایگذاری کد استفاده کنید
                        </p>
                    </div>
                    <div class="aisp-info-box">
                        <strong>نمونه پیامک:</strong>
                        <p id="sms-preview">
                            <?php echo esc_html(str_replace('{otp}', '123456', aisp_get_option('msg_otp_text', 'کد تایید شما: {otp}'))); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="aisp-form-actions">
            <button type="submit" class="aisp-btn aisp-btn-primary">
                💾 ذخیره متن‌ها
            </button>
        </div>
    </form>

</div>
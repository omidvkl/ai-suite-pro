<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_api']) && check_admin_referer('aisp_api_settings')) {
    $current = get_option('aisp_settings', []);
    $current['api_provider']         = sanitize_text_field($_POST['api_provider'] ?? 'gapgpt');
    $current['gapgpt_api_key']       = sanitize_text_field($_POST['gapgpt_api_key'] ?? '');
    $current['gapgpt_base_url']      = esc_url_raw($_POST['gapgpt_base_url'] ?? '');
    $current['openrouter_api_key']   = sanitize_text_field($_POST['openrouter_api_key'] ?? '');
    $current['openrouter_base_url']  = esc_url_raw($_POST['openrouter_base_url'] ?? '');
    $current['default_chat_model']   = sanitize_text_field($_POST['default_chat_model'] ?? '');
    $current['default_image_model']  = sanitize_text_field($_POST['default_image_model'] ?? '');
    $current['default_code_model']   = sanitize_text_field($_POST['default_code_model'] ?? '');
    $current['sms_provider']         = sanitize_text_field($_POST['sms_provider'] ?? 'none');
    $current['sms_api_key']          = sanitize_text_field($_POST['sms_api_key'] ?? '');
    $current['sms_sender']           = sanitize_text_field($_POST['sms_sender'] ?? '');
    $current['sms_password']         = sanitize_text_field($_POST['sms_password'] ?? '');
    $current['sms_username']         = sanitize_text_field($_POST['sms_username'] ?? '');
    $current['sms_kavenegar_template']= sanitize_text_field($_POST['sms_kavenegar_template'] ?? '');
    $current['otp_expiry_minutes']   = (int)($_POST['otp_expiry_minutes'] ?? 5);
    $current['otp_length']           = (int)($_POST['otp_length'] ?? 6);
    $current['otp_max_attempts']     = (int)($_POST['otp_max_attempts'] ?? 3);
    update_option('aisp_settings', $current);
    $saved = true;
}
?>

<div class="aisp-admin-wrap" dir="rtl">

    <?php AISP_Admin::render_page_header('تنظیمات API', 'مدیریت کلیدها و سرویس‌های خارجی', '🔑'); ?>

    <?php if (!empty($saved)): ?>
        <?php AISP_Admin::render_notice('تنظیمات با موفقیت ذخیره شد ✓'); ?>
    <?php endif; ?>

    <form method="post" id="aisp-api-form">
        <?php wp_nonce_field('aisp_api_settings'); ?>
        <input type="hidden" name="aisp_save_api" value="1">

        <!-- تب‌ها -->
        <div class="aisp-tabs">
            <button type="button" class="aisp-tab active" data-tab="ai-apis">🤖 AI APIs</button>
            <button type="button" class="aisp-tab" data-tab="sms">📱 پیامک (OTP)</button>
            <button type="button" class="aisp-tab" data-tab="models">🧠 مدل‌ها</button>
        </div>

        <!-- تب AI APIs -->
        <div class="aisp-tab-content active" id="tab-ai-apis">
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>انتخاب Provider اصلی</h3>
                </div>
                <div class="aisp-card-body">
                    <div class="aisp-provider-cards">
                        <label class="aisp-provider-card <?php echo aisp_get_option('api_provider') === 'gapgpt' ? 'selected' : ''; ?>">
                            <input type="radio" name="api_provider" value="gapgpt"
                                   <?php checked(aisp_get_option('api_provider', 'gapgpt'), 'gapgpt'); ?>>
                            <div class="aisp-provider-info">
                                <strong>🇮🇷 GapGPT</strong>
                                <span>سرویس داخلی - بدون نیاز به VPN</span>
                                <small>پیشنهاد شده برای ایران</small>
                            </div>
                            <div class="aisp-provider-check">✓</div>
                        </label>

                        <label class="aisp-provider-card <?php echo aisp_get_option('api_provider') === 'openrouter' ? 'selected' : ''; ?>">
                            <input type="radio" name="api_provider" value="openrouter"
                                   <?php checked(aisp_get_option('api_provider', 'gapgpt'), 'openrouter'); ?>>
                            <div class="aisp-provider-info">
                                <strong>🌍 OpenRouter</strong>
                                <span>دسترسی به GPT-4, Claude, Gemini</span>
                                <small>نیاز به VPN دارد</small>
                            </div>
                            <div class="aisp-provider-check">✓</div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- GapGPT -->
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>🇮🇷 تنظیمات GapGPT</h3>
                    <a href="https://gapgpt.app" target="_blank" class="aisp-btn-small aisp-btn-outline">
                        دریافت API Key ↗
                    </a>
                </div>
                <div class="aisp-card-body">
                    <div class="aisp-form-row">
                        <div class="aisp-form-group">
                            <label>API Key</label>
                            <div class="aisp-input-with-toggle">
                                <input type="password" name="gapgpt_api_key" id="gapgpt_api_key"
                                       value="<?php echo esc_attr(aisp_get_option('gapgpt_api_key')); ?>"
                                       placeholder="sk-..." class="aisp-input">
                                <button type="button" class="aisp-toggle-password" data-target="gapgpt_api_key">
                                    👁
                                </button>
                            </div>
                        </div>
                        <div class="aisp-form-group">
                            <label>Base URL</label>
                            <input type="url" name="gapgpt_base_url"
                                   value="<?php echo esc_attr(aisp_get_option('gapgpt_base_url', 'https://api.gapgpt.app/v1')); ?>"
                                   class="aisp-input" dir="ltr">
                            <p class="aisp-field-hint">پیش‌فرض: https://api.gapgpt.app/v1</p>
                        </div>
                    </div>
                    <button type="button" class="aisp-btn-small aisp-btn-primary" id="test-gapgpt">
                        🧪 تست اتصال
                    </button>
                    <span id="gapgpt-test-result"></span>
                </div>
            </div>

            <!-- OpenRouter -->
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>🌍 تنظیمات OpenRouter</h3>
                    <a href="https://openrouter.ai/keys" target="_blank" class="aisp-btn-small aisp-btn-outline">
                        دریافت API Key ↗
                    </a>
                </div>
                <div class="aisp-card-body">
                    <div class="aisp-form-row">
                        <div class="aisp-form-group">
                            <label>API Key</label>
                            <div class="aisp-input-with-toggle">
                                <input type="password" name="openrouter_api_key" id="openrouter_api_key"
                                       value="<?php echo esc_attr(aisp_get_option('openrouter_api_key')); ?>"
                                       placeholder="sk-or-..." class="aisp-input">
                                <button type="button" class="aisp-toggle-password" data-target="openrouter_api_key">👁</button>
                            </div>
                        </div>
                        <div class="aisp-form-group">
                            <label>Base URL</label>
                            <input type="url" name="openrouter_base_url"
                                   value="<?php echo esc_attr(aisp_get_option('openrouter_base_url', 'https://openrouter.ai/api/v1')); ?>"
                                   class="aisp-input" dir="ltr">
                        </div>
                    </div>
                    <button type="button" class="aisp-btn-small aisp-btn-primary" id="test-openrouter">
                        🧪 تست اتصال
                    </button>
                    <span id="openrouter-test-result"></span>
                </div>
            </div>
        </div>

        <!-- تب SMS -->
        <div class="aisp-tab-content" id="tab-sms">
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>📱 انتخاب سرویس پیامک</h3>
                </div>
                <div class="aisp-card-body">
                    <div class="aisp-form-group">
                        <label>سرویس پیامک</label>
                        <select name="sms_provider" class="aisp-select" id="sms-provider-select">
                            <option value="none" <?php selected(aisp_get_option('sms_provider'), 'none'); ?>>
                                غیرفعال (حالت توسعه)
                            </option>
                            <option value="melipayamak" <?php selected(aisp_get_option('sms_provider'), 'melipayamak'); ?>>
                                ملی پیامک
                            </option>
                            <option value="kavenegar" <?php selected(aisp_get_option('sms_provider'), 'kavenegar'); ?>>
                                کاوه‌نگار
                            </option>
                            <option value="smsir" <?php selected(aisp_get_option('sms_provider'), 'smsir'); ?>>
                                SMS.ir
                            </option>
                            <option value="farapayamak" <?php selected(aisp_get_option('sms_provider'), 'farapayamak'); ?>>
                                فراپیامک
                            </option>
                            <option value="ghasedak" <?php selected(aisp_get_option('sms_provider'), 'ghasedak'); ?>>
                                قاصدک
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="aisp-card" id="sms-settings-card">
                <div class="aisp-card-header">
                    <h3>⚙️ تنظیمات سرویس پیامک</h3>
                </div>
                <div class="aisp-card-body">
                    <div class="aisp-form-row">
                        <div class="aisp-form-group">
                            <label>API Key / Username</label>
                            <input type="text" name="sms_api_key"
                                   value="<?php echo esc_attr(aisp_get_option('sms_api_key')); ?>"
                                   class="aisp-input">
                        </div>
                        <div class="aisp-form-group" id="sms-password-field">
                            <label>رمز عبور (در صورت نیاز)</label>
                            <input type="password" name="sms_password"
                                   value="<?php echo esc_attr(aisp_get_option('sms_password')); ?>"
                                   class="aisp-input">
                        </div>
                    </div>
                    <div class="aisp-form-row">
                        <div class="aisp-form-group">
                            <label>شماره ارسال (Sender)</label>
                            <input type="text" name="sms_sender"
                                   value="<?php echo esc_attr(aisp_get_option('sms_sender')); ?>"
                                   class="aisp-input" dir="ltr">
                        </div>
                        <div class="aisp-form-group" id="kavenegar-template-field"
                             style="<?php echo aisp_get_option('sms_provider') === 'kavenegar' ? '' : 'display:none'; ?>">
                            <label>نام Template (کاوه‌نگار)</label>
                            <input type="text" name="sms_kavenegar_template"
                                   value="<?php echo esc_attr(aisp_get_option('sms_kavenegar_template')); ?>"
                                   class="aisp-input">
                        </div>
                    </div>
                </div>
            </div>

            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>⏱️ تنظیمات OTP</h3>
                </div>
                <div class="aisp-card-body">
                    <div class="aisp-form-row cols-3">
                        <div class="aisp-form-group">
                            <label>مدت اعتبار کد (دقیقه)</label>
                            <input type="number" name="otp_expiry_minutes" min="1" max="30"
                                   value="<?php echo aisp_get_option('otp_expiry_minutes', 5); ?>"
                                   class="aisp-input">
                        </div>
                        <div class="aisp-form-group">
                            <label>طول کد OTP</label>
                            <select name="otp_length" class="aisp-select">
                                <?php foreach ([4,5,6] as $l): ?>
                                <option value="<?php echo $l; ?>" <?php selected(aisp_get_option('otp_length', 6), $l); ?>>
                                    <?php echo $l; ?> رقم
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="aisp-form-group">
                            <label>حداکثر تلاش مجاز</label>
                            <input type="number" name="otp_max_attempts" min="1" max="10"
                                   value="<?php echo aisp_get_option('otp_max_attempts', 3); ?>"
                                   class="aisp-input">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- تب مدل‌ها -->
        <div class="aisp-tab-content" id="tab-models">
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>🧠 مدل‌های پیش‌فرض</h3>
                </div>
                <div class="aisp-card-body">
                    <?php
                    $gapgpt_models = [
                        'gapgpt-qwen-3.5' => 'GapGPT Qwen 3.5 (پیشنهادی)',
                        'gpt-4o'          => 'GPT-4o',
                        'gpt-4o-mini'     => 'GPT-4o Mini',
                        'claude-3-opus'   => 'Claude 3 Opus',
                        'gemini-pro'      => 'Gemini Pro',
                    ];
                    ?>
                    <div class="aisp-form-row cols-3">
                        <div class="aisp-form-group">
                            <label>مدل پیش‌فرض چت‌بات</label>
                            <input type="text" name="default_chat_model"
                                   value="<?php echo esc_attr(aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5')); ?>"
                                   class="aisp-input" placeholder="gapgpt-qwen-3.5" dir="ltr">
                            <p class="aisp-field-hint">نام دقیق مدل را وارد کنید</p>
                        </div>
                        <div class="aisp-form-group">
                            <label>مدل پیش‌فرض تصویر</label>
                            <input type="text" name="default_image_model"
                                   value="<?php echo esc_attr(aisp_get_option('default_image_model', 'dall-e-3')); ?>"
                                   class="aisp-input" placeholder="dall-e-3" dir="ltr">
                        </div>
                        <div class="aisp-form-group">
                            <label>مدل پیش‌فرض کدنویسی</label>
                            <input type="text" name="default_code_model"
                                   value="<?php echo esc_attr(aisp_get_option('default_code_model', 'gapgpt-qwen-3.5')); ?>"
                                   class="aisp-input" placeholder="gapgpt-qwen-3.5" dir="ltr">
                        </div>
                    </div>

                    <div class="aisp-info-box">
                        <h4>📋 مدل‌های پشتیبانی شده GapGPT:</h4>
                        <div class="aisp-model-tags">
                            <?php foreach ($gapgpt_models as $model => $label): ?>
                            <span class="aisp-model-tag"><?php echo esc_html($model); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="aisp-form-actions">
            <button type="submit" class="aisp-btn aisp-btn-primary">
                💾 ذخیره تنظیمات
            </button>
        </div>

    </form>
</div>
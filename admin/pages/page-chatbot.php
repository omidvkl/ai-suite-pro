<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_chatbot']) && check_admin_referer('aisp_chatbot_settings')) {
    $current = get_option('aisp_settings', []);
    $current['chatbot_enabled']          = isset($_POST['chatbot_enabled']) ? 1 : 0;
    $current['default_chat_model']       = sanitize_text_field($_POST['default_chat_model'] ?? '');
    $current['chatbot_max_tokens']       = min(8000, max(100, (int)$_POST['chatbot_max_tokens']));
    $current['chatbot_temperature']      = min(2, max(0, (float)$_POST['chatbot_temperature']));
    $current['chatbot_context_messages'] = min(50, max(1, (int)$_POST['chatbot_context_messages']));
    $current['chatbot_system_prompt']    = sanitize_textarea_field($_POST['chatbot_system_prompt'] ?? '');
    $current['chatbot_placeholder']      = sanitize_text_field($_POST['chatbot_placeholder'] ?? '');
    $current['chatbot_welcome_message']  = sanitize_text_field($_POST['chatbot_welcome_message'] ?? '');
    $current['credits_chatbot']          = max(1, (int)$_POST['credits_chatbot']);
    $current['cleanup_messages_days']    = max(1, (int)$_POST['cleanup_messages_days']);
    update_option('aisp_settings', $current);
    $saved = true;
}
?>
<div class="aisp-admin-wrap" dir="rtl">
    <?php AISP_Admin::render_page_header('تنظیمات چت‌بات', 'پیکربندی کامل ماژول چت‌بات', '🤖'); ?>
    <?php if (!empty($saved)): ?>
        <?php AISP_Admin::render_notice('تنظیمات چت‌بات ذخیره شد ✓'); ?>
    <?php endif; ?>

    <form method="post">
        <?php wp_nonce_field('aisp_chatbot_settings'); ?>
        <input type="hidden" name="aisp_save_chatbot" value="1">

        <div class="aisp-form-row">
            <!-- ستون اصلی -->
            <div style="display:flex;flex-direction:column;gap:1.25rem">

                <div class="aisp-card">
                    <div class="aisp-card-header">
                        <h3>⚙️ تنظیمات اصلی</h3>
                    </div>
                    <div class="aisp-card-body">
                        <div class="aisp-form-group">
                            <label>
                                <input type="checkbox" name="chatbot_enabled" value="1"
                                       <?php checked(aisp_get_option('chatbot_enabled', 1), 1); ?>>
                                فعال بودن چت‌بات
                            </label>
                        </div>

                        <div class="aisp-form-row cols-3">
                            <div class="aisp-form-group">
                                <label>مدل پیش‌فرض</label>
                                <input type="text" name="default_chat_model"
                                       value="<?php echo esc_attr(aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5')); ?>"
                                       class="aisp-input" dir="ltr">
                            </div>
                            <div class="aisp-form-group">
                                <label>حداکثر توکن</label>
                                <input type="number" name="chatbot_max_tokens" min="100" max="8000"
                                       value="<?php echo aisp_get_option('chatbot_max_tokens', 2000); ?>"
                                       class="aisp-input">
                            </div>
                            <div class="aisp-form-group">
                                <label>تعداد پیام Context</label>
                                <input type="number" name="chatbot_context_messages" min="1" max="50"
                                       value="<?php echo aisp_get_option('chatbot_context_messages', 10); ?>"
                                       class="aisp-input">
                                <p class="aisp-field-hint">تعداد پیام‌های قبلی که به AI ارسال می‌شود</p>
                            </div>
                        </div>

                        <div class="aisp-form-group">
                            <label>Temperature: <strong id="chat-temp-val"><?php echo aisp_get_option('chatbot_temperature', 0.7); ?></strong></label>
                            <input type="range" name="chatbot_temperature"
                                   min="0" max="2" step="0.1"
                                   value="<?php echo aisp_get_option('chatbot_temperature', 0.7); ?>"
                                   oninput="document.getElementById('chat-temp-val').textContent=this.value"
                                   style="width:100%;accent-color:var(--aisp-primary)">
                            <div style="display:flex;justify-content:space-between;font-size:0.75rem;color:var(--aisp-text-light)">
                                <span>دقیق (0)</span><span>متعادل (1)</span><span>خلاق (2)</span>
                            </div>
                        </div>

                        <div class="aisp-form-group">
                            <label>System Prompt پیش‌فرض</label>
                            <textarea name="chatbot_system_prompt" rows="4" class="aisp-textarea"
                            ><?php echo esc_textarea(aisp_get_option('chatbot_system_prompt')); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>💬 متن‌های نمایشی</h3></div>
                    <div class="aisp-card-body">
                        <div class="aisp-form-group">
                            <label>پیام خوش‌آمدگویی</label>
                            <input type="text" name="chatbot_welcome_message"
                                   value="<?php echo esc_attr(aisp_get_option('chatbot_welcome_message', 'سلام! 🤖')); ?>"
                                   class="aisp-input">
                        </div>
                        <div class="aisp-form-group">
                            <label>متن placeholder</label>
                            <input type="text" name="chatbot_placeholder"
                                   value="<?php echo esc_attr(aisp_get_option('chatbot_placeholder', 'پیام خود را بنویسید...')); ?>"
                                   class="aisp-input">
                        </div>
                    </div>
                </div>

            </div>

            <!-- سایدبار -->
            <div style="display:flex;flex-direction:column;gap:1.25rem;min-width:280px;max-width:320px">

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>💳 کردیت و پاکسازی</h3></div>
                    <div class="aisp-card-body">
                        <div class="aisp-form-group">
                            <label>کردیت هر پیام</label>
                            <div class="aisp-input-addon">
                                <input type="number" name="credits_chatbot" min="1"
                                       value="<?php echo aisp_get_option('credits_chatbot', 2); ?>"
                                       class="aisp-input">
                                <span>کردیت</span>
                            </div>
                        </div>
                        <div class="aisp-form-group">
                            <label>حذف پیام‌ها بعد از</label>
                            <div class="aisp-input-addon">
                                <input type="number" name="cleanup_messages_days" min="1"
                                       value="<?php echo aisp_get_option('cleanup_messages_days', 14); ?>"
                                       class="aisp-input">
                                <span>روز</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>📋 شورت‌کد</h3></div>
                    <div class="aisp-card-body">
                        <div class="aisp-shortcode-item">
                            <code class="aisp-code-tag">[aisp_chatbot]</code>
                            <button class="aisp-copy-btn" data-copy="[aisp_chatbot]">📋</button>
                        </div>
                        <p class="aisp-field-hint">این شورت‌کد را در هر صفحه‌ای قرار دهید</p>
                    </div>
                </div>

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>📊 آمار</h3></div>
                    <div class="aisp-card-body">
                        <?php
                        global $wpdb;
                        $total_conv = $wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_conversations`");
                        $total_msg  = $wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_messages`");
                        $today_msg  = $wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_messages` WHERE DATE(created_at)=CURDATE()");
                        ?>
                        <div class="aisp-mini-stats">
                            <div class="aisp-mini-stat">
                                <strong><?php echo number_format($total_conv); ?></strong>
                                <span>مکالمه کل</span>
                            </div>
                            <div class="aisp-mini-stat">
                                <strong><?php echo number_format($total_msg); ?></strong>
                                <span>پیام کل</span>
                            </div>
                            <div class="aisp-mini-stat">
                                <strong><?php echo number_format($today_msg); ?></strong>
                                <span>پیام امروز</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="aisp-form-actions">
            <button type="submit" class="aisp-btn aisp-btn-primary">💾 ذخیره تنظیمات</button>
        </div>
    </form>
</div>
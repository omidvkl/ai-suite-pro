<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_gpt']) && check_admin_referer('aisp_gpt_settings')) {
    $current = get_option('aisp_settings', []);
    $current['gpt_builder_enabled'] = isset($_POST['gpt_builder_enabled']) ? 1 : 0;
    $current['credits_gpt_builder'] = max(1, (int)$_POST['credits_gpt_builder']);
    update_option('aisp_settings', $current);
    $saved = true;
}
?>
<div class="aisp-admin-wrap" dir="rtl">
    <?php AISP_Admin::render_page_header('تنظیمات GPT Builder', '', '🏗️'); ?>
    <?php if (!empty($saved)): AISP_Admin::render_notice('ذخیره شد ✓'); endif; ?>
    <form method="post">
        <?php wp_nonce_field('aisp_gpt_settings'); ?>
        <input type="hidden" name="aisp_save_gpt" value="1">
        <div class="aisp-card">
            <div class="aisp-card-header"><h3>⚙️ تنظیمات</h3></div>
            <div class="aisp-card-body">
                <div class="aisp-form-group">
                    <label>
                        <input type="checkbox" name="gpt_builder_enabled" value="1"
                               <?php checked(aisp_get_option('gpt_builder_enabled', 1), 1); ?>>
                        فعال بودن GPT Builder
                    </label>
                </div>
                <div class="aisp-form-group" style="max-width:200px">
                    <label>کردیت هر پیام</label>
                    <div class="aisp-input-addon">
                        <input type="number" name="credits_gpt_builder" min="1"
                               value="<?php echo aisp_get_option('credits_gpt_builder', 3); ?>"
                               class="aisp-input">
                        <span>کردیت</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="aisp-form-actions">
            <button type="submit" class="aisp-btn aisp-btn-primary">💾 ذخیره</button>
        </div>
    </form>
</div>
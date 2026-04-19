<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_code']) && check_admin_referer('aisp_code_settings')) {
    $current = get_option('aisp_settings', []);
    $current['code_editor_enabled']  = isset($_POST['code_editor_enabled']) ? 1 : 0;
    $current['code_editor_theme']    = sanitize_text_field($_POST['code_editor_theme'] ?? 'dracula');
    $current['default_code_model']   = sanitize_text_field($_POST['default_code_model'] ?? '');
    $fields = ['credits_code_generate','credits_code_fix','credits_code_explain',
               'credits_code_optimize','credits_code_review'];
    foreach ($fields as $f) {
        $current[$f] = max(1, (int)($_POST[$f] ?? 1));
    }
    if (!empty($_POST['code_supported_languages'])) {
        $current['code_supported_languages'] = array_map(
            'sanitize_key',
            (array)$_POST['code_supported_languages']
        );
    }
    update_option('aisp_settings', $current);
    $saved = true;
}

$themes = ['dracula','monokai','material','nord','github','eclipse'];
$all_langs = [
    'javascript','typescript','python','php','html','css','java',
    'csharp','cpp','ruby','go','rust','sql','bash','kotlin','swift','dart'
];
?>
<div class="aisp-admin-wrap" dir="rtl">
    <?php AISP_Admin::render_page_header('تنظیمات ویرایشگر کد', '', '💻'); ?>
    <?php if (!empty($saved)): AISP_Admin::render_notice('ذخیره شد ✓'); endif; ?>

    <form method="post">
        <?php wp_nonce_field('aisp_code_settings'); ?>
        <input type="hidden" name="aisp_save_code" value="1">

        <div class="aisp-card">
            <div class="aisp-card-header"><h3>⚙️ تنظیمات اصلی</h3></div>
            <div class="aisp-card-body">
                <div class="aisp-form-group">
                    <label>
                        <input type="checkbox" name="code_editor_enabled" value="1"
                               <?php checked(aisp_get_option('code_editor_enabled', 1), 1); ?>>
                        فعال بودن ویرایشگر کد
                    </label>
                </div>
                <div class="aisp-form-row">
                    <div class="aisp-form-group">
                        <label>مدل AI</label>
                        <input type="text" name="default_code_model"
                               value="<?php echo esc_attr(aisp_get_option('default_code_model', 'gapgpt-qwen-3.5')); ?>"
                               class="aisp-input" dir="ltr">
                    </div>
                    <div class="aisp-form-group">
                        <label>تم ویرایشگر</label>
                        <select name="code_editor_theme" class="aisp-select">
                            <?php foreach ($themes as $t): ?>
                            <option value="<?php echo $t; ?>"
                                    <?php selected(aisp_get_option('code_editor_theme', 'dracula'), $t); ?>>
                                <?php echo ucfirst($t); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="aisp-form-group">
                    <label>زبان‌های پشتیبانی شده</label>
                    <div class="aisp-checkbox-group">
                        <?php
                        $selected_langs = aisp_get_option('code_supported_languages', $all_langs);
                        foreach ($all_langs as $lang): ?>
                        <label class="aisp-checkbox-label">
                            <input type="checkbox" name="code_supported_languages[]"
                                   value="<?php echo $lang; ?>"
                                   <?php checked(in_array($lang, $selected_langs)); ?>>
                            <span><?php echo ucfirst($lang); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="aisp-card">
            <div class="aisp-card-header"><h3>💳 هزینه کردیت هر عملیات</h3></div>
            <div class="aisp-card-body">
                <div class="aisp-form-row cols-3">
                    <?php
                    $ops = [
                        ['credits_code_generate', '✨ تولید کد'],
                        ['credits_code_explain',  '📖 توضیح کد'],
                        ['credits_code_fix',      '🐛 رفع باگ'],
                        ['credits_code_optimize', '⚡ بهینه‌سازی'],
                        ['credits_code_review',   '🔍 بررسی کد'],
                    ];
                    foreach ($ops as [$key, $label]): ?>
                    <div class="aisp-form-group">
                        <label><?php echo $label; ?></label>
                        <div class="aisp-input-addon">
                            <input type="number" name="<?php echo $key; ?>" min="1"
                                   value="<?php echo aisp_get_option($key, 3); ?>"
                                   class="aisp-input">
                            <span>کردیت</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="aisp-form-actions">
            <button type="submit" class="aisp-btn aisp-btn-primary">💾 ذخیره</button>
        </div>
    </form>
</div>
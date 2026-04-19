<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_appearance']) && check_admin_referer('aisp_appearance_settings')) {
    $current = get_option('aisp_settings', []);
    $current['primary_color']   = sanitize_hex_color($_POST['primary_color']   ?? '#6366f1');
    $current['secondary_color'] = sanitize_hex_color($_POST['secondary_color'] ?? '#8b5cf6');
    $current['font_family']     = sanitize_text_field($_POST['font_family']    ?? 'Vazirmatn');
    $current['border_radius']   = max(0, min(24, (int)$_POST['border_radius']));
    $current['direction']       = in_array($_POST['direction'] ?? 'rtl', ['rtl','ltr'])
                                    ? $_POST['direction'] : 'rtl';
    update_option('aisp_settings', $current);
    $saved = true;
}
?>
<div class="aisp-admin-wrap" dir="rtl">
    <?php AISP_Admin::render_page_header('تنظیمات ظاهری', 'رنگ‌بندی و فونت', '🎨'); ?>
    <?php if (!empty($saved)): AISP_Admin::render_notice('ذخیره شد ✓'); endif; ?>

    <form method="post">
        <?php wp_nonce_field('aisp_appearance_settings'); ?>
        <input type="hidden" name="aisp_save_appearance" value="1">

        <div class="aisp-card">
            <div class="aisp-card-header"><h3>🎨 رنگ‌بندی</h3></div>
            <div class="aisp-card-body">
                <div class="aisp-form-row cols-3">
                    <div class="aisp-form-group">
                        <label>رنگ اصلی</label>
                        <div style="display:flex;gap:.5rem;align-items:center">
                            <input type="color" name="primary_color"
                                   value="<?php echo esc_attr(aisp_get_option('primary_color', '#6366f1')); ?>"
                                   style="width:48px;height:40px;border:none;border-radius:8px;cursor:pointer">
                            <input type="text" id="primary_color_text"
                                   value="<?php echo esc_attr(aisp_get_option('primary_color', '#6366f1')); ?>"
                                   class="aisp-input" style="max-width:120px" dir="ltr">
                        </div>
                    </div>
                    <div class="aisp-form-group">
                        <label>رنگ ثانوی</label>
                        <div style="display:flex;gap:.5rem;align-items:center">
                            <input type="color" name="secondary_color"
                                   value="<?php echo esc_attr(aisp_get_option('secondary_color', '#8b5cf6')); ?>"
                                   style="width:48px;height:40px;border:none;border-radius:8px;cursor:pointer">
                            <input type="text" id="secondary_color_text"
                                   value="<?php echo esc_attr(aisp_get_option('secondary_color', '#8b5cf6')); ?>"
                                   class="aisp-input" style="max-width:120px" dir="ltr">
                        </div>
                    </div>
                    <div class="aisp-form-group">
                        <label>Border Radius (px)</label>
                        <input type="number" name="border_radius" min="0" max="24"
                               value="<?php echo aisp_get_option('border_radius', 12); ?>"
                               class="aisp-input">
                    </div>
                </div>
            </div>
        </div>

        <div class="aisp-card">
            <div class="aisp-card-header"><h3>🔤 فونت و جهت</h3></div>
            <div class="aisp-card-body">
                <div class="aisp-form-row">
                    <div class="aisp-form-group">
                        <label>فونت</label>
                        <select name="font_family" class="aisp-select">
                            <?php
                            $fonts = ['Vazirmatn','IRANSans','Shabnam','Samim','Tahoma'];
                            foreach ($fonts as $f): ?>
                            <option value="<?php echo $f; ?>"
                                    <?php selected(aisp_get_option('font_family', 'Vazirmatn'), $f); ?>>
                                <?php echo $f; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aisp-form-group">
                        <label>جهت</label>
                        <select name="direction" class="aisp-select">
                            <option value="rtl" <?php selected(aisp_get_option('direction', 'rtl'), 'rtl'); ?>>راست به چپ (RTL)</option>
                            <option value="ltr" <?php selected(aisp_get_option('direction', 'rtl'), 'ltr'); ?>>چپ به راست (LTR)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="aisp-form-actions">
            <button type="submit" class="aisp-btn aisp-btn-primary">💾 ذخیره</button>
        </div>
    </form>
</div>
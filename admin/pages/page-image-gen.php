<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_image']) && check_admin_referer('aisp_image_settings')) {
    $current = get_option('aisp_settings', []);
    $current['image_gen_enabled']    = isset($_POST['image_gen_enabled']) ? 1 : 0;
    $current['default_image_model']  = sanitize_text_field($_POST['default_image_model'] ?? '');
    $current['image_default_size']   = sanitize_text_field($_POST['image_default_size'] ?? '1024x1024');
    $current['image_default_quality']= sanitize_text_field($_POST['image_default_quality'] ?? 'standard');
    $current['image_max_per_day']    = max(1, (int)$_POST['image_max_per_day']);
    $current['credits_image']        = max(1, (int)$_POST['credits_image']);
    $current['cleanup_images_days']  = max(1, (int)$_POST['cleanup_images_days']);
    $current['image_sizes']          = array_filter(
        array_map('sanitize_text_field', (array)($_POST['image_sizes'] ?? []))
    );
    update_option('aisp_settings', $current);
    $saved = true;
}

$sizes_all = ['256x256','512x512','1024x1024','1792x1024','1024x1792'];
?>
<div class="aisp-admin-wrap" dir="rtl">
    <?php AISP_Admin::render_page_header('تنظیمات تولید تصویر', 'پیکربندی ماژول تولید تصویر', '🎨'); ?>
    <?php if (!empty($saved)): ?>
        <?php AISP_Admin::render_notice('تنظیمات تصویر ذخیره شد ✓'); ?>
    <?php endif; ?>

    <form method="post">
        <?php wp_nonce_field('aisp_image_settings'); ?>
        <input type="hidden" name="aisp_save_image" value="1">

        <div class="aisp-form-row">
            <div style="display:flex;flex-direction:column;gap:1.25rem">

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>⚙️ تنظیمات اصلی</h3></div>
                    <div class="aisp-card-body">
                        <div class="aisp-form-group">
                            <label>
                                <input type="checkbox" name="image_gen_enabled" value="1"
                                       <?php checked(aisp_get_option('image_gen_enabled', 1), 1); ?>>
                                فعال بودن تولید تصویر
                            </label>
                        </div>
                        <div class="aisp-form-row cols-3">
                            <div class="aisp-form-group">
                                <label>مدل پیش‌فرض</label>
                                <input type="text" name="default_image_model"
                                       value="<?php echo esc_attr(aisp_get_option('default_image_model', 'dall-e-3')); ?>"
                                       class="aisp-input" dir="ltr">
                                <p class="aisp-field-hint">مثال: dall-e-3</p>
                            </div>
                            <div class="aisp-form-group">
                                <label>اندازه پیش‌فرض</label>
                                <select name="image_default_size" class="aisp-select">
                                    <?php foreach ($sizes_all as $s): ?>
                                    <option value="<?php echo $s; ?>"
                                            <?php selected(aisp_get_option('image_default_size', '1024x1024'), $s); ?>>
                                        <?php echo $s; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="aisp-form-group">
                                <label>کیفیت پیش‌فرض</label>
                                <select name="image_default_quality" class="aisp-select">
                                    <option value="standard" <?php selected(aisp_get_option('image_default_quality'), 'standard'); ?>>Standard</option>
                                    <option value="hd"       <?php selected(aisp_get_option('image_default_quality'), 'hd'); ?>>HD</option>
                                </select>
                            </div>
                        </div>

                        <div class="aisp-form-group">
                            <label>اندازه‌های مجاز</label>
                            <div class="aisp-checkbox-group">
                                <?php
                                $selected_sizes = aisp_get_option('image_sizes', ['1024x1024']);
                                foreach ($sizes_all as $s): ?>
                                <label class="aisp-checkbox-label">
                                    <input type="checkbox" name="image_sizes[]"
                                           value="<?php echo $s; ?>"
                                           <?php checked(in_array($s, $selected_sizes)); ?>>
                                    <span><?php echo $s; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div style="display:flex;flex-direction:column;gap:1.25rem;min-width:280px;max-width:320px">
                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>💳 کردیت و محدودیت</h3></div>
                    <div class="aisp-card-body">
                        <div class="aisp-form-group">
                            <label>کردیت هر تصویر</label>
                            <div class="aisp-input-addon">
                                <input type="number" name="credits_image" min="1"
                                       value="<?php echo aisp_get_option('credits_image', 15); ?>"
                                       class="aisp-input">
                                <span>کردیت</span>
                            </div>
                        </div>
                        <div class="aisp-form-group">
                            <label>حداکثر تصویر روزانه</label>
                            <input type="number" name="image_max_per_day" min="1"
                                   value="<?php echo aisp_get_option('image_max_per_day', 20); ?>"
                                   class="aisp-input">
                        </div>
                        <div class="aisp-form-group">
                            <label>حذف تصاویر بعد از</label>
                            <div class="aisp-input-addon">
                                <input type="number" name="cleanup_images_days" min="1"
                                       value="<?php echo aisp_get_option('cleanup_images_days', 3); ?>"
                                       class="aisp-input">
                                <span>روز</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>📊 آمار</h3></div>
                    <div class="aisp-card-body">
                        <?php
                        global $wpdb;
                        $total  = $wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_images`");
                        $today  = $wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_images` WHERE DATE(created_at)=CURDATE()");
                        ?>
                        <div class="aisp-mini-stats">
                            <div class="aisp-mini-stat">
                                <strong><?php echo number_format($total); ?></strong>
                                <span>کل تصاویر</span>
                            </div>
                            <div class="aisp-mini-stat">
                                <strong><?php echo number_format($today); ?></strong>
                                <span>امروز</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="aisp-card">
                    <div class="aisp-card-header"><h3>📋 شورت‌کد</h3></div>
                    <div class="aisp-card-body">
                        <div class="aisp-shortcode-item">
                            <code class="aisp-code-tag">[aisp_image_gen]</code>
                            <button class="aisp-copy-btn" data-copy="[aisp_image_gen]">📋</button>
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
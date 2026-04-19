<?php
if (!defined('ABSPATH')) exit;

$db    = AISP_Database::get_instance();
$stats = $db->get_stats();

// آمار اضافه
global $wpdb;
$today_users = (int)$wpdb->get_var(
    "SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_user_meta`
     WHERE DATE(created_at) = CURDATE()"
);
$today_images = (int)$wpdb->get_var(
    "SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_images`
     WHERE DATE(created_at) = CURDATE()"
);
$last_cleanup_msg = get_option('aisp_last_message_cleanup');
$last_cleanup_img = get_option('aisp_last_image_cleanup');
?>

<div class="aisp-admin-wrap" dir="rtl">

    <?php AISP_Admin::render_page_header(
        'داشبورد',
        'خلاصه‌ای از وضعیت سیستم',
        '📊'
    ); ?>

    <!-- کارت‌های آمار -->
    <div class="aisp-stats-grid">

        <div class="aisp-stat-card">
            <div class="aisp-stat-icon" style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                </svg>
            </div>
            <div class="aisp-stat-info">
                <h3><?php echo number_format($stats['total_users']); ?></h3>
                <p>کل کاربران</p>
                <span class="aisp-stat-sub">+<?php echo $today_users; ?> امروز</span>
            </div>
        </div>

        <div class="aisp-stat-card">
            <div class="aisp-stat-icon" style="background:linear-gradient(135deg,#10b981,#059669)">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                    <path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div class="aisp-stat-info">
                <h3><?php echo number_format($stats['active_plans']); ?></h3>
                <p>اشتراک فعال</p>
                <span class="aisp-stat-sub">پلن‌های جاری</span>
            </div>
        </div>

        <div class="aisp-stat-card">
            <div class="aisp-stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                    <path d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </div>
            <div class="aisp-stat-info">
                <h3><?php echo number_format($stats['total_messages']); ?></h3>
                <p>کل پیام‌ها</p>
                <span class="aisp-stat-sub">+<?php echo $stats['today_messages']; ?> امروز</span>
            </div>
        </div>

        <div class="aisp-stat-card">
            <div class="aisp-stat-icon" style="background:linear-gradient(135deg,#ec4899,#db2777)">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                    <path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div class="aisp-stat-info">
                <h3><?php echo number_format($stats['total_images']); ?></h3>
                <p>تصاویر تولید شده</p>
                <span class="aisp-stat-sub">+<?php echo $today_images; ?> امروز</span>
            </div>
        </div>

        <div class="aisp-stat-card">
            <div class="aisp-stat-icon" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                    <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="aisp-stat-info">
                <h3><?php echo number_format($stats['total_credits_used']); ?></h3>
                <p>کردیت مصرفی</p>
                <span class="aisp-stat-sub">مجموع کل</span>
            </div>
        </div>

        <div class="aisp-stat-card">
            <div class="aisp-stat-icon" style="background:linear-gradient(135deg,#14b8a6,#0d9488)">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                    <path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
                </svg>
            </div>
            <div class="aisp-stat-info">
                <h3><?php echo number_format(
                    (int)$wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_custom_gpts`")
                ); ?></h3>
                <p>GPT های ساخته شده</p>
                <span class="aisp-stat-sub">توسط کاربران</span>
            </div>
        </div>

    </div><!-- /.aisp-stats-grid -->

    <div class="aisp-dashboard-grid">

        <!-- وضعیت API -->
        <div class="aisp-card">
            <div class="aisp-card-header">
                <h3>🔑 وضعیت API</h3>
            </div>
            <div class="aisp-card-body">
                <?php
                $gapgpt_key    = aisp_get_option('gapgpt_api_key');
                $openrouter_key= aisp_get_option('openrouter_api_key');
                $sms_provider  = aisp_get_option('sms_provider', 'none');
                ?>

                <div class="aisp-api-status-list">
                    <div class="aisp-api-status-item">
                        <div class="aisp-api-status-info">
                            <span class="aisp-api-dot <?php echo $gapgpt_key ? 'active' : 'inactive'; ?>"></span>
                            <strong>GapGPT</strong>
                        </div>
                        <span class="aisp-badge <?php echo $gapgpt_key ? 'success' : 'warning'; ?>">
                            <?php echo $gapgpt_key ? 'متصل' : 'تنظیم نشده'; ?>
                        </span>
                    </div>

                    <div class="aisp-api-status-item">
                        <div class="aisp-api-status-info">
                            <span class="aisp-api-dot <?php echo $openrouter_key ? 'active' : 'inactive'; ?>"></span>
                            <strong>OpenRouter</strong>
                        </div>
                        <span class="aisp-badge <?php echo $openrouter_key ? 'success' : 'warning'; ?>">
                            <?php echo $openrouter_key ? 'متصل' : 'تنظیم نشده'; ?>
                        </span>
                    </div>

                    <div class="aisp-api-status-item">
                        <div class="aisp-api-status-info">
                            <span class="aisp-api-dot <?php echo $sms_provider !== 'none' ? 'active' : 'inactive'; ?>"></span>
                            <strong>سرویس پیامک</strong>
                        </div>
                        <span class="aisp-badge <?php echo $sms_provider !== 'none' ? 'success' : 'warning'; ?>">
                            <?php echo $sms_provider !== 'none' ? esc_html($sms_provider) : 'تنظیم نشده'; ?>
                        </span>
                    </div>

                    <div class="aisp-api-status-item">
                        <div class="aisp-api-status-info">
                            <span class="aisp-api-dot <?php echo class_exists('WooCommerce') ? 'active' : 'inactive'; ?>"></span>
                            <strong>ووکامرس</strong>
                        </div>
                        <span class="aisp-badge <?php echo class_exists('WooCommerce') ? 'success' : 'error'; ?>">
                            <?php echo class_exists('WooCommerce') ? 'فعال' : 'نصب نشده'; ?>
                        </span>
                    </div>
                </div>

                <a href="<?php echo admin_url('admin.php?page=aisp-api'); ?>"
                   class="aisp-btn-small aisp-btn-outline">
                    تنظیمات API ←
                </a>
            </div>
        </div>

        <!-- وضعیت ماژول‌ها -->
        <div class="aisp-card">
            <div class="aisp-card-header">
                <h3>⚙️ وضعیت ماژول‌ها</h3>
            </div>
            <div class="aisp-card-body">
                <?php
                $modules = [
                    ['chatbot_enabled',      '🤖 چت‌بات',       'aisp-chatbot'],
                    ['image_gen_enabled',    '🎨 تولید تصویر',  'aisp-image-gen'],
                    ['gpt_builder_enabled',  '🏗️ GPT Builder',  'aisp-gpt-builder'],
                    ['code_editor_enabled',  '💻 ویرایشگر کد', 'aisp-code-editor'],
                ];
                foreach ($modules as [$key, $label, $page]): ?>
                <div class="aisp-module-status-item">
                    <span><?php echo $label; ?></span>
                    <div class="aisp-module-actions">
                        <span class="aisp-badge <?php echo aisp_get_option($key, 1) ? 'success' : 'error'; ?>">
                            <?php echo aisp_get_option($key, 1) ? 'فعال' : 'غیرفعال'; ?>
                        </span>
                        <a href="<?php echo admin_url('admin.php?page=' . $page); ?>"
                           class="aisp-btn-small aisp-btn-ghost">تنظیم</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- پاکسازی خودکار -->
        <div class="aisp-card">
            <div class="aisp-card-header">
                <h3>🗑️ پاکسازی خودکار</h3>
            </div>
            <div class="aisp-card-body">
                <div class="aisp-cleanup-info">
                    <div class="aisp-cleanup-item">
                        <div>
                            <strong>پیام‌های چت</strong>
                            <p>هر <?php echo aisp_get_option('cleanup_messages_days', 14); ?> روز</p>
                        </div>
                        <?php if ($last_cleanup_msg): ?>
                        <small>آخرین: <?php echo esc_html($last_cleanup_msg['date']); ?></small>
                        <?php else: ?>
                        <small>هنوز اجرا نشده</small>
                        <?php endif; ?>
                    </div>

                    <div class="aisp-cleanup-item">
                        <div>
                            <strong>تصاویر</strong>
                            <p>هر <?php echo aisp_get_option('cleanup_images_days', 3); ?> روز</p>
                        </div>
                        <?php if ($last_cleanup_img): ?>
                        <small>آخرین: <?php echo esc_html($last_cleanup_img['date']); ?></small>
                        <?php else: ?>
                        <small>هنوز اجرا نشده</small>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="aisp-btn-small aisp-btn-outline aisp-btn-full"
                        id="aisp-manual-cleanup">
                    🗑️ پاکسازی دستی
                </button>
            </div>
        </div>

        <!-- شورت‌کدها -->
        <div class="aisp-card">
            <div class="aisp-card-header">
                <h3>📋 شورت‌کدها</h3>
            </div>
            <div class="aisp-card-body">
                <?php
                $shortcodes = [
                    ['[aisp_chatbot]',      'چت‌بات هوشمند'],
                    ['[aisp_image_gen]',    'تولید تصویر'],
                    ['[aisp_gpt_builder]',  'GPT Builder'],
                    ['[aisp_code_editor]',  'ویرایشگر کد'],
                ];
                foreach ($shortcodes as [$code, $desc]): ?>
                <div class="aisp-shortcode-item">
                    <code class="aisp-code-tag"><?php echo esc_html($code); ?></code>
                    <span><?php echo esc_html($desc); ?></span>
                    <button class="aisp-copy-btn" data-copy="<?php echo esc_attr($code); ?>"
                            title="کپی">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div><!-- /.aisp-dashboard-grid -->

</div>
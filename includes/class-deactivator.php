<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس غیرفعال‌سازی افزونه
 */
class AISP_Deactivator {

    public static function deactivate(): void {
        // حذف Cron Jobs
        wp_clear_scheduled_hook('aisp_cleanup_messages');
        wp_clear_scheduled_hook('aisp_cleanup_images');
        wp_clear_scheduled_hook('aisp_cleanup_otp');

        // flush rewrite rules
        flush_rewrite_rules();

        // لاگ غیرفعال‌سازی
        error_log('AI Suite Pro deactivated at ' . current_time('mysql'));
    }
}
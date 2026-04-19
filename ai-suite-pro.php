<?php
/**
 * Plugin Name: AI Suite Pro
 * Plugin URI: https://your-domain.com
 * Description: مجموعه ابزارهای هوش مصنوعی با سیستم اشتراک و مدیریت کردیت
 * Version: 1.0.1
 * Author: Omid Vakili
 * Author URI: https://omidvakili.com
 * Text Domain: ai-suite-pro
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// ثابت‌های افزونه
define('AISP_VERSION', '1.0.0');
define('AISP_PLUGIN_FILE', __FILE__);
define('AISP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AISP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AISP_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('AISP_DB_VERSION', '1.0.0');

// نام جداول دیتابیس
define('AISP_TABLE_USER_META', 'aisp_user_meta');
define('AISP_TABLE_CONVERSATIONS', 'aisp_conversations');
define('AISP_TABLE_MESSAGES', 'aisp_messages');
define('AISP_TABLE_IMAGES', 'aisp_images');
define('AISP_TABLE_CUSTOM_GPTS', 'aisp_custom_gpts');
define('AISP_TABLE_CODE_SESSIONS', 'aisp_code_sessions');
define('AISP_TABLE_CREDIT_TRANSACTIONS', 'aisp_credit_transactions');
define('AISP_TABLE_OTP_LOGS', 'aisp_otp_logs');

// === بروزرسانی خودکار از GitHub (Plugin Update Checker) ===
if ( ! class_exists('YahnisElsts\PluginUpdateChecker\v5\PucFactory') ) {
    require_once AISP_PLUGIN_DIR . 'includes/plugin-update-checker/plugin-update-checker.php';
}

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$aisp_update_checker = PucFactory::buildUpdateChecker(
    'https://github.com/omidvkl/ai-suite-pro/',   
    __FILE__,
    'ai-suite-pro'
);

// فقط از شاخه main استفاده کن (پیشنهادی)
$aisp_update_checker->setBranch('main');

/**
 * کلاس اصلی افزونه
 */
final class AI_Suite_Pro {

    /**
     * نمونه Singleton
     */
    private static ?AI_Suite_Pro $instance = null;

    /**
     * دریافت نمونه یکتا
     */
    public static function get_instance(): AI_Suite_Pro {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * سازنده
     */
    private function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_ajax_hooks();
    }

    /**
     * بارگذاری وابستگی‌ها
     */
    private function load_dependencies(): void {

        // هسته
        require_once AISP_PLUGIN_DIR . 'includes/class-database.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-activator.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-deactivator.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-auth.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-credits.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-api-handler.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-scheduler.php';
        require_once AISP_PLUGIN_DIR . 'includes/class-woocommerce.php';
        require_once AISP_PLUGIN_DIR . 'public/class-shortcodes-extra.php';

        // ادمین
        if (is_admin()) {
            require_once AISP_PLUGIN_DIR . 'admin/class-admin.php';
        }

        // فرانت‌اند
        require_once AISP_PLUGIN_DIR . 'public/class-shortcodes.php';
        require_once AISP_PLUGIN_DIR . 'public/class-ajax.php';
    }

    /**
     * تنظیم زبان
     */
    private function set_locale(): void {
        add_action('plugins_loaded', function() {
            load_plugin_textdomain(
                'ai-suite-pro',
                false,
                dirname(AISP_PLUGIN_BASENAME) . '/languages/'
            );
        });
    }

    /**
     * هوک‌های پنل ادمین
     */
    private function define_admin_hooks(): void {
        if (!is_admin()) return;

        $admin = new AISP_Admin();
        add_action('admin_menu', [$admin, 'add_admin_menu']);
        add_action('admin_init', [$admin, 'register_settings']);
        add_action('admin_enqueue_scripts', [$admin, 'enqueue_assets']);
    }

    /**
     * هوک‌های فرانت‌اند
     */
    private function define_public_hooks(): void {
        $shortcodes = new AISP_Shortcodes();
        add_action('init', [$shortcodes, 'register_shortcodes']);
        add_action('wp_enqueue_scripts', [$shortcodes, 'enqueue_assets']);
        $extra = new AISP_Shortcodes_Extra();

        // ووکامرس
        $woo = new AISP_WooCommerce();
        add_action('woocommerce_order_status_completed', [$woo, 'handle_order_completed']);
        add_action('woocommerce_subscription_status_active', [$woo, 'handle_subscription_active']);
    }

    /**
     * هوک‌های Ajax
     */
    private function define_ajax_hooks(): void {
        $ajax = new AISP_Ajax();

        $ajax_actions = [
            'aisp_send_otp',
            'aisp_verify_otp',
            'aisp_logout',
            'aisp_send_message',
            'aisp_generate_image',
            'aisp_save_gpt',
            'aisp_run_gpt',
            'aisp_analyze_code',
            'aisp_get_conversations',
            'aisp_get_messages',
            'aisp_delete_conversation',
            'aisp_get_user_images',
            'aisp_delete_image',
            'aisp_get_user_gpts',
            'aisp_delete_gpt',
            'aisp_get_credit_info',
        ];

        foreach ($ajax_actions as $action) {
            // برای کاربران لاگین‌شده
            add_action("wp_ajax_{$action}", [$ajax, $action]);
            // برای کاربران لاگین‌نشده (فقط OTP)
            if (in_array($action, ['aisp_send_otp', 'aisp_verify_otp'])) {
                add_action("wp_ajax_nopriv_{$action}", [$ajax, $action]);
            }
        }
    }

    /**
     * متد اجرا
     */
    public function run(): void {
        // Scheduler
        $scheduler = new AISP_Scheduler();
        add_action('aisp_cleanup_messages', [$scheduler, 'cleanup_old_messages']);
        add_action('aisp_cleanup_images', [$scheduler, 'cleanup_old_images']);
        add_action('aisp_cleanup_otp', [$scheduler, 'cleanup_expired_otp']);
    }
}

/**
 * فعال‌سازی افزونه
 */
function aisp_activate(): void {
    require_once AISP_PLUGIN_DIR . 'includes/class-activator.php';
    AISP_Activator::activate();
}
register_activation_hook(__FILE__, 'aisp_activate');

/**
 * غیرفعال‌سازی افزونه
 */
function aisp_deactivate(): void {
    require_once AISP_PLUGIN_DIR . 'includes/class-deactivator.php';
    AISP_Deactivator::deactivate();
}
register_deactivation_hook(__FILE__, 'aisp_deactivate');

/**
 * راه‌اندازی افزونه
 */
function aisp_init(): void {
    $plugin = AI_Suite_Pro::get_instance();
    $plugin->run();
}
add_action('plugins_loaded', 'aisp_init');

/**
 * تابع کمکی - دریافت تنظیم
 */
function aisp_get_option(string $key, mixed $default = ''): mixed {
    $options = get_option('aisp_settings', []);
    return $options[$key] ?? $default;
}

/**
 * تابع کمکی - ذخیره تنظیم
 */
function aisp_update_option(string $key, mixed $value): void {
    $options = get_option('aisp_settings', []);
    $options[$key] = $value;
    update_option('aisp_settings', $options);
}

/**
 * تابع کمکی - دریافت نام جدول با پیشوند
 */
function aisp_table(string $table_name): string {
    global $wpdb;
    return $wpdb->prefix . $table_name;
}
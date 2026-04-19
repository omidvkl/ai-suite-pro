<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس فعال‌سازی افزونه و ساخت جداول دیتابیس
 */
class AISP_Activator {

    /**
     * اجرا هنگام فعال‌سازی
     */
    public static function activate(): void {
        self::create_tables();
        self::insert_default_options();
        self::schedule_cron_jobs();
        self::create_upload_directory();

        // ذخیره نسخه دیتابیس
        update_option('aisp_db_version', AISP_DB_VERSION);
        update_option('aisp_version', AISP_VERSION);

        // flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * ساخت جداول دیتابیس
     */
    private static function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // لود dbDelta
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // =============================================
        // جدول 1: متای کاربران (اطلاعات اضافه)
        // =============================================
        $sql_user_meta = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_user_meta` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `mobile` varchar(15) NOT NULL,
            `otp_code` varchar(10) DEFAULT NULL,
            `otp_expires` datetime DEFAULT NULL,
            `credits_remaining` int(11) NOT NULL DEFAULT 0,
            `plan_id` int(11) DEFAULT NULL COMMENT 'ID محصول ووکامرس',
            `plan_name` varchar(100) DEFAULT NULL,
            `plan_expires` datetime DEFAULT NULL,
            `total_credits_used` bigint(20) NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `user_id` (`user_id`),
            UNIQUE KEY `mobile` (`mobile`),
            KEY `plan_id` (`plan_id`),
            KEY `plan_expires` (`plan_expires`)
        ) $charset_collate;";

        // =============================================
        // جدول 2: مکالمات چت‌بات
        // =============================================
        $sql_conversations = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_conversations` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `session_id` varchar(64) NOT NULL,
            `title` varchar(255) DEFAULT 'مکالمه جدید',
            `model_used` varchar(100) DEFAULT NULL,
            `total_messages` int(11) NOT NULL DEFAULT 0,
            `total_credits` int(11) NOT NULL DEFAULT 0,
            `is_archived` tinyint(1) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `session_id` (`session_id`),
            KEY `user_id` (`user_id`),
            KEY `created_at` (`created_at`)
        ) $charset_collate;";

        // =============================================
        // جدول 3: پیام‌های چت‌بات
        // =============================================
        $sql_messages = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_messages` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `conversation_id` bigint(20) UNSIGNED NOT NULL,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `role` enum('user','assistant','system') NOT NULL DEFAULT 'user',
            `content` longtext NOT NULL,
            `credits_used` int(11) NOT NULL DEFAULT 0,
            `model_used` varchar(100) DEFAULT NULL,
            `tokens_used` int(11) DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `conversation_id` (`conversation_id`),
            KEY `user_id` (`user_id`),
            KEY `created_at` (`created_at`)
        ) $charset_collate;";

        // =============================================
        // جدول 4: تصاویر تولید شده
        // =============================================
        $sql_images = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_images` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `prompt` text NOT NULL,
            `negative_prompt` text DEFAULT NULL,
            `image_url` varchar(500) DEFAULT NULL,
            `image_path` varchar(500) DEFAULT NULL,
            `image_filename` varchar(255) DEFAULT NULL,
            `model_used` varchar(100) DEFAULT NULL,
            `size` varchar(20) DEFAULT '1024x1024',
            `quality` varchar(20) DEFAULT 'standard',
            `credits_used` int(11) NOT NULL DEFAULT 0,
            `status` enum('pending','completed','failed') NOT NULL DEFAULT 'pending',
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `created_at` (`created_at`),
            KEY `status` (`status`)
        ) $charset_collate;";

        // =============================================
        // جدول 5: GPT های سفارشی
        // =============================================
        $sql_custom_gpts = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_custom_gpts` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `name` varchar(100) NOT NULL,
            `description` text DEFAULT NULL,
            `avatar_url` varchar(500) DEFAULT NULL,
            `system_prompt` longtext NOT NULL,
            `model` varchar(100) DEFAULT 'gapgpt-qwen-3.5',
            `temperature` decimal(3,2) NOT NULL DEFAULT 0.70,
            `max_tokens` int(11) NOT NULL DEFAULT 2000,
            `is_public` tinyint(1) NOT NULL DEFAULT 0,
            `share_token` varchar(64) DEFAULT NULL,
            `usage_count` int(11) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `is_public` (`is_public`),
            KEY `share_token` (`share_token`)
        ) $charset_collate;";

        // =============================================
        // جدول 6: سشن‌های کدنویسی
        // =============================================
        $sql_code_sessions = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_code_sessions` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `title` varchar(255) DEFAULT 'کد بدون عنوان',
            `language` varchar(50) DEFAULT 'javascript',
            `code_content` longtext DEFAULT NULL,
            `ai_response` longtext DEFAULT NULL,
            `action_type` enum('generate','explain','fix','optimize','review') DEFAULT 'generate',
            `credits_used` int(11) NOT NULL DEFAULT 0,
            `model_used` varchar(100) DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `language` (`language`),
            KEY `created_at` (`created_at`)
        ) $charset_collate;";

        // =============================================
        // جدول 7: تراکنش‌های کردیت
        // =============================================
        $sql_credit_transactions = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_credit_transactions` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) UNSIGNED NOT NULL,
            `amount` int(11) NOT NULL COMMENT 'مثبت=افزودن، منفی=کسر',
            `type` enum('add','deduct','refund','expire','admin') NOT NULL DEFAULT 'add',
            `service` enum('chatbot','image','gpt_builder','code','purchase','manual','other') DEFAULT 'other',
            `description` varchar(500) DEFAULT NULL,
            `reference_id` varchar(100) DEFAULT NULL COMMENT 'شناسه سفارش یا پیام',
            `balance_after` int(11) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `type` (`type`),
            KEY `service` (`service`),
            KEY `created_at` (`created_at`)
        ) $charset_collate;";

        // =============================================
        // جدول 8: لاگ OTP
        // =============================================
        $sql_otp_logs = "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}aisp_otp_logs` (
            `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `mobile` varchar(15) NOT NULL,
            `otp_code` varchar(10) NOT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `user_agent` varchar(255) DEFAULT NULL,
            `expires_at` datetime NOT NULL,
            `is_used` tinyint(1) NOT NULL DEFAULT 0,
            `used_at` datetime DEFAULT NULL,
            `attempts` tinyint(3) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `mobile` (`mobile`),
            KEY `expires_at` (`expires_at`),
            KEY `is_used` (`is_used`)
        ) $charset_collate;";

        // اجرای همه SQL ها
        dbDelta($sql_user_meta);
        dbDelta($sql_conversations);
        dbDelta($sql_messages);
        dbDelta($sql_images);
        dbDelta($sql_custom_gpts);
        dbDelta($sql_code_sessions);
        dbDelta($sql_credit_transactions);
        dbDelta($sql_otp_logs);

        // لاگ خطاهای احتمالی
        if (!empty($wpdb->last_error)) {
            error_log('AISP DB Error: ' . $wpdb->last_error);
        }
    }

    /**
     * درج تنظیمات پیش‌فرض
     */
    private static function insert_default_options(): void {

        $default_settings = [

            // --- API ---
            'api_provider'          => 'gapgpt',
            'gapgpt_api_key'        => '',
            'gapgpt_base_url'       => 'https://api.gapgpt.app/v1',
            'openrouter_api_key'    => '',
            'openrouter_base_url'   => 'https://openrouter.ai/api/v1',

            // --- مدل‌های پیش‌فرض ---
            'default_chat_model'    => 'gapgpt-qwen-3.5',
            'default_image_model'   => 'dall-e-3',
            'default_code_model'    => 'gapgpt-qwen-3.5',

            // --- کردیت هر سرویس ---
            'credits_chatbot'       => 2,
            'credits_image'         => 15,
            'credits_gpt_builder'   => 3,
            'credits_code_generate' => 5,
            'credits_code_fix'      => 3,
            'credits_code_explain'  => 2,
            'credits_code_optimize' => 4,
            'credits_code_review'   => 3,

            // --- پلن‌ها ---
            'plans' => [
                [
                    'id'            => 0,
                    'woo_product_id'=> 0,
                    'name'          => 'برنزی',
                    'slug'          => 'bronze',
                    'credits'       => 500,
                    'price'         => 49000,
                    'features'      => ['chatbot', 'code'],
                    'chat_models'   => ['gapgpt-qwen-3.5'],
                    'max_gpts'      => 1,
                    'color'         => '#CD7F32',
                ],
                [
                    'id'            => 0,
                    'woo_product_id'=> 0,
                    'name'          => 'نقره‌ای',
                    'slug'          => 'silver',
                    'credits'       => 2500,
                    'price'         => 179000,
                    'features'      => ['chatbot', 'code', 'image', 'gpt_builder'],
                    'chat_models'   => ['gapgpt-qwen-3.5', 'gpt-3.5-turbo'],
                    'max_gpts'      => 5,
                    'color'         => '#C0C0C0',
                ],
                [
                    'id'            => 0,
                    'woo_product_id'=> 0,
                    'name'          => 'طلایی',
                    'slug'          => 'gold',
                    'credits'       => 8000,
                    'price'         => 449000,
                    'features'      => ['chatbot', 'code', 'image', 'gpt_builder'],
                    'chat_models'   => ['gapgpt-qwen-3.5', 'gpt-4', 'gpt-3.5-turbo', 'claude-3-opus'],
                    'max_gpts'      => 20,
                    'color'         => '#FFD700',
                ],
            ],

            // --- SMS ---
            'sms_provider'          => 'none',
            'sms_api_key'           => '',
            'sms_sender'            => '',
            'otp_expiry_minutes'    => 5,
            'otp_length'            => 6,
            'otp_max_attempts'      => 3,

            // --- ظاهری ---
            'primary_color'         => '#6366f1',
            'secondary_color'       => '#8b5cf6',
            'font_family'           => 'Vazirmatn',
            'border_radius'         => '12',
            'direction'             => 'rtl',

            // --- پیام‌ها ---
            'msg_login_title'           => 'ورود به سیستم',
            'msg_login_subtitle'        => 'برای استفاده از ابزارهای هوش مصنوعی وارد شوید',
            'msg_register_title'        => 'ثبت‌نام رایگان',
            'msg_upgrade_title'         => '🚀 قدرت هوش مصنوعی در دستان شما',
            'msg_upgrade_subtitle'      => 'برای استفاده از این ابزار، یک پلن مناسب انتخاب کنید',
            'msg_upgrade_btn'           => 'مشاهده پلن‌ها و خرید',
            'msg_no_credit_title'       => '💳 کردیت شما به پایان رسیده',
            'msg_no_credit_subtitle'    => 'برای ادامه استفاده، کردیت خریداری کنید',
            'msg_no_credit_btn'         => 'خرید کردیت',
            'msg_otp_text'              => 'کد تایید شما: {otp}',

            // --- چت‌بات ---
            'chatbot_enabled'           => 1,
            'chatbot_system_prompt'     => 'شما یک دستیار هوشمند هستید که به زبان فارسی پاسخ می‌دهید.',
            'chatbot_max_tokens'        => 2000,
            'chatbot_temperature'       => 0.7,
            'chatbot_context_messages'  => 10,
            'chatbot_placeholder'       => 'پیام خود را بنویسید...',
            'chatbot_welcome_message'   => 'سلام! چطور می‌تونم کمکتون کنم؟ 🤖',

            // --- تولید تصویر ---
            'image_gen_enabled'         => 1,
            'image_sizes'               => ['256x256', '512x512', '1024x1024', '1792x1024', '1024x1792'],
            'image_qualities'           => ['standard', 'hd'],
            'image_default_size'        => '1024x1024',
            'image_default_quality'     => 'standard',
            'image_max_per_day'         => 20,

            // --- ویرایشگر کد ---
            'code_editor_enabled'       => 1,
            'code_editor_theme'         => 'dracula',
            'code_supported_languages'  => [
                'javascript', 'python', 'php', 'html', 'css',
                'java', 'csharp', 'cpp', 'ruby', 'go',
                'rust', 'typescript', 'sql', 'bash', 'kotlin',
                'swift', 'dart', 'r', 'matlab', 'scala'
            ],

            // --- GPT Builder ---
            'gpt_builder_enabled'       => 1,

            // --- پاکسازی ---
            'cleanup_messages_days'     => 14,
            'cleanup_images_days'       => 3,

            // --- امنیت ---
            'max_requests_per_hour'     => 100,
            'enable_rate_limiting'      => 1,
        ];

        // فقط اگر قبلاً ذخیره نشده باشد
        if (!get_option('aisp_settings')) {
            add_option('aisp_settings', $default_settings);
        }
    }

    /**
     * زمان‌بندی Cron Jobs
     */
    private static function schedule_cron_jobs(): void {

        // پاکسازی پیام‌های قدیمی - هر روز
        if (!wp_next_scheduled('aisp_cleanup_messages')) {
            wp_schedule_event(time(), 'daily', 'aisp_cleanup_messages');
        }

        // پاکسازی تصاویر قدیمی - هر 12 ساعت
        if (!wp_next_scheduled('aisp_cleanup_images')) {
            wp_schedule_event(time(), 'twicedaily', 'aisp_cleanup_images');
        }

        // پاکسازی OTP های منقضی - هر ساعت
        if (!wp_next_scheduled('aisp_cleanup_otp')) {
            wp_schedule_event(time(), 'hourly', 'aisp_cleanup_otp');
        }
    }

    /**
     * ساخت پوشه آپلود
     */
    private static function create_upload_directory(): void {
        $upload_dir = wp_upload_dir();
        $aisp_dir = $upload_dir['basedir'] . '/ai-suite-pro/images';

        if (!file_exists($aisp_dir)) {
            wp_mkdir_p($aisp_dir);
        }

        // فایل htaccess برای امنیت
        $htaccess_file = $upload_dir['basedir'] . '/ai-suite-pro/.htaccess';
        if (!file_exists($htaccess_file)) {
            file_put_contents($htaccess_file, "Options -Indexes\n");
        }

        // فایل index.php خالی
        $index_file = $upload_dir['basedir'] . '/ai-suite-pro/index.php';
        if (!file_exists($index_file)) {
            file_put_contents($index_file, "<?php // Silence is golden\n");
        }
    }
}
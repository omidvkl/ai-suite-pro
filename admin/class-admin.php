<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس اصلی پنل ادمین
 */
class AISP_Admin {

    public function __construct() {}

    /**
     * افزودن منوی ادمین
     */
    public function add_admin_menu(): void {

        // منوی اصلی
        add_menu_page(
            'AI Suite Pro',
            'AI Suite Pro',
            'manage_options',
            'ai-suite-pro',
            [$this, 'render_dashboard'],
            $this->get_menu_icon(),
            30
        );

        // زیرمنوها
        $submenus = [
            ['ai-suite-pro',         'داشبورد',            'render_dashboard'],
            ['aisp-chatbot',         '🤖 چت‌بات',          'render_chatbot'],
            ['aisp-image-gen',       '🎨 تولید تصویر',     'render_image_gen'],
            ['aisp-gpt-builder',     '🏗️ GPT Builder',     'render_gpt_builder'],
            ['aisp-code-editor',     '💻 ویرایشگر کد',    'render_code_editor'],
            ['aisp-credits',         '💳 کردیت‌ها',        'render_credits'],
            ['aisp-plans',           '📦 پلن‌ها',          'render_plans'],
            ['aisp-users',           '👥 کاربران',         'render_users'],
            ['aisp-api',             '🔑 تنظیمات API',     'render_api'],
            ['aisp-messages',        '✉️ متن‌ها',          'render_messages'],
            ['aisp-appearance',      '🎨 ظاهر',            'render_appearance'],
        ];

        foreach ($submenus as [$slug, $title, $callback]) {
            add_submenu_page(
                'ai-suite-pro',
                $title . ' - AI Suite Pro',
                $title,
                'manage_options',
                $slug,
                [$this, $callback]
            );
        }
    }

    /**
     * ثبت تنظیمات
     */
    public function register_settings(): void {
        register_setting('aisp_settings_group', 'aisp_settings', [
            'sanitize_callback' => [$this, 'sanitize_settings'],
        ]);
    }

    /**
     * sanitize تنظیمات
     */
    public function sanitize_settings(array $input): array {
        $clean = [];

        // رشته‌های ساده
        $string_fields = [
            'api_provider', 'gapgpt_api_key', 'gapgpt_base_url',
            'openrouter_api_key', 'openrouter_base_url',
            'default_chat_model', 'default_image_model', 'default_code_model',
            'sms_provider', 'sms_api_key', 'sms_sender', 'sms_password',
            'sms_username', 'sms_kavenegar_template',
            'primary_color', 'secondary_color', 'font_family', 'direction',
            'msg_login_title', 'msg_login_subtitle', 'msg_register_title',
            'msg_upgrade_title', 'msg_upgrade_subtitle', 'msg_upgrade_btn',
            'msg_no_credit_title', 'msg_no_credit_subtitle', 'msg_no_credit_btn',
            'msg_otp_text', 'chatbot_placeholder', 'chatbot_welcome_message',
            'code_editor_theme', 'image_default_size', 'image_default_quality',
        ];

        foreach ($string_fields as $field) {
            $clean[$field] = sanitize_text_field($input[$field] ?? '');
        }

        // Textarea
        $textarea_fields = ['chatbot_system_prompt'];
        foreach ($textarea_fields as $field) {
            $clean[$field] = sanitize_textarea_field($input[$field] ?? '');
        }

        // اعداد صحیح
        $int_fields = [
            'credits_chatbot', 'credits_image', 'credits_gpt_builder',
            'credits_code_generate', 'credits_code_fix', 'credits_code_explain',
            'credits_code_optimize', 'credits_code_review',
            'otp_expiry_minutes', 'otp_length', 'otp_max_attempts',
            'chatbot_max_tokens', 'chatbot_context_messages',
            'cleanup_messages_days', 'cleanup_images_days',
            'border_radius', 'image_max_per_day', 'max_requests_per_hour',
        ];

        foreach ($int_fields as $field) {
            $clean[$field] = (int)($input[$field] ?? 0);
        }

        // اعداد اعشاری
        $clean['chatbot_temperature'] = (float)($input['chatbot_temperature'] ?? 0.7);

        // Boolean
        $bool_fields = [
            'chatbot_enabled', 'image_gen_enabled', 'gpt_builder_enabled',
            'code_editor_enabled', 'enable_rate_limiting',
        ];
        foreach ($bool_fields as $field) {
            $clean[$field] = isset($input[$field]) ? 1 : 0;
        }

        // آرایه‌ها
        if (isset($input['plans']) && is_array($input['plans'])) {
            $clean['plans'] = $this->sanitize_plans($input['plans']);
        } else {
            $clean['plans'] = aisp_get_option('plans', []);
        }

        if (isset($input['image_sizes']) && is_array($input['image_sizes'])) {
            $clean['image_sizes'] = array_map('sanitize_text_field', $input['image_sizes']);
        }

        if (isset($input['code_supported_languages']) && is_array($input['code_supported_languages'])) {
            $clean['code_supported_languages'] = array_map(
                'sanitize_text_field',
                $input['code_supported_languages']
            );
        }

        return $clean;
    }

    /**
     * sanitize پلن‌ها
     */
    private function sanitize_plans(array $plans): array {
        $clean = [];
        foreach ($plans as $plan) {
            $clean[] = [
                'woo_product_id' => (int)($plan['woo_product_id'] ?? 0),
                'name'           => sanitize_text_field($plan['name'] ?? ''),
                'slug'           => sanitize_key($plan['slug'] ?? ''),
                'credits'        => (int)($plan['credits'] ?? 0),
                'price'          => (int)($plan['price'] ?? 0),
                'features'       => array_map('sanitize_key', (array)($plan['features'] ?? [])),
                'chat_models'    => array_map('sanitize_text_field', (array)($plan['chat_models'] ?? [])),
                'max_gpts'       => (int)($plan['max_gpts'] ?? 1),
                'color'          => sanitize_hex_color($plan['color'] ?? '#6366f1'),
            ];
        }
        return $clean;
    }

    /**
     * لود Asset های ادمین
     */
    public function enqueue_assets(string $hook): void {

        // فقط در صفحات افزونه
        if (!str_contains($hook, 'ai-suite-pro') &&
            !str_contains($hook, 'aisp-')) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'aisp-admin',
            AISP_PLUGIN_URL . 'admin/assets/css/admin-style.css',
            [],
            AISP_VERSION
        );

        // Select2
        wp_enqueue_style('select2',
            'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
            [], '4.1.0'
        );

        // JS
        wp_enqueue_script('select2',
            'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
            ['jquery'], '4.1.0', true
        );

        wp_enqueue_script(
            'aisp-admin',
            AISP_PLUGIN_URL . 'admin/assets/js/admin-script.js',
            ['jquery', 'select2'],
            AISP_VERSION,
            true
        );

        wp_localize_script('aisp-admin', 'aisp_admin', [
            'ajax_url'   => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce('aisp_admin_nonce'),
            'plugin_url' => AISP_PLUGIN_URL,
            'strings'    => [
                'confirm_delete'  => 'آیا مطمئن هستید؟',
                'saving'          => 'در حال ذخیره...',
                'saved'           => 'ذخیره شد!',
                'error'           => 'خطایی رخ داد',
                'credits_added'   => 'کردیت اضافه شد',
                'credits_deducted'=> 'کردیت کسر شد',
            ],
        ]);
    }

    // ==========================================
    // PAGE RENDERERS
    // ==========================================

    public function render_dashboard(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-dashboard.php';
    }

    public function render_chatbot(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-chatbot.php';
    }

    public function render_image_gen(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-image-gen.php';
    }

    public function render_gpt_builder(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-gpt-builder.php';
    }

    public function render_code_editor(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-code-editor.php';
    }

    public function render_credits(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-credits.php';
    }

    public function render_plans(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-plans.php';
    }

    public function render_users(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-users.php';
    }

    public function render_api(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-api.php';
    }

    public function render_messages(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-messages.php';
    }

    public function render_appearance(): void {
        require_once AISP_PLUGIN_DIR . 'admin/pages/page-appearance.php';
    }

    /**
     * آیکون SVG منو
     */
    private function get_menu_icon(): string {
        return 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/>
                <path d="M8 12h8M8 8h5M8 16h6"/>
            </svg>'
        );
    }

    /**
     * Helper: رندر هدر صفحه
     */
    public static function render_page_header(
        string $title,
        string $subtitle = '',
        string $icon = '⚙️'
    ): void { ?>
        <div class="aisp-page-header">
            <div class="aisp-page-header-content">
                <span class="aisp-page-icon"><?php echo $icon; ?></span>
                <div>
                    <h1><?php echo esc_html($title); ?></h1>
                    <?php if ($subtitle): ?>
                        <p><?php echo esc_html($subtitle); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="aisp-page-header-badge">
                <span>v<?php echo AISP_VERSION; ?></span>
            </div>
        </div>
    <?php }

    /**
     * Helper: رندر notice
     */
    public static function render_notice(
        string $message,
        string $type = 'success'
    ): void { ?>
        <div class="aisp-notice aisp-notice-<?php echo esc_attr($type); ?>">
            <?php echo esc_html($message); ?>
        </div>
    <?php }
}
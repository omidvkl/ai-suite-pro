<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس ثبت و رندر شورت‌کدها
 */
class AISP_Shortcodes {

    private AISP_Auth $auth;

    public function __construct() {
        $this->auth = new AISP_Auth();
    }

    /**
     * ثبت شورت‌کدها
     */
    public function register_shortcodes(): void {
        add_shortcode('aisp_chatbot',     [$this, 'render_chatbot']);
        add_shortcode('aisp_image_gen',   [$this, 'render_image_gen']);
        add_shortcode('aisp_gpt_builder', [$this, 'render_gpt_builder']);
        add_shortcode('aisp_code_editor', [$this, 'render_code_editor']);
        add_shortcode('aisp_login_btn',    [$this, 'render_login_btn']);
        add_shortcode('aisp_credit_badge', [$this, 'render_credit_badge']);
        
        // هوک Ajax برای ادمین (در اینجا ثبت می‌کنیم)
        add_action('wp_ajax_aisp_admin_test_api',       [new AISP_Ajax(), 'aisp_admin_test_api']);
        add_action('wp_ajax_aisp_admin_manage_credits', [new AISP_Ajax(), 'aisp_admin_manage_credits']);
        add_action('wp_ajax_aisp_admin_manual_cleanup', [new AISP_Ajax(), 'aisp_admin_manual_cleanup']);
    }

    /**
     * لود Asset ها
     */
    public function enqueue_assets(): void {
        if (!$this->page_has_aisp_shortcode()) return;

        $status = $this->auth->get_current_user_status();

        // فونت وزیرمتن
        wp_enqueue_style(
            'vazirmatn',
            'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
            [], null
        );

        // CSS اصلی
        wp_enqueue_style(
            'aisp-main',
            AISP_PLUGIN_URL . 'public/assets/css/main.css',
            ['vazirmatn'],
            AISP_VERSION
        );

        // CSS Auth
        wp_enqueue_style(
            'aisp-auth',
            AISP_PLUGIN_URL . 'public/assets/css/auth.css',
            ['aisp-main'],
            AISP_VERSION
        );

        // jQuery (وردپرس دارد)
        wp_enqueue_script('jquery');

        // JS اصلی
        wp_enqueue_script(
            'aisp-main',
            AISP_PLUGIN_URL . 'public/assets/js/main.js',
            ['jquery'],
            AISP_VERSION,
            true
        );

        // Marked.js برای Markdown
        wp_enqueue_script(
            'marked',
            'https://cdn.jsdelivr.net/npm/marked@9.1.6/marked.min.js',
            [],
            '9.1.6',
            true
        );

        // Highlight.js برای کدنویسی
        wp_enqueue_style(
            'highlight-css',
            'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css',
            [], '11.9.0'
        );
        wp_enqueue_script(
            'highlight-js',
            'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js',
            [],
            '11.9.0',
            true
        );

        // متغیرهای JS
        wp_localize_script('aisp-main', 'aisp_vars', [
            'ajax_url'       => admin_url('admin-ajax.php'),
            'nonce'          => wp_create_nonce('aisp_nonce'),
            'is_logged_in'   => $status['logged_in'],
            'has_plan'       => $status['has_plan'],
            'credits'        => $status['credits'],
            'user_id'        => $status['user_id'],
            'plan_name'      => $status['plan_name'] ?? '',
            'plans_url'      => (new AISP_WooCommerce())->get_plans_page_url(),
            'plugin_url'     => AISP_PLUGIN_URL,
            'primary_color'  => aisp_get_option('primary_color', '#6366f1'),
            'strings' => [
                'sending'         => 'در حال ارسال...',
                'generating'      => 'در حال تولید...',
                'analyzing'       => 'در حال آنالیز...',
                'error'           => 'خطایی رخ داد',
                'copied'          => 'کپی شد!',
                'delete_confirm'  => 'آیا مطمئن هستید؟',
                'upgrade_title'   => aisp_get_option('msg_upgrade_title', '🚀 قدرت هوش مصنوعی'),
                'upgrade_subtitle'=> aisp_get_option('msg_upgrade_subtitle', 'یک پلن انتخاب کنید'),
                'upgrade_btn'     => aisp_get_option('msg_upgrade_btn', 'مشاهده پلن‌ها'),
                'no_credit_title' => aisp_get_option('msg_no_credit_title', '💳 کردیت ناکافی'),
                'no_credit_btn'   => aisp_get_option('msg_no_credit_btn', 'خرید کردیت'),
                'welcome_msg'     => aisp_get_option('chatbot_welcome_message', 'سلام! چطور می‌تونم کمکتون کنم؟ 🤖'),
                'placeholder'     => aisp_get_option('chatbot_placeholder', 'پیام خود را بنویسید...'),
            ],
            'models'         => $this->get_available_models($status),
            'image_sizes'    => aisp_get_option('image_sizes', ['1024x1024']),
            'code_languages' => aisp_get_option('code_supported_languages', ['javascript', 'python', 'php']),
        ]);
    }

    /**
     * دریافت مدل‌های مجاز برای کاربر
     */
    private function get_available_models(array $status): array {
        if (!$status['has_plan'] || empty($status['plan_id'])) {
            return [aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5')];
        }

        $auth      = new AISP_Auth();
        $plan_info = $auth->get_plan_info($status['plan_id']);

        return $plan_info['chat_models'] ?? [aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5')];
    }

    // ==========================================
    // SHORTCODE RENDERERS
    // ==========================================

    /**
     * رندر چت‌بات
     */
    public function render_chatbot(array $atts = []): string {
        if (!(int)aisp_get_option('chatbot_enabled', 1)) {
            return '<p class="aisp-disabled">چت‌بات غیرفعال است</p>';
        }

        $status = $this->auth->get_current_user_status();
        ob_start();

        if (!$status['logged_in']) {
            include AISP_PLUGIN_DIR . 'public/templates/auth/login.php';
        } elseif (!$status['has_plan']) {
            include AISP_PLUGIN_DIR . 'public/templates/chatbot/upgrade-prompt.php';
        } else {
            wp_enqueue_script('aisp-chatbot',
                AISP_PLUGIN_URL . 'public/assets/js/chatbot.js',
                ['aisp-main', 'marked', 'highlight-js'], AISP_VERSION, true);
            wp_enqueue_style('aisp-chatbot',
                AISP_PLUGIN_URL . 'public/assets/css/chatbot.css',
                ['aisp-main'], AISP_VERSION);
            include AISP_PLUGIN_DIR . 'public/templates/chatbot/chat-interface.php';
        }

        return ob_get_clean();
    }

    /**
     * رندر تولید تصویر
     */
    public function render_image_gen(array $atts = []): string {
        if (!(int)aisp_get_option('image_gen_enabled', 1)) {
            return '<p class="aisp-disabled">تولید تصویر غیرفعال است</p>';
        }

        $status = $this->auth->get_current_user_status();
        ob_start();

        if (!$status['logged_in']) {
            include AISP_PLUGIN_DIR . 'public/templates/auth/login.php';
        } elseif (!$status['has_plan']) {
            include AISP_PLUGIN_DIR . 'public/templates/image-gen/upgrade-prompt.php';
        } else {
            wp_enqueue_script('aisp-image',
                AISP_PLUGIN_URL . 'public/assets/js/image-gen.js',
                ['aisp-main'], AISP_VERSION, true);
            wp_enqueue_style('aisp-image',
                AISP_PLUGIN_URL . 'public/assets/css/image-gen.css',
                ['aisp-main'], AISP_VERSION);
            include AISP_PLUGIN_DIR . 'public/templates/image-gen/generator.php';
        }

        return ob_get_clean();
    }

    /**
     * رندر GPT Builder
     */
    public function render_gpt_builder(array $atts = []): string {
        if (!(int)aisp_get_option('gpt_builder_enabled', 1)) {
            return '<p class="aisp-disabled">GPT Builder غیرفعال است</p>';
        }

        $status = $this->auth->get_current_user_status();
        ob_start();

        if (!$status['logged_in']) {
            include AISP_PLUGIN_DIR . 'public/templates/auth/login.php';
        } elseif (!$status['has_plan']) {
            include AISP_PLUGIN_DIR . 'public/templates/gpt-builder/upgrade-prompt.php';
        } else {
            wp_enqueue_script('aisp-gpt',
                AISP_PLUGIN_URL . 'public/assets/js/gpt-builder.js',
                ['aisp-main', 'marked'], AISP_VERSION, true);
            wp_enqueue_style('aisp-gpt',
                AISP_PLUGIN_URL . 'public/assets/css/gpt-builder.css',
                ['aisp-main'], AISP_VERSION);
            include AISP_PLUGIN_DIR . 'public/templates/gpt-builder/builder.php';
        }

        return ob_get_clean();
    }

    /**
     * رندر ویرایشگر کد
     */
    public function render_code_editor(array $atts = []): string {
        if (!(int)aisp_get_option('code_editor_enabled', 1)) {
            return '<p class="aisp-disabled">ویرایشگر کد غیرفعال است</p>';
        }

        $status = $this->auth->get_current_user_status();
        ob_start();

        if (!$status['logged_in']) {
            include AISP_PLUGIN_DIR . 'public/templates/auth/login.php';
        } elseif (!$status['has_plan']) {
            include AISP_PLUGIN_DIR . 'public/templates/code-editor/upgrade-prompt.php';
        } else {
            // CodeMirror
            wp_enqueue_style('codemirror',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css',
                [], '5.65.16');
            wp_enqueue_style('codemirror-theme-dracula',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css',
                ['codemirror'], '5.65.16');
            wp_enqueue_script('codemirror',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js',
                [], '5.65.16', true);
            wp_enqueue_script('codemirror-mode-javascript',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js',
                ['codemirror'], '5.65.16', true);
            wp_enqueue_script('codemirror-mode-python',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/python/python.min.js',
                ['codemirror'], '5.65.16', true);
            wp_enqueue_script('codemirror-mode-php',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/php/php.min.js',
                ['codemirror'], '5.65.16', true);

            wp_enqueue_script('aisp-code',
                AISP_PLUGIN_URL . 'public/assets/js/code-editor.js',
                ['aisp-main', 'codemirror', 'marked', 'highlight-js'], AISP_VERSION, true);
            wp_enqueue_style('aisp-code',
                AISP_PLUGIN_URL . 'public/assets/css/code-editor.css',
                ['aisp-main', 'codemirror'], AISP_VERSION);
            include AISP_PLUGIN_DIR . 'public/templates/code-editor/editor.php';
        }

        return ob_get_clean();
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * بررسی وجود شورت‌کد در صفحه
     */
    private function page_has_aisp_shortcode(): bool {
        global $post;

        if (!is_a($post, 'WP_Post')) return false;

        $shortcodes = ['aisp_chatbot', 'aisp_image_gen', 'aisp_gpt_builder', 'aisp_code_editor'];

        foreach ($shortcodes as $sc) {
            if (has_shortcode($post->post_content, $sc)) {
                return true;
            }
        }

        return false;
    }
}
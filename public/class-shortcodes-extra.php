<?php
if (!defined('ABSPATH')) exit;

/**
 * شورت‌کدهای اضافی - ورود و نمایش کردیت
 */
class AISP_Shortcodes_Extra {

    public function __construct() {
        add_shortcode('aisp_login_btn',    [$this, 'render_login_btn']);
        add_shortcode('aisp_credit_badge', [$this, 'render_credit_badge']);
        add_shortcode('aisp_user_panel',   [$this, 'render_user_panel']);

        // Ajax برای آپدیت کردیت بدون refresh
        add_action('wp_ajax_aisp_get_live_credits',        [$this, 'ajax_get_live_credits']);
        add_action('wp_ajax_nopriv_aisp_get_live_credits', [$this, 'ajax_get_live_credits']);

        // لود assets
        add_action('wp_enqueue_scripts', [$this, 'enqueue_extra_assets']);
    }

    /**
     * لود CSS و JS
     */
    public function enqueue_extra_assets(): void {

        wp_enqueue_style(
            'aisp-header-widgets',
            AISP_PLUGIN_URL . 'public/assets/css/header-widgets.css',
            [],
            AISP_VERSION
        );

        wp_enqueue_script(
            'aisp-header-widgets',
            AISP_PLUGIN_URL . 'public/assets/js/header-widgets.js',
            ['jquery'],
            AISP_VERSION,
            true
        );

        wp_localize_script('aisp-header-widgets', 'aisp_widget', [
            'ajax_url'     => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce('aisp_widget_nonce'),
            'is_logged_in' => is_user_logged_in(),
            'refresh_interval' => 30000, // هر 30 ثانیه
            'strings' => [
                'login'       => 'ورود / ثبت‌نام',
                'logout'      => 'خروج',
                'my_account'  => 'حساب کاربری',
                'credits'     => 'کردیت',
                'no_plan'     => 'بدون پلن',
                'loading'     => 'در حال بارگذاری...',
            ],
        ]);
    }

    // ==========================================
    // SHORTCODE: دکمه ورود در هدر
    // [aisp_login_btn]
    // [aisp_login_btn style="minimal" show_credits="true"]
    // ==========================================
    public function render_login_btn(array $atts = []): string {

        $atts = shortcode_atts([
            'style'        => 'default',  // default | minimal | icon
            'show_credits' => 'true',
            'login_text'   => 'ورود / ثبت‌نام',
            'logout_text'  => 'خروج',
        ], $atts);

        ob_start();

        if (is_user_logged_in()) {
            $this->render_logged_in_widget($atts);
        } else {
            $this->render_login_widget($atts);
        }

        return ob_get_clean();
    }

    /**
     * نمایش برای کاربر لاگین‌شده
     */
    private function render_logged_in_widget(array $atts): void {

        $user_id   = get_current_user_id();
        $db        = AISP_Database::get_instance();
        $auth      = new AISP_Auth();
        $user_meta = $db->get_user_meta($user_id);
        $user      = get_userdata($user_id);
        $credits   = (int)($user_meta?->credits_remaining ?? 0);
        $has_plan  = $auth->has_active_plan($user_meta);
        $mobile    = $user_meta?->mobile ?? '';
        $plan_info = $auth->get_plan_info($user_meta?->plan_id ?? null);
        $plan_name = $user_meta?->plan_name ?? 'بدون پلن';
        $plan_color= $plan_info['color'] ?? '#6b7280';

        $show_credits = $atts['show_credits'] === 'true';
        ?>

        <div class="aisp-header-widget aisp-logged-in"
             id="aisp-header-widget"
             dir="rtl"
             data-user-id="<?php echo $user_id; ?>">

            <!-- دکمه اصلی -->
            <button class="aisp-hw-trigger" id="aisp-hw-trigger">

                <!-- آواتار -->
                <div class="aisp-hw-avatar">
                    <?php echo get_avatar($user_id, 32, '', '', ['class' => 'aisp-hw-avatar-img']); ?>
                    <span class="aisp-hw-status-dot <?php echo $has_plan ? 'active' : 'inactive'; ?>"></span>
                </div>

                <?php if ($show_credits && $atts['style'] !== 'icon'): ?>
                <!-- نمایش کردیت -->
                <div class="aisp-hw-credit-wrap">
                    <span class="aisp-hw-credit-amount" id="aisp-live-credits">
                        <?php echo number_format($credits); ?>
                    </span>
                    <span class="aisp-hw-credit-label">کردیت</span>
                </div>
                <?php endif; ?>

                <svg class="aisp-hw-arrow" width="12" height="12" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>

            </button>

            <!-- Dropdown منو -->
            <div class="aisp-hw-dropdown" id="aisp-hw-dropdown">

                <!-- هدر کاربر -->
                <div class="aisp-hw-user-header">
                    <div class="aisp-hw-user-avatar-lg">
                        <?php echo get_avatar($user_id, 48, '', '', ['class' => 'aisp-hw-avatar-lg-img']); ?>
                    </div>
                    <div class="aisp-hw-user-info">
                        <strong class="aisp-hw-user-name">
                            <?php echo esc_html($user->display_name ?: $mobile); ?>
                        </strong>
                        <?php if ($mobile): ?>
                        <span class="aisp-hw-user-mobile" dir="ltr"><?php echo esc_html($mobile); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- وضعیت پلن -->
                <div class="aisp-hw-plan-status">
                    <div class="aisp-hw-plan-badge"
                         style="background:<?php echo esc_attr($plan_color); ?>20;
                                color:<?php echo esc_attr($plan_color); ?>;
                                border:1px solid <?php echo esc_attr($plan_color); ?>40">
                        <?php if ($has_plan): ?>
                        <span class="aisp-hw-plan-dot" style="background:<?php echo esc_attr($plan_color); ?>"></span>
                        <?php echo esc_html($plan_name); ?>
                        <?php else: ?>
                        <span class="aisp-hw-plan-dot" style="background:#6b7280"></span>
                        بدون پلن فعال
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($user_meta?->plan_expires) && $has_plan): ?>
                    <small class="aisp-hw-plan-expires">
                        انقضا: <?php echo date('Y/m/d', strtotime($user_meta->plan_expires)); ?>
                    </small>
                    <?php endif; ?>
                </div>

                <!-- کارت کردیت -->
                <div class="aisp-hw-credit-card">
                    <div class="aisp-hw-credit-top">
                        <span class="aisp-hw-credit-icon">💳</span>
                        <div>
                            <div class="aisp-hw-credit-big" id="aisp-dropdown-credits">
                                <?php echo number_format($credits); ?>
                            </div>
                            <div class="aisp-hw-credit-sub">کردیت باقی‌مانده</div>
                        </div>
                        <button class="aisp-hw-refresh-btn" id="aisp-refresh-credits" title="بروزرسانی">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24"
                                 stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </button>
                    </div>

                    <?php
                    $plan_credits  = $plan_info['credits'] ?? 500;
                    $percent = $plan_credits > 0
                        ? min(100, round(($credits / $plan_credits) * 100))
                        : 0;
                    ?>
                    <div class="aisp-hw-credit-bar-wrap">
                        <div class="aisp-hw-credit-bar">
                            <div class="aisp-hw-credit-fill"
                                 id="aisp-credit-bar-fill"
                                 style="width:<?php echo $percent; ?>%">
                            </div>
                        </div>
                        <span class="aisp-hw-credit-percent" id="aisp-credit-percent">
                            <?php echo $percent; ?>%
                        </span>
                    </div>
                </div>

                <!-- لینک‌های منو -->
                <div class="aisp-hw-menu">
                    <?php if (!$has_plan): ?>
                    <a href="<?php echo esc_url((new AISP_WooCommerce())->get_plans_page_url()); ?>"
                       class="aisp-hw-menu-item aisp-hw-upgrade">
                        <span>⚡</span>
                        <span>خرید پلن</span>
                        <span class="aisp-hw-menu-arrow">←</span>
                    </a>
                    <?php endif; ?>

                    <?php
                    // لینک صفحات ابزارها
                    $tools = [
                        ['page' => get_page_by_path('chat'),        'icon' => '🤖', 'label' => 'چت‌بات'],
                        ['page' => get_page_by_path('image'),       'icon' => '🎨', 'label' => 'تولید تصویر'],
                        ['page' => get_page_by_path('gpt-builder'), 'icon' => '🏗️', 'label' => 'GPT Builder'],
                        ['page' => get_page_by_path('code'),        'icon' => '💻', 'label' => 'کدنویسی'],
                    ];
                    foreach ($tools as $tool):
                        if (empty($tool['page'])) continue;
                    ?>
                    <a href="<?php echo get_permalink($tool['page']->ID); ?>"
                       class="aisp-hw-menu-item">
                        <span><?php echo $tool['icon']; ?></span>
                        <span><?php echo esc_html($tool['label']); ?></span>
                    </a>
                    <?php endforeach; ?>

                    <?php if (function_exists('wc_get_account_endpoint_url')): ?>
                    <a href="<?php echo wc_get_page_permalink('myaccount'); ?>"
                       class="aisp-hw-menu-item">
                        <span>👤</span>
                        <span>حساب کاربری</span>
                    </a>
                    <?php endif; ?>
                </div>

                <!-- دکمه خروج -->
                <div class="aisp-hw-footer">
                    <button class="aisp-hw-logout-btn" id="aisp-hw-logout">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        خروج از حساب
                    </button>
                </div>

            </div><!-- /.aisp-hw-dropdown -->

        </div><!-- /.aisp-header-widget -->

        <?php
    }

    /**
     * نمایش برای کاربر لاگین‌نشده
     */
    private function render_login_widget(array $atts): void {

        $login_text = esc_html($atts['login_text']);
        $style      = $atts['style'];
        ?>

        <div class="aisp-header-widget aisp-logged-out"
             id="aisp-header-widget"
             dir="rtl">

            <!-- دکمه ورود -->
            <button class="aisp-hw-login-btn aisp-hw-style-<?php echo esc_attr($style); ?>"
                    id="aisp-open-login-modal">
                <?php if ($style !== 'minimal'): ?>
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <?php endif; ?>
                <?php echo $login_text; ?>
            </button>

            <!-- Modal ورود -->
            <div class="aisp-login-modal" id="aisp-login-modal" style="display:none">
                <div class="aisp-login-modal-overlay" id="aisp-modal-overlay"></div>
                <div class="aisp-login-modal-box">

                    <div class="aisp-login-modal-header">
                        <h3><?php echo esc_html(aisp_get_option('msg_login_title', 'ورود به سیستم')); ?></h3>
                        <button class="aisp-login-modal-close" id="aisp-close-modal">✕</button>
                    </div>

                    <div class="aisp-login-modal-body">
                        <?php
                        // لود فرم لاگین از template
                        include AISP_PLUGIN_DIR . 'public/templates/auth/login.php';
                        ?>
                    </div>

                </div>
            </div>

        </div>

        <?php
    }

    // ==========================================
    // SHORTCODE: نمایش کردیت
    // [aisp_credit_badge]
    // [aisp_credit_badge style="pill" show_plan="true"]
    // ==========================================
    public function render_credit_badge(array $atts = []): string {

        if (!is_user_logged_in()) return '';

        $atts = shortcode_atts([
            'style'     => 'pill',   // pill | card | minimal
            'show_plan' => 'true',
            'show_bar'  => 'false',
        ], $atts);

        $user_id   = get_current_user_id();
        $db        = AISP_Database::get_instance();
        $auth      = new AISP_Auth();
        $user_meta = $db->get_user_meta($user_id);
        $credits   = (int)($user_meta?->credits_remaining ?? 0);
        $plan_info = $auth->get_plan_info($user_meta?->plan_id ?? null);
        $has_plan  = $auth->has_active_plan($user_meta);
        $plan_color= $plan_info['color'] ?? '#6366f1';

        ob_start();
        ?>

        <div class="aisp-credit-badge-widget aisp-cb-style-<?php echo esc_attr($atts['style']); ?>"
             id="aisp-credit-badge-widget"
             dir="rtl"
             data-user-id="<?php echo $user_id; ?>">

            <?php if ($atts['style'] === 'card'): ?>

            <!-- Card Style -->
            <div class="aisp-cb-card">
                <div class="aisp-cb-card-header">
                    <span class="aisp-cb-card-icon">💳</span>
                    <span class="aisp-cb-card-title">کردیت شما</span>
                    <button class="aisp-cb-refresh" id="aisp-cb-refresh-btn" title="بروزرسانی">🔄</button>
                </div>
                <div class="aisp-cb-card-amount">
                    <span class="aisp-cb-amount-num" id="aisp-cb-credits">
                        <?php echo number_format($credits); ?>
                    </span>
                    <span class="aisp-cb-amount-label">کردیت</span>
                </div>

                <?php if ($atts['show_plan'] === 'true' && $has_plan): ?>
                <div class="aisp-cb-plan-info"
                     style="border-color:<?php echo esc_attr($plan_color); ?>40">
                    <span class="aisp-cb-plan-dot"
                          style="background:<?php echo esc_attr($plan_color); ?>"></span>
                    <span style="color:<?php echo esc_attr($plan_color); ?>">
                        <?php echo esc_html($user_meta->plan_name ?? 'فعال'); ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if ($atts['show_bar'] === 'true'): ?>
                <?php
                $plan_credits = $plan_info['credits'] ?? 500;
                $percent = $plan_credits > 0
                    ? min(100, round(($credits / $plan_credits) * 100))
                    : 0;
                ?>
                <div class="aisp-cb-bar-wrap">
                    <div class="aisp-cb-bar">
                        <div class="aisp-cb-bar-fill"
                             id="aisp-cb-bar-fill"
                             style="width:<?php echo $percent; ?>%;
                                    background:<?php echo esc_attr($plan_color); ?>">
                        </div>
                    </div>
                    <span class="aisp-cb-bar-text" id="aisp-cb-percent"><?php echo $percent; ?>%</span>
                </div>
                <?php endif; ?>
            </div>

            <?php elseif ($atts['style'] === 'minimal'): ?>

            <!-- Minimal Style -->
            <span class="aisp-cb-minimal">
                💳
                <span class="aisp-cb-minimal-num" id="aisp-cb-credits">
                    <?php echo number_format($credits); ?>
                </span>
                کردیت
            </span>

            <?php else: ?>

            <!-- Pill Style (default) -->
            <div class="aisp-cb-pill">
                <span class="aisp-cb-pill-icon">💳</span>
                <span class="aisp-cb-pill-num" id="aisp-cb-credits">
                    <?php echo number_format($credits); ?>
                </span>
                <span class="aisp-cb-pill-label">کردیت</span>

                <?php if ($atts['show_plan'] === 'true' && $has_plan): ?>
                <span class="aisp-cb-pill-divider">|</span>
                <span class="aisp-cb-pill-plan"
                      style="color:<?php echo esc_attr($plan_color); ?>">
                    <?php echo esc_html($user_meta->plan_name ?? ''); ?>
                </span>
                <?php endif; ?>
            </div>

            <?php endif; ?>

        </div>

        <?php
        return ob_get_clean();
    }

    // ==========================================
    // SHORTCODE: پنل کامل کاربر
    // [aisp_user_panel]
    // ==========================================
    public function render_user_panel(array $atts = []): string {

        if (!is_user_logged_in()) {
            return '<div class="aisp-user-panel-login">' .
                   do_shortcode('[aisp_login_btn]') .
                   '</div>';
        }

        $user_id      = get_current_user_id();
        $db           = AISP_Database::get_instance();
        $auth         = new AISP_Auth();
        $credits_mgr  = new AISP_Credits();
        $info         = $credits_mgr->get_credit_info($user_id);
        $user_meta    = $db->get_user_meta($user_id);
        $user         = get_userdata($user_id);
        $has_plan     = $auth->has_active_plan($user_meta);
        $plan_color   = $info['plan']['color'] ?? '#6366f1';

        ob_start();
        ?>

        <div class="aisp-user-panel" dir="rtl" id="aisp-user-panel"
             data-user-id="<?php echo $user_id; ?>">

            <!-- هدر -->
            <div class="aisp-up-header" style="background:linear-gradient(135deg,<?php echo esc_attr($plan_color); ?>,<?php echo esc_attr($plan_color); ?>88)">
                <div class="aisp-up-avatar">
                    <?php echo get_avatar($user_id, 64, '', '', ['class' => 'aisp-up-avatar-img']); ?>
                </div>
                <div class="aisp-up-user-info">
                    <h3><?php echo esc_html($user->display_name ?: ($user_meta->mobile ?? 'کاربر')); ?></h3>
                    <?php if (!empty($user_meta->mobile)): ?>
                    <p dir="ltr"><?php echo esc_html($user_meta->mobile); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- کردیت -->
            <div class="aisp-up-credit-section">
                <div class="aisp-up-credit-display">
                    <div class="aisp-up-credit-number">
                        <span id="aisp-panel-credits"><?php echo number_format($info['credits']); ?></span>
                        <small>کردیت باقی‌مانده</small>
                    </div>
                    <button class="aisp-up-refresh-btn" id="aisp-up-refresh">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </button>
                </div>

                <?php
                $plan_credits = $info['plan']['credits'] ?? 500;
                $percent = $plan_credits > 0
                    ? min(100, round(($info['credits'] / $plan_credits) * 100))
                    : 0;
                ?>
                <div class="aisp-up-bar">
                    <div class="aisp-up-bar-fill"
                         id="aisp-up-bar-fill"
                         style="width:<?php echo $percent; ?>%;background:<?php echo esc_attr($plan_color); ?>">
                    </div>
                </div>
                <div class="aisp-up-bar-info">
                    <span id="aisp-up-percent"><?php echo $percent; ?>%</span>
                    <span>از <?php echo number_format($plan_credits); ?> کردیت</span>
                </div>
            </div>

            <!-- وضعیت پلن -->
            <div class="aisp-up-plan-section">
                <?php if ($has_plan): ?>
                <div class="aisp-up-plan-active"
                     style="border-color:<?php echo esc_attr($plan_color); ?>40;
                            background:<?php echo esc_attr($plan_color); ?>10">
                    <div class="aisp-up-plan-badge"
                         style="background:<?php echo esc_attr($plan_color); ?>;color:white">
                        <?php echo esc_html($info['plan_name']); ?>
                    </div>
                    <div class="aisp-up-plan-details">
                        <span>انقضا:</span>
                        <strong><?php echo date('Y/m/d', strtotime($info['plan_expires'])); ?></strong>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?php echo esc_url((new AISP_WooCommerce())->get_plans_page_url()); ?>"
                   class="aisp-up-upgrade-btn">
                    ⚡ خرید پلن و شارژ کردیت
                </a>
                <?php endif; ?>
            </div>

            <!-- تراکنش‌های اخیر -->
            <?php if (!empty($info['transactions'])): ?>
            <div class="aisp-up-transactions">
                <h4>آخرین تراکنش‌ها</h4>
                <?php foreach (array_slice($info['transactions'], 0, 5) as $t): ?>
                <div class="aisp-up-tx-item">
                    <span class="aisp-up-tx-service"><?php echo esc_html($t['service']); ?></span>
                    <span class="aisp-up-tx-amount <?php echo $t['is_positive'] ? 'plus' : 'minus'; ?>">
                        <?php echo $t['is_positive'] ? '+' : ''; ?><?php echo number_format($t['amount']); ?>
                    </span>
                    <span class="aisp-up-tx-date"><?php echo esc_html($t['date']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- خروج -->
            <div class="aisp-up-footer">
                <button class="aisp-up-logout-btn" id="aisp-up-logout">
                    خروج از حساب کاربری
                </button>
            </div>

        </div>

        <?php
        return ob_get_clean();
    }

    // ==========================================
    // AJAX: دریافت کردیت بدون refresh
    // ==========================================
    public function ajax_get_live_credits(): void {

        check_ajax_referer('aisp_widget_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'لاگین نشده']);
        }

        $user_id   = get_current_user_id();
        $db        = AISP_Database::get_instance();
        $auth      = new AISP_Auth();
        $user_meta = $db->get_user_meta($user_id);

        if (!$user_meta) {
            wp_send_json_success([
                'credits'     => 0,
                'formatted'   => '0',
                'percent'     => 0,
                'has_plan'    => false,
                'plan_name'   => 'بدون پلن',
                'plan_color'  => '#6b7280',
                'plan_expires'=> '',
            ]);
        }

        $credits   = (int)$user_meta->credits_remaining;
        $has_plan  = $auth->has_active_plan($user_meta);
        $plan_info = $auth->get_plan_info($user_meta->plan_id);

        $plan_credits = $plan_info['credits'] ?? 500;
        $percent = $plan_credits > 0
            ? min(100, round(($credits / $plan_credits) * 100))
            : 0;

        wp_send_json_success([
            'credits'      => $credits,
            'formatted'    => number_format($credits),
            'percent'      => $percent,
            'has_plan'     => $has_plan,
            'plan_name'    => $user_meta->plan_name ?? 'بدون پلن',
            'plan_color'   => $plan_info['color'] ?? '#6366f1',
            'plan_expires' => $user_meta->plan_expires ?? '',
            'total_used'   => (int)$user_meta->total_credits_used,
        ]);
    }
}
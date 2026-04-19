<?php
if (!defined('ABSPATH')) exit;

$user_id    = get_current_user_id();
$db         = AISP_Database::get_instance();
$auth       = new AISP_Auth();
$status     = $auth->get_current_user_status();
$user_meta  = $db->get_user_meta($user_id);
$plan_info  = $auth->get_plan_info($user_meta?->plan_id ?? null);

// مدل‌های مجاز برای این پلن
$allowed_models = $plan_info['chat_models'] ?? [aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5')];
$default_model  = $allowed_models[0] ?? 'gapgpt-qwen-3.5';

// لیست همه مدل‌ها
$all_models = [
    'gapgpt-qwen-3.5' => ['label' => 'GapGPT Qwen 3.5', 'badge' => 'ایران', 'badge_color' => '#10b981'],
    'gpt-4o'          => ['label' => 'GPT-4o',           'badge' => 'OpenAI', 'badge_color' => '#6366f1'],
    'gpt-4o-mini'     => ['label' => 'GPT-4o Mini',      'badge' => 'OpenAI', 'badge_color' => '#6366f1'],
    'gpt-3.5-turbo'   => ['label' => 'GPT-3.5 Turbo',   'badge' => 'OpenAI', 'badge_color' => '#6366f1'],
    'claude-3-opus'   => ['label' => 'Claude 3 Opus',    'badge' => 'Anthropic', 'badge_color' => '#f59e0b'],
    'claude-3-sonnet' => ['label' => 'Claude 3 Sonnet',  'badge' => 'Anthropic', 'badge_color' => '#f59e0b'],
    'gemini-pro'      => ['label' => 'Gemini Pro',        'badge' => 'Google', 'badge_color' => '#3b82f6'],
];

$welcome_msg   = aisp_get_option('chatbot_welcome_message', 'سلام! چطور می‌تونم کمکتون کنم؟ 🤖');
$placeholder   = aisp_get_option('chatbot_placeholder', 'پیام خود را بنویسید...');
$credits       = (int)($user_meta?->credits_remaining ?? 0);
$credit_cost   = (int)aisp_get_option('credits_chatbot', 2);
$primary_color = aisp_get_option('primary_color', '#6366f1');
?>

<div class="aisp-chatbot-wrapper" dir="rtl" id="aisp-chatbot">

    <!-- Sidebar مکالمات -->
    <div class="aisp-chat-sidebar" id="aisp-sidebar">

        <!-- هدر sidebar -->
        <div class="aisp-sidebar-header">
            <div class="aisp-sidebar-logo">
                <div class="aisp-sidebar-logo-icon">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <span>AI Chat</span>
            </div>
            <button class="aisp-sidebar-toggle-btn" id="sidebar-close-btn" title="بستن">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- دکمه مکالمه جدید -->
        <div class="aisp-sidebar-new">
            <button class="aisp-new-chat-btn" id="new-chat-btn">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                مکالمه جدید
            </button>
        </div>

        <!-- اطلاعات کردیت -->
        <div class="aisp-credit-display">
            <div class="aisp-credit-info">
                <div class="aisp-credit-icon">💳</div>
                <div class="aisp-credit-details">
                    <span class="aisp-credit-label">کردیت باقی‌مانده</span>
                    <strong class="aisp-credit-amount" id="sidebar-credits">
                        <?php echo number_format($credits); ?>
                    </strong>
                </div>
            </div>
            <div class="aisp-credit-bar">
                <?php
                $plan_credits = $plan_info['credits'] ?? 500;
                $percent = $plan_credits > 0 ? min(100, ($credits / $plan_credits) * 100) : 0;
                ?>
                <div class="aisp-credit-progress" style="width:<?php echo $percent; ?>%"></div>
            </div>
            <div class="aisp-credit-meta">
                <small><?php echo $credit_cost; ?> کردیت / پیام</small>
                <?php if ($plan_info): ?>
                <small class="aisp-plan-badge" style="background:<?php echo esc_attr($plan_info['color'] ?? '#6366f1'); ?>20;color:<?php echo esc_attr($plan_info['color'] ?? '#6366f1'); ?>">
                    <?php echo esc_html($plan_info['name']); ?>
                </small>
                <?php endif; ?>
            </div>
        </div>

        <!-- لیست مکالمات -->
        <div class="aisp-conversations-list" id="conversations-list">
            <div class="aisp-conversations-loading">
                <div class="aisp-dots-loader">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>

    </div><!-- /.aisp-chat-sidebar -->

    <!-- محتوای اصلی چت -->
    <div class="aisp-chat-main">

        <!-- هدر چت -->
        <div class="aisp-chat-header">

            <!-- دکمه باز کردن sidebar (موبایل) -->
            <button class="aisp-sidebar-open-btn" id="sidebar-open-btn" title="مکالمات">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <!-- انتخاب مدل -->
            <div class="aisp-model-selector">
                <button class="aisp-model-btn" id="model-btn">
                    <div class="aisp-model-dot"></div>
                    <span id="current-model-label">
                        <?php echo $all_models[$default_model]['label'] ?? $default_model; ?>
                    </span>
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div class="aisp-model-dropdown" id="model-dropdown" style="display:none">
                    <?php foreach ($all_models as $model_key => $model_info):
                        $is_allowed = in_array($model_key, $allowed_models);
                    ?>
                    <div class="aisp-model-option <?php echo $is_allowed ? '' : 'locked'; ?>"
                         data-model="<?php echo esc_attr($model_key); ?>"
                         data-label="<?php echo esc_attr($model_info['label']); ?>">
                        <div class="aisp-model-option-info">
                            <span class="aisp-model-name"><?php echo esc_html($model_info['label']); ?></span>
                            <span class="aisp-model-badge"
                                  style="background:<?php echo $model_info['badge_color']; ?>20;color:<?php echo $model_info['badge_color']; ?>">
                                <?php echo esc_html($model_info['badge']); ?>
                            </span>
                        </div>
                        <?php if (!$is_allowed): ?>
                        <span class="aisp-model-lock">🔒 ارتقا</span>
                        <?php elseif ($model_key === $default_model): ?>
                        <span class="aisp-model-check">✓</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- عنوان مکالمه جاری -->
            <div class="aisp-chat-title-wrap">
                <h3 class="aisp-chat-title" id="current-chat-title">مکالمه جدید</h3>
            </div>

            <!-- اکشن‌ها -->
            <div class="aisp-chat-actions">
                <button class="aisp-action-btn" id="clear-chat-btn" title="پاک کردن چت">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
                <div class="aisp-credit-badge-header">
                    <span id="header-credits"><?php echo number_format($credits); ?></span>
                    <small>کردیت</small>
                </div>
            </div>

        </div><!-- /.aisp-chat-header -->

        <!-- ناحیه پیام‌ها -->
        <div class="aisp-messages-area" id="messages-area">

            <!-- پیام خوش‌آمدگویی -->
            <div class="aisp-welcome-screen" id="welcome-screen">
                <div class="aisp-welcome-icon">
                    <svg width="48" height="48" fill="none" viewBox="0 0 24 24"
                         stroke="<?php echo esc_attr($primary_color); ?>" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <h2 class="aisp-welcome-title"><?php echo esc_html($welcome_msg); ?></h2>
                <p class="aisp-welcome-subtitle">با هوش مصنوعی صحبت کنید</p>

                <!-- پیشنهادهای سریع -->
                <div class="aisp-quick-prompts">
                    <button class="aisp-quick-prompt-btn" data-prompt="یک متن تبلیغاتی جذاب برایم بنویس">
                        ✍️ نوشتن متن تبلیغاتی
                    </button>
                    <button class="aisp-quick-prompt-btn" data-prompt="یک برنامه هوش مصنوعی ساده با پایتون بنویس">
                        💻 برنامه‌نویسی پایتون
                    </button>
                    <button class="aisp-quick-prompt-btn" data-prompt="ایده‌های خلاقانه برای استارتاپ بده">
                        💡 ایده‌های استارتاپی
                    </button>
                    <button class="aisp-quick-prompt-btn" data-prompt="ترجمه این متن به انگلیسی:">
                        🌍 ترجمه متن
                    </button>
                </div>
            </div>

            <!-- کانتینر پیام‌ها -->
            <div class="aisp-messages-container" id="messages-container"></div>

        </div><!-- /.aisp-messages-area -->

        <!-- ناحیه ورودی -->
        <div class="aisp-input-area">

            <!-- نمایش تایپ شدن -->
            <div class="aisp-typing-indicator" id="typing-indicator" style="display:none">
                <div class="aisp-typing-avatar">AI</div>
                <div class="aisp-typing-dots">
                    <span></span><span></span><span></span>
                </div>
            </div>

            <!-- فرم ارسال پیام -->
            <div class="aisp-input-box">
                <textarea
                    id="aisp-message-input"
                    class="aisp-message-textarea"
                    placeholder="<?php echo esc_attr($placeholder); ?>"
                    rows="1"
                    maxlength="4000"
                ></textarea>

                <div class="aisp-input-actions">
                    <div class="aisp-char-counter">
                        <span id="char-count">0</span>/4000
                    </div>
                    <button class="aisp-send-btn" id="send-btn" disabled>
                        <svg width="20" height="20" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="aisp-input-footer">
                <small>Enter = ارسال &nbsp;|&nbsp; Shift+Enter = خط جدید</small>
                <small>هر پیام: <strong><?php echo $credit_cost; ?></strong> کردیت</small>
            </div>

        </div><!-- /.aisp-input-area -->

    </div><!-- /.aisp-chat-main -->

    <!-- input مخفی برای session -->
    <input type="hidden" id="current-session-id" value="">
    <input type="hidden" id="current-model" value="<?php echo esc_attr($default_model); ?>">

</div><!-- /.aisp-chatbot-wrapper -->
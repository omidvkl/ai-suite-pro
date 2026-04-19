<?php
if (!defined('ABSPATH')) exit;

$user_id   = get_current_user_id();
$db        = AISP_Database::get_instance();
$auth      = new AISP_Auth();
$user_meta = $db->get_user_meta($user_id);
$plan_info = $auth->get_plan_info($user_meta?->plan_id ?? null);
$credits   = (int)($user_meta?->credits_remaining ?? 0);
$max_gpts  = $plan_info['max_gpts'] ?? 1;
$user_gpts = $db->get_user_gpts($user_id);
$gpt_count = count($user_gpts);

$available_models = $plan_info['chat_models'] ?? ['gapgpt-qwen-3.5'];
$all_models = [
    'gapgpt-qwen-3.5' => 'GapGPT Qwen 3.5',
    'gpt-4o'          => 'GPT-4o',
    'gpt-4o-mini'     => 'GPT-4o Mini',
    'gpt-3.5-turbo'   => 'GPT-3.5 Turbo',
    'claude-3-sonnet' => 'Claude 3 Sonnet',
];
?>

<div class="aisp-gpt-wrapper" dir="rtl" id="aisp-gpt-builder">

    <!-- هدر -->
    <div class="aisp-gpt-header">
        <div>
            <h2>🏗️ GPT Builder</h2>
            <p>دستیار هوشمند اختصاصی خود را بسازید</p>
        </div>
        <div class="aisp-gpt-header-info">
            <div class="aisp-gpt-counter">
                <span><?php echo $gpt_count; ?>/<?php echo $max_gpts; ?></span>
                <small>GPT ساخته شده</small>
            </div>
            <div class="aisp-gpt-credits">
                <span id="gpt-credits"><?php echo number_format($credits); ?></span>
                <small>کردیت</small>
            </div>
        </div>
    </div>

    <div class="aisp-gpt-layout">

        <!-- سایدبار GPT ها -->
        <div class="aisp-gpt-sidebar">

            <button class="aisp-new-gpt-btn" id="new-gpt-btn"
                    <?php echo $gpt_count >= $max_gpts ? 'disabled title="به حداکثر GPT رسیدید"' : ''; ?>>
                ➕ GPT جدید
            </button>

            <div class="aisp-gpt-list" id="gpt-list">
                <?php if (empty($user_gpts)): ?>
                <div class="aisp-gpt-list-empty">
                    <span>🤖</span>
                    <p>هنوز GPT نساخته‌اید</p>
                </div>
                <?php else: ?>
                <?php foreach ($user_gpts as $gpt): ?>
                <div class="aisp-gpt-item" data-gpt-id="<?php echo $gpt->id; ?>">
                    <div class="aisp-gpt-item-avatar">
                        <?php echo mb_substr($gpt->name, 0, 1); ?>
                    </div>
                    <div class="aisp-gpt-item-info">
                        <strong><?php echo esc_html($gpt->name); ?></strong>
                        <small><?php echo $gpt->usage_count; ?> بار استفاده</small>
                    </div>
                    <div class="aisp-gpt-item-actions">
                        <button class="aisp-gpt-edit-btn" data-gpt-id="<?php echo $gpt->id; ?>" title="ویرایش">✏️</button>
                        <button class="aisp-gpt-delete-btn" data-gpt-id="<?php echo $gpt->id; ?>" title="حذف">🗑</button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>

        <!-- محتوای اصلی -->
        <div class="aisp-gpt-main">

            <!-- تب‌ها -->
            <div class="aisp-gpt-tabs">
                <button class="aisp-gpt-tab active" data-tab="build">⚙️ ساخت GPT</button>
                <button class="aisp-gpt-tab" data-tab="chat" id="chat-tab-btn" disabled>💬 گفتگو</button>
            </div>

            <!-- تب ساخت -->
            <div class="aisp-gpt-tab-content active" id="gtab-build">

                <div class="aisp-gpt-form-grid">

                    <div class="aisp-gpt-form-card">
                        <h3>📝 اطلاعات اولیه</h3>

                        <div class="aisp-gpt-form-group">
                            <label>نام GPT <span class="required">*</span></label>
                            <input type="text" id="gpt-name" class="aisp-gpt-input"
                                   placeholder="مثال: دستیار حقوقی" maxlength="100">
                        </div>

                        <div class="aisp-gpt-form-group">
                            <label>توضیح</label>
                            <textarea id="gpt-description" class="aisp-gpt-textarea" rows="2"
                                      placeholder="این GPT چه کاری انجام می‌دهد؟"></textarea>
                        </div>

                        <div class="aisp-gpt-form-group">
                            <label>مدل AI</label>
                            <select id="gpt-model" class="aisp-gpt-select">
                                <?php foreach ($all_models as $model_key => $model_label):
                                    $allowed = in_array($model_key, $available_models);
                                ?>
                                <option value="<?php echo esc_attr($model_key); ?>"
                                        <?php echo !$allowed ? 'disabled' : ''; ?>>
                                    <?php echo esc_html($model_label); ?>
                                    <?php echo !$allowed ? ' 🔒' : ''; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aisp-gpt-form-group">
                            <label>
                                <input type="checkbox" id="gpt-is-public">
                                این GPT را عمومی کنم
                            </label>
                            <small class="aisp-field-hint">GPT های عمومی توسط دیگران قابل استفاده است</small>
                        </div>
                    </div>

                    <div class="aisp-gpt-form-card">
                        <h3>🧠 System Prompt <span class="required">*</span></h3>
                        <p class="aisp-form-hint">
                            رفتار، شخصیت و محدوده کاری GPT را اینجا تعریف کنید
                        </p>

                        <div class="aisp-prompt-templates">
                            <span>قالب‌های آماده:</span>
                            <?php
                            $templates = [
                                'assistant' => 'دستیار عمومی',
                                'coder'     => 'برنامه‌نویس',
                                'writer'    => 'نویسنده',
                                'teacher'   => 'معلم',
                                'lawyer'    => 'حقوقی',
                            ];
                            foreach ($templates as $key => $label): ?>
                            <button class="aisp-template-btn" data-template="<?php echo $key; ?>">
                                <?php echo $label; ?>
                            </button>
                            <?php endforeach; ?>
                        </div>

                        <textarea id="gpt-system-prompt" class="aisp-gpt-textarea system-prompt" rows="8"
                                  placeholder="مثال: شما یک دستیار حقوقی متخصص در قوانین ایران هستید. همیشه به زبان فارسی رسمی پاسخ دهید و در صورت نیاز به مشاور حقوقی ارجاع دهید..."></textarea>

                        <div class="aisp-system-prompt-footer">
                            <span id="system-prompt-chars">0</span>/3000 کاراکتر
                            <button class="aisp-enhance-system-btn" id="enhance-system-btn">
                                ✨ بهبود با AI
                            </button>
                        </div>
                    </div>

                    <div class="aisp-gpt-form-card">
                        <h3>🎛️ تنظیمات پیشرفته</h3>

                        <div class="aisp-gpt-form-group">
                            <label>
                                Temperature: <strong id="temp-value">0.7</strong>
                            </label>
                            <input type="range" id="gpt-temperature"
                                   min="0" max="2" step="0.1" value="0.7"
                                   class="aisp-range-input">
                            <div class="aisp-range-labels">
                                <span>دقیق</span>
                                <span>خلاق</span>
                            </div>
                        </div>

                        <div class="aisp-gpt-form-group">
                            <label>حداکثر توکن پاسخ</label>
                            <div class="aisp-input-with-label">
                                <input type="number" id="gpt-max-tokens"
                                       value="2000" min="100" max="8000"
                                       class="aisp-gpt-input">
                                <span>توکن</span>
                            </div>
                            <p class="aisp-field-hint">≈ هر 1000 توکن معادل 750 کلمه</p>
                        </div>
                    </div>

                </div>

                <input type="hidden" id="editing-gpt-id" value="">

                <div class="aisp-gpt-form-actions">
                    <button class="aisp-gpt-test-btn" id="test-gpt-btn">
                        🧪 تست GPT
                    </button>
                    <button class="aisp-gpt-save-btn" id="save-gpt-btn">
                        💾 ذخیره GPT
                    </button>
                </div>

            </div>

            <!-- تب گفتگو -->
            <div class="aisp-gpt-tab-content" id="gtab-chat">
                <div class="aisp-gpt-chat-area">
                    <div class="aisp-gpt-chat-info" id="active-gpt-info">
                        <!-- اطلاعات GPT انتخاب شده -->
                    </div>
                    <div class="aisp-gpt-messages" id="gpt-messages">
                        <div class="aisp-gpt-chat-empty">
                            <span>💬</span>
                            <p>گفتگو با GPT خود را شروع کنید</p>
                        </div>
                    </div>
                    <div class="aisp-gpt-input-area">
                        <textarea id="gpt-message-input" class="aisp-gpt-msg-input"
                                  placeholder="پیام خود را بنویسید..." rows="1"></textarea>
                        <button class="aisp-gpt-send-btn" id="gpt-send-btn">
                            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                        </button>
                    </div>
                    <div class="aisp-gpt-chat-footer">
                        <small>هر پیام: <strong><?php echo (int)aisp_get_option('credits_gpt_builder', 3); ?></strong> کردیت</small>
                        <button class="aisp-gpt-clear-chat" id="clear-gpt-chat">🗑 پاک کردن</button>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
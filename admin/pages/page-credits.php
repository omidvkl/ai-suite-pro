<?php
if (!defined('ABSPATH')) exit;

$db = AISP_Database::get_instance();

// ذخیره تنظیمات کردیت
if (isset($_POST['aisp_save_credits']) && check_admin_referer('aisp_credits_settings')) {
    $current = get_option('aisp_settings', []);
    $credit_fields = [
        'credits_chatbot', 'credits_image', 'credits_gpt_builder',
        'credits_code_generate', 'credits_code_fix', 'credits_code_explain',
        'credits_code_optimize', 'credits_code_review',
    ];
    foreach ($credit_fields as $field) {
        $current[$field] = max(1, (int)($_POST[$field] ?? 1));
    }
    update_option('aisp_settings', $current);
    $saved = true;
}

// افزودن/کسر کردیت دستی
if (isset($_POST['aisp_manual_credit']) && check_admin_referer('aisp_manual_credit')) {
    $user_id = (int)$_POST['target_user_id'];
    $amount  = (int)$_POST['credit_amount'];
    $note    = sanitize_text_field($_POST['credit_note'] ?? '');
    $type    = sanitize_key($_POST['credit_type'] ?? 'add');

    $credits_manager = new AISP_Credits();

    if ($type === 'add') {
        $result = $credits_manager->admin_add_credits($user_id, $amount, $note);
    } else {
        $result = $credits_manager->admin_deduct_credits($user_id, $amount, $note);
    }
    $manual_result = $result;
}

// لیست تراکنش‌های اخیر
$recent_transactions = $db->get_users_list(5);
?>

<div class="aisp-admin-wrap" dir="rtl">

    <?php AISP_Admin::render_page_header('مدیریت کردیت', 'تنظیم هزینه سرویس‌ها و مدیریت کردیت کاربران', '💳'); ?>

    <?php if (!empty($saved)): ?>
        <?php AISP_Admin::render_notice('هزینه‌های کردیت با موفقیت ذخیره شد ✓'); ?>
    <?php endif; ?>

    <?php if (!empty($manual_result)): ?>
        <?php AISP_Admin::render_notice(
            $manual_result['message'],
            $manual_result['success'] ? 'success' : 'error'
        ); ?>
    <?php endif; ?>

    <div class="aisp-credits-grid">

        <!-- هزینه کردیت هر سرویس -->
        <div class="aisp-card aisp-card-large">
            <div class="aisp-card-header">
                <h3>⚡ هزینه کردیت سرویس‌ها</h3>
                <p class="aisp-card-desc">مشخص کنید هر درخواست چند کردیت مصرف می‌کند</p>
            </div>
            <div class="aisp-card-body">
                <form method="post">
                    <?php wp_nonce_field('aisp_credits_settings'); ?>
                    <input type="hidden" name="aisp_save_credits" value="1">

                    <div class="aisp-credits-table">
                        <div class="aisp-credits-table-header">
                            <span>سرویس</span>
                            <span>توضیح</span>
                            <span>کردیت</span>
                        </div>

                        <?php
                        $services = [
                            ['credits_chatbot',        '🤖 چت‌بات',          'هزینه هر پیام در چت‌بات'],
                            ['credits_image',          '🎨 تولید تصویر',     'هزینه هر تصویر تولیدی'],
                            ['credits_gpt_builder',    '🏗️ GPT Builder',     'هزینه هر پیام در GPT سفارشی'],
                            ['credits_code_generate',  '💻 تولید کد',        'هزینه تولید کد جدید'],
                            ['credits_code_fix',       '🐛 رفع باگ',         'هزینه رفع اشکال کد'],
                            ['credits_code_explain',   '📖 توضیح کد',        'هزینه توضیح کد'],
                            ['credits_code_optimize',  '⚡ بهینه‌سازی کد',   'هزینه بهینه‌سازی کد'],
                            ['credits_code_review',    '🔍 بررسی کد',        'هزینه Code Review'],
                        ];
                        foreach ($services as [$key, $label, $desc]): ?>
                        <div class="aisp-credits-table-row">
                            <span class="aisp-service-label"><?php echo $label; ?></span>
                            <span class="aisp-service-desc"><?php echo esc_html($desc); ?></span>
                            <div class="aisp-credit-input-wrap">
                                <input type="number"
                                       name="<?php echo esc_attr($key); ?>"
                                       value="<?php echo (int)aisp_get_option($key, 2); ?>"
                                       min="1" max="1000"
                                       class="aisp-credit-input">
                                <span class="aisp-credit-label">کردیت</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="aisp-form-actions">
                        <button type="submit" class="aisp-btn aisp-btn-primary">
                            💾 ذخیره هزینه‌ها
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- سایدبار -->
        <div class="aisp-credits-sidebar">

            <!-- افزودن/کسر کردیت -->
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>👤 مدیریت کردیت کاربر</h3>
                </div>
                <div class="aisp-card-body">
                    <form method="post" id="aisp-manual-credit-form">
                        <?php wp_nonce_field('aisp_manual_credit'); ?>
                        <input type="hidden" name="aisp_manual_credit" value="1">

                        <div class="aisp-form-group">
                            <label>جستجو و انتخاب کاربر</label>
                            <select name="target_user_id" class="aisp-select aisp-user-search"
                                    id="user-credit-select">
                                <option value="">جستجو کنید...</option>
                            </select>
                        </div>

                        <div class="aisp-form-group" id="user-current-credits" style="display:none">
                            <div class="aisp-user-credit-info">
                                <span>کردیت فعلی:</span>
                                <strong id="user-credits-display">0</strong>
                            </div>
                        </div>

                        <div class="aisp-form-group">
                            <label>نوع عملیات</label>
                            <div class="aisp-radio-group">
                                <label class="aisp-radio-label">
                                    <input type="radio" name="credit_type" value="add" checked>
                                    <span class="aisp-radio-btn add">➕ افزودن</span>
                                </label>
                                <label class="aisp-radio-label">
                                    <input type="radio" name="credit_type" value="deduct">
                                    <span class="aisp-radio-btn deduct">➖ کسر</span>
                                </label>
                            </div>
                        </div>

                        <div class="aisp-form-group">
                            <label>مقدار کردیت</label>
                            <input type="number" name="credit_amount" min="1"
                                   placeholder="مثال: 500" class="aisp-input">
                        </div>

                        <div class="aisp-form-group">
                            <label>توضیح (اختیاری)</label>
                            <input type="text" name="credit_note"
                                   placeholder="دلیل تغییر کردیت" class="aisp-input">
                        </div>

                        <button type="submit" class="aisp-btn aisp-btn-primary aisp-btn-full">
                            اعمال تغییر
                        </button>
                    </form>
                </div>
            </div>

            <!-- جدول کردیت‌ها -->
            <div class="aisp-card">
                <div class="aisp-card-header">
                    <h3>📊 جدول مقایسه</h3>
                </div>
                <div class="aisp-card-body">
                    <?php
                    $plans = aisp_get_option('plans', []);
                    foreach ($plans as $plan): ?>
                    <div class="aisp-plan-credit-row"
                         style="border-right: 4px solid <?php echo esc_attr($plan['color'] ?? '#6366f1'); ?>">
                        <strong><?php echo esc_html($plan['name']); ?></strong>
                        <div class="aisp-plan-credit-stats">
                            <span><?php echo number_format($plan['credits']); ?> کردیت</span>
                            <?php
                            $chat_cost = (int)aisp_get_option('credits_chatbot', 2);
                            $chats     = $chat_cost > 0 ? floor($plan['credits'] / $chat_cost) : 0;
                            ?>
                            <small>≈ <?php echo number_format($chats); ?> پیام چت</small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>

</div>
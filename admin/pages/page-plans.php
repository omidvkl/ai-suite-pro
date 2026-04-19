<?php
if (!defined('ABSPATH')) exit;

if (isset($_POST['aisp_save_plans']) && check_admin_referer('aisp_plans_settings')) {
    $current = get_option('aisp_settings', []);
    $plans   = [];

    if (!empty($_POST['plans']) && is_array($_POST['plans'])) {
        foreach ($_POST['plans'] as $plan) {
            $features = isset($plan['features']) && is_array($plan['features'])
                ? array_map('sanitize_key', $plan['features'])
                : [];
            $models = isset($plan['chat_models']) && is_array($plan['chat_models'])
                ? array_map('sanitize_text_field', $plan['chat_models'])
                : [];

            $plans[] = [
                'woo_product_id' => (int)($plan['woo_product_id'] ?? 0),
                'name'           => sanitize_text_field($plan['name'] ?? ''),
                'slug'           => sanitize_key($plan['slug'] ?? ''),
                'credits'        => (int)($plan['credits'] ?? 0),
                'price'          => (int)($plan['price'] ?? 0),
                'features'       => $features,
                'chat_models'    => $models,
                'max_gpts'       => (int)($plan['max_gpts'] ?? 1),
                'color'          => sanitize_hex_color($plan['color'] ?? '#6366f1'),
            ];
        }
    }

    $current['plans'] = $plans;
    update_option('aisp_settings', $current);
    $saved = true;
}

$plans = aisp_get_option('plans', []);

// دریافت محصولات ووکامرس
$woo_products = [];
if (function_exists('wc_get_products')) {
    $products = wc_get_products(['limit' => -1, 'status' => 'publish']);
    foreach ($products as $product) {
        $woo_products[$product->get_id()] = $product->get_name();
    }
}

$all_features = [
    'chatbot'     => '🤖 چت‌بات',
    'image'       => '🎨 تولید تصویر',
    'gpt_builder' => '🏗️ GPT Builder',
    'code'        => '💻 ویرایشگر کد',
];

$all_models = [
    'gapgpt-qwen-3.5' => 'GapGPT Qwen 3.5',
    'gpt-4o'          => 'GPT-4o',
    'gpt-4o-mini'     => 'GPT-4o Mini',
    'gpt-3.5-turbo'   => 'GPT-3.5 Turbo',
    'claude-3-opus'   => 'Claude 3 Opus',
    'claude-3-sonnet' => 'Claude 3 Sonnet',
    'gemini-pro'      => 'Gemini Pro',
];
?>

<div class="aisp-admin-wrap" dir="rtl">

    <?php AISP_Admin::render_page_header('مدیریت پلن‌ها', 'اتصال پلن‌ها به محصولات ووکامرس', '📦'); ?>

    <?php if (!empty($saved)): ?>
        <?php AISP_Admin::render_notice('پلن‌ها با موفقیت ذخیره شدند ✓'); ?>
    <?php endif; ?>

    <?php if (!class_exists('WooCommerce')): ?>
    <div class="aisp-notice aisp-notice-warning">
        ⚠️ ووکامرس نصب نیست. برای استفاده از سیستم پلن، ووکامرس را نصب کنید.
    </div>
    <?php endif; ?>

    <div class="aisp-info-box aisp-mb-4">
        <h4>📌 راهنما:</h4>
        <ol>
            <li>در ووکامرس سه محصول ساده ایجاد کنید (برنزی، نقره‌ای، طلایی)</li>
            <li>ID هر محصول را از ووکامرس کپی کرده و اینجا وارد کنید</li>
            <li>کردیت و ویژگی‌های هر پلن را تنظیم کنید</li>
            <li>بعد از خرید، کردیت به صورت خودکار به کاربر اضافه می‌شود</li>
        </ol>
    </div>

    <form method="post" id="aisp-plans-form">
        <?php wp_nonce_field('aisp_plans_settings'); ?>
        <input type="hidden" name="aisp_save_plans" value="1">

        <div class="aisp-plans-container" id="plans-container">
            <?php foreach ($plans as $index => $plan): ?>
            <?php include __DIR__ . '/partials/plan-item.php'; ?>
            <?php endforeach; ?>
        </div>

        <div class="aisp-form-actions aisp-space-between">
            <button type="button" class="aisp-btn aisp-btn-outline" id="add-plan-btn">
                ➕ افزودن پلن جدید
            </button>
            <button type="submit" class="aisp-btn aisp-btn-primary">
                💾 ذخیره همه پلن‌ها
            </button>
        </div>

    </form>

    <!-- Template برای پلن جدید (مخفی) -->
    <template id="plan-template">
        <?php
        $plan  = ['name'=>'','slug'=>'','credits'=>0,'price'=>0,'features'=>[],'chat_models'=>[],'max_gpts'=>1,'color'=>'#6366f1','woo_product_id'=>0];
        $index = '__INDEX__';
        include __DIR__ . '/partials/plan-item.php';
        ?>
    </template>

</div>
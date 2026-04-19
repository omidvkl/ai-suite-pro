<?php
if (!defined('ABSPATH')) exit;
$woo   = new AISP_WooCommerce();
$plans = aisp_get_option('plans', []);
$title = aisp_get_option('msg_upgrade_title', '🏗️ دستیار اختصاصی بسازید');
$sub   = aisp_get_option('msg_upgrade_subtitle', 'برای ساخت GPT اختصاصی یک پلن انتخاب کنید');
$btn   = aisp_get_option('msg_upgrade_btn', 'خرید پلن');
?>
<div class="aisp-upgrade-wrapper" dir="rtl">
    <div class="aisp-upgrade-header">
        <div class="aisp-upgrade-badge">🏗️ GPT Builder</div>
        <h2 class="aisp-upgrade-title"><?php echo esc_html($title); ?></h2>
        <p class="aisp-upgrade-subtitle"><?php echo esc_html($sub); ?></p>
    </div>

    <div class="aisp-upgrade-features-grid">
        <?php
        $features = [
            ['🎯', 'شخصی‌سازی کامل', 'System Prompt دلخواه تعریف کنید'],
            ['🧠', 'هوش مصنوعی پیشرفته', 'از بهترین مدل‌های AI استفاده کنید'],
            ['🔗', 'اشتراک‌گذاری', 'GPT خود را با دیگران به اشتراک بگذارید'],
            ['📊', 'آمار استفاده', 'تعداد استفاده از GPT خود را ببینید'],
        ];
        foreach ($features as [$icon, $title_f, $desc]): ?>
        <div class="aisp-upgrade-feature">
            <span class="aisp-feature-icon"><?php echo $icon; ?></span>
            <h4><?php echo esc_html($title_f); ?></h4>
            <p><?php echo esc_html($desc); ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="aisp-plans-grid">
        <?php foreach ($plans as $index => $plan):
            if (!in_array('gpt_builder', $plan['features'] ?? [])) continue;
            $product_data = null;
            if (!empty($plan['woo_product_id']) && function_exists('wc_get_product')) {
                $product_data = $woo->get_product_display_data($plan['woo_product_id']);
            }
            $is_popular = $index === 1;
        ?>
        <div class="aisp-plan-card <?php echo $is_popular ? 'popular' : ''; ?>"
             style="--plan-color:<?php echo esc_attr($plan['color'] ?? '#6366f1'); ?>">
            <?php if ($is_popular): ?>
            <div class="aisp-plan-popular-badge">⭐ پرفروش</div>
            <?php endif; ?>
            <div class="aisp-plan-card-header">
                <div class="aisp-plan-icon" style="background:<?php echo esc_attr($plan['color'] ?? '#6366f1'); ?>20">
                    <?php echo ['🥉','🥈','🥇'][$index] ?? '⭐'; ?>
                </div>
                <h3><?php echo esc_html($plan['name']); ?></h3>
                <div class="aisp-plan-credits">
                    <strong><?php echo number_format($plan['credits']); ?></strong>
                    <span>کردیت</span>
                </div>
                <div style="font-size:0.8rem;color:var(--aisp-text-light);margin-top:4px">
                    تا <?php echo $plan['max_gpts']; ?> GPT سفارشی
                </div>
            </div>
            <div class="aisp-plan-price">
                <?php echo $product_data
                    ? $product_data['price_html']
                    : number_format($plan['price']) . ' تومان'; ?>
            </div>
            <a href="<?php echo esc_url($product_data ? $product_data['add_to_cart'] : $woo->get_plans_page_url()); ?>"
               class="aisp-plan-buy-btn <?php echo $is_popular ? 'primary' : 'outline'; ?>">
                <?php echo esc_html($btn); ?>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>
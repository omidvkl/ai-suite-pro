<?php
if (!defined('ABSPATH')) exit;
$woo   = new AISP_WooCommerce();
$plans = aisp_get_option('plans', []);
$title = aisp_get_option('msg_upgrade_title', '🎨 تصاویر خیره‌کننده با هوش مصنوعی');
$sub   = aisp_get_option('msg_upgrade_subtitle', 'برای تولید تصویر یک پلن انتخاب کنید');
$btn   = aisp_get_option('msg_upgrade_btn', 'خرید پلن');
?>
<div class="aisp-upgrade-wrapper" dir="rtl">
    <div class="aisp-upgrade-header">
        <div class="aisp-upgrade-badge">🎨 تولید تصویر AI</div>
        <h2 class="aisp-upgrade-title"><?php echo esc_html($title); ?></h2>
        <p class="aisp-upgrade-subtitle"><?php echo esc_html($sub); ?></p>
    </div>

    <!-- پیش‌نمایش تصاویر -->
    <div class="aisp-image-upgrade-preview">
        <div class="aisp-preview-images">
            <div class="aisp-preview-img-card" style="background:linear-gradient(135deg,#ec4899,#8b5cf6)">
                <span>🌸</span><p>طبیعت</p>
            </div>
            <div class="aisp-preview-img-card" style="background:linear-gradient(135deg,#3b82f6,#06b6d4)">
                <span>🏙️</span><p>شهر</p>
            </div>
            <div class="aisp-preview-img-card" style="background:linear-gradient(135deg,#f59e0b,#ef4444)">
                <span>🎨</span><p>هنری</p>
            </div>
            <div class="aisp-preview-img-card" style="background:linear-gradient(135deg,#10b981,#059669)">
                <span>🤖</span><p>تکنولوژی</p>
            </div>
        </div>
        <div class="aisp-preview-blur">
            <div class="aisp-preview-lock">
                <span class="aisp-lock-icon">🔒</span>
                <p>برای دسترسی یک پلن خریداری کنید</p>
            </div>
        </div>
    </div>

    <!-- پلن‌ها -->
    <div class="aisp-plans-grid">
        <?php foreach ($plans as $index => $plan):
            if (!in_array('image', $plan['features'] ?? [])) continue;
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

    <div class="aisp-upgrade-footer">
        <div class="aisp-guarantee-items">
            <div class="aisp-guarantee-item"><span>🔒</span><small>پرداخت امن</small></div>
            <div class="aisp-guarantee-item"><span>⚡</span><small>فعال‌سازی آنی</small></div>
            <div class="aisp-guarantee-item"><span>🎨</span><small>کیفیت بالا</small></div>
        </div>
    </div>
</div>
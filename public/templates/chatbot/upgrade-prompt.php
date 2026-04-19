<?php
if (!defined('ABSPATH')) exit;

$woo      = new AISP_WooCommerce();
$plans    = aisp_get_option('plans', []);
$title    = aisp_get_option('msg_upgrade_title', '🚀 قدرت هوش مصنوعی در دستان شما');
$subtitle = aisp_get_option('msg_upgrade_subtitle', 'برای استفاده یک پلن مناسب انتخاب کنید');
$btn_text = aisp_get_option('msg_upgrade_btn', 'مشاهده پلن‌ها و خرید');

$all_features = [
    'chatbot'     => ['icon' => '🤖', 'label' => 'چت‌بات هوشمند'],
    'image'       => ['icon' => '🎨', 'label' => 'تولید تصویر'],
    'gpt_builder' => ['icon' => '🏗️', 'label' => 'GPT Builder'],
    'code'        => ['icon' => '💻', 'label' => 'ویرایشگر کد'],
];
?>

<div class="aisp-upgrade-wrapper" dir="rtl">

    <!-- هدر -->
    <div class="aisp-upgrade-header">
        <div class="aisp-upgrade-badge">✨ ارتقا به پریمیوم</div>
        <h2 class="aisp-upgrade-title"><?php echo esc_html($title); ?></h2>
        <p class="aisp-upgrade-subtitle"><?php echo esc_html($subtitle); ?></p>
    </div>

    <!-- پیش‌نمایش چت‌بات (blur شده) -->
    <div class="aisp-upgrade-preview">
        <div class="aisp-preview-chat">
            <div class="aisp-preview-msg assistant">
                <div class="aisp-preview-avatar">AI</div>
                <div class="aisp-preview-bubble">سلام! چطور می‌تونم کمکتون کنم؟</div>
            </div>
            <div class="aisp-preview-msg user">
                <div class="aisp-preview-bubble">یک متن تبلیغاتی بنویس</div>
            </div>
            <div class="aisp-preview-msg assistant">
                <div class="aisp-preview-avatar">AI</div>
                <div class="aisp-preview-bubble">البته! محصول یا خدمت شما چیست؟ من می‌توانم یک متن جذاب و...</div>
            </div>
        </div>
        <div class="aisp-preview-blur">
            <div class="aisp-preview-lock">
                <span class="aisp-lock-icon">🔒</span>
                <p>برای دسترسی یک پلن خریداری کنید</p>
            </div>
        </div>
    </div>

    <!-- کارت‌های پلن -->
    <div class="aisp-plans-grid">
        <?php foreach ($plans as $index => $plan):
            $product_data = null;
            if (!empty($plan['woo_product_id']) && function_exists('wc_get_product')) {
                $product_data = $woo->get_product_display_data($plan['woo_product_id']);
            }
            $is_popular = $index === 1;
        ?>
        <div class="aisp-plan-card <?php echo $is_popular ? 'popular' : ''; ?>"
             style="--plan-color: <?php echo esc_attr($plan['color'] ?? '#6366f1'); ?>">

            <?php if ($is_popular): ?>
            <div class="aisp-plan-popular-badge">⭐ پرفروش‌ترین</div>
            <?php endif; ?>

            <div class="aisp-plan-card-header">
                <div class="aisp-plan-icon" style="background:<?php echo esc_attr($plan['color'] ?? '#6366f1'); ?>20">
                    <?php
                    $icons = ['🥉', '🥈', '🥇'];
                    echo $icons[$index] ?? '⭐';
                    ?>
                </div>
                <h3><?php echo esc_html($plan['name']); ?></h3>
                <div class="aisp-plan-credits">
                    <strong><?php echo number_format($plan['credits']); ?></strong>
                    <span>کردیت</span>
                </div>
            </div>

            <div class="aisp-plan-price">
                <?php if ($product_data): ?>
                <span class="aisp-price-amount">
                    <?php echo $product_data['price_html']; ?>
                </span>
                <?php else: ?>
                <span class="aisp-price-amount">
                    <?php echo number_format($plan['price']); ?> تومان
                </span>
                <?php endif; ?>
            </div>

            <!-- ویژگی‌ها -->
            <ul class="aisp-plan-features-list">
                <?php foreach ($all_features as $feat_key => $feat):
                    $has = in_array($feat_key, $plan['features'] ?? []);
                ?>
                <li class="<?php echo $has ? 'has' : 'not'; ?>">
                    <?php echo $has ? '✓' : '✗'; ?>
                    <?php echo $feat['icon']; ?>
                    <?php echo esc_html($feat['label']); ?>
                </li>
                <?php endforeach; ?>
                <li class="has">✓ 🤖 <?php echo $plan['max_gpts']; ?> GPT سفارشی</li>
            </ul>

            <!-- دکمه خرید -->
            <?php if ($product_data): ?>
            <a href="<?php echo esc_url($product_data['add_to_cart']); ?>"
               class="aisp-plan-buy-btn <?php echo $is_popular ? 'primary' : 'outline'; ?>"
               style="<?php echo $is_popular ? 'background:' . esc_attr($plan['color'] ?? '#6366f1') . ';border-color:' . esc_attr($plan['color'] ?? '#6366f1') : ''; ?>">
                <?php echo esc_html($btn_text); ?>
            </a>
            <?php else: ?>
            <a href="<?php echo esc_url($woo->get_plans_page_url()); ?>"
               class="aisp-plan-buy-btn <?php echo $is_popular ? 'primary' : 'outline'; ?>">
                <?php echo esc_html($btn_text); ?>
            </a>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>
    </div>

    <!-- ضمانت -->
    <div class="aisp-upgrade-footer">
        <div class="aisp-guarantee-items">
            <div class="aisp-guarantee-item">
                <span>🔒</span>
                <small>پرداخت امن</small>
            </div>
            <div class="aisp-guarantee-item">
                <span>⚡</span>
                <small>فعال‌سازی آنی</small>
            </div>
            <div class="aisp-guarantee-item">
                <span>🎯</span>
                <small>پشتیبانی ۲۴/۷</small>
            </div>
        </div>
    </div>

</div>
<?php
if (!defined('ABSPATH')) exit;
$woo   = new AISP_WooCommerce();
$plans = aisp_get_option('plans', []);
$title = aisp_get_option('msg_upgrade_title', '💻 کدنویسی هوشمند با AI');
$sub   = aisp_get_option('msg_upgrade_subtitle', 'برای استفاده از ویرایشگر کد یک پلن انتخاب کنید');
$btn   = aisp_get_option('msg_upgrade_btn', 'خرید پلن');

$code_features = [
    ['✨', 'تولید کد', 'کد دلخواه خود را با AI بنویسید'],
    ['🐛', 'رفع باگ', 'باگ‌های کدتان را خودکار پیدا و رفع کنید'],
    ['📖', 'توضیح کد', 'درک کامل هر خط کد با توضیح AI'],
    ['⚡', 'بهینه‌سازی', 'کدتان را سریع‌تر و تمیزتر کنید'],
    ['🔍', 'Code Review', 'بررسی حرفه‌ای کیفیت کد'],
    ['💻', '20+ زبان', 'پشتیبانی از تمام زبان‌های محبوب'],
];
?>
<div class="aisp-upgrade-wrapper" dir="rtl">
    <div class="aisp-upgrade-header">
        <div class="aisp-upgrade-badge">💻 ویرایشگر کد هوشمند</div>
        <h2 class="aisp-upgrade-title"><?php echo esc_html($title); ?></h2>
        <p class="aisp-upgrade-subtitle"><?php echo esc_html($sub); ?></p>
    </div>

    <!-- پیش‌نمایش کد -->
    <div class="aisp-code-upgrade-preview">
        <div class="aisp-code-preview-header">
            <div class="aisp-editor-dots">
                <span style="background:#ef4444"></span>
                <span style="background:#f59e0b"></span>
                <span style="background:#10b981"></span>
            </div>
            <span style="color:rgba(255,255,255,0.4);font-size:0.8rem">code.py</span>
        </div>
        <div class="aisp-code-preview-body">
<pre><code class="aisp-preview-code"><span style="color:#cba6f7">def</span> <span style="color:#89b4fa">fibonacci</span>(n):
    <span style="color:#a6e3a1">"""تولید دنباله فیبوناچی"""</span>
    <span style="color:#cba6f7">if</span> n <= <span style="color:#fab387">1</span>:
        <span style="color:#cba6f7">return</span> n
    <span style="color:#cba6f7">return</span> fibonacci(n-<span style="color:#fab387">1</span>) + fibonacci(n-<span style="color:#fab387">2</span>)</code></pre>
        </div>
        <div class="aisp-preview-blur">
            <div class="aisp-preview-lock">
                <span class="aisp-lock-icon">🔒</span>
                <p>برای دسترسی یک پلن خریداری کنید</p>
            </div>
        </div>
    </div>

    <!-- ویژگی‌ها -->
    <div class="aisp-upgrade-features-grid">
        <?php foreach ($code_features as [$icon, $title_f, $desc]): ?>
        <div class="aisp-upgrade-feature">
            <span class="aisp-feature-icon"><?php echo $icon; ?></span>
            <h4><?php echo esc_html($title_f); ?></h4>
            <p><?php echo esc_html($desc); ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="aisp-plans-grid">
        <?php foreach ($plans as $index => $plan):
            if (!in_array('code', $plan['features'] ?? [])) continue;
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
</div>
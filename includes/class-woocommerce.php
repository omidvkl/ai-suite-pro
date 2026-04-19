<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس یکپارچه‌سازی با ووکامرس
 */
class AISP_WooCommerce {

    private AISP_Database $db;
    private AISP_Credits $credits;

    public function __construct() {
        $this->db      = AISP_Database::get_instance();
        $this->credits = new AISP_Credits();
    }

    // ==========================================
    // ORDER HANDLERS
    // ==========================================

    /**
     * هندل کردن تکمیل سفارش
     */
    public function handle_order_completed(int $order_id): void {

        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_user_id();
        if (!$user_id) return;

        // بررسی آیتم‌های سفارش
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $plan       = $this->get_plan_by_product_id($product_id);

            if (!$plan) continue;

            // اضافه کردن پلن به کاربر
            $this->assign_plan_to_user($user_id, $plan, $order_id);
        }
    }

    /**
     * هندل کردن فعال‌سازی اشتراک
     */
    public function handle_subscription_active($subscription): void {

        if (!is_object($subscription)) return;

        $user_id = $subscription->get_user_id();
        if (!$user_id) return;

        foreach ($subscription->get_items() as $item) {
            $product_id = $item->get_product_id();
            $plan       = $this->get_plan_by_product_id($product_id);

            if (!$plan) continue;

            $this->assign_plan_to_user($user_id, $plan, $subscription->get_id());
        }
    }

    /**
     * اختصاص پلن به کاربر
     */
    private function assign_plan_to_user(
        int   $user_id,
        array $plan,
        int   $reference_id = 0
    ): void {

        // تاریخ انقضا (30 روز از امروز)
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

        // به‌روزرسانی اطلاعات پلن کاربر
        $this->db->upsert_user_meta($user_id, [
            'plan_id'          => $plan['woo_product_id'],
            'plan_name'        => $plan['name'],
            'plan_expires'     => $expires,
        ]);

        // اضافه کردن کردیت
        $this->credits->add_credits(
            $user_id,
            (int)$plan['credits'],
            "خرید پلن {$plan['name']} - {$plan['credits']} کردیت",
            'purchase',
            (string)$reference_id
        );

        // ارسال ایمیل اطلاع‌رسانی
        $this->send_plan_activation_email($user_id, $plan, $expires);

        // لاگ
        error_log("AISP: Plan '{$plan['name']}' assigned to user #{$user_id} - {$plan['credits']} credits added");
    }

    /**
     * پیدا کردن پلن با ID محصول
     */
    public function get_plan_by_product_id(int $product_id): ?array {
        $plans = aisp_get_option('plans', []);

        foreach ($plans as $plan) {
            if ((int)($plan['woo_product_id'] ?? 0) === $product_id) {
                return $plan;
            }
        }
        return null;
    }

    /**
     * ارسال ایمیل فعال‌سازی پلن
     */
    private function send_plan_activation_email(
        int    $user_id,
        array  $plan,
        string $expires
    ): void {

        $user = get_userdata($user_id);
        if (!$user || empty($user->user_email)) return;

        $subject = "پلن {$plan['name']} فعال شد - " . get_bloginfo('name');
        $message = "
        <div dir='rtl' style='font-family:Tahoma,sans-serif;direction:rtl'>
            <h2>پلن شما فعال شد! 🎉</h2>
            <p>کاربر عزیز،</p>
            <p>پلن <strong>{$plan['name']}</strong> با موفقیت به حساب شما اضافه شد.</p>
            <table style='width:100%;border-collapse:collapse;margin:20px 0'>
                <tr>
                    <td style='padding:10px;background:#f9f9f9;border:1px solid #eee'>نام پلن</td>
                    <td style='padding:10px;border:1px solid #eee'>{$plan['name']}</td>
                </tr>
                <tr>
                    <td style='padding:10px;background:#f9f9f9;border:1px solid #eee'>کردیت افزوده شده</td>
                    <td style='padding:10px;border:1px solid #eee'>" . number_format($plan['credits']) . " کردیت</td>
                </tr>
                <tr>
                    <td style='padding:10px;background:#f9f9f9;border:1px solid #eee'>تاریخ انقضا</td>
                    <td style='padding:10px;border:1px solid #eee'>" . date('Y/m/d', strtotime($expires)) . "</td>
                </tr>
            </table>
            <p><a href='" . home_url() . "' style='background:#6366f1;color:white;padding:12px 24px;border-radius:8px;text-decoration:none'>شروع استفاده</a></p>
        </div>";

        wp_mail($user->user_email, $subject, $message, [
            'Content-Type: text/html; charset=UTF-8',
        ]);
    }

    // ==========================================
    // WOOCOMMERCE HELPERS
    // ==========================================

    /**
     * دریافت لینک صفحه پلن‌ها
     */
    public function get_plans_page_url(): string {
        $page_id = aisp_get_option('plans_page_id', 0);
        if ($page_id) return get_permalink($page_id);

        // اگر صفحه خاصی تنظیم نشده، به shop می‌رویم
        return function_exists('wc_get_page_permalink')
            ? wc_get_page_permalink('shop')
            : home_url('/shop');
    }

    /**
     * دریافت لینک خرید یک پلن خاص
     */
    public function get_plan_purchase_url(array $plan): string {
        $product_id = $plan['woo_product_id'] ?? 0;
        if (!$product_id) return $this->get_plans_page_url();

        $product = wc_get_product($product_id);
        if (!$product) return $this->get_plans_page_url();

        return $product->add_to_cart_url();
    }

    /**
     * دریافت اطلاعات محصول ووکامرس برای نمایش
     */
    public function get_product_display_data(int $product_id): ?array {
        $product = wc_get_product($product_id);
        if (!$product) return null;

        return [
            'id'          => $product_id,
            'name'        => $product->get_name(),
            'price'       => $product->get_price(),
            'price_html'  => $product->get_price_html(),
            'url'         => $product->get_permalink(),
            'add_to_cart' => $product->add_to_cart_url(),
        ];
    }

    /**
     * بررسی خرید قبلی کاربر
     */
    public function user_has_purchased(int $user_id, int $product_id): bool {
        if (!function_exists('wc_customer_bought_product')) return false;

        $user = get_userdata($user_id);
        if (!$user) return false;

        return wc_customer_bought_product(
            $user->user_email,
            $user_id,
            $product_id
        );
    }
}
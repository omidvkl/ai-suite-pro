<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس مدیریت احراز هویت با شماره موبایل
 */
class AISP_Auth {

    private AISP_Database $db;

    public function __construct() {
        $this->db = AISP_Database::get_instance();
    }

    // ==========================================
    // OTP GENERATION & SEND
    // ==========================================

    /**
     * ارسال کد OTP
     */
    public function send_otp(string $mobile): array {

        // اعتبارسنجی شماره موبایل
        $validation = $this->validate_mobile($mobile);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message']];
        }

        // نرمال‌سازی شماره
        $mobile = $this->normalize_mobile($mobile);

        // بررسی Rate Limiting (حداکثر 3 بار در 10 دقیقه)
        if ($this->is_rate_limited($mobile)) {
            return [
                'success' => false,
                'message' => 'تعداد درخواست‌های شما زیاد است. لطفاً ۱۰ دقیقه صبر کنید.'
            ];
        }

        // تولید کد OTP
        $otp_length = (int)aisp_get_option('otp_length', 6);
        $otp = $this->generate_otp($otp_length);

        // ذخیره OTP در دیتابیس
        $expiry = (int)aisp_get_option('otp_expiry_minutes', 5);
        $saved = $this->db->save_otp($mobile, $otp, $expiry);

        if (!$saved) {
            return ['success' => false, 'message' => 'خطا در ذخیره‌سازی کد تایید'];
        }

        // ارسال OTP
        $send_result = $this->send_sms($mobile, $otp);

        if (!$send_result['success']) {
            // در محیط توسعه، کد را برمی‌گردانیم
            if (defined('WP_DEBUG') && WP_DEBUG) {
                return [
                    'success' => true,
                    'message' => "کد تایید (حالت توسعه): {$otp}",
                    'debug_otp' => $otp,
                ];
            }
            return ['success' => false, 'message' => $send_result['message']];
        }

        return [
            'success' => true,
            'message' => "کد تایید به شماره {$this->mask_mobile($mobile)} ارسال شد",
            'expiry'  => $expiry,
        ];
    }

    /**
     * تایید OTP و ورود/ثبت‌نام
     */
    public function verify_otp_and_login(string $mobile, string $otp): array {

        $mobile = $this->normalize_mobile($mobile);

        // تایید OTP از دیتابیس
        $verify = $this->db->verify_otp($mobile, $otp);

        if (!$verify['success']) {
            return $verify;
        }

        // پیدا کردن یا ساختن کاربر وردپرس
        $user_result = $this->get_or_create_user($mobile);

        if (!$user_result['success']) {
            return $user_result;
        }

        $user_id = $user_result['user_id'];
        $is_new  = $user_result['is_new'];

        // لاگین کاربر
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);
        do_action('wp_login', get_userdata($user_id)->user_login, get_userdata($user_id));

        return [
            'success'  => true,
            'message'  => $is_new ? 'ثبت‌نام با موفقیت انجام شد' : 'ورود با موفقیت انجام شد',
            'is_new'   => $is_new,
            'user_id'  => $user_id,
            'redirect' => $this->get_redirect_url(),
        ];
    }

    /**
     * پیدا کردن یا ساختن کاربر
     */
    private function get_or_create_user(string $mobile): array {

        // بررسی در جدول خودمان
        $user_meta = $this->db->get_user_by_mobile($mobile);

        if ($user_meta) {
            // کاربر موجود است
            $wp_user = get_user_by('id', $user_meta->user_id);
            if ($wp_user) {
                return [
                    'success' => true,
                    'user_id' => $user_meta->user_id,
                    'is_new'  => false,
                ];
            }
        }

        // ساخت کاربر جدید در وردپرس
        $username  = 'user_' . $mobile;
        $email     = $mobile . '@aisp.local';
        $password  = wp_generate_password(20, true);

        // بررسی تکراری نبودن username
        if (username_exists($username)) {
            $username = $username . '_' . time();
        }

        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            return [
                'success' => false,
                'message' => 'خطا در ایجاد حساب کاربری: ' . $user_id->get_error_message(),
            ];
        }

        // تنظیم نقش کاربر
        $user = new WP_User($user_id);
        $user->set_role('subscriber');

        // ذخیره اطلاعات در جدول ما
        $saved = $this->db->upsert_user_meta($user_id, [
            'mobile'            => $mobile,
            'credits_remaining' => 0,
            'is_active'         => 1,
        ]);

        if (!$saved) {
            // اگر ذخیره ناموفق بود، کاربر وردپرس را هم حذف می‌کنیم
            wp_delete_user($user_id);
            return [
                'success' => false,
                'message' => 'خطا در ذخیره اطلاعات کاربر',
            ];
        }

        // ذخیره شماره موبایل در wp_usermeta هم
        update_user_meta($user_id, 'aisp_mobile', $mobile);
        update_user_meta($user_id, 'billing_phone', $mobile);

        return [
            'success' => true,
            'user_id' => $user_id,
            'is_new'  => true,
        ];
    }

    // ==========================================
    // SMS PROVIDERS
    // ==========================================

    /**
     * ارسال SMS
     */
    private function send_sms(string $mobile, string $otp): array {
        $provider = aisp_get_option('sms_provider', 'none');

        $message_template = aisp_get_option('msg_otp_text', 'کد تایید شما: {otp}');
        $message = str_replace('{otp}', $otp, $message_template);

        return match($provider) {
            'melipayamak' => $this->send_via_melipayamak($mobile, $message),
            'kavenegar'   => $this->send_via_kavenegar($mobile, $message, $otp),
            'smsir'       => $this->send_via_smsir($mobile, $message),
            'farapayamak' => $this->send_via_farapayamak($mobile, $message),
            'ghasedak'    => $this->send_via_ghasedak($mobile, $message),
            default       => $this->send_mock_sms($mobile, $otp),
        };
    }

    /**
     * ارسال از طریق ملی پیامک
     */
    private function send_via_melipayamak(string $mobile, string $message): array {
        $api_key = aisp_get_option('sms_api_key', '');
        $sender  = aisp_get_option('sms_sender', '');

        if (empty($api_key) || empty($sender)) {
            return ['success' => false, 'message' => 'تنظیمات SMS ناقص است'];
        }

        $response = wp_remote_post('https://rest.payamak-panel.com/api/SendSMS/SendSMS', [
            'timeout' => 10,
            'body'    => [
                'username'   => $api_key,
                'password'   => aisp_get_option('sms_password', ''),
                'to'         => $mobile,
                'from'       => $sender,
                'text'       => $message,
                'isFlash'    => false,
            ],
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => 'خطا در ارسال پیامک: ' . $response->get_error_message()];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $ret_status = $body['RetStatus'] ?? 0;

        return [
            'success' => $ret_status === 1,
            'message' => $ret_status === 1 ? 'پیامک ارسال شد' : 'خطا در ارسال پیامک',
        ];
    }

    /**
     * ارسال از طریق کاوه‌نگار
     */
    private function send_via_kavenegar(string $mobile, string $message, string $otp): array {
        $api_key  = aisp_get_option('sms_api_key', '');
        $template = aisp_get_option('sms_kavenegar_template', '');

        if (empty($api_key)) {
            return ['success' => false, 'message' => 'API Key کاوه‌نگار تنظیم نشده'];
        }

        // اگر template داشت از Lookup استفاده کن
        if (!empty($template)) {
            $url = "https://api.kavenegar.com/v1/{$api_key}/verify/lookup.json";
            $body = ['receptor' => $mobile, 'token' => $otp, 'template' => $template];
        } else {
            $url = "https://api.kavenegar.com/v1/{$api_key}/sms/send.json";
            $body = ['receptor' => $mobile, 'message' => $message, 'sender' => aisp_get_option('sms_sender', '')];
        }

        $response = wp_remote_post($url, [
            'timeout' => 10,
            'body'    => $body,
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $body_data  = json_decode(wp_remote_retrieve_body($response), true);
        $return_val = $body_data['return']['status'] ?? 0;

        return [
            'success' => $return_val === 200,
            'message' => $return_val === 200 ? 'پیامک ارسال شد' : ('کد خطا: ' . $return_val),
        ];
    }

    /**
     * ارسال از طریق SMS.ir
     */
    private function send_via_smsir(string $mobile, string $message): array {
        $api_key = aisp_get_option('sms_api_key', '');

        if (empty($api_key)) {
            return ['success' => false, 'message' => 'API Key SMS.ir تنظیم نشده'];
        }

        $response = wp_remote_post('https://api.sms.ir/v1/send/bulk', [
            'timeout' => 10,
            'headers' => [
                'X-API-KEY'    => $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'lineNumber' => aisp_get_option('sms_sender', ''),
                'MessageText' => $message,
                'Mobiles'    => [$mobile],
            ]),
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return [
            'success' => isset($body['status']) && $body['status'] === 1,
            'message' => $body['message'] ?? 'خطا در ارسال',
        ];
    }

    /**
     * ارسال از طریق فراپیامک
     */
    private function send_via_farapayamak(string $mobile, string $message): array {
        $api_key  = aisp_get_option('sms_api_key', '');
        $username = aisp_get_option('sms_username', '');
        $password = aisp_get_option('sms_password', '');
        $sender   = aisp_get_option('sms_sender', '');

        $response = wp_remote_post('https://ippanel.com/api/select', [
            'timeout' => 10,
            'body'    => json_encode([
                'op'      => 'send',
                'uname'   => $username,
                'pass'    => $password,
                'message' => $message,
                'from'    => $sender,
                'to'      => [$mobile],
            ]),
            'headers' => ['Content-Type' => 'application/json'],
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return [
            'success' => isset($body[0]) && $body[0] > 0,
            'message' => isset($body[0]) && $body[0] > 0 ? 'ارسال موفق' : 'خطا در ارسال',
        ];
    }

    /**
     * ارسال از طریق قاصدک
     */
    private function send_via_ghasedak(string $mobile, string $message): array {
        $api_key = aisp_get_option('sms_api_key', '');
        $sender  = aisp_get_option('sms_sender', '');

        $response = wp_remote_post('https://api.ghasedak.me/v2/sms/send/simple', [
            'timeout' => 10,
            'headers' => [
                'apikey'       => $api_key,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => [
                'receptor'    => $mobile,
                'linenumber'  => $sender,
                'message'     => $message,
            ],
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return [
            'success' => isset($body['result']['code']) && $body['result']['code'] === 200,
            'message' => $body['result']['message'] ?? 'خطا در ارسال',
        ];
    }

    /**
     * حالت Mock (بدون SMS - فقط برای توسعه)
     */
    private function send_mock_sms(string $mobile, string $otp): array {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("AISP OTP for {$mobile}: {$otp}");
            return ['success' => true, 'message' => 'حالت توسعه - کد در لاگ ذخیره شد'];
        }
        return ['success' => false, 'message' => 'سرویس پیامک تنظیم نشده است'];
    }

    // ==========================================
    // USER STATUS CHECKS
    // ==========================================

    /**
     * بررسی وضعیت کاربر جاری
     */
    public function get_current_user_status(): array {

        if (!is_user_logged_in()) {
            return [
                'logged_in'   => false,
                'has_plan'    => false,
                'has_credits' => false,
                'plan'        => null,
                'credits'     => 0,
                'user_id'     => 0,
            ];
        }

        $user_id   = get_current_user_id();
        $user_meta = $this->db->get_user_meta($user_id);

        if (!$user_meta) {
            return [
                'logged_in'   => true,
                'has_plan'    => false,
                'has_credits' => false,
                'plan'        => null,
                'credits'     => 0,
                'user_id'     => $user_id,
            ];
        }

        $has_plan    = $this->has_active_plan($user_meta);
        $credits     = (int)$user_meta->credits_remaining;
        $plan_info   = $has_plan ? $this->get_plan_info($user_meta->plan_id) : null;

        return [
            'logged_in'   => true,
            'has_plan'    => $has_plan,
            'has_credits' => $credits > 0,
            'plan'        => $plan_info,
            'plan_id'     => $user_meta->plan_id,
            'plan_name'   => $user_meta->plan_name,
            'plan_expires'=> $user_meta->plan_expires,
            'credits'     => $credits,
            'user_id'     => $user_id,
            'mobile'      => $user_meta->mobile,
        ];
    }

    /**
     * بررسی داشتن پلن فعال
     */
    public function has_active_plan(?object $user_meta = null): bool {

        if (!$user_meta) {
            if (!is_user_logged_in()) return false;
            $user_meta = $this->db->get_user_meta(get_current_user_id());
        }

        if (!$user_meta || empty($user_meta->plan_id)) return false;
        if (empty($user_meta->plan_expires)) return false;

        return strtotime($user_meta->plan_expires) > time();
    }

    /**
     * بررسی دسترسی به سرویس
     */
    public function can_use_service(string $service, int $user_id = 0): array {

        if (!$user_id) $user_id = get_current_user_id();

        if (!$user_id) {
            return ['can_use' => false, 'reason' => 'not_logged_in'];
        }

        $user_meta = $this->db->get_user_meta($user_id);

        if (!$user_meta) {
            return ['can_use' => false, 'reason' => 'no_plan'];
        }

        if (!$this->has_active_plan($user_meta)) {
            return ['can_use' => false, 'reason' => 'no_plan'];
        }

        // بررسی دسترسی پلن به سرویس
        $plan_info = $this->get_plan_info($user_meta->plan_id);
        if ($plan_info && !empty($plan_info['features'])) {
            if (!in_array($service, $plan_info['features'])) {
                return ['can_use' => false, 'reason' => 'not_in_plan', 'plan' => $plan_info];
            }
        }

        // بررسی کردیت
        $required_credits = $this->get_service_credit_cost($service);
        if ($user_meta->credits_remaining < $required_credits) {
            return [
                'can_use'  => false,
                'reason'   => 'no_credits',
                'credits'  => $user_meta->credits_remaining,
                'required' => $required_credits,
            ];
        }

        return [
            'can_use'  => true,
            'credits'  => $user_meta->credits_remaining,
            'required' => $required_credits,
        ];
    }

    /**
     * دریافت هزینه کردیت سرویس
     */
    public function get_service_credit_cost(string $service): int {
        $costs = [
            'chatbot'        => (int)aisp_get_option('credits_chatbot', 2),
            'image'          => (int)aisp_get_option('credits_image', 15),
            'gpt_builder'    => (int)aisp_get_option('credits_gpt_builder', 3),
            'code_generate'  => (int)aisp_get_option('credits_code_generate', 5),
            'code_fix'       => (int)aisp_get_option('credits_code_fix', 3),
            'code_explain'   => (int)aisp_get_option('credits_code_explain', 2),
            'code_optimize'  => (int)aisp_get_option('credits_code_optimize', 4),
            'code_review'    => (int)aisp_get_option('credits_code_review', 3),
        ];
        return $costs[$service] ?? 1;
    }

    /**
     * دریافت اطلاعات پلن
     */
    public function get_plan_info(?int $plan_id): ?array {
        if (!$plan_id) return null;

        $plans = aisp_get_option('plans', []);

        foreach ($plans as $plan) {
            if ((int)($plan['woo_product_id'] ?? 0) === $plan_id) {
                return $plan;
            }
        }
        return null;
    }

    /**
     * خروج از سیستم
     */
    public function logout(): array {
        wp_logout();
        wp_clear_auth_cookie();
        return [
            'success'  => true,
            'message'  => 'با موفقیت خارج شدید',
            'redirect' => home_url(),
        ];
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * اعتبارسنجی شماره موبایل
     */
    public function validate_mobile(string $mobile): array {
        $mobile = preg_replace('/\D/', '', $mobile);
        $mobile = $this->normalize_mobile($mobile);

        if (empty($mobile)) {
            return ['valid' => false, 'message' => 'شماره موبایل وارد نشده'];
        }

        if (!preg_match('/^09[0-9]{9}$/', $mobile)) {
            return ['valid' => false, 'message' => 'شماره موبایل معتبر نیست (مثال: 09123456789)'];
        }

        return ['valid' => true, 'message' => ''];
    }

    /**
     * نرمال‌سازی شماره موبایل
     */
    public function normalize_mobile(string $mobile): string {
        // حذف کاراکترهای غیرعددی
        $mobile = preg_replace('/\D/', '', $mobile);

        // تبدیل اعداد فارسی/عربی به انگلیسی
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $english = ['0','1','2','3','4','5','6','7','8','9'];
        $mobile  = str_replace($persian, $english, $mobile);
        $mobile  = str_replace($arabic, $english, $mobile);

        // حذف پیش‌شماره کشور
        if (str_starts_with($mobile, '98')) {
            $mobile = '0' . substr($mobile, 2);
        }
        if (str_starts_with($mobile, '+98')) {
            $mobile = '0' . substr($mobile, 3);
        }

        return $mobile;
    }

    /**
     * مخفی‌سازی شماره موبایل
     */
    public function mask_mobile(string $mobile): string {
        if (strlen($mobile) < 8) return $mobile;
        return substr($mobile, 0, 4) . '***' . substr($mobile, -4);
    }

    /**
     * تولید کد OTP
     */
    private function generate_otp(int $length = 6): string {
        $min = (int)str_pad('1', $length, '0');
        $max = (int)str_pad('9', $length, '9');
        return (string)random_int($min, $max);
    }

    /**
     * بررسی Rate Limiting
     */
    private function is_rate_limited(string $mobile): bool {
        global $wpdb;

        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_otp_logs`
                 WHERE mobile = %s 
                 AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)",
                $mobile
            )
        );

        return (int)$count >= 3;
    }

    /**
     * دریافت URL ریدایرکت بعد از لاگین
     */
    private function get_redirect_url(): string {
        $redirect = isset($_POST['redirect_to']) ? esc_url_raw($_POST['redirect_to']) : '';
        return !empty($redirect) ? $redirect : home_url();
    }
}
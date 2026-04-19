<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس مدیریت دیتابیس
 * تمام عملیات CRUD از اینجا انجام می‌شود
 */
class AISP_Database {

    private static ?AISP_Database $instance = null;
    private wpdb $wpdb;

    public static function get_instance(): AISP_Database {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
    }

    // ==========================================
    // USER META
    // ==========================================

    /**
     * دریافت متای کاربر
     */
    public function get_user_meta(int $user_id): ?object {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_user_meta` WHERE user_id = %d",
                $user_id
            )
        );
    }

    /**
     * دریافت کاربر با موبایل
     */
    public function get_user_by_mobile(string $mobile): ?object {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_user_meta` WHERE mobile = %s",
                $mobile
            )
        );
    }

    /**
     * ایجاد یا به‌روزرسانی متای کاربر
     */
    public function upsert_user_meta(int $user_id, array $data): bool {
        $existing = $this->get_user_meta($user_id);

        if ($existing) {
            $result = $this->wpdb->update(
                $this->wpdb->prefix . 'aisp_user_meta',
                $data,
                ['user_id' => $user_id]
            );
        } else {
            $data['user_id'] = $user_id;
            $result = $this->wpdb->insert(
                $this->wpdb->prefix . 'aisp_user_meta',
                $data
            );
        }

        return $result !== false;
    }

    /**
     * به‌روزرسانی کردیت کاربر
     */
    public function update_user_credits(int $user_id, int $credits): bool {
        return $this->wpdb->update(
            $this->wpdb->prefix . 'aisp_user_meta',
            ['credits_remaining' => max(0, $credits)],
            ['user_id' => $user_id]
        ) !== false;
    }

    /**
     * دریافت کردیت باقی‌مانده
     */
    public function get_user_credits(int $user_id): int {
        $result = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT credits_remaining FROM `{$this->wpdb->prefix}aisp_user_meta` WHERE user_id = %d",
                $user_id
            )
        );
        return (int)($result ?? 0);
    }

    // ==========================================
    // CONVERSATIONS
    // ==========================================

    /**
     * ایجاد مکالمه جدید
     */
    public function create_conversation(int $user_id, string $session_id, string $model): int {
        $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_conversations',
            [
                'user_id'    => $user_id,
                'session_id' => $session_id,
                'model_used' => $model,
                'title'      => 'مکالمه جدید',
            ]
        );
        return (int)$this->wpdb->insert_id;
    }

    /**
     * به‌روزرسانی عنوان مکالمه
     */
    public function update_conversation_title(int $conversation_id, string $title): void {
        $this->wpdb->update(
            $this->wpdb->prefix . 'aisp_conversations',
            ['title' => $title],
            ['id' => $conversation_id]
        );
    }

    /**
     * دریافت مکالمات کاربر
     */
    public function get_user_conversations(int $user_id, int $limit = 20, int $offset = 0): array {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_conversations` 
                 WHERE user_id = %d AND is_archived = 0
                 ORDER BY updated_at DESC
                 LIMIT %d OFFSET %d",
                $user_id, $limit, $offset
            )
        ) ?: [];
    }

    /**
     * دریافت مکالمه با session_id
     */
    public function get_conversation_by_session(string $session_id): ?object {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_conversations` WHERE session_id = %s",
                $session_id
            )
        );
    }

    /**
     * حذف مکالمه
     */
    public function delete_conversation(int $conversation_id, int $user_id): bool {
        // حذف پیام‌ها
        $this->wpdb->delete(
            $this->wpdb->prefix . 'aisp_messages',
            ['conversation_id' => $conversation_id]
        );
        // حذف مکالمه
        return $this->wpdb->delete(
            $this->wpdb->prefix . 'aisp_conversations',
            ['id' => $conversation_id, 'user_id' => $user_id]
        ) !== false;
    }

    // ==========================================
    // MESSAGES
    // ==========================================

    /**
     * افزودن پیام
     */
    public function add_message(array $data): int {
        $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_messages',
            [
                'conversation_id' => $data['conversation_id'],
                'user_id'         => $data['user_id'],
                'role'            => $data['role'],
                'content'         => $data['content'],
                'credits_used'    => $data['credits_used'] ?? 0,
                'model_used'      => $data['model_used'] ?? '',
                'tokens_used'     => $data['tokens_used'] ?? 0,
            ]
        );

        // به‌روزرسانی تعداد پیام‌ها در مکالمه
        $this->wpdb->query(
            $this->wpdb->prepare(
                "UPDATE `{$this->wpdb->prefix}aisp_conversations` 
                 SET total_messages = total_messages + 1,
                     total_credits = total_credits + %d,
                     updated_at = NOW()
                 WHERE id = %d",
                $data['credits_used'] ?? 0,
                $data['conversation_id']
            )
        );

        return (int)$this->wpdb->insert_id;
    }

    /**
     * دریافت پیام‌های مکالمه
     */
    public function get_messages(int $conversation_id, int $limit = 50): array {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_messages`
                 WHERE conversation_id = %d
                 ORDER BY created_at ASC
                 LIMIT %d",
                $conversation_id, $limit
            )
        ) ?: [];
    }

    /**
     * دریافت آخرین N پیام برای Context
     */
    public function get_recent_messages_for_context(int $conversation_id, int $count = 10): array {
        $messages = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT role, content FROM `{$this->wpdb->prefix}aisp_messages`
                 WHERE conversation_id = %d AND role IN ('user', 'assistant')
                 ORDER BY created_at DESC
                 LIMIT %d",
                $conversation_id, $count
            )
        ) ?: [];

        return array_reverse($messages);
    }

    // ==========================================
    // IMAGES
    // ==========================================

    /**
     * ذخیره تصویر
     */
    public function save_image(array $data): int {
        $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_images',
            [
                'user_id'         => $data['user_id'],
                'prompt'          => $data['prompt'],
                'negative_prompt' => $data['negative_prompt'] ?? null,
                'image_url'       => $data['image_url'] ?? null,
                'image_path'      => $data['image_path'] ?? null,
                'image_filename'  => $data['image_filename'] ?? null,
                'model_used'      => $data['model_used'] ?? null,
                'size'            => $data['size'] ?? '1024x1024',
                'quality'         => $data['quality'] ?? 'standard',
                'credits_used'    => $data['credits_used'] ?? 0,
                'status'          => $data['status'] ?? 'completed',
            ]
        );
        return (int)$this->wpdb->insert_id;
    }

    /**
     * دریافت تصاویر کاربر
     */
    public function get_user_images(int $user_id, int $limit = 20, int $offset = 0): array {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_images`
                 WHERE user_id = %d AND status = 'completed'
                 ORDER BY created_at DESC
                 LIMIT %d OFFSET %d",
                $user_id, $limit, $offset
            )
        ) ?: [];
    }

    /**
     * دریافت تصویر با ID
     */
    public function get_image(int $image_id, int $user_id): ?object {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_images` WHERE id = %d AND user_id = %d",
                $image_id, $user_id
            )
        );
    }

    /**
     * حذف تصویر
     */
    public function delete_image(int $image_id, int $user_id): bool {
        // حذف فایل فیزیکی
        $image = $this->get_image($image_id, $user_id);
        if ($image && !empty($image->image_path) && file_exists($image->image_path)) {
            unlink($image->image_path);
        }

        return $this->wpdb->delete(
            $this->wpdb->prefix . 'aisp_images',
            ['id' => $image_id, 'user_id' => $user_id]
        ) !== false;
    }

    // ==========================================
    // CUSTOM GPTs
    // ==========================================

    /**
     * ذخیره GPT
     */
    public function save_gpt(array $data): int {
        $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_custom_gpts',
            [
                'user_id'       => $data['user_id'],
                'name'          => $data['name'],
                'description'   => $data['description'] ?? '',
                'system_prompt' => $data['system_prompt'],
                'model'         => $data['model'] ?? 'gapgpt-qwen-3.5',
                'temperature'   => $data['temperature'] ?? 0.7,
                'max_tokens'    => $data['max_tokens'] ?? 2000,
                'is_public'     => $data['is_public'] ?? 0,
                'share_token'   => wp_generate_password(32, false),
            ]
        );
        return (int)$this->wpdb->insert_id;
    }

    /**
     * به‌روزرسانی GPT
     */
    public function update_gpt(int $gpt_id, int $user_id, array $data): bool {
        return $this->wpdb->update(
            $this->wpdb->prefix . 'aisp_custom_gpts',
            $data,
            ['id' => $gpt_id, 'user_id' => $user_id]
        ) !== false;
    }

    /**
     * دریافت GPT های کاربر
     */
    public function get_user_gpts(int $user_id): array {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_custom_gpts`
                 WHERE user_id = %d
                 ORDER BY created_at DESC",
                $user_id
            )
        ) ?: [];
    }

    /**
     * دریافت تعداد GPT های کاربر
     */
    public function get_user_gpts_count(int $user_id): int {
        return (int)$this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM `{$this->wpdb->prefix}aisp_custom_gpts` WHERE user_id = %d",
                $user_id
            )
        );
    }

    /**
     * دریافت GPT با ID
     */
    public function get_gpt(int $gpt_id): ?object {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_custom_gpts` WHERE id = %d",
                $gpt_id
            )
        );
    }

    /**
     * حذف GPT
     */
    public function delete_gpt(int $gpt_id, int $user_id): bool {
        return $this->wpdb->delete(
            $this->wpdb->prefix . 'aisp_custom_gpts',
            ['id' => $gpt_id, 'user_id' => $user_id]
        ) !== false;
    }

    // ==========================================
    // CODE SESSIONS
    // ==========================================

    /**
     * ذخیره سشن کدنویسی
     */
    public function save_code_session(array $data): int {
        $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_code_sessions',
            [
                'user_id'      => $data['user_id'],
                'title'        => $data['title'] ?? 'کد بدون عنوان',
                'language'     => $data['language'] ?? 'javascript',
                'code_content' => $data['code_content'] ?? '',
                'ai_response'  => $data['ai_response'] ?? '',
                'action_type'  => $data['action_type'] ?? 'generate',
                'credits_used' => $data['credits_used'] ?? 0,
                'model_used'   => $data['model_used'] ?? '',
            ]
        );
        return (int)$this->wpdb->insert_id;
    }

    /**
     * دریافت سشن‌های کدنویسی کاربر
     */
    public function get_user_code_sessions(int $user_id, int $limit = 20): array {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_code_sessions`
                 WHERE user_id = %d
                 ORDER BY created_at DESC
                 LIMIT %d",
                $user_id, $limit
            )
        ) ?: [];
    }

    // ==========================================
    // CREDIT TRANSACTIONS
    // ==========================================

    /**
     * ثبت تراکنش کردیت
     */
    public function add_credit_transaction(array $data): int {
        $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_credit_transactions',
            [
                'user_id'       => $data['user_id'],
                'amount'        => $data['amount'],
                'type'          => $data['type'],
                'service'       => $data['service'] ?? 'other',
                'description'   => $data['description'] ?? '',
                'reference_id'  => $data['reference_id'] ?? null,
                'balance_after' => $data['balance_after'] ?? 0,
            ]
        );
        return (int)$this->wpdb->insert_id;
    }

    /**
     * دریافت تراکنش‌های کاربر
     */
    public function get_user_transactions(int $user_id, int $limit = 50): array {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_credit_transactions`
                 WHERE user_id = %d
                 ORDER BY created_at DESC
                 LIMIT %d",
                $user_id, $limit
            )
        ) ?: [];
    }

    // ==========================================
    // OTP
    // ==========================================

    /**
     * ذخیره OTP
     */
    public function save_otp(string $mobile, string $otp, int $expiry_minutes = 5): bool {
        // غیرفعال کردن OTP های قبلی
        $this->wpdb->update(
            $this->wpdb->prefix . 'aisp_otp_logs',
            ['is_used' => 1],
            ['mobile' => $mobile, 'is_used' => 0]
        );

        return $this->wpdb->insert(
            $this->wpdb->prefix . 'aisp_otp_logs',
            [
                'mobile'     => $mobile,
                'otp_code'   => $otp,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                'expires_at' => date('Y-m-d H:i:s', time() + ($expiry_minutes * 60)),
                'is_used'    => 0,
                'attempts'   => 0,
            ]
        ) !== false;
    }

    /**
     * تایید OTP
     */
    public function verify_otp(string $mobile, string $otp): array {
        $record = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM `{$this->wpdb->prefix}aisp_otp_logs`
                 WHERE mobile = %s AND is_used = 0
                 ORDER BY created_at DESC LIMIT 1",
                $mobile
            )
        );

        if (!$record) {
            return ['success' => false, 'message' => 'کد تایید یافت نشد'];
        }

        if (strtotime($record->expires_at) < time()) {
            return ['success' => false, 'message' => 'کد تایید منقضی شده'];
        }

        $max_attempts = (int)aisp_get_option('otp_max_attempts', 3);
        if ($record->attempts >= $max_attempts) {
            return ['success' => false, 'message' => 'تعداد تلاش‌های مجاز به پایان رسید'];
        }

        if ($record->otp_code !== $otp) {
            // افزایش تعداد تلاش
            $this->wpdb->query(
                $this->wpdb->prepare(
                    "UPDATE `{$this->wpdb->prefix}aisp_otp_logs` SET attempts = attempts + 1 WHERE id = %d",
                    $record->id
                )
            );
            return ['success' => false, 'message' => 'کد تایید اشتباه است'];
        }

        // علامت‌گذاری به عنوان استفاده شده
        $this->wpdb->update(
            $this->wpdb->prefix . 'aisp_otp_logs',
            ['is_used' => 1, 'used_at' => current_time('mysql')],
            ['id' => $record->id]
        );

        return ['success' => true, 'message' => 'تایید موفق'];
    }

    // ==========================================
    // CLEANUP (برای Scheduler)
    // ==========================================

    /**
     * حذف پیام‌های قدیمی
     */
    public function cleanup_old_messages(int $days = 14): int {
        // ابتدا مکالمات قدیمی را پیدا می‌کنیم
        $old_conversations = $this->wpdb->get_col(
            $this->wpdb->prepare(
                "SELECT id FROM `{$this->wpdb->prefix}aisp_conversations`
                 WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
                $days
            )
        );

        if (empty($old_conversations)) return 0;

        $ids = implode(',', array_map('intval', $old_conversations));

        // حذف پیام‌ها
        $this->wpdb->query(
            "DELETE FROM `{$this->wpdb->prefix}aisp_messages`
             WHERE conversation_id IN ($ids)"
        );

        // حذف مکالمات
        $deleted = $this->wpdb->query(
            "DELETE FROM `{$this->wpdb->prefix}aisp_conversations`
             WHERE id IN ($ids)"
        );

        return (int)$deleted;
    }

    /**
     * حذف تصاویر قدیمی
     */
    public function cleanup_old_images(int $days = 3): int {
        $old_images = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT id, image_path FROM `{$this->wpdb->prefix}aisp_images`
                 WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
                $days
            )
        );

        if (empty($old_images)) return 0;

        foreach ($old_images as $image) {
            if (!empty($image->image_path) && file_exists($image->image_path)) {
                unlink($image->image_path);
            }
        }

        $ids = implode(',', array_map(fn($img) => (int)$img->id, $old_images));

        return (int)$this->wpdb->query(
            "DELETE FROM `{$this->wpdb->prefix}aisp_images` WHERE id IN ($ids)"
        );
    }

    /**
     * حذف OTP های منقضی
     */
    public function cleanup_expired_otp(): int {
        return (int)$this->wpdb->query(
            "DELETE FROM `{$this->wpdb->prefix}aisp_otp_logs`
             WHERE expires_at < NOW() AND is_used = 0"
        );
    }

    // ==========================================
    // STATISTICS (برای داشبورد)
    // ==========================================

    /**
     * آمار کلی
     */
    public function get_stats(): array {
        return [
            'total_users'        => (int)$this->wpdb->get_var(
                "SELECT COUNT(*) FROM `{$this->wpdb->prefix}aisp_user_meta`"
            ),
            'active_plans'       => (int)$this->wpdb->get_var(
                "SELECT COUNT(*) FROM `{$this->wpdb->prefix}aisp_user_meta` 
                 WHERE plan_expires > NOW()"
            ),
            'total_messages'     => (int)$this->wpdb->get_var(
                "SELECT COUNT(*) FROM `{$this->wpdb->prefix}aisp_messages`"
            ),
            'total_images'       => (int)$this->wpdb->get_var(
                "SELECT COUNT(*) FROM `{$this->wpdb->prefix}aisp_images`"
            ),
            'total_credits_used' => (int)$this->wpdb->get_var(
                "SELECT SUM(total_credits_used) FROM `{$this->wpdb->prefix}aisp_user_meta`"
            ),
            'today_messages'     => (int)$this->wpdb->get_var(
                "SELECT COUNT(*) FROM `{$this->wpdb->prefix}aisp_messages`
                 WHERE DATE(created_at) = CURDATE()"
            ),
        ];
    }

    /**
     * آمار کاربران برای داشبورد ادمین
     */
    public function get_users_list(int $limit = 20, int $offset = 0, string $search = ''): array {
        $where = '';
        $params = [$limit, $offset];

        if (!empty($search)) {
            $where = "WHERE um.mobile LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s";
            $search_param = '%' . $this->wpdb->esc_like($search) . '%';
            array_unshift($params, $search_param, $search_param, $search_param);
        }

        $sql = "SELECT um.*, u.user_email, u.display_name, u.user_registered
                FROM `{$this->wpdb->prefix}aisp_user_meta` um
                LEFT JOIN `{$this->wpdb->prefix}users` u ON um.user_id = u.ID
                {$where}
                ORDER BY um.created_at DESC
                LIMIT %d OFFSET %d";

        return $this->wpdb->get_results(
            $this->wpdb->prepare($sql, ...$params)
        ) ?: [];
    }
}
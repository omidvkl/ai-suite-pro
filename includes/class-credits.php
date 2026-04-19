<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس مدیریت کردیت
 */
class AISP_Credits {

    private AISP_Database $db;

    public function __construct() {
        $this->db = AISP_Database::get_instance();
    }

    /**
     * افزودن کردیت به کاربر
     */
    public function add_credits(
        int    $user_id,
        int    $amount,
        string $description = '',
        string $service = 'purchase',
        string $reference_id = ''
    ): array {

        if ($amount <= 0) {
            return array('success' => false, 'message' => 'مقدار کردیت باید مثبت باشد');
        }

        $current     = $this->db->get_user_credits($user_id);
        $new_balance = $current + $amount;

        $updated = $this->db->update_user_credits($user_id, $new_balance);

        if (!$updated) {
            return array('success' => false, 'message' => 'خطا در افزودن کردیت');
        }

        $this->db->add_credit_transaction(array(
            'user_id'       => $user_id,
            'amount'        => $amount,
            'type'          => 'add',
            'service'       => $service,
            'description'   => $description ? $description : 'افزودن ' . $amount . ' کردیت',
            'reference_id'  => $reference_id,
            'balance_after' => $new_balance,
        ));

        return array(
            'success'     => true,
            'message'     => 'کردیت با موفقیت افزوده شد',
            'added'       => $amount,
            'new_balance' => $new_balance,
        );
    }

    /**
     * کسر کردیت از کاربر
     */
    public function deduct_credits(
        int    $user_id,
        int    $amount,
        string $service,
        string $description = '',
        string $reference_id = ''
    ): array {

        if ($amount <= 0) {
            return array('success' => false, 'message' => 'مقدار کردیت باید مثبت باشد');
        }

        $current = $this->db->get_user_credits($user_id);

        if ($current < $amount) {
            return array(
                'success'  => false,
                'message'  => 'کردیت کافی ندارید',
                'current'  => $current,
                'required' => $amount,
            );
        }

        $new_balance = $current - $amount;

        $updated = $this->db->update_user_credits($user_id, $new_balance);

        if (!$updated) {
            return array('success' => false, 'message' => 'خطا در کسر کردیت');
        }

        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE `{$wpdb->prefix}aisp_user_meta`
                 SET total_credits_used = total_credits_used + %d
                 WHERE user_id = %d",
                $amount,
                $user_id
            )
        );

        $this->db->add_credit_transaction(array(
            'user_id'       => $user_id,
            'amount'        => -$amount,
            'type'          => 'deduct',
            'service'       => $service,
            'description'   => $description ? $description : 'کسر ' . $amount . ' کردیت برای ' . $service,
            'reference_id'  => $reference_id,
            'balance_after' => $new_balance,
        ));

        return array(
            'success'     => true,
            'deducted'    => $amount,
            'new_balance' => $new_balance,
        );
    }

    /**
     * افزودن کردیت توسط ادمین
     */
    public function admin_add_credits(int $user_id, int $amount, string $note = ''): array {
        return $this->add_credits(
            $user_id,
            $amount,
            $note ? $note : 'افزودن دستی توسط ادمین',
            'other',
            'admin_' . get_current_user_id()
        );
    }

    /**
     * کسر کردیت توسط ادمین
     */
    public function admin_deduct_credits(int $user_id, int $amount, string $note = ''): array {
        return $this->deduct_credits(
            $user_id,
            $amount,
            'other',
            $note ? $note : 'کسر دستی توسط ادمین',
            'admin_' . get_current_user_id()
        );
    }

    /**
     * دریافت اطلاعات کردیت کاربر
     */
    public function get_credit_info(int $user_id): array {

        $user_meta    = $this->db->get_user_meta($user_id);
        $transactions = $this->db->get_user_transactions($user_id, 10);

        if (!$user_meta) {
            return array(
                'credits'      => 0,
                'plan'         => null,
                'transactions' => array(),
            );
        }

        $auth      = new AISP_Auth();
        $plan_info = $auth->get_plan_info($user_meta->plan_id);

        $has_active_plan = false;
        if (!empty($user_meta->plan_expires)) {
            $has_active_plan = strtotime($user_meta->plan_expires) > time();
        }

        return array(
            'credits'         => (int) $user_meta->credits_remaining,
            'total_used'      => (int) $user_meta->total_credits_used,
            'plan'            => $plan_info,
            'plan_name'       => $user_meta->plan_name,
            'plan_expires'    => $user_meta->plan_expires,
            'has_active_plan' => $has_active_plan,
            'transactions'    => $this->format_transactions($transactions),
        );
    }

    /**
     * فرمت‌دهی تراکنش‌ها
     */
    private function format_transactions(array $transactions): array {

        $result = array();

        foreach ($transactions as $t) {
            $result[] = array(
                'id'          => $t->id,
                'amount'      => (int) $t->amount,
                'type'        => $t->type,
                'service'     => $this->get_service_label($t->service),
                'description' => $t->description,
                'balance'     => (int) $t->balance_after,
                'date'        => $this->format_date($t->created_at),
                'is_positive' => (int) $t->amount > 0,
            );
        }

        return $result;
    }

    /**
     * برچسب سرویس
     */
    private function get_service_label(string $service): string {

        $labels = array(
            'chatbot'     => '💬 چت‌بات',
            'image'       => '🎨 تولید تصویر',
            'gpt_builder' => '🤖 GPT Builder',
            'code'        => '💻 کدنویسی',
            'purchase'    => '💳 خرید',
            'manual'      => '👤 دستی',
        );

        if (isset($labels[$service])) {
            return $labels[$service];
        }

        return '📦 سایر';
    }

    /**
     * فرمت تاریخ فارسی
     */
    private function format_date(string $date): string {

        if (function_exists('jalali_date')) {
            return jalali_date('Y/m/d H:i', strtotime($date));
        }

        return date('Y/m/d H:i', strtotime($date));
    }
}
<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس پاکسازی خودکار
 */
class AISP_Scheduler {

    private AISP_Database $db;

    public function __construct() {
        $this->db = AISP_Database::get_instance();
    }

    /**
     * پاکسازی پیام‌های قدیمی (هر 2 هفته)
     */
    public function cleanup_old_messages(): void {
        $days    = (int)aisp_get_option('cleanup_messages_days', 14);
        $deleted = $this->db->cleanup_old_messages($days);

        if ($deleted > 0) {
            error_log("AISP: Cleaned up {$deleted} old conversations");
            update_option('aisp_last_message_cleanup', [
                'date'    => current_time('mysql'),
                'deleted' => $deleted,
            ]);
        }
    }

    /**
     * پاکسازی تصاویر قدیمی (هر 3 روز)
     */
    public function cleanup_old_images(): void {
        $days    = (int)aisp_get_option('cleanup_images_days', 3);
        $deleted = $this->db->cleanup_old_images($days);

        if ($deleted > 0) {
            error_log("AISP: Cleaned up {$deleted} old images");
            update_option('aisp_last_image_cleanup', [
                'date'    => current_time('mysql'),
                'deleted' => $deleted,
            ]);
        }
    }

    /**
     * پاکسازی OTP های منقضی
     */
    public function cleanup_expired_otp(): void {
        $deleted = $this->db->cleanup_expired_otp();
        if ($deleted > 0) {
            error_log("AISP: Cleaned up {$deleted} expired OTPs");
        }
    }
}
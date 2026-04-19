<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس هندلرهای Ajax
 */
class AISP_Ajax {

    private AISP_Database    $db;
    private AISP_Auth        $auth;
    private AISP_Credits     $credits;
    private AISP_API_Handler $api;

    public function __construct() {
        $this->db      = AISP_Database::get_instance();
        $this->auth    = new AISP_Auth();
        $this->credits = new AISP_Credits();
        $this->api     = new AISP_API_Handler();
    }

    // ==========================================
    // AUTH
    // ==========================================

    /**
     * ارسال OTP
     */
    public function aisp_send_otp(): void {
        $this->verify_nonce('aisp_send_otp');

        $mobile = sanitize_text_field($_POST['mobile'] ?? '');

        if (empty($mobile)) {
            wp_send_json_error(['message' => 'شماره موبایل وارد نشده']);
        }

        $result = $this->auth->send_otp($mobile);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * تایید OTP و لاگین
     */
    public function aisp_verify_otp(): void {
        $this->verify_nonce('aisp_verify_otp');

        $mobile = sanitize_text_field($_POST['mobile'] ?? '');
        $otp    = sanitize_text_field($_POST['otp'] ?? '');

        if (empty($mobile) || empty($otp)) {
            wp_send_json_error(['message' => 'اطلاعات ناقص است']);
        }

        $result = $this->auth->verify_otp_and_login($mobile, $otp);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * خروج از سیستم
     */
    public function aisp_logout(): void {
        $this->verify_nonce('aisp_nonce');
        $result = $this->auth->logout();
        wp_send_json_success($result);
    }

    // ==========================================
    // CHATBOT
    // ==========================================

    /**
     * ارسال پیام به چت‌بات
     */
    public function aisp_send_message(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id     = get_current_user_id();
        $message     = sanitize_textarea_field($_POST['message'] ?? '');
        $session_id  = sanitize_text_field($_POST['session_id'] ?? '');
        $model       = sanitize_text_field($_POST['model'] ?? '');

        if (empty($message)) {
            wp_send_json_error(['message' => 'پیام خالی است']);
        }

        // بررسی Rate Limiting
        if ($this->is_rate_limited($user_id)) {
            wp_send_json_error(['message' => 'درخواست‌های زیادی ارسال کردید. لطفاً کمی صبر کنید.']);
        }

        // بررسی دسترسی
        $access = $this->auth->can_use_service('chatbot', $user_id);
        if (!$access['can_use']) {
            wp_send_json_error([
                'message' => $this->get_access_error_message($access['reason']),
                'reason'  => $access['reason'],
            ]);
        }

        // دریافت یا ایجاد مکالمه
        $conversation = null;
        if (!empty($session_id)) {
            $conversation = $this->db->get_conversation_by_session($session_id);
        }

        if (!$conversation) {
            $session_id      = wp_generate_password(32, false);
            $default_model   = !empty($model) ? $model : aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5');
            $conv_id         = $this->db->create_conversation($user_id, $session_id, $default_model);
            $conversation    = $this->db->get_conversation_by_session($session_id);
        } else {
            $conv_id       = $conversation->id;
            $default_model = !empty($model) ? $model : $conversation->model_used;
        }

        // ذخیره پیام کاربر
        $this->db->add_message([
            'conversation_id' => $conv_id,
            'user_id'         => $user_id,
            'role'            => 'user',
            'content'         => $message,
            'credits_used'    => 0,
        ]);

        // ساخت context
        $context_count = (int)aisp_get_option('chatbot_context_messages', 10);
        $history       = $this->db->get_recent_messages_for_context($conv_id, $context_count);

        // System Prompt
        $system_prompt = aisp_get_option(
            'chatbot_system_prompt',
            'شما یک دستیار هوشمند هستید که به زبان فارسی پاسخ می‌دهید.'
        );

        $messages = [['role' => 'system', 'content' => $system_prompt]];
        foreach ($history as $msg) {
            $messages[] = ['role' => $msg->role, 'content' => $msg->content];
        }

        // ارسال به API
        $api_result = $this->api->chat_completion($messages, [
            'model'      => $default_model,
            'max_tokens' => (int)aisp_get_option('chatbot_max_tokens', 2000),
        ]);

        if (!$api_result['success']) {
            wp_send_json_error(['message' => $api_result['message']]);
        }

        // کسر کردیت
        $credit_cost = (int)aisp_get_option('credits_chatbot', 2);
        $deduct      = $this->credits->deduct_credits(
            $user_id,
            $credit_cost,
            'chatbot',
            'پیام چت‌بات',
            (string)$conv_id
        );

        if (!$deduct['success']) {
            wp_send_json_error(['message' => $deduct['message']]);
        }

        // ذخیره پاسخ AI
        $this->db->add_message([
            'conversation_id' => $conv_id,
            'user_id'         => $user_id,
            'role'            => 'assistant',
            'content'         => $api_result['content'],
            'credits_used'    => $credit_cost,
            'model_used'      => $api_result['model'] ?? $default_model,
            'tokens_used'     => $api_result['tokens_used']['total'] ?? 0,
        ]);

        // تولید عنوان مکالمه (فقط برای اولین پیام)
        if ($conversation->total_messages <= 1) {
            $title = $this->api->generate_conversation_title($message);
            $this->db->update_conversation_title($conv_id, $title);
        }

        wp_send_json_success([
            'message'      => $api_result['content'],
            'session_id'   => $session_id,
            'credits_left' => $deduct['new_balance'],
            'credits_used' => $credit_cost,
            'model'        => $api_result['model'] ?? $default_model,
        ]);
    }

    /**
     * دریافت مکالمات کاربر
     */
    public function aisp_get_conversations(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id = get_current_user_id();
        $page    = max(1, (int)($_POST['page'] ?? 1));
        $limit   = 20;
        $offset  = ($page - 1) * $limit;

        $conversations = $this->db->get_user_conversations($user_id, $limit, $offset);

        wp_send_json_success([
            'conversations' => array_map(fn($c) => [
                'id'         => $c->id,
                'session_id' => $c->session_id,
                'title'      => $c->title,
                'model'      => $c->model_used,
                'messages'   => $c->total_messages,
                'date'       => $this->format_date($c->updated_at),
            ], $conversations),
        ]);
    }

    /**
     * دریافت پیام‌های یک مکالمه
     */
    public function aisp_get_messages(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id    = get_current_user_id();
        $session_id = sanitize_text_field($_POST['session_id'] ?? '');

        if (empty($session_id)) {
            wp_send_json_error(['message' => 'Session ID نامعتبر']);
        }

        $conversation = $this->db->get_conversation_by_session($session_id);

        if (!$conversation || (int)$conversation->user_id !== $user_id) {
            wp_send_json_error(['message' => 'مکالمه یافت نشد']);
        }

        $messages = $this->db->get_messages($conversation->id);

        wp_send_json_success([
            'messages' => array_map(fn($m) => [
                'id'      => $m->id,
                'role'    => $m->role,
                'content' => $m->content,
                'date'    => $this->format_date($m->created_at),
            ], array_filter($messages, fn($m) => $m->role !== 'system')),
            'title'    => $conversation->title,
            'model'    => $conversation->model_used,
        ]);
    }

    /**
     * حذف مکالمه
     */
    public function aisp_delete_conversation(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id         = get_current_user_id();
        $conversation_id = (int)($_POST['conversation_id'] ?? 0);

        if (!$conversation_id) {
            wp_send_json_error(['message' => 'شناسه نامعتبر']);
        }

        $result = $this->db->delete_conversation($conversation_id, $user_id);

        if ($result) {
            wp_send_json_success(['message' => 'مکالمه حذف شد']);
        } else {
            wp_send_json_error(['message' => 'خطا در حذف']);
        }
    }

    // ==========================================
    // IMAGE GENERATION
    // ==========================================

    /**
     * تولید تصویر
     */
    public function aisp_generate_image(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id  = get_current_user_id();
        $prompt   = sanitize_textarea_field($_POST['prompt'] ?? '');
        $neg_prompt = sanitize_textarea_field($_POST['negative_prompt'] ?? '');
        $size     = sanitize_text_field($_POST['size'] ?? '1024x1024');
        $quality  = sanitize_text_field($_POST['quality'] ?? 'standard');
        $model    = sanitize_text_field($_POST['model'] ?? '');

        if (empty($prompt)) {
            wp_send_json_error(['message' => 'توضیح تصویر را وارد کنید']);
        }

        // اعتبارسنجی اندازه
        $allowed_sizes = aisp_get_option('image_sizes', ['1024x1024']);
        if (!in_array($size, $allowed_sizes)) {
            $size = $allowed_sizes[0];
        }

        // بررسی دسترسی
        $access = $this->auth->can_use_service('image', $user_id);
        if (!$access['can_use']) {
            wp_send_json_error([
                'message' => $this->get_access_error_message($access['reason']),
                'reason'  => $access['reason'],
            ]);
        }

        // بررسی حداکثر تصویر روزانه
        $max_per_day = (int)aisp_get_option('image_max_per_day', 20);
        $today_count = $this->get_user_images_today($user_id);
        if ($today_count >= $max_per_day) {
            wp_send_json_error([
                'message' => "حداکثر {$max_per_day} تصویر در روز مجاز است",
            ]);
        }

        // تولید تصویر
        $api_result = $this->api->generate_image($prompt, [
            'model'   => !empty($model) ? $model : aisp_get_option('default_image_model', 'dall-e-3'),
            'size'    => $size,
            'quality' => $quality,
        ]);

        if (!$api_result['success']) {
            wp_send_json_error(['message' => $api_result['message']]);
        }

        // کسر کردیت
        $credit_cost = (int)aisp_get_option('credits_image', 15);
        $deduct      = $this->credits->deduct_credits(
            $user_id,
            $credit_cost,
            'image',
            'تولید تصویر'
        );

        if (!$deduct['success']) {
            wp_send_json_error(['message' => $deduct['message']]);
        }

        // ذخیره در دیتابیس
        $image_id = $this->db->save_image([
            'user_id'         => $user_id,
            'prompt'          => $prompt,
            'negative_prompt' => $neg_prompt,
            'image_url'       => $api_result['image_url'],
            'image_path'      => $api_result['image_path'] ?? null,
            'image_filename'  => $api_result['image_filename'] ?? null,
            'model_used'      => $api_result['model'],
            'size'            => $size,
            'quality'         => $quality,
            'credits_used'    => $credit_cost,
            'status'          => 'completed',
        ]);

        wp_send_json_success([
            'image_id'       => $image_id,
            'image_url'      => $api_result['image_local_url'] ?? $api_result['image_url'],
            'credits_left'   => $deduct['new_balance'],
            'credits_used'   => $credit_cost,
            'revised_prompt' => $api_result['revised_prompt'] ?? $prompt,
        ]);
    }

    /**
     * دریافت تصاویر کاربر
     */
    public function aisp_get_user_images(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id = get_current_user_id();
        $page    = max(1, (int)($_POST['page'] ?? 1));
        $limit   = 12;
        $offset  = ($page - 1) * $limit;

        $images = $this->db->get_user_images($user_id, $limit, $offset);

        wp_send_json_success([
            'images' => array_map(fn($img) => [
                'id'      => $img->id,
                'url'     => $img->image_path
                    ? (wp_upload_dir()['baseurl'] . '/ai-suite-pro/images/' . basename($img->image_path))
                    : $img->image_url,
                'prompt'  => $img->prompt,
                'size'    => $img->size,
                'date'    => $this->format_date($img->created_at),
            ], $images),
        ]);
    }

    /**
     * حذف تصویر
     */
    public function aisp_delete_image(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id  = get_current_user_id();
        $image_id = (int)($_POST['image_id'] ?? 0);

        if (!$image_id) {
            wp_send_json_error(['message' => 'شناسه نامعتبر']);
        }

        $result = $this->db->delete_image($image_id, $user_id);

        if ($result) {
            wp_send_json_success(['message' => 'تصویر حذف شد']);
        } else {
            wp_send_json_error(['message' => 'خطا در حذف']);
        }
    }

    // ==========================================
    // GPT BUILDER
    // ==========================================

    /**
     * ذخیره GPT سفارشی
     */
    public function aisp_save_gpt(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id       = get_current_user_id();
        $gpt_id        = (int)($_POST['gpt_id'] ?? 0);
        $name          = sanitize_text_field($_POST['name'] ?? '');
        $description   = sanitize_textarea_field($_POST['description'] ?? '');
        $system_prompt = sanitize_textarea_field($_POST['system_prompt'] ?? '');
        $model         = sanitize_text_field($_POST['model'] ?? 'gapgpt-qwen-3.5');
        $temperature   = min(2, max(0, (float)($_POST['temperature'] ?? 0.7)));
        $max_tokens    = min(8000, max(100, (int)($_POST['max_tokens'] ?? 2000)));
        $is_public     = isset($_POST['is_public']) ? 1 : 0;

        if (empty($name) || empty($system_prompt)) {
            wp_send_json_error(['message' => 'نام و System Prompt الزامی است']);
        }

        // بررسی دسترسی
        $access = $this->auth->can_use_service('gpt_builder', $user_id);
        if (!$access['can_use']) {
            wp_send_json_error([
                'message' => $this->get_access_error_message($access['reason']),
                'reason'  => $access['reason'],
            ]);
        }

        // بررسی محدودیت تعداد GPT
        $user_meta = $this->db->get_user_meta($user_id);
        $auth      = new AISP_Auth();
        $plan_info = $auth->get_plan_info($user_meta?->plan_id);
        $max_gpts  = $plan_info['max_gpts'] ?? 1;

        if (!$gpt_id) {
            $current_count = $this->db->get_user_gpts_count($user_id);
            if ($current_count >= $max_gpts) {
                wp_send_json_error([
                    'message' => "در پلن شما حداکثر {$max_gpts} GPT سفارشی مجاز است",
                ]);
            }
        }

        $data = [
            'user_id'       => $user_id,
            'name'          => $name,
            'description'   => $description,
            'system_prompt' => $system_prompt,
            'model'         => $model,
            'temperature'   => $temperature,
            'max_tokens'    => $max_tokens,
            'is_public'     => $is_public,
        ];

        if ($gpt_id) {
            $result = $this->db->update_gpt($gpt_id, $user_id, $data);
            $msg    = 'GPT با موفقیت به‌روزرسانی شد';
        } else {
            $gpt_id = $this->db->save_gpt($data);
            $result = $gpt_id > 0;
            $msg    = 'GPT با موفقیت ایجاد شد';
        }

        if ($result) {
            wp_send_json_success(['message' => $msg, 'gpt_id' => $gpt_id]);
        } else {
            wp_send_json_error(['message' => 'خطا در ذخیره‌سازی']);
        }
    }

    /**
     * اجرای GPT سفارشی
     */
    public function aisp_run_gpt(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id    = get_current_user_id();
        $gpt_id     = (int)($_POST['gpt_id'] ?? 0);
        $message    = sanitize_textarea_field($_POST['message'] ?? '');
        $session_id = sanitize_text_field($_POST['session_id'] ?? '');

        if (!$gpt_id || empty($message)) {
            wp_send_json_error(['message' => 'اطلاعات ناقص است']);
        }

        // دریافت GPT
        $gpt = $this->db->get_gpt($gpt_id);
        if (!$gpt) {
            wp_send_json_error(['message' => 'GPT یافت نشد']);
        }

        // بررسی دسترسی
        $access = $this->auth->can_use_service('gpt_builder', $user_id);
        if (!$access['can_use']) {
            wp_send_json_error([
                'message' => $this->get_access_error_message($access['reason']),
                'reason'  => $access['reason'],
            ]);
        }

        // مکالمه
        $conversation = null;
        if (!empty($session_id)) {
            $conversation = $this->db->get_conversation_by_session($session_id);
        }

        if (!$conversation) {
            $session_id = wp_generate_password(32, false);
            $conv_id    = $this->db->create_conversation($user_id, $session_id, $gpt->model);
        } else {
            $conv_id = $conversation->id;
        }

        // تاریخچه
        $history = $this->db->get_recent_messages_for_context($conv_id, 10);

        // ذخیره پیام کاربر
        $this->db->add_message([
            'conversation_id' => $conv_id,
            'user_id'         => $user_id,
            'role'            => 'user',
            'content'         => $message,
            'credits_used'    => 0,
        ]);

        // اجرای GPT
        $api_result = $this->api->run_custom_gpt($gpt, $history, $message);

        if (!$api_result['success']) {
            wp_send_json_error(['message' => $api_result['message']]);
        }

        // کسر کردیت
        $credit_cost = (int)aisp_get_option('credits_gpt_builder', 3);
        $deduct      = $this->credits->deduct_credits(
            $user_id,
            $credit_cost,
            'gpt_builder',
            "GPT: {$gpt->name}"
        );

        if (!$deduct['success']) {
            wp_send_json_error(['message' => $deduct['message']]);
        }

        // ذخیره پاسخ
        $this->db->add_message([
            'conversation_id' => $conv_id,
            'user_id'         => $user_id,
            'role'            => 'assistant',
            'content'         => $api_result['content'],
            'credits_used'    => $credit_cost,
            'model_used'      => $gpt->model,
        ]);

        // افزایش تعداد استفاده
        global $wpdb;
        $wpdb->query($wpdb->prepare(
            "UPDATE `{$wpdb->prefix}aisp_custom_gpts` SET usage_count = usage_count + 1 WHERE id = %d",
            $gpt_id
        ));

        wp_send_json_success([
            'message'      => $api_result['content'],
            'session_id'   => $session_id,
            'credits_left' => $deduct['new_balance'],
        ]);
    }

    /**
     * دریافت GPT های کاربر
     */
    public function aisp_get_user_gpts(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id = get_current_user_id();
        $gpts    = $this->db->get_user_gpts($user_id);

        wp_send_json_success([
            'gpts' => array_map(fn($g) => [
                'id'          => $g->id,
                'name'        => $g->name,
                'description' => $g->description,
                'model'       => $g->model,
                'is_public'   => (bool)$g->is_public,
                'usage_count' => $g->usage_count,
                'date'        => $this->format_date($g->created_at),
            ], $gpts),
        ]);
    }

    /**
     * حذف GPT
     */
    public function aisp_delete_gpt(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id = get_current_user_id();
        $gpt_id  = (int)($_POST['gpt_id'] ?? 0);

        if (!$gpt_id) {
            wp_send_json_error(['message' => 'شناسه نامعتبر']);
        }

        $result = $this->db->delete_gpt($gpt_id, $user_id);

        if ($result) {
            wp_send_json_success(['message' => 'GPT حذف شد']);
        } else {
            wp_send_json_error(['message' => 'خطا در حذف']);
        }
    }

    // ==========================================
    // CODE EDITOR
    // ==========================================

    /**
     * آنالیز کد
     */
    public function aisp_analyze_code(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id     = get_current_user_id();
        $code        = sanitize_textarea_field($_POST['code'] ?? '');
        $language    = sanitize_key($_POST['language'] ?? 'javascript');
        $action      = sanitize_key($_POST['action_type'] ?? 'explain');
        $description = sanitize_textarea_field($_POST['description'] ?? '');

        // اعتبارسنجی action
        $valid_actions = ['generate', 'explain', 'fix', 'optimize', 'review'];
        if (!in_array($action, $valid_actions)) {
            wp_send_json_error(['message' => 'عملیات نامعتبر']);
        }

        // برای generate، code اجباری نیست
        if ($action !== 'generate' && empty($code)) {
            wp_send_json_error(['message' => 'کد را وارد کنید']);
        }

        // بررسی دسترسی
        $service_key = 'code_' . $action;
        $access      = $this->auth->can_use_service('code', $user_id);

        if (!$access['can_use']) {
            wp_send_json_error([
                'message' => $this->get_access_error_message($access['reason']),
                'reason'  => $access['reason'],
            ]);
        }

        // اعتبارسنجی زبان
        $supported = aisp_get_option('code_supported_languages', []);
        if (!empty($supported) && !in_array($language, $supported)) {
            wp_send_json_error(['message' => 'زبان برنامه‌نویسی پشتیبانی نمی‌شود']);
        }

        // درخواست به API
        $api_result = $this->api->code_assistance($code, $action, $language, $description);

        if (!$api_result['success']) {
            wp_send_json_error(['message' => $api_result['message']]);
        }

        // کسر کردیت
        $credit_key  = 'credits_code_' . $action;
        $credit_cost = (int)aisp_get_option($credit_key, 3);
        $deduct      = $this->credits->deduct_credits(
            $user_id,
            $credit_cost,
            'code',
            "کدنویسی: {$action} ({$language})"
        );

        if (!$deduct['success']) {
            wp_send_json_error(['message' => $deduct['message']]);
        }

        // ذخیره سشن
        $title = match($action) {
            'generate' => mb_substr($description, 0, 50) ?: "کد {$language}",
            'explain'  => "توضیح کد {$language}",
            'fix'      => "رفع باگ {$language}",
            'optimize' => "بهینه‌سازی {$language}",
            'review'   => "بررسی کد {$language}",
            default    => "کد {$language}",
        };

        $this->db->save_code_session([
            'user_id'      => $user_id,
            'title'        => $title,
            'language'     => $language,
            'code_content' => $code,
            'ai_response'  => $api_result['content'],
            'action_type'  => $action,
            'credits_used' => $credit_cost,
            'model_used'   => aisp_get_option('default_code_model', 'gapgpt-qwen-3.5'),
        ]);

        wp_send_json_success([
            'response'     => $api_result['content'],
            'credits_left' => $deduct['new_balance'],
            'credits_used' => $credit_cost,
        ]);
    }

    // ==========================================
    // CREDIT INFO
    // ==========================================

    /**
     * دریافت اطلاعات کردیت
     */
    public function aisp_get_credit_info(): void {
        $this->verify_nonce('aisp_nonce');
        $this->require_login();

        $user_id = get_current_user_id();
        $info    = $this->credits->get_credit_info($user_id);

        wp_send_json_success($info);
    }

    // ==========================================
    // ADMIN AJAX
    // ==========================================

    /**
     * تست API (ادمین)
     */
    public function aisp_admin_test_api(): void {
        check_ajax_referer('aisp_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز']);
        }

        $provider = sanitize_key($_POST['provider'] ?? '');
        $api_key  = sanitize_text_field($_POST['api_key'] ?? '');

        $result = $this->api->test_connection($provider, $api_key);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * مدیریت کردیت (ادمین)
     */
    public function aisp_admin_manage_credits(): void {
        check_ajax_referer('aisp_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز']);
        }

        $user_id = (int)($_POST['user_id'] ?? 0);
        $amount  = (int)($_POST['amount'] ?? 0);
        $type    = sanitize_key($_POST['type'] ?? 'add');
        $note    = sanitize_text_field($_POST['note'] ?? '');

        if (!$user_id || $amount <= 0) {
            wp_send_json_error(['message' => 'اطلاعات نامعتبر']);
        }

        if ($type === 'add') {
            $result = $this->credits->admin_add_credits($user_id, $amount, $note);
        } else {
            $result = $this->credits->admin_deduct_credits($user_id, $amount, $note);
        }

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * پاکسازی دستی (ادمین)
     */
    public function aisp_admin_manual_cleanup(): void {
        check_ajax_referer('aisp_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز']);
        }

        $scheduler = new AISP_Scheduler();
        $scheduler->cleanup_old_messages();
        $scheduler->cleanup_old_images();
        $scheduler->cleanup_expired_otp();

        wp_send_json_success(['message' => 'پاکسازی با موفقیت انجام شد']);
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * تایید Nonce
     */
    private function verify_nonce(string $action): void {
        $nonce = $_POST['nonce'] ?? $_POST[$action . '_nonce'] ?? '';

        if (!wp_verify_nonce($nonce, $action)) {
            wp_send_json_error(['message' => 'درخواست نامعتبر است']);
        }
    }

    /**
     * الزام لاگین
     */
    private function require_login(): void {
        if (!is_user_logged_in()) {
            wp_send_json_error([
                'message' => 'لطفاً وارد حساب کاربری خود شوید',
                'reason'  => 'not_logged_in',
            ]);
        }
    }

    /**
     * پیام خطای دسترسی
     */
    private function get_access_error_message(string $reason): string {
        return match($reason) {
            'not_logged_in' => 'برای استفاده ابتدا وارد شوید',
            'no_plan'       => aisp_get_option('msg_upgrade_subtitle', 'برای استفاده یک پلن خریداری کنید'),
            'no_credits'    => aisp_get_option('msg_no_credit_subtitle', 'کردیت شما به پایان رسیده'),
            'not_in_plan'   => 'این سرویس در پلن شما موجود نیست',
            default         => 'دسترسی ندارید',
        };
    }

    /**
     * Rate Limiting
     */
    private function is_rate_limited(int $user_id): bool {
        if (!(int)aisp_get_option('enable_rate_limiting', 1)) {
            return false;
        }

        $max_per_hour = (int)aisp_get_option('max_requests_per_hour', 100);
        $cache_key    = "aisp_rate_{$user_id}";
        $count        = (int)get_transient($cache_key);

        if ($count >= $max_per_hour) {
            return true;
        }

        set_transient($cache_key, $count + 1, HOUR_IN_SECONDS);
        return false;
    }

    /**
     * تعداد تصاویر امروز
     */
    private function get_user_images_today(int $user_id): int {
        global $wpdb;
        return (int)$wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_images`
                 WHERE user_id = %d AND DATE(created_at) = CURDATE()",
                $user_id
            )
        );
    }

    /**
     * فرمت تاریخ
     */
    private function format_date(string $date): string {
        $timestamp = strtotime($date);
        $now       = time();
        $diff      = $now - $timestamp;

        if ($diff < 60)      return 'همین الان';
        if ($diff < 3600)    return floor($diff / 60) . ' دقیقه پیش';
        if ($diff < 86400)   return floor($diff / 3600) . ' ساعت پیش';
        if ($diff < 604800)  return floor($diff / 86400) . ' روز پیش';

        return date('Y/m/d', $timestamp);
    }
}
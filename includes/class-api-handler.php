<?php
if (!defined('ABSPATH')) exit;

/**
 * کلاس ارتباط با API های هوش مصنوعی
 */
class AISP_API_Handler {

    private string $provider;
    private string $api_key;
    private string $base_url;

    public function __construct() {
        $this->provider = aisp_get_option('api_provider', 'gapgpt');
        $this->setup_provider();
    }

    /**
     * تنظیم provider
     */
    private function setup_provider(): void {
        if ($this->provider === 'gapgpt') {
            $this->api_key  = aisp_get_option('gapgpt_api_key', '');
            $this->base_url = rtrim(
                aisp_get_option('gapgpt_base_url', 'https://api.gapgpt.app/v1'),
                '/'
            );
        } else {
            $this->api_key  = aisp_get_option('openrouter_api_key', '');
            $this->base_url = rtrim(
                aisp_get_option('openrouter_base_url', 'https://openrouter.ai/api/v1'),
                '/'
            );
        }
    }

    // ==========================================
    // CHAT COMPLETION
    // ==========================================

    /**
     * ارسال پیام چت
     */
    public function chat_completion(array $messages, array $options = []): array {

        if (empty($this->api_key)) {
            return ['success' => false, 'message' => 'API Key تنظیم نشده است'];
        }

        $model       = $options['model']       ?? aisp_get_option('default_chat_model', 'gapgpt-qwen-3.5');
        $max_tokens  = $options['max_tokens']  ?? (int)aisp_get_option('chatbot_max_tokens', 2000);
        $temperature = $options['temperature'] ?? (float)aisp_get_option('chatbot_temperature', 0.7);

        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'max_tokens'  => $max_tokens,
            'temperature' => $temperature,
            'stream'      => false,
        ];

        // هدرهای اضافه برای OpenRouter
        $headers = $this->get_headers();
        if ($this->provider === 'openrouter') {
            $headers['HTTP-Referer'] = home_url();
            $headers['X-Title']      = get_bloginfo('name');
        }

        $response = wp_remote_post($this->base_url . '/chat/completions', [
            'timeout' => 60,
            'headers' => $headers,
            'body'    => json_encode($payload),
        ]);

        return $this->parse_chat_response($response);
    }

    /**
     * پارس کردن پاسخ چت
     */
    private function parse_chat_response(mixed $response): array {

        if (is_wp_error($response)) {
            return [
                'success' => false,
                'message' => 'خطا در ارتباط: ' . $response->get_error_message(),
            ];
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body        = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code !== 200) {
            $error_msg = $body['error']['message']
                ?? $body['message']
                ?? "خطای API (کد: {$status_code})";
            return ['success' => false, 'message' => $error_msg];
        }

        if (empty($body['choices'][0]['message']['content'])) {
            return ['success' => false, 'message' => 'پاسخی از API دریافت نشد'];
        }

        return [
            'success'      => true,
            'content'      => $body['choices'][0]['message']['content'],
            'model'        => $body['model'] ?? '',
            'tokens_used'  => [
                'prompt'     => $body['usage']['prompt_tokens'] ?? 0,
                'completion' => $body['usage']['completion_tokens'] ?? 0,
                'total'      => $body['usage']['total_tokens'] ?? 0,
            ],
            'finish_reason' => $body['choices'][0]['finish_reason'] ?? 'stop',
        ];
    }

    // ==========================================
    // IMAGE GENERATION
    // ==========================================

    /**
     * تولید تصویر
     */
    public function generate_image(string $prompt, array $options = []): array {

        if (empty($this->api_key)) {
            return ['success' => false, 'message' => 'API Key تنظیم نشده است'];
        }

        $model   = $options['model']   ?? aisp_get_option('default_image_model', 'dall-e-3');
        $size    = $options['size']    ?? aisp_get_option('image_default_size', '1024x1024');
        $quality = $options['quality'] ?? aisp_get_option('image_default_quality', 'standard');
        $n       = $options['n']       ?? 1;

        $payload = [
            'model'           => $model,
            'prompt'          => $prompt,
            'n'               => $n,
            'size'            => $size,
            'quality'         => $quality,
            'response_format' => 'url',
        ];

        $response = wp_remote_post($this->base_url . '/images/generations', [
            'timeout' => 120,
            'headers' => $this->get_headers(),
            'body'    => json_encode($payload),
        ]);

        return $this->parse_image_response($response, $prompt, $model, $size, $quality);
    }

    /**
     * پارس کردن پاسخ تصویر
     */
    private function parse_image_response(
        mixed  $response,
        string $prompt,
        string $model,
        string $size,
        string $quality
    ): array {

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body        = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code !== 200) {
            return [
                'success' => false,
                'message' => $body['error']['message'] ?? "خطای API (کد: {$status_code})",
            ];
        }

        if (empty($body['data'][0]['url'])) {
            return ['success' => false, 'message' => 'URL تصویر دریافت نشد'];
        }

        $image_url = $body['data'][0]['url'];

        // دانلود و ذخیره تصویر
        $save_result = $this->save_image_locally($image_url);

        return [
            'success'      => true,
            'image_url'    => $image_url,
            'image_path'   => $save_result['path'] ?? null,
            'image_local_url' => $save_result['url'] ?? $image_url,
            'image_filename'  => $save_result['filename'] ?? null,
            'model'        => $model,
            'size'         => $size,
            'quality'      => $quality,
            'revised_prompt' => $body['data'][0]['revised_prompt'] ?? $prompt,
        ];
    }

    /**
     * ذخیره تصویر در سرور
     */
    private function save_image_locally(string $image_url): array {
        $upload_dir = wp_upload_dir();
        $save_dir   = $upload_dir['basedir'] . '/ai-suite-pro/images';

        if (!file_exists($save_dir)) {
            wp_mkdir_p($save_dir);
        }

        $filename  = 'aisp_' . time() . '_' . wp_generate_password(8, false) . '.png';
        $filepath  = $save_dir . '/' . $filename;
        $file_url  = $upload_dir['baseurl'] . '/ai-suite-pro/images/' . $filename;

        // دانلود فایل
        $image_data = wp_remote_get($image_url, ['timeout' => 30]);

        if (is_wp_error($image_data)) {
            return ['path' => null, 'url' => $image_url, 'filename' => null];
        }

        $body = wp_remote_retrieve_body($image_data);
        file_put_contents($filepath, $body);

        return [
            'path'     => $filepath,
            'url'      => $file_url,
            'filename' => $filename,
        ];
    }

    // ==========================================
    // CODE ASSISTANCE
    // ==========================================

    /**
     * کمک برنامه‌نویسی
     */
    public function code_assistance(
        string $code,
        string $action,
        string $language,
        string $description = ''
    ): array {

        $system_prompt = $this->get_code_system_prompt($action, $language);
        $user_message  = $this->build_code_message($code, $action, $language, $description);

        $model = aisp_get_option('default_code_model', 'gapgpt-qwen-3.5');

        return $this->chat_completion(
            [
                ['role' => 'system', 'content' => $system_prompt],
                ['role' => 'user',   'content' => $user_message],
            ],
            [
                'model'       => $model,
                'max_tokens'  => 4000,
                'temperature' => 0.3,
            ]
        );
    }

    /**
     * System Prompt برای کدنویسی
     */
    private function get_code_system_prompt(string $action, string $language): string {
        $base = "You are an expert {$language} developer. Always respond in Persian (Farsi). ";

        return match($action) {
            'generate'  => $base . "Generate clean, well-commented {$language} code. Explain what the code does briefly.",
            'explain'   => $base . "Explain the provided {$language} code in detail. Break down each part clearly.",
            'fix'       => $base . "Find and fix bugs in the provided {$language} code. List the issues found and show the corrected code.",
            'optimize'  => $base . "Optimize the provided {$language} code for better performance, readability and best practices.",
            'review'    => $base . "Review the provided {$language} code. Check for bugs, security issues, performance problems and code quality.",
            default     => $base . "Help with {$language} programming.",
        };
    }

    /**
     * ساخت پیام برای کدنویسی
     */
    private function build_code_message(
        string $code,
        string $action,
        string $language,
        string $description
    ): string {

        return match($action) {
            'generate' => "لطفاً کد {$language} زیر را بنویس:\n\n{$description}",
            'explain'  => "کد {$language} زیر را توضیح بده:\n\n```{$language}\n{$code}\n```",
            'fix'      => "باگ‌های کد {$language} زیر را پیدا و رفع کن:\n\n```{$language}\n{$code}\n```" .
                          (!empty($description) ? "\n\nمشکل گزارش شده: {$description}" : ''),
            'optimize' => "کد {$language} زیر را بهینه‌سازی کن:\n\n```{$language}\n{$code}\n```",
            'review'   => "کد {$language} زیر را بررسی و نقد کن:\n\n```{$language}\n{$code}\n```",
            default    => $description ?: $code,
        };
    }

    // ==========================================
    // GPT BUILDER
    // ==========================================

    /**
     * اجرای GPT سفارشی
     */
    public function run_custom_gpt(
        object $gpt,
        array  $conversation_history,
        string $user_message
    ): array {

        // ساخت آرایه پیام‌ها
        $messages = [
            ['role' => 'system', 'content' => $gpt->system_prompt],
        ];

        // اضافه کردن تاریخچه
        foreach ($conversation_history as $msg) {
            $messages[] = [
                'role'    => $msg->role === 'user' ? 'user' : 'assistant',
                'content' => $msg->content,
            ];
        }

        // پیام جدید
        $messages[] = ['role' => 'user', 'content' => $user_message];

        return $this->chat_completion($messages, [
            'model'       => $gpt->model,
            'max_tokens'  => (int)$gpt->max_tokens,
            'temperature' => (float)$gpt->temperature,
        ]);
    }

    // ==========================================
    // API TEST
    // ==========================================

    /**
     * تست اتصال API
     */
    public function test_connection(string $provider, string $api_key): array {

        $base_url = $provider === 'gapgpt'
            ? aisp_get_option('gapgpt_base_url', 'https://api.gapgpt.app/v1')
            : aisp_get_option('openrouter_base_url', 'https://openrouter.ai/api/v1');

        $response = wp_remote_post(rtrim($base_url, '/') . '/chat/completions', [
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body' => json_encode([
                'model'      => $provider === 'gapgpt' ? 'gapgpt-qwen-3.5' : 'openai/gpt-3.5-turbo',
                'messages'   => [['role' => 'user', 'content' => 'Hi']],
                'max_tokens' => 5,
            ]),
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $code = wp_remote_retrieve_response_code($response);

        if ($code === 200) {
            return ['success' => true, 'message' => 'اتصال برقرار است'];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return [
            'success' => false,
            'message' => $body['error']['message'] ?? "کد خطا: {$code}",
        ];
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * هدرهای پایه
     */
    private function get_headers(): array {
        return [
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ];
    }

    /**
     * تولید عنوان مکالمه با AI
     */
    public function generate_conversation_title(string $first_message): string {
        $result = $this->chat_completion(
            [
                ['role' => 'system', 'content' => 'یک عنوان کوتاه (حداکثر 5 کلمه) فارسی برای این مکالمه بساز. فقط عنوان را برگردان، بدون توضیح.'],
                ['role' => 'user',   'content' => $first_message],
            ],
            ['max_tokens' => 30, 'temperature' => 0.5]
        );

        if ($result['success'] && !empty($result['content'])) {
            return mb_substr(trim($result['content']), 0, 50);
        }

        // عنوان پیش‌فرض از متن پیام
        return mb_substr($first_message, 0, 30) . '...';
    }

    /**
     * تغییر provider به صورت موقت
     */
    public function with_provider(string $provider): self {
        $clone = clone $this;
        $clone->provider = $provider;
        $clone->setup_provider();
        return $clone;
    }
}
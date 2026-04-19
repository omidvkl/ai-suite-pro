<?php
if (!defined('ABSPATH')) exit;

$user_id     = get_current_user_id();
$db          = AISP_Database::get_instance();
$user_meta   = $db->get_user_meta($user_id);
$credits     = (int)($user_meta?->credits_remaining ?? 0);
$languages   = aisp_get_option('code_supported_languages', ['javascript','python','php']);
$editor_theme= aisp_get_option('code_editor_theme', 'dracula');

$credit_costs = [
    'generate' => (int)aisp_get_option('credits_code_generate', 5),
    'explain'  => (int)aisp_get_option('credits_code_explain', 2),
    'fix'      => (int)aisp_get_option('credits_code_fix', 3),
    'optimize' => (int)aisp_get_option('credits_code_optimize', 4),
    'review'   => (int)aisp_get_option('credits_code_review', 3),
];

$lang_labels = [
    'javascript' => 'JavaScript',  'python' => 'Python',
    'php'        => 'PHP',         'html'   => 'HTML',
    'css'        => 'CSS',         'java'   => 'Java',
    'csharp'     => 'C#',          'cpp'    => 'C++',
    'ruby'       => 'Ruby',        'go'     => 'Go',
    'rust'       => 'Rust',        'typescript' => 'TypeScript',
    'sql'        => 'SQL',         'bash'   => 'Bash',
    'kotlin'     => 'Kotlin',      'swift'  => 'Swift',
    'dart'       => 'Dart',
];
?>

<div class="aisp-code-wrapper" dir="rtl" id="aisp-code-editor">

    <!-- هدر -->
    <div class="aisp-code-header">
        <div class="aisp-code-header-right">
            <div class="aisp-code-logo">
                <span>💻</span>
                <h2>ویرایشگر کد هوشمند</h2>
            </div>
            <p>کد بنویسید، توضیح بگیرید، باگ بگیرید</p>
        </div>
        <div class="aisp-code-credit-info">
            <span class="aisp-code-credits" id="code-credits"><?php echo number_format($credits); ?></span>
            <small>کردیت باقی‌مانده</small>
        </div>
    </div>

    <div class="aisp-code-layout">

        <!-- ستون چپ: تنظیمات + ورودی -->
        <div class="aisp-code-left">

            <!-- نوار ابزار -->
            <div class="aisp-code-toolbar">

                <!-- انتخاب زبان -->
                <div class="aisp-toolbar-group">
                    <label>زبان</label>
                    <select id="code-language" class="aisp-code-select">
                        <?php foreach ($languages as $lang): ?>
                        <option value="<?php echo esc_attr($lang); ?>">
                            <?php echo esc_html($lang_labels[$lang] ?? $lang); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- عملیات -->
                <div class="aisp-toolbar-group">
                    <label>عملیات</label>
                    <div class="aisp-action-pills">
                        <?php
                        $actions = [
                            ['generate', '✨ تولید',    $credit_costs['generate']],
                            ['explain',  '📖 توضیح',    $credit_costs['explain']],
                            ['fix',      '🐛 رفع باگ',  $credit_costs['fix']],
                            ['optimize', '⚡ بهینه',    $credit_costs['optimize']],
                            ['review',   '🔍 بررسی',   $credit_costs['review']],
                        ];
                        foreach ($actions as [$action, $label, $cost]): ?>
                        <button class="aisp-action-pill <?php echo $action === 'generate' ? 'active' : ''; ?>"
                                data-action="<?php echo $action; ?>"
                                data-cost="<?php echo $cost; ?>"
                                title="<?php echo $cost; ?> کردیت">
                            <?php echo $label; ?>
                            <span class="aisp-pill-cost"><?php echo $cost; ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ابزارهای ویرایشگر -->
                <div class="aisp-toolbar-group aisp-toolbar-end">
                    <button class="aisp-tool-btn" id="copy-code-btn" title="کپی کد">📋</button>
                    <button class="aisp-tool-btn" id="clear-code-btn" title="پاک کردن">🗑️</button>
                    <button class="aisp-tool-btn" id="format-code-btn" title="فرمت‌بندی">🔧</button>
                </div>
            </div>

            <!-- ناحیه تولید (فقط برای generate) -->
            <div class="aisp-generate-input" id="generate-input-area">
                <textarea id="code-description"
                          class="aisp-code-desc-textarea"
                          placeholder="توضیح دهید چه کدی می‌خواهید...&#10;مثال: یک تابع برای مرتب‌سازی آرایه به صورت صعودی"
                          rows="3"></textarea>
            </div>

            <!-- ویرایشگر کد -->
            <div class="aisp-editor-container">
                <div class="aisp-editor-header">
                    <div class="aisp-editor-dots">
                        <span style="background:#ef4444"></span>
                        <span style="background:#f59e0b"></span>
                        <span style="background:#10b981"></span>
                    </div>
                    <span class="aisp-editor-filename" id="editor-filename">code.js</span>
                    <div class="aisp-editor-info">
                        <span id="code-lines">0 خط</span>
                        <span id="code-chars">0 کاراکتر</span>
                    </div>
                </div>
                <textarea id="code-editor-area" class="aisp-hidden-textarea"></textarea>
                <div id="code-mirror-editor"></div>
            </div>

            <!-- دکمه اجرا -->
            <button class="aisp-run-btn" id="run-ai-btn">
                <span class="aisp-run-content">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="run-btn-text">اجرا با AI</span>
                    <span class="aisp-run-cost" id="run-cost-display">
                        <?php echo $credit_costs['generate']; ?> کردیت
                    </span>
                </span>
                <span class="aisp-run-loading" style="display:none">
                    <span class="aisp-run-spinner"></span>
                    در حال پردازش...
                </span>
            </button>

        </div><!-- /.aisp-code-left -->

        <!-- ستون راست: نتیجه -->
        <div class="aisp-code-right">

            <!-- تاریخچه سشن‌ها -->
            <div class="aisp-sessions-panel">
                <div class="aisp-sessions-header">
                    <h3>📂 تاریخچه</h3>
                </div>
                <div class="aisp-sessions-list" id="sessions-list">
                    <div class="aisp-sessions-empty">
                        <small>هنوز کدی تحلیل نشده</small>
                    </div>
                </div>
            </div>

            <!-- پنل نتیجه AI -->
            <div class="aisp-ai-response-panel">
                <div class="aisp-ai-response-header">
                    <h3>🤖 پاسخ AI</h3>
                    <div class="aisp-response-actions">
                        <button class="aisp-resp-btn" id="copy-response-btn" style="display:none">📋 کپی</button>
                        <button class="aisp-resp-btn" id="apply-code-btn"
                                style="display:none">✅ اعمال کد</button>
                    </div>
                </div>
                <div class="aisp-ai-response-body" id="ai-response-body">
                    <div class="aisp-response-placeholder">
                        <div class="aisp-resp-placeholder-icon">🤖</div>
                        <p>نتیجه تحلیل AI اینجا نمایش داده می‌شود</p>
                        <small>یک عملیات انتخاب کنید و کد خود را وارد کنید</small>
                    </div>
                </div>
            </div>

        </div><!-- /.aisp-code-right -->

    </div><!-- /.aisp-code-layout -->

</div>
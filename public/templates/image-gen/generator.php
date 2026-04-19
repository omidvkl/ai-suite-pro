<?php
if (!defined('ABSPATH')) exit;

$user_id     = get_current_user_id();
$db          = AISP_Database::get_instance();
$auth        = new AISP_Auth();
$user_meta   = $db->get_user_meta($user_id);
$plan_info   = $auth->get_plan_info($user_meta?->plan_id ?? null);

$credits     = (int)($user_meta?->credits_remaining ?? 0);
$credit_cost = (int)aisp_get_option('credits_image', 15);
$sizes       = aisp_get_option('image_sizes', ['256x256','512x512','1024x1024']);
$qualities   = aisp_get_option('image_qualities', ['standard','hd']);
$max_per_day = (int)aisp_get_option('image_max_per_day', 20);

$size_labels = [
    '256x256'   => '256×256 (کوچک)',
    '512x512'   => '512×512 (متوسط)',
    '1024x1024' => '1024×1024 (بزرگ)',
    '1792x1024' => '1792×1024 (افقی)',
    '1024x1792' => '1024×1792 (عمودی)',
];
?>

<div class="aisp-image-wrapper" dir="rtl" id="aisp-image-gen">

    <!-- هدر -->
    <div class="aisp-image-header">
        <div class="aisp-image-header-info">
            <h2>🎨 تولید تصویر با هوش مصنوعی</h2>
            <p>ایده‌ی خود را توصیف کنید و تصویر بسازید</p>
        </div>
        <div class="aisp-image-credit-badge">
            <span id="img-credits-display"><?php echo number_format($credits); ?></span>
            <small>کردیت | <?php echo $credit_cost; ?> / تصویر</small>
        </div>
    </div>

    <div class="aisp-image-layout">

        <!-- پنل تنظیمات -->
        <div class="aisp-image-settings-panel">

            <div class="aisp-settings-card">
                <h3 class="aisp-settings-title">⚙️ تنظیمات تصویر</h3>

                <!-- اندازه -->
                <div class="aisp-form-group">
                    <label>📐 اندازه تصویر</label>
                    <div class="aisp-size-options">
                        <?php foreach ($sizes as $size):
                            $label = $size_labels[$size] ?? $size;
                            $parts = explode('x', $size);
                            $ratio = !empty($parts[1]) ? $parts[0]/$parts[1] : 1;
                            $is_landscape = $ratio > 1;
                            $is_portrait  = $ratio < 1;
                        ?>
                        <label class="aisp-size-option <?php echo $size === '1024x1024' ? 'selected' : ''; ?>">
                            <input type="radio" name="img_size" value="<?php echo esc_attr($size); ?>"
                                   <?php checked($size, '1024x1024'); ?>>
                            <div class="aisp-size-preview <?php echo $is_landscape ? 'landscape' : ($is_portrait ? 'portrait' : 'square'); ?>"></div>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- کیفیت -->
                <?php if (in_array('hd', $qualities)): ?>
                <div class="aisp-form-group">
                    <label>✨ کیفیت</label>
                    <div class="aisp-quality-toggle">
                        <label class="aisp-quality-opt selected" data-quality="standard">
                            <input type="radio" name="img_quality" value="standard" checked>
                            <span>Standard</span>
                            <small>سریع‌تر</small>
                        </label>
                        <label class="aisp-quality-opt" data-quality="hd">
                            <input type="radio" name="img_quality" value="hd">
                            <span>HD</span>
                            <small>کیفیت بالا</small>
                        </label>
                    </div>
                </div>
                <?php endif; ?>

                <!-- آمار امروز -->
                <div class="aisp-image-stats">
                    <div class="aisp-stat-row">
                        <span>تصاویر امروز</span>
                        <span id="today-images-count">-</span>
                    </div>
                    <div class="aisp-stat-row">
                        <span>حداکثر روزانه</span>
                        <span><?php echo $max_per_day; ?></span>
                    </div>
                </div>

            </div>

        </div><!-- /.aisp-image-settings-panel -->

        <!-- ناحیه اصلی -->
        <div class="aisp-image-main">

            <!-- فرم prompt -->
            <div class="aisp-prompt-card">

                <div class="aisp-prompt-tabs">
                    <button class="aisp-ptab active" data-tab="prompt">✍️ Prompt</button>
                    <button class="aisp-ptab" data-tab="negative">🚫 Negative</button>
                </div>

                <div class="aisp-ptab-content active" id="ptab-prompt">
                    <textarea
                        id="img-prompt"
                        class="aisp-prompt-textarea"
                        placeholder="تصویری که می‌خواهید را توصیف کنید...&#10;مثال: یک گربه نارنجی زیبا روی پشت بام در غروب آفتاب، سبک رئالیستی"
                        rows="4"
                    ></textarea>
                    <div class="aisp-prompt-footer">
                        <span id="prompt-char-count">0</span>/1000 کاراکتر
                        <button class="aisp-enhance-btn" id="enhance-prompt-btn" title="بهبود prompt با AI">
                            ✨ بهبود خودکار
                        </button>
                    </div>
                </div>

                <div class="aisp-ptab-content" id="ptab-negative">
                    <textarea
                        id="img-negative-prompt"
                        class="aisp-prompt-textarea"
                        placeholder="چه چیزی نمی‌خواهید در تصویر باشد؟&#10;مثال: blurry, low quality, watermark, text"
                        rows="4"
                        dir="ltr"
                    ></textarea>
                </div>

                <!-- پیشنهادهای سریع -->
                <div class="aisp-style-suggestions">
                    <span class="aisp-suggestions-label">سبک‌های پیشنهادی:</span>
                    <div class="aisp-suggestion-tags">
                        <?php
                        $styles = [
                            'realistic'    => '📸 رئالیستی',
                            'anime'        => '🎌 انیمه',
                            'oil painting' => '🎨 نقاشی رنگ روغن',
                            'watercolor'   => '💧 آبرنگ',
                            'digital art'  => '💻 دیجیتال آرت',
                            '3D render'    => '🎲 سه‌بعدی',
                            'minimalist'   => '⬜ مینیمالیست',
                            'cyberpunk'    => '🤖 سایبرپانک',
                        ];
                        foreach ($styles as $style => $label): ?>
                        <button class="aisp-style-tag" data-style="<?php echo esc_attr($style); ?>">
                            <?php echo $label; ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- دکمه تولید -->
                <button class="aisp-generate-btn" id="generate-image-btn">
                    <span class="aisp-gen-btn-content">
                        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        تولید تصویر
                        <span class="aisp-credit-cost"><?php echo $credit_cost; ?> کردیت</span>
                    </span>
                    <span class="aisp-gen-btn-loading" style="display:none">
                        <span class="aisp-gen-spinner"></span>
                        در حال تولید...
                    </span>
                </button>

            </div>

            <!-- ناحیه نمایش تصویر -->
            <div class="aisp-image-result" id="image-result-area" style="display:none">
                <div class="aisp-result-header">
                    <h3>نتیجه</h3>
                    <div class="aisp-result-actions">
                        <button class="aisp-result-btn" id="download-image-btn">⬇️ دانلود</button>
                        <button class="aisp-result-btn" id="regenerate-btn">🔄 تولید مجدد</button>
                    </div>
                </div>
                <div class="aisp-result-image-wrap">
                    <img id="generated-image" src="" alt="تصویر تولید شده" class="aisp-generated-img">
                    <div class="aisp-image-overlay">
                        <button class="aisp-fullscreen-btn" id="fullscreen-btn">🔍 بزرگ‌نمایی</button>
                    </div>
                </div>
                <div class="aisp-revised-prompt" id="revised-prompt-display" style="display:none">
                    <strong>Prompt بهبودیافته:</strong>
                    <p id="revised-prompt-text"></p>
                </div>
            </div>

            <!-- پلیس‌هولدر قبل از تولید -->
            <div class="aisp-image-placeholder" id="image-placeholder">
                <div class="aisp-placeholder-content">
                    <div class="aisp-placeholder-icon">🎨</div>
                    <p>تصویر شما اینجا نمایش داده می‌شود</p>
                </div>
            </div>

            <!-- گالری تصاویر قبلی -->
            <div class="aisp-gallery-section">
                <div class="aisp-gallery-header">
                    <h3>📁 گالری تصاویر شما</h3>
                    <button class="aisp-load-more-btn" id="load-more-images" style="display:none">
                        بارگذاری بیشتر
                    </button>
                </div>
                <div class="aisp-gallery-grid" id="images-gallery">
                    <div class="aisp-gallery-loading">
                        <div class="aisp-gallery-spinner"></div>
                    </div>
                </div>
            </div>

        </div><!-- /.aisp-image-main -->
    </div>

    <!-- Modal تمام صفحه -->
    <div class="aisp-lightbox" id="image-lightbox" style="display:none">
        <div class="aisp-lightbox-overlay" id="lightbox-overlay"></div>
        <div class="aisp-lightbox-content">
            <button class="aisp-lightbox-close" id="lightbox-close">✕</button>
            <img id="lightbox-image" src="" alt="">
            <div class="aisp-lightbox-prompt" id="lightbox-prompt"></div>
        </div>
    </div>

</div>
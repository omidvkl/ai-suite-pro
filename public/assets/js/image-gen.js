/**
 * AI Suite Pro - Image Generator JavaScript
 */
(function($) {
    'use strict';

    const AISPImageGen = {

        currentPage: 1,
        isLoading: false,
        selectedStyles: [],
        lastImageData: null,

        init() {
            this.bindEvents();
            this.loadGallery();
            this.loadTodayStats();
        },

        bindEvents() {

            // تولید تصویر
            $('#generate-image-btn').on('click', () => this.generateImage());

            // پنل‌های prompt
            $(document).on('click', '.aisp-ptab', function() {
                const tab = $(this).data('tab');
                $('.aisp-ptab').removeClass('active');
                $('.aisp-ptab-content').removeClass('active');
                $(this).addClass('active');
                $(`#ptab-${tab}`).addClass('active');
            });

            // انتخاب اندازه
            $(document).on('change', 'input[name="img_size"]', function() {
                $('.aisp-size-option').removeClass('selected');
                $(this).closest('.aisp-size-option').addClass('selected');
            });

            // انتخاب کیفیت
            $(document).on('change', 'input[name="img_quality"]', function() {
                $('.aisp-quality-opt').removeClass('selected');
                $(this).closest('.aisp-quality-opt').addClass('selected');
            });

            // style tags
            $(document).on('click', '.aisp-style-tag', function() {
                const style   = $(this).data('style');
                const isActive= $(this).hasClass('active');

                $(this).toggleClass('active');

                if (isActive) {
                    AISPImageGen.selectedStyles = AISPImageGen.selectedStyles.filter(s => s !== style);
                } else {
                    AISPImageGen.selectedStyles.push(style);
                }
            });

            // شمارش کاراکتر
            $('#img-prompt').on('input', function() {
                $('#prompt-char-count').text($(this).val().length);
            });

            // بهبود prompt
            $('#enhance-prompt-btn').on('click', () => this.enhancePrompt());

            // دانلود
            $('#download-image-btn').on('click', () => this.downloadImage());

            // تولید مجدد
            $('#regenerate-btn').on('click', () => this.generateImage());

            // fullscreen
            $('#fullscreen-btn').on('click', () => {
                if (this.lastImageData) {
                    this.openLightbox(this.lastImageData.url, this.lastImageData.prompt);
                }
            });

            // بستن lightbox
            $('#lightbox-overlay, #lightbox-close').on('click', () => {
                $('#image-lightbox').fadeOut(200);
            });

            $(document).on('keydown', (e) => {
                if (e.key === 'Escape') $('#image-lightbox').fadeOut(200);
            });

            // گالری - بیشتر
            $('#load-more-images').on('click', () => {
                this.currentPage++;
                this.loadGallery(true);
            });

            // گالری - lightbox
            $(document).on('click', '.aisp-gallery-view-btn', function() {
                const url    = $(this).data('url');
                const prompt = $(this).data('prompt');
                AISPImageGen.openLightbox(url, prompt);
            });

            // گالری - حذف
            $(document).on('click', '.aisp-gallery-delete-btn', function() {
                const imageId = $(this).data('id');
                const $item   = $(this).closest('.aisp-gallery-item');

                if (confirm(aisp_vars.strings.delete_confirm)) {
                    AISPImageGen.deleteImage(imageId, $item);
                }
            });
        },

        // ==========================================
        // GENERATE
        // ==========================================
        generateImage() {
            let prompt = $('#img-prompt').val().trim();

            if (!prompt) {
                this.showError('لطفاً توصیف تصویر را وارد کنید');
                $('#img-prompt').focus();
                return;
            }

            // اضافه کردن style tags
            if (this.selectedStyles.length > 0) {
                prompt += ', ' + this.selectedStyles.join(', ');
            }

            const negativePrompt = $('#img-negative-prompt').val().trim();
            const size    = $('input[name="img_size"]:checked').val() || '1024x1024';
            const quality = $('input[name="img_quality"]:checked').val() || 'standard';

            this.setLoading(true);

            $.ajax({
                url: aisp_vars.ajax_url,
                type: 'POST',
                timeout: 180000, // 3 دقیقه
                data: {
                    action:          'aisp_generate_image',
                    nonce:           aisp_vars.nonce,
                    prompt:          prompt,
                    negative_prompt: negativePrompt,
                    size:            size,
                    quality:         quality,
                },
                success: (res) => {
                    this.setLoading(false);

                    if (res.success) {
                        const data = res.data;

                        this.lastImageData = {
                            url:    data.image_url,
                            prompt: prompt,
                        };

                        this.showResult(data.image_url, data.revised_prompt);
                        this.updateCredits(data.credits_left);
                        this.loadGallery();
                        this.loadTodayStats();

                    } else {
                        this.showError(res.data?.message || 'خطا در تولید تصویر');
                    }
                },
                error: (xhr, status) => {
                    this.setLoading(false);
                    if (status === 'timeout') {
                        this.showError('زمان انتظار به پایان رسید. لطفاً دوباره تلاش کنید.');
                    } else {
                        this.showError('خطا در ارتباط با سرور');
                    }
                }
            });
        },

        // ==========================================
        // ENHANCE PROMPT
        // ==========================================
        enhancePrompt() {
            const prompt = $('#img-prompt').val().trim();
            if (!prompt) {
                this.showError('ابتدا یک prompt وارد کنید');
                return;
            }

            const $btn = $('#enhance-prompt-btn');
            $btn.text('در حال بهبود...').prop('disabled', true);

            $.post(aisp_vars.ajax_url, {
                action:      'aisp_analyze_code',
                nonce:       aisp_vars.nonce,
                code:        prompt,
                language:    'text',
                action_type: 'explain',
                description: `Enhance this image generation prompt to be more detailed and effective for AI image generation. Only return the enhanced prompt, nothing else: "${prompt}"`,
            }, (res) => {
                $btn.text('✨ بهبود خودکار').prop('disabled', false);

                if (res.success) {
                    const enhanced = res.data.response.trim().replace(/^["']|["']$/g, '');
                    $('#img-prompt').val(enhanced).trigger('input');
                } else {
                    this.showError(res.data?.message || 'خطا در بهبود prompt');
                }
            }).fail(() => {
                $btn.text('✨ بهبود خودکار').prop('disabled', false);
                this.showError('خطا در ارتباط');
            });
        },

        // ==========================================
        // SHOW RESULT
        // ==========================================
        showResult(imageUrl, revisedPrompt = '') {
            $('#image-placeholder').hide();
            $('#image-result-area').show();

            const $img = $('#generated-image');
            $img.css('opacity', 0).attr('src', imageUrl);
            $img.on('load', function() {
                $(this).animate({ opacity: 1 }, 400);
            });

            if (revisedPrompt && revisedPrompt !== $('#img-prompt').val()) {
                $('#revised-prompt-text').text(revisedPrompt);
                $('#revised-prompt-display').show();
            } else {
                $('#revised-prompt-display').hide();
            }

            $('html, body').animate({
                scrollTop: $('#image-result-area').offset().top - 20
            }, 500);
        },

        // ==========================================
        // GALLERY
        // ==========================================
        loadGallery(append = false) {
            if (!append) {
                this.currentPage = 1;
                $('#images-gallery').html('<div class="aisp-gallery-loading"><div class="aisp-gallery-spinner"></div></div>');
            }

            $.post(aisp_vars.ajax_url, {
                action: 'aisp_get_user_images',
                nonce:  aisp_vars.nonce,
                page:   this.currentPage,
            }, (res) => {
                if (!res.success) return;

                const images = res.data.images;

                if (!append) $('#images-gallery').empty();

                if (images.length === 0 && !append) {
                    $('#images-gallery').html(`
                        <div class="aisp-gallery-empty">
                            <div style="font-size:2rem;margin-bottom:0.5rem">🖼️</div>
                            <p>هنوز تصویری تولید نکرده‌اید</p>
                        </div>`);
                    $('#load-more-images').hide();
                    return;
                }

                images.forEach(img => {
                    $('#images-gallery').append(`
                        <div class="aisp-gallery-item" data-id="${img.id}">
                            <img src="${img.url}" alt="${this.escapeHtml(img.prompt)}" loading="lazy">
                            <div class="aisp-gallery-item-overlay">
                                <div class="aisp-gallery-item-btns">
                                    <button class="aisp-gallery-btn aisp-gallery-view-btn"
                                            data-url="${img.url}"
                                            data-prompt="${this.escapeAttr(img.prompt)}"
                                            title="مشاهده">🔍</button>
                                    <button class="aisp-gallery-btn delete aisp-gallery-delete-btn"
                                            data-id="${img.id}"
                                            title="حذف">🗑</button>
                                </div>
                            </div>
                        </div>`);
                });

                $('#load-more-images').toggle(images.length === 12);
            });
        },

        deleteImage(imageId, $item) {
            $.post(aisp_vars.ajax_url, {
                action:   'aisp_delete_image',
                nonce:    aisp_vars.nonce,
                image_id: imageId,
            }, (res) => {
                if (res.success) {
                    $item.fadeOut(300, function() { $(this).remove(); });
                    this.loadTodayStats();
                }
            });
        },

        loadTodayStats() {
            $.post(aisp_vars.ajax_url, {
                action: 'aisp_get_credit_info',
                nonce:  aisp_vars.nonce,
            }, (res) => {
                if (res.success) {
                    // آپدیت کردیت
                    this.updateCredits(res.data.credits);
                }
            });
        },

        openLightbox(url, prompt) {
            $('#lightbox-image').attr('src', url);
            $('#lightbox-prompt').text(prompt);
            $('#image-lightbox').fadeIn(200);
        },

        downloadImage() {
            if (!this.lastImageData) return;

            const link = document.createElement('a');
            link.href = this.lastImageData.url;
            link.download = 'aisp-image-' + Date.now() + '.png';
            link.target = '_blank';
            link.click();
        },

        setLoading(loading) {
            const $btn = $('#generate-image-btn');

            if (loading) {
                $btn.prop('disabled', true);
                $btn.find('.aisp-gen-btn-content').hide();
                $btn.find('.aisp-gen-btn-loading').show();
                $('#image-placeholder').show();
                $('#image-result-area').hide();
            } else {
                $btn.prop('disabled', false);
                $btn.find('.aisp-gen-btn-content').show();
                $btn.find('.aisp-gen-btn-loading').hide();
            }
        },

        updateCredits(credits) {
            $('#img-credits-display').text(Number(credits).toLocaleString('fa-IR'));
        },

        showError(message) {
            const $err = $(`
                <div class="aisp-error-msg" style="margin:1rem">
                    <span>⚠️</span><span>${this.escapeHtml(message)}</span>
                </div>`);

            $('.aisp-prompt-card').after($err);
            setTimeout(() => $err.fadeOut(300, () => $err.remove()), 5000);
        },

        escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },

        escapeAttr(text) {
            return String(text).replace(/"/g, '&quot;');
        },
    };

    $(document).ready(() => {
        if ($('#aisp-image-gen').length) AISPImageGen.init();
    });

})(jQuery);
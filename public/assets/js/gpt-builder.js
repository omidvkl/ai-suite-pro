/**
 * AI Suite Pro - GPT Builder JavaScript
 */
(function($) {
    'use strict';

    const AISPGPTBuilder = {

        activeGPT: null,
        currentSession: '',
        isLoading: false,

        systemPromptTemplates: {
            assistant: 'شما یک دستیار هوشمند هستید که به سوالات کاربران به زبان فارسی پاسخ می‌دهید. همیشه مودبانه، دقیق و مفید باشید.',
            coder:     'شما یک برنامه‌نویس حرفه‌ای هستید. در تمام زبان‌های برنامه‌نویسی تخصص دارید. کدهای کامنت‌گذاری شده و بهینه ارائه دهید.',
            writer:    'شما یک نویسنده خلاق حرفه‌ای هستید. متن‌های جذاب، روان و خلاقانه می‌نویسید. از کلیشه‌ها پرهیز کنید.',
            teacher:   'شما یک معلم صبور و متخصص هستید. مطالب را با مثال‌های ساده و قابل فهم توضیح می‌دهید. برای هر سطحی توضیح مناسب دارید.',
            lawyer:    'شما یک مشاور حقوقی متخصص در قوانین ایران هستید. با احتیاط و دقت پاسخ دهید. برای موارد مهم حتماً به مراجعه به وکیل توصیه کنید.',
        },

        init() {
            this.bindEvents();
        },

        bindEvents() {

            // تب‌ها
            $(document).on('click', '.aisp-gpt-tab', function() {
                if ($(this).prop('disabled')) return;
                const tab = $(this).data('tab');
                AISPGPTBuilder.switchTab(tab);
            });

            // GPT جدید
            $('#new-gpt-btn').on('click', () => this.resetForm());

            // ذخیره
            $('#save-gpt-btn').on('click', () => this.saveGPT());

            // تست
            $('#test-gpt-btn').on('click', () => this.testGPT());

            // کلیک روی GPT در لیست
            $(document).on('click', '.aisp-gpt-item', function(e) {
                if ($(e.target).closest('.aisp-gpt-item-actions').length) return;
                const gptId = $(this).data('gpt-id');
                AISPGPTBuilder.selectGPT(gptId);
            });

            // ویرایش
            $(document).on('click', '.aisp-gpt-edit-btn', function(e) {
                e.stopPropagation();
                const gptId = $(this).data('gpt-id');
                AISPGPTBuilder.loadGPTForEdit(gptId);
            });

            // حذف
            $(document).on('click', '.aisp-gpt-delete-btn', function(e) {
                e.stopPropagation();
                const gptId = $(this).data('gpt-id');
                if (confirm(aisp_vars.strings.delete_confirm)) {
                    AISPGPTBuilder.deleteGPT(gptId, $(this).closest('.aisp-gpt-item'));
                }
            });

            // تمپلیت‌ها
            $(document).on('click', '.aisp-template-btn', function() {
                const tpl = $(this).data('template');
                const prompt = AISPGPTBuilder.systemPromptTemplates[tpl] || '';
                $('#gpt-system-prompt').val(prompt).trigger('input');
            });

            // تمپریچر
            $('#gpt-temperature').on('input', function() {
                $('#temp-value').text($(this).val());
            });

            // شمارش کاراکتر system prompt
            $('#gpt-system-prompt').on('input', function() {
                $('#system-prompt-chars').text($(this).val().length);
            });

            // بهبود system prompt
            $('#enhance-system-btn').on('click', () => this.enhanceSystemPrompt());

            // ارسال پیام در chat
            $('#gpt-send-btn').on('click', () => this.sendGPTMessage());

            $('#gpt-message-input').on('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    AISPGPTBuilder.sendGPTMessage();
                }
            });

            // پاک کردن چت
            $('#clear-gpt-chat').on('click', () => {
                this.currentSession = '';
                $('#gpt-messages').html(`
                    <div class="aisp-gpt-chat-empty">
                        <span>💬</span><p>گفتگو با GPT خود را شروع کنید</p>
                    </div>`);
            });
        },

        // ==========================================
        // SAVE GPT
        // ==========================================
        saveGPT() {
            const name         = $('#gpt-name').val().trim();
            const description  = $('#gpt-description').val().trim();
            const systemPrompt = $('#gpt-system-prompt').val().trim();
            const model        = $('#gpt-model').val();
            const temperature  = parseFloat($('#gpt-temperature').val());
            const maxTokens    = parseInt($('#gpt-max-tokens').val());
            const isPublic     = $('#gpt-is-public').prop('checked') ? 1 : 0;
            const gptId        = $('#editing-gpt-id').val();

            if (!name) {
                alert('لطفاً نام GPT را وارد کنید');
                $('#gpt-name').focus();
                return;
            }

            if (!systemPrompt) {
                alert('لطفاً System Prompt را وارد کنید');
                $('#gpt-system-prompt').focus();
                return;
            }

            const $btn = $('#save-gpt-btn');
            $btn.prop('disabled', true).text('در حال ذخیره...');

            $.post(aisp_vars.ajax_url, {
                action:        'aisp_save_gpt',
                nonce:         aisp_vars.nonce,
                gpt_id:        gptId || 0,
                name:          name,
                description:   description,
                system_prompt: systemPrompt,
                model:         model,
                temperature:   temperature,
                max_tokens:    maxTokens,
                is_public:     isPublic,
            }, (res) => {
                $btn.prop('disabled', false).text('💾 ذخیره GPT');

                if (res.success) {
                    AISPCore.showToast(res.data.message, 'success');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    AISPCore.showToast(res.data?.message || 'خطا در ذخیره', 'error');
                }
            }).fail(() => {
                $btn.prop('disabled', false).text('💾 ذخیره GPT');
                AISPCore.showToast('خطا در ارتباط با سرور', 'error');
            });
        },

        // ==========================================
        // TEST GPT
        // ==========================================
        testGPT() {
            const name = $('#gpt-name').val().trim();
            const systemPrompt = $('#gpt-system-prompt').val().trim();

            if (!systemPrompt) {
                alert('ابتدا System Prompt را وارد کنید');
                return;
            }

            this.switchTab('chat');
            this.activeGPT = { id: 0, name: name || 'GPT در حال آزمایش', system_prompt: systemPrompt };

            $('#active-gpt-info').html(`
                <div class="aisp-active-gpt-badge">
                    <span>🧪</span>
                    <strong>حالت آزمایش: ${this.escapeHtml(name || 'GPT جدید')}</strong>
                </div>`);
            $('#chat-tab-btn').prop('disabled', false);
        },

        // ==========================================
        // SELECT GPT
        // ==========================================
        selectGPT(gptId) {
            $.post(aisp_vars.ajax_url, {
                action: 'aisp_get_user_gpts',
                nonce:  aisp_vars.nonce,
            }, (res) => {
                if (!res.success) return;

                const gpt = res.data.gpts.find(g => g.id == gptId);
                if (!gpt) return;

                this.activeGPT = gpt;
                this.currentSession = '';

                $('.aisp-gpt-item').removeClass('active');
                $(`.aisp-gpt-item[data-gpt-id="${gptId}"]`).addClass('active');

                $('#active-gpt-info').html(`
                    <div class="aisp-active-gpt-badge">
                        <div class="aisp-gpt-badge-avatar">${this.escapeHtml(gpt.name.charAt(0))}</div>
                        <div>
                            <strong>${this.escapeHtml(gpt.name)}</strong>
                            <small>${gpt.model} | ${gpt.usage_count} بار استفاده</small>
                        </div>
                    </div>`);

                $('#gpt-messages').html(`
                    <div class="aisp-gpt-chat-empty">
                        <span>👋</span>
                        <p>گفتگو با <strong>${this.escapeHtml(gpt.name)}</strong> را شروع کنید</p>
                    </div>`);

                $('#chat-tab-btn').prop('disabled', false);
                this.switchTab('chat');
            });
        },

        // ==========================================
        // SEND MESSAGE
        // ==========================================
        sendGPTMessage() {
            if (!this.activeGPT || this.isLoading) return;

            const message = $('#gpt-message-input').val().trim();
            if (!message) return;

            this.appendGPTMessage('user', message);
            $('#gpt-message-input').val('');
            $('#gpt-messages .aisp-gpt-chat-empty').remove();

            this.isLoading = true;
            $('#gpt-send-btn').prop('disabled', true);

            // Typing indicator
            const $typing = $('<div class="aisp-gpt-typing"><span></span><span></span><span></span></div>');
            $('#gpt-messages').append($typing);
            this.scrollGPTChat();

            $.ajax({
                url:     aisp_vars.ajax_url,
                type:    'POST',
                timeout: 60000,
                data: {
                    action:     'aisp_run_gpt',
                    nonce:      aisp_vars.nonce,
                    gpt_id:     this.activeGPT.id || 0,
                    message:    message,
                    session_id: this.currentSession,
                },
                success: (res) => {
                    $typing.remove();
                    this.isLoading = false;
                    $('#gpt-send-btn').prop('disabled', false);

                    if (res.success) {
                        this.currentSession = res.data.session_id;
                        this.appendGPTMessage('assistant', res.data.message);
                        this.updateCredits(res.data.credits_left);
                    } else {
                        this.appendGPTMessage('error', res.data?.message || 'خطایی رخ داد');
                    }
                },
                error: () => {
                    $typing.remove();
                    this.isLoading = false;
                    $('#gpt-send-btn').prop('disabled', false);
                    this.appendGPTMessage('error', 'خطا در ارتباط با سرور');
                }
            });
        },

        appendGPTMessage(role, content) {
            let html = content;

            if (role === 'assistant' && typeof marked !== 'undefined') {
                html = marked.parse(content);
            } else if (role === 'error') {
                html = `<span style="color:#ef4444">⚠️ ${this.escapeHtml(content)}</span>`;
            } else {
                html = this.escapeHtml(content).replace(/\n/g, '<br>');
            }

            const $msg = $(`
                <div class="aisp-gpt-msg ${role}">
                    <div class="aisp-gpt-msg-bubble">${html}</div>
                </div>`);

            $('#gpt-messages').append($msg);
            this.scrollGPTChat();
        },

        // ==========================================
        // HELPERS
        // ==========================================
        switchTab(tab) {
            $('.aisp-gpt-tab').removeClass('active');
            $('.aisp-gpt-tab-content').removeClass('active');
            $(`.aisp-gpt-tab[data-tab="${tab}"]`).addClass('active');
            $(`#gtab-${tab}`).addClass('active');
        },

        resetForm() {
            $('#gpt-name').val('');
            $('#gpt-description').val('');
            $('#gpt-system-prompt').val('');
            $('#gpt-temperature').val(0.7);
            $('#temp-value').text('0.7');
            $('#gpt-max-tokens').val(2000);
            $('#gpt-is-public').prop('checked', false);
            $('#editing-gpt-id').val('');
            $('#system-prompt-chars').text('0');
            $('#gpt-name').focus();
        },

        loadGPTForEdit(gptId) {
            $.post(aisp_vars.ajax_url, {
                action: 'aisp_get_user_gpts',
                nonce:  aisp_vars.nonce,
            }, (res) => {
                if (!res.success) return;

                const gpt = res.data.gpts.find(g => g.id == gptId);
                if (!gpt) return;

                $('#gpt-name').val(gpt.name);
                $('#gpt-description').val(gpt.description || '');
                $('#gpt-temperature').val(0.7);
                $('#temp-value').text('0.7');
                $('#gpt-max-tokens').val(2000);
                $('#gpt-is-public').prop('checked', gpt.is_public);
                $('#editing-gpt-id').val(gpt.id);

                // لود system prompt از server (نیاز به endpoint جداگانه دارد)
                this.switchTab('build');
                AISPCore.showToast('اطلاعات GPT بارگذاری شد', 'success');
            });
        },

        deleteGPT(gptId, $element) {
            $.post(aisp_vars.ajax_url, {
                action: 'aisp_delete_gpt',
                nonce:  aisp_vars.nonce,
                gpt_id: gptId,
            }, (res) => {
                if (res.success) {
                    $element.fadeOut(200, () => $element.remove());
                    AISPCore.showToast('GPT حذف شد', 'success');

                    if (this.activeGPT?.id == gptId) {
                        this.activeGPT = null;
                        this.switchTab('build');
                        $('#chat-tab-btn').prop('disabled', true);
                    }
                }
            });
        },

        enhanceSystemPrompt() {
            const prompt = $('#gpt-system-prompt').val().trim();
            const name   = $('#gpt-name').val().trim();

            if (!prompt && !name) {
                alert('ابتدا نام یا System Prompt را وارد کنید');
                return;
            }

            const $btn = $('#enhance-system-btn');
            $btn.text('در حال بهبود...').prop('disabled', true);

            const description = `Enhance and expand this AI assistant system prompt to be more detailed and effective. 
                                  Name: "${name}", Current prompt: "${prompt || 'Not specified'}". 
                                  Return only the enhanced system prompt in Persian.`;

            $.post(aisp_vars.ajax_url, {
                action:      'aisp_analyze_code',
                nonce:       aisp_vars.nonce,
                code:        prompt,
                language:    'text',
                action_type: 'explain',
                description: description,
            }, (res) => {
                $btn.text('✨ بهبود با AI').prop('disabled', false);

                if (res.success) {
                    const enhanced = res.data.response.trim();
                    $('#gpt-system-prompt').val(enhanced).trigger('input');
                    AISPCore.showToast('System Prompt بهبود یافت!', 'success');
                }
            }).fail(() => {
                $btn.text('✨ بهبود با AI').prop('disabled', false);
            });
        },

        scrollGPTChat() {
            const $msgs = $('#gpt-messages');
            $msgs.stop().animate({ scrollTop: $msgs[0].scrollHeight }, 300);
        },

        updateCredits(credits) {
            $('#gpt-credits').text(Number(credits).toLocaleString('fa-IR'));
        },

        escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },
    };

    $(document).ready(() => {
        if ($('#aisp-gpt-builder').length) AISPGPTBuilder.init();
    });

})(jQuery);
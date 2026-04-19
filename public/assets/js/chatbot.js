/**
 * AI Suite Pro - Chatbot JavaScript
 */
(function($) {
    'use strict';

    const AISPChatbot = {

        currentSession: '',
        currentModel: '',
        isLoading: false,
        conversations: [],

        init() {
            this.currentSession = $('#current-session-id').val() || '';
            this.currentModel   = $('#current-model').val() || 'gapgpt-qwen-3.5';

            this.bindEvents();
            this.loadConversations();
            this.autoResizeTextarea();

            // اگر session قبلی داشتیم
            const savedSession = sessionStorage.getItem('aisp_session');
            if (savedSession) {
                this.currentSession = savedSession;
                this.loadMessages(savedSession);
            }
        },

        // ==========================================
        // EVENT BINDINGS
        // ==========================================
        bindEvents() {

            // ارسال پیام
            $('#send-btn').on('click', () => this.sendMessage());

            // Enter برای ارسال، Shift+Enter برای خط جدید
            $('#aisp-message-input').on('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });

            // شمارش کاراکتر و فعال/غیرفعال کردن دکمه
            $('#aisp-message-input').on('input', () => {
                const val = $('#aisp-message-input').val();
                $('#char-count').text(val.length);
                $('#send-btn').prop('disabled', val.trim().length === 0 || this.isLoading);
            });

            // مکالمه جدید
            $('#new-chat-btn').on('click', () => this.startNewChat());

            // پاک کردن چت
            $('#clear-chat-btn').on('click', () => {
                if (confirm('آیا مطمئن هستید؟ مکالمه جاری پاک خواهد شد.')) {
                    this.startNewChat();
                }
            });

            // انتخاب مدل
            $('#model-btn').on('click', (e) => {
                e.stopPropagation();
                const dd = $('#model-dropdown');
                dd.toggle();
            });

            $(document).on('click', '.aisp-model-option:not(.locked)', function() {
                const model = $(this).data('model');
                const label = $(this).data('label');
                AISPChatbot.currentModel = model;
                $('#current-model').val(model);
                $('#current-model-label').text(label);
                $('#model-dropdown').hide();
                $('.aisp-model-check').remove();
                $(this).find('.aisp-model-option-info').after('<span class="aisp-model-check">✓</span>');
            });

            // بستن dropdown با کلیک خارج
            $(document).on('click', (e) => {
                if (!$(e.target).closest('.aisp-model-selector').length) {
                    $('#model-dropdown').hide();
                }
            });

            // پیشنهادهای سریع
            $(document).on('click', '.aisp-quick-prompt-btn', function() {
                const prompt = $(this).data('prompt');
                $('#aisp-message-input').val(prompt).trigger('input').focus();
            });

            // sidebar موبایل
            $('#sidebar-open-btn').on('click', () => {
                $('.aisp-chat-sidebar').addClass('open');
            });

            $('#sidebar-close-btn').on('click', () => {
                $('.aisp-chat-sidebar').removeClass('open');
            });

            // کلیک روی مکالمه
            $(document).on('click', '.aisp-conv-item', function() {
                const sessionId = $(this).data('session');
                if (sessionId !== AISPChatbot.currentSession) {
                    AISPChatbot.loadMessages(sessionId);
                }
                $('.aisp-chat-sidebar').removeClass('open');
            });

            // حذف مکالمه
            $(document).on('click', '.aisp-conv-delete-btn', function(e) {
                e.stopPropagation();
                const convId = $(this).data('conv-id');
                if (confirm(aisp_vars.strings.delete_confirm)) {
                    AISPChatbot.deleteConversation(convId, $(this).closest('.aisp-conv-item'));
                }
            });

            // کپی پیام
            $(document).on('click', '.aisp-copy-msg-btn', function() {
                const text = $(this).data('text');
                navigator.clipboard.writeText(text).then(() => {
                    const btn = $(this);
                    btn.text('✓ کپی شد');
                    setTimeout(() => btn.text('📋 کپی'), 2000);
                });
            });
        },

        // ==========================================
        // SEND MESSAGE
        // ==========================================
        sendMessage() {
            const message = $('#aisp-message-input').val().trim();
            if (!message || this.isLoading) return;

            // نمایش پیام کاربر
            this.appendMessage('user', message);
            $('#aisp-message-input').val('').trigger('input');

            // پنهان کردن welcome screen
            $('#welcome-screen').hide();
            $('#messages-container').show();

            this.setLoading(true);

            $.ajax({
                url: aisp_vars.ajax_url,
                type: 'POST',
                data: {
                    action:     'aisp_send_message',
                    nonce:      aisp_vars.nonce,
                    message:    message,
                    session_id: this.currentSession,
                    model:      this.currentModel,
                },
                success: (res) => {
                    this.setLoading(false);

                    if (res.success) {
                        const data = res.data;
                        this.currentSession = data.session_id;
                        $('#current-session-id').val(data.session_id);
                        sessionStorage.setItem('aisp_session', data.session_id);

                        // نمایش پاسخ AI
                        this.appendMessage('assistant', data.message, data.model);

                        // آپدیت کردیت
                        this.updateCredits(data.credits_left);

                        // آپدیت لیست مکالمات
                        this.loadConversations();

                    } else {
                        this.showError(res.data?.message || aisp_vars.strings.error);

                        // بررسی نیاز به ارتقا
                        if (res.data?.reason === 'no_plan') {
                            this.showUpgradePrompt();
                        }
                    }
                },
                error: () => {
                    this.setLoading(false);
                    this.showError('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.');
                }
            });
        },

        // ==========================================
        // APPEND MESSAGE
        // ==========================================
        appendMessage(role, content, model = '') {
            const isUser     = role === 'user';
            const avatarText = isUser ? '👤' : 'AI';
            const time       = new Date().toLocaleTimeString('fa-IR', {hour:'2-digit', minute:'2-digit'});

            let bubbleContent = content;

            // پردازش Markdown برای پیام‌های AI
            if (!isUser && typeof marked !== 'undefined') {
                marked.setOptions({
                    breaks: true,
                    gfm: true,
                });
                bubbleContent = marked.parse(content);
            } else {
                // escape HTML برای پیام کاربر
                bubbleContent = this.escapeHtml(content).replace(/\n/g, '<br>');
            }

            const msgHtml = `
            <div class="aisp-message ${role}" data-role="${role}">
                <div class="aisp-message-avatar">${avatarText}</div>
                <div class="aisp-message-content">
                    <div class="aisp-message-bubble">${bubbleContent}</div>
                    <div class="aisp-message-actions">
                        <button class="aisp-msg-action-btn aisp-copy-msg-btn"
                                data-text="${this.escapeAttr(content)}">
                            📋 کپی
                        </button>
                        ${!isUser && model ? `<span class="aisp-message-meta">${model}</span>` : ''}
                    </div>
                    <div class="aisp-message-meta">${time}</div>
                </div>
            </div>`;

            const $msg = $(msgHtml);
            $('#messages-container').append($msg);

            // هایلایت کدها
            $msg.find('pre code').each(function() {
                if (typeof hljs !== 'undefined') hljs.highlightElement(this);
                // دکمه کپی کد
                const $pre = $(this).parent();
                $pre.css('position', 'relative');
                $pre.prepend(`
                    <button class="aisp-code-copy-btn"
                            onclick="navigator.clipboard.writeText(this.closest('pre').querySelector('code').innerText);this.textContent='✓ کپی شد';setTimeout(()=>this.textContent='کپی کد',2000)">
                        کپی کد
                    </button>`);
            });

            this.scrollToBottom();
        },

        // ==========================================
        // LOAD CONVERSATIONS
        // ==========================================
        loadConversations() {
            $.post(aisp_vars.ajax_url, {
                action: 'aisp_get_conversations',
                nonce:  aisp_vars.nonce,
            }, (res) => {
                if (!res.success) return;

                const conversations = res.data.conversations;
                const $list = $('#conversations-list');
                $list.empty();

                if (conversations.length === 0) {
                    $list.html(`
                        <div style="text-align:center;padding:1.5rem;color:rgba(255,255,255,0.3);font-size:0.8rem">
                            <div style="font-size:1.5rem;margin-bottom:0.5rem">💬</div>
                            هنوز مکالمه‌ای ندارید
                        </div>`);
                    return;
                }

                // گروه‌بندی بر اساس تاریخ
                let lastGroup = '';
                conversations.forEach(conv => {
                    const group = this.getDateGroup(conv.date);
                    if (group !== lastGroup) {
                        $list.append(`<div class="aisp-conv-group-label">${group}</div>`);
                        lastGroup = group;
                    }

                    const isActive = conv.session_id === this.currentSession;
                    $list.append(`
                        <div class="aisp-conv-item ${isActive ? 'active' : ''}"
                             data-session="${conv.session_id}"
                             data-conv-id="${conv.id}">
                            <span class="aisp-conv-item-icon">💬</span>
                            <div class="aisp-conv-item-text">
                                <span class="aisp-conv-item-title" title="${this.escapeAttr(conv.title)}">
                                    ${this.escapeHtml(conv.title)}
                                </span>
                                <span class="aisp-conv-item-date">${conv.date}</span>
                            </div>
                            <button class="aisp-conv-delete-btn"
                                    data-conv-id="${conv.id}"
                                    title="حذف">🗑</button>
                        </div>`);
                });
            });
        },

        // ==========================================
        // LOAD MESSAGES
        // ==========================================
        loadMessages(sessionId) {
            this.setLoading(true);
            $('#messages-container').empty();
            $('#welcome-screen').hide();

            $.post(aisp_vars.ajax_url, {
                action:     'aisp_get_messages',
                nonce:      aisp_vars.nonce,
                session_id: sessionId,
            }, (res) => {
                this.setLoading(false);

                if (!res.success) {
                    this.showError(res.data?.message || 'خطا در بارگذاری پیام‌ها');
                    return;
                }

                this.currentSession = sessionId;
                $('#current-session-id').val(sessionId);
                sessionStorage.setItem('aisp_session', sessionId);

                const data = res.data;
                $('#current-chat-title').text(data.title || 'مکالمه');

                if (data.messages.length === 0) {
                    $('#welcome-screen').show();
                } else {
                    data.messages.forEach(msg => {
                        this.appendMessage(msg.role, msg.content);
                    });
                }

                // آپدیت sidebar
                $('.aisp-conv-item').removeClass('active');
                $(`.aisp-conv-item[data-session="${sessionId}"]`).addClass('active');

            }).fail(() => {
                this.setLoading(false);
                this.showError('خطا در ارتباط با سرور');
            });
        },

        // ==========================================
        // DELETE CONVERSATION
        // ==========================================
        deleteConversation(convId, $element) {
            $.post(aisp_vars.ajax_url, {
                action:          'aisp_delete_conversation',
                nonce:           aisp_vars.nonce,
                conversation_id: convId,
            }, (res) => {
                if (res.success) {
                    $element.fadeOut(200, function() { $(this).remove(); });

                    // اگر مکالمه جاری حذف شد
                    if ($element.data('session') === AISPChatbot.currentSession) {
                        AISPChatbot.startNewChat();
                    }
                }
            });
        },

        // ==========================================
        // NEW CHAT
        // ==========================================
        startNewChat() {
            this.currentSession = '';
            $('#current-session-id').val('');
            sessionStorage.removeItem('aisp_session');
            $('#messages-container').empty();
            $('#welcome-screen').show();
            $('#current-chat-title').text('مکالمه جدید');
            $('#aisp-message-input').focus();

            $('.aisp-conv-item').removeClass('active');
            $('.aisp-error-msg').remove();
        },

        // ==========================================
        // HELPERS
        // ==========================================
        setLoading(loading) {
            this.isLoading = loading;
            const $btn     = $('#send-btn');
            const $input   = $('#aisp-message-input');
            const $typing  = $('#typing-indicator');

            if (loading) {
                $btn.addClass('loading').prop('disabled', true);
                $input.prop('readonly', true);
                $typing.show();
                this.scrollToBottom();
            } else {
                $btn.removeClass('loading');
                $input.prop('readonly', false);
                $typing.hide();

                // فعال کردن دکمه اگر متن دارد
                if ($input.val().trim()) {
                    $btn.prop('disabled', false);
                }
            }
        },

        updateCredits(credits) {
            const formatted = Number(credits).toLocaleString('fa-IR');
            $('#sidebar-credits').text(formatted);
            $('#header-credits').text(formatted);
        },

        scrollToBottom() {
            const $area = $('#messages-area');
            $area.stop().animate({ scrollTop: $area[0].scrollHeight }, 300);
        },

        showError(message) {
            $('.aisp-error-msg').remove();
            const $err = $(`
                <div class="aisp-error-msg">
                    <span>⚠️</span>
                    <span>${this.escapeHtml(message)}</span>
                </div>`);
            $('#messages-area').append($err);
            this.scrollToBottom();
            setTimeout(() => $err.fadeOut(300, () => $err.remove()), 5000);
        },

        showUpgradePrompt() {
            const $prompt = $(`
                <div class="aisp-upgrade-inline">
                    <h3>${aisp_vars.strings.upgrade_title}</h3>
                    <p>${aisp_vars.strings.upgrade_subtitle}</p>
                    <a href="${aisp_vars.plans_url}" class="aisp-upgrade-btn">
                        ${aisp_vars.strings.upgrade_btn} →
                    </a>
                </div>`);
            $('#messages-container').append($prompt);
            this.scrollToBottom();
        },

        autoResizeTextarea() {
            const textarea = document.getElementById('aisp-message-input');
            if (!textarea) return;

            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 160) + 'px';
            });
        },

        getDateGroup(dateStr) {
            if (dateStr.includes('دقیقه') || dateStr.includes('ساعت') || dateStr === 'همین الان') {
                return 'امروز';
            }
            if (dateStr.includes('روز پیش')) {
                const days = parseInt(dateStr);
                if (days <= 1) return 'دیروز';
                if (days <= 7) return 'این هفته';
                return 'قبلاً';
            }
            return 'قبلاً';
        },

        escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        escapeAttr(text) {
            return String(text).replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        },
    };

    // اجرا پس از لود DOM
    $(document).ready(() => {
        if ($('#aisp-chatbot').length) {
            AISPChatbot.init();
        }
    });

})(jQuery);
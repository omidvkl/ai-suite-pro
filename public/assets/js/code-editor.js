/**
 * AI Suite Pro - Code Editor JavaScript
 */
(function($) {
    'use strict';

    const AISPCodeEditor = {

        editor: null,
        currentAction: 'generate',
        isLoading: false,
        lastResponse: '',
        lastCode: '',

        langModes: {
            javascript: 'javascript', typescript: 'javascript',
            python: 'python',         php: 'php',
            html: 'htmlmixed',        css: 'css',
            java: 'text/x-java',      csharp: 'text/x-csharp',
            cpp: 'text/x-c++src',     ruby: 'ruby',
            go: 'go',                 rust: 'rust',
            sql: 'sql',               bash: 'shell',
            kotlin: 'text/x-kotlin',  swift: 'swift',
            dart: 'dart',
        },

        langExtensions: {
            javascript: 'js', typescript: 'ts', python: 'py',
            php: 'php', html: 'html', css: 'css', java: 'java',
            csharp: 'cs', cpp: 'cpp', ruby: 'rb', go: 'go',
            rust: 'rs', sql: 'sql', bash: 'sh', kotlin: 'kt',
            swift: 'swift', dart: 'dart',
        },

        init() {
            this.initCodeMirror();
            this.bindEvents();
            this.setAction('generate');
        },

        // ==========================================
        // CODEMIRROR
        // ==========================================
        initCodeMirror() {
            if (typeof CodeMirror === 'undefined') return;

            const theme = aisp_vars.code_editor_theme || 'dracula';

            this.editor = CodeMirror(document.getElementById('code-mirror-editor'), {
                mode:           'javascript',
                theme:          theme,
                lineNumbers:    true,
                matchBrackets:  true,
                autoCloseBrackets: true,
                indentUnit:     4,
                tabSize:        4,
                indentWithTabs: false,
                lineWrapping:   false,
                extraKeys: {
                    'Ctrl-Enter': () => this.runAI(),
                    'Cmd-Enter':  () => this.runAI(),
                    'Tab': (cm) => {
                        if (cm.somethingSelected()) {
                            cm.indentSelection('add');
                        } else {
                            cm.replaceSelection('    ', 'end');
                        }
                    }
                }
            });

            // آپدیت stats
            this.editor.on('change', () => this.updateEditorStats());
        },

        updateEditorStats() {
            if (!this.editor) return;
            const code  = this.editor.getValue();
            const lines = code.split('\n').length;
            const chars = code.length;
            $('#code-lines').text(`${lines} خط`);
            $('#code-chars').text(`${chars} کاراکتر`);
        },

        // ==========================================
        // EVENTS
        // ==========================================
        bindEvents() {

            // انتخاب action
            $(document).on('click', '.aisp-action-pill', (e) => {
                const action = $(e.currentTarget).data('action');
                this.setAction(action);
            });

            // تغییر زبان
            $('#code-language').on('change', () => {
                const lang = $('#code-language').val();
                this.changeLanguage(lang);
            });

            // اجرا
            $('#run-ai-btn').on('click', () => this.runAI());

            // کپی کد
            $('#copy-code-btn').on('click', () => {
                const code = this.editor?.getValue() || '';
                if (!code.trim()) return;
                navigator.clipboard.writeText(code).then(() => {
                    AISPCore.showToast('کد کپی شد!', 'success');
                });
            });

            // پاک کردن
            $('#clear-code-btn').on('click', () => {
                if (this.editor) {
                    this.editor.setValue('');
                    this.updateEditorStats();
                }
            });

            // کپی پاسخ
            $('#copy-response-btn').on('click', () => {
                if (this.lastResponse) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = this.lastResponse;
                    navigator.clipboard.writeText(tempDiv.innerText).then(() => {
                        AISPCore.showToast('پاسخ کپی شد!', 'success');
                    });
                }
            });

            // اعمال کد
            $('#apply-code-btn').on('click', () => {
                if (this.lastCode && this.editor) {
                    this.editor.setValue(this.lastCode);
                    this.updateEditorStats();
                    AISPCore.showToast('کد اعمال شد!', 'success');
                }
            });
        },

        // ==========================================
        // SET ACTION
        // ==========================================
        setAction(action) {
            this.currentAction = action;

            $('.aisp-action-pill').removeClass('active');
            $(`.aisp-action-pill[data-action="${action}"]`).addClass('active');

            const cost = $(`.aisp-action-pill[data-action="${action}"]`).data('cost');
            $('#run-cost-display').text(`${cost} کردیت`);

            // نمایش/مخفی کردن textarea توضیح
            if (action === 'generate') {
                $('#generate-input-area').show();
                $('#run-btn-text').text('تولید کد');
            } else {
                $('#generate-input-area').hide();
                const labels = {
                    explain: 'توضیح کد',
                    fix:     'رفع باگ',
                    optimize:'بهینه‌سازی',
                    review:  'بررسی کد',
                };
                $('#run-btn-text').text(labels[action] || 'اجرا');
            }

            // نمایش/مخفی کردن دکمه اعمال کد
            const showApply = ['generate', 'fix', 'optimize'].includes(action);
            if (this.lastCode && showApply) {
                $('#apply-code-btn').show();
            } else {
                $('#apply-code-btn').hide();
            }
        },

        // ==========================================
        // CHANGE LANGUAGE
        // ==========================================
        changeLanguage(lang) {
            if (!this.editor) return;

            const mode = this.langModes[lang] || 'text/plain';
            this.editor.setOption('mode', mode);

            const ext = this.langExtensions[lang] || 'txt';
            $('#editor-filename').text(`code.${ext}`);
        },

        // ==========================================
        // RUN AI
        // ==========================================
        runAI() {
            if (this.isLoading) return;

            const code        = this.editor?.getValue() || '';
            const language    = $('#code-language').val();
            const description = $('#code-description').val().trim();

            if (this.currentAction !== 'generate' && !code.trim()) {
                this.showResponseError('لطفاً کد خود را وارد کنید');
                return;
            }

            if (this.currentAction === 'generate' && !description) {
                this.showResponseError('لطفاً توضیح کد مورد نظر را بنویسید');
                $('#code-description').focus();
                return;
            }

            this.setLoading(true);

            $.ajax({
                url:     aisp_vars.ajax_url,
                type:    'POST',
                timeout: 120000,
                data: {
                    action:      'aisp_analyze_code',
                    nonce:       aisp_vars.nonce,
                    code:        code,
                    language:    language,
                    action_type: this.currentAction,
                    description: description,
                },
                success: (res) => {
                    this.setLoading(false);

                    if (res.success) {
                        const response = res.data.response;
                        this.lastResponse = response;

                        // نمایش پاسخ
                        this.showResponse(response);
                        this.updateCredits(res.data.credits_left);

                        // استخراج کد از پاسخ
                        this.extractAndStoreCode(response);

                        // افزودن به تاریخچه
                        this.addToHistory(language, this.currentAction, code, description);

                    } else {
                        this.showResponseError(res.data?.message || 'خطا در پردازش');
                    }
                },
                error: (xhr, status) => {
                    this.setLoading(false);
                    this.showResponseError(
                        status === 'timeout'
                            ? 'زمان انتظار به پایان رسید'
                            : 'خطا در ارتباط با سرور'
                    );
                }
            });
        },

        // ==========================================
        // SHOW RESPONSE
        // ==========================================
        showResponse(markdown) {
            let html = markdown;

            if (typeof marked !== 'undefined') {
                marked.setOptions({ breaks: true, gfm: true });
                html = marked.parse(markdown);
            }

            const $body = $('#ai-response-body');
            $body.html(`<div class="aisp-response-content">${html}</div>`);

            // هایلایت کدها
            $body.find('pre code').each(function() {
                if (typeof hljs !== 'undefined') hljs.highlightElement(this);

                // دکمه کپی
                $(this).parent().css('position', 'relative').prepend(`
                    <button class="aisp-code-copy-btn"
                        onclick="navigator.clipboard.writeText(this.closest('pre').querySelector('code').innerText);
                                 this.textContent='✓';setTimeout(()=>this.textContent='کپی',2000)">
                        کپی
                    </button>`);
            });

            $('#copy-response-btn').show();
            $body[0].scrollTop = 0;
        },

        // ==========================================
        // EXTRACT CODE
        // ==========================================
        extractAndStoreCode(response) {
            const codeMatch = response.match(/```(?:\w+)?\n?([\s\S]*?)```/);
            if (codeMatch && codeMatch[1]) {
                this.lastCode = codeMatch[1].trim();

                const showApply = ['generate', 'fix', 'optimize'].includes(this.currentAction);
                if (showApply) {
                    $('#apply-code-btn').show();
                }
            }
        },

        // ==========================================
        // HISTORY
        // ==========================================
        addToHistory(lang, action, code, description) {
            const $list = $('#sessions-list');
            $list.find('.aisp-sessions-empty').remove();

            const actionLabels = {
                generate: 'تولید', explain: 'توضیح',
                fix: 'رفع باگ', optimize: 'بهینه', review: 'بررسی'
            };

            const title = action === 'generate'
                ? (description.substring(0, 30) || 'کد جدید')
                : `${actionLabels[action]} کد`;

            const $item = $(`
                <div class="aisp-session-item">
                    <span class="aisp-session-badge">${lang}</span>
                    <span class="aisp-session-title">${this.escapeHtml(title)}</span>
                    <span class="aisp-session-date">همین الان</span>
                </div>`);

            $list.prepend($item);

            // کلیک برای بارگذاری
            $item.on('click', () => {
                if (code && this.editor) {
                    this.editor.setValue(code);
                    this.updateEditorStats();
                }
            });
        },

        // ==========================================
        // HELPERS
        // ==========================================
        setLoading(loading) {
            this.isLoading = loading;
            const $btn = $('#run-ai-btn');

            if (loading) {
                $btn.prop('disabled', true);
                $btn.find('.aisp-run-content').hide();
                $btn.find('.aisp-run-loading').show();
                $('#ai-response-body').html(`
                    <div class="aisp-response-placeholder">
                        <div class="aisp-resp-placeholder-icon" style="animation:aisp-float 1s ease-in-out infinite">🤖</div>
                        <p>در حال تحلیل کد...</p>
                    </div>`);
            } else {
                $btn.prop('disabled', false);
                $btn.find('.aisp-run-content').show();
                $btn.find('.aisp-run-loading').hide();
            }
        },

        showResponseError(message) {
            $('#ai-response-body').html(`
                <div class="aisp-response-placeholder">
                    <div class="aisp-resp-placeholder-icon">⚠️</div>
                    <p style="color:#ef4444">${this.escapeHtml(message)}</p>
                </div>`);
        },

        updateCredits(credits) {
            $('#code-credits').text(Number(credits).toLocaleString('fa-IR'));
        },

        escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },
    };

    $(document).ready(() => {
        if ($('#aisp-code-editor').length) AISPCodeEditor.init();
    });

})(jQuery);
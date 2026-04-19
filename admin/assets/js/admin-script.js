/**
 * AI Suite Pro - Admin JavaScript
 */
(function($) {
    'use strict';

    const AISPAdminApp = {

        init() {
            this.initTabs();
            this.initCopyButtons();
            this.initPasswordToggles();
            this.initAPITests();
            this.initUserModal();
            this.initPlanManager();
            this.initManualCleanup();
            this.initSMSProviderSwitch();
            this.initProviderCards();
            this.initSMSPreview();
            this.initPlanNameSync();
        },

        // ==========================================
        // TABS
        // ==========================================
        initTabs() {
            $(document).on('click', '.aisp-tab', function() {
                const tab = $(this).data('tab');
                const container = $(this).closest('.aisp-admin-wrap, .aisp-modal-body');

                container.find('.aisp-tab').removeClass('active');
                container.find('.aisp-tab-content').removeClass('active');

                $(this).addClass('active');
                $(`#tab-${tab}`).addClass('active');
            });
        },

        // ==========================================
        // COPY SHORTCODES
        // ==========================================
        initCopyButtons() {
            $(document).on('click', '.aisp-copy-btn', function() {
                const text = $(this).data('copy');
                navigator.clipboard.writeText(text).then(() => {
                    const btn = $(this);
                    const original = btn.html();
                    btn.html('✓').css('color', '#10b981');
                    setTimeout(() => btn.html(original).css('color', ''), 2000);
                });
            });
        },

        // ==========================================
        // PASSWORD TOGGLE
        // ==========================================
        initPasswordToggles() {
            $(document).on('click', '.aisp-toggle-password', function() {
                const targetId = $(this).data('target');
                const input = $(`#${targetId}`);
                const type = input.attr('type') === 'password' ? 'text' : 'password';
                input.attr('type', type);
                $(this).text(type === 'password' ? '👁' : '🙈');
            });
        },

        // ==========================================
        // API TESTS
        // ==========================================
        initAPITests() {
            // تست GapGPT
            $('#test-gapgpt').on('click', function() {
                const btn = $(this);
                const result = $('#gapgpt-test-result');
                const apiKey = $('#gapgpt_api_key').val();

                if (!apiKey) {
                    result.html('<span style="color:#ef4444"> API Key وارد نشده</span>');
                    return;
                }

                btn.prop('disabled', true).text('در حال تست...');
                result.html('<span style="color:#6b7280">⏳ در حال بررسی...</span>');

                $.post(aisp_admin.ajax_url, {
                    action: 'aisp_admin_test_api',
                    nonce: aisp_admin.nonce,
                    provider: 'gapgpt',
                    api_key: apiKey,
                }, (res) => {
                    btn.prop('disabled', false).text('🧪 تست اتصال');
                    if (res.success) {
                        result.html('<span style="color:#10b981"> ✓ اتصال موفق!</span>');
                    } else {
                        result.html(`<span style="color:#ef4444"> ✗ ${res.data?.message || 'خطا'}</span>`);
                    }
                }).fail(() => {
                    btn.prop('disabled', false).text('🧪 تست اتصال');
                    result.html('<span style="color:#ef4444"> ✗ خطا در ارتباط</span>');
                });
            });

            // تست OpenRouter
            $('#test-openrouter').on('click', function() {
                const btn = $(this);
                const result = $('#openrouter-test-result');
                const apiKey = $('#openrouter_api_key').val();

                if (!apiKey) {
                    result.html('<span style="color:#ef4444"> API Key وارد نشده</span>');
                    return;
                }

                btn.prop('disabled', true).text('در حال تست...');
                result.html('<span style="color:#6b7280">⏳ در حال بررسی...</span>');

                $.post(aisp_admin.ajax_url, {
                    action: 'aisp_admin_test_api',
                    nonce: aisp_admin.nonce,
                    provider: 'openrouter',
                    api_key: apiKey,
                }, (res) => {
                    btn.prop('disabled', false).text('🧪 تست اتصال');
                    if (res.success) {
                        result.html('<span style="color:#10b981"> ✓ اتصال موفق!</span>');
                    } else {
                        result.html(`<span style="color:#ef4444"> ✗ ${res.data?.message || 'خطا'}</span>`);
                    }
                }).fail(() => {
                    btn.prop('disabled', false).text('🧪 تست اتصال');
                    result.html('<span style="color:#ef4444"> ✗ خطا در ارتباط</span>');
                });
            });
        },

        // ==========================================
        // USER CREDIT MODAL
        // ==========================================
        initUserModal() {
            // باز کردن modal
            $(document).on('click', '.aisp-user-credit-btn', function() {
                const userId   = $(this).data('user-id');
                const userName = $(this).data('user-name');
                const credits  = $(this).data('credits');

                $('#modal-user-id').val(userId);
                $('#modal-user-name').text(userName);
                $('#modal-current-credits').text(Number(credits).toLocaleString('fa-IR'));
                $('#modal-credit-amount').val('');
                $('#modal-credit-note').val('');

                $('#user-credit-modal').fadeIn(200);
            });

            // بستن modal
            $(document).on('click', '.aisp-modal-close, .aisp-modal-overlay', function() {
                $('#user-credit-modal').fadeOut(200);
            });

            // فرم modal
            $('#modal-credit-form').on('submit', function(e) {
                e.preventDefault();

                const userId  = $('#modal-user-id').val();
                const amount  = $('#modal-credit-amount').val();
                const note    = $('#modal-credit-note').val();
                const type    = $('input[name="modal_type"]:checked').val();
                const btn     = $(this).find('button[type="submit"]');

                if (!userId || !amount || amount < 1) {
                    alert('لطفاً مقدار کردیت را وارد کنید');
                    return;
                }

                btn.prop('disabled', true).text('در حال ثبت...');

                $.post(aisp_admin.ajax_url, {
                    action: 'aisp_admin_manage_credits',
                    nonce: aisp_admin.nonce,
                    user_id: userId,
                    amount: amount,
                    type: type,
                    note: note,
                }, (res) => {
                    btn.prop('disabled', false).text('اعمال تغییر');
                    if (res.success) {
                        $('#user-credit-modal').fadeOut(200);
                        // آپدیت نمایش
                        $(`.aisp-user-credit-btn[data-user-id="${userId}"]`)
                            .data('credits', res.data.new_balance);
                        alert(`✓ ${res.data.message}`);
                        location.reload();
                    } else {
                        alert(`✗ ${res.data?.message || 'خطا'}`);
                    }
                });
            });
        },

        // ==========================================
        // PLAN MANAGER
        // ==========================================
        initPlanManager() {
            let planIndex = $('#plans-container .aisp-plan-item').length;

            // افزودن پلن جدید
            $('#add-plan-btn').on('click', function() {
                const template = $('#plan-template').html();
                const newPlan  = template.replace(/__INDEX__/g, planIndex);
                $('#plans-container').append(newPlan);
                planIndex++;
            });

            // حذف پلن
            $(document).on('click', '.aisp-remove-plan', function() {
                if (confirm('آیا مطمئن هستید؟ این پلن حذف خواهد شد.')) {
                    $(this).closest('.aisp-plan-item').fadeOut(200, function() {
                        $(this).remove();
                    });
                }
            });

            // آپدیت عنوان
            $(document).on('input', '.aisp-plan-name-input', function() {
                const name = $(this).val() || 'پلن جدید';
                $(this).closest('.aisp-plan-item').find('.aisp-plan-title').text(name);
            });
        },

        // ==========================================
        // MANUAL CLEANUP
        // ==========================================
        initManualCleanup() {
            $('#aisp-manual-cleanup').on('click', function() {
                if (!confirm('آیا مطمئن هستید؟ داده‌های قدیمی حذف خواهند شد.')) return;

                const btn = $(this);
                btn.prop('disabled', true).text('در حال پاکسازی...');

                $.post(aisp_admin.ajax_url, {
                    action: 'aisp_admin_manual_cleanup',
                    nonce: aisp_admin.nonce,
                }, (res) => {
                    btn.prop('disabled', false).text('🗑️ پاکسازی دستی');
                    if (res.success) {
                        alert(`✓ ${res.data.message}`);
                    } else {
                        alert('خطا در پاکسازی');
                    }
                });
            });
        },

        // ==========================================
        // SMS PROVIDER SWITCH
        // ==========================================
        initSMSProviderSwitch() {
            $('#sms-provider-select').on('change', function() {
                const provider = $(this).val();
                const isKavenegar = provider === 'kavenegar';
                const hasPassword = ['melipayamak', 'farapayamak'].includes(provider);

                $('#kavenegar-template-field').toggle(isKavenegar);
                $('#sms-password-field').toggle(hasPassword || isKavenegar);
                $('#sms-settings-card').toggle(provider !== 'none');
            }).trigger('change');
        },

        // ==========================================
        // PROVIDER CARDS
        // ==========================================
        initProviderCards() {
            $(document).on('change', 'input[name="api_provider"]', function() {
                $('.aisp-provider-card').removeClass('selected');
                $(this).closest('.aisp-provider-card').addClass('selected');
            });
        },

        // ==========================================
        // SMS PREVIEW
        // ==========================================
        initSMSPreview() {
            $('input[name="msg_otp_text"]').on('input', function() {
                const text = $(this).val().replace('{otp}', '123456');
                $('#sms-preview').text(text);
            });
        },

        // ==========================================
        // PLAN NAME SYNC
        // ==========================================
        initPlanNameSync() {
            // همگام‌سازی نام پلن با هدر
            $(document).on('input', 'input[name$="[name]"]', function() {
                const name = $(this).val() || 'پلن جدید';
                $(this).closest('.aisp-plan-item').find('.aisp-plan-title').text(name);
            });
        },
    };

    // اجرا پس از لود
    $(document).ready(() => AISPAdminApp.init());

})(jQuery);
<?php
if (!defined('ABSPATH')) exit;

$db      = AISP_Database::get_instance();
$search  = sanitize_text_field($_GET['search'] ?? '');
$page    = max(1, (int)($_GET['paged'] ?? 1));
$per_page= 20;
$offset  = ($page - 1) * $per_page;
$users   = $db->get_users_list($per_page, $offset, $search);

global $wpdb;
$total = (int)$wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}aisp_user_meta`");
$total_pages = ceil($total / $per_page);
?>

<div class="aisp-admin-wrap" dir="rtl">

    <?php AISP_Admin::render_page_header('مدیریت کاربران', 'لیست کاربران و وضعیت اشتراک', '👥'); ?>

    <!-- جستجو -->
    <div class="aisp-table-toolbar">
        <form method="get" class="aisp-search-form">
            <input type="hidden" name="page" value="aisp-users">
            <div class="aisp-search-wrap">
                <input type="text" name="search" value="<?php echo esc_attr($search); ?>"
                       placeholder="جستجو با موبایل، ایمیل یا نام..." class="aisp-input">
                <button type="submit" class="aisp-btn aisp-btn-primary">🔍 جستجو</button>
                <?php if ($search): ?>
                <a href="<?php echo admin_url('admin.php?page=aisp-users'); ?>"
                   class="aisp-btn aisp-btn-outline">✕ پاک کردن</a>
                <?php endif; ?>
            </div>
        </form>
        <div class="aisp-table-stats">
            <span>مجموع: <strong><?php echo number_format($total); ?></strong> کاربر</span>
        </div>
    </div>

    <!-- جدول -->
    <div class="aisp-card">
        <div class="aisp-table-wrapper">
            <table class="aisp-table">
                <thead>
                    <tr>
                        <th>کاربر</th>
                        <th>موبایل</th>
                        <th>پلن</th>
                        <th>انقضا</th>
                        <th>کردیت</th>
                        <th>تاریخ ثبت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="aisp-empty-row">
                            <div class="aisp-empty-state">
                                <span>👥</span>
                                <p>کاربری یافت نشد</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($users as $user):
                        $has_plan    = !empty($user->plan_expires) && strtotime($user->plan_expires) > time();
                        $plan_expired= !empty($user->plan_expires) && strtotime($user->plan_expires) <= time();
                        $credits     = (int)$user->credits_remaining;
                    ?>
                    <tr>
                        <td>
                            <div class="aisp-user-cell">
                                <?php echo get_avatar($user->user_id, 32, '', '', ['class' => 'aisp-avatar']); ?>
                                <div>
                                    <strong><?php echo esc_html($user->display_name ?: 'کاربر'); ?></strong>
                                    <small><?php echo esc_html($user->user_email); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <code dir="ltr"><?php echo esc_html($user->mobile); ?></code>
                        </td>
                        <td>
                            <?php if ($has_plan): ?>
                                <span class="aisp-badge success"><?php echo esc_html($user->plan_name ?: 'فعال'); ?></span>
                            <?php elseif ($plan_expired): ?>
                                <span class="aisp-badge warning">منقضی</span>
                            <?php else: ?>
                                <span class="aisp-badge default">ندارد</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $user->plan_expires
                                ? '<span dir="ltr">' . esc_html(date('Y/m/d', strtotime($user->plan_expires))) . '</span>'
                                : '—'; ?>
                        </td>
                        <td>
                            <div class="aisp-credits-cell">
                                <strong class="<?php echo $credits < 50 ? 'text-danger' : ''; ?>">
                                    <?php echo number_format($credits); ?>
                                </strong>
                                <small>کردیت</small>
                            </div>
                        </td>
                        <td>
                            <span dir="ltr"><?php echo esc_html(date('Y/m/d', strtotime($user->created_at))); ?></span>
                        </td>
                        <td>
                            <div class="aisp-table-actions">
                                <button class="aisp-btn-icon aisp-user-credit-btn"
                                        data-user-id="<?php echo $user->user_id; ?>"
                                        data-user-name="<?php echo esc_attr($user->display_name ?: $user->mobile); ?>"
                                        data-credits="<?php echo $credits; ?>"
                                        title="مدیریت کردیت">
                                    💳
                                </button>
                                <a href="<?php echo admin_url('user-edit.php?user_id=' . $user->user_id); ?>"
                                   class="aisp-btn-icon" title="ویرایش کاربر">
                                    ✏️
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="aisp-pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="<?php echo admin_url("admin.php?page=aisp-users&paged={$i}" . ($search ? "&search={$search}" : '')); ?>"
               class="aisp-page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal مدیریت کردیت -->
    <div class="aisp-modal" id="user-credit-modal" style="display:none">
        <div class="aisp-modal-overlay"></div>
        <div class="aisp-modal-content">
            <div class="aisp-modal-header">
                <h3>💳 مدیریت کردیت - <span id="modal-user-name"></span></h3>
                <button class="aisp-modal-close">✕</button>
            </div>
            <div class="aisp-modal-body">
                <div class="aisp-current-credits-display">
                    کردیت فعلی: <strong id="modal-current-credits">0</strong>
                </div>
                <form id="modal-credit-form">
                    <input type="hidden" id="modal-user-id" name="user_id">
                    <div class="aisp-radio-group">
                        <label class="aisp-radio-label">
                            <input type="radio" name="modal_type" value="add" checked>
                            <span class="aisp-radio-btn add">➕ افزودن</span>
                        </label>
                        <label class="aisp-radio-label">
                            <input type="radio" name="modal_type" value="deduct">
                            <span class="aisp-radio-btn deduct">➖ کسر</span>
                        </label>
                    </div>
                    <div class="aisp-form-group">
                        <label>مقدار</label>
                        <input type="number" id="modal-credit-amount" min="1"
                               placeholder="مثال: 500" class="aisp-input">
                    </div>
                    <div class="aisp-form-group">
                        <label>توضیح</label>
                        <input type="text" id="modal-credit-note"
                               placeholder="دلیل تغییر..." class="aisp-input">
                    </div>
                    <button type="submit" class="aisp-btn aisp-btn-primary aisp-btn-full">
                        اعمال تغییر
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
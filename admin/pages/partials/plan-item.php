<?php if (!defined('ABSPATH')) exit; ?>

<div class="aisp-plan-item" data-index="<?php echo $index; ?>">
    <div class="aisp-plan-item-header">
        <div class="aisp-plan-color-picker">
            <input type="color" name="plans[<?php echo $index; ?>][color]"
                   value="<?php echo esc_attr($plan['color'] ?? '#6366f1'); ?>"
                   class="aisp-color-input">
        </div>
        <h3 class="aisp-plan-title">
            <?php echo !empty($plan['name']) ? esc_html($plan['name']) : 'پلن جدید'; ?>
        </h3>
        <button type="button" class="aisp-btn-icon aisp-remove-plan" title="حذف پلن">🗑️</button>
    </div>

    <div class="aisp-plan-item-body">
        <div class="aisp-form-row cols-3">
            <div class="aisp-form-group">
                <label>نام پلن</label>
                <input type="text" name="plans[<?php echo $index; ?>][name]"
                       value="<?php echo esc_attr($plan['name'] ?? ''); ?>"
                       class="aisp-input aisp-plan-name-input"
                       placeholder="مثال: طلایی">
            </div>
            <div class="aisp-form-group">
                <label>Slug (انگلیسی)</label>
                <input type="text" name="plans[<?php echo $index; ?>][slug]"
                       value="<?php echo esc_attr($plan['slug'] ?? ''); ?>"
                       class="aisp-input" placeholder="gold" dir="ltr">
            </div>
            <div class="aisp-form-group">
                <label>محصول ووکامرس (ID)</label>
                <select name="plans[<?php echo $index; ?>][woo_product_id]"
                        class="aisp-select">
                    <option value="0">انتخاب محصول...</option>
                    <?php foreach ($woo_products as $pid => $pname): ?>
                    <option value="<?php echo $pid; ?>"
                            <?php selected($plan['woo_product_id'] ?? 0, $pid); ?>>
                        #<?php echo $pid; ?> - <?php echo esc_html($pname); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="aisp-form-row">
            <div class="aisp-form-group">
                <label>تعداد کردیت</label>
                <div class="aisp-input-addon">
                    <input type="number" name="plans[<?php echo $index; ?>][credits]"
                           value="<?php echo (int)($plan['credits'] ?? 0); ?>"
                           min="1" class="aisp-input">
                    <span>کردیت</span>
                </div>
            </div>
            <div class="aisp-form-group">
                <label>قیمت (تومان)</label>
                <div class="aisp-input-addon">
                    <input type="number" name="plans[<?php echo $index; ?>][price]"
                           value="<?php echo (int)($plan['price'] ?? 0); ?>"
                           min="0" class="aisp-input">
                    <span>تومان</span>
                </div>
            </div>
            <div class="aisp-form-group">
                <label>حداکثر GPT سفارشی</label>
                <input type="number" name="plans[<?php echo $index; ?>][max_gpts]"
                       value="<?php echo (int)($plan['max_gpts'] ?? 1); ?>"
                       min="0" class="aisp-input">
            </div>
        </div>

        <div class="aisp-form-row">
            <div class="aisp-form-group">
                <label>دسترسی به ماژول‌ها</label>
                <div class="aisp-checkbox-group">
                    <?php foreach ($all_features as $feat_key => $feat_label): ?>
                    <label class="aisp-checkbox-label">
                        <input type="checkbox"
                               name="plans[<?php echo $index; ?>][features][]"
                               value="<?php echo esc_attr($feat_key); ?>"
                               <?php checked(in_array($feat_key, $plan['features'] ?? [])); ?>>
                        <span><?php echo $feat_label; ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="aisp-form-group">
                <label>مدل‌های AI مجاز</label>
                <div class="aisp-checkbox-group">
                    <?php foreach ($all_models as $model_key => $model_label): ?>
                    <label class="aisp-checkbox-label">
                        <input type="checkbox"
                               name="plans[<?php echo $index; ?>][chat_models][]"
                               value="<?php echo esc_attr($model_key); ?>"
                               <?php checked(in_array($model_key, $plan['chat_models'] ?? [])); ?>>
                        <span><?php echo esc_html($model_label); ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
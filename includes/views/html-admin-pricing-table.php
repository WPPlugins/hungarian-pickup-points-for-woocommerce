<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

//Get saved values
$saved_values = get_option('vp_woo_pont_pricing');
$countries_obj = new WC_Countries();
$countries = $countries_obj->__get('countries');

//Setup conditions
$conditions = array(
	'cart_total' => array(
		'label' => __('Cart Total', 'vp-woo-pont'),
		'options' => array()
	),
	'product_category' => array(
		'label' => __('Product category', 'vp-woo-pont'),
		'options' => array()
	),
	'weight' => array(
		"label" => __('Package weight', 'vp-woo-pont'),
		'options' => array()
	),
	'volume' => array(
		'label' => __('Package volume', 'vp-woo-pont'),
		'options' => array()
	),
);

//Add category options
foreach (get_terms(array('taxonomy' => 'product_cat')) as $category) {
	$conditions['product_category']['options'][$category->term_id] = $category->name;
}

//Apply filters
$conditions = apply_filters('vp_woo_pont_pricing_conditions', $conditions);

//Available pickup points
$pickup_providers = $this->get_available_providers();

?>

<tr valign="top">
	<th scope="row" class="titledesc"><?php echo esc_html( $data['title'] ); ?></th>
	<td class="forminp <?php echo esc_attr( $data['class'] ); ?>">
		<div class="vp-woo-pont-settings-pricings">
			<?php if($saved_values): ?>
				<?php foreach ( $saved_values as $automation_id => $automation ): ?>
					<div class="vp-woo-pont-settings-pricing vp-woo-pont-settings-repeat-item">
						<div class="vp-woo-pont-settings-pricing-title">
							<div class="cost-field">
								<input placeholder="<?php _e('Shipping cost(net)', 'vp-woo-pont'); ?>" type="text" data-name="vp_woo_pont_pricing[X][cost]" value="<?php echo esc_attr($automation['cost']); ?>">
								<small><?php echo esc_html(get_woocommerce_currency_symbol()); ?></small>
							</div>
							<label class="conditional-toggle">
								<input type="checkbox" data-name="vp_woo_pont_pricing[X][condition_enabled]" <?php checked( $automation['conditional'] ); ?> class="condition" value="yes">
								<span><?php esc_html_e('Conditional logic', 'vp-woo-pont'); ?></span>
							</label>
							<a href="#" class="delete-pricing"><?php _e('delete', 'vp-woo-pont'); ?></a>
						</div>
						<div class="vp-woo-pont-settings-pricing-if" <?php if(!$automation['conditional']): ?>style="display:none"<?php endif; ?>>
							<div class="vp-woo-pont-settings-pricing-if-header">
								<span><?php _e('Apply this pricing, if', 'vp-woo-pont'); ?></span>
								<select data-name="vp_woo_pont_pricing[X][logic]">
									<option value="and" <?php if(isset($automation['logic'])) selected( $automation['logic'], 'and' ); ?>><?php _e('All', 'vp-woo-pont'); ?></option>
									<option value="or" <?php if(isset($automation['logic'])) selected( $automation['logic'], 'or' ); ?>><?php _e('One', 'vp-woo-pont'); ?></option>
								</select>
								<span><?php _e('of the following match', 'vp-woo-pont'); ?></span>
							</div>
							<ul class="vp-woo-pont-settings-pricing-if-options conditions" <?php if(isset($automation['conditions'])): ?>data-options="<?php echo esc_attr(json_encode($automation['conditions'])); ?>"<?php endif; ?>></ul>
						</div>
						<div class="vp-woo-pont-settings-pricing-points">
							<label><?php _e('Apply to the following pickup points:', 'vp-woo-pont'); ?></label>
							<ul>
								<?php foreach ($pickup_providers as $id => $label): ?>
									<li>
										<label>
											<input type="checkbox" data-name="vp_woo_pont_pricing[X][providers][]" <?php checked( in_array($id, $automation['providers']) ); ?> value="<?php echo esc_attr($id); ?>">
											<span><?php echo esc_html($label); ?></span>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<div class="vp-woo-pont-settings-pricing-add">
			<a href="#" class="add"><span class="dashicons dashicons-plus-alt"></span> <span><?php _e('Add new pricing', 'vp-woo-pont'); ?></span></a>
			<a href="#" class="import"><span class="dashicons dashicons-database-import"></span> <span><?php _e('Import', 'vp-woo-pont'); ?></span></a>
			<a href="#" class="export" data-nonce="<?php echo wp_create_nonce( "vp_woo_pont_settings_export" ); ?>"><span class="dashicons dashicons-database-export"></span> <span><?php _e('Export', 'vp-woo-pont'); ?></span></a>
		</div>
		<?php echo $this->get_description_html( $data ); // WPCS: XSS ok. ?>
	</td>
</tr>

<script type="text/html" id="vp_woo_pont_pricing_sample_row">
	<div class="vp-woo-pont-settings-pricing vp-woo-pont-settings-repeat-item">
		<div class="vp-woo-pont-settings-pricing-title">
			<div class="cost-field">
				<input placeholder="<?php _e('Shipping cost(net)', 'vp-woo-pont'); ?>" type="text" data-name="vp_woo_pont_pricing[X][cost]">
				<small><?php echo esc_html(get_woocommerce_currency_symbol()); ?></small>
			</div>
			<label class="conditional-toggle">
				<input type="checkbox" data-name="vp_woo_pont_pricing[X][condition_enabled]" class="condition" value="yes">
				<span><?php esc_html_e('Conditional logic', 'vp-woo-pont'); ?></span>
			</label>
			<a href="#" class="delete-pricing"><?php _e('delete', 'vp-woo-pont'); ?></a>
		</div>
		<div class="vp-woo-pont-settings-pricing-if" style="display:none">
			<div class="vp-woo-pont-settings-pricing-if-header">
				<span><?php _e('Apply this pricing, if', 'vp-woo-pont'); ?></span>
				<select data-name="vp_woo_pont_pricing[X][logic]">
					<option value="and"><?php _e('All', 'vp-woo-pont'); ?></option>
					<option value="or"><?php _e('One', 'vp-woo-pont'); ?></option>
				</select>
				<span><?php _e('of the following match', 'vp-woo-pont'); ?></span>
			</div>
			<ul class="vp-woo-pont-settings-pricing-if-options conditions"></ul>
		</div>
		<div class="vp-woo-pont-settings-pricing-points">
			<label><?php _e('Apply to the following pickup points:', 'vp-woo-pont'); ?></label>
			<ul>
				<?php foreach ($pickup_providers as $id => $label): ?>
					<li>
						<label>
							<input type="checkbox" data-name="vp_woo_pont_pricing[X][providers][]" value="<?php echo esc_attr($id); ?>">
							<span><?php echo esc_html($label); ?></span>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</script>

<script type="text/html" id="vp_woo_pont_pricings_condition_sample_row">
	<li>
		<select class="condition" data-name="vp_woo_pont_pricing[X][conditions][Y][category]">
			<?php foreach ($conditions as $condition_id => $condition): ?>
				<option value="<?php echo esc_attr($condition_id); ?>"><?php echo esc_html($condition['label']); ?></option>
			<?php endforeach; ?>
		</select>
		<select class="comparison" data-name="vp_woo_pont_pricing[X][conditions][Y][comparison]">
			<option value="equal"><?php _e('equal', 'vp-woo-pont'); ?></option>
			<option value="not_equal"><?php _e('not equal', 'vp-woo-pont'); ?></option>
			<option value="greater"><?php _e('greater than', 'vp-woo-pont'); ?></option>
			<option value="less"><?php _e('less than', 'vp-woo-pont'); ?></option>
		</select>
		<?php foreach ($conditions as $condition_id => $condition): ?>
			<?php if($condition['options']): ?>
				<select class="value" data-condition="<?php echo esc_attr($condition_id); ?>" data-name="vp_woo_pont_pricing[X][conditions][Y][<?php echo esc_attr($condition_id); ?>]" <?php if($condition_id != 'payment_method'): ?>disabled="disabled"<?php endif; ?>>
					<?php foreach ($condition['options'] as $option_id => $option_name): ?>
						<option value="<?php echo esc_attr($option_id); ?>"><?php echo esc_html($option_name); ?></option>
					<?php endforeach; ?>
				</select>
			<?php else: ?>
				<input type="text" data-condition="<?php echo esc_attr($condition_id); ?>" data-name="vp_woo_pont_pricing[X][conditions][Y][<?php echo esc_attr($condition_id); ?>]" class="value <?php if($condition_id == 'cart_total'): ?>selected<?php endif; ?>" <?php if($condition_id != 'cart_total'): ?>disabled="disabled"<?php endif; ?>>
			<?php endif; ?>
		<?php endforeach; ?>
		<a href="#" class="add-row"><span class="dashicons dashicons-plus-alt"></span></a>
		<a href="#" class="delete-row"><span class="dashicons dashicons-dismiss"></span></a>
	</li>
</script>

<?php include( dirname( __FILE__ ) . '/html-modal-import.php' ); ?>

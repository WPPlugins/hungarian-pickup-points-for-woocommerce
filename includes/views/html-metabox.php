<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<?php if(false): //TODO: check for api keys for labels ?>

	<a href="<?php echo admin_url( 'admin.php?page=wc-settings&tab=shipping&section=vp_pont' ); ?>" class="vp-woo-pont-metabox-settings">
		<span><?php esc_html_e('To create a label, you must enter the API keys and usernames in the settings','vp-woo-pont'); ?></span>
		<span class="dashicons dashicons-arrow-right-alt2"></span>
	</a>

<?php else: ?>

	<div class="vp-woo-pont-metabox-content" data-order="<?php echo $order->get_id(); ?>" data-nonce="<?php echo wp_create_nonce( "vp_woo_pont_manage" ); ?>">
		<div class="vp-woo-pont-metabox-messages vp-woo-pont-metabox-messages-success" style="display:none;">
			<div class="vp-woo-pont-metabox-messages-content">
				<ul></ul>
				<a href="#"><span class="dashicons dashicons-no-alt"></span></a>
			</div>
		</div>

		<?php
		$provider_id = $order->get_meta('_vp_woo_pont_provider');
		$providers = VP_Woo_Pont_Helpers::get_supported_providers();
		$provider_name = $providers[$provider_id];
		$has_label = $order->get_meta( '_vp_woo_pont_parcel_pdf' );
		$pending = $order->get_meta('_vp_woo_pont_parcel_pending');
		?>

		<ul class="vp-woo-pont-metabox-rows">
			<li class="vp-woo-pont-metabox-rows-data vp-woo-pont-metabox-rows-data-provider show">
				<div class="vp-woo-pont-metabox-rows-data-inside">
					<i class="vp-woo-pont-provider-icon-<?php echo esc_attr($provider_id); ?>"></i>
					<strong><?php echo $provider_name; ?></strong>
					<span><?php echo $order->get_meta('_vp_woo_pont_point_name'); ?></span>
				</div>
			</li>
			<li class="vp-woo-pont-metabox-rows-data vp-woo-pont-metabox-rows-data-remove <?php if(!$has_label && !$pending): ?>show<?php endif; ?>">
				<div class="vp-woo-pont-metabox-rows-data-inside">
					<a href="#" data-trigger-value="<?php esc_attr_e('Remove selected point','vp-woo-pont'); ?>" data-question="<?php echo esc_attr_x('Are you sure?', 'Delete point', 'vp-woo-pont'); ?>" class="delete"><?php esc_html_e('Remove selected point','vp-woo-pont'); ?></a>
				</div>
			</li>
			<li class="vp-woo-pont-metabox-rows-data vp-woo-pont-metabox-rows-data-replace <?php if(!$has_label && !$pending): ?>show<?php endif; ?>">
				<div class="vp-woo-pont-metabox-rows-data-inside">
					<a href="#"><?php esc_html_e('Replace selected point','vp-woo-pont'); ?></a>
				</div>
			</li>
			<?php /*
			<li class="vp-woo-pont-metabox-rows-link vp-woo-pont-metabox-rows-link-pdf <?php if($has_label || $pending): ?>show<?php endif; ?> <?php if($pending): ?>pending<?php endif; ?>">
				<a target="_blank" href="<?php echo $this->generate_download_link($order); ?>">
					<span><?php esc_html_e('Shipping label'); ?></span>
					<strong><?php echo esc_html($order->get_meta('_vp_woo_pont_parcel_id')); ?></strong>
				</a>
				<small class="pending-download"><?php _e('The PDF is being downloaded', 'wc-billingo-plus'); ?><i>.</i><i>.</i><i>.</i></small>
			</li>
			<li class="vp-woo-pont-metabox-rows-data vp-woo-pont-metabox-rows-link-tracking <?php if($has_label): ?>show<?php endif; ?>">
				<div class="vp-woo-pont-metabox-rows-data-inside">
					<span><?php esc_html_e('Tracking number'); ?></span>
					<strong><?php echo esc_html($order->get_meta('_vp_woo_pont_parcel_number')); ?></strong>
				</div>
			</li>
			<li class="vp-woo-pont-metabox-rows-data vp-woo-pont-metabox-rows-data-void <?php if($has_label): ?>show<?php endif; ?>">
				<div class="vp-woo-pont-metabox-rows-data-inside">
					<a href="#" data-trigger-value="<?php esc_attr_e('Delete label','vp-woo-pont'); ?>" data-question="<?php echo esc_attr_x('Are you sure?', 'Delete label', 'vp-woo-pont'); ?>" class="delete"><?php esc_html_e('Delete label','vp-woo-pont'); ?></a>
				</div>
			</li>
		</ul>
		<div class="vp-woo-pont-metabox-generate <?php if(!$has_label): ?>show<?php endif; ?>">
			<div class="vp-woo-pont-metabox-generate-buttons">
				<a href="#" id="vp_woo_pont_label_generate" class="button button-primary" target="_blank" data-question="<?php echo esc_attr_x('Are you sure?', 'Generate label', 'vp-woo-pont'); ?>">
					<?php esc_html_e('Generate label','vp-woo-pont'); ?>
				</a>
			</div>
		</div>
		*/ ?>
	</div>

<?php endif; ?>

<?php include( dirname( __FILE__ ) . '/html-modal-replace-point.php' ); ?>

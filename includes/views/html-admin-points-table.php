<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

//Get saved values
$saved_values = get_option('vp_woo_pont_points');
$providers = VP_Woo_Pont_Helpers::get_supported_providers();

//Get last update date
$points_updated = WC()->queue()->search(
	array(
		'status'   => 'complete',
		'group'    => 'vp_woo_pont',
		'per_page' => 1,
		'order' => 'DESC'
	)
);

?>

<tr valign="top">
	<th scope="row" class="titledesc"><?php echo esc_html( $data['title'] ); ?></th>
	<td class="forminp <?php echo esc_attr( $data['class'] ); ?>">
		<div class="vp-woo-pont-settings-points">
			<div class="vp-woo-pont-settings-points-header">
				<?php /*
				<div class="vp-woo-pont-settings-points-header-search">
					<span class="dashicons dashicons-search"></span>
					<input type="text" id="vp-woo-pont-settings-points-search" placeholder="Search for a pickup point">
				</div>
				*/ ?>
				<a href="#" class="add">
					<span class="dashicons dashicons-plus-alt"></span>
					<span><?php _e('Add custom pickup point', 'vp-woo-pont'); ?></span>
				</a>
			</div>
		</div>
		<div class="vp-woo-pont-settings-points-list">
			<?php if($saved_values): ?>
				<?php foreach ($saved_values as $key => $point): ?>
					<div class="vp-woo-pont-settings-point">
						<div class="vp-woo-pont-settings-point-header">
							<div class="title">
								<span class="dashicons dashicons-arrow-up"></span>
								<span class="point-value-title"><?php echo esc_html($providers[$point['provider']]); ?>: <?php echo esc_html($point['name']); ?> #<?php echo esc_html($point['id']); ?></span>
							</div>
							<a href="#" class="delete-point"><?php _e('delete', 'vp-woo-pont'); ?></a>
						</div>
						<ul class="vp-woo-pont-settings-point-options">
							<li>
								<label>Egyedi azonosító</label>
								<input type="text" class="point-value-id" data-name="vp_woo_pont_points[X][id]" value="<?php echo esc_attr($point['id']); ?>" <?php if($point['provider'] != 'custom'): ?>readonly<?php endif; ?>>
								<input type="hidden" class="point-value-provider" data-name="vp_woo_pont_points[X][provider]" value="<?php echo esc_attr($point['provider']); ?>">
							</li>
							<li>
								<label>Átvevőhely neve</label>
								<input type="text" class="point-value-name" data-name="vp_woo_pont_points[X][name]" value="<?php echo esc_attr($point['name']); ?>">
							</li>
							<li class="coordinates">
								<label>Koordináták</label>
								<div class="field">
									<span class="dashicons dashicons-location"></span>
									<input type="text" class="point-value-coordinates" data-name="vp_woo_pont_points[X][coordinates]" value="<?php echo esc_attr($point['lat']); ?>;<?php echo esc_attr($point['lon']); ?>">
								</div>
							</li>
							<li>
								<label>Irányítószám</label>
								<input type="text" class="point-value-zip" data-name="vp_woo_pont_points[X][zip]" value="<?php echo esc_attr($point['zip']); ?>">
							</li>
							<li>
								<label>Cím</label>
								<input type="text" class="point-value-addr" data-name="vp_woo_pont_points[X][addr]" value="<?php echo esc_attr($point['addr']); ?>">
							</li>
							<li>
								<label>Város</label>
								<input type="text" class="point-value-city" data-name="vp_woo_pont_points[X][city]" value="<?php echo esc_attr($point['city']); ?>">
							</li>
							<li class="note">
								<label>Megjegyzés</label>
								<textarea class="point-value-comment" data-name="vp_woo_pont_points[X][comment]"><?php echo esc_textarea($point['comment']); ?></textarea>
							</li>
							<li class="hide">
								<label>
									<input type="checkbox" class="point-value-hidden" data-name="vp_woo_pont_points[X][hidden]" <?php checked( $point['hidden'] ); ?>>
									<span>Átvevőhely elrejtése</span>
								</label>
							</li>
						</ul>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php /*
		<p class="description">
			<?php if($points_updated && count($points_updated) > 0): ?>
				<strong><?php _e('Last updated:', 'vp-woo-pont'); ?></strong> <?php echo esc_html(current($points_updated)->get_schedule()->get_date()->format( 'Y-m-d H:i:s O' )); ?></strong><br>
			<?php endif; ?>
			<?php _e('Search for a pickup point and you can modify the info or you can hide it as an option fromt he frontend. You can also add your own pickup points. The list is refreshed automatically daily, but any customization will not be lost.', 'vp-woo-poont'); ?>
		</p>
		*/ ?>
		<?php echo $this->get_description_html( $data ); // WPCS: XSS ok. ?>
	</td>
</tr>

<script type="text/html" id="vp_woo_pont_point_sample_row">
	<div class="vp-woo-pont-settings-point">
		<div class="vp-woo-pont-settings-point-header">
			<div class="title">
				<span class="dashicons dashicons-arrow-up"></span>
				<span class="point-value-title"></span>
			</div>
			<a href="#" class="delete-point"><?php _e('delete', 'vp-woo-pont'); ?></a>
		</div>
		<ul class="vp-woo-pont-settings-point-options">
			<li>
				<label>Egyedi azonosító</label>
				<input type="text" class="point-value-id" data-name="vp_woo_pont_points[X][id]">
				<input type="hidden" class="point-value-provider" data-name="vp_woo_pont_points[X][provider]">
			</li>
			<li>
				<label>Átvevőhely neve</label>
				<input type="text" class="point-value-name" data-name="vp_woo_pont_points[X][name]">
			</li>
			<li class="coordinates">
				<label>Koordináták</label>
				<div class="field">
					<span class="dashicons dashicons-location"></span>
					<input type="text" class="point-value-coordinates" data-name="vp_woo_pont_points[X][coordinates]">
				</div>
			</li>
			<li>
				<label>Irányítószám</label>
				<input type="text" class="point-value-zip" data-name="vp_woo_pont_points[X][zip]">
			</li>
			<li>
				<label>Cím</label>
				<input type="text" class="point-value-addr" data-name="vp_woo_pont_points[X][addr]">
			</li>
			<li>
				<label>Város</label>
				<input type="text" class="point-value-city" data-name="vp_woo_pont_points[X][city]">
			</li>
			<li class="note">
				<label>Megjegyzés</label>
				<textarea class="point-value-comment" data-name="vp_woo_pont_points[X][comment]"></textarea>
			</li>
			<li class="hide">
				<label>
					<input type="checkbox" class="point-value-hidden" data-name="vp_woo_pont_points[X][hidden]">
					<span>Átvevőhely elrejtése</span>
				</label>
			</li>
		</ul>
	</div>
</script>

<?php include( dirname( __FILE__ ) . '/html-modal-coordinates.php' ); ?>

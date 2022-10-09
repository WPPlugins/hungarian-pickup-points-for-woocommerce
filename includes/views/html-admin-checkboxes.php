<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$saved_values = get_option('vp_woo_pont_'.$key);

//Backward compat
if(!$saved_values) {
	$saved_values = $data['default'];
}

?>

<tr valign="top">
	<th scope="row" class="titledesc"><?php echo esc_html($data['title']); ?></th>
	<td class="forminp <?php echo esc_attr( $data['class'] ); ?>">

		<ul class="vp-woo-pont-settings-checkbox-group vp-woo-pont-settings-checkbox-group-<?php echo esc_attr($key); ?>">
		<?php foreach ($data['options'] as $option_id => $option): ?>
			<li class="vp-woo-pont-settings-checkbox-<?php echo esc_attr($key); ?>-<?php echo esc_attr($option_id); ?>">
				<label>
					<input <?php disabled( $data['disabled'] ); ?> type="checkbox" name="vp_woo_pont_<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($option_id); ?>" <?php checked(in_array($option_id, $saved_values)); ?>  />
					<i class="vp-woo-pont-provider-icon-<?php echo esc_attr($option_id); ?>"></i>
					<?php echo esc_html($option); ?>
				</label>
			</li>
		<?php endforeach; ?>
		</ul>

		<p class="description"><?php echo esc_html($data['description']); ?></p>
	</td>
</tr>

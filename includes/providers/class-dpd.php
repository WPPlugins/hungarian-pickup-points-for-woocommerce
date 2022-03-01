<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VP_Woo_Pont_DPD {
	protected $api_url = 'https://weblabel.dpd.hu/dpd_wow/';
	protected $username = '';
	protected $password = '';

	public function __construct() {
		$this->username = VP_Woo_Pont_Helpers::get_option('dpd_username');
		$this->password = VP_Woo_Pont_Helpers::get_option('dpd_password');

		//Load settings
		add_filter('vp_woo_pont_global_settings', array($this, 'get_settings'));

	}

	public function get_settings($settings) {
		$dpd_settings = array(
			'section_dpd' => array(
				'title' => __( 'DPD settings', 'vp-woo-pont' ),
				'type' => 'vp_woo_pont_settings_title',
				'description' => __( 'Settings related to the DPD provider.', 'vp-woo-pont' ),
			),
			'dpd_username' => array(
				'title' => __('Weblabel Username', 'vp-woo-pont'),
				'type' => 'text',
				'description' => __("Enter your DPD account's Weblabel username.", 'vp-woo-pont')
			),
			'dpd_password' => array(
				'title' => __('Weblabel Password', 'vp-woo-pont'),
				'type' => 'text',
				'description' => __("Enter your DPD account's Weblabel password.", 'vp-woo-pont')
			),
			'dpd_package_contents' => array(
				'title' => __('Package contents text', 'vp-woo-pont'),
				'type' => 'textarea',
				'description' => __('You can use the following shortcodes: {order_number}, {order_items}, {customer_note}', 'vp-woo-pont')
			),

		);

		return $settings+$dpd_settings;
	}

	public function create_label($data) {

		//Create item
		$comment = VP_Woo_Pont()->labels->get_package_contents_label($data, 'dpd');
		$order = $data['order'];
		$item = array(
			'username' => $this->username,
			'password' => $this->password,
			'name1' => $data['customer']['name'],
			'street' => implode(' ', array($order->get_shipping_address_1(), $order->get_shipping_address_2())),
			'city' => $order->get_shipping_city(),
			'country' => $order->get_shipping_country(),
			'pcode' => $order->get_shipping_postcode(),
			'phone' => $data['customer']['phone'],
			'email' => $data['customer']['email'],
			'remark' => $comment,
			'weight' => wc_get_weight($data['package']['weight'], 'kg'),
			'num_of_parcel' => 1,
			'order_number' => $data['reference_number'],
			'parcel_type' => 'D'
		);

		//If its a point order
		if($data['point_id']) {
			$item['parcelshop_id'] = $data['point_id'];
			$item['parcel_type'] = 'PS';
		}

		//Check for COD
		if($data['package']['cod']) {
			$item['parcel_type'] = 'D-COD';
			$item['parcel_cod_type'] = 'all';
			$item['cod_amount'] = $data['package']['total'];
			if($data['point_id']) {
				$item['parcel_type'] = 'PSCOD';
			}
		}

		//So developers can modify
		$item = apply_filters('vp_woo_pont_dpd_label', $item, $data);

		//Logging
		VP_Woo_Pont()->log_debug_messages($options, 'dpd-create-label');

		//Submit request
		$request = wp_remote_post( $this->api_url.'parcel_import.php', array(
			'body'    => $item,
			'headers'  => array(
				'Content-Type: application/x-www-form-urlencoded'
			),
		));

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Parse response
		$response = wp_remote_retrieve_body( $request );
		$response = json_decode( $response, true );

		//Check for errors
		if($response['status'] == 'err') {
			VP_Woo_Pont()->log_error_messages($response, 'dpd-create-label');
			return new WP_Error( 'dpd_error', $response['errlog'] );
		}

		//Else, it was successful
		$parcel_number = $response['pl_number'][0];

		//Next, generate the PDF label
		$request = wp_remote_post( $this->api_url.'parcel_print.php', array(
			'body'    => array(
				'username' => $this->username,
				'password' => $this->password,
				'parcels' => $parcel_number
			),
			'headers' => array(
				'Content-Type: application/x-www-form-urlencoded'
			),
		));

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Parse response
		$response = wp_remote_retrieve_body( $request );

		//Check if its json, if so, thats an error
		$json = json_decode( $response );
		if($json !== null) {
			return new WP_Error( 'dpd_error', $json['errlog'] );
		}

		//Now we have the PDF as base64, save it
		$pdf = $response;

		//Try to save PDF file
		$pdf_file = VP_Woo_Pont_Labels::get_pdf_file_path('dpd', $data['order_id']);
		VP_Woo_Pont_Labels::save_pdf_file($pdf, $pdf_file);

		//Create response
		$label = array();
		$label['id'] = $parcel_number;
		$label['number'] = $parcel_number;
		$label['pdf'] = $pdf_file['name'];

		//Return file name, package ID, tracking number which will be stored in order meta
		return $label;
	}

	public function void_label($data) {

		//Create request data
		VP_Woo_Pont()->log_debug_messages($data, 'dpd-void-label-request');

		//Submit request
		$request = wp_remote_post( $this->api_url.'parcel_delete.php', array(
			'body'    => array(
				'username' => $this->username,
				'password' => $this->password,
				'parcels' => $options['parcel_number']
			),
			'headers' => array(
				'Content-Type: application/x-www-form-urlencoded'
			),
		));

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Parse response
		$response = wp_remote_retrieve_body( $request );
		$response = json_decode( $response, true );

		//Check for errors
		if($response['status'] == 'err') {
			VP_Woo_Pont()->log_error_messages($response, 'dpd-create-label');
			return new WP_Error( 'dpd_error', $response['errlog'] );
		}

		//Check for success
		$label = array();
		$label['success'] = true;

		VP_Woo_Pont()->log_debug_messages($response, 'dpd-void-label-response');

		return $label;
	}

	//Return tracking link
	public function get_tracking_link($parcel_number, $order = false) {
		return 'https://www.dpdgroup.com/hu/mydpd/my-parcels/track?lang=hu&parcelNumber='.esc_attr($parcel_number);
	}

}

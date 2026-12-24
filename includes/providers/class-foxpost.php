<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VP_Woo_Pont_Foxpost {
	protected $api_url = 'https://webapi.foxpost.hu/api/';
	protected $username = '';
	protected $password = '';
	protected $api_key = '';
	public $package_statuses = array();
	public $package_statuses_tracking = array();

	public function __construct() {
		$this->username = VP_Woo_Pont_Helpers::get_option('foxpost_username');
		$this->password = VP_Woo_Pont_Helpers::get_option('foxpost_password');
		$this->api_key = VP_Woo_Pont_Helpers::get_option('foxpost_api_key');

		//Load settings
		add_filter('vp_woo_pont_carrier_settings_foxpost', array($this, 'get_settings'));

		//Set supported statuses
		$this->package_statuses = array(
			'BACKLOGINFAIL' => 'Csomagodat a célautomata műszaki hibája miatt egyelőre nem tudjuk kézbesíteni, amint a hibát javítottuk, csomagodat behelyezzük.',
			'BACKLOGINFULL' => 'Csomagodat a célautomata túltelítettsége miatt egyelőre nem tudjuk kézbesíteni, amint szabadul fel hely, csomagodat behelyezzük.',
			'BACKTOSENDER' => 'Csomagot a címzett nem vette át, a csomag vissza lett küldve a feladónak.',
			'C2BIN' => 'Csomagot a feladó (eredeti csomag címzettje) visszaküldte, a csomagautomatában elhelyezte.',
			'C2CIN' => 'Csomagod fel lett adva, a csomagautomatában el lett helyezve. A neked címzett (feladott/visszaküldött) csomagot hamarosan kézbesítjük.',
			'COLLECTED' => 'Csomagodat partnerünk átadta részünkre, már úton van a raktárunkba.',
			'COLLECTSENT' => 'Visszaküldött csomagod előkészítettük átadásra.',
			'CREATE' => 'Csomagod létrejött a rendszerünkben, a feladó még nem adta át azt a FOXPOST részére.',
			'DESTROYED' => 'DESTROYED',
			'EMPTYSLOT' => 'Futárunk csomag nélküli üres rekeszt talált.',
			'HDCOURIER' => 'Csomagod kiszállítás alatt van, a házhozszállítást végző partnerünk futára hamarosan kézbesíti.',
			'HDDEPO' => 'Csomagod megérkezett a házhozszállítást végző partnerünk kiszállító depójába.',
			'HDHUBIN' => 'HDHUBIN',
			'HDHUBOUT' => 'Csomagod a házhozszállítást végző partnerünk raktárát elhagyta. Partnerünk a csomagot hamarosan kézbesíti.',
			'HDINTRANSIT' => 'HDINTRANSIT',
			'HDRECEIVE' => 'Csomagod házhozszállítással kézbesítve lett, a címzett átvette.',
			'HDRETURN' => 'Csomagodat a címzett a házhozszállítás során nem vette át (oka: < info_field >), a csomag visszaszállításra került a FoxPost raktárába.',
			'HDSENT' => 'Csomagod beérkezett a FoxPost raktárába, hamarosan átadjuk a házhozszállítást végző partnerünknek.',
			'HDUNDELIVERABLE' => 'Csomagod a házhozszállítás során nem lett átvéve, kézbesítése egyelőre sikertelen (oka: < info_field >).',
			'INWAREHOUSE' => 'Címzett által át nem vett / visszaküldött csomagod visszaszállításra került a FoxPost raktárába.',
			'MISSORT' => 'A csomag nem megfelelő automatára lett szortolva.',
			'MPSIN' => 'MPSIN',
			'OPERIN' => 'Csomagod megérkezett az általad választott (vissza)kézbesítési automatába, most már átveheted!',
			'OPEROUT' => 'Csomagodat futárunk kivette a csomagautomatából.',
			'OVERTIMED' => 'OVERTIMED',
			'OVERTIMEOUT' => 'Csomagod nem került átvételre a tárolási idő alatt, ezért a küldeményt visszaküldjük a feladónak.',
			'PREPAREDFORPD' => 'Csomagodat az automata telítettsége / műszaki hibája miatt személyesen veheted át munkatársunktól. < delivery_date >',
			'PREREDIRECT' => 'PREREDIRECT',
			'RECEIVE' => 'Csomagod (vissza)kézbesítve lett, a címzett/feladó átvette.',
			'REDIRECT' => 'Csomagodat az automata telítettsége / műszaki hibája miatt átírányítottuk egy másik csomagautomatába < destination_apm >',
			'RESENT' => 'Az át nem vett csomagod újraküldésre került.',
			'RETURN' => 'RETURN',
			'RETURNCOURIER' => 'Visszaküldött csomagod a futárunknál van, hamarosan átadja üzleti partnerünk részére.',
			'RETURNDELIVERED' => 'Visszaküldött csomagodat üzleti partnerünk átvette.',
			'RETURNED' => 'Átvevő által visszaküldött csomag.',
			'SLOTCHANGE' => 'SLOTCHANGE',
			'SORTIN' => 'Csomagod beérkezett a FoxPost raktárába. A feladott/visszaküldött csomagot hamarosan kézbesítjük.',
			'SORTOUT' => 'Csomag úton (kiszállítás/visszaszállítás alatt) van az általad választott csomagautomatához.',
			'WBXREDIRECT' => 'WBXREDIRECT',
		);

		//Categorized for tracking page
		$this->package_statuses_tracking = array(
			'shipped' => array('SORTIN', 'OPEROUT', 'SORTOUT', 'C2BIN', 'HDDEPO', 'COLLECTED', 'REDIRECT', 'RESENT', 'PREPAREDFORPD', 'INWAREHOUSE', 'HDSENT'),
			'delivery' => array('OPERIN', 'HDCOURIER'),
			'delivered' => array('RECEIVE', 'COLLECTSENT', 'HDRECEIVE'),
			'errors' => array('BACKLOGINFAIL', 'BACKLOGINFULL', 'MISSORT', 'EMPTYSLOT', 'HDUNDELIVERABLE', 'BACKTOSENDER', 'HDRETURN', 'OVERTIMEOUT', 'RETURNED')
		);

		//Packeta support
		add_filter('vp_woo_pont_get_carrier_from_order', array($this, 'add_packeta_support'), 10, 2);
		add_filter('vp_woo_pont_shipments_table_meta_query', array($this, 'add_delivery_note_packeta_support'), 10, 2);
	}

	public function get_settings($settings) {
		$foxpost_settings = array(
			array(
				'title' => __( 'Foxpost settings', 'vp-woo-pont' ),
				'type' => 'vp_carrier_title',
			),
			array(
				'title' => __('API username', 'vp-woo-pont'),
				'type' => 'text',
				'id' => 'foxpost_username'
			),
			array(
				'title' => __('API password', 'vp-woo-pont'),
				'type' => 'text',
				'id' => 'foxpost_password'
			),
			array(
				'title' => __('API key', 'vp-woo-pont'),
				'type' => 'text',
				'id' => 'foxpost_api_key'
			),
			array(
				'type' => 'select',
				'class' => 'wc-enhanced-select',
				'title' => __( 'Parcel size', 'vp-woo-pont' ),
				'default' => 'XS',
				'options' => array(
					'XS' => __( 'XS', 'vp-woo-pont' ),
					'S' => __( 'S', 'vp-woo-pont' ),
					'M' => __( 'M', 'vp-woo-pont' ),
					'L' => __( 'L', 'vp-woo-pont' ),
					'XL' => __( 'XL', 'vp-woo-pont' ),
				),
				'id' => 'foxpost_parcel_size'
			),
			array(
				'type' => 'select',
				'class' => 'wc-enhanced-select',
				'title' => __( 'Sticker size', 'vp-woo-pont' ),
				'default' => 'A7',
				'options' => array(
					'a7' => __( 'A7', 'vp-woo-pont' ),
					'a5' => __( 'A5', 'vp-woo-pont' ),
					'A6' => __( 'A6 on A4(recommended)', 'vp-woo-pont' ),
					'a6' => __( 'A6', 'vp-woo-pont' ),
					'_85X85' => __( '_85X85', 'vp-woo-pont' )
				),
				'id' => 'foxpost_sticker_size'
			),
			
			array(
				'title' => __('Sender name', 'vp-woo-pont'),
				'type' => 'text',
				'desc' => __( 'If you generate a delivery note, this name will be on it as sender.', 'vp-woo-pont' ),
				'id' => 'foxpost_sender'
			),
			array(
				'title'    => __( 'Packeta Support', 'vp-woo-pont' ),
				'type'     => 'checkbox',
				'desc' => __('Use Foxpost to generate Packeta labels', 'vp-woo-pont'),
				'id' => 'foxpost_packeta_support'
			),
			array(
				'title'    => __( 'External PDF converter', 'vp-woo-pont' ),
				'type'     => 'checkbox',
				'default'  => 'yes',
				'desc' => __('Allow sending Foxpost labels to an external converter service, if the Imagick PHP extension is not available', 'vp-woo-pont').((extension_loaded('imagick') && class_exists('Imagick')) ? '' : '<br><span class="vp-woo-pont-settings-error"><span class="dashicons dashicons-warning"></span> '.__('Imagick is not available on your server, so Foxpost labels are converted with the external service while this is enabled.', 'vp-woo-pont').'</span>'),
				'desc_tip' => __('Foxpost labels need to be converted before they can be merged for bulk printing. This is done with Imagick on your server. If Imagick is not available, the label PDF(including the customer name, address and phone number) is sent to an external Cloudflare Worker service operated by the plugin developer for the conversion. If you disable this, labels are still generated, but bulk printing of Foxpost labels might not work.', 'vp-woo-pont'),
				'id' => 'foxpost_external_pdf_converter'
			),
			array(
				'type' => 'sectionend'
			)
		);

		return $settings+$foxpost_settings;
	}

	public function create_label($data) {

		//Create item
		$comment = VP_Woo_Pont()->labels->get_package_contents_label($data, 'foxpost');
		$item = array(
			'comment' => mb_substr($comment,0,50), //50 character limit
			'deliveryNote' => mb_substr($data['order']->get_customer_note(),0,50),
			'orderId' => $data['order_id'],
			'recipientName' => $data['customer']['name'],
			'recipientPhone' => $data['customer']['phone'],
			'recipientEmail' => $data['customer']['email'],
			'size' => strtolower(VP_Woo_Pont_Helpers::get_option('foxpost_parcel_size', 'XS')),
			'refCode' => $data['reference_number']
		);

		//If its a point order
		if($data['point_id']) {
			$item['destination'] = $data['point_id'];
			$item['sendType'] = 'APM';
		}

		//If its home delivery
		if(!$data['point_id']) {
			$order = $data['order'];
			$item['sendType'] = 'HD';
			$item['recipientAddress'] = implode(' ', array($order->get_shipping_address_1(), $order->get_shipping_address_2()));
			$item['recipientCity'] = $order->get_shipping_city();
			$item['recipientZip'] = $order->get_shipping_postcode();
		}

		//Check for COD
		if($data['package']['cod']) {
			$item['cod'] = round($data['package']['total']);
		}

		//Create request data
		$options = array($item);

		//So developers can modify
		$options = apply_filters('vp_woo_pont_foxpost_label', $options, $data);

		//Logging
		VP_Woo_Pont()->log_debug_messages($options, 'foxpost-create-label');

		//Submit request
		$request = wp_remote_post( $this->api_url.'parcel', array(
			'body'    => json_encode($options),
			'headers' => $this->get_auth_header($data['order']),
			'timeout' => 60
		));

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Parse response
		$response = wp_remote_retrieve_body( $request );
		$response = json_decode( $response, true );
		
		//Check for HTTP errors
		if(wp_remote_retrieve_response_code( $request ) != 201) {
			VP_Woo_Pont()->log_error_messages($response, 'foxpost-create-label');
			if(isset($response['error'])) {
				return new WP_Error( 'foxpost_error_unknown', $response['error'] );
			}
		}

		//Check for errors
		if(!$response['valid']) {
			VP_Woo_Pont()->log_error_messages($response, 'foxpost-create-label');
			$package = $response['parcels'][0];
			$error_messages = array();
			if(isset($package['errors'])) {
				foreach ($package['errors'] as $fault) {
					$error_messages[] = $fault['message'];
					$error_messages[] = $fault['field'];
				}
			}
			return new WP_Error( 'bad_request', implode('; ', $error_messages) );
		}

		//Else, it was successful
		$parcel_number = $response['parcels'][0]['clFoxId'];

		//Allow plugins to hook in
		do_action('vp_woo_pont_after_foxpost_label_created', $response, $data);

		//Next, generate the PDF label
		$label_size = VP_Woo_Pont_Helpers::get_option('foxpost_sticker_size', 'A6');
		if($label_size == 'A6') $label_size = 'a6';
		$request = wp_remote_post( $this->api_url.'label/'.strtoupper($label_size), array(
			'body'    => json_encode(array($parcel_number)),
			'headers' => $this->get_auth_header($data['order'], 'label'),
			'timeout' => 60
		));

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Parse response
		$response = wp_remote_retrieve_body( $request );

		//Check for errors
		if(wp_remote_retrieve_response_code( $request ) != 200) {
			$response = json_decode( $response, true );
			VP_Woo_Pont()->log_error_messages($response, 'foxpost-download-label');
			return new WP_Error( $response['code'], $response['message'] );
		}

		//Now we have the PDF as base64, save it
		$pdf = trim($response);
		$pdf_file = VP_Woo_Pont_Labels::get_pdf_file_path('foxpost', $data['order_id']);
		$imagick_processed = false;
		$needs_convert = apply_filters('vp_woo_pont_convert_foxpost_pdf_for_bulk_printing', true);
		$external_convert_allowed = apply_filters('vp_woo_pont_convert_foxpost_pdf_with_external_service', VP_Woo_Pont_Helpers::get_option('foxpost_external_pdf_converter', 'yes') == 'yes');

		//Convert to PNG(fix for v1.6 PDF parsing issue)
		if (extension_loaded('imagick') && class_exists('Imagick') && $needs_convert && apply_filters('vp_woo_pont_convert_foxpost_pdf_with_imagick', true)) {

			//Use Imagick to convert the PDF to PNG if supported by the hosting
			$imagick_processed = VP_Woo_Pont_Print::pdf_to_png_pdf($pdf);
			if($imagick_processed) {
				$pdf = $imagick_processed;
			}

		} 

		//If not supported, use a cloudflare worker to convert the PDF to a version we can process
		if(!$imagick_processed && $needs_convert && $external_convert_allowed) {

			//If not supported, use a cloudflare worker to convert the PDF to a version we can process
			//Submit the PDF to an external service which returns it as a modified PDF file(base64)
			$cf_worker_response = wp_remote_post('https://vp-woo-pont-foxpost-converter.divine-bird-a050.workers.dev', array(
				'method'    => 'POST',
				'headers'   => array(
					'Content-Type' => 'application/pdf',
				),
				'body'      => $pdf, // $pdf contains the raw PDF content
				'timeout'   => 60,
			));

			// Check for errors
			if (is_wp_error($cf_worker_response)) {
				VP_Woo_Pont()->log_error_messages($cf_worker_response, 'foxpost-external-service');
				return new WP_Error('external_service_error', __('Failed to submit the PDF to the external service.', 'vp-woo-pont'));
			}

			// Parse the response
			$cf_worker_response_body = wp_remote_retrieve_body($cf_worker_response);
			$cf_worker_response_code = wp_remote_retrieve_response_code($cf_worker_response);

			// Check for HTTP errors
			if ($cf_worker_response_code !== 200) {
				VP_Woo_Pont()->log_error_messages($cf_worker_response_body, 'foxpost-external-service');
				return new WP_Error('external_service_error', __('The external service returned an error.', 'vp-woo-pont'));
			}

			// Log only the size, the response is the label itself with the customer's details
			VP_Woo_Pont()->log_debug_messages(array('response_size' => strlen($cf_worker_response_body)), 'foxpost-external-service');

			// Save the modified PDF (if the service returns a modified PDF)
			if (!empty($cf_worker_response_body)) {
				$pdf = base64_decode($cf_worker_response_body);
			}

		}

		//Save the PDF file
		VP_Woo_Pont_Labels::save_pdf_file($pdf, $pdf_file);

		//Crop to A6 portrait if needed
		if(VP_Woo_Pont_Helpers::get_option('foxpost_sticker_size', 'A6') == 'A6') {
			$order = $data['order'];
			$provider = $order->get_meta('_vp_woo_pont_provider');
			$position = false;

			//If provider contains packeta, we need to modify it slightly
			if(strpos($provider, 'packeta') !== false) {
				$position = array(-2, -72);
			}

			$rotated_pdf = VP_Woo_Pont_Print::rotate_to_a6($pdf_file['path'], $position);			
			VP_Woo_Pont_Labels::save_pdf_file($rotated_pdf, $pdf_file);
		}

		//Create response
		$label = array();
		$label['id'] = $parcel_number;
		$label['number'] = $parcel_number;
		$label['pdf'] = $pdf_file['name'];
		$label['needs_closing'] = true;

		//Return file name, package ID, tracking number which will be stored in order meta
		return $label;
	}

	public function void_label($data) {

		//Create request data
		VP_Woo_Pont()->log_debug_messages($data, 'foxpost-void-label-request');

		//So developers can modify
		$options = apply_filters('vp_woo_pont_foxpost_void_label', $data, $data);

		//Submit request
		$request = wp_remote_request( $this->api_url.'parcel/'.$options['parcel_number'], array(
			'method' => 'DELETE',
			'headers' => $this->get_auth_header($data['order']),
		));

		//Continue if error 500
		if(wp_remote_retrieve_response_code( $request ) == 500) {
			$label = array();
			$label['success'] = true;
			return $label;
		}

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Check for API errors
		if(wp_remote_retrieve_response_code( $request ) != 204) {
			$response = wp_remote_retrieve_body( $request );
			$response = json_decode( $response, true );

			//If INVALID_PARCEL_ID, that means it was deleted on foxpost already
			if($response['error'] == 'INVALID_PARCEL_ID' || $response['error'] == 'PARCEL_LAST_STATUS_NOT_CREATED') {
				$label = array();
				$label['success'] = true;
				return $label;
			} else {
				VP_Woo_Pont()->log_error_messages($response, 'foxpost-delete-label');
				if($response && $response['error']) {
					return new WP_Error( 'foxpost_error_'.$response['status'], $response['error'] );
				} else {
					return new WP_Error( 'foxpost_error_unknown', __('Unknown error', 'vp-woo-pont') );
				}
			}
		}

		//Check for success
		$response = wp_remote_retrieve_body( $request );
		$response = json_decode( $response, true );
		$label = array();
		$label['success'] = true;

		VP_Woo_Pont()->log_debug_messages($response, 'foxpost-void-label-response');

		return $label;
	}

	//Return tracking link
	public function get_tracking_link($parcel_number, $order = false) {
		return 'https://foxpost.hu/csomagkovetes/?code='.esc_attr($parcel_number);
	}

	//Function to get tracking informations using API
	public function get_tracking_info($order) {

		//Parcel number
		$parcel_number = $order->get_meta('_vp_woo_pont_parcel_number');

		//Submit request
		$request = wp_remote_request( $this->api_url.'tracking/'.$parcel_number, array(
			'method' => 'GET',
			'headers' => $this->get_auth_header($order),
		));

		VP_Woo_Pont()->log_debug_messages($request, 'foxpost-get-tracking-info');

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Check for API errors
		if(wp_remote_retrieve_response_code( $request ) != 200) {

			//If INVALID_PARCEL_ID, that means it was deleted on foxpost already
			return new WP_Error( 'foxpost_error_unknown', __('Unknown error', 'vp-woo-pont') );

		}

		//Check for success
		$response = wp_remote_retrieve_body( $request );
		$response = json_decode( $response, true );
		$label = array();
		$label['success'] = true;

		//Check if empty response
		if(empty($response)) {
			return new WP_Error( 'foxpost_error_unknown', __('Unknown error', 'vp-woo-pont') );
		}

		//Collect events
		$tracking_info = array();
		foreach ($response['traces'] as $event) {
			$tracking_info[] = array(
				'date' => strtotime($event['statusDate']),
				'event' => $event['status'],
				'label' => $event['shortName'],
				'comment' => $event['longName']
			);
		}

		return $tracking_info;
	}

	public function get_auth_header($order, $type = '') {
		$headers = array(
			'Authorization' => 'Basic ' . base64_encode( $this->username . ':' . $this->password ),
			'Content-Type' => 'application/json',
			'api-key' => $this->api_key
		);

		if($type != 'label') {
			$headers['Accept'] = 'application/json';
		}

		if($type == 'deliveryNote') {
			$headers['Accept'] = 'application/pdf';
		}

		return apply_filters('vp_woo_pont_foxpost_auth_header', $headers, $order);
	}

	public function close_shipments($packages = array(), $orders = array()) {

		//Set package numbers
		$options = array(
			'clFoxCodes' => $packages,
			'sender' => VP_Woo_Pont_Helpers::get_option('foxpost_sender')
		);

		//Submit request
		$request = wp_remote_post( $this->api_url.'label/deliveryNote', array(
			'body'    => json_encode($options),
			'headers' => $this->get_auth_header(false, 'deliveryNote'),
			'timeout' => 60
		));

		//Check for errors
		if(is_wp_error($request)) {
			return $request;
		}

		//Check for API errors
		if(wp_remote_retrieve_response_code( $request ) != 200) {
			return new WP_Error( 'foxpost_error_unknown', __('Unknown error', 'vp-woo-pont') );
		}

		//Parse response
		$pdf = wp_remote_retrieve_body( $request );

		//Try to save PDF file
		$pdf_file = VP_Woo_Pont_Labels::get_pdf_file_path('foxpost-manifest', 0);
		VP_Woo_Pont_Labels::save_pdf_file($pdf, $pdf_file);

		//Return response in unified format
		return array(
			'shipments' => array(),
			'orders' => $orders,
			'pdf' => array(
				'foxpost' => $pdf_file['name']
			)
		);
	}

	public function export_label($data) {
		$order = $data['order'];
		$comment = VP_Woo_Pont()->labels->get_package_contents_label($data, 'foxpost');

		//Setup CSV file
		$csv_row = array();
		$csv_row[0] = $data['customer']['name'];
		$csv_row[1] = $data['customer']['phone'];
		$csv_row[2] = $data['customer']['email'];
		$csv_row[3] = $data['point_id'];
		$csv_row[4] = '';
		$csv_row[5] = '';
		$csv_row[6] = '';
		$csv_row[7] = ($data['package']['cod']) ? round($data['package']['total']) : '';
		$csv_row[8] = strtolower(VP_Woo_Pont_Helpers::get_option('foxpost_parcel_size', 'XS'));
		$csv_row[9] = mb_substr($data['order']->get_customer_note(),0,50);
		$csv_row[10] = substr($comment,0,50);
		$csv_row[11] = '';
		$csv_row[12] = '';
		$csv_row[13] = $data['order_id'];
		$csv_row[14] = $data['reference_number'];

		//For home delivery
		if(!$data['point_id']) {
			$csv_row[4] = $order->get_shipping_city();
			$csv_row[5] = $order->get_shipping_postcode();
			$csv_row[6] = implode(' ', array($order->get_shipping_address_1(), $order->get_shipping_address_2()));
		}

		//Required header
		$header = array("Címzett neve","Címzett telefonszáma","Címzett email címe","Átvételi automata","Település","Irányítószám","Utca, házszám","Utánvételi összeg","Csomag méret","Futár információk","Saját adatok","Címkenyomtatás","Törékeny","Egyedi vonalkód","Referencia kód");

		return array(
			'data' => array($header, $csv_row),
			'separator' => ',',
		);
	}

	//If packeta support is checked, change the provider to foxpost, so it will use the foxpost api instead of packeta
	public function add_packeta_support($provider, $order) {
		if($provider == 'packeta' && VP_Woo_Pont_Helpers::get_option('foxpost_packeta_support', 'no') == 'yes' && $order->get_shipping_country() == 'HU') {
			$provider_type = VP_Woo_Pont_Helpers::get_provider_from_order($order);
			if($provider_type == 'packeta_zbox' || $provider_type == 'packeta_shop' || $provider_type == 'packeta_zpont') {
				return 'foxpost';
			}
		}
		return $provider;
	}

	public function add_delivery_note_packeta_support($query, $provider) {
		if($provider == 'foxpost' && VP_Woo_Pont_Helpers::get_option('foxpost_packeta_support', 'no') == 'yes') {
			$query = array(
				'relation' => 'AND',
				array(
					'key'     => '_vp_woo_pont_closed',
					'value'   => 'no',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => '_vp_woo_pont_provider',
						'value'   => 'foxpost',
						'compare' => 'LIKE',
					),
					array(
						'key'     => '_vp_woo_pont_provider',
						'value'   => 'packeta',
						'compare' => 'LIKE',
					),
				),
			);
		}
		return $query;
	}

}
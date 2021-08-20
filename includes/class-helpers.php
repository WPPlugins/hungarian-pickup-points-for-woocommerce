<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'VP_Woo_Pont_Helpers', false ) ) :

	class VP_Woo_Pont_Helpers {

		//Get options stored
		public static function get_option($key, $default = '') {
			$settings = get_option( 'woocommerce_vp_pont_settings', null );
			$value = $default;

			if($settings && isset($settings[$key]) && !empty($settings[$key])) {
				$value = $settings[$key];
			} else if(get_option($key)) {
				$value = get_option($key);
			}

			return apply_filters('vp_woo_pont_get_option', $value, $key);
		}

		//Helper function to query supported providers
		public static function get_external_provider_groups() {
			return array(
				'foxpost' => __('Foxpost', 'vp-woo-pont'),
				'postapont' => __('Postapont', 'vp-woo-pont'),
				'packeta' => __('Packeta', 'vp-woo-pont'),
				'sprinter' => __('Pick Pack Pont', 'vp-woo-pont'),
				'expressone' => __('Express One', 'vp-woo-pont'),
				'gls' => __('GLS ParcelShop', 'vp-woo-pont'),
			);
		}

		//Helper function to query supported providers
		public static function get_supported_providers() {
			return array(
				'foxpost' => __('Foxpost', 'vp-woo-pont'),
				'postapont_10' => __('Posta', 'vp-woo-pont'),
				'postapont_20' => __('Mol', 'vp-woo-pont'),
				'postapont_30' => __('Csomagautomata', 'vp-woo-pont'),
				'postapont_50' => __('Coop', 'vp-woo-pont'),
				'postapont_70' => __('Mediamarkt', 'vp-woo-pont'),
				'packeta' => __('Packeta', 'vp-woo-pont'),
				'sprinter' => __('Pick Pack Pont', 'vp-woo-pont'),
				'expressone' => __('Express One', 'vp-woo-pont'),
				'gls' => __('GLS ParcelShop', 'vp-woo-pont'),
				'custom' => self::get_option('custom_title', __( 'Store Pickup', 'vp-woo-pont' ))
			);
		}

		//Helper function to get download folder paths and filenames
		public static function get_download_folder($type = 'postapont') {
			$upload_dir = wp_upload_dir( null, false );
			$basedir = $upload_dir['basedir'] . '/vp-woo-pont-db/';
			$baseurl = $upload_dir['baseurl'] . '/vp-woo-pont-db/';
			$random_file_name = substr(md5(rand()),5);
			$json_file_name = implode( '-', array( $type, $random_file_name ) ).'.json';
			return array('name' => $json_file_name, 'dir' => $basedir, 'path' => $basedir.$json_file_name, 'url' => $baseurl);
		}

		//Returns all json file url-s
		public static function get_json_files() {
			$paths = array();

			//Get a download folder for the urls
			$download_folders = self::get_download_folder();

			//Only load enabled providers
			$enabled_providers = self::get_option('vp_woo_pont_enabled_providers', array());

			//Loop through each pont types
			foreach (self::get_external_provider_groups() as $pont_type => $name) {

				//Check if a file name is stored
				$filename = get_option('_vp_woo_pont_file_'.$pont_type);

				//If file nam exists, append to results
				if($filename && (strpos($pont_type, 'postapont') !== false || in_array($pont_type, $enabled_providers))) {
					$paths[] = array(
						'type' => $pont_type,
						'url' => $download_folders['url'].$filename,
						'filename' => $filename
					);
				}

			}

			return $paths;
		}

		public static function get_cart_volume() {
			// Initializing variables
			$volume = $rate = 0;

			// Get the dimetion unit set in Woocommerce
			$dimension_unit = get_option( 'woocommerce_dimension_unit' );

			// Calculate the rate to be applied for volume in m3
			if ( $dimension_unit == 'mm' ) {
				$rate = pow(10, 9);
			} elseif ( $dimension_unit == 'cm' ) {
				$rate = pow(10, 6);
			} elseif ( $dimension_unit == 'm' ) {
				$rate = 1;
			}

			if( $rate == 0 ) return false; // Exit

			// Loop through cart items
			foreach(WC()->cart->get_cart() as $cart_item) {
				// Get an instance of the WC_Product object and cart quantity
				$product = $cart_item['data'];
				$qty     = $cart_item['quantity'];

				// Get product dimensions
				$length = $product->get_length();
				$width  = $product->get_width();
				$height = $product->get_height();

				// Calculations a item level
				if($length && $width && $height) {
					$volume += $length * $width * $height * $qty;
				}
			}

			return $volume / $rate;
		}

		//Calculate shipping costs based on settings
		public static function calculate_shipping_costs() {

			//Get weight
			$cart_weight = WC()->cart->get_cart_contents_weight();

			//Get volume
			$cart_volume = self::get_cart_volume();

			//Get cart total
			$cart_total = WC()->cart->cart_contents_total;

			//Get cart categories
			$cart_categories = array();

			// Loop through all products in the Cart
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
				$terms = get_the_terms ( $cart_item['product_id'], 'product_cat' );
				if($terms) {
					foreach ( $terms as $term ) {
						$cart_categories[] = $term->id;
					}
				}
			}

			//Setup an array to match conditions
			$cart_details = array(
				'cart_total' => $cart_total,
				'product_category' => $cart_categories,
				'weight' => $cart_weight,
				'volume' => $cart_volume
			);

			//Get default cost
			$default_cost = self::get_option('cost', 0);

			//Get available providers
			$enabled_providers = get_option('vp_woo_pont_enabled_providers');

			//Get supported providers for labels
			$supported_providers = self::get_supported_providers();

			//Get custom costs table
			$costs = get_option('vp_woo_pont_pricing');
			if(!$costs) $costs = array();

			//Loop through each cost setup and see if theres a match
			$matched_provider_prices = array();
			foreach ($costs as $cost_id => $cost) {

				//Get the price
				$price = $cost['cost'];

				//Check for conditions if needed
				if($cost['conditional']) {

					//Loop through each condition and see if its a match
					foreach ($cost['conditions'] as $condition_id => $condition) {
						switch ($condition['category']) {
							case 'product_category':
								$comparison = ($condition['comparison'] == 'equal');

								if(in_array($condition['value'], $cart_details['product_category'])) {
									$costs[$cost_id]['conditions'][$condition_id]['match'] = $comparison;
								} else {
									$costs[$cost_id]['conditions'][$condition_id]['match'] = !$comparison;
								}
								break;
							default:
								switch ($condition['comparison']) {
									case 'equal':
										if($condition['value'] == $cart_details[$condition['category']]) {
											$costs[$cost_id]['conditions'][$condition_id]['match'] = true;
										}
										break;
									case 'not_equal':
										if($condition['value'] == $cart_details[$condition['category']]) {
											$costs[$cost_id]['conditions'][$condition_id]['match'] = true;
										}
										break;
									case 'greater':
										if($condition['value'] < $cart_details[$condition['category']]) {
											$costs[$cost_id]['conditions'][$condition_id]['match'] = true;
										}
										break;
									default:
										if($condition['value'] > $cart_details[$condition['category']]) {
											$costs[$cost_id]['conditions'][$condition_id]['match'] = true;
										}
										break;
								}
								break;
						}
					}

					//Count how many matches we have
					$matched = 0;
					foreach ($costs[$cost_id]['conditions'] as $condition) {
						if(isset($condition['match']) && $condition['match']) $matched++;
					}

					//Check if we need to match all or just one
					$condition_is_a_match = false;
					if($cost['logic'] == 'and' && $matched == count($cost['conditions'])) $condition_is_a_match = true;
					if($cost['logic'] == 'or' && $matched > 0) $condition_is_a_match = true;

					//If no match, skip to the next one
					if(!$condition_is_a_match) continue;

				}

				//If its not conditional, or there is a conditiona match, just simply append provider prices
				foreach ($cost['providers'] as $provider) {

					//Make it an array, so if multiple prices are matched, we can later decide which one to use
					if(!isset($matched_provider_prices[$provider])) {
						$matched_provider_prices[$provider] = array();
					}

					//Append to matched prices array grouped by provider
					$matched_provider_prices[$provider][] = $price;

				}

			}

			//Get available providers, and if one is missing from the matched prices, use the default price instead.
			//If theres no default price, that means the specific shipping provider is unavailable
			foreach ($enabled_providers as $enabled_provider) {
				if(!isset($matched_provider_prices[$enabled_provider]) && $default_cost) {
					$matched_provider_prices[$enabled_provider] = array($default_cost);
				}
			}

			//Get info if we need lowest or highest price if theres multiple matches
			$cost_logic = self::get_option('cost_logic', 'low');

			//Loop through options and create a new array with single values, including taxes
			$provider_costs = array();
			foreach ($matched_provider_prices as $provider_id => $costs) {
				$cost = min($costs);
				if($cost_logic != 'low') {
					$cost = max($costs);
				}

				//Calculate taxes
				$tax = WC_Tax::calc_shipping_tax( $cost, WC_Tax::get_shipping_tax_rates() );
				if(!$tax) $tax = array();

				//Calculate taxes too
				$provider_costs[$provider_id] = array(
					'formatted_net' => wc_price($cost),
					'formatted_gross' => wc_price($cost+array_sum($tax)),
					'net' => $cost,
					'tax' => array_sum($tax),
					'label' => $supported_providers[$provider_id]
				);
			}

			return $provider_costs;
		}

		public static function get_shipping_cost() {
			$shipping_cost = array();

			//Get selected point
			$selected_pont = WC()->session->get( 'selected_vp_pont' );

			//If a point is selected, query the prices
			if($selected_pont) {

				//Find the prices
				$shipping_costs = self::calculate_shipping_costs();

				//Find the related provider to the selected point
				$shipping_cost = $shipping_costs[$selected_pont['provider']];

			}

			return $shipping_cost;
		}

	}

endif;

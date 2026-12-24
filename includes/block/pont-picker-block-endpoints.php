<?php
use Automattic\WooCommerce\Blocks\StoreApi\Schemas\CartSchema;
use Automattic\WooCommerce\Blocks\StoreApi\Schemas\CheckoutSchema;

//Extend Store API
class VP_Woo_Pont_Block_Extend_Store_Endpoint {
	//Stores Rest Extending instance.
	private static $extend;

	//Plugin Identifier, unique to each plugin.
	const IDENTIFIER = 'vp-woo-pont-picker';

	//Bootstraps the class and hooks required data.
	public static function init() {
		self::extend_store();
	}

	//Registers the actual data into each endpoint.
	public static function extend_store() {

		woocommerce_store_api_register_endpoint_data([
			'endpoint'        => CartSchema::IDENTIFIER,
			'namespace' 	  => 'vp-woo-pont-picker',
			'schema_callback' => [ 'VP_Woo_Pont_Block_Extend_Store_Endpoint', 'extend_cart_schema' ],
			'schema_type'     => ARRAY_A,
			'data_callback'   => function () {
				$shipping_costs = false;
				$selected_pont = false;
				if(!is_admin()) {
					$shipping_costs = VP_Woo_Pont_Helpers::calculate_shipping_costs();
					$selected_pont = WC()->session->get( 'selected_vp_pont' );
				}

				return [
					'shipping_costs' => $shipping_costs,
					'selected_pont' => $selected_pont
				];
			},
		]);
		
		woocommerce_store_api_register_update_callback([
			'namespace' => 'vp-woo-pont-picker',
			'callback'  => function( $data ) {

				//Runs when a payment method is selected
				if(isset($data['payment_method']) && is_string($data['payment_method'])) {
					WC()->session->set('vp_selected_payment_method', sanitize_text_field($data['payment_method']));
				}

				//Runs when the country is changed in the pickup point block
				if(isset($data['country']) && is_string($data['country'])) {
					$country = sanitize_text_field($data['country']);
					WC()->customer->set_shipping_country($country);
					WC()->customer->set_billing_country($country);
					WC()->customer->save();

					//Reset shipping cost cache so prices recalculate for the new country
					$packages = WC()->cart->get_shipping_packages();
					foreach ($packages as $key => $value) {
						$shipping_session = "shipping_for_package_$key";
						unset(WC()->session->$shipping_session);
					}

					//Clear selected pont since it may not exist in the new country
					WC()->session->set('selected_vp_pont', null);
				}

				//If we need to select a point
				if(isset($data['selected_point']) && is_array($data['selected_point'])) {

					//If ID is empty, we clear the selected point
					if(isset($data['selected_point']['reset'])) {
						WC()->session->set('selected_vp_pont', null);
						return;
					}

					//Get submitted data
					$provider = isset($data['selected_point']['provider']) && is_string($data['selected_point']['provider']) ? sanitize_text_field($data['selected_point']['provider']) : '';
					$provider = str_replace('_custom', '', $provider); //Remove custom suffix if any
					$id = isset($data['selected_point']['id']) && is_scalar($data['selected_point']['id']) ? sanitize_text_field((string) $data['selected_point']['id']) : '';
					$country = isset($data['selected_point']['country']) && is_string($data['selected_point']['country']) ? sanitize_text_field($data['selected_point']['country']) : '';
					$point = false;

					//Get point data
					$point = VP_Woo_Pont()->find_point_info($provider, $id, $country);

					//Points of disabled providers, or providers without a price can't be selected
					if($point && !VP_Woo_Pont_Helpers::is_provider_selectable($point['provider'])) {
						WC()->session->set('selected_vp_pont', null);
						return;
					}

					//Out of order points can't be selected
					if($point && VP_Woo_Pont_Helpers::is_point_out_of_order($point)) {
						WC()->session->set('selected_vp_pont', null);
						return;
					}

					//Check if we have a point found
					if($point) {

						//Reset shipping cost cache
						$packages = WC()->cart->get_shipping_packages();
						foreach ($packages as $key => $value) {
							$shipping_session = "shipping_for_package_$key";
							unset(WC()->session->$shipping_session);
						}

						//Store it in the checkout session. Use session, because it will remember the selected point if the checkout page is reloaded
						WC()->session->set('selected_vp_pont', $point);

						//Allow plugins to hook in
						do_action('vp_woo_pont_point_selected', $point);

					}

				}
			}
		]);
		
	}

	//Register schema into the endpoint.
	public static function extend_cart_schema() {
        return [
            'shipping_costs'   => [
            	'description' => 'Available providers and shipping costs',
                'type'        => 'object',
                'context'     => [ 'view', 'edit' ],
                'readonly'    => true,
				'optional'    => true,
            ],
            'selected_pont'   => [
            	'description' => 'The selected shipping location',
                'type'        => 'object',
                'context'     => [ 'view', 'edit' ],
                'readonly'    => true,
				'optional'    => true,
            ]
        ];
    }

}
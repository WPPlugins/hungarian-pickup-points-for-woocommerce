<?php
defined( 'ABSPATH' ) || exit;

$settings = array(
	'section_general' => array(
		'title' => __( 'General settings', 'vp-woo-pont' ),
		'type' => 'vp_woo_pont_settings_title',
		'description' => __( 'You need to take a look at these option at least to get started.', 'vp-woo-pont' ),
	),
	'title'      => array(
		'title'       => __( 'Method title', 'vp-woo-pont' ),
		'type'        => 'text',
		'description' => __( 'This controls the title which the user sees during checkout.', 'vp-woo-pont' ),
		'default'     => _x( 'Pickup point', 'frontend', 'vp-woo-pont' ),
		'desc_tip'    => true,
	),
	'tax_status' => array(
		'title'   => __( 'Tax status', 'vp-woo-pont' ),
		'type'    => 'select',
		'class'   => 'wc-enhanced-select',
		'default' => 'taxable',
		'options' => array(
			'taxable' => __( 'Taxable', 'vp-woo-pont' ),
			'none'    => _x( 'None', 'Tax status', 'vp-woo-pont' ),
		),
	),
	'enabled_providers' => array(
		'type' => 'vp_woo_pont_settings_checkboxes',
		'title' => __( 'Enabled providers', 'vp-woo-pont' ),
		'options' => $this->get_available_providers(),
		'default' => array('custom', 'foxpost', 'postapont')
	),
	'custom_title'      => array(
		'title'       => __( 'Custom provider name', 'vp-woo-pont' ),
		'type'        => 'text',
		'description' => __( 'If you setup your own pickup points, this will be the name of that category.', 'vp-woo-pont' ),
		'default'     => __( 'Store Pickup', 'vp-woo-pont' ),
		'desc_tip'    => true,
	),
	'cost'       => array(
		'title'             => __( 'Default cost', 'vp-woo-pont' ),
		'type'              => 'text',
		'placeholder'       => '',
		'description'       => __('Enter a default price for this shipping option. You can overwrite this later based on conditional logic.', 'vp-woo-pont'),
		'default'           => '0',
		'desc_tip'          => true,
		'sanitize_callback' => array( $this, 'sanitize_cost' ),
	),
	'detailed_cost' => array(
		'title' => __('Detailed cost', 'vp-woo-pont'),
		'type' => 'vp_woo_pont_settings_pricing_table'
	),
	'cost_logic' => array(
		'title'   => __( 'Multiple cost logic', 'vp-woo-pont' ),
		'type'    => 'select',
		'class'   => 'wc-enhanced-select',
		'default' => 'low',
		'description'       => __('If theres multiple matches for the shipping cost, use the lowest or the highest cost.', 'vp-woo-pont'),
		'options' => array(
			'low' => __( 'Lowest', 'vp-woo-pont' ),
			'high'    => _x( 'Highest', 'Tax status', 'vp-woo-pont' ),
		),
	),
	'points_manager' => array(
		'title' => _x('Pickup points', 'admin', 'vp-woo-pont'),
		'type' => 'vp_woo_pont_settings_points_table',
		'description' => __('You can setup your own pickup points too. Make sure you enter a unique ID(used internally only). These points will show up under the "Custom Provider" name.', 'vp-woo-pont')
	),

	'section_packeta' => array(
		'title' => __( 'Packeta settings', 'vp-woo-pont' ),
		'type' => 'vp_woo_pont_settings_title',
		'description' => __( 'Settings related to the Packeta provider.', 'vp-woo-pont' ),
	),
	'packeta_api_key' => array(
		'title' => __('Packeta API key', 'vp-woo-pont'),
		'type' => 'text',
		'description' => __('Please enter your Packeta API key if you plan to use it. This is required to get an up to date list of pickup points. Sign in into your Packeta account, click on your name top right and you can find the API key there.', 'vp-woo-pont')
	),
	/*
	'packeta_api_password' => array(
		'title' => __('Packeta API password', 'vp-woo-pont'),
		'type' => 'text',
		'description' => __('Please enter your Packeta API password. This is required to generate labels for packages. Sign in into your Packeta account, click on your name top right and you can find the API key password there.', 'vp-woo-pont')
	),
	'packeta_sender' => array(
		'title' => __('Sender ID', 'vp-woo-pont'),
		'type' => 'text',
		'description' => __('Please enter your SenderID. Sign in into your Packeta account and click User Informations / Senders.', 'vp-woo-pont')
	),
	'section_foxpost' => array(
		'title' => __( 'Foxpost settings', 'vp-woo-pont' ),
		'type' => 'vp_woo_pont_settings_title',
		'description' => __( 'Settings related to the Foxpost provider.', 'vp-woo-pont' ),
	),
	'foxpost_username' => array(
		'title' => __('Foxpost e-mail', 'vp-woo-pont'),
		'type' => 'text',
		'description' => __("Enter your Foxpost account's e-mail address.", 'vp-woo-pont')
	),
	'foxpost_webhook_url' => array(
		'title' => __( 'Foxpost Webhook URL', 'wc-szamlazz' ),
		'type' => 'vp_woo_pont_settings_webhook',
		'default' => $this->get_webhook_url('foxpost'),
		'custom_attributes' => array(
			'readonly' => 'readonly'
		),
		'description' => __( 'Your webshop can get notified when a label has been created or when the tracking status changed. Sign in into your Foxpost account and enter this URL on the Settings / Webhook URL field.', 'wc-szamlazz' )
	),
	'foxpost_api_key' => array(
		'title' => __('Foxpost API key', 'vp-woo-pont'),
		'type' => 'text',
		'description' => __('Please enter your Foxpost API key. This is required for to generate a label. Sign in into your Foxpost account, click Settings and enter an API key there. Use the same value in this field.', 'vp-woo-pont')
	),
	*/
);

return $settings;

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VP_Woo_Pont_Foxpost {

	public function create_label($data) {

		$username = '';
		$password = '';


		$response = wp_remote_post( 'https://api.csomagvarazslo.hu/v2/parcel/create-sticker', array(
			'body'    => $data,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( $username . ':' . $password ),
				'Content-Type' => 'application/json',
				'Accept' => 'application/json',
			),
		));


		//Group them into 5, because thats the API limit

		//Loop and generate labels using API calls

			//Save the PDF file locally

			//Return file name, package ID, tracking number which will be stored in order meta

	}

}

<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

//Load PDF API
use iio\libmergepdf\Merger;
use iio\libmergepdf\Driver\TcpdiDriver;
use setasign\Fpdi\PdfParser\StreamReader;

if ( ! class_exists( 'VP_Woo_Pont_Print', false ) ) :

	class VP_Woo_Pont_Print {

		//Constructor
		public static function init() {

			// Not using Jetpack\Constants here as it can run before 'plugin_loaded' is done.
			if ( defined( 'DOING_AJAX' ) && DOING_AJAX
				|| defined( 'DOING_CRON' ) && DOING_CRON
				|| ! is_admin() ) {
				return;
			}

			//Load template based on get parameter
			add_action( 'admin_init', array( __CLASS__, 'load_pdf_file') );

		}
		
		public static function fit_to_a6($pdf) {
			require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';
			$mpdf = new \Mpdf\Mpdf(array('mode' => 'c', 'format' => 'A6', 'orientation' => 'P'));
			$stream = StreamReader::createByString($pdf);
			$mpdf->AddPage();
			$mpdf->setSourceFile($stream);
			$label = $mpdf->ImportPage(1);
			$mpdf->UseTemplate($label, 0, 0);
			return $mpdf->Output('file.pdf', 'S');
		}

		public static function crop_to_a6($pdf) {
			require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';
			$mpdf = new \Mpdf\Mpdf(array('mode' => 'c', 'format' => 'A6', 'orientation' => 'P'));
			$stream = StreamReader::createByString($pdf);
			$pagecount = $mpdf->setSourceFile($stream);
			
			for ($i = 1; $i <= $pagecount; $i++) {
				$mpdf->AddPage();
				$label = $mpdf->ImportPage($i);
				
				// Get the original template size
				$templateSize = $mpdf->getTemplateSize($label);
				
				// Scale by 1.2 (20% larger)
				$scale = 1.2;
				$newWidth = $templateSize['width'] * $scale;
				$newHeight = $templateSize['height'] * $scale;
				
				$mpdf->UseTemplate($label, 2, 2, $newWidth, $newHeight);
			}
			
			return $mpdf->Output('file.pdf', 'S');
		}		
	
		public static function crop_to_a6_two($pdf) {
			require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';
			$mpdf = new \Mpdf\Mpdf(array('mode' => 'c', 'format' => 'A4', 'orientation' => 'P'));
			$stream = StreamReader::createByString($pdf);
			$mpdf->AddPage();
			$mpdf->setSourceFile($stream);
			$mpdf->Rotate(-90);
			$label = $mpdf->ImportPage(1);
			$mpdf->UseTemplate($label, -4, -74);
			return $mpdf->Output('file.pdf', 'S');
		}

		public static function rotate_to_a6($pdf, $position = false) {
			require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';
			$mpdf = new \Mpdf\Mpdf(array('mode' => 'c', 'format' => 'A6', 'orientation' => 'P'));
			$mpdf->AddPage();
			$mpdf->setSourceFile($pdf);
			$mpdf->Rotate(-90);
			$label = $mpdf->ImportPage(1);
			if($position) {
				$mpdf->UseTemplate($label, $position[0], $position[1]);
			} else {
				$mpdf->UseTemplate($label, -10, -74);
			}
			return $mpdf->Output('file.pdf', 'S');
		}

		//Merge PDF files one after another, keeping each page's original size
		public static function merge_pdf_files($files) {
			require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';

			try {
				$merger = new Merger(new TcpdiDriver);
				foreach($files as $file) {
					$merger->addFile($file);
				}
				return $merger->merge();
			} catch (\Exception $e) {
				//TCPDI can't parse some PDFs (for example GLS labels with an empty FlateDecode content stream), so retry with mPDF/FPDI
				$mpdf = new \Mpdf\Mpdf(array('mode' => 'c'));
				foreach($files as $file) {
					$pagecount = $mpdf->setSourceFile($file);
					for ($i = 1; $i <= $pagecount; $i++) {
						$label = $mpdf->ImportPage($i);
						$size = $mpdf->getTemplateSize($label);
						$mpdf->AddPageByArray(array(
							'orientation' => $size['orientation'],
							'sheet-size' => array($size['width'], $size['height']),
						));
						$mpdf->UseTemplate($label, 0, 0, $size['width'], $size['height']);
					}
				}
				return $mpdf->Output('file.pdf', 'S');
			}
		}

		public static function pdf_to_png_pdf($pdf) {
			require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';

			try {

				//Load PDF with Imagick at specified DPI
				$dpi = 200;
				$imagick = new \Imagick();
				$imagick->setResolution($dpi, $dpi);
				$imagick->readImageBlob($pdf); // First page only
				$imagick->setImageFormat('png');

				//Get original dimensions in pixels
				$widthPx = $imagick->getImageWidth();
				$heightPx = $imagick->getImageHeight();

				//Convert pixels to millimeters: mm = pixels * 25.4 / DPI
				$widthMM = $widthPx * 25.4 / $dpi;
				$heightMM = $heightPx * 25.4 / $dpi;

				// Save image temporarily
				$tmp_img = tempnam(sys_get_temp_dir(), 'label_') . '.png';
				$imagick->writeImage($tmp_img);
				$imagick->clear();
				$imagick->destroy();

				//Create a new PDF with the same dimensions
				$mpdf = new \Mpdf\Mpdf([
					'mode' => 'c',
					'format' => [$widthMM, $heightMM],
					'orientation' => 'P',
					'img_dpi' => $dpi,
				]);

				//Add the image to the PDF
				$mpdf->AddPage();
				$mpdf->Image($tmp_img, 0, 0, $widthMM, $heightMM, 'png', '', true, false);

				// Clean up
				wp_delete_file($tmp_img);

				return $mpdf->Output('file.pdf', 'S');
				
			} catch (\ImagickException $e) {
				return false;
			}

		}

		public static function load_pdf_file($orders = false, $output = 'file') {

			//Check for parameters
			if(!$orders && !isset( $_GET['vp_woo_pont_label_pdf'] )) {
				return;
			}

			//Requests from the url: only shop managers can print labels, and the link must have a valid nonce
			if(!$orders) {
				if(!VP_Woo_Pont_Document_Storage::is_shop_manager()) {
					wp_die(esc_html__('You are not allowed to print shipping labels.', 'vp-woo-pont'), '', array('response' => 403));
				}
				$nonce = isset($_GET['_wpnonce']) ? sanitize_key(wp_unslash($_GET['_wpnonce'])) : '';
				if(!wp_verify_nonce($nonce, 'vp_woo_pont_print_label')) {
					wp_die(esc_html__('This print link has expired. Please reload the page and try again.', 'vp-woo-pont'), '', array('response' => 403));
				}
			}

			//Get submitted parameters
			$order_id = $orders;
			$position = 1;
			if(!$orders) {
				$order_id = sanitize_text_field(wp_unslash($_GET['vp_woo_pont_label_pdf']));
				$position = isset($_GET['position']) ? intval($_GET['position']) : 1;
			}

			//Handle single and bulk print
			if(strpos($order_id,',') !== false) {

				//Get ids as an array
				$order_ids = explode(',', $order_id);
				$order_ids = array_map('absint', $order_ids);

				//If we need to zip the files, we need to do it here
				if(isset($_GET['format']) && $_GET['format'] == 'zip') {

					//Create the zip in a private temporary file, not in the current folder(which is publicly accessible)
					if(!function_exists('wp_tempnam')) {
						require_once ABSPATH . 'wp-admin/includes/file.php';
					}
					$zipArchive = new ZipArchive();
					$zip_filename = wp_tempnam('vp-woo-pont-labels.zip');
					if ($zipArchive->open($zip_filename, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
						wp_delete_file($zip_filename);
						wp_die(esc_html__('Unable to create the zip file.', 'vp-woo-pont'));
					}

					//An array of files that we want to add to our zip archive.
					$zip_file_count = 0;
					foreach ( $order_ids as $order_id ) {
						$order = wc_get_order($order_id);
						if($order && VP_Woo_Pont()->labels->is_label_generated($order_id)) {
							$pdf_file = VP_Woo_Pont()->labels->generate_download_link($order, true);
							if($pdf_file && file_exists($pdf_file)) {

								//Add file to zip
								$zipArchive->addFile($pdf_file, basename($pdf_file));
								$zip_file_count++;

							}
						}
					}

					//Finally, close the active archive.
					$zipArchive->close();
					if(!$zip_file_count || !file_exists($zip_filename)) {
						wp_delete_file($zip_filename);
						wp_die(esc_html__('No labels found for the selected orders.', 'vp-woo-pont'), '', array('response' => 404));
					}

					// Set appropriate headers for ZIP file download
					nocache_headers();
					header('Content-Type: application/zip');
					header('Content-Disposition: attachment; filename="labels.zip"');
					header('Content-Length: ' . filesize($zip_filename));

					// Output the ZIP file
					readfile($zip_filename); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams the file to the browser.

					// Delete the ZIP file after sending it to the browser
					wp_delete_file($zip_filename);
					exit();

				}

				//Init mPDF
				require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';

				//Process selected orders, first by grouping them into providers
				$grouped_by_providers = array();
				foreach ( $order_ids as $order_id ) {
					$order = wc_get_order($order_id);
					if($order && VP_Woo_Pont()->labels->is_label_generated($order_id)) {

						//Get provider id
						$provider_id = VP_Woo_Pont_Helpers::get_carrier_from_order($order);
						if(!isset($grouped_by_providers[$provider_id])) $grouped_by_providers[$provider_id] = array();

						//And create a new array, which is order ids grouped by providers
						$pdf_file = VP_Woo_Pont()->labels->generate_download_link($order, true);
						if($pdf_file && file_exists($pdf_file)) {
							$grouped_by_providers[$provider_id][] = $pdf_file;
						}
					}
				}

				//Check if we are using the same size for all providers
				$merge_print = true;
				if(count($grouped_by_providers) > 1) {
					foreach($grouped_by_providers as $provider_id => $pdf_files) {
						$sticker_parameters = VP_Woo_Pont_Helpers::get_pdf_label_positions($provider_id);
						if($sticker_parameters['sticker'] != 'A6') {
							$merge_print = false;
							break;
						}
					}
				}

				//If we only have one type of provider, we can use the layout options to skip a label when printing
				$sticker_parameter = false;
				$provider_breaks = array();
				$page_break_between_providers = false;
				if(apply_filters('vp_woo_pont_print_group_by_providers', $merge_print)) {

					//Get provider type
					$provider = array_key_first($grouped_by_providers);

					//Get sticker positions
					$sticker_parameters = VP_Woo_Pont_Helpers::get_pdf_label_positions($provider);

					//Checks if selected label size supports bulk printing
					if($sticker_parameters['format']) {
						$sticker_parameter = $sticker_parameters;
					}

					//Optionally start each provider's labels on a fresh page
					$page_break_between_providers = apply_filters('vp_woo_pont_print_page_break_between_providers', false, array_keys($grouped_by_providers));

					//Reset groups, while remembering at which index each provider's labels start
					$merged_grouped_by_providers = array();
					foreach ($grouped_by_providers as $provider_id => $pdf_files) {
						if(!empty($merged_grouped_by_providers)) $provider_breaks[] = count($merged_grouped_by_providers);
						foreach ($pdf_files as $pdf_file) {
							$merged_grouped_by_providers[] = $pdf_file;
						}
					}
					$grouped_by_providers = $merged_grouped_by_providers;
					
				}
				
				if($sticker_parameter) {

					//Merge onto A4 pages
					require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';
					$mpdf = new \Mpdf\Mpdf(array('mode' => 'c', 'format' => $sticker_parameters['format']));
					$mpdf->AddPage();

					$label_counter = $position;
					$pdf_files = $grouped_by_providers;

					foreach ($pdf_files as $key => $pdf_file) {

						//Start a new page when a different provider's labels begin, unless the current page is still empty
						if($page_break_between_providers && $label_counter != 0 && in_array($key, $provider_breaks, true)) {
							$label_counter = 0;
							$mpdf->AddPage();
						}

						$mpdf->setSourceFile($pdf_file);
						$pagecount = $mpdf->setSourceFile($pdf_file);
				
						for ($i = 1; $i <= $pagecount; $i++) {
							$label_counter++;
							$label = $mpdf->ImportPage($i);
							$mpdf->UseTemplate($label, $sticker_parameter['x'][$label_counter-1], $sticker_parameter['y'][$label_counter-1]);

							//Check if this is the very last label across all files and pages
							$is_last_label = ($key === array_key_last($pdf_files) && $i === $pagecount);
				
							if ($label_counter == $sticker_parameter['sections'] && !$is_last_label) {
								$label_counter = 0;
								$mpdf->AddPage();
							}
						}
					}
				
					if($output == 'file') {
						header("Content-type:application/pdf");
						$mpdf->Output();
						exit();
					} else {
						return $mpdf->Output('file.pdf', 'S');
					}

				} else {

					//Just merge one by one
					require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';

					//Flatten the list of files
					$files_to_merge = array();
					foreach ($grouped_by_providers as $pdf_files) {
						foreach((array) $pdf_files as $pdf_file) {
							$files_to_merge[] = $pdf_file;
						}
					}

					$merged_pdf = self::merge_pdf_files($files_to_merge);

					//If we need to return a file
					if($output == 'file') {
						header("Content-type:application/pdf");
						echo $merged_pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary PDF output.
						exit();
					} else {
						return $merged_pdf;
					}

				}

			} else {

				//Get order details
				$order = wc_get_order($order_id);
				$position_id = $position-1;
				if($position_id < 0) $position_id = 0;
				if(!$order) return;
				$pdf_file = VP_Woo_Pont()->labels->generate_download_link($order, true);
				if(!$pdf_file) return;

				//Get sticker parameters
				$provider_id = VP_Woo_Pont_Helpers::get_carrier_from_order($order);
				$sticker_parameters = VP_Woo_Pont_Helpers::get_pdf_label_positions($provider_id);

				//If we have sticker parameters, we need to modify the label print layout
				if ($sticker_parameters && $sticker_parameters['layout']) {
					require_once plugin_dir_path(__FILE__) . '../vendor/autoload.php';
					$mpdf = new \Mpdf\Mpdf(array('mode' => 'c', 'format' => $sticker_parameters['format']));
					$pagecount = $mpdf->setSourceFile($pdf_file);
				
					$label_counter = $position_id;
				
					for ($i = 1; $i <= $pagecount; $i++) {
						if ($label_counter == 0 || $label_counter % $sticker_parameters['sections'] == 0) {
							if ($label_counter != 0) {
								$mpdf->AddPage();
							}
							$label_counter = 0;
						}
				
						$label = $mpdf->ImportPage($i);
						$mpdf->UseTemplate($label, $sticker_parameters['x'][$label_counter], $sticker_parameters['y'][$label_counter]);
						$label_counter++;
					}
				
					if ($output == 'file') {
						header("Content-type:application/pdf");
						$mpdf->Output();
						exit();
					} else {
						return $mpdf->Output('file.pdf', 'S');
					}
				} else {
					if($output == 'file') {
						//Set headers for PDF return
						header("Content-type:application/pdf");

						//Display PDF file, so it can be printed
						readfile($pdf_file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams the file to the browser.
						exit();
					} else {
						return file_get_contents($pdf_file);
					}
				}

			}
		}

	}

	VP_Woo_Pont_Print::init();

endif;

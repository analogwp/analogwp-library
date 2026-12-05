<?php
/**
 * Custom Elementor Importer <-> Exporter implemention.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Elementor;

use AnalogWP\CustomLibrary\Base;
use AnalogWP\CustomLibrary\Plugin;
use AnalogWP\CustomLibrary\Core\Library_Manager;
use Elementor\DB;
use Elementor\TemplateLibrary\Source_Base;
use Elementor\TemplateLibrary\Source_Local;
use Elementor\Utils;

/**
 * Handles import and export of Custom Library templates.
 */
class Importer_Exporter extends Base {
	/**
	 * Custom Library templates bulk export action name.
	 */
	const BULK_EXPORT_ACTION = 'analog_custom_library_elementor_export_multiple_templates';

	/**
	 * Constructor.
	 */
	public function __construct() {
	}

	/**
	 * Imports image and sets it as the featured image.
	 *
	 * @param string $image_url Image URL for upload.
	 * @param int    $template_id Template ID for which the image is.
	 *
	 * @return \WP_Error|int
	 */
	public function import_featured_image( $image_url, $template_id ) {
		if ( ! $template_id ) {
			return new \WP_Error( 'no_template_id', 'No template id provided.' );
		}

		$post = get_post( $template_id );

		if ( empty( $post->featured_image ) ) {
			// Get the image file from the URL.
			$image_data = file_get_contents( $image_url );
			if ( ! $image_data ) {
				return new \WP_Error( 'failed_downloading', 'Failed downloading image.' );
			}

			// Parse the URL to extract the filename without query parameters.
			$parsed_url = wp_parse_url( $image_url );
			$filename   = basename( $parsed_url['path'] );

			// Ensure unique filename by appending timestamp.
			$upload_dir = wp_upload_dir();
			$filename   = wp_unique_filename( $upload_dir['path'], $filename );

			if ( wp_mkdir_p( $upload_dir['path'] ) ) {
				$file = $upload_dir['path'] . '/' . $filename;
			} else {
				$file = $upload_dir['basedir'] . '/' . $filename;
			}

			// Save the image to the upload directory.
			file_put_contents( $file, $image_data );

			// Prepare the image.
			$wp_filetype   = wp_check_filetype( $filename, null );
			$attachment    = array(
				'post_mime_type' => $wp_filetype['type'],
				'post_title'     => sanitize_file_name( $filename ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			);
			$attachment_id = wp_insert_attachment( $attachment, $file, $template_id );

			if ( ! is_wp_error( $attachment_id ) ) {
				$attachment_data = wp_generate_attachment_metadata( $attachment_id, $file );
				wp_update_attachment_metadata( $attachment_id, $attachment_data );
				set_post_thumbnail( $template_id, $attachment_id );
				return $attachment_id;
			} else {
				$error_message = $attachment_id->get_error_message();
				return new \WP_Error( 'error_uploading', 'Error uploading image: ' . $error_message );
			}
		}

		return new \WP_Error( 'thumb_exists', 'Featured image already exists.' );
	}

	/**
	 * Adds category to template.
	 *
	 * @param array $categories List of categories.
	 * @param int   $template_id Template ID for which the image is.
	 *
	 * @return void
	 */
	private function add_categories_to_elementor_library( $categories, $template_id ) {
		foreach ( $categories as $category ) {
			// Check if the category already exists in the taxonomy.
			$term = term_exists( $category, 'elementor_library_category' );

			// If the category doesn't exist, create it.
			if ( ! $term && ! is_array( $term ) ) {
				$term = wp_insert_term( $category, 'elementor_library_category' );
			}

			// Get the term_id.
			$term_id = is_array( $term ) ? absint( $term['term_id'] ) : $term;

			// Attach the term to a post.
			wp_set_object_terms( $template_id, absint( $term_id ), 'elementor_library_category', true );
		}
	}


	/**
	 * Import templates to Elementor library
	 * and add them to Custom library.
	 *
	 * @since 1.0.0
	 * @last_source Elementor v3.27.3
	 * @access public
	 *
	 * @param string      $name  The file name.
	 * @param string      $path  The file path.
	 * @param Source_Base $local_library The local library source.
	 *
	 * @return \WP_Error|array An array of items on success, 'WP_Error' on failure.
	 */
	public function import_template( $name, $path, Source_Base $local_library ) {
		if ( empty( $path ) ) {
			return new \WP_Error( 'file_error', 'Please upload a file to import' );
		}

		// Enable unfiltered file uploads.
		Plugin::elementor()->uploads_manager->enable_unfiltered_files_upload();

		// Set the Request's state as an Elementor upload request, in order to support unfiltered file uploads.
		Plugin::elementor()->uploads_manager->set_elementor_upload_state( true );

		// Create a way to access private methods of Elementor library instance.
		$reflection = new \ReflectionClass( $local_library );
		$method     = $reflection->getMethod( 'import_single_template' );
		$method->setAccessible( true );

		$items = array();

		// If the import file is a Zip file with potentially multiple JSON files.
		if ( 'zip' === pathinfo( $name, PATHINFO_EXTENSION ) ) {
			$extracted_files = Plugin::elementor()->uploads_manager->extract_and_validate_zip( $path, array( 'json' ) );

			if ( is_wp_error( $extracted_files ) ) {
				// Delete the temporary extraction directory, since it's now not necessary.
				Plugin::elementor()->uploads_manager->remove_file_or_dir( $extracted_files['extraction_directory'] );

				return $extracted_files;
			}

			foreach ( $extracted_files['files'] as $file_path ) {
				// Override private method with reflection class.
				$import_result = $method->invoke( $local_library, $file_path );

				if ( is_wp_error( $import_result ) ) {
					// Delete the temporary extraction directory, since it's now not necessary.
					Plugin::elementor()->uploads_manager->remove_file_or_dir( $extracted_files['extraction_directory'] );

					return $import_result;
				}

				$data        = json_decode( Utils::file_get_contents( $file_path ), true );
				$template_id = is_array( $import_result ) && isset( $import_result['template_id'] ) ? absint( $import_result['template_id'] ) : false;

				// Set thumbnail.
				$thumbnail = $data['thumbnail'];

				if ( $thumbnail && $template_id ) {
					$this->import_featured_image( $thumbnail, $template_id );
				}

				// Set categories.
				$categories = $data['categories'];

				if ( ! empty( $categories ) && is_array( $categories ) && $template_id ) {
					$this->add_categories_to_elementor_library( $categories, $template_id );
				}

				// Take it to custom library.
				Library_Manager::get_instance()->add_template_to_library( $template_id );

				$items[] = $import_result;
			}

			// Delete the temporary extraction directory, since it's now not necessary.
			Plugin::elementor()->uploads_manager->remove_file_or_dir( $extracted_files['extraction_directory'] );
		} else {
			// If the import file is a single JSON file.
			$import_result = $method->invoke( $local_library, $path );

			if ( is_wp_error( $import_result ) ) {
				return $import_result;
			}

			$data        = json_decode( Utils::file_get_contents( $path ), true );
			$template_id = is_array( $import_result ) && isset( $import_result['template_id'] ) ? absint( $import_result['template_id'] ) : false;

			// Set thumbnail.
			$thumbnail = $data['thumbnail'];

			if ( $thumbnail && $template_id ) {
				$this->import_featured_image( $thumbnail, $template_id );
			}

			// Set categories.
			$categories = $data['categories'];

			if ( ! empty( $categories ) && is_array( $categories ) && $template_id ) {
				$this->add_categories_to_elementor_library( $categories, $template_id );
			}

			// Take it to custom library.
			Library_Manager::get_instance()->add_template_to_library( $template_id );

			$items[] = $import_result;
		}

		return $items;
	}

	/**
	 * Prepare template to export.
	 *
	 * Retrieve the relevant template data and return them as an array.
	 *
	 * @since 1.0.0
	 * @access private
	 * @source Elementor v3.27.3
	 *
	 * @param int $template_id The template ID.
	 *
	 * @return \WP_Error|array Exported template data.
	 */
	private function prepare_template_export( $template_id ) {
		$document = Plugin::elementor()->documents->get( $template_id );

		$template_data = $document->get_export_data();

		if ( empty( $template_data['content'] ) ) {
			return new \WP_Error( 'empty_template', 'The template is empty' );
		}

		$export_data = array(
			'content'       => $template_data['content'],
			'page_settings' => $template_data['settings'],
			'version'       => DB::DB_VERSION,
			'title'         => $document->get_main_post()->post_title,
			'type'          => Source_Local::get_template_type( $template_id ),
			'thumbnail'     => get_the_post_thumbnail_url( $template_id ),
			'categories'    => wp_get_object_terms( $template_id, 'elementor_library_category', array( 'fields' => 'names' ) ),
		);

		return array(
			'name'    => 'elementor-' . $template_id . '-' . gmdate( 'Y-m-d' ) . '.json',
			'content' => wp_json_encode( $export_data ),
		);
	}

	/**
	 * Export multiple local templates.
	 *
	 * Export multiple template to a ZIP file.
	 *
	 * @since 1.0.0
	 * @access public
	 * @source Elementor 3.27.3
	 *
	 * @param array $template_ids An array of template IDs.
	 *
	 * @return \WP_Error WordPress error if export failed.
	 */
	public function export_multiple_templates( array $template_ids ) {
		$files = array();

		$wp_upload_dir = wp_upload_dir();

		$temp_path = $wp_upload_dir['basedir'] . '/' . Source_Local::TEMP_FILES_DIR;

		// Create temp path if it doesn't exist.
		wp_mkdir_p( $temp_path );

		// Create all json files.
		foreach ( $template_ids as $template_id ) {
			$file_data = $this->prepare_template_export( $template_id );

			if ( is_wp_error( $file_data ) ) {
				continue;
			}

			$complete_path = $temp_path . '/' . $file_data['name'];

			$put_contents = file_put_contents( $complete_path, $file_data['content'] );

			if ( ! $put_contents ) {
				return new \WP_Error( '404', sprintf( 'Cannot create file "%s".', $file_data['name'] ) );
			}

			$files[] = array(
				'path' => $complete_path,
				'name' => $file_data['name'],
			);
		}

		if ( ! $files ) {
			return new \WP_Error( 'empty_files', 'There are no files to export (probably all the requested templates are empty).' );
		}

		// Create temporary .zip file.
		$zip_archive_filename = 'elementor-templates-' . gmdate( 'Y-m-d' ) . '.zip';

		$zip_archive = new \ZipArchive();

		$zip_complete_path = $temp_path . '/' . $zip_archive_filename;

		$zip_archive->open( $zip_complete_path, \ZipArchive::CREATE );

		foreach ( $files as $file ) {
			$zip_archive->addFile( $file['path'], $file['name'] );
		}

		$zip_archive->close();

		foreach ( $files as $file ) {
			unlink( $file['path'] );
		}

		$this->send_file_headers( $zip_archive_filename, filesize( $zip_complete_path ) );

		@ob_end_flush();

		@readfile( $zip_complete_path );

		unlink( $zip_complete_path );

		die;
	}


	/**
	 * Send file headers.
	 *
	 * Set the file header when export template data to a file.
	 *
	 * @since 1.0.0
	 * @access private
	 * @source Elementor 3.27.3
	 *
	 * @param string $file_name File name.
	 * @param int    $file_size File size.
	 */
	private function send_file_headers( $file_name, $file_size ) {
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename=' . $file_name );
		header( 'Expires: 0' );
		header( 'Cache-Control: must-revalidate' );
		header( 'Pragma: public' );
		header( 'Content-Length: ' . $file_size );
	}
}

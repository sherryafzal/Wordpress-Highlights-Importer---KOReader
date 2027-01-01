<?php
/**
 * Manual import interface.
 *
 * @package KOReader_Highlights
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You are not allowed to import highlights.', 'koreader-import-highlights' ) );
}

$koreader_notice      = '';
$koreader_notice_type = 'error';

if (
	isset( $_SERVER['REQUEST_METHOD'] )
	&& 'POST' === $_SERVER['REQUEST_METHOD']
	&& isset( $_POST['koreader_manual_upload'] )
) {
	check_admin_referer( 'koreader_manual_upload', 'koreader_manual_upload_nonce' );

	$koreader_upload = isset( $_FILES['koreader_json'] ) ? $_FILES['koreader_json'] : null;
	if ( ! is_array( $koreader_upload ) || ! isset( $koreader_upload['error'], $koreader_upload['tmp_name'], $koreader_upload['name'] ) ) {
		$koreader_notice = __( 'Choose a JSON file to upload.', 'koreader-import-highlights' );
	} elseif ( UPLOAD_ERR_OK !== (int) $koreader_upload['error'] ) {
		$koreader_notice = __( 'The file upload failed. Check the file size and try again.', 'koreader-import-highlights' );
	} elseif ( 'json' !== strtolower( pathinfo( sanitize_file_name( wp_unslash( $koreader_upload['name'] ) ), PATHINFO_EXTENSION ) ) ) {
		$koreader_notice = __( 'Please upload a file with a .json extension.', 'koreader-import-highlights' );
	} elseif ( ! is_uploaded_file( $koreader_upload['tmp_name'] ) ) {
		$koreader_notice = __( 'The uploaded file could not be verified.', 'koreader-import-highlights' );
	} else {
		WP_Filesystem();
		global $wp_filesystem;
		$koreader_json = $wp_filesystem->get_contents( $koreader_upload['tmp_name'] );

		if ( false === $koreader_json ) {
			$koreader_notice = __( 'The uploaded file could not be read.', 'koreader-import-highlights' );
		} else {
			$koreader_data = json_decode( $koreader_json, true );
			if ( JSON_ERROR_NONE !== json_last_error() ) {
				$koreader_notice = __( 'The uploaded file does not contain valid JSON.', 'koreader-import-highlights' );
			} elseif ( ! is_array( $koreader_data ) || ! isset( $koreader_data['entries'] ) || ! is_array( $koreader_data['entries'] ) ) {
				$koreader_notice = __( 'The JSON must contain an entries array.', 'koreader-import-highlights' );
			} else {
				$koreader_title   = sanitize_text_field( $koreader_data['title'] ?? __( 'Unknown Book', 'koreader-import-highlights' ) );
				$koreader_author  = isset( $koreader_data['author'] ) && is_scalar( $koreader_data['author'] ) ? sanitize_textarea_field( (string) $koreader_data['author'] ) : '';
				$koreader_content = '' !== $koreader_author
					? '<p><strong>' . esc_html__( 'Author:', 'koreader-import-highlights' ) . '</strong> ' . esc_html( $koreader_author ) . '</p>'
					: '';
				$koreader_count   = 0;

				foreach ( $koreader_data['entries'] as $koreader_entry ) {
					if ( ! is_array( $koreader_entry ) ) {
						continue;
					}

					$koreader_chapter = isset( $koreader_entry['chapter'] ) && is_scalar( $koreader_entry['chapter'] ) ? sanitize_textarea_field( (string) $koreader_entry['chapter'] ) : '';
					$koreader_page    = isset( $koreader_entry['page'] ) && is_scalar( $koreader_entry['page'] ) ? sanitize_textarea_field( (string) $koreader_entry['page'] ) : '';
					$koreader_text    = isset( $koreader_entry['text'] ) && is_scalar( $koreader_entry['text'] ) ? sanitize_textarea_field( (string) $koreader_entry['text'] ) : '';
					$koreader_note    = isset( $koreader_entry['note'] ) && is_scalar( $koreader_entry['note'] ) ? sanitize_textarea_field( (string) $koreader_entry['note'] ) : '';

					if ( '' === $koreader_text ) {
						continue;
					}

					$koreader_content .= '<p>';
					if ( '' !== $koreader_chapter ) {
						$koreader_content .= '<strong>' . esc_html( $koreader_chapter ) . '</strong>';
					}
					if ( '' !== $koreader_page ) {
						$koreader_content .= ( '' !== $koreader_chapter ? ' | ' : '' ) . esc_html__( 'Page', 'koreader-import-highlights' ) . ' ' . esc_html( $koreader_page );
					}
					if ( '' !== $koreader_chapter || '' !== $koreader_page ) {
						$koreader_content .= '<br>';
					}
					$koreader_content .= nl2br( esc_html( $koreader_text ) ) . '</p>';
					if ( '' !== $koreader_note ) {
						$koreader_content .= '<p><em>' . esc_html__( 'Note:', 'koreader-import-highlights' ) . ' ' . nl2br( esc_html( $koreader_note ) ) . '</em></p>';
					}
					++$koreader_count;
				}

				if ( 0 === $koreader_count ) {
					$koreader_notice = __( 'No entries with highlight text were found in the JSON file.', 'koreader-import-highlights' );
				} else {
					$koreader_post_id = wp_insert_post(
						array(
							'post_type'    => 'koreader_highlight',
							'post_title'   => '' !== $koreader_title ? $koreader_title : __( 'Unknown Book', 'koreader-import-highlights' ),
							'post_content' => $koreader_content,
							'post_status'  => 'publish',
						),
						true
					);

					if ( is_wp_error( $koreader_post_id ) ) {
						$koreader_notice = sprintf(
							/* translators: %s: WordPress error message. */
							__( 'WordPress could not create the post: %s', 'koreader-import-highlights' ),
							$koreader_post_id->get_error_message()
						);
					} else {
						$koreader_notice_type = 'success';
						$koreader_notice      = sprintf(
							/* translators: %d: number of highlights. */
							__( 'Imported %d highlights.', 'koreader-import-highlights' ),
							$koreader_count
						);
					}
				}
			}

			if (
				isset( $_SERVER['REQUEST_METHOD'] )
				&& 'POST' === $_SERVER['REQUEST_METHOD']
				&& isset( $_POST['koreader_html_upload'] )
			) {
				check_admin_referer( 'koreader_html_upload', 'koreader_html_upload_nonce' );

				$koreader_upload = isset( $_FILES['koreader_html'] ) ? $_FILES['koreader_html'] : null;
				if ( ! is_array( $koreader_upload ) || ! isset( $koreader_upload['error'], $koreader_upload['tmp_name'], $koreader_upload['name'] ) ) {
					$koreader_notice = __( 'Choose an HTML file to upload.', 'koreader-import-highlights' );
				} elseif ( UPLOAD_ERR_OK !== (int) $koreader_upload['error'] ) {
					$koreader_notice = __( 'The file upload failed. Check the file size and try again.', 'koreader-import-highlights' );
				} elseif ( 'html' !== strtolower( pathinfo( sanitize_file_name( wp_unslash( $koreader_upload['name'] ) ), PATHINFO_EXTENSION ) ) ) {
					$koreader_notice = __( 'Please upload a file with an .html extension.', 'koreader-import-highlights' );
				} elseif ( ! is_uploaded_file( $koreader_upload['tmp_name'] ) ) {
					$koreader_notice = __( 'The uploaded file could not be verified.', 'koreader-import-highlights' );
				} else {
					WP_Filesystem();
					global $wp_filesystem;
					$koreader_html = $wp_filesystem->get_contents( $koreader_upload['tmp_name'] );

					if ( false === $koreader_html ) {
						$koreader_notice = __( 'The uploaded file could not be read.', 'koreader-import-highlights' );
					} else {
						$koreader_title = '';
						if ( preg_match( '/<title\b[^>]*>(.*?)<\/title\s*>/is', $koreader_html, $koreader_title_match ) ) {
							$koreader_title = sanitize_text_field( html_entity_decode( wp_strip_all_tags( $koreader_title_match[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						}

						if ( '' === $koreader_title ) {
							$koreader_filename = sanitize_file_name( wp_unslash( $koreader_upload['name'] ) );
							$koreader_title    = sanitize_text_field( pathinfo( $koreader_filename, PATHINFO_FILENAME ) );
						}

						if ( preg_match( '/<body\b[^>]*>(.*?)<\/body\s*>/is', $koreader_html, $koreader_body_match ) ) {
							$koreader_html_content = $koreader_body_match[1];
						} else {
							$koreader_html_content = preg_replace( '/<head\b[^>]*>.*?<\/head\s*>/is', '', $koreader_html );
						}

						$koreader_content = wp_kses_post( $koreader_html_content );
						if ( '' === trim( wp_strip_all_tags( $koreader_content ) ) ) {
							$koreader_notice = __( 'No usable post content was found in the HTML file.', 'koreader-import-highlights' );
						} else {
							$koreader_post_id = wp_insert_post(
								array(
									'post_type'    => 'koreader_highlight',
									'post_title'   => '' !== $koreader_title ? $koreader_title : __( 'Imported HTML', 'koreader-import-highlights' ),
									'post_content' => $koreader_content,
									'post_status'  => 'publish',
								),
								true
							);

							if ( is_wp_error( $koreader_post_id ) ) {
								$koreader_notice = sprintf(
									/* translators: %s: WordPress error message. */
									__( 'WordPress could not create the post: %s', 'koreader-import-highlights' ),
									$koreader_post_id->get_error_message()
								);
							} else {
								$koreader_notice_type = 'success';
								$koreader_notice      = __( 'HTML file imported successfully.', 'koreader-import-highlights' );
							}
						}
					}
				}
			}
		}
	}
}

if ( '' !== $koreader_notice ) {
	printf(
		'<div class="notice notice-%1$s"><p>%2$s</p></div>',
		esc_attr( $koreader_notice_type ),
		esc_html( $koreader_notice )
	);
}
?>

<h2><?php echo esc_html__( 'Manual KOReader JSON Upload', 'koreader-import-highlights' ); ?></h2>
<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'edit.php?post_type=koreader_highlight&page=koreader-manage-options&tab=manual_upload' ) ); ?>">
	<?php wp_nonce_field( 'koreader_manual_upload', 'koreader_manual_upload_nonce' ); ?>
	<input type="file" name="koreader_json" accept=".json,application/json" required>
	<?php submit_button( __( 'Upload and Import JSON', 'koreader-import-highlights' ), 'primary', 'koreader_manual_upload' ); ?>
</form>

<h2><?php echo esc_html__( 'Manual KOReader HTML Upload', 'koreader-import-highlights' ); ?></h2>
<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'edit.php?post_type=koreader_highlight&page=koreader-manage-options&tab=manual_upload' ) ); ?>">
	<?php wp_nonce_field( 'koreader_html_upload', 'koreader_html_upload_nonce' ); ?>
	<input type="file" name="koreader_html" accept=".html,text/html" required>
	<?php submit_button( __( 'Upload and Import HTML', 'koreader-import-highlights' ), 'secondary', 'koreader_html_upload' ); ?>
</form>

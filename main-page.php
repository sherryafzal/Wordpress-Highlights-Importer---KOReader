<?php

/**
 * Plugin Name: KOReader Highlights Importer
 * Plugin URI:  https://github.com/
 * Description: Import highlighted text and notes from KOReader exports as WordPress posts.
 * Version:     0.9.8
 * Author:      Muhammad Shaheryar Afzal
 * Author URI:  https://github.com/sherryafzal/
 * Text Domain:  koreader-import-highlights
 * Domain Path: /
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 7.4
 *
 * @package KOReader_Highlights
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/koreader-rest-api.php';

/**
 * Register the highlight post type.
 */
function koreader_register_highlight_type() {
	register_post_type(
		'koreader_highlight',
		array(
			'labels'        => array(
				'name'          => __( 'KO Highlights', 'koreader-import-highlights' ),
				'singular_name' => __( 'KOReader Highlight', 'koreader-import-highlights' ),
			),
			'public'        => true,
			'has_archive'   => true,
			'show_in_rest'  => true,
			'supports'      => array( 'title', 'editor' ),
			'menu_position' => 5,
			'menu_icon'     => 'dashicons-book',
			'taxonomies'    => array( 'category', 'post_tag' ),
		)
	);
}
add_action( 'init', 'koreader_register_highlight_type' );

/**
 * Enqueue plugin styles.
 */
function koreader_enqueue_styles() {
	wp_enqueue_style(
		'koreader-import-highlights',
		plugin_dir_url( __FILE__ ) . 'css/customcss.css',
		array(),
		'0.9.1'
	);
}
add_action( 'wp_enqueue_scripts', 'koreader_enqueue_styles' );

/**
 * Add the shortcode column to the highlight list.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function koreader_highlight_admin_columns( $columns ) {
	$columns['koreader_highlight_id'] = __( 'Shortcode', 'koreader-import-highlights' );
	return $columns;
}
add_filter( 'manage_koreader_highlight_posts_columns', 'koreader_highlight_admin_columns' );

/**
 * Render the shortcode for a highlight.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 */
function koreader_highlight_admin_column_content( $column, $post_id ) {
	if ( 'koreader_highlight_id' === $column ) {
		echo esc_html( '[koreader_highlights id="' . (string) absint( $post_id ) . '"]' );
	}
}
add_action( 'manage_koreader_highlight_posts_custom_column', 'koreader_highlight_admin_column_content', 10, 2 );

/**
 * Render imported highlights.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function koreader_highlights_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit' => 10,
			'id'    => '',
		),
		$atts,
		'koreader_highlights'
	);

	$limit = (int) $atts['limit'];
	if ( 0 === $limit || $limit < -1 ) {
		$limit = 10;
	}

	$post_id = absint( $atts['id'] );
	if ( '' !== $atts['id'] && 0 === $post_id ) {
		return '';
	}

	$query_args = array(
		'post_type'      => 'koreader_highlight',
		'post_status'    => 'publish',
		'posts_per_page' => $post_id > 0 ? 1 : $limit,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);

	if ( $post_id > 0 ) {
		$query_args['p'] = $post_id;
	}

	$highlights = new WP_Query( $query_args );
	if ( ! $highlights->have_posts() ) {
		return '';
	}

	ob_start();
	?>
	<div class="koreader-import-highlights">
		<?php
		while ( $highlights->have_posts() ) {
			$highlights->the_post();
			?>
			<article class="koreader-highlight">
				<h3 class="title"><?php echo esc_html( get_the_title() ); ?></h3>
				<div class="content"><?php echo wp_kses_post( apply_filters( 'the_content', get_the_content() ) ); ?></div>
			</article>
			<?php
		}
		wp_reset_postdata();
		?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'koreader_highlights', 'koreader_highlights_shortcode' );

/**
 * Register the plugin administration menu.
 */
function koreader_import_menu() {
	add_submenu_page(
		'edit.php?post_type=koreader_highlight',
		__( 'Manage Options', 'koreader-import-highlights' ),
		__( 'Manage Options', 'koreader-import-highlights' ),
		'manage_options',
		'koreader-manage-options',
		'koreader_manage_options'
	);
}
add_action( 'admin_menu', 'koreader_import_menu' );

/**
 * Render the plugin administration page.
 */
function koreader_manage_options() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage KOReader imports.', 'koreader-import-highlights' ) );
	}

	$active_tab = 'about';
	if ( isset( $_GET['tab'] ) ) {
		$active_tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
	}

	$allowed_tabs = array( 'manual_upload', 'rest_api', 'about' );
	if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
		$active_tab = 'about';
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'KOReader Highlight Importer', 'koreader-import-highlights' ); ?></h1>
		<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr__( 'Import methods', 'koreader-import-highlights' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=koreader_highlight&page=koreader-manage-options&tab=manual_upload' ) ); ?>" class="nav-tab <?php echo 'manual_upload' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Manual Upload', 'koreader-import-highlights' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=koreader_highlight&page=koreader-manage-options&tab=rest_api' ) ); ?>" class="nav-tab <?php echo 'rest_api' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Import from KOReader', 'koreader-import-highlights' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=koreader_highlight&page=koreader-manage-options&tab=about' ) ); ?>" class="nav-tab <?php echo 'about' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html__( 'About and Help', 'koreader-import-highlights' ); ?></a>
		</nav>

		<?php
		if ( 'manual_upload' === $active_tab ) {
			require_once __DIR__ . '/manual-upload.php';
		} elseif ( 'rest_api' === $active_tab ) {
			require_once __DIR__ . '/import-koreader.php';
		} else {
			require_once __DIR__ . '/about-koreader-import.php';
		}
		?>
	</div>
	<?php
}

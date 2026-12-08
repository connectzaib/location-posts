<?php
/**
 * Plugin Name: Location Posts
 * Description: Duplicate pages and perform case-insensitive search and replace on title, slug, and content.
 * Version: 1.0.0
 * Author: Cochran Law
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LOCATION_POSTS_VERSION', '1.0.0' );
define( 'LOCATION_POSTS_PATH', plugin_dir_path( __FILE__ ) );
define( 'LOCATION_POSTS_URL', plugin_dir_url( __FILE__ ) );

require_once LOCATION_POSTS_PATH . 'includes/class-location-posts-list-table.php';
require_once LOCATION_POSTS_PATH . 'includes/ajax-handlers.php';

/**
 * Registers the Location Posts admin menu page.
 */
function location_posts_register_menu() {
	add_menu_page(
		'Location Posts',
		'Location Posts',
		'edit_pages',
		'location-posts',
		'location_posts_render_admin_page',
		'dashicons-admin-page',
		21
	);
}
add_action( 'admin_menu', 'location_posts_register_menu' );

/**
 * Enqueues admin scripts and styles only on the Location Posts screen.
 */
function location_posts_enqueue_assets( $hook_suffix ) {
	if ( 'toplevel_page_location-posts' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'location-posts-admin',
		LOCATION_POSTS_URL . 'assets/css/admin.css',
		array(),
		LOCATION_POSTS_VERSION
	);

	wp_enqueue_script(
		'location-posts-admin',
		LOCATION_POSTS_URL . 'assets/js/admin.js',
		array( 'jquery' ),
		LOCATION_POSTS_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'location_posts_enqueue_assets' );

/**
 * Renders the Location Posts admin page with the WP_List_Table.
 */
function location_posts_render_admin_page() {
	$list_table = new Location_Posts_List_Table();
	$list_table->prepare_items();
	?>
	<div class="wrap">
		<h1>Location Posts</h1>
		<form method="get">
			<input type="hidden" name="page" value="location-posts" />
			<?php
			$list_table->search_box( 'Search Pages', 'location-posts-search' );
			$list_table->display();
			?>
		</form>
	</div>
	<?php
}

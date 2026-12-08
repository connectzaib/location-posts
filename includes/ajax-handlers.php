<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the AJAX request to duplicate a page and perform case-insensitive search and replace.
 */
function location_posts_ajax_duplicate() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$post_id = ! empty( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
	$search  = isset( $_POST['search'] ) ? wp_unslash( $_POST['search'] ) : '';
	$replace = isset( $_POST['replace'] ) ? wp_unslash( $_POST['replace'] ) : '';

	if ( $post_id <= 0 ) {
		wp_send_json_error( 'Invalid page ID.' );
	}

	if ( '' === trim( $search ) || '' === trim( $replace ) ) {
		wp_send_json_error( 'Search and Replace fields are required.' );
	}

	$original = get_post( $post_id );

	if ( ! $original || 'page' !== $original->post_type ) {
		wp_send_json_error( 'Page not found.' );
	}

	$new_title   = str_ireplace( $search, $replace, $original->post_title );
	$new_content = str_ireplace( $search, $replace, $original->post_content );
	$new_excerpt = str_ireplace( $search, $replace, $original->post_excerpt );

	$new_slug = str_ireplace( $search, $replace, $original->post_name );
	if ( $new_slug === $original->post_name ) {
		$new_slug = str_ireplace( sanitize_title( $search ), sanitize_title( $replace ), $original->post_name );
	}
	$new_slug = sanitize_title( $new_slug );

	$new_post_id = wp_insert_post(
		array(
			'post_title'     => wp_slash( $new_title ),
			'post_name'      => $new_slug,
			'post_content'   => wp_slash( $new_content ),
			'post_excerpt'   => wp_slash( $new_excerpt ),
			'post_status'    => 'publish',
			'post_type'      => 'page',
			'post_author'    => get_current_user_id(),
			'post_parent'    => $original->post_parent,
			'menu_order'     => $original->menu_order,
			'comment_status' => $original->comment_status,
			'ping_status'    => $original->ping_status,
			'post_password'  => $original->post_password,
		)
	);

	location_posts_copy_post_meta( $post_id, $new_post_id, $search, $replace );
	location_posts_copy_post_taxonomies( $post_id, $new_post_id );

	wp_send_json_success(
		array(
			'post_id'  => $new_post_id,
			'title'    => get_the_title( $new_post_id ),
			'edit_url' => get_edit_post_link( $new_post_id, 'raw' ),
			'view_url' => get_permalink( $new_post_id ),
		)
	);
}
add_action( 'wp_ajax_location_posts_duplicate', 'location_posts_ajax_duplicate' );

/**
 * Copies all post meta from the source page to the duplicated page and updates Yoast SEO meta fields.
 */
function location_posts_copy_post_meta( $source_id, $target_id, $search, $replace ) {
	$meta_keys = get_post_custom_keys( $source_id );

	if ( empty( $meta_keys ) ) {
		return;
	}

	$excluded_keys = array( '_edit_lock', '_edit_last' );
	$replace_keys  = array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc' );

	foreach ( $meta_keys as $meta_key ) {
		if ( in_array( $meta_key, $excluded_keys, true ) ) {
			continue;
		}

		$meta_values = get_post_custom_values( $meta_key, $source_id );

		foreach ( $meta_values as $meta_value ) {
			$meta_value = maybe_unserialize( $meta_value );

			if ( in_array( $meta_key, $replace_keys, true ) && is_string( $meta_value ) ) {
				$meta_value = str_ireplace( $search, $replace, $meta_value );
			}

			add_post_meta( $target_id, $meta_key, $meta_value );
		}
	}
}

/**
 * Copies all taxonomy terms from the source page to the duplicated page.
 */
function location_posts_copy_post_taxonomies( $source_id, $target_id ) {
	$taxonomies = get_object_taxonomies( 'page' );

	if ( empty( $taxonomies ) ) {
		return;
	}

	foreach ( $taxonomies as $taxonomy ) {
		$term_ids = wp_get_object_terms( $source_id, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! empty( $term_ids ) ) {
			wp_set_object_terms( $target_id, $term_ids, $taxonomy );
		}
	}
}

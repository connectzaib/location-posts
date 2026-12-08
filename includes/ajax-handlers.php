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

	$title_count   = 0;
	$content_count = 0;
	$excerpt_count = 0;
	$slug_count    = 0;

	$new_title   = str_ireplace( $search, $replace, $original->post_title, $title_count );
	$new_content = str_ireplace( $search, $replace, $original->post_content, $content_count );
	$new_excerpt = str_ireplace( $search, $replace, $original->post_excerpt, $excerpt_count );

	$new_slug = str_ireplace( $search, $replace, $original->post_name, $slug_count );
	if ( $new_slug === $original->post_name ) {
		$new_slug = str_ireplace( sanitize_title( $search ), sanitize_title( $replace ), $original->post_name, $slug_count );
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

	$meta_count  = location_posts_copy_post_meta( $post_id, $new_post_id, $search, $replace );
	location_posts_copy_post_taxonomies( $post_id, $new_post_id );

	$total_count = $title_count + $content_count + $excerpt_count + $slug_count + $meta_count;

	wp_send_json_success(
		array(
			'post_id'            => $new_post_id,
			'title'              => get_the_title( $new_post_id ),
			'edit_url'           => get_edit_post_link( $new_post_id, 'raw' ),
			'view_url'           => get_permalink( $new_post_id ),
			'replacements_count' => $total_count,
		)
	);
}
add_action( 'wp_ajax_location_posts_duplicate', 'location_posts_ajax_duplicate' );

/**
 * Copies all post meta from the source page to the duplicated page and returns the replacement count.
 */
function location_posts_copy_post_meta( $source_id, $target_id, $search, $replace ) {
	$meta_keys = get_post_custom_keys( $source_id );

	if ( empty( $meta_keys ) ) {
		return 0;
	}

	$excluded_keys  = array( '_edit_lock', '_edit_last' );
	$acf_rules      = location_posts_get_acf_replace_rules();
	$exact_keys     = array_merge( array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc' ), $acf_rules['exact'] );
	$regex_patterns = $acf_rules['patterns'];
	$meta_count     = 0;

	foreach ( $meta_keys as $meta_key ) {
		if ( in_array( $meta_key, $excluded_keys, true ) ) {
			continue;
		}

		$should_replace = location_posts_should_replace_meta_key( $meta_key, $exact_keys, $regex_patterns );
		$meta_values    = get_post_custom_values( $meta_key, $source_id );

		foreach ( $meta_values as $meta_value ) {
			$meta_value = maybe_unserialize( $meta_value );

			if ( $should_replace && is_string( $meta_value ) ) {
				$field_count = 0;
				$meta_value  = str_ireplace( $search, $replace, $meta_value, $field_count );
				$meta_count += $field_count;
			}

			add_post_meta( $target_id, $meta_key, $meta_value );
		}
	}

	return $meta_count;
}

/**
 * Parses acf-export.json to collect text-based ACF field keys and repeater sub-field patterns.
 */
function location_posts_get_acf_replace_rules() {
	$rules = array(
		'exact'    => array(),
		'patterns' => array(),
	);

	$export_file = LOCATION_POSTS_PATH . 'acf-export.json';

	if ( ! file_exists( $export_file ) ) {
		return $rules;
	}

	$groups = json_decode( file_get_contents( $export_file ), true );

	if ( ! is_array( $groups ) ) {
		return $rules;
	}

	$text_types = array( 'text', 'textarea', 'wysiwyg', 'url', 'email' );

	foreach ( $groups as $group ) {
		if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
			continue;
		}

		location_posts_collect_acf_fields( $group['fields'], '', false, $text_types, $rules );
	}

	return $rules;
}

/**
 * Recursively collects exact meta keys and regex patterns from ACF field definitions.
 */
function location_posts_collect_acf_fields( $fields, $prefix, $is_repeater, $text_types, &$rules ) {
	foreach ( $fields as $field ) {
		$name = $field['name'] ?? '';
		$type = $field['type'] ?? '';

		if ( '' === $name ) {
			continue;
		}

		if ( in_array( $type, $text_types, true ) ) {
			if ( $is_repeater ) {
				$rules['patterns'][] = "/^$prefix$name$/";
			} else {
				$rules['exact'][] = "$prefix$name";
			}
			continue;
		}

		if ( 'repeater' === $type && ! empty( $field['sub_fields'] ) ) {
			$next_prefix = "$prefix$name" . '_\d+_';
			location_posts_collect_acf_fields( $field['sub_fields'], $next_prefix, true, $text_types, $rules );
			continue;
		}

		if ( 'group' === $type && ! empty( $field['sub_fields'] ) ) {
			$next_prefix = "$prefix$name" . '_';
			location_posts_collect_acf_fields( $field['sub_fields'], $next_prefix, $is_repeater, $text_types, $rules );
		}
	}
}

/**
 * Checks whether a meta key should receive search and replace.
 */
function location_posts_should_replace_meta_key( $meta_key, $exact_keys, $regex_patterns ) {
	if ( in_array( $meta_key, $exact_keys, true ) ) {
		return true;
	}

	foreach ( $regex_patterns as $pattern ) {
		if ( 1 === preg_match( $pattern, $meta_key ) ) {
			return true;
		}
	}

	return false;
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

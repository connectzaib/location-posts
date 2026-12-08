<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Location_Posts_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'location_post',
				'plural'   => 'location_posts',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'title'   => 'Title',
			'search'  => 'Search',
			'replace' => 'Replace',
			'action'  => 'Action',
		);
	}

	public function get_sortable_columns() {
		return array(
			'title' => array( 'title', false ),
		);
	}

	public function column_title( $item ) {
		$post_id   = $item->ID;
		$title     = ! empty( $item->post_title ) ? $item->post_title : '(no title)';
		$edit_url  = get_edit_post_link( $post_id, 'raw' );
		$view_url  = get_permalink( $post_id );

		$actions = array(
			'edit' => "<a href='$edit_url' target='_blank'>Edit</a>",
			'view' => "<a href='$view_url' target='_blank'>View</a>",
		);

		return "<strong>$title</strong>" . $this->row_actions( $actions );
	}

	public function column_search( $item ) {
		$post_id = $item->ID;
		return "<input type='text' id='lp-search-$post_id' class='regular-text lp-input' data-post-id='$post_id' placeholder='Search text' />";
	}

	public function column_replace( $item ) {
		$post_id = $item->ID;
		return "<input type='text' id='lp-replace-$post_id' class='regular-text lp-input' data-post-id='$post_id' placeholder='Replace text' />";
	}

	public function column_action( $item ) {
		$post_id = $item->ID;
		$html    = "<button type='button' id='lp-btn-$post_id' class='button button-primary lp-duplicate-btn' data-post-id='$post_id'>Duplicate &amp; Replace</button>";
		$html   .= "<span id='lp-spinner-$post_id' class='spinner lp-spinner'></span>";
		$html   .= "<div id='lp-result-$post_id' class='lp-result'></div>";
		return $html;
	}

	/**
	 * Queries pages and configures pagination for the list table.
	 */
	public function prepare_items() {
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$search_term  = ! empty( $_REQUEST['s'] ) ? trim( wp_unslash( $_REQUEST['s'] ) ) : '';
		$orderby      = ! empty( $_REQUEST['orderby'] ) ? trim( $_REQUEST['orderby'] ) : 'title';
		$order        = ! empty( $_REQUEST['order'] ) ? strtoupper( trim( $_REQUEST['order'] ) ) : 'ASC';

		$query_args = array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => $per_page,
			'paged'          => $current_page,
			'orderby'        => $orderby,
			'order'          => $order,
		);

		if ( '' !== $search_term ) {
			$query_args['s'] = $search_term;
		}

		$query = new WP_Query( $query_args );

		$this->items = $query->posts;

		$this->_column_headers = array(
			$this->get_columns(),
			array(),
			$this->get_sortable_columns(),
		);

		$this->set_pagination_args(
			array(
				'total_items' => $query->found_posts,
				'per_page'    => $per_page,
				'total_pages' => $query->max_num_pages,
			)
		);
	}
}

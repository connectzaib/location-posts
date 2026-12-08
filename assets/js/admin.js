jQuery( document ).ready( function( $ ) {
	$( '.lp-input' ).on( 'keydown', function( event ) {
		if ( 13 !== event.which ) {
			return;
		}

		event.preventDefault();
		var postId = $( this ).data( 'post-id' );
		$( '#lp-btn-' + postId ).trigger( 'click' );
	} );

	$( '.lp-duplicate-btn' ).on( 'click', function() {
		var postId      = $( this ).data( 'post-id' );
		var $search     = $( '#lp-search-' + postId );
		var $replace    = $( '#lp-replace-' + postId );
		var $button     = $( '#lp-btn-' + postId );
		var $spinner    = $( '#lp-spinner-' + postId );
		var $result     = $( '#lp-result-' + postId );
		var searchVal   = $search.val();
		var replaceVal  = $replace.val();

		$result.html( '' );

		if ( '' === $.trim( searchVal ) || '' === $.trim( replaceVal ) ) {
			$result.html( `<span class="lp-error">Both Search and Replace are required.</span>` );
			return;
		}

		$button.prop( 'disabled', true );
		$spinner.addClass( 'is-active' );

		jQuery.ajax( {
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'location_posts_duplicate',
				post_id: postId,
				search: searchVal,
				replace: replaceVal
			},
			success: function( response ) {
				if ( response.success ) {
					var data = response.data;
					$result.html(
						`<span class="lp-success">Created: </span>` +
						`<a href="${data.edit_url}" target="_blank">Edit</a> | ` +
						`<a href="${data.view_url}" target="_blank">View</a>`
					);
				} else {
					$result.html( `<span class="lp-error">${response.data}</span>` );
				}
			},
			error: function() {
				$result.html( `<span class="lp-error">Request failed. Please try again.</span>` );
			},
			complete: function() {
				$button.prop( 'disabled', false );
				$spinner.removeClass( 'is-active' );
			}
		} );
	} );
} );

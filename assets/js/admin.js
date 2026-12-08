jQuery( document ).ready( function( $ ) {
	$( '.lp-input' ).on( 'keydown', function( event ) {
		if ( 13 !== event.which ) {
			return;
		}

		var isTextarea = $( this ).is( 'textarea' );
		if ( isTextarea && ! event.ctrlKey && ! event.metaKey ) {
			return;
		}

		event.preventDefault();
		var postId = $( this ).data( 'post-id' );
		$( '#lp-btn-' + postId ).trigger( 'click' );
	} );

	$( '.lp-duplicate-btn' ).on( 'click', function() {
		var postId     = $( this ).data( 'post-id' );
		var $search    = $( '#lp-search-' + postId );
		var $replace   = $( '#lp-replace-' + postId );
		var $button    = $( '#lp-btn-' + postId );
		var $spinner   = $( '#lp-spinner-' + postId );
		var $result    = $( '#lp-result-' + postId );
		var searchVal  = $search.val();
		var replaceRaw = $replace.val();

		var replacements = $.grep(
			$.map( replaceRaw.split( /\r?\n/ ), function( line ) {
				return $.trim( line );
			} ),
			function( line ) {
				return '' !== line;
			}
		);

		$result.html( '' );

		if ( '' === $.trim( searchVal ) || 0 === replacements.length ) {
			$result.html( `<span class="lp-error">Both Search and Replace are required.</span>` );
			return;
		}

		$button.prop( 'disabled', true );
		$spinner.addClass( 'is-active' );
		$result.html( `<ul id="lp-result-list-${postId}" class="lp-result-list"></ul>` );
		var $resultList = $( '#lp-result-list-' + postId );

		function processNext( index ) {
			if ( index >= replacements.length ) {
				$button.prop( 'disabled', false );
				$spinner.removeClass( 'is-active' );
				return;
			}

			var currentReplace = replacements[index];

			jQuery.ajax( {
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'location_posts_duplicate',
					post_id: postId,
					search: searchVal,
					replace: currentReplace
				},
				success: function( response ) {
					if ( response.success ) {
						var data       = response.data;
						var countLabel = 1 === data.replacements_count ? '1 replacement' : `${data.replacements_count} replacements`;
						$resultList.append(
							`<li><span class="lp-success">${data.title} (${countLabel}):</span> ` +
							`<a href="${data.edit_url}" target="_blank">Edit</a> | ` +
							`<a href="${data.view_url}" target="_blank">View</a></li>`
						);
					} else {
						$resultList.append( `<li><span class="lp-error">${currentReplace}: ${response.data}</span></li>` );
					}
				},
				error: function() {
					$resultList.append( `<li><span class="lp-error">${currentReplace}: Request failed.</span></li>` );
				},
				complete: function() {
					processNext( index + 1 );
				}
			} );
		}

		processNext( 0 );
	} );
} );

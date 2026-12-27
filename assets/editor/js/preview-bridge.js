/**
 * Editor preview bridge for previewable documents (Loop Item, Single, Archive,
 * Search).
 *
 * The document's "Apply & Preview" button dispatches `elemacy:preview:apply` on
 * Elementor's editor channel. We store only the document's Preview Settings in
 * the main post's page settings (the editor's render AJAX reads settings from
 * the main post, not the autosave), then reload the preview iframe, which
 * re-renders the dynamic widgets/tags against that context.
 *
 * Nothing else is saved: a full save would publish a draft (Elementor's default
 * save publishes drafts) or push unsaved edits of a published template live.
 * The document stays modified, so the author's next save stores the same values.
 *
 * Reloading alone is not enough: Elementor caches `render_tags` results in the
 * parent window keyed only by tag name + settings, and that cache survives a
 * preview reload. Without clearing it the tags re-render from the stale value and
 * never re-hit the server (where PreviewManager swaps the context), so we clean
 * the cache before reloading to force a fresh render against the chosen content.
 */
( function () {
	'use strict';

	function reloadPreview() {
		if ( elementor.dynamicTags && elementor.dynamicTags.cleanCache ) {
			elementor.dynamicTags.cleanCache();
		}

		elementor.reloadPreview();
	}

	var PREVIEW_SECTION = 'elemacy_preview_section';

	// The current values of the Preview Settings controls; the server keeps only
	// the document's own preview keys whatever is sent.
	function previewSettings() {
		var model = elementor.settings && elementor.settings.page && elementor.settings.page.model;
		var settings = {};

		if ( ! model ) {
			return settings;
		}

		var controls = model.controls || {};
		var values = model.toJSON ? model.toJSON() : model.attributes || {};

		Object.keys( controls ).forEach( function ( id ) {
			if ( controls[ id ] && PREVIEW_SECTION === controls[ id ].section && undefined !== values[ id ] ) {
				settings[ id ] = values[ id ];
			}
		} );

		return settings;
	}

	function applyPreview() {
		var document = elementor.documents && elementor.documents.getCurrent ? elementor.documents.getCurrent() : null;
		var postId = document ? document.id : ( elementor.config.document && elementor.config.document.id );

		if ( ! postId || ! window.elementorCommon || ! elementorCommon.ajax ) {
			reloadPreview();
			return;
		}

		elementorCommon.ajax.addRequest( 'elemacy_save_preview_settings', {
			data: { post_id: postId, settings: previewSettings() },
			success: reloadPreview,
			error: function () {
				if ( elementor.notifications ) {
					elementor.notifications.showToast( { message: wp.i18n.__( 'The preview settings could not be applied.', 'elemacy' ) } );
				}
			},
		}, true );
	}

	function bind() {
		if ( typeof elementor === 'undefined' || ! elementor.channels || ! elementor.channels.editor ) {
			return;
		}

		elementor.channels.editor.on( 'elemacy:preview:apply', applyPreview );
	}

	if ( window.elementor ) {
		bind();
	} else {
		jQuery( window ).on( 'elementor:init', bind );
	}
}() );

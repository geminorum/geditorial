<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait PairedMetaBoxMega
{
	// NOTE: alternative to `listbox` for `multipaired`
	protected function pairedmetabox__hook_megabox(
		object       $screen,
		?string      $context         = NULL,
		?string      $metabox_context = NULL,
		string|array $extra           = [],
	): false|string {

		if ( ! $this->_paired || empty( $screen->post_type ) )
			return FALSE;

		if ( ! $constants = $this->paired_get_constants() )
			return FALSE;

		$context ??= 'megabox';

		$callback = function ( $object, $box )
			use ( $constants, $context, $screen ) {

			if ( $this->check_hidden_metabox( $box, $object->post_type ) )
				return;

			if ( gEditorial\MetaBox::checkDraftMetaBox( $box, $object ) )
				return;

			echo $this->wrap_open( '-admin-metabox' );

			$this->actions( self::und( 'render', $context, 'metabox' ),
				$object,
				$box,
				NULL,
				self::und( $context, $this->constant( $constants[0] ) ),
			);

			$term = $this->paired_get_to_term( $object->ID, $constants[0], $constants[1] );

			if ( method_exists( $this, '_get_supported_paired_fields' ) )
				$fields = $this->_get_supported_paired_fields( $context, $object->post_type );

			$this->_render_paired_megabox_list(
				$object,
				$term,
				$fields ?? [],
				$box,
				$context,
				$screen,
				$this->strings_metabox_noitems_via_posttype( $constants[0], $context ),
			);

			$this->_render_paired_megabox_extra(
				$object,
				$term,
				$box,
				$context,
				$screen,
			);

			echo '</div>';

			$this->nonce_field( $context );
		};

		add_meta_box( $metabox = $this->classs( $context ),
			$this->strings_metabox_title_via_posttype( $constants[0], $context ),
			$callback,
			$screen,
			$metabox_context ?? 'advanced',
			'low',
		);

		add_filter( self::und( 'postbox', 'classes', $screen->id, $metabox ),
			function ( $classes ) use ( $context, $extra ) {
				return Core\Arraay::prepString( $classes, [
					self::dsh( $this->base, 'wrap' ),
					'-admin-postbox',
					self::pdsh( $this->key ),
					self::pdsh( $this->key, $context ),
					self::pdsh( $context ),
					'-metabox-has-base-table',  // `gNetwork` CSS Class
				], $extra );
			} );

		if ( $this->role_can( 'import', NULL, TRUE ) )
			gEditorial\Scripts::enqueueColorBox();

		return $metabox;
	}

	protected function _render_paired_megabox_list(
		object $paired_post,
		object $paired_term,
		array $fields,
		false|array $box = FALSE,
		?string $context = NULL,
		?object $screen  = NULL,
		?string $noitems = NULL,
	): void {

		$context ??= 'megabox';
		// `$paired    = $this->paired_get_constants();`
		$meta      = WordPress\Term::getMeta( $paired_term );
		$posttypes = $this->posttypes();

		$args = [
			'posts_per_page' => -1,
			'orderby'        => [ 'menu_order', 'date' ],
			'order'          => 'ASC',
			'post_type'      => $posttypes,
			'post_status'    => WordPress\Status::acceptable( $posttypes ),
			'tax_query'      => [ [
				'taxonomy' => $paired_term->taxonomy,
				'field'    => 'term_id',
				'terms'    => [ $paired_term->term_id ],

				'include_children' => FALSE, // @REF: https://docs.wpvip.com/code-quality/term-queries-should-consider-include_children-false/
			] ],
		];

		$posts = get_posts( $args );

		if ( empty( $posts ) ) {
			echo Core\HTML::wrap( $noitems ?? gEditorial\Plugin::noinfo( FALSE ), 'field-wrap -empty' );
			return;
		}

		foreach ( $posts as &$item )
			foreach ( $fields as $field => $args )
				$item->{$field} = $meta[Services\TermRelations::getMetakey( $field, $item->ID )] ?? $args['default'] ?? '';

		$columns = [
			// `'_cb' => 'ID',` // !WTF?!
		];

		if ( WordPress\PostType::features( $posttypes, 'thumbnail' ) )
			$columns['thumb'] = Services\Tablelist::columnPostThumbnail();

		$columns['title'] = Services\Tablelist::columnPostTitle(
			NULL, // default actions: `[ 'edit', 'view' ]`
			FALSE,
			// @hook: `geditorial_pairedmetabox_tablelist_actions`
			apply_filters( $this->hook_base( 'pairedmetabox', 'tablelist', 'actions' ),
				[
					// TODO: one click detach of the paired item!
					// TODO: script: single/bulk action, handle via paired-rest
				],
				$posttypes,
				$context,
				$paired_post,
				$paired_term,
				$fields,
			),
		);

		// TODO: status column using `STATUS_TAX_PROP` for each post-type.

		foreach ( $fields as $field => $args )
			$columns[$field] = $args['title'];

		if ( 1 !== count( $posttypes ) )
			$columns['type'] = Services\Tablelist::columnPostType();

		Core\HTML::tableList(
			// @hook: `geditorial_pairedmetabox_tablelist_columns`
			apply_filters( $this->hook_base( 'pairedmetabox', 'tablelist', 'columns' ),
				$columns,
				$posttypes,
				$context,
				$paired_post,
				$paired_term,
				$fields,
			),
			$posts,
		);
	}

	// DEFAULT METHOD
	// https://codepen.io/geminorum/pen/yLQqYVX
	// NOTE: alternative to `listbox`
	protected function _render_paired_megabox_extra(
		object $post,
		object $term,
		false|array $box = FALSE,
		?string $context = NULL,
		?object $screen  = NULL,
	): void {

		$context ??= 'megabox';

		if ( method_exists( $this, '_render_paired_listbox_extra' ) )
			$this->_render_paired_listbox_extra(
				$post,
				$term,
				$box,
				$context,
				$screen,
			);
	}
}

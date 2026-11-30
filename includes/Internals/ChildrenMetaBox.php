<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait ChildrenMetaBox
{
	protected function childrenmetabox__hook_listbox(
		object            $screen,
		null|string|array $posttypes       = NULL,
		?string           $context         = NULL,
		?string           $metabox_context = NULL,
		string|array      $extra           = [],
	): false|string {

		$context   ??= 'listbox';
		$posttypes ??= $this->posttypes();
		$metabox   = $this->classs( $context );

		$callback = function ( $post, $box )
			use ( $context, $screen, $posttypes ) {

			if ( $this->check_hidden_metabox( $box, $post->post_type ) )
				return;

			if ( gEditorial\MetaBox::checkDraftMetaBox( $box, $post ) )
				return;

			echo $this->wrap_open( '-admin-metabox' );

				$this->actions( self::und( 'render', $context, 'metabox' ),
					$post,
					$box,
					NULL,
					self::und( $context, $post->post_type ),
				);

				if ( $list = gEditorial\MetaBox::getChildrenPosts( $post, $posttypes ) )
					echo $list;

				else
					echo Core\HTML::wrap(
						$this->strings_metabox_noitems_via_posttype( $screen->post_type, $context ),
						'field-wrap -empty',
					);

				$this->childrenmetabox__render_listbox_extra(
					$post,
					$box,
					$context,
					$screen,
				);

				// @HOOK: `geditorial_metabox_listbox_{current_posttype}`
				do_action( $this->hook_base( 'metabox', $context, $post->post_type ),
					$post,
					$box,
					$context,
					$screen,
				);

			echo '</div>';

			$this->nonce_field( $context );
		};

		add_meta_box( $metabox,
			$this->strings_metabox_title_via_posttype( $screen->post_type, $context ),
			$callback,
			$screen,
			$metabox_context ?? 'advanced',
			'default',
		);

		add_filter( self::und( 'postbox', 'classes', $screen->id, $metabox ),
			function ( $classes ) use ( $context, $extra ) {
				return Core\Arraay::prepString( $classes, [
					$this->base.'-wrap',
					'-admin-postbox',
					'-'.$this->key,
					'-'.$this->key.'-'.$context,
				], $extra );
			} );

		return $metabox;
	}

	// DEFAULT METHOD
	protected function childrenmetabox__render_listbox_extra(
		object      $object,
		false|array $box,
		?string     $context = NULL,
		?object     $screen  = NULL,
	): void {

		$context ??= 'listbox';

		// TODO: export button for children list
	}
}

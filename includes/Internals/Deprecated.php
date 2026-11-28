<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait Deprecated
{
	// NOTE: do not use `thick-box` anymore!
	// NOTE: must `add_thickbox()` on load
	#[\Deprecated()]
	public function do_render_thickbox_mainbutton(
		object $post,
		string $context = 'framepage',
		array  $extra   = [],
		bool   $inline  = FALSE,
		string $width   = '800',
	): void {

		// NOTE: for inline only: modal id must be: `{$base}-{$module}-thickbox-{$context}`
		if ( $inline && $context && method_exists( $this, self::und( 'admin_footer', $context ) ) )
			$this->action( 'admin_footer', 0, 20, $context );

		$name  = Services\CustomPostType::getLabel( $post->post_type, 'singular_name' );
		$title = $this->get_string( 'mainbutton_title', $context ?: $post->post_type, 'metabox', NULL );
		$text  = $this->get_string( 'mainbutton_text', $context ?: $post->post_type, 'metabox', $name );

		if ( $inline )
			// WTF: thick-box bug: does not process the query arguments after `TB_inline`!
			$link = '#TB_inline?dummy=dummy&width='.$width.'&inlineId='.$this->classs( 'thickbox', $context ).( $extra ? '&'.http_build_query( $extra ) : '' ); // &modal=true

		else
			// WTF: thick-box bug: does not pass the query arguments after `TB_iframe`!
			$link = $this->get_adminpage_url( TRUE, array_merge( [
				'linked'   => $post->ID,
				'noheader' => 1,
				'width'    => $width,
			], $extra, [ 'TB_iframe' => 'true' ] ), $context );

		$html = Core\HTML::tag( 'a', [
			'href'  => $link,
			'id'    => $this->classs( 'mainbutton', $context ),
			'class' => Core\Link::buttonClass( FALSE, [ '-button-full', '-button-icon', '-mainbutton', 'thickbox' ] ),
			'title' => $title ? sprintf( $title, WordPress\Post::title( $post, $name ), $name ) : FALSE,
		], sprintf( $text, Services\Icons::get( $this->module->icon ), $name ) );

		echo Core\HTML::wrap( $html, 'field-wrap -buttons' );
	}

	// OVERRIDE: if has no admin menu but using the hook
	#[\Deprecated( 'USE `$this->get_adminpage_url( FALSE )`' )]
	public function get_adminmenu( $page = TRUE, $extra = [] )
	{
		if ( $page )
			return $this->classs();

		$url = get_admin_url( NULL, 'index.php' );

		return add_query_arg( array_merge( [ 'page' => $this->classs() ], $extra ), $url );
	}

	#[\Deprecated()]
	public function get_image_size_key( $constant, $size = 'thumbnail' )
	{
		$posttype = $this->constant( $constant );

		if ( isset( $this->image_sizes[$posttype][$posttype.'-'.$size] ) )
			return $posttype.'-'.$size;

		if ( isset( $this->image_sizes[$posttype]['post-'.$size] ) )
			return 'post-'.$size;

		return $size;
	}

	// CAUTION: tax must be hierarchical
	#[\Deprecated()]
	public function add_meta_box_checklist_terms( $constant, $posttype, $role = NULL, $type = FALSE )
	{
		$taxonomy = $this->constant( $constant );
		$metabox  = $this->classs( $taxonomy );
		$edit     = WordPress\Taxonomy::edit( $taxonomy );

		if ( $type )
			$this->remove_meta_box( $constant, $posttype, $type );

		add_meta_box( $metabox,
			$this->get_meta_box_title( $constant, $edit, TRUE ),
			[ $this, 'add_meta_box_checklist_terms_cb' ],
			NULL,
			'side',
			'default',
			[
				'taxonomy' => $taxonomy,
				'posttype' => $posttype,
				'metabox'  => $metabox,
				'edit'     => $edit,
				'role'     => $role,
			]
		);
	}

	#[\Deprecated()]
	public function add_meta_box_checklist_terms_cb( object $post, false|array $box ): void
	{
		if ( $this->check_hidden_metabox( $box, $post->post_type ) )
			return;

		echo $this->wrap_open( '-admin-metabox' );
			MetaBox::checklistTerms( $post->ID, $box['args'] );
		echo '</div>';
	}

	#[\Deprecated()]
	public function remove_meta_box( $constant, $posttype, $type = 'tag' )
	{
		if ( 'tag' == $type )
			remove_meta_box( 'tagsdiv-'.$this->constant( $constant ), $posttype, 'side' );

		else if ( 'cat' == $type )
			remove_meta_box( $this->constant( $constant ).'div', $posttype, 'side' );

		else if ( 'parent' == $type )
			remove_meta_box( 'pageparentdiv', $posttype, 'side' );

		else if ( 'image' == $type )
			remove_meta_box( 'postimagediv', $this->constant( $constant ), 'side' );

		else if ( 'author' == $type )
			remove_meta_box( 'authordiv', $this->constant( $constant ), 'normal' );

		else if ( 'excerpt' == $type )
			remove_meta_box( 'postexcerpt', $posttype, 'normal' );

		else if ( 'submit' == $type )
			remove_meta_box( 'submitdiv', $posttype, 'side' );
	}

	// get stored post meta by the field
	#[\Deprecated( 'USE `$this->get_postmeta_legacy() || $this->get_postmeta_field()`' )]
	public function get_postmeta( $post_id, $field = FALSE, $default = '', $metakey = NULL )
	{
		global $gEditorialPostMeta;

		if ( is_null( $metakey ) )
			$metakey = $this->meta_key;

		if ( ! isset( $gEditorialPostMeta[$post_id][$metakey] ) )
			$gEditorialPostMeta[$post_id][$metakey] = get_metadata( 'post', $post_id, $metakey, TRUE );

		if ( empty( $gEditorialPostMeta[$post_id][$metakey] ) )
			return $default;

		if ( FALSE === $field )
			return $gEditorialPostMeta[$post_id][$metakey];

		foreach ( $this->sanitize_postmeta_field_key( $field ) as $field_key )
			if ( isset( $gEditorialPostMeta[$post_id][$metakey][$field_key] ) )
				return $gEditorialPostMeta[$post_id][$metakey][$field_key];

		return $default;
	}

	#[\Deprecated( 'USE `$this->store_postmeta()`' )]
	public function set_meta( $post_id, $postmeta, $key_suffix = '' )
	{
		global $gEditorialPostMeta;

		if ( ! empty( $postmeta ) )
			update_post_meta( $post_id, $this->meta_key.$key_suffix, $postmeta );
		else
			delete_post_meta( $post_id, $this->meta_key.$key_suffix );

		unset( $gEditorialPostMeta[$post_id][$this->meta_key.$key_suffix] );
	}

	// DEFAULT METHOD
	#[\Deprecated()]
	public function dISABLED_render_metabox( object $post, false|array $box, ?array $fields = NULL, ?string $context = NULL ): void
	{
		$fields ??= $this->get_posttype_fields( $post->post_type );

		foreach ( $fields as $field => $args ) {

			if ( $context != $args['context'] )
				continue;

			echo '<div class="-wrap field-wrap -setting-field" title="'.HTML::escape( $args['description'] ).'">';

			$atts = [
				'field'       => $this->constant( 'metakey_'.$field, $field ),
				'type'        => $args['type'],
				'title'       => $args['title'],
				'placeholder' => $args['title'],
				'values'      => $args['values'],
			];

			if ( 'checkbox' == $atts['type'] )
				$atts['description'] = $atts['title'];

			$this->do_posttype_field( $atts, $post );

			echo '</div>';
		}
	}

	#[\Deprecated()]
	public function do_posttype_field( $atts = [], $post = NULL )
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return;

		$args = array_merge( [
			'option_base'  => $this->hook(),
			'option_group' => 'fields',
			'id_name_cb'   => [ $this, 'settings_id_name_cb' ],
			'cap'          => TRUE,
		], $atts );

		if ( ! array_key_exists( 'options', $args ) )
			$args['options'] = get_post_meta( $post->ID ); //  $this->get_postmeta_legacy( $post->ID );

		if ( empty( $args['cap'] ) )
			$args['cap'] = empty( $this->caps[$args['option_group']] ) ? NULL : $this->caps[$args['option_group']];

		Settings::fieldType( $args, $this->scripts );
	}

	#[\Deprecated()]
	public function settings_id_name_cb( $args )
	{
		if ( $args['option_group'] )
			return [
				$args['id_attr'] ?: self::dsh( $args['option_base'], $args['option_group'], $args['field'] ),
				$args['name_attr'] ?: sprintf( '%s[%s][%s]', $args['option_base'], $args['option_group'], $args['field'] ),
			];

		return [
			$args['id_attr'] ?: self::dsh( $args['option_base'], $args['field'] ),
			$args['name_attr'] ?: sprintf( '%s[%s]', $args['option_base'], $args['field'] ),
		];
	}

	// PAIRED API
	#[\Deprecated( 'USE `$this->paired_get_to_post_id()`' )]
	public function get_linked_post_id( $term_or_id, $posttype_constant_key, $tax_constant_key, $check_slug = TRUE )
	{
		return $this->paired_get_to_post_id( $term_or_id, $posttype_constant_key, $tax_constant_key, $check_slug );
	}

	// PAIRED API
	#[\Deprecated( 'USE `$this->paired_get_from_posts()`' )]
	public function get_linked_posts( $post_id, $posttype_constant_key, $tax_constant_key, $count = FALSE, $term_id = NULL )
	{
		return $this->paired_get_from_posts( $post_id, $posttype_constant_key, $tax_constant_key, $count, $term_id );
	}

	#[\Deprecated( 'USE `restrict_manage_posts_restrict_taxonomy()`' )]
	protected function do_restrict_manage_posts_taxes( $taxes, $posttype_constant_key = TRUE )
	{
		if ( TRUE === $posttype_constant_key ||
			$this->is_current_posttype( $posttype_constant_key ) ) {

			foreach ( (array) $taxes as $constant )
				Listtable::restrictByTaxonomy( $this->constant( $constant ) );
		}
	}

	#[\Deprecated( 'USE `parse_query_restrict_taxonomy()`' )]
	protected function do_parse_query_taxes( &$query, $taxes, $posttype_constant_key = TRUE )
	{
		if ( TRUE === $posttype_constant_key ||
			$this->is_current_posttype( $posttype_constant_key ) ) {

			foreach ( (array) $taxes as $constant )
				Listtable::parseQueryTaxonomy( $query, $this->constant( $constant ) );
		}
	}

	#[\Deprecated( 'USE `restrict_manage_posts_restrict_paired()`' )]
	protected function do_restrict_manage_posts_posts( $tax_constant_key, $posttype_constant_key )
	{
		Listtable::restrictByPosttype(
			$this->constant( $tax_constant_key ),
			$this->constant( $posttype_constant_key )
		);
	}

	#[\Deprecated()]
	public function is_current_posttype( $constant )
	{
		return WordPress\PostType::current() == $this->constant( $constant );
	}

	// DEFAULT METHOD
	// INTENDED HOOK: `save_post`, `save_post_[post_type]`
	#[\Deprecated()]
	public function dISABLED_store_metabox( $post_id, $post, $update, $context = NULL )
	{
		if ( ! $this->is_save_post( $post, $this->posttypes() ) )
			return;

		$fields = $this->get_posttype_fields( $post->post_type );

		foreach ( $fields as $field => $args ) {

			if ( $context != $args['context'] )
				continue;

			$key = $this->constant( 'metakey_'.$field, $field );

			// FIXME: DO THE SAVINGS!
		}
	}

	#[\Deprecated( 'USE `$this->strings_metabox_title_via_posttype()`' )]
	public function get_meta_box_title_posttype( $constant, $url = NULL, $title = NULL )
	{
		$object = WordPress\PostType::object( $this->constant( $constant ) );

		if ( is_null( $title ) )
			$title = $this->get_string( 'metabox_title', $constant, 'metabox', NULL );

		if ( is_null( $title ) && ! empty( $object->labels->metabox_title ) )
			$title = $object->labels->metabox_title;

		// DEPRECATED: for back-comp only
		if ( is_null( $title ) )
			$title = $this->get_string( 'meta_box_title', $constant, 'misc', $object->labels->name );

		// FIXME: problems with block editor(on panel settings)
		return $title; // <--

		if ( $info = $this->get_string( 'metabox_info', $constant, 'metabox', NULL ) )
			$title.= WordPress\MetaBox::markupTitleHelp( $info );

		if ( current_user_can( $object->cap->edit_others_posts ) ) {

			if ( is_null( $url ) )
				$url = WordPress\PostType::edit( $object );

			$action = $this->get_string( 'metabox_action', $constant, 'metabox', _x( 'Manage', 'Module: MetaBox Default Action', 'geditorial-admin' ) );
			$title.= ' <span class="postbox-title-action"><a href="'.esc_url( $url ).'" target="_blank">'.$action.'</a></span>';
		}

		return $title;
	}

	#[\Deprecated( 'USE `$this->strings_metabox_title_via_taxonomy()`' )]
	public function get_meta_box_title_taxonomy( $constant, $posttype, $url = NULL, $title = NULL )
	{
		$object = WordPress\Taxonomy::object( $this->constant( $constant ) );

		if ( is_null( $title ) )
			$title = $this->get_string( 'metabox_title', $constant, 'metabox', NULL );

		if ( is_null( $title ) && ! empty( $object->labels->metabox_title ) )
			$title = $object->labels->metabox_title;

		if ( is_null( $title ) && ! empty( $object->labels->name ) )
			$title = $object->labels->name;

		return $title; // <-- // FIXME: problems with block editor

		// TODO: 'metabox_icon'
		if ( $info = $this->get_string( 'metabox_info', $constant, 'metabox', NULL ) )
			$title.= WordPress\MetaBox::markupTitleHelp( $info );

		if ( is_null( $url ) )
			$url = WordPress\Taxonomy::edit( $object, [ 'post_type' => $posttype ] );

		if ( $url ) {
			$action = $this->get_string( 'metabox_action', $constant, 'metabox', _x( 'Manage', 'Module: MetaBox Default Action', 'geditorial-admin' ) );
			$title.= ' <span class="postbox-title-action"><a href="'.esc_url( $url ).'" target="_blank">'.$action.'</a></span>';
		}

		return $title;
	}

	#[\Deprecated( 'USE `paired_do_connection()`' )]
	protected function paired_do_store_connection( $post_ids, $paired_ids, $posttype_constant, $paired_constant, $append = FALSE, $forced = NULL )
	{
		$forced ??= $this->get_setting( 'paired_force_parents', FALSE );
		$terms  = $stored = [];

		foreach ( (array) $paired_ids as $paired_id ) {

			if ( ! $paired_id )
				continue;

			if ( ! $term = $this->paired_get_to_term( $paired_id, $posttype_constant, $paired_constant ) )
				continue;

			$terms[] = $term->term_id;

			if ( $forced )
				$terms = array_merge( WordPress\Taxonomy::getTermParents( $term->term_id, $term->taxonomy ), $terms );
		}

		$supported = $this->posttypes();
		$taxonomy  = $this->constant( $paired_constant );
		$terms     = Core\Arraay::prepNumeral( $terms );

		foreach ( (array) $post_ids as $post_id ) {

			if ( ! $post_id )
				continue;

			if ( ! $post = WordPress\Post::get( $post_id ) ) {
				$stored[$post_id] = FALSE;
				continue;
			}

			if ( ! in_array( $post->post_type, $supported, TRUE ) ) {
				$stored[$post_id] = FALSE;
				continue;
			}

			$result = wp_set_object_terms( $post->ID, $terms, $taxonomy, $append );
			$stored[$post->ID] = self::isError( $result ) ? FALSE : $result;
		}

		return is_array( $post_ids ) ? $stored : reset( $stored );
	}

	#[\Deprecated( 'USE `$this->register_default_terms()`' )]
	protected function insert_default_terms( string $constant, ?array $terms = NULL ): void
	{
		if ( ! $this->nonce_verify( 'settings' ) )
			return;

		$taxonomy = $this->constant( $constant );

		if ( ! taxonomy_exists( $taxonomy ) )
			return;

		if ( is_null( $terms ) )
			$terms = $this->get_default_terms( $constant );

		if ( empty( $terms ) )
			$message = 'noadded';

		else if ( $added = WordPress\Taxonomy::insertDefaultTerms( $taxonomy, $terms ) )
			$message = [
				'message' => 'created',
				'count'   => count( $added ),
			];

		else
			$message = 'wrong';

		WordPress\Redirect::doReferer( $message );
	}

	// @REF: https://make.wordpress.org/core/2012/12/01/more-hooks-on-the-edit-screen/
	#[\Deprecated()]
	protected function _hook_editform_readonly_title()
	{
		add_action( 'edit_form_after_title', function ( $post ) {
			$html = WordPress\Post::title( $post );
			$info = ''; // Settings::fieldAfterIcon( '#', _x( 'This Title is Auto-Generated', 'Module: ReadOnly Title Info', 'geditorial-admin' ) );
			echo $this->wrap(
				$html.' '.$info,
				'-readonly-title',
				TRUE,
				self::dsh( $this->base, 'readonlytitle' )
			);
		}, 1, 1 );
	}

	#[\Deprecated()]
	protected function _get_taxonomy_caps( $taxonomy, $caps, $posttypes )
	{
		if ( is_array( $caps ) )
			return $caps;

		// WordPress core default
		if ( FALSE === $caps )
			return [
				'manage_terms' => 'manage_categories',
				'edit_terms'   => 'manage_categories',
				'delete_terms' => 'manage_categories',
				'assign_terms' => 'edit_posts',
			];

		$custom = [
			'manage_terms' => 'manage_'.$taxonomy,
			'edit_terms'   => 'edit_'.$taxonomy,
			'delete_terms' => 'delete_'.$taxonomy,
			'assign_terms' => 'assign_'.$taxonomy,
		];

		if ( TRUE === $caps )
			return $custom;

		$defaults = [
			'manage_terms' => 'edit_others_posts',
			'edit_terms'   => 'edit_others_posts',
			'delete_terms' => 'edit_others_posts',
			'assign_terms' => 'edit_posts',
		];

		// WTF: `edit_users` is not working!
		// maybe map meta cap
		if ( 'user' == $posttypes )
			return [
				'manage_terms' => 'edit_users',
				'edit_terms'   => 'list_users',
				'delete_terms' => 'list_users',
				'assign_terms' => 'list_users',
			];

		else if ( 'taxonomy' === $posttypes )
			return $custom; // FIXME: must filter meta_cap

		else if ( 'comment' == $posttypes )
			return $defaults; // FIXME: WTF?!

		if ( ! gEditorial()->enabled( 'roled' ) )
			return $defaults;

		if ( ! is_null( $caps ) )
			$posttype = $this->constant( $caps );

		else if ( count( $posttypes ) )
			$posttype = $posttypes[0];

		else
			return $defaults;

		if ( ! in_array( $posttype, gEditorial()->module( 'roled' )->posttypes() ) )
			return $defaults;

		$base = gEditorial()->module( 'roled' )->constant( 'base_type' );

		return [
			'manage_terms' => 'edit_others_'.$base[1],
			'edit_terms'   => 'edit_others_'.$base[1],
			'delete_terms' => 'edit_others_'.$base[1],
			'assign_terms' => 'edit_'.$base[1],
		];
	}

	#[\Deprecated()]
	protected function get_module_icons() { return []; }

	#[\Deprecated()]
	public function get_taxonomy_icon( $constant = NULL, $hierarchical = FALSE, $fallback = FALSE )
	{
		$icons   = $this->get_module_icons();
		$default = $hierarchical ? 'category' : 'tag';
		$module  = $this->module->icon ?? FALSE;

		if ( is_null( $fallback ) && $module )
			$icon = $module;

		else if ( $fallback )
			$icon = $fallback;

		else
			$icon = $default;

		if ( $constant && isset( $icons['taxonomies'] ) && array_key_exists( $constant, (array) $icons['taxonomies'] ) )
			$icon = $icons['taxonomies'][$constant];

		if ( is_null( $icon ) && $module )
			$icon = $module;

		if ( is_array( $icon ) )
			$icon = Core\Icon::getBase64( $icon[1], $icon[0] );

		else if ( $icon )
			$icon = self::dsh( 'dashicons', $icon );

		return $icon ?: 'dashicons-'.$default;
	}

	#[\Deprecated()]
	public function get_posttype_icon( $constant = NULL, $default = 'welcome-write-blog' )
	{
		$icon  = $this->module->icon ? $this->module->icon : $default;
		$icons = $this->get_module_icons();

		if ( $constant && isset( $icons['post_types'][$constant] ) )
			$icon = $icons['post_types'][$constant];

		if ( is_array( $icon ) )
			$icon = Core\Icon::getBase64( $icon[1], $icon[0] );

		else if ( $icon )
			$icon = self::dsh( 'dashicons', $icon );

		return $icon ?: 'dashicons-'.$default;
	}

	#[\Deprecated()]
	public function get_posttype_cap_type( $constant )
	{
		$default = $this->constant( $constant.'_cap_type', 'post' );

		if ( ! gEditorial()->enabled( 'roled' ) )
			return $default;

		if ( ! in_array( $this->constant( $constant ), gEditorial()->module( 'roled' )->posttypes() ) )
			return $default;

		return gEditorial()->module( 'roled' )->constant( 'base_type' );
	}

	// NOTE: only applies if the setting is `disabled`
	#[\Deprecated()]
	protected function _hook_posttype_viewable( $posttype, $default = TRUE, $setting = 'posttype_viewable' )
	{
		if ( $this->get_setting( $setting, $default ) )
			return;

		add_filter( 'is_post_type_viewable',
			function ( $is_viewable, $object ) use ( $posttype ) {
				return $object->name === $posttype ? FALSE : $is_viewable;
			}, 2, 9 );

		add_filter( $this->hook_base( 'meta', 'access_posttype_field' ),
			function ( $access, $field, $post, $context, $user_id, $original ) use ( $posttype ) {
				if ( 'edit' === $context ) return $access;
				return $post->post_type === $posttype ? TRUE : $access;
			}, 12, 6 );

		add_filter( $this->hook_base( 'units', 'access_posttype_field' ),
			function ( $access, $field, $post, $context, $user_id, $original ) use ( $posttype ) {
				if ( 'edit' === $context ) return $access;
				return $post->post_type === $posttype ? TRUE : $access;
			}, 12, 6 );

		// NOTE: makes Tabloid links visible for non-viewable post-types
		add_filter( $this->hook_base( 'tabloid', 'is_post_viewable' ),
			function ( $viewable, $post ) use ( $posttype ) {
				return $post->post_type === $posttype ? TRUE : $viewable;
			}, 12, 2 );

		// makes available on current module
		add_filter( $this->hook_base( $this->key, 'is_post_viewable' ),
			function ( $viewable, $post ) use ( $posttype ) {
				return $post->post_type === $posttype ? TRUE : $viewable;
			}, 12, 2 );
	}

	// USAGE: `$this->filter( 'get_default_comment_status', 3 );`
	#[\Deprecated( 'USE `comments__handle_default_status()`' )]
	public function get_default_comment_status( $status, $posttype, $comment_type )
	{
		return $this->get_setting( 'comment_status', $status );
	}

	// NOTE: increases last menu_order for new posts
	// USAGE: `$this->filter( 'wp_insert_post_data', 2, 9, 'menu_order' );`
	#[\Deprecated()]
	public function wp_insert_post_data_menu_order( $data, $postarr )
	{
		if ( ! $data['menu_order'] && $postarr['post_type'] )
			$data['menu_order'] = WordPress\PostType::getLastMenuOrder(
				$postarr['post_type'],
				$postarr['ID'] ?? ''
			) + 1;

		return $data;
	}
}

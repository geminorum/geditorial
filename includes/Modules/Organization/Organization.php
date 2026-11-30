<?php namespace geminorum\gEditorial\Modules\Organization;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Organization extends gEditorial\Module
{
	use Internals\AdminEditForm;
	use Internals\AdminPage;
	use Internals\BulkExports;
	use Internals\CoreAdmin;
	use Internals\CoreDashboard;
	use Internals\CoreMenuPage;
	use Internals\CoreRestrictPosts;
	use Internals\PairedAdmin;
	use Internals\PairedCore;
	use Internals\PairedFront;
	use Internals\PairedImports;
	use Internals\PairedMetaBox;
	use Internals\PairedMetaBoxTable;
	use Internals\PairedRest;
	use Internals\PairedRowActions;
	use Internals\PairedTools;
	use Internals\PostMeta;
	use Internals\PostTypeFields;
	use Internals\PostTypeOverview;
	use Internals\QuickPosts;
	use Internals\TemplatePostType;

	protected $positions = [ 'primary_posttype' => 2 ];

	public static function module(): array
	{
		return [
			'name'     => 'organization',
			'title'    => _x( 'Organization', 'Modules: Organization', 'geditorial-admin' ),
			'desc'     => _x( 'Departments of Editorial', 'Modules: Organization', 'geditorial-admin' ),
			'icon'     => [ 'misc-16', 'building-fill' ],
			'access'   => 'beta',
			'keywords' => [
				'department',
				'pairedmodule',
			],
		];
	}

	protected function get_global_settings(): array
	{
		$roles = $this->get_settings_default_roles();

		return [
			'_general' => [
				'quick_newpost',
				'multiple_instances',
				'paired_force_parents',
				'paired_manage_restricted',
				[
					'field'       => 'subterms_support',
					'title'       => _x( 'Sub-department Support', 'Settings', 'geditorial-organization' ),
					'description' => _x( 'Substitute taxonomy for the departments and supported post-types.', 'Settings', 'geditorial-organization' ),
				],
				'paired_exclude_terms' => [
					NULL,
					$this->constant( 'primary_taxonomy' ),
					$this->get_taxonomy_label( 'primary_taxonomy', 'no_terms' ),
				],
			],
			'_roles' => [
				'custom_captype',
				'reports_roles' => [ NULL, $roles ],
				'imports_roles' => [ NULL, $roles ],
				'tools_roles'   => [ NULL, $roles ],
			],
			'_editlist' => [
				'admin_bulkactions',
				'admin_displaystates',
				'admin_ordering',
				'assign_default_term',
			],
			'_frontend' => [
				'contents_viewable',
				[
					'field'       => 'redirect_archives',
					'type'        => 'url',
					'title'       => _x( 'Redirect Archives', 'Settings', 'geditorial-organization' ),
					'description' => _x( 'Redirects department archives to this URL. Leave empty to disable.', 'Settings', 'geditorial-organization' ),
					'placeholder' => Core\URL::home( 'archives' ),
				],
			],
			'_content' => [
				'archive_override',
				'archive_title' => [ NULL, $this->get_posttype_label( 'primary_posttype', 'all_items' ) ],
				'archive_content',
				'archive_template',
			],
			'posttypes_option' => 'posttypes_option',
			'_supports' => [
				'comment_status',
				'shortcode_support',
				'thumbnail_support',
				$this->settings_supports_option( 'primary_posttype' ),
			],
			'_reports' => [
				'append_identifier_code',
				'overview_taxonomies' => [ NULL, $this->get_posttype_taxonomies_list( 'primary_posttype' ) ],
				'overview_fields'     => [ NULL, $this->get_posttype_fields_list( 'primary_posttype', 'meta' ) ],
				'overview_units'      => [ NULL, $this->get_posttype_fields_list( 'primary_posttype', 'units' ) ],
			],
			'_constants' => [
				'subterm_shortcode_constant' => [ NULL, 'organization-subdepartment' ],
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'primary_posttype' => 'department',
			'primary_paired'   => 'departments',
			'primary_taxonomy' => 'department_category',
			'primary_subterm'  => 'subdepartment',
			'type_taxonomy'    => 'department_type',
			'school_taxonomy'  => 'department_school', // FIXME: WTF?!
			'status_taxonomy'  => 'department_status',

			'subterm_shortcode' => 'organization-subdepartment',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [
				'primary_posttype' => _n_noop( 'Department', 'Departments', 'geditorial-organization' ),
				'primary_paired'   => _n_noop( 'Department', 'Departments', 'geditorial-organization' ),
				'primary_taxonomy' => _n_noop( 'Department Category', 'Department Categories', 'geditorial-organization' ),
				'primary_subterm'  => _n_noop( 'Sub-department', 'Sub-departments', 'geditorial-organization' ),
				'type_taxonomy'    => _n_noop( 'Department Type', 'Department Types', 'geditorial-organization' ),
				'status_taxonomy'  => _n_noop( 'Department Status', 'Department Statuses', 'geditorial-organization' ),
			],
			'labels' => [
				'primary_posttype' => [
					/* translators: `%s`: paired item title */
					'paired_connected_to' => _x( 'Member of %s Department', 'Label: `paired_connected_to`', 'geditorial-organization' ),
					'featured_image'      => _x( 'Department Badge', 'Label: Featured Image', 'geditorial-organization' ),
					'metabox_title'       => _x( 'The Department', 'Label: MetaBox Title', 'geditorial-organization' ),
				],
				'primary_paired' => [
					'metabox_title' => _x( 'In This Department', 'Label: MetaBox Title', 'geditorial-organization' ),
				],
				'primary_taxonomy' => [
					'menu_name' => _x( 'Categories', 'Label: Menu Name', 'geditorial-organization' ),
				],
				'type_taxonomy' => [
					'menu_name' => _x( 'Types', 'Label: Menu Name', 'geditorial-organization' ),
				],
				'status_taxonomy' => [
					'menu_name' => _x( 'Statuses', 'Label: Menu Name', 'geditorial-organization' ),
				],
			],
		];

		if ( ! is_admin() )
			return $strings;

		$strings['misc'] = [
			'column_icon_title' => _x( 'Department', 'Misc: `column_icon_title`', 'geditorial-organization' ),
		];

		$strings['metabox'] = [
			/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
			'listbox_title' => _x( '%2$s Members of &ldquo;%1$s&rdquo;', 'MetaBox: `listbox_title`', 'geditorial-organization' ),
		];

		return $strings;
	}

	protected function define_default_terms(): array
	{
		return [
			'type_taxonomy' => [
				'academic'       => _x( 'Academic', 'Default Term', 'geditorial-organization' ),
				'administrative' => _x( 'Administrative', 'Default Term', 'geditorial-organization' ),
				'logistic'       => _x( 'Logistic', 'Default Term', 'geditorial-organization' ),
			],
			'status_taxonomy' => [
				'working'  => _x( 'Working', 'Default Term', 'geditorial-organization' ),
				'inactive' => _x( 'Inactive', 'Default Term', 'geditorial-organization' ),
				'resolved' => _x( 'Resolved', 'Default Term', 'geditorial-organization' ),
				'planned'  => _x( 'Planned', 'Default Term', 'geditorial-organization' ),
				'pending'  => _x( 'Pending', 'Default Term', 'geditorial-organization' ),
			],
		];
	}

	protected function get_global_fields(): array
	{
		return [
			'meta' => [
				$this->constant( 'primary_posttype' ) => [
					'over_title' => [ 'type' => 'title_before' ],
					'sub_title'  => [ 'type' => 'title_after' ],
					'url'        => [ 'type' => 'title_link' ],
					'lead'       => [ 'type' => 'postbox_html' ],

					'content_embed_url' => [ 'type' => 'embed' ],
					'text_source_url'   => [ 'type' => 'text_source' ],
					'audio_source_url'  => [ 'type' => 'audio_source' ],
					'video_source_url'  => [ 'type' => 'video_source' ],
					'image_source_url'  => [ 'type' => 'image_source' ],

					'venue_string'   => [ 'type' => 'venue' ],
					'contact_string' => [ 'type' => 'contact' ],
					'website_url'    => [ 'type' => 'link' ],
					'email_address'  => [ 'type' => 'email' ],

					'featured_people' => [
						'title'       => _x( 'Administrators', 'Field Title', 'geditorial-organization' ),
						'description' => _x( 'People Who Participate as Administrators in This Organization', 'Field Description', 'geditorial-organization' ),
						'type'        => 'people',
						'quickedit'   => TRUE,
						'order'       => 90,
					],

					// TODO: internal: `PairedCodeField` for all x_code shenanigans!
					'organization_code' => [
						'title'       => _x( 'Organization Code', 'Field Title', 'geditorial-organization' ),
						'description' => _x( 'Unique Organization Code', 'Field Description', 'geditorial-organization' ),
						'type'        => 'code',
						'quickedit'   => TRUE,
						'bulkedit'    => FALSE,
						'icon'        => 'nametag',
						'order'       => 100,
					],
				],
				'_supported' => [
					'organization_number' => [
						'title'       => _x( 'Organization Number', 'Field Title', 'geditorial-organization' ),
						'description' => _x( 'Unique Organization Membership Number', 'Field Description', 'geditorial-organization' ),
						'type'        => 'code',
						'order'       => 100,
					],
				],
			],
		];
	}

	protected function paired_get_paired_constants(): array
	{
		return [
			'primary_posttype',
			'primary_paired',
			'primary_subterm',
			'primary_taxonomy',
		];
	}

	public function after_setup_theme(): void
	{
		$this->register_posttype_thumbnail( 'primary_posttype' );
	}

	public function meta_init(): void
	{
		$this->add_posttype_fields_for( 'meta', 'primary_posttype' );
		$this->add_posttype_fields_supported();

		$this->filter_module( 'identified', 'default_posttype_identifier_metakey', 2 );
		// `$this->filter_module( 'identified', 'default_posttype_identifier_type', 2 );` // NOTE: no need: default is `code`
		$this->filter_module( 'static_covers', 'default_posttype_reference_metakey', 2 );

		$this->filter( 'pairedimports_import_types', 4, 20, FALSE, $this->base );
		$this->action( 'posttypefields_import_raw_data', 5, 9, FALSE, $this->base );

		$this->pairedcore__hook_append_identifier_code( 'organization_code' );
	}

	public function importer_init(): void
	{
		$this->filter_module( 'importer', 'posts_fields', 2 );
		$this->filter_module( 'importer', 'posts_prepare', 7 );
		$this->action_module( 'importer', 'posts_saved', 2 );

		$this->pairedcore__hook_importer_before_import();
		$this->pairedcore__hook_importer_term_parents();

		$this->action_module( 'importer', 'posttype_taxonomies_after', 6 );
	}

	public function init(): void
	{
		parent::init();

		$viewable = $this->get_setting( 'contents_viewable', TRUE );
		$captype  = $this->get_setting( 'custom_captype', FALSE )
			? $this->constant_plural( 'primary_posttype' )
			: FALSE;

		$this->register_taxonomy( 'primary_taxonomy', [
			'hierarchical'       => TRUE,
			'meta_box_cb'        => NULL,
			'show_admin_column'  => TRUE,
			'show_in_quick_edit' => TRUE,
			'default_term'       => NULL,
		], 'primary_posttype', [
			'is_viewable'    => $viewable,
			'custom_captype' => $captype,
		] );

		$this->register_taxonomy( 'type_taxonomy', [
			'hierarchical'       => TRUE,
			'show_admin_column'  => TRUE,
			'show_in_quick_edit' => TRUE,
		], 'primary_posttype', [
			'is_viewable'     => $viewable,
			'custom_icon'     => 'screenoptions',
			'custom_captype'  => $captype,
			'single_selected' => TRUE,
		] );

		$this->register_taxonomy( 'status_taxonomy', [
			'hierarchical'       => TRUE,
			'show_admin_column'  => TRUE,
			'show_in_quick_edit' => TRUE,
		], 'primary_posttype', [
			'admin_managed'   => TRUE,
			'single_selected' => TRUE,
		] );

		$this->paired_register( [], [
			'is_viewable'      => $viewable,
			'custom_captype'   => $captype,
			'primary_taxonomy' => TRUE,
			'status_taxonomy'  => TRUE,
		], [
			'is_viewable'    => $viewable,
			'custom_captype' => $captype,
		] );

		$this->hook_paired_static_covers_lineup();
		$this->hook_paired_tabloid_exclude_rendered();
		$this->hook_paired_tabloid_post_summaries_by_paired();
		$this->action_module( 'pointers', 'post', 6, 201, 'paired_posttype' );
		$this->action_module( 'pointers', 'post', 6, 202, 'paired_supported' );
		$this->filter_module( 'tabloid', 'post_summaries', 4, 120, 'paired_exports' );
		$this->filter_module( 'tabloid', 'post_summaries', 4, 220, 'paired_posttype' );
		$this->filter_module( 'papered', 'view_list', 5, 9, 'paired_posttype' );

		if ( $this->get_setting( 'subterms_support' ) )
			$this->register_shortcode( 'subterm_shortcode' );

		if ( is_admin() )
			return;

		if ( ! $viewable )
			return;

		$this->_hook_paired_exclude_from_subterm();
		$this->_hook_paired_override_term_link();
	}

	public function setup_ajax(): bool
	{
		if ( $posttype = $this->is_inline_save_posttype( 'primary_posttype' ) ) {
			$this->coreadmin__unset_columns( $posttype );
			$this->coreadmin__hook_taxonomy_display_states( 'status_taxonomy' );
			$this->pairedadmin__hook_tweaks_column_connected( $posttype );
		}

		return TRUE;
	}

	/**
	 * Fires after the current screen has been set.
	 *
	 * @param object $screen
	 * @return void
	 */
	public function current_screen( object $screen ): void
	{
		$subterms = $this->get_setting( 'subterms_support' )
			? $this->constant( 'primary_subterm' )
			: FALSE;

		if ( $this->is_screen_posttype( 'primary_posttype', $screen ) ) {

			if ( 'post' === $screen->base ) {

				$this->_hook_editform_meta_summary( [
					'featured_people'   => NULL,
					'organization_code' => NULL,
				] );

				$this->comments__handle_default_status( $screen->post_type );
				$this->posttypes__media_register_headerbutton( 'primary_posttype' );
				$this->_hook_post_updated_messages( 'primary_posttype' );
				$this->_hook_paired_mainbox( $screen );
				$this->pairedmetabox__hook_tablebox( $screen );
				$this->pairedcore__hook_sync_paired();

			} else if ( 'edit' === $screen->base ) {

				$this->filter_true( 'disable_months_dropdown', 12 );

				$this->modulelinks__register_headerbuttons();
				$this->postmeta__hook_meta_column_row( $screen->post_type, TRUE );
				$this->coreadmin__unset_columns( $screen->post_type );
				$this->coreadmin__unset_views( $screen->post_type );
				$this->coreadmin__hook_taxonomy_display_states( 'status_taxonomy' );
				$this->coreadmin__hook_admin_ordering( $screen->post_type, 'menu_order', 'ASC' );
				$this->_hook_bulk_post_updated_messages( 'primary_posttype' );
				$this->pairedadmin__hook_tweaks_column_connected( $screen->post_type );
				$this->pairedcore__hook_sync_paired();
				$this->corerestrictposts__hook_screen_taxonomies( [
					'primary_subterm',
					'primary_taxonomy',
					'type_taxonomy',
					'status_taxonomy',
				] );
			}

		} else if ( $this->posttype_supported( $screen->post_type ) ) {

			if ( $subterms && $subterms === $screen->taxonomy )
				$this->filter_string( 'parent_file', sprintf( 'edit.php?post_type=%s', $this->constant( 'primary_posttype' ) ) );

			if ( 'edit-tags' === $screen->base ) {

				$this->_hook_paired_taxonomy_bulk_actions( $screen->post_type, $screen->taxonomy );

			} else if ( 'post' === $screen->base ) {

				$this->_metabox_remove_subterm( $screen, $subterms );
				$this->_hook_paired_pairedbox( $screen );
				$this->_hook_paired_store_metabox( $screen->post_type );

			} else if ( 'edit' === $screen->base ) {

				$this->_hook_paired_store_metabox( $screen->post_type );
				$this->pairedimports__hook_append_import_button( $screen->post_type );
				$this->pairedrowactions__hook_for_supported_posttypes( $screen );
				$this->paired__hook_tweaks_column( $screen->post_type, 8 );
				$this->paired__hook_screen_restrictposts( 'reports', 9 );
				$this->postmeta__hook_meta_column_row( $screen->post_type, [
					'organization_number',
				] );
			}
		}

		// only for supported post-types
		$this->remove_taxonomy_submenu( $subterms );

		$this->modulelinks__hook_calendar_linked_post( $screen );
	}

	public function admin_menu(): void
	{
		$this->_hook_submenu_adminpage( 'importitems', 'exist' );

		if ( $this->get_setting( 'quick_newpost' ) ) {
			$this->_hook_submenu_adminpage( 'newpost' );
			$this->action_self( 'newpost_aftercontent', 4, 10, 'menu_order' );
		}
	}

	public function dashboard_glance_items( array $items ): array
	{
		if ( $glance = $this->dashboard_glance_post( 'primary_posttype', [ 'reports' ] ) )
			$items[] = $glance;

		return $items;
	}

	public function template_redirect(): void
	{
		if ( ! WordPress\IsIt::singularUI( FALSE ) )
			return;

		if ( is_tax( $this->constant( 'primary_posttype' ) ) ) {

			if ( $post_id = $this->paired_get_to_post_id( get_queried_object(), 'primary_posttype', 'primary_paired' ) )
				WordPress\Redirect::doWP( get_permalink( $post_id ), 301 );

		} else if ( is_post_type_archive( $this->constant( 'primary_posttype' ) ) ) {

			if ( $redirect = $this->get_setting( 'redirect_archives', FALSE ) )
				WordPress\Redirect::doWP( $redirect, 301 );
		}
	}

	public function template_include( string $template ): string
	{
		return $this->templateposttype__include( $template, $this->constant( 'primary_posttype' ), FALSE );
	}

	protected function _render_mainbox_content(
		object $object,
		array|false $box,
		?string $context = NULL,
		?object $screen  = NULL,
	): void {

		gEditorial\MetaBox::fieldPostMenuOrder( $object );
		gEditorial\MetaBox::fieldPostParent( $object );

		gEditorial\MetaBox::singleselectTerms( $object->ID, [
			'context'    => $context,
			'taxonomy'   => $this->constant( 'type_taxonomy' ),
			'posttype'   => $object->post_type,
			'empty_link' => FALSE,
		] );

		gEditorial\MetaBox::singleselectTerms( $object->ID, [
			'context'    => $context,
			'taxonomy'   => $this->constant( 'status_taxonomy' ),
			'posttype'   => $object->post_type,
			'empty_link' => FALSE,
		] );
	}

	public function subterm_shortcode(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		return gEditorial\ShortCode::listPosts( 'assigned',
			$this->constant( 'primary_posttype' ),
			$this->constant( 'primary_subterm' ),
			array_merge( [
				'post_id' => NULL,
			], (array) $atts ),
			$content,
			$this->constant( 'subterm_shortcode', $tag ),
			$this->key,
		);
	}

	public function identified_default_posttype_identifier_metakey( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'primary_posttype' ) )
			return Services\PostTypeFields::getPostMetaKey( 'organization_code' );

		return $default;
	}

	public function identified_default_posttype_identifier_type( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'primary_posttype' ) )
			return 'code';

		return $default;
	}

	public function static_covers_default_posttype_reference_metakey( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'primary_posttype' ) )
			return Services\PostTypeFields::getPostMetaKey( 'organization_code' );

		return $default;
	}

	// NOTE: only returns selected supported crossing fields
	public function pairedimports_import_types( array $types, mixed $linked, ?array $posttypes, string $module_key ): array
	{
		if ( ! Core\Arraay::exists( $this->posttypes(), $posttypes ) )
			return $types;

		if ( $field = Services\PostTypeFields::isAvailable( 'organization_code', $this->constant( 'primary_posttype' ), 'meta' ) )
			return array_merge( $types, [
				$field['name'] => $field['title'],
			] );

		return $types;
	}

	public function posttypefields_import_raw_data( mixed $post, mixed $data, bool $override, bool $check_access, ?string $module ): void
	{
		if ( empty( $data ) || empty( $data['organization_code'] ) || $module !== 'meta' )
			return;

		if ( ! $post = WordPress\Post::get( $post ) )
			return;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return;

		$this->posttypefields_connect_paired_by( 'organization_code', $data['organization_code'], $post );
	}

	private function get_importer_fields( ?string $posttype = NULL ): array
	{
		if ( $field = Services\PostTypeFields::isAvailable( 'organization_code', $this->constant( 'primary_posttype' ), 'meta' ) )
			return [
				sprintf( '%s__%s', $this->key, $field['name'] ) => $field['title'],
			];

		return [];
	}

	public function importer_posts_fields( array $fields, string $posttype ): array
	{
		if ( ! $this->posttype_supported( $posttype ) )
			return $fields;

		return array_merge( $fields, $this->get_importer_fields( $posttype ) );
	}

	public function importer_posts_prepare(
		mixed $value,
		string $field,
		?string $header,
		?string $posttype,
		mixed $raw,
		mixed $source_id,
		array $all_taxonomies,
	): mixed {

		if ( ! $this->posttype_supported( $posttype ) || empty( $value ) )
			return $value;

		if ( ! in_array( $field, array_keys( $this->get_importer_fields( $posttype ) ) ) )
			return $value;

		if ( 'organization_code' !== Core\Text::stripPrefix( $field, sprintf( '%s__', $this->key ) ) )
			return $value;

		$type  = $this->constant( 'primary_posttype' );
		$codes = Services\Markup::getSeparated( $value );
		$list  = [];

		foreach ( $codes as $code )
			if ( $parent = Services\PostTypeFields::getPostByField( 'organization_code', $code, $type, TRUE ) )
				$list[] = WordPress\Post::fullTitle( $parent, TRUE );

		return WordPress\Strings::getJoined( $list, '', '', $value );
	}

	public function importer_posts_saved( object $post, array $atts = [] ): void
	{
		if ( ! $post || ! $this->posttype_supported( $post->post_type ) )
			return;

		$fields  = $this->get_importer_fields( $post->post_type );
		$already = FALSE;

		foreach ( $atts['map'] as $offset => $field ) {

			if ( ! in_array( $field, $fields ) )
				continue;

			if ( 'organization_code' === Core\Text::stripPrefix( $field, sprintf( '%s__', $this->key ) ) ) {

				$type  = $this->constant( 'primary_posttype' );
				$codes = Services\Markup::getSeparated( $atts['raw'][$offset] );
				$list  = [];

				foreach ( $codes as $code )
					if ( $parent = Services\PostTypeFields::getPostByField( 'organization_code', $code, $type, TRUE ) )
						$list[] = $parent;

				if ( count( $list ) )
					$this->paired_do_connection( 'store',
						$post->ID,
						$list,
						'primary_posttype',
						'primary_paired',
						$this->get_setting( 'multiple_instances' ) ? $atts['override'] : FALSE,
					);

				$already = TRUE;

				break;
			}
		}

		if ( $already || ! $this->get_setting( 'paired_force_parents' ) )
			return;

		$this->do_force_assign_parents( $post, $this->constant( 'primary_paired' ) );
	}

	// TODO: move up!
	public function importer_posttype_taxonomies_after(
		string  $posttype,
		array   $taxonomies,
		string  $name_template,
		string  $before      = '',
		string  $after       = '',
		string  $after_title = '',
		?string $context     = NULL,
	): void {

		if ( ! $this->posttype_supported( $posttype ) )
			return;

		$taxonomy = WordPress\Taxonomy::object( $this->constant( 'primary_paired' ) );
		$dropdown = wp_dropdown_categories( [
			'taxonomy'          => $taxonomy->name,
			'name'              => sprintf( $name_template, $taxonomy->name ),
			'hierarchical'      => $taxonomy->hierarchical,
			'show_option_none'  => gEditorial\Settings::showOptionNone(),
			'option_none_value' => '0',
			'hide_if_empty'     => TRUE,
			'hide_empty'        => FALSE,
			'echo'              => FALSE,
		] );

		if ( empty( $dropdown ) )
			return;

		echo $before;
		echo Core\HTML::escape( $taxonomy->labels->menu_name );
		echo $after_title;
			echo $dropdown;
		echo $after;
	}

	public function cuc( ?string $context = NULL, string $fallback_capability = '' ): bool
	{
		return $this->_override_module_cuc( $context, $fallback_capability, [
			'reports',
			'tools',
			'imports',
		] );
	}

	public function tools_settings( string $sub ): void
	{
		if ( $this->check_settings( $sub, 'tools' ) ) {

			if ( ! empty( $_POST ) ) {

				$this->nonce_check( 'tools', $sub );
				$this->paired_tools_handle_tablelist( $sub );
			}

			gEditorial\Scripts::enqueueThickBox();
		}
	}

	protected function render_tools_html( string $uri, string $sub, string $action, string $context ): bool
	{
		echo gEditorial\Settings::toolboxColumnOpen(
			_x( 'Organization Tools', 'Header', 'geditorial-organization' ) );

			$this->paired_tools_render_card( $uri, $sub );

			gEditorial\Settings::toolboxAfterLinks( $this->get_module_links( TRUE ) );

		echo '</div>';
		return TRUE;
	}

	protected function render_tools_html_before( string $uri, string $sub, string $action, string $context ): bool
	{
		return $this->paired_tools_render_before( $uri, $sub );
	}

	public function imports_settings( string $sub ): void
	{
		if ( $this->check_settings( $sub, 'imports', 'per_page' ) ) {

			if ( ! empty( $_POST ) ) {

				$this->nonce_check( 'imports', $sub );
				$this->paired_imports_handle_tablelist( $sub );
			}

			gEditorial\Scripts::enqueueThickBox();
		}
	}

	protected function render_imports_html( string $uri, string $sub, string $action, string $context ): bool
	{
		if ( ! $this->paired_imports_render_tablelist( $uri, $sub ) )
			return gEditorial\Info::renderNoImportsAvailable();

		return TRUE;
	}

	public function reports_settings( string $sub ): void
	{
		$this->check_settings( $sub, 'reports', 'per_page' );
	}

	protected function render_reports_html( string $uri, string $sub, string $action, string $context ): bool
	{
		if ( ! $this->posttype_overview_render_table( 'primary_posttype', $uri, $sub ) )
			return gEditorial\Info::renderNoReportsAvailable();

		return TRUE;
	}
}

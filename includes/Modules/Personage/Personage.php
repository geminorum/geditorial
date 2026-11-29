<?php namespace geminorum\gEditorial\Modules\Personage;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Personage extends gEditorial\Module
{
	use Internals\AdminEditForm;
	use Internals\BulkExports;
	use Internals\CoreAdmin;
	use Internals\CoreDashboard;
	use Internals\CoreRestrictPosts;
	use Internals\CoreRowActions;
	use Internals\DashboardSummary;
	use Internals\LateChores;
	use Internals\MetaBoxCustom;
	use Internals\MetaBoxMain;
	use Internals\PostMeta;
	use Internals\PostTypeFields;
	use Internals\PostTypeOverview;

	protected $priority_init = 9;

	protected $positions = [ 'main_posttype' => 2 ];
	protected $supports  = [
		'main_posttype' => [
			'excerpt',
			'thumbnail',
			'comments',
			'date-picker',
		],
	];

	public static function module(): array
	{
		return [
			'name'     => 'personage',
			'title'    => _x( 'Personage', 'Modules: Personage', 'geditorial-admin' ),
			'desc'     => _x( 'Human Resource Management for Editorial', 'Modules: Personage', 'geditorial-admin' ),
			'icon'     => [ 'misc-16', 'person-bounding-box' ],
			'access'   => 'beta',
			'keywords' => [
				'human',
				'people',
				'for-individuals',
				'cptmodule',
				'crm-feature',
			],
		];
	}

	protected function get_global_settings(): array
	{
		$status = $this->constant( 'status_taxonomy' );
		$roles  = $this->get_settings_default_roles();
		$terms  = WordPress\Taxonomy::listTerms( $status );
		$empty  = $this->get_taxonomy_label( 'status_taxonomy', 'extended_no_items', NULL, 'no_terms' );

		return [
			'_roles' => [
				'custom_captype',
				'reports_roles' => [ NULL, $roles ],
				'imports_roles' => [ NULL, $roles ],
				'tools_roles'   => [ NULL, $roles ],
			],
			'_dashboard' => [
				'dashboard_widgets',
				'summary_parents',
				'summary_excludes' => [
					NULL,
					WordPress\Taxonomy::listTerms( $status ),
					$empty,
				],
				'summary_scope',
				'summary_drafts',
				'count_not',
			],
			'_supports' => [
				'public_statuses' => [ NULL, $terms, $empty ],
				'assign_default_term',
				'thumbnail_support',
				$this->settings_supports_option( 'main_posttype', NULL, [
					'title',
					'author',
				] ),
			],
			'_editlist' => [
				'admin_bulkactions',
				'admin_displaystates',
				'show_in_quickedit'   => [ $this->get_taxonomy_show_in_quickedit_desc( 'status_taxonomy' ), '1' ],
				'parents_as_views'    => [ $this->get_taxonomy_parents_as_views_desc( 'status_taxonomy' ) ],
				'views_exclude_terms' => [ NULL, $status, $empty ],
			],
			'_editpost' => [
				'display_globalsummary',
			],
			'_frontend' => [
				'contents_viewable' => [ NULL, FALSE ],
				'insert_content',
				'insert_cover',
				'insert_priority',
			],
			'_reports' => [
				'overview_taxonomies' => [ NULL, $this->get_posttype_taxonomies_list( 'main_posttype' ) ],
				'overview_fields'     => [ NULL, $this->get_posttype_fields_list( 'main_posttype', 'meta' ) ],
				'overview_units'      => [ NULL, $this->get_posttype_fields_list( 'main_posttype', 'units' ) ],
			],
			'_imports' => [
				[
					'field'       => 'import_check_identity_number',
					'title'       => _x( 'Check Identity Number', 'Setting Title', 'geditorial-personage' ),
					'description' => _x( 'Validates Identity Number prior to importing data.', 'Setting Description', 'geditorial-personage' ),
					'default'     => '1',
				],
				[
					'field'       => 'import_fill_post_title',
					'title'       => _x( 'Fill Post Title', 'Setting Title', 'geditorial-personage' ),
					'description' => _x( 'Tries to fill the post title with meta-data prior to importing data.', 'Setting Description', 'geditorial-personage' ),
					'default'     => '1',
				],
			],
			'_constants' => [
				'main_posttype_constant'     => [ NULL, 'human' ],
				'category_taxonomy_constant' => [ NULL, 'human_group' ],
				'status_taxonomy_constant'   => [ NULL, 'human_status' ],
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'main_posttype'     => 'human',
			'category_taxonomy' => 'human_group',
			'status_taxonomy'   => 'human_status',

			'term_empty_identity_number' => 'identity-number-empty',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [
				'main_posttype'     => _n_noop( 'Human', 'Humans', 'geditorial-personage' ),
				'category_taxonomy' => _n_noop( 'Human Group', 'Humans Groups', 'geditorial-personage' ),
				'status_taxonomy'   => _n_noop( 'Human Status', 'Human Statuses', 'geditorial-personage' ),
			],
			'labels' => [
				'main_posttype' => [
					'featured_image' => _x( 'Profile Picture', 'Label: Featured Image', 'geditorial-personage' ),
					'metabox_title'  => _x( 'Personage', 'Label: MetaBox Title', 'geditorial-personage' ),
					'excerpt_label'  => _x( 'Biography', 'Label: `excerpt_label`', 'geditorial-personage' ),
				],
				'category_taxonomy' => [
					'menu_name'            => _x( 'Groups', 'Label: Menu Name', 'geditorial-personage' ),
					'show_option_all'      => _x( 'Humans Groups', 'Label: Show Option All', 'geditorial-personage' ),
					'show_option_no_items' => _x( '(Un-Grouped)', 'Label: Show Option No Terms', 'geditorial-personage' ),
				],
				'status_taxonomy' => [
					'menu_name'            => _x( 'Statuses', 'Label: Menu Name', 'geditorial-personage' ),
					'show_option_all'      => _x( 'Statuses', 'Label: Show Option All', 'geditorial-personage' ),
					'show_option_no_items' => _x( '(Unknown)', 'Label: Show Option No Terms', 'geditorial-personage' ),
				],
			],
			'defaults' => [
				'category_taxonomy' => [
					'name'        => _x( '[Ungrouped]', 'Default Term: Name', 'geditorial-personage' ),
					'description' => _x( 'Ungrouped Humans', 'Default Term: Description', 'geditorial-personage' ),
					'slug'        => 'ungrouped',
				],
			],
		];

		return $strings;
	}

	protected function define_default_terms(): array
	{
		return [
			'status_taxonomy' => [
				'active'      => _x( 'Active', 'Default Term: `Status`', 'geditorial-personage' ),
				'inactive'    => _x( 'Inactive', 'Default Term: `Status`', 'geditorial-personage' ),
				'deceased'    => _x( 'Deceased', 'Default Term: `Status`', 'geditorial-personage' ),
				'martyred'    => _x( 'Martyred', 'Default Term: `Status`', 'geditorial-personage' ),
				'expelled'    => _x( 'Expelled', 'Default Term: `Status`', 'geditorial-personage' ),
				'dismissed'   => _x( 'Dismissed', 'Default Term: `Status`', 'geditorial-personage' ),
				'hushed'      => _x( 'Hushed', 'Default Term: `Status`', 'geditorial-personage' ),
				'recruit'     => _x( 'Recruit', 'Default Term: `Status`', 'geditorial-personage' ),
				'concurrency' => _x( 'Concurrency', 'Default Term: `Status`', 'geditorial-personage' ),
				'transferred' => _x( 'Transferred', 'Default Term: `Status`', 'geditorial-personage' ),
				'retired'     => _x( 'Retired', 'Default Term: `Status`', 'geditorial-personage' ),
			],
		];
	}

	public function get_global_fields(): array
	{
		$posttype = $this->constant( 'main_posttype' );

		return [
			'meta' => [
				$posttype => [
					'first_name' => [
						'title'          => _x( 'First Name', 'Field Title', 'geditorial-personage' ),
						'description'    => _x( 'Given Name of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'           => 'id',
						'data_length'    => 25,
						'quickedit'      => TRUE,
						'bulkedit'       => FALSE,
						'import_ignored' => TRUE,
						'order'          => 10,
					],
					'middle_name' => [
						'title'       => _x( 'Middle Name', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Middle Name of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'id',
						'order'       => 10,
					],
					'last_name' => [
						'title'          => _x( 'Last Name', 'Field Title', 'geditorial-personage' ),
						'description'    => _x( 'Family Name of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'           => 'id',
						'data_length'    => 25,
						'quickedit'      => TRUE,
						'bulkedit'       => FALSE,
						'import_ignored' => TRUE,
						'order'          => 10,
					],
					'fullname' => [
						'title'          => _x( 'Full Name', 'Field Title', 'geditorial-personage' ),
						'description'    => _x( 'Full Name of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'           => 'nametag',
						'data_length'    => 45,
						'quickedit'      => TRUE,
						'bulkedit'       => FALSE,
						'import_ignored' => TRUE,
						'order'          => 11,
					],
					'pseudonym' => [
						'title'          => _x( 'Pseudonym', 'Field Title', 'geditorial-personage' ),
						'description'    => _x( 'Alias Name of the Person', 'Field Description', 'geditorial-personage' ),
						'quickedit'      => TRUE,
						'bulkedit'       => FALSE,
						'import_ignored' => TRUE,
						'order'          => 11,
					],
					'father_name' => [
						'title'          => _x( 'Father Name', 'Field Title', 'geditorial-personage' ),
						'description'    => _x( 'Name of the Father of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'           => 'businessperson',
						'quickedit'      => TRUE,
						'bulkedit'       => FALSE,
						'import_ignored' => TRUE,
						'order'          => 12,
					],
					'father_postid' => [
						'title'       => _x( 'Father Profile', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Profile of the Father of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'businessperson',
						'type'        => 'post',
						'posttype'    => $posttype,
						'order'       => 13,
					],
					'mother_name' => [
						'title'       => _x( 'Mother Name', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Name of the Mother of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'businesswoman',
						'order'       => 14,
					],
					'mother_postid' => [
						'title'       => _x( 'Mother Profile', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Profile of the Mother of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'businesswoman',
						'type'        => 'post',
						'posttype'    => $posttype,
						'order'       => 15,
					],
					'spouse_name' => [
						'title'       => _x( 'Spouse Name', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Name of the Spouse of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'admin-users',
						'order'       => 16,
					],
					'spouse_postid' => [
						'title'       => _x( 'Spouse Profile', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Profile of the Spouse of the Person', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'admin-users',
						'type'        => 'post',
						'posttype'    => $posttype,
						'order'       => 17,
					],
					'identity_number' => [
						'title'       => _x( 'Identity Number', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Unique National Identity Number', 'Field Description', 'geditorial-personage' ),
						'icon'        => [ 'misc-16', 'custom1--fingerprint' ],
						'type'        => 'identity',
						'quickedit'   => TRUE,
						'bulkedit'    => FALSE,
						'order'       => 1,
						'access_edit' => 'delete_post', // NOTE: only roles with `delete` cap can edit!
					],
					'passport_number' => [
						'title'       => _x( 'Passport Number', 'Field Title', 'geditorial-personage' ),
						'description' => _x( 'Personagel Passport Number', 'Field Description', 'geditorial-personage' ),
						'icon'        => 'id-alt',
						'type'        => 'code',
						'order'       => 200,
						'sanitize'    => [ $this, 'sanitize_passport_number' ],
					],

					'website_url'    => [ 'type' => 'link',    'order' => 610 ],
					'wiki_url'       => [ 'type' => 'link',    'order' => 620 ],
					'email_address'  => [ 'type' => 'email',   'order' => 630 ],
					'contact_string' => [ 'type' => 'contact', 'order' => 640 ],
				],
			],
		];
	}

	public function after_setup_theme(): void
	{
		$this->register_posttype_thumbnail( 'main_posttype' );
		$this->filter_module( 'audit', 'get_default_terms', 2 );
	}

	public function init(): void
	{
		parent::init();

		$viewable = $this->get_setting( 'contents_viewable', FALSE );
		$captype  = $this->get_setting( 'custom_captype', FALSE )
			? $this->constant_plural( 'main_posttype' )
			: FALSE;

		$this->register_taxonomy( 'category_taxonomy', [
			'hierarchical'       => TRUE,
			'meta_box_cb'        => NULL,
			'show_admin_column'  => TRUE,
			'show_in_quick_edit' => TRUE,
			'default_term'       => NULL,
		], 'main_posttype', [
			'is_viewable'    => $viewable,
			'custom_icon'    => 'groups',
			'custom_captype' => $captype,
		] );

		$this->register_taxonomy( 'status_taxonomy', [
			'hierarchical'       => TRUE,
			'show_in_quick_edit' => (bool) $this->get_setting( 'show_in_quickedit', TRUE ),
		], 'main_posttype', [
			'is_viewable'     => $viewable,
			'custom_captype'  => $captype,
			'admin_managed'   => TRUE,
			'single_selected' => TRUE,
		] );

		$this->register_posttype( 'main_posttype', [
			'hierarchical' => FALSE,

			gEditorial\MetaBox::POSTTYPE_MAINBOX_PROP => TRUE,
		], [
			'is_viewable'      => $viewable,
			'custom_icon'      => $this->module->icon,
			'custom_captype'   => $captype,
			'primary_taxonomy' => $this->constant( 'category_taxonomy' ),
			'status_taxonomy'  => TRUE,

			'readonly_title'    => TRUE,
			'slug_disabled'     => TRUE,
			'date_disabled'     => TRUE,
			'author_disabled'   => TRUE,
			'password_disabled' => TRUE,
		] );

		$this->action( 'binarypond_personage_discovery', 2, 10, FALSE, $this->base );
		$this->filter( 'the_title', 2, 8 );

		if ( $this->get_setting( 'public_statuses' ) )
			$this->filter( 'paired_all_connected_to_args', 4, 12, 'status', $this->base );

		$this->filter_module( 'audit', 'auto_audit_save_post', 5 );

		$this->add_posttype_support( $this->constant( 'main_posttype' ), 'date', FALSE );
		$this->hook_taxonomy_tabloid_exclude_rendered( 'status_taxonomy' );
		$this->hook_dashboardsummary_paired_post_summaries( 'status_taxonomy', 'main_posttype', TRUE );

		if ( is_admin() )
			$this->filter( 'prep_individual', 3, 8, 'admin', $this->base );
	}

	public function meta_init(): void
	{
		$this->add_posttype_fields_for( 'meta', 'main_posttype' );

		$this->filter( 'meta_field', 7, 9, FALSE, $this->base );
		$this->filter( 'meta_field_empty', 7, 9, FALSE, $this->base );

		$this->filter_module( 'iranian', 'default_posttype_identity_metakey', 2 );
		$this->filter_module( 'identified', 'default_posttype_identifier_metakey', 2 );
		$this->filter_module( 'identified', 'default_posttype_identifier_type', 2 );
		$this->filter_module( 'identified', 'possible_keys_for_identifier', 2 );
		$this->filter_module( 'static_covers', 'default_posttype_reference_metakey', 2 );
		$this->filter_module( 'tabloid', 'view_data_for_post', 3, 60 );
		$this->filter_module( 'papered', 'view_data_for_post', 4 );
		$this->filter_module( 'papered', 'view_list_item', 7 );

		$this->filter( 'linediscovery_data_for_post', 4, 12, FALSE, $this->base );
		$this->filter( 'paired_all_connected_to_args', 4, 18, 'clause', $this->base );
		$this->filter( 'searchselect_result_extra_for_post', 3, 22, FALSE, $this->base );

		$this->latechores__init_post_aftercare( $this->constant( 'main_posttype' ) );
	}

	public function importer_init(): void
	{
		$this->filter_module( 'importer', 'posts_insert', 2, 20, 'maketitle' );

		if ( ! static::factory()->enabled( 'identified', FALSE ) )
			return;

		$this->filter_module( 'importer', 'posts_source_id', 3 );
		$this->filter_module( 'importer', 'posts_matched', 4 );
		$this->filter_module( 'importer', 'posts_insert', 2 );
	}

	public function setup_ajax(): bool
	{
		if ( $posttype = $this->is_inline_save_posttype( 'main_posttype' ) ) {
			$this->coreadmin__unset_columns( $posttype );
			$this->coreadmin__hook_taxonomy_display_states( 'status_taxonomy' );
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
		if ( $this->is_screen_posttype( 'main_posttype', $screen ) ) {

			if ( 'post' === $screen->base ) {

				$this->_hook_editform_meta_summary( [
					'first_name'      => NULL,
					'last_name'       => NULL,
					'father_name'     => NULL,
					'identity_number' => NULL,
				] );

				$this->comments__handle_default_status( $screen->post_type );
				$this->posttypes__media_register_headerbutton( 'main_posttype' );
				$this->_hook_post_updated_messages( 'main_posttype' );
				$this->_hook_general_mainbox( $screen, 'main_posttype' );
				$this->_hook_editform_globalsummary();
				$this->metaboxcustom_add_metabox_excerpt( $screen, 'main_posttype' );

			} else if ( 'edit' === $screen->base ) {

				$this->filter_true( 'disable_months_dropdown', 12 );

				$this->modulelinks__register_headerbuttons();
				$this->_hook_bulk_post_updated_messages( 'main_posttype' );
				$this->coreadmin__hook_taxonomy_display_states( 'status_taxonomy' );
				$this->latechores__hook_admin_bulkactions( $screen );

				if ( $this->hook_taxonomy_parents_as_views( $screen, 'status_taxonomy' ) )
					$restricted = [
						'category_taxonomy'
					];

				else
					$restricted = [
						'status_taxonomy',
						'category_taxonomy',
					];

				$this->corerestrictposts__hook_screen_taxonomies( $restricted );

				// `$this->postmeta__hook_meta_column_row( $screen->post_type, TRUE );`
			}
		}
	}

	public function template_redirect(): void
	{
		if ( ! WordPress\IsIt::singularUI( $this->constant( 'main_posttype' ) ) )
			return;

		if ( $this->get_setting( 'insert_cover' ) )
			add_action( $this->hook_base( 'content', 'before' ),
				[ $this, 'insert_cover' ],
				$this->get_setting( 'insert_priority', -50 )
			);

		$this->hook_content_insert();
	}

	public function insert_cover( string $content ): void
	{
		if ( ! $this->is_content_insert( FALSE ) )
			return;

		ModuleTemplate::postImage( [
			'size' => WordPress\Media::getAttachmentImageDefaultSize( $this->constant( 'main_posttype' ), NULL, 'medium' ),
			'link' => 'attachment',
		] );
	}

	public function insert_content( string $content ): void
	{
		if ( ! $this->is_content_insert( FALSE ) )
			return;

		echo $this->wrap( ModuleTemplate::summary( [ 'echo' => FALSE ] ) );
	}

	public function dashboard_glance_items( array $items ): array
	{
		if ( $glance = $this->dashboard_glance_post( 'main_posttype', [ 'reports' ] ) )
			$items[] = $glance;

		return $items;
	}

	public function dashboard_widgets(): void
	{
		if ( $this->role_can( [ 'reports' ] ) )
			$this->add_dashboard_term_summary( 'status_taxonomy', [ $this->constant( 'main_posttype' ) ], FALSE );
	}

	protected function _render_mainbox_content(
		object $object,
		array|false $box,
		?string $context = NULL,
		?object $screen = NULL,
	): void {

		gEditorial\MetaBox::singleselectTerms( $object->ID, [
			'context'    => $context,
			'taxonomy'   => $this->constant( 'status_taxonomy' ),
			'posttype'   => $object->post_type,
			'empty_link' => FALSE,
		] );
	}

	public function binarypond_personage_discovery( $data, $request )
	{
		self::_log( $data ); // FIXME
	}

	public function the_title( string $title, mixed $post_id = NULL ): string
	{
		return $this->make_human_title( $post_id, 'display', $title, NULL, TRUE );
	}

	protected function latechores_post_aftercare( mixed $post ): bool|array
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		// NOTE: we use `export` context to store formal full-name as post-title
		if ( ! $posttitle = $this->make_human_title( $post, 'export', $post->post_title ) )
			return FALSE;

		$identity = ModuleTemplate::getMetaFieldRaw( 'identity_number', $post->ID );

		return [
			'post_title' => $posttitle,
			'post_name'  => $identity ?: Core\Text::formatSlug( $posttitle ),
		];
	}

	public function audit_get_default_terms( array $terms, string $taxonomy ): array
	{
		return Services\Modulation::isTaxonomyAudit( $taxonomy ) ? array_merge( $terms, [
			$this->constant( 'term_empty_identity_number' ) => _x( 'Empty Identity Number', 'Default Term: Audit', 'geditorial-personage' ),
		] ) : $terms;
	}

	public function prep_individual_admin( string $individual, string $raw, mixed $value ): string
	{
		if ( $link = WordPress\URL::searchAdmin( $individual, $this->constant( 'main_posttype' ) ) )
			return Core\Link::get( $individual, $link, TRUE );

		return $individual;
	}

	public function audit_auto_audit_save_post( array $terms, object $post, string $taxonomy, array $currents, bool $update ): array
	{
		if ( ! $this->is_posttype( 'main_posttype', $post ) )
			return $terms;

		if ( $exists = term_exists( $this->constant( 'term_empty_identity_number' ), $taxonomy ) ) {

			if ( ModuleTemplate::getMetaFieldRaw( 'identity_number', $post->ID ) )
				$terms = Core\Arraay::stripByValue( $terms, $exists['term_id'] );

			else
				$terms[] = $exists['term_id'];
		}

		return $terms;
	}

	public function meta_field_empty( mixed $meta, string $field_key, object $post, array $args, mixed $raw, array $field_args, ?string $context ): mixed
	{
		if ( ! empty( $meta ) )
			return $meta; // already filtered!

		if ( ! $this->is_posttype( 'main_posttype', $post ) )
			return $meta;

		switch ( $field_key ) {
			case 'fullname': return $this->make_human_title( $post, $context, FALSE );
		}

		return $meta;
	}

	// @REF: `Template::getMetaField()`
	public function meta_field( mixed $meta, string $field, object $post, array $args, mixed $raw, array $field_args, ?string $context ): mixed
	{
		switch ( $field ) {

			case 'first_name':
			case 'middle_name':
			case 'last_name':
			case 'fullname':
			case 'pseudonym':
			case 'father_name':
			case 'mother_name':
			case 'spouse_name':

				// in all contexts!
				return WordPress\Strings::cleanupChars( $meta );
		}

		return $meta;
	}

	public function iranian_default_posttype_identity_metakey( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'main_posttype' ) )
			return Services\PostTypeFields::getPostMetaKey( 'identity_number' );

		return $default;
	}

	public function identified_default_posttype_identifier_metakey( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'main_posttype' ) )
			return Services\PostTypeFields::getPostMetaKey( 'identity_number' );

		return $default;
	}

	public function identified_default_posttype_identifier_type( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'main_posttype' ) )
			return 'identity';

		return $default;
	}

	// TODO: move the list into `ModuleHelper`
	public function identified_possible_keys_for_identifier( array $keys, string $posttype ): array
	{
		if ( $posttype == $this->constant( 'main_posttype' ) )
			return array_merge( $keys, [
				'identity_number' => 'identity',
				'identity'        => 'identity',

				_x( 'Identity', 'Possible Identifier Key', 'geditorial-personage' ) => 'identity',

				'کد ملی' => 'identity',
				'کدملی'  => 'identity',
				'کد'     => 'identity',
				'كد'     => 'identity',
			] );

		return $keys;
	}

	public function static_covers_default_posttype_reference_metakey( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'main_posttype' ) )
			return Services\PostTypeFields::getPostMetaKey( 'identity_number' );

		return $default;
	}

	public function tabloid_view_data_for_post( array $data, object $post, ?string $context ): array
	{
		if ( $post->post_type !== $this->constant( 'main_posttype' ) )
			return $data;

		if ( ! WordPress\Post::can( $post, 'read_post' ) )
			return $data;

		if ( $vcard = ModuleTemplate::vcard( [ 'id' => $post, 'echo' => FALSE, 'default' => '' ] ) ) {
			$data['___sides']['meta'].= Core\HTML::wrap( gEditorial\Scripts::markupQRCodeSVG( $vcard, [ 'width' => 128, 'height' => 128, 'ecl' => 'H' ] ), '-qrcode-vcard' );
			// TODO: download VCard button after the qr-code
			$data['___flags'][] = 'needs-qrcode';
		}

		return $data;
	}

	public function papered_view_data_for_post( array $data, mixed $profile, mixed $source, ?string $context ): array
	{
		if ( ! $post = WordPress\Post::get( $source ) )
			return $data;

		if ( $post->post_type !== $this->constant( 'main_posttype' ) )
			return $data;

		if ( $fullname = $this->make_human_title( $post, 'print' ) )
			$data['source']['rendered']['posttitle'] = $fullname;

		if ( $familyfirst = $this->make_human_title( $post, 'familyfirst' ) )
			$data['source']['rendered']['familyfirst'] = $familyfirst;

		// NOTE: must be raw, the filtered is available on `metadata.identity_number`
		if ( $identity = ModuleTemplate::getMetaFieldRaw( 'identity_number', $post->ID ) )
			$data['source']['rendered']['identity'] = $identity;

		if ( $vcard = ModuleTemplate::vcard( [ 'id' => $post, 'echo' => FALSE, 'default' => '' ] ) )
			$data['source']['rendered']['vcarddata'] = $vcard;

		if ( in_array( 'needs-securitytoken', $data['profile']['flags'], TRUE ) )
			$data['tokens'][] = Services\SemiSecure::generateToken( $post->post_type, $identity, $fullname );

		return $data;
	}

	public function papered_view_list_item( array $row, mixed $item, $index, mixed $source, mixed $profile, ?string $context, array $list ): array
	{
		if ( ! $post = WordPress\Post::get( $item ) )
			return $row;

		if ( $post->post_type !== $this->constant( 'main_posttype' ) )
			return $row;

		if ( $fullname = $this->make_human_title( $post, 'print' ) )
			$row['rendered']['posttitle'] = $fullname;

		if ( $familyfirst = $this->make_human_title( $post, 'familyfirst' ) )
			$row['rendered']['familyfirst'] = $familyfirst;

		// NOTE: must be raw, the filtered is available on `metadata.identity_number`
		if ( $identity = ModuleTemplate::getMetaFieldRaw( 'identity_number', $post->ID ) )
			$row['rendered']['identity'] = $identity;

		if ( $vcard = ModuleTemplate::vcard( [ 'id' => $post, 'echo' => FALSE, 'default' => '' ] ) )
			$row['rendered']['vcarddata'] = $vcard;

		if ( in_array( 'needs-securitytoken', $row['flags'], TRUE ) )
			$row['tokens'][] = Services\SemiSecure::generateToken( $post->post_type, $identity, $fullname );

		return $row;
	}

	// NOTE: only runs in lieu of `Identified` module on import!
	public function importer_posts_source_id( mixed $source_id, string $posttype, mixed $raw ): mixed
	{
		if ( empty( $source_id ) )
			return NULL;

		if ( $posttype !== $this->constant( 'main_posttype' ) )
			return $source_id;

		if ( $this->get_setting( 'import_check_identity_number', TRUE ) )
			return Core\Validation::sanitizeIdentityNumber( $source_id );

		return $source_id;
	}

	// NOTE: only runs in lieu of `Identified` module on import!
	public function importer_posts_matched( false|int $matched, mixed $source_id, string $posttype, mixed $raw ): false|int
	{
		if ( ! empty( $matched ) )
			return $matched;

		if ( $posttype !== $this->constant( 'main_posttype' ) )
			return $matched;

		// NOTE: checks for post-type matched!
		if ( $post_id = Services\PostTypeFields::getPostByField( 'identity_number', $source_id, $posttype, TRUE ) )
			return $post_id;

		return $matched;
	}

	// NOTE: only runs in lieu of `Identified` module on import!
	public function importer_posts_insert( array|false $data, array $arguments ): array|false
	{
		if ( FALSE === $data )
			return $data; // already aborted!

		if ( ! empty( $data['ID'] ) )
			return $data; // already found!

		if ( $arguments['posttype'] !== $this->constant( 'main_posttype' ) )
			return $data;

		// meta fields not supported
		if ( ! $this->has_posttype_fields_support( 'main_posttype', 'meta' ) )
			return $data;

		// Only if post is new and no identity being saved!
		if ( empty( $arguments['prepared']['meta__identity_number'][0] ) && ! empty( $arguments['source_id'] ) ) {

			$metakey   = Services\PostTypeFields::getPostMetaKey( 'identity_number' );
			$sanitized = $this->get_setting( 'import_check_identity_number', TRUE )
				? Core\Validation::sanitizeIdentityNumber( $arguments['source_id'] )
				: Core\Text::trim( Core\Number::translate( $arguments['source_id'] ) );

			if ( $sanitized && $metakey && empty( $data['meta_input'][$metakey] ) )
				$data['meta_input'][$metakey] = $sanitized;
		}

		return $data;
	}

	// NOTE: always runs on import!
	public function importer_posts_insert_maketitle( array|false $data, array $arguments ): array|false
	{
		if ( FALSE === $data )
			return $data; // already aborted!

		if ( ! empty( $data['ID'] ) )
			return $data; // already found!

		if ( $arguments['posttype'] !== $this->constant( 'main_posttype' ) )
			return $data;

		if ( ! empty( $data['post_title'] ) || ! $this->get_setting( 'import_fill_post_title', TRUE ) )
			return $data;

		if ( ! $this->has_posttype_fields_support( 'main_posttype', 'meta' ) )
			return $data; // meta-fields are not supported!

		$names = [];

		foreach ( $this->_get_human_name_metakeys( FALSE ) as $key ) {

			$metakey = sprintf( 'meta__%s', $key );

			$names[$key] = ( array_key_exists( $metakey, $arguments['prepared'] ) && ! empty( $arguments['prepared'][$metakey][0] ) )
				? $arguments['prepared'][$metakey][0]
				: '';
		}

		// Generates title by meta fields with name prepared parts.
		$data['post_title'] = $this->make_human_title( FALSE, 'import', '', $names );

		return $data;
	}

	// NOTE: `$post` may not be available!
	public function make_human_title( mixed $post = NULL, ?string $context = NULL, false|string $fallback = FALSE, ?array $names = NULL, bool $checks = FALSE ): false|string
	{
		if ( $checks ) {

			if ( ! gEditorial()->enabled( 'meta' ) )
				return $fallback;

			if ( ! $post = WordPress\Post::get( $post ) )
				return $fallback;

			if ( ! $this->is_posttype( 'main_posttype', $post ) )
				return $fallback;
		}

		$context ??= 'display';

		if ( $post && ! empty( $this->cache['fullnames'][$context][$post->ID] ) )
			return $this->cache['fullnames'][$context][$post->ID];

		if ( empty( $this->cache['fullnames'] ) )
			$this->cache['fullnames'] = [];

		if ( empty( $this->cache['fullnames'][$context] ) )
			$this->cache['fullnames'][$context] = [];

		if ( ! ( $names ??= $this->_get_human_names( $post ) ) )
			return $fallback;

		$fullname = $this->filters( 'make_human_title',
			Services\Individuals::makeFullname( $names, $context, $fallback ),
			$context,
			$post,
			$names,
			$fallback,
			$checks
		);

		if ( ! $post )
			return $fullname;

		return $this->cache['fullnames'][$context][$post->ID] = $fullname;
	}

	private function _get_human_names( mixed $post, bool $checks = FALSE ): false|array
	{
		static $cache = [];

		if ( $checks ) {

			if ( ! gEditorial()->enabled( 'meta' ) )
				return FALSE;

			if ( ! $post = WordPress\Post::get( $post ) )
				return FALSE;

			if ( ! $this->is_posttype( 'main_posttype', $post ) )
				return FALSE;
		}

		if ( empty( $post ) )
			return [];

		if ( ! empty( $cache[$post->ID] ) )
			return $cache[$post->ID];

		$names = [];

		foreach ( $this->_get_human_name_metakeys( $post ) as $key )
			$names[$key] = ModuleTemplate::getMetaFieldRaw( $key, $post->ID ) ?: '';

		return $cache[$post->ID] = $names;
	}

	private function _get_human_name_metakeys( mixed $post = NULL, bool $filtered = TRUE ): array
	{
		$keys  = [
			'first_name',
			'middle_name',
			'last_name',
			'fullname',
			'father_name',
			'mother_name',
		];

		return $filtered
			? array_filter( $this->filters( 'human_name_metakeys', $keys, $post ) )
			: $keys;
	}

	public function linediscovery_data_for_post( mixed $discovered, array $row, array $posttypes, bool $insert ): mixed
	{
		if ( ! is_null( $discovered ) )
			return $discovered;

		if ( ! $this->constant_in( 'main_posttype', $posttypes ) )
			return $discovered;

		$type   = $this->constant( 'main_posttype' );
		$status = WordPress\Status::acceptable( $type, 'search' );

		$this->cache['possible_keys'] ??= Core\Arraay::prepString( [
			'post_title',
			'title',
			gEditorial\Info::getPosttypePropTitle( 'post_title', $type, 'linediscovery' ),
			Services\CustomPostType::getLabel( $type, 'name' ),
			Services\CustomPostType::getLabel( $type, 'singular_name' ),
			Services\CustomPostType::getLabel( $type, 'menu_name' ),
			// TODO: maybe `fullname` as post title!
		] );

		foreach ( $this->cache['possible_keys'] as $key ) {

			if ( ! array_key_exists( $key, $row ) )
				continue;

			if ( ! $title = Core\Text::trim( $row[$key] ) )
				continue;

			// NOTE: only support titles
			$search = WordPress\Post::getByTitle(
				$title,
				$type,
				'ids',
				$status,
			);

			if ( count( $search ) )
				return reset( $search );
		}

		return NULL;
	}

	public function paired_all_connected_to_args_status( array $args, object $post, array $posttypes, ?string $context ): array
	{
		if ( in_array( $context, [
			'restapi',
			'reports',
			'columns',
			'pointers',
			'overview',
			'staticcovers',
			'counts',
		], TRUE ) )
			return $args;

		if ( count( $posttypes ) > 1 && $this->constant( 'main_posttype' ) !== $posttypes[0] )
			return $args;

		if ( empty( $args['tax_query'] ) )
			$args['tax_query'] = [];

		$args['tax_query']['relation'] = 'AND';
		$args['tax_query'][] = [
			'taxonomy' => $this->constant( 'status_taxonomy' ),
			'terms'    => $this->get_setting( 'public_statuses', [] ),
			'field'    => 'term_id',
		];

		return $args;
	}

	public function paired_all_connected_to_args_clause( array $args, object $post, array $posttypes, ?string $context ): array
	{
		if ( count( $posttypes ) > 1 && $this->constant( 'main_posttype' ) !== $posttypes[0] )
			return $args;

		if ( empty( $args['meta_query'] ) )
			$args['meta_query'] = [];

		$args['meta_query']['relation'] = 'AND';

		$args['meta_query']['last_name_clause'] = [
			'key'     => Services\PostTypeFields::getPostMetaKey( 'last_name' ),
			'compare' => 'EXISTS',
		];

		$args['meta_query']['first_name_clause'] = [
			'key'     => Services\PostTypeFields::getPostMetaKey( 'first_name' ),
			'compare' => 'EXISTS',
		];

		$args['orderby'] = [
			'last_name_clause'  => 'ASC',
			'first_name_clause' => 'ASC',
		];

		return $args;
	}

	// NOTE: late overrides of the fields values and keys
	public function searchselect_result_extra_for_post( array $data, mixed $post, array $queried ): array
	{
		if ( empty( $queried['context'] )
			|| in_array( $queried['context'], [ 'select2', 'pairedimports' ], TRUE ) )
			return $data;

		if ( ! $post = WordPress\Post::get( $post ) )
			return $data;

		if ( $this->constant( 'main_posttype' ) !== $post->post_type )
			return $data;

		if ( $identity = ModuleTemplate::getMetaFieldRaw( 'identity_number', $post->ID ) )
			$data['identity'] = $identity;

		if ( $fullname = $this->make_human_title( $post, 'export' ) )
			$data['fullname'] = $fullname;

		return $data;
	}

	// TODO: move this up!
	public function sanitize_passport_number( mixed $data, array $field, mixed $post ): string
	{
		if ( ! $data = Core\Text::force( $data ) )
			return '';

		if ( WordPress\Strings::isEmpty( $data ) )
			return '';

		$sanitized = Core\Number::translate( trim( $data ) );
		$sanitized = Core\Text::stripAllSpaces( strtoupper( $sanitized ) );

		return $sanitized ?: '';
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

				if ( Services\Tablelist::isAction( ModuleSettings::ACTION_PARSE_POOL ) ) {

					if ( ! ModuleSettings::handleTool_parse_pool() )
						WordPress\Redirect::doReferer( 'huh' );

				} else {

					WordPress\Redirect::doReferer( 'huh' );
				}
			}
		}
	}

	protected function render_tools_html( string $uri, string $sub, string $action, string $context ): bool
	{
		echo ModuleSettings::toolboxColumnOpen( _x( 'Personage Tools', 'Header', 'geditorial-personage' ) );

			// TODO: move to `gizmos`
			ModuleSettings::renderCard_parse_pool();

		echo '</div>';
		return TRUE;
	}

	public function reports_settings( string $sub ): void
	{
		if ( $this->check_settings( $sub, 'reports', 'per_page' ) )
			$this->modulelinks__register_posttype_export_headerbuttons( 'main_posttype', 'reports', FALSE );
	}

	protected function render_reports_html( string $uri, string $sub, string $action, string $context ): bool
	{
		if ( ! $this->posttype_overview_render_table( 'main_posttype', $uri, $sub ) )
			return gEditorial\Info::renderNoReportsAvailable();

		return TRUE;
	}

	public function imports_settings( string $sub ): void
	{
		$this->check_settings( $sub, 'imports', 'per_page' );
	}

	protected function render_imports_html( string $uri, string $sub, string $action, string $context ): bool
	{
		echo ModuleSettings::toolboxColumnOpen( _x( 'Personage Imports', 'Header', 'geditorial-personage' ) );

		$available = FALSE;
		$fullname  = Services\PostTypeFields::isAvailable( 'fullname', $this->constant( 'main_posttype' ), 'meta' );
		$parser    = Services\Individuals::isParserAvailable();

		if ( $fullname && $parser ) {

			ModuleSettings::renderCard_from_fullname( $fullname );

			$available = TRUE;
		}

		if ( ! $available )
			gEditorial\Info::renderNoImportsAvailable();

		ModuleSettings::toolboxAfterLinks( $this->get_module_links( TRUE ) );

		echo '</div>';
		return TRUE;
	}

	protected function render_imports_html_before( string $uri, string $sub, string $action, string $context ): bool
	{
		if ( $this->_do_import_from_fullname( $sub ) )
			return FALSE; // avoid further UI

		return TRUE;
	}

	private function _do_import_from_fullname( ?string $sub ): bool
	{
		if ( ! self::do( [
			ModuleSettings::ACTION_PARSE_FULLNAME,
			ModuleSettings::ACTION_DELETE_FULLNAME,
			ModuleSettings::ACTION_FROM_FULLNAME,
		] ) )
			return FALSE;

		$posttype = $this->constant( 'main_posttype' );

		if ( ! $fullname = Services\PostTypeFields::isAvailable( 'fullname', $posttype, 'meta' ) )
			return gEditorial\Info::renderNotSupportedField();

		$this->raise_resources();

		return ModuleSettings::handleImport_from_fullname(
			$posttype,
			$fullname,
			Services\PostTypeFields::isAvailable( 'first_name', $posttype, 'meta' ),
			Services\PostTypeFields::isAvailable( 'middle_name', $posttype, 'meta' ),
			Services\PostTypeFields::isAvailable( 'last_name', $posttype, 'meta' ),
			$this->get_sub_limit_option( $sub, 'imports' )
		);
	}
}

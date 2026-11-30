<?php namespace geminorum\gEditorial\Modules\Trained;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Trained extends gEditorial\Module
{
	use Internals\AdminPage;
	use Internals\BulkExports;
	use Internals\CoreAdmin;
	use Internals\CoreDashboard;
	use Internals\CoreMenuPage;
	use Internals\CoreRestrictPosts;
	use Internals\LateChores;
	use Internals\PairedAdmin;
	use Internals\PairedCore;
	use Internals\PairedFront;
	use Internals\PairedImports;
	use Internals\PairedMetaBox;
	use Internals\PairedMetaBoxTable;
	use Internals\PairedRest;
	use Internals\PairedRowActions;
	use Internals\PairedTools;
	use Internals\PostDate;
	use Internals\PostMeta;
	use Internals\PostTypeFields;
	use Internals\PostTypeOverview;
	use Internals\TemplatePostType;

	protected $deafults  = [ 'multiple_instances' => TRUE ];
	protected $positions = [ 'primary_posttype' => 3 ];
	protected $supports  = [
		'primary_posttype' => [
			'title',
			'excerpt',
			'author',
			'thumbnail',
			'comments',
			'custom-fields',
			'page-attributes',
		],
	];

	public static function module(): array
	{
		return [
			'name'     => 'trained',
			'title'    => _x( 'Trained', 'Modules: Trained', 'geditorial-admin' ),
			'desc'     => _x( 'Training Management', 'Modules: Trained', 'geditorial-admin' ),
			'icon'     => [ 'misc-16', 'person-arms-up' ],
			'access'   => 'beta',
			'keywords' => [
				'training',
				'multipaired',
				'crm-feature',
			],
		];
	}

	protected function get_global_settings(): array
	{
		$roles = $this->get_settings_default_roles();

		return [
			'_general' => [
				'paired_force_parents',
				'paired_globalsummary' => [ NULL, TRUE ],
				'paired_manage_restricted',
				[
					'field'       => 'subterms_support',
					'title'       => _x( 'Training Levels', 'Settings', 'geditorial-trained' ),
					'description' => _x( 'Substitute taxonomy for the trainings and supported post-types.', 'Settings', 'geditorial-trained' ),
				],
				'paired_exclude_terms' => [
					NULL,
					$this->constant( 'primary_taxonomy' ),
					$this->get_taxonomy_label( 'primary_taxonomy', 'no_terms' ),
				],
			],
			'posttypes_option' => 'posttypes_option',
			'_supports'        => [
				'override_dates',
				'assign_default_term',
				'comment_status',
				'thumbnail_support',
				$this->settings_supports_option( 'primary_posttype' ),
			],
			'_roles' => [
				'custom_captype',
				'reports_roles' => [ NULL, $roles ],
				'imports_roles' => [ NULL, $roles ],
				'tools_roles'   => [ NULL, $roles ],
			],
			'_editlist' => [
				'admin_bulkactions',
				'show_in_quickedit' => [ $this->get_taxonomy_show_in_quickedit_desc( 'status_taxonomy' ), '1' ],
			],
			'_frontend' => [
				'contents_viewable',
			],
			'_reports' => [
				'append_identifier_code',
				'overview_taxonomies' => [ NULL, $this->get_posttype_taxonomies_list( 'primary_posttype' ) ],
				'overview_fields'     => [ NULL, $this->get_posttype_fields_list( 'primary_posttype', 'meta' ) ],
				'overview_units'      => [ NULL, $this->get_posttype_fields_list( 'primary_posttype', 'units' ) ],
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'primary_posttype' => 'training_course',
			'primary_taxonomy' => 'training_category',
			'primary_paired'   => 'trainings',
			'primary_subterm'  => 'training_level',
			'program_taxonomy' => 'training_program',
			'span_taxonomy'    => 'training_span',
			'type_taxonomy'    => 'training_type',
			'status_taxonomy'  => 'training_status',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [

				/**
				 * `Training` is both countable and uncountable. Usually,
				 * referring to a process, it is uncountable and has no plural.
				 *
				 * It is sometimes used to mean "a specific training event",
				 * and is then countable, and has the plural `trainings`.
				 * The OED has examples of this use going back to 1578,
				 * with the plural recorded from 1598.
				 *
				 * @source https://english.stackexchange.com/a/354633
				 * @link https://englishbusiness.de/en/blog/training-or-trainings-what-is-the-correct-plural-form/
				 */

				'primary_posttype' => _n_noop( 'Training Course', 'Training Courses', 'geditorial-trained' ),
				'primary_paired'   => _n_noop( 'Training Course', 'Training Courses', 'geditorial-trained' ),
				'primary_taxonomy' => _n_noop( 'Training Category', 'Training Categories', 'geditorial-trained' ),
				'primary_subterm'  => _n_noop( 'Training Level', 'Training Levels', 'geditorial-trained' ),
				'program_taxonomy' => _n_noop( 'Training Program', 'Training Programs', 'geditorial-trained' ),
				'span_taxonomy'    => _n_noop( 'Training Span', 'Training Spans', 'geditorial-trained' ),
				'type_taxonomy'    => _n_noop( 'Training Type', 'Training Types', 'geditorial-trained' ),
				'status_taxonomy'  => _n_noop( 'Training Status', 'Training Statuses', 'geditorial-trained' ),
			],
			'labels' => [
				'primary_posttype' => [
					'menu_name'      => _x( 'Trainings', 'Label: `menu_name`', 'geditorial-trained' ),
					'featured_image' => _x( 'Training Poster', 'Label: Featured Image', 'geditorial-trained' ),
					'metabox_title'  => _x( 'The Training', 'Label: MetaBox Title', 'geditorial-trained' ),
				],
				'primary_paired' => [
					'metabox_title' => _x( 'In This Training', 'Label: MetaBox Title', 'geditorial-trained' ),
				],
				'primary_taxonomy' => [
					'menu_name' => _x( 'Categories', 'Label: Menu Name', 'geditorial-trained' ),
				],
				'program_taxonomy' => [
					'menu_name' => _x( 'Programs', 'Label: Menu Name', 'geditorial-trained' ),
				],
				'span_taxonomy' => [
					'menu_name' => _x( 'Spans', 'Label: Menu Name', 'geditorial-trained' ),
				],
				'type_taxonomy' => [
					'menu_name' => _x( 'Types', 'Label: Menu Name', 'geditorial-trained' ),
				],
				'status_taxonomy' => [
					'menu_name' => _x( 'Statuses', 'Label: Menu Name', 'geditorial-trained' ),
				],
			],
		];

		if ( ! is_admin() )
			return $strings;

		$strings['notices'] = [
			'empty'    => _x( 'There is no training information available!', 'Notice', 'geditorial-trained' ),
			'noaccess' => _x( 'You do not have the necessary permission to manage the training information.', 'Notice', 'geditorial-trained' ),
		];

		$strings['misc'] = [
			/* translators: `%s`: item count */
			'tabloid_paired_posttype'  => _x( 'Training Attendees (%s)', 'Misc: `tabloid_paired_posttype`', 'geditorial-trained' ),
			/* translators: `%s`: item count */
			'tabloid_paired_supported' => _x( 'Training Courses (%s)', 'Misc: `tabloid_paired_supported`', 'geditorial-trained' ),
			'column_icon_title'        => _x( 'Training Courses', 'Misc: `column_icon_title`', 'geditorial-trained' ),
		];

		$strings['metabox'] = [
			/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
			'listbox_title' => _x( 'Attendees on &ldquo;%1$s&rdquo;', 'MetaBox: `listbox_title`', 'geditorial-trained' ),
		];

		return $strings;
	}

	protected function define_default_terms(): array
	{
		return [
			'primary_subterm' => [
				'preliminary'  => _x( 'Preliminary', 'Subterm Taxonomy: Default Term', 'geditorial-trained' ),
				'intermediate' => _x( 'Intermediate', 'Subterm Taxonomy: Default Term', 'geditorial-trained' ),
				'advanced'     => _x( 'Advanced', 'Subterm Taxonomy: Default Term', 'geditorial-trained' ),
				'special'      => _x( 'Special', 'Subterm Taxonomy: Default Term', 'geditorial-trained' ),
			],
			'status_taxonomy' => [
				// TODO: finish the list
				'planned'  => _x( 'Planned', 'Status Taxonomy: Default Term', 'geditorial-trained' ),
				'canceled' => _x( 'Canceled', 'Status Taxonomy: Default Term', 'geditorial-trained' ),
				'held'     => _x( 'Held', 'Status Taxonomy: Default Term', 'geditorial-trained' ),
			],
			'span_taxonomy' => gEditorial\Datetime::getYears( '-5 years' ),
		];
	}

	protected function get_global_fields(): array
	{
		$posttype = $this->constant( 'primary_posttype' );

		return [
			'meta' => [
				$posttype => [
					'over_title' => [ 'type' => 'title_before' ],
					'sub_title'  => [ 'type' => 'title_after' ],
					'url'        => [ 'type' => 'title_link' ],
					'lead'       => [ 'type' => 'postbox_html' ],

					'print_title' => [ 'type' => 'text' ],
					'print_date'  => [ 'type' => 'date' ],

					'content_embed_url' => [ 'type' => 'embed' ],
					'text_source_url'   => [ 'type' => 'text_source' ],
					'audio_source_url'  => [ 'type' => 'audio_source' ],
					'video_source_url'  => [ 'type' => 'video_source' ],
					'image_source_url'  => [ 'type' => 'image_source' ],

					'event_summary' => [ 'type' => 'text' ],
					'date'          => [ 'type' => 'date',     'quickedit' => TRUE ],
					'datetime'      => [ 'type' => 'datetime', 'quickedit' => TRUE ],
					'datestart'     => [ 'type' => 'datetime', 'quickedit' => TRUE ],
					'dateend'       => [ 'type' => 'datetime', 'quickedit' => TRUE ],
					'distance'      => [ 'type' => 'distance', 'quickedit' => TRUE ],
					'duration'      => [ 'type' => 'duration', 'quickedit' => TRUE ],

					'venue_string'   => [ 'type' => 'venue', 'quickedit' => TRUE ],
					'contact_string' => [ 'type' => 'contact' ],
					'website_url'    => [ 'type' => 'link' ],
					'email_address'  => [ 'type' => 'email' ],

					'notes'       => [ 'type' => 'note' ],
					'itineraries' => [ 'type' => 'note' ],

					'featured_people' => [
						'title'       => _x( 'Instructors', 'Field Title', 'geditorial-trained' ),
						'description' => _x( 'People Who Participate as Instructors in This Training Course', 'Field Description', 'geditorial-trained' ),
						'type'        => 'people',
						'quickedit'   => TRUE,
						'order'       => 90,
					],

					'training_code' => [
						'title'       => _x( 'Training Code', 'Field Title', 'geditorial-trained' ),
						'description' => _x( 'Unique Training Code', 'Field Description', 'geditorial-trained' ),
						'type'        => 'code',
						'quickedit'   => TRUE,
						'bulkedit'    => FALSE,
						'icon'        => 'nametag',
						'order'       => 100,
					],
				],
			],
			'units' => [
				$posttype => [
					'total_days'   => [ 'type' => 'day',    'data_unit' => 'day'    ],
					'total_hours'  => [ 'type' => 'hour',   'data_unit' => 'hour'   ],
					'total_people' => [ 'type' => 'person', 'data_unit' => 'person' ],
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

		$this->filter_module( 'identified', 'default_posttype_identifier_metakey', 2 );
		$this->filter_module( 'identified', 'default_posttype_identifier_type', 2 );
		$this->filter_module( 'static_covers', 'default_posttype_reference_metakey', 2 );

		$this->filter( 'pairedimports_import_types', 4, 20, FALSE, $this->base );
		$this->action( 'posttypefields_import_raw_data', 5, 9, FALSE, $this->base );

		$this->pairedcore__hook_append_identifier_code( 'training_code' );

		if ( $this->get_setting( 'override_dates', TRUE ) )
			$this->latechores__init_post_aftercare( $this->constant( 'primary_posttype' ) );
	}

	public function units_init(): void
	{
		$this->add_posttype_fields_for( 'units', 'primary_posttype' );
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

		$this->register_taxonomy( 'program_taxonomy', [
			'hierarchical'      => TRUE,
			'meta_box_cb'       => NULL,
			'show_admin_column' => TRUE,
		], 'primary_posttype', [
			'is_viewable'    => $viewable,
			'custom_captype' => $captype,
		] );

		$this->register_taxonomy( 'span_taxonomy', [
			'hierarchical'       => TRUE,
			'meta_box_cb'        => '__checklist_reverse_terms_callback',
			'show_admin_column'  => TRUE,
			'show_in_quick_edit' => TRUE,
		], 'primary_posttype', [
			'is_viewable'    => $viewable,
			'custom_captype' => $captype,
			'admin_managed'  => TRUE,
		] );

		$this->register_taxonomy( 'type_taxonomy', [
			'hierarchical'       => TRUE,
			'show_admin_column'  => TRUE,
			'show_in_quick_edit' => TRUE,
		], 'primary_posttype', [
			'is_viewable'     => $viewable,
			'custom_icon'     => 'screenoptions',
			'custom_captype'  => $captype,
			'admin_managed'   => TRUE,
			'single_selected' => TRUE,
		] );

		$this->register_taxonomy( 'status_taxonomy', [
			'hierarchical'       => TRUE,
			'show_in_quick_edit' => (bool) $this->get_setting( 'show_in_quickedit', TRUE ),
		], 'primary_posttype', [
			'is_viewable'     => $viewable,
			'custom_captype'  => $captype,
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

		if ( $this->get_setting( 'paired_globalsummary', TRUE ) )
			$this->filter( 'paired_globalsummary_for_post', 3, 12, FALSE, $this->base );
		else
			$this->filter_module( 'tabloid', 'post_summaries', 4, 90, 'paired_supported' );

		$this->hook_paired_static_covers_lineup();
		$this->hook_paired_tabloid_exclude_rendered();
		$this->hook_paired_tabloid_post_summaries_by_paired();
		$this->action_module( 'pointers', 'post', 6, 201, 'paired_posttype' );
		$this->filter_module( 'tabloid', 'post_summaries', 4, 120, 'paired_exports' );
		$this->filter_module( 'tabloid', 'post_summaries', 4, 220, 'paired_posttype' );
		$this->filter( 'bulk_exports_get_post_taxonomies', 2, 9, 'exclude_paired', $this->base );

		if ( is_admin() )
			return;

		$this->_hook_paired_override_term_link();
	}

	public function setup_ajax(): bool
	{
		if ( $posttype = $this->is_inline_save_posttype( 'primary_posttype' ) ) {
			$this->coreadmin__unset_columns( $posttype );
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

				$this->comments__handle_default_status( $screen->post_type );
				$this->posttypes__media_register_headerbutton( 'primary_posttype' );
				$this->_hook_post_updated_messages( 'primary_posttype' );
				$this->_hook_paired_mainbox( $screen );
				$this->pairedmetabox__hook_tablebox( $screen );
				$this->pairedcore__hook_sync_paired();

			} else if ( 'edit' === $screen->base ) {

				$this->filter_true( 'disable_months_dropdown', 12 );

				$this->modulelinks__register_headerbuttons();
				$this->latechores__hook_admin_bulkactions( $screen );
				$this->postmeta__hook_meta_column_row( $screen->post_type, TRUE );
				$this->coreadmin__unset_columns( $screen->post_type );
				$this->coreadmin__unset_views( $screen->post_type );
				$this->coreadmin__hook_admin_ordering( $screen->post_type, 'date' );
				$this->_hook_bulk_post_updated_messages( 'primary_posttype' );
				$this->pairedcore__hook_sync_paired();
				$this->pairedadmin__hook_tweaks_column_connected( $screen->post_type );
				$this->corerestrictposts__hook_screen_taxonomies( [
					'primary_taxonomy',
					'primary_subterm',
					'program_taxonomy',
					'span_taxonomy',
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
				$this->pairedmetabox__hook_informedbox( $screen );

			} else if ( 'edit' === $screen->base ) {

				$this->_hook_paired_store_metabox( $screen->post_type );
				// `$this->paired__hook_tweaks_column( $screen->post_type, 8 );`
				// `$this->paired__hook_screen_restrictposts();`
			}
		}

		// only for supported post-types
		$this->remove_taxonomy_submenu( $subterms );

		$this->modulelinks__hook_calendar_linked_post( $screen );
	}

	public function admin_menu(): void
	{
		$this->_hook_submenu_adminpage( 'importitems', 'exist' );
	}

	public function dashboard_glance_items( array $items ): array
	{
		if ( $glance = $this->dashboard_glance_post( 'primary_posttype', [ 'reports' ] ) )
			$items[] = $glance;

		return $items;
	}

	protected function _render_mainbox_content(
		object $object,
		array|false $box,
		?string $context = NULL,
		?object $screen  = NULL,
	): void {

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

		gEditorial\MetaBox::fieldPostMenuOrder( $object );
	}

	public function identified_default_posttype_identifier_metakey( string $default, string $posttype ): string
	{
		if ( $posttype == $this->constant( 'primary_posttype' ) )
			return Services\PostTypeFields::getPostMetaKey( 'training_code' );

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
			return Services\PostTypeFields::getPostMetaKey( 'training_code' );

		return $default;
	}

	// NOTE: only returns selected supported crossing fields
	public function pairedimports_import_types( array $types, mixed $linked, ?array $posttypes, string $module_key ): array
	{
		if ( ! Core\Arraay::exists( $this->posttypes(), $posttypes ) )
			return $types;

		if ( $field = Services\PostTypeFields::isAvailable( 'training_code', $this->constant( 'primary_posttype' ), 'meta' ) )
			return array_merge( $types, [
				$field['name'] => $field['title'],
			] );

		return $types;
	}

	public function posttypefields_import_raw_data( mixed $post, mixed $data, bool $override, bool $check_access, ?string $module ): void
	{
		if ( empty( $data ) || empty( $data['training_code'] ) || $module !== 'meta' )
			return;

		if ( ! $post = WordPress\Post::get( $post ) )
			return;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return;

		$this->posttypefields_connect_paired_by( 'training_code', $data['training_code'], $post );
	}

	protected function latechores_post_aftercare( mixed $post ): bool|array
	{
		return $this->postdate__get_post_data_for_latechores(
			$post,
			Services\PostTypeFields::getPostDateMetaKeys(),
		);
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
			_x( 'Training Course Tools', 'Header', 'geditorial-trained' ) );

			$this->paired_tools_render_card( $uri, $sub );

			if ( $this->get_setting( 'override_dates', TRUE ) )
				$this->postdate__render_card_override_dates(
					$uri,
					$sub,
					$this->constant( 'primary_posttype' ),
					_x( 'Training Course Date from Meta-data', 'Card', 'geditorial-trained' ),
				);

			gEditorial\Settings::toolboxAfterLinks( $this->get_module_links( TRUE ) );

		echo '</div>';
		return TRUE;
	}

	protected function render_tools_html_before( string $uri, string $sub, string $action, string $context ): bool
	{
		if ( FALSE === $this->postdate__render_before_override_dates(
			$this->constant( 'primary_posttype' ),
			Services\PostTypeFields::getPostDateMetaKeys(),
			$uri,
			$sub,
			'tools',
		) )
			return FALSE;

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

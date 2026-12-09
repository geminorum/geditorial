<?php namespace geminorum\gEditorial\Modules\Equipped;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\WordPress;

class Equipped extends gEditorial\Module
{
	use Internals\BulkExports;
	use Internals\CoreAdmin;
	use Internals\CoreCapabilities;
	use Internals\CoreDashboard;
	use Internals\CoreMenuPage;
	use Internals\CoreRestrictPosts;
	use Internals\DashboardSummary;
	use Internals\MetaBoxSupported;
	use Internals\TaxonomyOverview;
	use Internals\TemplateTaxonomy;

	protected $disable_no_posttypes = TRUE;

	public static function module(): array
	{
		return [
			'name'     => 'equipped',
			'title'    => _x( 'Equipped', 'Modules: Equipped', 'geditorial-admin' ),
			'desc'     => _x( 'Items of Equipment', 'Modules: Equipped', 'geditorial-admin' ),
			'icon'     => [ 'misc-16', 'tools' ],
			'access'   => 'beta',
			'keywords' => [
				'equipment',
				'taxmodule',
				'crm-feature',
			],
		];
	}

	protected function get_global_settings(): array
	{
		$terms = WordPress\Taxonomy::listTerms( $this->constant( 'main_taxonomy' ) );
		$empty = $this->get_taxonomy_label( 'main_taxonomy', 'no_items_available', NULL, 'no_terms' );

		return [
			'posttypes_option' => 'posttypes_option',
			'_roles'           => $this->corecaps_taxonomy_get_roles_settings( 'main_taxonomy', TRUE, TRUE, $terms, $empty ),
			'_dashboard'       => [
				'dashboard_widgets',
				'summary_parents',
				'summary_excludes' => [ NULL, $terms, $empty ],
				'summary_scope',
				'summary_drafts',
				'count_not',
			],
			'_editpost' => [
				'metabox_advanced',
				'selectmultiple_term' => [ NULL, TRUE ],
			],
			'_editlist' => [
				'admin_restrict',
				'auto_term_parents',
				'show_in_quickedit' => [ $this->get_taxonomy_show_in_quickedit_desc( 'main_taxonomy' ) ],
			],
			'_frontend' => [
				'contents_viewable',
				'show_in_navmenus',
				'archive_override',
			],
			'_units' => [
				'units_posttypes' => [ NULL, $this->get_settings_posttypes_parents() ],
			],
			'_constants' => [
				'main_taxonomy_constant' => [ NULL, 'equipment' ],
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'main_taxonomy' => 'equipment',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [
				'main_taxonomy' => _n_noop( 'Equipment Item', 'Equipment Items', 'geditorial-equipped' ),
			],
			'labels' => [
				'main_taxonomy' => [
					'menu_name'            => _x( 'Content Equipments', 'Label: `menu_name`', 'geditorial-equipped' ),
					'extended_label'       => _x( 'Content Equipments', 'Label: `extended_label`', 'geditorial-equipped' ),
					'show_option_all'      => _x( 'Equipments', 'Label: `show_option_all`', 'geditorial-equipped' ),
					'show_option_no_items' => _x( '(Unequipped)', 'Label: `show_option_no_items`', 'geditorial-equipped' ),
				],
			],
		];

		return $strings;
	}

	protected function get_global_fields(): array
	{
		return [
			'units' => [
				'_supported' => [
					'shoe_size_eu' => [
						'title'       => _x( 'Shoe', 'Field Title', 'geditorial-equipped' ),
						'description' => _x( 'Size of the Shoe by European standards', 'Field Description', 'geditorial-equipped' ),
						'type'        => 'european_shoe',
						'data_unit'   => 'european',
						'icon'        => 'universal-access-alt',
						'order'       => 200,
					],
					'shirt_size_int' => [
						'title'       => _x( 'Shirt', 'Field Title', 'geditorial-equipped' ),
						'description' => _x( 'Size of the Shirt by International standards', 'Field Description', 'geditorial-equipped' ),
						'type'        => 'international_shirt',
						'data_unit'   => 'international',
						'icon'        => 'universal-access',
						'order'       => 200,
					],
					'pants_size_int' => [
						'title'       => _x( 'Pants', 'Field Title', 'geditorial-equipped' ),
						'description' => _x( 'Size of the Pants by International standards', 'Field Description', 'geditorial-equipped' ),
						'type'        => 'international_pants',
						'data_unit'   => 'international',
						'icon'        => 'universal-access',
						'order'       => 200,
					],
				],
			]
		];
	}

	public function init(): void
	{
		parent::init();

		$this->register_taxonomy( 'main_taxonomy', [
			'hierarchical'       => TRUE,
			'show_in_menu'       => FALSE,
			'meta_box_cb'        => $this->get_setting( 'metabox_advanced' ) ? NULL : FALSE,
			'show_in_quick_edit' => (bool) $this->get_setting( 'show_in_quickedit' ),
			'show_in_nav_menus'  => (bool) $this->get_setting( 'show_in_navmenus' ),
		], NULL, [
			'is_viewable'     => $this->get_setting( 'contents_viewable', TRUE ),
			'auto_parents'    => $this->get_setting( 'auto_term_parents', TRUE ),
			'single_selected' => ! $this->get_setting( 'selectmultiple_term', TRUE ),
			'custom_captype'  => TRUE,
			'keep_all_terms'  => TRUE,
		] );

		// $this->hook_taxonomy_tabloid_exclude_rendered( 'main_taxonomy' ); // FIXME!
		$this->corecaps__handle_taxonomy_metacaps_roles( 'main_taxonomy' );
		$this->coreadmin__ajax_taxonomy_multiple_supported_column( 'main_taxonomy' );
		$this->hook_dashboardsummary_paired_post_summaries( 'main_taxonomy' );
		$this->bulkexports__hook_advanced_post_taxonomies( 'main_taxonomy' );
		$this->bulkexports__hook_tabloid_term_assigned( 'main_taxonomy' );
	}

	public function units_init(): void
	{
		$this->add_posttype_fields_supported( $this->get_setting_posttypes( 'units' ), NULL, TRUE, 'units' );
	}

	/**
	 * Fires after the current screen has been set.
	 *
	 * @param object $screen
	 * @return void
	 */
	public function current_screen( object $screen ): void
	{
		if ( $this->is_screen_taxonomy( 'main_taxonomy', $screen ) ) {

			$this->_hook_parentfile_for_optionsgeneralphp();
			$this->modulelinks__register_headerbuttons();
			$this->bulkexports__hook_supportedbox_for_term( 'main_taxonomy', $screen );
			$this->coreadmin__hook_taxonomy_multiple_supported_column( $screen );

		} else if ( $this->posttype_supported( $screen->post_type ) ) {

			if ( 'edit' === $screen->base ) {

				if ( $this->corecaps_taxonomy_role_can( 'main_taxonomy', 'reports' ) )
					$this->corerestrictposts__hook_screen_taxonomies( 'main_taxonomy' );

			} else if ( 'post' === $screen->base ) {

				$this->coretax__hook_posttype_mainbox( 'main_taxonomy', $screen, TRUE );
			}
		}
	}

	public function admin_menu(): void
	{
		$this->_hook_menu_taxonomy( 'main_taxonomy', 'options-general.php' );
	}

	public function dashboard_widgets(): void
	{
		$this->add_dashboard_term_summary( 'main_taxonomy' );
	}

	public function cuc( ?string $context = NULL, string $fallback_capability = '' ): bool
	{
		return $this->_override_module_cuc_by_taxonomy( 'main_taxonomy', $context, $fallback_capability );
	}

	public function template_include( string $template ): string
	{
		return $this->get_setting( 'contents_viewable', TRUE )
			? $this->templatetaxonomy__include( $template, $this->constant( 'main_taxonomy' ) )
			: $template;
	}

	public function reports_settings( string $sub ): void
	{
		$this->check_settings( $sub, 'reports', 'per_page' );
	}

	protected function render_reports_html( string $uri, string $sub, string $action, string $context ): bool
	{
		if ( ! $this->taxonomy_overview_render_table( 'main_taxonomy', $uri, $sub ) )
			return gEditorial\Info::renderNoReportsAvailable();

		return TRUE;
	}
}

<?php namespace geminorum\gEditorial\Modules\Genres;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Genres extends gEditorial\Module
{
	use Internals\BulkExports;
	use Internals\ContentReplace;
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
			'name'     => 'genres',
			'title'    => _x( 'Genres', 'Modules: Genres', 'geditorial-admin' ),
			'desc'     => _x( 'Stylistic Categories', 'Modules: Genres', 'geditorial-admin' ),
			'icon'     => 'category',
			'access'   => 'beta',
			'keywords' => [
				'film',
				'movie',
				'cinema',
				'literature',
				'has-shortcodes',
				'terms-as-definitions',
				'taxmodule',
			],
		];
	}

	protected function get_global_settings(): array
	{
		$terms = WordPress\Taxonomy::listTerms( $this->constant( 'main_taxonomy' ) );
		$empty = $this->get_taxonomy_label( 'main_taxonomy', 'no_items_available', NULL, 'no_terms' );

		return [
			'_general' => [
				'autolink_terms' => [ $this->get_taxonomy_autolink_terms_desc( 'main_taxonomy' ) ],
			],
			'posttypes_option' => 'posttypes_option',
			'_roles'           => $this->corecaps_taxonomy_get_roles_settings( 'main_taxonomy', FALSE, FALSE, $terms, $empty ),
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
				'show_in_quickedit',
			],
			'_frontend' => [
				'contents_viewable',
				'show_in_navmenus',
				'archive_override',
				'archive_empty_items',
				'custom_archives',
			],
			'_supports' => [
				'shortcode_support',
			],
			'_constants' => [
				'main_taxonomy_constant'  => [ NULL, 'genre' ],
				'main_shortcode_constant' => [ NULL, 'genres' ],
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'main_taxonomy'  => 'genre',
			'main_shortcode' => 'genres',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [
				'main_taxonomy' => _n_noop( 'Genre', 'Genres', 'geditorial-genres' ),
			],
			'labels' => [
				'main_taxonomy' => [
					'extended_label'       => _x( 'Content Genres', 'Label: `extended_label`', 'geditorial-genres' ),
					'menu_name'            => _x( 'Content Genres', 'Label: `menu_name`', 'geditorial-genres' ),
					'show_option_all'      => _x( 'Genres', 'Label: `show_option_all`', 'geditorial-genres' ),
					'show_option_no_items' => _x( '(Ungenred)', 'Label: `show_option_no_items`', 'geditorial-genres' ),
				],
			],
		];

		return $strings;
	}

	protected function define_default_terms(): array
	{
		return [
			'main_taxonomy' => [
				// @REF: https://en.wikipedia.org/wiki/List_of_writing_genres
				'children'   => _x( 'Children', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'classic'    => _x( 'Classic', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'comedy'     => _x( 'Comedy', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'crime'      => _x( 'Crime', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'fantasy'    => _x( 'Fantasy', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'historical' => _x( 'Historical', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'horror'     => _x( 'Horror', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'mystery'    => _x( 'Mystery', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'romance'    => _x( 'Romance', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'sci-fi'     => _x( 'Science Fiction', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
				'thriller'   => _x( 'Thriller', 'Main Taxonomy: Default Term', 'geditorial-genres' ),
			],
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
			'data_length'        => _x( '20', 'Main Taxonomy Argument: `data_length`', 'geditorial-genres' ),
		], NULL, [
			'is_viewable'     => $this->get_setting( 'contents_viewable', TRUE ),
			'auto_parents'    => $this->get_setting( 'auto_term_parents', TRUE ),
			'single_selected' => ! $this->get_setting( 'selectmultiple_term', TRUE ),
			'custom_captype'  => TRUE,
			'keep_all_terms'  => TRUE,
		] );

		$this->corecaps__handle_taxonomy_metacaps_roles( 'main_taxonomy' );
		$this->templatetaxonomy__hook_custom_archives( 'main_taxonomy' );
		$this->hook_dashboardsummary_paired_post_summaries( 'main_taxonomy' );
		$this->bulkexports__hook_advanced_post_taxonomies( 'main_taxonomy' );
		$this->bulkexports__hook_tabloid_term_assigned( 'main_taxonomy' );

		if ( is_admin() ) {

			$this->coreadmin__ajax_taxonomy_multiple_supported_column( 'main_taxonomy' );

		} else {

			$this->templatetaxonomy__hook_adminbar( 'main_taxonomy' );
			$this->hook_adminbar_node_for_taxonomy( 'main_taxonomy' );
		}

		$this->register_shortcode( 'main_shortcode' );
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

				$this->coretax__hook_posttype_mainbox( 'main_taxonomy', $screen, TRUE, FALSE, FALSE );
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

	public function template_redirect(): void
	{
		if ( ! WordPress\IsIt::singularUI( $this->posttypes() ) )
			return;

		$this->contentreplace__autolink_terms( 'main_taxonomy' );
	}

	public function template_include( string $template ): string
	{
		return $this->get_setting( 'contents_viewable', TRUE )
			? $this->templatetaxonomy__include( $template, $this->constant( 'main_taxonomy' ) )
			: $template;
	}

	public function main_shortcode(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		return gEditorial\ShortCode::listPosts( 'assigned',
			'post',
			$this->constant( 'main_taxonomy' ),
			array_merge( [
				'post_id'   => NULL,
				'posttypes' => $this->posttypes(),
			], (array) $atts ),
			$content,
			$tag ?: $this->constant( 'main_shortcode' ),
			$this->key,
		);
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

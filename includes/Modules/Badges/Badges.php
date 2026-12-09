<?php namespace geminorum\gEditorial\Modules\Badges;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Badges extends gEditorial\Module
{
	use Internals\BulkExports;
	use Internals\CoreCapabilities;
	use Internals\CoreDashboard;
	use Internals\CoreMenuPage;
	use Internals\CoreRestrictPosts;
	use Internals\DashboardSummary;
	use Internals\TaxonomyOverview;
	use Internals\TemplateTaxonomy;

	protected $disable_no_posttypes = TRUE;

	public static function module(): array
	{
		return [
			'name'     => 'badges',
			'title'    => _x( 'Badges', 'Modules: Badges', 'geditorial-admin' ),
			'desc'     => _x( 'Content Badges', 'Modules: Badges', 'geditorial-admin' ),
			'icon'     => [ 'misc-16', 'patch-question' ],
			'access'   => 'beta',
			'keywords' => [
				'taxmodule',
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
				'selectmultiple_term' => [ NULL, TRUE ],
			],
			'_editlist' => [
				'show_in_quickedit',
			],
			'_frontend' => [
				'show_in_navmenus',
				'insert_content_enabled',
				'adminbar_summary',
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'main_taxonomy'      => 'badge',
			'postclass_template' => 'badge-%s',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [
				'main_taxonomy' => _n_noop( 'Badge', 'Badges', 'geditorial-badges' ),
			],
			'labels' => [
				'main_taxonomy' => [
					'menu_name'            => _x( 'Content Badges', 'Label: Menu Name', 'geditorial-badges' ),
					'show_option_all'      => _x( 'Badges', 'Label: Show Option All', 'geditorial-badges' ),
					'show_option_no_items' => _x( '(Unbadged)', 'Label: Show Option No Terms', 'geditorial-badges' ),
				],
			],
		];

		return $strings;
	}

	public function init(): void
	{
		parent::init();

		$this->register_taxonomy( 'main_taxonomy', [
			'hierarchical'       => TRUE,
			'show_in_menu'       => FALSE,
			'show_in_quick_edit' => (bool) $this->get_setting( 'show_in_quickedit' ),
			'show_in_nav_menus'  => (bool) $this->get_setting( 'show_in_navmenus' ),
		], NULL, [
			'custom_captype'  => TRUE,
			'keep_all_terms'  => TRUE,
			'single_selected' => ! $this->get_setting( 'selectmultiple_term', TRUE ),
		] );

		$this->corecaps__handle_taxonomy_metacaps_roles( 'main_taxonomy' );

		if ( is_admin() )
			return;

		$this->filter( 'post_class', 3, 12 );

		if ( $this->get_setting( 'insert_content' ) )
			$this->filter( 'template_post_image_args', 4, 9, FALSE, $this->base );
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

		} else if ( $this->posttype_supported( $screen->post_type ) ) {

			if ( 'edit' === $screen->base ) {

				if ( $this->corecaps_taxonomy_role_can( 'main_taxonomy', 'reports' ) )
					$this->corerestrictposts__hook_screen_taxonomies( 'main_taxonomy' );

			} else if ( 'post' === $screen->base ) {

				$this->coretax__hook_posttype_mainbox( 'main_taxonomy', $screen, TRUE, FALSE, TRUE, FALSE );
			}
		}
	}

	public function admin_menu(): void
	{
		$this->_hook_menu_taxonomy( 'main_taxonomy', 'options-general.php' );
	}

	public function template_redirect(): void
	{
		if ( ! WordPress\IsIt::singularUI( $this->posttypes() ) )
			return;

		$this->current_queried = get_queried_object_id();

		$this->enqueue_styles();
	}

	/**
	 * Returns whether the current user has the specified capability for given context.
	 *
	 * @param null|string $context
	 * @param string $fallback_capability
	 * @return bool
	 */
	public function cuc( ?string $context = NULL, string $fallback_capability = '' ): bool
	{
		return $this->_override_module_cuc_by_taxonomy( 'main_taxonomy', $context, $fallback_capability );
	}

	public function dashboard_widgets(): void
	{
		$this->add_dashboard_term_summary( 'main_taxonomy' );
	}

	public function template_include( string $template ): string
	{
		return $this->templatetaxonomy__include( $template, $this->constant( 'main_taxonomy' ) );
	}

	public function post_class( array $classes, array $css_class, int $post_id ): array
	{
		if ( ! $post = WordPress\Post::get( $post_id ) )
			return $classes;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return $classes;

		$classes[] = $this->classs( 'supported' );
		$template  = $this->constant( 'postclass_template', '%s' );

		foreach ( WordPress\Taxonomy::getPostTerms( $this->constant( 'main_taxonomy' ), $post ) as $term )
			$classes[] = Core\HTML::prepClass( sprintf( $template, $term->slug ) );

		return $classes;
	}

	public function template_post_image_args( array $args, object $post, $module, $title ): array
	{
		if ( empty( $args['before'] ) )
			$args['before'] = '';

		if ( $this->posttype_supported( $post->post_type ) )
			$args['before'].= $this->get_rendered_badges( $post );

		return $args;
	}

	public function get_rendered_badges( mixed $post = NULL, ?array $badges = NULL, null|false|string $fallback = '' ): null|false|string
	{
		if ( ! $badges ??= $this->get_badges( $post ) )
			return $fallback;

		$html     = '';
		$default  = '<span class="{{main_class}} {{term_class}}"><a href="{{term_link}}">{{{term_name_br}}}</a></span>';
		$template = $this->filters( 'term_template', $default, $post, $badges );

		foreach ( $badges as $badge ) {

			if ( empty( $badge ) )
				continue;

			$name  = sanitize_term_field( 'name', $badge->name, $badge->term_id, $badge->taxonomy, 'display' );
			$slug  = sanitize_term_field( 'slug', $badge->slug, $badge->term_id, $badge->taxonomy, 'display' );
			$image = WordPress\Media::getAttachmentSrc( WordPress\Taxonomy::getThumbnailID( $badge->term_id ) );

			$tokens = [
				'term_name'    => $name,
				'term_name_br' => str_replace( ' ', '<br>', $name ),
				'term_slug'    => $slug,
				'term_link'    => WordPress\Term::link( $badge ),
				'term_image'   => $image,
				'term_class'   => sprintf( '-badge-%s', $slug ),
				'main_class'   => '-badge',
			];

			$html.= Core\Text::replaceTokens( $template, $tokens );
		}

		return Core\HTML::wrap( $html, $this->classs() );
	}

	public function get_badges( mixed $post = NULL ): array
	{
		return $this->filters( 'badges', WordPress\Taxonomy::getPostTerms( $this->constant( 'main_taxonomy' ), $post ), $post );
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

<?php namespace geminorum\gEditorial\Modules\WasBorn;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class WasBorn extends gEditorial\Module
{
	use Internals\Calendars;
	use Internals\CoreCapabilities;
	use Internals\CoreDashboard;
	use Internals\CoreMenuPage;
	use Internals\CoreRowActions;
	use Internals\DashboardSummary;
	use Internals\LateChores;
	use Internals\PostDate;

	public static function module(): array
	{
		return [
			'name'     => 'was_born',
			'title'    => _x( 'Was Born', 'Modules: Was Born', 'geditorial-admin' ),
			'desc'     => _x( 'Age Calculation and Statistics', 'Modules: Was Born', 'geditorial-admin' ),
			'icon'     => 'buddicons-community',
			'access'   => 'beta',
			'keywords' => [
				'birthdate',
				'gender',
				'age',
				'date-tools',
				'crm-feature',
			],
		];
	}

	protected function get_global_settings(): array
	{
		$settings  = [];
		$roles     = $this->get_settings_default_roles();
		$posttypes = $this->get_settings_posttypes_parents();

		$settings['_general']['parent_posttypes'] = [ NULL, $posttypes ];

		foreach ( $this->get_setting_posttypes( 'parent' ) as $posttype_name ) {

			$default_dob_metakey = $this->filters( 'default_posttype_dob_metakey', '', $posttype_name );

			$settings['_posttypes'][] = [
				'field' => self::und( $posttype_name, 'posttype', 'dob_metakey' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Date of Birth Meta-key for %s', 'Setting Title', 'geditorial-was-born' ),
					Core\HTML::em( $posttypes[$posttype_name] ),
				),
				'description' => _x( 'Defines date-of-birth meta-key for the post-type.', 'Setting Description', 'geditorial-was-born' ),
				'field_class' => [ 'regular-text', 'code-text' ],
				'after'       => gEditorial\Settings::fieldAfterText( $default_dob_metakey, 'code' ),
				'placeholder' => $default_dob_metakey,
				'default'     => $default_dob_metakey,
			];
		}

		$settings['_defaults'] = [
			'calendar_list',
			'calendar_type',
			'override_dates' => [ _x( 'Tries to override post-date with provided date-of-birth on supported post-types.', 'Setting Description', 'geditorial-was-born' ), ],
			[
				'field'       => 'age_of_majority',
				'type'        => 'number',
				'title'       => _x( 'Age of Majority', 'Setting Title', 'geditorial-was-born' ),
				'description' => _x( 'The threshold of legal adulthood as recognized or declared in law.', 'Setting Description', 'geditorial-was-born' ),
				'after'       => gEditorial\Settings::fieldAfterIcon( 'https://en.wikipedia.org/wiki/Age_of_majority' ),
				'default'     => 18,
			],
			[
				'field'       => 'average_round_up',
				'title'       => _x( 'Round-up Average', 'Setting Title', 'geditorial-was-born' ),
				'description' => _x( 'Tries to calculate average numbers rounded.', 'Setting Description', 'geditorial-was-born' ),
				'default'     => 1,
			],
		];

		$settings['_editpost'] = [
			'admin_restrict',
			'admin_bulkactions',
		];

		$settings['_dashboard'] = [
			'dashboard_widgets',
			'summary_scope',
			'summary_drafts',
			'count_not',
		];

		$settings['_roles'] = $this->corecaps_taxonomy_get_roles_settings( 'main_taxonomy' );

		$settings['_roles']['manage_roles']  = [ _x( 'Roles that can manage, edit and delete age groups.', 'Setting Description', 'geditorial-was-born' ), $roles ];
		$settings['_roles']['reports_roles'] = [ _x( 'Roles that can view age related reports.', 'Setting Description', 'geditorial-was-born' ), $roles ];

		return $settings;
	}

	protected function get_global_constants(): array
	{
		return [
			'main_taxonomy'   => 'gender',
			'year_taxonomy'   => 'year_of_birth',
			'group_taxonomy'  => 'age_group',
			'group_query_var' => 'agefromto',

			'metakey_dob_posttype' => '_meta_date_of_birth',
			'term_empty_dob_data'  => 'date-of-birth-empty',
			'term_is_under_aged'   => 'is-under-aged',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [
			'noops' => [
				'main_taxonomy'  => _n_noop( 'Gender', 'Genders', 'geditorial-was-born' ),
				'year_taxonomy'  => _n_noop( 'Birth Year', 'Birth Years', 'geditorial-was-born' ),
				'group_taxonomy' => _n_noop( 'Age Group', 'Age Groups', 'geditorial-was-born' ),
			],
			'labels' => [
				'main_taxonomy' => [
					'extended_label'       => _x( 'Gender', 'Label: `extended_label`', 'geditorial-was-born' ),
					'show_option_all'      => _x( 'All Genders', 'Label: `show_option_all`', 'geditorial-was-born' ),
					'show_option_no_items' => _x( '(Undefined Gender)', 'Label: `show_option_no_items`', 'geditorial-was-born' ),
				],
				'year_taxonomy' => [
					'show_option_all'      => _x( 'Birth Years', 'Label: `show_option_all`', 'geditorial-was-born' ),
					'show_option_no_items' => _x( '(No Birthdays)', 'Label: `show_option_no_items`', 'geditorial-was-born' ),
				],
				'group_taxonomy' => [
					'show_option_all'      => _x( 'Age Groups', 'Label: `show_option_all`', 'geditorial-was-born' ),
					'show_option_no_items' => _x( '(Empty Birthdays)', 'Label: `show_option_no_items`', 'geditorial-was-born' ),
				],
			],
		];

		if ( ! is_admin() )
			return $strings;

		$strings['dashboard'] = [
			'paired'  => [ 'widget_title' => _x( 'The Staff Age Summary', 'Dashboard Widget Title', 'geditorial-was-born' ), ],
			'current' => [ 'widget_title' => _x( 'Your Staff Age Summary', 'Dashboard Widget Title', 'geditorial-was-born' ), ],
			'all'     => [ 'widget_title' => _x( 'The Staff Age Summary', 'Dashboard Widget Title', 'geditorial-was-born' ), ],
		];

		return $strings;
	}

	protected function define_default_terms(): array
	{
		return [
			'year_taxonomy'  => gEditorial\Datetime::getYearsByDecades( '-100 years', 10, TRUE, 'code' ),
			'group_taxonomy' => gEditorial\Info::getAgeStructure( TRUE ),
			'main_taxonomy'  => [
				'male'   => _x( 'Male', 'Default Term', 'geditorial-was-born' ),
				'female' => _x( 'Female', 'Default Term', 'geditorial-was-born' ),
			],
		];
	}

	public function after_setup_theme(): void
	{
		$this->filter_module( 'audit', 'get_default_terms', 2 );
	}

	public function importer_init(): void
	{
		$this->filter_module( 'importer', 'posts_fields', 2 );
		$this->filter_module( 'importer', 'posts_prepare', 7 );
		$this->action_module( 'importer', 'posts_saved', 2 );

		$this->action_module( 'importer', 'posttype_extra_all', 7 );
	}

	public function init(): void
	{
		parent::init();

		$posttypes = $this->get_setting_posttypes( 'parent' );

		if ( empty( $posttypes ) )
			return;

		$this->register_taxonomy( 'main_taxonomy', [
			'hierarchical' => TRUE,
			'show_in_menu' => FALSE,
			'data_length'  => _x( '5', 'Gender Taxonomy Argument: `data_length`', 'geditorial-was-born' ),
		], $posttypes, [
			'custom_captype'  => TRUE,
			'admin_managed'   => TRUE,
			'keep_all_terms'  => TRUE,
			'single_selected' => TRUE,
		] );

		$this->register_taxonomy( 'year_taxonomy', [
			'hierarchical' => TRUE,
			'show_in_menu' => FALSE,
			'data_length'  => _x( '6', 'Main Taxonomy Argument: `data_length`', 'geditorial-was-born' ),
		], $posttypes, [
			'admin_managed'  => TRUE,
			'keep_all_terms' => TRUE,
			'auto_assigned'  => TRUE,
		] );

		$this->register_taxonomy( 'group_taxonomy', [
			'public'       => FALSE,
			'rewrite'      => FALSE,
			'show_in_menu' => FALSE,
		], FALSE, [
			'target_object'  => 'none',
			'custom_captype' => TRUE,
			'keep_all_terms' => TRUE,
			'custom_icon'    => 'groups',
		] );

		if ( $this->get_setting( 'override_dates', TRUE ) )
			$this->latechores__init_post_aftercare( $posttypes );

		$this->hook_taxonomy_tabloid_exclude_rendered( [ 'main_taxonomy', 'year_taxonomy' ] );
		$this->corecaps__handle_taxonomy_metacaps_roles( 'main_taxonomy' );
		$this->corecaps__handle_taxonomy_metacaps_forced( 'group_taxonomy' );
		$this->filter( 'searchselect_result_extra_for_post', 3, 22, FALSE, $this->base );
		$this->filter( 'paired_post_summaries', 7, 90, FALSE, $this->base );

		$this->filter_self( 'mean_age', 4 );
		$this->action_module( 'pointers', 'post', 6, 100 );
		$this->filter_module( 'audit', 'auto_audit_save_post', 5 );
		$this->filter_module( 'papered', 'view_data_for_post', 4 );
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

			$this->_hook_parentfile_for_usersphp();
			$this->modulelinks__register_headerbuttons();

		} else if ( $this->is_screen_taxonomy( 'year_taxonomy', $screen ) ) {

			$this->_hook_parentfile_for_usersphp();
			$this->modulelinks__register_headerbuttons();

		} else if ( $this->is_screen_taxonomy( 'group_taxonomy', $screen ) ) {

			$this->_hook_parentfile_for_usersphp();
			$this->modulelinks__register_headerbuttons();

		} else if ( $this->in_setting_posttypes( $screen->post_type, 'parent' ) ) {

			if ( 'post' === $screen->base ) {

				$this->hook_taxonomy_metabox_mainbox(
					'main_taxonomy',
					$screen->post_type,
					'__singleselect_terms_callback',
				);

			} else if ( 'edit' === $screen->base ) {

				if ( $this->get_setting( 'admin_restrict', TRUE )
					&& $this->role_can( 'reports' ) ) {

					$this->action( 'restrict_manage_posts', 2, 22, 'admin_restrict' );
					$this->action( 'parse_query', 1, 22, 'admin_restrict' );
					$this->filter_append( $this->hook_base( 'screen_restrict_taxonomies' ), [
						$this->constant( 'main_taxonomy' ),
						$this->constant( 'group_taxonomy' ),
					] );
				}

				$this->latechores__hook_admin_bulkactions( $screen );
				$this->rowactions__hook_force_default_term( $screen, 'main_taxonomy' );

				// TODO: table-list view for under-aged with count. @see `Yearly` Module
			}
		}
	}

	public function admin_menu(): void
	{
		$this->_hook_menu_taxonomy( 'main_taxonomy', 'users.php' );
		$this->_hook_menu_taxonomy( 'year_taxonomy', 'users.php' );
		$this->_hook_menu_taxonomy( 'group_taxonomy', 'users.php' );
	}

	public function restrict_manage_posts_admin_restrict( string $posttype, $which )
	{
		$option = get_user_option( $this->hook_base( 'restrict', $posttype ) );

		if ( FALSE === $option || in_array( $this->constant( 'main_taxonomy' ), (array) $option, TRUE ) )
			Services\Listtable::restrictByTaxonomy( $this->constant( 'main_taxonomy' ) );

		if ( FALSE === $option || in_array( $this->constant( 'group_taxonomy' ), (array) $option, TRUE ) )
			Services\Listtable::restrictByTaxonomy( $this->constant( 'group_taxonomy' ), FALSE, [
				'hide_empty'    => FALSE,
				'hide_if_empty' => FALSE,
			] );
	}

	public function parse_query_admin_restrict( object &$query ): void
	{
		Services\Listtable::parseQueryTaxonomy( $query, $this->constant( 'main_taxonomy' ) );

		$object    = WordPress\Taxonomy::object( $this->constant( 'group_taxonomy' ) );
		$query_var = WordPress\Taxonomy::queryVar( $object );

		if ( ! isset( $query->query_vars[$query_var] ) )
			return;

		if ( ! $posttype = $query->query_vars['post_type'] )
			return;

		if ( '-1' == $query->query_vars[$query_var] ) {

			$meta_query = $query->query_vars['meta_query'] ?? [];
			$meta_query[] = [
				'key'     => $this->_get_posttype_dob_metakey( $posttype ),
				'compare' => 'NOT EXISTS',
			];

			$query->set( 'meta_query', $meta_query );
			unset( $query->query_vars[$query_var] );

		} else if ( $query->query_vars[$query_var] ) {

			$term = get_term_by( 'slug', $query->query_vars[$query_var], $object->name );

			if ( ! empty( $term ) && ! is_wp_error( $term ) ) {

				$metakey = $this->_get_posttype_dob_metakey( $posttype );

				if ( $group = $this->_get_age_group_metaquery( $term, $metakey ) ) {

					$meta_query = $query->query_vars['meta_query'] ?? [];
					$meta_query[] = [ $group['meta'] ];

					$query->set( 'meta_query', $meta_query );
				}
			}

			unset( $query->query_vars[$query_var] );
		}
	}

	public function dashboard_widgets(): void
	{
		if ( ! $posttypes = $this->get_setting_posttypes( 'parent' ) )
			return;

		if ( ! $this->role_can( 'reports' ) )
			return;

		$this->add_dashboard_widget( 'dashboard-summary', NULL, 'refresh' );
	}

	protected function get_dashboard_summary_content( string $scope = 'all', ?int $user_id = NULL, mixed $paired_term = NULL, string $list = 'li' ): string
	{
		$context   ??= 'dashboard';
		$html      = '';
		$posttypes = $this->get_setting_posttypes( 'parent' );

		foreach ( $this->_summary_age_groups( $posttypes, $paired_term, $context ) as $group_summary )
			$html.= Core\HTML::tag( $list, [ 'class' => '-age-group' ], $group_summary );

		foreach ( $this->_summary_age_empty_dob( $posttypes, $paired_term, $context ) as $empty_dob )
			$html.= Core\HTML::tag( $list, [ 'class' => 'warning -empty-dob' ], $empty_dob );

		foreach ( $this->filters( 'dashboard_summary_main', [], $posttypes, $scope, $user_id ) as $class => $filtered )
			$html.= Core\HTML::tag( $list, [ 'class' => $class ], $filtered );

		if ( $html && ! $paired_term )
			$html.= '</ul></div><div class="sub"><ul class="-pointers">';

		// TODO: mean-age by gender
		$gender_summary = $this->get_dashboard_term_summary( 'main_taxonomy',
			$this->get_setting_posttypes( 'parent' ), NULL, $scope, $user_id, $paired_term, $list );

		if ( $gender_summary )
			$html.= $gender_summary;

		if ( ! $paired_term ) {
			// NOTE: current method is not using the wp_query
			foreach ( $this->_summary_mean_age( $posttypes, $context ) as $mean_age )
				$html.= Core\HTML::tag( $list, [ 'class' => '-mean-age' ], $mean_age );
		}

		foreach ( $this->_summary_under_aged( $posttypes, $paired_term, $context ) as $under_aged )
			$html.= Core\HTML::tag( $list, [ 'class' => 'warning -under-aged' ], $under_aged );

		foreach ( $this->_summary_age_invalid_dob( $posttypes, $paired_term, $context ) as $invalid_dob )
			$html.= Core\HTML::tag( $list, [ 'class' => 'warning -invalid-dob' ], $invalid_dob );

		foreach ( $this->filters( 'dashboard_summary_sub', [], $posttypes, $scope, $user_id ) as $class => $filtered )
			$html.= Core\HTML::tag( $list, [ 'class' => $class ], $filtered );

		return $html;
	}

	// TODO: make link for restricted under aged posts
	// @REF: https://stackoverflow.com/a/71815721
	private function _summary_under_aged( array $posttypes, mixed $paired_term = NULL, ?string $context = NULL ): array
	{
		$nooped    = WordPress\PostType::get( 3, [ 'show_ui' => TRUE ] );
		$legal     = $this->get_setting( 'age_of_majority', 18 );
		$query_var = 'underaged';
		$list      = $access = [];

		$timezone = new \DateTimeZone( Core\Date::currentTimeZone() );
		$now      = new \DateTime( 'now', $timezone );
		$then     = new \DateTime( sprintf( '-%s years', $legal ), $timezone );

		$today = $now->format( 'Y-m-d' );
		$limit = $then->format( 'Y-m-d' );

		foreach ( $posttypes as $posttype ) {

			$metakey = $this->_get_posttype_dob_metakey( $posttype );

			$args = [
				'post_type'   => $posttype,
				'post_status' => WordPress\Status::available( $posttype ),
				'meta_query'  => [ [
					'key'     => $metakey,
					'value'   => [ $limit, $today ],
					'compare' => 'BETWEEN',
					'type'    => 'DATE',
				] ],

				'orderby'                => 'none',
				'fields'                 => 'ids',
				'posts_per_page'         => -1,
				'no_found_rows'          => TRUE,
				'update_post_meta_cache' => FALSE,
				'update_post_term_cache' => FALSE,
				'lazy_load_term_meta'    => FALSE,
			];

			if ( $paired_term )
				$args['tax_query'] = [ [
					'taxonomy' => $paired_term->taxonomy,
					'terms'    => [ $paired_term->term_id ],
					'field'    => 'term_id',
				] ];

			$query = new \WP_Query();
			$posts = $query->query( $args );

			if ( ! $count = count( $posts ) )
				continue;

			$title = _x( 'Under-Aged', 'Summary', 'geditorial-was-born' );

			if ( count( $posttypes ) > 1 )
				$text = vsprintf( '<b>%3$s</b> %1$s: <span title="%4$s">[%2$s]</span>', [
					gEditorial\Helper::noopedCount( $count, $nooped[$posttype] ),
					WordPress\Strings::trimChars( $title, 35 ),
					Core\Number::format( $count ),
					$title,
				] );

			else
				$text = vsprintf( '<b>%2$s</b> <span>[%1$s]</span>', [
					$title,
					gEditorial\Info::prepNoop( $count, 'person', $context ),
				] );

			if ( ! array_key_exists( $posttype, $access ) )
				$access[$posttype] = WordPress\PostType::can( $posttype, 'edit_posts' );

			$classes = [
				'geditorial-glance-item',
				'-'.$this->key,
				'-under-aged-'.$posttype.'-count',
			];

			if ( $access[$posttype] ) {

				$url_args = [ $query_var => $legal ];

				if ( $paired_query = WordPress\Taxonomy::queryVar( $paired_term ?: FALSE ) )
					$url_args[$paired_query] = $paired_term->slug;

				$list[] = Core\HTML::tag( 'a', [
					'href'  => WordPress\PostType::edit( $posttype, $url_args ),
					'class' => $classes,
				], $text );

			} else {

				$list[] = Core\HTML::wrap( $text, $classes, FALSE );
			}
		}

		return $list;
	}

	// @SEE: https://stackoverflow.com/a/35733405
	private function _summary_age_invalid_dob( array $posttypes, mixed $paired_term = NULL, ?string $context = NULL ): array
	{
		$nooped    = WordPress\PostType::get( 3, [ 'show_ui' => TRUE ] );
		$query_var = 'invaliddob';
		$list      = $access = [];

		foreach ( $posttypes as $posttype ) {

			$metakey = $this->_get_posttype_dob_metakey( $posttype );

			$args = [
				'post_type'   => $posttype,
				'post_status' => WordPress\Status::available( $posttype ),
				'meta_query'  => [
					'relation' => 'AND',
					[
						'key'     => $metakey,
						'value'   => '([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})', // @REF: https://regexlib.com/REDetails.aspx?regexp_id=193
						'compare' => 'NOT REGEXP',
					],
					[
						'key'     => $metakey,
						'compare' => 'EXISTS',
					],
				],

				'orderby'                => 'none',
				'fields'                 => 'ids',
				'posts_per_page'         => -1,
				'no_found_rows'          => TRUE,
				'update_post_meta_cache' => FALSE,
				'update_post_term_cache' => FALSE,
				'lazy_load_term_meta'    => FALSE,
			];

			if ( $paired_term )
				$args['tax_query'] = [ [
					'taxonomy' => $paired_term->taxonomy,
					'terms'    => [ $paired_term->term_id ],
					'field'    => 'term_id',
				] ];

			$query = new \WP_Query();
			$posts = $query->query( $args );

			if ( ! $count = count( $posts ) )
				continue;

			$title = _x( 'Invalid Birthday', 'Summary', 'geditorial-was-born' );

			if ( count( $posttypes ) > 1 )
				$text = vsprintf( '<b>%3$s</b> %1$s: <span title="%4$s">[%2$s]</span>', [
					gEditorial\Helper::noopedCount( $count, $nooped[$posttype] ),
					WordPress\Strings::trimChars( $title, 35 ),
					Core\Number::format( $count ),
					$title,
				] );

			else
				$text = vsprintf( '<b>%2$s</b> <span>[%1$s]</span>', [
					$title,
					gEditorial\Info::prepNoop( $count, 'person', $context ),
				] );

			if ( ! array_key_exists( $posttype, $access ) )
				$access[$posttype] = WordPress\PostType::can( $posttype, 'edit_posts' );

			$classes = [
				'geditorial-glance-item',
				'-'.$this->key,
				'-invalid-dob-'.$posttype.'-count',
			];

			if ( $access[$posttype] )
				$list[] = Core\HTML::tag( 'a', [
					'href'  => WordPress\PostType::edit( $posttype, [ $query_var => 1 ] ),
					'class' => $classes,
				], $text );

			else
				$list[] = Core\HTML::wrap( $text, $classes, FALSE );
		}

		return $list;
	}

	// @SEE: https://stackoverflow.com/questions/13372395/average-age-from-dob-field-mysql-php
	private function _summary_mean_age( array $posttypes, ?string $context = NULL ): array
	{
		global $wpdb;

		$roundup = $this->get_setting( 'average_round_up', TRUE );
		$labels  = WordPress\PostType::get( 0, [ 'show_ui' => TRUE ] );
		$list    = $metakey = [];

		foreach ( $posttypes as $posttype ) {

			if ( ! array_key_exists( $posttype, $metakey ) )
				$metakey[$posttype] = $this->_get_posttype_dob_metakey( $posttype );

			// `'SELECT AVG((TO_DAYS(NOW())-TO_DAYS(DOB)))/365.242199'`
			// `'SELECT AVG(DATEDIFF(YEAR(NOW()), YEAR(m.meta_value))) as `Average`'`

			$query = $wpdb->prepare( "
				SELECT AVG((TO_DAYS(NOW())-TO_DAYS(m.meta_value)))/365.242199
				FROM {$wpdb->postmeta} as m
				WHERE m.meta_key = %s
				AND trim(coalesce(m.meta_value, '')) <> ''
			", $metakey[$posttype] );

			if ( ! $average = $wpdb->get_var( $query ) )
				continue;

			if ( $roundup )
				// $average = ceil( $average );
				$average = round( $average );

			$title = _x( 'Mean-Age', 'Summary', 'geditorial-was-born' );

			if ( count( $posttypes ) > 1 )
				$text = vsprintf( '<b>%3$s</b> (%1$s) <span title="%4$s">[%2$s]</span>', [
					$labels[$posttype],
					WordPress\Strings::trimChars( $title, 35 ),
					gEditorial\Info::prepNoop( $average, 'year', $context ),
					$title,
				] );

			else
				$text = vsprintf( '<b>%2$s</b> <span>[%1$s]</span>', [
					$title,
					gEditorial\Info::prepNoop( $average, 'year', $context ),
				] );

			$classes = [
				'geditorial-glance-item',
				'-'.$this->key,
				'-mean-age-'.$posttype,
			];

			$list[] = Core\HTML::wrap( $text, $classes, FALSE );
		}

		return $list;
	}

	private function _summary_age_empty_dob( array $posttypes, mixed $paired_term = NULL, ?string $context = NULL ): array
	{
		$query_var = WordPress\Taxonomy::queryVar( $this->constant( 'group_taxonomy' ) );
		$nooped    = WordPress\PostType::get( 3, [ 'show_ui' => TRUE ] );
		$list      = $access = $metakey = [];

		foreach ( $posttypes as $posttype ) {

			if ( ! array_key_exists( $posttype, $metakey ) )
				$metakey[$posttype] = $this->_get_posttype_dob_metakey( $posttype );

			$args = [
				'post_type'   => $posttype,
				'post_status' => WordPress\Status::available( $posttype ),
				'meta_query'  => [
					'relation' => 'OR',
					[
						'key'     => $metakey[$posttype],
						'compare' => 'NOT EXISTS',
					],
					[
						'key'     => $metakey[$posttype],
						'compare' => '=',
						'value'   => '',
					],
					[
						'key'     => $metakey[$posttype],
						'compare' => '=',
						'value'   => '0',
					],
				],
				'orderby'                => 'none',
				'fields'                 => 'ids',
				'posts_per_page'         => -1,
				'no_found_rows'          => TRUE,
				'update_post_meta_cache' => FALSE,
				'update_post_term_cache' => FALSE,
				'lazy_load_term_meta'    => FALSE,
			];

			if ( $paired_term )
				$args['tax_query'] = [ [
					'taxonomy' => $paired_term->taxonomy,
					'terms'    => [ $paired_term->term_id ],
					'field'    => 'term_id',
				] ];

			$query = new \WP_Query();
			$posts = $query->query( $args );

			if ( ! $count = count( $posts ) )
				continue;

			$title = _x( 'No Birthday', 'Summary', 'geditorial-was-born' );

			if ( count( $posttypes ) > 1 )
				$text = vsprintf( '<b>%3$s</b> %1$s: <span title="%4$s">[%2$s]</span>', [
					gEditorial\Helper::noopedCount( $count, $nooped[$posttype] ),
					WordPress\Strings::trimChars( $title, 35 ),
					Core\Number::format( $count ),
					$title,
				] );

			else
				$text = vsprintf( '<b>%2$s</b> <span>[%1$s]</span>', [
					$title,
					gEditorial\Info::prepNoop( $count, 'person', $context ),
				] );

			if ( ! array_key_exists( $posttype, $access ) )
				$access[$posttype] = WordPress\PostType::can( $posttype, 'edit_posts' );

			$classes = [
				'geditorial-glance-item',
				'-'.$this->key,
				'-nodob-'.$posttype.'-count',
			];

			if ( $access[$posttype] )
				$list[] = Core\HTML::tag( 'a', [
					'href'  => WordPress\PostType::edit( $posttype, [ $query_var => '-1' ] ),
					'class' => $classes,
				], $text );

			else
				$list[] = Core\HTML::wrap( $text, $classes, FALSE );
		}

		return $list;
	}

	private function _summary_age_groups( array $posttypes, mixed $paired_term = NULL, ?string $context = NULL ): array
	{
		$taxonomy = $this->constant( 'group_taxonomy' );
		$extra    = []; // TODO: make sure the terms are in order

		if ( ! $terms = WordPress\Taxonomy::listTerms( $taxonomy, 'all', $extra ) )
			return []; // FIXME: return notice of empty age groups

		$query_var = WordPress\Taxonomy::queryVar( $taxonomy );
		$nooped    = WordPress\PostType::get( 3, [ 'show_ui' => TRUE ] );
		$list      = $access = $metakey = [];

		foreach ( $terms as $term ) {

			foreach ( $posttypes as $posttype ) {

				if ( ! array_key_exists( $posttype, $metakey ) )
					$metakey[$posttype] = $this->_get_posttype_dob_metakey( $posttype );

				if ( ! $group = $this->_get_age_group_metaquery( $term, $metakey[$posttype] ) )
					continue;

				$args = [
					'post_type'              => $posttype,
					'post_status'            => WordPress\Status::acceptable( $posttype ),
					'meta_query'             => [ $group['meta'] ],
					'orderby'                => 'none',
					'fields'                 => 'ids',
					'posts_per_page'         => -1,
					'no_found_rows'          => TRUE,
					'update_post_meta_cache' => FALSE,
					'update_post_term_cache' => FALSE,
					'lazy_load_term_meta'    => FALSE,
				];

				if ( $paired_term )
					$args['tax_query'] = [ [
						'taxonomy' => $paired_term->taxonomy,
						'terms'    => [ $paired_term->term_id ],
						'field'    => 'term_id',
					] ];

				$query = new \WP_Query();
				$posts = $query->query( $args );
				$count = count( $posts );

				$name   = WordPress\Term::title( $term );
				$format = gEditorial\Datetime::dateFormats( 'printdate' );
				$span   = sprintf(
					/* translators: `%1$s`: date start, `%2$s`: date end */
					_x( 'From %1$s till %2$s', 'Age Span Exact Dates', 'geditorial-was-born' ),
					$group['from'] ? wp_date( $format, Core\Date::getObject( $group['from'] )->getTimestamp() ) : _x( 'Begin', 'Age Span Exact Dates', 'geditorial-was-born' ),
					$group['to']   ? wp_date( $format, Core\Date::getObject( $group['to'] )->getTimestamp() )   : _x( 'Now', 'Age Span Exact Dates', 'geditorial-was-born' ),
				);

				if ( count( $posttypes ) > 1 )
					$text = vsprintf( '<b title="%5$s">%3$s</b> %1$s: <span title="%4$s">[%2$s]</span>', [
						gEditorial\Helper::noopedCount( $count, $nooped[$posttype] ),
						WordPress\Strings::trimChars( $name, 35 ),
						Core\Number::format( $count ),
						$name,
						$span,
					] );

				else
					$text = vsprintf( '<b>%2$s</b> <span title="%3$s">[%1$s]</span>', [
						$name,
						gEditorial\Info::prepNoop( $count, 'person', $context ),
						$span,
					] );

				if ( ! array_key_exists( $posttype, $access ) )
					$access[$posttype] = WordPress\PostType::can( $posttype, 'edit_posts' );

				$classes = [
					'geditorial-glance-item',
					'-'.$this->key,
					'-term',
					'-taxonomy-'.$taxonomy,
					'-term-'.$term->slug.'-'.$posttype.'-count',
				];

				if ( $access[$posttype] )
					$list[$term->slug] = Core\HTML::tag( 'a', [
						'href'  => WordPress\PostType::edit( $posttype, [ $query_var => $term->slug ] ),
						'class' => $classes,
					], $text );

				else
					$list[$term->slug] = Core\HTML::wrap( $text, $classes, FALSE );
			}
		}

		return $list;
	}

	private function _get_age_group_metaquery( object $term, string $metakey ): false|array
	{
		$max = get_term_meta( $term->term_id, 'max', TRUE );
		$min = get_term_meta( $term->term_id, 'min', TRUE );

		if ( ! $max && ! $min )
			return FALSE;

		$from = $to = FALSE;
		$meta = [
			'key'  => $metakey,
			'type' => 'date',
		];

		if ( $max ) {
			$start = new \DateTime( sprintf( '-%d years', $max ) );
			$from  = $start->format( Core\Date::MYSQL_FORMAT );
		}

		if ( $min ) {
			$end = new \DateTime( sprintf( '-%d years', $min ) );
			$to  = $end->format( Core\Date::MYSQL_FORMAT );
		}

		if ( $min && $max ) {

			$meta['value']   = [ $from, $to ];
			$meta['compare'] = 'between';

		} else if ( $min ) {

			$meta['value']   = $to;
			$meta['compare'] = '<=';

		} else if ( $max ) {

			$meta['value']   = $from;
			$meta['compare'] = '>=';

		} else {

			return FALSE;
		}

		return [
			'meta' => $meta,
			'from' => $from,
			'to'   => $to,
		];
	}

	private function _get_posttype_dob_metakey( string $posttype ): string
	{
		if ( $setting = $this->get_setting( $posttype.'_posttype_dob_metakey' ) )
			return $setting;

		if ( $default = $this->filters( 'default_posttype_dob_metakey', '', $posttype ) )
			return $default;

		return $this->constant( 'metakey_dob_posttype' );
	}

	// Mean age refers to the average of ages of a different person.
	// Mean Age = Total Sum of Ages / Total Number of Members
	// ( ( 14 + 17 + 15 + 19 + 14 + 16 + 16 + 17 + 20 ) / 9 ) = 16.9
	// @REF: https://www.easycalculation.com/statistics/mean-age-calculator.php
	// @FILTER: `geditorial_was_born_mean_age`
	public function mean_age( $null, $parent, $posts, $supported )
	{
		if ( empty( $posts ) || empty( $supported ) )
			return $null;

		$posttypes = $this->get_setting_posttypes( 'parent' );

		if ( ! Core\Arraay::exists( $posttypes, $supported ) )
			return $null;

		$roundup  = $this->get_setting( 'average_round_up', TRUE );
		$cachekey = $this->hash( 'mean_age', 'posts', Core\Arraay::pluck( $posts, 'ID' ), $roundup );

		if ( WordPress\IsIt::flush() )
			delete_transient( $cachekey );

		if ( FALSE === ( $average = get_transient( $cachekey ) ) ) {

			$list = [];
			$cal  = $this->default_calendar();

			foreach ( $posts as $post ) {

				if ( ! in_array( $post->post_type, $posttypes, TRUE ) )
					continue;

				if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
					continue;

				if ( ! $dob = WordPress\PostMeta::get( $metakey, $post ) )
					continue;

				if ( ! $age = Core\Date::calculateAge( $dob, $cal ) )
					continue;

				if ( $age['year'] > 100 )
					continue; // probably the dob is invalid

				$list[$post->ID] = $age['year'];
			}

			$data    = Core\Arraay::prepNumeral( $list );
			$average = empty( $data ) ? NULL : Core\Number::average( $data, $roundup, FALSE );

			set_transient( $cachekey, $average, GEDITORIAL_CACHE_TTL );
		}

		return $average;
	}

	public function pointers_post( object $post, string $before = '', string $after = '', bool $new_post = FALSE, ?string $context = NULL, ?object $screen = NULL ): void
	{
		if ( $new_post )
			return;

		if ( ! $this->in_setting( $post->post_type, 'parent_posttypes' ) )
			return;

		if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
			return;

		if ( ! $dob = WordPress\PostMeta::get( $metakey, $post ) )
			return;

		$type  = $this->default_calendar();
		$legal = $this->get_setting( 'age_of_majority', 18 );

		printf( $before, '-date-of-birth' );
			echo $this->get_column_icon();

			echo gEditorial\Datetime::prepDateOfBirth( $dob, NULL, TRUE, $type );

			if ( Core\Date::isUnderAged( $dob, $legal, $type ) )
				printf( ' (<span class="%s">%s</span>)',
					'-color-danger -is-under-aged',
					_x( 'Under-Aged!', 'Pointer Notice', 'geditorial-was-born' ),
				);

		echo $after;

		$this->actions( 'pointers_post_after',
			$post,
			$dob,
			$type,
			$before,
			$after,
		);
	}

	public function audit_get_default_terms( array $terms, string $taxonomy ): array
	{
		return Services\Modulation::isTaxonomyAudit( $taxonomy ) ? array_merge( $terms, [
			$this->constant( 'term_empty_dob_data' ) => _x( 'Empty Date-of-Birth', 'Default Term: Audit', 'geditorial-was-born' ),
			$this->constant( 'term_is_under_aged' )  => _x( 'Is Under-Aged', 'Default Term: Audit', 'geditorial-was-born' ),
		] ) : $terms;
	}

	public function audit_auto_audit_save_post( array $terms, object $post, string $taxonomy, array $currents, bool $update ): array
	{
		if ( ! $this->in_setting( $post->post_type, 'parent_posttypes' ) )
			return $terms;

		if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
			return $terms;

		$dob = WordPress\PostMeta::get( $metakey, $post );

		if ( $exists = term_exists( $this->constant( 'term_empty_dob_data' ), $taxonomy ) ) {

			if ( ! empty( $dob ) )
				$terms = Core\Arraay::stripByValue( $terms, $exists['term_id'] );

			else
				$terms[] = $exists['term_id'];
		}

		if ( $exists = term_exists( $this->constant( 'term_is_under_aged' ), $taxonomy ) ) {

			if ( ! Core\Date::isUnderAged( $dob, $this->get_setting( 'age_of_majority', 18 ), $this->default_calendar() ) )
				$terms = Core\Arraay::stripByValue( $terms, $exists['term_id'] );

			else
				$terms[] = $exists['term_id'];
		}

		return $terms;
	}

	public function papered_view_data_for_post( array $data, mixed $profile, mixed $source, ?string $context ): array
	{
		if ( ! $post = WordPress\Post::get( $source ) )
			return $data;

		if ( ! $this->in_setting( $post->post_type, 'parent_posttypes' ) )
			return $data;

		if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
			return $data;

		if ( ! $dob = WordPress\PostMeta::get( $metakey, $post ) )
			return $data;

		$type  = $this->default_calendar();
		$legal = $this->get_setting( 'age_of_majority', 18 );

		$data['source']['dob']['raw']           = $dob;
		$data['source']['dob']['cal']           = $type;
		$data['source']['dob']['age']           = Core\Date::calculateAge( $dob, $type );
		$data['source']['dob']['is_under_aged'] = Core\Date::isUnderAged( $dob, $legal, $type );
		$data['source']['rendered']['dob']      = gEditorial\Datetime::prepDateOfBirth( $dob, NULL, FALSE, $type );
		$data['source']['rendered']['age']      = Core\Number::localize( $data['source']['dob']['age'] );

		return $data;
	}

	public function imports_settings( string $sub ): void
	{
		if ( ! $this->check_settings( $sub, 'imports', 'per_page' ) )
			return;

		$this->action_self( 'postdate_after_post_override_date', 4 );
	}

	protected function render_imports_html( string $uri, string $sub, string $action, string $context ): bool
	{
		echo gEditorial\Settings::toolboxColumnOpen(
			_x( 'Birthday Imports', 'Header', 'geditorial-was-born' ) );

			$posttypes = $this->get_setting_posttypes( 'parent' );

			if ( $this->get_setting( 'override_dates', TRUE ) && count( $posttypes ) )
				$this->postdate__render_card_override_dates(
					$uri,
					$sub,
					$posttypes,
					_x( 'Post-Date by Birthday', 'Card Title', 'geditorial-was-born' )
				);

			else
				return gEditorial\Info::renderNoImportsAvailable();

			gEditorial\Settings::toolboxAfterLinks( $this->get_module_links( TRUE ) );

		echo '</div>';
		return TRUE;
	}

	protected function render_imports_html_before( string $uri, string $sub, string $action, string $context ): bool
	{
		return $this->postdate__render_before_override_dates(
			$this->get_setting( 'parent_posttypes', [] ),
			$this->_get_posttype_dob_metakey( self::req( 'type' ) ),
			$uri,
			$sub,
			'imports'
		);
	}

	public function postdate_after_post_override_date( mixed $post, string $datetime, array $metakeys, bool $verbose ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		$taxonomy = $this->constant( 'year_taxonomy' );
		$date     = Core\Date::getObject( $datetime );

		if ( ! $year = wp_date( 'Y', $date->getTimestamp() ) )
			return FALSE;

		if ( ! $term = WordPress\Term::get( self::dsh( 'year', Core\Number::translate( $year ) ), $taxonomy ) )
			return FALSE;

		$terms  = WordPress\Taxonomy::appendParentTermIDs( $term->term_id, $term->taxonomy );
		$result = wp_set_object_terms( $post->ID, $terms, $taxonomy, FALSE );

		if ( self::isError( $result ) )
			return gEditorial\Settings::processingListItem( $verbose,
				/* translators: `%1$s`: year taxonomy, `%2$s`: post title */
				_x( 'There is problem updating year taxonomy (%1$s) for &ldquo;%2$s&rdquo;.', 'Notice', 'geditorial-was-born' ), [
					Core\HTML::code( $year ),
					WordPress\Post::title( $post ),
				] );

		return gEditorial\Settings::processingListItem( $verbose,
			/* translators: `%1$s`: date-time, `%2$s`: year taxonomy, `%3$s`: post title */
			_x( '&ldquo;%1$s&rdquo; date is set with %2$s year on &ldquo;%3$s&rdquo;.', 'Notice', 'geditorial-was-born' ), [
				Core\HTML::code( gEditorial\Datetime::prepDateOfBirth( trim( $datetime ), NULL, $this->default_calendar() ) ),
				Core\HTML::code( $year ),
				WordPress\Post::title( $post ),
			], TRUE );
	}

	protected function latechores_post_aftercare( mixed $post ): bool|array
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
			return FALSE;

		return $this->postdate__get_post_data_for_latechores( $post, $metakey );
	}

	// NOTE: late overrides of the fields values and keys
	public function searchselect_result_extra_for_post( array $data, mixed $post, array $queried ): array
	{
		if ( empty( $queried['context'] )
			|| in_array( $queried['context'], [ 'select2', 'pairedimports' ], TRUE ) )
			return $data;

		if ( ! $post = WordPress\Post::get( $post ) )
			return $data;

		if ( ! $this->in_setting( $post->post_type, 'parent_posttypes' ) )
			return $data;

		if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
			return $data;

		if ( ! $dob = WordPress\PostMeta::get( $metakey, $post ) )
			return $data;

		$cal = $this->default_calendar();

		if ( empty( $data['age_raw'] ) )
			$data['age_raw'] = Core\Date::calculateAge( $dob, $cal );

		if ( empty( $data['age'] ) )
			$data['age'] = Core\Number::localize( $data['age_raw'] );

		// TODO: maybe provide message
		if ( ! array_key_exists( 'is_under_aged', $data ) )
			$data['is_under_aged'] = Core\Date::isUnderAged( $dob, $this->get_setting( 'age_of_majority', 18 ), $cal );

		return $data;
	}

	// @REF: `hook_dashboardsummary_paired_post_summaries()`
	public function paired_post_summaries( array $summaries, mixed $paired_term, ?string $posttype, ?string $taxonomy, array $posttypes, $post, ?string $context ): array
	{
		if ( ! Core\Arraay::exists( $posttypes, $this->get_setting_posttypes( 'parent' ) ) )
			return $summaries;

		if ( ! $html = $this->get_dashboard_summary_content( 'paired', NULL, $paired_term, 'li' ) )
			return $summaries;

		$summaries[] = [
			'key'     => $this->classs( 'summary' ),
			'class'   => '-paired-summary',
			// `'title'   => $this->get_string( 'widget_title', 'paired', 'dashboard', '' ),`
			'title'   => $this->strings_admin_widget_title( 'paired', '' ),
			'content' => Core\HTML::wrap( Core\HTML::tag( 'ul', $html ), 'list-columns -term-columns' ),
		];

		return $summaries;
	}

	private function _get_importer_fields( ?string $posttype = NULL ): array
	{
		return [
			'dob__cal'   => _x( 'BirthDate: Calendar', 'Import Field', 'geditorial-was-born' ),
			'dob__year'  => _x( 'BirthDate: Year', 'Import Field', 'geditorial-was-born' ),
			'dob__month' => _x( 'BirthDate: Month', 'Import Field', 'geditorial-was-born' ),
			'dob__day'   => _x( 'BirthDate: Day', 'Import Field', 'geditorial-was-born' ),
			'dob__full'  => _x( 'BirthDate: Full', 'Import Field', 'geditorial-was-born' ),
		];
	}

	public function importer_posts_fields( array $fields, string $posttype ): array
	{
		if ( ! $this->in_setting_posttypes( $posttype, 'parent' ) )
			return $fields;

		return array_merge( $fields, $this->_get_importer_fields( $posttype ) );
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

		if ( ! $this->in_setting_posttypes( $posttype, 'parent' ) || empty( $value ) )
			return $value;

		if ( ! in_array( $field, array_keys( $this->_get_importer_fields( $posttype ) ) ) )
			return $value;

		switch ( $field ) {

			case 'dob__cal'  : return Core\Date::sanitizeCalendar( Core\Text::trim( $value ), $this->default_calendar(), $this->list_calendars() );
			case 'dob__year' :
			case 'dob__month':
			case 'dob__day'  : return Core\Text::trim( Core\Number::translate( $value ) );
			case 'dob__full' : return gEditorial\Datetime::parseTheDay( Core\Text::trim( $value ), $this->default_calendar() );
		}

		return $value;
	}

	public function importer_posts_saved( object $post, array $arguments = [] ): void
	{
		if ( ! $post || ! $this->in_setting_posttypes( $post->post_type, 'parent' ) )
			return;

		$prefix    = sprintf( '%s__', 'dob' );
		$type      = $this->default_calendar();
		$calendars = $this->list_calendars();
		$fields    = array_keys( $this->_get_importer_fields( $post->post_type ) );
		$data      = [ 'cal' => $type ];

		// Pre-fills with extra-all data.
		foreach ( $arguments['extra_all'] ?? [] as $extra_key => $extra_data ) {

			if ( ! in_array( $extra_key, $fields ) )
				continue;

			if ( ! $value = Core\Text::trim( $extra_data ) )
				continue;

			$key = Core\Text::stripPrefix( $extra_key, $prefix );

			// will override all data!
			if ( 'full' === $key )
				$data = gEditorial\Datetime::parseTheDay( $value, $data['cal'] );

			else
				$data[$key] = Core\Number::translate( $value );

			// override the calendar type!
			if ( 'cal' === $key )
				$type = $value; // already sanitized!
		}

		// Checks for calendar type on current row.
		foreach ( $arguments['map'] ?? [] as $offset => $field ) {

			if ( ! in_array( $field, $fields ) )
				continue;

			if ( ! $value = Core\Text::trim( $arguments['raw'][$offset] ) )
				continue;

			if ( $field !== ( $prefix.'cal' ) )
				continue;

			// override the calendar type!
			$data['cal'] = Core\Date::sanitizeCalendar( $value, $type, $calendars );
			break;
		}

		foreach ( $arguments['map'] ?? [] as $offset => $field ) {

			if ( ! in_array( $field, $fields ) )
				continue;

			if ( ! $value = Core\Text::trim( $arguments['raw'][$offset] ) )
				continue;

			$key = Core\Text::stripPrefix( $field, $prefix );

			if ( 'cal' === $key )
				continue; // already checked!

			// will override all data!
			if ( 'full' === $key )
				$data = gEditorial\Datetime::parseTheDay( $value, $data['cal'] );

			else
				$data[$key] = Core\Number::translate( $value );
		}

		if ( 1 === count( $data ) )
			return; // `cal` only data will be ignored.

		if ( FALSE === $this->store_dob_for_post( $data, $post, $arguments['override'] ?? FALSE ) )
			$this->log( 'FAILED', sprintf( 'cannot store dob for post #%s', $post->ID ), $post->ID );
	}

	public function importer_posttype_extra_all(
		string  $posttype,
		array   $taxonomies,
		string  $name_template,
		string  $before      = '',
		string  $after       = '',
		string  $after_title = '',
		?string $context     = NULL,
	): void {

		if ( ! $this->in_setting_posttypes( $posttype, 'parent' ) )
			return;

		foreach ( $this->_get_importer_fields( $posttype ) as $field => $title ) {

			if ( 'dob__full' === $field )
				continue; // no need here!

			echo $before;
				echo Core\HTML::escape( $title );
			echo $after_title;

			if ( 'dob__cal' === $field )
				$this->do_settings_field( [
					'type'       => 'select',
					'field'      => $field,
					'values'     => $this->list_calendars(),
					'default'    => $this->default_calendar(),
					'none_title' => gEditorial\Settings::showOptionNone(),
					'name_attr'  => sprintf( $name_template, $field ),
				] );

			else
				$this->do_settings_field( [
					'type'      => 'number',
					'field'     => $field,
					'name_attr' => sprintf( $name_template, $field ),
				] );

			echo $after;
		}
	}

	public function store_dob_for_post( array $input, mixed $post = NULL, bool $override = FALSE ): ?bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $this->in_setting_posttypes( $post->post_type, 'parent' ) )
			return FALSE;

		if ( ! $metakey = $this->_get_posttype_dob_metakey( $post->post_type ) )
			return FALSE;

		if ( ! $override && WordPress\PostMeta::get( $metakey, $post ) )
			return NULL;

		$date  = '';
		$data  = array_filter( $input );
		$parts = count( $data );

		// calendar only
		if ( 1 === $parts )
			return NULL;

		// accepts year only
		if ( 2 === $parts
			&& array_key_exists( 'cal', $data )
			&& array_key_exists( 'year', $data ) )
			$date = gEditorial\Datetime::prepYearOnly( $data['year'] ?: '', FALSE );

		else if ( 4 === $parts )
			$date = gEditorial\Datetime::makeMySQLFromInput(
				self::dsh(
					$data['year'],
					$data['month'],
					$data['day'],
				),
				'Y-m-d',
				$data['cal'],
				NULL,
				'',
			);

		if ( ! $date && ! $override )
			return NULL;

		return WordPress\PostMeta::store( $metakey, $date, $post );
	}
}

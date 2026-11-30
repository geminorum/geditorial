<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait SettingsPostTypes
{
	/**
	 * Retrieves settings key for the target post-types.
	 * NOTE: common targets: `subcontent`, `parent`, `directed`, `supported`
	 *
	 * @param string $target
	 * @return string
	 */
	protected function get_setting_key_posttypes_for_target( string $target ): string
	{
		return self::und( $target, 'posttypes' );
	}

	/**
	 * Retrieves settings field for the target post-types.
	 *
	 * @param string $target
	 * @param string $title
	 * @param string $description
	 * @return array
	 */
	protected function settings_posttypes_for_target( string $target, ?string $title = NULL, ?string $description = NULL ): array
	{
		return [
			'type'        => 'checkboxes-panel-expanded',
			'field'       => $this->get_setting_key_posttypes_for_target( $target ),
			'values'      => $this->get_settings_posttypes_for_target( $target ),
			'title'       => $title ?? _x( 'Supported Post-types', 'Setting Title', 'geditorial-admin' ),
			'description' => $description ?? '',
		];
	}

	/**
	 * Retrieves settings option for the target post-types.
	 * NOTE: common targets: `subcontent`, `parent`, `directed`, `supported`
	 *
	 * @param string $target
	 * @param array $fallback
	 * @return array
	 */
	public function get_setting_posttypes( $target, $fallback = [] )
	{
		return $target
			? $this->get_setting( $this->get_setting_key_posttypes_for_target( $target ), $fallback )
			: $fallback;
	}

	/**
	 * Checks if post-type is in settings option for the target post-types.
	 * NOTE: common targets: `subcontent`, `parent`, `directed`, `supported`
	 *
	 * @param false|string $posttype
	 * @param string $target
	 * @param bool $fallback
	 * @return bool
	 */
	public function in_setting_posttypes( false|string $posttype, string $target, bool $fallback = FALSE ): bool
	{
		return ( $posttype && in_array( $posttype, $this->get_setting_posttypes( $target ) ) ) || $fallback;
	}

	public function register_settings_posttypes_option( $title = NULL )
	{
		$title ??= $this->get_string( 'post_types_title', FALSE, 'settings',
			_x( 'Supported Post-types', 'Internal: SettingsPostTypes: Field Title', 'geditorial-admin' ) );

		$option = $this->hook_base( $this->module->name );
		$id     = self::und( $option, 'posttypes' );

		Services\Modulation::addSection( $option, [
			'id'            => $id,
			'title'         => _x( 'Post-types', 'Internal: SettingsPostTypes: Section Title', 'geditorial-admin' ),
			'section_class' => 'posttypes_option_section',
		] );

		add_settings_field( 'post_types',
			$title,
			[ $this, 'settings_posttypes_option' ],
			$option,
			$id,
		);
	}

	public function settings_posttypes_option()
	{
		if ( $before = $this->get_string( 'post_types_before', FALSE, 'settings', NULL ) )
			Core\HTML::desc( $before );

		echo gEditorial\Settings::tabPanelOpen( FALSE, '-panel-expanded' );

		foreach ( $this->all_posttypes() as $posttype => $label ) {

			$html = Core\HTML::tag( 'input', [
				'type'    => 'checkbox',
				'value'   => 'enabled',
				'id'      => 'type-'.$posttype,
				'name'    => $this->hook_base( $this->module->name ).'[post_types]['.$posttype.']',
				'checked' => ! empty( $this->options->post_types[$posttype] ),
			] );

			$html.= '&nbsp;'.Core\HTML::escape( $label );
			$html.= ' &mdash; <code>'.$posttype.'</code>';

			Core\HTML::label( $html, 'type-'.$posttype, 'li' );
		}

		echo '</ul></div>';

		if ( $after = $this->get_string( 'post_types_after', FALSE, 'settings', NULL ) )
			Core\HTML::desc( $after );
	}

	// Enabled post-types for this module
	public function posttypes( null|string|array $posttypes = NULL ): array
	{
		if ( is_null( $posttypes ) )
			$posttypes = [];

		else if ( ! is_array( $posttypes ) )
			$posttypes = [ $this->constant( $posttypes ) ];

		if ( empty( $this->options->post_types ) )
			return $posttypes;

		$posttypes = array_merge( $posttypes, array_keys( array_filter( $this->options->post_types ) ) );

		return did_action( 'wp_loaded' )
			? array_filter( $posttypes, 'post_type_exists' )
			: $posttypes;
	}

	public function posttype_supported( mixed $posttype ): bool
	{
		return $posttype
			&& is_string( $posttype )
			&& in_array( $posttype, $this->posttypes(), TRUE );
	}

	public function posttype_woocommerce( mixed $posttype, bool $supported_default = TRUE ): bool
	{
		return $posttype
			&& is_string( $posttype )
			&& $posttype === WordPress\WooCommerce::PRODUCT_POSTTYPE
			&& $this->get_setting( 'woocommerce_support', $supported_default );
	}

	public function posttype_anchor( string $posttype ): string
	{
		$posttype = $this->constant( $posttype, $posttype );
		$object   = WordPress\PostType::object( $posttype );

		if ( ! empty( $object->rest_base ) )
			return $object->rest_base;

		return Core\L10n::pluralize( $posttype );
	}

	public function screen_posttype_supported( object $screen, null|false|string|array $base = NULL ): bool
	{
		$base ??= [ 'edit', 'post' ];

		if ( $base && ! in_array( $screen->base, (array) $base, TRUE ) )
			return FALSE;

		return $this->posttype_supported( $screen->post_type );
	}

	public function list_posttypes(
		mixed             $pre        = NULL,
		null|string|array $posttypes  = NULL,
		?string           $capability = NULL,
		?array            $args       = NULL,
		?int              $user_id    = NULL,
	): array {

		if ( is_null( $pre ) )
			$pre = [];

		else if ( TRUE === $pre )
			$pre = [ 'all' => _x( 'All PostTypes', 'Module', 'geditorial-admin' ) ];

		$all = WordPress\PostType::get( 0, $args ?? [ 'show_ui' => TRUE ], $capability, $user_id );

		foreach ( $this->posttypes( $posttypes ) as $posttype ) {

			if ( array_key_exists( $posttype, $all ) )
				$pre[$posttype] = $all[$posttype];

			// only if no checks required
			else if ( is_null( $capability ) && WordPress\PostType::exists( $posttype ) )
				$pre[$posttype] = $posttype;
		}

		return $pre;
	}

	public function all_posttypes( ?array $args = NULL, string|array $exclude_extra = [] ): array
	{
		return Core\Arraay::stripByKeys(
			WordPress\PostType::get( 0, $args ?? [ 'show_ui' => TRUE ] ),
			Core\Arraay::prepString(
				$this->posttypes_excluded( $exclude_extra ),
			)
		);
	}

	// DEFAULT METHOD
	protected function posttypes_excluded( string|array $extra = [] ): array
	{
		$extra = (array) $extra;

		if ( method_exists( $this, 'paired_get_constants' ) ) {

			if ( $paired = $this->paired_get_constants() )
				$extra[] = $this->constant( $paired[0] );
		}

		return $this->filters( 'posttypes_excluded',
			gEditorial\Settings::posttypesExcluded(
				$extra,
				$this->keep_posttypes,
			)
		);
	}

	// DEFAULT METHOD
	protected function posttypes_parents( string|array $extra = [] ): array
	{
		return $this->filters( 'posttypes_parents', gEditorial\Settings::posttypesParents( $extra ) );
	}

	// DEFAULT METHOD
	protected function posttypes_for_target( string $target, string|array $extra = [] ): array
	{
		return $this->filters( 'posttypes_for_target',
			array_merge( array_keys( $this->all_posttypes() ), (array) $extra ),
			$target,
		);
	}

	/**
	 * Gets post-type parents for use in settings.
	 *
	 * @param array $extra
	 * @param string $capability
	 * @return array
	 */
	protected function get_settings_posttypes_parents( string|array $extra = [], ?string $capability = NULL ): array
	{
		$list      = [];
		$posttypes = WordPress\PostType::get( 0, [ 'show_ui' => TRUE ], $capability );

		foreach ( $this->posttypes_parents( $extra ) as $posttype ) {

			if ( array_key_exists( $posttype, $posttypes ) )
				$list[$posttype] = $posttypes[$posttype];

			// only if no checks required
			else if ( is_null( $capability ) && WordPress\PostType::exists( $posttype ) )
				$list[$posttype] = $posttype;
		}

		return $list;
	}

	/**
	 * Gets target post-types for use in settings.
	 *
	 * @param string $target
	 * @param array $extra
	 * @param string $capability
	 * @param string|array $supports
	 * @return array
	 */
	protected function get_settings_posttypes_for_target(
		string            $target,
		string|array      $extra      = [],
		?string           $capability = NULL,
		null|string|array $supports   = NULL,
	): array {

		$list      = [];
		$posttypes = WordPress\PostType::get( 0, [ 'show_ui' => TRUE ], $capability );

		foreach ( $this->posttypes_for_target( $target, $extra ) as $posttype ) {

			if ( array_key_exists( $posttype, $posttypes ) )
				$list[$posttype] = $posttypes[$posttype];

			// only if no checks required
			else if ( is_null( $capability ) && WordPress\PostType::exists( $posttype ) )
				$list[$posttype] = $posttype;
		}

		return $list;
	}
}

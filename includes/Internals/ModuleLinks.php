<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait ModuleLinks
{
	// TODO: link to the `Customizer`
	protected function get_module_links( bool $compact = FALSE ): array
	{
		$links    = [];
		$screen   = get_current_screen();
		$disabled = $this->setup_disabled();
		$system   = gEditorial\Plugin::system();

		// already registered links
		foreach ( $this->module_links as $module_link ) {

			if ( ! empty( $module_link['posttype'] )
				&& WordPress\Screen::isPosttype( $module_link['posttype'], $screen ) )
					continue;

			else if ( ! empty( $module_link['taxonomy'] )
				&& WordPress\Screen::isTaxonomy( $module_link['taxonomy'], $screen ) )
					continue;

			if ( ! empty( $module_link['cap'] ) ) {

				if ( TRUE === $module_link['cap']
					|| current_user_can( $module_link['cap'] ) )
						$links[] = $module_link;

			} else {

				$links[] = $module_link;
			}
		}

		if ( ! $disabled && method_exists( $this, 'reports_settings' )
			&& ! gEditorial\Settings::isScreenContext( 'reports', $screen )
			&& current_user_can( gEditorial\Plugin::CAPABILITY_REPORTS ) ) {

			foreach ( $this->append_sub( [], 'reports' ) as $sub => $title )
				$links[] = [
					'context' => 'reports',
					'sub'     => $sub,
					'text'    => $title,
					'url'     => $this->get_module_url( 'reports', $sub ),
					'title'   => $compact
						? _x( 'Reports', 'Module: Extra Link: Reports', 'geditorial-admin' )
						: sprintf(
							/* translators: `%s`: subtitle */
							_x( '%s Reports', 'Module: Extra Link: Reports', 'geditorial-admin' ),
							is_array( $title ) ? $title['title'] : $title,
						),
				];
		}

		if ( ! $disabled && method_exists( $this, 'tools_settings' )
			&& ! gEditorial\Settings::isScreenContext( 'tools', $screen )
			&& current_user_can( gEditorial\Plugin::CAPABILITY_TOOLS ) ) {

			foreach ( $this->append_sub( [], 'tools' ) as $sub => $title )
				$links[] = [
					'context' => 'tools',
					'sub'     => $sub,
					'text'    => $title,
					'url'     => $this->get_module_url( 'tools', $sub ),
					'title'   => $compact
						? _x( 'Tools', 'Module: Extra Link: Tools', 'geditorial-admin' )
						: sprintf(
							/* translators: `%s`: subtitle */
							_x( '%s Tools', 'Module: Extra Link: Tools', 'geditorial-admin' ),
							is_array( $title ) ? $title['title'] : $title,
						),
				];
		}

		if ( ! $disabled && method_exists( $this, 'roles_settings' )
			&& ! gEditorial\Settings::isScreenContext( 'roles', $screen )
			&& current_user_can( gEditorial\Plugin::CAPABILITY_ROLES ) ) {

			foreach ( $this->append_sub( [], 'roles' ) as $sub => $title )
				$links[] = [
					'context' => 'roles',
					'sub'     => $sub,
					'text'    => $title,
					'url'     => $this->get_module_url( 'roles', $sub ),
					'title'   => $compact
						? _x( 'Roles', 'Module: Extra Link: Roles', 'geditorial-admin' )
						: sprintf(
							/* translators: `%s`: subtitle */
							_x( '%s Roles', 'Module: Extra Link: Roles', 'geditorial-admin' ),
							is_array( $title ) ? $title['title'] : $title,
						),
				];
		}

		if ( ! $disabled && method_exists( $this, 'imports_settings' )
			&& ! gEditorial\Settings::isScreenContext( 'imports', $screen )
			&& current_user_can( gEditorial\Plugin::CAPABILITY_IMPORTS ) ) {

			foreach ( $this->append_sub( [], 'imports' ) as $sub => $title )
				$links[] = [
					'context' => 'imports',
					'sub'     => $sub,
					'text'    => $title,
					'url'     => $this->get_module_url( 'imports', $sub ),
					'title'   => $compact
						? _x( 'Imports', 'Module: Extra Link: Tools', 'geditorial-admin' )
						: sprintf(
							/* translators: `%s`: subtitle */
							_x( '%s Imports', 'Module: Extra Link: Tools', 'geditorial-admin' ),
							is_array( $title ) ? $title['title'] : $title,
						),
				];
		}

		if ( isset( $this->caps['settings'] )
			&& ! gEditorial\Settings::isScreenContext( 'settings', $screen )
			// `&& current_user_can( gEditorial\Plugin::CAPABILITY_SETTINGS ) ) {`
			&& $this->cuc( 'settings' ) ) {
			$links[] = [
				'context' => 'settings',
				'sub'     => $this->key,
				'text'    => $this->module->title,
				'url'     => $this->get_module_url( 'settings' ),
				'title'   => $compact
					? _x( 'Settings', 'Module: Extra Link: Settings', 'geditorial-admin' )
					: sprintf(
						/* translators: `%s`: module title */
						_x( '%s Settings', 'Module: Extra Link: Settings', 'geditorial-admin' ),
						$this->module->title,
					),
			];
		}

		if ( GEDITORIAL_DISABLE_HELP_TABS )
			return $links;

		if ( $docs = $this->get_module_url( 'docs' ) )
			$links[] = [
				'context' => 'docs',
				'sub'     => $this->key,
				'text'    => $this->module->title,
				'url'     => $docs,
				'title'   => $compact
					? _x( 'Docs', 'Module: Extra Link: Documentation', 'geditorial-admin' )
					: sprintf(
						/* translators: `%s`: module title */
						_x( '%s Documentation', 'Module: Extra Link: Module Documentation', 'geditorial-admin' ),
						$this->module->title,
					),
			];

		if ( 'config' !== $this->module->name && ! $compact )
			$links[] = [
				'context' => 'docs',
				'sub'     => FALSE,
				'text'    => _x( 'Documentation', 'Module: Extra Link: Documentation', 'geditorial-admin' ),
				'url'     => Services\SystemHelp::getModuleDocsURL( FALSE ),
				'title'   => sprintf(
					/* translators: `%s`: system string */
					_x( '%s Documentation', 'Module: Extra Link: System Documentation', 'geditorial-admin' ),
					$system,
				),
			];

		return $links;
	}

	public function get_module_url( ?string $context = NULL, ?string $sub = NULL, array $extra = [] ): string
	{
		$sub     ??= $this->key;
		$context ??= $this->default_link_context;

		switch ( $context ) {
			case 'tools'    :
			case 'rols'     :
			case 'imports'  :
			case 'reports'  : $url = gEditorial\Settings::getURLbyContext( $context ); break;
			case 'config'   : $url = gEditorial\Settings::getURLbyContext( 'settings' ); break;
			case 'settings' : $url = gEditorial\Settings::getURLbyContext( 'settings', TRUE, [ 'module' => $this->module->name ] ); $sub = FALSE; break;
			case 'docs'     : $url = Services\SystemHelp::getModuleDocsURL( $this->module ); $sub = FALSE; break;
			case 'listtable': $url = $this->get_adminpage_url( TRUE, [], 'adminmenu' ); $sub = FALSE; break; // DEPRECATED
			case 'adminpage': $url = $this->get_adminpage_url( TRUE, [], 'adminmenu' ); $sub = FALSE; break;
			     default    : $url = Core\URL::current();
		}

		if ( FALSE === $url )
			return FALSE;

		return add_query_arg( array_merge( [
			'sub' => $sub,
		], $extra ), $url );
	}

	// @SEE: `Settings::getURLbyContext()`
	protected function get_adminpage_url(
		bool $full = TRUE,
		array $extra = [],
		?string $context = NULL,
		?string $admin_base = NULL,
	): string {

		$context ??= 'mainpage';

		$page = in_array( $context, [
			'mainpage',
			'adminmenu',
		], TRUE )
			? $this->classs()
			: $this->classs( $context );

		if ( ! $full )
			return $page;

		$admin_base ??= in_array( $context, [
			'adminmenu',
			'printpage',
			'framepage',
			'newpost',
			'importitems',
		], TRUE )
			? get_admin_url( NULL, 'index.php' )
			: get_admin_url( NULL, 'admin.php' );

		return add_query_arg( array_merge( [ 'page' => $page ], $extra ), $admin_base );
	}

	// DEFAULT METHOD
	public function get_linked_to_posts( mixed $post = NULL, bool $single = FALSE, bool $published = TRUE ): false|int
	{
		if ( $this->_paired && method_exists( $this, 'paired_get_constants' ) ) {

			// `if ( $constants = $this->paired_get_constants() )`
			// 	`return $this->paired_do_get_to_posts( $constants[0], $constants[1], $post, $single, $published );`

			// NOTE: `published` status is the only available on non-admin
			if ( $linked = $this->paired_all_connected_from( $post, NULL, 'ids' ) )
				return $single ? reset( $linked ) : $linked;
		}

		return FALSE;
	}

	protected function modulelinks__hook_calendar_linked_post( ?object $screen = NULL, ?string $module = NULL ): bool
	{
		$module ??= 'schedule';

		if ( ! gEditorial\Settings::isScreenContext( $module, $screen ) )
			return FALSE;

		return add_filter( $this->classs_base( $module, 'post_row_title' ),
			function ( $title, $post, $the_day, $calendar_args )
				use ( $module ) {

				if ( ! $this->posttype_supported( $post->post_type ) )
					return $title;

				if ( ! $linked = $this->get_linked_to_posts( $post->ID, TRUE ) )
					return $title;

				return sprintf( '%s – %s', $title, WordPress\Post::title( $linked ) );

			}, 12, 4 );
	}

	protected function modulelinks__register_headerbuttons( ?array $contexts = NULL ): array
	{
		if ( is_null( $contexts ) ) {

			$screen   = get_current_screen();
			$contexts = [];

			if ( $this->module->configure && ! gEditorial\Settings::isScreenContext( 'settings', $screen ) )
				$contexts['settings'] = _x( 'Settings', 'Internal: ModuleLinks: Header Button', 'geditorial-admin' );

			if ( method_exists( $this, 'reports_settings' ) && ! gEditorial\Settings::isScreenContext( 'reports', $screen ) )
				$contexts['reports'] = _x( 'Reports', 'Internal: ModuleLinks: Header Button', 'geditorial-admin' );

			if ( method_exists( $this, 'tools_settings' ) && ! gEditorial\Settings::isScreenContext( 'tools', $screen ) )
				$contexts['tools'] = _x( 'Tools', 'Internal: ModuleLinks: Header Button', 'geditorial-admin' );

			if ( method_exists( $this, 'roles_settings' ) && ! gEditorial\Settings::isScreenContext( 'roles', $screen ) )
				$contexts['roles'] = _x( 'Roles', 'Internal: ModuleLinks: Header Button', 'geditorial-admin' );

			if ( method_exists( $this, 'imports_settings' ) && ! gEditorial\Settings::isScreenContext( 'imports', $screen ) )
				$contexts['imports'] = _x( 'Imports', 'Internal: ModuleLinks: Header Button', 'geditorial-admin' );

			if ( method_exists( $this, 'customs_settings' ) && ! gEditorial\Settings::isScreenContext( 'customs', $screen ) )
				$contexts['customs'] = _x( 'Customs', 'Internal: ModuleLinks: Header Button', 'geditorial-admin' );
		}

		$thrift_mode = $this->is_thrift_mode();

		foreach ( $contexts as $context => $text ) {

			if ( ! $this->cuc( $context, 'manage_options' ) )
				continue;

			Services\HeaderButtons::register( self::und( 'module', $context ), [
				'text'     => $text,
				'link'     => $this->get_module_url( $context ),
				'title'    => WordPress\Strings::makeTitleAttribute( $this->module->title, $this->module->desc ),
				'icon'     => $this->modulelinks__get_context_icon( $context, FALSE ),
				'class'    => '-link-to-'.$context,
				'compact'  => $thrift_mode,
				'priority' => 20,
			] );
		}

		return $contexts;
	}

	protected function modulelinks__get_context_icon( string $context, null|string|array $fallback = NULL ): string|array
	{
		switch ( $context ) {
			case 'customs' : return 'admin-customizer';
			case 'imports' : return 'upload';
			case 'kiosks'  : return 'slides';
			case 'reports' : return 'chart-pie';
			case 'roles'   : return 'groups';
			case 'settings': return $this->module->icon;
			case 'tests'   : return 'code-standards';
			case 'tools'   : return 'admin-tools';
		}

		return $fallback ?? 'screenoptions';
	}

	protected function modulelinks__register_posttype_export_headerbuttons(
		string $constant_or_posttype,
		?string $context = 'reports',
		bool    $check   = TRUE,
	): false|string {

		if ( ! method_exists( $this, 'exports_get_export_links' ) )
			return FALSE;

		if ( $check && ! $this->cuc( $context ) )
			return FALSE;

		$posttype = $this->constant( $constant_or_posttype, $constant_or_posttype );
		$links    = $this->exports_get_export_links( $posttype, $context, 'posttype' );
		$icon     = Services\Icons::get( 'download' );

		foreach ( $links as $name => $url )
			Services\HeaderButtons::register( $name, [
				'html'     => $url,
				'icon'     => $icon,
				'priority' => 800,
			] );

		return $posttype;
	}
}

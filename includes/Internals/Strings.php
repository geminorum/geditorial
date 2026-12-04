<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait Strings
{
	public function get_string(
		string            $string,
		null|false|string $subgroup = 'post',
		null|false|string $group    = 'titles',   // WTF?!
		null|false|string $fallback = FALSE,
		bool              $moveup   = TRUE,
	): null|false|string {

		if ( $subgroup && isset( $this->strings[$group][$subgroup][$string] ) )
			return $this->strings[$group][$subgroup][$string];

		if ( isset( $this->strings[$group]['post'][$string] ) )
			return $this->strings[$group]['post'][$string];

		if ( $moveup && isset( $this->strings[$group][$string] ) )
			return $this->strings[$group][$string];

		if ( FALSE === $fallback )
			return $string;

		return $fallback;
	}

	// NOTE: merge numeric keys will rearrange them!
	public function get_strings(
		false|string     $subgroup,
		string           $group    = 'titles',
		null|false|array $fallback = [],         // NOTE: fallback will merge if is an array
		bool             $moveup   = FALSE,      // NOTE: `moveup` is FALSE by default
	): null|false|array {

		if ( $subgroup && isset( $this->strings[$group][$subgroup] ) )
			return is_array( $fallback ) && count( $fallback )
				? array_merge( $fallback, $this->strings[$group][$subgroup] )
				: $this->strings[$group][$subgroup];

		if ( $moveup && isset( $this->strings[$group] ) )
			return is_array( $fallback ) && count( $fallback )
				? array_merge( $fallback, $this->strings[$group] )
				: $this->strings[$group];

		return $fallback;
	}

	// NOTE: for post-type/taxonomy use:
	// - `Services\CustomPostType::getLabel( $posttype, 'noop' );`
	// - `Services\CustomTaxonomy::getLabel( $taxonomy, 'noop' );`
	public function get_noop( string $constant ): array
	{
		if ( ! empty( $this->strings['noops'][$constant] ) )
			return $this->strings['noops'][$constant];

		if ( NULL !== ( $pre = gEditorial\Info::getNoop( $constant ) ) )
			return $pre;

		$noop = [
			// `'context' => ucwords( $module->name ).' Internal: Strings: Noop',` // no need
			// `'domain'  => 'geditorial',`
			'domain'  => $this->base,
		];

		if ( ! empty( $this->strings['labels'][$constant]['name'] ) )
			$noop['plural'] = $this->strings['labels'][$constant]['name'];

		else
			$noop['plural'] = Core\L10n::pluralize( $constant );

		if ( ! empty( $this->strings['labels'][$constant]['singular_name'] ) )
			$noop['singular'] = $this->strings['labels'][$constant]['singular_name'];

		else
			$noop['singular'] = $constant;

		return $noop;
	}

	public function nooped_count( string $constant, int $count ): string
	{
		return sprintf(
			gEditorial\Helper::noopedCount( $count, $this->get_noop( $constant ) ),
			Core\Number::format( $count ),
		);
	}

	protected function strings_metabox_noitems_via_posttype(
		string       $posttype_or_constant,
		?string      $context = 'default',
		?string      $default = NULL,
		mixed        $post    = NULL,
		false|string $prop    = 'empty',
		false|string $group   = 'metabox',
	): string {

		if ( is_null( $default ) ) {

			switch ( $context ) {

				case 'listbox':
				case 'default':
				default:

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'No items connected to &ldquo;%1$s&rdquo; %2$s!', 'Module: MetaBox Empty: `listbox_empty`', 'geditorial-admin' );
			}
		}

		$html = sprintf(
			$this->get_string( self::und( $context, $prop ), $posttype_or_constant, 'metabox', $default ),
			WordPress\Post::title( $post ) ?: gEditorial\Plugin::untitled( FALSE ),
			Services\CustomPostType::getLabel( $this->constant( $posttype_or_constant, $posttype_or_constant ), 'singular_name' ) ?: '',
		);

		return WordPress\IsIt::blockEditor()
			? Core\Coding::entityDecode( $html )
			: $html;
	}

	protected function strings_metabox_button_via_posttype(
		string       $posttype_or_constant,
		?string      $context = 'default',
		?string      $default = NULL,
		mixed        $post    = NULL,
		false|string $prop    = 'button',
		false|string $group   = 'metabox',
	): string {

		if ( is_null( $default ) ) {

			switch ( $context ) {

				case 'heading':

					/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
					$default = _x( '{{module_title}}', 'Internal: Strings: MetaBox via Posttype: `heading_button`', 'geditorial-admin' );
					break;

				case 'reports':

					/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
					$default = _x( '{{module_title}} Report', 'Internal: Strings: MetaBox via Posttype: `reports_button`', 'geditorial-admin' );
					break;

				default:

					/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
					$default = _x( 'About &ldquo;{{singular_name}}&rdquo;', 'Internal: Strings: MetaBox via Posttype: `default_button`', 'geditorial-admin' );
			}
		}

		$string = $this->get_string(
			self::und( $context, $prop ),
			$posttype_or_constant,
			$group,
			$default,
		);

		if ( Core\Text::has( $string, '{{' ) )
			$string = Core\Text::replaceTokens( $string, [
				'post_title'    => WordPress\Post::title( $post ) ?: gEditorial\Plugin::untitled( FALSE ),
				'singular_name' => Services\CustomPostType::getLabel( $this->constant( $posttype_or_constant, $posttype_or_constant ), 'singular_name' ) ?: '',
				'module_title'  => $this->module->title ?? '',
			] );

		return WordPress\IsIt::blockEditor()
			? Core\Coding::entityDecode( $string )
			: $string;
	}

	protected function strings_metabox_title_via_posttype(
		string       $posttype_or_constant,
		?string      $context = 'default',
		?string      $default = NULL,
		mixed        $post    = NULL,
		false|string $prop    = 'title',
		false|string $group   = 'metabox',
	): string {

		if ( is_null( $default ) ) {

			switch ( $context ) {

				case 'heading':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name, `%3$s`: current module title */
					$default = _x( '%3$s for %1$s', 'Internal: Strings: MetaBox via Posttype: `heading_title`', 'geditorial-admin' );
					break;

				case 'reports':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name, `%3$s`: current module title */
					$default = _x( '%3$s Report for %1$s', 'Internal: Strings: MetaBox via Posttype: `reports_title`', 'geditorial-admin' );
					break;

				case 'supportedbox':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'For this &ldquo;%2$s&rdquo;', 'Internal: Strings: MetaBox via Posttype: `supportedbox_title`', 'geditorial-admin' );
					break;

				case 'printingbox':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'Prints for this &ldquo;%2$s&rdquo;', 'Internal: Strings: MetaBox via Posttype: `printingbox_title`', 'geditorial-admin' );
					break;

				case 'mainbox':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'The %2$s', 'Internal: Strings: MetaBox via Posttype: `mainbox_title`', 'geditorial-admin' );
					break;

				case 'overviewbox': // DEPRECATED
				case 'informedbox':
				case 'pairedbox':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'Connected &ldquo;%2$s&rdquo;', 'Internal: Strings: MetaBox via Posttype: `pairedbox_title`', 'geditorial-admin' );
					break;

				case 'megabox': // DEPRECATED
				case 'tablebox':
				case 'listbox':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'In &ldquo;%1$s&rdquo; %2$s', 'Internal: Strings: MetaBox via Posttype: `listbox_title`', 'geditorial-admin' );
					break;

				case 'quickedit':

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'The %2$s', 'Internal: Strings: MetaBox via Posttype: `quickedit_title`', 'geditorial-admin' );
					break;

				case 'default':
				default:

					/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
					$default = _x( 'About &ldquo;%2$s&rdquo;', 'Internal: Strings: MetaBox via Posttype: `default_title`', 'geditorial-admin' );
			}
		}

		$html = sprintf(
			$this->get_string( self::und( $context, $prop ), $posttype_or_constant, $group, $default ),
			WordPress\Post::title( $post ) ?: gEditorial\Plugin::untitled( FALSE ),
			Services\CustomPostType::getLabel( $this->constant( $posttype_or_constant, $posttype_or_constant ), 'singular_name' ),
			$this->module->title ?? '',
		);

		return WordPress\IsIt::blockEditor()
			? Core\Coding::entityDecode( $html )
			: $html;
	}

	protected function strings_metabox_title_via_taxonomy(
		string       $taxonomy_or_constant,
		?string      $context = 'default',
		?string      $default = NULL,
		mixed        $term    = NULL,
		false|string $prop    = 'title',
		false|string $group   = 'metabox',
	): string {

		if ( is_null( $default ) ) {

			switch ( $context ) {

				case 'supportedbox':

					/* translators: `%1$s`: current term title, `%2$s`: taxonomy singular name */
					$default = _x( 'For this &ldquo;%2$s&rdquo;', 'Internal: Strings: MetaBox via Taxonomy: `supportedbox_title`', 'geditorial-admin' );
					break;

				case 'default':
				default:

					/* translators: `%1$s`: current term title, `%2$s`: taxonomy singular name */
					$default = _x( 'About &ldquo;%2$s&rdquo;', 'Internal: Strings: MetaBox via Taxonomy: `default_title`', 'geditorial-admin' );
			}
		}

		$html = sprintf(
			$this->get_string( self::und( $context, $prop ), $taxonomy_or_constant, $group, $default ),
			WordPress\Term::title( $term ) ?: gEditorial\Plugin::untitled( FALSE ),
			Services\CustomTaxonomy::getLabel( $this->constant( $taxonomy_or_constant, $taxonomy_or_constant ), 'singular_name' ),
		);

		return WordPress\IsIt::blockEditor()
			? Core\Coding::entityDecode( $html )
			: $html;
	}

	protected function strings_misc_title_via_post(
		?string      $context = NULL,
		?string      $prefix  = NULL,
		mixed        $post    = NULL,
		?string      $default = NULL,
		false|string $prop    = 'title',
		false|string $group   = 'misc',
	): string {

		if ( ! $post = WordPress\Post::get( $post ) )
			return '';

		if ( is_null( $default ) ) {
			switch ( $context ) {

				case 'assignment':

					$default = 'mainapp' === $prefix
						/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
						? _x( 'Assignment Dock for {{post_title}}', 'Internal: Strings: Misc: Assignment', 'geditorial-admin' )
						/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
						: _x( 'Assignment Overview for {{post_title}}', 'Internal: Strings: Misc: Assignment', 'geditorial-admin' );

					break;

				case 'subcontent':

					$default = 'mainapp' === $prefix
						/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
						? _x( 'Grid Dock for {{post_title}}', 'Internal: Strings: Misc: Sub-content', 'geditorial-admin' )
						/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
						: _x( 'Grid Overview for {{post_title}}', 'Internal: Strings: Misc: Sub-content', 'geditorial-admin' );

					break;

				case 'importitems':

					/* translators: `{{post_title}}`: current post title, `{{singular_name}}`: post-type singular name, `{{module_title}}`: current module title */
					$default = _x( 'Import Items for {{post_title}}', 'Internal: Strings: Misc: Import Items', 'geditorial-admin' );
					break;

				default:
					$default = '{{post_title}}';
			}

		} else if ( Core\Text::has( $default, '%s' ) ) {

			$default = str_ireplace( '%s', '{{post_title}}', $default );
		}

		$string = $this->get_string(
			self::und( $prefix, $prop ),
			$context ?? FALSE,
			$group,
			$default,
		);

		if ( Core\Text::has( $string, '{{' ) )
			$string = Core\Text::replaceTokens( $string, [
				'post_title'    => WordPress\Post::title( $post ) ?: gEditorial\Plugin::untitled( FALSE ),
				'singular_name' => Services\CustomPostType::getLabel( $post, 'singular_name' ) ?: '',
				'module_title'  => $this->module->title ?? '',
			] );

		return WordPress\IsIt::blockEditor()
			? Core\Coding::entityDecode( $string )
			: $string;
	}

	protected function strings_admin_widget_title(
		?string      $context = 'default',
		?string      $default = NULL,
		false|string $prop    = 'widget_title',
		false|string $group   = 'dashboard',
	): string {

		$string = $this->get_string(
			$prop,
			$context ?? FALSE,
			$group,
			$default,
		);

		return $string ?? sprintf(
			/* translators: `%s`: system string */
			_x( '%s Content Summary', 'Internal: Strings: Dashboard Widget Title', 'geditorial-admin' ),
			gEditorial\Plugin::system(),
		);
	}

	// OLD: `subcontent_get_empty_notice()`
	protected function get_notice_for_empty(
		?string $context      = 'display',
		?string $string_key   = NULL,
		bool    $check_thrift = TRUE,
	): string {

		if ( $check_thrift && $this->is_thrift_mode() )
			return '<div class="-placeholder-empty"></div>';

		return Core\HTML::tag( 'p', [
			'class' => [ 'description', '-description', '-empty' ],
		], $this->get_string( $string_key ?? 'empty', $context, 'notices', gEditorial\Plugin::noinfo( FALSE ) ) );
	}

	// OLD: `subcontent_get_noaccess_notice()`
	protected function get_notice_for_noaccess(
		?string $context      = 'display',
		?string $string_key   = NULL,
		bool    $check_thrift = TRUE,
	): string {

		$default = _x( 'You do not have the necessary permission to manage the information.', 'Internal: Strings: No-Access Notice', 'geditorial' );

		return Core\HTML::tag( 'p', [
			'class' => [ 'description', '-description', '-noaccess' ],
		], $this->get_string( $string_key ?? 'noaccess', $context, 'notices', $default ) );
	}

	protected function _hook_post_updated_messages( string $constant ): bool
	{
		return add_filter( 'post_updated_messages',
			function ( $messages )
				use ( $constant ) {

				$posttype  = $this->constant( $constant, $constant );
				$generated = Services\CustomPostType::generateMessages(
					Services\CustomPostType::getLabel( $posttype, 'noop' ),
					$posttype,
				);

				return array_merge( $messages, [
					$posttype => $generated,
				] );
			} );
	}

	protected function _hook_bulk_post_updated_messages( string $constant ): bool
	{
		return add_filter( 'bulk_post_updated_messages',
			function ( $messages, $counts )
				use ( $constant ) {

				$posttype  = $this->constant( $constant, $constant );
				$generated = Services\CustomPostType::generateBulkMessages(
					Services\CustomPostType::getLabel( $posttype, 'noop' ),
					$counts,
					$posttype,
				);

				return array_merge( $messages, [
					$posttype => $generated,
				] );
			}, 10, 2 );
	}

	// TODO: filter the results
	// TODO: MUST DEPRECATE
	public function get_meta_box_title( $constant = 'post', $url = NULL, $edit_cap = NULL, $title = NULL ): string
	{
		if ( is_null( $title ) )
			$title = $this->get_string( 'metabox_title', $constant, 'metabox', NULL );

		// DEPRECATED: for back-comp only
		if ( is_null( $title ) )
			$title = $this->get_string( 'meta_box_title', $constant, 'misc', _x( 'Settings', 'Module: MetaBox Default Title', 'geditorial-admin' ) );

		return $title; // <- // FIXME: problems with block editor

		// TODO: `metabox_icon`
		if ( $info = $this->get_string( 'metabox_info', $constant, 'metabox', NULL ) )
			$title.= WordPress\MetaBox::markupTitleHelp( $info );

		if ( FALSE === $url || FALSE === $edit_cap )
			return $title;

		if ( is_null( $edit_cap ) )
			$edit_cap = $this->caps['settings'] ?? 'manage_options';

		if ( TRUE === $edit_cap || current_user_can( $edit_cap ) ) {

			if ( is_null( $url ) )
				$url = $this->get_module_url( 'settings' );

			$action = $this->get_string( 'metabox_action', $constant, 'metabox', _x( 'Configure', 'Module: MetaBox Default Action', 'geditorial-admin' ) );
			$title.= ' <span class="postbox-title-action"><a href="'.esc_url( $url ).'" target="_blank">'.$action.'</a></span>';
		}

		return $title;
	}
}

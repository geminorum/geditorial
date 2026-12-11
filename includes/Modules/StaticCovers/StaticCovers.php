<?php namespace geminorum\gEditorial\Modules\StaticCovers;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class StaticCovers extends gEditorial\Module
{
	use Internals\AdminPage;
	use Internals\FramePage;
	use Internals\FramePageViews;
	use Internals\MetaBoxSupported;

	public static function module(): array
	{
		return [
			'name'     => 'static_covers',
			'title'    => _x( 'Static Covers', 'Modules: Static Covers', 'geditorial-admin' ),
			'desc'     => _x( 'Alternative Cover Management', 'Modules: Static Covers', 'geditorial-admin' ),
			'icon'     => 'cover-image',
			'access'   => 'beta',
			'keywords' => [],
		];
	}

	protected function get_global_settings(): array
	{
		$settings        = [];
		$posttype_tokens = $this->_get_posttype_template_tokens();
		$taxonomy_tokens = $this->_get_taxonomy_template_tokens();

		$settings['posttypes_option'] = 'posttypes_option';

		foreach ( $this->list_posttypes() as $posttype_name => $posttype_label ) {

			$default_metakey = $this->filters( 'default_posttype_reference_metakey', '', $posttype_name );

			$settings['_posttypes'][] = [
				'field' => self::und( $posttype_name, 'posttype', 'reference_metakey' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Reference Meta-key for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $posttype_label ),
				),
				'description' => _x( 'Defines reference meta-key for the post-type.', 'Setting Description', 'geditorial-static-covers' ),
				'field_class' => [ 'regular-text', 'code-text' ],
				'after'       => gEditorial\Settings::fieldAfterText( $default_metakey, 'code' ),
				'placeholder' => $default_metakey,
				'default'     => $default_metakey,
			];

			$settings['_posttypes'][] = [
				'field' => self::und( $posttype_name, 'posttype', 'url_template' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'URL Template for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $posttype_label ),
				),
				'description'  => sprintf(
					/* translators: `%s`: supported object tokens */
					_x( 'Defines default URL template for the post-type. Available tokens are %s.', 'Setting Description', 'geditorial-static-covers' ),
					$posttype_tokens,
				),
				'field_class' => [ 'semi-large-text', 'code-text' ],
			];

			$settings['_posttypes'][] = [
				'field' => self::und( $posttype_name, 'posttype', 'path_template' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Path Template for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $posttype_label ),
				),
				'description'  => sprintf(
					/* translators: `%s`: supported object tokens */
					_x( 'Defines default path template for the post-type. Available tokens are %s.', 'Setting Description', 'geditorial-static-covers' ),
					$posttype_tokens,
				),
				'field_class' => [ 'semi-large-text', 'code-text' ],
				'after'       => gEditorial\Settings::fieldAfterText( Core\File::normalize( ABSPATH ), 'code' ),
			];

			$settings['_posttypes'][] = [
				'field' => self::und( $posttype_name, 'posttype', 'counter_support' ),
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Support Counter for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $posttype_label ),
				),
				'description' => _x( 'Supports number counter token for the post-type.', 'Setting Description', 'geditorial-static-covers' ),
			];

			$settings['_posttypes'][] = [
				'field' => self::und( $posttype_name, 'posttype', 'counter_max' ),
				'type'  => 'number',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Max Counter for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $posttype_label ),
				),
				'description' => _x( 'Defines maximum number of the counter for the post-type.', 'Setting Description', 'geditorial-static-covers' ),
				'default'     => '10',
			];
		}

		$settings['taxonomies_option'] = 'taxonomies_option';

		foreach ( $this->list_taxonomies() as $taxonomy_name => $taxonomy_label ) {

			$default_metakey = $this->filters( 'default_taxonomy_reference_metakey', '', $taxonomy_name );

			$settings['_taxonomies'][] = [
				'field' => self::und( $taxonomy_name, 'taxonomy', 'reference_metakey' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Reference Meta-key for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $taxonomy_label ),
				),
				'description' => _x( 'Defines reference meta-key for the taxonomy.', 'Setting Description', 'geditorial-static-covers' ),
				'field_class' => [ 'regular-text', 'code-text' ],
				'after'       => gEditorial\Settings::fieldAfterText( $default_metakey, 'code' ),
				'placeholder' => $default_metakey,
				'default'     => $default_metakey,
			];

			$settings['_taxonomies'][] = [
				'field' => self::und( $taxonomy_name, 'taxonomy', 'url_template' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'URL Template for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $taxonomy_label ),
				),
				'description' => sprintf(
					/* translators: `%s`: supported object tokens */
					_x( 'Defines default URL template for the taxonomy. Available tokens are %s.', 'Setting Description', 'geditorial-static-covers' ),
					$taxonomy_tokens,
				),
				'field_class' => [ 'semi-large-text', 'code-text' ],
			];

			$settings['_taxonomies'][] = [
				'field' => self::und( $taxonomy_name, 'taxonomy', 'path_template' ),
				'type'  => 'text',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Path Template for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $taxonomy_label ),
				),
				'description' => sprintf(
					/* translators: `%s`: supported object tokens */
					_x( 'Defines default path template for the taxonomy. Available tokens are %s.', 'Setting Description', 'geditorial-static-covers' ),
					$taxonomy_tokens,
				),
				'field_class' => [ 'semi-large-text', 'code-text' ],
				'after'       => gEditorial\Settings::fieldAfterText( Core\File::normalize( ABSPATH ), 'code' ),
			];

			$settings['_taxonomies'][] = [
				'field' => self::und( $taxonomy_name, 'taxonomy', 'counter_support' ),
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Support Counter for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $taxonomy_label ),
				),
				'description' => _x( 'Supports number counter token for the taxonomy.', 'Setting Description', 'geditorial-static-covers' ),
			];

			$settings['_taxonomies'][] = [
				'field' => self::und( $taxonomy_name, 'taxonomy', 'counter_max' ),
				'type'  => 'number',
				'title' => sprintf(
					/* translators: `%s`: supported object label */
					_x( 'Max Counter for %s', 'Setting Title', 'geditorial-static-covers' ),
					Core\HTML::tag( 'i', $taxonomy_label ),
				),
				'description' => _x( 'Defines maximum number of the counter for the taxonomy.', 'Setting Description', 'geditorial-static-covers' ),
				'default'     => '10',
			];
		}

		$settings['_defaults'] = [
			[
				'field'       => 'counter_threshold',
				'type'        => 'number',
				'title'       => _x( 'Counter Threshold', 'Setting Title', 'geditorial-static-covers' ),
				'description' => _x( 'Defines digit places number needs to be to not have zeros added to the counter token.', 'Setting Description', 'geditorial-static-covers' ),
				'default'     => 2,
				'min_attr'    => 1,
			],
		];

		$settings['_supports'] = [
			'shortcode_support',
		];

		$settings['_roles'] = [
			'reports_roles' => [ _x( 'Roles that can view static cover reports.', 'Setting Description', 'geditorial-static-covers' ), $this->get_settings_default_roles() ],
		];

		return $settings;
	}

	protected function get_global_constants(): array
	{
		return [
			'post_cover_shortcode' => 'post-cover',
			'term_cover_shortcode' => 'term-cover',

			'metakey_reference_posttype' => 'cover',
			'metakey_reference_taxonomy' => 'cover',

			'restapi_attribute' => 'static-cover',
		];
	}

	protected function get_global_strings(): array
	{
		$strings = [];

		if ( ! is_admin() )
			return $strings;

		$strings['metabox'] = [
			/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
			'supportedbox_title' => _x( 'Cover for this &ldquo;%2$s&rdquo;', 'MetaBox Title', 'geditorial-static-covers' ),

			/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
			'mainbutton_title' => _x( 'Covers for %1$s', 'Button Title', 'geditorial-static-covers' ),
			/* translators: `%1$s`: icon markup, `%2$s`: post-type singular name */
			'mainbutton_text'  => _x( '%1$s Static Covers of the %2$s', 'Button Text', 'geditorial-static-covers' ),

			/* translators: `%1$s`: current post title, `%2$s`: post-type singular name */
			'headerbutton_title' => _x( 'Covers for %1$s', 'Button Title', 'geditorial-static-covers' ),
			/* translators: `%1$s`: icon markup, `%2$s`: post-type singular name */
			'headerbutton_text'  => _x( '%1$s Static Covers', 'Button Text', 'geditorial-static-covers' ),
		];

		$strings['i18n']['post'] = [
			'viewfullimage' => _x( 'View full image', 'Button Title', 'geditorial-static-covers' ),
		];

		return $strings;
	}

	public function init(): void
	{
		parent::init();

		$this->filter( 'rest_thumbnail_data', 4, 99, FALSE, 'gnetwork' );
		$this->filter( 'pairedrest_prepped_post', 3, 99, FALSE, $this->base );
		$this->filter( 'tablelist_thumbnail_post', 3, 20, FALSE, $this->base );
		$this->filter( 'post_image_pre_src', 5, 12, FALSE, 'nucleus' );
		$this->filter( 'searchselect_result_image_for_post', 3, 12, FALSE, $this->base );
		$this->filter_module( 'tabloid', 'view_data_for_post', 3, 20 );
		$this->filter_module( 'papered', 'view_data_for_post', 4 );
		$this->register_shortcode( 'post_cover_shortcode' );
		$this->register_shortcode( 'term_cover_shortcode' );

		// `'GNETWORK_USER_IDENTITY_NUMBER' => 'identity_number',`
		// get_avatar( $user_id );
		// $this->filter( 'user_profile_picture_description', 2, 99 );
		// public function user_profile_picture_description ( $description, $profile_user ) {}
	}

	public function importer_init(): void
	{
		$this->filter_module( 'importer', 'metakeys_for_image', 2, 9 );
		$this->filter_module( 'importer', 'template_for_image', 2, 9 );
	}

	public function setup_restapi(): bool
	{
		register_rest_field(
			$this->posttypes(),
			$this->constant( 'restapi_attribute' ),
			[
				'get_callback' => [ $this, 'rest_field_callback' ],
			]
		);

		return TRUE;
	}

	public function setup_ajax(): bool
	{
		if ( $posttype = $this->is_inline_save_posttype( $this->posttypes() ) )
			$this->filter_module( 'tweaks', 'column_thumb', 3, 9 );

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
		if ( in_array( $screen->base, [ 'post', 'edit' ], TRUE ) ) {

			if ( $this->posttype_supported( $screen->post_type ) ) {

				if ( 'post' === $screen->base ) {

					$this->_register_headerbuttons_for_post( $screen->post_type );
					$this->_hook_general_supportedbox( $screen, NULL, 'side', 'high' );
					gEditorial\Scripts::enqueueThickBox();
					gEditorial\Scripts::enqueueColorBox();

				} else if ( 'edit' === $screen->base ) {

					$this->filter_module( 'tweaks', 'column_thumb', 3, 9 );
				}

			} else if ( 'post' === $screen->base
				&& $this->filters( 'post_supported_lineup', NULL, WordPress\Post::get() ) ) {

				$this->_register_headerbuttons_for_post_lineup( $screen->post_type );
			}

		} else if ( in_array( $screen->base, [ 'edit-tags', 'term' ], TRUE ) ) {

			// TODO: `$this->_register_headerbuttons_for_term_lineup( $screen->taxonomy );`

			if ( $this->taxonomy_supported( $screen->taxonomy ) ) {

				if ( 'term' === $screen->base ) {

					$this->_register_headerbuttons_for_term( $screen->taxonomy );
					$this->_hook_term_supportedbox( $screen, NULL, 'side', 'high' );
				}
			}
		}
	}

	public function admin_menu(): void
	{
		if ( $this->role_can( 'reports' ) ) {
			$this->_hook_submenu_adminpage( 'overview', 'exist' );
			$this->_hook_submenu_adminpage( 'lineup', 'exist' );
		}
	}

	public function render_overview_adminpage(): bool
	{
		return $this->render_default_mainpage( 'overview', 'update' );
	}

	public function render_lineup_adminpage(): bool
	{
		return $this->render_default_mainpage( 'lineup', 'update' );
	}

	protected function render_mainpage_content( ?string $sub, ?string $uri, ?string $context, ?array $subs ): bool
	{
		return (bool) $this->framepageviews__render_context_content( $context );
	}

	protected function framepageviews__prep_data_for_term( array $data, object $term, ?string $context ): array
	{
		foreach ( (array) $this->_get_taxonomy_images( $term ) as $image )
			$data['covers'][] = [
				'url'      => $image,
				'filename' => Core\File::filename( $image ),
				'headers'  => @get_headers( $image, TRUE ),
			];

		return $data;
	}

	protected function framepageviews__prep_hooks_for_term( array $data, object $term, ?string $context ): array
	{
		return array_fill_keys( [
			'after-actions',
			'after-post',
			'after-meta',
			'after-term',
			'after-image',
			'after-custom',
			'after-content',
		], '' );
	}

	protected function framepageviews__prep_data_for_post( array $data, object $post, ?string $context ): array
	{
		switch ( $context ) {

			case 'lineup':

				foreach ( $this->filters( 'post_supported_lineup_posts', [], $post ) as $_post )
					if ( $src = $this->_get_posttype_image( $_post ) )
						$data['covers'][] = [
							'url'       => $src,
							'posttitle' => WordPress\Post::title( $_post ),
							'postlink'  => WordPress\Post::overview( $_post ),
						];

				break;

			case 'overview':
			default:

				foreach ( (array) $this->_get_posttype_images( $post ) as $image )
					$data['covers'][] = [
						'url'      => $image,
						'filename' => Core\File::filename( $image ),
						'headers'  => @get_headers( $image, TRUE ),
					];
		}

		$data['i18n'] = $this->get_strings( 'post', 'i18n' );

		return $data;
	}

	protected function framepageviews__prep_hooks_for_post( array $data, object $post, ?string $context ): array
	{
		return array_fill_keys( [
			'after-actions',
			'after-post',
			'after-meta',
			'after-term',
			'after-image',
			'after-custom',
			'after-content',
		], '' );
	}

	// TODO: link to `framepage`
	// Caution: used more than once!
	public function tweaks_column_thumb( string $html, int $post_id, mixed $size ): string
	{
		if ( $html )
			return $html;

		if ( ! WordPress\Post::can( $post_id, 'read_post' ) )
			return $html;

		if ( $src = $this->_get_posttype_image( $post_id ) )
			return $this->_get_html_image( $src, WordPress\Post::title( $post_id ), '-attachment-image' );

		return $html;
	}

	public function tablelist_thumbnail_post( string $html, mixed $post, mixed $size ): string
	{
		return $post ? $this->tweaks_column_thumb( $html, $post->ID ?? NULL, $size ) : $html;
	}

	protected function _render_supportedbox_content( ?object $object, false|array $box, ?string $context = NULL, ?object $screen = NULL ): void
	{
		$context ??= 'supportedbox';
		$screen  ??= get_current_screen();

		$src = $title = FALSE;

		if ( 'post' === $screen->base ) {

			$src   = $this->_get_posttype_image( $object );
			$title = WordPress\Post::title( $object );

		} else if ( 'term' === $screen->base ) {

			$src   = $this->_get_taxonomy_image( $object );
			$title = WordPress\Term::title( $object );
		}

		if ( $src ) {

			echo Core\HTML::wrap( $this->_get_html_image( $src, $title ), 'field-wrap -image' );

		} else {

			echo gEditorial\Plugin::na();
		}
	}

	// TODO: do the actual count!
	private function _get_counter( int $start = 1 ): string
	{
		return Core\Number::zeroise( $start, $this->get_setting( 'counter_threshold', 2 ) );
	}

	private function _get_html_image( string $src, ?string $title = NULL, string|array $class = '', ?string $style = NULL ): string
	{
		return Core\HTML::tag( 'a', [
			'href'   => $src,
			'title'  => $title ?: FALSE,
			'class'  => 'thickbox',
			'target' => '_blank',
		], Core\HTML::tag( 'img', [
			'src'   => $src,
			'class' => $class,
			'style' => $style ?: FALSE,
			'alt' => '',
		], NULL ) );
	}

	// NOTE: counter starts from `0`
	private function _get_posttype_images( mixed $post, ?string $metakey = NULL ): false|array
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $this->get_setting( $post->post_type.'_posttype_counter_support' ) )
			return $this->_get_posttype_image( $post, $metakey );

		if ( ! $url_template = $this->get_setting( $post->post_type.'_posttype_url_template' ) )
			return FALSE;

		$metakey ??= $this->_get_posttype_metakey( $post->post_type );

		if ( ! $reference = get_post_meta( $post->ID, $metakey, TRUE ) )
			return FALSE;

		$path_template = $this->get_setting( $post->post_type.'_posttype_path_template' );

		$list = [];
		$max  = $this->get_setting( $post->post_type.'_posttype_counter_max', 10 );

		for ( $i = 0; $i <= $max; $i++ ) {

			$tokens = [
				'counter'   => $this->_get_counter( $i ),
				'reference' => $reference,
				'post_id'   => $post->ID,
				'post_type' => $post->post_type,
				'post_name' => $post->post_name,
			];

			if ( $path_template ) {

				$path = Core\Text::replaceTokens( $path_template, $tokens );

				if ( ! Core\File::exists( $path ) )
					if ( 0 === $i )
						continue;
					else
						break;

				$list[$i] = Core\Text::replaceTokens( $url_template, $tokens );

			} else {

				$url = Core\Text::replaceTokens( $url_template, $tokens );

				if ( 200 !== Core\HTTP::getStatus( $url ) )
					if ( 0 === $i )
						continue;
					else
						break;

				$list[$i] = $url;
			}
		}

		return $list;
	}

	private function _get_posttype_image( mixed $post, ?string $metakey = NULL ): false|string
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $url_template = $this->get_setting( $post->post_type.'_posttype_url_template' ) )
			return FALSE;

		$metakey ??= $this->_get_posttype_metakey( $post->post_type );

		if ( ! $reference = get_post_meta( $post->ID, $metakey, TRUE ) )
			return FALSE;

		$tokens = [
			'counter'   => $this->_get_counter(),
			'reference' => $reference,
			'post_id'   => $post->ID,
			'post_type' => $post->post_type,
			'post_name' => $post->post_name,
		];

		if ( $path_template = $this->get_setting( $post->post_type.'_posttype_path_template' ) ) {

			$path = Core\Text::replaceTokens( $path_template, $tokens );

			if ( ! Core\File::exists( $path ) )
				return FALSE;

			$url = Core\Text::replaceTokens( $url_template, $tokens );

		} else {

			$url = Core\Text::replaceTokens( $url_template, $tokens );

			if ( 200 !== Core\HTTP::getStatus( $url ) )
				return FALSE;
		}

		return $this->filters( 'get_posttype_image', $url, $post, $reference, $metakey );
	}

	// NOTE: counter starts from `0`
	private function _get_taxonomy_images( mixed $term, ?string $metakey = NULL ): false|array
	{
		if ( ! $term = WordPress\Term::get( $term ) )
			return FALSE;

		if ( ! $this->get_setting( $term->taxonomy.'_taxonomy_counter_support' ) )
			return $this->_get_taxonomy_image( $term, $metakey );

		if ( ! $url_template = $this->get_setting( $term->taxonomy.'_taxonomy_url_template' ) )
			return FALSE;

		$metakey ??= $this->_get_posttype_metakey( $term->taxonomy );

		if ( ! $reference = get_term_meta( $term->term_id, $metakey, TRUE ) )
			return FALSE;

		$path_template = $this->get_setting( $term->taxonomy.'_taxonomy_path_template' );

		$list = [];
		$max  = $this->get_setting( $term->taxonomy.'_taxonomy_counter_max', 10 );

		for ( $i = 0; $i <= $max; $i++ ) {

			$tokens = [
				'counter'   => $this->_get_counter( $i ),
				'reference' => $reference,
				'term_id'   => $term->term_id,
				'taxonomy'  => $term->taxonomy,
				'slug'      => $term->slug,
			];

			if ( $path_template ) {

				$path = Core\Text::replaceTokens( $path_template, $tokens );

				if ( ! Core\File::exists( $path ) )
					if ( 0 === $i )
						continue;
					else
						break;

				$list[$i] = Core\Text::replaceTokens( $url_template, $tokens );

			} else {

				$url = Core\Text::replaceTokens( $url_template, $tokens );

				if ( 200 !== Core\HTTP::getStatus( $url ) )
					if ( 0 === $i )
						continue;
					else
						break;


				$list[$i] = $url;
			}
		}

		return $list;
	}

	private function _get_taxonomy_image( mixed $term, ?string $metakey = NULL ): false|string
	{
		if ( ! $term = WordPress\Term::get( $term ) )
			return FALSE;

		if ( ! $url_template = $this->get_setting( $term->taxonomy.'_taxonomy_url_template' ) )
			return FALSE;

		$metakey ??= $this->_get_posttype_metakey( $term->taxonomy );

		if ( ! $reference = get_term_meta( $term->term_id, $metakey, TRUE ) )
			return FALSE;

		$tokens = [
			'counter'   => $this->_get_counter(),
			'reference' => $reference,
			'term_id'   => $term->term_id,
			'taxonomy'  => $term->taxonomy,
			'slug'      => $term->slug,
		];

		if ( $path_template = $this->get_setting( $term->taxonomy.'_taxonomy_path_template' ) ) {

			$path = Core\Text::replaceTokens( $path_template, $tokens );

			if ( ! Core\File::exists( $path ) )
				return FALSE;

			$url = Core\Text::replaceTokens( $url_template, $tokens );

		} else {

			$url = Core\Text::replaceTokens( $url_template, $tokens );

			if ( 200 !== Core\HTTP::getStatus( $url ) )
				return FALSE;
		}

		return $this->filters( 'get_taxonomy_image', $url, $term, $reference, $metakey );
	}

	private function _get_posttype_template_tokens( $joined = TRUE )
	{
		$tokens = [
			'counter',
			'reference',
			'post_id',
			'post_type',
			'post_name',
		];

		$list = [];

		foreach ( $tokens as $token )
			$list[] = Core\HTML::code( sprintf( '{{%s}}', $token ) );

		return $joined ? WordPress\Strings::getJoined( $list ) : $list;
	}

	private function _get_taxonomy_template_tokens( $joined = TRUE )
	{
		$tokens = [
			'counter',
			'reference',
			'term_id',
			'taxonomy',
			'slug',
		];

		$list = [];

		foreach ( $tokens as $token )
			$list[] = Core\HTML::code( sprintf( '{{%s}}', $token ) );

		return $joined ? WordPress\Strings::getJoined( $list ) : $list;
	}

	private function _get_posttype_metakey( string $posttype ): string
	{
		if ( $setting = $this->get_setting( $posttype.'_posttype_reference_metakey' ) )
			return $setting;

		if ( $default = $this->filters( 'default_posttype_reference_metakey', '', $posttype ) )
			return $default;

		return $this->constant( 'metakey_reference_posttype' );
	}

	private function _prep_attachment_data( $url, $post_id )
	{
		return [
			'url' => $url,
			'alt' => WordPress\Post::title( $post_id ),
		];
	}

	public function rest_field_callback( $params, $attr, $request, $object_type )
	{
		if ( ! $url = $this->_get_posttype_image( $params['id'] ) )
			return [];

		return $this->_prep_attachment_data( $url, $params['id'] );
	}

	public function rest_thumbnail_data( $data, $thumbnail_id, $post_id, $post_array )
	{
		if ( ! $url = $this->_get_posttype_image( $post_id ) )
			return $data;

		return $this->_prep_attachment_data( $url, $post_id );
	}

	public function pairedrest_prepped_post( array $prepped, object $post, object $parent ): array
	{
		if ( ! $this->posttype_supported( $post->post_type ) )
			return $prepped;

		return array_merge( $prepped, [
			$this->constant( 'restapi_attribute' ) => $this->_get_posttype_image( $post ),
		] );
	}

	public function post_image_pre_src( mixed $pre, object $post, ?string $context, mixed $size, ?int $thumbnail_id ): mixed
	{
		if ( ! $this->posttype_supported( $post->post_type ) )
			return $pre;

		if ( $src = $this->_get_posttype_image( $post ) )
			return $src;

		return $pre;
	}

	public function searchselect_result_image_for_post( false|string $data, mixed $post, array $queried ): false|string
	{
		if ( empty( $queried['context'] )
			|| in_array( $queried['context'], [ 'select2', 'pairedimports' ], TRUE ) )
			return $data;

		if ( ! $post = WordPress\Post::get( $post ) )
			return $data;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return $data;

		if ( $src = $this->_get_posttype_image( $post ) )
			return $src;

		return $data;
	}

	public function tabloid_view_data_for_post( array $data, object $post, ?string $context ): array
	{
		if ( ! $this->posttype_supported( $post->post_type ) )
			return $data;

		if ( ! WordPress\Post::can( $post, 'read_post' ) )
			return $data;

		if ( ! $src = $this->_get_posttype_image( $post ) )
			return $data;

		$data['___sides']['meta'].= Core\HTML::wrap( Core\HTML::img( $src ), '-cover-image' );

		return $data;
	}

	public function papered_view_data_for_post( array $data, mixed $profile, mixed $source, ?string $context ): array
	{
		if ( ! $post = WordPress\Post::get( $source ) )
			return $data;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return $data;

		$data['source']['covers'] = Core\Arraay::prepString( $this->_get_posttype_images( $post ) );
		$data['source']['rendered']['coverurl'] = isset( $data['source']['covers'][0] ) ? $data['source']['covers'][0] : '';
		$data['source']['rendered']['coverimg'] = isset( $data['source']['covers'][0] ) ? Core\HTML::img( $data['source']['covers'][0] ) : '';

		return $data;
	}

	public function importer_metakeys_for_image( array $metakeys, string $posttype ): array
	{
		if ( ! $this->posttype_supported( $posttype ) )
			return $metakeys;

		if ( ! $metakey = $this->_get_posttype_metakey( $posttype ) )
			return $metakeys;

		$metakeys[$metakey] = _x( 'Static Cover', 'MetaKey Option Title', 'geditorial-static-covers' );

		return $metakeys;
	}

	public function importer_template_for_image( string $template, string $posttype ): string
	{
		if ( ! $this->posttype_supported( $posttype ) )
			return $template;

		if ( ! $url_template = $this->get_setting( $posttype.'_posttype_url_template' ) )
			return $template;

		return str_ireplace( [
			'{{reference}}',
			'{{counter}}',
		], [
			'%s',
			$this->_get_counter(),
		], $url_template );
	}

	public function post_cover_shortcode(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		$args = WordPress\ShortCode::attributes( [
			'id' => is_singular() ? get_queried_object_id() : NULL,

			'check'     => NULL,     // cap check, `NULL` for default, `FALSE` to disable
			'link'      => NULL,     // `parent`/`image`/`FALSE`
			'size'      => '',       // empty means raw
			'width'     => FALSE,
			'height'    => FALSE,
			'style'     => FALSE,
			'img_class' => FALSE,
			'figure'    => TRUE,     // TODO: add settings for default
			'caption'   => NULL,     // NULL for getting from queried object
			'alt'       => NULL,     // NULL for getting from queried object
			'load'      => 'lazy',
			'context'   => NULL,
			'wrap'      => TRUE,
			'class'     => '',
			'before'    => '',
			'after'     => '',
		], $atts, $tag ?: $this->constant( 'post_cover_shortcode' ) );

		if ( FALSE === $args['context'] )
			return NULL;

		if ( ! $post = WordPress\Post::get( $args['id'] ) )
			return $content;

		$args['check'] ??= 'read_post';

		if ( $args['check'] && ! WordPress\Post::can( $post, $args['check'] ) )
			return $content;

		if ( ! $src = $this->_get_posttype_image( $post ) )
			return $content;

		$title = WordPress\Post::title( $post );

		$args['alt'] ??= $title;

		$html = Core\HTML::tag( 'img', [
			'src'     => $src,
			'alt'     => $args['alt'],
			'width'   => $args['width'],
			'height'  => $args['height'],
			'loading' => $args['load'],
			'style'   => $args['style'],
			'class'   => Core\HTML::attrClass( 'img-fluid', $args['figure'] ? 'figure-img' : '', $args['img_class'] ),
		] );

		if ( 'image' === $args['link'] )
			$args['link'] = $src;

		else if ( 'parent' === $args['link'] )
			$args['link'] = WordPress\Post::link( $post );

		if ( $args['link'] )
			$html = Core\Link::get( $html, $args['link'] );

		if ( $args['figure'] ) {

			$args['caption'] ??= $title;

			if ( $args['caption'] )
				$html.= '<figcaption class="figure-caption">'.$args['caption'].'</figcaption>';

			$html = '<figure class="'.Core\HTML::prepClass( 'figure', $args['figure'] ).'">'.$html.'</figure>';
		}

		return gEditorial\ShortCode::wrap(
			$html,
			$this->constant( 'post_cover_shortcode' ),
			$args,
		);
	}

	public function term_cover_shortcode(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		$args = WordPress\ShortCode::attributes( [
			'id' => WordPress\IsIt::term() ? get_queried_object_id() : NULL,

			'check'     => NULL,     // cap check, `NULL` for default, `FALSE` to disable
			'link'      => NULL,     // `parent`/`image`/`FALSE`
			'size'      => '',       // empty means raw
			'width'     => FALSE,
			'height'    => FALSE,
			'style'     => FALSE,
			'img_class' => FALSE,
			'figure'    => TRUE,     // TODO: add settings for default
			'caption'   => NULL,     // NULL for getting from queried object
			'alt'       => NULL,     // NULL for getting from queried object
			'load'      => 'lazy',
			'context'   => NULL,
			'wrap'      => TRUE,
			'class'     => '',
			'before'    => '',
			'after'     => '',
		], $atts, $tag ?: $this->constant( 'term_cover_shortcode' ) );

		if ( FALSE === $args['context'] )
			return NULL;

		if ( ! $term = WordPress\Term::get( $args['id'] ) )
			return $content;

		$args['check'] ??= FALSE; // default is viewable

		if ( $args['check'] && ! WordPress\Term::can( $term, $args['check'] ) )
			return $content;

		if ( ! $src = $this->_get_taxonomy_image( $term ) )
			return $content;

		$title = WordPress\Term::title( $term );

		$args['alt'] ??= $title;

		$html = Core\HTML::tag( 'img', [
			'src'     => $src,
			'alt'     => $args['alt'],
			'width'   => $args['width'],
			'height'  => $args['height'],
			'loading' => $args['load'],
			'style'   => $args['style'],
			'class'   => Core\HTML::attrClass( 'img-fluid', $args['figure'] ? 'figure-img' : '', $args['img_class'] ),
		] );

		if ( 'image' === $args['link'] )
			$args['link'] = $src;

		else if ( 'parent' === $args['link'] )
			$args['link'] = WordPress\Term::link( $term );

		if ( $args['link'] )
			$html = Core\Link::get( $html, $args['link'] );

		if ( $args['figure'] ) {

			$args['caption'] ??= $title;

			if ( $args['caption'] )
				$html.= '<figcaption class="figure-caption">'.$args['caption'].'</figcaption>';

			$html = '<figure class="'.Core\HTML::prepClass( 'figure', $args['figure'] ).'">'.$html.'</figure>';
		}

		return gEditorial\ShortCode::wrap(
			$html,
			$this->constant( 'term_cover_shortcode' ),
			$args,
		);
	}

	private function _register_headerbuttons_for_post_lineup( string $posttype, mixed $post = NULL, ?string $handle = NULL ): false|string
	{
		if ( ! $this->role_can( 'reports' ) )
			return FALSE;

		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		$link = $this->framepage_get_mainlink_for_post( $post, [
			'context'      => 'headerbutton',
			'link_context' => 'lineup',
			'maxwidth'     => '920px',
			'extra'        => 'page-title-action -has-icon',
		] );

		if ( ! $link )
			return FALSE;

		return Services\HeaderButtons::register( $handle ?? $this->key, [
			'html'     => $link,
			'compact'  => $this->is_thrift_mode(),
			'priority' => -9,
		] );
	}

	private function _register_headerbuttons_for_post( string $posttype, mixed $post = NULL, ?string $handle = NULL ): false|string
	{
		if ( ! $this->get_setting( $posttype.'_posttype_counter_support' ) )
			return FALSE;

		if ( ! $this->role_can( 'reports' ) )
			return FALSE;

		$link = $this->framepage_get_mainlink_for_post( $post, [
			'context'      => 'headerbutton',
			'link_context' => 'overview',
			'maxwidth'     => '920px',
			'extra'        => 'page-title-action -has-icon',
		] );

		if ( ! $link )
			return FALSE;

		return Services\HeaderButtons::register( $handle ?? $this->key, [
			'html'     => $link,
			'compact'  => $this->is_thrift_mode(),
			'priority' => -9,
		] );
	}

	private function _register_headerbuttons_for_term( string $taxonomy, mixed $term = NULL, ?string $handle = NULL ): false|string
	{
		if ( ! $this->get_setting( $taxonomy.'_taxonomy_counter_support' ) )
			return FALSE;

		if ( ! $this->role_can( 'reports' ) )
			return FALSE;

		$link = $this->framepage_get_mainlink_for_term( $term, [
			'context'      => 'headerbutton',
			'link_context' => 'overview',
			'maxwidth'     => '920px',
			'extra'        => 'page-title-action -has-icon',
		] );

		if ( ! $link )
			return FALSE;

		return Services\HeaderButtons::register( $handle ?? $this->key, [
			'html'     => $link,
			'compact'  => $this->is_thrift_mode(),
			'priority' => -9,
		] );
	}
}

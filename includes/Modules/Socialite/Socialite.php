<?php namespace geminorum\gEditorial\Modules\Socialite;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Socialite extends gEditorial\Module
{
	// NOTE: see `Addressed` Module

	protected $supported = [
		'twitter',
		'tiktok',
		'instagram',
		'telegram',
		'facebook',
		'youtube',
		'aparat',
		'behkhaan',
		'fidibo',
		'goodreads',
		'eitaa',
		'wikipedia',
		'neshan',
		'balad',
	];

	public static function module(): array
	{
		return [
			'name'     => 'socialite',
			'title'    => _x( 'Socialite', 'Modules: Socialite', 'geditorial-admin' ),
			'desc'     => _x( 'Social Network Apprentice', 'Modules: Socialite', 'geditorial-admin' ),
			'icon'     => 'money',
			'access'   => 'beta',
			'keywords' => [
				'social-network',
				'site-identity',
				'term-meta',
			],
		];
	}

	protected function get_global_settings(): array
	{
		return [
			'_general' => [
				[
					'field'  => 'social_icons',
					'type'   => 'object',
					'title'  => _x( 'Social Icons', 'Setting Title', 'geditorial-socialite' ),
					'values' => [
						[
							'field'       => 'url',
							'type'        => 'text',
							'title'       => _x( 'URL', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'Sets as URL of the social icon.', 'Setting Description', 'geditorial-socialite' ),
							'field_class' => [ 'regular-text', 'url-text' ],
							'validator'   => 'slug',
						],
						[
							'field'       => 'icon',
							'type'        => 'text',
							'title'       => _x( 'Icon', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'Sets the icon image of the social icon.', 'Setting Description', 'geditorial-socialite' ),
							'field_class' => [ 'regular-text', 'code-text' ],
						],
						[
							'field'       => 'priority',
							'type'        => 'number',
							'title'       => _x( 'Priority', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'Sets as the priority where the social icon display on the list.', 'Setting Description', 'geditorial-socialite' ),
							'default'     => 10,
						],
						[
							'field'       => 'name',
							'type'        => 'text',
							'title'       => _x( 'Name', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'Sets as title attribute of the social icon.', 'Setting Description', 'geditorial-socialite' ),
						],
						[
							'field'       => 'before_link',
							'type'        => 'text',
							'title'       => _x( 'Before Link', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'HTML opening before each social icon link.', 'Setting Description', 'geditorial-socialite' ),
							'field_class' => [ 'regular-text', 'code-text' ],
						],
						[
							'field'       => 'after_link',
							'type'        => 'text',
							'title'       => _x( 'After Link', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'HTML closing after each social icon link.', 'Setting Description', 'geditorial-socialite' ),
							'field_class' => [ 'regular-text', 'code-text' ],
						],
						[
							'field'       => 'before_image',
							'type'        => 'text',
							'title'       => _x( 'Before Image', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'HTML opening before each social icon image.', 'Setting Description', 'geditorial-socialite' ),
							'field_class' => [ 'regular-text', 'code-text' ],
						],
						[
							'field'       => 'after_image',
							'type'        => 'text',
							'title'       => _x( 'After Image', 'Setting Title', 'geditorial-socialite' ),
							'description' => _x( 'HTML closing after each social icon image.', 'Setting Description', 'geditorial-socialite' ),
							'field_class' => [ 'regular-text', 'code-text' ],
						],
					],
				],
			],
			'posttypes_option' => 'posttypes_option',
			'_taxonomies' => [
				[
					'field'        => 'extra_meta_fields',
					'type'         => 'checkbox-panel',
					'title'        => _x( 'Supported Fields', 'Setting Title', 'geditorial-socialite' ),
					'description'  => _x( 'Appends custom meta fields for social services to taxonomies. <em>Terms</em> module needs to be enabled.', 'Setting Description', 'geditorial-socialite' ),
					'string_empty' => _x( 'The Terms module is not available!', 'Setting String Empty', 'geditorial-socialite' ),
					'values'       => $this->_prep_fields_for_settings(),
				],
			],
			'_supports' => [
				'shortcode_support',
			],
			'_constants' => [
				'main_shortcode_constant' => [ NULL, 'socialite' ],
				$this->settings_shortcode_constant(
					'shortcode_posts',
					_x( 'Posts', 'Setting: Short-code Title', 'geditorial-socialite' ),
				),
				$this->settings_shortcode_constant(
					'shortcode_terms',
					_x( 'Terms', 'Setting: Short-code Title', 'geditorial-socialite' ),
				),
			],
		];
	}

	protected function get_global_strings(): array
	{
		return [
			'titles' => [
				'twitter'   => _x( 'Twitter', 'Title', 'geditorial-socialite' ),
				'tiktok'    => _x( 'TikTok', 'Title', 'geditorial-socialite' ),
				'instagram' => _x( 'Instagram', 'Title', 'geditorial-socialite' ),
				'telegram'  => _x( 'Telegram', 'Title', 'geditorial-socialite' ),
				'facebook'  => _x( 'Facebook', 'Title', 'geditorial-socialite' ),
				'youtube'   => _x( 'YouTube', 'Title', 'geditorial-socialite' ),
				'aparat'    => _x( 'Aparat', 'Title', 'geditorial-socialite' ),
				'behkhaan'  => _x( 'Behkhaan', 'Title', 'geditorial-socialite' ),
				'fidibo'    => _x( 'Fidibo', 'Title', 'geditorial-socialite' ),
				'goodreads' => _x( 'Goodreads', 'Title', 'geditorial-socialite' ),
				'eitaa'     => _x( 'Eitaa', 'Title', 'geditorial-socialite' ),
				'wikipedia' => _x( 'Wikipedia', 'Title', 'geditorial-socialite' ),
				'neshan'    => _x( 'Neshan', 'Title', 'geditorial-socialite' ),
				'balad'     => _x( 'Balad', 'Title', 'geditorial-socialite' ),
				'_ical'     => _x( 'iCal', 'Title', 'geditorial-socialite' ),
			],
			'descriptions' => [
				'twitter'   => _x( 'Handle or URL to a Twitter account.', 'Description', 'geditorial-socialite' ),
				'tiktok'    => _x( 'Handle or URL to a TikTok account.', 'Description', 'geditorial-socialite' ),
				'instagram' => _x( 'Handle or URL to an Instagram account.', 'Description', 'geditorial-socialite' ),
				'telegram'  => _x( 'Handle or URL to a Telegram user or channel.', 'Description', 'geditorial-socialite' ),
				'facebook'  => _x( 'Handle or URL to a Facebook profile or page.', 'Description', 'geditorial-socialite' ),
				'youtube'   => _x( 'Handle or URL to a YouTube channel.', 'Description', 'geditorial-socialite' ),
				'aparat'    => _x( 'Handle or URL to an Aparat channel.', 'Description', 'geditorial-socialite' ),
				'behkhaan'  => _x( 'Handle or URL to a Behkhaan profile page.', 'Description', 'geditorial-socialite' ),
				'fidibo'    => _x( 'ID or URL to a Fidibo profile page.', 'Description', 'geditorial-socialite' ),
				'goodreads' => _x( 'URL to a Goodreads profile page.', 'Description', 'geditorial-socialite' ),
				'eitaa'     => _x( 'Handle or URL to an Eitaa user or channel.', 'Description', 'geditorial-socialite' ),
				'wikipedia' => _x( 'Handle or URL to a Wikipedia page.', 'Description', 'geditorial-socialite' ),
				'neshan'    => _x( 'URL to a Neshan Map profile page.', 'Description', 'geditorial-socialite' ),
				'balad'     => _x( 'URL to a Balad Map profile page.', 'Description', 'geditorial-socialite' ),
			],
			'settings' => [
				'post_types_after' => _x( 'Appends custom meta fields for social services to post-types. <em>Meta</em> module needs to be enabled.', 'Setting Description', 'geditorial-socialite' ),
			],
			'misc' => [
				'social_column_title' => _x( 'Social', 'Column Title', 'geditorial-socialite' ),
			],
			'metabox' => [
				// 'metabox_title' => _x( 'Social', 'MetaBox: Title', 'geditorial-socialite' ),
			],
		];
	}

	protected function get_global_fields(): array
	{
		// Bail if no post-type supported.
		if ( empty( $this->posttypes() ) )
			return [];

		// NOTE: module strings are not available at this point
		$strings   = $this->filters( 'strings', $this->get_global_strings(), $this->module );
		$supported = [];

		foreach ( $this->supported as $field )
			$supported[$field] = [
				'title'       => $strings['titles'][$field] ?? $field,
				'description' => $strings['descriptions'][$field] ?? '',
				'icon'        => ModuleHelper::getIcon( $field, 'posttypefields' ),
				'type'        => 'social',
				'order'       => 1800,
			];

		return [
			'meta' => [
				'_supported' => $supported,
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'main_shortcode'  => 'socialite',
			'shortcode_posts' => 'socialite-post',
			'shortcode_terms' => 'socialite-term',
		];
	}

	public function init(): void
	{
		parent::init();

		$this->register_shortcode( 'main_shortcode' );
		$this->register_shortcode( 'shortcode_posts', TRUE );
		$this->register_shortcode( 'shortcode_terms', TRUE );
	}

	public function terms_init(): void
	{
		if ( empty( $this->get_setting( 'extra_meta_fields' ) ) )
			return;

		$this->action( 'widget_the_term_after', 5, 22, FALSE, 'gtheme' );
		$this->action( 'termintro_description_after', 5, 8, FALSE, $this->base );
		$this->filter_module( 'terms', 'supported_fields_raw', 1 );
		$this->filter_module( 'terms', 'supported_field_metatype', 3 );
		$this->filter_module( 'terms', 'supported_field_position', 3 );
		// $this->filter_module( 'terms', 'icon_columns', 3 ); // no need if we combine on one column!
		$this->filter_module( 'terms', 'manage_columns', 3 );
		$this->filter_module( 'terms', 'sortable_columns', 3 );
		$this->filter_module( 'terms', 'custom_column', 4 );

		foreach ( $this->get_setting( 'extra_meta_fields', [] ) as $field ) {
			add_filter( $this->hook_base( 'terms', 'field', $field, 'title' ), [ $this, 'terms_field_title' ], 12, 4 );
			add_filter( $this->hook_base( 'terms', 'field', $field, 'desc' ), [ $this, 'terms_field_desc' ], 12, 4 );
		}
	}

	public function meta_init(): void
	{
		if ( empty( $this->posttypes() ) )
			return;

		$this->add_posttype_fields_supported();

		$this->filter( 'prep_meta_row', 5, 12, 'module', $this->base );
		$this->filter( 'meta_field', 7, 9, FALSE, $this->base );
		$this->filter( 'meta_summary_excludes', 4, 22, FALSE, $this->base );
	}

	private function _prep_fields_for_settings()
	{
		if ( ! gEditorial()->enabled( 'terms' ) )
			return []; // must be array to display `string_empty`

		$supported = [];

		foreach ( $this->supported as $field )
			$supported[$field] = $this->get_string( $field, FALSE, 'titles', $field );

		return $this->filters( 'supported_fields', $supported );
	}

	// @hook `gtheme_widget_the_term_after`
	public function widget_the_term_after( $term, $instance, $name, $desc, $image )
	{
		if ( ! $desc && ! $image && ! empty( $instance['hide_no_desc'] ) )
			return;

		echo $this->_get_term_icons( $term, 'widget' );
	}

	public function termintro_description_after( $term, $desc, $image, $args, $module )
	{
		if ( ! $desc && ! $image && empty( $args['heading'] ) )
			return;

		echo $this->_get_term_icons( $term, $args['context'] );
	}

	public function meta_summary_excludes( mixed $excludes, string $posttype, object $post, array $args ): mixed
	{
		if ( ! is_array( $excludes ) )
			return $excludes;

		if ( ! $this->posttype_supported( $posttype ) )
			return $excludes;

		return array_merge( $excludes, $this->supported );
	}

	public function terms_field_title( string $title, string $taxonomy, string $field, false|object $term ): string
	{
		return $this->get_string( $field, $taxonomy, 'titles', $title );
	}

	public function terms_field_desc( string $desc, string $taxonomy, string $field, false|object $term ): string
	{
		return $this->get_string( $field, $taxonomy, 'descriptions', $desc );
	}

	public function terms_supported_fields_raw( array $supported ): array
	{
		return array_merge(
			$supported,
			$this->get_setting( 'extra_meta_fields', [] ),
		);
	}

	public function terms_supported_field_metatype( string $metatype, string $field, string $taxonomy ): string
	{
		return in_array( $field, $this->supported )
			? 'social'
			: $metatype;
	}

	public function terms_supported_field_position( false|array $position, string $field, string $taxonomy ): false|array
	{
		return in_array( $field, $this->supported ) ? FALSE : $position;
	}

	public function terms_icon_columns( array $list, string $taxonomy, array $supported ): array
	{
		return array_merge(
			$list,
			$this->supported,
		);
	}

	public function terms_manage_columns( array $columns, string $taxonomy, array $supported ): array
	{
		if ( ! Core\Arraay::exists( $supported, $this->supported ) )
			return $columns;

		return Core\Arraay::insert( $columns, [
			// `$this->classs() => $this->get_column_title( 'social', $taxonomy ),`
			$this->classs() => $this->get_column_title_icon( 'social', $taxonomy ),
		], 'posts', 'before' );
	}

	public function terms_sortable_columns( array $columns, string $taxonomy, array $supported ): array
	{
		return $columns; // TODO
	}

	public function terms_custom_column( string $column, string $taxonomy, array $supported, mixed $term ): void
	{
		if ( $column === $this->classs() )
			echo $this->_get_term_icons( $term, 'column', $this->supported );
	}

	// NOTE: check for `Terms` module first!
	private function _get_term_icons(
		mixed             $term,
		?string           $context = NULL,
		?array            $fields  = NULL,
		null|string|array $extra   = NULL,
	): string {

		if ( ! $term = WordPress\Term::get( $term ) )
			return '';

		$list   = [];
		$fields ??= array_merge( [
			// adds before the list
			'_contact',
			'_email',
			'_url',
		], $this->supported, [
			// adds after the list
			'_ical',
		] );

		foreach ( $fields as $field ) {

			if ( ! $url = ModuleHelper::getURLforTerm( $field, $term, $context ) )
				continue;

			if ( ! $link = $this->_get_field_link_for_term( $field, $url, $term, $context ) )
				continue;

			$list = array_merge( $list, (array) $link );
		}

		return $this->wrap(
			Core\HTML::rows( $list ),
			$extra ?? [
				'-icon-list',
				'-social-links',
			],
		);
	}

	private function _get_field_link_for_term( string $field, string $url, object $term, ?string $context = NULL ): string|array
	{
		switch ( $field ) {

			// Extra support for front-end only.
			case '_contact':
			case '_email':
			case '_url':

				return Services\Contacts::prepContactIcon( $url, $context );

			case '_ical':
			default:

				return $this->get_column_icon( $url,
					ModuleHelper::getIcon( $field, $context ),
					$this->get_string( $field, $term->taxonomy, 'titles', $field ),
					$term->taxonomy,
					[
						$this->classs( 'field' ),
						sprintf( '-field-%s', $field ),
						sprintf( '-taxonomy-%s', $term->taxonomy ),
						$context ? sprintf( '-%s', $context ) : '',
						Core\URL::isValid( $url ) ? '-valid-url' : '-invalid-url',
					]
				);
		}
	}

	// NOTE: check for `Meta` module first!
	private function _get_post_icons( mixed $post, ?string $context = NULL, $fields = NULL, null|string|array $extra = NULL ): string
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return '';

		$list   = [];
		$fields ??= array_merge( [
			// adds before the list
			'_contact',
			'_email',
			'_url',
		], $this->supported, [
			// adds after the list
			'_ical',
		] );

		foreach ( $fields as $field ) {

			if ( ! $url = ModuleHelper::getURLforPost( $field, $post, $context ) )
				continue;

			if ( ! $link = $this->_get_field_link_for_post( $field, $url, $post, $context ) )
				continue;

			$list = array_merge( $list, (array) $link );
		}

		return $this->wrap(
			Core\HTML::rows( $list ),
			$extra ?? [
				'-icon-list',
				'-social-links',
			],
		);
	}

	private function _get_field_link_for_post( string $field, string $url, object $post, ?string $context = NULL ): string|array
	{
		switch ( $field ) {

			// Extra support for front-end only.
			case '_contact':
			case '_email':
			case '_url':

				return Services\Contacts::prepContactIcon( $url, $context );

			case '_ical':
			default:

				return $this->get_column_icon( $url,
					ModuleHelper::getIcon( $field, $context ),
					$this->get_string( $field, $post->post_type, 'titles', $field ),
					$post->post_type,
					[
						$this->classs( 'field' ),
						sprintf( '-field-%s', $field ),
						sprintf( '-posttype-%s', $post->post_type ),
						$context ? sprintf( '-%s', $context ) : '',
						Core\URL::isValid( $url ) ? '-valid-url' : '-invalid-url',
					]
				);
		}
	}

	public function prep_meta_row_module( mixed $value, ?string $field_key = NULL, array $field = [], mixed $raw = NULL, ?string $context = NULL ): mixed
	{
		switch ( $field_key ) {

			case 'twitter'  :
			case 'tiktok'   :
			case 'facebook' :
			case 'instagram':
			case 'telegram' :
			case 'youtube'  :
			case 'aparat'   :
			case 'behkhaan' :
			case 'fidibo'   :
			case 'goodreads':
			case 'eitaa'    :
			case 'wikipedia':
			case 'neshan'   :
			case 'balad'    :

				if ( 'export' === $context )
					return trim( $raw ?: $value );

				$url = Core\Socials::getHandleURL( $raw ?: $value, $field_key );

				return Core\HTML::tag( 'a', [
					'href'   => $url,
					'title'  => Core\URL::getDomain( $url ),
					'class'  => Core\URL::isValid( $url ) ? '-is-valid' : '-not-valid',
					'target' => '_blank',
				], Core\File::basename( $url ) );
		}

		return $value;
	}

	// @REF: `Template::getMetaField()`
	public function meta_field( mixed $meta, string $field, object $post, array $args, mixed $raw, array $field_args, ?string $context ): mixed
	{
		return $this->prep_meta_row_module( $meta, $field, $field_args, $raw, $context );
	}

	// @SEE: https://codepen.io/geminorum/pen/xxrjYKK
	public function main_shortcode(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		$args = WordPress\ShortCode::attributes( [
			'fallback_icon' => NULL,
			'context'       => NULL,
			'wrap'          => TRUE,
			'before'        => '',
			'after'         => '',
			'class'         => '',
		], $atts, $tag ?: $this->constant( 'main_shortcode' ) );

		if ( FALSE === $args['context'] )
			return NULL;

		$list  = [];
		$icons = $this->get_setting( 'social_icons', [] );

		foreach ( Core\Arraay::sortByPriority( $icons, 'priority' ) as $raw ) {

			$row = self::parsed( [
				'url'          => '#',
				'name'         => FALSE,
				'icon'         => '',
				'before_link'  => '',
				'after_link'   => '',
				'before_image' => '',
				'after_image'  => '',
			], $raw );

			if ( empty( $row['icon'] ) )
				continue;

			$image = Services\Icons::get(
				$row['icon'],
				$args['fallback_icon'] ?? 'admin-links',
				'-'.$this->module->name
			);

			$list[] = $row['before_link']
				.Core\HTML::tag( 'a', [
					'href'  => $row['url'],
					'title' => $row['name'],
				], $row['before_image']
					.$image
				.$row['after_image'] )
				.$row['after_link'];
		}

		if ( empty( $list ) )
			return $content;

		return gEditorial\ShortCode::wrap(
			Core\HTML::rows( $list ),
			$tag,
			$args,
		);
	}

	public function shortcode_posts(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		$args = WordPress\ShortCode::attributes( [
			'id'      => NULL,
			'fields'  => NULL,
			'context' => NULL,
			'wrap'    => TRUE,
			'before'  => '',
			'after'   => '',
			'class'   => '',
		], $atts, $tag ?: $this->constant( 'shortcode_posts' ) );

		if ( FALSE === $args['context'] )
			return NULL;

		if ( ! $post = WordPress\Post::get( $args['id'] ) )
			return $content;

		if ( ! gEditorial()->enabled( 'meta' ) )
			return $content;

		return gEditorial\ShortCode::wrap(
			$this->_get_post_icons(
				$post,
				$args['context'] ?? 'display',
				$args['fields'],
			) ?: NULL,
			$tag,
			$args,
		);
	}

	public function shortcode_terms(
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		$args = WordPress\ShortCode::attributes( [
			'id'      => NULL,
			'fields'  => NULL,
			'context' => NULL,
			'wrap'    => TRUE,
			'before'  => '',
			'after'   => '',
			'class'   => '',
		], $atts, $tag ?: $this->constant( 'shortcode_terms' ) );

		if ( FALSE === $args['context'] )
			return NULL;

		if ( ! $term = WordPress\Term::get( $args['id'] ) )
			return $content;

		if ( ! gEditorial()->enabled( 'terms' ) )
			return $content;

		return gEditorial\ShortCode::wrap(
			$this->_get_term_icons(
				$term,
				$args['context'] ?? 'display',
				$args['fields'],
			) ?: NULL,
			$tag,
			$args,
		);
	}
}

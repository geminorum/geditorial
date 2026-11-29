<?php namespace geminorum\gEditorial\Services;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\WordPress;

class TaxonomyFields extends gEditorial\Service
{
	const SUITABLE_METAS_PROP = 'suitable_meta_fields';
	const META_TAGLINE_PROP   = 'taxonomyfields_tagline';  // CAUTION: @SEE `WordPress\Term::summary()`

	public static function getSuitableMetas( string $taxonomy, array $fallback = [] ): array
	{
		static $data = [];

		if ( ! empty( $data[$taxonomy] ) )
			return $data[$taxonomy];

		if ( ! $object = WordPress\Taxonomy::object( $taxonomy ) )
			return $fallback;

		if ( empty( $object->{static::SUITABLE_METAS_PROP} ) )
			return $fallback;

		$suitables = [];

		foreach ( $object->{static::SUITABLE_METAS_PROP} as $field => $args ) {

			$args ??= [];

			// `NULL`: default
			// `FALSE`: disable
			// `TRUE`: fallback

			$suitable = [
				'title'       => $args[0] ?? NULL,
				'description' => $args[1] ?? NULL,
				'column'      => $args[2] ?? NULL,
				'position'    => $args[3] ?? NULL,
			];

			// `TRUE` for `column` falls back to the provided `title`
			if ( TRUE === $suitable['column'] )
				$suitable['column'] = $suitable['title'];

			$suitables[$field] = $suitable;
		}

		return $data[$taxonomy] = $suitables;
	}

	public static function getDefaultCalendar( string $module = 'terms', bool $check = TRUE ): string
	{
		if ( $check && ! self::factory()->enabled( $module ) )
			return Core\L10n::calendar();

		return self::factory()->module( $module )->default_calendar();
	}

	/**
	 * Retrieves the term meta-key for given field.
	 * TODO: rename to `getMetaKey`
	 *
	 * @param mixed $field_key
	 * @param string $taxonomy
	 * @param string $module
	 * @param bool $check
	 * @return false|string
	 */
	public static function getTermMetaKey( mixed $field_key, ?string $taxonomy = NULL, string $module = 'terms', bool $check = TRUE ): false|string
	{
		if ( ! $field_key )
			return FALSE;

		if ( 'image' === $field_key && $taxonomy
			&& in_array( $taxonomy, WordPress\WooCommerce::PRODUCT_TAXONOMIES, TRUE ) )
			return WordPress\WooCommerce::TERM_IMAGE_METAKEY;

		if ( $check && ! self::factory()->enabled( $module ) )
			return FALSE;

		return self::factory()->module( $module )->get_supported_metakey( $field_key, $taxonomy );
	}

	public static function getField( mixed $field_key, array $arguments = [], bool $check = TRUE, string $module = 'terms' ): mixed
	{
		$field = FALSE;
		$args  = self::parsed( [
			'id'       => NULL,
			'fallback' => FALSE,
			'default'  => FALSE,
			'noaccess' => NULL,     // Returns upon no access, `NULL` for `default` argument
			'context'  => 'view',   // Access checks, `FALSE` to disable checks
			'filter'   => FALSE,    // Or `__do_embed_shortcode`
			'prefix'   => FALSE,    // Prefixes the value with field prop
			'trim'     => FALSE,    // Or number of chars
			'before'   => '',
			'after'    => '',
		], $arguments );

		// NOTE: may come from taxonomy field argument
		$args['default'] = $args['default'] ?? '';

		if ( empty( $field_key ) )
			return $args['default'];

		if ( $check && ! self::factory()->enabled( $module ) )
			return $args['default'];

		if ( ! $term = WordPress\Term::get( $args['id'] ) )
			return $args['default'];

		if ( is_array( $field_key ) ) {

			if ( empty( $field_key['name'] ) )
				return $args['default'];

			$field     = $field_key;
			$field_key = $field['name'];
		}

		$meta = $raw = self::getFieldRaw( $field_key, $term->term_id, $module );

		if ( FALSE === $meta && $args['fallback'] )
			return self::getField( $args['fallback'], array_merge( $arguments, [ 'fallback' => FALSE ] ), FALSE );

		// `if ( empty( $field ) ) $field = self::factory()->module( $module )->get_taxonomy_field_args( $field_key, $post->post_type );`
		$field = FALSE; // TODO

		// NOTE: field may be disabled or overridden
		if ( FALSE === $field )
			$field = [ 'name' => $field_key, 'type' => 'text' ];

		if ( FALSE === $meta )
			$meta = apply_filters( self::und( static::BASE, 'terms_field', 'empty' ), $meta, $field_key, $term, $args, $raw, $field, $args['context'], $module );

		if ( FALSE === $meta )
			return $args['default'];

		if ( FALSE !== $args['context'] ) {

			// `$access = self::factory()->module( $module )->access_taxonomy_field( $field, $term, $args['context'] );`
			$access = TRUE; // TODO

			if ( ! $access )
				return $args['noaccess'] ?? $args['default'];
		}

		$meta = apply_filters( self::und( static::BASE, 'terms_field' ), $meta, $field_key, $term, $args, $raw, $field, $args['context'], $module );
		$meta = apply_filters( self::und( static::BASE, 'terms_field', $field_key ), $meta, $field_key, $term, $args, $raw, $field, $args['context'], $module );

		if ( '__do_embed_shortcode' === $args['filter'] )
			$args['filter'] = [ gEditorial\Template::class, 'doEmbedShortCode' ];

		if ( $args['filter'] && is_callable( $args['filter'] ) )
			$meta = call_user_func( $args['filter'], $meta );

		if ( $args['prefix'] )
			$meta = sprintf( '%s: %s', $field[$args['prefix']] ?? $args['prefix'], $meta );

		if ( $meta )
			return $args['before'].( $args['trim'] ? WordPress\Strings::trimChars( $meta, $args['trim'] ) : $meta ).$args['after'];

		return $args['default'];
	}

	public static function getFieldRaw( string $field_key, int $term_id, string $module = 'terms', bool $check = FALSE, mixed $default = FALSE ): mixed
	{
		if ( $check ) {

			if ( ! self::factory()->enabled( $module ) )
				return $default;

			if ( ! $term = WordPress\Term::get( $term_id ) )
				return $default;

			$term_id = $term->term_id;
		}

		$metakey = self::getTermMetaKey( $field_key, ( empty( $term ) ? NULL : $term->taxonomy ), $module, FALSE );

		if ( FALSE === ( $data = get_term_meta( $term_id, $metakey, TRUE ) ) )
			$data = $default;

		return apply_filters( self::und( static::BASE, 'get_terms_field' ), $data, $field_key, $term_id, $module, $default );
	}

	public static function getFieldDate( string $field_key, int $term_id, string $module = 'terms', bool $check = TRUE, mixed $default = FALSE, ?string $default_calendar = NULL ): mixed
	{
		if ( ! $date = self::getFieldRaw( $field_key, $term_id, $module, $check, $default ) )
			return $default;

		if ( ! $datetime = gEditorial\Datetime::prepForMySQL( $date, NULL, $default_calendar ?? self::getDefaultCalendar( $module, FALSE ) ) )
			return $default;

		return Core\Date::getObject( $datetime );
	}
}

<?php namespace geminorum\gEditorial\Services;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\WordPress;

class Communities extends gEditorial\Service
{
	public static function setup(): void
	{
		add_filter( self::und( static::BASE, 'prep_social' ), [ __CLASS__, 'filter_prep_social' ], 5, 5 );
	}

	public static function prepSocial( mixed $value, ?string $service = NULL, ?string $context = NULL, null|false|string $empty = '', ?string $separator = NULL, null|string|array $delimiters = NULL ): null|false|string
	{
		if ( self::empty( $value ) )
			return $empty;

		// @hook `geditorial_prep_social`
		$hook = self::und( static::BASE, 'prep', 'social' );
		$list = [];

		if ( $context && is_null( $separator ) ) {

			if ( in_array( $context, [ 'export' ] ) )
				$separator = '|';
		}

		foreach ( Markup::getSeparated( $value, $delimiters ) as $item )
			if ( $prepared = apply_filters( $hook, $item, $item, $value, $context, $service ) )
				$list[] = $prepared;

		return WordPress\Strings::getJoined( $list, '', '', $empty, $separator );
	}

	public static function prepSocialIcon( mixed $value, ?string $service = NULL, ?string $context = NULL, null|false|array $empty = [], null|string|array $delimiters = NULL ): null|false|array
	{
		if ( self::empty( $value ) )
			return $empty;

		// @hook `geditorial_prep_social`
		$hook = self::und( static::BASE, 'prep', 'social', 'icon' );
		$list = [];

		foreach ( Markup::getSeparated( $value, $delimiters ) as $item )
			if ( $prepared = apply_filters( $hook, self::prepSocial_Legacy( $item, $service, '', TRUE ), $item, $value, $context, $service ) )
				$list[] = $prepared;

		return $list;
	}

	public static function filter_prep_social( string $item, string $raw, mixed $value, ?string $context, ?string $service ): string
	{
		// late check for REST-API
		if ( WordPress\IsIt::rest() )
			return $item;

		if ( $context && in_array( $context, [ 'print', 'export' ] ) ) {

			if ( Core\Text::starts( $item, '@' ) )
				return sprintf( '%s%s',
					'print' === $context ? '@' : '',
					Core\URL::unquery( Core\Text::stripPrefix( $item, '@' ) ),
				);

			if ( 'print' === $context )
				return Core\URL::prepTitle( $item );
		}

		return self::prepSocial_Legacy( $item, $service ) ?: $item;
	}

	/**
	 * Prepares data for display as a social media link.
	 *
	 * @param string $value
	 * @param string $service
	 * @param mixed $empty
	 * @param bool $icon
	 * @return string
	 */
	public static function prepSocial_Legacy(
		string  $value,
		?string $service = NULL,
		mixed   $empty   = '',
		bool    $icon    = FALSE,
	): mixed {

		if ( self::empty( $value ) )
			return $empty;

		$prepared = Core\Socials::htmlHandle( $value, $service ) ?: $value;

		return apply_filters( self::und( static::BASE, 'prep', 'contact', 'legacy' ),
			$prepared,
			$value,
			$service,
		);
	}

	// OLD: `Info::getIcon()`
	public static function getFieldIcon( mixed $icon, ?string $title = '', ?string $link = '' ): string
	{
		return Core\HTML::tag( ( $link ? 'a' : 'span' ), [
			'href'   => $link ?: FALSE,
			'title'  => $title ?: FALSE,
			'class'  => [ '-icon', ( $link ? '-link' : '-info' ) ],
			'target' => $link ? '_blank' : FALSE,
		], Icons::get( $icon ) );
	}

	// OLD: `Info::renderIcon()`
	public static function renderFieldIcons(
		string  $for,
		?string $text    = NULL,
		?string $link    = '',
		bool    $verbose = TRUE,
	): bool|string {

		$html = '';

		switch ( $for ) {
			case 'url'       : $html = self::getFieldIcon( [ 'octicons', 'link' ], $text ?? _x( 'URL', 'Service: Communities: Social Icon Title', 'geditorial' ), $link ); break;
			case 'email'     : $html = self::getFieldIcon( [ 'octicons', 'mail' ], $text ?? _x( 'Email', 'Service: Communities: Social Icon Title', 'geditorial' ), $link ); break;
			case 'roles'     : $html = self::getFieldIcon( [ 'gridicons', 'user-circle' ], $text ?? _x( 'Roles', 'Service: Communities: Social Icon Title', 'geditorial' ), $link ); break;
			case 'fullname'  : $html = self::getFieldIcon( [ 'octicons', 'note' ], $text ?? _x( 'Name', 'Service: Communities: Social Icon Title', 'geditorial' ), $link ); break;
			case 'registered': $html = self::getFieldIcon( [ 'octicons', 'calendar' ], $text ?? _x( 'Registered', 'Service: Communities: Social Icon Title', 'geditorial' ), $link ); break;

			default:
				$html = self::getFieldIcon(
					Core\Icon::guess( $for, [ 'social-logos', 'mail' ] ),
					$text ?? _x( 'Contact', 'Service: Communities: Social Icon Title', 'geditorial' ),
					$link
				);
		}

		if ( ! $verbose )
			return $html;

		echo $html.' '; // NOTE: extra space only on verbose

		return $html ? TRUE : FALSE;
	}
}

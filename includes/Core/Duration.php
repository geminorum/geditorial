<?php namespace geminorum\gEditorial\Core;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

class Duration extends Base
{

	// TODO: must convert to `DataType`
	// @SEE: `Timespan` DataType
	// @SEE: https://github.com/markuspoerschke/iCal/issues/795
	// https://www.rfc-editor.org/rfc/rfc5545.html#section-3.3.6

	public static function is( mixed $input ): bool
	{
		if ( self::empty( $input ) )
			return FALSE;

		return TRUE; // FIXME!
	}

	// NOTE: returns in seconds
	public static function sanitize( mixed $input, mixed $default = '', ?array $field = [], ?string $context = 'save' ): mixed
	{
		if ( self::empty( $input ) )
			return $default;

		$sanitized = Number::translate( Text::trim( $input ) );

		if ( ! self::is( $sanitized ) )
			return $default;

		$sanitized = trim( str_ireplace( [
			' ',
			'.',
			'-',
			'|',
			';',
			'/',
		], ':', $sanitized ) );

		if ( in_array( $sanitized, [ '00', '00:00', '00:00:00' ], TRUE ) )
			return $default;

		$parts = explode( ':', $sanitized );
		$count = count( $parts );

		if ( $count === 1 )
			return $sanitized; // most likely is in seconds

		else if ( $count === 2 )
			$sanitized = '00:'.$sanitized;  // in `mm:ss`
			// $sanitized.= ':00';             // in `hh:mm`

		else if ( $count > 3 )
			return $default;

		return self::timeToSeconds( $sanitized );
	}

	public static function prep( mixed $value, ?array $field = [], ?string $context = 'display', mixed $icon = NULL ): string
	{
		if ( self::empty( $value ) )
			return '';

		$raw   = $value;
		$title = empty( $field['title'] ) ? FALSE : $field['title'];

		// tries to sanitize with fallback
		if ( ! $value = self::sanitize( $value, 0 ) )
			$value = $raw;

		$value = $copy = self::secondsToTime( (int) $value );

		if ( 'fa_IR' === self::const( 'GNETWORK_WPLANG' ) )
			$value = Number::localize( $value );

		switch ( $context ) {
			case 'raw'   : return $raw;
			case 'edit'  : return $raw;
			case 'print' : return $value;
			case 'input' : return Number::translate( $value );
			case 'export': return Number::translate( $value );
				 default : return HTML::tag( 'span', [
					'title' => self::humanReadable( $copy ) ?: $title,
					'class' => [
						self::is( $raw ) ? '-is-valid' : '-is-not-valid',
						'do-clicktoclip',
					],
					'data' => [
						'clipboard-text' => $copy,
					],
				], $value );
		}

		return $value;
	}

	public static function getHTMLPattern(): false|string
	{
		return FALSE; // FIXME!
	}

	/**
	 * Converts a duration to human readable format.
	 *
	 * Duration input will be in string format `HH:ii:ss` or `ii:ss`,
	 * with a possible prepended negative sign `-`.
	 *
	 * NOTE: avoids zero seconds/localized
	 * @source `human_readable_duration()`
	 *
	 * @param string $duration
	 * @return false|string
	 */
	public static function humanReadable( $duration )
	{
		if ( ( empty( $duration ) || ! is_string( $duration ) ) )
			return FALSE;

		$duration = Text::trim( $duration );

		// Removes prepended negative sign.
		if ( Text::starts( $duration, '-' ) )
			$duration = substr( $duration, 1 );

		$parts = array_reverse( explode( ':', $duration ) );
		$count = count( $parts );

		$hour = $minute = $second = NULL;

		if ( 3 === $count ) {

			// validates `HH:ii:ss` duration format
			if ( ! preg_match( '/^([0-9]+):([0-5]?[0-9]):([0-5]?[0-9])$/', $duration ) )
				return FALSE;

			list( $second, $minute, $hour ) = $parts;

		} else if ( 2 === $count ) {

			// validates `ii:ss` duration format
			if ( ! preg_match( '/^([0-5]?[0-9]):([0-5]?[0-9])$/', $duration ) )
				return FALSE;

			list( $second, $minute ) = $parts;

		} else {

			return FALSE;
		}

		$readable = [];

		if ( ( (int) $hour ) && is_numeric( $hour ) )
			$readable[] = sprintf(
				_n( '%s hour', '%s hours', $hour ),
				Number::localize( (int) $hour )
			);

		if ( ( (int) $minute ) && is_numeric( $minute ) )
			$readable[] = sprintf(
				_n( '%s minute', '%s minutes', $minute ),
				Number::localize( (int) $minute )
			);

		if ( ( (int) $second ) && is_numeric( $second ) )
			$readable[] = sprintf(
				_n( '%s second', '%s seconds', $second ),
				Number::localize( (int) $second )
			);

		return implode( wp_get_list_item_separator(), $readable );
	}

	// Converts a time string (`hh:mm:ss`) to an integer for the total seconds.
	public static function timeToSeconds( $time )
	{
		list( $hours, $minutes, $seconds ) = explode( ':', $time );
		return ( $hours * 3600 ) + ( $minutes * 60 ) + $seconds;
	}

	// Converts an integer of seconds to time format.
	// @SEE: `Misc\MP3File::formatTime()`
	// FIXME: WTF: test this
	// @SEE: https://php.watch/versions/8.1/deprecate-implicit-conversion-incompatible-float-string
	public static function secondsToTime( $secondsInt )
	{
		$hours   = @floor( $secondsInt / 3600 );
		$minutes = @floor( ( $secondsInt / 60 ) % 60 ); // WTF?!: `PHP Deprecated: Implicit conversion from float 12.233333333333333`
		$seconds = @floor( $secondsInt % 60 );

		return sprintf( '%02d:%02d:%02d', $hours, $minutes, $seconds );
	}

	// @REF: https://forums.phpfreaks.com/topic/303756-show-number-of-hours-when-greater-than-24-hours/?do=findComment&comment=1545749
	// NOTE: SQL: `SELECT SEC_TO_TIME( SUM( TIME_TO_SEC(`overtime_hours`) + TIME_TO_SEC(`overtime_hours1`) ) ) FROM tablename WHERE 1=1`
	public static function testCountTime()
	{
		$total =
			self::timeToSeconds( '12:15:35' ) +
			self::timeToSeconds( '08:20:15' ) +
			self::timeToSeconds( '06:15:05' );

		// Converts the total seconds back to a time format.
		$formatted = self::secondsToTime( $total );

		echo "Total seconds: {$total}";    // `96655`
		echo "Time format: {$formatted}";  // `26:50:55`
	}
}

<?php namespace geminorum\gEditorial\Services;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\WordPress;

class Calendars extends gEditorial\Service
{
	const REWRITE_ENDPOINT_NAME  = 'ics';
	const REWRITE_ENDPOINT_QUERY = 'ical';
	const ICAL_CONTENT_TYPE      = 'text/calendar; charset=utf-8';
	const ICAL_DEFAULT_CONTEXT   = 'calendar';
	const ICAL_TIMESPAN_CONTEXT  = 'timespan';
	const POSTTYPE_ICAL_SOURCE   = 'ical_source';
	const TAXONOMY_ICAL_SOURCE   = 'ical_source';

	public static function setup(): void
	{
		if ( GEDITORIAL_DISABLE_ICAL )
			return;

		add_action( 'init', [ __CLASS__, 'init' ] );

		if ( is_admin() )
			return;

		add_action( 'template_redirect', [ __CLASS__, 'template_redirect' ] );
	}

	// @SEE: on taxonomies: https://core.trac.wordpress.org/ticket/33728
	// @SEE: `rewrites__add_taxonomy_endpoint()`
	public static function init()
	{
		self::_init_feeds();

		add_rewrite_endpoint(
			static::REWRITE_ENDPOINT_NAME,
			EP_PERMALINK | EP_PAGES | EP_CATEGORIES | EP_TAGS,
			static::REWRITE_ENDPOINT_QUERY,
		);
	}

	// `/feed/%feedname%`
	private static function _init_feeds(): bool
	{
		add_feed(
			static::REWRITE_ENDPOINT_NAME,
			[ __CLASS__, 'render_feed_content' ],
		);

		add_filter( 'feed_content_type',
			static function ( $content_type, $type ) {
				return  static::REWRITE_ENDPOINT_NAME === $type
					? static::ICAL_CONTENT_TYPE
					: $content_type;
			}, 10, 2 );

		return TRUE;
	}

	public static function render_feed_content(): void
	{
		if ( ! self::_do_ical_redirect() )
			self::exitICS( [], 'notfound' );
	}

	public static function template_redirect(): void
	{
		self::_do_ical_redirect();
	}

	// https://make.wordpress.org/plugins/2012/06/07/rewrite-endpoints-api/
	// https://gist.github.com/joncave/2891111
	private static function _do_ical_redirect(): bool
	{
		global $wp_query;

		if ( ! WordPress\IsIt::singularUI( FALSE ) )
			return FALSE;

		if ( ! array_key_exists( static::REWRITE_ENDPOINT_QUERY, $wp_query->query_vars ) )
			return FALSE;

		$events  = $filename = FALSE;
		$context = get_query_var( static::REWRITE_ENDPOINT_QUERY ) ?: static::ICAL_DEFAULT_CONTEXT;

		if ( is_singular() ) {

			if ( ! $post = WordPress\Post::get() )
				return FALSE;

			if ( ! $object = WordPress\PostType::object( $post ) )
				return FALSE;

			if ( ! WordPress\PostType::viewable( $object ) )
				return FALSE;

			if ( empty( $object->{static::POSTTYPE_ICAL_SOURCE} ) && 'post' !== $object->name )
				return FALSE;

			// @hook `geditorial_calendars_post_events`
			if ( NULL !== ( $filtered = apply_filters( self::und( static::BASE, 'calendars', 'post', 'events' ), NULL, $post, $context ) ) )
				$events = $filtered;

			else if ( 'post' !== $object->name && 'paired' === $object->{static::POSTTYPE_ICAL_SOURCE} )
				$events = self::getPairedEvents( $post, $context );

			else
				$events = self::getPostEvent( $post, $context );

			$filename = apply_filters( self::und( static::BASE, 'calendars', 'post', 'filename' ),
				Core\File::prepName( $post->post_name, $context, FALSE ),
				$post,
				$context,
			);

			self::exitICS( $events, $filename, $context );

		} else if ( is_post_type_archive() ) {

			if ( ! $posttype = WordPress\PostType::object( get_queried_object() ) )
				return FALSE;

			if ( ! WordPress\PostType::viewable( $posttype ) )
				return FALSE;

			if ( empty( $posttype->{static::POSTTYPE_ICAL_SOURCE} ) && 'post' !== $posttype )
				return FALSE;

			// @hook `geditorial_calendars_posttype_events`
			if ( NULL !== ( $filtered = apply_filters( self::und( static::BASE, 'calendars', 'posttype', 'events' ), NULL, $posttype->name, $context ) ) )
				$events = $filtered;

			else
				$events = self::getPostTypeEvents( $posttype, $context );

			$filename = apply_filters( self::und( static::BASE, 'calendars', 'posttype', 'filename' ),
				Core\File::prepName( $posttype->name, $context, FALSE ),
				$posttype->name,
				$context,
			);

			self::exitICS( $events, $filename, $context );

		} else if ( WordPress\IsIt::term() ) {

			if ( ! $term = WordPress\Term::get() )
				return FALSE;

			if ( ! $object = WordPress\Taxonomy::object( $term ) )
				return FALSE;

			if ( ! WordPress\Taxonomy::viewable( $object ) )
				return FALSE;

			if ( empty( $object->{static::TAXONOMY_ICAL_SOURCE} ) && 'category' !== $object->name )
				return FALSE;

			// @hook `geditorial_calendars_term_events`
			if ( NULL !== ( $filtered = apply_filters( self::und( static::BASE, 'calendars', 'term', 'events' ), NULL, $term, $context ) ) )
				$events = $filtered;

			else
				$events = self::getTaxonomyEvents( $term, $context );

			$filename = apply_filters( self::und( static::BASE, 'calendars', 'term', 'filename' ),
				Core\File::prepName( $term->slug, $context, FALSE ),
				$term,
				$context,
			);

			self::exitICS( $events, $filename, $context );
		}

		do_action( self::und( static::BASE, 'calendars', 'ical', 'notfound' ), $context );

		WordPress\Theme::set404();

		return FALSE;
	}

	// NOTE: may return empty calendar markup!
	public static function exitICS(
		mixed $events,
		false|string $filename = FALSE,
		?string $context = NULL,
	): never {

		if ( $events && ! is_array( $events ) )
			$events = [ $events ];

		if ( ! $filename )
			$filename = Core\File::prepName( $context ?? 'calendar' );

		/**
		 * @package `eluceo/ical`
		 * @source https://github.com/markuspoerschke/iCal
		 * @docs https://ical.poerschke.nrw/docs
		 */
		$calendar = new \Eluceo\iCal\Domain\Entity\Calendar( $events ?: [] );
		$factory  = new \Eluceo\iCal\Presentation\Factory\CalendarFactory();

		// NOTE: WORKING BUT: generates unnecessary data!
		// @SEE: https://ical.poerschke.nrw/docs/component-timezone
		/*** ```
		$calendar->addTimeZone(
			\Eluceo\iCal\Domain\Entity\TimeZone::createFromPhpDateTimeZone(
				new \DateTimeZone( Core\Date::currentTimeZone() )
			)
		);
		``` */

		Core\HTTP::headers( [
			'Content-Type'        => static::ICAL_CONTENT_TYPE,
			'Content-Disposition' => sprintf( 'attachment; filename="%s.ics"', $filename ),
		] );

		echo $factory->createCalendar( $calendar );

		exit;
	}

	public static function getPairedEvents( mixed $post = NULL, ?string $context = NULL ): false|array
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $object = WordPress\PostType::object( $post ) )
			return FALSE;

		$prop = self::und( self::BASE, 'module' );

		if ( empty( $object->{$prop} ) )
			return FALSE;

		if ( ! self::factory()->enabled( $object->{$prop} ) )
			return FALSE;

		if ( ! $items = self::factory()->module( $object->{$prop} )->paired_all_connected_to( $post, $context ) )
			return [];

		$events = [];

		foreach ( $items as $item )
			$events[] = self::getPostEvent( $item, $context );

		return $events;
	}

	public static function getPostTypeEvents( string|object $posttype, ?string $context = NULL, mixed $the_date = NULL ): false|array
	{
		if ( ! $posttype = WordPress\PostType::object( $posttype ) )
			return FALSE;

		$events = [];
		$items  = WordPress\PostType::getRecent( $posttype->name, [
			'posts_per_page' => -1,
		] );

		foreach ( $items as $item )
			$events[] = self::getPostEvent( $item, $context, $the_date );

		return $events;
	}

	public static function getTaxonomyEvents( mixed $term, ?string $context = NULL, mixed $the_date = NULL ): false|array
	{
		if ( ! $term = WordPress\Term::get( $term ) )
			return FALSE;

		$events = [];
		$items  = WordPress\PostType::getRecent( 'any', [
			'posts_per_page' => -1,
			'tax_query'      => [ [
				'taxonomy' => $term->taxonomy,
				'terms'    => [ $term->term_id ],
			] ],
		] );

		foreach ( $items as $item )
			$events[] = self::getPostEvent( $item, $context, $the_date );

		return $events;
	}

	/**
	 * Retrieves calendar events based on a singular post.
	 * OLD: `Services\Calendars::getSingularCalendar()`
	 *
	 * @param mixed $post
	 * @param string $context
	 * @param mixed $the_date
	 * @param mixed $the_summary
	 * @param mixed $the_location
	 * @return false|object
	 */
	public static function getPostEvent(
		mixed   $post         = NULL,
		?string $context      = NULL,
		mixed   $the_date     = NULL,
		mixed   $the_summary  = NULL,
		mixed   $the_location = NULL,
	): false|object {

		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		$final = $summary = $vanue = FALSE;

		// @REF: https://datatracker.ietf.org/doc/html/rfc5545#section-3.8.4.7
		$uid = self::dsh(
			WordPress\Site::name(),
			$post->post_type,
			$post->ID, $context ?? static::ICAL_DEFAULT_CONTEXT,
		);

		/**
		 * @package `eluceo/ical`
		 * @source https://github.com/markuspoerschke/iCal
		 * @docs https://ical.poerschke.nrw/docs
		 */
		$event = new \Eluceo\iCal\Domain\Entity\Event(
			new \Eluceo\iCal\Domain\ValueObject\UniqueIdentifier( $uid ),
		);

		$event->touch(
			new \Eluceo\iCal\Domain\ValueObject\Timestamp(
				Core\Date::getObject( $post->post_modified ),
			),
		);

		// NOTE: firstly check for the date for early bailing!
		if ( $the_date ) {

			if ( is_a( $the_date, 'DateTimeInterface', TRUE ) ) {

				$final = $the_date;

				$event->setOccurrence(
					new \Eluceo\iCal\Domain\ValueObject\SingleDay(
						new \Eluceo\iCal\Domain\ValueObject\Date( $the_date ),
					),
				);

			} else if ( is_callable( $the_date ) && ( $called = call_user_func_array( $the_date, [ $post, $context ] ) ) ) {

				if ( is_array( $called ) ) {

					$final = $called[0];

					$event->setOccurrence(
						new \Eluceo\iCal\Domain\ValueObject\TimeSpan( $called[0], $called[1] ),
					);

				} else {

					$final = $called;

					$event->setOccurrence(
						new \Eluceo\iCal\Domain\ValueObject\SingleDay(
							new \Eluceo\iCal\Domain\ValueObject\Date( $called ),
						),
					);
				}

			} else if ( $the_date ) {

				$final = Core\Date::getObject( $the_date );

				$event->setOccurrence(
					new \Eluceo\iCal\Domain\ValueObject\SingleDay(
						new \Eluceo\iCal\Domain\ValueObject\Date( $final ),
					),
				);
			}

		} else if ( ( $datestart = PostTypeFields::getFieldDate( 'datestart', $post->ID ) )
			&& ( $dateend = PostTypeFields::getFieldDate( 'dateend', $post->ID ) ) ) {

			$final = $datestart;

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\TimeSpan( $datestart, $dateend ),
			);

		} else if ( $datetime = PostTypeFields::getFieldDate( 'datetime', $post->ID ) ) {

			$final = $datetime;

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\SingleDay(
					new \Eluceo\iCal\Domain\ValueObject\Date( $datetime ),
				),
			);

		} else if ( $date = PostTypeFields::getFieldDate( 'date', $post->ID ) ) {

			$final = $date;

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\SingleDay(
					new \Eluceo\iCal\Domain\ValueObject\Date( $date ),
				),
			);

		} else if ( $published = PostTypeFields::getFieldRaw( 'published', $post->ID, 'meta', TRUE ) ) {

			if ( $final = gEditorial\Misc\DateParser::parse( $published, PostTypeFields::getDefaultCalendar( 'meta', FALSE ) ) ) {

				$event->setOccurrence(
					new \Eluceo\iCal\Domain\ValueObject\SingleDay(
						new \Eluceo\iCal\Domain\ValueObject\Date( $final ),
					),
				);

			} else {

				$final = Core\Date::getObject( $post->post_date );

				$event->setOccurrence(
					new \Eluceo\iCal\Domain\ValueObject\SingleDay(
						new \Eluceo\iCal\Domain\ValueObject\Date( $final ),
					),
				);
			}

		} else {

			// no extra field data: using the postdate
			$final = Core\Date::getObject( $post->post_date );

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\SingleDay(
					new \Eluceo\iCal\Domain\ValueObject\Date( $final ),
				),
			);
		}

		if ( $the_summary ) {

			if ( is_array( $the_summary ) && is_callable( $the_summary ) ) {

				$summary = call_user_func_array( $the_summary, [ $post, $context, $final ] );

			} else if ( Core\Text::has( $the_summary, '{{' ) ) {

				$summary = Core\Text::replaceTokens( $the_summary, WordPress\Post::summary( $post, $context ) );

			} else {

				$summary = $the_summary;
			}

		} else {

			$summary = WordPress\Post::fullTitle( $post );
		}

		// @hook `geditorial_calendars_post_summary`
		if ( $summary = apply_filters( self::und( static::BASE, 'calendars', 'post', 'summary' ),
			$summary,
			$post,
			$context,
			$final,
		) )
			$event->setSummary( Core\Text::prepDescForICAL( $summary ) );

		// @hook `geditorial_calendars_post_url`
		if ( $link = apply_filters( self::und( static::BASE, 'calendars', 'post', 'url' ),
			WordPress\Post::shortlink( $post ),
			$post,
			$context,
			$final,
		) )
			$event->setUrl( new \Eluceo\iCal\Domain\ValueObject\Uri( $link ) );

		// @hook `geditorial_calendars_post_description`
		if ( $desc = apply_filters( self::und( static::BASE, 'calendars', 'post', 'description' ),
			WordPress\Strings::prepDescription( $post->post_excerpt, TRUE, FALSE ),
			$post,
			$context,
			$final,
		) )
			$event->setDescription( Core\Text::prepDescForICAL( $desc ) );

		if ( $email = PostTypeFields::getFieldRaw( 'email_address', $post->ID, 'meta', TRUE ) ) {

			$organizer = new \Eluceo\iCal\Domain\ValueObject\Organizer(
				new \Eluceo\iCal\Domain\ValueObject\EmailAddress( $email ),
			);

			$event->setOrganizer( $organizer );
		}

		if ( is_null( $the_location ) ) {

			$venue = Locations::getPostLocation( $post, $context );

		} else if ( $the_location ) {

			if ( is_array( $the_location ) && is_callable( $the_location ) ) {

				$venue = call_user_func_array( $the_location, [
					$post,
					$context,
					$final,
				] );

			} else if ( Core\Text::has( $the_location, '{{' ) ) {

				$venue = Core\Text::replaceTokens(
					$the_location,
					WordPress\Post::summary( $post, $context ),
				);

			} else if ( ! is_array( $the_location ) ) {

				$venue = [
					'address' => $the_location,
					'title'   => '',
				];

			} else {

				$venue = self::parsed( [
					'address' => '',
					'title'   => '',
					'latlng'  => '',
				], $the_location );
			}
		}

		if ( $venue ) {

			$location = new \Eluceo\iCal\Domain\ValueObject\Location( $venue['address'], $venue['title'] );

			if ( ! empty( $venue['latlng'] ) && Core\LatLng::is( $venue['latlng'] ) )
				$location = $location->withGeographicPosition(
					new \Eluceo\iCal\Domain\ValueObject\GeographicPosition(
						...Core\LatLng::extract( $venue['latlng'] ) ) );

			$event->setLocation( $location );
		}


		return $event;
	}

	/**
	 * Retrieves calendar events based on a singular term.
	 * TODO: handle `touch`
	 *
	 * @param mixed $term
	 * @param string $context
	 * @param mixed $the_date
	 * @param mixed $the_summary
	 * @param mixed $the_location
	 * @return false|object
	 */
	public static function getTermEvent(
		mixed   $term,
		?string $context      = NULL,
		mixed   $the_date     = NULL,
		mixed   $the_summary  = NULL,
		mixed   $the_location = NULL,
	): false|object {

		if ( ! $term = WordPress\Term::get( $term ) )
			return FALSE;

		$final = $summary = $venue = FALSE;

		// @REF: https://datatracker.ietf.org/doc/html/rfc5545#section-3.8.4.7
		$uid = self::dsh(
			WordPress\Site::name(),
			$term->taxonomy,
			$term->term_id,
			$context ?? static::ICAL_DEFAULT_CONTEXT,
		);

		/**
		 * @package `eluceo/ical`
		 * @source https://github.com/markuspoerschke/iCal
		 * @docs https://ical.poerschke.nrw/docs
		 */
		$event = new \Eluceo\iCal\Domain\Entity\Event(
			new \Eluceo\iCal\Domain\ValueObject\UniqueIdentifier( $uid ),
		);

		// NOTE: firstly check for the date for early bailing!
		if ( $the_date ) {

			if ( is_a( $the_date, 'DateTimeInterface', TRUE ) ) {

				$final = $the_date;

				$event->setOccurrence(
					new \Eluceo\iCal\Domain\ValueObject\SingleDay(
						new \Eluceo\iCal\Domain\ValueObject\Date( $the_date ),
					),
				);

			} else if ( is_callable( $the_date ) && ( $called = call_user_func_array( $the_date, [ $term, $context ] ) ) ) {

				if ( is_array( $called ) ) {

					$final = $called[0];

					$event->setOccurrence(
						new \Eluceo\iCal\Domain\ValueObject\TimeSpan( $called[0], $called[1] ),
					);

				} else {

					$final = $called;

					$event->setOccurrence(
						new \Eluceo\iCal\Domain\ValueObject\SingleDay(
							new \Eluceo\iCal\Domain\ValueObject\Date( $called ),
						),
					);
				}

			} else if ( $the_date ) {

				$final = Core\Date::getObject( $the_date );

				$event->setOccurrence(
					new \Eluceo\iCal\Domain\ValueObject\SingleDay(
						new \Eluceo\iCal\Domain\ValueObject\Date( $final ),
					),
				);
			}

		} else if ( ( $datestart = TaxonomyFields::getFieldDate( 'datestart', $term->term_id ) )
			&& ( $dateend = TaxonomyFields::getFieldDate( 'dateend', $term->term_id ) ) ) {

			$final = $datestart;

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\TimeSpan( $datestart, $dateend ),
			);

		} else if ( $datetime = TaxonomyFields::getFieldDate( 'datetime', $term->term_id ) ) {

			$final = $datetime;

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\SingleDay(
					new \Eluceo\iCal\Domain\ValueObject\Date( $datetime ),
				),
			);

		} else if ( $date = TaxonomyFields::getFieldDate( 'date', $term->term_id ) ) {

			$final = $date;

			$event->setOccurrence(
				new \Eluceo\iCal\Domain\ValueObject\SingleDay(
					new \Eluceo\iCal\Domain\ValueObject\Date( $date ),
				)
			);

		} else {

			return FALSE; // no data, no event!
		}

		if ( $the_summary ) {

			if ( is_array( $the_summary ) && is_callable( $the_summary ) ) {

				$summary = call_user_func_array( $the_summary, [ $term, $context, $final ] );

			} else if ( Core\Text::has( $the_summary, '{{' ) ) {

				$summary = Core\Text::replaceTokens(
					$the_summary,
					WordPress\Term::summary( $term, $context ),
				);

			} else {

				$summary = $the_summary;
			}

		} else {

			$summary = WordPress\Post::title( $term );
		}

		// @hook `geditorial_calendars_term_summary`
		if ( $summary = apply_filters( self::und( static::BASE, 'calendars', 'term', 'summary' ),
			$summary,
			$term,
			$context,
			$final,
		) )
			$event->setSummary( Core\Text::prepDescForICAL( $summary ) );

		// @hook `geditorial_calendars_term_url`
		if ( $link = apply_filters( self::und( static::BASE, 'calendars', 'term', 'url' ),
			WordPress\Term::shortlink( $term ),
			$term,
			$context,
			$final,
		) )
			$event->setUrl( new \Eluceo\iCal\Domain\ValueObject\Uri( $link ) );

		// @hook `geditorial_calendars_term_description`
		if ( $desc = apply_filters( self::und( static::BASE, 'calendars', 'term', 'description' ),
			WordPress\Strings::prepDescription( $term->description, TRUE, FALSE ),
			$term,
			$context,
			$final,
		) )
			$event->setDescription( Core\Text::prepDescForICAL( $desc ) );

		if ( $email = TaxonomyFields::getFieldRaw( 'email', $term->term_id, 'terms', TRUE ) ) {

			$organizer = new \Eluceo\iCal\Domain\ValueObject\Organizer(
				new \Eluceo\iCal\Domain\ValueObject\EmailAddress( $email ),
			);

			$event->setOrganizer( $organizer );
		}

		if ( is_null( $the_location ) ) {

			$venue = Locations::getTermLocation( $term, $context );

		} else if ( $the_location ) {

			if ( is_array( $the_location ) && is_callable( $the_location ) ) {

				$venue = call_user_func_array( $the_location, [ $term, $context, $final ] );

			} else if ( Core\Text::has( $the_location, '{{' ) ) {

				$venue = Core\Text::replaceTokens( $the_location, WordPress\Term::summary( $term, $context ) );

			} else if ( ! is_array( $the_location ) ) {

				$venue = [
					'address' => $the_location,
					'title'   => '',
				];

			} else {

				$venue = self::parsed( [
					'address' => '',
					'title'   => '',
					'latlng'  => '',
				], $the_location );
			}
		}

		if ( $venue ) {

			$location = new \Eluceo\iCal\Domain\ValueObject\Location( $venue['address'], $venue['title'] );

			if ( ! empty( $venue['latlng'] ) && Core\LatLng::is( $venue['latlng'] ) )
				$location = $location->withGeographicPosition(
					new \Eluceo\iCal\Domain\ValueObject\GeographicPosition(
						...Core\LatLng::extract( $venue['latlng'] ) ) );

			$event->setLocation( $location );
		}

		return $event;
	}

	public static function sanitizeContextForLink( mixed $context = NULL, mixed $target = NULL, mixed $object = NULL ): null|string
	{
		// @hook `geditorial_calendars_sanitize_ical_context`
		$filtered = apply_filters( self::und( static::BASE, 'calendars', 'sanitize_ical_context' ),
			$context ?? static::ICAL_DEFAULT_CONTEXT,
			$target,
			$object,
		);

		if ( ! $filtered || static::ICAL_DEFAULT_CONTEXT === $filtered )
			return NULL;

		$filtered = Core\Text::force( $filtered );

		if ( ! in_array( $filtered, [
			static::ICAL_TIMESPAN_CONTEXT,
			// `'woocommerce'`, // MAYBE: for products
		], TRUE ) )
			return NULL;

		return $filtered;
	}

	public static function linkPostCalendar( mixed $post = NULL, ?string $context = NULL ): false|string
	{
		if ( self::const( 'GEDITORIAL_DISABLE_ICAL' ) )
			return FALSE;

		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		$sanitized = self::sanitizeContextForLink( $context, 'post', $post );

		// @hook `geditorial_calendars_post_link`
		return apply_filters( self::und( static::BASE, 'calendars', 'post', 'link' ),
			WordPress\Post::endpointURL(
				static::REWRITE_ENDPOINT_NAME,
				$post,
				$sanitized,
			),
			$post,
			$sanitized,
		);
	}

	public static function linkTermCalendar( mixed $term = NULL, ?string $context = NULL ): false|string
	{
		if ( self::const( 'GEDITORIAL_DISABLE_ICAL' ) )
			return FALSE;

		if ( ! $term = WordPress\Term::get( $term ) )
			return FALSE;

		$sanitized = self::sanitizeContextForLink( $context, 'term', $term );

		// @hook `geditorial_calendars_term_link`
		return apply_filters( self::und( static::BASE, 'calendars', 'term', 'link' ),
			WordPress\Term::endpointURL(
				static::REWRITE_ENDPOINT_NAME,
				$term,
				$sanitized,
			),
			$term,
			$sanitized,
		);
	}

	// https://github.com/christianwach/event-organiser-apple-cal/blob/master/includes/class-eo-apple-cal-shortcode.php
	public static function linkFeedCalendar( ?string $context = NULL, bool $auto_subscription = TRUE ): false|string
	{
		if ( self::const( 'GEDITORIAL_DISABLE_ICAL' ) )
			return FALSE;

		$sanitized = self::sanitizeContextForLink( $context, 'feed', NULL );
		$link      = get_feed_link( static::REWRITE_ENDPOINT_NAME );

		// `$link = sprintf( '%1$s?id=%2$s', $link, get_the_ID() );`

		// Format URL for auto-subscription.
		if ( $auto_subscription )
			$link = Core\URL::toScheme( $link, 'webcal' );

		// @hook `geditorial_calendars_feed_link`
		return apply_filters( self::und( static::BASE, 'calendars', 'feed', 'link' ),
			$link,
			NULL,
			$sanitized,
			$auto_subscription,
		);
	}

	/**
	 * Retrieves the list of supported calendars.
	 * @see `Almanac` Module
	 * @old: `Datetime::getDefualtCalendars()`
	 * @source https://unicode-org.github.io/icu/userguide/datetime/calendar/
	 *
	 * @param bool $filtered
	 * @return array
	 */
	public static function getDefualts( bool $filtered = FALSE ): array
	{
		$calendars = [
			'gregorian'     => _x( 'Gregorian', 'Service: Calendars: Default Calendar Type', 'geditorial' ),
			// `'japanese'      => _x( 'Japanese', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
			// `'buddhist'      => _x( 'Buddhist', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
			// `'chinese'       => _x( 'Chinese', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
			'persian'       => _x( 'Persian', 'Service: Calendars: Default Calendar Type', 'geditorial' ),
			// `'indian'        => _x( 'Indian', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
			'islamic'       => _x( 'Islamic', 'Service: Calendars: Default Calendar Type', 'geditorial' ),
			// `'islamic-civil' => _x( 'Islamic-Civil', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
			// `'coptic'        => _x( 'Coptic', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
			// `'ethiopic'      => _x( 'Ethiopic', 'Service: Calendars: Default Calendar Type', 'geditorial' ),`
		];

		// @hook `geditorial_default_calendars`
		return $filtered ? apply_filters( self::und( static::BASE, 'default_calendars' ),
			$calendars,
		) : $calendars;
	}

	/**
	 * Sanitizes given calendar type string.
	 *
	 * @param string $calendar
	 * @param string $default
	 * @return string
	 */
	#[\Deprecated( 'USE `Core\Date::sanitizeCalendar()`' )]
	public static function sanitize( ?string $calendar, ?string $default = NULL ): string|null
	{
		$default   ??= Core\L10n::calendar();
		$calendars = self::getDefualts( FALSE );
		$sanitized = $calendar;

		if ( ! $calendar )
			$sanitized = $default;

		else if ( in_array( $calendar, [ 'Jalali', 'jalali', 'Persian', 'persian' ] ) )
			$sanitized = 'persian';

		else if ( in_array( $calendar, [ 'Hijri', 'hijri', 'Islamic', 'islamic' ] ) )
			$sanitized = 'islamic';

		else if ( in_array( $calendar, [ 'Gregorian', 'gregorian' ] ) )
			$sanitized = 'gregorian';

		else if ( in_array( $calendar, array_keys( $calendars ) ) )
			$sanitized = $calendar;

		else if ( $key = array_search( $calendar, $calendars ) )
			$sanitized = $key;

		else
			$sanitized = $default;

		// @hook `geditorial_sanitize_calendar`
		return apply_filters( self::und( static::BASE, 'sanitize_calendar' ),
			$sanitized,
			$default,
			$calendar,
		);
	}

	// @REF: https://developers.google.com/google-apps/calendar/
	// @SOURCE: https://wordpress.org/plugins/gcal-events-list/
	public static function getGoogleCalendarEvents( string|array $arguments ): false|object
	{
		$args = self::parsed( [
			'calendar_id' => FALSE,
			'api_key'     => '',
			'time_min'    => '',
			'max_results' => 5,
		], $arguments );

		if ( ! $args['calendar_id'] )
			return FALSE;

		$time = $args['time_min'] && Core\Date::isInFormat( $args['time_min'] ) ? $args['time_min'] : date( 'Y-m-d' );

		$url = 'https://www.googleapis.com/calendar/v3/calendars/'
			.urlencode( $args['calendar_id'] )
			.'/events?key='.$args['api_key']
			.'&maxResults='.$args['max_results']
			.'&orderBy=startTime'
			.'&singleEvents=true'
			.'&timeMin='.$time.'T00:00:00Z';

		return WordPress\Remote::getJSON( $url, [], FALSE );
	}
}

<?php namespace geminorum\gEditorial\Modules\Byline;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class ModuleSettings extends gEditorial\Settings
{
	const MODULE = 'byline';

	const ACTION_FROM_BYLINE_META     = 'do_import_from_byline_meta';
	const SELECTOR_FROM_BYLINE_META   = 'frombylinemeta';
	const ACTION_FROM_SIMPLE_META     = 'do_import_from_simple_meta';
	const SELECTOR_FROM_SIMPLE_META   = 'fromsimplemeta';
	const ACTION_FROM_PEOPLE_PLUGIN   = 'do_import_from_people_plugin';
	const METAKEY_FROM_PEOPLE_PLUGIN  = '_gpeople_remote';
	const TAXONOMY_FROM_PEOPLE_PLUGIN = 'people';                        // NOTE: as set on the old `People` plugin

	public static function renderCard_import_from_people_plugin( ?array $posttypes ): bool
	{
		if ( empty( $posttypes ) )
			return FALSE;

		if ( ! $count = WordPress\Database::countPostMetaByKey( static::METAKEY_FROM_PEOPLE_PLUGIN ) )
			return FALSE;

		echo self::toolboxCardOpen( _x( 'From People Plugin', 'Card Title', 'geditorial-byline' ) );

			foreach ( $posttypes as $posttype => $label )
				echo Core\Link::button( sprintf(
					/* translators: `%s`: post-type label */
					_x( 'On %s', 'Button', 'geditorial-byline' ),
					$label
				), add_query_arg( [
					'action' => static::ACTION_FROM_PEOPLE_PLUGIN,
					'type'   => $posttype,
				] ) );

			Core\HTML::desc( sprintf(
				/* translators: `%s`: number of rows found */
				_x( 'Migrate meta-data of found %s rows into current module system.', 'Message', 'geditorial-byline' ),
				Core\Number::format( $count )
			) );

		echo '</div></div>';

		return TRUE;
	}

	public static function handleImport_from_people_plugin( string $posttype, int $limit = 25 ): bool
	{
		$query = [
			'meta_query' => [
				[
					'key'     => static::METAKEY_FROM_PEOPLE_PLUGIN,
					'compare' => 'EXISTS',
				],
			],
		];

		list( $posts, $pagination ) = Services\Tablelist::getPosts( $query, [], $posttype, $limit );

		if ( empty( $posts ) )
			return self::processingAllDone();

		echo self::processingListOpen();

		foreach ( $posts as $post )
			self::post_set_byline_from_people_plugin( $post, TRUE );

		echo '</ul></div>';

		return WordPress\Redirect::doJS( add_query_arg( [
			'action' => static::ACTION_FROM_PEOPLE_PLUGIN,
			'type'   => $posttype,
			'paged'  => self::paged() + 1,
		] ) );
	}

	// 'o'        => 0,          // order
	// 'id'       => 0,          // term id
	// 'feat'     => 0,          // featured
	// 'vis'      => 'tagged',   // visibility string
	// 'filter'   => '',         // filter
	// 'override' => '',         // override
	// 'rel'      => 'none',     // rel tax term
	// 'temp'     => '',         // temporary title, in case there's no people term available.
	public static function post_set_byline_from_people_plugin( mixed $post, bool $verbose = FALSE ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::wrong( FALSE ) );

		if ( ! $legacy = get_post_meta( $post->ID, static::METAKEY_FROM_PEOPLE_PLUGIN, TRUE ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::wrong( FALSE ) );

		$data = [];

		foreach ( $legacy as $row ) {

			// NOTE: cannot trust data on imported dev environment!
			if ( ! empty( $row['id'] ) && ! WordPress\IsIt::dev() )
				$term = WordPress\Term::get( (int) $row['id'] );

			else if ( ! empty( $row['temp'] ) && ! WordPress\Strings::isEmpty( $row['temp'] ) )
				$term = WordPress\Taxonomy::getTargetTerm( $row['temp'], static::TAXONOMY_FROM_PEOPLE_PLUGIN );

			else
				continue;

			if ( ! $term )
				continue;

			$relation = [ 'id' => $term->term_id ];

			if ( ! empty( $row['o'] ) && intval( $row['o'] ) > 1 )
				$relation['_order'] = $row['o'] - 1;

			if ( ! empty( $row['rel'] ) && 'none' !== $row['rel'] && ! WordPress\Strings::isEmpty( $row['rel'] ) )
				$relation['relation'] = Core\Text::trim( $row['rel'] );

			if ( ! empty( $row['filter'] ) && ! WordPress\Strings::isEmpty( $row['filter'] ) )
				$relation['filter'] = Core\Text::trim( $row['filter'] );

			if ( ! empty( $row['override'] ) && ! WordPress\Strings::isEmpty( $row['override'] ) )
				$relation['overwrite'] = Core\Text::trim( $row['override'] );

			if ( ! empty( $row['feat'] ) && ! WordPress\Strings::isEmpty( $row['feat'] ) )
				$relation['featured'] = TRUE;

			if ( ! empty( $row['vis'] ) && in_array( $row['vis'], [ 'hidden', 'none' ], TRUE ) )
				$relation['hidden'] = TRUE;

			$data[] = $relation;
		}

		if ( ! count( $data ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'No byline meta-data available for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		if ( ! Services\TermRelations::updatePostData( $post, $data ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'There is problem updating byline meta-data for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		if ( ! delete_post_meta( $post->ID, static::METAKEY_FROM_PEOPLE_PLUGIN ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'There is problem removing byline meta-data for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		return self::processingListItem( $verbose,
			/* translators: `%1$s`: byline string, `%2$s`: post title */
			_x( 'Byline %1$s migrated for &ldquo;%2$s&rdquo;.', 'Notice', 'geditorial-byline' ), [
				ModuleTemplate::renderDefault( [ 'echo' => FALSE ], $post ),
				WordPress\Post::title( $post ),
			], TRUE );
	}

	public static function renderCard_import_from_simple_meta( ?array $posttypes, ?array $taxonomies, array $metakeys ): bool
	{
		if ( empty( $posttypes ) || empty( $taxonomies ) || empty( $metakeys ) )
			return FALSE;

		if ( ! $count = WordPress\Database::countPostMetaByKey( array_keys( $metakeys ) ) )
			return FALSE;

		// WTF
		$defaults = [
			'metakey'  => 'author',
			'taxonomy' => 'people',
		];

		echo self::toolboxCardOpen( _x( 'From Simple Meta', 'Card Title', 'geditorial-byline' ), FALSE );

			echo Core\HTML::wrap( Core\HTML::dropdown( $metakeys, [
				'name'       => 'metakey',
				'selected'   => self::req( 'metakey', $defaults['metakey'] ) ?: '',
				'none_title' => self::showOptionNone(),
				'class'      => 'do-dynamicsubmit',
				'data'       => [
					'dynamicsubmit-modifier' => static::SELECTOR_FROM_SIMPLE_META,
				],
			] ), 'field-wrap -select' );

			echo Core\HTML::wrap( Core\HTML::dropdown( $taxonomies, [
				'name'       => 'taxonomy',
				'selected'   => self::req( 'taxonomy', $defaults['taxonomy'] ) ?: '',
				'none_title' => self::showOptionNone(),
				'class'      => 'do-dynamicsubmit',
				'data'       => [
					'dynamicsubmit-modifier' => static::SELECTOR_FROM_SIMPLE_META,
				],
			] ), 'field-wrap -select' );

			echo '<div class="-wrap -wrap-button-row">';

			foreach ( $posttypes as $posttype => $label )
				echo Core\Link::button( sprintf(
					/* translators: `%s`: post-type label */
					_x( 'On %s', 'Button', 'geditorial-byline' ),
					$label
				), add_query_arg( [
					'action'   => static::ACTION_FROM_SIMPLE_META,
					'type'     => $posttype,
					'metakey'  => $defaults['metakey'],
					'taxonomy' => $defaults['taxonomy'],
				] ), FALSE, FALSE, [
					'dynamicsubmit-target' => static::SELECTOR_FROM_SIMPLE_META,
				] );

			echo Services\Ajax::spinner( TRUE, [
				'dynamicsubmit-loading' => static::SELECTOR_FROM_SIMPLE_META,
			] );

			Core\HTML::desc( sprintf(
				/* translators: `%s`: number of rows found */
				_x( 'Migrate meta-data of found %s rows into current module system.', 'Message', 'geditorial-byline' ),
				Core\Number::format( $count )
			) );

		echo '</div></div>';

		gEditorial\Scripts::enqueueDynamicSubmit();

		return TRUE;
	}

	public static function handleImport_from_simple_meta( string $posttype, string $taxonomy, string $metakey, int $limit = 25 ): bool
	{
		if ( empty( $metakey ) || empty( $taxonomy ) )
			return self::processingAllDone();

		$query = [
			'meta_query' => [
				[
					'key'     => $metakey,
					'compare' => 'EXISTS',
				],
			],
		];

		list( $posts, $pagination ) = Services\Tablelist::getPosts( $query, [], $posttype, $limit );

		if ( empty( $posts ) )
			return self::processingAllDone();

		$parser = Services\Individuals::isParserAvailable();

		echo self::processingListOpen();

		foreach ( $posts as $post )
			self::post_set_byline_from_simple_meta(
				$post,
				$taxonomy,
				$metakey,
				$parser,
				TRUE
			);

		echo '</ul></div>';

		return WordPress\Redirect::doJS( add_query_arg( [
			'action'   => static::ACTION_FROM_SIMPLE_META,
			'type'     => $posttype,
			'taxonomy' => $taxonomy,
			'metakey'  => $metakey,
			'paged'    => self::paged() + 1,
		] ) );
	}

	public static function post_set_byline_from_simple_meta( mixed $post, string $taxonomy, string $metakey, bool $parser, bool $verbose = FALSE ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::wrong( FALSE ) );

		if ( ! $legacy = get_post_meta( $post->ID, $metakey, TRUE ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::wrong( FALSE ) );

		if ( WordPress\Strings::isEmpty( $legacy ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::invalid( FALSE ) );

		$data       = [];
		$currents   = WordPress\Taxonomy::theTermCount( $taxonomy, $post );
		$filters    = $parser ? gEditorial\Misc\NamesInPersian::mapRelationPrefixes() : [];
		$prefixes   = $parser ? gEditorial\Misc\NamesInPersian::getFullnamePrefixes() : [];
		$delimiters = $parser ? gEditorial\Misc\NamesInPersian::FULLNAME_DELIMITERS   : Service\Individuals::FULLNAME_DELIMITERS;

		foreach ( Services\Markup::getSeparated( $legacy, $delimiters ) as $offset => $raw ) {

			if ( $parser ) {

				if ( ! gEditorial\Misc\NamesInPersian::isValidFullname( $raw ) )
					continue;

			} else {

				if ( WordPress\Strings::isEmpty( $raw ) )
					continue;
			}

			if ( ! $fullname = Core\Text::trimQuotes( Core\Text::stripPrefix( $raw, $prefixes ) ) )
				continue;

			if ( ! $term = WordPress\Taxonomy::getTargetTerm( $fullname, $taxonomy ) )
				continue;

			$relation = [
				'id'       => $term->term_id,
				'relation' => $metakey,
			];

			// NOTE: first one is empty
			if ( $currents )
				$relation[Services\TermRelations::FIELD_ORDER] = $currents;

			// NOTE: only for the first one with offset `0`
			if ( ! $offset && $parser && ! empty( $filters[$metakey] ) )
				$relation['filter'] = $filters[$metakey];

			$data[] = $relation;
			$currents++;
		}

		if ( ! count( $data ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'No byline meta-data available for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		if ( ! Services\TermRelations::updatePostData( $post, $data ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'There is problem updating byline meta-data for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		if ( ! delete_post_meta( $post->ID, $metakey ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'There is problem removing byline meta-data for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		return self::processingListItem( $verbose,
			/* translators: `%1$s`: byline string, `%2$s`: post title */
			_x( 'Byline %1$s migrated for &ldquo;%2$s&rdquo;.', 'Notice', 'geditorial-byline' ), [
				ModuleTemplate::renderDefault( [ 'echo' => FALSE ], $post ),
				WordPress\Post::title( $post ),
			], TRUE );
	}

	public static function renderCard_import_from_byline_meta( ?array $posttypes, ?array $taxonomies, array $metakeys ): bool
	{
		if ( empty( $posttypes ) || empty( $taxonomies ) || empty( $metakeys ) )
			return FALSE;

		if ( ! $count = WordPress\Database::countPostMetaByKey( array_keys( $metakeys ) ) )
			return FALSE;

		// WTF
		$defaults = [
			'metakey'  => '_meta_byline',
			'taxonomy' => 'people',
			'mode'     => 'avoid',
		];

		$modes = [
			'avoid'  => _x( '<b>Avoid</b> import if the post already have any byline terms.', 'Option', 'geditorial-byline' ),
			'append' => _x( '<b>Append</b> import even if the post already have byline terms.', 'Option', 'geditorial-byline' ),
		];

		echo self::toolboxCardOpen( _x( 'From Byline Meta', 'Card Title', 'geditorial-byline' ), FALSE );

			echo Core\HTML::wrap( Core\HTML::dropdown( $metakeys, [
				'name'       => 'metakey',
				'selected'   => self::req( 'metakey', $defaults['metakey'] ) ?: '',
				'none_title' => self::showOptionNone(),
				'class'      => 'do-dynamicsubmit',
				'data'       => [
					'dynamicsubmit-modifier' => static::SELECTOR_FROM_BYLINE_META,
				],
			] ), 'field-wrap -select' );

			echo Core\HTML::wrap( Core\HTML::dropdown( $taxonomies, [
				'name'       => 'taxonomy',
				'selected'   => self::req( 'taxonomy', $defaults['taxonomy'] ) ?: '',
				'none_title' => self::showOptionNone(),
				'class'      => 'do-dynamicsubmit',
				'data'       => [
					'dynamicsubmit-modifier' => static::SELECTOR_FROM_BYLINE_META,
				],
			] ), 'field-wrap -select' );

			echo Core\HTML::wrap( Core\HTML::radioSelect( $modes, [
				'id'       => self::dsh( static::BASE, static::MODULE, 'mode' ),
				'name'     => 'mode',
				'selected' => self::req( 'mode', $defaults['mode'] ) ?: '',
				'class'    => 'do-dynamicsubmit',
				'data'     => [
					'dynamicsubmit-modifier' => static::SELECTOR_FROM_BYLINE_META,
				],
			] ), 'field-wrap -radio' );

			echo '<div class="-wrap -wrap-button-row">';

			foreach ( $posttypes as $posttype => $label )
				echo Core\Link::button( sprintf(
					/* translators: `%s`: post-type label */
					_x( 'On %s', 'Button', 'geditorial-byline' ),
					$label
				), add_query_arg( [
					'action'   => static::ACTION_FROM_BYLINE_META,
					'type'     => $posttype,
					'metakey'  => $defaults['metakey'],
					'taxonomy' => $defaults['taxonomy'],
					'mode'     => $defaults['mode'],
				] ), FALSE, FALSE, [
					'dynamicsubmit-target' => static::SELECTOR_FROM_BYLINE_META,
				] );

			echo Services\Ajax::spinner( TRUE, [
				'dynamicsubmit-loading' => static::SELECTOR_FROM_BYLINE_META,
			] );

			Core\HTML::desc( sprintf(
				/* translators: `%s`: number of rows found */
				_x( 'Migrate meta-data of found %s rows into current module system.', 'Message', 'geditorial-byline' ),
				Core\Number::format( $count )
			) );

			echo '</div>';

			if ( WordPress\IsIt::dev() || WordPress\IsIt::debug() ) {

				$data = $query = [];

				if ( 'avoid' === self::req( 'mode', $defaults['mode'] ) )
					$query['tax_query'] = [ [
						'taxonomy' => self::req( 'taxonomy', $defaults['taxonomy'] ),
						'operator' => 'NOT EXISTS',
					] ];

				foreach ( $metakeys as $metakey => $label ) {

					$list = WordPress\PostType::getIDListByMetakey(
						$metakey,
						array_keys( $posttypes ),
						$query
					);

					if ( count( $list ) )
						$data[$metakey] = $list;
				}

				if ( $data ) {
					Core\HTML::h4( 'DEBUG: Raw Data', '-title-debug' );
					// NOTE: the `.card` supports dumping!
					self::dump( $data );
					// Core\HTML::tableSide( $data );
				}
			}

		echo '</div>';

		gEditorial\Scripts::enqueueDynamicSubmit();

		return TRUE;
	}

	public static function handleImport_from_byline_meta( string $posttype, string $taxonomy, string $metakey, int $limit = 25 ): bool
	{
		if ( empty( $metakey ) || empty( $taxonomy ) )
			return self::processingAllDone();

		$query = [
			'meta_query' => [
				[
					'key'     => $metakey,
					'compare' => 'EXISTS',
				],
			],
		];

		if ( 'avoid' === self::req( 'mode', 'avoid' ) )
			$query['tax_query'] = [ [
				'taxonomy' => $taxonomy,
				'operator' => 'NOT EXISTS',
			] ];

		list( $posts, $pagination ) = Services\Tablelist::getPosts( $query, [], $posttype, $limit );

		if ( empty( $posts ) )
			return self::processingAllDone();

		$parser = Services\Individuals::isParserAvailable();

		echo self::processingListOpen();

		foreach ( $posts as $post )
			self::post_set_byline_from_byline_meta(
				$post,
				$taxonomy,
				$metakey,
				$parser,
				TRUE
			);

		echo '</ul></div>';

		return WordPress\Redirect::doJS( add_query_arg( [
			'action'   => static::ACTION_FROM_BYLINE_META,
			'type'     => $posttype,
			'taxonomy' => $taxonomy,
			'metakey'  => $metakey,
			'paged'    => self::paged() + 1,
		] ) );
	}

	public static function post_set_byline_from_byline_meta( mixed $post, string $taxonomy, string $metakey, bool $parser, bool $verbose = FALSE ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::wrong( FALSE ) );

		if ( ! $legacy = get_post_meta( $post->ID, $metakey, TRUE ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::wrong( FALSE ) );

		if ( WordPress\Strings::isEmpty( $legacy ) )
			return self::processingListItem( $verbose, gEditorial\Plugin::invalid( FALSE ) );

		$data     = [];
		$currents = WordPress\Taxonomy::theTermCount( $taxonomy, $post );

		if ( $parser ) {

			$parsed = gEditorial\Misc\NamesInPersian::parseByline( $legacy );

			if ( empty( $parsed ) )
				return self::processingListItem( $verbose, gEditorial\Plugin::invalid( FALSE ) );

			foreach ( $parsed as $offset => $row ) {

				if ( ! empty( $row['id'] ) )
					$term = WordPress\Term::get( (int) $row['id'] );

				else if ( ! empty( $row['name'] ) )
					$term = WordPress\Taxonomy::getTargetTerm( $row['name'], $taxonomy );

				else
					continue;

				if ( ! $term )
					continue;

				$relation = array_filter( $row );
				$order    = $relation['order'] ?? $currents;
				unset( $relation['name'], $relation['order'] );

				$relation['id'] = $term->term_id;
				$relation[Services\TermRelations::FIELD_ORDER] = $order;

				$data[] = $relation;
				$currents++;
			}

		} else {

			foreach ( Services\Markup::getSeparated( $legacy, Service\Individuals::FULLNAME_DELIMITERS ) as $offset => $raw ) {

				if ( WordPress\Strings::isEmpty( $raw ) )
					continue;

				if ( ! $term = WordPress\Taxonomy::getTargetTerm( $raw, $taxonomy ) )
					continue;

				$relation = [
					'id'       => $term->term_id,
					'relation' => $metakey,
				];

				// NOTE: first one is empty
				if ( $currents )
					$relation[Services\TermRelations::FIELD_ORDER] = $currents;

				$data[] = $relation;
				$currents++;
			}
		}

		if ( ! count( $data ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'No byline meta-data available for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		if ( ! Services\TermRelations::updatePostData( $post, $data ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'There is problem updating byline meta-data for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		if ( ! delete_post_meta( $post->ID, $metakey ) )
			return self::processingListItem( $verbose,
				/* translators: `%s`: post title */
				_x( 'There is problem removing byline meta-data for &ldquo;%s&rdquo;.', 'Notice', 'geditorial-byline' ), [
					WordPress\Post::title( $post ),
				] );

		return self::processingListItem( $verbose,
			/* translators: `%1$s`: byline string, `%2$s`: post title */
			_x( 'Byline %1$s migrated for &ldquo;%2$s&rdquo;.', 'Notice', 'geditorial-byline' ), [
				ModuleTemplate::renderDefault( [ 'echo' => FALSE ], $post ),
				WordPress\Post::title( $post ),
			], TRUE );
	}
}

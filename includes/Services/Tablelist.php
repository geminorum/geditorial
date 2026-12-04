<?php namespace geminorum\gEditorial\Services;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\WordPress;

class Tablelist extends gEditorial\Service
{
	public static function isAction( string|array $actions, bool $check_cb = FALSE ): bool
	{
		foreach ( (array) $actions as $action )
			if ( $action == self::req( 'table_action' ) || isset( $_POST[$action] ) )
				return $check_cb ? (bool) count( self::req( '_cb', [] ) ) : TRUE;

		return FALSE;
	}

	/**
	 * Retrieves a list of terms and pagination info given query arguments
	 * and current request.
	 * @REF: `Taxonomy::getTerms()`
	 * NOTE: false `$perpage` will result in list of terms only.
	 *
	 * @param array $arguments
	 * @param array $extra
	 * @param string|array $taxonomy
	 * @param int|false $per_page
	 * @return array
	 */
	public static function getTerms( array $arguments = [], array $extra = [], string|array $taxonomy = '', int|false $per_page = 25 ): array
	{
		if ( $per_page ) {

			$limit = self::limit( $per_page );
			$paged = self::paged();
			$pre   = [
				'number' => $limit,
				'offset' => ( $paged - 1 ) * $limit,
			];

		} else {

			$pre = [
				'number' => '',
			];
		}

		$args = array_merge( $pre, [
			'taxonomy' => $taxonomy,
			'orderby'  => self::orderby( 'term_id' ),
			'order'    => self::order( 'DESC' ),

			'hide_empty'       => FALSE,
			'suppress_filters' => TRUE,
		], $arguments );

		if ( ! empty( $_REQUEST['s'] ) )
			$args['search'] = $extra['s'] = $_REQUEST['s'];

		$query = new \WP_Term_Query();
		$terms = $query->query( $args );

		if ( ! $per_page )
			return $terms;

		$total = WordPress\Taxonomy::hasTerms(
			$taxonomy,
			FALSE,
			TRUE,
			array_merge( $arguments, [
				'search' => self::req( 's', '' )
			] )
		);

		$pagination = Core\HTML::tablePagination(
			$total,
			ceil( $total / ( $limit ?? 25 ) ),
			$limit ?? 25,
			$paged ?? 1,
			$extra
		);

		$pagination['orderby'] = $args['orderby'];
		$pagination['order']   = $args['order'];

		return [ $terms, $pagination ];
	}

	// TODO: support the parent post-type: no way but alter the query to filter the parent post-type
	public static function getAttachments( array $arguments = [], array $extra = [], string|array $posttypes = 'attachment', int|false $perpage = 25 ): array
	{
		return self::getPosts( $arguments, $extra, $posttypes, $perpage );
	}

	/**
	 * Retrieves a list of posts and pagination info given query arguments
	 * and current request.
	 *
	 * NOTE: false `$perpage` will result in list of posts only.
	 *
	 * @param array $arguments
	 * @param array $extra
	 * @param string|array $posttypes
	 * @param int|false $per_page
	 * @return array
	 */
	public static function getPosts( array $arguments = [], array $extra = [], string|array $posttypes = 'any', int|false $per_page = 25 ): array
	{
		if ( $per_page ) {

			$limit = self::limit( $per_page );
			$paged = self::paged();
			$pre   = [
				'posts_per_page' => $limit,
				'offset'         => ( $paged - 1 ) * $limit,
			];

		} else {

			$pre = [
				'posts_per_page' => -1,
			];
		}

		$args = array_merge( $pre, [

			// @SEE: https://make.wordpress.org/core/2014/08/29/a-more-powerful-order-by-in-wordpress-4-0/
			'orderby' => self::orderby( 'ID' ),
			'order'   => self::order( 'DESC' ),

			'post_type'   => $posttypes,   // 'any',
			'post_status' => 'any',        // WordPress\Status::acceptable( $posttypes ),

			'suppress_filters' => TRUE,
		], $arguments );

		if ( ! empty( $_REQUEST['s'] ) )
			$args['s'] = $extra['s'] = $_REQUEST['s'];

		if ( ! empty( $_REQUEST['id'] ) )
			$args['post__in'] = explode( ',', maybe_unserialize( $_REQUEST['id'] ) );

		if ( ! empty( $_REQUEST['type'] ) )
			$args['post_type'] = $extra['type'] = $_REQUEST['type'];

		if ( ! empty( $_REQUEST['mime'] ) )
			$args['post_mime_type'] = $extra['mime'] = $_REQUEST['mime'];

		if ( ! empty( $_REQUEST['author'] ) )
			$args['author'] = $extra['author'] = $_REQUEST['author'];

		if ( ! empty( $_REQUEST['parent'] ) )
			$args['post_parent'] = $extra['parent'] = $_REQUEST['parent'];

		if ( 'attachment' === $args['post_type'] && is_array( $args['post_status'] ) )
			$args['post_status'][] = 'inherit';

		$query = new \WP_Query();
		$posts = $query->query( $args );

		if ( ! $per_page )
			return $posts;

		$pagination = Core\HTML::tablePagination(
			$query->found_posts,
			$query->max_num_pages,
			$limit ?? 25,
			$paged ?? 1,
			$extra
		);

		$pagination['orderby'] = $args['orderby'];
		$pagination['order']   = $args['order'];

		return [ $posts, $pagination ];
	}

	// FIXME: must check for excludes from `Settings::posttypesExcluded()`
	public static function filterPostTypes( ?array $list = NULL, string $name = 'type' ): string
	{
		if ( is_null( $list ) )
			$list = WordPress\PostType::get( 0, [ 'show_ui' => TRUE ] );

		return Core\HTML::dropdown( $list, [
			'name'       => $name,
			'selected'   => self::req( $name, 'any' ),
			'none_value' => 'any',
			'none_title' => _x( 'All PostTypes', 'Service: Tablelist: Filter', 'geditorial' ),
		] );
	}

	public static function filterAuthors( ?array $list = NULL, string $name = 'author' ): string
	{
		return Listtable::restrictByAuthor( self::req( $name, 0 ), $name, [ 'echo' => FALSE ] );
	}

	public static function filterSearch( ?array $list = NULL, string $name = 's' ): string
	{
		return Core\HTML::tag( 'input', [
			'type'        => 'search',
			'name'        => $name,
			'value'       => self::req( $name, '' ),
			'class'       => '-search',
			'placeholder' => _x( 'Search', 'Service: Tablelist: Filter', 'geditorial' ),
		] );
	}

	public static function getPostRowActions( int $post_id, ?array $actions = NULL ): array
	{
		$list = [];
		$edit = WordPress\Post::can( $post_id, 'edit_post' );

		foreach ( $actions ?? [ 'edit', 'view' ] as $action ) {

			switch ( $action ) {

				case 'attached':

					if ( $attached = wp_get_attachment_url( $post_id ) )
						$list['attached'] = Core\HTML::tag( 'a', [
							'href'   => $attached,
							'class'  => '-link -row-link -row-link-attached',
							'target' => '_blank',
							'data'   => [
								'id'     => $post_id,
								'action' => $action,
								'row'    => 'attached', // DEPRECATED
							],
						], _x( 'Attached', 'Service: Tablelist: Row Action: Post', 'geditorial' ) );

					break;

				case 'revisions':

					if ( ! $edit )
						continue 2;

					if ( $revision_id = WordPress\Post::getLastRevisionID( $post_id ) )
						$list['revisions'] = Core\HTML::tag( 'a', [
							'href'   => get_edit_post_link( $revision_id ),
							'class'  => '-link -row-link -row-link-revisions',
							'target' => '_blank',
							'data'   => [
								'id'     => $post_id,
								'action' => $action,
								'row'    => 'revisions', // DEPRECATED
							],
						], _x( 'Revisions', 'Service: Tablelist: Row Action: Post', 'geditorial' ) );

					break;

				case 'edit':

					if ( ! $edit )
						continue 2;

					$list['edit'] = Core\HTML::tag( 'a', [
						'href'   => WordPress\Post::edit( $post_id ),
						'class'  => '-link -row-link -row-link-edit',
						'target' => '_blank',
						'data'   => [
							'id'     => $post_id,
							'action' => $action,
							'row'    => 'edit', // DEPRECATED
						],
					], _x( 'Edit', 'Service: Tablelist: Row Action: Post', 'geditorial' ) );

					break;

				case 'view':

					$list['view'] = Core\HTML::tag( 'a', [
						'href'   => WordPress\Post::shortlink( $post_id ),
						'class'  => '-link -row-link -row-link-view',
						'target' => '_blank',
						'data'   => [
							'id'     => $post_id,
							'action' => $action,
							'row'    => 'view', // DEPRECATED
						],
					], _x( 'View', 'Service: Tablelist: Row Action: Post', 'geditorial' ) );
			}
		}

		return $list;
	}

	// @SEE: `Helper::getTermTitleRow()`
	public static function getTermTitleRow( mixed $term, null|bool|string $link = 'edit' ): string
	{
		if ( ! $term = WordPress\Term::get( $term ) )
			return Plugin::na( FALSE );

		$title = WordPress\Term::title( $term );

		if ( ! $link )
			return Core\HTML::escape( $title );

		$edit = WordPress\Term::edit( $term );

		if ( 'edit' == $link && ! $edit )
			$link = 'view';

		if ( 'edit' == $link )
			return Core\HTML::tag( 'a', [
				'href'   => $edit,
				'title'  => urldecode( $term->slug ),
				'class'  => '-link -row-link -row-link-edit',
				'target' => '_blank',
			], Core\HTML::escape( $title ) );

		if ( 'view' == $link )
			return Core\HTML::tag( 'a', [
				'href'   => WordPress\Term::link( $term ),
				'class'  => '-link -row-link -row-link-view',
				'target' => '_blank',
				'title'  => _x( 'View', 'Service: Tablelist: Row Action', 'geditorial' ),
			], Core\HTML::escape( $title ) );

		return Core\HTML::tag( 'a', [
			'href'   => $link,
			'class'  => '-link -row-link -row-link-custom',
			'target' => '_blank',
		], Core\HTML::escape( $title ) );
	}

	public static function columnPostID( bool $icon = TRUE, ?string $column_title = NULL ): string
	{
		$title = $column_title ?? _x( 'ID', 'Service: Tablelist: Column: Post ID', 'geditorial' );
		return $icon ? sprintf( '<span class="-column-icon %3$s" title="%2$s">%1$s</span>', $title, esc_attr( $title ), '-post-id' ) : $title;
	}

	public static function columnPostDate( ?string $column_title = NULL ): array
	{
		return [
			'title'    => $column_title ?? _x( 'Date', 'Service: Tablelist: Column: Post Date', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				return gEditorial\Datetime::humanTimeDiffRound( $row->post_date );
			},
		];
	}

	public static function columnPostDateModified( ?string $column_title = NULL ): array
	{
		return [
			'title'    => $column_title ?? _x( 'On', 'Service: Tablelist: Column: Post Date Modified', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				return gEditorial\Datetime::htmlHumanTime( $row->post_modified, TRUE );
			},
		];
	}

	public static function columnPostType( ?string $post_id_prop = NULL, ?string $column_title = NULL ): array
	{
		return [
			'title' => $column_title ?? _x( 'Type', 'Service: Tablelist: Column: Post Type', 'geditorial' ),
			'args'  => [
				'types' => WordPress\PostType::get( 2, [ 'show_ui' => TRUE ] ),
			],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $post_id_prop ) {

				if ( ! $post = WordPress\Post::get( $post_id_prop ? $row->{$post_id_prop} : $row ) )
					return gEditorial\Helper::htmlEmpty();

				return $column['args']['types'][$post->post_type] ?? $post->post_type;
			},
		];
	}

	public static function columnPostMime( ?string $column_title = NULL ): array
	{
		return [
			'title' => $column_title ?? _x( 'Mime', 'Service: Tablelist: Column: Post Mime', 'geditorial' ),
			'args'  => [
				'mime_types' => wp_get_mime_types(),
			],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				if ( $ext = WordPress\Media::getExtension( $row->post_mime_type, $column['args']['mime_types'] ) )
					return '<span title="'.$row->post_mime_type.'">'.$ext.'</span>';

				return $row->post_mime_type;
			},
		];
	}

	public static function columnPostTitle( ?array $actions = NULL, bool $excerpt = FALSE, $custom = [] ): array
	{
		return [
			'title' => _x( 'Title', 'Service: Tablelist: Column: Post Title', 'geditorial' ),
			'args'  => [
				'statuses' => WordPress\Status::get(),
			],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $excerpt ) {

				$title = WordPress\Post::title( $row );

				if ( 'publish' != $row->post_status ) {

					if ( 'inherit' == $row->post_status && 'attachment' == $row->post_type )
						$status = '';

					else if ( isset( $column['args']['statuses'][$row->post_status] ) )
						$status = $column['args']['statuses'][$row->post_status];

					else
						$status = $row->post_status;

					if ( $status )
						$title.= ' <small class="-status">('.$status.')</small>';
				}

				if ( 'attachment' == $row->post_type && $attached = wp_get_attachment_url( $row->ID ) )
					$title.= '<br />'.Core\HTML::tag( 'a', [
						'href'   => $attached,
						'class'  => wp_attachment_is( 'image', $row->ID ) ? 'thickbox' : FALSE,
						'target' => '_blank',
						'dir'    => 'ltr',
					], get_post_meta( $row->ID, '_wp_attached_file', TRUE ) );

				if ( $excerpt && $row->post_excerpt )
					$title.= wpautop( WordPress\Strings::prepDescription( $row->post_excerpt, FALSE, FALSE ), FALSE );

				return $title;
			},
			'actions' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $actions, $custom ) {

				return array_merge(
					self::getPostRowActions( $row->ID, $actions ),
					$custom,
				);
			},
		];
	}

	public static function columnPostThumbnail( ?string $column_title = NULL, bool $enqueue_thickbox = TRUE, bool $icon_title = TRUE ): array
	{
		if ( $enqueue_thickbox )
			gEditorial\Scripts::enqueueThickBox();

		$column_title ??= _x( 'Featured', 'Service: Tablelist: Column: Post Thumbnail', 'geditorial' );

		if ( $icon_title )
			// @SEE `get_column_title_icon()`
			$column_title = sprintf(
				'<span class="-column-icon %3$s" title="%2$s">%1$s</span>',
				$column_title,
				esc_attr( $column_title ),
				'-thumbnail',
			);

		return [
			'title'    => $column_title,
			'class'    => [ '-thumbnail', '-thumbnail-for-post' ],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {

				$size = NULL; // !WTF

				// @hook `geditorial_tablelist_thumbnail_post`
				echo apply_filters( self::und( static::BASE, 'tablelist', 'thumbnail', 'post' ),
					WordPress\PostType::htmlFeaturedImage( $row->ID, $size ),
					$row,
					$size,
				);
			},
		];
	}

	public static function columnPostExcerpt( ?string $column_title = NULL ): array
	{
		return [
			'title'    => $column_title ?? _x( 'Excerpt', 'Service: Tablelist: Column: Post Excerpt', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				return $row->post_excerpt
					? wpautop( WordPress\Strings::prepDescription( $row->post_excerpt, FALSE, FALSE ), FALSE )
					: gEditorial\Helper::htmlEmpty();
			},
		];
	}

	public static function columnPostTitleSummary( ?string $column_title = NULL ): array
	{
		return [
			'title'    => $column_title ?? _x( 'Title', 'Service: Tablelist: Column: Post Title', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				return gEditorial\Helper::getPostTitleRow( $row, 'edit' );
			},
		];
	}

	public static function columnPostStatusSummary( ?string $column_title = NULL ): array
	{
		return [
			'title' => $column_title ?? _x( 'Status', 'Service: Tablelist: Column: Post Title', 'geditorial' ),
			'args'  => [
				'statuses' => WordPress\Status::get(),
			],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {

				if ( ! $row->post_status )
					return gEditorial\Plugin::na();

				if ( isset( $column['args']['statuses'][$row->post_status] ) )
					return $column['args']['statuses'][$row->post_status];

				return Core\HTML::code( $row->post_status );
			},
		];
	}

	public static function columnPostAuthorSummary( ?string $column_title = NULL ): array
	{
		return [
			'title'    => $column_title ?? _x( 'Author', 'Service: Tablelist: Column: Post Author', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {

				if ( current_user_can( 'edit_post', $row->ID ) )
					return WordPress\PostType::authorEditMarkup( $row->post_type, $row->post_author );

				if ( $author_data = get_user_by( 'id', $row->post_author ) )
					return Core\HTML::escape( $author_data->display_name );

				return self::htmlEmpty();
			},
		];
	}

	public static function columnPostTerms( ?array $taxonomies = NULL, ?string $column_title = NULL ): array
	{
		return [
			'title' => $column_title ?? _x( 'Terms', 'Service: Tablelist: Column: Post Terms', 'geditorial' ),
			'args'  => [
				'taxonomies' => $taxonomies ?? WordPress\Taxonomy::get( 4 ),
			],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				foreach ( $column['args']['taxonomies'] as $object )
					if ( WordPress\Taxonomy::viewable( $object ) )
						gEditorial\Helper::renderPostTermsEditRow( $row, $object,
							sprintf( '<div><span title="%s">%s</span>:&nbsp;', $object->name, $object->label ), '</div>' );

				return '';
			},
		];
	}

	public static function columnTermID( ?string $column_title = NULL ): string
	{
		return $column_title ?? _x( 'ID', 'Service: Tablelist: Column: Term ID', 'geditorial' );
	}

	public static function columnTermTaxonomy( ?string $taxonomy_prop = NULL, ?string $column_title = NULL ): array
	{
		return [
			'title' => $column_title ?? _x( 'Taxonomy', 'Service: Tablelist: Column: Term Taxonomy', 'geditorial' ),
			'args'  => [
				'taxes' => WordPress\Taxonomy::get( 2, [ 'show_ui' => TRUE ] ),
			],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $taxonomy_prop ) {

				if ( ! $term = WordPress\Term::get( $taxonomy_prop ? $row->{$taxonomy_prop} : $row ) )
					return gEditorial\Helper::htmlEmpty();

				return $column['args']['taxes'][$term->taxonomy] ?? $term->taxonomy;
			},
		];
	}

	public static function columnTermTaxonomyCode( bool $link = TRUE, $column_title = NULL ): array
	{
		return [
			'title'    => $column_title ?? _x( 'Taxonomy', 'Service: Tablelist: Column Title', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $link ) {

				if ( ! taxonomy_exists( $row->taxonomy ) )
					return Core\HTML::code( $row->taxonomy, FALSE, TRUE );

				return $link
					? Core\Link::get( Core\Text::code( $row->taxonomy ), WordPress\URL::editTaxonomy( $row->taxonomy ), TRUE )
					: Core\HTML::code( $row->taxonomy, FALSE, TRUE );
			}
		];
	}

	public static function columnTermName( ?array $actions = NULL, bool $description = FALSE, array $custom = [], ?string $title = NULL ): array
	{
		return [
			'title'    => $title ?: _x( 'Name', 'Service: Tablelist: Column: Term Name', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $description ) {

				if ( ! $term = WordPress\Term::get( $row ) )
					return gEditorial\Plugin::na( FALSE );

				$html = WordPress\Term::title( $term );

				if ( $description && $term->description )
					$html.= wpautop( WordPress\Strings::prepDescription( $term->description, FALSE, FALSE ), FALSE );

				return $html;
			},
			'actions' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $actions, $custom ) {

				return array_merge( self::getTermRowActions( $row, $actions ), $custom );
			},
		];
	}

	// TODO: check if taxonomy has ui
	// TODO: check if taxonomy is viewable
	public static function getTermRowActions( mixed $row, ?array $actions = NULL ): array
	{
		if ( ! $term = WordPress\Term::get( $row ) )
			return [];

		$list = [];
		$edit = WordPress\Term::edit( $term );

		foreach ( $actions ?? [ 'edit', 'view' ] as $action ) {

			switch ( $action ) {

				case 'edit':

					if ( $edit ) // already checked for cap
						$list['edit'] = Core\HTML::tag( 'a', [
							'href'   => $edit,
							'title'  => $term->term_id,
							'class'  => '-link -row-link -row-link-edit',
							'target' => '_blank',
						], _x( 'Edit', 'Service: Tablelist: Row Action: Term', 'geditorial' ) );

					break;

				case 'view':

					$list['view'] = Core\HTML::tag( 'a', [
						'href'   => WordPress\Term::link( $term ),
						'title'  => urldecode( $term->slug ),
						'class'  => '-link -row-link -row-link-view',
						'target' => '_blank',
					], _x( 'View', 'Service: Tablelist: Row Action: Term', 'geditorial' ) );
			}
		}

		return $list;
	}

	/**
	 * Retrieves column arguments for a term slug data.
	 *
	 * @param bool $linked
	 * @param string $column_title
	 * @param array $extra_arguments
	 * @param string $empty_attribute
	 * @return array
	 */
	public static function columnTermSlug( bool $linked = FALSE, ?string $column_title = NULL, array $extra_arguments = [], ?string $empty_attribute = '' ): array
	{
		return array_merge( [
			'title'    => $column_title ?? _x( 'Slug', 'Service: Tablelist: Column Title', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $linked, $empty_attribute ) {

				if ( empty( $row->slug ) )
					return gEditorial\Helper::htmlEmpty( sprintf( '-empty-%s', $key ), $empty_attribute );

				if ( ! taxonomy_exists( $row->taxonomy ) )
					return Core\HTML::code( urldecode( $row->slug ), FALSE, $row->slug );

				return $linked
					? Core\Link::get( Core\Text::code( urldecode( $row->slug ) ), WordPress\Term::edit( $row ), TRUE )
					: Core\HTML::code( urldecode( $row->slug ), FALSE, $row->slug );
			},
		], $extra_arguments );
	}

	public static function columnTermDesc( ?string $title = NULL, array $extra = [] ): array
	{
		return array_merge( [
			'title'    => $title ?? _x( 'Description', 'Service: Tablelist: Column: Term Desc', 'geditorial' ),
			'class'    => [ 'description', '-description' ],
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				return empty( $row->description )
					? gEditorial\Helper::htmlEmpty()
					: WordPress\Strings::prepDescription( $row->description );
			},
		], $extra );
	}

	public static function columnTermMetaList( ?string $title = NULL, array $extra = [] ): array
	{
		return array_merge( [
			'title'    => $title ?? _x( 'Meta', 'Service: Tablelist: Column: Term Desc', 'geditorial' ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
				if ( ! $meta = WordPress\Term::getMeta( $row ) )
					return gEditorial\Helper::htmlEmpty();

				return Core\HTML::wrap( self::dump( $meta, TRUE, FALSE ), '-debug-wrap' );
			},
		], $extra );
	}

	public static function columnTermMetaDateStart( ?string $metakey = NULL, ?string $calendar = NULL ): array
	{
		return [
			'title'    => _x( 'Date-Start', 'Service: Tablelist: Column: Term Meta Date-Start', 'geditorial' ),
			'class'    => 'datetime',
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $metakey, $calendar ) {

				$html = '';

				if ( $meta = get_term_meta( $row->term_id, $metakey ?? 'datestart', TRUE ) )
					$html = gEditorial\Datetime::prepForDisplay( trim( $meta ), gEditorial\Datetime::dateFormats( 'datetime' ), $calendar );

				return $html ?: gEditorial\Helper::htmlEmpty();
			},
		];
	}

	public static function columnTermMetaDateEnd( ?string $metakey = NULL, ?string $calendar = NULL ): array
	{
		return [
			'title'    => _x( 'Date-End', 'Service: Tablelist: Column: Term Meta Date-Start', 'geditorial' ),
			'class'    => 'datetime',
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $metakey, $calendar ) {

				$html = '';

				if ( $meta = get_term_meta( $row->term_id, $metakey ?? 'dateend', TRUE ) )
					$html = gEditorial\Datetime::prepForDisplay( trim( $meta ), gEditorial\Datetime::dateFormats( 'datetime' ), $calendar );

				return $html ?: gEditorial\Helper::htmlEmpty();
			},
		];
	}

	/**
	 * Retrieves column arguments for a general-type code data.
	 *
	 * @param string $data_key
	 * @param string $column_title
	 * @param array $extra_arguments
	 * @param string $empty_attribute
	 * @return array
	 */
	public static function columnGeneralCode( string $data_key, ?string $column_title = NULL, array $extra_arguments = [], ?string $empty_attribute = '' ): array
	{
		return array_merge( [
			'title'    => $column_title ?? Core\HTML::code( Core\Text::removeFromStart( $data_key, '_' ) ),
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
				use ( $data_key, $empty_attribute ) {

				if ( is_object( $row ) && property_exists( $row, $data_key ) )
					return empty( $row->{$data_key} )
						? gEditorial\Helper::htmlEmpty( sprintf( '-empty-%s', $data_key ), $empty_attribute )
						: Core\HTML::code( $row->{$data_key} );

				if ( is_array( $row ) && array_key_exists( $data_key, $row ) )
					return empty( $row[$data_key] )
						? gEditorial\Helper::htmlEmpty( sprintf( '-empty-%s', $data_key ), $empty_attribute )
						: Core\HTML::code( $row[$data_key] );

				return $value
					? Core\HTML::code( $value )
					: gEditorial\Helper::htmlEmpty( sprintf( '-empty-%s', $key ), $empty_attribute );
			},
		], $extra_arguments );
	}

	/**
	 * Retrieves column arguments for a general-type direction data.
	 *
	 * @param string $column_title
	 * @param array $extra_arguments
	 * @return array
	 */
	public static function columnGeneralDirection( ?string $column_title = NULL, array $extra_arguments = [] ): array
	{
		return array_merge( [
			'title'    => $column_title ?? _x( '<abbr title="Direction">Dir</abbr>', 'Service: Tablelist: Column: Direction', 'geditorial' ),
			'class'    => '-direction-data',
			'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {

				if ( ! is_string( $value ) )
					return $value
						? Icons::rtlMarkup()
						: Icons::ltrMarkup();

				if ( in_array( $value, [ 'rtl', 'right', 'right-to-left' ], TRUE ) )
					return Icons::rtlMarkup();

				if ( in_array( $value, [ 'ltr', 'left', 'left-to-right' ], TRUE ) )
					return Icons::ltrMarkup();

				return Core\HTML::sanitizeDisplay( $value ); // fallback to raw data!
			},
		], $extra_arguments );
	}
}

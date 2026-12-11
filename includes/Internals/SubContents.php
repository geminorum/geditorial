<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait SubContents
{
	use QuantumComments;

	// CAUTION: OVERRIDE
	protected function quantumcomments__filter_prefix(): string
	{
		return 'subcontent';
	}

	// CAUTION: OVERRIDE
	protected function quantumcomments__get_comment_type(): string
	{
		return $this->subcontent_get_comment_type();
	}

	// CAUTION: OVERRIDE
	protected function quantumcomments__get_comment_status(): string
	{
		return $this->subcontent_get_comment_status();
	}

	// CAUTION: OVERRIDE
	protected function quantumcomments__define_fields(): array
	{
		return $this->subcontent_define_fields();
	}

	// CAUTION: OVERRIDE
	protected function quantumcomments__get_data_mapping( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return $this->subcontent_get_data_mapping( $context, $posttype );
	}

	// CAUTION: OVERRIDE
	protected function quantumcomments__get_meta_mapping( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return $this->subcontent_get_meta_mapping( $context, $posttype );
	}

	protected function subcontent_get_strings_for_js( array $extra = [] ): array
	{
		return array_merge( [
			'index'    => _x( '#', 'Internal: Subcontents: JavaScript String: `index`', 'geditorial-admin' ),
			'plus'     => _x( '+', 'Internal: Subcontents: JavaScript String: `plus`', 'geditorial-admin' ),
			'search'   => _x( 'Search', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'actions'  => _x( 'Actions', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'info'     => _x( 'Information', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'insert'   => _x( 'Insert', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'sort'     => _x( 'Sort', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'edit'     => _x( 'Edit', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'moveup'   => _x( 'Move Up', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'movedown' => _x( 'Move Down', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'remove'   => _x( 'Remove', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'loading'  => _x( 'Loading', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'message'  => _x( 'Here you can add, edit and manage the information.', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'edited'   => _x( 'The entry edited successfully.', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'saved'    => _x( 'New entry saved successfully.', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'sorted'   => _x( 'The Sorting saved successfully.', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'invalid'  => _x( 'The entry data are not valid!', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'readonly' => _x( 'The field is in read-only mode!', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			'select'   => _x( 'Select', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),

			/* translators: `%s`: count number */
			'countitems' => _x( '%s items', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),
			/* translators: `%s`: time string */
			'timeago' => _x( '%s ago', 'Internal: Subcontents: JavaScript String', 'geditorial-admin' ),

		], $this->get_strings( 'subcontent', 'js' ), $extra );
	}

	protected function subcontent_get_comment_type(): string
	{
		return $this->constant( 'subcontent_type', $this->key );
	}

	// NOTE: Allows the sub-content types to have Avatar.
	protected function subcontent__enable_comment_avatar()
	{
		$this->quantumcomments__enable_comment_avatar();
	}

	protected function subcontent_is_comment_type( mixed $data_or_comment, ?string $type = NULL ): bool
	{
		return $this->quantumcomments__is_comment_type( $data_or_comment, $type );
	}

	protected function subcontent_get_comment_status(): string
	{
		return $this->constant( 'subcontent_status', 'private' );
	}

	// NOTE: on strings API: `$strings['fields']['subcontent']`
	protected function subcontent_define_fields(): array
	{
		return $this->get_strings( 'subcontent', 'fields' );
	}

	protected function subcontent_get_fields_for_settings(): array
	{
		return Core\Arraay::stripByKeys(
			$this->subcontent_define_fields(),
			$this->subcontent_get_required_fields( 'settings' )
		);
	}

	protected function subcontent_get_types_for_settings(): array
	{
		return Core\Arraay::stripByKeys( Core\Arraay::pluck(
			$this->subcontent_define_type_options( 'settings' ),
			'title',
			'name'
		), [
			'default', // NOTE: always keep the default type option enabled
		] );
	}

	protected function subcontent_define_type_options( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			/***
			/// EXAMPLE
			```
			[
				'name'     => 'default',
				'title'    => _x( 'Default', 'Type Option', 'geditorial-admin' ),
				'icon'     => 'external',
				'logo'     => '',
				'desc'     => '',
			],
			```
			 */
		];
	}

	protected function subcontent_get_type_options( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'type_options',
			$this->subcontent_define_type_options( $context, $posttype ),
			$context,
			$posttype
		);
	}

	protected function subcontent_available_type_options( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		// Tries not to fire the filter hook twice!
		$defined = Core\Arraay::pluck( $this->subcontent_define_type_options( $context, $posttype ), 'name' );
		$enabled = \array_merge( [ 'default' ], $this->get_setting( 'subcontent_types', $defined ) );

		return Core\Arraay::stripByKeys(
			Core\Arraay::reKey( $this->subcontent_get_type_options( $context, $posttype ), 'name' ),
			array_diff( $defined, $enabled ),
		);
	}

	protected function subcontent_list_type_options( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return Core\Arraay::pluck(
			$this->subcontent_available_type_options( $context, $posttype ),
			'title',
			'name'
		);
	}

	protected function subcontent_get_fields( ?string $context = 'display', ?string $settings_key = NULL ): array
	{
		$all        = $this->subcontent_define_fields();
		// `$hidden     = $this->subcontent_get_hidden_fields( $context );`
		// `$unique     = $this->subcontent_get_unique_fields( $context );`
		// `$readonly   = $this->subcontent_get_readonly_fields( $context );`

		// `$searchable = $this->subcontent_get_searchable_fields( $context );`
		// `$selectable = $this->subcontent_get_selectable_fields( $context );`
		// `$importable = $this->subcontent_get_importable_fields( $context );`
		$required   = $this->subcontent_get_required_fields( $context );
		$enabled    = $this->get_setting( $settings_key ?? 'subcontent_fields', array_keys( $all ) );
		$fields     = [];

		foreach ( $all as $field => $label )
			if ( in_array( $field, $required, TRUE ) || in_array( $field, $enabled, TRUE ) )
				$fields[$field] = $label;

		return $this->filters( 'subcontent_fields', $fields, $enabled, $required, $context );
	}

	protected function subcontent_define_searchable_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// `'fullname' => [ 'human', 'department' ],` <---- EXAMPLE
		];
	}

	protected function subcontent_get_searchable_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		$fields = $this->subcontent_define_searchable_fields();

		foreach ( $fields as $field => $targets )
			$fields[$field] = array_filter( (array) $targets, 'post_type_exists' );

		return $this->filters( 'searchable_fields', $fields, $context, $posttype );
	}

	protected function subcontent_define_required_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// 'name' // <---- EXAMPLE
			'label',
		];
	}

	protected function subcontent_get_importable_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'importable_fields',
			$this->subcontent_define_importable_fields( $context, $posttype ),
			$context,
			$posttype
		);
	}

	protected function subcontent_define_importable_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// 'name' => 'type', // <---- EXAMPLE: 'target_key' => 'target_column'
		];
	}

	protected function subcontent_get_required_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'required_fields',
			$this->subcontent_define_required_fields( $context, $posttype ),
			$context,
			$posttype
		);
	}

	protected function subcontent_define_readonly_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// 'name' // <---- EXAMPLE
		];
	}

	protected function subcontent_get_readonly_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'readonly_fields',
			$this->subcontent_define_readonly_fields( $context, $posttype ),
			$context,
			$posttype
		);
	}

	protected function subcontent_define_selectable_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// `'field_key': { option1: 'Option 1', option2: 'Option 2' }` <---- EXAMPLE
		];
	}

	protected function subcontent_get_selectable_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'selectable_fields',
			$this->subcontent_define_selectable_fields( $context, $posttype ),
			$context,
			$posttype
		);
	}

	protected function subcontent_define_hidden_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// 'name' // <---- EXAMPLE
		];
	}

	protected function subcontent_get_hidden_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'hidden_fields',
			Core\Arraay::prepString(
				$this->subcontent_define_hidden_fields( $context, $posttype ), [
				'postid',
				'order',
			] ),
			$context,
			$posttype
		);
	}

	protected function subcontent_define_unique_fields( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// 'identity' // <---- EXAMPLE
		];
	}

	protected function subcontent_get_unique_fields( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return $this->filters( 'unique_fields',
			$this->subcontent_define_unique_fields( $context, $posttype ),
			$context,
			$posttype
		);
	}

	protected function subcontent_get_meta_mapping( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// `'name' => '_metakey',` // <---- EXAMPLE
			'postid' => '_post_ref',
		];
	}

	// NOTE: prevents from meta preparations
	protected function subcontent_get_meta_untouchable( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return [
			// 'data',
			// 'order',
			// 'postid',
		];
	}

	protected function subcontent_base_data_mapping( ?string $context = 'display', ?string $posttype = NULL ): array
	{
		return array_merge( $this->quantumcomments__base_data_mapping(), [
			'comment_content' => 'desc',    // `text`
			'comment_agent'   => 'label',   // `varchar(255)`
			'comment_karma'   => 'order',   // `int(11)` // WTF: must be fixed map!

			'comment_author'       => 'fullname',   // `tinytext`
			'comment_author_url'   => 'phone',      // `varchar(200)`
			'comment_author_email' => 'email',      // `varchar(100)`
			'comment_author_IP'    => 'date',       // `varchar(100)`
		] );
	}

	protected function subcontent_get_data_mapping( ?string $context = NULL, ?string $posttype = NULL ): array
	{
		return $this->subcontent_base_data_mapping( $context, $posttype );
	}

	/**
	 * Prepares sub-content data for display given the context.
	 *
	 * @param array $raw
	 * @param string $context
	 * @param mixed $post
	 * @return array
	 */
	protected function subcontent_get_prepped_data( array $raw, ?string $context = 'display', mixed $post = NULL ): array
	{
		$data        = [];
		$types       = $this->quantumcomments__get_field_types( $context );
		$selectable  = $this->subcontent_get_selectable_fields( $context );
		$untouchable = $this->subcontent_get_meta_untouchable( $context );

		foreach ( $raw as $offset => $row ) {

			$item = [];

			foreach ( $row as $key => $value ) {

				if ( in_array( $key, $untouchable, TRUE )
					|| Core\Text::starts( $key, '_' ) ) {

					$item[$key] = $value;

				} else if ( empty( $value ) || ! trim( $value ) ) {

					if ( 'display' === $context )
						$item[$key] = gEditorial\Helper::htmlEmpty();

					else
						// also passing raw data
						$item[$key] = $item[sprintf( '__%s', $key )] = '';

				} else {

					$raw = $value;

					// also passing raw data
					if ( 'display' !== $context )
						$item[sprintf( '__%s', $key )] = $raw;

					if ( ! empty( $selectable[$key][$value] ) )
						$value = $selectable[$key][$value];

					$item[$key] = $this->prep_meta_row( $value, $key, [
						'type' => array_key_exists( $key, $types ) ? $types[$key] : $key,
					], $raw, $context );
				}
			}

			$data[$offset] = $item;
		}

		return $this->filters( 'prepped_data', $data, $context, $post, $raw, $types );
	}

	// NOTE: use on `importer_init()`
	protected function subcontent__hook_importer_init(): void
	{
		$this->filter_module( 'importer', 'form_posts_table_column', 4, 10, 'subcontent' );
		$this->filter_module( 'importer', 'posts_fields', 2, 10, 'subcontent' );
		$this->filter_module( 'importer', 'posts_prepare', 7, 10, 'subcontent' );
		$this->action_module( 'importer', 'posts_saved', 2, 10, 'subcontent' );
	}

	protected function subcontent_get_importer_fields( ?string $posttype = NULL ): array
	{
		$fields     = [];
		$enabled    = $this->subcontent_get_fields( 'import' );
		$importable = $this->subcontent_get_importable_fields( 'import' );
		$template   = $this->get_string( 'field_title', FALSE, 'importer',
			/* translators: `%s`: field title */
			_x( 'SubContent: %s', 'Internal: Subcontents: Import Title', 'geditorial-admin' )
		);

		foreach ( $enabled as $field => $title )
			if ( array_key_exists( $field, $importable ) )
				$fields[sprintf( '%s__%s', $this->key, $field )] = sprintf( $template, $title );

		return $fields;
	}

	public function importer_form_posts_table_column_subcontent( array $column, string $field, string $key, string $posttype ): array
	{
		if ( ! $this->in_setting_posttypes( $posttype, 'subcontent' ) )
			return $column;

		if ( ! in_array( $field, array_keys( $this->subcontent_get_importer_fields( $posttype ) ) ) )
			return $column;

		$column['title'] = sprintf( '<span title="%s">[%s]</span>',
			_x( 'SubContent Field', 'Internal: Subcontents: Import Column', 'geditorial-admin' ),
			Core\HTML::code( $key )
		);

		return $column;
	}

	public function importer_posts_fields_subcontent( array $fields, string $posttype ): array
	{
		if ( ! $this->in_setting_posttypes( $posttype, 'subcontent' ) )
			return $fields;

		return array_merge( $fields, $this->subcontent_get_importer_fields( $posttype ) );
	}

	public function importer_posts_prepare_subcontent(
		mixed $value,
		string $field,
		?string $header,
		?string $posttype,
		mixed $raw,
		mixed $source_id,
		array $all_taxonomies,
	): mixed {

		if ( ! $this->in_setting_posttypes( $posttype, 'subcontent' ) || empty( $value ) )
			return $value;

		if ( ! in_array( $field, array_keys( $this->subcontent_get_importer_fields( $posttype ) ) ) )
			return $value;

		if ( WordPress\Strings::isEmpty( $value ) )
			return gEditorial\Helper::htmlEmpty();

		$current = Core\Text::stripPrefix( $field, sprintf( '%s__', $this->key ) );

		$this->cache['_subcontent_field_types'] = $this->cache['_subcontent_field_types']
			?? $this->quantumcomments__get_field_types( 'import' );

		return $this->quantumcomments__sanitize_data_value(
			$value,
			array_key_exists( $current, $this->cache['_subcontent_field_types'] )
				? $this->cache['_subcontent_field_types'][$current]
				: $current,
			'import',
		);
	}

	public function importer_posts_saved_subcontent( mixed $post, array $atts = [] ): void
	{
		if ( ! $post || ! $this->in_setting_posttypes( $post->post_type, 'subcontent' ) )
			return;

		$fields = $this->subcontent_get_importer_fields( $post->post_type );
		$title  = WordPress\Post::title( (int) $atts['attach_id'] );

		foreach ( $atts['map'] as $offset => $field ) {

			if ( ! array_key_exists( $field, $fields ) )
				continue;

			if ( WordPress\Strings::isEmpty( $value = $atts['raw'][$offset] ) )
				continue;

			$column  = Core\Text::trim( empty( $atts['headers'][$offset] ) ? $offset : $atts['headers'][$offset] );
			$current = Core\Text::stripPrefix( $field, sprintf( '%s__', $this->key ) );

			if ( FALSE === ( $data = $this->subcontent_do_sanitize_data_from_import( $value, $current, $post, $column, $title ) ) )
				continue;

			if ( FALSE === $this->quantumcomments__insert_data_row( $data, 'import', $post ) )
				$this->log( 'NOTICE', 'SUBCONTENT INSERT DATA FAILED ON POST-ID:'.( $post ? $post->ID : 'UNKNOWN' ) );
		}
	}

	protected function subcontent_do_sanitize_data_from_import(
		mixed $raw,
		string $field,
		mixed $post = FALSE,
		string $column_title = '',
		string $source_title = '',
	): false|array {

		$enabled    = $this->subcontent_get_fields( 'import' );
		$importable = $this->subcontent_get_importable_fields( 'import' );
		$data       = [ $field => $raw ];

		if ( $column_title && array_key_exists( $field, $enabled ) )
			$data[$importable[$field]] = Core\Text::normalizeWhitespace( $column_title );

		if ( $source_title && array_key_exists( 'desc', $enabled ) )
			$data['desc'] = sprintf(
				/* translators: `%s`: source title */
				_x( '[Imported]: %s', 'Internal: Subcontents: Import Desc', 'geditorial-admin' ),
				Core\Text::normalizeWhitespace( $source_title )
			);

		return $this->filters( 'subcontent_sanitize_data_from_import',
			$this->quantumcomments__sanitize_data( $data, 'import' ),
			$field,
			$raw,
			$post,
			$column_title,
			$source_title
		);
	}

	// TODO: `total`: count with HTML markup
	protected function subcontent_restapi_register_routes(): bool
	{
		$namespace = $this->restapi_get_namespace();
		$arguments = [
			'linked' => Services\RestAPI::defineArgument_postid( _x( 'The id of the parent post.', 'Internal: SubContent: Rest Argument', 'geditorial-admin' ) ),
		];

		$read = function ( $request ) {

			if ( ! WordPress\Post::can( (int) $request['linked'], 'read_post' ) )
				return Services\RestAPI::getErrorForbidden();

			if ( ! $this->role_can( 'reports' ) )
				return Services\RestAPI::getErrorForbidden();

			return TRUE;
		};

		$edit = function ( $request ) {

			if ( ! WordPress\Post::can( (int) $request['linked'], 'edit_post' ) )
				return Services\RestAPI::getErrorForbidden();

			if ( ! $this->role_can( 'assign' ) )
				return Services\RestAPI::getErrorForbidden();

			return TRUE;
		};

		register_rest_route( $namespace, '/query/(?P<linked>[\d]+)', [
			[
				'methods'  => \WP_REST_Server::CREATABLE,
				'args'     => $arguments,
				'callback' => function ( $request ) {
					$post = WordPress\Post::get( (int) $request['linked'] );

					if ( FALSE === $this->quantumcomments__insert_data_row( $request->get_json_params(), 'rest', $post ) )
						return Services\RestAPI::getErrorForbidden();

					return rest_ensure_response( $this->quantumcomments__get_data_all( $post, 'rest' ) );
				},
				'permission_callback' => $edit,
			],
			[
				'methods'  => \WP_REST_Server::DELETABLE,
				'args'     => $arguments,
				'callback' => function ( $request ) {
					$post = WordPress\Post::get( (int) $request['linked'] );

					if ( empty( $request['_id'] ) )
						return Services\RestAPI::getErrorArgNotEmpty( '_id' );

					if ( ! $this->quantumcomments__delete_data_row( $request['_id'], $post ) )
						return Services\RestAPI::getErrorForbidden();

					return rest_ensure_response( $this->quantumcomments__get_data_all( $post, 'rest' ) );
				},

				'permission_callback' => $edit,
			],
			[
				'methods'  => \WP_REST_Server::READABLE,
				'args'     => $arguments,
				'callback' => function ( $request ) {
					return rest_ensure_response( $this->quantumcomments__get_data_all( (int) $request['linked'], 'rest' ) );
				},
				'permission_callback' => $read,
			],
		] );

		register_rest_route( $namespace, '/markup/(?P<linked>[\d]+)', [
			[
				'methods'  => \WP_REST_Server::READABLE,
				'args'     => $arguments,
				'callback' => function ( $request ) {
					return rest_ensure_response(
						$this->subcontent_do_provide_markup(
							WordPress\Post::get( (int) $request['linked'] ),
							'restapi'
						)
					);
				},
				'permission_callback' => $read,
			],
		] );

		register_rest_route( $namespace, '/sort/(?P<linked>[\d]+)', [
			[
				'methods'  => \WP_REST_Server::CREATABLE,
				'args'     => $arguments,
				'callback' => function ( $request ) {
					$post = WordPress\Post::get( (int) $request['linked'] );

					if ( FALSE === $this->quantumcomments__update_sort( $request->get_json_params(), $post ) )
						return Services\RestAPI::getErrorForbidden();

					return rest_ensure_response( $this->quantumcomments__get_data_all( $post, 'rest' ) );
				},
				'permission_callback' => $edit,
			],
		] );

		register_rest_route( $namespace, '/summary/(?P<subcontent>[\d]+)', [
			[
				'methods' => \WP_REST_Server::READABLE,
				'args'    => [
					'subcontent' => Services\RestAPI::defineArgument_commentid( _x( 'The id of the subcontent comment.', 'Internal: SubContent: Rest Argument', 'geditorial-admin' ) ),
				],
				'callback' => function ( $request ) {

					if ( FALSE === ( $data = $this->subcontent_do_provide_summary( WordPress\Comment::get( (int) $request['subcontent'] ), 'restapi' ) ) )
						return Services\RestAPI::getErrorSomethingIsWrong();

					return rest_ensure_response( $data );
				},
				'permission_callback' => function ( $request ) {

					if ( ! $subcontent = WordPress\Comment::get( (int) $request['subcontent'] ) )
						return Services\RestAPI::getErrorInvalidData();

					if ( empty( $subcontent->comment_post_ID ) )
						return Services\RestAPI::getErrorSomethingIsWrong();

					if ( ! WordPress\Post::can( (int) $subcontent->comment_post_ID, 'edit_post' ) )
						return Services\RestAPI::getErrorForbidden();

					if ( ! $this->role_can( 'reports' ) )
						return Services\RestAPI::getErrorForbidden();

					return TRUE;
				},
			],
		] );

		return TRUE;
	}

	protected function subcontent_do_provide_summary( object $comment, ?string $context = NULL ): array
	{
		$na     = gEditorial\Plugin::na( FALSE );
		$parent = WordPress\Post::get( (int) $comment->comment_post_ID );
		$item   = $this->quantumcomments__prep_data_from_query( $comment, $context, $parent );
		$data   = apply_filters( $this->hook_base( 'subcontent', 'provide_summary' ), NULL, $item, $parent, $context );
		$author = $datetime = $timeago = '';

		// TODO: override by `Users` module for better profiles
		if ( ! empty( $item['_user'] ) && ( $user = get_user_by( 'id', $item['_user'] ) ) )
			$author = sprintf(
				/* translators: `%s`: user display-name (user email) */
				_x( 'By %s', 'Internal: Subcontents: User Row', 'geditorial-admin' ),
				WordPress\User::getTitleRow( $user )
			);

		if ( ! empty( $item['_date'] ) ) {
			$datetime = gEditorial\Datetime::dateFormat( $item['_date'], $context );
			// `$timeago  = human_time_diff( strtotime( $item['_date'] ) );`
			$timeago  = gEditorial\Datetime::moment( $item['_date'] );
		}

		// NOTE: like `WordPress\Post::summary()`
		$summary = array_merge( [
			'title'       => $na,
			'link'        => FALSE,
			'image'       => FALSE,
			'author'      => $author,
			'timeago'     => $timeago,
			'datetime'    => $datetime,
			'description' => '',

			// preserve the originals
			'comment_author'   => $author,
			'comment_datetime' => $datetime,
			'comment_timeago'  => $timeago,
		], $data ?? [] );

		return $this->filters( 'provide_summary', $summary, $parent, $item, $context );
	}

	protected function subcontent_do_provide_markup( mixed $parent, ?string $context = NULL ): array
	{
		$markup = [];

		$markup['html'] = $this->subcontent_do_main_shortcode( [
			'id'      => $parent,
			'context' => 'restapi',
			'wrap'    => FALSE,
		], $this->get_notice_for_empty( $context ) );

		return $this->filters( 'provide_markup', $markup, $parent, $context );
	}

	protected function subcontent_do_main_shortcode( 
		null|string|array $atts    = [],
		?string           $content = NULL,
		string            $tag     = '',
	): mixed {

		// NOTE: falls back into name-space
		$constant = $this->constant( 'main_shortcode', $this->constant( 'restapi_namespace' ) );

		$args = WordPress\ShortCode::attributes( [
			'id'      => get_queried_object_id(),
			'fields'  => NULL,
			'context' => NULL,
			'wrap'    => TRUE,
			'class'   => '',
			'before'  => '',
			'after'   => '',
		], $atts, $tag ?: $constant );

		if ( FALSE === $args['context'] )
			return NULL;

		if ( ! $post = WordPress\Post::get( $args['id'] ) )
			return $content;

		if ( ! $data = $this->quantumcomments__get_data_all( $post, $args['context'] ?? 'display' ) )
			return $content;

		$args['fields'] ??= $this->subcontent_get_fields( $args['context'] );
		$data           = $this->subcontent_get_prepped_data( $data, $args['context'], $post );

		return gEditorial\ShortCode::wrap(
			Core\HTML::tableSimple( $data, $args['fields'], FALSE ),
			$constant,
			$args,
		);
	}

	protected function subcontent_hook__post_tabs( ?int $priority = NULL ): bool
	{
		if ( ! $this->get_setting( 'tabs_support', TRUE ) )
			return FALSE;

		if ( ! gEditorial()->enabled( 'tabs' ) )
			return FALSE;

		return add_filter( $this->hook_base( 'tabs', 'builtins_tabs' ),
			function ( $tabs, $posttype ) use ( $priority ) {

				if ( $this->in_setting_posttypes( $posttype, 'subcontent' ) )
					$tabs[] = [

						'name'  => $this->hook( 'subcontent', $posttype ),
						'title' => $this->get_setting_fallback( 'tab_title', $this->get_string( 'tab_title', $posttype, 'frontend', $this->module->title ) ),

						'viewable' => function ( $post ) {
							return (bool) $this->quantumcomments__get_data_count( $post, 'tabs' );
						},

						'callback' => function ( $post ) {
							echo $this->main_shortcode( [ // NOTE: allows for module override
								'id'      => $post,
								'context' => 'tabs',
								'wrap'    => FALSE,
								'title'   => FALSE,
							], $this->get_notice_for_empty( 'tabs' ) );
						},

						'priority' => $this->get_setting( 'tab_priority', 80 ),
					];

				return $tabs;
			}, 10, 2 );
	}

	/**
	 * Appends the table summary of sub-contents for current supported.
	 * @example `$this->filter_module( 'tabloid', 'post_summaries', 4, 40, 'subcontent' );`
	 *
	 * @param array $list
	 * @param array $data
	 * @param object $post
	 * @param string $context
	 * @return array
	 */
	public function tabloid_post_summaries_subcontent( array $list, array $data, object $post, ?string $context ): array
	{
		if ( $this->in_setting_posttypes( $post->post_type, 'subcontent' ) && $this->role_can( 'reports' ) )
			$list[] = [
				'key'     => $this->key,
				'class'   => '-table-summary',
				'title'   => $this->get_string( 'supportedbox_title', $post->post_type, 'metabox', '' ),
				'content' => $this->subcontent_do_main_shortcode( [
					'id'      => $post,
					'context' => $context,
					'wrap'    => FALSE,
				] ),
			];

		return $list;
	}

	protected function subcontent__do_render_iframe(
		?string $assign_template  = NULL,
		?string $reports_template = NULL,
		?string $context          = NULL,
		?string $target           = NULL,
		?string $custom_app       = NULL,
	): bool {

		$context ??= 'subcontent';
		$target  ??= 'mainapp';

		if ( ! $post = self::req( 'linked' ) )
			return gEditorial\Info::renderNoPostsAvailable();

		if ( ! $post = WordPress\Post::get( $post ) )
			return gEditorial\Info::renderNoPostsAvailable();

		if ( $this->role_can_post( $post, 'assign' ) ) {

			gEditorial\Settings::wrapOpen(
				$this->key,
				$context,
				$this->strings_misc_title_via_post(
					$context,
					'mainapp',
					$post,
					$assign_template,
				),
			);

				gEditorial\Scripts::renderAppMounter( $custom_app ?? 'subcontent-grid', $this->key );
				gEditorial\Scripts::noScriptMessage();

			gEditorial\Settings::wrapClose( FALSE, $context );

		} else if ( $this->role_can_post( $post, 'reports' ) ) {

			gEditorial\Settings::wrapOpen(
				$this->key,
				$context,
				$this->strings_misc_title_via_post(
					$context,
					'shortcode',
					$post,
					$reports_template,
				),
			);

				echo $this->subcontent_do_main_shortcode( [
					'id'      => $post,
					'context' => $context,
					'class'   => '-table-content',
				], $this->get_notice_for_empty( $context ) );

			gEditorial\Settings::wrapClose( FALSE, $context );

		} else {

			gEditorial\Settings::wrapOpen( $this->key, $context, gEditorial\Plugin::denied( FALSE ) );
				Core\HTML::dieMessage( $this->get_notice_for_noaccess() );
			gEditorial\Settings::wrapClose( FALSE, $context );
		}

		return TRUE;
	}

	protected function subcontent_do_enqueue_app( array $atts = [], ?string $custom_app = NULL ): false|string
	{
		$args = self::parsed( [
			'app'        => $custom_app ?? 'subcontent-grid',
			'asset'      => is_null( $custom_app ) ? '_subcontent' : NULL,
			'can'        => 'assign',
			'linked'     => NULL,
			'searchable' => NULL,
			'selectable' => NULL,
			'required'   => NULL,
			'readonly'   => NULL,
			'frozen'     => NULL, // FIXME: add full support
			'context'    => 'edit',
			'strings'    => [],
		], $atts );

		if ( ! $linked = $args['linked'] ?? self::req( 'linked', FALSE ) )
			return FALSE;

		if ( ! $post = WordPress\Post::get( (int) $linked ) )
			return FALSE;

		if ( ! $this->role_can_post( $post, $args['can'] ) )
			return FALSE;

		$asset = [
			'strings' => $this->subcontent_get_strings_for_js( $args['strings'] ),
			'fields'  => $this->subcontent_get_fields( $args['context'] ),
			'linked'  => [
				'id'    => $post->ID,
				'text'  => WordPress\Post::title( $post ),
				'extra' => Services\SearchSelect::getExtraForPost( $post, [ 'context' => 'subcontent' ] ),
				'image' => Services\SearchSelect::getImageForPost( $post, [ 'context' => 'subcontent' ] ),
			],
			'config' => [
				'linked'       => $post->ID,
				'searchselect' => Services\SearchSelect::namespace(),
				'searchable'   => $args['searchable'] ?? $this->subcontent_get_searchable_fields( $args['context'] ),
				'selectable'   => $args['selectable'] ?? $this->subcontent_get_selectable_fields( $args['context'] ),
				'required'     => $args['required'] ?? $this->subcontent_get_required_fields( $args['context'] ),
				'readonly'     => $args['readonly'] ?? $this->subcontent_get_readonly_fields( $args['context'] ),
				'hidden'       => $this->subcontent_get_hidden_fields( $args['context'] ),
				'unique'       => $this->subcontent_get_unique_fields( $args['context'] ),
				'frozen'       => $args['frozen'] ?? $this->get_setting( 'subcontent_frozen', FALSE ),
			],
		];

		return $this->enqueue_asset_js( $asset, FALSE, [
			gEditorial\Scripts::enqueueApp( $args['app'] )
		], $args['asset'] );
	}

	protected function subcontent_do_enqueue_asset_js( object $screen ): bool|string
	{
		if ( ! $this->role_can( 'assign' ) )
			return FALSE;

		gEditorial\Scripts::enqueueColorBox();

		// return $this->enqueue_asset_js( [], $screen, [
		// 	'jquery',
		// 	'wp-api-request',
		// 	gEditorial\Scripts::enqueueColorBox(),
		// ] );

		return TRUE;
	}

	protected function subcontent_render_metabox_data_grid( mixed $post, ?string $context = NULL ): void
	{
		echo $this->wrap( $this->subcontent_do_main_shortcode( [
			'id'      => $post,
			'context' => $context,
			'wrap'    => FALSE,
		], $this->get_notice_for_empty( $context ) ), '', TRUE, $this->classs( 'data-grid' ) );
	}

	protected function tweaks_column_row_subcontent( object $post, string $before = '', string $after = '', ?string $module_name = NULL ): void
	{
		$thrift = $this->is_thrift_mode();

		printf( $before, $this->classs( 'subcontent' ) );

			if ( ! $thrift )
				echo $this->get_column_icon(
					$this->get_module_url( NULL, NULL, [ 'id' => $post->ID ] ),
					NULL,
					$this->module->title,
					$post->post_type
				);

			echo $this->framepage_get_mainlink_for_post( $post, [
				'context'      => 'columnrow',
				'link_context' => 'subcontent',
				'text'         => $thrift ? '%1$s' : NULL,
			] );

			if ( ! $thrift && ( $count = $this->quantumcomments__get_data_count( $post ) ) )
				printf( ' <span class="count -counted">(%s)</span>', $this->nooped_count( 'row', $count ) );

		echo $after;
	}

	protected function rowaction_get_mainlink_for_post_subcontent( mixed $post ): false|string
	{
		if ( ! $this->role_can_post( $post, [ 'reports', 'assign' ] ) )
			return FALSE;

		return $this->framepage_get_mainlink_for_post( $post, [
			'context'      => 'rowaction',
			'link_context' => 'subcontent',
		] );
	}

	protected function subcontent_do_render_supportedbox_content( object $post, string $context ): void
	{
		$this->subcontent_render_metabox_data_grid( $post, $context );

		if ( $this->role_can_post( $post, 'assign' ) )
			echo Core\HTML::wrap( $this->framepage_get_mainlink_for_post( $post, [
				'context'      => 'mainbutton',
				'link_context' => 'subcontent',
				'target'       => 'grid',
				'route'        => $this->restapi_get_route( 'markup', $post->ID ),
				'pot'          => '#'.$this->classs( 'data-grid' ),
				'refresh'      => 'html',
				'compact'      => FALSE,
			] ), 'field-wrap -buttons' );

		else
			echo $this->get_notice_for_noaccess();
	}

	public function audit_auto_audit_save_post_subcontent( array $terms, object $post, string $taxonomy, array $currents, bool $update ): array
	{
		if ( ! $this->in_setting_posttypes( $post->post_type, 'subcontent' ) )
			return $terms;

		// avoid confusions!
		if ( ! $term = $this->constant( 'term_empty_subcontent_data' ) )
			return $terms;

		if ( $exists = term_exists( $term, $taxonomy ) ) {

			if ( $this->quantumcomments__get_data_count( $post ) )
				$terms = Core\Arraay::stripByValue( $terms, $exists['term_id'] );

			else
				$terms[] = $exists['term_id'];
		}

		return $terms;
	}

	public function subcontent_data_summary( array $atts = [], mixed $post = NULL ): bool|string
	{
		$args = $this->filters( 'data_summary_args', self::parsed( [
			'id'       => $post,
			'fields'   => NULL,
			'context'  => NULL,
			'template' => NULL,
			'default'  => FALSE,   // DEPRECATED
			'onerror'  => FALSE,
			'fallback' => '',
			'before'   => '',
			'after'    => '',
			'echo'     => TRUE,
			'render'   => NULL,
		], $atts ), $post );

		if ( ! $post = WordPress\Post::get( $args['id'] ) )
			return self::errored( $args['onerror'], 'post_not_exists' );

		if ( ! $data = $this->quantumcomments__get_data_all( $post, $args['context'] ?? 'summary' ) )
			return self::errored( $args['onerror'], 'post_data_is_empty' );

		if ( ! $data = $this->subcontent_get_prepped_data( $data, $args['context'] ?? 'summary' ) )
			return self::errored( $args['onerror'], 'data_summary_is_empty' );

		if ( ! method_exists( $this, 'viewengine__render' ) )
			return self::errored( $args['onerror'], 'view_engine_not_available' );

		if ( ! $view = $this->viewengine__view_by_template( $args['template'] ?? 'data-summary', 'subcontent' ) )
			return self::errored( $args['onerror'], 'view_template_not_available' );

		if ( ! $html = $this->viewengine__render( $view, [ 'data' => $data ], FALSE ) )
			$html = $args['fallback'];

		if ( $html )
			$html = $args['before'].$html.$args['after'];

		if ( ! $args['echo'] )
			return $html;

		echo $html;
		return TRUE;
	}

	// NOTE: mocking the `Tablelist::getPosts()`
	protected function subcontent_get_data_with_pagination(
		array $atts = [],
		array $extra = [],
		mixed $parent = FALSE,
		?string $context = NULL,
		?int $perpage = 25,
	): array {

		$prefix = $this->quantumcomments__filter_prefix();
		$post   = WordPress\Post::get( $parent );
		$limit  = self::limit( $perpage );
		$paged  = self::paged();

		$args = [
			'offset'  => ( $paged - 1 ) * $limit,
			'number'  => $limit,
			'orderby' => self::orderby( 'comment_date' ),
			'order'   => self::order( 'DESC' ),

			'post_id'   => $post ? $post->ID : 0,
			'post_type' => 'any', // `$parent->post_type,`
			'status'    => 'any', // `$this->subcontent_get_comment_status(),`
			'type'      => $this->subcontent_get_comment_type(),
			'fields'    => '', // 'ids', // empty for all

			'update_comment_meta_cache' => TRUE,
			'update_comment_post_cache' => FALSE,
			'no_found_rows'             => FALSE, // for pagination
		];

		if ( ! empty( $_REQUEST['s'] ) )
			$args['search'] = $extra['s'] = $_REQUEST['s'];

		if ( ! empty( $_REQUEST['id'] ) )
			$args['post__in'] = explode( ',', maybe_unserialize( $_REQUEST['id'] ) );

		if ( ! empty( $_REQUEST['type'] ) )
			$args['post_type'] = $extra['type'] = $_REQUEST['type'];

		$query = new \WP_Comment_Query;

		// @hook: `geditorial_{$module}_{$prefix}_pre_data_pagination`
		$items = $this->filters( self::und( $prefix, 'pre_data_pagination' ),
			$query->query( array_merge( $args, $atts ) ),
			$context,
			$post,
			$args,
		);

		$pagination             = Core\HTML::tablePagination( $query->found_comments, $query->max_num_pages, $limit, $paged, $extra );
		$pagination['orderby']  = $args['orderby'];
		$pagination['order']    = $args['order'];

		return [ $items, $pagination ];
	}

	protected function subcontent_reports_render_table(
		?string $uri = NULL,
		?string $sub = NULL,
		?string $context = NULL,
		?string $title = NULL,
	): bool {

		if ( ! $this->cuc( $context ) )
			return FALSE;

		$query   = [];
		$context ??= 'reports';

		list( $items, $pagination ) = $this->subcontent_get_data_with_pagination( $query, [], FALSE, $context, $this->get_sub_limit_option( $sub, $context ) );

		$pagination['before'][] = Services\Tablelist::filterSearch();
		$pagination['actions']  = $this->filters( 'subcontent_reports_bulk_action_list', [
			'check_empty_fields'    => _x( 'Check Empty Fields', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
			'convert_legacy_fields' => _x( 'Convert Legacy Fields', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
			'sanitize_fields'       => _x( 'Sanitize Fields', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
			'remove_dupliactes'     => _x( 'Remove Duplicate Rows', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
			'empty_label_field'     => _x( 'Empty Label Fields', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
			'empty_desc_field'      => _x( 'Empty Description Fields', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
			'delete_rows'           => _x( 'Delete Rows', 'Internal: Subcontents: Table Action', 'geditorial-admin' ),
		], $context );

		$data   = $this->quantumcomments__get_data_mapped( $items, $context );
		$data   = $this->subcontent_get_prepped_data( $data, $context, FALSE );
		$fields = $this->subcontent_get_fields( $context );
		$custom = []; // WTF?!

		$columns = [
			'_cb'     => '_id',
			'_object' => [
				'title'    => _x( 'Parent Post', 'Internal: Subcontents: Column', 'geditorial-admin' ),
				'callback' => static function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {

					if ( $value && ( $parent = WordPress\Post::title( (int) $value, FALSE ) ) )
						return $parent;

					return gEditorial\Helper::getPostTitleRow( $row, 'edit' );
				},
				'actions' => function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args )
					use ( $custom ) {

					if ( ! $post = WordPress\Post::get( (int) $value ) )
						return [];

					if ( $row_action = $this->rowaction_get_mainlink_for_post_subcontent( $post ) )
						$custom['subcontent'] = $row_action;

					return array_merge(
						Services\Tablelist::getPostRowActions( $post->ID, NULL ),
						$custom,
					);
				},
			],
		];

		gEditorial\Scripts::enqueueColorBox();

		return Core\HTML::tableList( array_merge( $columns, $fields ), $data, [
			'navigation' => 'before',
			'search'     => 'before',
			'title'      => Core\HTML::tag( 'h3', $title ?? _x( 'Overview of Sub-contents', 'Internal: Subcontents: Header', 'geditorial-admin' ) ),
			'empty'      => $this->get_string( 'empty', $context, 'notices', gEditorial\Plugin::noinfo( FALSE ) ),
			'row_class' => [ $this, 'subcontent_reports_tablelist_row_class' ],
			'pagination' => $pagination,
			'extra'      => [
				'na'      => gEditorial()->na(),
				'fields'  => $fields,
				'context' => $context,
			],
		] );
	}

	// NOTE: DEFAULT CALLBACK: for additional checks on the row
	public function subcontent_reports_tablelist_row_class( array $row_class, array|object $row, int|string $index, array $args ): array
	{
		return $row_class;
	}

	protected function subcontent_get_first_row_field(
		mixed   $post,
		string  $field,
		?string $context  = NULL,
		?string $fallback = NULL,
	): ?string {

		$extra = [
			'number' => 1,
		];

		if ( ! $data = $this->quantumcomments__get_data_all( $post, $context, TRUE, $extra ) )
			return $fallback;

		return empty( $data[0][$field] )
			? $fallback
			: $data[0][$field];
	}
}

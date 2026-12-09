<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait PostTypeFields
{
	/**
	 * Retrieves a registered field for a post-type.
	 *
	 * @param null|false|string $field_key
	 * @param null|false|string $posttype
	 * @return false|array
	 */
	public function get_posttype_field_args( null|false|string $field_key, null|false|string $posttype ): false|array
	{
		if ( ! $posttype || ! $field_key )
			return FALSE;

		$fields = $this->get_posttype_fields( $posttype );
		$field  = array_key_exists( $field_key, $fields )
			? $fields[$field_key]
			: FALSE;

		return $this->filters( 'posttype_field_args', $field, $field_key, $posttype, $fields );
	}

	/**
	 * Retrieves the export title for given field key.
	 *
	 * @param null|false|string $field_key
	 * @param null|false|string $posttype
	 * @return false|array
	 */
	public function get_posttype_field_export_title( null|false|string $field_key, null|false|string $posttype ): false|string
	{
		if ( ! $field = $this->get_posttype_field_args( $field_key, $posttype ) )
			return $field;

		if ( ! empty( $field['export_title'] ) ) {

			$export_title = $field['export_title'];

		} else if ( ! empty( $field['data_unit'] ) ) {

			$unit_info    = gEditorial\Info::getUnit( $field['data_unit'], '' );
			$export_title = Core\Text::trim( sprintf( '%s (%s)', $field['title'], $unit_info[0] ) );

		} else if ( ! empty( $field['title'] ) ) {

			$export_title = $field['title'];

		} else {

			$export_title = $field_key;
		}

		return $this->filters( 'posttype_field_export_title', $export_title, $field_key, $field );
	}

	/**
	 * Retrieves the supported post-types for given field key.
	 *
	 * @param string $field_key
	 * @return array
	 */
	public function get_posttype_field_supported( string $field_key ): array
	{
		global $gEditorialPostTypeFields;

		$supported = [];

		if ( $field_key && ! empty( $gEditorialPostTypeFields[$this->key] ) )
			foreach ( $gEditorialPostTypeFields[$this->key] as $posttype => $list )
				if ( array_key_exists( $field_key, $list ) )
					$supported[] = $posttype;

		return $this->filters( 'posttype_field_supported', $supported, $field_key );
	}

	/**
	 * Retrieves the registered fields for a post-type.
	 *
	 * @param null|false|string $posttype
	 * @param array $filter
	 * @param string $operator
	 * @return array
	 */
	public function get_posttype_fields( null|false|string $posttype, array $filter = [], string $operator = 'AND' ): array
	{
		global $gEditorialPostTypeFields;

		if ( ! $posttype )
			return [];

		if ( ! isset( $gEditorialPostTypeFields[$this->key][$posttype] ) ) {

			$all     = $this->posttype_fields_all( $posttype );
			$enabled = $this->posttype_fields( $posttype );
			$fields  = $this->posttypefields_init_for_posttype( $posttype, $all, $enabled );

			$gEditorialPostTypeFields[$this->key][$posttype] = $fields;
		}

		if ( empty( $filter ) )
			return $gEditorialPostTypeFields[$this->key][$posttype];

		return Core\Arraay::filter( $gEditorialPostTypeFields[$this->key][$posttype], $filter, $operator );
	}

	protected function posttypefields_prep_field_args( string $field, string $posttype, string|array $arguments = [] ): array
	{
		$args = is_array( $arguments ) ? $arguments : [ 'name' => $arguments ];

		if ( ! array_key_exists( 'type', $args ) )
			$args['type'] = 'text';

		if ( ! array_key_exists( 'data_cast', $args ) ) {

			// FIXME: finalize the naming!

			/**
			 * The PHP casting operators are:
			 * - (string) - Converts to data type String.
			 * - (int) - Converts to data type Integer.
			 * - (float) - Converts to data type Float.
			 * - (bool) - Converts to data type Boolean.
			 * - (array) - Converts to data type Array.
			 * - (object) - Converts to data type Object.
			 * - (unset) - Deprecated. Converts to data type NULL.
			 */

			switch ( $args['type'] ) {

				case 'day':
				case 'hour':
				case 'person':
				case 'number': $args['data_cast'] = 'number'; break;

				default: $args['data_cast'] = 'string'; break;
			}
		}

		if ( ! array_key_exists( 'context', $args ) ) {

			if ( in_array( $args['type'], [
				'postbox_legacy',
				'title_before',
				'title_after',
				'title_link',
			], TRUE ) )
				$args['context'] = 'nobox'; // OLD: 'raw'

			else if ( in_array( $args['type'], [
				'postbox_html',
				'postbox_tiny',
			], TRUE ) )
				$args['context'] = 'lonebox'; // OLD: 'lone'
		}

		if ( ! array_key_exists( 'default', $args ) ) {

			if ( in_array( $args['type'], [ 'array' ] ) || ! empty( $args['repeat'] ) )
				$args['default'] = [];

			else if ( in_array( $args['type'], [
				'number',
				'integer',
				'float',
				'gram',
				'millimetre',
				'kilogram',
				'centimetre',
				'metre',
				'kilometre',
				'hectare',
				'km_per_hour',
				'day',
				'hour',
				'member',
				'person',
				// 'price', // must be `string`
			], TRUE ) )
				$args['default'] = 0;

			else
				$args['default'] = '';
		}

		if ( ! array_key_exists( 'ltr', $args ) ) {

			if ( in_array( $args['type'], [
				'title_link',
				'link',
				'social',
				'code',
				'context',
				'slug',
				'hook',
				'color',
				'phone',
				'mobile',
				'contact',
				'identity',
				'iban',
				'bankcard',
				'isbn',
				'vin',
				'plate',
				'year',
				'date',
				'datetime',
				'distance',
				'duration',
				'area',
			], TRUE ) )
				$args['ltr'] = TRUE;
		}

		if ( ! array_key_exists( 'data_length', $args ) ) {

			if ( in_array( $args['type'], [ 'date', 'identity' ], TRUE ) )
				$args['data_length'] = 10;

			else if ( in_array( $args['type'], [ 'bankcard' ], TRUE ) )
				$args['data_length'] = 16;

			else if ( in_array( $args['type'], [ 'phone', 'mobile' ], TRUE ) )
				$args['data_length'] = 13;

			else if ( in_array( $args['type'], [ 'iban' ], TRUE ) )
				$args['data_length'] = 26;

			else if ( in_array( $args['type'], [
				'gram',
				'millimetre',
				'kilogram',
				'centimetre',
				'metre',
				'kilometre',
				'hectare',
				'km_per_hour',
				'european_shoe',
				'international_shirt',
				'international_pants',
				'day',
				'hour',
				'member',
				'person',
			], TRUE ) )
				$args['data_length'] = 4;
		}

		if ( ! array_key_exists( 'exclude', $args ) )
			$args['exclude'] = in_array( $args['type'], [ 'parent_post' ] ) ? NULL : FALSE;

		if ( ! array_key_exists( 'quickedit', $args ) )
			$args['quickedit'] = in_array( $args['type'], [
				'title_before',
				'title_after',
				'title_link',
			], TRUE );

		if ( ! array_key_exists( 'bulkedit', $args ) ) {

			if ( in_array( $args['type'], [
				'title_before',
				'title_after',
				'title_link',
				'isbn',
				'iban',
				'bankcard',
				'identity',
				'postcode',
				'email',
				'contact',
				'phone',
				'mobile',
			], TRUE ) )
				$args['bulkedit'] = FALSE;
		}

		if ( array_key_exists( 'autocomplete', $args ) && FALSE === $args['autocomplete'] )
			$args['autocomplete'] = 'off';

		if ( ! isset( $args['icon'] ) )
			$args['icon'] = Services\PostTypeFields::getFieldIcon( $field, $args, $posttype );

		return $args;
	}

	/**
	 * Initiates the registered fields for a post-type.
	 * NOTE: static contexts: `nobox`, `lonebox`, `mainbox`
	 * NOTE: dynamic contexts: `listbox_{$posttype}`, `pairedbox_{$posttype}`, `pairedbox_{$module}`
	 *
	 * @param string $posttype
	 * @param array $all
	 * @param array $enabled
	 * @return array
	 */
	public function posttypefields_init_for_posttype( string $posttype, $all, $enabled )
	{
		$fields = [];

		foreach ( $enabled as $i => $field ) {

			$args = $this->posttypefields_prep_field_args( $field, $posttype, $all[$field] ?? [] );

			$fields[$field] = self::parsed( [
				'type'        => 'text',
				'name'        => $field,
				'rest'        => $field, // `FALSE` to disable
				'title'       => $this->get_string( $field, $posttype, 'titles', $field ),
				'description' => $this->get_string( $field, $posttype, 'descriptions' ),

				'access_view'   => NULL,   // @SEE: `$this->access_posttype_field()`
				'access_edit'   => NULL,   // @SEE: `$this->access_posttype_field()`
				'access_export' => NULL,   // @SEE: `$this->access_posttype_field()`

				'metakey'     => $this->get_postmeta_key( $field ), // for referencing
				'sanitize'    => NULL, // callback
				'empty'       => NULL, // callback // `NULL` for default / `FALSE` for disable
				'prep'        => NULL, // callback
				'pattern'     => NULL, // HTML input pattern
				'default'     => NULL, // currently only on rest
				'datatype'    => NULL, // `DataType` Class
				'icon'        => 'smiley',
				'context'     => 'mainbox', // OLD: 'main'
				'quickedit'   => FALSE,
				'bulkedit'    => NULL, // NULL to fallback to `quickedit`

				'ortho'     => NULL,   // FIXME: implement this!
				'validator' => NULL,   // FIXME: implement this!

				// `'column' => NULL,` // FIXME: implement this!
				// `'emoji'  => NULL,` // FIXME: implement this!

				'import'         => TRUE,    // FALSE to hide on imports
				'import_ignored' => FALSE,   // TRUE to make duplicate one that will be ignored on import
				'export_title'   => NULL,    // The export column title
				'data_cast'      => NULL,    // The root data type for fallbacks
				'data_unit'      => NULL,    // The unit which in the data is stored
				'data_length'    => NULL,    // Typical length of the data
				'autocomplete'   => 'off',   // `NULL` to drop the attribute
				// 'discovery'      => FALSE,   // REGEX string or callback array // FIXME: implement this!
				// 'fields_class'   => NULL,    // Additional field CSS class for the input. // FIXME: implement this!
				// 'fields_type'    => NULL,    // Additional field type attribute for the input. // FIXME: implement this!

				'values'     => $this->get_strings( $field, 'values', $this->get_strings( $args['type'], 'values', [] ) ),
				'none_title' => $this->get_string( $field, $posttype, 'none', $this->get_string( $args['type'], $posttype, 'none', NULL ) ),
				'none_value' => '',

				'repeat'   => FALSE,
				'ltr'      => FALSE,
				'taxonomy' => FALSE,
				'posttype' => NULL,    // `NULL` means same as the post / `FALSE` disable
				'exclude'  => FALSE,   // `NULL` means parent post
				'role'     => FALSE,

				'group' => 'general',
				'order' => 1000 + $i,
			], $args );

			$this->actions( self::und( 'init', 'posttype_field', $field ),
				$fields[$field],
				$field,
				$posttype
			);
		}

		return Core\Arraay::multiSort( $fields, [
			'group' => SORT_ASC,
			'order' => SORT_ASC,
		] );
	}

	/**
	 * Checks for accessing a post-type field.
	 *
	 * `$arg` `TRUE`/`FALSE` for public/private
	 * `$arg` `NULL` for post-type `read`/`edit_post` capability check
	 * `$arg` String for strait capability check
	 *
	 * @param null|false|array $field
	 * @param mixed $post
	 * @param string $context
	 * @param null|int $user_id
	 * @return bool
	 */
	public function access_posttype_field( null|false|array $field, mixed $post = NULL, ?string $context = 'view', ?int $user_id = NULL ): bool
	{
		if ( ! $field )
			return FALSE; // no field, no access!

		$context = in_array( $context, [ 'view', 'edit', 'export' ], TRUE ) ? $context : 'view';
		$access  = $original = array_key_exists( 'access_'.$context, $field )
			? $field['access_'.$context] : NULL;

		if ( TRUE !== $access && FALSE !== $access ) {

			if ( is_null( $user_id ) )
				$user_id = get_current_user_id();

			if ( ! is_null( $access ) ) {

				if ( in_array( $access, [ 'edit_post', 'read_post', 'delete_post' ], TRUE ) ) {

					if ( $post = WordPress\Post::get( $post ) ) {

						$access = user_can( $user_id, $access, $post->ID );

					} else {

						// no post, no access!
						$access = FALSE;
					}

				} else {

					$access = user_can( $user_id, $access );
				}

			} else if ( $post = WordPress\Post::get( $post ) ) {

				if ( WordPress\SwitchSite::is()
					|| NULL === WordPress\PostType::object( $post ) ) {

					/**
					 * Falls back to `post` if post-type is not registered.
					 */

					$access = in_array( $context, [ 'edit' ], TRUE )
						? WordPress\PostType::can( 'post', 'edit_posts', $user_id )
						: WordPress\PostType::viewable( 'post' );
						// @SEE: https://core.trac.wordpress.org/ticket/50123
						// : WordPress\PostType::can( 'post', 'read', $user_id );

				} else if ( 0 == $post->ID && 'draft' === $post->post_status ) {

					/**
					 * `$post` is an empty `WP_Post` object.
					 */

					$access = in_array( $context, [ 'edit' ], TRUE )
						? WordPress\PostType::can( $post->post_type, 'create_posts', $user_id )
						: WordPress\PostType::viewable( $post->post_type );

				} else {

					/**
					 * This is cap check fallback to the parent post
					 * each field is go through this check individually
					 * so no need to check for `edit_post_meta` for the field:
					 * `user_can( $user_id, 'edit_post_meta', $post->ID, $metakey )`
					 * @REF: `register_auth_callback_posttypefields()`
					 */

					$access = in_array( $context, [ 'edit' ], TRUE )
						? WordPress\Post::can( $post, 'edit_post', $user_id )
						: WordPress\Post::viewable( $post );
						// @SEE: https://core.trac.wordpress.org/ticket/50123
						// : WordPress\Post::can( $post, 'read_post', $user_id );
				}

			} else {

				// no post, no access!
				$access = FALSE;
			}
		}

		return $this->filters( 'access_posttype_field', $access, $field, $post, $context, $user_id, $original );
	}

	/**
	 * Sanitizes given data for a post-type field.
	 *
	 * @param mixed $data
	 * @param array $field
	 * @param mixed $post
	 * @return mixed $sanitized
	 */
	public function sanitize_posttype_field( mixed $data, array $field, mixed $post = FALSE ): mixed
	{
		if ( ! empty( $field['sanitize'] ) && is_callable( $field['sanitize'] ) )
			return $this->filters( 'sanitize_posttype_field',
				call_user_func_array( $field['sanitize'], [
					$data,
					$field,
					$post,
				] ),
				$field,
				$post,
				$data,
			);

		$sanitized = $data;

		// TODO: support for shorthand chars like `+`/`~`/`?` in date types to fill with today/now

		switch ( $field['type'] ) {

			case 'post':
			case 'attachment':
			case 'parent_post':

				if ( ! empty( $data ) && ( $object = WordPress\Post::get( (int) $data ) ) )
					$sanitized = $object->ID;

				else
					$sanitized = FALSE;

				break;

			case 'posts':
			case 'attachments':

				$sanitized = Core\Arraay::prepNumeral( $data );
				// $sanitized = array_filter( $sanitized, 'get_post' );

				if ( empty( $sanitized ) )
					$sanitized = FALSE;

				break;

			case 'user':

				if ( ! empty( $data ) && ( $object = get_user_by( 'id', (int) $data ) ) )
					$sanitized = $object->ID;

				else
					$sanitized = FALSE;

				break;

			case 'term':

				// TODO: use `WordPress\Term::get( $data, $field['taxonomy'] )`
				$sanitized = empty( $data ) ? FALSE : (int) $data;
				break;

			case 'price':
			case 'venue':
			case 'people':

				$sanitized = WordPress\Strings::kses( $data, 'none' );
				$sanitized = WordPress\Strings::getPiped( Services\Markup::getSeparated( $sanitized ) );
				break;

			case 'embed':
			case 'text_source':
			case 'audio_source':
			case 'video_source':
			case 'image_source':
			case 'downloadable':

				$sanitized = Core\URL::sanitize( $data );
				break;

			case 'title_link':
			case 'link':

				$sanitized = Core\URL::sanitizeForStorage( $data );
				break;

			case 'postcode':

				$sanitized = Core\PostCode::sanitize( $data );
				break;

			case 'code':
			case 'context':

				$sanitized = Core\Text::trim( $data );
				break;

			case 'slug':

				$sanitized = strtolower( Core\Text::sanitizeBase( $data ) );
				break;

			case 'hook':

				$sanitized = strtolower( Core\Text::sanitizeHook( $data ) );
				break;

			case 'color':

				$sanitized = Core\Color::sanitize( $data );
				break;

			case 'email':

				$sanitized = Core\Email::sanitize( Core\Text::trim( $data ) );
				break;

			case 'contact':

				$sanitized = Core\Number::translate( Core\Text::trim( $data ) );
				break;

			case 'social':

				$sanitized = Core\Socials::sanitize( $data, $field['name'] );
				break;

			case 'identity':

				$sanitized = Core\Validation::sanitizeIdentityNumber( $data );
				break;

			case 'isbn':

				$sanitized = Core\ISBN::sanitize( $data );
				$sanitized = Core\ISBN::convertToISBN13( $sanitized );
				break;

			case 'vin':

				$sanitized = Core\Validation::sanitizeVIN( $data );
				break;

			case 'plate':

				$sanitized = Core\Validation::sanitizePlateNumber( $data );
				break;

			case 'iban':

				$sanitized = Core\Validation::sanitizeIBAN( $data );
				break;

			case 'bankcard':

				$sanitized = Core\Validation::sanitizeCardNumber( $data );
				break;

			case 'phone':

				$sanitized = WordPress\Strings::isEmpty( $data )
					? ''
					: Core\Phone::sanitize( $data );

				break;

			case 'mobile':

				$sanitized = WordPress\Strings::isEmpty( $data )
					? ''
					: Core\Mobile::sanitize( $data );

				break;

			case 'year':

				$sanitized = Core\Number::translate( Core\Text::trim( $data ) );

				if ( strlen( $sanitized ) > 4 )
					$sanitized = substr( $sanitized, 0, 4 );

				break;

			case 'date':

				$sanitized = Core\Number::translate( Core\Text::trim( $data ) );

				// accepts year only
				if ( 4 !== strlen( $sanitized ) )
					$sanitized = gEditorial\Datetime::makeMySQLFromInput( $sanitized, 'Y-m-d', $this->default_calendar(), NULL, FALSE );

				break;

			case 'time':

				$sanitized = Core\Number::translate( Core\Text::trim( $data ) );
				break;

			case 'datetime':

				// @SEE: https://html.spec.whatwg.org/multipage/common-microsyntaxes.html#dates

				$sanitized = Core\Number::translate( Core\Text::trim( $data ) );
				$sanitized = gEditorial\Datetime::makeMySQLFromInput( $sanitized, NULL, $this->default_calendar(), NULL, FALSE );
				break;

			case 'latlng':

				$sanitized = Core\LatLng::sanitize( $data );
				break;

			case 'distance':

				$sanitized = Core\Distance::sanitize( $data, '', $field );
				break;

			case 'duration':

				$sanitized = Core\Duration::sanitize( $data );
				break;

			case 'area':

				$sanitized = Core\Area::sanitize( $data );
				break;

			case 'member'     :
			case 'person'     :
			case 'day'        :
			case 'hour'       :
			case 'gram'       :
			case 'km_per_hour':
			case 'millimetre' :
			case 'centimetre' :
			case 'number'     :

				$sanitized = Core\Number::intval( $data );
				break;

			case 'metre'    :
			case 'kilogram' :
			case 'kilometre':
			case 'hectare'  :
			case 'float'    :

				$sanitized = Core\Number::floatval( $data );
				break;

			case 'text':
			case 'datestring':
			case 'title_before':
			case 'title_after':

				$sanitized = WordPress\Strings::kses( $data, 'none' );
				break;

			case 'address':
			case 'note':
			case 'textarea':
			case 'widget': // FIXME: maybe general note fields displayed by a meta widget: `primary`/`side notes`

				$sanitized = WordPress\Strings::kses( $data, 'text' );
				break;

			case 'postbox_legacy':
			case 'postbox_tiny':
			case 'postbox_html':

				$sanitized = WordPress\Strings::kses( $data, 'html' );
				$sanitized = WordPress\Strings::balanceTags( $sanitized );
		}

		return $this->filters( 'sanitize_posttype_field', $sanitized, $field, $post, $data );
	}

	protected function posttypefields__hook_metabox( object $screen, ?array $fields = NULL, ?string $context = NULL )
	{
		$context ??= 'mainbox';
		$fields  ??= $this->get_posttype_fields( $screen->post_type );

		// Bail if no fields enabled for this post-type
		if ( ! count( $fields ) )
			return FALSE;

		// @hook `geditorial_{$module}_mainbox_callback`
		$callback = $this->filters( self::und( $context, 'callback' ),
			in_array( $context, Core\Arraay::column( $fields, 'context' ), TRUE ),
			$screen->post_type
		);

		if ( TRUE === $callback )
			$callback = [ $this, 'render_metabox_posttypefields' ];

		// @hook `geditorial_{$module}_metabox_title`
		$title = $this->filters( self::und( 'metabox', 'title' ),
			Services\CustomPostType::getLabel( $screen->post_type, self::und( $this->key, $context ), NULL, NULL ),
			$screen->post_type,
			$context
		);

		if ( $callback && is_callable( $callback ) )
			add_meta_box( $this->classs( $screen->post_type ),
				$title ?? $this->strings_metabox_title_via_posttype( $screen->post_type, $context ),
				$callback,
				$screen,
				'side',
				'high',
				[
					'module'     => $this->module->name,
					'context'    => $context,
					'fields'     => $fields,
					'posttype'   => $screen->post_type,
				]
			);

		// NOTE: WARNING: also we have: `$this->_hook_store_metabox( $posttype, 'posttypefields' );`
		add_action( self::und( 'save_post', $screen->post_type ), [ $this, 'store_metabox_posttypefields' ], 20, 3 );
		add_action( $this->hook( 'render_metabox' ), [ $this, 'render_posttype_fields' ], 10, 4 );
	}

	public function render_metabox_posttypefields( object $post, false|array $box ): void
	{
		echo $this->wrap_open( '-admin-metabox' );

		if ( $this->check_hidden_metabox( $box, $post->post_type, '</div>' ) )
			return;

		$fields  = $box['args']['fields'];
		$context = $box['args']['context'];

		if ( count( $fields ) )
			$this->actions( 'render_metabox', $post, $box, $fields, $context );

		else
			echo Core\HTML::wrap(
				$this->get_string( 'no_fields', $context, 'notices', gEditorial\Plugin::noinfo( FALSE ) ),
				'field-wrap -empty'
			);

		$this->actions( 'render_metabox_after', $post, $box, $fields, $context );

		echo '</div>';
	}

	public function render_posttype_fields( object $post, false|array $box = FALSE, ?array $fields = NULL, ?string $context = NULL, array $extra = [] ): void
	{
		$user_id  = get_current_user_id();
		$calendar = $this->default_calendar();
		$context  ??= 'mainbox';
		$fields   ??= $this->get_posttype_fields( $post->post_type );

		foreach ( $fields as $field ) {

			if ( $context != $field['context'] )
				continue;

			// Passing extra for rendering on each field
			if ( isset( $extra['calendar'] ) )
				$field['calendar_type'] = $extra['calendar'];

			else
				$field['calendar_type'] = $calendar;

			if ( isset( $extra['rest'] ) )
				$field['name_for_rest'] = $extra['rest'];

			// TODO: maybe display disabled input
			if ( ! $this->access_posttype_field( $field, $post, 'edit', $user_id ) )
				continue;

			if ( ! empty( $extra['before'] ) )
				echo $extra['before'];

			switch ( $field['type'] ) {

				case 'european_shoe':
				case 'international_shirt':
				case 'international_pants':
				case 'bookcover':
				case 'papersize':
				case 'select':

					gEditorial\MetaBox::renderFieldSelect( $field, $post, $this->module->name );
					break;

				case 'title_before':
				case 'title_after':
				case 'text':
				case 'datestring':
				case 'year':
				case 'date':
				case 'datetime':
				case 'distance': // @SEE https://github.com/lvivier/meters/blob/master/index.js
				case 'duration':
				case 'area':
				case 'identity':
				case 'isbn':
				case 'vin':
				case 'plate':
				case 'iban':
				case 'bankcard':
				case 'social':
				case 'price':  // TODO: must use custom text input + code + validator: number + separator
				case 'code':
				case 'context':
				case 'slug':
				case 'hook':
				case 'color':
				case 'postcode':
				case 'venue':
				case 'people':
				case 'contact':
				case 'mobile':
				case 'phone':
				case 'email':
				case 'embed':
				case 'text_source':
				case 'audio_source':
				case 'video_source':
				case 'image_source':
				case 'downloadable':
				case 'title_link':
				case 'link':
				case 'latlng':

					gEditorial\MetaBox::renderFieldInput( $field, $post, $this->module->name );
					break;

				case 'float'      :
				case 'number'     :
				case 'member'     :
				case 'person'     :
				case 'day'        :
				case 'hour'       :
				case 'gram'       :
				case 'km_per_hour':
				case 'millimetre' :
				case 'kilogram'   :
				case 'centimetre' :
				case 'metre'      :
				case 'kilometre'  :
				case 'hectare'    :

					gEditorial\MetaBox::renderFieldNumber( $field, $post, $this->module->name );
					break;

				case 'widget': // WTF?!
				case 'address':
				case 'note':
				case 'textarea':

					gEditorial\MetaBox::renderFieldTextarea( $field, $post, $this->module->name );
					break;

				case 'parent_post':

					gEditorial\MetaBox::renderFieldPostParent( $field, $post, $this->module->name );
					break;

				case 'user':

					gEditorial\MetaBox::renderFieldUser( $field, $post, $this->module->name );
					break;

				case 'attachment':

					// `gEditorial\MetaBox::renderFieldAttachment( $field, $post, $this->module->name );` // FIXME
					gEditorial\MetaBox::renderFieldNumber( $field, $post, $this->module->name );
					break;

				case 'post':

					gEditorial\MetaBox::renderFieldPost( $field, $post, $this->module->name );
					break;

				case 'term':

					if ( ! $field['taxonomy'] )
						break;

					if ( ! WordPress\Taxonomy::can( $field['taxonomy'], 'assign_terms' ) )
						break;

					if ( ! $count = WordPress\Taxonomy::hasTerms( $field['taxonomy'] ) )
						break;

					if ( $count > 15 ) // TODO: customize this!
						gEditorial\MetaBox::renderFieldTerm( $field, $post, $this->module->name );

					else
						gEditorial\MetaBox::renderFieldSelect( $field, $post, $this->module->name );
			}

			if ( ! empty( $extra['after'] ) )
				echo $extra['after'];
		}

		if ( 'mainbox' !== $context )
			return;

		$this->nonce_field( $context );
	}

	// OLD: `store_metabox()`
	public function store_metabox_posttypefields( int $post_id, object $post, bool $update ): void
	{
		if ( ! $this->is_save_post( $post, $this->posttypes() ) )
			return;

		if ( ! $this->nonce_verify( 'mainbox' )
			&& ! $this->nonce_verify( 'nobox' ) )
				return;

		// here only check for cap to edit this post
		if ( ! WordPress\Post::can( $post, 'edit_post' ) )
			return;

		$this->store_posttype_fields( $post );
	}

	public function bulk_edit_posts_posttypefields( array $updated, mixed $data ): void
	{
		foreach ( $updated as $post_id )
			$this->store_posttype_fields( WordPress\Post::get( $post_id ), FALSE );
	}

	protected function store_posttype_fields( object $post, bool $override = TRUE ): void
	{
		$fields = $this->get_posttype_fields( $post->post_type );

		if ( ! count( $fields ) )
			return;

		$user_id  = get_current_user_id();
		$legacy   = in_array( $this->module->name, [ 'meta' ], TRUE );
		$legacies = $legacy ? $this->get_postmeta_legacy( $post->ID ) : [];

		foreach ( $fields as $field => $args ) {

			// Skips for fields that are autosaved on admin edit-post page
			if ( in_array( $field, [ 'parent_post' ], TRUE ) )
				continue;

			if ( ! $this->access_posttype_field( $args, $post, 'edit', $user_id ) )
				continue;

			$request = self::dsh( $this->base, $this->module->name, $field );

			if ( FALSE !== ( $data = self::req( $request, FALSE ) ) )
				$this->posttypefields_do_import_field( $data, $args, $post, $override );

			// Passing *not* enabled legacy data.
			// No need to check for key variations since data is not from database.
			else if ( $legacy && array_key_exists( $field, $legacies ) )
				$this->set_postmeta_field( $post->ID, $field, $this->sanitize_posttype_field( $legacies[$field], $args, $post ) );
		}

		if ( $legacy )
			$this->clean_postmeta_legacy( $post->ID, $fields, $legacies );
	}

	protected function posttypefields__enqueue_edit_screen( string $posttype, ?array $fields = NULL ): false|string
	{
		// NOTE: this is wp-core hook
		if ( ! apply_filters( 'quick_edit_enabled_for_post_type', TRUE, $posttype ) )
			return FALSE;

		$fields ??= $this->get_posttype_fields( $posttype );

		if ( ! $quickedits = Core\Arraay::filter( $fields, [ 'quickedit' => TRUE ] ) )
			return FALSE;

		return $this->enqueue_asset_js( [
			'fields' => Core\Arraay::pluck( $quickedits, 'type', 'name' ),
		], $this->dotted( 'edit' ) );
	}

	protected function posttypefields__hook_setup_ajax( string $posttype ): bool
	{
		if ( ! $this->get_posttype_fields( $posttype ) )
			return FALSE;

		$this->posttypefields__hook_edit_screen( $posttype );
		$this->_hook_store_metabox( $posttype, 'posttypefields' );

		return TRUE;
	}

	protected function posttypefields__hook_edit_screen( string $posttype ): bool
	{
		if ( WordPress\IsIt::compatWP( '6.3.0' ) ) { // @since WP 6.3.0
			$this->action( 'bulk_edit_posts', 2, 12, 'posttypefields' );
			$this->action( 'bulk_edit_custom_box', 2, 12, 'posttypefields' );
		}

		$this->action( 'quick_edit_custom_box', 3, 12, 'posttypefields' );

		add_filter( sprintf( 'manage_%s_posts_columns', $posttype ),
			function ( $columns ) use ( $posttype ) {
				return $this->manage_posts_columns_posttypefields( $columns, $posttype );
			}, 99, 1 );

		add_action( sprintf( 'manage_%s_posts_custom_column', $posttype ),
			[ $this, 'posts_custom_column_posttypefields' ], 10, 2 );

		$this->posttypefields__hook_default_rows( $posttype );

		return TRUE;
	}

	public function bulk_edit_custom_box_posttypefields( string $column, string $posttype ): void
	{
		$this->quick_edit_custom_box_posttypefields( $column, $posttype, TRUE );
	}

	public function quick_edit_custom_box_posttypefields( string $column, string $posttype, bool $bulkedit = FALSE ): void
	{
		if ( $this->classs() != $column )
			return;

		$fields = $this->get_posttype_fields( $posttype );
		$prefix = $this->classs(); // to protect key underlines

		foreach ( $fields as $field => $args ) {

			$render = $args['quickedit'];

			if ( $bulkedit && ! is_null( $args['bulkedit'] ) )
				$render = $args['bulkedit'];

			if ( ! $render )
				continue;

			// NOTE: no need for access checks: just input/not value

			$hint  = WordPress\Strings::makeTitleAttribute( $args['title'] ?: $args['name'], $args['description'] ?: '' );
			$class = self::dsh( $prefix, $bulkedit ? 'bulkedit' : 'quickedit', $field );
			$name  = self::dsh( $prefix, $field );

			switch ( $args['type'] ) {

				case 'address':
				case 'note':
				case 'textarea':

					echo '<label title="'.Core\HTML::escape( $hint ).'">';
						echo '<span class="title">'.$args['title'].'</span>';
						echo '<span class="input-text-wrap">';
						echo '<textarea name="'.Core\HTML::escape( $name ).'" value=""';
						echo ' class="'.Core\HTML::prepClass( $class ).'"';
						echo $args['autocomplete'] ? ( ' autocomplete="'.$args['autocomplete'].'"' ) : '';
						echo $args['pattern'] ? ( ' pattern="'.$args['pattern'].'"' ) : '';
						echo $args['ltr'] ? ' dir="ltr"' : '';
						echo ' rows="1" /></textarea></span>';
					echo '</label>';

					break;

				default:

					echo '<label title="'.Core\HTML::escape( $hint ).'">';
						echo '<span class="title">'.$args['title'].'</span>';
						echo '<span class="input-text-wrap">';
						echo '<input name="'.Core\HTML::escape( $name ).'" value=""';
						echo ' class="'.Core\HTML::prepClass( $class ).'"';
						echo $args['autocomplete'] ? ( ' autocomplete="'.$args['autocomplete'].'"' ) : '';
						echo $args['pattern'] ? ( ' pattern="'.$args['pattern'].'"' ) : '';
						echo $args['ltr'] ? ' dir="ltr"' : '';
						echo $args['type'] === 'number' ? ' type="number" ' : ' type="text" ';
						echo '></span>';
					echo '</label>';
			}
		}

		$this->nonce_field( $bulkedit ? 'bulkbox' : 'nobox' );
	}

	// @hook `manage_posts_columns`
	// @hook `manage_pages_columns`
	// @hook `manage_{$posttype}_posts_columns`
	public function manage_posts_columns_posttypefields( array $columns, string $posttype ): array
	{
		// meta only
		// if ( in_array( 'byline', $this->posttype_fields( $posttype ) ) )
		// 	unset( $columns['author'] );

		$position = $this->posttypefields_custom_column_position( $posttype );

		return Core\Arraay::insert( $columns, [
			$this->classs() => $this->get_column_title( $this->module->name, $posttype ),
		], $position[0], $position[1] );
	}

	public function posts_custom_column_posttypefields( string $column, mixed $post ): void
	{
		if ( $this->classs() != $column )
			return;

		if ( ! $post = WordPress\Post::get( $post ) )
			return;

		$prefix   = $this->classs().'-value-';
		$user_id  = get_current_user_id();
		$fields   = $this->get_posttype_fields( $post->post_type );
		$excludes = $this->posttypefields_custom_column_excludes( $fields );

		// NOTE: only for `quickedit` enabled fields
		// NOTE: better here than `add_inline_data` hook to access `$fields`
		foreach ( Core\Arraay::filter( $fields, [ 'quickedit' => TRUE ] ) as $field => $args )
			$this->hidden( $this->posttypefields_prep_posttype_field_for_input(
				$this->get_postmeta_field( $post->ID, $field ),
				$field,
				$args
			), [
				'disabled' => $this->access_posttype_field( $args, $post, 'edit', $user_id ) ? 'false' : 'true',
			], $prefix.$field );

		if ( $this->check_hidden_column( $column ) )
			return;

		echo '<div class="geditorial-admin-wrap-column -'.$this->module->name.'"><ul class="-rows">';

			// NOTE: DEPRECATED
			$this->actions( 'column_row', $post, $fields, $excludes );

			do_action( $this->hook( 'column_row', $post->post_type ),
				$post,
				$this->wrap_open_row( 'attr', [
					'-column-attr',
					'-type-'.$post->post_type,
					'%s', // to use by caller
				] ),
				'</li>',
				$this->module->name,
				$fields,
				$excludes
			);

		echo '</ul></div>';
	}

	// NOTE: for more `MetaBox::renderFieldInput()`
	protected function posttypefields_prep_posttype_field_for_input( mixed $value, string $field_key, array $field ): mixed
	{
		if ( empty( $field['type'] ) )
			return $value;

		switch ( $field['type'] ) {
			case 'date'    : return $value ? gEditorial\Datetime::prepForInput( $value, gEditorial\Datetime::dateFormats( 'default' ),  $this->default_calendar() ) : $value;
			case 'datetime': return $value ? gEditorial\Datetime::prepForInput( $value, gEditorial\Datetime::dateFormats( 'datetime' ), $this->default_calendar() ) : $value;

			case 'distance': return $value ? Core\Distance::prep( $value, $field, 'input' ): $value;
			case 'duration': return $value ? Core\Duration::prep( $value, $field, 'input' ): $value;
			case 'area'    : return $value ? Core\Area::prep( $value, $field, 'input' )    : $value;
		}

		return $value;
	}

	protected function posttypefields_custom_column_position( string $posttype ): array
	{
		return [ 'comments', 'before' ];
	}

	// NOTE: excludes are for other modules
	protected function posttypefields_custom_column_excludes( array $fields ): array
	{
		return array_keys( $fields ); // By default we display all fields
	}

	// NOTE: helps devise actions to make room for other modules
	protected function posttypefields__hook_default_rows( string $posttype ): void
	{
		// By default we display all fields
		add_action( $this->hook( 'column_row', $posttype ), [ $this, 'column_row_all_posttypefields' ], 5, 6 );

		// For EXAMPLE: display quick-edit only
		// `add_action( $this->hook( 'column_row', $posttype ), [ $this, 'column_row_quickedit_posttypefields' ], 5, 6 );`
	}

	public function column_row_all_posttypefields( object $post, string $before = '', string $after = '', ?string $module_name = NULL, ?array $fields = NULL, ?array $excludes = [] ): void
	{
		foreach ( $fields as $field_key => $field ) {

			if ( ! $value = $this->get_postmeta_field( $post->ID, $field_key ) )
				continue;

			printf( $before, sprintf( '-%s-%s', $module_name, $field_key ) );
				echo $this->get_column_icon( FALSE, $field['icon'], $field['title'] );
				echo $this->prep_meta_row( $value, $field_key, $field, $value );
			echo $after;
		}
	}

	// NOTE: only renders `quickedit` enabled fields
	public function column_row_quickedit_posttypefields( object $post, string $before = '', string $after = '', ?string $module_name = NULL, ?array $fields = NULL, ?array $excludes = [] ): void
	{
		foreach ( $fields as $field_key => $field ) {

			if ( ! $field['quickedit'] )
				continue;

			if ( ! $value = $this->get_postmeta_field( $post->ID, $field_key ) )
				continue;

			printf( $before, sprintf( '-%s-%s', $module_name, $field_key ) );
				echo $this->get_column_icon( FALSE, $field['icon'], $field['title'] );
				echo $this->prep_meta_row( $value, $field_key, $field, $value );
			echo $after;
		}
	}

	// NOTE: `$data` maybe empty
	protected function posttypefields__do_action_import_data( object $post, mixed $data, bool $override = FALSE, bool $check_access = TRUE, ?string $module = 'meta' ): void
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return;

		do_action( $this->hook_base( 'posttypefields_import_raw_data' ),
			$post,
			$data,
			$override,
			$check_access,
			$module,
		);
	}

	#[\Deprecated( 'USE `Services\PostTypeFields::getPostByField()`' )]
	protected function posttypefields_get_post_by( string $field_key, mixed $value, string $posttype_constant, bool $sanitize = FALSE, ?string $module = 'meta' ): false|object
	{
		if ( ! $field_key || ! $value || ! $posttype_constant || ! gEditorial()->enabled( $module ) )
			return FALSE;

		$metakey  = gEditorial()->module( $module )->get_postmeta_key( $field_key );
		$posttype = $this->constant( $posttype_constant, $posttype_constant );

		if ( $sanitize ) {

			if ( ! $field = gEditorial()->module( $module )->get_posttype_field_args( $field_key, $posttype ) )
				$value = Core\Number::translate( trim( $value ) );

			else
				$value = gEditorial()->module( $module )->sanitize_posttype_field( $value, $field );

			if ( ! $value )
				return FALSE;
		}

		if ( $matches = WordPress\PostMeta::getID( $metakey, $value, FALSE ) )
			foreach ( $matches as $match )
				if ( $posttype === get_post_type( intval( $match ) ) )
					return intval( $match );

		return FALSE;
	}

	protected function posttypefields_connect_paired_by( string $field_key, mixed $data, object $post ): FALSE|array
	{
		if ( ! $this->_paired )
			return FALSE;

		if ( ! $constants = $this->paired_get_constants() )
			return FALSE;

		$type   = $this->constant( $constants[0] );
		$values = Services\Markup::getSeparated( $data );
		$list   = [];

		foreach ( $values as $value )
			if ( $parent = Services\PostTypeFields::getPostByField( $field_key, $value, $type, TRUE ) )
				$list[] = $parent;

		if ( count( $list ) )
			$this->paired_do_connection( 'store',
				$post->ID,
				$list,
				$constants[0],
				$constants[1],
				$this->get_setting( 'multiple_instances' )
			);

		return $list;
	}

	#[\Deprecated( 'USE `Services\PostTypeFields::getPostByField()`' )]
	public function get_postid_by_field( mixed $value, string $field, ?string $prefix = NULL ): false
	{
		$prefix ??= 'meta'; // the exception!

		if ( $post_id = WordPress\PostMeta::getID( $this->get_postmeta_key( $field, $prefix ), $value ) )
			return intval( $post_id );

		return FALSE;
	}

	protected function posttypefields_support_posttypes(): array
	{
		$posttypes = [ 'post' ];
		$supported = get_post_types_by_support( self::dsh( 'editorial', $this->key ) );
		$excludes  = [
			'attachment',
			'page',
		];

		$list = array_diff( array_merge( $posttypes, $supported ), $excludes );

		return $this->filters( 'support_posttypes', $list );
	}

	// OLD: `init_meta_fields()`
	protected function posttypefields_init_meta_fields(): void
	{
		foreach ( $this->posttypefields_support_posttypes() as $posttype )
			$this->add_posttype_fields( $posttype, $this->fields[$this->key]['_supported'], TRUE, $this->key );

		$this->add_posttype_fields( 'page', $this->fields[$this->key]['page'] );

		$this->action( 'wp_loaded', 0, 9, 'posttypefields' );
	}

	public function wp_loaded_posttypefields(): void
	{
		// Initiate the post-type fields for each post-type
		foreach ( $this->posttypes() as $posttype )
			$this->get_posttype_fields( $posttype );

		// WTF: `get_current_screen()` not available yet!
		// if ( ! gEditorial\Settings::isScreenContext( 'settings' ) )
		if ( ! is_admin() )
			$this->options->fields = NULL; // unload initial data

		$this->fields = NULL; // unload initial data
	}

	// OLD: `register_meta_fields()`
	protected function posttypefields_register_meta_fields(): void
	{
		$this->filter( 'pairedrest_prepped_post', 3, 9, 'posttypefields', $this->base );
		$this->filter( 'pairedimports_import_types', 4, 5, 'posttypefields', $this->base );

		$attribute = $this->constant( 'restapi_attribute', self::und( $this->key, 'rendered' ) );
		$is_rest   = WordPress\IsIt::rest();

		foreach ( $this->posttypes() as $posttype ) {

			/**
			 * Registering general field for all meta-data
			 * mainly for display purposes
			 */
			register_rest_field( $posttype, $attribute, [
				'get_callback' => [ $this, 'attribute_get_callback_posttypefields' ],
			] );

			/**
			 * The post-type must have `custom-fields` support
			 * otherwise the meta fields will not appear in the REST API
			 */
			if ( ! post_type_supports( $posttype, 'custom-fields' ) )
				continue;

			$fields = $this->get_posttype_fields( $posttype );

			foreach ( $fields as $field => $args ) {

				if ( empty( $args['rest'] ) )
					continue;

				if ( $args['repeat'] ) {

					$defaults = [
						'type'    => 'array',  // NOTE: require an item schema when registering `array` meta
						'single'  => FALSE,
						'default' => $args['default'] ?? [],

						// TODO: must prepare the object scheme on repeatable fields
						// @SEE: https://developer.wordpress.org/rest-api/extending-the-rest-api/modifying-responses/#read-and-write-a-post-meta-field-in-post-responses
						// @SEE: `rest_validate_value_from_schema()`, `wp_register_persisted_preferences_meta()`
						// 'show_in_rest'      => [ 'prepare_callback' => [ $this, 'register_prepare_callback_posttypefields' ] ],
					];

					// NOTE: forced to avoid schema notice by WP core.
					$defaults['default'] = (array) $defaults['default'];

				} else if ( in_array( $args['type'], [
					'post',
					'attachment',
					'parent_post',
					'term',
					'user',
				], TRUE ) ) {

					$defaults = [
						'type'              => 'integer',
						'single'            => TRUE,
						'default'           => $args['default'] ?? 0,
						'sanitize_callback' => 'absint',
					];

					// NOTE: forced to avoid schema notice by WP core.
					$defaults['default'] = (int) $defaults['default'];

				} else if ( in_array( $args['type'], [
					'number',
					'float',

					'gram',
					'millimetre',
					'kilogram',
					'centimetre',
					'metre',
					'kilometre',
					'hectare',

					'km_per_hour',
				], TRUE ) ) {

					$defaults = [
						'type'    => 'number',
						'single'  => TRUE,
						'default' => $args['default'] ?? 0,
					];

				} else if ( in_array( $args['type'], [
					'integer',

					'day',
					'hour',

					'member',
					'person',

					// 'price', // must be `string`
				], TRUE ) ) {

					$defaults = [
						'type'    => 'integer',
						'single'  => TRUE,
						'default' => $args['default'] ?? 0,
					];

					// NOTE: forced to avoid schema notice by WP core.
					$defaults['default'] = (int) $defaults['default'];

				} else {

					$defaults = [
						'type'    => 'string',  // NOTE: valid values: `string`, `boolean`, `integer`, `number`, `array`, `object`
						'single'  => TRUE,
						'default' => $args['default'] ?? '',
					];

					// NOTE: forced to avoid schema notice by WP core.
					$defaults['default'] = (string) $defaults['default'];
				}

				$register_args = array_merge( [
					'object_subtype' => $posttype,
					'description'    => WordPress\Strings::makeTitleAttribute( $args['title'], $args['description'] ),
					'auth_callback'  => [ $this, 'register_auth_callback_posttypefields' ],
					'show_in_rest'   => TRUE,

					// @REF: https://developer.wordpress.org/reference/functions/register_meta/
					/*** ```
					'object_subtype'    => '',
					'type'              => 'string',
					'label'             => '',
					'description'       => '',
					'default'           => '',
					'single'            => false,
					'sanitize_callback' => null,
					'auth_callback'     => null,
					'show_in_rest'      => false,
					'revisions_enabled' => false,
					``` **/
				], $defaults );

				// FIXME: WTF?!: double sanitizes along with store meta-box default sanitize.
				if ( $is_rest && ! isset( $register_args['sanitize_callback'] ) )
					$register_args['sanitize_callback'] = [ $this, 'register_sanitize_callback_posttypefields' ];

				// NOTE: only for explicitly private fields
				if ( FALSE === $args['access_view'] )
					$register_args['show_in_rest'] = FALSE;

				$meta_key = $this->get_postmeta_key( $field );

				WordPress\PostMeta::register(
					$meta_key,
					$this->filters( 'register_field_args',
						$register_args,
						$meta_key,
						$posttype,
					),
				);
			}
		}
	}

	public function pairedrest_prepped_post_posttypefields( array $prepped, object $post, object $parent ): array
	{
		if ( ! $this->posttype_supported( $post->post_type ) )
			return $prepped;

		$attribute = $this->constant( 'restapi_attribute', self::und( $this->key, 'rendered' ) );

		return array_merge( $prepped, [
			$attribute => $this->get_posttype_fields_data( $post, TRUE, 'rest' ),
		] );
	}

	public function pairedimports_import_types_posttypefields( array $types, mixed $linked, ?array $posttypes, string $module_key ): array
	{
		foreach ( $this->posttypes() as $posttype ) {

			if ( ! in_array( $posttype, $posttypes, TRUE ) )
				continue;

			$fields = $this->get_posttype_fields( $posttype, [ 'import' => TRUE ] );

			if ( empty( $fields ) )
				continue;

			$types = array_merge( $types, Core\Arraay::pluck( $fields, 'title', 'name' ) );
		}

		return $types;
	}

	public function attribute_get_callback_posttypefields( $params, $attr, $request, $object_type ): array
	{
		return $this->get_posttype_fields_data(
			(int) $params['id'],
			FALSE,
			$request['context'] ?? 'rest',
		);
	}

	/**
	 * NOTE: DEPRECATED FILTER: `geditorial_meta_disable_field_edit`
	 *
	 * - Upon no `auth_callback`, WordPress checks for `is_protected_meta()` aka underline prefix
	 * - This filter is to call when performing `edit_post_meta`, `add_post_meta`, and `delete_post_meta` capability checks
	 * - Returns `true` to have the mapped meta caps from `edit_{$object_type}` apply
	*/
	public function register_auth_callback_posttypefields( mixed $allowed, $meta_key, $object_id, $user_id, $cap, $caps ): mixed
	{
		// FIXME: find a better way than `stripprefix()`
		if ( ! $field = $this->get_posttype_field_args( $this->stripprefix( $meta_key ), get_object_subtype( 'post', $object_id ) ) )
			return $allowed;

		return (bool) $this->access_posttype_field( $field, $object_id, 'edit', $user_id );
	}

	// WORKING BUT DISABLED
	// NO NEED: we use original key, so the core will retrieve the value
	public function register_prepare_callback_posttypefields( $value, $request, $args )
	{
		if ( ! $post = WordPress\Post::get() )
			return $value;

		$fields = $this->get_posttype_fields( $post->post_type );
		$fields = Core\Arraay::filter( $fields, [ 'rest' => $args['name'] ] );

		foreach ( $fields as $field => $field_args )
			return $this->get_postmeta_field( $post->ID, $field, $field_args['default'] );

		return $value;
	}

	public function register_sanitize_callback_posttypefields( $meta_value, $meta_key, $object_type )
	{
		$field = $this->get_posttype_field_args( $this->stripprefix( $meta_key ), $object_type );
		return $field ? $this->sanitize_posttype_field( $meta_value, $field, WordPress\Post::get() ) : $meta_value;
	}

	// NOTE: used by other modules
	public function get_posttype_fields_data( mixed $post, mixed $raw = FALSE, ?string $context = 'view' ): false|array
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		$list   = [];
		$fields = $this->get_posttype_fields( $post->post_type );

		foreach ( $fields as $field => $args ) {

			if ( empty( $args['rest'] ) )
				continue;

			$meta = gEditorial\Template::getMetaField( $field, [
				'id'       => $post->ID,
				'default'  => $args['default'],
				'context'  => $context,
				'noaccess' => FALSE,
			], FALSE, $this->key );

			// If no access or default is FALSE
			if ( FALSE === $meta && $meta !== $args['default'] )
				continue;

			$row = [
				'name'     => $args['rest'],
				'title'    => $args['title'],
				'rendered' => $meta,
			];

			if ( $raw )
				$row['value'] = gEditorial\Template::getMetaFieldRaw( $field, $post->ID, $this->key, FALSE, NULL );

			$list[] = $row;
		}

		return $list;
	}

	protected function posttypefields__hook_importer_init(): void
	{
		$this->filter_module( 'importer', 'posts_fields', 2, 10, 'posttypefields' );
		$this->filter_module( 'importer', 'posts_prepare', 7, 10, 'posttypefields' );
		$this->action_module( 'importer', 'posts_saved', 2, 10, 'posttypefields' );
	}

	protected function posttypefields_get_importer_fields(
		?string $posttype      = NULL,
		bool    $return_object = FALSE,
	): array {
		$fields = [];

		$template = $this->get_string( 'field_title', FALSE, 'importer',
			/* translators: `%s`: field title */
			_x( 'Field: %s', 'Internal: PostTypeFields: Import Title', 'geditorial-admin' ) );

		$ignored = $this->get_string( 'ignored_title', FALSE, 'importer',
			/* translators: `%s`: field title */
			_x( 'Field: %s [Ignored]', 'Internal: PostTypeFields: Import Title', 'geditorial-admin' ) );

		foreach ( $this->get_posttype_fields( $posttype, [ 'import' => TRUE ] ) as $field => $args ) {

			if ( in_array( $args['type'], [ 'term' ] ) )
				continue;

			$fields[sprintf( '%s__%s', $this->key, $field )] = $return_object ? $args : sprintf( $template, $args['title'] );

			if ( ! empty( $args['import_ignored'] ) )
				$fields[sprintf( '%s_ignored__%s', $this->key, $field )] = $return_object ? $args : sprintf( $ignored, $args['title'] );
		}

		return $fields;
	}

	public function importer_posts_fields_posttypefields( array $fields, string $posttype )
	{
		if ( ! $this->posttype_supported( $posttype ) )
			return $fields;

		return array_merge( $fields, $this->posttypefields_get_importer_fields( $posttype ) );
	}

	public function importer_posts_prepare_posttypefields(
		mixed $value,
		string $field,
		?string $header,
		?string $posttype,
		mixed $raw,
		mixed $source_id,
		array $all_taxonomies,
	): mixed {

		if ( ! $field || ! $this->posttype_supported( $posttype ) )
			return $value;

		$fields = $this->posttypefields_get_importer_fields( $posttype, TRUE );

		if ( ! array_key_exists( $field, $fields ) )
			return $value;

		return $this->sanitize_posttype_field( $value, $fields[$field] );
	}

	public function importer_posts_saved_posttypefields( mixed $post, array $atts = [] ): void
	{
		if ( ! $post || ! $this->posttype_supported( $post->post_type ) )
			return;

		$fields = $this->posttypefields_get_importer_fields( $post->post_type, TRUE );

		foreach ( $atts['map'] as $offset => $field ) {

			if ( ! array_key_exists( $field, $fields ) )
				continue;

			if ( Core\Text::starts( $field, sprintf( '%s_ignored__', $this->key ) ) ) {

				// only if a new post
				if ( empty( $atts['updated'] ) )
					$this->posttypefields_do_import_field(
						$atts['raw'][$offset] ?? '',
						$fields[$field],
						$post,
					);

			} else {

				$this->posttypefields_do_import_field(
					$atts['raw'][$offset] ?? '',
					$fields[$field],
					$post,
					$atts['override'],
				);
			}
		}
	}

	// OLD: `import_posttype_field()`
	protected function posttypefields_do_import_field( mixed $data, array $field, mixed $post, bool $override = TRUE ): bool
	{
		switch ( $field['type'] ) {

			case 'parent_post':

				if ( ! $parent = WordPress\Post::get( (int) $data ) )
					return FALSE;

				if ( ! WordPress\Post::setParent( $post->ID, $parent->ID, FALSE ) )
					return $this->log( 'FAILED', sprintf( 'cannot store parest for post #%s', $post->ID ), $post->ID );

				return TRUE;

			case 'term':

				if ( empty( $field['taxonomy'] ) )
					return FALSE;

				if ( ! WordPress\Taxonomy::can( $field['taxonomy'], 'assign_terms' ) )
					return FALSE;

				if ( ! $override && FALSE !== get_the_terms( $post, $field['taxonomy'] ) )
					return FALSE;

				$terms  = $this->sanitize_posttype_field( $data, $field, $post );
				$result = wp_set_object_terms(
					$post->ID,
					Core\Arraay::prepNumeral( $terms ),
					$field['taxonomy'],
					FALSE,
				);

				if ( self::isError( $result ) )
					return $this->log( 'FAILED', $result->get_error_message(), $terms );

				return TRUE;

			default:

				if ( ! $override && FALSE !== $this->get_postmeta_field( $post->ID, $field['name'] ) )
					return FALSE;

				return $this->set_postmeta_field(
					$post->ID,
					$field['name'],
					$this->sanitize_posttype_field( $data, $field, $post ),
				);
		}
	}

	// OLD: `import_field_meta()`
	protected function posttypefields_do_migrate_field( string $metakey, string $field_key, false|int $limit = FALSE ): int
	{
		$rows = WordPress\PostMeta::listByKey( $metakey, $limit );

		foreach ( $rows as $row )
			$this->posttypefields_do_migrate_field_raw(
				Services\Markup::getSeparated( $row->meta ),
				$field_key,
				$row->post_id
			);

		return count( $rows );
	}

	// OLD: `import_field_raw()`
	protected function posttypefields_do_migrate_field_raw( mixed $data, string $field_key, mixed $post ): false|int
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		$key  = $this->sanitize_postmeta_field_key( $field_key )[0];
		$data = $this->filters( 'import_field_raw_pre', $data, $key, $post );

		if ( FALSE === $data )
			return FALSE;

		if ( ! $field = get_posttype_field_args( $key, $post->post_type ) )
			return FALSE;

		switch ( $field['type'] ) {

			case 'term':

				$this->posttypefields_do_migrate_field_terms( $data, $field, $post );
				break;

			default:

				$this->posttypefields_do_migrate_field_strings( $data, $field, $post );
		}

		return $post->ID;
	}

	// OLD: `import_field_raw_terms()`
	protected function posttypefields_do_migrate_field_terms( mixed $data, ?array $field, mixed $post ): false|int
	{
		$terms = [];

		foreach ( (array) $data as $name ) {

			$sanitized = WordPress\Strings::kses( $name, 'none' );

			if ( empty( $sanitized ) )
				continue;

			$formatted = apply_filters( 'string_format_i18n', $sanitized );

			if ( ! $term = get_term_by( 'name', $formatted, $field['taxonomy'] ) ) {

				$inserted = wp_insert_term( $formatted, $field['taxonomy'] );

				if ( ! is_wp_error( $inserted ) )
					$terms[] = $inserted['term_id'];

			} else {

				$terms[] = $term->term_id;
			}
		}

		$terms  = Core\Arraay::prepNumeral( $this->sanitize_posttype_field( $terms, $field, $post ) );
		$result = wp_set_object_terms(
			$post->ID,
			$terms,
			$field['taxonomy'],
			FALSE,
		);

		if ( self::isError( $result ) )
			return FALSE;

		return count( $terms );
	}

	// OLD: `import_field_raw_strings()`
	protected function posttypefields_do_migrate_field_strings( mixed $data, ?array $field, mixed $post ): false|int
	{
		$strings = [];

		foreach ( (array) $data as $name ) {

			$sanitized = $this->sanitize_posttype_field( $name, $field, $post );

			if ( empty( $sanitized ) )
				continue;

			$strings[] = apply_filters( 'string_format_i18n', $sanitized );
		}

		$result = $this->set_postmeta_field( $post->ID, $field['name'], WordPress\Strings::getPiped( $strings ) );

		return $result ? count( $strings ) : FALSE;
	}

	public function posttypefields_import_raw_data_action( mixed $post, mixed $data, bool $override, bool $check_access, ?string $module ): void
	{
		if ( empty( $data ) || $module !== $this->key )
			return;

		if ( ! $post = WordPress\Post::get( $post ) )
			return;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return;

		$fields = $this->get_posttype_fields( $post->post_type );

		if ( ! count( $fields ) )
			return;

		$user_id = get_current_user_id();

		foreach ( $fields as $field => $args ) {

			if ( ! array_key_exists( $field, $data ) )
				continue;

			if ( $check_access && ! $this->access_posttype_field( $args, $post, 'edit', $user_id ) )
				continue;

			$this->posttypefields_do_import_field( $data[$field], $args, $post, $override );
		}
	}

	protected function posttypefields__do_check_empty_fields( mixed $post ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( empty( $this->cache['fields'][$post->post_type] ) )
			$this->cache['fields'][$post->post_type] = $this->get_posttype_fields( $post->post_type );

		foreach ( $this->cache['fields'][$post->post_type] as $field ) {

			if ( ! array_key_exists( 'empty', $field ) )
				continue;

			if ( FALSE === $field['empty'] )
				continue;

			// if ( in_array( $field['name'], [ 'term', 'post_parent' ] ) )
			// 	continue;

			if ( FALSE === ( $meta = $this->get_postmeta_field( $post->ID, $field['name'] ) ) )
				continue;

			if ( is_null( $field['empty'] ) && WordPress\Strings::isEmpty( $meta ) )
				$this->posttypefields_do_import_field( FALSE, $field, $post, TRUE );

			else if ( is_callable( $field['empty'] )
				&& call_user_func_array( $field['empty'], [ $meta, $field, $post ] ) )
				$this->posttypefields_do_import_field( FALSE, $field, $post, TRUE );
		}

		return TRUE;
	}

	protected function posttypefields__do_convert_legacy_fields( mixed $post ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $data = $this->get_postmeta_legacy( $post->ID ) )
			return $this->clean_postmeta_legacy( $post->ID, [], [] ); // Cleans empty array.

		// `array( 0 => '' )`
		if ( ! array_filter( $data ) )
			return $this->clean_postmeta_legacy( $post->ID, [], [] ); // Cleans empty array.

		if ( empty( $this->cache['fields'][$post->post_type] ) )
			$this->cache['fields'][$post->post_type] = $this->get_posttype_fields( $post->post_type );

		$map  = $this->sanitize_postmeta_field_key_map();
		$meta = [];

		foreach ( $data as $key => $value ) {

			// no key nowhere to go!
			if ( ! $key )
				continue;

			if ( WordPress\Strings::isEmpty( $value ) )
				continue;

			$exists = FALSE;

			foreach ( $map as $field => $variations ) {

				if ( ! in_array( $key, $variations, TRUE ) )
					continue;

				$meta[$field][] = $value;
				$exists         = TRUE;

				break; // If not, the old keys will show up!
			}

			if ( ! $exists )
				$meta[$key][] = $value;
		}

		foreach ( $meta as $field => $raw ) {

			// NOTE: here we use low level API to avoid unnecessary checks.

			// The field already has data!
			if ( FALSE !== $this->fetch_postmeta( $post->ID, FALSE, $this->get_postmeta_key( $field ) ) )
				continue;

			$sanitized = WordPress\Strings::getPiped( Core\Arraay::prepString( $raw ) );

			if ( array_key_exists( $field, $this->cache['fields'][$post->post_type] ) )
				$sanitized = $this->sanitize_posttype_field(
					$sanitized,
					$this->cache['fields'][$post->post_type][$field],
					$post
				);

			// Bail if something is wrong!
			if ( ! $this->store_postmeta( $post->ID, $sanitized, $this->get_postmeta_key( $field ) ) )
				return FALSE;

			// NOTE: unchanged data will be falsy but already checked for existing data.
		}

		// Passing empty fields/legacies to clear all up!
		return $this->clean_postmeta_legacy( $post->ID, [], [] );
	}

	protected function posttypefields__do_sanitize_fields( mixed $post ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( empty( $this->cache['fields'][$post->post_type] ) )
			$this->cache['fields'][$post->post_type] = $this->get_posttype_fields( $post->post_type );

		foreach ( $this->cache['fields'][$post->post_type] as $field ) {

			if ( FALSE === ( $meta = $this->get_postmeta_field( $post->ID, $field['name'] ) ) )
				continue;

			// NOTE: again storing the data will trigger sanitization
			$this->posttypefields_do_import_field( $meta, $field, $post, TRUE );
		}

		return TRUE;
	}

	protected function posttypefields__do_empty_all_metadata( mixed $post ): bool
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( empty( $this->cache['fields'][$post->post_type] ) )
			$this->cache['fields'][$post->post_type] = $this->get_posttype_fields( $post->post_type );

		foreach ( $this->cache['fields'][$post->post_type] as $field ) {

			if ( in_array( $field['name'], [ 'term', 'post_parent' ] ) )
				continue;

			$this->set_postmeta_field( $post->ID, $field['name'], FALSE );
		}

		return TRUE;
	}

	protected function posttypefields__hook_template_newpost(): void
	{
		$this->action( 'template_newpost_beforetitle', 6, 20, 'posttypefields_title_before', $this->base );
		$this->action( 'template_newpost_aftertitle', 6, 1, 'posttypefields_title_after', $this->base );
		$this->action( 'template_newpost_aftertitle', 6, 10, 'posttypefields_title_link', $this->base );
		$this->action( 'template_newpost_aftertitle', 6, 20, 'posttypefields_quickedit', $this->base );
	}

	public function template_newpost_beforetitle_posttypefields_title_before(
		string $posttype,
		object $post,
		?string $target,
		null|false|int $linked,
		?string $status,
		array $meta,
	): void {

		if ( ! $this->posttype_supported( $posttype ) )
			return;

		if ( ! $fields = Core\Arraay::filter( $this->get_posttype_fields( $posttype ), [ 'type' => 'title_before' ] ) )
			return;

		$this->render_posttype_fields( $post, FALSE, $fields, 'nobox', [
			'before' => '<div class="-form-group">',
			'after'  => '</div>',
			'rest'   => TRUE,
		] );
	}

	public function template_newpost_aftertitle_posttypefields_title_after(
		string $posttype,
		object $post,
		?string $target,
		null|false|int $linked,
		?string $status,
		array $meta,
	): void {

		if ( ! $this->posttype_supported( $posttype ) )
			return;

		if ( ! $fields = Core\Arraay::filter( $this->get_posttype_fields( $posttype ), [ 'type' => 'title_after' ] ) )
			return;

		$this->render_posttype_fields( $post, FALSE, $fields, 'nobox', [
			'before' => '<div class="-form-group">',
			'after'  => '</div>',
			'rest'   => TRUE,
		] );
	}

	public function template_newpost_aftertitle_posttypefields_title_link(
		string $posttype,
		object $post,
		?string $target,
		null|false|int $linked,
		?string $status,
		array $meta,
	): void {

		if ( ! $this->posttype_supported( $posttype ) )
			return;

		if ( ! $fields = Core\Arraay::filter( $this->get_posttype_fields( $posttype ), [ 'type' => 'title_link' ] ) )
			return;

		$this->render_posttype_fields( $post, FALSE, $fields, 'nobox', [
			'before' => '<div class="-form-group">',
			'after'  => '</div>',
			'rest'   => TRUE,
		] );
	}

	public function template_newpost_aftertitle_posttypefields_quickedit(
		string $posttype,
		object $post,
		?string $target,
		null|false|int $linked,
		?string $status,
		array $meta,
	): void {

		if ( ! $this->posttype_supported( $posttype ) )
			return;

		if ( ! $fields = Core\Arraay::filter( $this->get_posttype_fields( $posttype ), [ 'quickedit' => TRUE ] ) )
			return;

		$this->render_posttype_fields( $post, FALSE, $fields, NULL, [
			'before' => '<div class="-form-group">',
			'after'  => '</div>',
			'rest'   => TRUE,
		] );
	}

	// `$this->filter( 'searchselect_result_extra_for_post', 3, 12, 'filter', $this->base );`
	public function searchselect_result_extra_for_post_filter( array $data, mixed $post, array $queried ): array
	{
		if ( empty( $queried['context'] )
			|| in_array( $queried['context'], [
				'select2',
				'pairedimports',
			], TRUE ) )
			return $data;

		if ( ! $post = WordPress\Post::get( $post ) )
			return $data;

		if ( ! $this->posttype_supported( $post->post_type ) )
			return $data;

		return array_merge( $data, array_filter( Core\Arraay::pluck(
			$this->get_posttype_fields_data( $post, FALSE, 'export' ),
			'rendered',
			'name',
		) ) );
	}
}

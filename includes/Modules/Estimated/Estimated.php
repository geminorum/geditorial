<?php namespace geminorum\gEditorial\Modules\Estimated;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Estimated extends gEditorial\Module
{
	use Internals\CoreAdmin;
	use Internals\PostMeta;

	protected $disable_no_posttypes   = TRUE;
	protected $priority_adminbar_init = 310;

	public static function module(): array
	{
		return [
			'name'     => 'estimated',
			'title'    => _x( 'Estimated', 'Modules: Estimated', 'geditorial-admin' ),
			'desc'     => _x( 'Average Required Reading Time', 'Modules: Estimated', 'geditorial-admin' ),
			'icon'     => 'clock',
			'access'   => 'beta',
			'keywords' => [
				'has-adminbar',
			],
		];
	}

	protected function get_global_settings(): array
	{
		return [
			'_general' => [
				[
					'field'       => 'average',
					'type'        => 'number',
					'title'       => _x( 'Reading Time', 'Setting Title', 'geditorial-estimated' ),
					'description' => _x( 'Average words per minute', 'Setting Description', 'geditorial-estimated' ),
					'default'     => 250,
				],
				[
					'field'       => 'min_words',
					'type'        => 'number',
					'title'       => _x( 'Minimum Words', 'Setting Title', 'geditorial-estimated' ),
					'description' => _x( 'And above this number of words will show the notice', 'Setting Description', 'geditorial-estimated' ),
					'default'     => 1000,
				],
				[
					'field'       => 'teaser',
					'type'        => 'select',
					'title'       => _x( 'Content Teaser', 'Setting Title', 'geditorial-estimated' ),
					'description' => _x( 'Calculate teaser text along with rest of the content', 'Setting Description', 'geditorial-estimated' ),
					'default'     => 'include',
					'values'      => [
						'ignore'  => _x( 'Ignore', 'Content Teaser Option', 'geditorial-estimated' ),
						'include' => _x( 'Include', 'Content Teaser Option', 'geditorial-estimated' ),
					],
				],
				[
					'field'       => 'prefix',
					'type'        => 'text',
					'title'       => _x( 'Content Prefix', 'Setting Title', 'geditorial-estimated' ),
					'description' => sprintf(
						/* translators: `%s`: zero placeholder */
						_x( 'Custom string before the estimated time on the content. Leave blank for default or %s to disable.', 'Setting Description', 'geditorial-estimated' ),
						Core\HTML::code( '0' )
					),
					'placeholder' => _x( 'Estimated read time:', 'Setting Default', 'geditorial-estimated' ),
				],
			],
			'posttypes_option' => 'posttypes_option',
			'_content' => [
				'insert_content',
				'insert_priority',
			],
			'_frontend' => [
				'adminbar_summary',
			],
		];
	}

	protected function get_global_constants(): array
	{
		return [
			'metakey_post_wordcount' => '_ge_estimated',
		];
	}

	public function init(): void
	{
		parent::init();

		if ( ! is_admin() )
			return;

		$this->action_module( 'pointers', 'post', 6, 600 );
	}

	public function template_redirect(): void
	{
		if ( ! WordPress\IsIt::singularUI( $this->posttypes() ) )
			return;

		$this->hook_content_insert( 22 );
	}

	public function setup_ajax(): bool
	{
		if ( $posttype = $this->is_inline_save_posttype( $this->posttypes() ) )
			$this->coreadmin__hook_tweaks_column_attr( $posttype, 40 );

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
		if ( $this->posttype_supported( $screen->post_type ) ) {

			if ( 'post' === $screen->base ) {

				$this->_hook_store_metabox( $screen->post_type );

			} else if ( 'edit' === $screen->base ) {

				$this->coreadmin__hook_tweaks_column_attr( $screen->post_type, 40 );
			}
		}
	}

	public function tweaks_column_attr( object $post, string $before = '', string $after = '' ): void
	{
		if ( $wordcount = $this->_fetch_postmeta( $post->ID ) ) {

			printf( $before, '-estimated-wordcount' );

				echo $this->get_column_icon( FALSE, NULL, _x( 'Estimated Time', 'Row Icon Title', 'geditorial-estimated' ) );

				echo '<span class="-wordcount" title="'
					.esc_attr_x( 'Word Count', 'Row Title', 'geditorial-estimated' ).'">'
					.$this->nooped_count( 'word', $wordcount )
					.'</span>';

				echo ' <span class="-estimated-time">('
					.$this->get_time_estimated( $wordcount )
					.')</span>';

			echo $after;
		}
	}

	public function adminbar_init( array &$nodes, string $parent ): void
	{
		if ( ! $post = $this->adminbar__check_singular_post( NULL, 'read_post' ) )
			return;

		if ( $wordcount = $this->_fetch_postmeta( $post->ID ) ) {

			$node_id = $this->classs();
			$icon    = $this->adminbar__get_icon();

			$title = Core\HTML::span( $this->nooped_count( 'word', $wordcount ), [ '-wordcount', '-label' ] );
			$title.= '&nbsp;';
			$title.= Core\HTML::span( sprintf( '(%s)', $this->get_time_estimated( $wordcount, FALSE ) ), [ '-estimated-time', '-label' ] );

			$nodes[] = [
				'parent' => $parent,
				'id'     => $node_id,
				'title'  => $icon.$title,
				'href'   => FALSE, // `$this->get_module_url(),`
				'meta'   => [
					'class' => $this->adminbar__get_css_class( '-not-linked' ),
					'title' => sprintf(
						/* translators: `%s`: average word count */
						_x( 'If you try to read %s words per minute.', 'Title Attr', 'geditorial-estimated' ),
						Core\Number::format( $this->get_setting( 'average', 250 ) ),
					),
				],
			];
		}
	}

	public function store_metabox( int $post_id, object $post, bool $update, ?string $context = NULL ): void
	{
		if ( $this->is_save_post( $post, $this->posttypes() ) )
			$this->_get_post_wordcount( $post_id, TRUE );
	}

	public function pointers_post( object $post, string $before = '', string $after = '', bool $new_post = FALSE, ?string $context = NULL, ?object $screen = NULL ): void
	{
		if ( $new_post )
			return;

		if ( ! $html = $this->get_estimated_for_post( $post, NULL, FALSE ) )
			return;

		printf( $before, '-estimated' );
			echo self::spc(
				$this->get_column_icon(),
				$html,
			);
		echo $after;
	}

	public function insert_content( string $content ): void
	{
		if ( ! $this->is_content_insert( FALSE, FALSE ) )
			return;

		if ( ! $this->is_page_content_insert() )
			return;

		if ( ! $html = $this->get_estimated_for_post() )
			return;

		$this->wrap_content_insert(
			Core\HTML::small( $html, 'text-muted' ),
			'd-inline-flex', // `clearfix`
		);
	}

	private function _get_post_wordcount( int $post_id, bool $update = FALSE ): int
	{
		$content = get_post_field( 'post_content', $post_id, 'raw' );

		if ( 'ignore' == $this->get_setting( 'teaser', 'include' )
			|| Core\Text::has( $content, '<!--noteaser-->' ) ) {

			if ( preg_match( '/<!--more(.*?)?-->/', $content, $matches ) ) {
				$content = explode( $matches[0], $content, 2 );
				$content = $content[1];
			}
		}

		$wordcount = Core\Text::wordCountUTF8( $content );

		if ( $update )
			update_post_meta( $post_id, $this->constant( 'metakey_post_wordcount' ), $wordcount );

		return $wordcount;
	}

	private function _fetch_postmeta( int $post_id, mixed $fallback = FALSE ): mixed
	{
		return $this->fetch_postmeta( $post_id, $fallback, $this->constant( 'metakey_post_wordcount' ) );
	}

	#[\Deprecated( 'USE `get_estimated_for_post()`' )]
	public function get_estimated( int $post_id, ?string $prefix = NULL ): string
	{
		return $this->get_estimated_for_post( $post_id, $prefix );
	}

	public function get_estimated_for_post( mixed $post = NULL, ?string $prefix = NULL, bool $check = TRUE ): false|string
	{
		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		if ( ! $wordcount = $this->_fetch_postmeta( $post->ID ) )
			$wordcount = $this->_get_post_wordcount( $post->ID, TRUE );

		if ( $check && ( $this->get_setting( 'min_words', 250 ) > $wordcount ) )
			return FALSE;

		return self::spc(
			$prefix ?? $this->get_setting_fallback( 'prefix', _x( 'Estimated read time:', 'Setting Default', 'geditorial-estimated' ) ),
			$this->get_time_estimated( $wordcount, TRUE ),
		);
	}

	public function get_time_estimated( $wordcount = 0, $info = TRUE )
	{
		$avgtime = $this->get_setting( 'average', 250 );
		$minutes = floor( (int) $wordcount / (int) $avgtime );

		if ( $minutes < 1 )
			$estimated = __( 'less than 1 minute', 'geditorial-estimated' );
		else
			$estimated = sprintf(
				/* translators: `%s`: number of minutes */
				_n( '%s minute', '%s minutes', $minutes, 'geditorial-estimated' ),
				Core\Number::localize( $minutes ),
			);

		if ( $info )
			return '<span data-bs-toggle="tooltip" title="'.Core\HTML::escape( sprintf(
				/* translators: `%s`: average word count */
				_x( 'If you try to read %s words per minute.', 'Title Attr', 'geditorial-estimated' ),
				Core\Number::format( $avgtime ),
			) ).'">'.$estimated.'</span>';

		return $estimated;
	}
}

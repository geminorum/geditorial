<?php namespace geminorum\gEditorial\Services;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\WordPress;

class HeaderButtons extends gEditorial\Service
{
	public static function setup(): void
	{
		if ( ! is_admin() )
			return;

		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'admin_enqueue_scripts' ], 9, 1 );
	}

	public static function register( string $name, array $arguments = [], bool $override = FALSE ): false|string
	{
		global $gEditorialHeaderButtons;

		if ( empty( $gEditorialHeaderButtons ) )
			$gEditorialHeaderButtons = [];

		if ( empty( $name ) )
			return FALSE;

		if ( ! $override && array_key_exists( $name, $gEditorialHeaderButtons ) )
			return $name;

		$gEditorialHeaderButtons[$name] = self::parsed( [
			'html'  => FALSE, // will override the whole link!
			'name'  => $name,
			'text'  => $name,
			'title' => NULL,
			'id'    => FALSE,
			'link'  => FALSE,
			'class' => FALSE,
			'icon'  => FALSE,
			'data'  => [],

			'priority'       => 10,
			'cap_check'      => FALSE,   // bool or cap
			'hide_in_search' => TRUE,
			'newtab'         => FALSE,
			'compact'        => NULL,    // displays icon only
		], $arguments );

		return $name;
	}

	public static function admin_enqueue_scripts( string $hook_suffix ): void
	{
		global $gEditorialHeaderButtons;

		if ( empty( $gEditorialHeaderButtons ) )
			return;

		$buttons = $gEditorialHeaderButtons;
		$search  = self::req( 's' );
		$args    = [ 'buttons' => [] ];

		if ( count( $buttons ) > 1 )
			$buttons = Core\Arraay::sortByPriority( $buttons, 'priority' );

		foreach ( $buttons as $name => $button ) {

			if ( $search && ! empty( $button['hide_in_search'] ) )
				continue;

			if ( ! empty( $button['cap_check'] ) && ! WordPress\User::cuc( $button['cap_check'] ) )
				continue;

			if ( ! empty( $button['icon'] ) ) {

				if ( empty( $button['compact'] ) ) {

					$button['text'] = sprintf(
						// NOTE: better not to have space between icon and text
						'%s<span class="-text">%s</span>',
						Icons::get( $button['icon'] ),
						$button['text'],
					);

				} else {

					$button['title'] = Core\Text::glued( [
						WordPress\Strings::makeTitleAttribute( '', $button['text'] ),
						$button['title'],
					], ': ' );

					$button['text'] = Icons::get( $button['icon'] );
				}
			}

			if ( ! empty( $button['html'] ) )
				$args['buttons'][] = $button['html'];

			else
				$args['buttons'][] = Core\HTML::tag( 'a', [
					'id'     => $button['id'],
					'data'   => $button['data'],
					'href'   => $button['link'] ?: '#',
					'title'  => $button['title'] ?: FALSE,
					'target' => $button['newtab'] ? '_blank': FALSE,
					'class'  => Core\HTML::attrClass(
						'-header-button'   ,  // WTF: should not use `.button`!
						'page-title-action',  // WP core class
						empty( $button['icon'] ) ? '' : ( empty( $button['compact'] ) ? '-has-icon' : '-only-icon' ),
						empty( $button['compact'] ) ? '' : '-compact-mode',
						$button['class'],
					),
				], Core\Text::trim( $button['text'] ) );
		}

		gEditorial\Scripts::enqueue( self::dot( 'admin', 'headerbuttons', 'all' ) );
		AssetRegistry::enqueue_asset_config( $args, 'headerbuttons' );
	}
}

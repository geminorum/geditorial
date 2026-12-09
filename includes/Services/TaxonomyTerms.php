<?php namespace geminorum\gEditorial\Services;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\WordPress;

class TaxonomyTerms extends gEditorial\Service
{
	const KEEP_ALL_TERMS = 'keep_all_terms';

	public static function setup(): void
	{
		add_filter( 'gnetwork_taxonomy_display_delete_empties', [ __CLASS__, 'gnetwork_display_delete' ], 9, 3 );
		add_filter( 'gnetwork_taxonomy_display_delete_onesies', [ __CLASS__, 'gnetwork_display_delete' ], 9, 3 );

		add_action( self::hook( 'show_taxonomy_navigation' ), [ __CLASS__, 'show_taxonomy_navigation' ], 10, 3 );
	}

	public static function gnetwork_display_delete( bool $display, string $taxonomy, object $object ): bool
	{
		if ( ! empty( $object->{static::KEEP_ALL_TERMS} ) )
			return FALSE;

		return $display;
	}

	/**
	 * Shows the navigation tree for given taxonomy.
	 *
	 * @example `do_action( 'geditorial_show_taxonomy_navigation', 'product', 'product_cat' );`
	 *
	 * @param string $posttype
	 * @param string $taxonomy
	 * @param int $parent_term
	 * @return void
	 */
	public static function show_taxonomy_navigation( string $posttype = 'post', string $taxonomy = 'category', int $parent_term = 0 ): void
	{
		$html = '';

		if ( 0 !== $parent_term && ! term_exists( $parent_term, $taxonomy ) )
			$parent_term = 0; // Check if parent term exists.

		if ( is_taxonomy_hierarchical( $taxonomy ) )
			$html = self::get_taxonomy_hierarchy( $posttype, $taxonomy, $parent_term );

		echo $html;
	}

	/**
	 * Get taxonomy hierarchy
	 * TODO: styles: https://github.com/mrleemon/rather-simple-taxonomy-navigation/blob/main/style.css
	 *
	 * @source https://github.com/mrleemon/rather-simple-taxonomy-navigation/
	 *
	 * @param string $posttype
	 * @param string $taxonomy
	 * @param integer $parent_term
	 * @param integer $depth
	 * @return string
	 */
	public static function get_taxonomy_hierarchy( string $posttype, string $taxonomy, int $parent_term = 0, int $depth = 0 ): string
	{
		$html     = '';
		$taxonomy = is_array( $taxonomy ) ? array_shift( $taxonomy ) : $taxonomy;
		$queried  = get_queried_object_id();
		$terms    = get_terms( [
			'taxonomy'   => $taxonomy,
			'parent'     => $parent_term,
			'order_by'   => 'name',
			'hide_empty' => TRUE,
		] );

		if ( $terms ) {

			if ( 0 === $depth )
				$html.= '<nav class="taxonomy-navigation">';

			$all_link = $parent_term > 0
				? WordPress\Term::link( $parent_term )
				: WordPress\PostType::link( $posttype );

			$html.= '<ul class="-terms">';
			$html.= '<li><a href="'.esc_url( $all_link ).'">'.esc_html_x( 'All', 'Service: Taxonomy Terms', 'geditorial' ).'</a></li>';

			foreach ( $terms as $term ) {
				$li_classes = [ 'term-item' ];

				$li_classes[] = $term->term_id === $queried ? 'current-term' : '';
				$li_classes[] = term_is_ancestor_of( $term->term_id, $queried, $taxonomy ) ? 'current-term-parent' : '';

				$html.= '<li class="'.Core\HTML::prepClass( $li_classes ).'">';
					$html.= '<a href="'.esc_url( WordPress\Term::link( $term ) ).'">'.WordPress\Term::title( $term ).'</a>';
						$html.= self::get_taxonomy_hierarchy( $posttype, $taxonomy, $term->term_id, $depth + 1 );
					$html.= '</a>';
				$html.= '</li>';
			}

			$html.= '</ul>';

			if ( 0 === $depth )
				$html.= '</nav>';
		}

		return $html;
	}
}

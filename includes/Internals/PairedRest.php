<?php namespace geminorum\gEditorial\Internals;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

trait PairedRest
{
	protected function pairedrest_register_rest_route( mixed $object ): bool
	{
		if ( empty( $object->show_in_rest ) )
			return FALSE;

		return add_action( 'rest_api_init',
			function () use ( $object ) {

				// TODO: endpoints for adding paired by identifier

				register_rest_route( $object->rest_namespace,
					sprintf( '/%s/(?P<parent>[\d]+)/%s',
						$object->rest_base,
						Services\Paired::PAIRED_REST_FROM,
					),
					[
						'args' => [
							'parent' => Services\RestAPI::defineArgument_postid( _x( 'The ID for the parent of the paired.', 'Internal: PairedRest', 'geditorial' ) ),
						],
						[
							'methods'             => \WP_REST_Server::READABLE,
							'callback'            => [ $this, 'pairedrest_get_posts' ],
							'permission_callback' => [ $this, 'pairedrest_get_posts_permissions_check' ],
							// `'args'                => $this->pairedrest_get_collection_params(), // TODO`
						],
						[
							'methods'             => \WP_REST_Server::CREATABLE,
							'callback'            => [ $this, 'pairedrest_connect_post' ],
							'permission_callback' => [ $this, 'pairedrest_connect_post_permissions_check' ],
							// `'args'                => $this->pairedrest_get_endpoint_args_for_item_schema( WP_REST_Server::CREATABLE ),`
						],
						[
							'methods'             => \WP_REST_Server::DELETABLE,
							'callback'            => [ $this, 'pairedrest_disconnect_post' ],
							'permission_callback' => [ $this, 'pairedrest_disconnect_post_permissions_check' ],
							// `'args'                => $this->pairedrest_get_endpoint_args_for_item_schema( WP_REST_Server::DELETABLE ),`
						],
						// `'schema' => [ $this, 'pairedrest_get_public_item_schema' ], // TODO`
					],
				);
			}, 999 );
	}

	public function pairedrest_get_posts_permissions_check( object $request ): bool|object
	{
		if ( ! WordPress\Post::can( (int) $request['parent'], 'read_post' ) )
			return Services\RestAPI::getErrorForbidden();

		// if ( ! $this->role_can( 'paired' ) ) // FIXME
		// 	return Services\RestAPI::getErrorForbidden();

		return TRUE;
	}

	public function pairedrest_connect_post_permissions_check( object $request ): bool|object
	{
		if ( ! WordPress\Post::can( (int) $request['parent'], 'edit_post' ) )
			return Services\RestAPI::getErrorForbidden();

		// if ( ! $this->role_can( 'assign' ) ) // FIXME
		// 	return Services\RestAPI::getErrorForbidden();

		return TRUE;
	}

	public function pairedrest_disconnect_post_permissions_check( object $request ): bool|object
	{
		if ( ! WordPress\Post::can( (int) $request['parent'], 'edit_post' ) )
			return Services\RestAPI::getErrorForbidden();

		// if ( ! $this->role_can( 'assign' ) ) // FIXME
		// 	return Services\RestAPI::getErrorForbidden();

		return TRUE;
	}

	public function pairedrest_get_posts( object $request ): mixed
	{
		if ( ! $parent = WordPress\Post::get( (int) $request['parent'] ) )
			return Services\RestAPI::getErrorSomethingIsWrong();

		if ( ! $posts = $this->paired_all_connected_to( $parent, 'restapi' ) )
			return rest_ensure_response( [] );

		$data = [];

		foreach ( $posts as $post ) {

			$prepped = [
				'id'    => $post->ID,
				'title' => WordPress\Post::title( $post ),
				'link'  => WordPress\Post::link( $post ),
			];

			// @hook `geditorial_pairedrest_prepped_post`
			$filtered = apply_filters( $this->hook_base( 'pairedrest', 'prepped_post' ),
				$prepped,
				$post,
				$parent,
			);

			if ( $filtered )
				$data[] = (object) $filtered;
		}

		return rest_ensure_response( $data );
	}

	public function pairedrest_connect_post( object $request ): mixed
	{
		if ( ! $constants = $this->paired_get_constants() )
			return Services\RestAPI::getErrorSomethingIsWrong();

		$raw       = $request->get_json_params();
		$parent    = WordPress\Post::get( (int) $request['parent'] );
		$posts_ids = Core\Arraay::pluck( $raw, 'id' );

		WordPress\Taxonomy::disableTermCounting();
		Services\LateChores::termCountCollect();

		$result = $this->paired_do_connection( 'store',
			$posts_ids,
			$parent->ID,
			$constants[0],
			$constants[1],
			(bool) $this->get_setting( 'multiple_instances' ),
		);

		if ( FALSE === $result )
			return Services\RestAPI::getErrorSomethingIsWrong();

		// @hook `geditorial_pairedrest_post_connected`
		do_action( $this->hook_base( 'pairedrest', 'post', 'connected' ),
			$posts_ids,
			Core\Arraay::pluck( $raw, 'meta', 'id' ),
			$parent,
			$constants,
			$this->constant( $constants[0] ),
			$this->constant( $constants[1] ),
			(bool) $this->get_setting( 'multiple_instances' ),
		);

		// NOTE: must return the endpoint as `get`
		return $this->pairedrest_get_posts( $request );
	}

	public function pairedrest_disconnect_post( object $request ): mixed
	{
		if ( ! $constants = $this->paired_get_constants() )
			return Services\RestAPI::getErrorSomethingIsWrong();

		$raw       = $request->get_json_params();
		$parent    = WordPress\Post::get( (int) $request['parent'] );
		$posts_ids = Core\Arraay::pluck( $raw, 'id' );

		WordPress\Taxonomy::disableTermCounting();
		Services\LateChores::termCountCollect();

		$result = $this->paired_do_connection( 'remove',
			$posts_ids,
			$parent->ID,
			$constants[0],
			$constants[1],
			(bool) $this->get_setting( 'multiple_instances' ),
		);

		if ( FALSE === $result )
			return Services\RestAPI::getErrorSomethingIsWrong();

		// @hook `geditorial_pairedrest_post_disconnected`
		do_action( $this->hook_base( 'pairedrest', 'post', 'disconnected' ),
			$posts_ids,
			Core\Arraay::pluck( $raw, 'meta', 'id' ),
			$parent,
			$constants,
			$this->constant( $constants[0] ),
			$this->constant( $constants[1] ),
			(bool) $this->get_setting( 'multiple_instances' ),
		);

		// NOTE: must return the endpoint as `get`
		return $this->pairedrest_get_posts( $request );
	}
}

<?php namespace geminorum\gEditorial\Modules\Cartable;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gEditorial;
use geminorum\gEditorial\Core;
use geminorum\gEditorial\Internals;
use geminorum\gEditorial\Services;
use geminorum\gEditorial\WordPress;

class Cartable extends gEditorial\Module
{
	use Internals\CoreAdmin;
	use Internals\CoreDashboard;
	use Internals\CoreMenuPage;
	use Internals\CoreUsers;

	protected $disable_no_posttypes = TRUE;
	protected $priority_admin_menu  = 90;

	protected $support_users  = FALSE;
	protected $support_groups = FALSE;
	protected $support_types  = FALSE;
	protected $before_terms   = [];

	public static function module(): array
	{
		return [
			'name'     => 'cartable',
			'title'    => _x( 'Cartable', 'Modules: Cartable', 'geditorial-admin' ),
			'desc'     => _x( 'Customized Content Folders', 'Modules: Cartable', 'geditorial-admin' ),
			'icon'     => 'portfolio',
			'access'   => 'beta',
			'frontend' => FALSE,
		];
	}

	protected function get_global_settings(): array
	{
		$roles = $this->get_settings_default_roles();

		$settings = [
			'posttypes_option' => 'posttypes_option',
			'_general' => [
				[
					'field'       => 'support_users',
					'title'       => _x( 'User Cartables', 'Setting Title', 'geditorial-cartable' ),
					'description' => _x( 'Enables cartables based on registered users.', 'Setting Description', 'geditorial-cartable' ),
				],
				[
					'field'       => 'support_groups',
					'title'       => _x( 'Group Cartables', 'Setting Title', 'geditorial-cartable' ),
					'description' => _x( 'Enables cartables based on custom groups. Needs <i>Users</i> module.', 'Setting Description', 'geditorial-cartable' ),
				],
				[
					'field'       => 'support_types',
					'title'       => _x( 'Type Cartables', 'Setting Title', 'geditorial-cartable' ),
					'description' => _x( 'Enables cartables based on custom types.', 'Setting Description', 'geditorial-cartable' ),
				],
			],
		];

		if ( $this->support_users )
			$settings['_roles'][] = [
				'field'       => 'map_cap_user',
				'title'       => _x( 'Map User Capabilities', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Gives access to edit posts based on user cartables.', 'Setting Description', 'geditorial-cartable' ),
			];

		if ( $this->support_groups )
			$settings['_roles'][] = [
				'field'       => 'map_cap_group',
				'title'       => _x( 'Map Group Capabilities', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Gives access to edit posts based on group cartables.', 'Setting Description', 'geditorial-cartable' ),
			];

		if ( $this->support_users )
			$settings['_roles']['excluded_roles'] = [
				_x( 'Roles that excluded from cartables.', 'Setting Description', 'geditorial-cartable' ),
				array_merge( $roles, [ 'subscriber' ] ),
 			];

		if ( $this->support_users )
			$settings['_roles'][] = [
				'field'       => 'view_user_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'View User Cartable', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that can view user cartables.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_groups )
			$settings['_roles'][] = [
				'field'       => 'view_group_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'View Group Cartable', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that can view group cartables.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_types )
			$settings['_roles'][] = [
				'field'       => 'view_type_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'View Type Cartable', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that can view type cartables.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_users )
			$settings['_roles'][] = [
				'field'       => 'assign_user_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'Assign User Cartables', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that can assign user cartables.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_groups )
			$settings['_roles'][] = [
				'field'       => 'assign_group_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'Assign Group Cartables', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that can assign gorup cartables.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_types )
			$settings['_roles'][] = [
				'field'       => 'assign_type_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'Assign Type Cartables', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that can assign type cartables.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_groups )
			$settings['_roles'][] = [
				'field'       => 'restricted_roles',
				'type'        => 'checkboxes',
				'title'       => _x( 'Restricted Groups', 'Setting Title', 'geditorial-cartable' ),
				'description' => _x( 'Roles that restricted to their group users.', 'Setting Description', 'geditorial-cartable' ),
				'values'      => $roles,
			];

		if ( $this->support_users )
			$settings['_editpost']['display_threshold'] = _x( 'Maximum number of users to display the search box.', 'Setting Description', 'geditorial-cartable' );

		$settings['_dashboard'] = [
			'dashboard_widgets',
			'dashboard_statuses',
			'dashboard_authors',
			'dashboard_count',
		];

		return $settings;
	}

	protected function get_global_constants(): array
	{
		return [
			'user_taxonomy'  => 'cartable_user',
			'group_taxonomy' => 'cartable_group',
			'type_taxonomy'  => 'cartable_type',
			'group_ref'      => 'user_group',       // Reference to the constant in `Users` module
		];
	}

	protected function get_global_strings(): array
	{
		return [
			'metabox' => [
				// `'metabox_title'  => _x( 'Cartable', 'MetaBox Title', 'geditorial-cartable' ),`
				// `'metabox_action' => _x( 'View All', 'MetaBox Action', 'geditorial-cartable' ),`
				'mainbox_title'  => _x( 'Cartable', 'MetaBox Title', 'geditorial-cartable' ),
			],
			'noops' => [
				'type_taxonomy' => _n_noop( 'Cartable Type', 'Cartable Types', 'geditorial-cartable' ),
			],
		];
	}

	public function init(): void
	{
		parent::init();

		if ( $this->get_setting( 'support_users' ) ) {

			$this->register_taxonomy( 'user_taxonomy', [
				'hierarchical' => TRUE,
				'public'       => FALSE,
				'rewrite'      => FALSE,
				'show_ui'      => FALSE,
				'meta_box_cb'  => FALSE,
				'capabilities' => [
					'manage_terms' => $this->caps['settings'],
					'edit_terms'   => $this->caps['settings'],
					'delete_terms' => $this->caps['settings'],
					'assign_terms' => self::und( 'assign', $this->constant( 'user_taxonomy' ) ),
				],
			], NULL, [
				'keep_all_terms' => TRUE,
				'custom_icon'    => 'admin-users',
			] );

			// new term for new users
			$this->action( 'add_user_to_blog', 3 );

			$this->support_users = TRUE;
		}

		if ( $this->get_setting( 'support_groups' ) )
			$this->action_module( 'users', 'init' );

		if ( $this->get_setting( 'support_types' ) ) {

			$this->register_taxonomy( 'type_taxonomy', [
				'hierarchical' => TRUE,
				'public'       => FALSE,
				'rewrite'      => FALSE,
				'show_in_menu' => FALSE,
				'capabilities' => [
					'manage_terms' => $this->caps['settings'],
					'edit_terms'   => $this->caps['settings'],
					'delete_terms' => $this->caps['settings'],
					'assign_terms' => self::und( 'assign', $this->constant( 'type_taxonomy' ) ),
				],
			], NULL, [
				'custom_icon'    => 'tag',
				'keep_all_terms' => TRUE,
			] );

			$this->support_types = TRUE;
		}

		$this->filter( 'map_meta_cap', 4 );
	}

	public function users_init( object $options ): void
	{
		if ( empty( $options->settings['user_groups'] ) )
			return;

		$this->register_taxonomy( 'group_taxonomy', [
			'hierarchical' => TRUE,
			'public'       => FALSE,
			'rewrite'      => FALSE,
			'show_ui'      => FALSE,
			'capabilities' => [
				'manage_terms' => $this->caps['settings'],
				'edit_terms'   => $this->caps['settings'],
				'delete_terms' => $this->caps['settings'],
				'assign_terms' => self::und( 'assign', $this->constant( 'group_taxonomy' ) ),
			],
		], NULL, [
			'custom_icon'    => 'groups',
			'keep_all_terms' => TRUE,
		] );

		$this->filter( 'wp_update_term_data', 4 );
		add_action( 'edited_'.$this->constant( 'group_ref' ), [ $this, 'edited_term' ], 10, 2 );

		$this->support_groups = TRUE;
	}

	public function map_meta_cap( array $caps, string $cap, int $user_id, array $args ): array
	{
		// hack to bypass the dumb `_wp_translate_postdata()`
		if ( isset( $_POST['post_type'] )
			&& $this->posttype_supported( $_POST['post_type'] ) ) {

			$posttype = WordPress\PostType::object( $_POST['post_type'] );

			// override the cap
			if ( $cap === $posttype->cap->edit_others_posts )
				$cap = 'edit_post';

			if ( isset( $_POST['post_ID'] ) && empty( $args[0] ) )
				$args[0] = (int) $_POST['post_ID'];
		}

		switch ( $cap ) {

			case 'assign_'.$this->constant( 'user_taxonomy' ):

				if ( $this->support_users )
					return $this->role_can( 'assign_user', $user_id )
						? [ 'exist' ]
						: [ 'do_not_allow' ];

			break;
			case 'assign_'.$this->constant( 'group_taxonomy' ):

				if ( $this->support_groups )
					return $this->role_can( 'assign_group', $user_id )
						? [ 'exist' ]
						: [ 'do_not_allow' ];

			break;
			case 'assign_'.$this->constant( 'type_taxonomy' ):

				if ( $this->support_types )
					return $this->role_can( 'assign_type', $user_id )
						? [ 'exist' ]
						: [ 'do_not_allow' ];

			break;
			case 'read_post':
			case 'read_page':
			case 'edit_post':
			case 'edit_page':
			case 'delete_post':
			case 'delete_page':
			// case 'publish_post':

				if ( empty( $args[0] ) )
					return $caps;

				if ( ! $post = WordPress\Post::get( $args[0] ) )
					return $caps;

				if ( ! $this->posttype_supported( $post->post_type ) )
					return $caps;

				if ( $this->support_users && $this->get_setting( 'map_cap_user' ) ) {

					$user = get_user_by( 'id', $user_id )->user_login;

					if ( in_array( $user, $this->get_users( $post->ID ) ) )
						return [ 'exist' ];
				}

				if ( $this->support_groups && $this->get_setting( 'map_cap_group' ) ) {

					foreach ( $this->get_groups( $post->ID ) as $group )
						if ( is_object_in_term( $user_id, $this->constant( 'group_ref' ), $group ) )
							return [ 'exist' ];
				}
		}

		return $caps;
	}

	public function setup_ajax(): bool
	{
		if ( $posttype = $this->is_inline_save_posttype( $this->posttypes() ) )
			$this->_hook_tweaks_column_attr( $posttype );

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
		if ( $this->is_screen_taxonomy( 'type_taxonomy', $screen ) ) {

			$this->_hook_parentfile_for_optionsgeneralphp();

		} else if ( $this->posttype_supported( $screen->post_type ) ) {

			if ( 'edit' === $screen->base ) {

				$this->_hook_tweaks_column_attr( $screen->post_type );

			} else if ( 'post' === $screen->base ) {

				$this->class_metabox( $screen, 'mainbox' );
				add_meta_box( $this->classs( 'mainbox' ),
					// `$this->get_meta_box_title( 'users', $this->get_adminpage_url( TRUE, [], 'adminmenu' ), TRUE ),`
					$this->get_string( self::und( 'mainbox', 'title' ), FALSE, 'metabox', $this->module->title ),
					[ $this, 'render_mainbox_metabox' ],
					$screen,
					'side',
					'high'
				);

				if ( $this->support_types )
					$this->action_self( 'render_metabox', 2, 10, 'types' );

				if ( $this->support_groups )
					$this->action_self( 'render_metabox', 2, 10, 'groups' );

				if ( $this->support_users )
					$this->action_self( 'render_metabox', 2, 10, 'users' );
			}
		}
	}

	public function admin_menu(): void
	{
		if ( $this->support_types )
			$this->_hook_menu_taxonomy( 'type_taxonomy', 'options-general.php' );

		if ( ! $this->support_users
			&& ! $this->support_groups
			&& ! $this->support_types )
				return;

		$user_id = get_current_user_id();

		if ( $this->role_can( 'view_user', $user_id )
			|| $this->role_can( 'view_group', $user_id )
			|| $this->role_can( 'type_group', $user_id ) ) {

			add_submenu_page(
				'index.php',
				sprintf(
					/* translators: `%s`: system string */
					_x( '%s Cartables', 'Page Title', 'geditorial-cartable' ),
					gEditorial\Plugin::system(),
				),
				_x( 'My Cartables', 'Menu Title', 'geditorial-cartable' ),
				'read',
				$this->get_adminpage_url( FALSE ),
				[ $this, 'admin_cartable_page' ],
			);
		}
	}

	public function admin_cartable_page(): bool
	{
		$context ??= 'listtable';
		$user    = wp_get_current_user();
		$uri     = $this->get_adminpage_url( TRUE, [], 'adminmenu' );

		$sub  = $slug = $_context = FALSE;
		$subs = [];

		if ( $this->support_users && $this->role_can( 'view_user', $user->ID ) ) {

			$sub      = 'personal';
			$slug     = $user->user_login;
			$_context = 'user';

			$subs['personal'] = _x( 'Personal', 'Sub', 'geditorial-cartable' );
		}

		if ( $this->support_groups && $this->role_can( 'view_group', $user->ID ) ) {

			foreach ( $this->get_user_groups( $user->ID ) as $term ) {

				if ( ! count( $subs ) ) {
					$sub      = 'group-'.$term->slug;
					$slug     = $term->slug;
					$_context = 'group';
				}

				$subs['group-'.$term->slug] = [
					'title' => Core\HTML::escape( $term->name ),
					'args'  => [
						'sub'     => 'group-'.$term->slug,
						'context' => 'group',
						'slug'    => $term->slug,
					],
				];
			}
		}

		if ( $this->support_types && $this->role_can( 'type_group', $user->ID ) ) {

			foreach ( $this->get_types( FALSE, TRUE ) as $term ) {

				if ( ! count( $subs ) ) {
					$sub      = 'type-'.$term->slug;
					$slug     = $term->slug;
					$_context = 'type';
				}

				$subs['type-'.$term->slug] = [
					'title' => Core\HTML::escape( $term->name ),
					'args'  => [
						'sub'     => 'type-'.$term->slug,
						'context' => 'type',
						'slug'    => $term->slug,
					],
				];
			}
		}

		gEditorial\Settings::wrapOpen( $this->key, $context );

			gEditorial\Settings::headerTitle( $context, sprintf(
				/* translators: `%s`: system string */
				_x( '%s Cartables', 'Page Title', 'geditorial-cartable' ),
				gEditorial\Plugin::system(),
			), FALSE );

			$_context = self::req( 'context', $_context );
			$slug    = 'user' == $_context ? $slug : self::req( 'slug', $slug ); // prevents access to other users

			$current = WordPress\Term::get( $slug, $this->constant( $_context.'_taxonomy' ) );

			if ( $current && 'group' == $_context && $this->role_can( 'restricted', NULL, FALSE, FALSE ) ) {

				// prevents access to other groups
				if ( ! in_array( $current->slug, Core\Arraay::pluck( $this->get_user_groups( $user->ID ), 'slug' ) ) )
					$current = FALSE;
			}

			if ( $current && count( $subs ) ) {

				Core\HTML::headerNav( $uri, self::req( 'sub', $sub ), $subs );

				$this->tableCartable( $current, $_context );

			} else {

				echo gEditorial\Plugin::wrong();
			}

			$this->settings_signature( $context );
		gEditorial\Settings::wrapClose( TRUE, $context );

		return TRUE;
	}

	private function _hook_tweaks_column_attr( string $posttype ): void
	{
		if ( $this->support_users && $this->role_can( 'view_user' ) )
		$this->coreadmin__hook_tweaks_column_attr( $posttype, 20, 'users' );

		if ( $this->support_groups && $this->role_can( 'view_group' ) )
			$this->coreadmin__hook_tweaks_column_attr( $posttype, 20, 'groups' );

		if ( $this->support_types && $this->role_can( 'view_type' ) )
			$this->coreadmin__hook_tweaks_column_attr( $posttype, 20, 'types' );
	}

	public function tweaks_column_attr_users( object $post, string $before = '', string $after = '' ): void
	{
		if ( ! $users = $this->get_users( $post->ID ) )
			return;

		printf( $before, '-cartable-users' );

			echo $this->get_column_icon( FALSE, 'portfolio', _x( 'User Cartables', 'Row Icon Title', 'geditorial-cartable' ) );

			$list = [];

			foreach ( $users as $slug )
				if ( $user = get_user_by( 'login', $slug ) )
					$list[] = Core\HTML::escape( $user->display_name ); // FIXME: make clickable

			echo WordPress\Strings::getJoined( $list );
		echo $after;
	}

	public function tweaks_column_attr_groups( object $post, string $before = '', string $after = '' ): void
	{
		if ( ! $groups = $this->get_groups( $post->ID ) )
			return;

		printf( $before, '-cartable-groups' );

			echo $this->get_column_icon( FALSE, 'groups', _x( 'Group Cartables', 'Row Icon Title', 'geditorial-cartable' ) );

			$list = [];

			foreach ( $groups as $slug )
				if ( $term = get_term_by( 'slug', $slug, $this->constant( 'group_taxonomy' ) ) )
					$list[] = Core\HTML::escape( $term->name ); // FIXME: make clickable

			echo WordPress\Strings::getJoined( $list );
		echo $after;
	}

	public function tweaks_column_attr_types( object $post, string $before = '', string $after = '' ): void
	{
		if ( ! $types = $this->get_types( $post->ID ) )
			return;

		printf( $before, '-cartable-types' );

			echo $this->get_column_icon( FALSE, 'portfolio', _x( 'Type Cartables', 'Row Icon Title', 'geditorial-cartable' ) );

			$list = [];

			foreach ( $types as $slug )
				if ( $term = get_term_by( 'slug', $slug, $this->constant( 'type_taxonomy' ) ) )
					$list[] = Core\HTML::escape( $term->name ); // FIXME: make clickable

			echo WordPress\Strings::getJoined( $list );
		echo $after;
	}

	public function dashboard_widgets(): void
	{
		$user_id = get_current_user_id();

		if ( $this->support_users && $this->role_can( 'view_user', $user_id ) ) {

			$title = _x( 'Your Personal Cartable', 'Dashboard Widget Title', 'geditorial-cartable' );
			$title.= WordPress\MetaBox::markupTitleAction( [
				'title' => _x( 'Click to view all items in this cartable', 'Dashboard Widget Title Action', 'geditorial-cartable' ),
				'link'  => _x( 'All Items', 'Dashboard Widget Title Action', 'geditorial-cartable' ),
				'url'   => $this->get_adminpage_url( TRUE, [], 'adminemnu' ),
			] );

			$this->add_dashboard_widget(
				'user-cartable',
				$title,
				'refresh',
				[
					'context' => 'user',
					'slug'    => get_user_by( 'id', $user_id )->user_login,
				],
				[ $this, 'render_widget_summary' ],
			);
		}

		if ( $this->support_groups && $this->role_can( 'view_group', $user_id ) ) {

			foreach ( $this->get_user_groups( $user_id ) as $term ) {

				$title = sprintf(
					/* translators: `%s`: term name placeholder */
					_x( 'Cartable: %s', 'Dashboard Widget Title', 'geditorial-cartable' ),
					$term->name,
				);

				$title.= WordPress\MetaBox::markupTitleAction( [
					'title' => _x( 'Click to view all items in this cartable', 'Dashboard Widget Title Action', 'geditorial-cartable' ),
					'link'  => _x( 'All Items', 'Dashboard Widget Title Action', 'geditorial-cartable' ),
					'url'   => $this->get_adminpage_url( TRUE, [
						'context' => 'group',
						'sub'     => 'group-'.$term->slug,
						'slug'    => $term->slug,
					], 'adminmenu' ),
				] );

				$this->add_dashboard_widget(
					self::dsh( 'group-cartable', $term->term_id ),
					$title,
					'refresh',
					[
						'context' => 'group',
						'slug'    => $term->slug,
					],
					[ $this, 'render_widget_summary' ],
				);
			}
		}

		if ( $this->support_types && $this->role_can( 'view_type', $user_id ) ) {

			foreach ( $this->get_types( FALSE, TRUE ) as $term ) {

				$title = sprintf(
					/* translators: `%s`: term name placeholder */
					_x( 'Cartable: %s', 'Dashboard Widget Title', 'geditorial-cartable' ),
					$term->name,
				);

				$title.= WordPress\MetaBox::markupTitleAction( [
					'title' => _x( 'Click to view all items in this cartable', 'Dashboard Widget Title Action', 'geditorial-cartable' ),
					'link'  => _x( 'All Items', 'Dashboard Widget Title Action', 'geditorial-cartable' ),
					'url'   => $this->get_adminpage_url( TRUE, [
						'context' => 'type',
						'sub'     => 'type-'.$term->slug,
						'slug'    => $term->slug,
					], 'adminmenu' ),
				] );

				$this->add_dashboard_widget(
					self::dsh( 'type-cartable', $term->term_id ),
					$title,
					'refresh',
					[
						'context' => 'type',
						'slug'    => $term->slug,
					],
					[ $this, 'render_widget_summary' ],
				);
			}
		}
	}

	protected function handle_settings_extra_buttons( ?string $module = NULL ): void
	{
		if ( isset( $_POST['sync_terms'] ) )
			$this->do_sync_terms();
	}

	protected function register_settings_extra_buttons( ?string $module = NULL ): void
	{
		$this->register_button(
			'sync_terms',
			_x( 'Sync Users & Groups', 'Button', 'geditorial-cartable' ),
		);
	}

	protected function do_sync_terms()
	{
		if ( ! $this->nonce_verify( 'settings' ) )
			return;

		$count  = 0;

		if ( $this->support_users ) {

			$site   = gEditorial()->user();
			$admins = get_super_admins();

			foreach ( $this->get_blog_users() as $user ) {

				if ( $site == $user->ID )
					continue;

				if ( in_array( $user->user_login, $admins ) )
					continue;

				if ( WordPress\Term::add( $user->user_login, $this->constant( 'user_taxonomy' ), FALSE ) )
					++$count;
			}
		}

		if ( $this->support_groups )
			foreach ( WordPress\Taxonomy::getTerms( $this->constant( 'group_ref' ), FALSE, TRUE ) as $group )
				if ( WordPress\Term::add( $group->name, $this->constant( 'group_taxonomy' ), $group->slug ) )
					++$count;

		WordPress\Redirect::doReferer( [
			'message' => 'synced',
			'count'   => $count,
		] );
	}

	public function wp_update_term_data( array $data, int $term_id, string $taxonomy, array $args ): array
	{
		if ( $taxonomy == $this->constant( 'group_ref' ) )
			$this->before_terms[$term_id] = get_term_by( 'id', $term_id, $this->constant( 'group_ref' ) );

		return $data;
	}

	public function edited_term( int $term_id, int $tt_id ): void
	{
		if ( ! isset( $this->before_terms[$term_id] ) )
			return;

		$before = $this->before_terms[$term_id];
		$edited = get_term_by( 'id', $term_id, $this->constant( 'group_ref' ) );

		if ( $mirrored = get_term_by( 'slug', $before->slug, $this->constant( 'group_taxonomy' ) ) )
			wp_update_term( $mirrored->term_id, $this->constant( 'group_taxonomy' ), [
				'name' => $edited->name,
				'slug' => $edited->slug,
			] );
	}

	public function created_term( int $term_id, int $tt_id ): void
	{
		if ( $term = get_term_by( 'id', $term_id, $this->constant( 'group_ref' ) ) )
			wp_insert_term( $term->name, $this->constant( 'group_taxonomy' ), [
				'slug' => $term->slug,
			] );
	}

	public function add_user_to_blog( int $user_id, string $role, int $blog_id ): void
	{
		if ( $this->in_setting( $role, 'excluded_roles' ) )
			return;

		if ( ! $user = get_user_by( 'id', $user_id ) )
			return;

		WordPress\Term::add( $user->user_login, $this->constant( 'user_taxonomy' ), FALSE );
	}

	public function render_widget_summary( ?object $object, array $box ): void
	{
		if ( $this->check_hidden_metabox( $box ) )
			return;

		$term = WordPress\Term::get(
			$box['args']['slug'],
			$this->constant( self::und( $box['args']['context'], 'taxonomy' ) )
		);

		if ( $term )
			$this->tableCartableSummary( $term, $box['args']['context'] );

		else
			gEditorial\Info::renderSomethingIsWrong();
	}

	public function render_mainbox_metabox( object $post, array $box ): void
	{
		if ( $this->check_hidden_metabox( $box, $post->post_type ) )
			return;

		echo $this->wrap_open( '-admin-metabox' );

			if ( 'auto-draft' == $post->post_status )
				Core\HTML::desc( _x( 'You can see cartable details, once you\'ve saved it for the first time.', 'Message', 'geditorial-cartable' ) );

			else if ( has_action( $this->hook( 'render_metabox' ) ) )
				$this->actions( 'render_metabox', $post, $box, NULL, 'mainbox' );

			else
				echo $this->_get_metabox_summary( $post );

		echo '</div>';
	}

	private function _get_metabox_summary( object $post, bool $check_groups = TRUE ): string
	{
		$rows  = [];
		$user  = wp_get_current_user();
		$users = $this->get_users( $post->ID );

		if ( in_array( $user->user_login, $users ) )
			$rows[] = $this->get_column_icon( FALSE, 'portfolio', _x( 'User Cartables', 'Row Icon Title', 'geditorial-cartable' ) )
				._x( 'This currently is on your cartable.', 'Message', 'geditorial-cartable' );

		if ( $check_groups && $this->support_groups ) {

			foreach ( $this->get_groups( $post->ID ) as $group ) {

				if ( is_object_in_term( $user->ID, $this->constant( 'group_ref' ), $group ) ) {

					$rows[] = $this->get_column_icon( FALSE, 'groups', _x( 'Group Cartables', 'Row Icon Title', 'geditorial-cartable' ) )
						._x( 'This currently is on your group cartable.', 'Message', 'geditorial-cartable' );

					break;
				}
			}
		}

		if ( empty( $rows ) )
			$rows[] = _x( 'This currently is <b>not</b> on any of your cartables.', 'Message', 'geditorial-cartable' );

		return Core\HTML::rows( $rows, 'field-wrap -summary' );
	}

	public function render_metabox_users( object $post, array $box ): void
	{
		$users   = [];
		$disable = ! $this->role_can( 'assign_user' );

		if ( $this->support_groups && ! $disable && $this->role_can( 'restricted', NULL, FALSE, FALSE ) ) {

			foreach ( $this->get_user_groups() as $group ) {

				$members = get_objects_in_term( $group->term_id, $this->constant( 'group_ref' ) );

				if ( count( $members ) )
					$users = array_merge( $users, $this->get_blog_users( NULL, $members ) );
			}

			if ( ! count( $users ) ) {
				echo $this->_get_metabox_summary( $post, FALSE );
				return;
			}

		} else {

			$users = $this->get_blog_users();
		}

		$list = gEditorial\MetaBox::checklistUserTerms( $post->ID, [
			'taxonomy'          => $this->constant( 'user_taxonomy' ),
			'posttype'          => $post->post_type,
			'list_only'         => $disable,
			'selected_only'     => $disable,
			'selected_preserve' => TRUE,
		], $users, $this->get_setting( 'display_threshold', 5 ) );

		if ( FALSE === $list )
			echo $this->_get_metabox_summary( $post, FALSE );
	}

	public function render_metabox_groups( object $post, array $box ): void
	{
		$disable = ! $this->role_can( 'assign_group' );

		gEditorial\MetaBox::checklistTerms( $post->ID, [
			'taxonomy'          => $this->constant( 'group_taxonomy' ),
			'posttype'          => $post->post_type,
			'edit'              => FALSE,
			'list_only'         => $disable,
			'selected_only'     => $disable,
			// 'selected_preserve' => TRUE, // NO NEED: only on custom group lists
		] );
	}

	public function render_metabox_types( object $post, array $box ): void
	{
		$disable = ! $this->role_can( 'assign_type' );

		gEditorial\MetaBox::checklistTerms( $post->ID, [
			'taxonomy'          => $this->constant( 'type_taxonomy' ),
			'posttype'          => $post->post_type,
			'edit'              => FALSE,
			'list_only'         => $disable,
			'selected_only'     => $disable,
			// 'selected_preserve' => TRUE, // NO NEED: only on custom group lists
		] );
	}

	private function get_users( int $post_id, bool $object = FALSE, string $key = 'slug' ): array
	{
		return WordPress\Taxonomy::getPostTerms( $this->constant( 'user_taxonomy' ), $post_id, $object, $key );
	}

	private function get_groups( int $post_id, bool $object = FALSE, string $key = 'slug' ): array
	{
		return WordPress\Taxonomy::getPostTerms( $this->constant( 'group_taxonomy' ), $post_id, $object, $key );
	}

	private function get_types( int $post_id, bool $object = FALSE, string $key = 'slug' ): array
	{
		return WordPress\Taxonomy::getPostTerms( $this->constant( 'type_taxonomy' ), $post_id, $object, $key );
	}

	private function get_user_groups( ?int $user_id = NULL )
	{
		$user_id ??= get_current_user_id();

		return wp_get_object_terms( (int) $user_id, $this->constant( 'group_ref' ) );
	}

	private function tableCartable( object $term, string $cart_context = 'user' ): bool
	{
		if ( 'user' === $cart_context )
			$title = _x( 'Your Cartable', 'Page Title', 'geditorial-cartable' );

		else
			$title = sprintf(
				/* translators: `%s`: term name placeholder */
				_x( 'Cartable: %s', 'Menu Title', 'geditorial-cartable' ),
				$term->name,
			);

		Core\HTML::h3( $title );

		$list  = $this->list_posttypes();
		$query = [
			'tax_query' => [ [
				'taxonomy' => $this->constant( self::und( $cart_context, 'taxonomy' ) ),
				'field'    => 'term_id',
				'terms'    => [ $term->term_id ],
			] ],
		];

		list( $posts, $pagination ) = Services\Tablelist::getPosts(
			$query,
			[],
			array_keys( $list ),
			$this->get_sub_limit_option( NULL, $cart_context ),
		);

		$pagination['actions']['empty_cartable'] = _x( 'Empty Cartable', 'Table Action', 'geditorial-cartable' );
		$pagination['before'][] = Services\Tablelist::filterPostTypes( $list );
		$pagination['before'][] = Services\Tablelist::filterSearch( $list );

		return Core\HTML::tableList( [
			'_cb'   => 'ID',
			// `'ID'    => Services\Tablelist::columnPostID(),`
			'date'  => Services\Tablelist::columnPostDate(),
			// `'type'  => Services\Tablelist::columnPostType(),` // FIXME: add setting for this
			'title' => Services\Tablelist::columnPostTitle(),
			'terms' => Services\Tablelist::columnPostTerms( WordPress\Taxonomy::get( 4, [ 'public' => TRUE ] ) ),
			'cartable' => [
				'title'    => _x( 'Cartable', 'Table Column Title', 'geditorial-cartable' ),
				'callback' => function ( mixed $value, mixed $row, string|array $column, int|string $index, int|string $key, array $args ) {
					return $this->_get_metabox_summary( $row );
				},
			],
		], $posts, [
			'navigation' => 'before',
			'search'     => 'before',
			'empty'      => _x( 'The cartable is empty!', 'Message', 'geditorial-cartable' ),
			'pagination' => $pagination,
		] );
	}

	private function tableCartableSummary( object $term, string $cart_context = 'user' ): bool
	{
		$query = new \WP_Query();
		$args  = [
			'tax_query' => [ [
				'taxonomy' => $this->constant( $cart_context.'_taxonomy' ),
				'field'    => 'term_id',
				'terms'    => [ $term->term_id ],
			] ],

			'orderby'     => 'modified',
			'post_type'   => $this->posttypes(),
			'post_status' => 'any',

			'posts_per_page'      => $this->get_setting( 'dashboard_count', 10 ),
			'ignore_sticky_posts' => TRUE,
			'suppress_filters'    => TRUE,
			'no_found_rows'       => TRUE,

			'update_post_meta_cache' => FALSE,
			'update_post_term_cache' => FALSE,
			'lazy_load_term_meta'    => FALSE,
		];

		$columns = [
			'title' => Services\Tablelist::columnPostTitleSummary(),
		];

		if ( $this->get_setting( 'dashboard_statuses', FALSE ) )
			$columns['status'] = Services\Tablelist::columnPostStatusSummary();

		if ( $this->get_setting( 'dashboard_authors', FALSE ) )
			$columns['author'] = Services\Tablelist::columnPostAuthorSummary();

		$columns['modified'] = Services\Tablelist::columnPostDateModified();

		return Core\HTML::tableList( $columns, $query->query( $args ), [
			'empty' => _x( 'The cartable is empty!', 'Message', 'geditorial-cartable' ),
		] );
	}
}

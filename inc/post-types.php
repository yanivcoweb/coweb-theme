<?php
/**
 * Custom post types.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `work` — case studies.
 *
 * Body copy comes from ACF, not the editor, so the type supports only title,
 * thumbnail and excerpt. The excerpt is what `project-card` shows on the work
 * index; it is not auto-generated from a body that doesn't exist.
 */
add_action(
	'init',
	static function (): void {
		register_post_type(
			'work',
			array(
				'labels'        => array(
					'name'               => __( 'Work', 'coweb' ),
					'singular_name'      => __( 'Project', 'coweb' ),
					'add_new_item'       => __( 'Add project', 'coweb' ),
					'edit_item'          => __( 'Edit project', 'coweb' ),
					'search_items'       => __( 'Search projects', 'coweb' ),
					'not_found'          => __( 'No projects yet', 'coweb' ),
					'menu_name'          => __( 'Work', 'coweb' ),
				),
				'public'        => true,
				'has_archive'   => true,
				'menu_icon'     => 'dashicons-portfolio',
				'menu_position' => 20,
				'supports'      => array( 'title', 'thumbnail', 'excerpt', 'page-attributes' ),
				'rewrite'       => array(
					'slug'       => 'work',
					'with_front' => false,
				),
				'show_in_rest'  => true,
			)
		);

		register_taxonomy(
			'work_tag',
			'work',
			array(
				'labels'            => array(
					'name'          => __( 'Project tags', 'coweb' ),
					'singular_name' => __( 'Project tag', 'coweb' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => 'work-tag',
					'with_front' => false,
				),
			)
		);
	}
);

/**
 * Keep the work archive (`/work/`) alive.
 *
 * The Custom Post Type Permalink Manager plugin sets `has_archive` to false on
 * every post type enabled in its settings, expecting a page (its "page slug")
 * to stand in for the archive. `work` is enabled there with no page, so the
 * archive vanished: `/work/` gave a 404 and the "עבודות" menu item — a
 * post-type-archive item — rendered with an empty href.
 *
 * The archive is this theme's (archive-work.php), so it is restored here, after
 * the plugin (priority 10). The plugin's rewrite slug is left as it is, so the
 * archive follows it. If a page slug is ever set for `work` in the plugin, its
 * own rewrite rule for that URL is added at 'top' and still wins.
 */
add_filter(
	'register_post_type_args',
	static function ( array $args, string $post_type ): array {
		if ( 'work' === $post_type && empty( $args['has_archive'] ) ) {
			$args['has_archive'] = true;
		}
		return $args;
	},
	20,
	2
);

/**
 * Rebuild the rewrite rules once after the fix above arrives, so `/work/` works
 * without anyone saving the Permalinks screen. Bump the version to force it
 * again. Late on `init`, after every post type and the plugin's rules (20).
 */
add_action(
	'init',
	static function (): void {
		$version = 'work-archive-1';
		if ( get_option( 'coweb_rewrite_version' ) !== $version ) {
			flush_rewrite_rules( false );
			update_option( 'coweb_rewrite_version', $version );
		}
	},
	99
);

/**
 * Filter chips for the work archive: "all" plus every tag actually in use.
 *
 * Terms with no posts are excluded — a filter that leads to an empty result is
 * a dead end, and hiding it is cheaper than explaining it.
 *
 * @return array<int,array{label:string,url:string,active:bool}>
 */
function coweb_work_filters(): array {
	// On a type's page (/work/sites/, task #220) the chips are the tags of
	// that type's projects, and each narrows the type's own page
	// (/work/sites/?work_tag=<slug>) rather than leading to all projects.
	$type = function_exists( 'coweb_current_work_type' ) ? coweb_current_work_type() : null;

	$args = array(
		'taxonomy'   => 'work_tag',
		'hide_empty' => true,
	);

	if ( $type ) {
		$args['object_ids'] = get_posts(
			array(
				'post_type'      => 'work',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array(
					array(
						'taxonomy' => 'work_type',
						'terms'    => $type->term_id,
					),
				),
			)
		);

		if ( ! $args['object_ids'] ) {
			return array();
		}
	}

	$terms = get_terms( $args );

	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$current_slug = (string) get_query_var( 'work_tag' );
	$current      = $current_slug ? get_term_by( 'slug', $current_slug, 'work_tag' ) : null;
	$current      = $current instanceof WP_Term ? $current->term_id : 0;

	$filters = array(
		array(
			'label'  => 'הכל',
			'url'    => $type ? (string) get_term_link( $type ) : (string) get_post_type_archive_link( 'work' ),
			'active' => 0 === $current,
		),
	);

	foreach ( $terms as $term ) {
		$filters[] = array(
			'label'  => $term->name,
			'url'    => $type
				? add_query_arg( 'work_tag', $term->slug, (string) get_term_link( $type ) )
				: (string) get_term_link( $term ),
			'active' => $term->term_id === $current,
		);
	}

	return $filters;
}

/**
 * The same chip row for the blog, built from core categories.
 *
 * It lives beside coweb_work_filters() rather than in a blog-specific file
 * because the two are one idea — Figma draws the same `tag-chip` row on
 * `work-index`, `blog-index` and `blog-category`, and the day one of them
 * changes shape the other has to follow.
 *
 * @return array<int,array{label:string,url:string,active:bool}>
 */
function coweb_post_filters(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$current = is_category() ? (int) get_queried_object_id() : 0;

	// The posts page if one is assigned, the front page otherwise — a blog
	// that has not been given its own page still needs somewhere to send
	// "all".
	$blog_id  = (int) get_option( 'page_for_posts' );
	$blog_url = $blog_id ? (string) get_permalink( $blog_id ) : home_url( '/' );

	$filters = array(
		array(
			'label'  => 'הכל',
			'url'    => $blog_url,
			'active' => 0 === $current,
		),
	);

	foreach ( $terms as $term ) {
		$filters[] = array(
			'label'  => $term->name,
			'url'    => (string) get_term_link( $term ),
			'active' => $term->term_id === $current,
		);
	}

	return $filters;
}

/**
 * The three articles under "עוד בנושא" on a single post.
 *
 * Derived, never authored — Figma `related-posts` (21:195). An ACF relationship
 * field would be a third list to keep in sync per post, and the day one of the
 * chosen articles is unpublished nothing tells the editor; this query simply
 * stops returning it.
 *
 * Same category first, because that is what "עוד בנושא" claims. A post in a
 * thin category would otherwise show one card beside two gaps, so the row is
 * topped up with the most recent posts from anywhere — still relevant enough
 * to be worth a click, and it keeps the grid honest. `post__not_in` is applied
 * to both passes, so the article you are reading can never appear under itself
 * and the top-up can never repeat a card.
 *
 * @param int $post_id The article being read.
 * @param int $count   How many cards the row holds.
 * @return array<int,\Timber\Post>
 */
function coweb_related_posts( int $post_id, int $count = 3 ): array {
	$exclude = array( $post_id );
	$found   = array();

	$category_ids = wp_get_post_categories( $post_id );

	$query = static function ( array $args ) use ( &$exclude, &$found ): void {
		$ids = get_posts(
			$args + array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
				'post__not_in'        => $exclude,
			)
		);

		foreach ( $ids as $id ) {
			$exclude[] = (int) $id;
			$found[]   = (int) $id;
		}
	};

	if ( $category_ids ) {
		$query(
			array(
				'numberposts'  => $count,
				'category__in' => $category_ids,
			)
		);
	}

	if ( count( $found ) < $count ) {
		$query( array( 'numberposts' => $count - count( $found ) ) );
	}

	if ( ! $found ) {
		return array();
	}

	// `orderby => post__in` keeps the two passes in the order they were found:
	// same-category cards first, the top-up after them. Without it WordPress
	// re-sorts by date and shuffles a topped-up row.
	return Timber\Timber::get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'post__in'            => $found,
			'orderby'             => 'post__in',
			'posts_per_page'      => count( $found ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	)->to_array();
}

/**
 * Reading time in whole minutes, from the rendered content.
 *
 * Derived for the same reason the description and the breadcrumbs are: an
 * authored "7 minutes" is wrong the first time someone edits a paragraph, and
 * nobody ever notices.
 *
 * `str_word_count()` is useless here — it counts ASCII letters, so a Hebrew
 * article comes back as zero words. Splitting on whitespace is crude but it is
 * crude in the same way for every language, and the output is a rounded
 * estimate either way. 200 words a minute is the usual figure for adult
 * reading of continuous prose; a code block inflates it, which is the right
 * direction to be wrong in.
 *
 * Never returns 0 — "0 דקות קריאה" reads as an error, not as a short post.
 *
 * @param int $post_id Post to measure.
 * @return int Minutes, at least 1.
 */
function coweb_reading_time( int $post_id ): int {
	$content = (string) get_post_field( 'post_content', $post_id );
	$text    = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );

	if ( '' === $text ) {
		return 1;
	}

	$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );

	return max( 1, (int) ceil( count( (array) $words ) / 200 ) );
}

/**
 * The published children of a page, in their Page Attributes order.
 *
 * Behind the `child_pages` section. Section partials are included
 * `with … only`, so the partial cannot see the page it sits on; it asks the
 * query instead, the same way the breadcrumbs do.
 *
 * With `$source` 'plugin' it lists the `plugin` posts instead, in the same
 * order — the plugins page, since the plugins stopped being its child pages
 * (task #219, inc/plugin-type.php).
 *
 * @param int    $parent_id Parent page; 0 means the page being viewed.
 * @param string $source    'children' (default) or 'plugin'.
 * @return array<int,\Timber\Post>
 */
function coweb_child_pages( int $parent_id = 0, string $source = 'children' ): array {
	if ( 'plugin' === $source ) {
		// The tag chip chosen on /plugins/ (?plugin-tag=<slug>) narrows it.
		$tag = function_exists( 'coweb_current_plugin_tag' ) ? coweb_current_plugin_tag() : null;

		return Timber\Timber::get_posts(
			array(
				'tax_query'      => $tag ? array(
					array(
						'taxonomy' => 'plugin_tag',
						'terms'    => $tag->term_id,
					),
				) : array(),
				'post_type'      => 'plugin',
				'post_status'    => 'publish',
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		)->to_array();
	}

	$parent_id = $parent_id ?: (int) get_queried_object_id();

	if ( ! $parent_id ) {
		return array();
	}

	return Timber\Timber::get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => $parent_id,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	)->to_array();
}

add_filter(
	'timber/twig/functions',
	static function ( array $functions ): array {
		$functions['child_pages']  = array( 'callable' => 'coweb_child_pages' );
		$functions['work_filters'] = array( 'callable' => 'coweb_work_filters' );
		$functions['post_filters'] = array( 'callable' => 'coweb_post_filters' );

		// Both derived from the post rather than authored beside it — see the
		// docblocks. They sit here with the filter chips because all four are
		// "what the query already knows, shaped for a template".
		$functions['related_posts'] = array( 'callable' => 'coweb_related_posts' );
		$functions['reading_time']  = array( 'callable' => 'coweb_reading_time' );

		return $functions;
	}
);

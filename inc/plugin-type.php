<?php
/**
 * `plugin` — the WordPress plugins this site offers for download, and the
 * `plugin_tag` taxonomy that tags them (task #219).
 *
 * They used to be child pages of the "תוספים" page (/plugins/). The addresses
 * stay the same: the type's rewrite slug is `plugins`, so a plugin is still
 * /plugins/<slug>/, and /plugins/ itself is still that page — the type has no
 * archive, the page lists the plugins through its `child_pages` section, set
 * to the "plugins" source.
 *
 * A plugin is built from the same `sections` stack as a page, and renders
 * through page.twig (single-plugin.php).
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	static function (): void {
		register_post_type(
			'plugin',
			array(
				'labels'        => array(
					'name'               => 'התוספים שלי',
					'singular_name'      => 'תוסף',
					'add_new'            => 'הוספת תוסף',
					'add_new_item'       => 'הוספת תוסף',
					'edit_item'          => 'עריכת תוסף',
					'new_item'           => 'תוסף חדש',
					'view_item'          => 'הצגת התוסף',
					'search_items'       => 'חיפוש תוספים',
					'not_found'          => 'אין תוספים עדיין',
					'not_found_in_trash' => 'אין תוספים בפח',
					'all_items'          => 'כל התוספים',
					'menu_name'          => 'התוספים שלי',
				),
				'public'        => true,
				// /plugins/ is a page with its own sections (hero, CTA); it lists
				// the plugins. An archive at the same address would hide it.
				'has_archive'   => false,
				'menu_icon'     => 'dashicons-admin-plugins',
				'menu_position' => 21,
				// `page-attributes` is the "סדר" box: the list on /plugins/ is
				// sorted by it, as it was when these were child pages.
				'supports'      => array( 'title', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ),
				'rewrite'       => array(
					'slug'       => 'plugins',
					'with_front' => false,
				),
				'show_in_rest'  => true,
			)
		);

		// Flat tags, like `work_tag` (task #219: "use the tags"). They are the
		// filter chips over the cards on /plugins/ and the chips in a single
		// plugin's hero. No page of their own: a chip filters the plugins
		// page itself (?plugin-tag=<slug>, coweb_plugin_filters()), so there
		// is no query var — it would turn the page request into a term query.
		register_taxonomy(
			'plugin_tag',
			'plugin',
			array(
				'labels'             => array(
					'name'                       => 'תגיות תוספים',
					'singular_name'              => 'תגית תוסף',
					'menu_name'                  => 'תגיות',
					'all_items'                  => 'כל התגיות',
					'add_new_item'               => 'הוספת תגית',
					'edit_item'                  => 'עריכת תגית',
					'search_items'               => 'חיפוש תגיות',
					'not_found'                  => 'אין תגיות',
					'separate_items_with_commas' => 'מפרידים תגיות בפסיקים',
					'choose_from_most_used'      => 'בחירה מהתגיות הנפוצות',
				),
				'hierarchical'       => false,
				'public'             => true,
				'publicly_queryable' => false,
				'query_var'          => false,
				'rewrite'            => false,
				'show_admin_column'  => true,
				'show_in_rest'       => true,
			)
		);
	}
);

/**
 * The page that lists the plugins — /plugins/. Used for the breadcrumb of a
 * single plugin.
 */
function coweb_plugins_page_id(): int {
	$page = get_page_by_path( 'plugins' );

	return $page instanceof WP_Post ? (int) $page->ID : 0;
}

/**
 * One-time move of the plugin pages to the `plugin` type.
 *
 * Every child page of /plugins/ (any status) becomes a `plugin` with no
 * parent. The ID, slug, ACF sections, Yoast fields, featured image, excerpt
 * and order all stay, so /plugins/<slug>/ shows the same thing as before.
 * Menu items that pointed at one of them are pointed at the new type. The
 * plugins page's `child_pages` section is switched to the "plugins" source,
 * so its card grid keeps listing them.
 *
 * It runs once per site (option `coweb_plugin_type_migration`), on the first
 * request after the theme arrives — on LOCAL, then on STAGING and LIVE when
 * the theme is put there. Late on `init`, after the type is registered.
 */
add_action(
	'init',
	static function (): void {
		$version = 'plugin-type-1';

		if ( get_option( 'coweb_plugin_type_migration' ) === $version ) {
			return;
		}

		// Mark first, so two requests at once do not both run it. The steps
		// below are safe to repeat anyway.
		update_option( 'coweb_plugin_type_migration', $version, true );

		$parent_id = coweb_plugins_page_id();

		if ( ! $parent_id ) {
			return;
		}

		$children = get_posts(
			array(
				'post_type'      => 'page',
				'post_parent'    => $parent_id,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		foreach ( $children as $child_id ) {
			wp_update_post(
				array(
					'ID'          => (int) $child_id,
					'post_type'   => 'plugin',
					'post_parent' => 0,
				)
			);

			$menu_items = get_posts(
				array(
					'post_type'      => 'nav_menu_item',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array(
						array(
							'key'   => '_menu_item_object_id',
							'value' => (string) $child_id,
						),
						array(
							'key'   => '_menu_item_object',
							'value' => 'page',
						),
					),
				)
			);

			foreach ( $menu_items as $item_id ) {
				update_post_meta( (int) $item_id, '_menu_item_object', 'plugin' );
			}
		}

		// The plugins page's card grid: point it at the new type.
		$layouts = get_post_meta( $parent_id, 'sections', true );

		if ( is_array( $layouts ) ) {
			foreach ( array_values( $layouts ) as $index => $layout ) {
				if ( 'child_pages' === $layout ) {
					update_post_meta( $parent_id, 'sections_' . $index . '_source', 'plugin' );
					update_post_meta( $parent_id, '_sections_' . $index . '_source', 'field_coweb_child_pages_source' );
				}
			}
		}

		// The type's rules (/plugins/<slug>/) have to be in place before the
		// next request asks for one.
		flush_rewrite_rules( false );
	},
	100
);

/**
 * One-time fill of the plugin tags (task #219, after the move above).
 *
 * - Any `plugin_category` term (the hierarchical taxonomy this file had first)
 *   becomes a flat `plugin_tag`, keeping its plugins.
 * - Each plugin gets the labels of its own hero chips (the page_hero `tags`
 *   rows, e.g. WooCommerce, PHP) as tags, added to whatever it already has.
 * - The plugins page's hero chips (WordPress, WooCommerce, PHP — labels only)
 *   are removed: the tag filter over the cards replaces that row.
 *
 * Once per site (option `coweb_plugin_tags_migration`), on LOCAL first, then
 * on STAGING and LIVE when the theme arrives. Runs after the move (101).
 */
add_action(
	'init',
	static function (): void {
		$version = 'plugin-tags-1';

		if ( get_option( 'coweb_plugin_tags_migration' ) === $version ) {
			return;
		}

		if ( get_option( 'coweb_plugin_type_migration' ) !== 'plugin-type-1' ) {
			return;
		}

		update_option( 'coweb_plugin_tags_migration', $version, true );

		global $wpdb;

		$wpdb->update(
			$wpdb->term_taxonomy,
			array(
				'taxonomy' => 'plugin_tag',
				'parent'   => 0,
			),
			array( 'taxonomy' => 'plugin_category' )
		);
		clean_taxonomy_cache( 'plugin_tag' );

		$plugins = get_posts(
			array(
				'post_type'      => 'plugin',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		foreach ( $plugins as $plugin_id ) {
			$labels = array_column( coweb_hero_tag_rows( (int) $plugin_id ), 'label' );

			if ( $labels ) {
				wp_set_object_terms( (int) $plugin_id, array_values( array_unique( $labels ) ), 'plugin_tag', true );
			}
		}

		// The plugins page: remove its hero chips.
		$page_id = coweb_plugins_page_id();

		if ( $page_id ) {
			foreach ( coweb_hero_tag_rows( $page_id ) as $row ) {
				delete_post_meta( $page_id, $row['key'] );
				delete_post_meta( $page_id, '_' . $row['key'] );
			}

			foreach ( coweb_hero_tag_keys( $page_id ) as $key ) {
				update_post_meta( $page_id, $key, 0 );
			}
		}
	},
	101
);

/**
 * The meta keys of a post's page_hero `tags` repeaters (sections_<i>_tags).
 *
 * @return array<int,string>
 */
function coweb_hero_tag_keys( int $post_id ): array {
	$layouts = get_post_meta( $post_id, 'sections', true );
	$keys    = array();

	if ( ! is_array( $layouts ) ) {
		return $keys;
	}

	foreach ( array_values( $layouts ) as $index => $layout ) {
		if ( 'page_hero' === $layout ) {
			$keys[] = 'sections_' . $index . '_tags';
		}
	}

	return $keys;
}

/**
 * A post's page_hero chips, read from the raw meta: each row's label and the
 * meta key it is stored under.
 *
 * @return array<int,array{label:string,key:string}>
 */
function coweb_hero_tag_rows( int $post_id ): array {
	$rows = array();

	foreach ( coweb_hero_tag_keys( $post_id ) as $key ) {
		$count = (int) get_post_meta( $post_id, $key, true );

		for ( $row = 0; $row < $count; $row++ ) {
			$row_key = $key . '_' . $row . '_label';
			$label   = trim( (string) get_post_meta( $post_id, $row_key, true ) );

			if ( '' !== $label ) {
				$rows[] = array(
					'label' => $label,
					'key'   => $row_key,
				);
			}
		}
	}

	return $rows;
}

/**
 * The tag chosen on /plugins/ (?plugin-tag=<slug>), or null.
 */
function coweb_current_plugin_tag(): ?WP_Term {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only filter.
	$slug = isset( $_GET['plugin-tag'] ) ? sanitize_title( wp_unslash( (string) $_GET['plugin-tag'] ) ) : '';

	if ( '' === $slug ) {
		return null;
	}

	$term = get_term_by( 'slug', $slug, 'plugin_tag' );

	return $term instanceof WP_Term ? $term : null;
}

/**
 * The plugins list filtered by a tag ('' for all), landing on the cards
 * rather than at the top of the page.
 */
function coweb_plugin_tag_url( string $slug = '' ): string {
	$page_id = coweb_plugins_page_id();
	$url     = $page_id ? (string) get_permalink( $page_id ) : home_url( '/plugins/' );

	if ( '' !== $slug ) {
		$url = add_query_arg( 'plugin-tag', $slug, $url );
	}

	return $url . '#plugins-list';
}

/**
 * Filter chips for the plugins page: "הכל" plus every tag in use — the same
 * shape as coweb_work_filters() and coweb_post_filters().
 *
 * @return array<int,array{label:string,url:string,active:bool}>
 */
function coweb_plugin_filters(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'plugin_tag',
			'hide_empty' => true,
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$current = coweb_current_plugin_tag();
	$current = $current ? $current->term_id : 0;

	$filters = array(
		array(
			'label'  => 'הכל',
			'url'    => coweb_plugin_tag_url(),
			'active' => 0 === $current,
		),
	);

	foreach ( $terms as $term ) {
		$filters[] = array(
			'label'  => $term->name,
			'url'    => coweb_plugin_tag_url( $term->slug ),
			'active' => $term->term_id === $current,
		);
	}

	return $filters;
}

/**
 * A plugin's tags as chips that lead back to the filtered list — for the
 * hero of a single plugin.
 *
 * @return array<int,array{label:string,url:string}>
 */
function coweb_plugin_tag_chips( int $post_id ): array {
	$terms = get_the_terms( $post_id, 'plugin_tag' );

	if ( ! is_array( $terms ) ) {
		return array();
	}

	return array_map(
		static fn ( WP_Term $term ): array => array(
			'label' => $term->name,
			'url'   => coweb_plugin_tag_url( $term->slug ),
		),
		$terms
	);
}

add_filter(
	'timber/twig/functions',
	static function ( array $functions ): array {
		$functions['plugin_filters']   = array( 'callable' => 'coweb_plugin_filters' );
		$functions['plugin_tag_chips'] = array( 'callable' => 'coweb_plugin_tag_chips' );

		return $functions;
	}
);

<?php
/**
 * `work_type` — the works split into אתרים, מערכות and אפליקציות (task #220),
 * and since 2026-12-09 אוטומציות too.
 *
 * Each type has its own page at /work/<slug>/ — /work/sites/, /work/systems/,
 * /work/apps/, /work/automations/ — rendered by the same work grid as /work/ (taxonomy-work_type.php),
 * and the top menu has the three instead of the one "עבודות" item. /work/
 * itself stays: it still lists every project, and the home page links to it.
 *
 * A project's type is chosen in its edit screen, in the "סוג עבודה" box.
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
		register_taxonomy(
			'work_type',
			'work',
			array(
				'labels'            => array(
					'name'          => 'סוגי עבודות',
					'singular_name' => 'סוג עבודה',
					'menu_name'     => 'סוגי עבודות',
					'all_items'     => 'כל הסוגים',
					'add_new_item'  => 'הוספת סוג',
					'edit_item'     => 'עריכת סוג',
					'search_items'  => 'חיפוש סוגים',
					'not_found'     => 'אין סוגים',
				),
				// Hierarchical only for the checkbox box in the edit screen.
				'hierarchical'      => true,
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'show_in_nav_menus' => true,
				// The pages live at /work/<slug>/ — see coweb_work_type_rules().
				// This base only answers if a rule below is missing.
				'rewrite'           => array(
					'slug'       => 'work-type',
					'with_front' => false,
				),
			)
		);
	},
	11
);

/**
 * The work archive's path, without slashes — "work", unless the permalink
 * plugin gave the type another slug.
 */
function coweb_work_base(): string {
	$link = get_post_type_archive_link( 'work' );
	$path = $link ? trim( (string) wp_parse_url( $link, PHP_URL_PATH ), '/' ) : '';

	return '' !== $path ? $path : 'work';
}

/**
 * /work/<type>/ and its paging, one rule per type, ahead of the single-project
 * rule that would otherwise read "sites" as a project's slug.
 */
add_filter(
	'rewrite_rules_array',
	static function ( array $rules ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'work_type',
				'hide_empty' => false,
				'fields'     => 'slugs',
			)
		);

		if ( is_wp_error( $terms ) || ! $terms ) {
			return $rules;
		}

		$base  = preg_quote( coweb_work_base(), '#' );
		$slugs = implode( '|', array_map( static fn( $slug ) => preg_quote( urldecode( (string) $slug ), '#' ), $terms ) );

		return array(
			$base . '/(' . $slugs . ')/page/?([0-9]{1,})/?$' => 'index.php?work_type=$matches[1]&paged=$matches[2]',
			$base . '/(' . $slugs . ')/?$'                    => 'index.php?work_type=$matches[1]',
		) + $rules;
	}
);

add_filter(
	'term_link',
	static function ( string $url, WP_Term $term, string $taxonomy ): string {
		if ( 'work_type' !== $taxonomy ) {
			return $url;
		}

		return home_url( user_trailingslashit( coweb_work_base() . '/' . $term->slug ) );
	},
	10,
	3
);

// A type added, renamed or removed needs its rule.
foreach ( array( 'created_work_type', 'edited_work_type', 'delete_work_type' ) as $coweb_hook ) {
	add_action(
		$coweb_hook,
		static function (): void {
			flush_rewrite_rules( false );
		}
	);
}
unset( $coweb_hook );

/**
 * The type being viewed (/work/<slug>/), or null.
 */
function coweb_current_work_type(): ?WP_Term {
	$slug = (string) get_query_var( 'work_type' );

	if ( '' === $slug ) {
		return null;
	}

	$term = get_term_by( 'slug', $slug, 'work_type' );

	return $term instanceof WP_Term ? $term : null;
}

/**
 * A project's type, for its breadcrumb and the menu: the first one it has.
 */
function coweb_work_type_of( int $post_id ): ?WP_Term {
	$terms = get_the_terms( $post_id, 'work_type' );

	return is_array( $terms ) && $terms ? $terms[0] : null;
}

/**
 * Keep the type's menu item marked on its page — also with a tag chip chosen
 * (/work/sites/?work_tag=x, where WordPress takes the tag as the page's own
 * term) and on a single project of that type.
 */
add_filter(
	'wp_nav_menu_objects',
	static function ( array $items ): array {
		$type = coweb_current_work_type();

		if ( ! $type && is_singular( 'work' ) ) {
			$type = coweb_work_type_of( (int) get_queried_object_id() );
		}

		if ( ! $type ) {
			return $items;
		}

		foreach ( $items as $item ) {
			if ( 'taxonomy' === $item->type && 'work_type' === $item->object && (int) $item->object_id === $type->term_id ) {
				$item->classes   = (array) $item->classes;
				$item->classes[] = 'current-page-ancestor';
			}
		}

		return $items;
	}
);

/**
 * One-time set-up, once per site (option `coweb_work_type_migration`) — on
 * LOCAL first, then on STAGING and LIVE when the theme arrives:
 *
 * 1. The three types: אתרים (sites), מערכות (systems), אפליקציות (apps).
 * 2. Every project with no type gets one: LogIt → אפליקציות, the supplier
 *    invoice automation → מערכות, everything else → אתרים. Change it in the
 *    project's edit screen.
 * 3. In the top menu, the "עבודות" item (/work/) is replaced by the three, in
 *    its place.
 */
add_action(
	'init',
	static function (): void {
		$version = 'work-type-1';

		if ( get_option( 'coweb_work_type_migration' ) === $version ) {
			return;
		}

		update_option( 'coweb_work_type_migration', $version, true );

		$types = array(
			'sites'   => 'אתרים',
			'systems' => 'מערכות',
			'apps'    => 'אפליקציות',
		);

		$term_ids = array();

		foreach ( $types as $slug => $name ) {
			$term = get_term_by( 'slug', $slug, 'work_type' );

			if ( ! $term instanceof WP_Term ) {
				$made = wp_insert_term( $name, 'work_type', array( 'slug' => $slug ) );

				if ( is_wp_error( $made ) ) {
					continue;
				}

				$term = get_term( (int) $made['term_id'], 'work_type' );
			}

			if ( $term instanceof WP_Term ) {
				$term_ids[ $slug ] = (int) $term->term_id;
			}
		}

		if ( count( $term_ids ) !== count( $types ) ) {
			return;
		}

		// 2. Projects without a type.
		$projects = get_posts(
			array(
				'post_type'      => 'work',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		);

		foreach ( $projects as $project ) {
			if ( coweb_work_type_of( (int) $project->ID ) ) {
				continue;
			}

			$title = mb_strtolower( $project->post_title . ' ' . $project->post_name );

			if ( false !== strpos( $title, 'logit' ) ) {
				$slug = 'apps';
			} elseif ( false !== strpos( $title, 'חשבוניות' ) || false !== strpos( $title, 'invoice' ) ) {
				$slug = 'systems';
			} else {
				$slug = 'sites';
			}

			wp_set_object_terms( (int) $project->ID, array( $term_ids[ $slug ] ), 'work_type' );
		}

		// 3. The top menu.
		$locations = get_nav_menu_locations();
		$menu_id   = isset( $locations['primary'] ) ? (int) $locations['primary'] : 0;
		$items     = $menu_id ? wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) : array();
		$work_path = '/' . coweb_work_base() . '/';
		$old       = null;

		foreach ( (array) $items as $item ) {
			$is_archive = 'post_type_archive' === $item->type && 'work' === $item->object;
			$is_link    = 'custom' === $item->type
				&& untrailingslashit( (string) wp_parse_url( (string) $item->url, PHP_URL_PATH ) ) . '/' === $work_path;

			if ( ( $is_archive || $is_link ) && ! $item->menu_item_parent ) {
				$old = $item;
				break;
			}
		}

		if ( $old ) {
			// Make room: everything after the old item moves down by two.
			foreach ( (array) $items as $item ) {
				if ( (int) $item->menu_order > (int) $old->menu_order ) {
					wp_update_post(
						array(
							'ID'         => (int) $item->ID,
							'menu_order' => (int) $item->menu_order + 2,
						)
					);
				}
			}

			$position = (int) $old->menu_order;

			foreach ( $types as $slug => $name ) {
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-type'      => 'taxonomy',
						'menu-item-object'    => 'work_type',
						'menu-item-object-id' => $term_ids[ $slug ],
						'menu-item-title'     => $name,
						'menu-item-position'  => $position++,
						'menu-item-status'    => 'publish',
					)
				);
			}

			wp_delete_post( (int) $old->ID, true );
		}

		flush_rewrite_rules( false );
	},
	100
);

/**
 * Second one-time step (option `coweb_work_type_migration_2`), 2026-12-09:
 * a fourth type, אוטומציות (automations), at /work/automations/, and the
 * supplier invoice automation moves to it from מערכות. Runs after the first
 * step, so on a new site the project already has its first type to replace.
 * The top menu is left alone: its "אוטומציות" item is the service page.
 */
add_action(
	'init',
	static function (): void {
		$version = 'work-type-2';

		if ( get_option( 'coweb_work_type_migration_2' ) === $version || get_option( 'coweb_work_type_migration' ) !== 'work-type-1' ) {
			return;
		}

		$term = get_term_by( 'slug', 'automations', 'work_type' );

		if ( ! $term instanceof WP_Term ) {
			$made = wp_insert_term( 'אוטומציות', 'work_type', array( 'slug' => 'automations' ) );

			if ( is_wp_error( $made ) ) {
				return;
			}

			$term = get_term( (int) $made['term_id'], 'work_type' );
		}

		if ( ! $term instanceof WP_Term ) {
			return;
		}

		update_option( 'coweb_work_type_migration_2', $version, true );

		$project = get_page_by_path( 'invoice-automation', OBJECT, 'work' );

		if ( $project ) {
			wp_set_object_terms( (int) $project->ID, array( (int) $term->term_id ), 'work_type' );
		}

		flush_rewrite_rules( false );
	},
	101
);

/**
 * A work type's page composes from the same `sections` stack as a page
 * (2026-12-13): the field group is also placed on the term, and
 * archive-work.twig runs the rows above. A type with no rows — and /work/
 * itself, and a tag's archive — keeps the plain hero over the grid.
 *
 * @return array<int,array<string,mixed>>
 */
function coweb_work_type_sections(): array {
	$type = coweb_current_work_type();

	if ( ! $type || ! function_exists( 'get_field' ) ) {
		return array();
	}

	$sections = get_field( 'sections', 'term_' . $type->term_id );

	return is_array( $sections ) ? $sections : array();
}

/**
 * What a large project card says, read from the project's own case study:
 * its first two headed text blocks (the challenge and what was built) and its
 * stat row. Derived, so the card and the case study cannot disagree; a project
 * without them gives empty lists and the card falls back to the excerpt.
 *
 * A plugin's page is built differently, so its card is too: its text blocks
 * are installation notes, not a story, and what it does is the titles of its
 * `capabilities_grid` cards. Those come back as `points`, with no blocks, and
 * the card prints the excerpt over them.
 *
 * @param int $post_id A `work` or `plugin` post.
 * @return array{blocks:array<int,array{heading:string,text:string}>,points:array<int,string>,stats:array<int,array{value:string,label:string}>}
 */
function coweb_work_summary( int $post_id ): array {
	$summary = array(
		'blocks' => array(),
		'points' => array(),
		'stats'  => array(),
	);

	$is_plugin = 'plugin' === get_post_type( $post_id );

	$sections = function_exists( 'get_field' ) ? get_field( 'sections', $post_id ) : null;

	if ( ! is_array( $sections ) ) {
		return $summary;
	}

	foreach ( $sections as $section ) {
		$layout = $section['acf_fc_layout'] ?? '';

		if ( $is_plugin && 'capabilities_grid' === $layout && ! $summary['points'] ) {
			foreach ( (array) ( $section['cards'] ?? array() ) as $card ) {
				$title = trim( (string) ( $card['title'] ?? '' ) );

				if ( '' !== $title ) {
					$summary['points'][] = $title;
				}
			}
		}

		if ( ! $is_plugin && 'text_blocks' === $layout && ! $summary['blocks'] ) {
			foreach ( (array) ( $section['blocks'] ?? array() ) as $block ) {
				$heading = trim( (string) ( $block['heading'] ?? '' ) );
				$text    = trim( wp_strip_all_tags( (string) ( $block['body'] ?? '' ) ) );

				if ( '' !== $heading && '' !== $text ) {
					$summary['blocks'][] = array(
						'heading' => $heading,
						'text'    => $text,
					);
				}

				if ( 2 === count( $summary['blocks'] ) ) {
					break;
				}
			}
		}

		if ( 'stat_row' === $layout && ! $summary['stats'] ) {
			foreach ( (array) ( $section['stats'] ?? array() ) as $stat ) {
				$value = trim( (string) ( $stat['value'] ?? '' ) );
				$label = trim( (string) ( $stat['label'] ?? '' ) );

				if ( '' !== $value && '' !== $label ) {
					$summary['stats'][] = array(
						'value' => $value,
						'label' => $label,
					);
				}
			}
		}
	}

	return $summary;
}

add_filter(
	'timber/twig/functions',
	static function ( array $functions ): array {
		$functions['work_type_sections'] = array( 'callable' => 'coweb_work_type_sections' );
		$functions['work_summary']       = array( 'callable' => 'coweb_work_summary' );

		return $functions;
	}
);

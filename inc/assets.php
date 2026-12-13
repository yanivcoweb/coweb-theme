<?php
/**
 * Front-end assets: one stylesheet, one small script, no jQuery.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache-bust from the file's own mtime so a deploy never serves stale CSS and
 * we never hand-edit a version string.
 *
 * @param string $relative Path relative to the theme root.
 */
function coweb_asset_version( string $relative ): string {
	$path = COWEB_DIR . '/' . ltrim( $relative, '/' );

	return file_exists( $path ) ? (string) filemtime( $path ) : COWEB_VERSION;
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style(
			'coweb-fonts',
			'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans+Hebrew:wght@400;500;600;700&display=swap',
			array(),
			null // Google versions the URL itself; adding ours busts their cache for nothing.
		);

		wp_enqueue_style(
			'coweb',
			COWEB_URI . '/assets/css/main.css',
			array( 'coweb-fonts' ),
			coweb_asset_version( 'assets/css/main.css' )
		);

		// The mobile menu is the only interactive element that needs script.
		wp_enqueue_script(
			'coweb-menu',
			COWEB_URI . '/assets/js/menu.js',
			array(),
			coweb_asset_version( 'assets/js/menu.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// Sticky header: hides on the way down, back on the way up. The header
		// is sticky in CSS alone; this only adds the hiding.
		wp_enqueue_script(
			'coweb-header',
			COWEB_URI . '/assets/js/header.js',
			array(),
			coweb_asset_version( 'assets/js/header.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		/*
		 * Section reveal. Ships everywhere, because every template renders
		 * sections — but the script arms nothing under reduced motion and
		 * nothing that is already on screen, so on a short page it costs a
		 * single pass and no observer at all.
		 */
		wp_enqueue_script(
			'coweb-reveal',
			COWEB_URI . '/assets/js/reveal.js',
			array(),
			coweb_asset_version( 'assets/js/reveal.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		/*
		 * Filter chips that swap the list in place instead of reloading
		 * (task #219): the work index, the blog and its categories, and the
		 * plugins page. Without it the chips are still ordinary links.
		 */
		if ( is_home() || is_category() || is_post_type_archive( 'work' ) || is_tax( 'work_tag' ) || ( function_exists( 'coweb_plugins_page_id' ) && coweb_plugins_page_id() && is_page( coweb_plugins_page_id() ) ) ) {
			wp_enqueue_script(
				'coweb-filters',
				COWEB_URI . '/assets/js/filters.js',
				array(),
				coweb_asset_version( 'assets/js/filters.js' ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}

		// The TOC only exists on article pages, so it only ships there.
		if ( is_singular( 'post' ) ) {
			wp_enqueue_script(
				'coweb-toc',
				COWEB_URI . '/assets/js/toc.js',
				array(),
				coweb_asset_version( 'assets/js/toc.js' ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

/**
 * Preconnect to the font CDN so the render-blocking stylesheet resolves sooner.
 *
 * @param array<int,mixed> $hints    Resource hints.
 * @param string           $relation Hint relation type.
 * @return array<int,mixed>
 */
add_filter(
	'wp_resource_hints',
	static function ( array $hints, string $relation ): array {
		if ( 'preconnect' === $relation ) {
			$hints[] = array(
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			);
		}

		return $hints;
	},
	10,
	2
);

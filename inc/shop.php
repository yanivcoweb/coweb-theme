<?php
/**
 * The plugin shop: WooCommerce's cart, checkout, account and product pages
 * inside this theme.
 *
 * WooCommerce is the one documented exception to "no plugin that renders
 * front-end markup we don't control" — see the Shop section of CLAUDE.md. The
 * terms of that exception are enforced here: its stylesheets never load, so
 * everything a visitor sees is drawn by assets/scss/_shop.scss from the
 * tokens, and its pages are ordinary `sections` pages whose `page_content` row
 * renders the shortcode.
 *
 * Everything is guarded on WooCommerce being active, so the theme runs
 * unchanged on a site without it.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without this WooCommerce runs in "unsupported theme" mode and rewrites
 * `the_content` on product pages behind the theme's back.
 */
add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'woocommerce' );
	}
);

/**
 * One stylesheet. WooCommerce's three are written for a light theme and are
 * full of physical properties; none of them load.
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		// Block styles ship on every page for blocks no page here uses: the
		// cart and the checkout are the classic shortcodes, whose templates a
		// theme can override.
		foreach ( array( 'wc-blocks-style', 'wc-blocks-vendors-style', 'woocommerce-blocktheme', 'brands-styles' ) as $handle ) {
			wp_dequeue_style( $handle );
		}

		// Country and state stay native selects, like the contact form's: the
		// enhanced dropdown is a light-themed widget with its own keyboard model.
		foreach ( array( 'selectWoo', 'wc-select2' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
		wp_dequeue_style( 'select2' );

		// WooCommerce enqueues jQuery and five scripts of its own on every
		// page of the site. Only the shop's pages have anything for them to do.
		if ( ! is_woocommerce() && ! is_cart() && ! is_checkout() && ! is_account_page() ) {
			foreach ( array( 'wc-add-to-cart', 'woocommerce', 'wc-cart-fragments', 'wc-order-attribution', 'sourcebuster-js' ) as $handle ) {
				wp_dequeue_script( $handle );
			}
		}
	},
	100
);

/**
 * The catalogue is not designed yet — there is no frame for a product grid —
 * and paid products are not shown to visitors before real payments exist. So
 * the shop page and every product archive answer 404 rather than fall through
 * to the blog index, which is what they rendered as before. A product's own
 * page works, and is where "האתרים שלי" sends a customer to buy.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( ! function_exists( 'is_shop' ) ) {
			return;
		}

		if ( is_shop() || is_product_taxonomy() || is_post_type_archive( 'product' ) ) {
			global $wp_query;

			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	1
);

/**
 * An empty cart offers a way back. The shop page it would link to answers 404
 * for now, so it leads home instead.
 */
add_filter( 'woocommerce_return_to_shop_redirect', static fn(): string => home_url( '/' ) );

/**
 * The current page's own content, with shortcodes run.
 *
 * Behind the `page_content` section. A function rather than a context value
 * for the same reason `breadcrumbs()` is one: section partials are included
 * `with … only`, so the page is deliberately unreachable from inside them.
 *
 * @return string
 */
function coweb_page_content(): string {
	$page = get_queried_object();

	if ( ! $page instanceof WP_Post || post_password_required( $page ) ) {
		return '';
	}

	return trim( (string) apply_filters( 'the_content', $page->post_content ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
}

/**
 * Price and add-to-cart form of the product being viewed, with any cart
 * notice above them.
 *
 * WooCommerce's own templates, called one by one instead of through
 * `woocommerce_single_product_summary`: that hook also prints a gallery,
 * tabs, a category line and related products, none of which a plugin's page
 * has a use for. The licensing plugin's own line under the price (where
 * credit is topped up) hangs on that same hook, so it is called by name too.
 *
 * @return string
 */
function coweb_product_purchase(): string {
	if ( ! function_exists( 'wc_setup_product_data' ) || ! is_singular( 'product' ) ) {
		return '';
	}

	wc_setup_product_data( get_queried_object() );

	ob_start();
	woocommerce_output_all_notices();
	woocommerce_template_single_price();
	woocommerce_template_single_add_to_cart();

	if ( function_exists( 'cwl_product_note' ) ) {
		cwl_product_note();
	}

	return trim( (string) ob_get_clean() );
}

add_filter(
	'timber/twig/functions',
	static function ( array $functions ): array {
		$functions['page_content']     = array( 'callable' => 'coweb_page_content' );
		$functions['product_purchase'] = array( 'callable' => 'coweb_product_purchase' );

		return $functions;
	}
);

/**
 * "האתרים שלי" is drawn by the coweb-licensing plugin, which ships a few
 * neutral inline rules for themes that know nothing about it. This theme
 * styles `.cwl-*` itself, from the tokens.
 */
add_filter( 'cwl_account_css', '__return_empty_string' );

/*
 * Signing in and signing up: the Custom Login Users plugin.
 *
 * It joins the shop's exception on the shop's terms — its forms sit in the
 * `page_content` row of ordinary `sections` pages, its stylesheet never loads,
 * and `_shop.scss` draws `.clu-*` from the tokens. Guarded on the plugin being
 * active; without it the account page keeps WooCommerce's own two forms.
 */

/**
 * The plugin registers its stylesheet here and enqueues it when a form
 * renders, which is after this hook. Unregistered, that enqueue finds nothing.
 */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_deregister_style( 'clu-forms' );
	},
	100
);

/**
 * One way in. A visitor who opens the account signed out goes to the plugin's
 * sign-in page and comes back to where they were headed. WooCommerce's own
 * password-reset screens stay, because its emails link to them.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( ! function_exists( 'clu_get_page_url' ) || ! function_exists( 'is_account_page' ) || is_user_logged_in() || ! is_account_page() || is_wc_endpoint_url( 'lost-password' ) ) {
			return;
		}

		$login = (string) clu_get_page_url( 'url_page_login' );

		if ( '' === $login ) {
			return;
		}

		$here = home_url( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only the path is kept, and the plugin accepts same-site addresses only.

		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $here ), $login ) );
		exit;
	}
);

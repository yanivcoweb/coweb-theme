<?php
/**
 * Router for a single `plugin` (inc/plugin-type.php).
 *
 * A plugin is built from the same `sections` stack as a page, so it renders
 * through page.twig — exactly as it did while it was a child page.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

Timber\Timber::render( 'page.twig', Timber\Timber::context() );

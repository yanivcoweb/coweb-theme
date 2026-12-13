<?php
/**
 * A work tag (/work-tag/<slug>/) is the work index filtered by that tag, so
 * it renders the work grid, not the blog list archive.php would give it —
 * the blog's category chips over a project card. The chips on /work/ swap
 * this page's grid in place (assets/js/filters.js, task #219), which needs
 * the same section on both.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

Timber\Timber::render( 'archive-work.twig', Timber\Timber::context() );

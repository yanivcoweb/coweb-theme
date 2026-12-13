<?php
/**
 * A work type (/work/sites/, /work/systems/, /work/apps/ — inc/work-type.php,
 * task #220) is the work index narrowed to that type, so it renders the same
 * work grid as /work/.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

Timber\Timber::render( 'archive-work.twig', Timber\Timber::context() );

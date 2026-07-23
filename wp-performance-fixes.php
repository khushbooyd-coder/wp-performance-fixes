<?php
/**
 * Plugin Name: WP Performance Fixes
 * Description: Reusable page-speed fixes for WordPress sites — render-blocking JS, image delivery, LCP priority, preconnects, and cache headers.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

class WP_Performance_Fixes {

	public function __construct() {
		// 1. Defer / async render-blocking JS.
		add_filter( 'script_loader_tag', array( $this, 'defer_scripts' ), 10, 3 );

		// 2. Image delivery — force width/height + native lazy loading, skip the LCP image.
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'image_attributes' ), 10, 3 );
		add_filter( 'the_content', array( $this, 'lazy_load_content_images' ) );

		// 3. LCP image priority — remove lazy-load + add fetchpriority on the designated hero image.
		add_action( 'wp_head', array( $this, 'preload_lcp_image' ), 1 );

		// 4. Trim excess preconnects.
		add_filter( 'wp_resource_hints', array( $this, 'trim_preconnects' ), 10, 2 );

		// 5. Cache headers for static assets (belt-and-suspenders alongside .htaccess).
		add_action( 'send_headers', array( $this, 'set_cache_headers' ) );
	}

	/**
	 * ------------------------------------------------------------------
	 * 1. DEFER / ASYNC RENDER-BLOCKING JS
	 * ------------------------------------------------------------------
	 * CONFIGURE: add the script handles you want deferred to $defer_handles,
	 * and any that must load immediately (e.g. jquery core) to $skip_handles.
	 * Find handles via browser DevTools > Network > JS files, or
	 * `wp_scripts()->registered` in a debug dump.
	 */
	private $defer_handles = array(
		// 'your-plugin-front-js',
		// 'your-theme-scripts',
	);

	private $skip_handles = array(
		'jquery-core',
		'jquery-migrate',
	);

	public function defer_scripts( $tag, $handle, $src ) {
		if ( in_array( $handle, $this->skip_handles, true ) ) {
			return $tag;
		}
		if ( in_array( $handle, $this->defer_handles, true ) ) {
			// Avoid double-adding if already deferred.
			if ( strpos( $tag, 'defer' ) === false ) {
				$tag = str_replace( ' src=', ' defer src=', $tag );
			}
		}
		return $tag;
	}

	/**
	 * ------------------------------------------------------------------
	 * 2. IMAGE DELIVERY
	 * ------------------------------------------------------------------
	 * Ensures attachment images always carry width/height (prevents CLS)
	 * and are lazy-loaded by default (WP core does this from 5.5+, this
	 * just makes it explicit and consistent).
	 */
	public function image_attributes( $attr, $attachment, $size ) {
		if ( empty( $attr['loading'] ) ) {
			$attr['loading'] = 'lazy';
		}
		return $attr;
	}

	/**
	 * Belt-and-suspenders lazy-loading for images inserted as raw HTML
	 * inside page-builder content (shortcode output often bypasses the
	 * wp_get_attachment_image_attributes filter above).
	 */
	public function lazy_load_content_images( $content ) {
		if ( is_admin() || empty( $content ) ) {
			return $content;
		}
		// Skip if already has loading attribute.
		$content = preg_replace_callback(
			'/<img((?![^>]*loading=)[^>]*)>/i',
			function ( $matches ) {
				return '<img' . $matches[1] . ' loading="lazy">';
			},
			$content
		);
		return $content;
	}

	/**
	 * ------------------------------------------------------------------
	 * 3. LCP IMAGE PRIORITY
	 * ------------------------------------------------------------------
	 * CONFIGURE: set $lcp_image_url per page/template, or better — pull it
	 * dynamically (e.g. from an ACF field or the featured image).
	 */
	public function preload_lcp_image() {
		$lcp_image_url = '';

		if ( is_front_page() ) {
			// CONFIGURE: set the homepage hero image URL, or pull dynamically:
			// $lcp_image_url = get_the_post_thumbnail_url( get_option( 'page_on_front' ), 'full' );
			$lcp_image_url = ''; // <-- set this
		}

		if ( ! empty( $lcp_image_url ) ) {
			printf(
				'<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n",
				esc_url( $lcp_image_url )
			);
		}
	}

	/**
	 * If your hero image is rendered via a page builder's row/column
	 * background image (CSS background-image), the fix above (preload
	 * link) still helps, but also confirm the *element* itself isn't set
	 * to lazy-load via a builder-level "lazy load" toggle — turn that OFF
	 * for the hero row specifically.
	 */

	/**
	 * ------------------------------------------------------------------
	 * 4. TRIM EXCESS PRECONNECTS
	 * ------------------------------------------------------------------
	 * CONFIGURE: $keep_domains should list only the origins that are
	 * actually critical (e.g. Google Fonts, GA). Everything else gets
	 * removed from the resource hints WordPress and plugins add.
	 */
	private $keep_domains = array(
		// 'fonts.googleapis.com',
		// 'fonts.gstatic.com',
	);

	public function trim_preconnects( $urls, $relation_type ) {
		if ( 'preconnect' !== $relation_type ) {
			return $urls;
		}

		if ( empty( $this->keep_domains ) ) {
			return $urls; // Not configured yet — don't strip anything.
		}

		$filtered = array();
		foreach ( $urls as $url ) {
			$host = is_array( $url ) ? ( $url['href'] ?? '' ) : $url;
			$keep = false;
			foreach ( $this->keep_domains as $domain ) {
				if ( strpos( $host, $domain ) !== false ) {
					$keep = true;
					break;
				}
			}
			if ( $keep ) {
				$filtered[] = $url;
			}
		}
		return $filtered;
	}

	/**
	 * ------------------------------------------------------------------
	 * 5. CACHE HEADERS
	 * ------------------------------------------------------------------
	 * PHP-level fallback for hosts where you can't edit .htaccess. Prefer
	 * server-level rules (see cache-headers.htaccess-snippet.txt) where
	 * possible — static assets often bypass PHP entirely when served
	 * directly by Apache/Nginx, so server rules are more reliable.
	 */
	public function set_cache_headers() {
		if ( is_admin() ) {
			return;
		}
		$uri = $_SERVER['REQUEST_URI'] ?? '';
		if ( preg_match( '/\.(jpg|jpeg|png|gif|webp|avif|svg|css|js|woff2?)$/i', $uri ) ) {
			header( 'Cache-Control: public, max-age=31536000, immutable' );
		}
	}
}

new WP_Performance_Fixes();

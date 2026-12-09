<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Foothill_Gold_Line
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function foothill_gold_line_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	// Adds a class of no-sidebar when there is no sidebar present.
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'foothill_gold_line_body_classes' );

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function foothill_gold_line_pingback_header() {
	if ( is_singular() && pings_open() ) {
		echo '<link rel="pingback" href="', esc_url( get_bloginfo( 'pingback_url' ) ), '">';
	}
}
add_action( 'wp_head', 'foothill_gold_line_pingback_header' );

/**
 * Render a video thumbnail, preferring YouTube over the saved image.
 *
 * @param int $post_id Video post ID.
 * @return string Image HTML, or an empty string when no image is available.
 */
function foothill_gold_line_video_thumbnail( $post_id ) {
	$media_thumb = get_field( 'media_thumb', $post_id );
	$attachment_id = is_array( $media_thumb ) ? ( $media_thumb['ID'] ?? 0 ) : ( is_numeric( $media_thumb ) ? $media_thumb : 0 );
	$fallback = $attachment_id ? wp_get_attachment_image( $attachment_id ) : '';
	$fallback_url = $attachment_id ? wp_get_attachment_image_url( $attachment_id ) : '';
	if ( ! $fallback && is_string( $media_thumb ) && ! is_numeric( $media_thumb ) ) {
		$fallback_url = esc_url( $media_thumb );
		$fallback = $fallback_url ? '<img src="' . $fallback_url . '" alt="' . esc_attr( get_the_title( $post_id ) ) . '">' : '';
	}
	if ( ! $fallback ) {
		$fallback = get_the_post_thumbnail( $post_id );
		$fallback_url = get_the_post_thumbnail_url( $post_id );
	}

	$url = get_field( 'media_url', $post_id );
	$parts = is_string( $url ) ? wp_parse_url( trim( $url ) ) : false;
	$host = strtolower( $parts['host'] ?? '' );
	$path = $parts['path'] ?? '';
	$video_id = '';
	if ( in_array( $host, array( 'youtu.be', 'www.youtu.be' ), true ) ) {
		$video_id = trim( $path, '/' );
	} elseif ( in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com' ), true ) ) {
		if ( '/watch' === rtrim( $path, '/' ) ) {
			parse_str( $parts['query'] ?? '', $query );
			$video_id = $query['v'] ?? '';
		} elseif ( preg_match( '~^/(?:embed|shorts|live|v)/([^/]+)/?$~', $path, $matches ) ) {
			$video_id = $matches[1];
		}
	}
	if ( ! is_string( $video_id ) || ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $video_id ) ) {
		return $fallback;
	}

	// Keep the fallback local to this image and prevent repeated error retries.
	$error_handler = $fallback_url
		? 'this.onerror=null;this.src=this.dataset.fallback;'
		: 'this.onerror=null;this.hidden=true;';
	return '<img src="' . esc_url( 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg' ) . '" alt="' . esc_attr( get_the_title( $post_id ) ) . '" loading="lazy" decoding="async" data-fallback="' . esc_url( $fallback_url ) . '" onerror="' . esc_attr( $error_handler ) . '">';
}

<?php
/*
 * Essential Events Calendar – frontend: the list (shortcode) and the single event page.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Frontend: [essential_events_calendar] list
 */

function ltp_eec_shortcode( $atts ) {
	$a = shortcode_atts( array(
		'per_page'   => ltp_eec_option( 'per_page' ),
		'pagination' => 'yes',
		'category'   => '',
		'venue'      => 0,
		'organizer'  => 0,
		'image'      => 'yes',
		'excerpt'    => 'yes',
		'months'     => 'yes',
		'past'       => 'no',
	), $atts, 'essential_events_calendar' );

	$yes  = function ( $v ) {
		return in_array( strtolower( (string) $v ), array( 'yes', '1', 'true' ), true );
	};
	$page = $yes( $a['pagination'] ) ? max( 1, (int) ( $_GET['eec-page'] ?? 1 ) ) : 1; // phpcs:ignore
	$res  = ltp_eec_query( array(
		'per_page'  => (int) $a['per_page'],
		'page'      => $page,
		'past'      => $yes( $a['past'] ),
		'category'  => $a['category'],
		'venue'     => (int) $a['venue'],
		'organizer' => (int) $a['organizer'],
		'count'     => $yes( $a['pagination'] ), // No pagination, no need to count.
	) );

	ltp_eec_enqueue_css();

	if ( ! $res['items'] ) {
		return '<div class="eec-list eec-empty"><p>' . esc_html__( 'There are no upcoming events at the moment.', 'essential-events-calendar' ) . '</p></div>';
	}

	$html  = '<div class="eec-list">';
	$month = '';
	foreach ( $res['items'] as $o ) {
		$ts = ltp_eec_ts( $o->start_at );
		if ( $yes( $a['months'] ) && wp_date( 'Y-m', $ts ) !== $month ) {
			$month = wp_date( 'Y-m', $ts );
			$html .= '<h2 class="eec-month">' . esc_html( wp_date( 'F Y', $ts ) ) . '</h2>';
		}
		$html .= ltp_eec_list_item( $o, $yes( $a['image'] ), $yes( $a['excerpt'] ) );
	}
	$html .= '</div>';

	$pages = (int) ceil( $res['total'] / max( 1, (int) $a['per_page'] ) );
	if ( $yes( $a['pagination'] ) && $pages > 1 ) {
		$html .= '<nav class="eec-pagination">' . paginate_links( array(
			'base'      => add_query_arg( 'eec-page', '%#%' ),
			'format'    => '',
			'current'   => $page,
			'total'     => $pages,
			'prev_text' => __( '« Earlier', 'essential-events-calendar' ),
			'next_text' => __( 'Later »', 'essential-events-calendar' ),
		) ) . '</nav>';
	}
	return $html;
}

function ltp_eec_list_item( $o, $show_image, $show_excerpt ) {
	$e     = ltp_eec_get_event( $o->event_id );
	$ts    = ltp_eec_ts( $o->start_at );
	$url   = 'none' === $e['type'] ? get_permalink( $o->event_id ) : ltp_eec_occurrence_url( $o );
	$venue = ltp_eec_venue_text( $e['venue_id'] );
	$cats  = get_the_terms( $o->event_id, ltp_eec_taxonomy() );

	$h  = '<article class="eec-item">';
	$h .= '<div class="eec-badge"><span class="eec-dow">' . esc_html( wp_date( 'D', $ts ) ) . '</span><span class="eec-day">' . esc_html( wp_date( 'j', $ts ) ) . '</span><span class="eec-mon">' . esc_html( wp_date( 'M', $ts ) ) . '</span></div>';
	if ( $show_image && has_post_thumbnail( $o->event_id ) ) {
		$h .= '<a class="eec-thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $o->event_id, 'medium' ) . '</a>';
	}
	$h .= '<div class="eec-body">';
	if ( $cats && ! is_wp_error( $cats ) ) {
		$h .= '<div class="eec-cats">' . esc_html( implode( ', ', wp_list_pluck( $cats, 'name' ) ) ) . '</div>';
	}
	$h .= '<h3 class="eec-title"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $o->event_id ) ) . '</a></h3>';
	$h .= '<div class="eec-meta"><span class="eec-date">' . esc_html( ltp_eec_format_date( $o ) ) . '</span> <span class="eec-time">' . esc_html( ltp_eec_format_time( $o ) ) . '</span>';
	if ( $venue ) {
		$h .= ' <span class="eec-venue">' . esc_html( $venue ) . '</span>';
	}
	$h .= '</div>';
	if ( $show_excerpt ) {
		$excerpt = get_the_excerpt( $o->event_id );
		if ( $excerpt ) {
			$h .= '<p class="eec-excerpt">' . esc_html( wp_trim_words( $excerpt, 25 ) ) . '</p>';
		}
	}
	$h .= '</div></article>';
	return $h;
}

/*
 * Frontend: single event page
 */

function ltp_eec_single_content( $content ) {
	if ( ! is_singular( LTP_EEC_EVENT ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id  = get_the_ID();
	$e   = ltp_eec_get_event( $id );
	$all = ltp_eec_occurrences_for( $id );
	if ( ! $all ) {
		return $content;
	}
	ltp_eec_enqueue_css();

	// Which date to show? ?eec-date=YYYY-MM-DD from the list, else the next upcoming one, else the last one.
	$now     = current_time( 'mysql' );
	$wanted  = isset( $_GET['eec-date'] ) ? sanitize_text_field( wp_unslash( $_GET['eec-date'] ) ) : ''; // phpcs:ignore
	$current = null;
	foreach ( $all as $o ) {
		if ( $wanted && substr( $o->start_at, 0, 10 ) === $wanted ) {
			$current = $o;
			break;
		}
	}
	if ( ! $current ) {
		foreach ( $all as $o ) {
			if ( $o->end_at >= $now ) {
				$current = $o;
				break;
			}
		}
	}
	$current = $current ?: end( $all );

	$rows = array(
		__( 'When', 'essential-events-calendar' )  => esc_html( ltp_eec_format_date( $current ) ),
		__( 'Time', 'essential-events-calendar' ) => esc_html( ltp_eec_format_time( $current ) ),
	);
	if ( $e['venue_id'] && get_post( $e['venue_id'] ) ) {
		$rows[ __( 'Where', 'essential-events-calendar' ) ] = ltp_eec_link( ltp_eec_venue_text( $e['venue_id'] ), get_post_meta( $e['venue_id'], '_eec_website', true ) );
	}
	if ( $e['organizer_id'] && get_post( $e['organizer_id'] ) ) {
		$rows[ __( 'Organizer', 'essential-events-calendar' ) ] = ltp_eec_link( get_the_title( $e['organizer_id'] ), get_post_meta( $e['organizer_id'], '_eec_website', true ) );
	}
	if ( $e['url'] ) {
		$rows[ __( 'More info', 'essential-events-calendar' ) ] = '<a href="' . esc_url( $e['url'] ) . '">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $e['url'] ) ) ) . '</a>';
	}

	$top = '';
	if ( ltp_eec_option( 'show_image_single' ) && has_post_thumbnail( $id ) ) {
		$top .= '<div class="eec-image">' . get_the_post_thumbnail( $id, 'large' ) . '</div>';
	}
	$top .= '<dl class="eec-details">';
	foreach ( $rows as $label => $value ) {
		$top .= '<dt>' . esc_html( $label ) . ':</dt><dd>' . $value . '</dd>';
	}
	$top .= '</dl>';

	// Other upcoming dates.
	$bottom = '';
	$limit  = (int) ltp_eec_option( 'other_dates_limit' );
	if ( $limit > 0 && count( $all ) > 1 ) {
		$others = array();
		foreach ( $all as $o ) {
			if ( $o->id !== $current->id && $o->end_at >= $now ) {
				$others[] = '<li><a href="' . esc_url( ltp_eec_occurrence_url( $o ) ) . '">' . esc_html( ltp_eec_format_date( $o, 'D j M Y' ) ) . '</a></li>';
			}
			if ( count( $others ) >= $limit ) {
				break;
			}
		}
		if ( $others ) {
			$bottom = '<div class="eec-other-dates"><h3>' . esc_html__( 'This event also takes place on:', 'essential-events-calendar' ) . '</h3><ul>' . implode( '', $others ) . '</ul></div>';
		}
	}

	return '<div class="eec-single">' . $top . '</div>' . $content . $bottom;
}

// Only load the styling where needed: on an event or a page with [essential_events_calendar].
function ltp_eec_maybe_enqueue() {
	$post = get_post();
	if ( is_singular( LTP_EEC_EVENT ) || ( is_singular() && $post && has_shortcode( $post->post_content, 'essential_events_calendar' ) ) ) {
		ltp_eec_enqueue_css();
	}
}

function ltp_eec_enqueue_css() {
	if ( ltp_eec_option( 'load_css' ) ) {
		wp_enqueue_style( 'essential-events-calendar', plugins_url( 'eec.css', __FILE__ ), array(), LTP_EEC_VERSION );
	}
}

<?php
/*
 * Essential Events Calendar – data, recurrence and helper functions.
 * These functions can also be used in your theme, e.g. ltp_eec_get_event() and ltp_eec_query().
 */

defined( 'ABSPATH' ) || exit;

/*
 * Settings
 */

function ltp_eec_defaults() {
	return array(
		'slug'              => 'events',
		'per_page'          => 10,
		'horizon_months'    => 12,
		'other_dates_limit' => 20,
		'show_image_single' => 0,
		'load_css'          => 1,
		'categories'        => 'own', // 'own' = separate event categories, 'post' = the normal WordPress post categories.
	);
}

function ltp_eec_option( $key ) {
	$opts = wp_parse_args( (array) get_option( 'ltp_eec_settings', array() ), ltp_eec_defaults() );
	return $opts[ $key ] ?? null; // get_option is already cached (autoload), so this costs no query.
}

/*
 * Post types: Event (public), Venue and Organizer (backend only, shared between events), Category
 */

function ltp_eec_register_post_types() {
	register_post_type( LTP_EEC_EVENT, array(
		'labels'        => array(
			'name'                  => __( 'Events', 'essential-events-calendar' ),
			'singular_name'         => __( 'Event', 'essential-events-calendar' ),
			'all_items'             => __( 'All events', 'essential-events-calendar' ),
			'add_new'               => __( 'Add event', 'essential-events-calendar' ),
			'add_new_item'          => __( 'Add new event', 'essential-events-calendar' ),
			'edit_item'             => __( 'Edit event', 'essential-events-calendar' ),
			'view_item'             => __( 'View event', 'essential-events-calendar' ),
			'search_items'          => __( 'Search events', 'essential-events-calendar' ),
			'not_found'             => __( 'No events found', 'essential-events-calendar' ),
			'not_found_in_trash'    => __( 'No events found in Trash', 'essential-events-calendar' ),
			'featured_image'        => __( 'Event image', 'essential-events-calendar' ),
			'set_featured_image'    => __( 'Set event image', 'essential-events-calendar' ),
			'remove_featured_image' => __( 'Remove event image', 'essential-events-calendar' ),
		),
		'public'        => true,
		'has_archive'   => false, // The overview is a regular page with [essential_events_calendar] on it.
		'rewrite'       => array( 'slug' => ltp_eec_option( 'slug' ), 'with_front' => false ),
		'menu_icon'     => 'dashicons-calendar-alt',
		'menu_position' => 5,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
		'show_in_rest'  => true,
	) );

	$shared = array(
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => 'edit.php?post_type=' . LTP_EEC_EVENT,
		'supports'           => array( 'title' ),
		'rewrite'            => false,
	);

	register_post_type( LTP_EEC_VENUE, $shared + array(
		'labels' => array(
			'name'          => __( 'Venues', 'essential-events-calendar' ),
			'singular_name' => __( 'Venue', 'essential-events-calendar' ),
			'all_items'     => __( 'Venues', 'essential-events-calendar' ),
			'add_new'       => __( 'Add venue', 'essential-events-calendar' ),
			'add_new_item'  => __( 'Add new venue', 'essential-events-calendar' ),
			'edit_item'     => __( 'Edit venue', 'essential-events-calendar' ),
			'not_found'     => __( 'No venues found', 'essential-events-calendar' ),
		),
	) );

	register_post_type( LTP_EEC_ORGANIZER, $shared + array(
		'labels' => array(
			'name'          => __( 'Organizers', 'essential-events-calendar' ),
			'singular_name' => __( 'Organizer', 'essential-events-calendar' ),
			'all_items'     => __( 'Organizers', 'essential-events-calendar' ),
			'add_new'       => __( 'Add organizer', 'essential-events-calendar' ),
			'add_new_item'  => __( 'Add new organizer', 'essential-events-calendar' ),
			'edit_item'     => __( 'Edit organizer', 'essential-events-calendar' ),
			'not_found'     => __( 'No organizers found', 'essential-events-calendar' ),
		),
	) );

	// Categories: either the normal post categories, or a separate set just for events.
	if ( 'category' === ltp_eec_taxonomy() ) {
		register_taxonomy_for_object_type( 'category', LTP_EEC_EVENT );
		return;
	}
	register_taxonomy( LTP_EEC_CATEGORY, LTP_EEC_EVENT, array(
		'labels'            => array(
			'name'          => __( 'Categories', 'essential-events-calendar' ),
			'singular_name' => __( 'Category', 'essential-events-calendar' ),
			'add_new_item'  => __( 'Add new category', 'essential-events-calendar' ),
		),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => false,
	) );
}

// The taxonomy events use for categories, based on the setting.
function ltp_eec_taxonomy() {
	return 'post' === ltp_eec_option( 'categories' ) ? 'category' : LTP_EEC_CATEGORY;
}

/*
 * Event data
 */

function ltp_eec_get_event( $post_id ) {
	$m = function ( $key ) use ( $post_id ) {
		return get_post_meta( $post_id, '_eec_' . $key, true );
	};
	$dates = $m( 'dates' );
	return array(
		'start_date'   => (string) $m( 'start_date' ),
		'start_time'   => (string) $m( 'start_time' ),
		'end_date'     => (string) $m( 'end_date' ),
		'end_time'     => (string) $m( 'end_time' ),
		'all_day'      => (bool) $m( 'all_day' ),
		'type'         => $m( 'recurrence' ) ?: 'none',
		'interval'     => max( 1, (int) $m( 'interval' ) ),
		'unit'         => $m( 'unit' ) ?: 'week',
		'until'        => (string) $m( 'until' ),
		'dates'        => is_array( $dates ) ? $dates : array(),
		'venue_id'     => (int) $m( 'venue_id' ),
		'organizer_id' => (int) $m( 'organizer_id' ),
		'url'          => (string) $m( 'url' ),
	);
}

/*
 * Recurrence: event + recurrence settings => list of dates
 */

function ltp_eec_make_date( $date, $time, $tz ) {
	if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return null;
	}
	$time = ( is_string( $time ) && preg_match( '/^\d{1,2}:\d{2}$/', $time ) ) ? $time : '00:00';
	$dt   = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, $tz );
	return $dt ?: null;
}

// Add N units without overflowing into the next month (31 Jan + 1 month = 28/29 Feb).
function ltp_eec_add( DateTimeImmutable $base, $n, $unit ) {
	if ( 'day' === $unit ) {
		return $base->modify( "+{$n} days" );
	}
	if ( 'week' === $unit ) {
		return $base->modify( '+' . ( 7 * $n ) . ' days' );
	}
	if ( 'year' === $unit ) {
		$n *= 12;
	}
	$day   = (int) $base->format( 'j' );
	$first = $base->modify( 'first day of this month' )->modify( "+{$n} months" );
	return $first->setDate( (int) $first->format( 'Y' ), (int) $first->format( 'n' ), min( $day, (int) $first->format( 't' ) ) );
}

function ltp_eec_build_occurrences( array $e, DateTimeZone $tz, DateTimeImmutable $horizon ) {
	$start = ltp_eec_make_date( $e['start_date'], $e['all_day'] ? '00:00' : $e['start_time'], $tz );
	if ( ! $start ) {
		return array();
	}

	$end_date = $e['end_date'] ? $e['end_date'] : $e['start_date'];
	$end_time = $e['all_day'] ? '23:59' : ( $e['end_time'] ? $e['end_time'] : $e['start_time'] );
	$end      = ltp_eec_make_date( $end_date, $end_time, $tz );
	if ( ! $end || $end < $start ) {
		$end = $start;
	}
	$duration = $end->getTimestamp() - $start->getTimestamp();

	$starts = array( $start );
	if ( 'interval' === $e['type'] ) {
		$unit  = in_array( $e['unit'], array( 'day', 'week', 'month', 'year' ), true ) ? $e['unit'] : 'week';
		$limit = $horizon;
		if ( $e['until'] ) {
			$until = ltp_eec_make_date( $e['until'], '23:59', $tz );
			if ( $until ) {
				$limit = $until;
			}
		}
		for ( $i = 1; $i < 1000; $i++ ) {
			$next = ltp_eec_add( $start, max( 1, (int) $e['interval'] ) * $i, $unit );
			if ( $next > $limit ) {
				break;
			}
			$starts[] = $next;
		}
	} elseif ( 'dates' === $e['type'] ) {
		foreach ( array_slice( (array) $e['dates'], 0, 1000 ) as $d ) {
			$extra = ltp_eec_make_date( $d, $e['all_day'] ? '00:00' : $e['start_time'], $tz );
			if ( $extra ) {
				$starts[] = $extra;
			}
		}
	}

	$out = array();
	foreach ( $starts as $s ) {
		$key         = $s->format( 'Y-m-d H:i:s' );
		$out[ $key ] = array(
			'start'   => $key,
			'end'     => $s->modify( '+' . $duration . ' seconds' )->format( 'Y-m-d H:i:s' ),
			'all_day' => $e['all_day'] ? 1 : 0,
		);
	}
	ksort( $out );
	return array_values( $out );
}

/*
 * Occurrences table: every date of an event is a row, so the list is one simple, paginated query.
 */

function ltp_eec_table() {
	global $wpdb;
	return $wpdb->prefix . 'eec_occurrences';
}

function ltp_eec_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	// Venue, organizer and status are stored in the table itself, so the list needs no postmeta joins.
	dbDelta( 'CREATE TABLE ' . ltp_eec_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		event_id bigint(20) unsigned NOT NULL,
		venue_id bigint(20) unsigned NOT NULL DEFAULT 0,
		organizer_id bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'publish',
		start_at datetime NOT NULL,
		end_at datetime NOT NULL,
		all_day tinyint(1) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY status_end_start (status,end_at,start_at),
		KEY event_start (event_id,start_at),
		KEY venue_id (venue_id),
		KEY organizer_id (organizer_id)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'ltp_eec_db_version', LTP_EEC_DB_VERSION );
}

function ltp_eec_maybe_install() {
	$version = get_option( 'ltp_eec_db_version' );
	if ( LTP_EEC_DB_VERSION !== $version ) {
		ltp_eec_install();
		if ( $version ) {
			update_option( 'ltp_eec_resync', 1 ); // Rewrite existing events after a table change.
		}
	}
}

// Rewrite all dates of one event: one DELETE and one INSERT with all rows at once.
function ltp_eec_sync( $post_id ) {
	global $wpdb;
	$t = ltp_eec_table();
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE event_id = %d", $post_id ) ); // phpcs:ignore

	$post = get_post( $post_id );
	if ( ! $post || LTP_EEC_EVENT !== $post->post_type ) {
		return;
	}
	$e       = ltp_eec_get_event( $post_id );
	$tz      = wp_timezone();
	$horizon = ( new DateTimeImmutable( 'now', $tz ) )->modify( '+' . (int) ltp_eec_option( 'horizon_months' ) . ' months' );
	$rows    = array();
	foreach ( ltp_eec_build_occurrences( $e, $tz, $horizon ) as $o ) {
		$rows[] = $wpdb->prepare( '(%d,%d,%d,%s,%s,%s,%d)', $post_id, $e['venue_id'], $e['organizer_id'], $post->post_status, $o['start'], $o['end'], $o['all_day'] );
	}
	foreach ( array_chunk( $rows, 200 ) as $chunk ) {
		$wpdb->query( "INSERT INTO {$t} (event_id,venue_id,organizer_id,status,start_at,end_at,all_day) VALUES " . implode( ',', $chunk ) ); // phpcs:ignore
	}
}

// Publish, unpublish or trash: only update the status, don't rebuild everything.
function ltp_eec_status_change( $new, $old, $post ) {
	global $wpdb;
	if ( $new !== $old && LTP_EEC_EVENT === $post->post_type ) {
		$wpdb->update( ltp_eec_table(), array( 'status' => $new ), array( 'event_id' => $post->ID ), array( '%s' ), array( '%d' ) );
	}
}

// Daily: recurring events without an end date get new dates added.
function ltp_eec_daily() {
	$ids = get_posts( array(
		'post_type'   => LTP_EEC_EVENT,
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_query'  => array(
			array( 'key' => '_eec_recurrence', 'value' => 'interval' ),
			array( 'key' => '_eec_until', 'value' => '' ),
		),
	) );
	foreach ( $ids as $id ) {
		ltp_eec_sync( $id );
	}
}

function ltp_eec_sync_all() {
	foreach ( get_posts( array( 'post_type' => LTP_EEC_EVENT, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		ltp_eec_sync( $id );
	}
}

function ltp_eec_delete_post( $post_id ) {
	global $wpdb;
	if ( get_post_type( $post_id ) === LTP_EEC_EVENT ) {
		$wpdb->delete( ltp_eec_table(), array( 'event_id' => $post_id ), array( '%d' ) );
	}
}

/*
 * Query: upcoming (or past) dates, paginated
 */

function ltp_eec_query( array $args ) {
	global $wpdb;
	$a = wp_parse_args( $args, array(
		'per_page'  => 10,
		'page'      => 1,
		'past'      => false,
		'category'  => '',
		'venue'     => 0,
		'organizer' => 0,
		'event_id'  => 0,
		'count'     => true,
	) );

	$t     = ltp_eec_table();
	$join  = '';
	$where = array( "o.status = 'publish'" );
	// Upcoming = not finished yet, so an event that is happening right now is still listed.
	$where[] = $wpdb->prepare( $a['past'] ? 'o.end_at < %s' : 'o.end_at >= %s', current_time( 'mysql' ) );

	if ( $a['event_id'] ) {
		$where[] = $wpdb->prepare( 'o.event_id = %d', $a['event_id'] );
	}
	if ( $a['venue'] ) {
		$where[] = $wpdb->prepare( 'o.venue_id = %d', $a['venue'] );
	}
	if ( $a['organizer'] ) {
		$where[] = $wpdb->prepare( 'o.organizer_id = %d', $a['organizer'] );
	}
	if ( $a['category'] ) {
		// Look up the category IDs first (cached by WordPress), then one join on term_relationships.
		$tt_ids = get_terms( array(
			'taxonomy'   => ltp_eec_taxonomy(),
			'slug'       => array_map( 'sanitize_title', explode( ',', (string) $a['category'] ) ),
			'fields'     => 'tt_ids',
			'hide_empty' => false,
		) );
		if ( is_wp_error( $tt_ids ) || ! $tt_ids ) {
			return array( 'total' => 0, 'items' => array() );
		}
		$join   .= " INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = o.event_id";
		$where[] = 'tr.term_taxonomy_id IN (' . implode( ',', array_map( 'intval', $tt_ids ) ) . ')';
	}

	// Only DISTINCT when an event can be in several of the chosen categories.
	$distinct = ( $a['category'] && strpos( $a['category'], ',' ) !== false ) ? 'DISTINCT ' : '';
	$from     = "FROM {$t} o{$join} WHERE " . implode( ' AND ', $where );
	$order    = $a['past'] ? 'o.start_at DESC, o.id DESC' : 'o.start_at ASC, o.id ASC';
	$limit    = max( 1, (int) $a['per_page'] );
	$offset   = ( max( 1, (int) $a['page'] ) - 1 ) * $limit;

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- alle delen zijn hierboven voorbereid.
	$items = $wpdb->get_results( "SELECT {$distinct}o.* {$from} ORDER BY {$order} LIMIT {$offset}, {$limit}" ) ?: array();
	$total = $a['count'] ? (int) $wpdb->get_var( "SELECT COUNT({$distinct}o.id) {$from}" ) : count( $items );
	// phpcs:enable

	ltp_eec_prime_caches( $items );
	return array( 'total' => $total, 'items' => $items );
}

// Load all posts, meta, categories and images for a list in a few queries, instead of per event.
function ltp_eec_prime_caches( $items ) {
	if ( ! $items ) {
		return;
	}
	$ids = array_unique( array_map( 'intval', wp_list_pluck( $items, 'event_id' ) ) );
	$rel = array_merge( wp_list_pluck( $items, 'venue_id' ), wp_list_pluck( $items, 'organizer_id' ) );
	_prime_post_caches( $ids, true, true );
	$thumbs = array();
	foreach ( $ids as $id ) {
		$thumbs[] = (int) get_post_meta( $id, '_thumbnail_id', true );
	}
	_prime_post_caches( array_filter( array_unique( array_merge( array_map( 'intval', $rel ), $thumbs ) ) ), false, true );
}

function ltp_eec_occurrences_for( $post_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ltp_eec_table() . ' WHERE event_id = %d ORDER BY start_at ASC', $post_id ) ) ?: array(); // phpcs:ignore
}

// Next date per event, for a whole set of events in one query (admin column).
function ltp_eec_next_dates( array $event_ids ) {
	global $wpdb;
	$event_ids = array_filter( array_map( 'intval', $event_ids ) );
	if ( ! $event_ids ) {
		return array();
	}
	$rows = $wpdb->get_results( $wpdb->prepare(
		'SELECT o.* FROM ' . ltp_eec_table() . ' o INNER JOIN (SELECT event_id, MIN(start_at) AS s FROM ' . ltp_eec_table() . ' WHERE end_at >= %s AND event_id IN (' . implode( ',', $event_ids ) . ') GROUP BY event_id) n ON n.event_id = o.event_id AND n.s = o.start_at', // phpcs:ignore
		current_time( 'mysql' )
	) );
	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r->event_id ] = $r;
	}
	return $out;
}

/*
 * Formatting helpers
 */

function ltp_eec_ts( $mysql ) {
	return ( new DateTimeImmutable( $mysql, wp_timezone() ) )->getTimestamp();
}

function ltp_eec_format_date( $o, $format = 'j F Y' ) {
	$start = wp_date( $format, ltp_eec_ts( $o->start_at ) );
	if ( substr( $o->start_at, 0, 10 ) !== substr( $o->end_at, 0, 10 ) ) {
		return $start . ' – ' . wp_date( $format, ltp_eec_ts( $o->end_at ) );
	}
	return $start;
}

function ltp_eec_format_time( $o ) {
	if ( $o->all_day ) {
		return __( 'All day', 'essential-events-calendar' );
	}
	$tf    = get_option( 'time_format' ) ?: 'H:i';
	$start = wp_date( $tf, ltp_eec_ts( $o->start_at ) );
	$end   = wp_date( $tf, ltp_eec_ts( $o->end_at ) );
	$time  = ( $o->start_at === $o->end_at || $start === $end ) ? $start : $start . ' – ' . $end;
	/* translators: %s: time or time range */
	return sprintf( _x( '%s', 'time with optional suffix, e.g. "%s uur" in Dutch', 'essential-events-calendar' ), $time );
}

function ltp_eec_venue_text( $venue_id, $with_address = true ) {
	if ( ! $venue_id || ! get_post( $venue_id ) ) {
		return '';
	}
	$parts = array( get_the_title( $venue_id ) );
	if ( $with_address ) {
		$parts[] = trim( get_post_meta( $venue_id, '_eec_address', true ) );
		$parts[] = trim( get_post_meta( $venue_id, '_eec_city', true ) );
	}
	return implode( ', ', array_filter( $parts ) );
}

function ltp_eec_link( $text, $url ) {
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
}

function ltp_eec_occurrence_url( $o ) {
	return add_query_arg( 'eec-date', substr( $o->start_at, 0, 10 ), get_permalink( $o->event_id ) );
}

<?php
/*
 * Essential Events Calendar – admin: input fields, columns and settings.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Admin: event input fields
 */

function ltp_eec_add_meta_boxes() {
	add_meta_box( 'eec_when', __( 'When', 'essential-events-calendar' ), 'ltp_eec_box_when', LTP_EEC_EVENT, 'normal', 'high' );
	add_meta_box( 'eec_where', __( 'Venue and organizer', 'essential-events-calendar' ), 'ltp_eec_box_where', LTP_EEC_EVENT, 'normal', 'high' );
	add_meta_box( 'eec_venue', __( 'Details', 'essential-events-calendar' ), 'ltp_eec_box_venue', LTP_EEC_VENUE, 'normal', 'high' );
	add_meta_box( 'eec_organizer', __( 'Details', 'essential-events-calendar' ), 'ltp_eec_box_organizer', LTP_EEC_ORGANIZER, 'normal', 'high' );
}

function ltp_eec_box_when( $post ) {
	$e = ltp_eec_get_event( $post->ID );
	wp_nonce_field( 'ltp_eec_save', 'ltp_eec_nonce' );
	$units = array(
		'day'   => __( 'day(s)', 'essential-events-calendar' ),
		'week'  => __( 'week(s)', 'essential-events-calendar' ),
		'month' => __( 'month(s)', 'essential-events-calendar' ),
		'year'  => __( 'year(s)', 'essential-events-calendar' ),
	);
	?>
	<div class="eec-box">
		<p class="eec-row">
			<label><strong><?php esc_html_e( 'Starts on', 'essential-events-calendar' ); ?></strong><br>
				<input type="date" name="eec[start_date]" value="<?php echo esc_attr( $e['start_date'] ); ?>"></label>
			<label class="eec-time"><strong><?php esc_html_e( 'at', 'essential-events-calendar' ); ?></strong><br>
				<input type="time" name="eec[start_time]" value="<?php echo esc_attr( $e['start_time'] ); ?>"></label>
			<label class="eec-time"><strong><?php esc_html_e( 'to', 'essential-events-calendar' ); ?></strong><br>
				<input type="time" name="eec[end_time]" value="<?php echo esc_attr( $e['end_time'] ); ?>"></label>
		</p>
		<p><label><input type="checkbox" name="eec[all_day]" value="1" class="eec-allday" <?php checked( $e['all_day'] ); ?>> <?php esc_html_e( 'All day (no times)', 'essential-events-calendar' ); ?></label></p>
		<p><label><?php esc_html_e( 'Lasts several days? End date:', 'essential-events-calendar' ); ?>
			<input type="date" name="eec[end_date]" value="<?php echo esc_attr( $e['end_date'] ); ?>"></label>
			<span class="description"><?php esc_html_e( 'Leave empty for a single-day event.', 'essential-events-calendar' ); ?></span></p>

		<hr>
		<p><strong><?php esc_html_e( 'Recurrence', 'essential-events-calendar' ); ?></strong></p>
		<p class="eec-choices">
			<label><input type="radio" name="eec[recurrence]" value="none" <?php checked( $e['type'], 'none' ); ?>> <?php esc_html_e( 'Once', 'essential-events-calendar' ); ?></label>
			<label><input type="radio" name="eec[recurrence]" value="interval" <?php checked( $e['type'], 'interval' ); ?>> <?php esc_html_e( 'Repeats regularly', 'essential-events-calendar' ); ?></label>
			<label><input type="radio" name="eec[recurrence]" value="dates" <?php checked( $e['type'], 'dates' ); ?>> <?php esc_html_e( 'On specific dates', 'essential-events-calendar' ); ?></label>
		</p>
		<div class="eec-rec eec-rec-interval">
			<p><?php esc_html_e( 'Every', 'essential-events-calendar' ); ?>
				<input type="number" min="1" max="99" class="small-text" name="eec[interval]" value="<?php echo esc_attr( $e['interval'] ); ?>">
				<select name="eec[unit]">
					<?php foreach ( $units as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $e['unit'], $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php esc_html_e( 'until', 'essential-events-calendar' ); ?>
				<input type="date" name="eec[until]" value="<?php echo esc_attr( $e['until'] ); ?>">
			</p>
			<p class="description"><?php esc_html_e( 'No end date? Then the series keeps going; the list shows it as far ahead as set under Settings.', 'essential-events-calendar' ); ?></p>
		</div>
		<div class="eec-rec eec-rec-dates">
			<p class="description"><?php esc_html_e( 'Extra dates besides the start date above. Start and end times are the same.', 'essential-events-calendar' ); ?></p>
			<ul class="eec-dates">
				<?php foreach ( $e['dates'] as $d ) : ?>
					<li><input type="date" name="eec[dates][]" value="<?php echo esc_attr( $d ); ?>"> <button type="button" class="button-link eec-remove"><?php esc_html_e( 'remove', 'essential-events-calendar' ); ?></button></li>
				<?php endforeach; ?>
			</ul>
			<p><button type="button" class="button eec-add-date"><?php esc_html_e( '+ Add date', 'essential-events-calendar' ); ?></button></p>
		</div>
	</div>
	<?php
}

function ltp_eec_select( $name, $post_type, $current, $new_label ) {
	$items = get_posts( array( 'post_type' => $post_type, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish' ) );
	echo '<select name="eec[' . esc_attr( $name ) . ']" class="eec-pick">';
	echo '<option value="0">' . esc_html__( '— None —', 'essential-events-calendar' ) . '</option>';
	foreach ( $items as $item ) {
		echo '<option value="' . (int) $item->ID . '"' . selected( $current, $item->ID, false ) . '>' . esc_html( $item->post_title ) . '</option>';
	}
	echo '<option value="new">' . esc_html( $new_label ) . '</option>';
	echo '</select>';
}

function ltp_eec_box_where( $post ) {
	$e = ltp_eec_get_event( $post->ID );
	?>
	<div class="eec-box">
		<p><label><strong><?php esc_html_e( 'Venue', 'essential-events-calendar' ); ?></strong></label><br>
			<?php ltp_eec_select( 'venue_id', LTP_EEC_VENUE, $e['venue_id'], __( '+ New venue…', 'essential-events-calendar' ) ); ?></p>
		<div class="eec-new">
			<p><input type="text" name="eec[new_venue][name]" placeholder="<?php esc_attr_e( 'Venue name', 'essential-events-calendar' ); ?>" class="regular-text"></p>
			<p><input type="text" name="eec[new_venue][address]" placeholder="<?php esc_attr_e( 'Address', 'essential-events-calendar' ); ?>" class="regular-text"></p>
			<p><input type="text" name="eec[new_venue][city]" placeholder="<?php esc_attr_e( 'City', 'essential-events-calendar' ); ?>" class="regular-text"></p>
		</div>

		<p><label><strong><?php esc_html_e( 'Organizer', 'essential-events-calendar' ); ?></strong></label><br>
			<?php ltp_eec_select( 'organizer_id', LTP_EEC_ORGANIZER, $e['organizer_id'], __( '+ New organizer…', 'essential-events-calendar' ) ); ?></p>
		<div class="eec-new">
			<p><input type="text" name="eec[new_organizer][name]" placeholder="<?php esc_attr_e( 'Organizer name', 'essential-events-calendar' ); ?>" class="regular-text"></p>
			<p><input type="url" name="eec[new_organizer][website]" placeholder="<?php esc_attr_e( 'Website (optional)', 'essential-events-calendar' ); ?>" class="regular-text"></p>
		</div>

		<p><label><strong><?php esc_html_e( 'More info (link)', 'essential-events-calendar' ); ?></strong><br>
			<input type="url" name="eec[url]" value="<?php echo esc_attr( $e['url'] ); ?>" class="regular-text" placeholder="https://"></label></p>
	</div>
	<?php
}

function ltp_eec_box_venue( $post ) {
	wp_nonce_field( 'ltp_eec_save', 'ltp_eec_nonce' );
	$fields = array(
		'address' => __( 'Address', 'essential-events-calendar' ),
		'city'    => __( 'City', 'essential-events-calendar' ),
		'website' => __( 'Website', 'essential-events-calendar' ),
	);
	ltp_eec_simple_fields( $post->ID, $fields );
}

function ltp_eec_box_organizer( $post ) {
	wp_nonce_field( 'ltp_eec_save', 'ltp_eec_nonce' );
	ltp_eec_simple_fields( $post->ID, array( 'website' => __( 'Website', 'essential-events-calendar' ) ) );
}

function ltp_eec_simple_fields( $post_id, $fields ) {
	echo '<table class="form-table" role="presentation">';
	foreach ( $fields as $key => $label ) {
		printf(
			'<tr><th><label for="eec-%1$s">%2$s</label></th><td><input id="eec-%1$s" type="%4$s" class="regular-text" name="eec[%1$s]" value="%3$s"></td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( get_post_meta( $post_id, '_eec_' . $key, true ) ),
			'website' === $key ? 'url' : 'text'
		);
	}
	echo '</table>';
}

function ltp_eec_save_post( $post_id, $post ) {
	if ( ! isset( $_POST['ltp_eec_nonce'], $_POST['eec'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ltp_eec_nonce'] ) ), 'ltp_eec_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in = wp_unslash( (array) $_POST['eec'] ); // phpcs:ignore -- sanitized per field below.

	if ( in_array( $post->post_type, array( LTP_EEC_VENUE, LTP_EEC_ORGANIZER ), true ) ) {
		foreach ( array( 'address', 'city' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				update_post_meta( $post_id, '_eec_' . $k, sanitize_text_field( $in[ $k ] ) );
			}
		}
		if ( isset( $in['website'] ) ) {
			update_post_meta( $post_id, '_eec_website', esc_url_raw( $in['website'] ) );
		}
		return;
	}

	if ( LTP_EEC_EVENT !== $post->post_type ) {
		return;
	}

	$date = function ( $v ) {
		return ( is_string( $v ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) ? $v : '';
	};
	$time = function ( $v ) {
		return ( is_string( $v ) && preg_match( '/^\d{1,2}:\d{2}$/', $v ) ) ? $v : '';
	};

	$start_date = $date( $in['start_date'] ?? '' );
	$end_date   = $date( $in['end_date'] ?? '' );
	if ( $end_date && $end_date <= $start_date ) {
		$end_date = '';
	}
	$type  = in_array( $in['recurrence'] ?? '', array( 'none', 'interval', 'dates' ), true ) ? $in['recurrence'] : 'none';
	$dates = array_values( array_unique( array_filter( array_map( $date, (array) ( $in['dates'] ?? array() ) ) ) ) );
	sort( $dates );

	$meta = array(
		'start_date'   => $start_date,
		'start_time'   => $time( $in['start_time'] ?? '' ),
		'end_date'     => $end_date,
		'end_time'     => $time( $in['end_time'] ?? '' ),
		'all_day'      => empty( $in['all_day'] ) ? '' : '1',
		'recurrence'   => $type,
		'interval'     => max( 1, min( 99, (int) ( $in['interval'] ?? 1 ) ) ),
		'unit'         => in_array( $in['unit'] ?? '', array( 'day', 'week', 'month', 'year' ), true ) ? $in['unit'] : 'week',
		'until'        => $date( $in['until'] ?? '' ),
		'dates'        => $dates,
		'url'          => esc_url_raw( $in['url'] ?? '' ),
		'venue_id'     => ltp_eec_pick_or_create( $in, 'venue_id', 'new_venue', LTP_EEC_VENUE ),
		'organizer_id' => ltp_eec_pick_or_create( $in, 'organizer_id', 'new_organizer', LTP_EEC_ORGANIZER ),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $post_id, '_eec_' . $k, $v );
	}
	ltp_eec_sync( $post_id );
}

// Pick an existing venue/organizer, or create a new one on the spot.
function ltp_eec_pick_or_create( $in, $key, $new_key, $post_type ) {
	$value = $in[ $key ] ?? 0;
	if ( 'new' !== $value ) {
		return get_post_type( (int) $value ) === $post_type ? (int) $value : 0;
	}
	$new  = (array) ( $in[ $new_key ] ?? array() );
	$name = sanitize_text_field( $new['name'] ?? '' );
	if ( '' === $name || ! current_user_can( 'publish_posts' ) ) {
		return 0;
	}
	$id = wp_insert_post( array( 'post_type' => $post_type, 'post_title' => $name, 'post_status' => 'publish' ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	foreach ( array( 'address', 'city' ) as $k ) {
		if ( ! empty( $new[ $k ] ) ) {
			update_post_meta( $id, '_eec_' . $k, sanitize_text_field( $new[ $k ] ) );
		}
	}
	if ( ! empty( $new['website'] ) ) {
		update_post_meta( $id, '_eec_website', esc_url_raw( $new['website'] ) );
	}
	return $id;
}

/*
 * Admin: columns in the event list
 */

function ltp_eec_columns( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		if ( 'date' === $k ) {
			$new['eec_when']  = __( 'When', 'essential-events-calendar' );
			$new['eec_where'] = __( 'Venue', 'essential-events-calendar' );
			$new['eec_rec']   = __( 'Recurrence', 'essential-events-calendar' );
			continue; // The default "published" date column only confuses here.
		}
		$new[ $k ] = $v;
	}
	return $new;
}

function ltp_eec_column( $col, $post_id ) {
	$e = ltp_eec_get_event( $post_id );
	if ( 'eec_when' === $col ) {
		static $next = null;
		if ( null === $next ) {
			global $wp_query;
			$next = ltp_eec_next_dates( wp_list_pluck( (array) $wp_query->posts, 'ID' ) ); // One query for the whole page.
		}
		if ( isset( $next[ $post_id ] ) ) {
			$o = $next[ $post_id ];
			echo esc_html( ltp_eec_format_date( $o, 'j M Y' ) . ', ' . ltp_eec_format_time( $o ) );
		} elseif ( $e['start_date'] ) {
			echo '<span style="color:#999">' . esc_html( wp_date( 'j M Y', ltp_eec_ts( $e['start_date'] ) ) . ' ' . __( '(past)', 'essential-events-calendar' ) ) . '</span>';
		} else {
			echo '—';
		}
	} elseif ( 'eec_where' === $col ) {
		echo esc_html( ltp_eec_venue_text( $e['venue_id'], false ) ?: '—' );
	} elseif ( 'eec_rec' === $col ) {
		if ( 'interval' === $e['type'] ) {
			echo esc_html( ltp_eec_recurrence_text( $e ) );
		} elseif ( 'dates' === $e['type'] ) {
			/* translators: %d: number of dates */
			echo esc_html( sprintf( _n( '%d date', '%d dates', count( $e['dates'] ) + 1, 'essential-events-calendar' ), count( $e['dates'] ) + 1 ) );
		} else {
			echo '—';
		}
	}
}

function ltp_eec_recurrence_text( $e ) {
	$n      = (int) $e['interval'];
	$labels = array(
		/* translators: %d: number */
		'day'   => _n( 'Every day', 'Every %d days', $n, 'essential-events-calendar' ),
		'week'  => _n( 'Every week', 'Every %d weeks', $n, 'essential-events-calendar' ),
		'month' => _n( 'Every month', 'Every %d months', $n, 'essential-events-calendar' ),
		'year'  => _n( 'Every year', 'Every %d years', $n, 'essential-events-calendar' ),
	);
	$text = sprintf( $labels[ $e['unit'] ] ?? $labels['week'], $n );
	if ( $e['until'] ) {
		/* translators: %s: date */
		$text .= ' ' . sprintf( __( 'until %s', 'essential-events-calendar' ), wp_date( 'j M Y', ltp_eec_ts( $e['until'] ) ) );
	}
	return $text;
}

function ltp_eec_sortable( $cols ) {
	$cols['eec_when'] = 'eec_when';
	return $cols;
}

// Default admin sorting: by start date, newest first.
function ltp_eec_admin_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || LTP_EEC_EVENT !== $query->get( 'post_type' ) ) {
		return;
	}
	$orderby = $query->get( 'orderby' );
	if ( ! $orderby || 'eec_when' === $orderby ) {
		$query->set( 'meta_key', '_eec_start_date' );
		$query->set( 'orderby', 'meta_value' );
		if ( ! isset( $_GET['order'] ) ) { // phpcs:ignore
			$query->set( 'order', 'DESC' );
		}
	}
}

/*
 * Admin: a bit of CSS and JS, inline (too small for separate files)
 */

function ltp_eec_admin_footer() {
	$screen = get_current_screen();
	if ( ! $screen || LTP_EEC_EVENT !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	?>
	<style>
		.eec-box .eec-row { display: flex; gap: 1.5em; flex-wrap: wrap; }
		.eec-box .eec-choices label { margin-right: 1.5em; }
		.eec-box .eec-dates { margin: .5em 0; }
		.eec-box .eec-new { margin: 0 0 1em 1em; padding-left: 1em; border-left: 3px solid #dcdcde; }
		.eec-box hr { margin: 1.5em 0 1em; }
	</style>
	<script>
	( function () {
		var box = document.getElementById( 'eec_when' );
		var where = document.getElementById( 'eec_where' );
		if ( ! box ) { return; }
		function refresh() {
			var type = ( box.querySelector( 'input[name="eec[recurrence]"]:checked' ) || {} ).value || 'none';
			box.querySelectorAll( '.eec-rec' ).forEach( function ( el ) {
				el.style.display = el.classList.contains( 'eec-rec-' + type ) ? '' : 'none';
			} );
			var allDay = box.querySelector( '.eec-allday' ).checked;
			box.querySelectorAll( '.eec-time' ).forEach( function ( el ) { el.style.display = allDay ? 'none' : ''; } );
			if ( where ) {
				where.querySelectorAll( '.eec-pick' ).forEach( function ( sel ) {
					var p = sel.closest( 'p' ).nextElementSibling;
					if ( p && p.classList.contains( 'eec-new' ) ) { p.style.display = 'new' === sel.value ? '' : 'none'; }
				} );
			}
		}
		document.addEventListener( 'change', refresh );
		document.addEventListener( 'click', function ( ev ) {
			if ( ev.target.classList.contains( 'eec-add-date' ) ) {
				var li = document.createElement( 'li' );
				li.innerHTML = '<input type="date" name="eec[dates][]"> <button type="button" class="button-link eec-remove"><?php echo esc_js( __( 'remove', 'essential-events-calendar' ) ); ?></button>';
				box.querySelector( '.eec-dates' ).appendChild( li );
				li.querySelector( 'input' ).focus();
			}
			if ( ev.target.classList.contains( 'eec-remove' ) ) {
				ev.target.closest( 'li' ).remove();
			}
		} );
		refresh();
	} )();
	</script>
	<?php
}

/*
 * Settings
 */

function ltp_eec_settings_menu() {
	add_submenu_page( 'edit.php?post_type=' . LTP_EEC_EVENT, __( 'Settings', 'essential-events-calendar' ), __( 'Settings', 'essential-events-calendar' ), 'manage_options', 'eec-settings', 'ltp_eec_settings_page' );
}

function ltp_eec_settings_register() {
	register_setting( 'ltp_eec', 'ltp_eec_settings', array( 'sanitize_callback' => 'ltp_eec_settings_sanitize' ) );
}

function ltp_eec_settings_sanitize( $in ) {
	$d   = ltp_eec_defaults();
	$out = array(
		'slug'              => sanitize_title( $in['slug'] ?? '' ) ?: $d['slug'],
		'per_page'          => max( 1, min( 100, (int) ( $in['per_page'] ?? $d['per_page'] ) ) ),
		'horizon_months'    => max( 1, min( 60, (int) ( $in['horizon_months'] ?? $d['horizon_months'] ) ) ),
		'other_dates_limit' => max( 0, min( 200, (int) ( $in['other_dates_limit'] ?? $d['other_dates_limit'] ) ) ),
		'show_image_single' => empty( $in['show_image_single'] ) ? 0 : 1,
		'load_css'          => empty( $in['load_css'] ) ? 0 : 1,
		'categories'        => ( $in['categories'] ?? '' ) === 'post' ? 'post' : 'own',
	);
	if ( $out['slug'] !== ltp_eec_option( 'slug' ) ) {
		update_option( 'ltp_eec_flush', 1 );
	}
	if ( $out['horizon_months'] !== (int) ltp_eec_option( 'horizon_months' ) ) {
		update_option( 'ltp_eec_resync', 1 );
	}
	return $out;
}

// After changing the slug or the horizon: rebuild once.
function ltp_eec_after_settings() {
	if ( get_option( 'ltp_eec_flush' ) ) {
		delete_option( 'ltp_eec_flush' );
		flush_rewrite_rules();
	}
	if ( get_option( 'ltp_eec_resync' ) ) {
		delete_option( 'ltp_eec_resync' );
		ltp_eec_sync_all();
	}
}

function ltp_eec_settings_page() {
	$o = wp_parse_args( (array) get_option( 'ltp_eec_settings', array() ), ltp_eec_defaults() );
	$n = 'ltp_eec_settings';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Event settings', 'essential-events-calendar' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'ltp_eec' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="eec-slug"><?php esc_html_e( 'URL slug', 'essential-events-calendar' ); ?></label></th>
					<td><code><?php echo esc_html( home_url( '/' ) ); ?></code><input id="eec-slug" type="text" style="width:10em" name="<?php echo esc_attr( $n ); ?>[slug]" value="<?php echo esc_attr( $o['slug'] ); ?>"><code>/event-name/</code>
						<p class="description"><?php esc_html_e( 'Tip: create a regular page with the same slug and put [essential_events_calendar] on it. That page becomes your events overview.', 'essential-events-calendar' ); ?></p></td>
				</tr>
				<tr>
					<th><label for="eec-pp"><?php esc_html_e( 'Events per page', 'essential-events-calendar' ); ?></label></th>
					<td><input id="eec-pp" type="number" min="1" max="100" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo esc_attr( $o['per_page'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="eec-hz"><?php esc_html_e( 'Show recurrences ahead', 'essential-events-calendar' ); ?></label></th>
					<td><input id="eec-hz" type="number" min="1" max="60" class="small-text" name="<?php echo esc_attr( $n ); ?>[horizon_months]" value="<?php echo esc_attr( $o['horizon_months'] ); ?>"> <?php esc_html_e( 'months', 'essential-events-calendar' ); ?>
						<p class="description"><?php esc_html_e( 'For recurring events without an end date. Moves along automatically every day.', 'essential-events-calendar' ); ?></p></td>
				</tr>
				<tr>
					<th><label for="eec-od"><?php esc_html_e( 'Other dates on event page', 'essential-events-calendar' ); ?></label></th>
					<td><input id="eec-od" type="number" min="0" max="200" class="small-text" name="<?php echo esc_attr( $n ); ?>[other_dates_limit]" value="<?php echo esc_attr( $o['other_dates_limit'] ); ?>">
						<p class="description"><?php esc_html_e( 'Maximum number of upcoming dates at the bottom of a recurring event. 0 = hide.', 'essential-events-calendar' ); ?></p></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Categories', 'essential-events-calendar' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[categories]" value="own" <?php checked( $o['categories'], 'own' ); ?>> <?php esc_html_e( 'Separate event categories (Events > Categories)', 'essential-events-calendar' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[categories]" value="post" <?php checked( $o['categories'], 'post' ); ?>> <?php esc_html_e( 'The normal post categories (Posts > Categories)', 'essential-events-calendar' ); ?></label>
						<p class="description"><?php esc_html_e( 'Categories already assigned are kept when you switch, but only the chosen set is shown and used.', 'essential-events-calendar' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Display', 'essential-events-calendar' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_image_single]" value="1" <?php checked( $o['show_image_single'] ); ?>> <?php esc_html_e( 'Show the event image above the event details (leave off if your theme already does this)', 'essential-events-calendar' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[load_css]" value="1" <?php checked( $o['load_css'] ); ?>> <?php esc_html_e( 'Use the plugin\'s default styling', 'essential-events-calendar' ); ?></label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Shortcode', 'essential-events-calendar' ); ?></h2>
		<p><code>[essential_events_calendar]</code> <?php esc_html_e( 'with optional:', 'essential-events-calendar' ); ?></p>
		<ul class="ul-disc">
			<li><code>per_page="5"</code></li>
			<li><code>pagination="no"</code></li>
			<li><code>category="muziek"</code> &nbsp; <code>venue="12"</code> &nbsp; <code>organizer="34"</code></li>
			<li><code>image="no"</code> &nbsp; <code>excerpt="no"</code> &nbsp; <code>months="no"</code></li>
			<li><code>past="yes"</code></li>
		</ul>
	</div>
	<?php
}

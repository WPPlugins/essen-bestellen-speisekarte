<?php
defined( 'ABSPATH' ) || exit;

/*
 * Opening hours. Same rules as on essen-bestellen.com:
 * week times per day as pairs [from, to] ("HH:MM"); "to" before or equal "from" means past midnight.
 * Special days replace the week time of that date; company holidays close everything.
 */

/** "17" or "9:30" → "17:00" / "09:30"; null if not a time. */
function ebsk_time( $t ) {
	if ( ! preg_match( '/^\s*([01]?\d|2[0-4])(?:[:.]([0-5]\d))?\s*(?:Uhr)?\s*$/iu', $t, $m ) ) {
		return null;
	}
	$h = (int) $m[1] % 24;
	return sprintf( '%02d:%02d', $h, isset( $m[2] ) ? (int) $m[2] : 0 );
}

/** "11:30-14:30, 17-22" → [["11:30","14:30"],["17:00","22:00"]]; "" or "geschlossen" → []; null on error. */
function ebsk_parse_times( $text ) {
	$text = trim( (string) $text );
	if ( '' === $text || preg_match( '/^(geschlossen|closed|zu|ruhetag|-)$/iu', $text ) ) {
		return array();
	}
	$out = array();
	foreach ( preg_split( '/[,;]+/', $text ) as $part ) {
		$ends = preg_split( '/\s*(?:-|–|bis)\s*/u', trim( $part ) );
		if ( 2 !== count( $ends ) ) {
			return null;
		}
		$a = ebsk_time( $ends[0] );
		$b = ebsk_time( $ends[1] );
		if ( null === $a || null === $b ) {
			return null;
		}
		$out[] = array( $a, $b );
	}
	return $out;
}

/** "24.12.2026: 11-14" → ['tag' => '2026-12-24', 'zeiten' => [...]]; null on error. */
function ebsk_parse_special_line( $line ) {
	if ( ! preg_match( '/^\s*(\d{1,2})\.(\d{1,2})\.(\d{4})\s*:\s*(.*)$/u', $line, $m ) || ! checkdate( (int) $m[2], (int) $m[1], (int) $m[3] ) ) {
		return null;
	}
	$times = ebsk_parse_times( $m[4] );
	return null === $times ? null : array(
		'tag'    => sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] ),
		'zeiten' => $times,
	);
}

function ebsk_minutes( $hhmm ) {
	return (int) substr( $hhmm, 0, 2 ) * 60 + (int) substr( $hhmm, 3, 2 );
}

/**
 * Times that apply on one date (Y-m-d): holidays → [], special day → its times, else the week time.
 * null = no week times maintained at all (status unknown).
 */
function ebsk_times_on( $o, $date ) {
	if ( ! empty( $o['ferien']['von'] ) && ! empty( $o['ferien']['bis'] ) && $o['ferien']['von'] <= $date && $date <= $o['ferien']['bis'] ) {
		return array();
	}
	foreach ( (array) ( isset( $o['sonderzeiten'] ) ? $o['sonderzeiten'] : array() ) as $s ) {
		if ( isset( $s['tag'] ) && $s['tag'] === $date ) {
			return (array) $s['zeiten'];
		}
	}
	$week = isset( $o['wochenzeiten'] ) && is_array( $o['wochenzeiten'] ) ? $o['wochenzeiten'] : array();
	if ( ! $week ) {
		return null;
	}
	$day = EBSK_Options::DAYS[ ( (int) gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) ) ) - 1 ];
	return isset( $week[ $day ] ) ? (array) $week[ $day ] : array();
}

/**
 * Open right now? Returns ['open' => bool|null, 'next' => ['tag','von','in'] | null].
 * 'open' is null when no opening hours are maintained.
 */
function ebsk_status( $o, DateTimeImmutable $now ) {
	$today = $now->format( 'Y-m-d' );
	$min   = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
	$t     = ebsk_times_on( $o, $today );
	if ( null === $t ) {
		return array( 'open' => null, 'next' => null );
	}
	$open = false;
	foreach ( $t as $pair ) {
		$a = ebsk_minutes( $pair[0] );
		$b = ebsk_minutes( $pair[1] );
		if ( $b > $a ? ( $min >= $a && $min < $b ) : $min >= $a ) {
			$open = true;
		}
	}
	$y = ebsk_times_on( $o, $now->modify( '-1 day' )->format( 'Y-m-d' ) );
	foreach ( (array) $y as $pair ) {
		$a = ebsk_minutes( $pair[0] );
		$b = ebsk_minutes( $pair[1] );
		if ( $b <= $a && $min < $b ) {
			$open = true; // rest of yesterday's opening after midnight
		}
	}
	$next = null;
	if ( ! $open ) {
		for ( $i = 0; $i <= 42 && ! $next; $i++ ) {
			$date  = $now->modify( "+$i day" )->format( 'Y-m-d' );
			$froms = array();
			foreach ( (array) ebsk_times_on( $o, $date ) as $pair ) {
				if ( $i > 0 || ebsk_minutes( $pair[0] ) > $min ) {
					$froms[] = $pair[0];
				}
			}
			if ( $froms ) {
				sort( $froms );
				$next = array( 'tag' => $date, 'von' => $froms[0], 'in' => $i );
			}
		}
	}
	return array( 'open' => $open, 'next' => $next );
}

/** Is a time-limited category (lunch menu) available now? $z = ['tage'=>[], 'von'=>, 'bis'=>] or null. */
function ebsk_category_now( $z, DateTimeImmutable $now ) {
	if ( ! $z || empty( $z['tage'] ) ) {
		return true;
	}
	$day = EBSK_Options::DAYS[ (int) $now->format( 'N' ) - 1 ];
	$min = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
	return in_array( $day, (array) $z['tage'], true ) && $min >= ebsk_minutes( $z['von'] ) && $min < ebsk_minutes( $z['bis'] );
}

/** Restaurant time: essen-bestellen.com works in German time; a stand-alone site uses the site's time zone. */
function ebsk_now() {
	$tz = EBSK_Options::connected() ? new DateTimeZone( 'Europe/Berlin' ) : wp_timezone();
	return new DateTimeImmutable( 'now', $tz );
}

/** Cents → "8,50 €" in the site's number format. */
function ebsk_money( $cents ) {
	return number_format_i18n( (int) $cents / 100, 2 ) . "\u{00A0}€";
}

/** "8,50" / "8.5" / "8" → 850; null if not a price. */
function ebsk_parse_money( $text ) {
	$t = str_replace( array( '€', ' ', "\u{00A0}" ), '', (string) $text );
	if ( ! preg_match( '/^\d{1,5}(?:[.,]\d{1,2})?$/', $t ) ) {
		return null;
	}
	return (int) round( (float) str_replace( ',', '.', $t ) * 100 );
}

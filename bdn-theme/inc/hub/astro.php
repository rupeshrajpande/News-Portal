<?php
/**
 * पञ्चाङ्ग र कुण्डली मिलान
 *
 * खगोलीय गणना: सूर्य (Meeus, ०.०१°), चन्द्रमा (Meeus अध्याय ४७ का मुख्य पदहरू, ~०.०१°),
 * लाहिरी अयनांश, NOAA सूर्योदय। स्थान: पूर्वनिर्धारित काठमाडौं (नेपाल समय UTC+५:४५)।
 * पात्रो/ज्योतिषीको आधिकारिक पञ्चाङ्गसँग केही मिनेट फरक पर्न सक्छ।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* =========================================================
 * खगोलीय आधार
 * ======================================================= */

function bdn_ast_norm( $a ) {
	$a = fmod( $a, 360.0 );
	return $a < 0 ? $a + 360.0 : $a;
}

/** Unix समय (UTC) → जुलियन शताब्दी (TT, ΔT ≈ ६९ सेकेन्ड) */
function bdn_ast_t( $ts ) {
	return ( $ts / 86400.0 + 2440587.5 + 69.2 / 86400.0 - 2451545.0 ) / 36525.0;
}

/** सूर्यको देखिने (tropical) देशान्तर, डिग्री */
function bdn_ast_sun( $t ) {
	$l0 = 280.46646 + 36000.76983 * $t + 0.0003032 * $t * $t;
	$m  = deg2rad( 357.52911 + 35999.05029 * $t - 0.0001537 * $t * $t );
	$c  = ( 1.914602 - 0.004817 * $t - 0.000014 * $t * $t ) * sin( $m ) + ( 0.019993 - 0.000101 * $t ) * sin( 2 * $m ) + 0.000289 * sin( 3 * $m );
	$om = deg2rad( 125.04 - 1934.136 * $t );
	return bdn_ast_norm( $l0 + $c - 0.00569 - 0.00478 * sin( $om ) );
}

/** चन्द्रमाको देखिने (tropical) देशान्तर, डिग्री */
function bdn_ast_moon( $t ) {
	static $terms = array(
		// D, M, M', F, गुणांक (१e-६ डिग्री)
		array( 0, 0, 1, 0, 6288774 ), array( 2, 0, -1, 0, 1274027 ), array( 2, 0, 0, 0, 658314 ), array( 0, 0, 2, 0, 213618 ),
		array( 0, 1, 0, 0, -185116 ), array( 0, 0, 0, 2, -114332 ), array( 2, 0, -2, 0, 58793 ), array( 2, -1, -1, 0, 57066 ),
		array( 2, 0, 1, 0, 53322 ), array( 2, -1, 0, 0, 45758 ), array( 0, 1, -1, 0, -40923 ), array( 1, 0, 0, 0, -34720 ),
		array( 0, 1, 1, 0, -30383 ), array( 2, 0, 0, -2, 15327 ), array( 0, 0, 1, 2, -12528 ), array( 0, 0, 1, -2, 10980 ),
		array( 4, 0, -1, 0, 10675 ), array( 0, 0, 3, 0, 10034 ), array( 4, 0, -2, 0, 8548 ), array( 2, 1, -1, 0, -7888 ),
		array( 2, 1, 0, 0, -6766 ), array( 1, 0, -1, 0, -5163 ), array( 1, 1, 0, 0, 4987 ), array( 2, -1, 1, 0, 4036 ),
		array( 2, 0, 2, 0, 3994 ), array( 4, 0, 0, 0, 3861 ), array( 2, 0, -3, 0, 3665 ), array( 0, 1, -2, 0, -2689 ),
		array( 2, 0, -1, 2, -2602 ), array( 2, -1, -2, 0, 2390 ), array( 1, 0, 1, 0, -2348 ), array( 2, -2, 0, 0, 2236 ),
		array( 0, 1, 2, 0, -2120 ), array( 0, 2, 0, 0, -2069 ), array( 2, -2, -1, 0, 2048 ), array( 2, 0, 1, -2, -1773 ),
		array( 2, 0, 0, 2, -1595 ), array( 4, -1, -1, 0, 1215 ), array( 0, 0, 2, 2, -1110 ), array( 3, 0, -1, 0, -892 ),
		array( 2, 1, 1, 0, -810 ), array( 4, -1, -2, 0, 759 ), array( 0, 2, -1, 0, -713 ), array( 2, 2, -1, 0, -700 ),
		array( 2, 1, -2, 0, 691 ), array( 2, -1, 0, -2, 596 ), array( 4, 0, 1, 0, 549 ), array( 0, 0, 4, 0, 537 ),
		array( 4, -1, 0, 0, 520 ), array( 1, 0, -2, 0, -487 ),
	);
	$t2 = $t * $t; $t3 = $t2 * $t; $t4 = $t3 * $t;
	$lp = 218.3164477 + 481267.88123421 * $t - 0.0015786 * $t2 + $t3 / 538841 - $t4 / 65194000;
	$d  = deg2rad( 297.8501921 + 445267.1114034 * $t - 0.0018819 * $t2 + $t3 / 545868 - $t4 / 113065000 );
	$m  = deg2rad( 357.5291092 + 35999.0502909 * $t - 0.0001536 * $t2 + $t3 / 24490000 );
	$mp = deg2rad( 134.9633964 + 477198.8675055 * $t + 0.0087414 * $t2 + $t3 / 69699 - $t4 / 14712000 );
	$f  = deg2rad( 93.2720950 + 483202.0175233 * $t - 0.0036539 * $t2 - $t3 / 3526000 + $t4 / 863310000 );
	$e  = 1 - 0.002516 * $t - 0.0000074 * $t2;
	$sum = 0.0;
	foreach ( $terms as $x ) {
		$c = $x[4];
		if ( 1 === abs( $x[1] ) ) { $c *= $e; } elseif ( 2 === abs( $x[1] ) ) { $c *= $e * $e; }
		$sum += $c * sin( $x[0] * $d + $x[1] * $m + $x[2] * $mp + $x[3] * $f );
	}
	$a1   = deg2rad( 119.75 + 131.849 * $t );
	$sum += 3958 * sin( $a1 ) + 1962 * sin( deg2rad( $lp ) - $f ) + 318 * sin( deg2rad( 53.09 + 479264.290 * $t ) );
	$om   = deg2rad( 125.04452 - 1934.136261 * $t );
	return bdn_ast_norm( $lp + $sum / 1000000 - 0.00478 * sin( $om ) );
}

/** लाहिरी (चित्रपक्ष) अयनांश */
function bdn_ast_ayanamsa( $t ) { return 23.857 + 1.397 * $t; }

/** एक क्षणको मुख्य कोणहरू */
function bdn_ast_at( $ts ) {
	$t   = bdn_ast_t( $ts );
	$sun = bdn_ast_sun( $t );
	$mon = bdn_ast_moon( $t );
	$ay  = bdn_ast_ayanamsa( $t );
	return array(
		'elong' => bdn_ast_norm( $mon - $sun ),
		'ssun'  => bdn_ast_norm( $sun - $ay ),
		'smoon' => bdn_ast_norm( $mon - $ay ),
	);
}

/** पञ्चाङ्गका अङ्कहरू (०-आधारित) */
function bdn_ast_index( $kind, $ts ) {
	$a = bdn_ast_at( $ts );
	switch ( $kind ) {
		case 'tithi':
			return (int) floor( $a['elong'] / 12 );
		case 'karana':
			return (int) floor( $a['elong'] / 6 );
		case 'nakshatra':
			return (int) floor( $a['smoon'] / ( 360 / 27 ) );
		case 'yoga':
			return (int) floor( bdn_ast_norm( $a['ssun'] + $a['smoon'] ) / ( 360 / 27 ) );
	}
	return 0;
}

/** अहिलेको अङ्क कहिले सकिन्छ (Unix समय) */
function bdn_ast_end( $kind, $ts ) {
	$cur  = bdn_ast_index( $kind, $ts );
	$step = 'karana' === $kind ? 1800 : 3600;
	$a    = $ts;
	$b    = $ts;
	for ( $i = 0; $i < 40; $i++ ) {
		$b += $step;
		if ( bdn_ast_index( $kind, $b ) !== $cur ) { break; }
		$a = $b;
	}
	while ( $b - $a > 30 ) {
		$mid = (int) ( ( $a + $b ) / 2 );
		if ( bdn_ast_index( $kind, $mid ) === $cur ) { $a = $mid; } else { $b = $mid; }
	}
	return $b;
}

/** नजिकको औंसी (अमावस्या): $dir = -1 अघिल्लो, 1 अर्को */
function bdn_ast_newmoon( $ts, $dir = -1 ) {
	$el = bdn_ast_at( $ts )['elong'];
	$t  = -1 === $dir ? $ts - $el / 12.19 * 86400 : $ts + ( 360 - $el ) / 12.19 * 86400;
	for ( $i = 0; $i < 6; $i++ ) {
		$d = bdn_ast_at( $t )['elong'];
		if ( $d > 180 ) { $d -= 360; }
		$t -= $d / 12.19 * 86400;
	}
	return (int) round( $t );
}

/** सूर्योदय/सूर्यास्त (Unix समय) — NOAA; $date = 'Y-m-d' (स्थानीय) */
function bdn_ast_sun_times( $date, $lat = 27.7172, $lon = 85.3240, $tz = 5.75 ) {
	$out = array();
	foreach ( array( 'rise' => -1, 'set' => 1 ) as $k => $sg ) {
		$base = strtotime( $date . ' 00:00:00 UTC' ) - $tz * 3600; // स्थानीय मध्यरात UTC मा
		$tm   = $base + ( 12 + $sg * 6 ) * 3600;
		for ( $i = 0; $i < 3; $i++ ) {
			$t    = ( $tm / 86400.0 + 2440587.5 - 2451545.0 ) / 36525.0;
			$l0   = bdn_ast_norm( 280.46646 + 36000.76983 * $t + 0.0003032 * $t * $t );
			$m    = 357.52911 + 35999.05029 * $t - 0.0001537 * $t * $t;
			$e    = 0.016708634 - 0.000042037 * $t - 0.0000001267 * $t * $t;
			$mr   = deg2rad( $m );
			$c    = ( 1.914602 - 0.004817 * $t ) * sin( $mr ) + ( 0.019993 - 0.000101 * $t ) * sin( 2 * $mr ) + 0.000289 * sin( 3 * $mr );
			$om   = deg2rad( 125.04 - 1934.136 * $t );
			$app  = deg2rad( $l0 + $c - 0.00569 - 0.00478 * sin( $om ) );
			$eps  = deg2rad( 23 + ( 26 + ( 21.448 - $t * ( 46.815 + $t * ( 0.00059 - $t * 0.001813 ) ) ) / 60 ) / 60 + 0.00256 * cos( $om ) );
			$dec  = asin( sin( $eps ) * sin( $app ) );
			$y    = pow( tan( $eps / 2 ), 2 );
			$l0r  = deg2rad( $l0 );
			$eqt  = 4 * rad2deg( $y * sin( 2 * $l0r ) - 2 * $e * sin( $mr ) + 4 * $e * $y * sin( $mr ) * cos( 2 * $l0r ) - 0.5 * $y * $y * sin( 4 * $l0r ) - 1.25 * $e * $e * sin( 2 * $mr ) );
			$latr = deg2rad( $lat );
			$cosh = ( cos( deg2rad( 90.833 ) ) - sin( $latr ) * sin( $dec ) ) / ( cos( $latr ) * cos( $dec ) );
			$ha   = rad2deg( acos( max( -1, min( 1, $cosh ) ) ) );
			$min  = 720 - 4 * ( $lon + ( -1 === $sg ? $ha : -$ha ) ) - $eqt;
			$tm   = strtotime( $date . ' 00:00:00 UTC' ) + $min * 60; // UTC मध्यरातदेखिका मिनेट (देशान्तर पूर्व धनात्मक)
		}
		$out[ $k ] = (int) round( $tm );
	}
	return $out;
}

/* =========================================================
 * नामहरू
 * ======================================================= */

function bdn_ast_names( $k ) {
	static $n = null;
	if ( null === $n ) {
		$n = array(
			'tithi'     => array( 'प्रतिपदा', 'द्वितीया', 'तृतीया', 'चतुर्थी', 'पञ्चमी', 'षष्ठी', 'सप्तमी', 'अष्टमी', 'नवमी', 'दशमी', 'एकादशी', 'द्वादशी', 'त्रयोदशी', 'चतुर्दशी', 'पूर्णिमा', 'प्रतिपदा', 'द्वितीया', 'तृतीया', 'चतुर्थी', 'पञ्चमी', 'षष्ठी', 'सप्तमी', 'अष्टमी', 'नवमी', 'दशमी', 'एकादशी', 'द्वादशी', 'त्रयोदशी', 'चतुर्दशी', 'औंसी' ),
			'nakshatra' => array( 'अश्विनी', 'भरणी', 'कृत्तिका', 'रोहिणी', 'मृगशिरा', 'आर्द्रा', 'पुनर्वसु', 'पुष्य', 'आश्लेषा', 'मघा', 'पूर्वाफाल्गुनी', 'उत्तराफाल्गुनी', 'हस्त', 'चित्रा', 'स्वाती', 'विशाखा', 'अनुराधा', 'ज्येष्ठा', 'मूल', 'पूर्वाषाढा', 'उत्तराषाढा', 'श्रवण', 'धनिष्ठा', 'शतभिषा', 'पूर्वभाद्रपद', 'उत्तरभाद्रपद', 'रेवती' ),
			'yoga'      => array( 'विष्कम्भ', 'प्रीति', 'आयुष्मान्', 'सौभाग्य', 'शोभन', 'अतिगण्ड', 'सुकर्मा', 'धृति', 'शूल', 'गण्ड', 'वृद्धि', 'ध्रुव', 'व्याघात', 'हर्षण', 'वज्र', 'सिद्धि', 'व्यतीपात', 'वरीयान्', 'परिघ', 'शिव', 'सिद्ध', 'साध्य', 'शुभ', 'शुक्ल', 'ब्रह्म', 'इन्द्र', 'वैधृति' ),
			'karana'    => array( 'बव', 'बालव', 'कौलव', 'तैतिल', 'गर', 'वणिज', 'विष्टि (भद्रा)' ),
			'rashi'     => array( 'मेष', 'वृष', 'मिथुन', 'कर्कट', 'सिंह', 'कन्या', 'तुला', 'वृश्चिक', 'धनु', 'मकर', 'कुम्भ', 'मीन' ),
			'month'     => array( 'चैत्र', 'वैशाख', 'ज्येष्ठ', 'आषाढ', 'श्रावण', 'भाद्र', 'आश्विन', 'कार्तिक', 'मार्गशीर्ष', 'पौष', 'माघ', 'फाल्गुन' ),
			'ritu'      => array( 'वसन्त', 'वसन्त', 'ग्रीष्म', 'ग्रीष्म', 'वर्षा', 'वर्षा', 'शरद्', 'शरद्', 'हेमन्त', 'हेमन्त', 'शिशिर', 'शिशिर' ),
		);
	}
	return $n[ $k ] ?? array();
}

function bdn_ast_karana_name( $k ) {
	if ( 0 === $k ) { return 'किंस्तुघ्न'; }
	if ( $k >= 57 ) { return array( 57 => 'शकुनि', 58 => 'चतुष्पद', 59 => 'नाग' )[ $k ]; }
	return bdn_ast_names( 'karana' )[ ( $k - 1 ) % 7 ];
}

/** नेपाल समयमा घडी (बिहान/दिउँसो/बेलुका/राति + नेपाली अंक) */
function bdn_ast_clock( $ts, $ref_day = '' ) {
	$h   = (int) wp_date( 'G', $ts, new DateTimeZone( 'Asia/Kathmandu' ) );
	$pre = $h < 4 ? 'राति' : ( $h < 12 ? 'बिहान' : ( $h < 17 ? 'दिउँसो' : ( $h < 20 ? 'बेलुका' : 'राति' ) ) );
	$s   = $pre . ' ' . wp_date( 'g:i', $ts, new DateTimeZone( 'Asia/Kathmandu' ) );
	if ( $ref_day && wp_date( 'Y-m-d', $ts, new DateTimeZone( 'Asia/Kathmandu' ) ) !== $ref_day ) { $s = 'भोलि ' . $s; }
	return nova_digits_force( $s );
}

/* =========================================================
 * पञ्चाङ्ग (एक दिनको)
 * ======================================================= */

/** $date = 'Y-m-d' (नेपाल समय) */
function bdn_panchang( $date = '' ) {
	$tz   = new DateTimeZone( 'Asia/Kathmandu' );
	$date = $date ? $date : wp_date( 'Y-m-d', null, $tz );
	$key  = 'bdn_pc_' . $date;
	$hit  = get_transient( $key );
	if ( is_array( $hit ) && ( $hit['v'] ?? 0 ) === 3 ) { return $hit; }
	$sun  = bdn_ast_sun_times( $date );
	$rise = $sun['rise'];
	$a    = bdn_ast_at( $rise );
	$ti   = (int) floor( $a['elong'] / 12 );
	$nk   = (int) floor( $a['smoon'] / ( 360 / 27 ) );
	$yg   = (int) floor( bdn_ast_norm( $a['ssun'] + $a['smoon'] ) / ( 360 / 27 ) );
	$kr   = (int) floor( $a['elong'] / 6 );
	/* चान्द्र महिना (नेपालमा चल्ने पूर्णिमान्त) */
	$nm0  = bdn_ast_newmoon( $rise, -1 );
	$nm1  = bdn_ast_newmoon( $nm0 + 20 * 86400, 1 );
	$r0   = (int) floor( bdn_ast_at( $nm0 )['ssun'] / 30 );
	$r1   = (int) floor( bdn_ast_at( $nm1 )['ssun'] / 30 );
	$ama  = ( $r0 + 1 ) % 12;
	$mon  = $ti >= 15 ? ( $ama + 1 ) % 12 : $ama;
	$d    = new DateTime( $date . ' 12:00:00', $tz );
	$bs   = nova_ad_to_bs( (int) $d->format( 'Y' ), (int) $d->format( 'n' ), (int) $d->format( 'j' ) );
	$wd   = (int) $d->format( 'w' );
	$p    = array(
		'v'         => 3,
		'date'      => $date,
		'bs'        => $bs,
		'weekday'   => nova_ne_weekdays()[ $wd ] ?? '',
		'wd'        => $wd,
		'sunrise'   => $rise,
		'sunset'    => $sun['set'],
		'paksha'    => $ti < 15 ? 'शुक्ल' : 'कृष्ण',
		'tithi'     => bdn_ast_names( 'tithi' )[ $ti ],
		'tithi_i'   => $ti,
		'tithi_end' => bdn_ast_end( 'tithi', $rise ),
		'nak'       => bdn_ast_names( 'nakshatra' )[ $nk ],
		'nak_i'     => $nk,
		'nak_end'   => bdn_ast_end( 'nakshatra', $rise ),
		'pada'      => (int) floor( fmod( $a['smoon'], 360 / 27 ) / ( 360 / 108 ) ) + 1,
		'yoga'      => bdn_ast_names( 'yoga' )[ $yg ],
		'yoga_end'  => bdn_ast_end( 'yoga', $rise ),
		'karana'    => bdn_ast_karana_name( $kr ),
		'karana2'   => bdn_ast_karana_name( ( $kr + 1 ) % 60 ),
		'karana_end' => bdn_ast_end( 'karana', $rise ),
		'moon_rashi' => bdn_ast_names( 'rashi' )[ (int) floor( $a['smoon'] / 30 ) ],
		'sun_rashi'  => bdn_ast_names( 'rashi' )[ (int) floor( $a['ssun'] / 30 ) ],
		'month'     => bdn_ast_names( 'month' )[ $mon ] . ( $r0 === $r1 ? ' (अधिक)' : '' ),
		'ritu'      => bdn_ast_names( 'ritu' )[ ( (int) floor( $a['ssun'] / 30 ) + 1 ) % 12 ] ?? '',
		'phase'     => $a['elong'],
	);
	/* राहुकाल (दिनको ८ भागमध्ये वारअनुसार) */
	$seg          = ( $p['sunset'] - $rise ) / 8;
	$rk           = array( 8, 2, 7, 5, 6, 4, 3 )[ $wd ];
	$p['rahu']    = array( (int) ( $rise + ( $rk - 1 ) * $seg ), (int) ( $rise + $rk * $seg ) );
	$p['abhijit'] = array( (int) ( $rise + 7 * ( $p['sunset'] - $rise ) / 15 ), (int) ( $rise + 8 * ( $p['sunset'] - $rise ) / 15 ) );
	set_transient( $key, $p, 2 * DAY_IN_SECONDS );
	return $p;
}

/** चन्द्रमाको आकार (SVG) */
function bdn_moon_svg( $elong, $size = 64 ) {
	$r     = $size / 2 - 2;
	$c     = $size / 2;
	$phase = deg2rad( $elong );
	$k     = cos( $phase ); // +१ औंसी … -१ पूर्णिमा
	$rx    = abs( $k ) * $r;
	$wax   = $elong < 180;
	// उज्यालो भाग: एक अर्धवृत्त + दीर्घवृत्तको आधा
	$sweep1 = $wax ? 1 : 0;
	$sweep2 = ( $k > 0 ) === $wax ? 0 : 1;
	$d      = sprintf( 'M %1$.2f %2$.2f A %3$.2f %3$.2f 0 0 %4$d %1$.2f %5$.2f A %6$.2f %3$.2f 0 0 %7$d %1$.2f %2$.2f', $c, $c - $r, $r, $sweep1, $c + $r, $rx, $sweep2 );
	return '<svg class="bdn-moon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 ' . (int) $size . ' ' . (int) $size . '" aria-hidden="true"><circle cx="' . $c . '" cy="' . $c . '" r="' . $r . '" fill="#1F2937"/><path d="' . esc_attr( $d ) . '" fill="#FDE68A"/></svg>';
}

/* =========================================================
 * Panchanga टुल: shortcode, खण्ड, पेज
 * ======================================================= */

function bdn_panchang_html( $date = '', $full = true ) {
	$p   = bdn_panchang( $date );
	$bsm = nova_bs_months();
	$day = $p['date'];
	$c   = function ( $ts ) use ( $day ) { return bdn_ast_clock( $ts, $day ); };
	$h   = '<div class="bdn-pc' . ( $full ? '' : ' bdn-pc--mini' ) . '">';
	$h  .= '<div class="bdn-pc__hero">' . bdn_moon_svg( $p['phase'], $full ? 84 : 60 ) . '<div><small>' . esc_html( nova_digits_force( $p['bs'][2] . ' ' . ( $bsm[ $p['bs'][1] ] ?? '' ) . ' ' . $p['bs'][0] ) . ', ' . $p['weekday'] ) . '</small>';
	$h  .= '<b>' . esc_html( $p['month'] . ' ' . $p['paksha'] . ' ' . $p['tithi'] ) . '</b>';
	$h  .= '<span>☀ ' . esc_html( $c( $p['sunrise'] ) ) . ' &nbsp; 🌇 ' . esc_html( $c( $p['sunset'] ) ) . '</span></div></div>';
	$rows = array(
		array( 'तिथि', $p['paksha'] . ' ' . $p['tithi'], $c( $p['tithi_end'] ) . ' सम्म' ),
		array( 'नक्षत्र', $p['nak'] . ' (' . nova_digits_force( $p['pada'] ) . ' चरण)', $c( $p['nak_end'] ) . ' सम्म' ),
		array( 'योग', $p['yoga'], $c( $p['yoga_end'] ) . ' सम्म' ),
		array( 'करण', $p['karana'], $c( $p['karana_end'] ) . ' सम्म, त्यसपछि ' . $p['karana2'] ),
		array( 'चन्द्र राशि', $p['moon_rashi'], '' ),
		array( 'सूर्य राशि', $p['sun_rashi'], '' ),
	);
	if ( $full ) {
		$rows[] = array( 'ऋतु', $p['ritu'], '' );
		$rows[] = array( 'राहुकाल', $c( $p['rahu'][0] ) . ' – ' . $c( $p['rahu'][1] ), 'शुभ काम नगर्ने समय' );
		$rows[] = array( 'अभिजित् मुहूर्त', $c( $p['abhijit'][0] ) . ' – ' . $c( $p['abhijit'][1] ), '' );
	}
	$h .= '<dl class="bdn-pc__g">';
	foreach ( $rows as $r ) {
		$h .= '<div><dt>' . esc_html( $r[0] ) . '</dt><dd><b>' . esc_html( $r[1] ) . '</b>' . ( $r[2] ? '<small>' . esc_html( $r[2] ) . '</small>' : '' ) . '</dd></div>';
	}
	$h .= '</dl>';
	if ( $full ) { $h .= '<p class="bdn-pc__note">काठमाडौंको समयअनुसार गणना गरिएको। धार्मिक कामका लागि आफ्नो पात्रो वा पुरोहितसँग मिलाउनुहोस्।</p>'; }
	return $h . '</div>';
}

add_shortcode( 'bdn_panchang', function ( $a ) {
	if ( ! bdn_tool_on( 'panchang' ) ) { return ''; }
	$a    = shortcode_atts( array( 'mini' => 0 ), $a );
	$date = isset( $_GET['pd'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['pd'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['pd'] ) ) : ''; // phpcs:ignore
	$h    = bdn_panchang_html( $date, ! $a['mini'] );
	if ( ! $a['mini'] ) {
		$cur  = $date ? $date : wp_date( 'Y-m-d', null, new DateTimeZone( 'Asia/Kathmandu' ) );
		$prev = gmdate( 'Y-m-d', strtotime( $cur . ' -1 day' ) );
		$next = gmdate( 'Y-m-d', strtotime( $cur . ' +1 day' ) );
		$h   .= '<nav class="bdn-pc__nav"><a href="' . esc_url( add_query_arg( 'pd', $prev ) ) . '" rel="nofollow">← अघिल्लो दिन</a><form method="get"><input type="date" name="pd" value="' . esc_attr( $cur ) . '"><button type="submit">हेर्नुहोस्</button></form><a href="' . esc_url( add_query_arg( 'pd', $next ) ) . '" rel="nofollow">अर्को दिन →</a></nav>';
	}
	return $h;
} );

/* =========================================================
 * कुण्डली मिलान (अष्टकूट गुण मिलान, ३६ गुण)
 * ======================================================= */

function bdn_km_data() {
	return array(
		// नक्षत्र → योनि (०-१३), गण (० देव, १ मनुष्य, २ राक्षस)
		'yoni' => array( 0, 1, 2, 3, 3, 4, 5, 2, 5, 6, 6, 7, 8, 9, 8, 9, 10, 10, 4, 11, 12, 11, 13, 0, 13, 7, 1 ),
		'gana' => array( 0, 1, 2, 1, 0, 1, 0, 0, 2, 2, 1, 1, 0, 2, 0, 2, 0, 2, 2, 1, 1, 0, 2, 2, 1, 1, 0 ),
		'yoni_names' => array( 'घोडा', 'हात्ती', 'भेडा', 'सर्प', 'कुकुर', 'बिरालो', 'मुसा', 'गाई', 'भैंसी', 'बाघ', 'मृग', 'बाँदर', 'न्याउरीमुसो', 'सिंह' ),
		'yoni_score' => array(
			array( 4, 2, 2, 3, 2, 2, 2, 1, 0, 1, 3, 3, 2, 1 ),
			array( 2, 4, 3, 3, 2, 2, 2, 2, 3, 1, 2, 3, 2, 0 ),
			array( 2, 3, 4, 2, 1, 2, 1, 3, 3, 1, 2, 0, 3, 1 ),
			array( 3, 3, 2, 4, 2, 1, 1, 1, 1, 2, 2, 2, 0, 2 ),
			array( 2, 2, 1, 2, 4, 2, 1, 2, 2, 1, 0, 2, 1, 1 ),
			array( 2, 2, 2, 1, 2, 4, 0, 2, 2, 1, 3, 3, 2, 1 ),
			array( 2, 2, 1, 1, 1, 0, 4, 2, 2, 2, 2, 2, 1, 2 ),
			array( 1, 2, 3, 1, 2, 2, 2, 4, 3, 0, 3, 2, 2, 1 ),
			array( 0, 3, 3, 1, 2, 2, 2, 3, 4, 1, 2, 2, 2, 1 ),
			array( 1, 1, 1, 2, 1, 1, 2, 0, 1, 4, 1, 1, 2, 1 ),
			array( 3, 2, 2, 2, 0, 3, 2, 3, 2, 1, 4, 2, 2, 1 ),
			array( 3, 3, 0, 2, 2, 3, 2, 2, 2, 1, 2, 4, 3, 2 ),
			array( 2, 2, 3, 0, 1, 2, 1, 2, 2, 2, 2, 3, 4, 2 ),
			array( 1, 0, 1, 2, 1, 1, 2, 1, 1, 1, 1, 2, 2, 4 ),
		),
		// राशि → वर्ण (३ ब्राह्मण … ० शूद्र), स्वामी ग्रह
		'varna' => array( 2, 1, 0, 3, 2, 1, 0, 3, 2, 1, 0, 3 ),
		'lord'  => array( 'mars', 'venus', 'mercury', 'moon', 'sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'saturn', 'jupiter' ),
		// ग्रह मैत्री: १ मित्र, ० सम, -१ शत्रु
		'maitri' => array(
			'sun'     => array( 'moon' => 1, 'mars' => 1, 'jupiter' => 1, 'mercury' => 0, 'venus' => -1, 'saturn' => -1 ),
			'moon'    => array( 'sun' => 1, 'mercury' => 1, 'mars' => 0, 'jupiter' => 0, 'venus' => 0, 'saturn' => 0 ),
			'mars'    => array( 'sun' => 1, 'moon' => 1, 'jupiter' => 1, 'venus' => 0, 'saturn' => 0, 'mercury' => -1 ),
			'mercury' => array( 'sun' => 1, 'venus' => 1, 'mars' => 0, 'jupiter' => 0, 'saturn' => 0, 'moon' => -1 ),
			'jupiter' => array( 'sun' => 1, 'moon' => 1, 'mars' => 1, 'saturn' => 0, 'mercury' => -1, 'venus' => -1 ),
			'venus'   => array( 'mercury' => 1, 'saturn' => 1, 'mars' => 0, 'jupiter' => 0, 'sun' => -1, 'moon' => -1 ),
			'saturn'  => array( 'mercury' => 1, 'venus' => 1, 'jupiter' => 0, 'sun' => -1, 'moon' => -1, 'mars' => -1 ),
		),
	);
}

/** वश्य समूह: ० चतुष्पद, १ मानव, २ जलचर, ३ वनचर, ४ कीट (राशि र अंशअनुसार) */
function bdn_km_vashya( $rashi, $deg_in_sign ) {
	switch ( $rashi ) {
		case 0: case 1: return 0;
		case 2: case 5: case 6: case 10: return 1;
		case 3: case 11: return 2;
		case 4: return 3;
		case 7: return 4;
		case 8: return $deg_in_sign < 15 ? 1 : 0;
		case 9: return $deg_in_sign < 15 ? 0 : 2;
	}
	return 1;
}

/**
 * $g, $b = array( 'moon' => सायन-रहित चन्द्र देशान्तर ) — केटी (g), केटा (b)
 */
function bdn_km_match( $g_lon, $b_lon ) {
	$D   = bdn_km_data();
	$nk  = function ( $l ) { return (int) floor( $l / ( 360 / 27 ) ); };
	$gn  = $nk( $g_lon ); $bn = $nk( $b_lon );
	$gr  = (int) floor( $g_lon / 30 ); $br = (int) floor( $b_lon / 30 );
	$res = array();

	/* १. वर्ण */
	$res['varna'] = array( 'वर्ण', 1, $D['varna'][ $br ] >= $D['varna'][ $gr ] ? 1 : 0, 'काम र स्वभावको मेल' );

	/* २. वश्य */
	$vs = array(
		array( 2, 1, 1, 0.5, 1 ),
		array( 1, 2, 0.5, 0, 1 ),
		array( 1, 0.5, 2, 1, 1 ),
		array( 0.5, 0, 1, 2, 0 ),
		array( 1, 1, 1, 0, 2 ),
	);
	$res['vashya'] = array( 'वश्य', 2, $vs[ bdn_km_vashya( $gr, fmod( $g_lon, 30 ) ) ][ bdn_km_vashya( $br, fmod( $b_lon, 30 ) ) ], 'आपसी आकर्षण र प्रभाव' );

	/* ३. तारा */
	$t1 = ( ( $bn - $gn + 27 ) % 27 + 1 ) % 9;
	$t2 = ( ( $gn - $bn + 27 ) % 27 + 1 ) % 9;
	$ok = function ( $r ) { return ! in_array( $r, array( 3, 5, 7 ), true ); };
	$res['tara'] = array( 'तारा', 3, ( $ok( $t1 ) ? 1.5 : 0 ) + ( $ok( $t2 ) ? 1.5 : 0 ), 'भाग्य र स्वास्थ्य' );

	/* ४. योनि */
	$res['yoni'] = array( 'योनि', 4, $D['yoni_score'][ $D['yoni'][ $gn ] ][ $D['yoni'][ $bn ] ], 'शारीरिक मेल (' . $D['yoni_names'][ $D['yoni'][ $gn ] ] . ' / ' . $D['yoni_names'][ $D['yoni'][ $bn ] ] . ')' );

	/* ५. ग्रह मैत्री */
	$la = $D['lord'][ $gr ]; $lb = $D['lord'][ $br ];
	if ( $la === $lb ) {
		$gm = 5;
	} else {
		$x  = $D['maitri'][ $la ][ $lb ] ?? 0;
		$y  = $D['maitri'][ $lb ][ $la ] ?? 0;
		$pair = array( $x, $y );
		sort( $pair );
		$map = array( '1,1' => 5, '0,1' => 4, '0,0' => 3, '-1,1' => 1, '-1,0' => 0.5, '-1,-1' => 0 );
		$gm  = $map[ $pair[0] . ',' . $pair[1] ] ?? 0;
	}
	$res['maitri'] = array( 'ग्रह मैत्री', 5, $gm, 'मानसिक मेल र मित्रता' );

	/* ६. गण (केटी पङ्क्ति, केटा स्तम्भ) */
	$gs = array( array( 6, 5, 1 ), array( 6, 6, 0 ), array( 1, 0, 6 ) );
	$gnames = array( 'देव', 'मनुष्य', 'राक्षस' );
	$res['gana'] = array( 'गण', 6, $gs[ $D['gana'][ $gn ] ][ $D['gana'][ $bn ] ], 'स्वभाव (' . $gnames[ $D['gana'][ $gn ] ] . ' / ' . $gnames[ $D['gana'][ $bn ] ] . ')' );

	/* ७. भकुट */
	$d1  = ( $br - $gr + 12 ) % 12 + 1;
	$d2  = ( $gr - $br + 12 ) % 12 + 1;
	$bad = array( array( 2, 12 ), array( 12, 2 ), array( 5, 9 ), array( 9, 5 ), array( 6, 8 ), array( 8, 6 ) );
	$bk  = in_array( array( $d1, $d2 ), $bad, true ) ? 0 : 7;
	$res['bhakoot'] = array( 'भकुट', 7, $bk, 'परिवार, धन र समृद्धि' );

	/* ८. नाडी */
	$nadi = function ( $n ) { return array( 0, 1, 2, 2, 1, 0 )[ $n % 6 ]; };
	$nn   = array( 'आदि', 'मध्य', 'अन्त्य' );
	$res['nadi'] = array( 'नाडी', 8, $nadi( $gn ) === $nadi( $bn ) ? 0 : 8, 'स्वास्थ्य र सन्तान (' . $nn[ $nadi( $gn ) ] . ' / ' . $nn[ $nadi( $bn ) ] . ')' );

	$total = 0;
	foreach ( $res as $r ) { $total += $r[2]; }
	return array(
		'rows'  => $res,
		'total' => $total,
		'g'     => array( 'nak' => $gn, 'rashi' => $gr ),
		'b'     => array( 'nak' => $bn, 'rashi' => $br ),
		'nadi_dosh'    => 0 === $res['nadi'][2],
		'bhakoot_dosh' => 0 === $res['bhakoot'][2],
	);
}

/** जन्म मिति/समयबाट निरयण चन्द्र देशान्तर ($tz घण्टामा) */
function bdn_km_moon_from_birth( $ymd, $hm, $tz = 5.75 ) {
	$ts = strtotime( $ymd . ' ' . ( $hm ? $hm : '12:00' ) . ':00 UTC' );
	if ( false === $ts ) { return null; }
	$ts -= (int) round( $tz * 3600 );
	return bdn_ast_at( $ts )['smoon'];
}

function bdn_km_verdict( $t ) {
	if ( $t >= 28 ) { return array( 'उत्तम मिलान', 'great' ); }
	if ( $t >= 24 ) { return array( 'धेरै राम्रो मिलान', 'good' ); }
	if ( $t >= 18 ) { return array( 'सामान्य — विवाह गर्न मिल्ने', 'ok' ); }
	return array( 'कम मिलान — ज्योतिषीसँग विस्तृत सल्लाह लिनुहोस्', 'low' );
}

function bdn_km_person_fields( $p, $title ) {
	$v   = function ( $k, $d = '' ) use ( $p ) { return isset( $_GET[ $p . $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $p . $k ] ) ) : $d; }; // phpcs:ignore
	$nks = bdn_ast_names( 'nakshatra' );
	$h   = '<fieldset class="bdn-km__p"><legend>' . esc_html( $title ) . '</legend>';
	$h  .= '<label>नाम<input name="' . $p . 'n" value="' . esc_attr( $v( 'n' ) ) . '" maxlength="40"></label>';
	$h  .= '<div class="bdn-km__seg"><label><input type="radio" name="' . $p . 'm" value="bs"' . checked( $v( 'm', 'bs' ), 'bs', false ) . '> वि.सं. मिति</label><label><input type="radio" name="' . $p . 'm" value="ad"' . checked( $v( 'm' ), 'ad', false ) . '> ई.सं. मिति</label><label><input type="radio" name="' . $p . 'm" value="nk"' . checked( $v( 'm' ), 'nk', false ) . '> नक्षत्र थाहा छ</label></div>';
	$h  .= '<div class="bdn-km__bs"><label>वि.सं. जन्म मिति<input name="' . $p . 'bs" value="' . esc_attr( $v( 'bs' ) ) . '" placeholder="२०५५-०५-१२" inputmode="numeric"></label></div>';
	$h  .= '<div class="bdn-km__ad"><label>ई.सं. जन्म मिति<input type="date" name="' . $p . 'ad" value="' . esc_attr( $v( 'ad' ) ) . '"></label></div>';
	$h  .= '<div class="bdn-km__tm"><label>जन्म समय<input type="time" name="' . $p . 't" value="' . esc_attr( $v( 't', '12:00' ) ) . '"></label><label>देश/समय क्षेत्र<select name="' . $p . 'z">';
	foreach ( array( '5.75' => 'नेपाल (+५:४५)', '5.5' => 'भारत (+५:३०)', '3' => 'कतार/साउदी (+३)', '4' => 'UAE (+४)', '8' => 'मलेसिया (+८)', '9' => 'जापान/कोरिया (+९)', '0' => 'बेलायत (+०)', '10' => 'अस्ट्रेलिया पूर्वी (+१०)', '-5' => 'अमेरिका पूर्वी (−५)', '-8' => 'अमेरिका पश्चिमी (−८)' ) as $z => $l ) {
		$h .= '<option value="' . esc_attr( $z ) . '"' . selected( $v( 'z', '5.75' ), $z, false ) . '>' . esc_html( $l ) . '</option>';
	}
	$h .= '</select></label></div>';
	$h .= '<div class="bdn-km__nk"><label>जन्म नक्षत्र<select name="' . $p . 'k">';
	foreach ( $nks as $i => $n ) { $h .= '<option value="' . (int) $i . '"' . selected( $v( 'k', '0' ), (string) $i, false ) . '>' . esc_html( $n ) . '</option>'; }
	$h .= '</select></label><label>चरण<select name="' . $p . 'c">';
	for ( $i = 1; $i <= 4; $i++ ) { $h .= '<option value="' . $i . '"' . selected( $v( 'c', '1' ), (string) $i, false ) . '>' . esc_html( nova_digits_force( $i ) ) . '</option>'; }
	return $h . '</select></label></div></fieldset>';
}

/** फारमबाट एक व्यक्तिको चन्द्र देशान्तर */
function bdn_km_read( $p ) {
	$g = function ( $k ) use ( $p ) { return isset( $_GET[ $p . $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $p . $k ] ) ) : ''; }; // phpcs:ignore
	$m = $g( 'm' );
	if ( 'nk' === $m ) {
		$k = max( 0, min( 26, (int) $g( 'k' ) ) );
		$c = max( 1, min( 4, (int) $g( 'c' ) ) );
		return $k * ( 360 / 27 ) + ( $c - 0.5 ) * ( 360 / 108 );
	}
	$tz = (float) $g( 'z' );
	$tm = preg_match( '/^\d{1,2}:\d{2}$/', $g( 't' ) ) ? $g( 't' ) : '12:00';
	if ( 'ad' === $m ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $g( 'ad' ) ) ? bdn_km_moon_from_birth( $g( 'ad' ), $tm, $tz ) : null;
	}
	$bs = strtr( $g( 'bs' ), array( '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9', '/' => '-', '.' => '-' ) );
	if ( ! preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $bs, $x ) ) { return null; }
	$ad = nova_bs_to_ad( (int) $x[1], (int) $x[2], (int) $x[3] );
	if ( ! $ad ) { return null; }
	return bdn_km_moon_from_birth( sprintf( '%04d-%02d-%02d', $ad[0], $ad[1], $ad[2] ), $tm, $tz );
}

function bdn_kundali_html() {
	$h  = '<div class="bdn-km"><form method="get" class="bdn-km__f" data-km>';
	$h .= '<div class="bdn-km__two">' . bdn_km_person_fields( 'g', '👰 केटी' ) . bdn_km_person_fields( 'b', '🤵 केटा' ) . '</div>';
	$h .= '<input type="hidden" name="km" value="1"><p><button type="submit" class="bdn-km__go">गुण मिलान गर्नुहोस्</button></p></form>';
	if ( empty( $_GET['km'] ) ) { return $h . '</div>'; } // phpcs:ignore
	$gl = bdn_km_read( 'g' );
	$bl = bdn_km_read( 'b' );
	if ( null === $gl || null === $bl ) { return $h . '<p class="bdn-km__err">मिति मिलेन। वि.सं. मिति २०५५-०५-१२ जस्तो ढाँचामा लेख्नुहोस्।</p></div>'; }
	$r    = bdn_km_match( $gl, $bl );
	$nks  = bdn_ast_names( 'nakshatra' );
	$ras  = bdn_ast_names( 'rashi' );
	$vd   = bdn_km_verdict( $r['total'] );
	$name = function ( $p, $d ) { $n = isset( $_GET[ $p . 'n' ] ) ? sanitize_text_field( wp_unslash( $_GET[ $p . 'n' ] ) ) : ''; return '' !== $n ? $n : $d; }; // phpcs:ignore
	$pct  = round( $r['total'] / 36 * 100 );
	$h   .= '<div class="bdn-km__r bdn-km__r--' . esc_attr( $vd[1] ) . '" id="km-result">';
	$h   .= '<div class="bdn-km__score" style="--p:' . (int) $pct . '"><b>' . esc_html( nova_digits_force( rtrim( rtrim( number_format( $r['total'], 1 ), '0' ), '.' ) ) ) . '</b><small>/ ३६ गुण</small></div>';
	$h   .= '<div class="bdn-km__who"><p><b>' . esc_html( $name( 'g', 'केटी' ) ) . '</b> — ' . esc_html( $nks[ $r['g']['nak'] ] . ' नक्षत्र, ' . $ras[ $r['g']['rashi'] ] . ' राशि' ) . '</p><p><b>' . esc_html( $name( 'b', 'केटा' ) ) . '</b> — ' . esc_html( $nks[ $r['b']['nak'] ] . ' नक्षत्र, ' . $ras[ $r['b']['rashi'] ] . ' राशि' ) . '</p><h3>' . esc_html( $vd[0] ) . '</h3></div></div>';
	$h   .= '<table class="bdn-km__t"><thead><tr><th>कूट</th><th>विषय</th><th>पाएको / पूर्ण</th></tr></thead><tbody>';
	foreach ( $r['rows'] as $row ) {
		$h .= '<tr><td><b>' . esc_html( $row[0] ) . '</b></td><td>' . esc_html( $row[3] ) . '</td><td><span class="bdn-km__bar"><i style="width:' . esc_attr( round( $row[2] / $row[1] * 100 ) ) . '%"></i></span> ' . esc_html( nova_digits_force( $row[2] . ' / ' . $row[1] ) ) . '</td></tr>';
	}
	$h .= '</tbody></table>';
	$notes = array();
	if ( $r['nadi_dosh'] ) { $notes[] = 'नाडी दोष देखियो (दुवैको नाडी एउटै)।'; }
	if ( $r['bhakoot_dosh'] ) { $notes[] = 'भकुट दोष देखियो।'; }
	$notes[] = 'यो चन्द्र नक्षत्रमा आधारित अष्टकूट गुण मिलान मात्र हो; मंगल दोष र लग्न कुण्डली हेरिएको छैन। विवाहको निर्णय ज्योतिषीको सल्लाहमा मात्र गर्नुहोस्।';
	$h .= '<ul class="bdn-km__n">';
	foreach ( $notes as $n ) { $h .= '<li>' . esc_html( $n ) . '</li>'; }
	return $h . '</ul></div>';
}

add_shortcode( 'bdn_kundali', function () {
	return bdn_tool_on( 'kundali' ) ? bdn_kundali_html() : '';
} );

/* कुण्डली नतिजा पेज खोजमा नआओस्, क्यास नहोस् */
add_action( 'wp_head', function () {
	if ( ! empty( $_GET['km'] ) || ! empty( $_GET['pd'] ) ) { echo "<meta name=\"robots\" content=\"noindex,follow\">\n"; } // phpcs:ignore
}, 1 );

/* =========================================================
 * गृहपृष्ठ खण्ड, विजेट, एडमिन पेज
 * ======================================================= */

add_filter( 'nova_section_types', function ( $t ) {
	if ( bdn_tool_on( 'panchang' ) ) { $t['panchang'] = array( 'आजको पञ्चाङ्ग', 'तिथि, नक्षत्र, योग, करण, सूर्योदय र राहुकाल', 'title,style' ); }
	if ( bdn_tool_on( 'kundali' ) ) { $t['kundali'] = array( 'कुण्डली मिलान', 'केटा-केटीको गुण मिलान फारम', 'title,style' ); }
	return $t;
} );

function nova_sec_panchang( $s ) {
	return nova_sec_head( $s['title'] ? $s['title'] : 'आजको पञ्चाङ्ग', nova_page_with( 'bdn_panchang' ) ) . bdn_panchang_html( '', false );
}

function nova_sec_kundali( $s ) {
	$u = nova_page_with( 'bdn_kundali' );
	return nova_sec_head( $s['title'] ? $s['title'] : 'कुण्डली मिलान', $u ) . '<div class="bdn-km-cta"><span>💑</span><div><b>विवाहअघि गुण मिलाउनुहोस्</b><p>केटा र केटीको जन्म मिति वा नक्षत्र राखेर ३६ गुणको अष्टकूट मिलान तुरुन्तै।</p></div>' . ( $u ? '<a class="nv-btn" href="' . esc_url( $u ) . '">मिलान गर्नुहोस्</a>' : '' ) . '</div>';
}

add_action( 'widgets_init', function () {
	if ( ! class_exists( 'WP_Widget' ) ) { return; }
	register_widget( 'BDN_Panchang_Widget' );
} );

if ( class_exists( 'WP_Widget' ) ) {
	class BDN_Panchang_Widget extends WP_Widget {
		public function __construct() { parent::__construct( 'bdn_panchang', 'BDN: आजको पञ्चाङ्ग', array( 'description' => 'तिथि, नक्षत्र, सूर्योदय' ) ); }
		public function widget( $args, $inst ) {
			if ( ! bdn_tool_on( 'panchang' ) ) { return; }
			echo $args['before_widget']; // phpcs:ignore
			echo $args['before_title'] . esc_html( ! empty( $inst['title'] ) ? $inst['title'] : 'आजको पञ्चाङ्ग' ) . $args['after_title']; // phpcs:ignore
			echo bdn_panchang_html( '', false ); // phpcs:ignore
			echo $args['after_widget']; // phpcs:ignore
		}
		public function form( $inst ) {
			echo '<p><label>शीर्षक <input class="widefat" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" value="' . esc_attr( $inst['title'] ?? '' ) . '"></label></p>';
		}
		public function update( $n, $o ) { return array( 'title' => sanitize_text_field( $n['title'] ?? '' ) ); }
	}
}

add_action( 'admin_menu', function () {
	bdn_add_page( 'panchang', 'पञ्चाङ्ग', 'edit_posts', 'bdn-panchang', 'bdn_panchang_page' );
	bdn_add_page( 'kundali', 'कुण्डली मिलान', 'edit_posts', 'bdn-kundali', 'bdn_kundali_page' );
}, 20 );

function bdn_panchang_page() {
	bdn_page_open( 'पञ्चाङ्ग', 'तिथि, नक्षत्र, योग, करण, सूर्योदय-सूर्यास्त र राहुकाल (काठमाडौं)', '🌙', '<button type="button" class="button nova-code" data-copy="[bdn_panchang]"><code>[bdn_panchang]</code></button>' );
	echo '<div class="nova-group"><h3>आज</h3>' . bdn_panchang_html() . '</div>'; // phpcs:ignore
	echo '<div class="nova-group"><h3>अर्को ७ दिन</h3><table class="widefat striped"><thead><tr><th>मिति</th><th>तिथि</th><th>नक्षत्र</th><th>सूर्योदय</th></tr></thead><tbody>';
	for ( $i = 1; $i <= 7; $i++ ) {
		$p = bdn_panchang( wp_date( 'Y-m-d', time() + $i * DAY_IN_SECONDS, new DateTimeZone( 'Asia/Kathmandu' ) ) );
		echo '<tr><td>' . esc_html( nova_digits_force( $p['bs'][2] . ' ' . ( nova_bs_months()[ $p['bs'][1] ] ?? '' ) ) . ', ' . $p['weekday'] ) . '</td><td>' . esc_html( $p['paksha'] . ' ' . $p['tithi'] ) . '</td><td>' . esc_html( $p['nak'] ) . '</td><td>' . esc_html( bdn_ast_clock( $p['sunrise'] ) ) . '</td></tr>';
	}
	echo '</tbody></table></div><div class="nova-group"><h3>कहाँ देखाउने?</h3><p>पेजमा <code>[bdn_panchang]</code>, सानो रूपमा <code>[bdn_panchang mini="1"]</code>; गृहपृष्ठमा "आजको पञ्चाङ्ग" खण्ड; साइडबारमा "BDN: आजको पञ्चाङ्ग" विजेट।</p></div>';
	bdn_page_close();
}

function bdn_kundali_page() {
	bdn_page_open( 'कुण्डली मिलान', 'केटा-केटीको अष्टकूट (३६ गुण) मिलान', '💑', '<button type="button" class="button nova-code" data-copy="[bdn_kundali]"><code>[bdn_kundali]</code></button>' );
	echo '<div class="nova-group"><p>पेजमा <code>[bdn_kundali]</code> राख्नुहोस्। पाठकले वि.सं./ई.सं. जन्म मिति र समय, वा सिधै नक्षत्र र चरण राखेर मिलान गर्न सक्छन्। वर्ण, वश्य, तारा, योनि, ग्रह मैत्री, गण, भकुट र नाडी — आठै कूट र नाडी/भकुट दोष देखिन्छ।</p>';
	echo '<p>गृहपृष्ठमा "कुण्डली मिलान" खण्ड थप्न सकिन्छ।</p></div>';
	echo '<div class="nova-group"><h3>नमुना</h3>' . bdn_kundali_html() . '</div>'; // phpcs:ignore
	bdn_page_close();
}

/* पञ्चाङ्ग, कुण्डली र Music को CSS */
add_action( 'wp_enqueue_scripts', function () {
	if ( bdn_tool_on( 'panchang' ) || bdn_tool_on( 'kundali' ) || bdn_tool_on( 'music' ) ) {
		wp_enqueue_style( 'bdn-extra', NOVA_URI . '/assets/css/bdn-extra.css', array( 'nova' ), nova_asset_ver( 'assets/css/bdn-extra.css' ) );
	}
}, 20 );
add_action( 'admin_enqueue_scripts', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( in_array( $pg, array( 'bdn-panchang', 'bdn-kundali' ), true ) ) {
		wp_enqueue_style( 'bdn-extra', NOVA_URI . '/assets/css/bdn-extra.css', array(), nova_asset_ver( 'assets/css/bdn-extra.css' ) );
	}
} );

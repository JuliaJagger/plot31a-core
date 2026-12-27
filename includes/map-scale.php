<?php
/** Shared centimetre-based plot geometry; the older layouts remain read-only fallbacks. */
defined( 'ABSPATH' ) || exit;

function plot31a_scale_width() { return 1800; }
function plot31a_scale_height() { return 570; }
function plot31a_scale_metres( $cm ) {
    return rtrim( rtrim( number_format( $cm / 100, 2, '.', '' ), '0' ), '.' ) . ' m';
}
function plot31a_scale_cm( $inches ) { return (int) round( $inches * 2.54 ); }

function plot31a_scale_special( $id ) {
    $name = plot31a_normalise_feature_name( get_the_title( $id ) );
    if ( in_array( $name, array( 'shed', 'main shed' ), true ) ) return 'shed';
    if ( 'water collection' === $name ) return 'water';
    return '';
}

/** Metric values override the legacy values, even when deliberately cleared. */
function plot31a_feature_measurement_cm( $id, $axis ) {
    if ( ! in_array( $axis, array( 'length', 'width' ), true ) ) return '';
    $key = '_plot31a_' . $axis . '_cm';
    if ( metadata_exists( 'post', $id, $key ) ) {
        $value = get_post_meta( $id, $key, true );
        return is_numeric( $value ) && $value > 0 ? (string) max( 1, (int) round( $value ) ) : '';
    }
    // Measured allocations supplied by the owner replace the earlier estimates.
    $special = plot31a_scale_special( $id );
    if ( 'shed' === $special ) return 'length' === $axis ? '210' : '135';
    if ( 'water' === $special ) return 'length' === $axis ? '60' : '135';
    $legacy = get_post_meta( $id, '_plot31a_' . $axis . '_inches', true );
    return is_numeric( $legacy ) && $legacy > 0 ? (string) max( 1, plot31a_scale_cm( $legacy ) ) : '';
}

function plot31a_feature_field_value( $id, $key ) {
    if ( 'length_cm' === $key ) return plot31a_feature_measurement_cm( $id, 'length' );
    if ( 'width_cm' === $key ) return plot31a_feature_measurement_cm( $id, 'width' );
    return get_post_meta( $id, '_plot31a_' . $key, true );
}

function plot31a_scale_surfaces() {
    $defaults = array( 'pave_x' => 0, 'pave_y' => 300, 'pave_w' => 135,
        'pave_h' => 270, 'gate_x' => 135, 'gate_w' => 65,
        'gate2_offset' => 252.5, 'gate2_w' => 65 );
    $saved = get_option( 'plot31a_metric_surfaces', null );
    if ( is_array( $saved ) ) {
        $values = array_replace( $defaults, array_intersect_key( $saved, $defaults ) );
        // Convert only legacy centre-based positions; keep the physical opening unchanged.
        if ( ! isset( $saved['gate2_offset'] ) && isset( $saved['gate2_centre'] ) )
            $values['gate2_offset'] = $saved['gate2_centre'] - $values['gate2_w'] / 2;
        return $values;
    }
    $legacy = get_option( 'plot31a_scaled_surfaces', array() );
    $legacy_defaults = array( 'pave_x' => 0, 'pave_y' => 117, 'pave_w' => 53, 'pave_h' => 107, 'gate_x' => 53, 'gate_w' => 26 );
    if ( is_array( $legacy ) ) {
        foreach ( $legacy_defaults as $key => $old_default ) {
            // Use the precise original metric measurements if the old default was unchanged.
            if ( isset( $legacy[$key] ) && is_numeric( $legacy[$key] ) && (int) $legacy[$key] !== $old_default )
                $defaults[$key] = plot31a_scale_cm( $legacy[$key] );
        }
    }
    $defaults['pave_w'] = max( 1, min( 1800, $defaults['pave_w'] ) );
    $defaults['pave_h'] = max( 1, min( 570, $defaults['pave_h'] ) );
    $defaults['pave_x'] = max( 0, min( 1800 - $defaults['pave_w'], $defaults['pave_x'] ) );
    $defaults['pave_y'] = max( 0, min( 570 - $defaults['pave_h'], $defaults['pave_y'] ) );
    $defaults['gate_w'] = max( 1, min( 1800, $defaults['gate_w'] ) );
    $defaults['gate_x'] = max( 0, min( 1800 - $defaults['gate_w'], $defaults['gate_x'] ) );
    return $defaults;
}

function plot31a_scale_measured_size( $id ) {
    $length = plot31a_feature_measurement_cm( $id, 'length' );
    $width = plot31a_feature_measurement_cm( $id, 'width' );
    return '' !== $length && '' !== $width ? array( (int) $length, (int) $width ) : null;
}

function plot31a_scale_bounds( $w, $h, $angle ) {
    $r = deg2rad( $angle );
    return array( round( abs( cos( $r ) ) * $w + abs( sin( $r ) ) * $h, 9 ),
        round( abs( sin( $r ) ) * $w + abs( cos( $r ) ) * $h, 9 ) );
}
function plot31a_scale_fit( $rect, $angle = 0 ) {
    list( $x, $y, $w, $h ) = array_map( 'intval', array_values( $rect ) );
    list( $bw, $bh ) = plot31a_scale_bounds( $w, $h, $angle );
    $bw = (int) ceil( $bw - 0.0000001 );
    $bh = (int) ceil( $bh - 0.0000001 );
    if ( $w < 1 || $h < 1 || $bw > plot31a_scale_width() || $bh > plot31a_scale_height() ) return null;
    return array( max( 0, min( $x, plot31a_scale_width() - $bw ) ),
        max( 0, min( $y, plot31a_scale_height() - $bh ) ), $w, $h );
}
function plot31a_scale_transform( $geometry ) {
    list( $x, $y, $w, $h ) = $geometry['rect'];
    return sprintf( 'rotate(%s %s %s)', $geometry['rotation'], $x + $w / 2, $y + $h / 2 );
}
function plot31a_scale_orientation( $id, $rect ) {
    $size = plot31a_scale_measured_size( $id );
    if ( ! $size ) return 0;
    return abs( $rect[2] * $size[1] - $rect[3] * $size[0] ) >
        abs( $rect[2] * $size[0] - $rect[3] * $size[1] ) ? 90 : 0;
}
function plot31a_scale_geometry( $id ) {
    $metric = metadata_exists( 'post', $id, '_plot31a_metric_rect' );
    $imperial = ! $metric && metadata_exists( 'post', $id, '_plot31a_scaled_rect' );
    if ( $metric || $imperial ) {
        $stored = get_post_meta( $id, $metric ? '_plot31a_metric_rect' : '_plot31a_scaled_rect', true );
        // An empty array is a deliberate removal, not a reason to restore a legacy position.
        if ( ! is_array( $stored ) || count( $stored ) !== 5 ) return null;
        $stored = array_map( 'intval', array_values( $stored ) );
        $rotation = ( ( $stored[4] % 360 ) + 360 ) % 360;
        $rect = array_slice( $stored, 0, 4 );
        if ( $imperial ) $rect = array_map( 'plot31a_scale_cm', $rect );
        $confirmed = $metric;
    } else {
        $legacy = get_post_meta( $id, '_plot31a_map_rect', true );
        if ( ! is_array( $legacy ) || count( $legacy ) !== 4 ) return null;
        $legacy = array_map( 'intval', array_values( $legacy ) );
        if ( $legacy[2] < 1 || $legacy[3] < 1 ) return null;
        $rect = array( (int) round( $legacy[0] * 1800 / 750 ), (int) round( $legacy[1] * 570 / 220 ),
            max( 1, (int) round( $legacy[2] * 1800 / 750 ) ), max( 1, (int) round( $legacy[3] * 570 / 220 ) ) );
        $rotation = plot31a_scale_orientation( $id, $rect );
        $special = plot31a_scale_special( $id );
        $surface = plot31a_scale_surfaces();
        if ( 'shed' === $special || 'water' === $special ) {
            $rect[0] = $surface['pave_x'];
            $rect[1] = $surface['pave_y'] + ( 'shed' === $special ? 60 : 0 );
            $size = plot31a_scale_measured_size( $id );
            if ( $size ) $rotation = $size[0] > $size[1] ? ( 'shed' === $special ? 90 : 0 ) : ( 'shed' === $special ? 0 : 90 );
        }
        if ( 'bed-1' === plot31a_normalise_feature_name( get_the_title( $id ) ) )
            $rect[0] = max( $rect[0], $surface['gate_x'] + $surface['gate_w'] );
        $confirmed = false;
    }
    $size = plot31a_scale_measured_size( $id );
    if ( $size ) { $rect[2] = $size[0]; $rect[3] = $size[1]; }
    $fit = plot31a_scale_fit( $rect, $rotation );
    if ( ! $fit ) return null;
    list( $x, $y, $w, $h ) = $fit;
    list( $bw, $bh ) = plot31a_scale_bounds( $w, $h, $rotation );
    return array( 'rect' => array( $x + ( $bw - $w ) / 2, $y + ( $bh - $h ) / 2, $w, $h ),
        'position' => $fit, 'rotation' => $rotation,
        'estimated' => ! $size, 'confirmed' => $confirmed && $fit === $rect );
}
function plot31a_scale_rect( $id ) {
    $geometry = plot31a_scale_geometry( $id );
    return $geometry ? $geometry['rect'] : null;
}

/** Defaults are illustrative until the owner confirms the actual swing. */
function plot31a_gate_swings() {
    $defaults = array( 'gate1_hinge' => 'start', 'gate1_swing' => 'inward', 'gate1_angle' => '90', 'gate2_hinge' => 'start', 'gate2_swing' => 'inward', 'gate2_angle' => '90' );
    $saved = get_option( 'plot31a_gate_swings', array() );
    if ( ! is_array( $saved ) ) return $defaults;
    foreach ( $defaults as $key => $default ) {
        $allowed = str_ends_with( $key, '_hinge' ) ? array( 'start', 'end' ) : ( str_ends_with( $key, '_angle' ) ? array( '90', '180' ) : array( 'inward', 'outward', 'both', 'none' ) );
        if ( isset( $saved[$key] ) && in_array( $saved[$key], $allowed, true ) ) $defaults[$key] = $saved[$key];
    }
    return $defaults;
}

/** Draw the open door leaf and its true circular swing arc, in the same units as the plot. */
function plot31a_render_swing( $x1, $y1, $x2, $y2, $edge, $hinge = 'start', $swing = 'inward', $angle = 90 ) {
    if ( 'none' === $swing ) return;
    if ( 'both' === $swing ) {
        plot31a_render_swing( $x1, $y1, $x2, $y2, $edge, $hinge, 'inward', 90 );
        plot31a_render_swing( $x1, $y1, $x2, $y2, $edge, $hinge, 'outward', 90 );
        return;
    }
    $hx = 'end' === $hinge ? $x2 : $x1;
    $hy = 'end' === $hinge ? $y2 : $y1;
    $lx = 'end' === $hinge ? $x1 : $x2;
    $ly = 'end' === $hinge ? $y1 : $y2;
    $width = hypot( $lx-$hx, $ly-$hy );
    if ( $width <= 0 ) return;
    $normal = array( 'top' => array( 0, 1 ), 'right' => array( -1, 0 ), 'bottom' => array( 0, -1 ), 'left' => array( 1, 0 ) );
    list( $nx, $ny ) = $normal[$edge];
    $sign = 'outward' === $swing ? -1 : 1;
    $ox = 180 === (int) $angle ? 2*$hx-$lx : $hx + $nx*$width*$sign;
    $oy = 180 === (int) $angle ? 2*$hy-$ly : $hy + $ny*$width*$sign;
    $sweep = ( $lx-$hx )*$ny*$sign - ( $ly-$hy )*$nx*$sign > 0 ? 1 : 0;
    printf( '<path d="M%s %sA%s %s 0 0 %d %s %s M%s %sL%s %s" fill="none" stroke="#35678d" stroke-width="2.5" pointer-events="none"/>',
        $lx, $ly, $width, $width, $sweep, $ox, $oy, $hx, $hy, $ox, $oy );
}

/** Opening offsets are relative to the feature itself, before rotation. */
function plot31a_feature_openings( $id ) {
    $raw = get_post_meta( $id, '_plot31a_metric_openings', true );
    return is_array( $raw ) ? array_values( $raw ) : array();
}
function plot31a_opening_valid( $opening, $w, $h ) {
    if ( ! is_array( $opening ) || ! isset( $opening['edge'], $opening['offset'], $opening['width'] ) ||
        ! in_array( $opening['edge'], array( 'top', 'right', 'bottom', 'left' ), true ) ||
        ! is_int( $opening['offset'] ) || ! is_int( $opening['width'] ) ) return false;
    if ( ! in_array( $opening['hinge'] ?? 'start', array( 'start', 'end' ), true ) ||
        ! in_array( $opening['swing'] ?? 'inward', array( 'inward', 'outward', 'both', 'none' ), true ) || ! in_array( $opening['swing_angle'] ?? 90, array( 90, 180 ), true ) ) return false;
    $limit = in_array( $opening['edge'], array( 'top', 'bottom' ), true ) ? $w : $h;
    return $opening['offset'] >= 0 && $opening['width'] > 0 && $opening['offset'] + $opening['width'] <= $limit;
}
function plot31a_render_feature_openings( $id, $x, $y, $w, $h, $skip_edges = array() ) {
    foreach ( plot31a_feature_openings( $id ) as $opening ) {
        if ( ! plot31a_opening_valid( $opening, $w, $h ) ) continue;
        $edge = $opening['edge']; if ( in_array( $edge, $skip_edges, true ) ) continue; $start = $opening['offset']; $width = $opening['width'];
        if ( 'top' === $edge || 'bottom' === $edge ) {
            $x1 = $x + $start; $x2 = $x1 + $width; $y1 = $y2 = $y + ( 'bottom' === $edge ? $h : 0 );
        } else {
            $y1 = $y + $start; $y2 = $y1 + $width; $x1 = $x2 = $x + ( 'right' === $edge ? $w : 0 );
        }
        $bars = ( 'top' === $edge || 'bottom' === $edge )
            ? sprintf( 'M%s %sV%s M%s %sV%s', $x1, $y1-8, $y1+8, $x2, $y2-8, $y2+8 )
            : sprintf( 'M%s %sH%s M%s %sH%s', $x1-8, $y1, $x1+8, $x2-8, $y2, $x2+8 );
        printf( '<g pointer-events="none"><title>Opening: %d cm</title><path d="M%s %sL%s %s" fill="none" stroke="#fff" stroke-width="13"/><path d="M%s %sL%s %s" fill="none" stroke="#35678d" stroke-width="5" stroke-dasharray="10 6"/><path d="%s" fill="none" stroke="#263124" stroke-width="4"/></g>',
            $width, $x1, $y1, $x2, $y2, $x1, $y1, $x2, $y2, esc_attr( $bars ) );
        plot31a_render_swing( $x1, $y1, $x2, $y2, $edge, $opening['hinge'] ?? 'start', $opening['swing'] ?? 'inward', $opening['swing_angle'] ?? 90 );
    }
}

function plot31a_scale_background( $grid = false ) {
    $s = plot31a_scale_surfaces(); $w = plot31a_scale_width(); $h = plot31a_scale_height();
    printf( '<rect x="0" y="0" width="%d" height="%d" fill="#afd38c" stroke="#6c8252" stroke-width="2.5"/>', $w, $h );
    printf( '<rect x="%d" y="%d" width="%d" height="%d" fill="#c6c5c0" stroke="#777" stroke-width="2"><title>Paving slabs</title></rect>',
        $s['pave_x'], $s['pave_y'], $s['pave_w'], $s['pave_h'] );
    if ( $grid ) plot31a_scale_grid();
}

/** Same grid spacing and colours in the editor and public map. */
function plot31a_scale_grid( $public = false ) {
    $w = plot31a_scale_width(); $h = plot31a_scale_height();
    echo $public
        ? '<g class="plot31a-public-grid" style="display:none" stroke-width=".5" pointer-events="none" aria-hidden="true">'
        : '<g id="plot31a-scale-grid" stroke-width=".5" pointer-events="none">';
    for ( $x = 25; $x < $w; $x += 25 ) printf( '<path d="M%d 0V%d" stroke="%s" stroke-opacity="%s"/>', $x, $h, $x % 100 === 0 ? '#000' : '#4e6450', $x % 100 === 0 ? '1' : '.52' );
    for ( $y = 25; $y < $h; $y += 25 ) printf( '<path d="M0 %dH%d" stroke="%s" stroke-opacity="%s"/>', $y, $w, $y % 100 === 0 ? '#000' : '#4e6450', $y % 100 === 0 ? '1' : '.52' );
    echo '</g>';
}
function plot31a_scale_annotations() {
    $s = plot31a_scale_surfaces(); $w = plot31a_scale_width(); $h = plot31a_scale_height();
    $swings = plot31a_gate_swings();
    $x = $s['gate_x']; $end = $x + $s['gate_w'];
    printf( '<g pointer-events="none"><title>Bottom gate: %d cm</title><path d="M%d %dH%d" stroke="#fff" stroke-width="10"/><path d="M%d %dH%d" stroke="#526849" stroke-width="4" stroke-dasharray="8 5"/><path d="M%d %dV%d M%d %dV%d" stroke="#263124" stroke-width="4"/><text x="%s" y="%d" font-size="19" fill="currentColor" text-anchor="middle">Gate 1 (%d cm)</text></g>',
        $s['gate_w'], $x, $h, $end, $x, $h, $end, $x, $h-10, $h+5, $end, $h-10, $h+5, ($x+$end)/2, $h+28+( in_array( $swings['gate1_swing'], array( 'outward', 'both' ), true ) ? $s['gate_w'] : 0 ), $s['gate_w'] );
    plot31a_render_swing( $x, $h, $end, $h, 'bottom', $swings['gate1_hinge'], $swings['gate1_swing'], $swings['gate1_angle'] );
    $start = $s['gate2_offset']; $end = $start + $s['gate2_w']; $centre = ( $start + $end ) / 2;
    $gate2_label = $w+30+( in_array( $swings['gate2_swing'], array( 'outward', 'both' ), true ) ? $s['gate2_w'] : 0 );
    printf( '<g pointer-events="none"><title>Right gate: %d cm</title><path d="M%d %sV%s" stroke="#fff" stroke-width="10"/><path d="M%d %sV%s" stroke="#526849" stroke-width="4" stroke-dasharray="8 5"/><path d="M%d %sH%d M%d %sH%d" stroke="#263124" stroke-width="4"/><text x="%d" y="%d" transform="rotate(90 %d %d)" font-size="19" fill="currentColor" text-anchor="middle">Gate 2 (%d cm)</text></g>',
        $s['gate2_w'], $w, $start, $end, $w, $start, $end, $w-10, $start, $w+5, $w-10, $end, $w+5, $gate2_label, $centre, $gate2_label, $centre, $s['gate2_w'] );
    plot31a_render_swing( $w, $start, $w, $end, 'right', $swings['gate2_hinge'], $swings['gate2_swing'], $swings['gate2_angle'] );
    printf( '<g fill="currentColor" stroke="currentColor" pointer-events="none" font-size="22">
        <path d="M0 -25H%d M0 -35V-15 M%d -35V-15" fill="none" stroke-width="2"/>
        <text x="%s" y="-32" stroke="none" text-anchor="middle">%s</text>
        <path d="M-26 0V%d M-36 0H-16 M-36 %dH-16" fill="none" stroke-width="2"/>
        <text x="-40" y="%s" transform="rotate(-90 -40 %s)" stroke="none" text-anchor="middle">%s</text></g>',
        $w, $w, $w/2, esc_html( plot31a_scale_metres( $w ) ), $h, $h, $h/2, $h/2, esc_html( plot31a_scale_metres( $h ) ) );
}

function plot31a_scale_viewbox() {
    $s = plot31a_scale_surfaces(); $swings = plot31a_gate_swings();
    $margin = 0;
    foreach ( array_merge( plot31a_map_get_features(), plot31a_map_cages() ) as $feature ) {
        if ( ! plot31a_is_cage( $feature->ID ) && ! plot31a_map_feature_is_visible( $feature->ID ) ) continue;
        $g = plot31a_scale_geometry( $feature->ID );
        if ( ! $g ) continue;
        foreach ( plot31a_feature_openings( $feature->ID ) as $o ) {
            if ( in_array( $o['swing'] ?? '', array( 'outward', 'both' ), true ) && plot31a_opening_valid( $o, $g['rect'][2], $g['rect'][3] ) )
                $margin = max( $margin, $o['width'] + 10 );
        }
    }
    $left = max( 76, $margin ); $top = max( 58, $margin );
    $right = max( 66, $margin, in_array( $swings['gate2_swing'], array( 'outward', 'both' ), true ) ? $s['gate2_w'] + 45 : 0 );
    $bottom = max( 62, $margin, in_array( $swings['gate1_swing'], array( 'outward', 'both' ), true ) ? $s['gate_w'] + 45 : 0 );
    return sprintf( '%d %d %d %d', -$left, -$top, 1800+$left+$right, 570+$top+$bottom );
}

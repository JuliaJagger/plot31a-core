<?php
/** Movable cage overlays. A fully aligned shared edge is open, without an internal doorway. */
defined( 'ABSPATH' ) || exit;

/** Clockwise edge segments, in plot coordinates after rotation. */
function plot31a_cage_edges( $geometry ) {
    list( $x, $y, $w, $h ) = $geometry['rect'];
    $cx = $x + $w / 2; $cy = $y + $h / 2;
    $r = deg2rad( $geometry['rotation'] );
    $local = array( array( $x, $y ), array( $x+$w, $y ), array( $x+$w, $y+$h ), array( $x, $y+$h ) );
    $points = array_map( static function ( $p ) use ( $cx, $cy, $r ) {
        $dx = $p[0] - $cx; $dy = $p[1] - $cy;
        return array( $cx + $dx*cos($r) - $dy*sin($r), $cy + $dx*sin($r) + $dy*cos($r) );
    }, $local );
    $edges = array();
    foreach ( array( 'top', 'right', 'bottom', 'left' ) as $i => $key )
        $edges[$key] = array( $points[$i], $points[($i+1)%4] );
    return $edges;
}

/** Only coincident complete opposite edges join. Near-misses and partial contact remain closed. */
function plot31a_cage_joined_edges( $geometry, $others ) {
    $joined = array();
    $near = static function ( $a, $b ) { return hypot( $a[0]-$b[0], $a[1]-$b[1] ) < 0.01; };
    foreach ( plot31a_cage_edges( $geometry ) as $key => $edge ) {
        foreach ( $others as $other ) {
            foreach ( plot31a_cage_edges( $other ) as $opposite ) {
                if ( $near( $edge[0], $opposite[1] ) && $near( $edge[1], $opposite[0] ) ) {
                    $joined[] = $key;
                    continue 3;
                }
            }
        }
    }
    return $joined;
}

/** Render beyond the bed layer, with no opaque fill or interception of bed links. */
function plot31a_render_cages( $view ) {
    $mapped = array();
    foreach ( plot31a_map_cages() as $cage ) {
        $planned = plot31a_cage_is_planned( $cage->ID );
        if ( 'growing' === $view && $planned ) continue;
        $geometry = plot31a_scale_geometry( $cage->ID );
        if ( $geometry ) $mapped[$cage->ID] = array( 'item' => $cage, 'geometry' => $geometry, 'planned' => $planned );
    }
    foreach ( $mapped as $id => $entry ) {
        $g = $entry['geometry'];
        $colour = $entry['planned'] ? '#16658d' : '#a82863';
        $others = array_column( array_diff_key( $mapped, array( $id => true ) ), 'geometry' );
        $joined = plot31a_cage_joined_edges( $g, $others );
        list( $x, $y, $w, $h ) = $g['rect'];
        $edges = array( 'top' => array( $x, $y, $x+$w, $y ), 'right' => array( $x+$w, $y, $x+$w, $y+$h ),
            'bottom' => array( $x+$w, $y+$h, $x, $y+$h ), 'left' => array( $x, $y+$h, $x, $y ) );
        echo '<g pointer-events="none" aria-label="' . esc_attr( $entry['item']->post_title ) . '">';
        printf( '<g transform="%s"><title>%s</title>', esc_attr( plot31a_scale_transform( $g ) ), esc_html( $entry['item']->post_title . ' — ' . ( $entry['planned'] ? 'Planned' : 'Built' ) . ( $g['estimated'] ? ' — Needs measurements' : '' ) ) );
        foreach ( $edges as $side => $e ) {
            if ( in_array( $side, $joined, true ) ) continue;
            printf( '<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="%s" stroke-width="6" %s/>',
                $e[0], $e[1], $e[2], $e[3], $colour, $entry['planned'] ? 'stroke-dasharray="1 12" stroke-linecap="round"' : '' );
        }
        plot31a_render_feature_openings( $id, $x, $y, $w, $h, $joined );
        echo '</g>';
        $fs = min( 18, max( 5, min($w,$h)/max(4,strlen($entry['item']->post_title)*0.65) ) );
        printf( '<text x="%s" y="%s" text-anchor="middle" dominant-baseline="central" font-size="%s" font-weight="600" fill="%s" stroke="#fff" stroke-width="2" paint-order="stroke">%s</text>',
            $x+$w/2, $y+$h/2, $fs, $colour, esc_html( $entry['item']->post_title ) );
        echo '</g>';
    }
}

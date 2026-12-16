<?php
/**
 * Plot31a - Growing Timeline.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Determine the possible boundaries of a recorded date.
 */
function plot31a_timeline_date_bounds( $date ) {

    $date = (string) $date;

    if (
        '' === $date ||
        ! plot31a_event_valid_date( $date )
    ) {
        return null;
    }

    // Year-only date.
    if ( strlen( $date ) === 4 ) {

        return array(
            $date . '-01-01',
            $date . '-12-31',
        );
    }

    // Month and year.
    if ( strlen( $date ) === 7 ) {

        $first = new DateTimeImmutable(
            $date . '-01',
            new DateTimeZone( 'UTC' )
        );

        return array(
            $first->format( 'Y-m-d' ),
            $first->format( 'Y-m-t' ),
        );
    }

    // Exact date.
    return array( $date, $date );
}

/**
 * Retrieve validated growing assignments for a timeline.
 */
function plot31a_timeline_get_assignments( $feature_id ) {

    $assignments = plot31a_get_location_assignments(
        $feature_id
    );

    $items = array();

    foreach ( $assignments as $assignment ) {

        $details = plot31a_assignment_get_details(
            $assignment->ID
        );

        if ( is_wp_error( $details ) ) {
            continue;
        }

        if ( ! in_array(
            $details['status'],
            array( 'active', 'planned', 'completed' ),
            true
        ) ) {
            continue;
        }

        $details['assignment_id'] = $assignment->ID;

        $details['start_bounds'] =
            plot31a_timeline_date_bounds(
                $details['start_date']
            );

        $details['end_bounds'] =
            plot31a_timeline_date_bounds(
                $details['end_date']
            );

        $items[] = $details;
    }

    return $items;
}

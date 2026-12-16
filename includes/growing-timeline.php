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
/**
 * Retrieve the selected calendar year.
 */
function plot31a_timeline_selected_year() {

    $year = (int) current_time( 'Y' );

    if (
        isset( $_GET['timeline_year'] ) &&
        is_string( $_GET['timeline_year'] ) &&
        preg_match(
            '/^\d{4}$/D',
            $_GET['timeline_year']
        )
    ) {

        $requested_year = (int) $_GET['timeline_year'];

        if (
            $requested_year >= 1900 &&
            $requested_year <= 2200
        ) {
            $year = $requested_year;
        }
    }

    return $year;
}

/**
 * Render the growing timeline.
 */
function plot31a_render_growing_timeline( $feature_id ) {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $feature_type = get_post_meta(
        $feature_id,
        '_plot31a_feature_type',
        true
    );

    $growing_types = array(
        'raised_bed',
        'ground_bed',
        'polytunnel',
        'greenhouse',
        'container',
        'home',
        'other',
    );

    if ( ! in_array(
        $feature_type,
        $growing_types,
        true
    ) ) {
        return;
    }

    $year = plot31a_timeline_selected_year();

    $assignments = plot31a_timeline_get_assignments(
        $feature_id
    );

    ?>

    <h2>Growing Timeline</h2>

    <form method="get"
          action="<?php echo esc_url(
              admin_url( 'admin.php' )
          ); ?>">

        <input type="hidden" name="page"
               value="plot31a-feature-overview">

        <input type="hidden" name="feature_id"
               value="<?php echo esc_attr( $feature_id ); ?>">

        <label for="timeline_year">
            Calendar year:
        </label>

        <input type="number"
               name="timeline_year"
               id="timeline_year"
               min="1900"
               max="2200"
               value="<?php echo esc_attr( $year ); ?>"
               style="width:100px;">

        <?php submit_button(
            'View year',
            'secondary',
            'submit',
            false
        ); ?>

    </form>

    <div style="display:flex;
                align-items:center;
                justify-content:space-between;
                max-width:1100px;
                margin:20px 0;">

        <?php if ( $year > 1900 ) : ?>

            <a class="button"
               href="<?php echo esc_url(
                   add_query_arg(
                       'timeline_year',
                       $year - 1,
                       plot31a_feature_overview_url(
                           $feature_id
                       )
                   )
               ); ?>">

                &larr; Previous year

            </a>

        <?php endif; ?>

        <strong style="font-size:20px;">

            <?php echo esc_html( $year ); ?>

        </strong>

        <?php if ( $year < 2200 ) : ?>

            <a class="button"
               href="<?php echo esc_url(
                   add_query_arg(
                       'timeline_year',
                       $year + 1,
                       plot31a_feature_overview_url(
                           $feature_id
                       )
                   )
               ); ?>">

                Next year &rarr;

            </a>

        <?php endif; ?>

    </div>

    <p>
        Growing assignments retrieved (all years):
        <strong>
            <?php echo esc_html(
                count( $assignments )
            ); ?>
        </strong>
    </p>

    <?php
}

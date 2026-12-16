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

    <?php
    
    plot31a_timeline_draw_chart(
        $assignments,
        $year
    );
    
    ?>

    <?php
}

/**
 * Build graphical segments for exact-date assignments.
 */
function plot31a_timeline_exact_segments( $item, $today ) {

    $start = $item['start_bounds'];
    $end = $item['end_bounds'];
    $status = $item['status'];

    if ( ! $start || $start[0] !== $start[1] ) {
        return array();
    }

    if ( $end && $end[0] !== $end[1] ) {
        return array();
    }

    $start_date = $start[0];

    $end_date = $end ? $end[0] : '';

    if (
        $end_date &&
        $end_date < $start_date
    ) {
        return array();
    }

    $segments = array();

    if ( 'active' === $status ) {

        if ( $start_date > $today ) {
            return array();
        }

        $segments[] = array(
            'from' => $start_date,
            'to'   => $today,
            'kind' => 'actual',
        );

        $end_planned =
            ! empty( $item['end_event_id'] ) &&
            'planned' === get_post_meta(
                $item['end_event_id'],
                '_plot31a_event_state',
                true
            );

        if ( $end_planned && $end_date ) {

            $tomorrow = gmdate(
                'Y-m-d',
                strtotime( $today . ' UTC' ) +
                DAY_IN_SECONDS
            );

            $segments[] = array(
                'from' => $end_date >= $tomorrow
                    ? $tomorrow
                    : $end_date,
                'to'   => $end_date,
                'kind' => 'planned',
            );
        }

    } else {

        $segments[] = array(
            'from' => $start_date,
            'to'   => $end_date ?: $start_date,
            'kind' => 'planned' === $status
                ? 'planned'
                : 'actual',
        );
    }

    return $segments;
}

/**
 * Draw the growing calendar for a selected year.
 */
function plot31a_timeline_draw_chart(
    $assignments,
    $year
) {

    $year_start = sprintf( '%04d-01-01', $year );
    $year_end = sprintf( '%04d-12-31', $year );

    $first = strtotime( $year_start . ' UTC' );

    $last = strtotime( $year_end . ' UTC' ) +
        DAY_IN_SECONDS;

    $duration = $last - $first;

    $today = current_time( 'Y-m-d' );

    $rows = array();
    $unplotted = 0;
    $months = array();

    for ( $month = 1; $month <= 12; $month++ ) {

        $month_time = strtotime(
            sprintf(
                '%04d-%02d-01 UTC',
                $year,
                $month
            )
        );

        $months[] = array(
            'label' => gmdate( 'M', $month_time ),
            'left'  => 100 *
                ( $month_time - $first ) /
                $duration,
        );
    }

    foreach ( $assignments as $item ) {

        $segments = plot31a_timeline_exact_segments(
            $item,
            $today
        );

        if ( empty( $segments ) ) {
            $unplotted++;
            continue;
        }

        $visible = array();

        foreach ( $segments as $segment ) {

            if (
                $segment['to'] < $year_start ||
                $segment['from'] > $year_end
            ) {
                continue;
            }

            $from = strtotime(
                max(
                    $segment['from'],
                    $year_start
                ) . ' UTC'
            );

            $to = strtotime(
                min(
                    $segment['to'],
                    $year_end
                ) . ' UTC'
            ) + DAY_IN_SECONDS;

            $segment['left'] =
                100 * ( $from - $first ) / $duration;

            $segment['width'] =
                100 * ( $to - $from ) / $duration;

            $visible[] = $segment;
        }

        if ( ! empty( $visible ) ) {

            $rows[] = array(
                'item'     => $item,
                'segments' => $visible,
            );
        }
    }

    ?>

    <div style="display:flex;gap:20px;margin:15px 0;">

        <span>
            <span style="display:inline-block;
                         width:14px;height:14px;
                         background:#88ad72;"></span>
            Actual growing
        </span>

        <span>
            <span style="display:inline-block;
                         width:14px;height:14px;
                         background:#e5d4ae;
                         border:1px dashed #b69555;"></span>
            Planned growing
        </span>

    </div>

    <div style="overflow-x:auto;">

        <table class="widefat"
               style="min-width:850px;
                      table-layout:fixed;">

            <thead>

                <tr>

                    <th style="width:190px;">
                        Crop / variety
                    </th>

                    <th>

                        <div style="position:relative;
                                    height:24px;">

                            <?php foreach (
                                $months as $month
                            ) : ?>

                                <span style="position:absolute;
                                    left:<?php echo esc_attr(
                                        $month['left']
                                    ); ?>%;
                                    padding-left:3px;">

                                    <?php echo esc_html(
                                        $month['label']
                                    ); ?>

                                </span>

                            <?php endforeach; ?>

                        </div>

                    </th>

                </tr>

            </thead>

            <tbody>

                <?php if ( empty( $rows ) ) : ?>

                    <tr>
                        <td colspan="2">
                            No exact-date growing activity
                            recorded for this year.
                        </td>
                    </tr>

                <?php endif; ?>

                <?php foreach ( $rows as $row ) :

                    $item = $row['item'];

                    $crop_id = absint(
                        get_post_meta(
                            $item['batch_id'],
                            '_plot31a_batch_crop_id',
                            true
                        )
                    );

                    $variety_id = absint(
                        get_post_meta(
                            $item['batch_id'],
                            '_plot31a_batch_variety_id',
                            true
                        )
                    );

                    ?>

                    <tr>

                        <td>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $item['batch_id']
                                )
                            ); ?>">

                                <strong>

                                    <?php echo esc_html(
                                        (
                                            $crop_id
                                            ? get_the_title( $crop_id )
                                            : ''
                                        ) ?: 'Unknown crop'
                                    ); ?>

                                </strong>

                            </a>

                            <?php if ( $variety_id ) : ?>

                                <div>

                                    <?php echo esc_html(
                                        get_the_title(
                                            $variety_id
                                        )
                                    ); ?>

                                </div>

                            <?php endif; ?>

                            <div style="font-size:11px;">

                                <?php echo esc_html(
                                    ucfirst( $item['status'] )
                                ); ?>

                            </div>

                        </td>

                        <td>

                            <div style="position:relative;
                                        height:40px;
                                        overflow:hidden;">

                                <?php foreach (
                                    $months as $month
                                ) : ?>

                                    <span style="position:absolute;
                                        top:0;bottom:0;
                                        left:<?php echo esc_attr(
                                            $month['left']
                                        ); ?>%;
                                        border-left:1px solid #ddd;">
                                    </span>

                                <?php endforeach; ?>

                                <?php foreach (
                                    $row['segments'] as $segment
                                ) :

                                    $planned =
                                        'planned' === $segment['kind'];

                                    ?>

                                    <span
                                        title="<?php echo esc_attr(
                                            plot31a_event_display_date(
                                                $segment['from']
                                            ) .
                                            ' - ' .
                                            plot31a_event_display_date(
                                                $segment['to']
                                            ) .
                                            ' (' .
                                            $segment['kind'] .
                                            ')'
                                        ); ?>"
                                        style="position:absolute;
                                            top:6px;
                                            height:28px;
                                            min-width:2px;
                                            box-sizing:border-box;
                                            border-radius:3px;
                                            left:<?php echo esc_attr(
                                                $segment['left']
                                            ); ?>%;
                                            width:<?php echo esc_attr(
                                                $segment['width']
                                            ); ?>%;
                                            background:<?php
                                                echo $planned
                                                    ? '#e5d4ae'
                                                    : '#88ad72';
                                            ?>;
                                            border:1px <?php
                                                echo $planned
                                                    ? 'dashed #b69555'
                                                    : 'solid #657e58';
                                            ?>;">

                                    </span>

                                <?php endforeach; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php if ( $unplotted > 0 ) : ?>

        <p class="description">

            <?php echo esc_html( $unplotted ); ?>
            assignments have not been plotted because their
            dates are approximate, missing or inconsistent.
            These are counted across all years.

        </p>

    <?php endif; ?>

    <?php
}

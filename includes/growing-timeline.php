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

/*
 * Use an expected clearance forecast when
 * no recorded ending date is available.
 */
$details['forecast_end'] = '';

if (
    ! $details['end_bounds'] &&
    in_array(
        $details['status'],
        array( 'active', 'planned' ),
        true
    )
) {

    $forecast = get_post_meta(
        $assignment->ID,
        '_plot31a_assignment_expected_clearance',
        true
    );

    $forecast_bounds =
        plot31a_timeline_date_bounds(
            $forecast
        );

    if (
        $forecast_bounds &&
        (
            ! $details['start_bounds'] ||
            $forecast_bounds[1] >=
                $details['start_bounds'][0]
        )
    ) {

        $details['forecast_end'] = $forecast;

        $details['end_bounds'] =
            $forecast_bounds;
    }
}

// Only true perennials carry forward. An explicit ending (even when its
// date is unknown) takes precedence, as does any valid clearance forecast.
$crop_id = absint( get_post_meta( $details['batch_id'], '_plot31a_batch_crop_id', true ) );
$end_state = ! empty( $details['end_event_id'] )
    ? get_post_meta( $details['end_event_id'], '_plot31a_event_state', true )
    : '';
$details['ongoing_perennial'] = in_array( $details['status'], array( 'active', 'planned' ), true )
    && ! $details['end_bounds']
    && ! in_array( $end_state, array( 'planned', 'actual' ), true )
    && $crop_id && 'perennial' === get_post_meta( $crop_id, '_plot31a_crop_lifecycle', true );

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

/** Enhance the year links without changing the server-rendered calendar or its access rules. */
function plot31a_enqueue_timeline_navigation() {
    wp_enqueue_script(
        'plot31a-timeline-navigation',
        plugins_url( 'assets/js/timeline-navigation.js', dirname( __DIR__ ) . '/plot31a-core.php' ),
        array(),
        '1.2.6',
        true
    );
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

    <?php plot31a_enqueue_timeline_navigation(); ?>
    <div class="plot31a-timeline-year-panel" data-feature-id="<?php echo esc_attr( $feature_id ); ?>" data-timeline-view="admin" data-year="<?php echo esc_attr( $year ); ?>">
    <form method="get" data-plot31a-year-form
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

            <a class="button" data-plot31a-year-link="previous"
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

            <a class="button" data-plot31a-year-link="next"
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
    <div class="plot31a-timeline-status" role="status" aria-live="polite"></div>
    </div>
    <?php
}


/**
 * Build graphical segments for exact and approximate dates.
 */
function plot31a_timeline_assignment_segments(
    $item,
    $today,
    $year_end
) {

    $start = $item['start_bounds'];
    $end = $item['end_bounds'];
    $status = $item['status'];
    $ongoing = ! empty( $item['ongoing_perennial'] ) && ! $end;

    $segments = array();

    if ( ! $start ) {
        return $segments;
    }

    if ( $end && $end[1] < $start[0] ) {
        return $segments;
    }

    /*
     * Add a segment without creating invalid date ranges.
     */
    $add = function (
        $from,
        $to,
        $kind,
        $approximate = false
    ) use ( &$segments ) {

        if ( $from > $to ) {
            return;
        }

        $segments[] = array(
            'from'        => $from,
            'to'          => $to,
            'kind'        => $kind,
            'approximate' => $approximate,
        );
    };

    $next_day = function ( $date ) {

        return gmdate(
            'Y-m-d',
            strtotime( $date . ' UTC' ) +
            DAY_IN_SECONDS
        );
    };

    $previous_day = function ( $date ) {

        return gmdate(
            'Y-m-d',
            strtotime( $date . ' UTC' ) -
            DAY_IN_SECONDS
        );
    };

    /*
     * Active assignments.
     */
    if ( 'active' === $status ) {

        if ( $start[0] > $today ) {
            return $segments;
        }

        $latest_start = min(
            $start[1],
            $today
        );

        $add(
            $start[0],
            $previous_day( $latest_start ),
            'actual',
            true
        );

        $add(
            $latest_start,
            $today,
            'actual'
        );

        /*
         * Display a recorded future end plan.
         */
$end_planned =
    ! empty( $item['forecast_end'] ) ||
    (
        ! empty( $item['end_event_id'] ) &&
        'planned' === get_post_meta(
            $item['end_event_id'],
            '_plot31a_event_state',
            true
        )
    );

        if ( $end && $end_planned ) {

            $tomorrow = $next_day( $today );

            $add(
                $tomorrow,
                $end[0],
                'planned'
            );

            if ( $end[0] !== $end[1] ) {

                $add(
                    max(
                        $tomorrow,
                        $next_day( $end[0] )
                    ),
                    $end[1],
                    'planned',
                    true
                );
            }
        }

        if ( $ongoing ) {
            $add( $next_day( $today ), $year_end, 'ongoing' );
        }

        return $segments;
    }

    /*
     * Planned or completed assignments.
     */
    $kind = 'planned' === $status
        ? 'planned'
        : 'actual';

    /*
     * Without an end date, show the recorded starting range.
     * A planned perennial also shows expected occupancy after
     * that range, never as confirmed growth.
     */
    if ( ! $end ) {

        $add(
            $start[0],
            $start[1],
            $kind,
            $start[0] !== $start[1]
        );

        if ( 'planned' === $status && $ongoing ) {
            $add( $next_day( $start[1] ), $year_end, 'ongoing' );
        }

        return $segments;
    }

    /*
     * Uncertain start and end boundaries overlap.
     * No definite growing interval can be determined.
     */
    if ( $start[1] > $end[0] ) {

        $add(
            $start[0],
            $end[1],
            $kind,
            true
        );

        return $segments;
    }

    /*
     * Approximate starting period.
     */
    $add(
        $start[0],
        $previous_day( $start[1] ),
        $kind,
        true
    );

    /*
     * Definite growing period.
     */
    $add(
        $start[1],
        $end[0],
        $kind
    );

    /*
     * Approximate ending period.
     */
    $add(
        $next_day( $end[0] ),
        $end[1],
        $kind,
        true
    );

    return $segments;
}


/** Distinguish forecast perennial occupancy from dated growing plans and actual growth. */
function plot31a_timeline_segment_kind_label( $kind ) {
    return 'ongoing' === $kind ? 'Expected ongoing perennial occupancy' : ucfirst( $kind );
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
    
    $harvest_markers = plot31a_timeline_get_harvest_markers(
        $year
    );
    
    $rows = array();
    $unplotted = array();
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

    $item_harvests =
        $harvest_markers[ $item['assignment_id'] ]
        ?? array();

    $segments = plot31a_timeline_assignment_segments(
        $item,
        $today,
        $year_end
    );

    if ( empty( $segments ) ) {

        $unplotted[] = $item;

        if ( empty( $item_harvests ) ) {
            continue;
        }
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

if (
    ! empty( $visible ) ||
    ! empty( $item_harvests )
) {

    $rows[] = array(
        'item'     => $item,
        'segments' => $visible,
        'harvests' => $item_harvests,
    );
}
    }
        usort( $rows, function ( $a, $b ) {
        
            $date_comparison = strcmp(
                $a['item']['start_bounds'][0] ?? '9999-12-31',
                $b['item']['start_bounds'][0] ?? '9999-12-31'
            );
        
            if ( 0 !== $date_comparison ) {
                return $date_comparison;
            }
        
            return $a['item']['assignment_id']
                <=> $b['item']['assignment_id'];
        } );        


    ?>

    <div style="display:flex;flex-wrap:wrap;gap:20px;margin:15px 0;">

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
        <span>
            <span style="display:inline-block;width:14px;height:14px;background:#e5ebdf;border:1px dashed #657e58;"></span>
            Expected ongoing perennial occupancy
        </span>
        
        <span>
            <span style="display:inline-block;
                         width:14px;height:14px;
                         background:repeating-linear-gradient(
                             135deg,
                             #aaa,
                             #aaa 3px,
                             #eee 3px,
                             #eee 6px
                         );
                         border:1px dashed #999;"></span>
            Striped = approximate dates
        </span>
        <span>

    <span style="display:inline-block;
                 width:10px;
                 height:10px;
                 background:#ca862e;
                 border:1px solid #965911;
                 transform:rotate(45deg);
                 margin-right:5px;">
    </span>

    Harvest

</span>
    </div>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--visual widefat"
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
                            No dated growing activity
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


        <div style="font-size:11px;color:#646970;">
        
            <?php echo esc_html(
                ucfirst( $item['status'] )
            ); ?>
        
            <?php if ( ! empty( $item['section'] ) ) : ?>
        
                —
                <?php echo esc_html(
                    $item['section']
                ); ?>
        
            <?php endif; ?>
        
        </div>
        
        <div style="font-size:11px;margin-top:3px;">
        
            <?php echo esc_html(
                plot31a_event_display_date(
                    $item['start_date']
                ) ?: 'Unknown'
            ); ?>
        
            —
        
<?php echo esc_html(
    ! empty( $item['forecast_end'] )
        ? plot31a_event_display_date(
            $item['forecast_end']
          ) . ' (expected)'
        : (
            plot31a_event_display_date(
                $item['end_date']
            ) ?: ( ! empty( $item['ongoing_perennial'] ) ? 'Ongoing perennial' : 'Open-ended' )
        )
); ?>
        
            <?php if (
                ! empty( $item['end_event_id'] ) &&
                ! empty( $item['end_date'] ) &&
                'planned' === get_post_meta(
                    $item['end_event_id'],
                    '_plot31a_event_state',
                    true
                )
            ) : ?>
        
                (planned)
        
            <?php endif; ?>
        
        </div>
        
        <div style="font-size:11px;margin-top:3px;">
        
            <a href="<?php echo esc_url(
                get_edit_post_link(
                    $item['assignment_id']
                )
            ); ?>">
        
                View assignment
        
            </a>

<?php if (
    'plot31a_crop' === get_post_type( $crop_id ) &&
    'publish' === get_post_status( $crop_id )
) : ?>

    <br>

    <a href="<?php echo esc_url(
        plot31a_crop_overview_url(
            $crop_id,
            get_post_meta(
                $item['batch_id'],
                '_plot31a_batch_season',
                true
            )
        )
    ); ?>">View crop</a>

<?php endif; ?>
            
        </div>


                        </td>

                        <td>

                        <div style="position:relative;
                                    height:<?php echo esc_attr(
                                        40 + ( count( $row['harvests'] ) * 18 )
                                    ); ?>px;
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
                                        $ongoing = 'ongoing' === $segment['kind'];

                                        $approximate =
                                            ! empty( $segment['approximate'] );
                                        
                                        $background = $ongoing ? '#e5ebdf' : ( $planned
                                            ? '#e5d4ae'
                                            : '#88ad72' );
                                        
                                        $border_colour = $planned
                                            ? '#b69555'
                                            : '#657e58';
                                        
                                        $border_style =
                                            $planned || $ongoing || $approximate
                                                ? 'dashed'
                                                : 'solid';
                                        
                                        if ( $approximate ) {
                                        
                                            $background = $planned
                                        
                                                ? 'repeating-linear-gradient(
                                                    135deg,
                                                    #e5d4ae,
                                                    #e5d4ae 4px,
                                                    #f5eddb 4px,
                                                    #f5eddb 8px
                                                )'
                                        
                                                : 'repeating-linear-gradient(
                                                    135deg,
                                                    #88ad72,
                                                    #88ad72 4px,
                                                    #dce9d5 4px,
                                                    #dce9d5 8px
                                                )';
                                        }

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
                                            plot31a_timeline_segment_kind_label( $segment['kind'] ) .
                                            (
                                                $approximate
                                                    ? ', approximate range'
                                                    : ''
                                            ) .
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
                                        
                                            background:<?php echo esc_attr(
                                                $background
                                            ); ?>;
                                            border:1px <?php echo esc_attr(
                                                $border_style . ' ' . $border_colour
                                            ); ?>;">

                                    </span>
                            
                                <?php endforeach; ?>
                            
                                <?php plot31a_timeline_render_harvest_markers(
                                    $row['harvests']
                                ); ?>
                            
                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>


<?php if ( ! empty( $unplotted ) ) : ?>

    <h3>Assignments not plotted</h3>

    <p class="description">
        These assignments cannot currently be positioned
        on the calendar. Their records have been preserved.
        This list includes all years.
    </p>

    <table class="plot31a-table plot31a-table--data widefat striped">

        <thead>

            <tr>
                <th scope="col">Crop / variety</th>
                <th scope="col">Status</th>
                <th scope="col">Recorded dates</th>
                <th scope="col">Reason</th>
                <th scope="col">Records</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ( $unplotted as $item ) :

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

                $crop = $crop_id
                    ? get_the_title( $crop_id )
                    : '';

                $crop = $crop ?: 'Unknown crop';

                $variety = $variety_id
                    ? get_the_title( $variety_id )
                    : '';

                $reason = 'Dates cannot be plotted';

                if ( ! $item['start_bounds'] ) {

                    $reason = 'Starting date unknown or invalid';

                } elseif (
                    $item['end_bounds'] &&
                    $item['end_bounds'][1] <
                    $item['start_bounds'][0]
                ) {

                    $reason =
                        'End date precedes starting date';

                } elseif (
                    'active' === $item['status'] &&
                    $item['start_bounds'][0] > $today
                ) {

                    $reason =
                        'Active assignment has a future starting date';
                }

                ?>

                <tr>

                    <td>

                        <strong>
                            <?php echo esc_html( $crop ); ?>
                        </strong>

                        <?php if ( $variety ) : ?>

                            <div>
                                <?php echo esc_html(
                                    $variety
                                ); ?>
                            </div>

                        <?php endif; ?>

                    </td>

                    <td>

                        <?php echo esc_html(
                            ucfirst( $item['status'] )
                        ); ?>

                    </td>

                    <td>

                        <div>
                            Start:
                            <?php echo esc_html(
                                plot31a_event_display_date(
                                    $item['start_date']
                                ) ?: 'Unknown'
                            ); ?>
                        </div>

                        <div>
                            End:
                            <?php echo esc_html(
                                plot31a_event_display_date(
                                    $item['end_date']
                                ) ?: 'Not recorded'
                            ); ?>
                        </div>

                    </td>

                    <td>

                        <?php echo esc_html( $reason ); ?>

                    </td>

                    <td>

                        <div>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $item['batch_id']
                                )
                            ); ?>">

                                Batch

                            </a>

                        </div>

                        <div>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $item['assignment_id']
                                )
                            ); ?>">

                                Assignment

                            </a>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

<?php endif; ?>


    <?php
}
/**
 * Prepare validated harvest markers for a calendar year.
 *
 * Markers are grouped by source location assignment,
 * not by crop or growing batch.
 */
function plot31a_timeline_get_harvest_markers(
    $year,
    $records = null
) {

    if ( null === $records ) {

        $data = plot31a_harvest_get_records();

        $records = $data['records'];
    }

    $year_start = sprintf( '%04d-01-01', $year );
    $year_end = sprintf( '%04d-12-31', $year );

    $first = strtotime( $year_start . ' UTC' );

    $last = strtotime( $year_end . ' UTC' ) +
        DAY_IN_SECONDS;

    $duration = $last - $first;

    $markers = array();

    foreach ( $records as $record ) {

        $bounds = plot31a_timeline_date_bounds(
            $record['date']
        );

        if ( ! $bounds ) {
            continue;
        }

        if (
            $bounds[1] < $year_start ||
            $bounds[0] > $year_end
        ) {
            continue;
        }

        $from = strtotime(
            max( $bounds[0], $year_start ) . ' UTC'
        );

        $to = strtotime(
            min( $bounds[1], $year_end ) . ' UTC'
        ) + DAY_IN_SECONDS;

        $approximate = $bounds[0] !== $bounds[1];

        $assignment_id = absint(
            $record['assignment_id']
        );

        if ( ! isset( $markers[ $assignment_id ] ) ) {

            $markers[ $assignment_id ] = array();
        }

        $label = 'Harvest: ' .
            plot31a_event_display_date(
                $record['date']
            );

        if ( $approximate ) {
            $label .= ' (approximate date)';
        }

        if ( null !== $record['weight_g'] ) {

            $label .= ' | ' .
                number_format_i18n(
                    $record['weight_g'] / 1000,
                    3
                ) . ' kg';
        }

        if ( null !== $record['quantity'] ) {

            $units = plot31a_harvest_units();

            $label .= ' | ' .
                $record['quantity'] . ' ' .
                ( $units[ $record['unit'] ] ?? '' );
        }

        if ( $record['measurements_unknown'] ) {

            $label .= ' | Measurements not recorded';
        }

        $markers[ $assignment_id ][] = array(
            'event_id'    => $record['event_id'],
            'date'        => $record['date'],
            'approximate' => $approximate,
            'left'        => $approximate
                ? 100 * ( $from - $first ) / $duration
                : 100 * (
                    $from + DAY_IN_SECONDS / 2 - $first
                  ) / $duration,
            'width'       => 100 *
                ( $to - $from ) / $duration,
            'label'       => $label,
        );
    }

    foreach ( $markers as $assignment_id => $items ) {

        usort(
            $items,
            function ( $a, $b ) {

                return strcmp(
                    $a['date'],
                    $b['date']
                );
            }
        );

        $markers[ $assignment_id ] = $items;
    }

    return $markers;
}
/**
 * Draw clickable harvest markers within a timeline row.
 */
function plot31a_timeline_render_harvest_markers(
    $markers
) {

    foreach ( $markers as $index => $marker ) {

        $top = 40 + ( $index * 18 );

        ?>

        <a href="<?php echo esc_url(
            get_edit_post_link( $marker['event_id'] )
        ); ?>"

           title="<?php echo esc_attr(
               $marker['label']
           ); ?>"

           aria-label="<?php echo esc_attr(
               $marker['label']
           ); ?>"

           style="position:absolute;
                  z-index:5;
                  box-sizing:border-box;
                  top:<?php echo esc_attr( $top ); ?>px;

                  <?php if ( $marker['approximate'] ) : ?>

                      left:<?php echo esc_attr(
                          $marker['left']
                      ); ?>%;

                      width:<?php echo esc_attr(
                          $marker['width']
                      ); ?>%;

                      height:12px;
                      border:1px dashed #965911;
                      border-radius:2px;

                      background:repeating-linear-gradient(
                          135deg,
                          #ca862e,
                          #ca862e 3px,
                          #f5d8a9 3px,
                          #f5d8a9 6px
                      );

                  <?php else : ?>

                      left:clamp(
                          9px,
                          <?php echo esc_attr(
                              $marker['left']
                          ); ?>%,
                          calc(100% - 9px)
                      );

                      width:12px;
                      height:12px;
                      background:#ca862e;
                      border:1px solid #965911;
                      transform:translateX(-50%) rotate(45deg);

                  <?php endif; ?>

                  cursor:pointer;">

        </a>

        <?php
    }
}

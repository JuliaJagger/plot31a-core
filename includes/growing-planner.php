<?php
/**
 * Plot31a - Growing Planner.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Growing Planner administration page.
 */
add_action(
    'admin_menu',
    'plot31a_register_growing_planner',
    20
);

function plot31a_register_growing_planner() {

    add_submenu_page(
        'plot31a-dashboard',
        'Growing Planner',
        'Growing Planner',
        'manage_options',
        'plot31a-growing-planner',
        'plot31a_render_growing_planner'
    );
}

/**
 * Retrieve planner activities.
 */
function plot31a_get_planner_activities() {

    $events = get_posts( array(
        'post_type'      => 'plot31a_event',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $records = array();
    $review = array();

    foreach ( $events as $event ) {

        $data = plot31a_event_data(
            $event->ID
        );

        if ( is_wp_error( $data ) ) {

            $review[] = array(
                'id' => $event->ID,
                'message' => $data->get_error_message(),
            );

            continue;
        }

        $data['event_id'] = $event->ID;

        $data['crop_id'] = absint(
            get_post_meta(
                $data['batch_id'],
                '_plot31a_batch_crop_id',
                true
            )
        );

        $data['variety_id'] = absint(
            get_post_meta(
                $data['batch_id'],
                '_plot31a_batch_variety_id',
                true
            )
        );

        $data['season'] = get_post_meta(
            $data['batch_id'],
            '_plot31a_batch_season',
            true
        );

        $records[] = $data;
    }

    usort(
        $records,
        function ( $a, $b ) {

            return strcmp(
                $a['date'] ?: '9999',
                $b['date'] ?: '9999'
            );
        }
    );

    return array(
        'records' => $records,
        'review'  => $review,
    );
}

/**
 * Render the monthly Growing Planner.
 */
function plot31a_render_growing_planner() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $year = isset( $_GET['planner_year'] ) &&
        is_string( $_GET['planner_year'] )
        ? absint( $_GET['planner_year'] )
        : (int) wp_date( 'Y' );

    $month = isset( $_GET['planner_month'] ) &&
        is_string( $_GET['planner_month'] )
        ? absint( $_GET['planner_month'] )
        : (int) wp_date( 'n' );

    if ( $year < 1900 || $year > 2200 ) {
        $year = (int) wp_date( 'Y' );
    }

    if ( $month < 1 || $month > 12 ) {
        $month = (int) wp_date( 'n' );
    }

if (
    isset( $_GET['planner_view'] ) &&
    'annual' === $_GET['planner_view']
) {

    plot31a_render_annual_growing_planner(
        $year
    );

    return;
}
    
    $period = sprintf(
        '%04d-%02d',
        $year,
        $month
    );

    $months = array(
        1  => 'January',
        2  => 'February',
        3  => 'March',
        4  => 'April',
        5  => 'May',
        6  => 'June',
        7  => 'July',
        8  => 'August',
        9  => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    );

    $result = plot31a_get_planner_activities();

    $planned = array();
    $actual = array();
    $cancelled = array();
    $year_only = array();
    $undated = array();

    foreach ( $result['records'] as $record ) {

        $date = $record['date'];

        /*
         * Keep undated planned activities visible.
         */
        if ( '' === $date ) {

            if ( 'planned' === $record['state'] ) {
                $undated[] = $record;
            }

            continue;
        }

        /*
         * Year-only plans must not be assigned
         * an invented month.
         */
        if (
            4 === strlen( $date ) &&
            (string) $year === $date
        ) {

            $year_only[] = $record;

            continue;
        }

        if ( substr( $date, 0, 7 ) !== $period ) {
            continue;
        }

        switch ( $record['state'] ) {

            case 'planned':
                $planned[] = $record;
                break;

            case 'actual':
                $actual[] = $record;
                break;

            case 'cancelled':
                $cancelled[] = $record;
                break;
        }
    }

    ?>

    <div class="wrap">

        <h1>Plot31a - Growing Planner</h1>

    <h2 class="nav-tab-wrapper">

    <a class="nav-tab nav-tab-active"
       href="<?php echo esc_url(
           plot31a_planner_view_url(
               'activities',
               $year
           )
       ); ?>">

        Activities

    </a>

    <a class="nav-tab"
       href="<?php echo esc_url(
           plot31a_planner_view_url(
               'annual',
               $year
           )
       ); ?>">

        Annual timeline

    </a>

</h2>
        
        <p>

            <a class="button button-primary"
               href="<?php echo esc_url(
                   plot31a_planting_workflow_url(
                       0,
                       'planned'
                   )
               ); ?>">

                Plan planting

            </a>

            <a class="button"
               href="<?php echo esc_url(
                   plot31a_planting_workflow_url(
                       0,
                       'actual'
                   )
               ); ?>">

                Record planting

            </a>

        </p>

        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>">

            <input type="hidden"
                   name="page"
                   value="plot31a-growing-planner">

            <label for="planner_month">
                Month
            </label>

            <select name="planner_month"
                    id="planner_month">

                <?php foreach (
                    $months as $number => $label
                ) : ?>

                    <option value="<?php echo esc_attr(
                        $number
                    ); ?>"
                    <?php selected(
                        $month,
                        $number
                    ); ?>>

                        <?php echo esc_html( $label ); ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label for="planner_year">
                Year
            </label>

            <input type="number"
                   name="planner_year"
                   id="planner_year"
                   min="1900"
                   max="2200"
                   value="<?php echo esc_attr(
                       $year
                   ); ?>">

            <button class="button">
                View month
            </button>

        </form>

        <h2>

            <?php echo esc_html(
                $months[ $month ] . ' ' . $year
            ); ?>

        </h2>

        <?php

        plot31a_render_planner_table(
            'Planned activities',
            $planned
        );

        plot31a_render_planner_table(
            'Actual activities',
            $actual
        );

        if ( ! empty( $cancelled ) ) {

            plot31a_render_planner_table(
                'Cancelled activities',
                $cancelled
            );
        }

        if ( ! empty( $year_only ) ) {

            plot31a_render_planner_table(
                'Year recorded — month not specified',
                $year_only
            );
        }

        if ( ! empty( $undated ) ) {

            plot31a_render_planner_table(
                'Undated planned activities',
                $undated
            );
        }

        if ( ! empty( $result['review'] ) ) {

            echo '<h2>Activities requiring review</h2>';
            echo '<ul>';

            foreach ( $result['review'] as $item ) {

                printf(
                    '<li><a href="%s">%s</a> — %s</li>',
                    esc_url(
                        get_edit_post_link( $item['id'] )
                    ),
                    esc_html(
                        get_the_title( $item['id'] )
                    ),
                    esc_html( $item['message'] )
                );
            }

            echo '</ul>';
        }

        ?>

    </div>

    <?php
}

/**
 * Render a group of growing activities.
 */
function plot31a_render_planner_table(
    $heading,
    $records
) {

    $types = plot31a_event_types();
    $units = plot31a_event_units();

    printf(
        '<h2>%s (%d)</h2>',
        esc_html( $heading ),
        count( $records )
    );

    if ( empty( $records ) ) {

        echo '<p>No activities recorded.</p>';

        return;
    }

    ?>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th>Date</th>
                    <th>Activity</th>
                    <th>Crop / variety</th>
                    <th>Growing season</th>
                    <th>Growing location</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ( $records as $record ) :

                    $planned =
                        'planned' === $record['state'];

                    $assignment_id = $planned
                        ? plot31a_assignment_find_for_event(
                            $record['event_id']
                        )
                        : 0;

                    $can_complete = $assignment_id &&
                        ! is_wp_error(
                            plot31a_get_planned_planting(
                                $assignment_id
                            )
                        );

                    ?>

                    <tr>

                        <td>

                            <?php echo esc_html(
                                plot31a_event_display_date(
                                    $record['date']
                                ) ?: 'Not specified'
                            ); ?>

                        </td>

                        <td>

                            <strong>

                                <?php echo esc_html(
                                    $types[
                                        $record['type']
                                    ][0] ?? $record['type']
                                ); ?>

                            </strong>

                        </td>

                        <td>

                            <?php if ( $record['crop_id'] ) : ?>

                                <a href="<?php echo esc_url(
                                    plot31a_crop_overview_url(
                                        $record['crop_id'],
                                        $record['season']
                                    )
                                ); ?>">

                                    <?php echo esc_html(
                                        get_the_title(
                                            $record['crop_id']
                                        )
                                    ); ?>

                                </a>

                            <?php endif; ?>

                            <?php if (
                                $record['variety_id']
                            ) : ?>

                                <br>

                                <?php echo esc_html(
                                    get_the_title(
                                        $record['variety_id']
                                    )
                                ); ?>

                            <?php endif; ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $record['season']
                            ); ?>

                        </td>

                        <td>

                            <?php foreach (
                                array(
                                    'from_id' => 'From',
                                    'to_id'   => 'To',
                                )
                                as $key => $label
                            ) : ?>

                                <?php if ( $record[ $key ] ) : ?>

                                    <div>

                                        <?php echo esc_html(
                                            $label
                                        ); ?>:

                                        <a href="<?php
                                            echo esc_url(
                                                plot31a_feature_overview_url(
                                                    $record[ $key ]
                                                )
                                            );
                                        ?>">

                                            <?php echo esc_html(
                                                get_the_title(
                                                    $record[ $key ]
                                                )
                                            ); ?>

                                        </a>

                                    </div>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                '' !== $record['quantity']
                                    ? trim(
                                        $record['quantity'] .
                                        ' ' .
                                        ( $units[
                                            $record['unit']
                                        ] ?? '' )
                                    )
                                    : '—'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                ucfirst( $record['state'] )
                            ); ?>

                        </td>

                        <td>

                            <?php if ( $can_complete ) : ?>

                                <a class="button button-small"
                                   href="<?php echo esc_url(
                                       plot31a_planting_completion_url(
                                           $assignment_id
                                       )
                                   ); ?>">

                                    Mark as actual

                                </a>

                                <br>
<a href="<?php echo esc_url(
    plot31a_plan_revision_url(
        $assignment_id
    )
); ?>">

    Revise plan

</a>

<br>
                            <?php endif; ?>

                            <?php if ( 'actual' === $record['state'] ) : ?>
                                <a href="<?php echo esc_url( plot31a_diary_url( $record['batch_id'], 0, $record['event_id'] ) ); ?>">Edit diary notes and photos</a><br>
                            <?php endif; ?>
                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $record['event_id']
                                )
                            ); ?>">

                                Edit activity

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}
/**
 * Generate links between planner views.
 */
function plot31a_planner_view_url( $view, $year ) {

    return add_query_arg(
        array(
            'page' => 'plot31a-growing-planner',
            'planner_view' => $view,
            'planner_year' => absint( $year ),
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Render the whole-plot annual growing timeline.
 */
function plot31a_render_annual_growing_planner( $year ) {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $locations = plot31a_map_get_features();

    $year_start = sprintf(
        '%04d-01-01',
        $year
    );

    $year_end = sprintf(
        '%04d-12-31',
        $year
    );

    $first = strtotime( $year_start . ' UTC' );

    $last = strtotime( $year_end . ' UTC' ) +
        DAY_IN_SECONDS;

    $duration = $last - $first;

    $today = current_time( 'Y-m-d' );

    /*
     * Calculate month positions using actual
     * calendar month lengths.
     */
    $months = array();

    for ( $month = 1; $month <= 12; $month++ ) {

        $month_time = strtotime(
            sprintf(
                '%04d-%02d-01 UTC',
                $year,
                $month
            )
        );

        $next_month = strtotime(
            '+1 month',
            $month_time
        );

        $months[] = array(
            'label' => gmdate( 'M', $month_time ),
            'left'  => 100 *
                ( $month_time - $first ) /
                $duration,
            'width' => 100 *
                ( $next_month - $month_time ) /
                $duration,
        );
    }

    ?>

    <div class="wrap">

        <h1>Plot31a - Growing Planner</h1>

        <h2 class="nav-tab-wrapper">

            <a class="nav-tab"
               href="<?php echo esc_url(
                   plot31a_planner_view_url(
                       'activities',
                       $year
                   )
               ); ?>">

                Activities

            </a>

            <a class="nav-tab nav-tab-active"
               href="<?php echo esc_url(
                   plot31a_planner_view_url(
                       'annual',
                       $year
                   )
               ); ?>">

                Annual timeline

            </a>

        </h2>

        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>"
              style="margin:20px 0;">

            <input type="hidden"
                   name="page"
                   value="plot31a-growing-planner">

            <input type="hidden"
                   name="planner_view"
                   value="annual">

            <label for="planner_year">
                Calendar year
            </label>

            <input type="number"
                   name="planner_year"
                   id="planner_year"
                   min="1900"
                   max="2200"
                   value="<?php echo esc_attr(
                       $year
                   ); ?>">

            <button class="button">
                View year
            </button>

        </form>

        <div style="
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin:20px 0;
        ">

            <?php if ( $year > 1900 ) : ?>

                <a class="button"
                   href="<?php echo esc_url(
                       plot31a_planner_view_url(
                           'annual',
                           $year - 1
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
                       plot31a_planner_view_url(
                           'annual',
                           $year + 1
                       )
                   ); ?>">

                    Next year &rarr;

                </a>

            <?php endif; ?>

        </div>

        <p>

            <span style="
                background:#88ad72;
                padding:3px 10px;
            ">
                Actual growing
            </span>

            &nbsp;

            <span style="
                background:#e5d4ae;
                padding:3px 10px;
                border:1px dashed #ad9560;
            ">
                Planned growing
            </span>
            &nbsp;
            <span style="background:#e5ebdf;padding:3px 10px;border:1px dashed #657e58;">
                Expected ongoing perennial occupancy
            </span>

            &nbsp;

            <span style="
                background:repeating-linear-gradient(
                    45deg,#ddd,#ddd 3px,#fff 3px,#fff 6px
                );
                padding:3px 10px;
            ">
                Approximate dates
            </span>

        </p>

        <div style="overflow-x:auto;">

            <table class="plot31a-table plot31a-table--visual widefat"
                   style="min-width:1100px;">

                <thead>

                    <tr>

                        <th style="width:120px;">
                            Location
                        </th>

                        <th style="width:180px;">
                            Crop / variety
                        </th>

                        <th style="
                            padding:0;
                            width:70%;
                        ">

                            <div style="
                                position:relative;
                                height:32px;
                            ">

                                <?php foreach (
                                    $months as $month
                                ) : ?>

                                    <div style="
                                        position:absolute;
                                        text-align:center;
                                        top:8px;
                                        left:<?php echo esc_attr(
                                            $month['left']
                                        ); ?>%;
                                        width:<?php echo esc_attr(
                                            $month['width']
                                        ); ?>%;
                                    ">

                                        <?php echo esc_html(
                                            $month['label']
                                        ); ?>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $locations as $location
                    ) :

                        $items =
                            plot31a_timeline_get_assignments(
                                $location->ID
                            );
$available = plot31a_event_location_is_available(
    $location->ID,
    'planned'
);
                        $rows = array();
                        $unknown_dates = 0;

                        foreach ( $items as $item ) {

                            if ( empty(
                                $item['start_bounds']
                            ) ) {

                                $unknown_dates++;
                                continue;
                            }

                            $segments =
                                plot31a_timeline_assignment_segments(
                                    $item,
                                    $today,
                                    $year_end
                                );

                            $visible = array();

                            foreach (
                                $segments as $segment
                            ) {

                                if (
                                    $segment['to'] <
                                        $year_start ||
                                    $segment['from'] >
                                        $year_end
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
                                    100 * ( $from - $first )
                                    / $duration;

                                $segment['width'] =
                                    100 * ( $to - $from )
                                    / $duration;

                                $visible[] = $segment;
                            }

                            if ( ! empty( $visible ) ) {

                                $rows[] = array(
                                    'item' => $item,
                                    'segments' => $visible,
                                );
                            }
                        }
if (
    ! $available &&
    empty( $rows ) &&
    ! $unknown_dates
) {
    continue;
}
                        ?>

                        <tr style="background:#f0f4eb;">

                            <td colspan="3">

                                <strong>

                                    <a href="<?php
                                        echo esc_url(
                                            add_query_arg(
                                                'timeline_year',
                                                $year,
                                                plot31a_feature_overview_url(
                                                    $location->ID
                                                )
                                            )
                                        );
                                    ?>">

                                        <?php echo esc_html(
                                            $location->post_title
                                        ); ?>

                                    </a>

                                </strong>
<?php if ( ! $available ) : ?>

    <span style="color:#646970;
                 font-weight:normal;">

        — Historical / unavailable location

    </span>

<?php elseif (
    ! plot31a_event_location_is_available(
        $location->ID,
        'actual'
    )
) : ?>

    <span style="color:#646970;
                 font-weight:normal;">

        — Planned growing location

    </span>

<?php endif; ?>
                                <?php if (
                                    $unknown_dates
                                ) : ?>

                                    <span style="color:#646970;">

                                        —
                                        <?php echo esc_html(
                                            $unknown_dates
                                        ); ?>
                                        assignment(s) with
                                        unknown starting dates

                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                        <?php if ( empty( $rows ) ) : ?>

                            <tr>

                                <td></td>

                                <td colspan="2"
                                    style="color:#646970;">

                                    No dated growing activity
                                    displayed for this year.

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

                            $season = get_post_meta(
                                $item['batch_id'],
                                '_plot31a_batch_season',
                                true
                            );

                            $crop_name = $crop_id
                                ? get_the_title( $crop_id )
                                : 'Unknown crop';

                            ?>

                            <tr>

                                <td>

                                    <small>

                                        <?php echo esc_html(
                                            ucfirst(
                                                $item['status']
                                            )
                                        ); ?>

                                    </small>

                                </td>

                                <td>

                                    <?php if ( $crop_id ) : ?>

                                        <a href="<?php
                                            echo esc_url(
                                                plot31a_crop_overview_url(
                                                    $crop_id,
                                                    $season
                                                )
                                            );
                                        ?>">

                                            <?php echo esc_html(
                                                $crop_name
                                            ); ?>

                                        </a>

                                    <?php else : ?>

                                        <?php echo esc_html(
                                            $crop_name
                                        ); ?>

                                    <?php endif; ?>

                                    <?php if (
                                        $variety_id
                                    ) : ?>

                                        <br>

                                        <small>

                                            <?php echo esc_html(
                                                get_the_title(
                                                    $variety_id
                                                )
                                            ); ?>

                                        </small>

                                    <?php endif; ?>

<?php if (
    ! empty( $item['forecast_end'] )
) : ?>

    <br>

    <small style="color:#646970;">

        Expected clearance:

        <?php echo esc_html(
            plot31a_event_display_date(
                $item['forecast_end']
            )
        ); ?>

    </small>

<?php elseif ( ! empty( $item['ongoing_perennial'] ) ) : ?>

    <br>
    <small style="color:#646970;">
        Ongoing perennial (no planned end)
    </small>

<?php elseif (
    '' === $item['end_date']
) : ?>

    <br>

    <small style="color:#646970;">
        End not recorded
    </small>

<?php endif; ?>

                                </td>

                                <td style="padding:0;">

                                    <div style="
                                        position:relative;
                                        height:38px;
                                        background:#fafafa;
                                    ">

                                        <?php foreach (
                                            $months as $month
                                        ) : ?>

                                            <span style="
                                                position:absolute;
                                                height:100%;
                                                border-left:1px solid #ddd;
                                                left:<?php echo esc_attr(
                                                    $month['left']
                                                ); ?>%;
                                            "></span>

                                        <?php endforeach; ?>

                                        <?php foreach (
                                            $row['segments']
                                            as $segment
                                        ) :

                                            $planned =
                                                'planned' ===
                                                $segment['kind'];
                                            $ongoing = 'ongoing' === $segment['kind'];

                                            $colour = $ongoing ? '#e5ebdf' : ( $planned
                                                ? '#e5d4ae'
                                                : '#88ad72' );

                                            $background =
                                                $colour;

                                            if (
                                                $segment['approximate']
                                            ) {

                                                $background =
                                                    'repeating-linear-gradient(' .
                                                    '45deg,' .
                                                    $colour .
                                                    ',' .
                                                    $colour .
                                                    ' 4px,#ffffff 4px,' .
                                                    '#ffffff 7px)';
                                            }

                                            $label =
                                                $crop_name .
                                                ': ' .
                                                $segment['from'] .
                                                ' to ' .
                                                $segment['to'] .
                                                ' (' .
                                                plot31a_timeline_segment_kind_label( $segment['kind'] ) .
                                                ')';

                                            ?>

                                            <a href="<?php
                                                echo esc_url(
                                                    get_edit_post_link(
                                                        $item['assignment_id']
                                                    )
                                                );
                                            ?>"
                                               title="<?php
                                                   echo esc_attr(
                                                       $label
                                                   );
                                               ?>"
                                               aria-label="<?php
                                                   echo esc_attr(
                                                       $label
                                                   );
                                               ?>"
                                               style="
                                                   position:absolute;
                                                   top:8px;
                                                   height:22px;
                                                   border-radius:3px;
                                                   box-sizing:border-box;
                                                   min-width:3px;
                                                   left:<?php
                                                       echo esc_attr(
                                                           $segment['left']
                                                       );
                                                   ?>%;
                                                   width:<?php
                                                       echo esc_attr(
                                                           $segment['width']
                                                       );
                                                   ?>%;
                                                   background:<?php
                                                       echo esc_attr(
                                                           $background
                                                       );
                                                   ?>;
                                                   border:1px <?php
                                                       echo $planned || $ongoing
                                                           ? 'dashed'
                                                           : 'solid';
                                                   ?> #75836d;
                                               ">

                                            </a>

                                        <?php endforeach; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <p class="description">
            Blank periods indicate that no dated activity
            is displayed, not necessarily that a growing
            location is empty. Open-ended perennial plantings are
            expected to continue occupying their location, including
            during dormancy. For other crops with no ending date,
            future occupancy cannot be determined.
        </p>

    </div>

    <?php
}
/**
 * Render upcoming and overdue activities
 * on the Plot31a dashboard.
 */
function plot31a_render_dashboard_activities() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $today = wp_date( 'Y-m-d' );

    $result = plot31a_get_planner_activities();

    $upcoming = array();
    $overdue = array();
    $unscheduled = array();

    foreach ( $result['records'] as $record ) {

        if ( 'planned' !== $record['state'] ) {
            continue;
        }

        $bounds = plot31a_timeline_date_bounds(
            $record['date']
        );

        /*
         * Only mark an approximate date overdue
         * once its entire possible range has passed.
         */
        if (
            $bounds &&
            $bounds[1] < $today
        ) {

            $overdue[] = $record;

            continue;
        }

        /*
         * Undated or year-only activities.
         */
        if (
            ! $bounds ||
            strlen( $record['date'] ) === 4
        ) {

            $unscheduled[] = $record;

            continue;
        }

        // Dated planned activities whose possible date range has not passed.
        $upcoming[] = $record;
    }

    usort( $upcoming, function ( $a, $b ) {
        return strcmp( $a['date'], $b['date'] )
            ?: ( $a['event_id'] <=> $b['event_id'] );
    } );

    $upcoming = array_slice( $upcoming, 0, 5 );

    ?>

    <div style="
        max-width:1100px;
        margin:25px 0;
    ">

        <h2>Growing activities</h2>

        <div style="
            display:grid;
            grid-template-columns:
                repeat(auto-fit,minmax(280px,1fr));
            gap:20px;
        ">

            <?php

            plot31a_render_dashboard_activity_card(
                'Upcoming activities',
                $upcoming,
                '#88ad72',
                false
            );

            plot31a_render_dashboard_activity_card(
                'Overdue',
                $overdue,
                '#d49a46'
            );

            plot31a_render_dashboard_activity_card(
                'Requires scheduling',
                $unscheduled,
                '#a9c4d6'
            );

            ?>

        </div>



    </div>

    <?php
}

/**
 * Render an individual dashboard activity card.
 */
function plot31a_render_dashboard_activity_card(
    $heading,
    $records,
    $colour,
    $show_count = true
) {

    $types = plot31a_event_types();
    $units = plot31a_event_units();

    ?>

    <section style="
        background:#fff;
        padding:20px;
        border:1px solid #ddd;
        border-top:4px solid <?php
            echo esc_attr(
                sanitize_hex_color( $colour )
            );
        ?>;
        border-radius:6px;
    ">

        <h3 style="margin-top:0;">

            <?php echo esc_html( $heading ); ?>

        </h3>

        <?php if ( $show_count ) : ?>
        <p style="
            font-size:26px;
            font-weight:bold;
            margin:12px 0;
        ">

            <?php echo esc_html(
                count( $records )
            ); ?>

        </p>
        <?php endif; ?>

        <?php if ( empty( $records ) ) : ?>

            <p class="description">
                No outstanding activities.
            </p>

        <?php else : ?>

            <div style="
                <?php if ( $show_count ) : ?>max-height:280px;<?php endif; ?>
                overflow-y:auto;
            ">

                <?php foreach (
                    $records as $record
                ) :

                    $crop = $record['crop_id']
                        ? get_the_title(
                            $record['crop_id']
                        )
                        : 'Unknown crop';

                    $location_id =
                        $record['to_id'] ?:
                        $record['from_id'];

                    $assignment_id =
                        plot31a_assignment_find_for_event(
                            $record['event_id']
                        );

                    $can_complete =
                        $assignment_id &&
                        ! is_wp_error(
                            plot31a_get_planned_planting(
                                $assignment_id
                            )
                        );

                    ?>

                    <div style="
                        border-top:1px solid #eee;
                        padding:12px 0;
                    ">

                        <strong>

                            <?php echo esc_html(
                                ( $types[
                                    $record['type']
                                ][0] ?? $record['type'] ) .
                                ' — ' . $crop
                            ); ?>

                        </strong>

                        <?php if (
                            $record['variety_id']
                        ) : ?>

                            <div>

                                <?php echo esc_html(
                                    get_the_title(
                                        $record['variety_id']
                                    )
                                ); ?>

                            </div>

                        <?php endif; ?>

                        <div class="description">

                            <?php if (
                                $location_id
                            ) : ?>

                                <a href="<?php
                                    echo esc_url(
                                        plot31a_feature_overview_url(
                                            $location_id
                                        )
                                    );
                                ?>">

                                    <?php echo esc_html(
                                        get_the_title(
                                            $location_id
                                        )
                                    ); ?>

                                </a>

                                —

                            <?php endif; ?>

                            <?php echo esc_html(
                                plot31a_event_display_date(
                                    $record['date']
                                ) ?: 'Date not specified'
                            ); ?>

                        </div>

                        <?php if (
                            '' !== $record['quantity']
                        ) : ?>

                            <div class="description">

                                <?php echo esc_html(
                                    $record['quantity'] .
                                    ' ' .
                                    ( $units[
                                        $record['unit']
                                    ] ?? '' )
                                ); ?>

                            </div>

                        <?php endif; ?>

                        <div style="margin-top:7px;">

                            <?php if (
                                $can_complete
                            ) : ?>

                                <a href="<?php
                                    echo esc_url(
                                        plot31a_planting_completion_url(
                                            $assignment_id
                                        )
                                    );
                                ?>">

                                    Mark as actual

                                </a>

                                &nbsp;|&nbsp;

                                <a href="<?php
                                    echo esc_url(
                                        plot31a_plan_revision_url(
                                            $assignment_id
                                        )
                                    );
                                ?>">

                                    Revise plan

                                </a>

                            <?php else : ?>

                                <a href="<?php
                                    echo esc_url(
                                        get_edit_post_link(
                                            $record['event_id']
                                        )
                                    );
                                ?>">

                                    Edit activity

                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <?php
}

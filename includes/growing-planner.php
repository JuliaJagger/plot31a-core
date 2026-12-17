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

        <table class="widefat striped">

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

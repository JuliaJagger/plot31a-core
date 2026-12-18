<?php
/**
 * Plot31a - Public Growing Information.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check that a growing record is published.
 */
function plot31a_public_growing_record( $id, $type = '' ) {

    $id = absint( $id );

    if ( ! $id ) {
        return null;
    }

    $post = get_post( $id );

    if (
        ! $post ||
        'publish' !== $post->post_status ||
        '' !== $post->post_password ||
        ( $type && $type !== $post->post_type )
    ) {
        return null;
    }

    return $post;
}

/**
 * Retrieve growing assignments suitable for display.
 */
function plot31a_public_growing_items( $feature_id ) {

    $items = array();

    foreach (
        plot31a_timeline_get_assignments(
            $feature_id
        ) as $item
    ) {

        if (
            ! plot31a_public_growing_record(
                $item['assignment_id'],
                'plot31a_assignment'
            ) ||
            ! plot31a_public_growing_record(
                $item['start_event_id'],
                'plot31a_event'
            ) ||
            ! plot31a_public_growing_record(
                $item['batch_id'],
                'plot31a_batch'
            )
        ) {
            continue;
        }

        if (
            ! empty( $item['end_event_id'] ) &&
            ! plot31a_public_growing_record(
                $item['end_event_id'],
                'plot31a_event'
            )
        ) {
            continue;
        }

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

        $crop = plot31a_public_growing_record(
            $crop_id,
            'plot31a_crop'
        );

        if ( ! $crop ) {
            continue;
        }

        $variety = plot31a_public_growing_record(
            $variety_id
        );

        if ( $variety_id && ! $variety ) {
            continue;
        }

        $item['crop_id'] = $crop_id;

        $item['crop_name'] = $crop->post_title;

        $item['variety_name'] = $variety
            ? $variety->post_title
            : '';

        $item['season'] = get_post_meta(
            $item['batch_id'],
            '_plot31a_batch_season',
            true
        );

        $items[] = $item;
    }

    usort( $items, function ( $a, $b ) {

        return strcmp(
            $a['start_bounds'][0] ?? '9999-12-31',
            $b['start_bounds'][0] ?? '9999-12-31'
        );
    } );

    return $items;
}

/**
 * Format the recorded or expected ending date.
 */
function plot31a_public_growing_end_date( $item ) {

    if ( ! empty( $item['forecast_end'] ) ) {

        return plot31a_event_display_date(
            $item['forecast_end']
        ) . ' (expected)';
    }

    $date = plot31a_event_display_date(
        $item['end_date']
    );

    if ( ! $date ) {
        return 'Open-ended';
    }

    if (
        ! empty( $item['end_event_id'] ) &&
        'planned' === get_post_meta(
            $item['end_event_id'],
            '_plot31a_event_state',
            true
        )
    ) {
        $date .= ' (planned)';
    }

    return $date;
}

/**
 * Render the public growing timeline.
 */
function plot31a_render_public_growing( $feature_id ) {

    // Temporary development restriction.
    if ( 'staging' !== wp_get_environment_type() ||
         ! current_user_can( 'manage_options' ) ) {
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
        'other',
    );

    if ( ! in_array(
        $feature_type,
        $growing_types,
        true
    ) ) {
        return;
    }

    $items = plot31a_public_growing_items(
        $feature_id
    );

    $year = plot31a_timeline_selected_year();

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
                ( $month_time - $first ) / $duration,
        );
    }

    $rows = array();

    foreach ( $items as $item ) {

        $segments = plot31a_timeline_assignment_segments(
            $item,
            $today
        );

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

        if ( $visible ) {

            $rows[] = array(
                'item'     => $item,
                'segments' => $visible,
            );
        }
    }

    ?>

    <section class="plot31a-public-growing"
             style="margin-top:40px;">

        <h2>Growing Timeline</h2>

        <nav aria-label="Growing timeline year"
             style="display:flex;
                    justify-content:space-between;
                    align-items:center;
                    flex-wrap:wrap;
                    gap:10px;
                    margin:20px 0;">

            <?php if ( $year > 1900 ) : ?>

                <a href="<?php echo esc_url(
                    add_query_arg(
                        'timeline_year',
                        $year - 1
                    )
                ); ?>">

                    &larr; Previous year

                </a>

            <?php endif; ?>

            <strong style="font-size:1.4em;">

                <?php echo esc_html( $year ); ?>

            </strong>

            <?php if ( $year < 2200 ) : ?>

                <a href="<?php echo esc_url(
                    add_query_arg(
                        'timeline_year',
                        $year + 1
                    )
                ); ?>">

                    Next year &rarr;

                </a>

            <?php endif; ?>

        </nav>

        <div style="display:flex;
                    flex-wrap:wrap;
                    gap:18px;
                    font-size:0.85em;
                    margin:15px 0;">

            <span>
                <span style="display:inline-block;
                             width:14px;height:14px;
                             background:#88ad72;">
                </span>
                Actual growing
            </span>

            <span>
                <span style="display:inline-block;
                             width:14px;height:14px;
                             background:#e5d4ae;
                             border:1px dashed #b69555;">
                </span>
                Planned growing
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
                             );">
                </span>
                Approximate dates
            </span>

        </div>

        <div style="overflow-x:auto;">

            <table style="width:100%;
                          min-width:850px;
                          table-layout:fixed;
                          border-collapse:collapse;">

                <thead>

                    <tr>

                        <th scope="col"
                            style="width:190px;
                                   text-align:left;">

                            Crop / variety

                        </th>

                        <th scope="col">

                            <div style="position:relative;
                                        height:30px;
                                        font-size:0.8em;">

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

                        ?>

                        <tr style="border-bottom:1px solid #ddd;">

                            <th scope="row"
                                style="padding:12px 8px;
                                       text-align:left;">

                                <?php echo esc_html(
                                    $item['crop_name']
                                ); ?>

                                <?php if (
                                    $item['variety_name']
                                ) : ?>

                                    <div style="font-weight:normal;">

                                        <?php echo esc_html(
                                            $item['variety_name']
                                        ); ?>

                                    </div>

                                <?php endif; ?>

                                <div style="font-size:0.75em;
                                            font-weight:normal;">

                                    <?php echo esc_html(
                                        ucfirst( $item['status'] )
                                    ); ?>

                                </div>

                                <div style="font-size:0.75em;
                                            font-weight:normal;">

                                    <?php echo esc_html(
                                        plot31a_event_display_date(
                                            $item['start_date']
                                        ) ?: 'Unknown'
                                    ); ?>

                                    &ndash;

                                    <?php echo esc_html(
                                        plot31a_public_growing_end_date(
                                            $item
                                        )
                                    ); ?>

                                </div>

                            </th>

                            <td>

                                <div style="position:relative;
                                            height:44px;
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

                                        $approximate =
                                            ! empty( $segment['approximate'] );

                                        $colour = $planned
                                            ? '#e5d4ae'
                                            : '#88ad72';

                                        $border = $planned
                                            ? '#b69555'
                                            : '#657e58';

                                        $background = $colour;

                                        if ( $approximate ) {

                                            $background =
                                                'repeating-linear-gradient(
                                                    135deg,' .
                                                    $colour . ',' .
                                                    $colour . ' 4px,
                                                    #f3f1e9 4px,
                                                    #f3f1e9 8px
                                                )';
                                        }

                                        $label =
                                            plot31a_event_display_date(
                                                $segment['from']
                                            ) . ' - ' .
                                            plot31a_event_display_date(
                                                $segment['to']
                                            ) . ' (' .
                                            $segment['kind'] .
                                            ( $approximate
                                                ? ', approximate'
                                                : '' ) .
                                            ')';

                                        ?>

                                        <span role="img"
                                              aria-label="<?php
                                                echo esc_attr( $label );
                                              ?>"
                                              title="<?php
                                                echo esc_attr( $label );
                                              ?>"
                                              style="position:absolute;
                                                top:8px;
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
                                                    echo esc_attr(
                                                        $background
                                                    );
                                                ?>;
                                                border:1px <?php
                                                    echo esc_attr(
                                                        $planned || $approximate
                                                            ? 'dashed'
                                                            : 'solid'
                                                    );
                                                ?> <?php
                                                    echo esc_attr(
                                                        $border
                                                    );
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

    </section>

    <?php
}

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
            $variety_id,
            'plot31a_variety'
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

    return 'completed' === $item['status']
        ? 'Not recorded'
        : ( ! empty( $item['ongoing_perennial'] ) ? 'Ongoing perennial' : 'Open-ended' );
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
function plot31a_render_public_growing(
    $feature_id,
    $crop_page_url = ''
) {

if ( ! plot31a_public_display_allowed() ) {
    return '';
}

    if (
        ! plot31a_public_get_feature( $feature_id ) ||
        ! plot31a_feature_supports_growing( $feature_id, true )
    ) {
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

    $harvest_markers = plot31a_timeline_get_harvest_markers(
        $year,
        plot31a_public_harvest_records( $feature_id )
    );

    $rows = array();

    foreach ( $items as $item ) {

        $segments = plot31a_timeline_assignment_segments(
            $item,
            $today,
            $year_end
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

        $markers =
            $harvest_markers[ $item['assignment_id'] ]
            ?? array();

        if ( $visible || $markers ) {

            $rows[] = array(
                'item'     => $item,
                'segments' => $visible,
                'markers'  => $markers,
            );
        }
    }

    ?>

    <section class="plot31a-public-growing"
             style="margin-top:40px;">

        <h2>Growing Timeline</h2>

        <?php plot31a_enqueue_timeline_navigation(); ?>
        <div class="plot31a-timeline-year-panel" data-feature-id="<?php echo esc_attr( $feature_id ); ?>" data-timeline-view="public" data-year="<?php echo esc_attr( $year ); ?>">
        <nav aria-label="Growing timeline year"
             style="display:flex;
                    justify-content:space-between;
                    align-items:center;
                    flex-wrap:wrap;
                    gap:10px;
                    margin:20px 0;">

            <?php if ( $year > 1900 ) : ?>

                <a data-plot31a-year-link="previous" href="<?php echo esc_url(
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

                <a data-plot31a-year-link="next" href="<?php echo esc_url(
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
                             );">
                </span>
                Approximate dates
            </span>

            <span>
                <span style="display:inline-block;
                             width:10px;height:10px;
                             background:#ca862e;
                             border:1px solid #965911;
                             transform:rotate(45deg);
                             margin:0 3px;">
                </span>
                Harvest
            </span>

            <span>
                <span style="display:inline-block;
                             width:14px;height:10px;
                             border:1px dashed #965911;
                             background:repeating-linear-gradient(
                                 135deg,
                                 #ca862e,
                                 #ca862e 3px,
                                 #f5d8a9 3px,
                                 #f5d8a9 6px
                             );">
                </span>
                Approximate harvest date
            </span>

        </div>

        <div style="overflow-x:auto;">

            <table class="plot31a-table plot31a-table--visual" style="width:100%;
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

                                <?php
                                plot31a_render_public_crop_link(
                                    $item['crop_id'],
                                    $item['crop_name'],
                                    $crop_page_url
                                );
                                ?>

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
                                            height:<?php echo esc_attr(
                                                44 + count(
                                                    $row['markers']
                                                ) * 18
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

                                        $colour = $ongoing ? '#e5ebdf' : ( $planned
                                            ? '#e5d4ae'
                                            : '#88ad72' );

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
                                            plot31a_timeline_segment_kind_label( $segment['kind'] ) .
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
                                                        $planned || $ongoing || $approximate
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

                                    <?php
                                    plot31a_render_public_harvest_markers(
                                        $row['markers']
                                    );
                                    ?>

                                </div>

                                <?php if (
                                    ! empty( $row['markers'] )
                                ) : ?>

                                    <details style="font-size:0.8em;
                                                    margin:6px 0;">

                                        <summary>
                                            <?php echo esc_html(
                                                count( $row['markers'] )
                                            ); ?> harvest(s)
                                        </summary>

                                        <ul>
                                            <?php foreach (
                                                $row['markers'] as $marker
                                            ) : ?>

                                                <li>
                                                    <?php echo esc_html(
                                                        $marker['label']
                                                    ); ?>
                                                </li>

                                            <?php endforeach; ?>
                                        </ul>

                                    </details>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="plot31a-timeline-status" role="status" aria-live="polite"></div>
        </div>

        <p style="font-size:0.85em;">
            The growing records below include all
            recorded seasons.
        </p>

        <?php

        plot31a_render_public_growing_tables(
            $items,
            $crop_page_url
        );
        plot31a_render_public_diary( $items );

        ?>

    </section>

    <?php
}
/**
 * Render current, planned and historical
 * public growing information.
 */
function plot31a_render_public_growing_tables(
    $items,
    $crop_page_url = ''
) {

    $groups = array(
        'active'    => array(),
        'planned'   => array(),
        'completed' => array(),
    );

    $headings = array(
        'active'    => 'Currently growing',
        'planned'   => 'Future planting',
        'completed' => 'Growing history',
    );

    $empty_messages = array(
        'active' =>
            'No current growing records.',
        'planned' =>
            'No future planting plans recorded.',
        'completed' =>
            'No completed growing records yet.',
    );

    $units = plot31a_event_units();

    foreach ( $items as $item ) {

        if ( isset( $groups[$item['status']] ) ) {

            $groups[$item['status']][] = $item;
        }
    }

    foreach ( $groups as $status => $records ) :

        ?>

        <section style="margin-top:35px;">

            <h3>

                <?php echo esc_html(
                    $headings[$status]
                ); ?>

                (<?php echo esc_html(
                    count( $records )
                ); ?>)

            </h3>

            <?php if ( empty( $records ) ) : ?>

                <p>

                    <?php echo esc_html(
                        $empty_messages[$status]
                    ); ?>

                </p>

            <?php else : ?>

                <div style="overflow-x:auto;">

                    <table class="plot31a-table plot31a-table--data" style="width:100%;
                                  min-width:650px;
                                  border-collapse:collapse;
                                  font-size:0.9em;">

                        <thead>

                            <tr style="background:#f0f4eb;
                                       color:#263124;">

                                <th scope="col"
                                    style="padding:12px 8px;
                                           text-align:left;">
                                    Crop / variety
                                </th>

                                <th scope="col">
                                    Season
                                </th>

                                <th scope="col">
                                    Start date
                                </th>

                                <th scope="col">
                                    <?php echo 'completed' === $status
                                        ? 'End date'
                                        : 'End / expected clearance'; ?>
                                </th>

                                <th scope="col">
                                    Initial quantity
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $records as $item
                            ) :

                                $quantity =
                                    isset( $item['quantity'] ) &&
                                    '' !== $item['quantity']
                                    ? trim(
                                        $item['quantity'] . ' ' .
                                        (
                                            $units[$item['unit']]
                                            ?? ''
                                        )
                                    )
                                    : 'Not recorded';

                                ?>

                                <tr style="border-bottom:1px solid #ddd;">

                                    <th scope="row"
                                        style="padding:12px 8px;
                                               text-align:left;">

                                        <?php
                                        plot31a_render_public_crop_link(
                                            $item['crop_id'],
                                            $item['crop_name'],
                                            $crop_page_url
                                        );
                                        ?>

                                        <?php if (
                                            $item['variety_name']
                                        ) : ?>

                                            <div style="font-weight:normal;">

                                                <?php echo esc_html(
                                                    $item['variety_name']
                                                ); ?>

                                            </div>

                                        <?php endif; ?>
                                        <?php if ( in_array( $status, array( 'active', 'completed' ), true ) ) : ?>
                                            <div><a href="<?php echo esc_url( plot31a_diary_public_link( $item['batch_id'] ) ); ?>">Growing diary</a></div>
                                        <?php endif; ?>

                                    </th>

                                    <td style="padding:8px;">

                                        <?php echo esc_html(
                                            $item['season']
                                            ?: 'Not recorded'
                                        ); ?>

                                    </td>

                                    <td style="padding:8px;">

                                        <?php echo esc_html(
                                            plot31a_event_display_date(
                                                $item['start_date']
                                            ) ?: 'Unknown'
                                        ); ?>

                                    </td>

                                    <td style="padding:8px;">

                                        <?php echo esc_html(
                                            plot31a_public_growing_end_date(
                                                $item
                                            )
                                        ); ?>

                                    </td>

                                    <td style="padding:8px;">

                                        <?php echo esc_html(
                                            $quantity
                                        ); ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <?php

    endforeach;
}
/**
 * Retrieve harvest records suitable for public display.
 */
function plot31a_public_harvest_records( $feature_id ) {

    $feature_id = absint( $feature_id );

    if (
        ! plot31a_public_get_feature( $feature_id ) ||
        ! plot31a_feature_supports_growing( $feature_id, true )
    ) {
        return array();
    }

    $assignments = array();

    foreach (
        plot31a_public_growing_items( $feature_id ) as $item
    ) {

        $assignments[ $item['assignment_id'] ] = true;
    }

    if ( empty( $assignments ) ) {
        return array();
    }

    $data = plot31a_harvest_get_records();

    $records = array();

    foreach ( $data['records'] as $record ) {

        if (
            absint( $record['location_id'] ) !== $feature_id ||
            ! isset( $assignments[ $record['assignment_id'] ] )
        ) {
            continue;
        }

        if (
            ! plot31a_public_growing_record(
                $record['event_id'],
                'plot31a_event'
            ) ||
            ! plot31a_public_growing_record(
                $record['crop_id'],
                'plot31a_crop'
            )
        ) {
            continue;
        }

        $records[] = $record;
    }

    return $records;
}

/**
 * Render the public harvest summary for a feature.
 */
function plot31a_render_public_harvest_summary(
    $feature_id,
    $crop_page_url = ''
) {

if ( ! plot31a_public_display_allowed() ) {
    return '';
}

    if (
        ! plot31a_public_get_feature( $feature_id ) ||
        ! plot31a_feature_supports_growing( $feature_id, true )
    ) {
        return;
    }

    $records = plot31a_public_harvest_records( $feature_id );

    $summary = plot31a_harvest_summarise_by_crop( $records );

    $total_grams = 0;
    $weighed = 0;

    foreach ( $summary as $item ) {

        $total_grams += $item['weight_g'];
        $weighed += $item['weighed'];
    }

    $units = plot31a_harvest_units();

    $cards = array(
        'Recorded weight' => $weighed
            ? number_format_i18n(
                $total_grams / 1000,
                3
            ) . ' kg'
            : 'Not recorded',

        'Harvest events' => count( $records ),

        'Different crops' => count( $summary ),
    );

    ?>

    <section class="plot31a-public-harvests"
             style="margin-top:40px;">

        <h2>Harvests from this location</h2>

        <p>All-time recorded harvests.</p>

        <?php if ( empty( $records ) ) : ?>

            <p>No harvests recorded yet.</p>

        <?php else : ?>

            <div style="display:grid;
                        grid-template-columns:
                            repeat(auto-fit,minmax(160px,1fr));
                        gap:12px;">

                <?php foreach ( $cards as $label => $value ) : ?>

                    <div style="border:1px solid #ddd;
                                border-radius:8px;
                                padding:16px;">

                        <div>
                            <?php echo esc_html( $label ); ?>
                        </div>

                        <strong style="font-size:24px;">
                            <?php echo esc_html( $value ); ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

            <p style="font-size:0.9em;">

                <?php echo esc_html(
                    $weighed . ' of ' .
                    count( $records ) .
                    ' harvests weighed.'
                ); ?>

                Recorded weights may not represent
                the full harvest.

            </p>

            <h3>Harvests by crop</h3>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data" style="width:100%;">

                    <thead>
                        <tr>
                            <th scope="col">Crop</th>
                            <th scope="col">Harvests</th>
                            <th scope="col">Recorded weight</th>
                            <th scope="col">Recorded quantity</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ( $summary as $item ) : ?>

                            <tr>

                                <td>
                                    <?php
                                    plot31a_render_public_crop_link(
                                        $item['crop_id'],
                                        $item['crop_name'],
                                        $crop_page_url
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo esc_html(
                                        $item['harvests']
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo esc_html(
                                        $item['weighed']
                                            ? number_format_i18n(
                                                $item['weight_g'] / 1000,
                                                3
                                              ) . ' kg'
                                            : 'Not recorded'
                                    ); ?>
                                </td>

                                <td>

                                    <?php if (
                                        empty( $item['quantities'] )
                                    ) : ?>

                                        Not recorded

                                    <?php else : ?>

                                        <?php foreach (
                                            $item['quantities']
                                            as $unit => $quantity
                                        ) : ?>

                                            <div>
                                                <?php echo esc_html(
                                                    number_format_i18n(
                                                        $quantity
                                                    ) . ' ' .
                                                    strtolower(
                                                        $units[ $unit ]
                                                        ?? $unit
                                                    )
                                                ); ?>
                                            </div>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

    <?php
}
/**
 * Render read-only public harvest timeline markers.
 */
function plot31a_render_public_harvest_markers(
    $markers
) {

    foreach ( $markers as $index => $marker ) {

        $top = 40 + ( $index * 18 );

        ?>

        <span role="img"

              title="<?php echo esc_attr(
                  $marker['label']
              ); ?>"

              aria-label="<?php echo esc_attr(
                  $marker['label']
              ); ?>"

              style="position:absolute;
                     display:block;
                     z-index:5;
                     box-sizing:border-box;

                     top:<?php echo esc_attr(
                         $top
                     ); ?>px;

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

                         transform:translateX(-50%)
                                   rotate(45deg);

                     <?php endif; ?>

                     cursor:default;">

        </span>

        <?php
    }
}
/**
 * Render a link to a public crop overview.
 */
function plot31a_render_public_crop_link(
    $crop_id,
    $label,
    $crop_page_url = ''
) {

    if (
        ! $crop_page_url ||
        ! plot31a_public_growing_record(
            $crop_id,
            'plot31a_crop'
        )
    ) {

        echo esc_html( $label );

        return;
    }

    ?>

    <a href="<?php echo esc_url(
        plot31a_seo_detail_url( 'crop', $crop_id, $crop_page_url )
    ); ?>">

        <?php echo esc_html( $label ); ?>

    </a>

    <?php
}

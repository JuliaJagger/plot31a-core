<?php
/**
 * Plot31a - Public Expenses Dashboard.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the public expenses shortcode.
 */
add_action(
    'init',
    'plot31a_register_public_expenses_shortcode'
);

function plot31a_register_public_expenses_shortcode() {

    add_shortcode(
        'plot31a_expenses',
        'plot31a_render_public_expenses'
    );
}

/**
 * Retrieve purchase records suitable for public reporting.
 */
function plot31a_public_expense_records() {

    $records = array();

    foreach (
        plot31a_expense_get_purchase_records()
        as $record
    ) {

        if (
            ! plot31a_public_growing_record(
                $record['purchase_id'],
                'plot31a_purchase'
            )
        ) {
            continue;
        }

        $year = 'unknown';

        if (
            '' !== $record['date'] &&
            plot31a_event_valid_date(
                $record['date']
            )
        ) {

            $year = substr(
                $record['date'],
                0,
                4
            );
        }

        $record['filter_year'] = $year;

        $records[] = $record;
    }

    return $records;
}

/**
 * Render the public expenses dashboard.
 */
function plot31a_render_public_expenses( $atts = array() ) {

if ( ! plot31a_public_display_allowed() ) {
    return '';
}
    $atts = shortcode_atts(
        array(
            'crop_page'    => '0',
            'feature_page' => '0',
        ),
        $atts,
        'plot31a_expenses'
    );

    $crop_page_url = plot31a_public_page_url(
        $atts['crop_page']
    );

    $feature_page_url = plot31a_public_page_url(
        $atts['feature_page']
    );
    $records = plot31a_public_expense_records();

    $years = array();

    foreach ( $records as $record ) {

        $year = $record['filter_year'];

        $years[$year] = 'unknown' === $year
            ? 'Unknown year'
            : $year;
    }

    krsort( $years, SORT_NUMERIC );

    $years = array(
        '' => 'All years',
    ) + $years;

    $year_filter =
        isset( $_GET['plot31a_expense_year'] ) &&
        is_string( $_GET['plot31a_expense_year'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['plot31a_expense_year']
                )
            )
            : '';

    if ( ! isset( $years[$year_filter] ) ) {

        $year_filter = '';
    }

    if ( '' !== $year_filter ) {

        $records = array_values(
            array_filter(
                $records,
                function ( $record ) use (
                    $year_filter
                ) {

                    return (string)
                        $record['filter_year']
                            === $year_filter;
                }
            )
        );
    }

    $summary = plot31a_expense_report_totals(
        $records
    );

    $figures = array(

        'Total recorded expenditure' =>
            $summary['known_totals']
                ? '£' .
                    plot31a_expense_display_amount(
                        $summary['total_pence']
                    )
                : 'Not recorded',

        'Purchases recorded' =>
            $summary['purchase_count'],
    );

    ob_start();

    ?>

    <div class="plot31a-public-expenses">

        <p>
            Recorded expenditure on developing,
            maintaining and growing at Plot31a.
        </p>

        <nav aria-label="Purchase calendar year"
             style="display:flex;
                    flex-wrap:wrap;
                    gap:8px;
                    margin:20px 0;">

            <?php foreach (
                $years as $key => $label
            ) :

                $selected =
                    (string) $key === $year_filter;

                $url = '' === $key
                    ? remove_query_arg(
                        'plot31a_expense_year'
                    )
                    : add_query_arg(
                        'plot31a_expense_year',
                        $key
                    );

                ?>

                <a href="<?php echo esc_url(
                    $url
                ); ?>"

                   <?php if ( $selected ) : ?>
                       aria-current="page"
                   <?php endif; ?>

                   style="display:inline-block;
                          padding:8px 18px;
                          border:1px solid #526849;
                          border-radius:6px;
                          text-decoration:none;
                          background:<?php echo $selected
                              ? '#526849'
                              : '#f3f1e9';
                          ?>;
                          color:<?php echo $selected
                              ? '#ffffff'
                              : '#263124';
                          ?>;">

                    <?php echo esc_html(
                        $label
                    ); ?>

                </a>

            <?php endforeach; ?>

        </nav>

        <div style="display:grid;
                    grid-template-columns:
                        repeat(auto-fit,minmax(200px,1fr));
                    gap:16px;
                    margin:20px 0;">

            <?php foreach (
                $figures as $label => $value
            ) : ?>

                <div style="border:1px solid #88ad72;
                            background:#f3f7ef;
                            color:#263124;
                            border-radius:10px;
                            padding:22px;">

                    <div>

                        <?php echo esc_html(
                            $label
                        ); ?>

                    </div>

                    <strong style="font-size:30px;">

                        <?php echo esc_html(
                            $value
                        ); ?>

                    </strong>

                </div>

            <?php endforeach; ?>

        </div>

        <?php if (
            $summary['unknown_totals'] > 0
        ) : ?>

            <p style="font-size:0.85em;">

                <?php echo esc_html(
                    $summary['unknown_totals']
                ); ?>

                purchase(s) have no recorded total
                and are excluded from the expenditure figure.

            </p>

        <?php endif; ?>

        <?php if (
            $summary['unreconciled_pence'] > 0
        ) : ?>

            <p style="font-size:0.85em;">

                Includes

                <?php echo esc_html(
                    '£' .
                    plot31a_expense_display_amount(
                        $summary['unreconciled_pence']
                    )
                ); ?>

                awaiting a complete expenditure breakdown.

            </p>

        <?php endif; ?>

        <p style="font-size:0.85em;">

            Expenditure is reported by purchase calendar year,
            independently of the intended growing season.

        </p>

        <?php
        plot31a_render_public_expense_gifts( $records );

        plot31a_render_public_expense_categories(
            $records
        );

        plot31a_render_public_expense_destinations(
            $records,
            $feature_page_url,
            $crop_page_url
        );

        plot31a_render_public_expense_crop_comparison(
            $crop_page_url
        );
        ?>

    </div>

    <?php

    return ob_get_clean();
}
/** List gifts for the filtered public purchase records, without private notes or giver details. */
function plot31a_render_public_expense_gifts( $records ) {
    $gifts = array();
    $categories = plot31a_expense_categories();
    foreach ( $records as $record ) {
        $items = get_post_meta( $record['purchase_id'], '_plot31a_purchase_items', true );
        if ( ! is_array( $items ) ) continue;
        foreach ( $items as $item ) {
            if ( ! plot31a_expense_item_is_gift( $item ) ) continue;
            // Deliberately omit supplier, purchase title, reference and gift notes.
            $gifts[] = array(
                'date' => plot31a_event_display_date( $record['date'] ) ?: 'Not recorded',
                'description' => $item['description'],
                'category' => $categories[ $item['category'] ?? '' ] ?? 'Other',
            );
        }
    }
    if ( ! $gifts ) return;
    ?>
    <h2>Gifts received</h2>
    <p>Items gifted to Plot31a are recorded at no cost and do not increase expenditure.</p>
    <div style="overflow-x:auto;">
        <table class="plot31a-table plot31a-table--data">
            <thead><tr><th scope="col">Date</th><th scope="col">Item</th><th scope="col">Category</th><th scope="col">Cost</th></tr></thead>
            <tbody>
            <?php foreach ( $gifts as $gift ) : ?>
                <tr><td><?php echo esc_html( $gift['date'] ); ?></td><td><?php echo esc_html( $gift['description'] ); ?></td><td><?php echo esc_html( $gift['category'] ); ?></td><td>£0.00</td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Render public expenditure by category.
 */
function plot31a_render_public_expense_categories(
    $records
) {

    $categories = plot31a_expense_report_categories(
        $records
    );

    $total = 0;

    foreach ( $categories as $category ) {

        $total += $category['total_pence'];
    }

    $summary = plot31a_expense_report_totals(
        $records
    );

    ?>

    <section class="plot31a-public-expense-categories"
             style="margin-top:40px;">

        <h2>Where the money goes</h2>

        <?php if (
            empty( $categories ) || $total <= 0
        ) : ?>

            <p>No categorised expenditure recorded yet.</p>

        <?php else : ?>

            <div style="border:1px solid #ddd;
                        border-radius:10px;
                        padding:20px;">

                <div style="display:flex;
                            justify-content:space-between;
                            align-items:center;
                            flex-wrap:wrap;
                            gap:10px;
                            margin-bottom:24px;">

                    <span>
                        Total categorised expenditure
                    </span>

                    <strong style="font-size:26px;">

                        <?php echo esc_html(
                            '£' .
                            plot31a_expense_display_amount(
                                $total
                            )
                        ); ?>

                    </strong>

                </div>

                <?php foreach (
                    $categories as $category
                ) :

                    $amount = $category['total_pence'];

                    $percentage =
                        100 * $amount / $total;

                    $width = max(
                        0,
                        min( 100, $percentage )
                    );

                    ?>

                    <div style="margin-bottom:20px;">

                        <div style="display:flex;
                                    justify-content:space-between;
                                    align-items:center;
                                    flex-wrap:wrap;
                                    gap:8px;
                                    margin-bottom:6px;">

                            <span>

                                <?php echo esc_html(
                                    $category['label']
                                ); ?>

                            </span>

                            <span>

                                <strong>

                                    <?php echo esc_html(
                                        '£' .
                                        plot31a_expense_display_amount(
                                            $amount
                                        )
                                    ); ?>

                                </strong>

                                <small style="margin-left:8px;">

                                    <?php echo esc_html(
                                        number_format_i18n(
                                            $percentage,
                                            1
                                        ) . '%'
                                    ); ?>

                                </small>

                            </span>

                        </div>

                        <div aria-hidden="true"
                             style="height:18px;
                                    background:#eeeeee;
                                    border-radius:4px;
                                    overflow:hidden;">

                            <div style="height:100%;
                                        background:#88ad72;
                                        border-radius:4px;
                                        width:<?php
                                            echo esc_attr(
                                                $width
                                            );
                                        ?>%;">

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if (
                $summary['unreconciled_pence'] > 0
            ) : ?>

                <p style="font-size:0.85em;">

                    A further

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $summary['unreconciled_pence']
                        )
                    ); ?>

                    is included in total expenditure but is
                    awaiting a complete breakdown.

                </p>

            <?php endif; ?>

            <p style="font-size:0.85em;">

                Percentages are calculated using categorised
                expenditure only.

            </p>

        <?php endif; ?>

    </section>

    <?php
}
/**
 * Retrieve eligible public expense destinations.
 */
function plot31a_public_expense_destinations(
    $records
) {

    $destinations =
        plot31a_expense_report_destinations(
            $records
        );

    $types = plot31a_expense_allocation_types();

    $groups = array();

    foreach ( $destinations as $destination ) {

        $type = $destination['type'];

        $id = $destination['target_id'];

        if ( ! isset( $types[$type] ) ) {
            continue;
        }

        $label = '';

        if ( 'feature' === $type ) {

            $feature = plot31a_public_get_feature( $id );

            if (
                ! $feature ||
                ! plot31a_map_feature_is_visible( $id )
            ) {
                continue;
            }

            $label = $feature->post_title;

        } elseif ( 'crop_season' === $type ) {

            $crop = plot31a_public_growing_record(
                $id,
                'plot31a_crop'
            );

            if ( ! $crop ) {
                continue;
            }

            $label = $crop->post_title . ' — ' .
                $destination['season'];

        } elseif ( 'equipment' === $type ) {

            $equipment = plot31a_public_growing_record(
                $id,
                'plot31a_equipment'
            );

            if ( ! $equipment ) {
                continue;
            }

            $label = $equipment->post_title;
        }

        if ( ! isset( $groups[$type] ) ) {

            $groups[$type] = array(
                'label'              => $types[$type],
                'total_pence'        => 0,
                'estimated_pence'    => 0,
                'unreconciled_pence' => 0,
                'details'            => array(),
            );
        }

        $groups[$type]['total_pence'] +=
            $destination['total_pence'];

        $groups[$type]['estimated_pence'] +=
            $destination['estimated_pence'];

        $groups[$type]['unreconciled_pence'] +=
            $destination['unreconciled_pence'];

        if ( '' !== $label ) {

            $groups[$type]['details'][] = array(
                'label' => $label,
                'type' => $type,
                'target_id' => $id,
                'amount_pence' =>
                    $destination['total_pence'],
            );
        }
    }

    uasort(
        $groups,
        function ( $a, $b ) {

            return $b['total_pence']
                <=> $a['total_pence'];
        }
    );

    return $groups;
}
/**
 * Render the public allocation destination breakdown.
 */
function plot31a_render_public_expense_destinations(
    $records,
    $feature_page_url = '',
    $crop_page_url = ''
) {

    $groups = plot31a_public_expense_destinations(
        $records
    );

    $total = 0;
    $estimated = 0;
    $provisional = 0;

    foreach ( $groups as $group ) {

        $total += $group['total_pence'];

        $estimated += $group['estimated_pence'];

        $provisional += $group['unreconciled_pence'];
    }

    ?>

    <section class="plot31a-public-expense-destinations"
             style="margin-top:40px;">

        <h2>Where expenditure has been allocated</h2>

        <?php if ( empty( $groups ) ) : ?>

            <p>No allocated expenditure recorded yet.</p>

        <?php else : ?>

            <div style="border:1px solid #ddd;
                        border-radius:10px;
                        padding:20px;">

                <div style="display:flex;
                            justify-content:space-between;
                            align-items:center;
                            flex-wrap:wrap;
                            gap:10px;
                            margin-bottom:24px;">

                    <span>
                        Total allocated expenditure shown
                    </span>

                    <strong style="font-size:26px;">

                        <?php echo esc_html(
                            '£' .
                            plot31a_expense_display_amount(
                                $total
                            )
                        ); ?>

                    </strong>

                </div>

                <?php foreach ( $groups as $group ) :

                    $percentage = $total > 0
                        ? 100 *
                            $group['total_pence'] / $total
                        : 0;

                    ?>

                    <div style="margin-bottom:24px;">

                        <div style="display:flex;
                                    justify-content:space-between;
                                    flex-wrap:wrap;
                                    gap:8px;
                                    margin-bottom:6px;">

                            <strong>

                                <?php echo esc_html(
                                    $group['label']
                                ); ?>

                            </strong>

                            <span>

                                <?php echo esc_html(
                                    '£' .
                                    plot31a_expense_display_amount(
                                        $group['total_pence']
                                    )
                                ); ?>

                            </span>

                        </div>

                        <div aria-hidden="true"
                             style="height:18px;
                                    background:#eeeeee;
                                    border-radius:4px;
                                    overflow:hidden;">

                            <div style="height:100%;
                                        background:#88ad72;
                                        width:<?php
                                            echo esc_attr(
                                                max(
                                                    0,
                                                    min(
                                                        100,
                                                        $percentage
                                                    )
                                                )
                                            );
                                        ?>%;">

                            </div>

                        </div>

                        <?php if (
                            ! empty( $group['details'] )
                        ) : ?>

                            <details style="margin-top:8px;">

                                <summary style="cursor:pointer;
                                                font-size:0.85em;">

                                    View breakdown

                                </summary>

                                <table class="plot31a-table plot31a-table--data" style="width:100%;
                                              border-collapse:collapse;
                                              margin-top:10px;
                                              font-size:0.9em;">

                                    <tbody>

                                        <?php foreach (
                                            $group['details']
                                            as $item
                                        ) : ?>

                                            <tr style="border-bottom:1px solid #eee;">

                                                <td style="padding:8px;">

                                                    <?php

                                                    $link = '';

                                                    if (
                                                        'feature' === $item['type'] &&
                                                        $feature_page_url
                                                    ) {

                                                        $link = plot31a_seo_detail_url( 'feature', $item['target_id'], $feature_page_url );

                                                    } elseif (
                                                        'crop_season' === $item['type'] &&
                                                        $crop_page_url
                                                    ) {

                                                        $link = plot31a_seo_detail_url( 'crop', $item['target_id'], $crop_page_url );
                                                    }

                                                    ?>

                                                    <?php if ( $link ) : ?>

                                                        <a href="<?php
                                                            echo esc_url(
                                                                $link
                                                            );
                                                        ?>">

                                                            <?php echo esc_html(
                                                                $item['label']
                                                            ); ?>

                                                        </a>

                                                    <?php else : ?>

                                                        <?php echo esc_html(
                                                            $item['label']
                                                        ); ?>

                                                    <?php endif; ?>

                                                </td>

                                                <td style="padding:8px;">

                                                    <?php echo esc_html(
                                                        '£' .
                                                        plot31a_expense_display_amount(
                                                            $item['amount_pence']
                                                        )
                                                    ); ?>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </details>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ( $estimated > 0 ) : ?>

                <p style="font-size:0.85em;">

                    Includes estimated allocations of

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $estimated
                        )
                    ); ?>.

                </p>

            <?php endif; ?>

            <?php if ( $provisional > 0 ) : ?>

                <p style="font-size:0.85em;">

                    Includes provisional allocations of

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $provisional
                        )
                    ); ?>.

                </p>

            <?php endif; ?>

            <p style="font-size:0.85em;">

                Allocated expenditure is part of overall
                expenditure, not an additional cost.
                Estimated and provisional amounts are already
                included in the total and may overlap.

            </p>

            <p style="font-size:0.85em;">

                The total shown may differ from overall
                expenditure because some costs have not
                been allocated or are not included in this
                public breakdown.

            </p>

        <?php endif; ?>

    </section>

    <?php
}
/**
 * Render public crop performance comparisons.
 */
function plot31a_render_public_expense_crop_comparison(
    $crop_page_url = ''
) {

    $records =
        plot31a_public_crop_performance_summaries();

    $seasons = array();

    foreach ( $records as $record ) {

        if ( '' !== (string) $record['season'] ) {

            $seasons[ $record['season'] ] =
                $record['season'];
        }
    }

    krsort( $seasons, SORT_NUMERIC );

    $seasons = array(
        '' => 'All seasons',
    ) + $seasons;

    $season_filter =
        isset( $_GET['plot31a_expense_season'] ) &&
        is_string( $_GET['plot31a_expense_season'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['plot31a_expense_season']
                )
            )
            : '';

    if ( ! isset( $seasons[$season_filter] ) ) {

        $season_filter = '';
    }

    if ( '' !== $season_filter ) {

        $records = array_values(
            array_filter(
                $records,
                function ( $record ) use (
                    $season_filter
                ) {

                    return (string) $record['season']
                        === $season_filter;
                }
            )
        );
    }

    $columns = array(
        'total_pence'       => 'Direct cost',
        'harvest_count'     => 'Harvests',
        'weight_g'          => 'Recorded weight',
        'recorded_quantity' => 'Recorded quantity',
        'cost_per_kg'       => 'Direct cost/kg',
        'cost_per_unit'     => 'Direct cost/unit',
    );

    ?>

    <section class="plot31a-public-crop-comparison"
             style="margin-top:40px;">

        <h2>What does my produce cost to grow?</h2>

        <p>
            Direct crop expenditure and recorded harvests,
            grouped by growing season.
        </p>

        <nav aria-label="Crop growing season"
             style="display:flex;
                    flex-wrap:wrap;
                    gap:8px;
                    margin:20px 0;">

            <?php foreach (
                $seasons as $key => $label
            ) :

                $selected =
                    (string) $key === $season_filter;

                $url = '' === $key
                    ? remove_query_arg(
                        'plot31a_expense_season'
                    )
                    : add_query_arg(
                        'plot31a_expense_season',
                        $key
                    );

                ?>

                <a href="<?php echo esc_url( $url ); ?>"

                   <?php if ( $selected ) : ?>
                       aria-current="page"
                   <?php endif; ?>

                   style="display:inline-block;
                          padding:8px 18px;
                          border:1px solid #526849;
                          border-radius:6px;
                          text-decoration:none;
                          background:<?php echo $selected
                              ? '#526849'
                              : '#f3f1e9';
                          ?>;
                          color:<?php echo $selected
                              ? '#ffffff'
                              : '#263124';
                          ?>;">

                    <?php echo esc_html(
                        $label
                    ); ?>

                </a>

            <?php endforeach; ?>

        </nav>

        <?php if ( empty( $records ) ) : ?>

            <p>No crop expenditure or harvests recorded yet.</p>

        <?php else : ?>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data" style="width:100%;
                              min-width:1000px;
                              table-layout:fixed;
                              border-collapse:collapse;
                              text-align:left;">

                    <thead>

                        <tr style="border-bottom:1px solid #ddd;">

                            <th scope="col"
                                style="width:20%;
                                       text-align:left;
                                       padding:8px;">

                                Crop / season

                            </th>

                            <?php foreach (
                                $columns as $label
                            ) : ?>

                                <th scope="col"
                                    style="text-align:left;
                                           padding:8px;">

                                    <?php echo esc_html(
                                        $label
                                    ); ?>

                                </th>

                            <?php endforeach; ?>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ( $records as $record ) :

                            $crop = plot31a_public_growing_record(
                                $record['crop_id'],
                                'plot31a_crop'
                            );

                            if ( ! $crop ) {
                                continue;
                            }

                            ?>

                            <tr style="border-bottom:1px solid #eee;">

                                <td style="padding:8px;
                                           vertical-align:top;">

                                    <strong>

                                        <?php
                                        plot31a_render_public_crop_link(
                                            $crop->ID,
                                            $crop->post_title,
                                            $crop_page_url
                                        );
                                        ?>

                                    </strong>

                                    <div style="font-size:0.85em;">

                                        <?php echo esc_html(
                                            $record['season']
                                                ?: 'Unknown season'
                                        ); ?>

                                    </div>

                                </td>

                                <?php foreach (
                                    $columns as $key => $label
                                ) :

                                    if ( 'cost_per_kg' === $key ) {

                                        $value =
                                            plot31a_public_crop_cost_rate(
                                                $record,
                                                'kg'
                                            );

                                    } elseif (
                                        'cost_per_unit' === $key
                                    ) {

                                        $value =
                                            plot31a_public_crop_cost_rate(
                                                $record,
                                                'unit'
                                            );

                                    } else {

                                        $value =
                                            plot31a_crop_performance_value(
                                                $record,
                                                $key
                                            );
                                    }

                                    ?>

                                    <td style="padding:8px;
                                               vertical-align:top;">

                                        <?php echo esc_html(
                                            $value
                                        ); ?>

                                        <?php if (
                                            'total_pence' === $key &&
                                            (
                                                $record['estimated_pence'] > 0 ||
                                                $record['unreconciled_pence'] > 0
                                            )
                                        ) : ?>

                                            <div style="font-size:0.75em;">
                                                Includes estimated
                                                or provisional costs
                                            </div>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p style="font-size:0.85em;">

                Direct growing costs exclude infrastructure,
                shared supplies and general plot expenditure.
                Figures represent recorded costs and harvests
                to date.

            </p>

            <p style="font-size:0.85em;">

                This comparison uses growing seasons,
                independently of the purchase calendar
                year selected above.

            </p>

        <?php endif; ?>

    </section>

    <?php
}

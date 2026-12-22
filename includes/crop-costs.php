<?php
/**
 * Plot31a - Crop Costs by Growing Season.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrieve direct crop expenditure by growing season.
 */
function plot31a_get_crop_cost_summaries(
    $purchases = null
) {

    if ( null === $purchases ) {

        $purchases =
            plot31a_expense_get_purchase_records();
    }

    $summary = array();

    foreach ( $purchases as $purchase ) {

        $items = get_post_meta(
            $purchase['purchase_id'],
            '_plot31a_purchase_items',
            true
        );

        if ( ! is_array( $items ) ) {
            continue;
        }

        foreach ( $items as $item ) {

            foreach (
                $item['allocations'] ?? array()
                as $allocation
            ) {

                if (
                    'crop_season' !==
                    ( $allocation['type'] ?? '' )
                ) {
                    continue;
                }

                $crop_id = absint(
                    $allocation['target_id'] ?? 0
                );

                $season =
                    $allocation['season'] ?? '';

                /**
                 * Group by crop and growing season.
                 */
                $key = $crop_id . ':' . $season;

                if ( ! isset( $summary[ $key ] ) ) {

                    $summary[ $key ] = array(
                        'crop_id' => $crop_id,
                        'season' => $season,
                        'label' =>
                            plot31a_allocation_destination_label(
                                $allocation
                            ),
                        'seed_pence' => 0,
                        'other_pence' => 0,
                        'total_pence' => 0,
                        'estimated_pence' => 0,
                        'unreconciled_pence' => 0,
                    );
                }

                $amount = (int)
                    $allocation['amount_pence'];

                $summary[ $key ]['total_pence'] +=
                    $amount;

                if (
                    'seeds_plants' ===
                    ( $item['category'] ?? '' )
                ) {

                    $summary[ $key ]['seed_pence'] +=
                        $amount;

                } else {

                    $summary[ $key ]['other_pence'] +=
                        $amount;
                }

                if (
                    'estimated' ===
                    ( $allocation['basis'] ?? '' )
                ) {

                    $summary[ $key ]['estimated_pence'] +=
                        $amount;
                }

                if (
                    'reconciled' !==
                    $purchase['reconciliation']['status']
                ) {

                    $summary[ $key ]['unreconciled_pence'] +=
                        $amount;
                }
            }
        }
    }

    /**
     * Sort by growing season and crop name.
     */
    uasort(
        $summary,
        function ( $a, $b ) {

            $comparison =
                (int) $b['season']
                <=> (int) $a['season'];

            if ( 0 !== $comparison ) {
                return $comparison;
            }

            return strnatcasecmp(
                $a['label'],
                $b['label']
            );
        }
    );

    return $summary;
}

/**
 * Register the Crop Costs administration page.
 */
add_action(
    'admin_menu',
    'plot31a_register_crop_costs_menu',
    30
);

function plot31a_register_crop_costs_menu() {

    add_submenu_page(
        'plot31a-dashboard',
        'Crop Costs',
        'Crop Costs',
        'manage_options',
        'plot31a-crop-costs',
        'plot31a_render_crop_costs'
    );
}
/**
 * Render the Crop Costs reporting page.
 */
function plot31a_render_crop_costs() {

    if ( ! current_user_can( 'manage_options' ) ) {

        wp_die( 'Access denied.' );
    }

    $records = plot31a_get_crop_performance_summaries();

    $filter_data = plot31a_filter_crop_cost_records(
        $records
    );
    
    $records = $filter_data['records'];
    $options = $filter_data['options'];
    $filters = $filter_data['filters'];
    
    $totals = array(
        'seed_pence' => 0,
        'other_pence' => 0,
        'total_pence' => 0,
        'estimated_pence' => 0,
        'unreconciled_pence' => 0,
        'harvest_count' => 0,
        'weight_g' => 0,
        'weighed' => 0,
    );

    foreach ( $records as $record ) {

        foreach ( $totals as $key => $value ) {

            $totals[ $key ] += $record[ $key ];
        }
    }

    $columns = array(
        'seed_pence' => 'Seeds and plants',
        'other_pence' => 'Other direct costs',
        'total_pence' => 'Total direct cost',
        'estimated_pence' => 'Estimated portion',
        'unreconciled_pence' => 'Provisional portion',
        'harvest_count' => 'Harvests',
        'weight_g' => 'Recorded yield',
        'recorded_quantity' => 'Recorded quantity',
        'cost_per_kg' => 'Direct cost/kg',
        'cost_per_unit' => 'Direct cost/unit',
    );

    ?>

    <div class="wrap">

        <h1>Plot31a - Crop Costs</h1>

        <p>
            Direct expenditure allocated to crops
            and their intended growing seasons.
        </p>

        <p>
            Purchase dates do not determine the
            growing season. Shared supplies and
            general plot expenditure are excluded.
        </p>

        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>"
              style="display:flex;
                     flex-wrap:wrap;
                     align-items:flex-end;
                     gap:12px;
                     margin:20px 0;">

            <input type="hidden"
                   name="page"
                   value="plot31a-crop-costs">

            <?php

            $labels = array(
                'season' => 'Growing season',
                'crop_id' => 'Crop type',
            );

            foreach ( $labels as $key => $label ) :

                ?>

                <div>

                    <label for="<?php echo esc_attr(
                        'crop_cost_' . $key
                    ); ?>">

                        <strong>

                            <?php echo esc_html(
                                $label
                            ); ?>

                        </strong>

                    </label>

                    <br>

                    <select
                        id="<?php echo esc_attr(
                            'crop_cost_' . $key
                        ); ?>"
                        name="<?php echo esc_attr(
                            'crop_cost_' . $key
                        ); ?>">

                        <option value="">All</option>

                        <?php foreach (
                            $options[ $key ]
                            as $value => $option_label
                        ) : ?>

                            <option
                                value="<?php echo esc_attr(
                                    $value
                                ); ?>"
                                <?php selected(
                                    $filters[ $key ],
                                    (string) $value
                                ); ?>>

                                <?php echo esc_html(
                                    $option_label
                                ); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php endforeach; ?>

            <button type="submit"
                    class="button button-primary">

                Apply filters

            </button>

            <a class="button"
               href="<?php echo esc_url(
                   admin_url(
                       'admin.php?page=plot31a-crop-costs'
                   )
               ); ?>">

                Reset filters

            </a>

        </form>
        
        <?php if ( empty( $records ) ) : ?>
        
            <p>No crop expenditure or harvests match the selected filters.</p>
        
            </div>
        
            <?php return; ?>
        
        <?php endif; ?>

        <div style="overflow-x:auto;">

            <table class="plot31a-table plot31a-table--data widefat striped">

                <thead>

                    <tr>

                        <th scope="col">
                            Crop / growing season
                        </th>

                        <?php foreach (
                            $columns as $label
                        ) : ?>

                            <th scope="col">

                                <?php echo esc_html(
                                    $label
                                ); ?>

                            </th>

                        <?php endforeach; ?>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $records as $record
                    ) : ?>

                        <tr>

<td>
    <strong>

        <?php if (
            'plot31a_crop' === get_post_type( $record['crop_id'] ) &&
            'publish' === get_post_status( $record['crop_id'] )
        ) : ?>

            <a href="<?php echo esc_url(
                plot31a_crop_overview_url(
                    $record['crop_id'],
                    $record['season']
                )
            ); ?>">

                <?php echo esc_html(
                    $record['label']
                ); ?>

            </a>

        <?php else : ?>

            <?php echo esc_html(
                $record['label']
            ); ?>

        <?php endif; ?>

    </strong>
</td>

                            <?php foreach (
                                $columns as $key => $label
                            ) : ?>

                                <td>

                                <?php echo esc_html(
                                    plot31a_crop_performance_value(
                                        $record,
                                        $key
                                    )
                                ); ?>

                                </td>

                            <?php endforeach; ?>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

                <tfoot>

                    <tr>

                        <th>Total for selected records</th>>

                        <?php foreach (
                            $columns as $key => $label
                        ) : ?>

                            <th>

                                <?php echo esc_html(
                                    plot31a_crop_performance_value(
                                        $totals,
                                        $key
                                    )
                                ); ?>

                            </th>

                        <?php endforeach; ?>

                    </tr>

                </tfoot>

            </table>

        </div>

        <?php plot31a_render_crop_location_productivity(
            $records
        ); ?>

        <p class="description">
            Estimated and provisional portions
            are included within the total direct cost.
            They must not be added again.
            Provisional costs originate from
            unreconciled purchases.
        </p>

        <p class="description">
            Direct cost rates are calculated using recorded
            crop expenditure and recorded harvest measurements
            for the selected growing season, to date.
            Figures with incomplete measurements or
            provisional costs are indicative only.
            Shared supplies, feature construction expenditure
            and unallocated expenses are excluded.
        </p>

    </div>

    <?php
}
/**
 * Build and apply filters to crop costing records.
 */
function plot31a_filter_crop_cost_records( $records ) {

    $options = array(
        'season' => array(),
        'crop_id' => array(),
    );

    foreach ( $records as $record ) {

        $season = '' !== (string) $record['season']
            ? (string) $record['season']
            : 'unknown';

        $options['season'][ $season ] =
            'unknown' === $season
                ? 'Unknown season'
                : $season;

        $crop_id = absint( $record['crop_id'] );

        $crop = $crop_id
            ? get_post( $crop_id )
            : null;

        $options['crop_id'][ $crop_id ] =
            $crop && 'plot31a_crop' === $crop->post_type
                ? $crop->post_title
                : 'Unavailable crop (ID: ' .
                    $crop_id . ')';
    }

    krsort( $options['season'], SORT_NUMERIC );

    natcasesort( $options['crop_id'] );

    $filters = array();

    foreach ( $options as $key => $choices ) {

        $parameter = 'crop_cost_' . $key;

        $value =
            isset( $_GET[ $parameter ] ) &&
            is_string( $_GET[ $parameter ] )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET[ $parameter ]
                    )
                  )
                : '';

        $filters[ $key ] =
            array_key_exists( $value, $choices )
                ? $value
                : '';
    }

    $records = array_filter(
        $records,
        function ( $record ) use ( $filters ) {

            $season =
                '' !== (string) $record['season']
                    ? (string) $record['season']
                    : 'unknown';

            if (
                '' !== $filters['season'] &&
                $season !== $filters['season']
            ) {
                return false;
            }

            if (
                '' !== $filters['crop_id'] &&
                (string) $record['crop_id']
                    !== $filters['crop_id']
            ) {
                return false;
            }

            return true;
        }
    );

    return array(
        'records' => $records,
        'options' => $options,
        'filters' => $filters,
    );
}
/**
 * Default statistics for crop harvest reporting.
 */
function plot31a_crop_yield_defaults() {

    return array(
        'harvest_count' => 0,
        'weight_g' => 0,
        'weighed' => 0,
        'quantity_recorded' => 0,
        'quantities' => array(),
        'quantity_counts' => array(),
    );
}

/**
 * Add a harvest to a crop or location summary.
 */
function plot31a_crop_add_harvest(
    &$summary,
    $harvest
) {

    $summary['harvest_count']++;

    if ( null !== $harvest['weight_g'] ) {

        $summary['weight_g'] +=
            $harvest['weight_g'];

        $summary['weighed']++;
    }

    if ( null !== $harvest['quantity'] ) {

        $unit = $harvest['unit'];

        if ( ! isset(
            $summary['quantities'][ $unit ]
        ) ) {

            $summary['quantities'][ $unit ] = 0;

            $summary['quantity_counts'][ $unit ] = 0;
        }

        $summary['quantities'][ $unit ] +=
            $harvest['quantity'];

        $summary['quantity_counts'][ $unit ]++;

        $summary['quantity_recorded']++;
    }
}

/**
 * Combine crop expenditure with validated harvests.
 */
function plot31a_get_crop_performance_summaries(
    $purchases = null,
    $harvests = null
) {

    $summary = plot31a_get_crop_cost_summaries(
        $purchases
    );

    /**
     * Prepare existing expenditure records.
     */
    foreach ( $summary as $key => $record ) {

        $summary[ $key ] = array_merge(
            $record,
            plot31a_crop_yield_defaults(),
            array(
                'cost_recorded' => true,
                'locations' => array(),
            )
        );
    }

    if ( null === $harvests ) {

        $data = plot31a_harvest_get_records();

        $harvests = $data['records'];
    }

    foreach ( $harvests as $harvest ) {

        $crop_id = absint(
            $harvest['crop_id']
        );

        $season = (string) $harvest['season'];

        $key = $crop_id . ':' . $season;

        /**
         * Include crops with harvests but no expenditure.
         */
        if ( ! isset( $summary[ $key ] ) ) {

            $summary[ $key ] = array_merge(

                array(
                    'crop_id' => $crop_id,
                    'season' => $season,
                    'label' =>
                        plot31a_allocation_destination_label(
                            array(
                                'type' => 'crop_season',
                                'target_id' => $crop_id,
                                'season' => $season,
                            )
                        ),

                    'seed_pence' => 0,
                    'other_pence' => 0,
                    'total_pence' => 0,
                    'estimated_pence' => 0,
                    'unreconciled_pence' => 0,
                    'cost_recorded' => false,
                    'locations' => array(),
                ),

                plot31a_crop_yield_defaults()
            );
        }

        /**
         * Add to overall crop productivity.
         */
        plot31a_crop_add_harvest(
            $summary[ $key ],
            $harvest
        );

        /**
         * Preserve productivity by growing location.
         */
        $location_id = absint(
            $harvest['location_id']
        );

        if ( ! isset(
            $summary[ $key ]['locations'][ $location_id ]
        ) ) {

            $summary[ $key ]['locations'][ $location_id ] =
                array_merge(
                    plot31a_crop_yield_defaults(),
                    array(
                        'location_id' => $location_id,
                        'location_name' => $location_id
                            ? get_the_title( $location_id )
                            : 'Unknown location',
                    )
                );
        }

        plot31a_crop_add_harvest(
            $summary[ $key ]['locations'][ $location_id ],
            $harvest
        );
    }

    /**
     * Sort by growing season and crop name.
     */
    uasort(
        $summary,
        function ( $a, $b ) {

            $comparison =
                (int) $b['season']
                <=> (int) $a['season'];

            if ( 0 !== $comparison ) {
                return $comparison;
            }

            return strnatcasecmp(
                $a['label'],
                $b['label']
            );
        }
    );

    return $summary;
}
/**
 * Format crop performance report values.
 */
function plot31a_crop_performance_value(
    $record,
    $key
) {

    /**
     * Format individual quantities and cost rates.
     */
    if ( in_array(
        $key,
        array(
            'recorded_quantity',
            'cost_per_kg',
            'cost_per_unit'
        ),
        true
    ) ) {

        /**
         * Do not calculate combined rates or quantities
         * across the entire report.
         */
        if ( ! array_key_exists(
            'cost_recorded',
            $record
        ) ) {

            return '—';
        }

        if ( 'recorded_quantity' === $key ) {

            return plot31a_crop_recorded_quantity_display(
                $record
            );
        }

        return plot31a_crop_cost_rate_display(
            $record,
            'cost_per_kg' === $key
                ? 'kg'
                : 'unit'
        );
    }
    
    if ( 'harvest_count' === $key ) {

        return (string) $record['harvest_count'];
    }

    if ( 'weight_g' === $key ) {

        if ( empty( $record['weighed'] ) ) {

            return 'Not recorded';
        }

        return number_format_i18n(
            $record['weight_g'] / 1000,
            3
        ) . ' kg';
    }

    if (
        isset( $record['cost_recorded'] ) &&
        ! $record['cost_recorded']
    ) {

        return 'Not recorded';
    }

    return '£' .
        plot31a_expense_display_amount(
            $record[ $key ]
        );
}
/**
 * Calculate direct crop cost per kilogram or unit.
 */
function plot31a_crop_cost_rate_display(
    $record,
    $basis
) {

    if ( empty( $record['cost_recorded'] ) ) {

        return 'Not recorded';
    }

    $cost_pence = $record['total_pence'];

    $notes = array();

    if (
        $record['estimated_pence'] > 0 ||
        $record['unreconciled_pence'] > 0
    ) {

        $notes[] = 'provisional cost';
    }

    if ( 'kg' === $basis ) {

        if ( $record['weight_g'] <= 0 ) {

            return 'No recorded weight';
        }

        $cost_per_kg =
            ( $cost_pence / 100 ) /
            ( $record['weight_g'] / 1000 );

        $result = '£' .
            number_format(
                $cost_per_kg,
                2,
                '.',
                ','
            ) . '/kg';

        if (
            $record['weighed'] <
            $record['harvest_count']
        ) {

            $notes[] = 'partial weight';
        }

    } elseif ( 'unit' === $basis ) {

        $quantities =
            $record['quantities'] ?? array();

        if ( empty( $quantities ) ) {

            return 'No recorded quantity';
        }

        if ( count( $quantities ) !== 1 ) {

            return 'Mixed quantity units';
        }

        $unit = array_key_first( $quantities );

        $quantity = $quantities[ $unit ];

        $unit_labels = array(
            'items' => 'item',
            'heads' => 'head',
            'bulbs' => 'bulb',
            'roots' => 'root',
            'pods' => 'pod',
            'bunches' => 'bunch',
            'cobs' => 'cob',
            'stems' => 'stem',
        );

        if (
            ! isset( $unit_labels[ $unit ] ) ||
            $quantity <= 0
        ) {

            return 'Unit unspecified';
        }

        $cost_per_unit =
            $cost_pence / $quantity;

        if ( $cost_per_unit < 100 ) {

            $result = number_format_i18n(
                $cost_per_unit,
                2
            ) . 'p/' . $unit_labels[ $unit ];

        } else {

            $result = '£' .
                number_format(
                    $cost_per_unit / 100,
                    2,
                    '.',
                    ','
                ) . '/' . $unit_labels[ $unit ];
        }

        if (
            $record['quantity_recorded'] <
            $record['harvest_count']
        ) {

            $notes[] = 'partial quantity';
        }

    } else {

        return 'Not applicable';
    }

    if ( ! empty( $notes ) ) {

        $result .= ' (' .
            implode( '; ', $notes ) . ')';
    }

    return $result;
}
/**
 * Display recorded harvest quantities by unit.
 */
function plot31a_crop_recorded_quantity_display(
    $record
) {

    $quantities =
        $record['quantities'] ?? array();

    if ( empty( $quantities ) ) {

        return 'Not recorded';
    }

    $units = plot31a_harvest_units();

    $parts = array();

    foreach ( $quantities as $unit => $quantity ) {

        $parts[] =
            number_format_i18n( $quantity ) .
            ' ' .
            ( $units[ $unit ] ?? 'Unknown unit' );
    }

    return implode( '; ', $parts );
}
/**
 * Display crop productivity by growing location.
 */
function plot31a_render_crop_location_productivity(
    $records
) {

    ?>

    <h2>Crop productivity by growing location</h2>

    <p>
        Validated harvests grouped by crop,
        growing season and harvest location.
    </p>

    <?php

    $has_locations = false;

    foreach ( $records as $record ) {

        if ( empty( $record['locations'] ) ) {
            continue;
        }

        $has_locations = true;

        $locations = $record['locations'];

        uasort(
            $locations,
            function ( $a, $b ) {

                return strnatcasecmp(
                    $a['location_name'],
                    $b['location_name']
                );
            }
        );

        ?>

        <details style="background:#fff;
                        border:1px solid #ccd0d4;
                        padding:16px;
                        margin:12px 0;"
                 <?php if ( count( $records ) === 1 ) {
                     echo 'open';
                 } ?>>

            <summary style="cursor:pointer;
                            font-size:16px;
                            font-weight:bold;">

                <?php echo esc_html(
                    $record['label']
                ); ?>

                —

                <?php echo esc_html(
                    count( $locations )
                ); ?>

                harvest location(s)

            </summary>

            <p>

                Overall crop yield:

                <strong>

                    <?php echo esc_html(
                        plot31a_crop_performance_value(
                            $record,
                            'weight_g'
                        )
                    ); ?>

                </strong>

            </p>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data widefat striped">

                    <thead>

                        <tr>
                            <th scope="col">
                                Growing location
                            </th>
                            <th scope="col">
                                Harvest events
                            </th>
                            <th scope="col">
                                Recorded weight
                            </th>
                            <th scope="col">
                                Recorded quantity
                            </th>
                            <th scope="col">
                                Weighed harvests
                            </th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $locations as $location
                        ) : ?>

                            <tr>

                                <td>

                                    <?php if (
                                        'plot31a_feature' ===
                                            get_post_type(
                                                $location['location_id']
                                            ) &&
                                        'publish' ===
                                            get_post_status(
                                                $location['location_id']
                                            )
                                    ) : ?>

                                        <a href="<?php
                                            echo esc_url(
                                                plot31a_feature_overview_url(
                                                    $location['location_id']
                                                )
                                            );
                                        ?>">

                                            <?php echo esc_html(
                                                $location['location_name']
                                            ); ?>

                                        </a>

                                    <?php else : ?>

                                        <?php echo esc_html(
                                            $location['location_name']
                                            ?: 'Unavailable location'
                                        ); ?>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $location['harvest_count']
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        plot31a_crop_performance_value(
                                            $location,
                                            'weight_g'
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        plot31a_crop_recorded_quantity_display(
                                            $location
                                        )
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $location['weighed'] .
                                        ' of ' .
                                        $location['harvest_count']
                                    ); ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <tr>

                            <th>Total crop yield</th>

                            <th>

                                <?php echo esc_html(
                                    $record['harvest_count']
                                ); ?>

                            </th>

                            <th>

                                <?php echo esc_html(
                                    plot31a_crop_performance_value(
                                        $record,
                                        'weight_g'
                                    )
                                ); ?>

                            </th>

                            <th>

                                <?php echo esc_html(
                                    plot31a_crop_recorded_quantity_display(
                                        $record
                                    )
                                ); ?>

                            </th>

                            <th>

                                <?php echo esc_html(
                                    $record['weighed'] .
                                    ' of ' .
                                    $record['harvest_count']
                                ); ?>

                            </th>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </details>

        <?php
    }

    if ( ! $has_locations ) {

        echo '<p>No recorded harvest locations match the selected filters.</p>';
    }
}

<?php
/**
 * Plot31a - Crop Costs by Growing Season.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrieve direct crop expenditure by growing season.
 */
function plot31a_get_crop_cost_summaries() {

    $purchases =
        plot31a_expense_get_purchase_records();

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

    $records = plot31a_get_crop_cost_summaries();

    $totals = array(
        'seed_pence' => 0,
        'other_pence' => 0,
        'total_pence' => 0,
        'estimated_pence' => 0,
        'unreconciled_pence' => 0,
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

        <?php if ( empty( $records ) ) : ?>

            <p>No direct crop expenditure recorded yet.</p>

            <?php return; ?>

        <?php endif; ?>

        <div style="overflow-x:auto;">

            <table class="widefat striped">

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

                                    <?php echo esc_html(
                                        $record['label']
                                    ); ?>

                                </strong>

                            </td>

                            <?php foreach (
                                $columns as $key => $label
                            ) : ?>

                                <td>

                                    <?php echo esc_html(
                                        '£' .
                                        plot31a_expense_pence_to_amount(
                                            $record[ $key ]
                                        )
                                    ); ?>

                                </td>

                            <?php endforeach; ?>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

                <tfoot>

                    <tr>

                        <th>Total across all seasons</th>

                        <?php foreach (
                            $columns as $key => $label
                        ) : ?>

                            <th>

                                <?php echo esc_html(
                                    '£' .
                                    plot31a_expense_pence_to_amount(
                                        $totals[ $key ]
                                    )
                                ); ?>

                            </th>

                        <?php endforeach; ?>

                    </tr>

                </tfoot>

            </table>

        </div>

        <p class="description">
            Estimated and provisional portions
            are included within the total direct cost.
            They must not be added again.
            Provisional costs originate from
            unreconciled purchases.
        </p>

    </div>

    <?php
}

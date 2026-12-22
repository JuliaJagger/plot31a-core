<?php
/**
 * Plot31a - Expenses Reporting.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrieve published purchase records for reporting.
 */
function plot31a_expense_get_purchase_records() {

    $purchases = get_posts( array(
        'post_type' => 'plot31a_purchase',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ) );

    $records = array();

    foreach ( $purchases as $purchase ) {

        $records[] = array(

            'purchase_id' => $purchase->ID,

            'title' => $purchase->post_title,

            'date' => get_post_meta(
                $purchase->ID,
                '_plot31a_purchase_date',
                true
            ),

            'supplier' => get_post_meta(
                $purchase->ID,
                '_plot31a_purchase_supplier',
                true
            ),

            'reconciliation' =>
                plot31a_purchase_reconciliation(
                    $purchase->ID
                ),

            'allocation' =>
                plot31a_purchase_allocation_summary(
                    $purchase->ID
                ),
        );
    }

    usort(
        $records,
        function ( $a, $b ) {

            return strcmp(
                $b['date'],
                $a['date']
            );
        }
    );

    return $records;
}

/**
 * Calculate headline expenditure statistics.
 */
function plot31a_expense_report_totals( $records ) {

    $summary = array(
        'purchase_count' => count( $records ),
        'total_pence' => 0,
        'known_totals' => 0,
        'reconciled_pence' => 0,
        'unreconciled_pence' => 0,
        'reconciled_count' => 0,
        'unknown_totals' => 0,
        'review_count' => 0,
    );

    foreach ( $records as $record ) {

        $data = $record['reconciliation'];

        $total = $data['purchase_total'];

        if ( null === $total ) {

            $summary['unknown_totals']++;
            $summary['review_count']++;

            continue;
        }

        $summary['total_pence'] += $total;
        $summary['known_totals']++;

        if ( 'reconciled' === $data['status'] ) {

            $summary['reconciled_pence'] += $total;
            $summary['reconciled_count']++;

        } else {

            $summary['unreconciled_pence'] += $total;
            $summary['review_count']++;
        }
    }

    return $summary;
}

/**
 * Register the Expenses Dashboard.
 */
add_action(
    'admin_menu',
    'plot31a_register_expenses_dashboard',
    30
);

function plot31a_register_expenses_dashboard() {

    add_submenu_page(
        'plot31a-dashboard',
        'Expenses Dashboard',
        'Expenses Dashboard',
        'manage_options',
        'plot31a-expenses-dashboard',
        'plot31a_render_expenses_dashboard'
    );
}
/**
 * Render the Expenses Dashboard.
 */
function plot31a_render_expenses_dashboard() {

    if ( ! current_user_can( 'manage_options' ) ) {

        wp_die( 'Access denied.' );
    }

    $records = plot31a_expense_get_purchase_records();

    /**
     * Build available reporting filters.
     */
    $filter_options = array(
        'year' => array(),
        'supplier' => array(),
    );

    foreach ( $records as $index => $record ) {

        $year = 'unknown';

        if (
            '' !== $record['date'] &&
            plot31a_event_valid_date( $record['date'] )
        ) {

            $year = substr(
                $record['date'],
                0,
                4
            );
        }

        $supplier = '' !== $record['supplier']
            ? 'supplier:' . $record['supplier']
            : 'unknown';

        $records[ $index ]['filter_year'] = $year;

        $records[ $index ]['filter_supplier'] =
            $supplier;

        $filter_options['year'][ $year ] =
            'unknown' === $year
                ? 'Unknown purchase year'
                : $year;

        $filter_options['supplier'][ $supplier ] =
            'unknown' === $supplier
                ? 'Unknown supplier'
                : $record['supplier'];
    }

    krsort(
        $filter_options['year'],
        SORT_NUMERIC
    );

    natcasesort(
        $filter_options['supplier']
    );

    /**
     * Validate selected filters.
     */
    $filters = array();

    foreach ( $filter_options as $key => $options ) {

        $parameter = 'expense_' . $key;

        $value =
            isset( $_GET[ $parameter ] ) &&
            is_string( $_GET[ $parameter ] )
                ? sanitize_text_field(
                    wp_unslash( $_GET[ $parameter ] )
                  )
                : '';

        $filters[ $key ] =
            array_key_exists( $value, $options )
                ? $value
                : '';
    }

    /**
     * Apply the selected filters.
     */
    $records = array_values(
        array_filter(
            $records,
            function ( $record ) use ( $filters ) {

                foreach ( $filters as $key => $value ) {

                    if (
                        '' !== $value &&
                        (string) $record[ 'filter_' . $key ]
                            !== $value
                    ) {
                        return false;
                    }
                }

                return true;
            }
        )
    );
    
    $summary = plot31a_expense_report_totals(
        $records
    );

    $statuses = plot31a_reconciliation_statuses();

    $figures = array(

        'Total recorded expenditure' =>
            $summary['known_totals']
                ? '£' .
                    plot31a_expense_display_amount(
                        $summary['total_pence']
                    )
                : 'Not recorded',

        'Reconciled expenditure' =>
            '£' .
            plot31a_expense_display_amount(
                $summary['reconciled_pence']
            ),

        'Awaiting reconciliation' =>
            '£' .
            plot31a_expense_display_amount(
                $summary['unreconciled_pence']
            ),

        'Purchases recorded' =>
            $summary['purchase_count'],
    );

    ?>

    <div class="wrap">

        <h1>Plot31a - Expenses Dashboard</h1>

        <p>
            Financial overview of recorded
            allotment expenditure.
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
                   value="plot31a-expenses-dashboard">

            <?php

            $filter_labels = array(
                'year' => 'Purchase calendar year',
                'supplier' => 'Supplier',
            );

            foreach (
                $filter_labels as $key => $label
            ) :

                ?>

                <div>

                    <label for="<?php echo esc_attr(
                        'expense_' . $key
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
                            'expense_' . $key
                        ); ?>"
                        name="<?php echo esc_attr(
                            'expense_' . $key
                        ); ?>">

                        <option value="">All</option>

                        <?php foreach (
                            $filter_options[ $key ]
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
                       'admin.php?page=plot31a-expenses-dashboard'
                   )
               ); ?>">

                Reset filters

            </a>

        </form>

        <p>

            Showing

            <?php echo esc_html( count( $records ) ); ?>

            purchase records.

        </p>
        
        <p>

            <a class="button button-primary"
               href="<?php echo esc_url(
                   admin_url(
                       'post-new.php?post_type=plot31a_purchase'
                   )
               ); ?>">

                Add Purchase

            </a>

            <a class="button"
               href="<?php echo esc_url(
                   admin_url(
                       'edit.php?post_type=plot31a_purchase'
                   )
               ); ?>">

                View Purchases

            </a>

        </p>

        <div style="display:flex;
                    flex-wrap:wrap;
                    gap:16px;
                    margin:20px 0;">

            <?php foreach (
                $figures as $label => $value
            ) : ?>

                <div style="background:#fff;
                            border:1px solid #ccd0d4;
                            padding:18px;
                            min-width:205px;">

                    <h3>

                        <?php echo esc_html(
                            $label
                        ); ?>

                    </h3>

                    <p style="font-size:26px;
                              font-weight:bold;">

                        <?php echo esc_html(
                            $value
                        ); ?>

                    </p>

                </div>

            <?php endforeach; ?>

        </div>

        <?php if ( $summary['unknown_totals'] ) : ?>

            <p style="color:#996800;">

                <?php echo esc_html(
                    $summary['unknown_totals']
                ); ?>

                purchase(s) have unknown costs and
                are excluded from expenditure totals.

            </p>

        <?php endif; ?>

        <?php plot31a_render_expense_category_report(
            $records
        ); ?>
        <?php plot31a_render_expense_destination_report(
            $records
        ); ?>
        <?php plot31a_render_expense_review_report(
            $records
        ); ?>
    
        <h2>Purchase records</h2>

        <?php if ( empty( $records ) ) : ?>

            <p>No purchases match the selected filters.</p>

        <?php else : ?>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data widefat striped">

                    <thead>

                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Purchase</th>
                            <th scope="col">Supplier</th>
                            <th scope="col">Total paid</th>
                            <th scope="col">Reconciliation</th>
                            <th scope="col">Allocated cost</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $records as $record
                        ) :

                            $data =
                                $record['reconciliation'];

                            ?>

                            <tr>

                                <td>

                                    <?php echo esc_html(
                                        plot31a_event_display_date(
                                            $record['date']
                                        ) ?: 'Unknown'
                                    ); ?>

                                </td>

                                <td>

                                    <a href="<?php
                                        echo esc_url(
                                            get_edit_post_link(
                                                $record['purchase_id']
                                            )
                                        );
                                    ?>">

                                        <?php echo esc_html(
                                            $record['title']
                                        ); ?>

                                    </a>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $record['supplier']
                                        ?: 'Not recorded'
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        null ===
                                        $data['purchase_total']
                                            ? 'Unknown'
                                            : '£' .
                                                plot31a_expense_display_amount(
                                                    $data['purchase_total']
                                                )
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $statuses[ $data['status'] ]
                                        ?? 'Unknown'
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        '£' .
                                        plot31a_expense_display_amount(
                                            $record['allocation']
                                            ['allocated']
                                        )
                                    ); ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

    <?php
}
/**
 * Aggregate reconciled expense items by category.
 */
function plot31a_expense_report_categories(
    $records
) {

    $categories = plot31a_expense_categories();

    $summary = array();

    foreach ( $records as $record ) {

        /**
         * Only include reconciled purchases.
         */
        if (
            'reconciled' !==
            $record['reconciliation']['status']
        ) {
            continue;
        }

        $items = get_post_meta(
            $record['purchase_id'],
            '_plot31a_purchase_items',
            true
        );

        if ( ! is_array( $items ) ) {
            continue;
        }

        foreach ( $items as $item ) {

            $category = $item['category']
                ?? 'unknown';

            if ( ! isset( $summary[ $category ] ) ) {

                $summary[ $category ] = array(
                    'label' =>
                        $categories[ $category ]
                        ?? 'Unknown category',
                    'total_pence' => 0,
                    'item_count' => 0,
                );
            }

            $summary[ $category ]['total_pence'] +=
                (int) $item['total_pence'];

            $summary[ $category ]['item_count']++;
        }
    }

    /**
     * Sort categories by highest expenditure first.
     */
    uasort(
        $summary,
        function ( $a, $b ) {

            $comparison =
                $b['total_pence']
                <=> $a['total_pence'];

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
 * Render expenditure by category.
 */
function plot31a_render_expense_category_report(
    $records
) {

    $categories =
        plot31a_expense_report_categories(
            $records
        );

    $total = 0;

    foreach ( $categories as $category ) {

        $total += $category['total_pence'];
    }

    ?>

    <h2>Expenditure by category</h2>

    <p>
        Includes reconciled purchases matching
        the selected reporting filters.
    </p>

    <?php if ( empty( $categories ) ) : ?>

        <p>No reconciled expense items to report.</p>

        <?php return; ?>

    <?php endif; ?>

    <div style="background:#fff;
                border:1px solid #ccd0d4;
                padding:20px;
                max-width:1100px;">

        <?php foreach (
            $categories as $category
        ) :

            $percentage = $total > 0
                ? 100 *
                    $category['total_pence'] / $total
                : 0;

            ?>

            <div style="margin-bottom:18px;">

                <div style="display:flex;
                            justify-content:space-between;
                            flex-wrap:wrap;
                            gap:8px;
                            margin-bottom:6px;">

                    <strong>

                        <?php echo esc_html(
                            $category['label']
                        ); ?>

                    </strong>

                    <span>

                        <?php echo esc_html(
                            '£' .
                            plot31a_expense_display_amount(
                                $category['total_pence']
                            )
                        ); ?>

                        <?php if ( $total > 0 ) : ?>

                            (<?php echo esc_html(
                                number_format_i18n(
                                    $percentage,
                                    1
                                )
                            ); ?>%)

                        <?php endif; ?>

                    </span>

                </div>

                <div style="background:#edf0e9;
                            height:16px;
                            border-radius:3px;
                            overflow:hidden;">

                    <div style="background:#88ad72;
                                height:16px;
                                width:<?php echo esc_attr(
                                    $percentage
                                ); ?>%;">
                    </div>

                </div>

            </div>

        <?php endforeach; ?>

        <p style="font-size:18px;
                  font-weight:bold;">

            Total:

            <?php echo esc_html(
                '£' .
                plot31a_expense_display_amount(
                    $total
                )
            ); ?>

        </p>

    </div>

    <div style="overflow-x:auto;
                margin-top:20px;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th scope="col">Category</th>
                    <th scope="col">Expense items</th>
                    <th scope="col">Total expenditure</th>
                    <th scope="col">Percentage</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach (
                    $categories as $category
                ) : ?>

                    <tr>

                        <td>

                            <?php echo esc_html(
                                $category['label']
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $category['item_count']
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                '£' .
                                plot31a_expense_display_amount(
                                    $category['total_pence']
                                )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $total > 0
                                    ? number_format_i18n(
                                        100 *
                                        $category['total_pence']
                                        / $total,
                                        1
                                      ) . '%'
                                    : '—'
                            ); ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}
/**
 * Aggregate expenditure by allocation destination.
 */
function plot31a_expense_report_destinations(
    $records
) {

    $summary = array();

    $types = plot31a_expense_allocation_types();

    foreach ( $records as $record ) {

        $items = get_post_meta(
            $record['purchase_id'],
            '_plot31a_purchase_items',
            true
        );

        if ( ! is_array( $items ) ) {
            continue;
        }

        $reconciled =
            'reconciled' ===
            $record['reconciliation']['status'];

        foreach ( $items as $item ) {

            foreach (
                $item['allocations'] ?? array()
                as $allocation
            ) {

                $type = $allocation['type'] ?? '';

                $target_id = absint(
                    $allocation['target_id'] ?? 0
                );

                $season = $allocation['season'] ?? '';

                /**
                 * Group by permanent destination identity.
                 */
                $key = $type . ':' .
                    $target_id . ':' . $season;

                if ( ! isset( $summary[ $key ] ) ) {

                    $summary[ $key ] = array(
                        'type' => $type,
                        'type_label' =>
                            $types[ $type ]
                            ?? 'Unknown type',
                        'target_id' => $target_id,
                        'season' => $season,
                        'label' =>
                            plot31a_allocation_destination_label(
                                $allocation
                            ),
                        'total_pence' => 0,
                        'known_pence' => 0,
                        'estimated_pence' => 0,
                        'unreconciled_pence' => 0,
                        'allocation_count' => 0,
                    );
                }

                $amount = (int) (
                    $allocation['amount_pence'] ?? 0
                );

                $summary[ $key ]['total_pence'] +=
                    $amount;

                $summary[ $key ]['allocation_count']++;

                if (
                    'estimated' ===
                    ( $allocation['basis'] ?? '' )
                ) {

                    $summary[ $key ]['estimated_pence'] +=
                        $amount;

                } else {

                    $summary[ $key ]['known_pence'] +=
                        $amount;
                }

                if ( ! $reconciled ) {

                    $summary[ $key ]['unreconciled_pence'] +=
                        $amount;
                }
            }
        }
    }

    /**
     * Group destination types and sort names naturally.
     */
    uasort(
        $summary,
        function ( $a, $b ) {

            $comparison = strnatcasecmp(
                $a['type_label'],
                $b['type_label']
            );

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
 * Render expenditure by allocation destination.
 */
function plot31a_render_expense_destination_report(
    $records
) {

    $destinations =
        plot31a_expense_report_destinations(
            $records
        );

    $totals = array(
        'total_pence' => 0,
        'known_pence' => 0,
        'estimated_pence' => 0,
        'unreconciled_pence' => 0,
    );

    foreach ( $destinations as $destination ) {

        foreach ( $totals as $key => $value ) {

            $totals[ $key ] += $destination[ $key ];
        }
    }

    ?>

    <h2>Expenditure by allocation destination</h2>

    <p>
        Recorded costs allocated to individual features,
        crops, equipment, shared supplies and general
        plot expenditure.
    </p>

    <?php if ( empty( $destinations ) ) : ?>

        <p>No allocated expenditure to report.</p>

        <?php return; ?>

    <?php endif; ?>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th scope="col">Destination type</th>
                    <th scope="col">Destination</th>
                    <th scope="col">Known cost</th>
                    <th scope="col">Estimated cost</th>
                    <th scope="col">Total allocated</th>
                    <th scope="col">From unreconciled purchases</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach (
                    $destinations as $destination
                ) : ?>

                    <tr>

                        <td>

                            <?php echo esc_html(
                                $destination['type_label']
                            ); ?>

                        </td>

                        <td>

                            <strong>

                                <?php echo esc_html(
                                    $destination['label']
                                ); ?>

                            </strong>

                        </td>

                        <?php foreach ( array(
                            'known_pence',
                            'estimated_pence',
                            'total_pence',
                            'unreconciled_pence'
                        ) as $key ) : ?>

                            <td>

                                <?php echo esc_html(
                                    '£' .
                                    plot31a_expense_display_amount(
                                        $destination[ $key ]
                                    )
                                ); ?>

                            </td>

                        <?php endforeach; ?>

                    </tr>

                <?php endforeach; ?>

            </tbody>

            <tfoot>

                <tr>

                    <th colspan="2">Total</th>

                    <?php foreach ( array(
                        'known_pence',
                        'estimated_pence',
                        'total_pence',
                        'unreconciled_pence'
                    ) as $key ) : ?>

                        <th>

                            <?php echo esc_html(
                                '£' .
                                plot31a_expense_display_amount(
                                    $totals[ $key ]
                                )
                            ); ?>

                        </th>

                    <?php endforeach; ?>

                </tr>

            </tfoot>

        </table>

    </div>

    <?php if (
        $totals['unreconciled_pence'] > 0
    ) : ?>

        <p style="color:#996800;">

            <?php echo esc_html(
                '£' .
                plot31a_expense_display_amount(
                    $totals['unreconciled_pence']
                )
            ); ?>

            of these allocations originate from
            purchases that are not yet reconciled.
            These figures should be treated as
            provisional.

        </p>

    <?php endif; ?>

    <p class="description">
        Known and estimated costs together make up
        the total allocated cost. Unreconciled costs
        are already included in that total and must
        not be added again.
    </p>

    <?php
}
/**
 * Identify financial records requiring attention.
 */
function plot31a_expense_report_review( $records ) {

    $review = array(
        'purchases' => array(),
        'items' => array(),
    );

    $reconciliation_statuses =
        plot31a_reconciliation_statuses();

    $allocation_statuses =
        plot31a_expense_allocation_statuses();

    $allocation_types =
        plot31a_expense_allocation_types();

    foreach ( $records as $record ) {

        $data = $record['reconciliation'];

        /**
         * Identify unreconciled purchases.
         */
        if ( 'reconciled' !== $data['status'] ) {

            $review['purchases'][] = array(
                'purchase_id' =>
                    $record['purchase_id'],
                'title' => $record['title'],
                'reason' =>
                    $reconciliation_statuses[
                        $data['status']
                    ] ?? 'Unknown',
                'difference' => $data['difference'],
            );
        }

        $items = get_post_meta(
            $record['purchase_id'],
            '_plot31a_purchase_items',
            true
        );

        if ( ! is_array( $items ) ) {
            continue;
        }

        foreach ( $items as $item ) {

            $summary =
                plot31a_expense_item_allocation_summary(
                    $item
                );

            $reasons = array();

            /**
             * Identify incomplete cost allocations.
             */
            if ( ! in_array(
                $summary['status'],
                array(
                    'fully_allocated',
                    'no_cost'
                ),
                true
            ) ) {

                $reasons[] =
                    $allocation_statuses[
                        $summary['status']
                    ] ?? 'Unknown';
            }

            /**
             * Identify unavailable destinations.
             */
            foreach (
                $item['allocations'] ?? array()
                as $allocation
            ) {

                $type = $allocation['type'] ?? '';

                if ( ! isset(
                    $allocation_types[ $type ]
                ) ) {

                    $reasons[] =
                        'Unknown allocation type';

                    continue;
                }

                if ( in_array(
                    $type,
                    array(
                        'feature',
                        'crop_season',
                        'equipment'
                    ),
                    true
                ) ) {

                    $options =
                        plot31a_expense_destination_options(
                            $type
                        );

                    $target_id = absint(
                        $allocation['target_id'] ?? 0
                    );

                    if (
                        ! $target_id ||
                        ! isset(
                            $options[ $target_id ]
                        )
                    ) {

                        $reasons[] =
                            'Allocation destination unavailable';
                    }
                }
            }

            if ( ! empty( $reasons ) ) {

                $review['items'][] = array(
                    'purchase_id' =>
                        $record['purchase_id'],
                    'purchase_title' =>
                        $record['title'],
                    'item_id' =>
                        $item['id'],
                    'description' =>
                        $item['description'],
                    'reasons' =>
                        array_unique( $reasons ),
                    'remaining' =>
                        $summary['remaining'],
                );
            }
        }
    }

    return $review;
}
/**
 * Render financial records requiring attention.
 */
function plot31a_render_expense_review_report(
    $records
) {

    $review = plot31a_expense_report_review(
        $records
    );

    ?>

    <h2>Financial records requiring attention</h2>

    <?php if (
        empty( $review['purchases'] ) &&
        empty( $review['items'] )
    ) : ?>

        <div class="notice notice-success inline">

            <p>
                All purchases and cost allocations
                matching the selected filters
                are complete.
            </p>

        </div>

        <?php return; ?>

    <?php endif; ?>

    <h3>

        Purchases requiring review

        (<?php echo esc_html(
            count( $review['purchases'] )
        ); ?>)

    </h3>

    <?php if ( empty( $review['purchases'] ) ) : ?>

        <p>All selected purchases are reconciled.</p>

    <?php else : ?>

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th scope="col">Purchase</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Difference</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach (
                    $review['purchases'] as $purchase
                ) : ?>

                    <tr>

                        <td>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $purchase['purchase_id']
                                )
                            ); ?>">

                                <?php echo esc_html(
                                    $purchase['title']
                                ); ?>

                            </a>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $purchase['reason']
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                null ===
                                $purchase['difference']
                                    ? 'Unknown'
                                    : '£' .
                                        plot31a_expense_display_amount(
                                            abs(
                                                $purchase['difference']
                                            )
                                        )
                            ); ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

    <h3>

        Expense items requiring review

        (<?php echo esc_html(
            count( $review['items'] )
        ); ?>)

    </h3>

    <?php if ( empty( $review['items'] ) ) : ?>

        <p>No allocation issues identified.</p>

    <?php else : ?>

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th scope="col">Purchase</th>
                    <th scope="col">Expense item</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Remaining cost</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach (
                    $review['items'] as $item
                ) : ?>

                    <tr>

                        <td>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $item['purchase_id']
                                )
                            ); ?>">

                                <?php echo esc_html(
                                    $item['purchase_title']
                                ); ?>

                            </a>

                        </td>

                        <td>

                            <a href="<?php echo esc_url(
                                plot31a_allocation_editor_url(
                                    $item['purchase_id'],
                                    $item['item_id']
                                )
                            ); ?>">

                                <?php echo esc_html(
                                    $item['description']
                                ); ?>

                            </a>

                        </td>

                        <td>

                            <?php echo esc_html(
                                implode(
                                    '; ',
                                    $item['reasons']
                                )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                null === $item['remaining']
                                    ? 'Unknown'
                                    : (
                                        $item['remaining'] < 0
                                            ? '-£'
                                            : '£'
                                      ) .
                                      plot31a_expense_display_amount(
                                          abs(
                                              $item['remaining']
                                          )
                                      )
                            ); ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

    <?php
}
/**
 * Retrieve expense allocations for an individual feature.
 */
function plot31a_get_feature_expense_records(
    $feature_id
) {

    $feature_id = absint( $feature_id );

    $purchases = plot31a_expense_get_purchase_records();

    $records = array();

    $purposes = plot31a_feature_expense_purposes();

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
                    'feature' !==
                    ( $allocation['type'] ?? '' ) ||
                    absint(
                        $allocation['target_id'] ?? 0
                    ) !== $feature_id
                ) {
                    continue;
                }

                $purpose =
                    $allocation['purpose']
                    ?? 'unspecified';

                if ( ! isset( $purposes[ $purpose ] ) ) {

                    $purpose = 'unspecified';
                }

                $records[] = array(

                    'purchase_id' =>
                        $purchase['purchase_id'],

                    'purchase_title' =>
                        $purchase['title'],

                    'date' =>
                        $purchase['date'],

                    'description' =>
                        $item['description'],

                    'category' =>
                        $item['category'],

                    'purpose' =>
                        $purpose,

                    'purpose_label' =>
                        $purposes[ $purpose ],

                    'basis' =>
                        $allocation['basis'] ?? 'known',

                    'amount_pence' =>
                        (int) $allocation['amount_pence'],

                    'reconciled' =>
                        'reconciled' ===
                        $purchase['reconciliation']['status'],
                );
            }
        }
    }

    return $records;
}
/**
 * Render financial information for a plot feature.
 */
function plot31a_render_feature_expenses(
    $feature_id
) {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $records = plot31a_get_feature_expense_records(
        $feature_id
    );

    $purposes = plot31a_feature_expense_purposes();

    $categories = plot31a_expense_categories();

    $totals = array_fill_keys(
        array_keys( $purposes ),
        0
    );

    $total = 0;
    $estimated = 0;
    $provisional = 0;

    foreach ( $records as $record ) {

        $amount = $record['amount_pence'];

        $total += $amount;

        $totals[ $record['purpose'] ] += $amount;

        if ( 'estimated' === $record['basis'] ) {

            $estimated += $amount;
        }

        if ( ! $record['reconciled'] ) {

            $provisional += $amount;
        }
    }

    ?>

    <h2>Financial overview</h2>

    <p>
        Expenditure directly allocated to this feature.
        Unallocated shared supplies are not included.
    </p>

    <?php if ( empty( $records ) ) : ?>

        <p>No directly allocated expenditure recorded yet.</p>

        <?php return; ?>

    <?php endif; ?>

    <div style="display:flex;
                flex-wrap:wrap;
                gap:16px;
                margin:20px 0;">

        <?php

        $figures = array(
            'Initial construction' =>
                $totals['construction'],
        
            'Maintenance and repairs' =>
                $totals['maintenance'],
        
            'Other direct expenditure' =>
                $total -
                $totals['construction'] -
                $totals['maintenance'],
        
            'Total directly allocated expenditure' =>
                $total,
        );

        foreach ( $figures as $label => $amount ) :

            ?>

            <div style="background:#fff;
                        border:1px solid #ccd0d4;
                        padding:16px;
                        min-width:165px;">

                <h3>

                    <?php echo esc_html(
                        $label
                    ); ?>

                </h3>

                <p style="font-size:24px;
                          font-weight:bold;">

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $amount
                        )
                    ); ?>

                </p>

            </div>

        <?php endforeach; ?>

    </div>

    <?php if ( $estimated > 0 ) : ?>

        <p>
            Includes

            <?php echo esc_html(
                '£' .
                plot31a_expense_display_amount(
                    $estimated
                )
            ); ?>

            in estimated allocations.
        </p>

    <?php endif; ?>

    <?php if ( $provisional > 0 ) : ?>

        <p style="color:#996800;">

            <?php echo esc_html(
                '£' .
                plot31a_expense_display_amount(
                    $provisional
                )
            ); ?>

            originates from unreconciled purchases
            and should be treated as provisional.

        </p>

    <?php endif; ?>

    <h3>Expenditure by purpose</h3>

    <table class="plot31a-table plot31a-table--data widefat striped">

        <thead>

            <tr>
                <th scope="col">Purpose</th>
                <th scope="col">Recorded cost</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ( $purposes as $key => $label ) : ?>

                <tr>

                    <td>
                        <?php echo esc_html( $label ); ?>
                    </td>

                    <td>

                        <?php echo esc_html(
                            '£' .
                            plot31a_expense_display_amount(
                                $totals[ $key ]
                            )
                        ); ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <h3>Direct expense records</h3>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th scope="col">Purchase date</th>
                    <th scope="col">Expense item</th>
                    <th scope="col">Category</th>
                    <th scope="col">Purpose</th>
                    <th scope="col">Allocated cost</th>
                    <th scope="col">Basis</th>
                    <th scope="col">Purchase</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ( $records as $record ) : ?>

                    <tr>

                        <td>

                            <?php echo esc_html(
                                plot31a_event_display_date(
                                    $record['date']
                                ) ?: 'Unknown'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $record['description']
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $categories[
                                    $record['category']
                                ] ?? 'Unknown'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $record['purpose_label']
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                '£' .
                                plot31a_expense_display_amount(
                                    $record['amount_pence']
                                )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                'estimated' === $record['basis']
                                    ? 'Estimated'
                                    : 'Known'
                            ); ?>

                            <?php if (
                                ! $record['reconciled']
                            ) : ?>

                                <br>
                                <small>Provisional</small>

                            <?php endif; ?>

                        </td>

                        <td>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $record['purchase_id']
                                )
                            ); ?>">

                                View purchase

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}

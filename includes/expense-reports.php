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

    $summary = plot31a_expense_report_totals(
        $records
    );

    $statuses = plot31a_reconciliation_statuses();

    $figures = array(

        'Total recorded expenditure' =>
            $summary['known_totals']
                ? '£' .
                    plot31a_expense_pence_to_amount(
                        $summary['total_pence']
                    )
                : 'Not recorded',

        'Reconciled expenditure' =>
            '£' .
            plot31a_expense_pence_to_amount(
                $summary['reconciled_pence']
            ),

        'Awaiting reconciliation' =>
            '£' .
            plot31a_expense_pence_to_amount(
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

        <h2>Purchase records</h2>

        <?php if ( empty( $records ) ) : ?>

            <p>No published purchases recorded.</p>

        <?php else : ?>

            <div style="overflow-x:auto;">

                <table class="widefat striped">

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
                                                plot31a_expense_pence_to_amount(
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
                                        plot31a_expense_pence_to_amount(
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

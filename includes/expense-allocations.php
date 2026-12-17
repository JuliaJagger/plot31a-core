<?php
/**
 * Plot31a - Expense Cost Allocations.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Available cost allocation destinations.
 */
function plot31a_expense_allocation_types() {

    return array(
        'feature' => 'Plot feature',
        'crop_season' => 'Crop and growing season',
        'equipment' => 'Equipment',
        'shared' => 'Shared supplies',
        'general' => 'General plot costs',
    );
}

/**
 * Available allocation bases.
 */
function plot31a_expense_allocation_bases() {

    return array(
        'known' => 'Known cost',
        'estimated' => 'Estimated cost',
    );
}

/**
 * Calculate the allocated cost of an expense item.
 */
function plot31a_expense_item_allocated_pence( $item ) {

    $allocations = $item['allocations'] ?? array();

    $total = 0;

    foreach ( $allocations as $allocation ) {

        $total += (int) $allocation['amount_pence'];
    }

    return $total;
}

/**
 * Calculate the allocation status of an expense item.
 */
function plot31a_expense_item_allocation_summary(
    $item
) {

    $total = $item['total_pence'] ?? null;

    $allocated = plot31a_expense_item_allocated_pence(
        $item
    );

    $remaining = null;

    if ( null === $total || '' === $total ) {

        $status = 'unknown_cost';

    } else {

        $total = (int) $total;

        $remaining = $total - $allocated;

        if ( $remaining < 0 ) {

            $status = 'over_allocated';

        } elseif ( 0 === $total ) {

            $status = 'no_cost';

        } elseif ( 0 === $remaining ) {

            $status = 'fully_allocated';

        } elseif ( 0 === $allocated ) {

            $status = 'not_allocated';

        } else {

            $status = 'partially_allocated';
        }
    }

    return array(
        'total' => $total,
        'allocated' => $allocated,
        'remaining' => $remaining,
        'status' => $status,
    );
}

/**
 * Allocation status labels.
 */
function plot31a_expense_allocation_statuses() {

    return array(
        'unknown_cost' => 'Unknown item cost',
        'not_allocated' => 'Not allocated',
        'partially_allocated' => 'Partially allocated',
        'fully_allocated' => 'Fully allocated',
        'over_allocated' => 'Over-allocated',
        'no_cost' => 'No cost to allocate',
    );
}
/**
 * Register the Cost Allocations box.
 */
add_action(
    'add_meta_boxes_plot31a_purchase',
    'plot31a_add_cost_allocations_box'
);

function plot31a_add_cost_allocations_box() {

    add_meta_box(
        'plot31a_cost_allocations',
        'Cost Allocations',
        'plot31a_render_cost_allocations',
        'plot31a_purchase',
        'normal',
        'default'
    );
}

/**
 * Render allocation summaries for saved expense items.
 */
function plot31a_render_cost_allocations( $post ) {

    $items = get_post_meta(
        $post->ID,
        '_plot31a_purchase_items',
        true
    );

    $statuses = plot31a_expense_allocation_statuses();

    if ( ! is_array( $items ) || empty( $items ) ) {

        echo '<p>Save expense items before allocating costs.</p>';

        return;
    }

    ?>

    <p>
        Allocate expense item costs to plot features,
        crops, equipment or shared supplies.
    </p>

    <div style="overflow-x:auto;">

        <table class="widefat striped">

            <thead>

                <tr>
                    <th scope="col">Expense item</th>
                    <th scope="col">Item cost</th>
                    <th scope="col">Allocated cost</th>
                    <th scope="col">Unallocated cost</th>
                    <th scope="col">Status</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ( $items as $item ) :

                    $summary =
                        plot31a_expense_item_allocation_summary(
                            $item
                        );

                    ?>

                    <tr>

                        <td>
                            <strong>

                                <?php echo esc_html(
                                    $item['description']
                                ); ?>

                            </strong>
                        </td>

                        <td>

                            <?php echo esc_html(
                                null === $summary['total'] ||
                                '' === $summary['total']
                                    ? 'Unknown'
                                    : '£' .
                                        plot31a_expense_pence_to_amount(
                                            $summary['total']
                                        )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                '£' .
                                plot31a_expense_pence_to_amount(
                                    $summary['allocated']
                                )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                null === $summary['remaining']
                                    ? 'Unknown'
                                    : (
                                        $summary['remaining'] < 0
                                            ? '-£'
                                            : '£'
                                      ) .
                                      plot31a_expense_pence_to_amount(
                                          abs(
                                              $summary['remaining']
                                          )
                                      )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $statuses[ $summary['status'] ]
                                ?? 'Unknown'
                            ); ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <p class="description">
        Shared costs do not need to be distributed
        between individual features.
    </p>

    <?php
}

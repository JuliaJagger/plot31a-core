<?php
/**
 * Plot31a - Expense Cost Allocations.
 */<?php
/**
 * Plot31a - Individual Expense Items.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Available expense categories.
 */
function plot31a_expense_categories() {

    return array(
        'seeds_plants' => 'Seeds and planting stock',
        'compost_soil' => 'Compost and soil',
        'growing_supplies' => 'Growing supplies',
        'construction_materials' => 'Construction materials',
        'fixings' => 'Fixings',
        'paint' => 'Paint and wood treatment',
        'covers_protection' => 'Covers and protection',
        'tools_equipment' => 'Tools and equipment',
        'water_irrigation' => 'Water and irrigation',
        'maintenance' => 'Maintenance materials',
        'rent_fees' => 'Rent and fees',
        'other' => 'Other',
    );
}

/**
 * Register the Expense Items box.
 */
add_action(
    'add_meta_boxes_plot31a_purchase',
    'plot31a_add_expense_items_box'
);

function plot31a_add_expense_items_box() {

    add_meta_box(
        'plot31a_expense_items',
        'Expense Items',
        'plot31a_render_expense_items',
        'plot31a_purchase',
        'normal',
        'default'
    );
}

/**
 * Render an individual expense item row.
 */
function plot31a_render_expense_item_row(
    $index,
    $item = array()
) {

    $prefix = 'plot31a_items[' . $index . ']';

    $categories = plot31a_expense_categories();

    ?>

    <tr>

        <td>

            <input type="hidden"
                   name="<?php echo esc_attr(
                       $prefix . '[id]'
                   ); ?>"
                   value="<?php echo esc_attr(
                       $item['id'] ?? ''
                   ); ?>">

            <input type="text"
                   name="<?php echo esc_attr(
                       $prefix . '[description]'
                   ); ?>"
                   aria-label="Item description"
                   style="width:100%;"
                   value="<?php echo esc_attr(
                       $item['description'] ?? ''
                   ); ?>">

        </td>

        <td>

            <select
                name="<?php echo esc_attr(
                    $prefix . '[category]'
                ); ?>"
                aria-label="Expense category"
                style="width:100%;">

                <option value="">Select category</option>

                <?php foreach (
                    $categories as $key => $label
                ) : ?>

                    <option
                        value="<?php echo esc_attr( $key ); ?>"
                        <?php selected(
                            $item['category'] ?? '',
                            $key
                        ); ?>>

                        <?php echo esc_html( $label ); ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </td>

        <td>

            <input type="number"
                   name="<?php echo esc_attr(
                       $prefix . '[quantity]'
                   ); ?>"
                   aria-label="Quantity"
                   min="0.001"
                   step="0.001"
                   style="width:80px;"
                   value="<?php echo esc_attr(
                       $item['quantity'] ?? ''
                   ); ?>">

        </td>

        <td>

            <input type="text"
                   name="<?php echo esc_attr(
                       $prefix . '[unit]'
                   ); ?>"
                   aria-label="Quantity unit"
                   placeholder="e.g. planks"
                   style="width:100%;"
                   value="<?php echo esc_attr(
                       $item['unit'] ?? ''
                   ); ?>">

        </td>

        <td>

            <input type="text"
                   inputmode="decimal"
                   name="<?php echo esc_attr(
                       $prefix . '[total]'
                   ); ?>"
                   aria-label="Item total in pounds"
                   placeholder="0.00"
                   style="width:90px;"
                   value="<?php echo esc_attr(
                       plot31a_expense_pence_to_amount(
                           $item['total_pence'] ?? ''
                       )
                   ); ?>">

        </td>

        <td>

            <button type="button"
                    class="button plot31a-remove-item">
                Remove
            </button>

        </td>

    </tr>

    <?php
}
/**
 * Render the expense items editing table.
 */
function plot31a_render_expense_items( $post ) {

    wp_nonce_field(
        'plot31a_save_expense_items',
        'plot31a_expense_items_nonce'
    );

    $items = get_post_meta(
        $post->ID,
        '_plot31a_purchase_items',
        true
    );

    $items = is_array( $items )
        ? array_values( $items )
        : array();

    if ( empty( $items ) ) {
        $items[] = array();
    }

    ?>

    <p>
        Record the individual items included in this purchase.
        Quantity and unit are optional.
    </p>

    <div style="overflow-x:auto;">

        <table class="widefat striped"
               style="min-width:750px;">

            <thead>

                <tr>
                    <th scope="col">Item description</th>
                    <th scope="col">Category</th>
                    <th scope="col">Quantity</th>
                    <th scope="col">Unit</th>
                    <th scope="col">Line total (£)</th>
                    <th scope="col">Action</th>
                </tr>

            </thead>

            <tbody id="plot31a-expense-item-rows">

                <?php foreach (
                    $items as $index => $item
                ) {

                    plot31a_render_expense_item_row(
                        $index,
                        $item
                    );
                } ?>

            </tbody>

        </table>

    </div>

    <p>

        <button type="button"
                class="button"
                id="plot31a-add-expense-item">

            Add expense item

        </button>

    </p>
    <?php plot31a_render_purchase_reconciliation(
        $post->ID
    ); ?>
    <template id="plot31a-expense-item-template">

        <?php plot31a_render_expense_item_row(
            '__INDEX__'
        ); ?>

    </template>

    <input type="hidden"
           name="plot31a_expense_items_complete"
           value="1">

    <script>
    (function () {

        const table = document.getElementById(
            'plot31a-expense-item-rows'
        );

        const template = document.getElementById(
            'plot31a-expense-item-template'
        );

        const addButton = document.getElementById(
            'plot31a-add-expense-item'
        );

        if (!table || !template || !addButton) {
            return;
        }

        let nextIndex = table.rows.length;

        addButton.addEventListener('click', function () {

            const row = template.content.cloneNode(true);

            row.querySelectorAll('[name]').forEach(
                function (field) {

                    field.name = field.name.replace(
                        '__INDEX__',
                        String(nextIndex)
                    );
                }
            );

            nextIndex++;

            table.appendChild(row);
        });

        table.addEventListener('click', function (event) {

            const button = event.target.closest(
                '.plot31a-remove-item'
            );

            if (!button) {
                return;
            }

            const row = button.closest('tr');

            if (row) {
                row.remove();
            }
        });

    })();
    </script>

    <?php
}
/**
 * Validate and save individual expense items.
 */
add_action(
    'save_post_plot31a_purchase',
    'plot31a_save_expense_items',
    20
);

function plot31a_save_expense_items( $post_id ) {

    if (
        ! current_user_can( 'manage_options' ) ||
        ! current_user_can( 'edit_post', $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        wp_is_post_autosave( $post_id ) ||
        ! isset( $_POST['plot31a_expense_items_nonce'] ) ||
        ! is_string( $_POST['plot31a_expense_items_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_expense_items_nonce']
                )
            ),
            'plot31a_save_expense_items'
        ) ||
        ! isset( $_POST['plot31a_expense_items_complete'] ) ||
        '1' !== $_POST['plot31a_expense_items_complete']
    ) {
        return;
    }

    $submitted = isset( $_POST['plot31a_items'] )
        ? wp_unslash( $_POST['plot31a_items'] )
        : array();

    if (
        ! is_array( $submitted ) ||
        count( $submitted ) > 100
    ) {

        plot31a_expense_items_save_error();

        return;
    }

    $existing = get_post_meta(
        $post_id,
        '_plot31a_purchase_items',
        true
    );

    $existing_by_id = array();

    if ( is_array( $existing ) ) {

        foreach ( $existing as $item ) {

            if ( ! empty( $item['id'] ) ) {

                $existing_by_id[ $item['id'] ] = $item;
            }
        }
    }

    $categories = plot31a_expense_categories();

    $items = array();
    $used_ids = array();

    foreach ( $submitted as $row ) {

        if ( ! is_array( $row ) ) {

            plot31a_expense_items_save_error();

            return;
        }

        $values = array();

        foreach ( array(
            'id',
            'description',
            'category',
            'quantity',
            'unit',
            'total'
        ) as $key ) {

            if (
                ! isset( $row[ $key ] ) ||
                ! is_string( $row[ $key ] )
            ) {

                plot31a_expense_items_save_error();

                return;
            }

            $values[ $key ] = sanitize_text_field(
                $row[ $key ]
            );
        }

        /**
         * Ignore completely empty new rows.
         */
        if (
            '' === $values['id'] &&
            '' === $values['description'] &&
            '' === $values['category'] &&
            '' === $values['quantity'] &&
            '' === $values['unit'] &&
            '' === $values['total']
        ) {
            continue;
        }

        /**
         * Require a description and valid category.
         */
        if (
            '' === $values['description'] ||
            ! array_key_exists(
                $values['category'],
                $categories
            )
        ) {

            plot31a_expense_items_save_error();

            return;
        }

        /**
         * Validate optional quantity.
         */
        if (
            '' !== $values['quantity'] &&
            (
                ! preg_match(
                    '/^\d{1,6}(?:\.\d{1,3})?$/D',
                    $values['quantity']
                ) ||
                (float) $values['quantity'] <= 0
            )
        ) {

            plot31a_expense_items_save_error();

            return;
        }

        /**
         * Validate the item cost.
         */
        $total = plot31a_expense_amount_to_pence(
            $values['total']
        );

        if ( false === $total ) {

            plot31a_expense_items_save_error();

            return;
        }

        /**
         * Preserve existing item identifiers.
         */
        $id = $values['id'];

        if ( '' === $id ) {

            $id = wp_generate_uuid4();

        } elseif (
            ! isset( $existing_by_id[ $id ] ) ||
            isset( $used_ids[ $id ] )
        ) {

            plot31a_expense_items_save_error();

            return;
        }

        $used_ids[ $id ] = true;

        $items[] = array_merge(
            $existing_by_id[ $id ] ?? array(),
            array(
                'id' => $id,
                'description' => $values['description'],
                'category' => $values['category'],
                'quantity' => $values['quantity'],
                'unit' => $values['unit'],
                'total_pence' => $total,
            )
        );
    }

    /**
     * Protect existing cost allocations.
     */
    $new_items_by_id = array();

    foreach ( $items as $item ) {

        $new_items_by_id[ $item['id'] ] = $item;
    }

    foreach ( $existing_by_id as $id => $old_item ) {

        if ( empty( $old_item['allocations'] ) ) {
            continue;
        }

        /**
         * Prevent removal of an allocated item.
         */
        if ( ! isset( $new_items_by_id[ $id ] ) ) {

            plot31a_expense_items_save_error(
                'existing_allocations'
            );

            return;
        }

        $new_item = $new_items_by_id[ $id ];

        $allocated =
            plot31a_expense_item_allocated_pence(
                $old_item
            );

        $new_total = $new_item['total_pence'];

        /**
         * Prevent the new cost becoming unknown
         * or less than the amount already allocated.
         */
        if (
            null === $new_total ||
            '' === $new_total ||
            $new_total < $allocated
        ) {

            plot31a_expense_items_save_error(
                'existing_allocations'
            );

            return;
        }
    }
    
    /**
     * Save only after all rows have passed validation.
     */
    update_post_meta(
        $post_id,
        '_plot31a_purchase_items',
        $items
    );
}
/**
 * Flag an invalid expense item submission.
 */
function plot31a_expense_items_save_error(
    $reason = '1'
) {

    add_filter(
        'redirect_post_location',
        function ( $location ) use ( $reason ) {

            return add_query_arg(
                'plot31a_expense_items_error',
                $reason,
                $location
            );
        }
    );
}

/**
 * Display expense item validation messages.
 */
add_action(
    'admin_notices',
    'plot31a_expense_items_validation_notice'
);

function plot31a_expense_items_validation_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_purchase' !== $screen->post_type ||
        ! isset( $_GET['plot31a_expense_items_error'] ) ||
        ! is_string( $_GET['plot31a_expense_items_error'] )
    ) {
        return;
    }

    $reason = sanitize_text_field(
        wp_unslash(
            $_GET['plot31a_expense_items_error']
        )
    );

    if ( 'existing_allocations' === $reason ) {

        $message =
            'Expense items were not saved. ' .
            'An item has existing cost allocations. ' .
            'Amend or remove its allocations before ' .
            'deleting the item or reducing its cost ' .
            'below the allocated amount.';

    } elseif ( '1' === $reason ) {

        $message =
            'Expense items were not saved. ' .
            'Please check that every item has a ' .
            'description and category, and that ' .
            'quantities and amounts are valid.';

    } else {

        return;
    }

    ?>

    <div class="notice notice-error is-dismissible">

        <p><?php echo esc_html( $message ); ?></p>

    </div>

    <?php
}
/**
 * Calculate the reconciliation status of a purchase.
 */
function plot31a_purchase_reconciliation( $post_id ) {

    $total = get_post_meta(
        $post_id,
        '_plot31a_purchase_total_pence',
        true
    );

    $purchase_total = '' === $total
        ? null
        : (int) $total;

    $items = get_post_meta(
        $post_id,
        '_plot31a_purchase_items',
        true
    );

    $items = is_array( $items )
        ? $items
        : array();

    $items_total = 0;
    $unknown_costs = 0;

    foreach ( $items as $item ) {

        if (
            ! isset( $item['total_pence'] ) ||
            '' === $item['total_pence']
        ) {

            $unknown_costs++;

        } else {

            $items_total +=
                (int) $item['total_pence'];
        }
    }

    $difference = null;

    if ( null === $purchase_total ) {

        $status = 'unknown_total';

    } elseif ( empty( $items ) ) {

        $status = 'no_items';

    } elseif ( $unknown_costs > 0 ) {

        $status = 'incomplete_items';

    } else {

        $difference =
            $purchase_total - $items_total;

        if ( 0 === $difference ) {

            $status = 'reconciled';

        } elseif ( $difference > 0 ) {

            $status = 'under_allocated';

        } else {

            $status = 'over_allocated';
        }
    }

    return array(
        'purchase_total' => $purchase_total,
        'items_total' => $items_total,
        'item_count' => count( $items ),
        'unknown_costs' => $unknown_costs,
        'difference' => $difference,
        'status' => $status,
    );
}

/**
 * Reconciliation status labels.
 */
function plot31a_reconciliation_statuses() {

    return array(
        'reconciled' => 'Reconciled',
        'under_allocated' => 'Under-allocated',
        'over_allocated' => 'Over-allocated',
        'no_items' => 'No items recorded',
        'incomplete_items' => 'Incomplete item costs',
        'unknown_total' => 'Unknown purchase total',
    );
}
/**
 * Display purchase reconciliation information.
 */
function plot31a_render_purchase_reconciliation(
    $post_id
) {

    $data = plot31a_purchase_reconciliation(
        $post_id
    );

    $statuses = plot31a_reconciliation_statuses();

    $colour = '#646970';

    if ( 'reconciled' === $data['status'] ) {

        $colour = '#267326';

    } elseif (
        'over_allocated' === $data['status']
    ) {

        $colour = '#b32d2e';

    } elseif ( in_array(
        $data['status'],
        array(
            'under_allocated',
            'incomplete_items'
        ),
        true
    ) ) {

        $colour = '#996800';
    }

    ?>

    <div style="background:#f6f7f7;
                border:1px solid #ccd0d4;
                padding:16px;
                margin:20px 0;">

        <h3>Purchase reconciliation</h3>

        <table class="widefat">

            <tbody>

                <tr>
                    <th scope="row">
                        Original purchase total
                    </th>

                    <td>
                        <?php echo esc_html(
                            null === $data['purchase_total']
                                ? 'Unknown'
                                : '£' .
                                    plot31a_expense_pence_to_amount(
                                        $data['purchase_total']
                                    )
                        ); ?>
                    </td>
                </tr>

                <tr>

                    <th scope="row">
                        Recorded expense item total
                    </th>

                    <td>
                        <?php echo esc_html(
                            '£' .
                            plot31a_expense_pence_to_amount(
                                $data['items_total']
                            )
                        ); ?>
                    </td>

                </tr>

                <tr>

                    <th scope="row">
                        Items with unknown costs
                    </th>

                    <td>
                        <?php echo esc_html(
                            $data['unknown_costs']
                        ); ?>
                    </td>

                </tr>

                <tr>

                    <th scope="row">Difference</th>

                    <td>

                        <?php echo esc_html(
                            null === $data['difference']
                                ? 'Not yet calculable'
                                : '£' .
                                    plot31a_expense_pence_to_amount(
                                        abs( $data['difference'] )
                                    )
                        ); ?>

                    </td>

                </tr>

                <tr>

                    <th scope="row">Status</th>

                    <td style="font-weight:bold;
                               color:<?php echo esc_attr(
                                   $colour
                               ); ?>;">

                        <?php echo esc_html(
                            $statuses[ $data['status'] ]
                            ?? 'Unknown'
                        ); ?>

                    </td>

                </tr>

            </tbody>

        </table>

        <p class="description">
            Based on the saved purchase and expense items.
            Update the purchase to recalculate.
        </p>

    </div>

    <?php
}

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
                    <th scope="col">Action</th>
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
<td>

    <a class="button button-small"
       href="<?php echo esc_url(
           plot31a_allocation_editor_url(
               $post->ID,
               $item['id']
           )
       ); ?>">

        Manage allocations

    </a>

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
/**
 * Register the individual cost allocation editor.
 */
add_action(
    'admin_menu',
    'plot31a_register_allocation_editor',
    30
);

function plot31a_register_allocation_editor() {

    add_submenu_page(
        'plot31a-dashboard',
        'Manage Cost Allocations',
        'Manage Cost Allocations',
        'manage_options',
        'plot31a-allocation-editor',
        'plot31a_render_allocation_editor'
    );

}

/**
 * Generate an allocation editor URL.
 */
function plot31a_allocation_editor_url(
    $purchase_id,
    $item_id
) {

    return add_query_arg(
        array(
            'page' => 'plot31a-allocation-editor',
            'purchase_id' => absint( $purchase_id ),
            'item_id' => $item_id,
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Retrieve an individual saved expense item.
 */
function plot31a_get_expense_item(
    $purchase_id,
    $item_id
) {

    if (
        'plot31a_purchase' !== get_post_type(
            $purchase_id
        ) ||
        'trash' === get_post_status( $purchase_id )
    ) {
        return null;
    }

    $items = get_post_meta(
        $purchase_id,
        '_plot31a_purchase_items',
        true
    );

    if ( ! is_array( $items ) ) {
        return null;
    }

    foreach ( $items as $item ) {

        if (
            isset( $item['id'] ) &&
            $item['id'] === $item_id
        ) {
            return $item;
        }
    }

    return null;
}
/**
 * Render an individual allocation editing row.
 */
function plot31a_render_allocation_row(
    $index,
    $allocation = array()
) {

    $prefix = 'plot31a_allocations[' . $index . ']';

    $types = plot31a_expense_allocation_types();

    $bases = plot31a_expense_allocation_bases();

    ?>

    <tr>

        <td>

            <input type="hidden"
                   name="<?php echo esc_attr(
                       $prefix . '[id]'
                   ); ?>"
                   value="<?php echo esc_attr(
                       $allocation['id'] ?? ''
                   ); ?>">

            <select
                name="<?php echo esc_attr(
                    $prefix . '[type]'
                ); ?>"
                aria-label="Allocation destination type"
                class="plot31a-allocation-type">

                <option value="">Select destination</option>

                <?php foreach (
                    $types as $key => $label
                ) : ?>

                    <option
                        value="<?php echo esc_attr( $key ); ?>"
                        <?php selected(
                            $allocation['type'] ?? '',
                            $key
                        ); ?>>

                        <?php echo esc_html( $label ); ?>

                    </option>

                <?php endforeach; ?>

            </select>
            
            </td>
            
            <td>
            
                <?php plot31a_render_allocation_destination_fields(
                    $prefix,
                    $allocation
                ); ?>
            
            </td>

        <td>

            <select
                name="<?php echo esc_attr(
                    $prefix . '[basis]'
                ); ?>"
                aria-label="Allocation basis">

                <?php foreach (
                    $bases as $key => $label
                ) : ?>

                    <option
                        value="<?php echo esc_attr( $key ); ?>"
                        <?php selected(
                            $allocation['basis'] ?? 'known',
                            $key
                        ); ?>>

                        <?php echo esc_html( $label ); ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </td>

        <td>

            <input type="text"
                   inputmode="decimal"
                   name="<?php echo esc_attr(
                       $prefix . '[amount]'
                   ); ?>"
                   aria-label="Allocated amount in pounds"
                   placeholder="0.00"
                   value="<?php echo esc_attr(
                       plot31a_expense_pence_to_amount(
                           $allocation['amount_pence'] ?? ''
                       )
                   ); ?>">

        </td>

        <td>

            <input type="text"
                   name="<?php echo esc_attr(
                       $prefix . '[notes]'
                   ); ?>"
                   aria-label="Allocation notes"
                   class="regular-text"
                   value="<?php echo esc_attr(
                       $allocation['notes'] ?? ''
                   ); ?>">

        </td>

        <td>

            <button type="button"
                    class="button plot31a-remove-allocation">
                Remove
            </button>

        </td>

    </tr>

    <?php
}
/**
 * Render the individual expense allocation editor.
 */
function plot31a_render_allocation_editor() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $purchase_id =
        isset( $_GET['purchase_id'] ) &&
        is_string( $_GET['purchase_id'] )
            ? absint( $_GET['purchase_id'] )
            : 0;

    $item_id =
        isset( $_GET['item_id'] ) &&
        is_string( $_GET['item_id'] )
            ? sanitize_text_field(
                wp_unslash( $_GET['item_id'] )
              )
            : '';

    $item = plot31a_get_expense_item(
        $purchase_id,
        $item_id
    );

    if (
        ! $item ||
        ! current_user_can( 'edit_post', $purchase_id )
    ) {
        wp_die( 'Expense item not found or access denied.' );
    }

    $allocations = $item['allocations'] ?? array();

    if ( empty( $allocations ) ) {
        $allocations = array( array() );
    }

    $summary = plot31a_expense_item_allocation_summary(
        $item
    );

    ?>

    <div class="wrap">

        <h1>

            Allocate cost —

            <?php echo esc_html(
                $item['description']
            ); ?>

        </h1>

        <p>

            Purchase:

            <?php echo esc_html(
                get_the_title( $purchase_id )
            ); ?>

        </p>

        <p>

            <a class="button"
               href="<?php echo esc_url(
                   get_edit_post_link( $purchase_id )
               ); ?>">

                Back to purchase

            </a>

        </p>

        <h2>

            Item cost:

            <?php echo esc_html(
                null === $summary['total'] ||
                '' === $summary['total']
                    ? 'Unknown'
                    : '£' .
                        plot31a_expense_pence_to_amount(
                            $summary['total']
                        )
            ); ?>

        </h2>

        <h2>Cost allocations</h2>

<?php plot31a_render_allocation_notice(); ?>

<form method="post"
      action="<?php echo esc_url(
          admin_url( 'admin-post.php' )
      ); ?>">

    <input type="hidden"
           name="action"
           value="plot31a_save_allocations">

    <input type="hidden"
           name="purchase_id"
           value="<?php echo esc_attr(
               $purchase_id
           ); ?>">

    <input type="hidden"
           name="item_id"
           value="<?php echo esc_attr(
               $item_id
           ); ?>">

    <input type="hidden"
           name="item_version"
           value="<?php echo esc_attr(
               hash( 'sha256', serialize( $item ) )
           ); ?>">

    <?php wp_nonce_field(
        'plot31a_save_allocations_' .
        $purchase_id . '_' . $item_id,
        'plot31a_allocation_nonce'
    ); ?>
        
        <div style="overflow-x:auto;">

            <table class="widefat striped"
                   style="min-width:850px;">

                <thead>

                    <tr>
                        <th scope="col">Destination type</th>
                        <th scope="col">Destination</th>
                        <th scope="col">Allocation basis</th>
                        <th scope="col">Amount (£)</th>
                        <th scope="col">Notes</th>
                        <th scope="col">Action</th>
                    </tr>

                </thead>

                <tbody id="plot31a-allocation-rows">

                    <?php foreach (
                        $allocations as $index => $allocation
                    ) {

                        plot31a_render_allocation_row(
                            $index,
                            $allocation
                        );
                    } ?>

                </tbody>

            </table>

        </div>

        <p>

            <button type="button"
                    id="plot31a-add-allocation"
                    class="button">

                Add allocation

            </button>

        </p>

        <template id="plot31a-allocation-template">

            <?php plot31a_render_allocation_row(
                '__INDEX__'
            ); ?>

        </template>

        <input type="hidden"
               name="plot31a_allocations_complete"
               value="1">
    
        <?php submit_button( 'Save allocations' ); ?>
    
    </form>

    </div>

    <script>
    (function () {

        const table = document.getElementById(
            'plot31a-allocation-rows'
        );

        const template = document.getElementById(
            'plot31a-allocation-template'
        );

        const addButton = document.getElementById(
            'plot31a-add-allocation'
        );

        if (!table || !template || !addButton) {
            return;
        }

        let nextIndex = table.rows.length;

        function refreshDestinationFields(row) {

    const type = row.querySelector(
        '.plot31a-allocation-type'
    );

    if (!type) {
        return;
    }

    row.querySelectorAll(
        '[data-allocation-destination]'
    ).forEach(function (section) {

        section.hidden =
            section.dataset.allocationDestination
            !== type.value;
    });
}

Array.from(table.rows).forEach(
    refreshDestinationFields
);

table.addEventListener('change', function (event) {

    if (!event.target.matches(
        '.plot31a-allocation-type'
    )) {
        return;
    }

    refreshDestinationFields(
        event.target.closest('tr')
    );
});

        addButton.addEventListener('click', function () {

            const row = template.content.cloneNode(true);

            row.querySelectorAll('[name]').forEach(
                function (field) {

                    field.name = field.name.replace(
                        '__INDEX__',
                        String(nextIndex)
                    );
                }
            );

            nextIndex++;

            table.appendChild(row);
            refreshDestinationFields(
    table.lastElementChild
);
        });

        table.addEventListener('click', function (event) {

            const button = event.target.closest(
                '.plot31a-remove-allocation'
            );

            if (!button) {
                return;
            }

            const row = button.closest('tr');

            if (row) {
                row.remove();
            }
        });

    })();
    </script>

    <?php
}
/**
 * Retrieve available allocation destinations.
 */
function plot31a_expense_destination_options( $type ) {

    static $cache = array();

    $post_types = array(
        'feature' => 'plot31a_feature',
        'crop_season' => 'plot31a_crop',
        'equipment' => 'plot31a_equipment',
    );

    if ( ! isset( $post_types[ $type ] ) ) {
        return array();
    }

    if ( isset( $cache[ $type ] ) ) {
        return $cache[ $type ];
    }

    $posts = get_posts( array(
        'post_type' => $post_types[ $type ],
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ) );

    $options = array();

    foreach ( $posts as $post ) {

        $options[ $post->ID ] = $post->post_title;
    }

    natcasesort( $options );

    $cache[ $type ] = $options;

    return $options;
}

/**
 * Render a destination record dropdown.
 */
function plot31a_render_destination_select(
    $name,
    $type,
    $selected_id,
    $label
) {

    $options = plot31a_expense_destination_options(
        $type
    );

    ?>

    <label>

        <?php echo esc_html( $label ); ?>

        <br>

        <select name="<?php echo esc_attr( $name ); ?>"
                style="max-width:100%;">

            <option value="">Select destination</option>

            <?php foreach (
                $options as $id => $title
            ) : ?>

                <option
                    value="<?php echo esc_attr( $id ); ?>"
                    <?php selected( $selected_id, $id ); ?>>

                    <?php echo esc_html( $title ); ?>

                </option>

            <?php endforeach; ?>

        </select>

    </label>

    <?php
}
/**
 * Render fields associated with each allocation type.
 */
function plot31a_render_allocation_destination_fields(
    $prefix,
    $allocation
) {

    ?>

    <div data-allocation-destination="feature"
         hidden>

        <?php plot31a_render_destination_select(
            $prefix . '[feature_id]',
            'feature',
            ( $allocation['type'] ?? '' ) === 'feature'
                ? ( $allocation['target_id'] ?? '' )
                : '',
            'Plot feature'
        ); ?>

    </div>

    <div data-allocation-destination="crop_season"
         hidden>

        <?php plot31a_render_destination_select(
            $prefix . '[crop_id]',
            'crop_season',
            ( $allocation['type'] ?? '' ) === 'crop_season'
                ? ( $allocation['target_id'] ?? '' )
                : '',
            'Crop'
        ); ?>

        <p>

            <label>

                Growing season

                <br>

                <input type="number"
                       name="<?php echo esc_attr(
                           $prefix . '[season]'
                       ); ?>"
                       min="1900"
                       max="2200"
                       placeholder="YYYY"
                       style="width:100px;"
                       value="<?php echo esc_attr(
                           $allocation['season'] ?? ''
                       ); ?>">

            </label>

        </p>

    </div>

    <div data-allocation-destination="equipment"
         hidden>

        <?php plot31a_render_destination_select(
            $prefix . '[equipment_id]',
            'equipment',
            ( $allocation['type'] ?? '' ) === 'equipment'
                ? ( $allocation['target_id'] ?? '' )
                : '',
            'Equipment'
        ); ?>

    </div>

    <div data-allocation-destination="shared"
         hidden>

        Shared supplies — no individual
        destination required.

    </div>

    <div data-allocation-destination="general"
         hidden>

        General expenditure associated
        with the allotment.

    </div>

    <?php
}
/**
 * Save validated cost allocations.
 */
add_action(
    'admin_post_plot31a_save_allocations',
    'plot31a_save_allocations'
);

function plot31a_save_allocations() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' )
    ) {
        wp_die( 'Access denied.' );
    }

    $purchase_id =
        isset( $_POST['purchase_id'] ) &&
        is_string( $_POST['purchase_id'] )
            ? absint( $_POST['purchase_id'] )
            : 0;

    $item_id =
        isset( $_POST['item_id'] ) &&
        is_string( $_POST['item_id'] )
            ? sanitize_text_field(
                wp_unslash( $_POST['item_id'] )
              )
            : '';

    if (
        'plot31a_purchase' !== get_post_type(
            $purchase_id
        ) ||
        'trash' === get_post_status( $purchase_id ) ||
        ! current_user_can( 'edit_post', $purchase_id )
    ) {
        wp_die( 'Access denied.' );
    }

    check_admin_referer(
        'plot31a_save_allocations_' .
        $purchase_id . '_' . $item_id,
        'plot31a_allocation_nonce'
    );

    $redirect = function ( $result ) use (
        $purchase_id,
        $item_id
    ) {

        wp_safe_redirect(
            add_query_arg(
                'allocation_result',
                $result,
                plot31a_allocation_editor_url(
                    $purchase_id,
                    $item_id
                )
            )
        );

        exit;
    };

    /**
     * Retrieve the current purchase items.
     */
    $items = get_post_meta(
        $purchase_id,
        '_plot31a_purchase_items',
        true
    );

    if ( ! is_array( $items ) ) {
        wp_die( 'Expense items not found.' );
    }

    $original_items = $items;

    $item_index = null;

    foreach ( $items as $index => $item ) {

        if ( ( $item['id'] ?? '' ) === $item_id ) {

            $item_index = $index;

            break;
        }
    }

    if ( null === $item_index ) {
        wp_die( 'Expense item not found.' );
    }

    $item = $items[ $item_index ];

    /**
     * Prevent stale submissions.
     */
    $version =
        isset( $_POST['item_version'] ) &&
        is_string( $_POST['item_version'] )
            ? sanitize_text_field(
                wp_unslash( $_POST['item_version'] )
              )
            : '';

    if (
        $version !==
        hash( 'sha256', serialize( $item ) )
    ) {
        $redirect( 'conflict' );
    }

    /**
     * Check that the complete form was submitted.
     */
    if (
        ! isset( $_POST['plot31a_allocations_complete'] ) ||
        '1' !== $_POST['plot31a_allocations_complete']
    ) {
        $redirect( 'invalid' );
    }

    $submitted = isset( $_POST['plot31a_allocations'] )
        ? wp_unslash( $_POST['plot31a_allocations'] )
        : array();

    if (
        ! is_array( $submitted ) ||
        count( $submitted ) > 100
    ) {
        $redirect( 'invalid' );
    }

    $types = plot31a_expense_allocation_types();

    $bases = plot31a_expense_allocation_bases();

    $old_allocations = array();

    foreach (
        $item['allocations'] ?? array()
        as $allocation
    ) {

        $old_allocations[ $allocation['id'] ] =
            $allocation;
    }

    $allocations = array();
    $used_ids = array();
    $allocated_total = 0;

    foreach ( $submitted as $row ) {

        if ( ! is_array( $row ) ) {
            $redirect( 'invalid' );
        }

        $values = array();

        foreach ( array(
            'id',
            'type',
            'basis',
            'amount',
            'notes',
            'feature_id',
            'crop_id',
            'equipment_id',
            'season'
        ) as $key ) {

            if (
                ! isset( $row[ $key ] ) ||
                ! is_string( $row[ $key ] )
            ) {
                $redirect( 'invalid' );
            }

            $values[ $key ] = sanitize_text_field(
                $row[ $key ]
            );
        }

        /**
         * Ignore empty new rows.
         */
        if (
            '' === $values['id'] &&
            '' === $values['type'] &&
            '' === $values['amount'] &&
            '' === $values['notes']
        ) {
            continue;
        }

        if (
            ! isset( $types[ $values['type'] ] ) ||
            ! isset( $bases[ $values['basis'] ] )
        ) {
            $redirect( 'invalid' );
        }

        /**
         * Validate the allocated amount.
         */
        $amount = plot31a_expense_amount_to_pence(
            $values['amount']
        );

        if (
            null === $amount ||
            false === $amount ||
            $amount <= 0
        ) {
            $redirect( 'invalid' );
        }

        /**
         * Validate the selected destination.
         */
        $target_id = 0;
        $season = '';

        switch ( $values['type'] ) {

            case 'feature':

                $target_id = absint(
                    $values['feature_id']
                );

                break;

            case 'crop_season':

                $target_id = absint(
                    $values['crop_id']
                );

                $season = $values['season'];

                if (
                    ! preg_match(
                        '/^\d{4}$/D',
                        $season
                    ) ||
                    (int) $season < 1900 ||
                    (int) $season > 2200
                ) {
                    $redirect( 'invalid' );
                }

                break;

            case 'equipment':

                $target_id = absint(
                    $values['equipment_id']
                );

                break;
        }

        if ( in_array(
            $values['type'],
            array(
                'feature',
                'crop_season',
                'equipment'
            ),
            true
        ) ) {

            $options =
                plot31a_expense_destination_options(
                    $values['type']
                );

            if (
                ! $target_id ||
                ! isset( $options[ $target_id ] )
            ) {
                $redirect( 'invalid' );
            }
        }

        /**
         * Preserve allocation identifiers.
         */
        $id = $values['id'];

        if ( '' === $id ) {

            $id = wp_generate_uuid4();

        } elseif (
            ! isset( $old_allocations[ $id ] ) ||
            isset( $used_ids[ $id ] )
        ) {
            $redirect( 'invalid' );
        }

        $used_ids[ $id ] = true;

        $allocated_total += $amount;

        $allocations[] = array(
            'id' => $id,
            'type' => $values['type'],
            'target_id' => $target_id,
            'season' => $season,
            'basis' => $values['basis'],
            'amount_pence' => $amount,
            'notes' => $values['notes'],
        );
    }

    /**
     * Validate the overall allocated cost.
     */
    $item_total = $item['total_pence'] ?? null;

    if (
        null === $item_total ||
        '' === $item_total
    ) {

        if ( $allocated_total > 0 ) {
            $redirect( 'unknown_cost' );
        }

    } elseif (
        $allocated_total > (int) $item_total
    ) {

        $redirect( 'over_allocated' );
    }

    /**
     * Save the allocations only after validation.
     */
    $items[ $item_index ]['allocations'] =
        $allocations;

    if ( $items !== $original_items ) {

        $updated = update_post_meta(
            $purchase_id,
            '_plot31a_purchase_items',
            wp_slash( $items ),
            $original_items
        );

        if ( false === $updated ) {
            $redirect( 'conflict' );
        }
    }

    $redirect( 'saved' );
}
/**
 * Display allocation saving results.
 */
function plot31a_render_allocation_notice() {

    $result =
        isset( $_GET['allocation_result'] ) &&
        is_string( $_GET['allocation_result'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['allocation_result']
                )
              )
            : '';

    $messages = array(

        'saved' =>
            'Cost allocations saved successfully.',

        'invalid' =>
            'Allocations were not saved. Please check ' .
            'the destination, amount and growing season.',

        'over_allocated' =>
            'Allocations were not saved because the ' .
            'total exceeds the original expense item cost.',

        'unknown_cost' =>
            'Allocations cannot be made until the ' .
            'original expense item cost is known.',

        'conflict' =>
            'Allocations were not saved because the ' .
            'expense item changed or the update failed. ' .
            'Please review the current information and retry.',
    );

    if ( ! isset( $messages[ $result ] ) ) {
        return;
    }

    $class = 'saved' === $result
        ? 'notice notice-success'
        : 'notice notice-error';

    ?>

    <div class="<?php echo esc_attr( $class ); ?>">

        <p>
            <?php echo esc_html(
                $messages[ $result ]
            ); ?>
        </p>

    </div>

    <?php
}

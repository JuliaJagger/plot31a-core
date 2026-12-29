<?php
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

/** Gift markers are optional; older expense records remain ordinary purchases. */
function plot31a_expense_item_is_gift( $item ) {
    return ! empty( $item['gift'] );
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
                   class="plot31a-item-total"
                   <?php if ( plot31a_expense_item_is_gift( $item ) ) echo 'readonly'; ?>
                   placeholder="0.00"
                   style="width:90px;"
                   value="<?php echo esc_attr(
                       plot31a_expense_pence_to_amount(
                           plot31a_expense_item_is_gift( $item ) ? 0 : ( $item['total_pence'] ?? '' )
                       )
                   ); ?>">

        </td>

        <td>
            <label>
                <input type="checkbox" class="plot31a-item-gift"
                       name="<?php echo esc_attr( $prefix . '[gift]' ); ?>"
                       value="1" <?php checked( plot31a_expense_item_is_gift( $item ) ); ?>>
                Gift
            </label>
            <input type="text" class="plot31a-gift-note"
                   name="<?php echo esc_attr( $prefix . '[gift_note]' ); ?>"
                   aria-label="Gift note (private)" placeholder="Who gifted it? (private)"
                   style="width:100%;min-width:140px;"
                   maxlength="500"
                   value="<?php echo esc_attr( $item['gift_note'] ?? '' ); ?>">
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
        Quantity and unit are optional. Tick Gift for an item you received without paying.
        Its cost becomes £0.00. Gift notes are for your records only.
        For a gift-only purchase, enter £0.00 as the total amount paid above.
    </p>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped"
               style="min-width:900px;">

            <thead>

                <tr>
                    <th scope="col">Item description</th>
                    <th scope="col">Category</th>
                    <th scope="col">Quantity</th>
                    <th scope="col">Unit</th>
                    <th scope="col">Line total (£)</th>
                    <th scope="col">Gift</th>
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

        function refreshGift(row, changed) {
            const gift = row.querySelector('.plot31a-item-gift'),
                amount = row.querySelector('.plot31a-item-total'),
                note = row.querySelector('.plot31a-gift-note');
            if (!gift || !amount || !note) return;
            if (gift.checked) {
                if (changed) amount.dataset.previousAmount = amount.value;
                amount.value = '0.00';
                amount.readOnly = true;
            } else {
                amount.readOnly = false;
                if (changed && 'previousAmount' in amount.dataset) {
                    amount.value = amount.dataset.previousAmount;
                    delete amount.dataset.previousAmount;
                }
            }
            note.hidden = !gift.checked;
        }
        Array.from(table.rows).forEach(row => refreshGift(row, false));
        table.addEventListener('change', function (event) {
            if (event.target.matches('.plot31a-item-gift')) {
                refreshGift(event.target.closest('tr'), true);
            }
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
            refreshGift(table.lastElementChild, false);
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

        // An absent checkbox means an ordinary (non-gift) item.
        $gift = $row['gift'] ?? '0';
        $gift_note = $row['gift_note'] ?? '';
        if ( ! is_string( $gift ) || ! in_array( $gift, array( '0', '1' ), true ) || ! is_string( $gift_note ) ) {
            plot31a_expense_items_save_error();
            return;
        }
        $is_gift = '1' === $gift;
        $gift_note = $is_gift ? sanitize_text_field( $gift_note ) : '';

        /**
         * Ignore completely empty new rows.
         */
        if (
            '' === $values['id'] &&
            '' === $values['description'] &&
            '' === $values['category'] &&
            '' === $values['quantity'] &&
            '' === $values['unit'] &&
            '' === $values['total'] && ! $is_gift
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
        $total = $is_gift ? 0 : plot31a_expense_amount_to_pence(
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
                'gift' => $is_gift,
                'gift_note' => $gift_note,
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
        wp_slash( $items )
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

        <table class="plot31a-table plot31a-table--data widefat">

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
                                    plot31a_expense_display_amount(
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
                            plot31a_expense_display_amount(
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
                                    plot31a_expense_display_amount(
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

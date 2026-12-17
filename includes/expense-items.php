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

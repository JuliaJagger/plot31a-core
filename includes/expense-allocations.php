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
    
    <?php plot31a_render_purchase_allocation_summary(
        $post->ID
    ); ?>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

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
                            <?php if ( plot31a_expense_item_is_gift( $item ) ) : ?>
                                <span> (Gift)</span>
                            <?php endif; ?>

                        <?php plot31a_render_item_allocation_breakdown(
                            $item
                        ); ?>
                            
                        </td>

                        <td>

                            <?php echo esc_html(
                                null === $summary['total'] ||
                                '' === $summary['total']
                                    ? 'Unknown'
                                    : '£' .
                                        plot31a_expense_display_amount(
                                            $summary['total']
                                        )
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                '£' .
                                plot31a_expense_display_amount(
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
                                      plot31a_expense_display_amount(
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
    $allocation = array(),
    $zero_cost = false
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
                   <?php if ( $zero_cost ) echo 'readonly'; ?>
                   placeholder="0.00"
                   value="<?php echo esc_attr(
                       plot31a_expense_pence_to_amount(
                           $allocation['amount_pence'] ?? ( $zero_cost ? 0 : '' )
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

if ( ! $purchase_id && '' === $item_id ) {

    ?>

    <div class="wrap">

        <h1>Manage Cost Allocations</h1>

        <p>
            To manage cost allocations, open a purchase
            and select Manage allocations alongside
            the relevant expense item.
        </p>

        <a class="button button-primary"
           href="<?php echo esc_url(
               admin_url(
                   'edit.php?post_type=plot31a_purchase'
               )
           ); ?>">

            View Purchases

        </a>

    </div>

    <?php

    return;
}
    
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
    $zero_cost = null !== $summary['total'] && '' !== $summary['total'] && 0 === (int) $summary['total'];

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
                        plot31a_expense_display_amount(
                            $summary['total']
                        )
            ); ?>

        </h2>

        <?php if ( plot31a_expense_item_is_gift( $item ) ) : ?><p><strong>Gift — £0.00 paid</strong></p><?php endif; ?>
        <h2>Cost allocations</h2>
        <?php if ( $zero_cost ) : ?><p>Optional: assign this free item to a destination. The allocated amount stays £0.00; no allocation is required for financial reconciliation.</p><?php endif; ?>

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

            <table class="plot31a-table plot31a-table--data widefat striped"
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
                            $allocation,
                            $zero_cost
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
                '__INDEX__', array(), $zero_cost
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

        <p>

            <label>

                Expenditure purpose

                <br>

                <select name="<?php echo esc_attr(
                    $prefix . '[feature_purpose]'
                ); ?>">

                    <?php foreach (
                        plot31a_feature_expense_purposes()
                        as $key => $label
                    ) : ?>

                        <option
                            value="<?php echo esc_attr(
                                $key
                            ); ?>"
                            <?php selected(
                                $allocation['purpose']
                                ?? 'unspecified',
                                $key
                            ); ?>>

                            <?php echo esc_html(
                                $label
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </label>

        </p>
        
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
    $item_total = $item['total_pence'] ?? null;
    $zero_cost = null !== $item_total && '' !== $item_total && 0 === (int) $item_total;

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
            'season',
            'feature_purpose'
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
            ( '' === $values['amount'] || ( $zero_cost && 0 === plot31a_expense_amount_to_pence( $values['amount'] ) ) ) &&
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
            $amount < 0 ||
            ( 0 === $amount && ! $zero_cost )
        ) {
            $redirect( 'invalid' );
        }

        /**
         * Validate the selected destination.
         */
        $target_id = 0;
        $season = '';

    $purpose = '';

    if ( 'feature' === $values['type'] ) {
    
        $purposes =
            plot31a_feature_expense_purposes();
    
        if ( ! isset(
            $purposes[ $values['feature_purpose'] ]
        ) ) {
    
            $redirect( 'invalid' );
        }
    
        $purpose = $values['feature_purpose'];
    }
        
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
            'purpose' => $purpose,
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
/**
 * Generate a readable allocation destination label.
 */
function plot31a_allocation_destination_label(
    $allocation
) {

    $type = $allocation['type'] ?? '';

    $target_id = absint(
        $allocation['target_id'] ?? 0
    );

    if ( 'shared' === $type ) {

        return 'Shared supplies';
    }

    if ( 'general' === $type ) {

        return 'General plot costs';
    }

    $post_types = array(
        'feature' => 'plot31a_feature',
        'crop_season' => 'plot31a_crop',
        'equipment' => 'plot31a_equipment',
    );

    if ( ! isset( $post_types[ $type ] ) ) {

        return 'Unknown allocation destination';
    }

    $target = $target_id
        ? get_post( $target_id )
        : null;

    if (
        ! $target ||
        $target->post_type !== $post_types[ $type ]
    ) {

        return 'Unavailable destination (ID: ' .
            $target_id . ')';
    }

    $label = $target->post_title;

    if ( 'crop_season' === $type ) {

        $label .= ' — ' .
            ( $allocation['season'] ?? 'Unknown season' );
    }

    if ( 'publish' !== $target->post_status ) {

        $label .= ' (unavailable)';
    }

    return $label;
}
/**
 * Display the allocation breakdown for an expense item.
 */
function plot31a_render_item_allocation_breakdown(
    $item
) {

    $allocations = $item['allocations'] ?? array();

    if ( empty( $allocations ) ) {
        return;
    }

    $bases = plot31a_expense_allocation_bases();

    ?>

    <ul style="margin:8px 0 0 14px;
               font-size:12px;">

        <?php foreach ( $allocations as $allocation ) : ?>

            <li style="margin-bottom:5px;">

                <?php echo esc_html(
                    plot31a_allocation_destination_label(
                        $allocation
                    )
                ); ?>

                —

                <strong>

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $allocation['amount_pence']
                        )
                    ); ?>

                </strong>

                <?php if (
                    'estimated' ===
                    ( $allocation['basis'] ?? '' )
                ) : ?>

                    <span style="color:#996800;">
                        (Estimated)
                    </span>

                <?php endif; ?>

                <?php if (
                    ! empty( $allocation['notes'] )
                ) : ?>

                    <div style="color:#646970;">

                        <?php echo esc_html(
                            $allocation['notes']
                        ); ?>

                    </div>

                <?php endif; ?>

            </li>

        <?php endforeach; ?>

    </ul>

    <?php
}
/**
 * Aggregate allocation statistics for a purchase.
 */
function plot31a_purchase_allocation_summary(
    $purchase_id
) {

    $items = get_post_meta(
        $purchase_id,
        '_plot31a_purchase_items',
        true
    );

    $items = is_array( $items )
        ? $items
        : array();

    $summary = array(
        'item_count' => count( $items ),
        'known_item_costs' => 0,
        'allocated' => 0,
        'unallocated' => 0,
        'unknown_costs' => 0,
        'estimated_allocations' => 0,
        'over_allocated' => 0,
    );

    foreach ( $items as $item ) {

        $details =
            plot31a_expense_item_allocation_summary(
                $item
            );

        $summary['allocated'] +=
            $details['allocated'];

        if (
            null === $details['total'] ||
            '' === $details['total']
        ) {

            $summary['unknown_costs']++;

        } else {

            $summary['known_item_costs'] +=
                $details['total'];

            $summary['unallocated'] += max(
                0,
                $details['remaining']
            );

            $summary['over_allocated'] += max(
                0,
                -$details['remaining']
            );
        }

        foreach (
            $item['allocations'] ?? array()
            as $allocation
        ) {

            if (
                'estimated' ===
                ( $allocation['basis'] ?? '' )
            ) {

                $summary['estimated_allocations'] +=
                    $allocation['amount_pence'];
            }
        }
    }

    return $summary;
}
/**
 * Render allocation totals for a purchase.
 */
function plot31a_render_purchase_allocation_summary(
    $purchase_id
) {

    $summary =
        plot31a_purchase_allocation_summary(
            $purchase_id
        );

    $figures = array(
        'Recorded item costs' =>
            $summary['known_item_costs'],
        'Allocated cost' =>
            $summary['allocated'],
        'Unallocated recorded cost' =>
            $summary['unallocated'],
    );

    ?>

    <div style="display:flex;
                flex-wrap:wrap;
                gap:12px;
                margin:15px 0;">

        <?php foreach (
            $figures as $label => $amount
        ) : ?>

            <div style="background:#f6f7f7;
                        border:1px solid #ccd0d4;
                        padding:12px;
                        min-width:155px;">

                <strong>

                    <?php echo esc_html( $label ); ?>

                </strong>

                <p style="font-size:24px;
                          font-weight:bold;
                          margin:10px 0;">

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

    <?php if ( $summary['unknown_costs'] > 0 ) : ?>

        <p style="color:#996800;">

            <?php echo esc_html(
                $summary['unknown_costs']
            ); ?>

            expense item(s) have unknown costs.
            Allocation totals are incomplete.

        </p>

    <?php endif; ?>

    <?php if (
        $summary['estimated_allocations'] > 0
    ) : ?>

        <p>

            Includes

            <?php echo esc_html(
                '£' .
                plot31a_expense_display_amount(
                    $summary['estimated_allocations']
                )
            ); ?>

            in estimated allocations.

        </p>

    <?php endif; ?>

    <?php if ( $summary['over_allocated'] > 0 ) : ?>

        <p style="color:#b32d2e;">
            One or more expense items are over-allocated
            and require review.
        </p>

    <?php endif; ?>

    <?php
}
/**
 * Available purposes for feature expenditure.
 */
function plot31a_feature_expense_purposes() {

    return array(
        'construction' => 'Initial construction',
        'upgrade' => 'Upgrade or improvement',
        'maintenance' => 'Maintenance and repairs',
        'operation' => 'Growing and operation',
        'other' => 'Other',
        'unspecified' => 'Not specified',
    );
}

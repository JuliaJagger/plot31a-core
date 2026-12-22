<?php
/**
 * Plot31a - Expenses and Purchase Records.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the private Purchase content type.
 */
add_action( 'init', 'plot31a_register_purchases' );

function plot31a_register_purchases() {

    $capabilities = array();

    foreach ( array(
        'edit_post',
        'read_post',
        'delete_post',
        'edit_posts',
        'edit_others_posts',
        'publish_posts',
        'read_private_posts',
        'delete_posts',
        'delete_private_posts',
        'delete_published_posts',
        'delete_others_posts',
        'edit_private_posts',
        'edit_published_posts',
        'create_posts'
    ) as $capability ) {

        $capabilities[ $capability ] = 'manage_options';
    }

    register_post_type(
        'plot31a_purchase',
        array(

            'labels' => array(
                'name' => 'Purchases',
                'singular_name' => 'Purchase',
                'menu_name' => 'Expenses',
                'add_new' => 'Add Purchase',
                'add_new_item' => 'Add New Purchase',
                'edit_item' => 'Edit Purchase',
                'new_item' => 'New Purchase',
                'all_items' => 'Expenses',
                'search_items' => 'Search Purchases',
                'not_found' => 'No purchases recorded.',
                'not_found_in_trash' =>
                    'No purchases found in Trash.',
            ),

            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => 'plot31a-dashboard',
            'show_in_rest' => false,
            'show_in_nav_menus' => false,
            'exclude_from_search' => true,
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,

            'supports' => array(
                'title',
                'editor',
            ),

            'capabilities' => $capabilities,
            'map_meta_cap' => false,
        )
    );
}
/**
 * Convert a pounds amount into integer pence.
 *
 * Blank = unknown.
 * False = invalid.
 */
function plot31a_expense_amount_to_pence( $amount ) {

    $amount = trim( $amount );

    if ( '' === $amount ) {
        return null;
    }

    if ( ! preg_match(
        '/^(\d{1,6})(?:\.(\d{1,2}))?$/D',
        $amount,
        $parts
    ) ) {
        return false;
    }

    $pounds = (int) $parts[1];

    $pence = isset( $parts[2] )
        ? (int) str_pad(
            $parts[2],
            2,
            '0',
            STR_PAD_RIGHT
          )
        : 0;

    return ( $pounds * 100 ) + $pence;
}

/**
 * Convert stored pence into a pounds amount.
 */
function plot31a_expense_pence_to_amount( $pence ) {

    if ( '' === $pence || null === $pence ) {
        return '';
    }

    $pence = (int) $pence;

    return intdiv( $pence, 100 ) . '.' .
        str_pad(
            (string) ( $pence % 100 ),
            2,
            '0',
            STR_PAD_LEFT
        );
}

/**
 * Format stored pence for display in GBP (without the currency symbol).
 * Keep the ungrouped converter for editable values and saving forms.
 */
function plot31a_expense_display_amount( $pence ) {

    if ( '' === $pence || null === $pence ) {
        return '';
    }

    $pence = (int) $pence;
    $pounds = number_format(
        abs( intdiv( $pence, 100 ) ),
        0,
        '.',
        ','
    );

    return ( $pence < 0 ? '-' : '' ) . $pounds . '.' .
        str_pad(
            (string) abs( $pence % 100 ),
            2,
            '0',
            STR_PAD_LEFT
        );
}

/**
 * Register the Purchase Details box.
 */
add_action(
    'add_meta_boxes_plot31a_purchase',
    'plot31a_add_purchase_details_box'
);

function plot31a_add_purchase_details_box() {

    add_meta_box(
        'plot31a_purchase_details',
        'Purchase Details',
        'plot31a_render_purchase_details',
        'plot31a_purchase',
        'normal',
        'high'
    );
}

/**
 * Render purchase information.
 */
function plot31a_render_purchase_details( $post ) {

    wp_nonce_field(
        'plot31a_save_purchase',
        'plot31a_purchase_nonce'
    );

    $date = get_post_meta(
        $post->ID,
        '_plot31a_purchase_date',
        true
    );

    $supplier = get_post_meta(
        $post->ID,
        '_plot31a_purchase_supplier',
        true
    );

    $total = get_post_meta(
        $post->ID,
        '_plot31a_purchase_total_pence',
        true
    );

    $reference = get_post_meta(
        $post->ID,
        '_plot31a_purchase_reference',
        true
    );

    ?>

    <table class="plot31a-table plot31a-table--form form-table">

        <tr>

            <th scope="row">

                <label for="plot31a_purchase_date">
                    Purchase date
                </label>

            </th>

            <td>

                <input type="text"
                       id="plot31a_purchase_date"
                       name="plot31a_purchase[date]"
                       placeholder="DD/MM/YYYY"
                       value="<?php echo esc_attr(
                           plot31a_event_display_date( $date )
                       ); ?>">

                <p class="description">
                    Enter DD/MM/YYYY, MM/YYYY or YYYY.
                    Leave blank if unknown.
                </p>

            </td>

        </tr>

        <tr>

            <th scope="row">

                <label for="plot31a_purchase_supplier">
                    Supplier
                </label>

            </th>

            <td>

                <input type="text"
                       id="plot31a_purchase_supplier"
                       name="plot31a_purchase[supplier]"
                       class="regular-text"
                       maxlength="200"
                       value="<?php echo esc_attr(
                           $supplier
                       ); ?>">

            </td>

        </tr>

        <tr>

            <th scope="row">

                <label for="plot31a_purchase_total">
                    Total amount paid (£)
                </label>

            </th>

            <td>

                <input type="text"
                       inputmode="decimal"
                       id="plot31a_purchase_total"
                       name="plot31a_purchase[total]"
                       placeholder="0.00"
                       value="<?php echo esc_attr(
                           plot31a_expense_pence_to_amount(
                               $total
                           )
                       ); ?>">

                <p class="description">
                    Enter the total paid for the purchase.
                    Use numbers and a decimal point only.
                    Leave blank if unknown.
                </p>

            </td>

        </tr>

        <tr>

            <th scope="row">

                <label for="plot31a_purchase_reference">
                    Receipt / order reference
                </label>

            </th>

            <td>

                <input type="text"
                       id="plot31a_purchase_reference"
                       name="plot31a_purchase[reference]"
                       class="regular-text"
                       maxlength="200"
                       value="<?php echo esc_attr(
                           $reference
                       ); ?>">

                <p class="description">
                    Optional receipt number, invoice number
                    or order reference.
                </p>

            </td>

        </tr>

    </table>

    <?php
}
/**
 * Validate and save purchase information.
 */
add_action(
    'save_post_plot31a_purchase',
    'plot31a_save_purchase_details'
);

function plot31a_save_purchase_details( $post_id ) {

    if (
        ! current_user_can( 'manage_options' ) ||
        ! current_user_can( 'edit_post', $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        wp_is_post_autosave( $post_id ) ||
        ! isset( $_POST['plot31a_purchase_nonce'] ) ||
        ! is_string( $_POST['plot31a_purchase_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_purchase_nonce']
                )
            ),
            'plot31a_save_purchase'
        ) ||
        ! isset( $_POST['plot31a_purchase'] ) ||
        ! is_array( $_POST['plot31a_purchase'] )
    ) {
        return;
    }

    $submitted = wp_unslash(
        $_POST['plot31a_purchase']
    );

    $values = array();

    foreach ( array(
        'date',
        'supplier',
        'total',
        'reference'
    ) as $key ) {

        if (
            ! isset( $submitted[ $key ] ) ||
            ! is_string( $submitted[ $key ] )
        ) {
            return;
        }

        $values[ $key ] = sanitize_text_field(
            $submitted[ $key ]
        );
    }

    $date = plot31a_event_date_to_storage(
        $values['date']
    );

    $total = plot31a_expense_amount_to_pence(
        $values['total']
    );

    if ( false === $date || false === $total ) {

        add_filter(
            'redirect_post_location',
            function ( $location ) {

                return add_query_arg(
                    'plot31a_purchase_error',
                    '1',
                    $location
                );
            }
        );

        return;
    }

    update_post_meta(
        $post_id,
        '_plot31a_purchase_date',
        $date
    );

    update_post_meta(
        $post_id,
        '_plot31a_purchase_supplier',
        $values['supplier']
    );

    update_post_meta(
        $post_id,
        '_plot31a_purchase_total_pence',
        null === $total ? '' : $total
    );

    update_post_meta(
        $post_id,
        '_plot31a_purchase_reference',
        $values['reference']
    );
}

/**
 * Display purchase validation errors.
 */
add_action(
    'admin_notices',
    'plot31a_purchase_validation_notice'
);

function plot31a_purchase_validation_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_purchase' !== $screen->post_type ||
        ! isset( $_GET['plot31a_purchase_error'] ) ||
        '1' !== $_GET['plot31a_purchase_error']
    ) {
        return;
    }

    ?>

    <div class="notice notice-error is-dismissible">

        <p>
            Purchase details were not saved.
            Please check the purchase date and
            total amount paid.
        </p>

    </div>

    <?php
}
/**
 * Custom columns for the Purchases list.
 */
add_filter(
    'manage_plot31a_purchase_posts_columns',
    'plot31a_purchase_columns'
);

function plot31a_purchase_columns( $columns ) {

    return array(
        'cb' => $columns['cb'],
        'title' => 'Purchase',
        'purchase_date' => 'Purchase date',
        'supplier' => 'Supplier',
        'total_paid' => 'Total paid',
        'reconciliation' => 'Reconciliation',
        'reference' => 'Reference',
    );
}

/**
 * Display custom Purchase list columns.
 */
add_action(
    'manage_plot31a_purchase_posts_custom_column',
    'plot31a_purchase_column_content',
    10,
    2
);

function plot31a_purchase_column_content(
    $column,
    $post_id
) {

    if ( 'purchase_date' === $column ) {

        $date = get_post_meta(
            $post_id,
            '_plot31a_purchase_date',
            true
        );

        echo esc_html(
            plot31a_event_display_date( $date )
            ?: 'Unknown'
        );

    } elseif ( 'supplier' === $column ) {

        $supplier = get_post_meta(
            $post_id,
            '_plot31a_purchase_supplier',
            true
        );

        echo esc_html(
            '' !== $supplier
                ? $supplier
                : 'Not recorded'
        );

    } elseif ( 'total_paid' === $column ) {

        $total = get_post_meta(
            $post_id,
            '_plot31a_purchase_total_pence',
            true
        );

        echo esc_html(
            '' !== $total
                ? '£' .
                    plot31a_expense_display_amount( $total )
                : 'Not recorded'
        );

    } elseif ( 'reconciliation' === $column ) {
    
        $data = plot31a_purchase_reconciliation(
            $post_id
        );
    
        $statuses = plot31a_reconciliation_statuses();
    
        echo esc_html(
            $statuses[ $data['status'] ]
            ?? 'Unknown'
        );
    
    } elseif ( 'reference' === $column ) {

        $reference = get_post_meta(
            $post_id,
            '_plot31a_purchase_reference',
            true
        );

        echo esc_html(
            '' !== $reference
                ? $reference
                : '—'
        );
    }
}

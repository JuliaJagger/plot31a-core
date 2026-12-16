<?php
/**
 * Plot31a - Crop Varieties.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Variety custom post type.
 */
add_action(
    'init',
    'plot31a_register_variety_type'
);

function plot31a_register_variety_type() {

    $labels = array(
        'name'               => 'Crop Varieties',
        'singular_name'      => 'Variety',
        'menu_name'          => 'Crop Varieties',
        'add_new'            => 'Add Variety',
        'add_new_item'       => 'Add New Variety',
        'edit_item'          => 'Edit Variety',
        'new_item'           => 'New Variety',
        'view_item'          => 'View Variety',
        'search_items'       => 'Search Varieties',
        'not_found'          => 'No varieties found.',
        'not_found_in_trash' => 'No varieties found in Trash.',
        'all_items'          => 'Crop Varieties',
    );

    $capabilities = array_fill_keys(
        array(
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
            'create_posts',
        ),
        'manage_options'
    );

    register_post_type(
        'plot31a_variety',
        array(
            'labels'              => $labels,
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => 'plot31a-dashboard',
            'show_in_rest'        => false,
            'show_in_nav_menus'   => false,
            'exclude_from_search' => true,
            'has_archive'         => false,
            'rewrite'             => false,
            'query_var'           => false,
            'map_meta_cap'        => false,
            'capabilities'        => $capabilities,
            'supports'            => array(
                'title',
                'editor',
                'thumbnail',
            ),
        )
    );
}
/**
 * Check whether a parent crop is valid.
 */
function plot31a_variety_valid_crop( $crop_id ) {

    return $crop_id > 0 &&
        'plot31a_crop' === get_post_type( $crop_id ) &&
        'publish' === get_post_status( $crop_id );
}

/**
 * Retrieve the available crops.
 */
function plot31a_variety_available_crops() {

    return get_posts( array(
        'post_type'      => 'plot31a_crop',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );
}

/**
 * Define the variety identification fields.
 */
function plot31a_variety_fields() {

    return array(

        'variety_type' => array(
            'label' => 'Variety type',
            'type'  => 'text',
        ),

        'seed_type' => array(
            'label' => 'Seed type',
            'type'  => 'select',
            'options' => array(
                ''               => 'Not specified',
                'open_pollinated' => 'Open-pollinated',
                'f1_hybrid'       => 'F1 hybrid',
                'not_applicable'  => 'Not applicable',
                'other'           => 'Other',
            ),
        ),

        'growing_notes' => array(
            'label' => 'Plot31a growing notes',
            'type'  => 'textarea',
        ),

    );
}

/**
 * Add the Variety Details meta box.
 */
add_action(
    'add_meta_boxes_plot31a_variety',
    'plot31a_add_variety_meta_box'
);

function plot31a_add_variety_meta_box() {

    add_meta_box(
        'plot31a_variety_details',
        'Variety Details',
        'plot31a_render_variety_meta_box',
        'plot31a_variety',
        'normal',
        'high'
    );
}

/**
 * Display the variety identification fields.
 */
function plot31a_render_variety_meta_box( $post ) {

    wp_nonce_field(
        'plot31a_save_variety_details',
        'plot31a_variety_nonce'
    );

    $crop_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_variety_crop_id',
            true
        )
    );

    ?>

    <p>
        <label for="plot31a_variety_crop_id">
            <strong>Parent crop</strong>
        </label>
    </p>

    <select name="plot31a_variety_crop_id"
            id="plot31a_variety_crop_id"
            class="widefat">

        <option value="0">Select a crop</option>

        <?php foreach (
            plot31a_variety_available_crops() as $crop
        ) : ?>

            <option value="<?php echo esc_attr(
                $crop->ID
            ); ?>"
                <?php selected(
                    $crop_id,
                    $crop->ID
                ); ?>>

                <?php echo esc_html(
                    $crop->post_title
                ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p class="description">
        Select the parent crop before publishing
        this variety.
    </p>

    <?php if (
        $crop_id &&
        ! plot31a_variety_valid_crop( $crop_id )
    ) : ?>

        <p style="color:#b32d2e;">
            The previously linked crop is no longer
            available. Please review this relationship.
        </p>

    <?php endif; ?>

    <?php

    foreach ( plot31a_variety_fields() as $key => $field ) {

        $name = 'plot31a_variety_' . $key;

        $value = get_post_meta(
            $post->ID,
            '_' . $name,
            true
        );

        printf(
            '<p><label for="%s"><strong>%s</strong></label></p>',
            esc_attr( $name ),
            esc_html( $field['label'] )
        );

        if ( 'select' === $field['type'] ) {

            printf(
                '<select name="%s" id="%s" class="widefat">',
                esc_attr( $name ),
                esc_attr( $name )
            );

            foreach ( $field['options'] as $option => $label ) {

                printf(
                    '<option value="%s" %s>%s</option>',
                    esc_attr( $option ),
                    selected( $value, $option, false ),
                    esc_html( $label )
                );
            }

            echo '</select>';

        } elseif ( 'textarea' === $field['type'] ) {

            printf(
                '<textarea name="%s" id="%s"
                    rows="5" class="widefat">%s</textarea>',
                esc_attr( $name ),
                esc_attr( $name ),
                esc_textarea( $value )
            );

        } else {

            printf(
                '<input type="text" name="%s" id="%s"
                    value="%s" class="widefat">',
                esc_attr( $name ),
                esc_attr( $name ),
                esc_attr( $value )
            );
        }
    }
}

/**
 * Validate the variety form submission.
 */
function plot31a_variety_valid_submission() {

    return current_user_can( 'manage_options' ) &&
        isset( $_POST['plot31a_variety_nonce'] ) &&
        is_string( $_POST['plot31a_variety_nonce'] ) &&
        wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_variety_nonce'] )
            ),
            'plot31a_save_variety_details'
        );
}

/**
 * Retrieve the submitted parent crop ID.
 */
function plot31a_variety_submitted_crop() {

    if (
        ! plot31a_variety_valid_submission() ||
        ! isset( $_POST['plot31a_variety_crop_id'] ) ||
        ! is_string( $_POST['plot31a_variety_crop_id'] )
    ) {
        return 0;
    }

    $value = wp_unslash(
        $_POST['plot31a_variety_crop_id']
    );

    return ctype_digit( $value )
        ? absint( $value )
        : 0;
}

/**
 * Prevent publishing a variety without a valid crop.
 */
add_filter(
    'wp_insert_post_data',
    'plot31a_validate_variety_publication',
    10,
    2
);

function plot31a_validate_variety_publication(
    $data,
    $postarr
) {

    if (
        'plot31a_variety' !== $data['post_type'] ||
        ! in_array(
            $data['post_status'],
            array( 'publish', 'future', 'private' ),
            true
        )
    ) {
        return $data;
    }

    $crop_id = plot31a_variety_submitted_crop();

    if ( ! plot31a_variety_valid_crop( $crop_id ) ) {

        $crop_id = absint(
            get_post_meta(
                absint( $postarr['ID'] ?? 0 ),
                '_plot31a_variety_crop_id',
                true
            )
        );
    }

    if ( ! plot31a_variety_valid_crop( $crop_id ) ) {
        $data['post_status'] = 'draft';
    }

    return $data;
}

/**
 * Save the variety identification fields.
 */
add_action(
    'save_post_plot31a_variety',
    'plot31a_save_variety_details'
);

function plot31a_save_variety_details( $post_id ) {

    if (
        ! plot31a_variety_valid_submission() ||
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $crop_id = plot31a_variety_submitted_crop();

    if ( plot31a_variety_valid_crop( $crop_id ) ) {

        update_post_meta(
            $post_id,
            '_plot31a_variety_crop_id',
            $crop_id
        );
    }

    foreach ( plot31a_variety_fields() as $key => $field ) {

        $name = 'plot31a_variety_' . $key;

        if (
            ! isset( $_POST[ $name ] ) ||
            ! is_string( $_POST[ $name ] )
        ) {
            continue;
        }

        $raw_value = wp_unslash( $_POST[ $name ] );

        if ( 'textarea' === $field['type'] ) {

            $value = sanitize_textarea_field( $raw_value );

        } else {

            $value = sanitize_text_field( $raw_value );
        }

        if (
            'select' === $field['type'] &&
            ! array_key_exists(
                $value,
                $field['options']
            )
        ) {
            continue;
        }

        update_post_meta(
            $post_id,
            '_' . $name,
            wp_slash( $value )
        );
    }
}

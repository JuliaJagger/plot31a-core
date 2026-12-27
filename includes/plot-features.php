<?php
/**
 * Plot31a - Plot Features.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Feature types and editable fields.
 */
function plot31a_feature_fields() {

    $feature_types = array(
        'raised_bed' => 'Raised bed',
        'ground_bed' => 'Ground bed',
        'polytunnel' => 'Polytunnel',
        'greenhouse' => 'Greenhouse',
        'compost_bin' => 'Compost bin',
        'container' => 'Container',
        'shed' => 'Shed',
        'water_storage' => 'Water storage',
        'home' => 'Home growing location',
        'other' => 'Other',
    );

    return array(

    'feature_type' => array(
        'label' => 'Current feature type',
        'options' => array(
            'not_yet_built' => 'Not yet built',
        ) + $feature_types,
        'default' => 'other',
    ),

        'intended_feature_type' => array(
            'label' => 'Intended feature type',
            'options' => array(
                '' => 'Not specified',
            ) + $feature_types,
            'default' => '',
        ),

        'temporary_use' => array(
            'label' => 'Temporary use',
            'options' => array(
                '' => 'Normal use',
                'compost' => 'Composting',
            ),
            'default' => '',
        ),

        'construction_status' => array(
            'label' => 'Construction status',
            'options' => array(
                'unknown' => 'Unknown',
                'planned' => 'Planned',
                'under_construction' => 'Under construction',
                'built' => 'Built',
                'filled' => 'Filled',
                'ready' => 'Ready',
                'cancelled' => 'Cancelled',
                'removed' => 'Removed',
                'not_applicable' => 'Not applicable',
            ),
            'default' => 'unknown',
        ),

        'physical_condition' => array(
            'label' => 'Physical condition',
            'options' => array(
                'unknown' => 'Unknown',
                'good' => 'Good',
                'needs_repair' => 'Needs repair',
                'under_repair' => 'Under repair',
                'unusable' => 'Unusable',
                'not_applicable' => 'Not applicable',
            ),
            'default' => 'unknown',
        ),

        'length_cm' => array(
            'label' => 'Length (cm)',
            'type' => 'number',
            'default' => '',
        ),

        'width_cm' => array(
            'label' => 'Width (cm)',
            'type' => 'number',
            'default' => '',
        ),

        'completion_date' => array(
            'label' => 'Construction completion date',
            'type' => 'date',
            'default' => '',
        ),

    );
}

/**
 * Register the private Plot Features content type.
 */
add_action( 'init', 'plot31a_register_features' );

function plot31a_register_features() {

    $capabilities = array();

    foreach ( array(
        'edit_post', 'read_post', 'delete_post',
        'edit_posts', 'edit_others_posts',
        'publish_posts', 'read_private_posts',
        'delete_posts', 'delete_private_posts',
        'delete_published_posts', 'delete_others_posts',
        'edit_private_posts', 'edit_published_posts',
        'create_posts'
    ) as $capability ) {
        $capabilities[ $capability ] = 'manage_options';
    }

    register_post_type( 'plot31a_feature', array(
        'labels' => array(
            'name' => 'Plot Features',
            'singular_name' => 'Plot Feature',
            'add_new_item' => 'Add Plot Feature',
            'edit_item' => 'Edit Plot Feature',
            'all_items' => 'Plot Features',
            'not_found' => 'No plot features found.',
        ),
        'public' => false,
        'publicly_queryable' => false,
        'show_ui' => true,
        'show_in_menu' => 'plot31a-dashboard',
        'show_in_rest' => false,
        'show_in_nav_menus' => false,
        'exclude_from_search' => true,
        'rewrite' => false,
        'query_var' => false,
        'supports' => array( 'title', 'editor' ),
        'capabilities' => $capabilities,
        'map_meta_cap' => false,
    ) );

    foreach ( plot31a_feature_fields() as $key => $field ) {
        register_post_meta(
            'plot31a_feature',
            '_plot31a_' . $key,
            array(
                'type' => 'string',
                'single' => true,
                'default' => $field['default'],
                'show_in_rest' => false,
                'auth_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );
    }
}

/**
 * Add the details form.
 */
add_action(
    'add_meta_boxes_plot31a_feature',
    'plot31a_add_feature_metabox'
);

function plot31a_add_feature_metabox() {
    add_meta_box(
        'plot31a_feature_details',
        'Plot Feature Details',
        'plot31a_render_feature_metabox',
        'plot31a_feature',
        'normal',
        'high'
    );
}

function plot31a_render_feature_metabox( $post ) {

    wp_nonce_field(
        'plot31a_save_feature',
        'plot31a_feature_nonce'
    );

    echo '<table class="plot31a-table plot31a-table--form form-table">';

    foreach ( plot31a_feature_fields() as $key => $field ) {

        $name = 'plot31a_' . $key;
        $value = plot31a_feature_field_value( $post->ID, $key );

        echo '<tr><th scope="row">';
        echo '<label for="' . esc_attr( $name ) . '">';
        echo esc_html( $field['label'] );
        echo '</label></th><td>';

        if ( isset( $field['options'] ) ) {

            echo '<select name="' . esc_attr( $name ) . '"';
            echo ' id="' . esc_attr( $name ) . '">';

            foreach ( $field['options'] as $key_value => $label ) {
                echo '<option value="' . esc_attr( $key_value ) . '"';
                echo selected( $value, $key_value, false ) . '>';
                echo esc_html( $label ) . '</option>';
            }

            echo '</select>';
            if ( 'temporary_use' === $key ) {
                echo '<p class="description">For raised and ground beds only. Composting shows Compost on the Growing map without changing the feature type or crop records. Set back to Normal use when the bed is ready for planting.</p>';
            }

        } else {

            echo '<input type="' . esc_attr( $field['type'] ) . '"';
            echo ' name="' . esc_attr( $name ) . '"';
            echo ' id="' . esc_attr( $name ) . '"';
            echo ' value="' . esc_attr( $value ) . '"';

            if ( 'number' === $field['type'] ) {
                echo ' min="1" step="1"';
            }

            echo '>';

            echo '<p class="description">Optional. Leave blank if unknown.</p>';
        }

        echo '</td></tr>';
    }
    echo '<tr><th scope="row">Upgrade status</th><td>';
    
    echo '<strong>' .
        esc_html(
            plot31a_feature_upgrade_label( $post->ID )
        ) .
        '</strong>';
    
    echo '<p class="description">
        Calculated from the saved current and intended feature types.
    </p>';
    
    echo '</td></tr>';
    echo '</table>';
}

/**
 * Validate and save feature details.
 */
add_action(
    'save_post_plot31a_feature',
    'plot31a_save_feature'
);

function plot31a_save_feature( $post_id ) {

    if ( ! current_user_can( 'manage_options' ) ||
         ! current_user_can( 'edit_post', $post_id ) ||
         wp_is_post_revision( $post_id ) ||
         wp_is_post_autosave( $post_id ) ||
         ! isset( $_POST['plot31a_feature_nonce'] ) ||
         ! is_string( $_POST['plot31a_feature_nonce'] ) ||
         ! wp_verify_nonce(
             sanitize_text_field(
                 wp_unslash( $_POST['plot31a_feature_nonce'] )
             ),
             'plot31a_save_feature'
         ) ) {
        return;
    }

    foreach ( plot31a_feature_fields() as $key => $field ) {

        $name = 'plot31a_' . $key;

        if ( ! isset( $_POST[ $name ] ) ||
             ! is_string( $_POST[ $name ] ) ) {
            continue;
        }

        $value = sanitize_text_field(
            wp_unslash( $_POST[ $name ] )
        );

        if ( isset( $field['options'] ) ) {

            if ( ! array_key_exists( $value, $field['options'] ) ) {
                continue;
            }

        } elseif ( 'number' === $field['type'] ) {

            if ( '' !== $value &&
                 ( ! preg_match( '/^\d+$/', $value ) ||
                   (float) $value <= 0 ) ) {
                continue;
            }

        } elseif ( 'date' === $field['type'] && '' !== $value ) {

            $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );

            if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
                continue;
            }
        }

        update_post_meta( $post_id, '_' . $name, $value );
    }
}

/**
 * Custom columns for the Plot Features list.
 */
add_filter(
    'manage_plot31a_feature_posts_columns',
    'plot31a_feature_columns'
);

function plot31a_feature_columns( $columns ) {

    return array(
        'cb' => $columns['cb'],
        'title' => 'Feature',
        'feature_type' => 'Current type',
        'intended_feature_type' => 'Intended type',
        'upgrade' => 'Upgrade',
        'construction_status' => 'Construction',
        'physical_condition' => 'Condition',
        'dimensions' => 'Dimensions',
        'date' => 'Date',
    );
}

add_action(
    'manage_plot31a_feature_posts_custom_column',
    'plot31a_feature_column_content',
    10,
    2
);

function plot31a_feature_column_content( $column, $post_id ) {

    $fields = plot31a_feature_fields();

    if (
        isset( $fields[ $column ]['options'] )
    ) {

        $value = get_post_meta(
            $post_id,
            '_plot31a_' . $column,
            true
        );

        echo esc_html(
            $fields[ $column ]['options'][ $value ]
            ?? 'Unknown'
        );

    } elseif ( 'upgrade' === $column ) {
    
        echo esc_html(
            plot31a_feature_upgrade_label( $post_id )
        );
    
    } elseif ( 'dimensions' === $column ) {

        $length = plot31a_feature_measurement_cm( $post_id, 'length' );
        $width = plot31a_feature_measurement_cm( $post_id, 'width' );

        if ( '' !== $length && '' !== $width ) {
            echo esc_html( $length . ' × ' . $width . ' cm' );
        } else {
            echo '—';
        }
    }
}
/**
 * Calculate the relationship between the current
 * and intended feature types.
 */
function plot31a_feature_upgrade_status( $post_id ) {

    $current = get_post_meta(
        $post_id,
        '_plot31a_feature_type',
        true
    );

    $intended = get_post_meta(
        $post_id,
        '_plot31a_intended_feature_type',
        true
    );

    if ( 'not_yet_built' === $current ) {
        return 'not_yet_built';
    }
        
    if ( '' === $intended ) {
        return 'not_specified';
    }

    if ( $current === $intended ) {
        return 'matches';
    }

    return 'upgrade_planned';
}

/**
 * Return the human-readable upgrade status.
 */
function plot31a_feature_upgrade_label( $post_id ) {

    $labels = array(
        'not_yet_built'   => 'Not yet built',
        'not_specified'   => 'Not specified',
        'matches'         => 'Matches intended type',
        'upgrade_planned' => 'Upgrade planned',
    );

    $status = plot31a_feature_upgrade_status(
        $post_id
    );

    return $labels[ $status ] ?? 'Unknown';
}
/**
 * Determine whether a feature supports growing.
 *
 * Optionally consider the intended feature type
 * for locations that have not yet been built.
 */
function plot31a_feature_supports_growing(
    $feature_id,
    $include_intended = false
) {

    $type = get_post_meta(
        $feature_id,
        '_plot31a_feature_type',
        true
    );

    if (
        $include_intended &&
        'not_yet_built' === $type
    ) {

        $type = get_post_meta(
            $feature_id,
            '_plot31a_intended_feature_type',
            true
        );
    }

    $growing_types = array(
        'raised_bed',
        'ground_bed',
        'polytunnel',
        'greenhouse',
        'container',
        'home',
        'other',
    );

    return in_array(
        $type,
        $growing_types,
        true
    );
}

/** A temporary bed use is separate from the feature's permanent type. */
function plot31a_feature_is_composting( $feature_id ) {
    return in_array( get_post_meta( $feature_id, '_plot31a_feature_type', true ), array( 'raised_bed', 'ground_bed' ), true )
        && 'compost' === get_post_meta( $feature_id, '_plot31a_temporary_use', true );
}

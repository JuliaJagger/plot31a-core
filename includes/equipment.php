<?php
/**
 * Plot31a - Movable equipment and bed covers.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the private Equipment content type.
 */
add_action( 'init', 'plot31a_register_equipment' );

function plot31a_register_equipment() {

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

    register_post_type( 'plot31a_equipment', array(
        'labels' => array(
            'name' => 'Equipment',
            'singular_name' => 'Equipment Item',
            'add_new_item' => 'Add Equipment',
            'edit_item' => 'Edit Equipment',
            'all_items' => 'Equipment',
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
}

/**
 * Equipment field definitions.
 */
function plot31a_equipment_fields() {

    return array(
        'size' => array(
            'label' => 'Cover size',
            'options' => array(
                '' => 'Select a size',
                '36x36' => '91 × 91 cm (Small)',
                '72x36' => '183 × 91 cm (Standard)',
            ),
        ),
        'material' => array(
            'label' => 'Cover material',
            'options' => array(
                'unknown' => 'Unknown',
                'insect_mesh' => 'Insect mesh',
                'fleece' => 'Fleece',
                'bird_netting' => 'Bird netting',
                'other' => 'Other',
            ),
        ),
        'condition' => array(
            'label' => 'Physical condition',
            'options' => array(
                'unknown' => 'Unknown',
                'good' => 'Good',
                'needs_repair' => 'Needs repair',
                'under_repair' => 'Under repair',
                'unusable' => 'Unusable',
            ),
        ),
    );
}

/**
 * Determine the size of a bed from its saved dimensions.
 */
function plot31a_equipment_bed_size( $bed_id ) {

    $length = plot31a_feature_measurement_cm( $bed_id, 'length' );
    $width = plot31a_feature_measurement_cm( $bed_id, 'width' );
    if ( '' === $length || '' === $width ) return '';
    $dimensions = array( (int) $length, (int) $width );
    sort( $dimensions );
    // Keep stable cover IDs to preserve existing equipment assignments.
    if ( array( 91, 91 ) === $dimensions ) return '36x36';
    if ( array( 91, 183 ) === $dimensions ) return '72x36';

    return '';
}

/**
 * Get available bed records.
 */
function plot31a_equipment_beds() {

    return get_posts( array(
        'post_type' => 'plot31a_feature',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'meta_query' => array(
            array(
                'key' => '_plot31a_feature_type',
                'value' => array( 'raised_bed', 'ground_bed' ),
                'compare' => 'IN',
            ),
        ),
    ) );
}

/**
 * Add the equipment details form.
 */
add_action(
    'add_meta_boxes_plot31a_equipment',
    'plot31a_equipment_metabox'
);

function plot31a_equipment_metabox() {

    add_meta_box(
        'plot31a_equipment_details',
        'Bed Cover Details',
        'plot31a_render_equipment_details',
        'plot31a_equipment',
        'normal',
        'high'
    );
}

function plot31a_render_equipment_details( $post ) {

    wp_nonce_field(
        'plot31a_save_equipment',
        'plot31a_equipment_nonce'
    );

    echo '<table class="plot31a-table plot31a-table--form form-table">';

    echo '<tr><th>Equipment type</th><td>Bed cover</td></tr>';

    foreach ( plot31a_equipment_fields() as $key => $field ) {

        $name = 'plot31a_equipment_' . $key;

        $value = get_post_meta(
            $post->ID,
            '_' . $name,
            true
        );

        if ( '' === $value && 'size' !== $key ) {
            $value = 'unknown';
        }

        echo '<tr><th><label for="' . esc_attr( $name ) . '">';
        echo esc_html( $field['label'] );
        echo '</label></th><td>';

        echo '<select name="' . esc_attr( $name ) . '"';
        echo ' id="' . esc_attr( $name ) . '">';

        foreach ( $field['options'] as $option => $label ) {

            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr( $option ),
                selected( $value, $option, false ),
                esc_html( $label )
            );
        }

        echo '</select></td></tr>';
    }

    $assigned_bed = get_post_meta(
        $post->ID,
        '_plot31a_equipment_bed',
        true
    );

    echo '<tr><th><label for="plot31a_equipment_bed">';
    echo 'Assigned bed</label></th><td>';

    echo '<select name="plot31a_equipment_bed"';
    echo ' id="plot31a_equipment_bed">';

    echo '<option value="0">Unassigned / In storage</option>';

    foreach ( plot31a_equipment_beds() as $bed ) {

        $size = plot31a_equipment_bed_size( $bed->ID );

        $label = $bed->post_title . ' — ' .
            ( $size ? ( '36x36' === $size ? '91 × 91 cm' : '183 × 91 cm' ) : 'Size not confirmed / non-standard' );

        printf(
            '<option value="%d" %s>%s</option>',
            $bed->ID,
            selected( $assigned_bed, $bed->ID, false ),
            esc_html( $label )
        );
    }

    echo '</select>';

    echo '<p class="description">';
    echo 'The bed must have confirmed dimensions matching the cover.';
    echo '</p></td></tr></table>';
}

/**
 * Store a validation message.
 */
function plot31a_equipment_error( $message ) {

    set_transient(
        'plot31a_equipment_error_' . get_current_user_id(),
        $message,
        120
    );
}

/**
 * Display equipment validation messages.
 */
add_action( 'admin_notices', function () {

    $screen = get_current_screen();

    if ( ! $screen ||
         'plot31a_equipment' !== $screen->post_type ||
         ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $key = 'plot31a_equipment_error_' .
        get_current_user_id();

    $message = get_transient( $key );

    if ( $message ) {

        echo '<div class="notice notice-error"><p>';
        echo esc_html( $message );
        echo '</p></div>';

        delete_transient( $key );
    }
} );

/**
 * Validate and save equipment details.
 */
add_action(
    'save_post_plot31a_equipment',
    'plot31a_save_equipment'
);

function plot31a_save_equipment( $post_id ) {

    if (
        ! current_user_can( 'manage_options' ) ||
        ! current_user_can( 'edit_post', $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        wp_is_post_autosave( $post_id ) ||
        ! isset( $_POST['plot31a_equipment_nonce'] ) ||
        ! is_string( $_POST['plot31a_equipment_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_equipment_nonce'] )
            ),
            'plot31a_save_equipment'
        )
    ) {
        return;
    }

    $values = array();

    foreach ( plot31a_equipment_fields() as $key => $field ) {

        $name = 'plot31a_equipment_' . $key;

        if ( ! isset( $_POST[ $name ] ) ||
             ! is_string( $_POST[ $name ] ) ) {
            return;
        }

        $value = sanitize_text_field(
            wp_unslash( $_POST[ $name ] )
        );

        if ( ! array_key_exists( $value, $field['options'] ) ) {
            return;
        }

        $values[ $key ] = $value;
    }

    if ( ! isset( $_POST['plot31a_equipment_bed'] ) ||
         ! is_string( $_POST['plot31a_equipment_bed'] ) ||
         ! ctype_digit(
             wp_unslash( $_POST['plot31a_equipment_bed'] )
         ) ) {
        return;
    }

    $bed_id = absint( $_POST['plot31a_equipment_bed'] );

    if ( $bed_id ) {

        $type = get_post_meta(
            $bed_id, '_plot31a_feature_type', true
        );

        if ( 'plot31a_feature' !== get_post_type( $bed_id ) ||
             'publish' !== get_post_status( $bed_id ) ||
             ! in_array( $type, array( 'raised_bed', 'ground_bed' ), true ) ) {

            plot31a_equipment_error(
                'Please select a valid bed.'
            );
            return;
        }

        $bed_size = plot31a_equipment_bed_size( $bed_id );

        if ( ! $bed_size || $bed_size !== $values['size'] ) {

            plot31a_equipment_error(
                'Equipment details not saved: the cover size must match
                the confirmed dimensions of the selected bed.'
            );
            return;
        }

        $existing = get_posts( array(
            'post_type' => 'plot31a_equipment',
            'post_status' => array(
                'publish', 'private', 'draft', 'pending', 'future'
            ),
            'post__not_in' => array( $post_id ),
            'meta_key' => '_plot31a_equipment_bed',
            'meta_value' => $bed_id,
            'posts_per_page' => 1,
            'fields' => 'ids',
        ) );

        if ( ! empty( $existing ) ) {

            plot31a_equipment_error(
                'Equipment details not saved: this bed already has a cover.'
            );
            return;
        }
    }

    foreach ( $values as $key => $value ) {

        update_post_meta(
            $post_id,
            '_plot31a_equipment_' . $key,
            $value
        );
    }

    update_post_meta(
        $post_id,
        '_plot31a_equipment_bed',
        $bed_id
    );
}

/**
 * Retrieve currently assigned, published bed covers.
 *
 * Results are indexed by the assigned bed's record ID.
 */
function plot31a_equipment_current_covers() {

    $covers = array();

    $equipment = get_posts( array(
        'post_type' => 'plot31a_equipment',
        'post_status' => 'publish',
        'posts_per_page' => -1,
    ) );

    foreach ( $equipment as $item ) {

        $bed_id = absint( get_post_meta(
            $item->ID,
            '_plot31a_equipment_bed',
            true
        ) );

        if ( $bed_id &&
             'plot31a_feature' === get_post_type( $bed_id ) ) {
            $covers[ $bed_id ] = $item;
        }
    }

    return $covers;
}

/**
 * Equipment administration list columns.
 */
add_filter(
    'manage_plot31a_equipment_posts_columns',
    'plot31a_equipment_columns'
);

function plot31a_equipment_columns( $columns ) {

    return array(
        'cb' => $columns['cb'],
        'title' => 'Equipment',
        'size' => 'Size',
        'material' => 'Material',
        'condition' => 'Condition',
        'assigned_bed' => 'Assigned bed',
        'date' => 'Date',
    );
}

add_action(
    'manage_plot31a_equipment_posts_custom_column',
    'plot31a_equipment_column_content',
    10,
    2
);

function plot31a_equipment_column_content( $column, $post_id ) {

    $fields = plot31a_equipment_fields();

    if ( isset( $fields[ $column ]['options'] ) ) {

        $value = get_post_meta(
            $post_id,
            '_plot31a_equipment_' . $column,
            true
        );

        echo esc_html(
            $fields[ $column ]['options'][ $value ]
            ?? 'Unknown'
        );

    } elseif ( 'assigned_bed' === $column ) {

        $bed_id = absint( get_post_meta(
            $post_id,
            '_plot31a_equipment_bed',
            true
        ) );

        if ( $bed_id &&
             'plot31a_feature' === get_post_type( $bed_id ) ) {

            printf(
                '<a href="%s">%s</a>',
                esc_url( get_edit_post_link( $bed_id ) ),
                esc_html( get_the_title( $bed_id ) )
            );

        } else {
            echo 'Unassigned / In storage';
        }
    }
}

/**
 * Display assigned equipment on individual bed records.
 */
add_action(
    'add_meta_boxes_plot31a_feature',
    'plot31a_add_assigned_equipment_box'
);

function plot31a_add_assigned_equipment_box() {

    add_meta_box(
        'plot31a_assigned_equipment',
        'Assigned Equipment',
        'plot31a_render_assigned_equipment',
        'plot31a_feature',
        'side',
        'default'
    );
}

function plot31a_render_assigned_equipment( $post ) {

    $type = get_post_meta(
        $post->ID, '_plot31a_feature_type', true
    );

    if ( ! in_array(
        $type, array( 'raised_bed', 'ground_bed' ), true
    ) ) {
        echo '<p>Bed covers are not applicable to this feature.</p>';
        return;
    }

    $covers = plot31a_equipment_current_covers();

    if ( ! isset( $covers[ $post->ID ] ) ) {
        echo '<p>No cover currently assigned.</p>';
        return;
    }

    $cover = $covers[ $post->ID ];

    $material = get_post_meta(
        $cover->ID,
        '_plot31a_equipment_material',
        true
    );

    $fields = plot31a_equipment_fields();

    printf(
        '<p><strong><a href="%s">%s</a></strong></p><p>%s</p>',
        esc_url( get_edit_post_link( $cover->ID ) ),
        esc_html( $cover->post_title ),
        esc_html(
            $fields['material']['options'][ $material ] ?? 'Unknown'
        )
    );
}

/**
 * Draw a cover overlay on an SVG map.
 */
function plot31a_render_cover_overlay(
    $cover, $x, $y, $width, $height
) {

    $material = get_post_meta(
        $cover->ID,
        '_plot31a_equipment_material',
        true
    );

    $pattern_id = wp_unique_id( 'plot31a-cover-' );

    if ( 'fleece' === $material ) {

        $fill = '#ffffff';
        $opacity = '0.7';

    } else {

        $spacing = 'bird_netting' === $material ? 30 : 15;

        printf(
            '<defs>
                <pattern id="%s" width="%d" height="%d"
                    patternUnits="userSpaceOnUse">
                    <path d="M0 0 L%d %d M%d 0 L0 %d"
                    stroke="#34594c" stroke-width="1.8"
                    fill="none"/>
                </pattern>
            </defs>',
            esc_attr( $pattern_id ),
            $spacing,
            $spacing,
            $spacing,
            $spacing,
            $spacing,
            $spacing
        );

        $fill = 'url(#' . $pattern_id . ')';
        $opacity = '0.65';
    }

    printf(
        '<rect x="%.6F" y="%.6F" width="%d" height="%d"
               fill="%s" opacity="%s" pointer-events="none"/>',
        $x + 5,
        $y + 5,
        max( 0, $width - 10 ),
        max( 0, $height - 10 ),
        esc_attr( $fill ),
        esc_attr( $opacity )
    );
}

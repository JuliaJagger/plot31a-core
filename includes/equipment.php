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
        'type' => array(
            'label' => 'Equipment type',
            'options' => array( 'bed_cover' => 'Bed cover', 'cage' => 'Cage' ),
        ),
        'cage_status' => array(
            'label' => 'Cage construction status (cages only)',
            'options' => array( 'planned' => 'Planned / not built', 'built' => 'Built' ),
        ),
        'size' => array(
            'label' => 'Cover size (bed covers only)',
            'options' => array(
                '' => 'Select a size',
                '36x36' => '91 × 91 cm (Small)',
                '72x36' => '183 × 91 cm (Standard)',
            ),
        ),
        'material' => array(
            'label' => 'Cover / cage material',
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
 * Check whether a feature is a bed, optionally including not-yet-built beds.
 */
function plot31a_equipment_is_bed( $feature_id, $include_planned = false ) {
    $type = get_post_meta( $feature_id, '_plot31a_feature_type', true );
    if ( $include_planned && 'not_yet_built' === $type ) {
        $type = get_post_meta( $feature_id, '_plot31a_intended_feature_type', true );
    }
    return in_array( $type, array( 'raised_bed', 'ground_bed' ), true );
}

/**
 * Get available bed records. Cages can be assigned to planned beds;
 * bed covers retain their existing confirmed-bed requirements.
 */
function plot31a_equipment_beds( $include_planned = false ) {
    $bed_types = array( 'raised_bed', 'ground_bed' );
    $current_bed = array(
        'key' => '_plot31a_feature_type',
        'value' => $bed_types,
        'compare' => 'IN',
    );
    $meta_query = array( $current_bed );

    if ( $include_planned ) {
        $meta_query = array(
            'relation' => 'OR',
            $current_bed,
            array(
                'relation' => 'AND',
                array(
                    'key' => '_plot31a_feature_type',
                    'value' => 'not_yet_built',
                ),
                array(
                    'key' => '_plot31a_intended_feature_type',
                    'value' => $bed_types,
                    'compare' => 'IN',
                ),
            ),
        );
    }

    return get_posts( array(
        'post_type' => 'plot31a_feature',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'meta_query' => $meta_query,
    ) );
}

/** A cage may cover several published growing beds independently of their lids. */
function plot31a_cage_bed_ids( $cage_id ) {
    $stored = get_post_meta( $cage_id, '_plot31a_equipment_cage_beds', true );
    if ( ! is_array( $stored ) ) return array();
    $ids = array();
    foreach ( $stored as $id ) {
        if ( ! is_int( $id ) && ! is_string( $id ) ) continue;
        if ( ! ctype_digit( (string) $id ) || ! absint( $id ) ) continue;
        $ids[] = absint( $id );
    }
    return array_values( array_unique( $ids ) );
}

/** Validate a submitted cage selection as a whole, before saving any fields. */
function plot31a_validate_cage_beds( $submitted, $available_beds ) {
    if ( ! is_array( $submitted ) ) return null;
    $allowed = array_map( 'intval', wp_list_pluck( $available_beds, 'ID' ) );
    $ids = array();
    foreach ( $submitted as $raw ) {
        if ( ! is_string( $raw ) || ! ctype_digit( $raw ) ) return null;
        $id = absint( $raw );
        if ( ! in_array( $id, $allowed, true ) ) return null;
        $ids[] = $id;
    }
    // Match the equipment form's bed order and remove duplicates.
    return array_values( array_intersect( $allowed, $ids ) );
}

/** Published cages assigned to a bed; planned cages remain distinct from built cages. */
function plot31a_equipment_cages_for_bed( $bed_id, $public = false ) {
    $cages = array();
    foreach ( plot31a_map_cages() as $cage ) {
        if ( $public && ! plot31a_public_growing_record( $cage->ID, 'plot31a_equipment' ) ) continue;
        if ( in_array( (int) $bed_id, plot31a_cage_bed_ids( $cage->ID ), true ) ) $cages[] = $cage;
    }
    return $cages;
}

function plot31a_cage_assignment_status( $id ) {
    return plot31a_cage_is_planned( $id ) ? 'Planned' : 'Built';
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
        'Equipment Details',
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

    echo '<p>Assign a cover to one bed or a cage to several beds. Cage position, size and doors are managed separately in the Layout Editor.</p>';

    echo '<input type="hidden" name="plot31a_cage_beds_present" value="1">';
    echo '<table id="plot31a-equipment-details-table" class="plot31a-table plot31a-table--form form-table">';

    foreach ( plot31a_equipment_fields() as $key => $field ) {

        $name = 'plot31a_equipment_' . $key;

        $value = get_post_meta(
            $post->ID,
            '_' . $name,
            true
        );

        if ( 'type' === $key ) { $value = plot31a_equipment_type( $post->ID ); }
        elseif ( 'cage_status' === $key ) { $value = plot31a_cage_is_planned( $post->ID ) ? 'planned' : 'built'; }
        elseif ( '' === $value && 'size' !== $key ) { $value = 'unknown'; }

        $row_type = 'cage_status' === $key ? 'cage' : ( 'size' === $key ? 'bed_cover' : '' );
        echo '<tr' . ( $row_type ? ' data-equipment-for="' . esc_attr( $row_type ) . '"' : '' ) . '><th><label for="' . esc_attr( $name ) . '">';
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

    echo '<tr data-equipment-for="bed_cover"><th><label for="plot31a_equipment_bed">';
    echo 'Assigned bed (bed covers only)</label></th><td>';

    echo '<select name="plot31a_equipment_bed"';
    echo ' id="plot31a_equipment_bed">';

    echo '<option value="0">Unassigned / In storage</option>';

    $beds = plot31a_equipment_beds();
    foreach ( $beds as $bed ) {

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
    echo '</p></td></tr>';

    $assigned_beds = plot31a_cage_bed_ids( $post->ID );
    $cage_available_beds = plot31a_equipment_beds( true );
    echo '<tr data-equipment-for="cage"><th scope="row">Assigned beds</th><td>';
    echo '<fieldset><legend class="screen-reader-text">Assigned beds (cages only)</legend>';
    if ( empty( $cage_available_beds ) ) {
        echo '<p>No published beds available.</p>';
    } else {
        echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px 14px;max-width:550px;">';
        foreach ( $cage_available_beds as $bed ) {
            $label = $bed->post_title;
            if ( ! plot31a_equipment_is_bed( $bed->ID ) ) {
                $label .= ' (planned)';
            }
            printf(
                '<label><input type="checkbox" name="plot31a_equipment_cage_beds[]" value="%d" %s> %s</label>',
                $bed->ID,
                checked( in_array( (int) $bed->ID, $assigned_beds, true ), true, false ),
                esc_html( $label )
            );
        }
        echo '</div>';
    }
    echo '<p class="description">Tick every bed covered by this cage, including planned beds. Untick all to leave it unassigned. A bed can still have its own cover.</p>';
    echo '</fieldset></td></tr></table>';
    ?>
    <script>
    (function () {
        var type = document.getElementById('plot31a_equipment_type');
        var table = document.getElementById('plot31a-equipment-details-table');
        if (!type || !table) return;
        function updateRows() {
            table.querySelectorAll('[data-equipment-for]').forEach(function (row) {
                row.style.display = row.dataset.equipmentFor === type.value ? '' : 'none';
            });
        }
        type.addEventListener('change', updateRows);
        updateRows();
    }());
    </script>
    <?php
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
    $cage_beds = array();
    if ( 'cage' === $values['type'] ) {
        if ( ! isset( $_POST['plot31a_cage_beds_present'] ) || '1' !== $_POST['plot31a_cage_beds_present'] ) return;
        $submitted = wp_unslash( $_POST['plot31a_equipment_cage_beds'] ?? array() );
        $cage_beds = plot31a_validate_cage_beds( $submitted, plot31a_equipment_beds( true ) );
        if ( null === $cage_beds ) {
            plot31a_equipment_error( 'Equipment details not saved: select valid beds for the cage.' );
            return;
        }
        $bed_id = 0;
        $values['size'] = '';
    }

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
    if ( 'cage' === $values['type'] ) {
        update_post_meta( $post_id, '_plot31a_equipment_cage_beds', $cage_beds );
    } else {
        delete_post_meta( $post_id, '_plot31a_equipment_cage_beds' );
    }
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
        if ( 'bed_cover' !== plot31a_equipment_type( $item->ID ) ) continue;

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
        'type' => 'Type',
        'cage_status' => 'Cage status',
        'size' => 'Size',
        'material' => 'Material',
        'condition' => 'Condition',
        'assigned_bed' => 'Assigned bed(s)',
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

        if ( 'type' === $column ) $value = plot31a_equipment_type( $post_id );
        if ( 'cage_status' === $column ) {
            if ( ! plot31a_is_cage( $post_id ) ) { echo '—'; return; }
            $value = plot31a_cage_is_planned( $post_id ) ? 'planned' : 'built';
        }
        if ( 'size' === $column && 'cage' === plot31a_equipment_type( $post_id ) ) {
            $size = plot31a_scale_measured_size( $post_id );
            echo esc_html( $size ? $size[0] . ' × ' . $size[1] . ' cm' : 'Needs measurements' );
            return;
        }
        echo esc_html(
            $fields[ $column ]['options'][ $value ]
            ?? 'Unknown'
        );

    } elseif ( 'assigned_bed' === $column ) {
        if ( 'cage' === plot31a_equipment_type( $post_id ) ) {
            $bed_ids = plot31a_cage_bed_ids( $post_id );
            $links = array();
            foreach ( plot31a_equipment_beds( true ) as $bed ) {
                if ( ! in_array( (int) $bed->ID, $bed_ids, true ) ) continue;
                $links[] = sprintf( '<a href="%s">%s</a>', esc_url( get_edit_post_link( $bed->ID ) ), esc_html( $bed->post_title ) );
            }
            echo $links ? implode( ', ', $links ) : 'Unassigned';
            echo '<br>';
            printf( '<a href="%s">%s</a>', esc_url( add_query_arg( array( 'page' => 'plot31a-layout', 'feature_id' => $post_id ), admin_url( 'admin.php' ) ) ), plot31a_scale_geometry( $post_id ) ? 'On map — edit layout' : 'Place in Layout Editor' );
            return;
        }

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

    if ( ! plot31a_equipment_is_bed( $post->ID, true ) ) {
        echo '<p>Bed covers and cage assignments are not applicable to this feature.</p>';
        return;
    }

    $covers = plot31a_equipment_current_covers();

    if ( ! plot31a_equipment_is_bed( $post->ID ) ) {
        echo '<p>Bed cover assignment is available when the bed has been created and measured.</p>';
    } elseif ( ! isset( $covers[ $post->ID ] ) ) {
        echo '<p>No cover currently assigned.</p>';
    } else {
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

    $cages = plot31a_equipment_cages_for_bed( $post->ID );
    if ( empty( $cages ) ) {
        echo '<p>No cage assigned.</p>';
    } else {
        echo '<p><strong>Assigned cages</strong></p><ul>';
        foreach ( $cages as $cage ) {
            printf( '<li><a href="%s">%s</a> — %s</li>',
                esc_url( get_edit_post_link( $cage->ID ) ),
                esc_html( $cage->post_title ),
                esc_html( plot31a_cage_assignment_status( $cage->ID ) ) );
        }
        echo '</ul>';
    }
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

/** Existing equipment without a type is a bed cover. */
function plot31a_equipment_type( $id ) {
    return 'cage' === get_post_meta( $id, '_plot31a_equipment_type', true ) ? 'cage' : 'bed_cover';
}
function plot31a_map_cages() {
    return get_posts( array( 'post_type' => 'plot31a_equipment', 'post_status' => 'publish',
        'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC',
        'meta_key' => '_plot31a_equipment_type', 'meta_value' => 'cage' ) );
}
function plot31a_is_cage( $id ) {
    return 'plot31a_equipment' === get_post_type( $id ) && 'cage' === plot31a_equipment_type( $id );
}

/** New cages are planned until explicitly marked built. */
function plot31a_cage_is_planned( $id ) {
    return 'built' !== get_post_meta( $id, '_plot31a_equipment_cage_status', true );
}

<?php
/**
 * Plot31a - Crop Catalogue.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Crop custom post type.
 */
add_action( 'init', 'plot31a_register_crop_type' );

function plot31a_register_crop_type() {

    $labels = array(
        'name'               => 'Crop Catalogue',
        'singular_name'      => 'Crop',
        'menu_name'          => 'Crop Catalogue',
        'add_new'            => 'Add Crop',
        'add_new_item'       => 'Add New Crop',
        'edit_item'          => 'Edit Crop',
        'new_item'           => 'New Crop',
        'view_item'          => 'View Crop',
        'search_items'       => 'Search Crops',
        'not_found'          => 'No crops found.',
        'not_found_in_trash' => 'No crops found in Trash.',
        'all_items'          => 'Crop Catalogue',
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
        'plot31a_crop',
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
 * Define the structured crop fields.
 */
function plot31a_crop_fields() {

    return array(

        'family' => array(
            'label' => 'Botanical family',
            'type'  => 'select',
            'options' => array(
                ''                => 'Not specified',
                'amaranthaceae'   => 'Amaranthaceae',
                'amaryllidaceae'  => 'Amaryllidaceae',
                'apiaceae'        => 'Apiaceae',
                'asparagaceae'    => 'Asparagaceae',
                'asteraceae'      => 'Asteraceae',
                'brassicaceae'    => 'Brassicaceae',
                'boraginaceae'    => 'Boraginaceae',
                'caprifoliaceae'  => 'Caprifoliaceae',
                'convolvulaceae'  => 'Convolvulaceae',
                'cucurbitaceae'    => 'Cucurbitaceae',
                'ericaceae'       => 'Ericaceae',
                'fabaceae'        => 'Fabaceae',
                'grossulariaceae' => 'Grossulariaceae',
                'lamiaceae'       => 'Lamiaceae',
                'malvaceae'       => 'Malvaceae',
                'montiaceae'      => 'Montiaceae',
                'moraceae'        => 'Moraceae',
                'poaceae'         => 'Poaceae',
                'polygonaceae'    => 'Polygonaceae',
                'rosaceae'        => 'Rosaceae',
                'solanaceae'      => 'Solanaceae',
                'tropaeolaceae'   => 'Tropaeolaceae',
            ),
        ),

        'scientific_name' => array(
            'label' => 'Scientific name',
            'type'  => 'text',
        ),

        'group' => array(
            'label' => 'Crop group',
            'type'  => 'select',
            'options' => array(
                ''                   => 'Not specified',
                'root'               => 'Root vegetable',
                'leafy'              => 'Leafy vegetable',
                'brassica'           => 'Brassica',
                'allium'             => 'Allium',
                'legume'             => 'Legume',
                'fruiting_vegetable' => 'Fruiting vegetable',
                'tuber'              => 'Tuber',
                'stem'               => 'Stem vegetable',
                'fruit'              => 'Fruit',
                'herb'               => 'Herb',
                'grain'              => 'Grain',
                'flower'             => 'Flower',
                'green_manure'       => 'Green manure',
                'other'              => 'Other',
            ),
        ),

        'lifecycle' => array(
            'label' => 'Lifecycle',
            'type'  => 'select',
            'options' => array(
                '' => 'Not specified',
                'annual' => 'Annual',
                'biennial' => 'Biennial',
                'perennial' => 'Perennial',
                'biennial_grown_annual' =>
                    'Biennial, usually grown as an annual',
                'perennial_grown_annual' =>
                    'Perennial, usually grown as an annual',
                'variable' => 'Variable',
            ),
        ),

        'growing_notes' => array(
            'label' => 'Plot31a growing notes',
            'type'  => 'textarea',
        ),

    );
}

/**
 * Add the Crop Details meta box.
 */
add_action(
    'add_meta_boxes_plot31a_crop',
    'plot31a_add_crop_meta_box'
);

function plot31a_add_crop_meta_box() {

    add_meta_box(
        'plot31a_crop_details',
        'Crop Details',
        'plot31a_render_crop_meta_box',
        'plot31a_crop',
        'normal',
        'high'
    );
}

/**
 * Display the structured crop fields.
 */
function plot31a_render_crop_meta_box( $post ) {

    wp_nonce_field(
        'plot31a_save_crop_details',
        'plot31a_crop_nonce'
    );

    foreach ( plot31a_crop_fields() as $key => $field ) {

        $name = 'plot31a_crop_' . $key;

        $value = get_post_meta(
            $post->ID,
            '_' . $name,
            true
        );

        echo '<p>';

        printf(
            '<label for="%s"><strong>%s</strong></label>',
            esc_attr( $name ),
            esc_html( $field['label'] )
        );

        echo '</p>';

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
 * Save the structured crop fields.
 */
add_action(
    'save_post_plot31a_crop',
    'plot31a_save_crop_details'
);

function plot31a_save_crop_details( $post_id ) {

    if (
        ! isset( $_POST['plot31a_crop_nonce'] ) ||
        ! is_string( $_POST['plot31a_crop_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_crop_nonce'] )
            ),
            'plot31a_save_crop_details'
        )
    ) {
        return;
    }

    if (
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    foreach ( plot31a_crop_fields() as $key => $field ) {

        $name = 'plot31a_crop_' . $key;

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
            ! array_key_exists( $value, $field['options'] )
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
/**
 * Add custom Crop Catalogue columns.
 */
add_filter(
    'manage_plot31a_crop_posts_columns',
    'plot31a_crop_columns'
);

function plot31a_crop_columns( $columns ) {

    return array(
        'cb'        => $columns['cb'],
        'title'     => 'Crop',
        'family'    => 'Botanical family',
        'group'     => 'Crop group',
        'lifecycle' => 'Lifecycle',
        'date'      => 'Date',
    );
}

/**
 * Populate the custom columns.
 */
add_action(
    'manage_plot31a_crop_posts_custom_column',
    'plot31a_crop_column_content',
    10,
    2
);

function plot31a_crop_column_content( $column, $post_id ) {

    $fields = plot31a_crop_fields();

    if ( ! isset( $fields[ $column ]['options'] ) ) {
        return;
    }

    $value = get_post_meta(
        $post_id,
        '_plot31a_crop_' . $column,
        true
    );

    echo esc_html(
        $fields[ $column ]['options'][ $value ]
        ?? 'Not specified'
    );
}

/**
 * Retrieve a validated catalogue filter.
 */
function plot31a_crop_filter_value( $key ) {

    $name = 'plot31a_filter_' . $key;
    $fields = plot31a_crop_fields();

    if (
        ! isset( $_GET[ $name ] ) ||
        ! is_string( $_GET[ $name ] )
    ) {
        return '';
    }

    $value = sanitize_key(
        wp_unslash( $_GET[ $name ] )
    );

    if (
        ! isset( $fields[ $key ]['options'][ $value ] )
    ) {
        return '';
    }

    return $value;
}

/**
 * Display catalogue filter dropdowns.
 */
add_action(
    'restrict_manage_posts',
    'plot31a_crop_filters',
    10,
    2
);

function plot31a_crop_filters( $post_type, $which ) {

    if (
        'plot31a_crop' !== $post_type ||
        'top' !== $which
    ) {
        return;
    }

    $fields = plot31a_crop_fields();

    $filters = array(
        'family' => 'All botanical families',
        'group'  => 'All crop groups',
    );

    foreach ( $filters as $key => $label ) {

        $selected = plot31a_crop_filter_value( $key );

        printf(
            '<select name="%s" aria-label="%s">',
            esc_attr( 'plot31a_filter_' . $key ),
            esc_attr( $label )
        );

        printf(
            '<option value="">%s</option>',
            esc_html( $label )
        );

        foreach ( $fields[ $key ]['options'] as $value => $text ) {

            if ( '' === $value ) {
                continue;
            }

            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr( $value ),
                selected( $selected, $value, false ),
                esc_html( $text )
            );
        }

        echo '</select>';
    }
}

/**
 * Apply the selected catalogue filters.
 */
add_action(
    'pre_get_posts',
    'plot31a_apply_crop_filters'
);

function plot31a_apply_crop_filters( $query ) {

    if (
        ! is_admin() ||
        ! $query->is_main_query() ||
        'plot31a_crop' !== $query->get( 'post_type' )
    ) {
        return;
    }

    $filters = array( 'family', 'group' );
    $meta_query = array( 'relation' => 'AND' );
    $has_filters = false;

    foreach ( $filters as $key ) {

        $value = plot31a_crop_filter_value( $key );

        if ( '' !== $value ) {

            $meta_query[] = array(
                'key'     => '_plot31a_crop_' . $key,
                'value'   => $value,
                'compare' => '=',
            );

            $has_filters = true;
        }
    }

    if ( $has_filters ) {

        $existing = $query->get( 'meta_query' );

        if ( is_array( $existing ) && ! empty( $existing ) ) {
            $meta_query[] = $existing;
        }

        $query->set( 'meta_query', $meta_query );
    }
}

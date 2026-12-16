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

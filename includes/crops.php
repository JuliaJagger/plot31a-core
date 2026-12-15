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

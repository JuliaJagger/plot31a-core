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

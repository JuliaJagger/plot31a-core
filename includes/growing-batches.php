<?php
/**
 * Plot31a - Growing Batches.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Growing Batch custom post type.
 */
add_action(
    'init',
    'plot31a_register_batch_type'
);

function plot31a_register_batch_type() {

    $labels = array(
        'name'               => 'Growing Batches',
        'singular_name'      => 'Growing Batch',
        'menu_name'          => 'Growing Batches',
        'add_new'            => 'Add Batch',
        'add_new_item'       => 'Add New Growing Batch',
        'edit_item'          => 'Edit Growing Batch',
        'new_item'           => 'New Growing Batch',
        'view_item'          => 'View Growing Batch',
        'search_items'       => 'Search Growing Batches',
        'not_found'          => 'No growing batches found.',
        'not_found_in_trash' => 'No batches found in Trash.',
        'all_items'          => 'Growing Batches',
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
        'plot31a_batch',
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

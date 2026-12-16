<?php
/**
 * Plot31a - Growing Lifecycle Events.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Growing Event custom post type.
 */
add_action(
    'init',
    'plot31a_register_event_type'
);

function plot31a_register_event_type() {

    $labels = array(
        'name'               => 'Growing Events',
        'singular_name'      => 'Growing Event',
        'menu_name'          => 'Growing Events',
        'add_new'            => 'Add Event',
        'add_new_item'       => 'Add New Growing Event',
        'edit_item'          => 'Edit Growing Event',
        'new_item'           => 'New Growing Event',
        'view_item'          => 'View Growing Event',
        'search_items'      => 'Search Growing Events',
        'not_found'         => 'No growing events found.',
        'not_found_in_trash' => 'No events found in Trash.',
        'all_items'         => 'Growing Events',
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
        'plot31a_event',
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

<?php
/**
 * Plot31a - Growing Location Assignments.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Location Assignment custom post type.
 */
add_action(
    'init',
    'plot31a_register_assignment_type'
);

function plot31a_register_assignment_type() {

    $labels = array(
        'name'               => 'Location Assignments',
        'singular_name'      => 'Location Assignment',
        'menu_name'          => 'Location Assignments',
        'add_new'            => 'Add Assignment',
        'add_new_item'       => 'Add New Location Assignment',
        'edit_item'          => 'Edit Location Assignment',
        'new_item'           => 'New Location Assignment',
        'view_item'          => 'View Location Assignment',
        'search_items'       => 'Search Location Assignments',
        'not_found'          => 'No location assignments found.',
        'not_found_in_trash' => 'No assignments found in Trash.',
        'all_items'          => 'Location Assignments',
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
        'plot31a_assignment',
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
            ),
        )
    );
}

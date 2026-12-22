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
/**
 * Define events that can establish a growing location.
 */
function plot31a_assignment_start_types() {

    return array(
        'sown',
        'acquired',
        'existing',
        'planted',
        'transplanted',
        'moved',
    );
}

/**
 * Retrieve possible starting events.
 */
function plot31a_assignment_start_events() {

    return get_posts( array(
        'post_type'      => 'plot31a_event',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => array(
            'relation' => 'AND',
            array(
                'key'     => '_plot31a_event_type',
                'value'   => plot31a_assignment_start_types(),
                'compare' => 'IN',
            ),
            array(
                'key'     => '_plot31a_event_to_id',
                'value'   => 0,
                'compare' => '>',
                'type'    => 'NUMERIC',
            ),
        ),
    ) );
}

/**
 * Find an existing assignment for a starting event.
 */
function plot31a_assignment_find_for_event(
    $event_id,
    $exclude_id = 0
) {

    $matches = get_posts( array(
        'post_type' => 'plot31a_assignment',
        'post_status' => array(
            'publish',
            'draft',
            'pending',
            'private',
            'future',
        ),
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'post__not_in'   => $exclude_id
            ? array( $exclude_id )
            : array(),
        'meta_key'       => '_plot31a_assignment_start_event_id',
        'meta_value'     => absint( $event_id ),
    ) );

    return ! empty( $matches )
        ? (int) $matches[0]
        : 0;
}

/**
 * Validate a starting event.
 */
function plot31a_assignment_validate_start(
    $event_id,
    $assignment_id = 0
) {

    if (
        ! $event_id ||
        'plot31a_event' !== get_post_type( $event_id ) ||
        'publish' !== get_post_status( $event_id )
    ) {
        return new WP_Error(
            'invalid_start',
            'Select a valid starting event.'
        );
    }

    $event = plot31a_event_data( $event_id );

    if ( is_wp_error( $event ) ) {
        return $event;
    }

    if (
        ! in_array(
            $event['type'],
            plot31a_assignment_start_types(),
            true
        ) ||
        ! $event['to_id']
    ) {
        return new WP_Error(
            'invalid_assignment_event',
            'The selected event does not establish a growing location.'
        );
    }

    if ( plot31a_assignment_find_for_event(
        $event_id,
        $assignment_id
    ) ) {
        return new WP_Error(
            'duplicate_assignment',
            'This event already has a location assignment.'
        );
    }

    return $event;
}

/**
 * Retrieve assignment details from its starting event.
 */
function plot31a_assignment_get_details( $post_id ) {

    $event_id = absint(
        get_post_meta(
            $post_id,
            '_plot31a_assignment_start_event_id',
            true
        )
    );

    $relationships =
        plot31a_assignment_validate_relationships(
            $event_id,
            $post_id
        );

    if ( is_wp_error( $relationships ) ) {
        return $relationships;
    }

    $event = $relationships['start'];
    $end = $relationships['end'];

    $states = array(
        'planned'   => 'planned',
        'actual'    => 'active',
        'cancelled' => 'cancelled',
    );

    $status = $states[ $event['state'] ];

    if (
        'active' === $status &&
        $end &&
        'actual' === $end['state']
    ) {
        $status = 'completed';
    }

    return array(
        'start_event_id' => $event_id,
        'end_event_id'   => $relationships['end_id'],
        'batch_id'       => $event['batch_id'],
        'location_id'    => $event['to_id'],
        'start_date'     => $event['date'],
        'end_date'       => $end &&
            'cancelled' !== $end['state']
                ? $end['date']
                : '',
        'quantity'       => $event['quantity'],
        'unit'           => $event['unit'],
        'status'         => $status,
        'section'        => get_post_meta(
            $post_id,
            '_plot31a_assignment_section',
            true
        ),
    );
}

/**
 * Register the assignment details meta box.
 */
add_action(
    'add_meta_boxes_plot31a_assignment',
    'plot31a_add_assignment_meta_box'
);

function plot31a_add_assignment_meta_box() {

    add_meta_box(
        'plot31a_assignment_details',
        'Location Assignment Details',
        'plot31a_render_assignment_meta_box',
        'plot31a_assignment',
        'normal',
        'high'
    );
}

/**
 * Display the assignment editing form.
 */
function plot31a_render_assignment_meta_box( $post ) {

    wp_nonce_field(
        'plot31a_save_assignment',
        'plot31a_assignment_nonce'
    );

    $start_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_assignment_start_event_id',
            true
        )
    );

    $section = get_post_meta(
        $post->ID,
        '_plot31a_assignment_section',
        true
    );

    ?>

    <p>
        <label for="plot31a_assignment_start_event">
            <strong>Starting event</strong>
        </label>
    </p>

    <select
        name="plot31a_assignment_start_event"
        id="plot31a_assignment_start_event"
        class="widefat">

        <option value="0">Select a growing event</option>

        <?php foreach (
            plot31a_assignment_start_events() as $event
        ) :

            $date = get_post_meta(
                $event->ID,
                '_plot31a_event_date',
                true
            );

            $location_id = absint(
                get_post_meta(
                    $event->ID,
                    '_plot31a_event_to_id',
                    true
                )
            );

            $label = implode(
                ' | ',
                array(
                    plot31a_event_display_date( $date )
                        ?: 'Unknown date',
                    $event->post_title,
                    plot31a_event_location_name( $location_id ),
                )
            );

            ?>

            <option value="<?php echo esc_attr( $event->ID ); ?>"
                <?php selected( $start_id, $event->ID ); ?>>

                <?php echo esc_html( $label ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p class="description">
        The batch, location, start date and initial quantity
        are retrieved from this event.
    </p>

    <?php

    $details = plot31a_assignment_get_details(
        $post->ID
    );

    if ( ! is_wp_error( $details ) ) {

        $units = plot31a_event_units();

        $summary = array(
            'Growing batch' => get_the_title(
                $details['batch_id']
            ),

            'Growing location' => plot31a_event_location_name(
                $details['location_id']
            ),

            'Start date' => plot31a_event_display_date(
                $details['start_date']
            ) ?: 'Unknown',

            'Initial quantity' => '' !== $details['quantity']
                ? trim(
                    $details['quantity'] . ' ' .
                    ( $units[ $details['unit'] ] ?? '' )
                )
                : 'Unknown',

            'Assignment status' => ucfirst(
                $details['status']
            ),
        );

        echo '<table class="plot31a-table plot31a-table--data widefat striped"><tbody>';

        foreach ( $summary as $label => $value ) {

            printf(
                '<tr><th scope="row">%s</th><td>%s</td></tr>',
                esc_html( $label ),
                esc_html( $value )
            );
        }

        echo '</tbody></table>';

    } elseif ( $start_id ) {

        printf(
            '<p style="color:#b32d2e;">%s</p>',
            esc_html( $details->get_error_message() )
        );
    }

    ?>

    <p>
        <label for="plot31a_assignment_section">
            <strong>Bed section or arrangement</strong>
        </label>
    </p>

    <input
        type="text"
        name="plot31a_assignment_section"
        id="plot31a_assignment_section"
        class="widefat"
        value="<?php echo esc_attr( $section ); ?>"
        placeholder="Optional: alternate rows, north half, etc.">

    <p class="description">
        Describe the part of the growing location
        occupied by this batch, if relevant.
    </p>

    <?php
}

/**
 * Verify the assignment form.
 */
function plot31a_assignment_valid_submission() {

    return current_user_can( 'manage_options' ) &&
        isset( $_POST['plot31a_assignment_nonce'] ) &&
        is_string( $_POST['plot31a_assignment_nonce'] ) &&
        wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_assignment_nonce']
                )
            ),
            'plot31a_save_assignment'
        );
}

/**
 * Retrieve the submitted starting event.
 */
function plot31a_assignment_submitted_start() {

    if (
        ! isset( $_POST['plot31a_assignment_start_event'] ) ||
        ! is_string( $_POST['plot31a_assignment_start_event'] )
    ) {
        return 0;
    }

    $value = wp_unslash(
        $_POST['plot31a_assignment_start_event']
    );

    return ctype_digit( $value )
        ? absint( $value )
        : 0;
}

/**
 * Prevent publication of invalid assignments.
 */
add_filter(
    'wp_insert_post_data',
    'plot31a_validate_assignment_publication',
    10,
    2
);

function plot31a_validate_assignment_publication(
    $data,
    $postarr
) {

    if (
        'plot31a_assignment' !== $data['post_type'] ||
        ! in_array(
            $data['post_status'],
            array( 'publish', 'future', 'private' ),
            true
        )
    ) {
        return $data;
    }

    $post_id = absint( $postarr['ID'] ?? 0 );

    $event_id = plot31a_assignment_valid_submission()
        ? plot31a_assignment_submitted_start()
        : absint(
            get_post_meta(
                $post_id,
                '_plot31a_assignment_start_event_id',
                true
            )
        );

    $validation = plot31a_assignment_validate_relationships(
        $event_id,
        $post_id,
        plot31a_assignment_valid_submission()
    );

    if ( is_wp_error( $validation ) ) {

        $existing = plot31a_assignment_get_details(
            $post_id
        );

        if ( is_wp_error( $existing ) ) {
            $data['post_status'] = 'draft';
        }
    }

    return $data;
}

/**
 * Save the assignment.
 */
add_action(
    'save_post_plot31a_assignment',
    'plot31a_save_assignment'
);

function plot31a_save_assignment( $post_id ) {

    if (
        ! plot31a_assignment_valid_submission() ||
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $event_id = plot31a_assignment_submitted_start();

    $validation = plot31a_assignment_validate_relationships(
        $event_id,
        $post_id,
        true
    );

    $error_key = 'plot31a_assignment_error_' .
        get_current_user_id() . '_' . $post_id;

    if ( is_wp_error( $validation ) ) {

        set_transient(
            $error_key,
            $validation->get_error_message(),
            5 * MINUTE_IN_SECONDS
        );

        return;
    }

    update_post_meta(
        $post_id,
        '_plot31a_assignment_start_event_id',
        $event_id
    );
    
    update_post_meta(
        $post_id,
        '_plot31a_assignment_end_event_id',
        $validation['end_id']
    );
    
    if (
        isset( $_POST['plot31a_assignment_section'] ) &&
        is_string( $_POST['plot31a_assignment_section'] )
    ) {

        update_post_meta(
            $post_id,
            '_plot31a_assignment_section',
            wp_slash(
                sanitize_text_field(
                    wp_unslash(
                        $_POST['plot31a_assignment_section']
                    )
                )
            )
        );
    }

    delete_transient( $error_key );
}

/**
 * Display assignment validation errors.
 */
add_action(
    'admin_notices',
    'plot31a_assignment_validation_notice'
);

function plot31a_assignment_validation_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_assignment' !== $screen->post_type ||
        'post' !== $screen->base
    ) {
        return;
    }

    $post_id = absint( $_GET['post'] ?? 0 );

    $error_key = 'plot31a_assignment_error_' .
        get_current_user_id() . '_' . $post_id;

    $error = get_transient( $error_key );

    if ( ! $error ) {
        return;
    }

    delete_transient( $error_key );

    printf(
        '<div class="notice notice-error is-dismissible">
            <p>%s Assignment details have not been updated.</p>
        </div>',
        esc_html( $error )
    );
}
/**
 * Define events that can end an entire assignment.
 */
function plot31a_assignment_end_types() {

    return array(
        'cleared',
        'moved',
        'transplanted',
        'given_away',
        'loss',
        'harvested',
    );
}

/**
 * Validate an ending event.
 *
 * A blank ending event is allowed.
 */
function plot31a_assignment_validate_end(
    $end_id,
    $start_event,
    $start_id
) {

    if ( 0 === $end_id ) {
        return null;
    }

    if (
        $end_id === $start_id ||
        'plot31a_event' !== get_post_type( $end_id ) ||
        'publish' !== get_post_status( $end_id )
    ) {
        return new WP_Error(
            'invalid_end_event',
            'Select a valid ending event.'
        );
    }

    $end = plot31a_event_data( $end_id );

    if ( is_wp_error( $end ) ) {
        return $end;
    }

    if (
        ! in_array(
            $end['type'],
            plot31a_assignment_end_types(),
            true
        ) ||
        $end['batch_id'] !== $start_event['batch_id'] ||
        $end['from_id'] !== $start_event['to_id']
    ) {
        return new WP_Error(
            'end_event_mismatch',
            'The ending event must relate to the same batch and location.'
        );
    }
    /*
     * A harvest may only end its own source assignment
     * when the entire occupied growing space is released.
     */
    if ( 'harvested' === $end['type'] ) {
    
        $source_id = absint(
            get_post_meta(
                $end_id,
                '_plot31a_event_source_assignment_id',
                true
            )
        );
    
        $scope = get_post_meta(
            $end_id,
            '_plot31a_event_source_scope',
            true
        );
    
        if (
            'whole' !== $scope ||
            ! $source_id ||
            'plot31a_assignment' !== get_post_type(
                $source_id
            ) ||
            'publish' !== get_post_status(
                $source_id
            ) ||
            absint(
                get_post_meta(
                    $source_id,
                    '_plot31a_assignment_start_event_id',
                    true
                )
            ) !== absint( $start_id )
        ) {
    
            return new WP_Error(
                'invalid_harvest_ending',
                'Only a whole-assignment harvest can end its own source assignment.'
            );
        }
    }
    if (
        in_array(
            $end['type'],
            array( 'moved', 'transplanted' ),
            true
        ) &&
        $end['from_id'] === $end['to_id']
    ) {
        return new WP_Error(
            'not_leaving_location',
            'This event does not leave the growing location.'
        );
    }

    if (
        'actual' === $end['state'] &&
        'actual' !== $start_event['state']
    ) {
        return new WP_Error(
            'invalid_end_state',
            'An actual ending event requires an actual starting event.'
        );
    }

    // Compare dates at their common known precision.
    if (
        'cancelled' !== $end['state'] &&
        '' !== $start_event['date'] &&
        '' !== $end['date']
    ) {

        $length = min(
            strlen( $start_event['date'] ),
            strlen( $end['date'] )
        );

        if ( strcmp(
            substr( $end['date'], 0, $length ),
            substr( $start_event['date'], 0, $length )
        ) < 0 ) {

            return new WP_Error(
                'end_before_start',
                'The ending event cannot precede the starting event.'
            );
        }
    }

    return $end;
}

/**
 * Validate both assignment relationships.
 */
function plot31a_assignment_validate_relationships(
    $start_id,
    $post_id,
    $submitted = false
) {

    $start = plot31a_assignment_validate_start(
        $start_id,
        $post_id
    );

    if ( is_wp_error( $start ) ) {
        return $start;
    }

    $end_id = absint(
        get_post_meta(
            $post_id,
            '_plot31a_assignment_end_event_id',
            true
        )
    );

    if (
        $submitted &&
        isset( $_POST['plot31a_assignment_end_event'] )
    ) {

        $value = $_POST['plot31a_assignment_end_event'];

        if (
            ! is_string( $value ) ||
            ! ctype_digit( $value )
        ) {
            return new WP_Error(
                'invalid_end_selection',
                'Invalid ending event selection.'
            );
        }

        $end_id = absint( $value );
    }

    $end = plot31a_assignment_validate_end(
        $end_id,
        $start,
        $start_id
    );

    if ( is_wp_error( $end ) ) {
        return $end;
    }

    return array(
        'start'  => $start,
        'end_id' => $end_id,
        'end'    => $end,
    );
}

/**
 * Register the Ending Event meta box.
 */
add_action(
    'add_meta_boxes_plot31a_assignment',
    'plot31a_add_assignment_ending_box'
);

function plot31a_add_assignment_ending_box() {

    add_meta_box(
        'plot31a_assignment_ending',
        'Ending Event',
        'plot31a_render_assignment_ending_box',
        'plot31a_assignment',
        'normal',
        'default'
    );
}

/**
 * Display eligible ending events.
 */
function plot31a_render_assignment_ending_box( $post ) {

    $start_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_assignment_start_event_id',
            true
        )
    );

    $start = plot31a_assignment_validate_start(
        $start_id,
        $post->ID
    );

    if ( is_wp_error( $start ) ) {

        echo '<p>Save a valid starting event first.</p>';

        return;
    }

    $end_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_assignment_end_event_id',
            true
        )
    );

    $events = get_posts( array(
        'post_type'      => 'plot31a_event',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => array(
            'relation' => 'AND',
            array(
                'key'   => '_plot31a_event_batch_id',
                'value' => $start['batch_id'],
            ),
            array(
                'key'   => '_plot31a_event_from_id',
                'value' => $start['to_id'],
            ),
            array(
                'key'     => '_plot31a_event_type',
                'value'   => plot31a_assignment_end_types(),
                'compare' => 'IN',
            ),
        ),
    ) );

    ?>

    <p>
        <label for="plot31a_assignment_end_event">
            <strong>Event ending this entire assignment</strong>
        </label>
    </p>

    <select name="plot31a_assignment_end_event"
            id="plot31a_assignment_end_event"
            class="widefat">

        <option value="0">No ending event</option>

        <?php foreach ( $events as $event ) :

            $end = plot31a_assignment_validate_end(
                $event->ID,
                $start,
                $start_id
            );

            if ( is_wp_error( $end ) ) {
                continue;
            }

            $label = implode(
                ' | ',
                array(
                    plot31a_event_display_date( $end['date'] )
                        ?: 'Unknown date',
                    $event->post_title,
                    ucfirst( $end['state'] ),
                )
            );

            ?>

            <option value="<?php echo esc_attr( $event->ID ); ?>"
                <?php selected( $end_id, $event->ID ); ?>>

                <?php echo esc_html( $label ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p class="description">
        Only select an ending event when it applies
        to the entire assignment. Partial movements
        or losses must not close the assignment.
        A planned ending event does not complete
        an active assignment.
    </p>

    <?php if ( $end_id ) :

        $end = plot31a_assignment_validate_end(
            $end_id,
            $start,
            $start_id
        );

        if ( is_wp_error( $end ) ) {

            printf(
                '<p style="color:#b32d2e;">%s</p>',
                esc_html( $end->get_error_message() )
            );

        } else {

            echo '<p><strong>Recorded end date:</strong> ' .
                esc_html(
                    plot31a_event_display_date( $end['date'] )
                        ?: 'Unknown'
                ) .
                '</p>';
        }

    endif;
}
/**
 * Automatically create a location assignment after
 * a valid location-establishing event is saved.
 *
 * Priority 30 ensures the event metadata has already
 * been saved by the growing events module.
 */
add_action(
    'save_post_plot31a_event',
    'plot31a_auto_create_assignment',
    30
);

function plot31a_auto_create_assignment( $event_id ) {

    if (
        ! plot31a_event_valid_submission() ||
        wp_is_post_autosave( $event_id ) ||
        wp_is_post_revision( $event_id ) ||
        ! current_user_can( 'edit_post', $event_id ) ||
        'publish' !== get_post_status( $event_id )
    ) {
        return;
    }

    // Do not act on a rejected form submission.
    $submitted = plot31a_event_data(
        $event_id,
        true
    );

    if ( is_wp_error( $submitted ) ) {
        return;
    }

    // Use the shared assignment creation functionality.
    plot31a_create_assignment_for_saved_event( $event_id );
}

/**
 * Create an assignment from an already saved event.
 *
 * Shared by the standard Growing Event editor
 * and the simplified planting workflow.
 */
function plot31a_create_assignment_for_saved_event( $event_id ) {

    if (
        ! current_user_can( 'manage_options' ) ||
        'plot31a_event' !== get_post_type( $event_id ) ||
        'publish' !== get_post_status( $event_id ) ||
        ! current_user_can( 'edit_post', $event_id )
    ) {
        return;
    }

    // Retrieve the successfully stored event.
    $event = plot31a_event_data( $event_id );

    if ( is_wp_error( $event ) ) {
        return;
    }

    if (
        ! in_array(
            $event['type'],
            plot31a_assignment_start_types(),
            true
        ) ||
        ! $event['to_id'] ||
        'cancelled' === $event['state']
    ) {
        return;
    }

    // No new location assignment for a transplant
    // recorded within the same growing location.
    if (
        $event['from_id'] &&
        $event['from_id'] === $event['to_id']
    ) {
        return;
    }

    $notice_key = 'plot31a_auto_assignment_' .
        get_current_user_id() . '_' . $event_id;

    // Prevent duplicate assignments.
    $existing = plot31a_assignment_find_for_event(
        $event_id
    );

    if ( $existing ) {

        set_transient(
            $notice_key,
            array(
                'result'        => 'existing',
                'assignment_id' => $existing,
            ),
            5 * MINUTE_IN_SECONDS
        );

        return;
    }

    // Respect previously trashed assignments.
    $trashed = get_posts( array(
        'post_type'      => 'plot31a_assignment',
        'post_status'    => 'trash',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_key'       => '_plot31a_assignment_start_event_id',
        'meta_value'     => $event_id,
    ) );

    if ( ! empty( $trashed ) ) {

        set_transient(
            $notice_key,
            array(
                'result' => 'trashed',
            ),
            5 * MINUTE_IN_SECONDS
        );

        return;
    }

    // Validate the starting event.
    $validation = plot31a_assignment_validate_start(
        $event_id
    );

    if ( is_wp_error( $validation ) ) {
        return;
    }

    // Generate an informative assignment title.
    $title = get_the_title( $event['batch_id'] ) .
        ' — ' .
        plot31a_event_location_name(
            $event['to_id']
        );

    // Create a draft first so the relationship exists
    // before the publication validation runs.
    $assignment_id = wp_insert_post(
        wp_slash( array(
            'post_type'   => 'plot31a_assignment',
            'post_title'  => $title,
            'post_status' => 'draft',
            'meta_input'  => array(

                '_plot31a_assignment_start_event_id' =>
                    $event_id,

                '_plot31a_assignment_created_automatically' =>
                    1,
            ),
        ) ),
        true
    );

    if (
        is_wp_error( $assignment_id ) ||
        ! $assignment_id
    ) {

        set_transient(
            $notice_key,
            array(
                'result' => 'failed',
            ),
            5 * MINUTE_IN_SECONDS
        );

        return;
    }

    // Publish using the stored, validated relationship.
    $published = wp_update_post(
        array(
            'ID'          => $assignment_id,
            'post_status' => 'publish',
        ),
        true
    );

    if (
        is_wp_error( $published ) ||
        'publish' !== get_post_status( $assignment_id )
    ) {

        set_transient(
            $notice_key,
            array(
                'result'        => 'draft',
                'assignment_id' => $assignment_id,
            ),
            5 * MINUTE_IN_SECONDS
        );

        return;
    }

    set_transient(
        $notice_key,
        array(
            'result'        => 'created',
            'assignment_id' => $assignment_id,
        ),
        5 * MINUTE_IN_SECONDS
    );
}

/**
 * Display feedback on the growing event screen.
 */
add_action(
    'admin_notices',
    'plot31a_auto_assignment_notice'
);

function plot31a_auto_assignment_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_event' !== $screen->post_type ||
        'post' !== $screen->base ||
        ! current_user_can( 'manage_options' )
    ) {
        return;
    }

    $event_id = absint( $_GET['post'] ?? 0 );

    $notice_key = 'plot31a_auto_assignment_' .
        get_current_user_id() . '_' . $event_id;

    $notice = get_transient( $notice_key );

    if ( ! is_array( $notice ) ) {
        return;
    }

    delete_transient( $notice_key );

    $messages = array(
        'created' => 'Location assignment created automatically.',
        'existing' => 'A location assignment already exists for this event.',
        'trashed' => 'A previously trashed assignment was not recreated.',
        'failed' => 'The event was saved, but assignment creation failed.',
        'draft' => 'The assignment was created as a draft and requires review.',
    );

    $result = $notice['result'] ?? '';

    if ( ! isset( $messages[ $result ] ) ) {
        return;
    }

    $class = 'created' === $result
        ? 'notice-success'
        : (
            in_array(
                $result,
                array( 'failed', 'draft' ),
                true
            )
                ? 'notice-warning'
                : 'notice-info'
        );

    printf(
        '<div class="notice %s is-dismissible"><p>%s',
        esc_attr( $class ),
        esc_html( $messages[ $result ] )
    );

    if ( ! empty( $notice['assignment_id'] ) ) {

        printf(
            ' <a href="%s">View location assignment</a>',
            esc_url(
                get_edit_post_link(
                    $notice['assignment_id']
                )
            )
        );
    }

    echo '</p></div>';
}
/**
 * Define how much of a source assignment is affected.
 */
function plot31a_assignment_scope_options() {

    return array(
        'unknown' => 'Not specified',
        'partial' => 'Part of the assignment',
        'whole'   => 'The entire assignment',
    );
}

/**
 * Add source assignment details to growing events.
 */
add_action(
    'add_meta_boxes_plot31a_event',
    'plot31a_add_event_source_box'
);

function plot31a_add_event_source_box() {

    add_meta_box(
        'plot31a_event_source_assignment',
        'Source Location Assignment',
        'plot31a_render_event_source_box',
        'plot31a_event',
        'normal',
        'default'
    );
}

/**
 * Display the source assignment and movement scope.
 */
function plot31a_render_event_source_box( $post ) {

    wp_nonce_field(
        'plot31a_save_event_source',
        'plot31a_event_source_nonce'
    );

    $source_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_event_source_assignment_id',
            true
        )
    );

    $scope = get_post_meta(
        $post->ID,
        '_plot31a_event_source_scope',
        true
    ) ?: 'unknown';

    $assignments = get_posts( array(
        'post_type'      => 'plot31a_assignment',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    ?>

    <div id="plot31a_source_fields">

        <p>
            <label for="plot31a_event_source_id">
                <strong>Source assignment</strong>
            </label>
        </p>

        <select
            name="plot31a_event_source_id"
            id="plot31a_event_source_id"
            class="widefat">

            <option value="0">Not specified</option>

            <?php foreach ( $assignments as $assignment ) :

                $details = plot31a_assignment_get_details(
                    $assignment->ID
                );

                if (
                    is_wp_error( $details ) ||
                    'cancelled' === $details['status']
                ) {
                    continue;
                }

                $label = $assignment->post_title .
                    ' | ' .
                    ucfirst( $details['status'] );

                if ( ! empty( $details['section'] ) ) {

                    $label .= ' | ' . $details['section'];
                }

                ?>

                <option
                    value="<?php echo esc_attr(
                        $assignment->ID
                    ); ?>"
                    data-batch="<?php echo esc_attr(
                        $details['batch_id']
                    ); ?>"
                    data-location="<?php echo esc_attr(
                        $details['location_id']
                    ); ?>"
                    <?php selected(
                        $source_id,
                        $assignment->ID
                    ); ?>>

                    <?php echo esc_html( $label ); ?>

                </option>

            <?php endforeach; ?>

        </select>

        <p>
            <label for="plot31a_event_source_scope">
                <strong>
                    How much of the assignment is affected?
                </strong>
            </label>
        </p>

        <select
            name="plot31a_event_source_scope"
            id="plot31a_event_source_scope"
            class="widefat">

            <?php foreach (
                plot31a_assignment_scope_options()
                as $value => $label
            ) : ?>

                <option
                    value="<?php echo esc_attr( $value ); ?>"
                    <?php selected( $scope, $value ); ?>>

                    <?php echo esc_html( $label ); ?>

                </option>

            <?php endforeach; ?>

        </select>

        <p class="description">
            Only choose the entire assignment if no part
            of that assignment will remain at the source.
        </p>

    </div>

    <script>
        (function () {

            const box = document.getElementById(
                'plot31a_event_source_assignment'
            );

            const type = document.getElementById(
                'plot31a_event_type'
            );

            const batch = document.querySelector(
                'select[name="plot31a_event[batch_id]"]'
            );

            const from = document.getElementById(
                'plot31a_event_from_id'
            );

            const source = document.getElementById(
                'plot31a_event_source_id'
            );

            const scope = document.getElementById(
                'plot31a_event_source_scope'
            );

            if (
                !box || !type || !batch ||
                !from || !source || !scope
            ) {
                return;
            }

            const options = Array.from(
                source.options
            ).map(function (option) {
                return option.cloneNode(true);
            });

            const applicable = [
                'cleared',
                'moved',
                'transplanted',
                'given_away',
                'loss',
                'harvested'
            ];

            function refreshSourceAssignments() {

                const visible =
                    applicable.includes(type.value) &&
                    from.value !== '0' &&
                    batch.value !== '0';

                box.hidden = !visible;

                source.disabled = !visible;
                scope.disabled = !visible;

                const previous = source.value;

                source.replaceChildren();

                options.forEach(function (option) {

                    if (
                        option.value === '0' ||
                        (
                            option.dataset.batch === batch.value &&
                            option.dataset.location === from.value
                        )
                    ) {

                        source.appendChild(
                            option.cloneNode(true)
                        );
                    }
                });

                source.value = previous;

                if (source.selectedIndex < 0) {

                    source.value = '0';
                    scope.value = 'unknown';
                }
            }

            type.addEventListener(
                'change',
                refreshSourceAssignments
            );

            batch.addEventListener(
                'change',
                refreshSourceAssignments
            );

            from.addEventListener(
                'change',
                refreshSourceAssignments
            );

            refreshSourceAssignments();

        }());
    </script>

    <?php
}
/**
 * Validate a harvest against its source assignment.
 */
function plot31a_validate_harvest_source(
    $event,
    $start,
    $details
) {

    if ( 'cancelled' === $details['status'] ) {

        return new WP_Error(
            'cancelled_harvest_source',
            'A cancelled assignment cannot be harvested.'
        );
    }

    if (
        'actual' === $event['state'] &&
        'actual' !== $start['state']
    ) {

        return new WP_Error(
            'harvest_before_planting',
            'An actual harvest requires an actual starting event.'
        );
    }

    /*
     * Compare the harvest date with the starting date
     * at their common known precision.
     */
    if (
        '' !== $event['date'] &&
        '' !== $start['date']
    ) {

        $length = min(
            strlen( $event['date'] ),
            strlen( $start['date'] )
        );

        if ( strcmp(
            substr( $event['date'], 0, $length ),
            substr( $start['date'], 0, $length )
        ) < 0 ) {

            return new WP_Error(
                'harvest_before_start',
                'The harvest cannot precede the growing assignment.'
            );
        }
    }

    /*
     * A harvest must not occur after an actual
     * ending event for this assignment.
     */
    if (
        ! empty( $details['end_event_id'] ) &&
        ! empty( $details['end_date'] ) &&
        '' !== $event['date'] &&
        'actual' === get_post_meta(
            $details['end_event_id'],
            '_plot31a_event_state',
            true
        )
    ) {

        $length = min(
            strlen( $event['date'] ),
            strlen( $details['end_date'] )
        );

        if ( strcmp(
            substr( $event['date'], 0, $length ),
            substr( $details['end_date'], 0, $length )
        ) > 0 ) {

            return new WP_Error(
                'harvest_after_end',
                'The harvest cannot occur after the assignment has ended.'
            );
        }
    }

    return true;
}

/**
 * Save source assignment and movement scope.
 */
add_action(
    'save_post_plot31a_event',
    'plot31a_save_event_source_details',
    40
);

function plot31a_save_event_source_details( $event_id ) {

    if (
        ! plot31a_event_valid_submission() ||
        wp_is_post_autosave( $event_id ) ||
        wp_is_post_revision( $event_id ) ||
        ! current_user_can( 'edit_post', $event_id ) ||
        ! isset( $_POST['plot31a_event_source_nonce'] ) ||
        ! is_string( $_POST['plot31a_event_source_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_event_source_nonce']
                )
            ),
            'plot31a_save_event_source'
        )
    ) {
        return;
    }

    $submitted_event = plot31a_event_data(
        $event_id,
        true
    );

    $event = plot31a_event_data( $event_id );

    if (
        is_wp_error( $submitted_event ) ||
        is_wp_error( $event )
    ) {
        return;
    }

    $error_key = 'plot31a_source_error_' .
        get_current_user_id() . '_' . $event_id;

    $source_id = 0;
    $scope = 'unknown';

    if (
        in_array(
            $event['type'],
            array_merge(
                plot31a_assignment_end_types(),
                array( 'harvested' )
            ),
            true
        ) &&
        $event['from_id']
    ) {

        $raw_source = $_POST['plot31a_event_source_id'] ?? '0';

        $raw_scope = $_POST['plot31a_event_source_scope']
            ?? 'unknown';

        if (
            ! is_string( $raw_source ) ||
            ! ctype_digit( $raw_source ) ||
            ! is_string( $raw_scope )
        ) {
            return;
        }

        $source_id = absint( $raw_source );

        $scope = sanitize_key(
            wp_unslash( $raw_scope )
        );

        if ( ! array_key_exists(
            $scope,
            plot31a_assignment_scope_options()
        ) ) {
            return;
        }

        if ( 'whole' === $scope && ! $source_id ) {

            set_transient(
                $error_key,
                'Select the source assignment before choosing the entire assignment.',
                5 * MINUTE_IN_SECONDS
            );

            return;
        }

        if ( $source_id ) {

            $details = plot31a_assignment_get_details(
                $source_id
            );

            if (
                'plot31a_assignment' !== get_post_type( $source_id ) ||
                'publish' !== get_post_status( $source_id ) ||
                is_wp_error( $details ) ||
                $details['batch_id'] !== $event['batch_id'] ||
                $details['location_id'] !== $event['from_id']
            ) {

                set_transient(
                    $error_key,
                    'The source assignment does not match this batch and location.',
                    5 * MINUTE_IN_SECONDS
                );

                return;
            }

            $start = plot31a_event_data(
                $details['start_event_id']
            );

            if ( is_wp_error( $start ) ) {
                return;
            }

            if ( 'harvested' === $event['type'] ) {
            
                $validation = plot31a_validate_harvest_source(
                    $event,
                    $start,
                    $details
                );
            
            } else {
            
                $validation = plot31a_assignment_validate_end(
                    $event_id,
                    $start,
                    $details['start_event_id']
                );
            }

            if ( is_wp_error( $validation ) ) {

                set_transient(
                    $error_key,
                    $validation->get_error_message(),
                    5 * MINUTE_IN_SECONDS
                );

                return;
            }
        }
    }

    update_post_meta(
        $event_id,
        '_plot31a_event_source_assignment_id',
        $source_id
    );

    update_post_meta(
        $event_id,
        '_plot31a_event_source_scope',
        $scope
    );

    delete_transient( $error_key );
}

/**
 * Display source assignment validation errors.
 */
add_action(
    'admin_notices',
    'plot31a_event_source_notice'
);

function plot31a_event_source_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_event' !== $screen->post_type ||
        'post' !== $screen->base
    ) {
        return;
    }

    $post_id = absint( $_GET['post'] ?? 0 );

    $error_key = 'plot31a_source_error_' .
        get_current_user_id() . '_' . $post_id;

    $error = get_transient( $error_key );

    if ( ! $error ) {
        return;
    }

    delete_transient( $error_key );

    printf(
        '<div class="notice notice-warning is-dismissible">
            <p>%s Source assignment details have not been updated.</p>
        </div>',
        esc_html( $error )
    );
}
/**
 * Automatically link whole-assignment ending events.
 *
 * Runs after event metadata, destination assignments
 * and source assignment details have been saved.
 */
add_action(
    'save_post_plot31a_event',
    'plot31a_auto_end_assignment',
    50
);

function plot31a_auto_end_assignment( $event_id ) {

    if (
        ! plot31a_event_valid_submission() ||
        wp_is_post_autosave( $event_id ) ||
        wp_is_post_revision( $event_id ) ||
        ! current_user_can( 'edit_post', $event_id ) ||
        'publish' !== get_post_status( $event_id ) ||
        ! isset( $_POST['plot31a_event_source_nonce'] ) ||
        ! is_string( $_POST['plot31a_event_source_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_event_source_nonce']
                )
            ),
            'plot31a_save_event_source'
        )
    ) {
        return;
    }

    $submitted = plot31a_event_data(
        $event_id,
        true
    );

    $event = plot31a_event_data( $event_id );

    if (
        is_wp_error( $submitted ) ||
        is_wp_error( $event )
    ) {
        return;
    }

    $user_id = get_current_user_id();

    $notice_key = 'plot31a_auto_end_' .
        $user_id . '_' . $event_id;

    $source_error = 'plot31a_source_error_' .
        $user_id . '_' . $event_id;

    // Do not act on rejected source details.
    if ( get_transient( $source_error ) ) {
        return;
    }

    $source_id = absint(
        get_post_meta(
            $event_id,
            '_plot31a_event_source_assignment_id',
            true
        )
    );

    $scope = get_post_meta(
        $event_id,
        '_plot31a_event_source_scope',
        true
    );

    // Confirm that the submitted source information
    // matches the stored metadata.
    if (
        in_array(
            $event['type'],
            plot31a_assignment_end_types(),
            true
        ) &&
        $event['from_id']
    ) {

        $raw_source = $_POST['plot31a_event_source_id'] ?? '0';

        $raw_scope = $_POST['plot31a_event_source_scope']
            ?? 'unknown';

        if (
            ! is_string( $raw_source ) ||
            ! ctype_digit( $raw_source ) ||
            ! is_string( $raw_scope ) ||
            absint( $raw_source ) !== $source_id ||
            sanitize_key( wp_unslash( $raw_scope ) ) !== $scope
        ) {
            return;
        }

    } elseif (
        $source_id ||
        'unknown' !== $scope
    ) {
        return;
    }

    /*
     * Use the shared source completion functionality.
     */
    plot31a_end_assignment_for_saved_event(
        $event_id
    );
}

/**
 * Apply source completion for a validated, saved event.
 *
 * Shared by the standard event editor and the
 * simplified growing workflows.
 */
function plot31a_end_assignment_for_saved_event(
    $event_id
) {

    if (
        ! current_user_can( 'manage_options' ) ||
        'plot31a_event' !== get_post_type( $event_id ) ||
        'publish' !== get_post_status( $event_id ) ||
        ! current_user_can( 'edit_post', $event_id )
    ) {
        return;
    }

    $event = plot31a_event_data( $event_id );

    if ( is_wp_error( $event ) ) {
        return;
    }

    $user_id = get_current_user_id();

    $notice_key = 'plot31a_auto_end_' .
        $user_id . '_' . $event_id;

    $source_id = absint(
        get_post_meta(
            $event_id,
            '_plot31a_event_source_assignment_id',
            true
        )
    );

    $scope = get_post_meta(
        $event_id,
        '_plot31a_event_source_scope',
        true
    );

    if ( ! array_key_exists(
        $scope,
        plot31a_assignment_scope_options()
    ) ) {
        return;
    }

    $desired_id = 'whole' === $scope
        ? $source_id
        : 0;
    
    /*
     * A cancelled harvest must not retain an automatic
     * ending relationship.
     */
    if (
        'harvested' === $event['type'] &&
        'cancelled' === $event['state']
    ) {
        $desired_id = 0;
    }

    $messages = array();

    /**
     * Remove obsolete automatic ending relationships.
     *
     * Only remove relationships originally created
     * by this automation, never manual relationships.
     */
    $previous = get_posts( array(
        'post_type' => 'plot31a_assignment',
        'post_status' => array(
            'publish',
            'draft',
            'pending',
            'private',
            'future',
            'trash',
        ),
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_key'       => '_plot31a_assignment_auto_end_event_id',
        'meta_value'     => $event_id,
    ) );

    foreach ( $previous as $assignment_id ) {

        $assignment_id = (int) $assignment_id;

        if ( $assignment_id === $desired_id ) {
            continue;
        }

        $current_end = absint(
            get_post_meta(
                $assignment_id,
                '_plot31a_assignment_end_event_id',
                true
            )
        );

        if ( $current_end === $event_id ) {

            delete_post_meta(
                $assignment_id,
                '_plot31a_assignment_end_event_id'
            );

            $messages[] =
                'Previous automatic ending relationship removed.';
        }

        delete_post_meta(
            $assignment_id,
            '_plot31a_assignment_auto_end_event_id'
        );
    }

    /**
     * Establish the new automatic ending relationship.
     */
    if ( $desired_id ) {

        $start_id = absint(
            get_post_meta(
                $desired_id,
                '_plot31a_assignment_start_event_id',
                true
            )
        );

        $start = plot31a_assignment_validate_start(
            $start_id,
            $desired_id
        );

        if (
            'plot31a_assignment' !== get_post_type( $desired_id ) ||
            'publish' !== get_post_status( $desired_id ) ||
            is_wp_error( $start )
        ) {

            $messages[] =
                'Automatic ending requires a valid source assignment.';

        } else {

            $validation = plot31a_assignment_validate_end(
                $event_id,
                $start,
                $start_id
            );

            if ( is_wp_error( $validation ) ) {

                $messages[] =
                    $validation->get_error_message();

            } else {

                $existing_end = absint(
                    get_post_meta(
                        $desired_id,
                        '_plot31a_assignment_end_event_id',
                        true
                    )
                );

                if (
                    $existing_end &&
                    $existing_end !== $event_id
                ) {

                    $messages[] =
                        'The source already has another ending event. ' .
                        'The existing relationship has been preserved.';

                } elseif ( $existing_end === $event_id ) {

                    $messages[] =
                        'This ending event is already linked to the source assignment.';

                } elseif ( 'cancelled' !== $event['state'] ) {

                    update_post_meta(
                        $desired_id,
                        '_plot31a_assignment_end_event_id',
                        $event_id
                    );

                    if (
                        $event_id === absint(
                            get_post_meta(
                                $desired_id,
                                '_plot31a_assignment_end_event_id',
                                true
                            )
                        )
                    ) {

                        update_post_meta(
                            $desired_id,
                            '_plot31a_assignment_auto_end_event_id',
                            $event_id
                        );

                        $messages[] = 'actual' === $event['state']
                            ? 'Source location assignment completed.'
                            : 'Planned ending event linked automatically.';

                    } else {

                        $messages[] =
                            'Automatic ending relationship could not be saved.';
                    }
                }
            }
        }
    }

    // Warn about any remaining manually selected ending
    // relationship that does not match the new scope.
    $remaining = get_posts( array(
        'post_type'      => 'plot31a_assignment',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_key'       => '_plot31a_assignment_end_event_id',
        'meta_value'     => $event_id,
    ) );

    foreach ( $remaining as $assignment_id ) {

        if ( (int) $assignment_id !== $desired_id ) {

            $messages[] =
                'A separate ending relationship remains linked. ' .
                'Please review it because the movement scope has changed.';

            break;
        }
    }

    if ( ! empty( $messages ) ) {

        set_transient(
            $notice_key,
            $messages,
            5 * MINUTE_IN_SECONDS
        );
    }
}

/**
 * Display automatic ending feedback.
 */
add_action(
    'admin_notices',
    'plot31a_auto_end_notice'
);

function plot31a_auto_end_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_event' !== $screen->post_type ||
        'post' !== $screen->base
    ) {
        return;
    }

    $event_id = absint( $_GET['post'] ?? 0 );

    $notice_key = 'plot31a_auto_end_' .
        get_current_user_id() . '_' . $event_id;

    $messages = get_transient( $notice_key );

    if ( ! is_array( $messages ) || empty( $messages ) ) {
        return;
    }

    delete_transient( $notice_key );

    echo '<div class="notice notice-info is-dismissible">';

    foreach ( $messages as $message ) {

        printf(
            '<p>%s</p>',
            esc_html( $message )
        );
    }

    echo '</div>';
}

/**
 * Remove automatically created ending relationships
 * when their growing event is withdrawn.
 */
function plot31a_remove_automatic_endings( $event_id ) {

    $event_id = absint( $event_id );

    if ( ! $event_id ) {
        return;
    }

    $assignments = get_posts( array(
        'post_type' => 'plot31a_assignment',
        'post_status' => array(
            'publish',
            'draft',
            'pending',
            'private',
            'future',
            'trash',
        ),
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_key' =>
            '_plot31a_assignment_auto_end_event_id',
        'meta_value' => $event_id,
    ) );

    foreach ( $assignments as $assignment_id ) {

        $current_end = absint(
            get_post_meta(
                $assignment_id,
                '_plot31a_assignment_end_event_id',
                true
            )
        );

        /*
         * Remove the ending only if it still points
         * to the automatically linked event.
         */
        if ( $current_end === $event_id ) {

            delete_post_meta(
                $assignment_id,
                '_plot31a_assignment_end_event_id',
                $event_id
            );
        }

        /*
         * Remove the obsolete automation marker.
         */
        delete_post_meta(
            $assignment_id,
            '_plot31a_assignment_auto_end_event_id',
            $event_id
        );
    }
}

/**
 * Handle growing events removed from published status.
 */
add_action(
    'transition_post_status',
    'plot31a_handle_withdrawn_ending_event',
    10,
    3
);

function plot31a_handle_withdrawn_ending_event(
    $new_status,
    $old_status,
    $post
) {

    if (
        'plot31a_event' !== $post->post_type ||
        'publish' !== $old_status ||
        'publish' === $new_status
    ) {
        return;
    }

    plot31a_remove_automatic_endings(
        $post->ID
    );
}

/**
 * Handle permanent deletion of growing events.
 */
add_action(
    'after_delete_post',
    'plot31a_handle_deleted_ending_event',
    10,
    2
);

function plot31a_handle_deleted_ending_event(
    $post_id,
    $post
) {

    if ( 'plot31a_event' !== $post->post_type ) {
        return;
    }

    plot31a_remove_automatic_endings(
        $post_id
    );
}

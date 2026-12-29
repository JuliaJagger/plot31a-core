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
/**
 * Event types and location requirements.
 *
 * Each row contains:
 * Label, source requirement, destination requirement.
 */
function plot31a_event_types() {

    return array(
        'sown' => array( 'Sown', 'none', 'required' ),
        'chitted' => array( 'Chitted', 'optional', 'none' ),
        'germination' => array( 'Germination', 'optional', 'none' ),
        'potted_on' => array( 'Potted on', 'optional', 'none' ),
        'hardened_off' => array( 'Hardened off', 'optional', 'none' ),
        'acquired' => array( 'Acquired', 'none', 'optional' ),
        'existing' => array( 'Existing plants', 'none', 'required' ),
        'planted' => array( 'Planted', 'none', 'required' ),
        'transplanted' => array( 'Transplanted', 'optional', 'required' ),
        'moved' => array( 'Moved', 'required', 'required' ),
        'thinned' => array( 'Thinned', 'optional', 'none' ),
        'loss' => array( 'Plant loss', 'optional', 'none' ),
        'given_away' => array( 'Given away', 'optional', 'none' ),
        'harvested' => array( 'Harvested', 'required', 'none' ),
        'cleared' => array( 'Cleared', 'required', 'none' ),
        'observation' => array( 'Observation', 'optional', 'none' ),
    );
}

/**
 * Define event quantity units.
 */
function plot31a_event_units() {

    return array(
        ''          => 'Not specified',
        'seeds'     => 'Seeds',
        'seedlings' => 'Seedlings',
        'plants'    => 'Plants',
        'sets'      => 'Sets',
        'tubers'    => 'Tubers',
        'cloves'    => 'Cloves',
        'crowns'    => 'Crowns',
        'cuttings'  => 'Cuttings',
        'divisions' => 'Divisions',
        'other'     => 'Other',
    );
}

/**
 * Determine whether a location is available
 * for a new growing activity.
 */
function plot31a_event_location_is_available(
    $location_id,
    $state = 'actual'
) {

    $location_id = absint( $location_id );

    if (
        ! $location_id ||
        'plot31a_feature' !== get_post_type( $location_id ) ||
        'publish' !== get_post_status( $location_id )
    ) {
        return false;
    }

    $construction = get_post_meta(
        $location_id,
        '_plot31a_construction_status',
        true
    );

    if ( in_array(
        $construction,
        array( 'cancelled', 'removed' ),
        true
    ) ) {
        return false;
    }

    return plot31a_feature_supports_growing(
        $location_id,
        'actual' !== $state
    );
}

/**
 * Retrieve available growing locations.
 */
function plot31a_event_locations(
    $state = 'actual'
) {

    $locations = get_posts( array(
        'post_type'      => 'plot31a_feature',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    return array_values(
        array_filter(
            $locations,
            function ( $location ) use ( $state ) {

                return plot31a_event_location_is_available(
                    $location->ID,
                    $state
                );
            }
        )
    );
}

/**
 * Register the event details meta box.
 */
add_action(
    'add_meta_boxes_plot31a_event',
    'plot31a_add_event_meta_box'
);

function plot31a_add_event_meta_box() {

    add_meta_box(
        'plot31a_event_details',
        'Growing Event Details',
        'plot31a_render_event_meta_box',
        'plot31a_event',
        'normal',
        'high'
    );
}

/**
 * Render growing event fields.
 */
function plot31a_render_event_meta_box( $post ) {

    wp_nonce_field(
        'plot31a_save_event_details',
        'plot31a_event_nonce'
    );

    $quick_harvest = 'auto-draft' === $post->post_status && isset( $_GET['plot31a_quick_harvest'] ) && '1' === $_GET['plot31a_quick_harvest'];
    $get = function ( $key, $default = '' ) use ( $post, $quick_harvest ) {
        if ( $quick_harvest && 'type' === $key ) $default = 'harvested';
        if ( $quick_harvest && 'state' === $key ) $default = 'actual';
        if ( $quick_harvest && 'date' === $key ) $default = wp_date( 'Y-m-d' );

        $meta_key = '_plot31a_event_' . $key;

        return metadata_exists(
            'post',
            $post->ID,
            $meta_key
        )
            ? get_post_meta( $post->ID, $meta_key, true )
            : $default;
    };

    $batches = get_posts( array(
        'post_type'      => 'plot31a_batch',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $locations = plot31a_event_locations( 'planned' );

/*
 * Retain previously selected historical locations,
 * even when they are no longer available.
 */
$location_ids = array_map(
    'intval',
    wp_list_pluck( $locations, 'ID' )
);

foreach ( array( 'from_id', 'to_id' ) as $key ) {

    $saved_id = absint( $get( $key ) );

    if (
        $saved_id &&
        ! in_array( $saved_id, $location_ids, true ) &&
        'plot31a_feature' === get_post_type( $saved_id ) &&
        'publish' === get_post_status( $saved_id )
    ) {

        $locations[] = get_post( $saved_id );
        $location_ids[] = $saved_id;
    }
}
    /**
     * Preselect the batch when opening a new event
     * directly from a growing batch record.
     */
    $selected_batch_id = absint(
        $get( 'batch_id' )
    );
    
    if (
        'auto-draft' === $post->post_status &&
        ! $selected_batch_id &&
        isset( $_GET['plot31a_batch_id'] ) &&
        is_string( $_GET['plot31a_batch_id'] )
    ) {
    
        $requested_batch = absint(
            $_GET['plot31a_batch_id']
        );
    
        if (
            $requested_batch > 0 &&
            'plot31a_batch' === get_post_type( $requested_batch ) &&
            'publish' === get_post_status( $requested_batch )
        ) {
            $selected_batch_id = $requested_batch;
        }
    }

    ?>

    <p><strong>Growing batch</strong></p>

    <select name="plot31a_event[batch_id]"
            aria-label="Growing batch"
            class="widefat">

        <option value="0">Select a growing batch</option>

        <?php foreach ( $batches as $batch ) : ?>

            <option value="<?php echo esc_attr( $batch->ID ); ?>"
                <?php selected(
                    $selected_batch_id,
                    $batch->ID
                ); ?>>

                <?php echo esc_html( $batch->post_title ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p><strong>Event type</strong></p>

    <select name="plot31a_event[type]"
            id="plot31a_event_type"
            aria-label="Event type"
            class="widefat">

        <option value="">Select an event type</option>

        <?php foreach ( plot31a_event_types() as $key => $type ) : ?>

            <option
                value="<?php echo esc_attr( $key ); ?>"
                data-from="<?php echo esc_attr( $type[1] ); ?>"
                data-to="<?php echo esc_attr( $type[2] ); ?>"
                <?php selected( $get( 'type' ), $key ); ?>>

                <?php echo esc_html( $type[0] ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p><strong>Event status</strong></p>

    <select name="plot31a_event[state]"
            aria-label="Event status"
            class="widefat">

        <option value="actual"
            <?php selected( $get( 'state', 'actual' ), 'actual' ); ?>>
            Actual
        </option>

        <option value="planned"
            <?php selected( $get( 'state', 'actual' ), 'planned' ); ?>>
            Planned
        </option>

        <option value="cancelled"
            <?php selected( $get( 'state' ), 'cancelled' ); ?>>
            Cancelled
        </option>

    </select>

    <p><strong>Event date</strong></p>
    
    <input type="text"
           name="plot31a_event[date]"
           aria-label="Event date"
           placeholder="DD/MM/YYYY"
           value="<?php echo esc_attr(
               plot31a_event_display_date(
                   $get( 'date' )
               )
           ); ?>">
    
    <p class="description">
        Enter DD/MM/YYYY, MM/YYYY or YYYY.
        Leave blank if unknown.
    </p>

<div id="plot31a_event_quantity_fields">

    <p><strong>Quantity</strong></p>

    <input type="number"
           name="plot31a_event[quantity]"
           aria-label="Quantity"
           min="0"
           step="1"
           value="<?php echo esc_attr( $get( 'quantity' ) ); ?>">

    <select name="plot31a_event[unit]"
            aria-label="Quantity unit">

        <?php foreach ( plot31a_event_units() as $key => $label ) : ?>

            <option value="<?php echo esc_attr( $key ); ?>"
                <?php selected( $get( 'unit' ), $key ); ?>>

                <?php echo esc_html( $label ); ?>

            </option>

        <?php endforeach; ?>

    </select>

</div>
    <?php foreach (
        array( 'from_id', 'to_id' ) as $key
    ) : ?>

        <div id="plot31a_event_row_<?php echo esc_attr( $key ); ?>">

            <p>
                <label for="plot31a_event_<?php echo esc_attr( $key ); ?>">
                    <strong id="plot31a_event_label_<?php
                        echo esc_attr( $key );
                    ?>">

                        <?php echo 'from_id' === $key
                            ? 'From location'
                            : 'To location'; ?>

                    </strong>
                </label>
            </p>

            <select name="plot31a_event[<?php echo esc_attr( $key ); ?>]"
                    id="plot31a_event_<?php echo esc_attr( $key ); ?>"
                    class="widefat">

                <option value="0">Not specified</option>

                <?php foreach ( $locations as $location ) : ?>

                    <option value="<?php echo esc_attr( $location->ID ); ?>"
                        <?php selected( $get( $key ), $location->ID ); ?>>

                        <?php

echo esc_html( $location->post_title );

if ( ! plot31a_event_location_is_available(
    $location->ID,
    'actual'
) ) {

    echo plot31a_event_location_is_available(
        $location->ID,
        'planned'
    )
        ? ' (planned only)'
        : ' (historical location)';
}

?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

    <?php endforeach; ?>

    <p class="description">
        Use the main content editor for event notes
        and additional photographs.
    </p>

    <script>
        (function () {

            const type = document.getElementById(
                'plot31a_event_type'
            );

            function updateLocations() {

                const option = type.options[type.selectedIndex];

                const from = option.dataset.from || 'none';
                const to = option.dataset.to || 'none';

                [
                    ['from_id', from],
                    ['to_id', to]
                ].forEach(function (field) {

                    const key = field[0];
                    const rule = field[1];

                    const row = document.getElementById(
                        'plot31a_event_row_' + key
                    );

                    const select = document.getElementById(
                        'plot31a_event_' + key
                    );

                    const label = document.getElementById(
                        'plot31a_event_label_' + key
                    );

                    row.hidden = rule === 'none';
                    select.disabled = rule === 'none';

                    let text = key === 'from_id'
                        ? 'From location'
                        : 'To location';

                    if (from === 'none' || to === 'none') {
                        text = 'Growing location';
                    }

                    label.textContent = text +
                        (rule === 'required'
                            ? ' (required)'
                            : ' (optional)');
                });
            }

            type.addEventListener('change', updateLocations);
            updateLocations();

        }());
    </script>

    <?php
}

/**
 * Validate exact, partial or unknown dates.
 */
function plot31a_event_valid_date( $date ) {

    if ( '' === $date ) {
        return true;
    }

    if ( ! preg_match(
        '/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/D',
        $date,
        $parts
    ) ) {
        return false;
    }

    $year = (int) $parts[1];

    if ( $year < 1900 || $year > 2200 ) {
        return false;
    }

    if ( ! isset( $parts[2] ) ) {
        return true;
    }

    $month = (int) $parts[2];

    if ( $month < 1 || $month > 12 ) {
        return false;
    }

    return ! isset( $parts[3] ) ||
        checkdate( $month, (int) $parts[3], $year );
}

/**
 * Verify the event form.
 */
function plot31a_event_valid_submission() {

    return current_user_can( 'manage_options' ) &&
        isset( $_POST['plot31a_event_nonce'] ) &&
        is_string( $_POST['plot31a_event_nonce'] ) &&
        wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_event_nonce'] )
            ),
            'plot31a_save_event_details'
        );
}

/**
 * Retrieve and validate event metadata.
 */
function plot31a_event_data( $post_id, $submitted = false ) {

    $keys = array(
        'batch_id',
        'type',
        'state',
        'date',
        'quantity',
        'unit',
        'from_id',
        'to_id',
    );

    $raw = $submitted
        ? wp_unslash( $_POST['plot31a_event'] ?? array() )
        : array();

    if ( ! is_array( $raw ) ) {
        return new WP_Error( 'invalid_event', 'Invalid event data.' );
    }

    $data = array();

    foreach ( $keys as $key ) {

        $value = $submitted
            ? ( $raw[ $key ] ?? '' )
            : get_post_meta(
                $post_id,
                '_plot31a_event_' . $key,
                true
            );

        if ( ! is_string( $value ) && ! is_int( $value ) ) {
            return new WP_Error( 'invalid_event', 'Invalid field value.' );
        }

        $data[ $key ] = trim( (string) $value );
    }

    foreach (
        array( 'batch_id', 'from_id', 'to_id' ) as $key
    ) {

        if ( '' === $data[ $key ] ) {
            $data[ $key ] = 0;
            continue;
        }

        if (
            strlen( $data[ $key ] ) > 10 ||
            ! ctype_digit( $data[ $key ] )
        ) {
            return new WP_Error( 'invalid_id', 'Invalid record selection.' );
        }

        $data[ $key ] = (int) $data[ $key ];
    }

    $types = plot31a_event_types();

    if (
        'plot31a_batch' !== get_post_type( $data['batch_id'] ) ||
        'publish' !== get_post_status( $data['batch_id'] )
    ) {
        return new WP_Error( 'invalid_batch', 'Select a growing batch.' );
    }

    if ( ! isset( $types[ $data['type'] ] ) ) {
        return new WP_Error( 'invalid_type', 'Select an event type.' );
    }

    if ( ! in_array(
        $data['state'],
        array( 'actual', 'planned', 'cancelled' ),
        true
    ) ) {
        return new WP_Error( 'invalid_state', 'Invalid event status.' );
    }

    if ( $submitted ) {
    
        $data['date'] = plot31a_event_date_to_storage(
            $data['date']
        );
    }
    
    if (
        false === $data['date'] ||
        ! plot31a_event_valid_date( $data['date'] )
    ) {
        return new WP_Error(
            'invalid_date',
            'Enter a valid date in DD/MM/YYYY, MM/YYYY or YYYY format.'
        );
    }

    if (
        'actual' === $data['state'] &&
        '' !== $data['date'] &&
        strcmp(
            $data['date'],
            substr( wp_date( 'Y-m-d' ), 0, strlen( $data['date'] ) )
        ) > 0
    ) {
        return new WP_Error(
            'future_actual',
            'Actual events cannot have a future date.'
        );
    }
/*
 * Harvests use separate produce measurements.
 */
if ( 'harvested' === $data['type'] ) {

    $data['quantity'] = '';
    $data['unit'] = '';

    if ( $submitted ) {

        $measurements =
            plot31a_harvest_submitted_measurements(
                $data['state']
            );

        if ( is_wp_error( $measurements ) ) {
            return $measurements;
        }
    }
}
    if ( '' !== $data['quantity'] ) {

        if (
            strlen( $data['quantity'] ) > 9 ||
            ! ctype_digit( $data['quantity'] ) ||
            '' === $data['unit'] ||
            ! array_key_exists(
                $data['unit'],
                plot31a_event_units()
            )
        ) {
            return new WP_Error(
                'invalid_quantity',
                'Enter a valid quantity and quantity unit.'
            );
        }

    } else {

        $data['unit'] = '';
    }

    $rules = $types[ $data['type'] ];

    foreach (
        array(
            'from_id' => $rules[1],
            'to_id'   => $rules[2],
        ) as $key => $rule
    ) {

        if ( 'none' === $rule ) {
            $data[ $key ] = 0;
            continue;
        }

        if (
            'required' === $rule &&
            ! $data[ $key ] &&
            'cancelled' !== $data['state']
        ) {
            return new WP_Error(
                'missing_location',
                'Select the required growing location.'
            );
        }

if ( $data[$key] ) {

    $location_id = $data[$key];

    /*
     * The referenced feature must still exist.
     */
    if (
        'plot31a_feature' !== get_post_type( $location_id ) ||
        'publish' !== get_post_status( $location_id )
    ) {
        return new WP_Error(
            'invalid_location',
            'The selected growing location is unavailable.'
        );
    }

    /*
     * Preserve valid relationships in previously
     * published events.
     */
    $existing_event = $post_id &&
        'publish' === get_post_status( $post_id );

    $preserve_location = $existing_event && ! $submitted;

    /*
     * Allow an existing actual event to be edited,
     * or an existing event to be cancelled,
     * without losing its historical location.
     */
    if ( $existing_event && $submitted ) {

        $same_location = $location_id === absint(
            get_post_meta(
                $post_id,
                '_plot31a_event_' . $key,
                true
            )
        );

        $same_batch = $data['batch_id'] === absint(
            get_post_meta(
                $post_id,
                '_plot31a_event_batch_id',
                true
            )
        );

        $same_type = $data['type'] === get_post_meta(
            $post_id,
            '_plot31a_event_type',
            true
        );

        $previous_state = get_post_meta(
            $post_id,
            '_plot31a_event_state',
            true
        );

        $preserve_location =
            $same_location &&
            $same_batch &&
            $same_type &&
            (
                'cancelled' === $data['state'] ||
                (
                    'actual' === $previous_state &&
                    'actual' === $data['state']
                )
            );
    }

    /*
     * New growing activities must use an
     * appropriate available location.
     */
    if (
        ! $preserve_location &&
        ! plot31a_event_location_is_available(
            $location_id,
            $data['state']
        )
    ) {

        return new WP_Error(
            'invalid_location',
            'actual' === $data['state']
                ? 'Actual growing requires an existing growing location. Update the feature type first.'
                : 'The selected location is not available for planned growing.'
        );
    }
}
    }

if (
    'moved' === $data['type'] &&
    $data['from_id'] &&
    $data['from_id'] === $data['to_id']
) {
    return new WP_Error(
        'same_location',
        'Choose different source and destination locations.'
    );
}

/*
 * Validate the source of a submitted harvest.
 */
if (
    $submitted &&
    'harvested' === $data['type']
) {

    $validation =
        plot31a_harvest_validate_submitted_source(
            $post_id,
            $data
        );

    if ( is_wp_error( $validation ) ) {
        return $validation;
    }
}

return $data;
}

/**
 * Prevent publication of invalid events.
 */
add_filter(
    'wp_insert_post_data',
    'plot31a_validate_event_publication',
    10,
    2
);

function plot31a_validate_event_publication( $data, $postarr ) {

    if (
        'plot31a_event' !== $data['post_type'] ||
        ! in_array(
            $data['post_status'],
            array( 'publish', 'future', 'private' ),
            true
        )
    ) {
        return $data;
    }

    $post_id = absint( $postarr['ID'] ?? 0 );

    $event = plot31a_event_valid_submission()
        ? plot31a_event_data( $post_id, true )
        : plot31a_event_data( $post_id );

    if ( is_wp_error( $event ) ) {

        $existing = plot31a_event_data( $post_id );

        if ( is_wp_error( $existing ) ) {
            $data['post_status'] = 'draft';
        }
    }

    return $data;
}

/**
 * Save growing event metadata.
 */
add_action(
    'save_post_plot31a_event',
    'plot31a_save_event_details'
);

function plot31a_save_event_details( $post_id ) {

    if (
        ! plot31a_event_valid_submission() ||
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $event = plot31a_event_data( $post_id, true );

    $error_key = 'plot31a_event_error_' .
        get_current_user_id() . '_' . $post_id;

    if ( is_wp_error( $event ) ) {

        set_transient(
            $error_key,
            $event->get_error_message(),
            5 * MINUTE_IN_SECONDS
        );

        return;
    }

    foreach ( $event as $key => $value ) {

        update_post_meta(
            $post_id,
            '_plot31a_event_' . $key,
            $value
        );
    }

    delete_transient( $error_key );
}

/**
 * Display event validation errors.
 */
add_action(
    'admin_notices',
    'plot31a_event_validation_notice'
);

function plot31a_event_validation_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_event' !== $screen->post_type ||
        'post' !== $screen->base
    ) {
        return;
    }

    $post_id = absint( $_GET['post'] ?? 0 );

    $error_key = 'plot31a_event_error_' .
        get_current_user_id() . '_' . $post_id;

    $error = get_transient( $error_key );

    if ( ! $error ) {
        return;
    }

    delete_transient( $error_key );

    printf(
        '<div class="notice notice-error is-dismissible">
            <p>%s Event details have not been saved.</p>
        </div>',
        esc_html( $error )
    );
}
/**
 * Convert a stored date into UK display format.
 */
function plot31a_event_display_date( $date ) {

    if ( '' === $date ) {
        return '';
    }

    if ( ! plot31a_event_valid_date( $date ) ) {
        return $date;
    }

    return implode(
        '/',
        array_reverse(
            explode( '-', $date )
        )
    );
}
/**
 * Convert a UK date into database format.
 */
function plot31a_event_date_to_storage( $date ) {

    $date = trim( $date );

    // Convert DD/MM/YYYY to YYYY-MM-DD.
    if ( preg_match(
        '/^(\d{2})\/(\d{2})\/(\d{4})$/D',
        $date,
        $parts
    ) ) {

        $date = $parts[3] . '-' .
                $parts[2] . '-' .
                $parts[1];

    // Convert MM/YYYY to YYYY-MM.
    } elseif ( preg_match(
        '/^(\d{2})\/(\d{4})$/D',
        $date,
        $parts
    ) ) {

        $date = $parts[2] . '-' . $parts[1];
    }

    return plot31a_event_valid_date( $date )
        ? $date
        : false;
}
/**
 * Retrieve events belonging to a growing batch.
 */
function plot31a_batch_get_events( $batch_id ) {

    $events = get_posts( array(
        'post_type'      => 'plot31a_event',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_plot31a_event_batch_id',
        'meta_value'     => absint( $batch_id ),
    ) );

    // Sort chronologically, with unknown dates last.
    usort( $events, function ( $a, $b ) {

        $date_a = get_post_meta(
            $a->ID,
            '_plot31a_event_date',
            true
        );

        $date_b = get_post_meta(
            $b->ID,
            '_plot31a_event_date',
            true
        );

        if ( $date_a === $date_b ) {
            return $a->ID <=> $b->ID;
        }

        if ( '' === $date_a ) {
            return 1;
        }

        if ( '' === $date_b ) {
            return -1;
        }

        return strcmp( $date_a, $date_b );
    } );

    return $events;
}

/**
 * Retrieve a location name for historical display.
 */
function plot31a_event_location_name( $location_id ) {

    $location_id = absint( $location_id );

    if ( ! $location_id ) {
        return '';
    }

    $location = get_post( $location_id );

    if (
        ! $location ||
        'plot31a_feature' !== $location->post_type
    ) {
        return 'Location unavailable';
    }

    return $location->post_title;
}

/**
 * Register the Growing Batch Timeline meta box.
 */
add_action(
    'add_meta_boxes_plot31a_batch',
    'plot31a_add_batch_timeline'
);

function plot31a_add_batch_timeline() {

    add_meta_box(
        'plot31a_batch_timeline',
        'Growing Batch Timeline',
        'plot31a_render_batch_timeline',
        'plot31a_batch',
        'normal',
        'default'
    );
}

/**
 * Display the timeline.
 */
function plot31a_render_batch_timeline( $post ) {

    if ( 'publish' !== $post->post_status ) {

        echo '<p>Publish this growing batch before adding events.</p>';

        return;
    }

    $events = plot31a_batch_get_events( $post->ID );

    $types = plot31a_event_types();

    $units = plot31a_event_units();

    $states = array(
        'planned'   => 'Planned',
        'actual'    => 'Actual',
        'cancelled' => 'Cancelled',
    );

    $add_url = add_query_arg(
        array(
            'post_type'       => 'plot31a_event',
            'plot31a_batch_id' => $post->ID,
        ),
        admin_url( 'post-new.php' )
    );

    ?>

    <p>
        <a href="<?php echo esc_url( $add_url ); ?>"
           class="button button-primary">

            Add growing event

        </a>
    </p>

    <?php if ( empty( $events ) ) : ?>

        <p>No growing events recorded for this batch.</p>

    <?php else : ?>

        <div style="overflow-x:auto;">

            <table class="plot31a-table plot31a-table--data widefat striped">

                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Event</th>
                        <th scope="col">Status</th>
                        <th scope="col">Location</th>
                        <th scope="col">Quantity</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ( $events as $event ) :

                        $date = get_post_meta(
                            $event->ID,
                            '_plot31a_event_date',
                            true
                        );

                        $type = get_post_meta(
                            $event->ID,
                            '_plot31a_event_type',
                            true
                        );

                        $state = get_post_meta(
                            $event->ID,
                            '_plot31a_event_state',
                            true
                        );

                        $quantity = get_post_meta(
                            $event->ID,
                            '_plot31a_event_quantity',
                            true
                        );

                        $unit = get_post_meta(
                            $event->ID,
                            '_plot31a_event_unit',
                            true
                        );

                        $from = plot31a_event_location_name(
                            get_post_meta(
                                $event->ID,
                                '_plot31a_event_from_id',
                                true
                            )
                        );

                        $to = plot31a_event_location_name(
                            get_post_meta(
                                $event->ID,
                                '_plot31a_event_to_id',
                                true
                            )
                        );

                        $location = implode(
                            ' → ',
                            array_filter( array( $from, $to ) )
                        );

                        $quantity_label = '' !== $quantity
                            ? trim(
                                $quantity . ' ' .
                                ( $units[ $unit ] ?? '' )
                            )
                            : 'Unknown';

                        ?>

                        <tr>

                            <td>
                                <?php echo esc_html(
                                    '' !== $date
                                        ? plot31a_event_display_date( $date )
                                        : 'Unknown'
                                ); ?>
                            </td>

                            <td>

                                <strong>
                                    <a href="<?php echo esc_url(
                                        get_edit_post_link( $event->ID )
                                    ); ?>">

                                        <?php echo esc_html(
                                            $types[ $type ][0]
                                            ?? 'Unknown event'
                                        ); ?>

                                    </a>
                                </strong>

                                <br>

                                <small>
                                    <?php echo esc_html(
                                        $event->post_title
                                    ); ?>
                                </small>

                            </td>

                            <td>
                                <?php echo esc_html(
                                    $states[ $state ] ?? 'Unknown'
                                ); ?>
                            </td>

                            <td>
                                <?php echo esc_html(
                                    $location ?: 'Not specified'
                                ); ?>
                            </td>

                            <td>
                                <?php echo esc_html(
                                    $quantity_label
                                ); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <p class="description">
            Planned events are displayed alongside actual
            events. Cancelled events are retained for reference.
            Partial dates are shown at their recorded precision.
        </p>

    <?php endif;
}

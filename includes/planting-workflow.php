<?php
/**
 * Plot31a - Simplified Planting Workflow.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the planting workflow page.
 */
add_action(
    'admin_menu',
    'plot31a_register_planting_workflow',
    20
);

function plot31a_register_planting_workflow() {

    add_submenu_page(
        'plot31a-dashboard',
        'Planting',
        'Planting',
        'manage_options',
        'plot31a-planting',
        'plot31a_render_planting_workflow'
    );
}

/**
 * Generate a planting workflow URL.
 */
function plot31a_planting_workflow_url(
    $location_id = 0,
    $state = 'planned'
) {

    return add_query_arg(
        array(
            'page'        => 'plot31a-planting',
            'location_id' => absint( $location_id ),
            'state'       => 'actual' === $state
                ? 'actual'
                : 'planned',
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Display the simplified planting form.
 */
function plot31a_render_planting_workflow() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $crops = plot31a_variety_available_crops();

    $varieties = get_posts( array(
        'post_type'      => 'plot31a_variety',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $locations = plot31a_event_locations();

    $location_id = isset( $_GET['location_id'] ) &&
        is_string( $_GET['location_id'] )
        ? absint( $_GET['location_id'] )
        : 0;

    $state = isset( $_GET['state'] ) &&
        'actual' === $_GET['state']
        ? 'actual'
        : 'planned';

    ?>

    <div class="wrap">

        <h1>Plot31a - Planting</h1>

        <div style="
            max-width:800px;
            background:#fff;
            border:1px solid #dcdcde;
            border-top:4px solid #88ad72;
            border-radius:6px;
            padding:25px;
            margin-top:20px;
        ">

            <form id="plot31a-planting-form"
                  method="post"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden"
                       name="action"
                       value="plot31a_save_planting">

                <?php wp_nonce_field(
                    'plot31a_save_planting'
                ); ?>

                <input type="hidden"
                       name="planting_request"
                       value="<?php echo esc_attr(
                           wp_generate_uuid4()
                       ); ?>">
                
                <p><strong>What would you like to do?</strong></p>

                <p>

                    <label>

                        <input type="radio"
                               name="planting[state]"
                               value="planned"
                               <?php checked(
                                   $state,
                                   'planned'
                               ); ?>>

                        Plan a future planting

                    </label>

                    &nbsp;&nbsp;

                    <label>

                        <input type="radio"
                               name="planting[state]"
                               value="actual"
                               <?php checked(
                                   $state,
                                   'actual'
                               ); ?>>

                        Record an actual planting

                    </label>

                </p>

                <hr>

                <table class="form-table">

                    <tr>

                        <th scope="row">
                            <label for="planting_crop">
                                Crop
                            </label>
                        </th>

                        <td>

                            <select
                                id="planting_crop"
                                name="planting[crop_id]"
                                required>

                                <option value="">
                                    Select a crop
                                </option>

                                <?php foreach (
                                    $crops as $crop
                                ) : ?>

                                    <option value="<?php
                                        echo esc_attr(
                                            $crop->ID
                                        );
                                    ?>">

                                        <?php echo esc_html(
                                            $crop->post_title
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_variety">
                                Variety
                            </label>
                        </th>

                        <td>

                            <select
                                id="planting_variety"
                                name="planting[variety_id]">

                                <option value="0">
                                    Not specified
                                </option>

                                <?php foreach (
                                    $varieties as $variety
                                ) : ?>

                                    <option
                                        value="<?php
                                            echo esc_attr(
                                                $variety->ID
                                            );
                                        ?>"
                                        data-crop="<?php
                                            echo esc_attr(
                                                get_post_meta(
                                                    $variety->ID,
                                                    '_plot31a_variety_crop_id',
                                                    true
                                                )
                                            );
                                        ?>">

                                        <?php echo esc_html(
                                            $variety->post_title
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_method">
                                Planting method
                            </label>
                        </th>

                        <td>

                            <select
                                id="planting_method"
                                name="planting[method]">

                                <option value="seed">
                                    Sow seeds
                                </option>

                                <option value="planting_stock">
                                    Plant sets, tubers or other stock
                                </option>

                                <option value="purchased_plant">
                                    Plant purchased plants
                                </option>

                                <option value="propagation">
                                    Plant cuttings or divisions
                                </option>

                            </select>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_season">
                                Growing season
                            </label>
                        </th>

                        <td>

                            <input type="number"
                                   id="planting_season"
                                   name="planting[season]"
                                   min="1900"
                                   max="2200"
                                   required
                                   value="<?php
                                       echo esc_attr(
                                           wp_date( 'Y' )
                                       );
                                   ?>">

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_location">
                                Growing location
                            </label>
                        </th>

                        <td>

                            <select
                                id="planting_location"
                                name="planting[location_id]"
                                required>

                                <option value="">
                                    Select a location
                                </option>

                                <?php foreach (
                                    $locations as $location
                                ) : ?>

                                    <option
                                        value="<?php
                                            echo esc_attr(
                                                $location->ID
                                            );
                                        ?>"
                                        <?php selected(
                                            $location_id,
                                            $location->ID
                                        ); ?>>

                                        <?php echo esc_html(
                                            $location->post_title
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_date">
                                Planting date
                            </label>
                        </th>

                        <td>

                            <input type="text"
                                   id="planting_date"
                                   name="planting[date]"
                                   placeholder="DD/MM/YYYY"
                                   value="<?php
                                       echo esc_attr(
                                           'actual' === $state
                                               ? wp_date( 'd/m/Y' )
                                               : ''
                                       );
                                   ?>">

                            <p class="description">
                                Enter DD/MM/YYYY, MM/YYYY
                                or YYYY. Leave blank if unknown.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_quantity">
                                Quantity
                            </label>
                        </th>

                        <td>

                            <input type="number"
                                   id="planting_quantity"
                                   name="planting[quantity]"
                                   min="1"
                                   max="999999999"
                                   step="1">

                            <select
                                name="planting[unit]"
                                aria-label="Quantity unit">

                                <?php foreach (
                                    plot31a_event_units()
                                    as $key => $label
                                ) : ?>

                                    <option value="<?php
                                        echo esc_attr( $key );
                                    ?>">

                                        <?php echo esc_html(
                                            $label
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <p class="description">
                                Leave blank if unknown.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_section">
                                Bed section
                            </label>
                        </th>

                        <td>

                            <input type="text"
                                   id="planting_section"
                                   name="planting[section]"
                                   class="regular-text"
                                   placeholder="e.g. Alternate rows">

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            <label for="planting_notes">
                                Notes
                            </label>
                        </th>

                        <td>

                            <textarea
                                id="planting_notes"
                                name="planting[notes]"
                                rows="4"
                                class="large-text"></textarea>

                        </td>

                    </tr>

                </table>

                <button type="submit"
                        class="button button-primary">

                    Save planting

                </button>

            </form>

        </div>

    </div>

    <script>
    (function () {

        const form = document.getElementById(
            'plot31a-planting-form'
        );

        const crop = document.getElementById(
            'planting_crop'
        );

        const variety = document.getElementById(
            'planting_variety'
        );

        if (!form || !crop || !variety) {
            return;
        }

        function refreshVarieties() {

            Array.from(variety.options).forEach(
                function (option) {

                    const available =
                        option.value === '0' ||
                        option.dataset.crop === crop.value;

                    option.hidden = !available;
                    option.disabled = !available;
                }
            );

            if (
                variety.selectedOptions[0] &&
                variety.selectedOptions[0].disabled
            ) {
                variety.value = '0';
            }
        }

        crop.addEventListener(
            'change',
            refreshVarieties
        );

        refreshVarieties();

form.addEventListener(
    'submit',
    function () {

        const button = form.querySelector(
            'button[type="submit"]'
        );

        if (button) {
            button.disabled = true;
            button.textContent = 'Saving planting...';
        }
    }
);

    })();
    </script>

    <?php
}
/**
 * Handle simplified planting submissions.
 */
add_action(
    'admin_post_plot31a_save_planting',
    'plot31a_save_planting_workflow'
);

function plot31a_save_planting_workflow() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    check_admin_referer( 'plot31a_save_planting' );

    $raw = wp_unslash(
        $_POST['planting'] ?? array()
    );

    if ( ! is_array( $raw ) ) {
        wp_die( 'Invalid planting information.' );
    }

    $fields = array(
        'crop_id',
        'variety_id',
        'season',
        'location_id',
        'state',
        'method',
        'date',
        'quantity',
        'unit',
        'section',
        'notes',
    );

    $data = array();

    foreach ( $fields as $field ) {

        $value = $raw[ $field ] ?? '';

        if ( ! is_string( $value ) ) {
            wp_die( 'Invalid field value.' );
        }

        $data[ $field ] = 'notes' === $field
            ? sanitize_textarea_field( $value )
            : sanitize_text_field( $value );
    }

    /*
     * Validate crop, variety and season.
     */
    foreach ( array(
        'crop_id',
        'variety_id',
        'location_id',
        'season',
    ) as $key ) {

        if (
            ! ctype_digit( $data[ $key ] ) ||
            strlen( $data[ $key ] ) > 10
        ) {
            wp_die( 'Invalid planting selection.' );
        }
    }

    $crop_id = absint( $data['crop_id'] );
    $variety_id = absint( $data['variety_id'] );
    $season = absint( $data['season'] );
    $location_id = absint( $data['location_id'] );

    if (
        ! plot31a_variety_valid_crop( $crop_id ) ||
        ! plot31a_batch_valid_variety(
            $variety_id,
            $crop_id
        ) ||
        $season < 1900 ||
        $season > 2200
    ) {
        wp_die(
            'Check the selected crop, variety and growing season.',
            'Invalid planting',
            array( 'back_link' => true )
        );
    }

    /*
     * Validate the growing location.
     */
    $allowed_locations = array_map(
        'intval',
        wp_list_pluck(
            plot31a_event_locations(),
            'ID'
        )
    );

    if ( ! in_array(
        $location_id,
        $allowed_locations,
        true
    ) ) {
        wp_die(
            'Select a valid growing location.',
            'Invalid planting',
            array( 'back_link' => true )
        );
    }

    /*
     * Validate state and planting method.
     */
    if ( ! in_array(
        $data['state'],
        array( 'planned', 'actual' ),
        true
    ) ) {
        wp_die( 'Invalid planting state.' );
    }

    $methods = array(
        'seed'            => 'sown',
        'planting_stock'  => 'planted',
        'purchased_plant' => 'planted',
        'propagation'     => 'planted',
    );

    if ( ! isset( $methods[ $data['method'] ] ) ) {
        wp_die( 'Invalid planting method.' );
    }

    /*
     * Validate and normalise the date.
     */
    $date = plot31a_event_date_to_storage(
        $data['date']
    );

    if (
        false === $date ||
        ! plot31a_event_valid_date( $date )
    ) {
        wp_die(
            'Enter a valid planting date.',
            'Invalid planting',
            array( 'back_link' => true )
        );
    }

    if (
        'actual' === $data['state'] &&
        '' !== $date &&
        strcmp(
            $date,
            substr(
                wp_date( 'Y-m-d' ),
                0,
                strlen( $date )
            )
        ) > 0
    ) {
        wp_die(
            'An actual planting cannot have a future date.',
            'Invalid planting',
            array( 'back_link' => true )
        );
    }

    /*
     * Validate quantity and unit.
     */
    if ( '' !== $data['quantity'] ) {

        if (
            ! ctype_digit( $data['quantity'] ) ||
            strlen( $data['quantity'] ) > 9 ||
            (int) $data['quantity'] < 1 ||
            '' === $data['unit'] ||
            ! isset(
                plot31a_event_units()[ $data['unit'] ]
            )
        ) {
            wp_die(
                'Enter a valid quantity and unit.',
                'Invalid planting',
                array( 'back_link' => true )
            );
        }

    } else {

        $data['unit'] = '';
    }

    /*
     * Prevent repeated submissions.
     */
    $request = isset( $_POST['planting_request'] ) &&
        is_string( $_POST['planting_request'] )
        ? sanitize_text_field(
            wp_unslash( $_POST['planting_request'] )
        )
        : '';

    if ( ! wp_is_uuid( $request, 4 ) ) {
        wp_die( 'Invalid planting request.' );
    }

    $lock = 'plot31a_planting_lock_' . $request;

    if ( ! add_option(
        $lock,
        time(),
        '',
        false
    ) ) {
        wp_die(
            'This planting request is already being processed.'
        );
    }

    $batch_id = 0;
    $event_id = 0;
    $assignment_id = 0;
    $error = '';

    try {

        $existing = get_posts( array(
            'post_type'      => 'plot31a_batch',
            'post_status'    => array(
                'publish',
                'draft',
                'pending',
                'private',
                'future',
                'trash',
            ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_plot31a_planting_request',
            'meta_value'     => $request,
        ) );

        if ( ! empty( $existing ) ) {

            throw new RuntimeException(
                'This planting request has already been recorded. ' .
                'Check the existing growing records before trying again.'
            );
        }

        /*
         * Generate the batch title.
         */
        $title = get_the_title( $crop_id );

        if ( $variety_id ) {

            $title .= ' — ' .
                get_the_title( $variety_id );
        }

        $title .= ' — ' . $season;

        if ( '' !== $date ) {

            $title .= ' — ' .
                plot31a_event_display_date( $date );
        }

        $title .= ' — ' .
            get_the_title( $location_id );

        /*
         * Create the growing batch as a draft.
         */
        $result = wp_insert_post(
            wp_slash( array(
                'post_type'   => 'plot31a_batch',
                'post_status' => 'draft',
                'post_title'  => $title,
                'meta_input'  => array(
                    '_plot31a_batch_crop_id' =>
                        $crop_id,
                    '_plot31a_batch_variety_id' =>
                        $variety_id,
                    '_plot31a_batch_season' =>
                        $season,
                    '_plot31a_batch_origin' =>
                        $data['method'],
                    '_plot31a_planting_request' =>
                        $request,
                ),
            ) ),
            true
        );

        if ( is_wp_error( $result ) || ! $result ) {

            throw new RuntimeException(
                'The growing batch could not be created.'
            );
        }

        $batch_id = (int) $result;

        if ( ! plot31a_batch_identity( $batch_id ) ) {

            throw new RuntimeException(
                'The growing batch failed validation.'
            );
        }

        $result = wp_update_post(
            array(
                'ID' => $batch_id,
                'post_status' => 'publish',
            ),
            true
        );

        if (
            is_wp_error( $result ) ||
            'publish' !== get_post_status( $batch_id )
        ) {
            throw new RuntimeException(
                'The growing batch could not be published.'
            );
        }

        /*
         * Create the planting event.
         */
        $event_type = $methods[ $data['method'] ];

        $result = wp_insert_post(
            wp_slash( array(
                'post_type'    => 'plot31a_event',
                'post_status'  => 'draft',
                'post_title'   =>
                    ucfirst( $event_type ) .
                    ' — ' . $title,
                'post_content' => $data['notes'],
                'meta_input'   => array(
                    '_plot31a_event_batch_id' =>
                        $batch_id,
                    '_plot31a_event_type' =>
                        $event_type,
                    '_plot31a_event_state' =>
                        $data['state'],
                    '_plot31a_event_date' =>
                        $date,
                    '_plot31a_event_quantity' =>
                        $data['quantity'],
                    '_plot31a_event_unit' =>
                        $data['unit'],
                    '_plot31a_event_from_id' =>
                        0,
                    '_plot31a_event_to_id' =>
                        $location_id,
                ),
            ) ),
            true
        );

        if ( is_wp_error( $result ) || ! $result ) {

            throw new RuntimeException(
                'The planting event could not be created.'
            );
        }

        $event_id = (int) $result;

        $event = plot31a_event_data( $event_id );

        if ( is_wp_error( $event ) ) {

            throw new RuntimeException(
                $event->get_error_message()
            );
        }

        $result = wp_update_post(
            array(
                'ID' => $event_id,
                'post_status' => 'publish',
            ),
            true
        );

        if (
            is_wp_error( $result ) ||
            'publish' !== get_post_status( $event_id )
        ) {
            throw new RuntimeException(
                'The planting event could not be published.'
            );
        }

        /*
         * Use the existing assignment creation logic.
         */
        plot31a_create_assignment_for_saved_event(
            $event_id
        );

        $assignment_id =
            plot31a_assignment_find_for_event(
                $event_id
            );

        if (
            ! $assignment_id ||
            'publish' !== get_post_status(
                $assignment_id
            )
        ) {
            throw new RuntimeException(
                'The location assignment could not be created.'
            );
        }

        /*
         * Record the growing section.
         */
        if ( '' !== $data['section'] ) {

            update_post_meta(
                $assignment_id,
                '_plot31a_assignment_section',
                $data['section']
            );

            if (
                $data['section'] !== get_post_meta(
                    $assignment_id,
                    '_plot31a_assignment_section',
                    true
                )
            ) {
                throw new RuntimeException(
                    'The bed section could not be saved.'
                );
            }
        }

        /*
         * Verify the completed relationship.
         */
        $assignment = plot31a_assignment_get_details(
            $assignment_id
        );

        $expected_status = 'actual' === $data['state']
            ? 'active'
            : 'planned';

        if (
            is_wp_error( $assignment ) ||
            $assignment['status'] !== $expected_status ||
            (int) $assignment['location_id'] !== $location_id ||
            (int) $assignment['batch_id'] !== $batch_id
        ) {
            throw new RuntimeException(
                'The completed planting failed validation.'
            );
        }

    } catch ( Throwable $exception ) {

        $error = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'An unexpected planting error occurred.';

        /*
         * Find any assignment created during this request.
         */
        if ( $event_id && ! $assignment_id ) {

            $assignment_id =
                plot31a_assignment_find_for_event(
                    $event_id
                );
        }

        /*
         * Roll back newly created records, in reverse order.
         * Stop if a deletion fails to preserve relationships.
         */
        foreach ( array(
            $assignment_id,
            $event_id,
            $batch_id,
        ) as $id ) {

            if ( $id && get_post( $id ) ) {

                if ( ! wp_delete_post( $id, true ) ) {

                    $error .=
                        ' Automatic cleanup was incomplete. ' .
                        'Review the growing records before retrying.';

                    break;
                }
            }
        }

    } finally {

        delete_option( $lock );
    }

    if ( '' !== $error ) {

        wp_die(
            esc_html( $error ),
            'Planting not saved',
            array( 'back_link' => true )
        );
    }

    /*
     * Return to the growing location.
     */
    wp_safe_redirect(
        plot31a_feature_overview_url( $location_id )
    );

    exit;
}

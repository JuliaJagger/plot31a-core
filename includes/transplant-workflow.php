<?php
/**
 * Plot31a - Simplified Transplanting Workflow.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the transplanting page.
 */
add_action(
    'admin_menu',
    'plot31a_register_transplant_workflow',
    20
);

function plot31a_register_transplant_workflow() {

    add_submenu_page(
        'plot31a-dashboard',
        'Transplanting',
        'Transplanting',
        'manage_options',
        'plot31a-transplanting',
        'plot31a_render_transplant_workflow'
    );
}

/**
 * Generate transplanting workflow links.
 */
function plot31a_transplant_workflow_url(
    $assignment_id = 0,
    $state = 'planned'
) {

    if ( 'actual' === $state ) return plot31a_record_growing_url( 0, $assignment_id );

    return add_query_arg(
        array(
            'page' => 'plot31a-transplanting',
            'source_assignment' => absint(
                $assignment_id
            ),
            'state' => 'actual' === $state
                ? 'actual'
                : 'planned',
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Retrieve available source assignments.
 */
function plot31a_transplant_sources() {

    $assignments = get_posts( array(
        'post_type'      => 'plot31a_assignment',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $sources = array();

    foreach ( $assignments as $assignment ) {

        $details =
            plot31a_assignment_get_details(
                $assignment->ID
            );

        if ( is_wp_error( $details ) ) {
            continue;
        }

        if ( ! in_array(
            $details['status'],
            array( 'active', 'planned' ),
            true
        ) ) {
            continue;
        }
if ( ! plot31a_event_location_is_available(
    $details['location_id'],
    'planned'
) ) {
    continue;
}
        $details['assignment_id'] =
            $assignment->ID;

        $sources[] = $details;
    }

    return $sources;
}

/**
 * Render the transplanting form.
 */
function plot31a_render_transplant_workflow() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    if ( isset( $_GET['state'] ) && 'actual' === $_GET['state'] && ( ! isset( $_GET['new_activity'] ) || '1' !== $_GET['new_activity'] ) ) {
        plot31a_render_record_growing(); return;
    }
    $sources = plot31a_transplant_sources();

    $locations = plot31a_event_locations( 'planned' );

    $source_id = isset( $_GET['source_assignment'] ) &&
        is_string( $_GET['source_assignment'] )
        ? absint( $_GET['source_assignment'] )
        : 0;

    $state = isset( $_GET['state'] ) &&
        'actual' === $_GET['state']
        ? 'actual'
        : 'planned';

    ?>

    <div class="wrap">

        <h1>Plot31a - Transplanting</h1>

        <div style="
            max-width:800px;
            background:#fff;
            border:1px solid #dcdcde;
            border-top:4px solid #88ad72;
            border-radius:6px;
            padding:25px;
            margin-top:20px;
        ">

            <form id="plot31a-transplant-form"
                  method="post" enctype="multipart/form-data"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden"
                       name="action"
                       value="plot31a_save_transplant">

                <input type="hidden"
                       name="transplant_request"
                       value="<?php echo esc_attr(
                           wp_generate_uuid4()
                       ); ?>">

                <?php wp_nonce_field(
                    'plot31a_save_transplant'
                ); ?>

                <p>

                    <strong>
                        What would you like to do?
                    </strong>

                </p>

                <p>

                    <label>

                        <input type="radio"
                               name="transplant[state]"
                               value="planned"
                               <?php checked(
                                   $state,
                                   'planned'
                               ); ?>>

                        Plan transplanting

                    </label>

                    &nbsp;&nbsp;

                    <label>

                        <input type="radio"
                               name="transplant[state]"
                               value="actual"
                               <?php checked(
                                   $state,
                                   'actual'
                               ); ?>>

                        Record transplanting

                    </label>

                </p>

                <hr>

                <table class="plot31a-table plot31a-table--form form-table">

                    <tr>

                        <th scope="row">

                            <label for="transplant_source">
                                Existing plants
                            </label>

                        </th>

                        <td>

                            <select
                                id="transplant_source"
                                name="transplant[source_id]"
                                style="max-width:100%;"
                                required>

                                <option value="">
                                    Select existing plants
                                </option>

                                <?php foreach (
                                    $sources as $source
                                ) : ?>

                                    <option
                                        value="<?php
                                            echo esc_attr(
                                                $source['assignment_id']
                                            );
                                        ?>"
                                        data-status="<?php
                                            echo esc_attr(
                                                $source['status']
                                            );
                                        ?>"
                                        data-location="<?php
                                            echo esc_attr(
                                                $source['location_id']
                                            );
                                        ?>"
                                        data-actual-available="<?php echo esc_attr(
    plot31a_event_location_is_available(
        $source['location_id'],
        'actual'
    ) ? '1' : '0'
); ?>"
                                        <?php selected(
                                            $source_id,
                                            $source['assignment_id']
                                        ); ?>>

                                        <?php echo esc_html(
                                            plot31a_growing_crop_label( $source['batch_id'] ) .
                                            ' | ' .
                                            get_the_title(
                                                $source['location_id']
                                            ) .
                                            ' | ' .
                                            ucfirst(
                                                $source['status']
                                            )
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <p class="description">
                                Select the existing group of
                                plants and its growing location.
                                A new batch will not be created.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">

                            <label for="transplant_destination">
                                Destination
                            </label>

                        </th>

                        <td>

                            <select
                                id="transplant_destination"
                                name="transplant[to_id]"
                                required>

                                <option value="">
                                    Select destination
                                </option>

                                <?php foreach (
                                    $locations as $location
                                ) : ?>

<option value="<?php
    echo esc_attr(
        $location->ID
    );
?>"
<?php selected( plot31a_diary_id( 'location_id' ), $location->ID ); ?>
data-planned-only="<?php echo esc_attr(
    plot31a_event_location_is_available(
        $location->ID,
        'actual'
    ) ? '0' : '1'
); ?>">

<?php echo esc_html(
    $location->post_title
); ?>

<?php if (
    ! plot31a_event_location_is_available(
        $location->ID,
        'actual'
    )
) : ?>

    (planned only)

<?php endif; ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">

                            <label for="transplant_date">
                                Transplanting date
                            </label>

                        </th>

                        <td>

                            <input type="text"
                                   id="transplant_date"
                                   name="transplant[date]"
                                   placeholder="DD/MM/YYYY"
                                   value="<?php echo esc_attr(
                                       'actual' === $state
                                           ? wp_date( 'd/m/Y' )
                                           : ''
                                   ); ?>">

                            <p class="description">
                                Enter DD/MM/YYYY, MM/YYYY
                                or YYYY.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">
                            Movement scope
                        </th>

                        <td>

                            <label>

                                <input type="radio"
                                       name="transplant[scope]"
                                       value="partial"
                                       checked>

                                Move some of the plants

                            </label>

                            <p class="description">
                                Plants will remain at
                                the original location.
                            </p>

                            <label>

                                <input type="radio"
                                       name="transplant[scope]"
                                       value="whole">

                                Move all remaining plants

                            </label>

                            <p class="description">
                                The original location
                                assignment will end,
                                or have a planned ending.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">

                            <label for="transplant_quantity">
                                Quantity moving
                            </label>

                        </th>

                        <td>

                            <input type="number"
                                   id="transplant_quantity"
                                   name="transplant[quantity]"
                                   min="1"
                                   max="999999999"
                                   step="1">

                            <select
                                name="transplant[unit]"
                                aria-label="Quantity unit">

                                <?php foreach (
                                    plot31a_event_units()
                                    as $key => $label
                                ) : ?>

                                    <option
                                        value="<?php
                                            echo esc_attr(
                                                $key
                                            );
                                        ?>"
                                        <?php selected(
                                            $key,
                                            'plants'
                                        ); ?>>

                                        <?php echo esc_html(
                                            $label
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <p class="description">
                                Leave the quantity blank
                                if unknown.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">

                            <label for="transplant_clearance">
                                Expected clearance
                            </label>

                        </th>

                        <td>

                            <input type="text"
                                   id="transplant_clearance"
                                   name="transplant[expected_clearance]"
                                   placeholder="DD/MM/YYYY">

                            <p class="description">
                                Expected clearance from
                                the destination location.
                            </p>

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">

                            <label for="transplant_section">
                                Bed section
                            </label>

                        </th>

                        <td>

                            <input type="text"
                                   id="transplant_section"
                                   name="transplant[section]"
                                   class="regular-text"
                                   placeholder="e.g. Alternate rows">

                        </td>

                    </tr>

                    <tr>

                        <th scope="row">

                            <label for="transplant_notes">
                                Notes
                            </label>

                        </th>

                        <td>

                            <textarea
                                id="transplant_notes"
                                name="transplant[notes]"
                                class="large-text"
                                rows="4"></textarea>

                        </td>

                    </tr>

                </table>
                <?php plot31a_render_new_activity_guard( 'transplant' ); plot31a_diary_fields( 0, false, 'transplant[state]' ); ?>

                <button type="submit"
                        class="button button-primary">

                    Save transplanting

                </button>

            </form>

        </div>

    </div>

    <script>
    (function () {

        const form = document.getElementById(
            'plot31a-transplant-form'
        );

        const source = document.getElementById(
            'transplant_source'
        );

        const destination = document.getElementById(
            'transplant_destination'
        );

        if (!form || !source || !destination) {
            return;
        }

        function refreshDestinations() {

            const selected = source.selectedOptions[0];

            const location = selected
                ? selected.dataset.location
                : '';

            Array.from(destination.options).forEach(
                function (option) {

const state = form.querySelector(
    'input[name="transplant[state]"]:checked'
).value;

const available =
    !option.value ||
    (
        option.value !== location &&
        (
            state === 'planned' ||
            option.dataset.plannedOnly !== '1'
        )
    );

                    option.disabled = !available;
                    option.hidden = !available;
                }
            );

            if (
                destination.selectedOptions[0] &&
                destination.selectedOptions[0].disabled
            ) {
                destination.value = '';
            }
        }

        function refreshSources() {

            const state = form.querySelector(
                'input[name="transplant[state]"]:checked'
            ).value;

            Array.from(source.options).forEach(
                function (option) {

const available =
    !option.value ||
    (
        state === 'planned' &&
        (
            option.dataset.status === 'active' ||
            option.dataset.status === 'planned'
        )
    ) ||
    (
        state === 'actual' &&
        option.dataset.status === 'active' &&
        option.dataset.actualAvailable === '1'
    );

                    option.disabled = !available;
                    option.hidden = !available;
                }
            );

            if (
                source.selectedOptions[0] &&
                source.selectedOptions[0].disabled
            ) {
                source.value = '';
            }

            refreshDestinations();
        }

        form.querySelectorAll(
            'input[name="transplant[state]"]'
        ).forEach(function (radio) {

            radio.addEventListener(
                'change',
                refreshSources
            );
        });

        source.addEventListener(
            'change',
            refreshDestinations
        );

        refreshSources();

form.addEventListener(
    'submit',
    function () {

        const button = form.querySelector(
            'button[type="submit"]'
        );

        if (button) {
            button.disabled = true;
            button.textContent = 'Saving transplanting...';
        }
    }
);

    })();
    </script>

    <?php
}
/**
 * Handle simplified transplanting submissions.
 */
add_action(
    'admin_post_plot31a_save_transplant',
    'plot31a_save_transplant'
);

function plot31a_save_transplant() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    check_admin_referer(
        'plot31a_save_transplant'
    );

    $raw = wp_unslash(
        $_POST['transplant'] ?? array()
    );

    if ( ! is_array( $raw ) ) {
        wp_die( 'Invalid transplanting details.' );
    }

    $data = array();

    foreach ( array(
        'source_id',
        'to_id',
        'state',
        'date',
        'scope',
        'quantity',
        'unit',
        'expected_clearance',
        'section',
        'notes',
    ) as $key ) {

        $value = $raw[ $key ] ?? '';

        if ( ! is_string( $value ) ) {
            wp_die( 'Invalid field value.' );
        }

        $data[ $key ] = 'notes' === $key
            ? sanitize_textarea_field( $value )
            : sanitize_text_field( $value );
    }

    plot31a_record_route_completion( $data );

    /*
     * Validate record selections and activity state.
     */
    foreach ( array(
        'source_id',
        'to_id',
    ) as $key ) {

        if (
            ! ctype_digit( $data[ $key ] ) ||
            strlen( $data[ $key ] ) > 10
        ) {
            wp_die(
                'Select the source plants and destination.',
                'Invalid selection',
                array( 'back_link' => true )
            );
        }
    }

    $source_id = absint( $data['source_id'] );
    $to_id = absint( $data['to_id'] );

    if (
        ! in_array(
            $data['state'],
            array( 'planned', 'actual' ),
            true
        ) ||
        ! in_array(
            $data['scope'],
            array( 'partial', 'whole' ),
            true
        )
    ) {
        wp_die( 'Invalid transplanting options.' );
    }

    /*
     * Validate the transplanting date.
     */
    $date = plot31a_event_date_to_storage(
        $data['date']
    );

    if (
        false === $date ||
        ! plot31a_event_valid_date( $date )
    ) {
        wp_die(
            'Enter a valid transplanting date.',
            'Invalid date',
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
            'Actual transplanting cannot have a future date.',
            'Invalid date',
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
                'Invalid quantity',
                array( 'back_link' => true )
            );
        }

    } else {

        $data['unit'] = '';
    }

    /*
     * Validate expected destination clearance.
     */
    $clearance = plot31a_event_date_to_storage(
        $data['expected_clearance']
    );

    if (
        false === $clearance ||
        ! plot31a_event_valid_date( $clearance )
    ) {
        wp_die(
            'Enter a valid expected clearance date.',
            'Invalid clearance date',
            array( 'back_link' => true )
        );
    }

    if ( '' !== $date && '' !== $clearance ) {

        $precision = min(
            strlen( $date ),
            strlen( $clearance )
        );

        if ( strcmp(
            substr( $clearance, 0, $precision ),
            substr( $date, 0, $precision )
        ) < 0 ) {

            wp_die(
                'Expected clearance cannot precede transplanting.',
                'Invalid clearance date',
                array( 'back_link' => true )
            );
        }
    }


    /*
     * Prevent simultaneous source changes.
     */
    $request = isset( $_POST['transplant_request'] ) &&
        is_string( $_POST['transplant_request'] )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['transplant_request']
            )
        )
        : '';

    if ( ! wp_is_uuid( $request, 4 ) ) {
        wp_die( 'Invalid transplanting request.' );
    }

    $lock = 'plot31a_transplant_lock_' .
        $source_id;

    if ( ! add_option(
        $lock,
        time(),
        '',
        false
    ) ) {
        wp_die(
            'The source assignment is already being processed.'
        );
    }

    $event_id = 0;
    $destination_assignment = 0;
    $error = '';

    try {

        /*
         * Check for repeated submissions.
         */
        $existing = get_posts( array(
            'post_type' => 'plot31a_event',
            'post_status' => array(
                'publish',
                'draft',
                'pending',
                'private',
                'future',
                'trash',
            ),
            'posts_per_page' => 1,
            'fields' => 'ids',
            'meta_key' =>
                '_plot31a_transplant_request',
            'meta_value' => $request,
        ) );

        if ( ! empty( $existing ) ) {

            throw new RuntimeException(
                'This transplanting request has already been recorded.'
            );
        }

        /*
         * Retrieve and validate the source assignment.
         */
        $source = plot31a_get_clearance_assignment(
            $source_id
        );

        if ( is_wp_error( $source ) ) {

            throw new RuntimeException(
                $source->get_error_message()
            );
        }

        if (
            'actual' === $data['state'] &&
            'active' !== $source['status']
        ) {

            throw new RuntimeException(
                'Actual transplanting requires an active source assignment.'
            );
        }

        $from_id = (int) $source['location_id'];

        if ( $from_id === $to_id ) {

            throw new RuntimeException(
                'Source and destination must be different.'
            );
        }

if ( ! plot31a_event_location_is_available(
    $from_id,
    $data['state']
) ) {

    throw new RuntimeException(
        'The source growing location is unavailable.'
    );
}

if ( ! plot31a_event_location_is_available(
    $to_id,
    $data['state']
) ) {

    throw new RuntimeException(
        'actual' === $data['state']
            ? 'Actual transplanting requires an existing destination.'
            : 'Select a valid planned destination.'
    );
}

        $start_id = (int) $source['start_event_id'];

        $start = plot31a_event_data(
            $start_id
        );

        if ( is_wp_error( $start ) ) {

            throw new RuntimeException(
                $start->get_error_message()
            );
        }

        /*
         * Protect an existing ending relationship.
         */
        if (
            'whole' === $data['scope'] &&
            ! empty( $source['end_event_id'] )
        ) {

            throw new RuntimeException(
                'This source already has an ending event. ' .
                'Review the existing plan before moving all plants.'
            );
        }

        /*
         * Do not transplant before the source planting.
         */
        if (
            '' !== $date &&
            '' !== $start['date']
        ) {

            $precision = min(
                strlen( $date ),
                strlen( $start['date'] )
            );

            if ( strcmp(
                substr( $date, 0, $precision ),
                substr(
                    $start['date'],
                    0,
                    $precision
                )
            ) < 0 ) {

                throw new RuntimeException(
                    'Transplanting cannot precede the original planting.'
                );
            }
        }

        /*
         * Use the existing growing batch.
         */
        $batch_id = (int) $source['batch_id'];

        $title = 'Transplanted — ' .
            plot31a_growing_crop_label( $batch_id ) .
            ' — ' .
            get_the_title( $to_id );

        /*
         * Create the transplanting event as a draft.
         */
        $result = wp_insert_post(
            wp_slash( array(
                'post_type' => 'plot31a_event',
                'post_status' => 'draft',
                'post_title' => $title,
                'post_content' => $data['notes'],
                'meta_input' => array(

                    '_plot31a_event_batch_id' =>
                        $batch_id,

                    '_plot31a_event_type' =>
                        'transplanted',

                    '_plot31a_event_state' =>
                        $data['state'],

                    '_plot31a_event_date' =>
                        $date,

                    '_plot31a_event_quantity' =>
                        $data['quantity'],

                    '_plot31a_event_unit' =>
                        $data['unit'],

                    '_plot31a_event_from_id' =>
                        $from_id,

                    '_plot31a_event_to_id' =>
                        $to_id,

                    '_plot31a_event_source_assignment_id' =>
                        $source_id,

                    '_plot31a_event_source_scope' =>
                        $data['scope'],

                    '_plot31a_transplant_request' =>
                        $request,
                ),
            ) ),
            true
        );

        if ( is_wp_error( $result ) || ! $result ) {

            throw new RuntimeException(
                'The transplanting event could not be created.'
            );
        }

        $event_id = (int) $result;

        $event = plot31a_event_data(
            $event_id
        );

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
            'publish' !== get_post_status(
                $event_id
            )
        ) {

            throw new RuntimeException(
                'The transplanting event could not be published.'
            );
        }

        /*
         * Validate the source relationship.
         */
        $validation =
            plot31a_assignment_validate_end(
                $event_id,
                $start,
                $start_id
            );

        if ( is_wp_error( $validation ) ) {

            throw new RuntimeException(
                $validation->get_error_message()
            );
        }

        /*
         * Create the destination assignment.
         */
        plot31a_create_assignment_for_saved_event(
            $event_id
        );

        $destination_assignment =
            plot31a_assignment_find_for_event(
                $event_id
            );

        if (
            ! $destination_assignment ||
            'publish' !== get_post_status(
                $destination_assignment
            )
        ) {

            throw new RuntimeException(
                'The destination assignment could not be created.'
            );
        }

        /*
         * Save the destination information.
         */
        foreach ( array(
            '_plot31a_assignment_section' =>
                $data['section'],
            '_plot31a_assignment_expected_clearance' =>
                $clearance,
        ) as $key => $value ) {

            if ( '' === $value ) {
                continue;
            }

            update_post_meta(
                $destination_assignment,
                $key,
                $value
            );

            if (
                $value !== get_post_meta(
                    $destination_assignment,
                    $key,
                    true
                )
            ) {

                throw new RuntimeException(
                    'Destination information could not be saved.'
                );
            }
        }

        /*
         * Move the entire source assignment
         * only where explicitly requested.
         */
        if ( 'whole' === $data['scope'] ) {

            plot31a_end_assignment_for_saved_event(
                $event_id
            );

            if ( $event_id !== absint(
                get_post_meta(
                    $source_id,
                    '_plot31a_assignment_end_event_id',
                    true
                )
            ) ) {

                throw new RuntimeException(
                    'The source ending could not be established.'
                );
            }
        }

        /*
         * Verify the completed destination.
         */
        $destination =
            plot31a_assignment_get_details(
                $destination_assignment
            );

        $expected_status =
            'actual' === $data['state']
                ? 'active'
                : 'planned';

        if (
            is_wp_error( $destination ) ||
            $destination['status'] !==
                $expected_status ||
            (int) $destination['batch_id'] !==
                $batch_id ||
            (int) $destination['location_id'] !==
                $to_id
        ) {

            throw new RuntimeException(
                'The destination assignment failed validation.'
            );
        }

        /*
         * Confirm the source remains valid.
         */
        $source_after =
            plot31a_assignment_get_details(
                $source_id
            );

        $expected_source_status =
            'whole' === $data['scope'] &&
            'actual' === $data['state']
                ? 'completed'
                : $source['status'];

        if (
            is_wp_error( $source_after ) ||
            $source_after['status'] !==
                $expected_source_status
        ) {

            throw new RuntimeException(
                'The source assignment failed validation.'
            );
        }

        if ( 'actual' === $data['state'] ) {
            $diary_saved = plot31a_diary_save_fields( $event_id, $data['notes'] );
            if ( is_wp_error( $diary_saved ) ) throw new RuntimeException( $diary_saved->get_error_message() );
        }

    } catch ( Throwable $exception ) {

        $error =
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'An unexpected transplanting error occurred.';

        if ( $event_id && ! $destination_assignment ) {

            $destination_assignment =
                plot31a_assignment_find_for_event(
                    $event_id
                );
        }

        /*
         * Remove only records created by this request.
         * The original batch is never deleted.
         */
        foreach ( array(
            $destination_assignment,
            $event_id,
        ) as $id ) {

            if ( $id && get_post( $id ) ) {

                if ( ! wp_delete_post(
                    $id,
                    true
                ) ) {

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
            'Transplanting not saved',
            array( 'back_link' => true )
        );
    }

    wp_safe_redirect(
        plot31a_feature_overview_url( $to_id )
    );

    exit;
}

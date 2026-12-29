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

    if ( 'actual' === $state ) return plot31a_record_growing_url( $location_id );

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
    if ( isset( $_GET['record_clearance'] ) ) {

    $assignment_id = is_string(
        $_GET['record_clearance']
    )
        ? absint( $_GET['record_clearance'] )
        : 0;

    plot31a_render_record_clearance(
        $assignment_id
    );

    return;
}
    if ( isset( $_GET['revise_plan'] ) ) {

    $assignment_id = is_string(
        $_GET['revise_plan']
    )
        ? absint( $_GET['revise_plan'] )
        : 0;

    plot31a_render_plan_revision(
        $assignment_id
    );

    return;
}
    if ( isset( $_GET['edit_clearance'] ) ) {

    $assignment_id = is_string(
        $_GET['edit_clearance']
    )
        ? absint( $_GET['edit_clearance'] )
        : 0;

    plot31a_render_clearance_editor(
        $assignment_id
    );

    return;
}
    if ( isset( $_GET['complete_assignment'] ) ) {

        $assignment_id = is_string(
            $_GET['complete_assignment']
        )
            ? absint( $_GET['complete_assignment'] )
            : 0;

        plot31a_render_planting_completion(
            $assignment_id
        );

        return;
    }
    if ( isset( $_GET['state'] ) && 'actual' === $_GET['state'] && ( ! isset( $_GET['new_activity'] ) || '1' !== $_GET['new_activity'] ) ) {
        plot31a_render_record_growing(); return;
    }
    $crops = plot31a_variety_available_crops();

    $varieties = get_posts( array(
        'post_type'      => 'plot31a_variety',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $locations = plot31a_event_locations( 'planned' );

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
                  method="post" enctype="multipart/form-data"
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

                <table class="plot31a-table plot31a-table--form form-table">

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
data-planned-only="<?php echo esc_attr(
    plot31a_event_location_is_available(
        $location->ID,
        'actual'
    ) ? '0' : '1'
); ?>"
<?php selected(
    $location_id,
    $location->ID
); ?>>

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

        <label for="planting_expected_clearance">

            Expected clearance date

        </label>

    </th>

    <td>

        <input type="text"
               id="planting_expected_clearance"
               name="planting[expected_clearance]"
               placeholder="DD/MM/YYYY">

        <p class="description">
            When do you expect this growing
            space to become available again?
            Enter DD/MM/YYYY, MM/YYYY or YYYY.
            Leave blank if unknown.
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
                <?php plot31a_render_new_activity_guard( 'planting' ); plot31a_diary_fields( 0, false, 'planting[state]' ); ?>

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
const locationSelect = document.getElementById(
    'planting_location'
);

function refreshLocations() {

    if (!locationSelect) {
        return;
    }

    const state = form.querySelector(
        'input[name="planting[state]"]:checked'
    ).value;

    Array.from(locationSelect.options).forEach(
        function (option) {

            const available =
                !option.value ||
                state === 'planned' ||
                option.dataset.plannedOnly !== '1';

            option.hidden = !available;
            option.disabled = !available;
        }
    );

    if (
        locationSelect.selectedOptions[0] &&
        locationSelect.selectedOptions[0].disabled
    ) {
        locationSelect.value = '';
    }
}

form.querySelectorAll(
    'input[name="planting[state]"]'
).forEach(function (radio) {

    radio.addEventListener(
        'change',
        refreshLocations
    );
});

refreshLocations();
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
        'expected_clearance',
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

    plot31a_record_route_completion( $data );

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
if ( ! plot31a_event_location_is_available(
    $location_id,
    $data['state']
) ) {

    wp_die(
        'actual' === $data['state']
            ? 'Actual planting requires an existing growing location.'
            : 'Select a valid planned growing location.',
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
 * Validate the optional clearance forecast.
 */
$expected_clearance =
    plot31a_event_date_to_storage(
        $data['expected_clearance']
    );

if (
    false === $expected_clearance ||
    ! plot31a_event_valid_date(
        $expected_clearance
    )
) {

    wp_die(
        'Enter a valid expected clearance date.',
        'Invalid clearance date',
        array( 'back_link' => true )
    );
}

/*
 * Compare dates at their common precision.
 */
if (
    '' !== $date &&
    '' !== $expected_clearance
) {

    $precision = min(
        strlen( $date ),
        strlen( $expected_clearance )
    );

    if ( strcmp(
        substr(
            $expected_clearance,
            0,
            $precision
        ),
        substr(
            $date,
            0,
            $precision
        )
    ) < 0 ) {

        wp_die(
            'Expected clearance cannot precede planting.',
            'Invalid clearance date',
            array( 'back_link' => true )
        );
    }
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
 * Save the expected clearance forecast.
 */
if ( '' !== $expected_clearance ) {

    update_post_meta(
        $assignment_id,
        '_plot31a_assignment_expected_clearance',
        $expected_clearance
    );

    if (
        $expected_clearance !== get_post_meta(
            $assignment_id,
            '_plot31a_assignment_expected_clearance',
            true
        )
    ) {

        throw new RuntimeException(
            'The expected clearance date could not be saved.'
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

        if ( 'actual' === $data['state'] ) {
            $diary_saved = plot31a_diary_save_fields( $event_id, $data['notes'] );
            if ( is_wp_error( $diary_saved ) ) throw new RuntimeException( $diary_saved->get_error_message() );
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
/**
 * Generate a planned planting completion link.
 */
function plot31a_planting_completion_url( $assignment_id ) {

    return add_query_arg(
        array(
            'page' => 'plot31a-planting',
            'complete_assignment' => absint(
                $assignment_id
            ),
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Retrieve a valid planned planting.
 */
function plot31a_get_planned_planting( $assignment_id ) {

    if (
        'plot31a_assignment' !== get_post_type(
            $assignment_id
        ) ||
        'publish' !== get_post_status(
            $assignment_id
        )
    ) {
        return new WP_Error(
            'invalid_assignment',
            'The location assignment is unavailable.'
        );
    }

    $assignment = plot31a_assignment_get_details(
        $assignment_id
    );

    if ( is_wp_error( $assignment ) ) {
        return $assignment;
    }

    if ( 'planned' !== $assignment['status'] ) {

        return new WP_Error(
            'not_planned',
            'This planting is no longer planned.'
        );
    }

    $event = plot31a_event_data(
        $assignment['start_event_id']
    );

    if ( is_wp_error( $event ) ) {
        return $event;
    }

    if ( ! in_array(
        $event['type'],
        array( 'sown', 'planted', 'transplanted' ),
        true
    ) ) {
        return new WP_Error(
            'unsupported_event',
            'This activity requires a different workflow.'
        );
    }

    return array(
        'assignment' => $assignment,
        'event'      => $event,
    );
}

/**
 * Human-readable crop label, independent of the batch's historical title.
 */
function plot31a_growing_crop_label( $batch_id ) {
    $crop_id = absint( get_post_meta( $batch_id, '_plot31a_batch_crop_id', true ) );
    $variety_id = absint( get_post_meta( $batch_id, '_plot31a_batch_variety_id', true ) );
    $label = $crop_id ? get_the_title( $crop_id ) : 'Unknown crop';
    if ( $variety_id ) {
        $label .= ' — ' . get_the_title( $variety_id );
    }
    return $label;
}

/**
 * Display the planned planting completion form.
 */
function plot31a_render_planting_completion(
    $assignment_id
) {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $details = plot31a_get_planned_planting(
        $assignment_id
    );

    if ( is_wp_error( $details ) ) {

        wp_die(
            esc_html( $details->get_error_message() ),
            'Planting unavailable',
            array( 'back_link' => true )
        );
    }

    $assignment = $details['assignment'];
    $event = $details['event'];
    $units = plot31a_event_units();

    ?>

    <div class="wrap plot31a-quick">

        <h1><?php echo esc_html( array( 'sown' => 'Complete planned sowing', 'planted' => 'Complete planned planting', 'transplanted' => 'Complete planned transplanting' )[ $event['type'] ] ?? 'Complete planned activity' ); ?></h1>
        <p><a href="<?php echo esc_url( plot31a_record_growing_url() ); ?>">Back to record growing activity</a></p>

        <div style="
            max-width:700px;
            background:#fff;
            padding:25px;
            border:1px solid #ddd;
            border-top:4px solid #88ad72;
            border-radius:6px;
        ">

            <h2>

                <?php echo esc_html(
                    plot31a_growing_crop_label( $event['batch_id'] )
                ); ?>

            </h2>

            <p>

                <strong>Growing location:</strong>

                <?php echo esc_html(
                    get_the_title( $event['to_id'] )
                ); ?>

            </p>
<?php if ( 'transplanted' === $event['type'] ) : ?>

    <p>

        <strong>Transplanting from:</strong>

        <?php echo esc_html(
            get_the_title( $event['from_id'] )
        ); ?>

    </p>

    <p>

        <strong>Movement scope:</strong>

        <?php echo esc_html(
            'whole' === get_post_meta(
                $assignment['start_event_id'],
                '_plot31a_event_source_scope',
                true
            )
                ? 'Move all remaining plants'
                : 'Move part of the assignment'
        ); ?>

    </p>

<?php endif; ?>
            
            <div style="
                background:#f5eddb;
                padding:15px;
                margin:20px 0;
                border-radius:5px;
            ">

                <h3 style="margin-top:0;">
                    Original plan
                </h3>

                <p>

                    Planned date:

                    <?php echo esc_html(
                        plot31a_event_display_date(
                            $event['date']
                        ) ?: 'Not recorded'
                    ); ?>

                </p>

                <p>

                    Planned quantity:

                    <?php echo esc_html(
                        '' !== $event['quantity']
                            ? $event['quantity'] . ' ' .
                              ( $units[ $event['unit'] ] ?? '' )
                            : 'Not recorded'
                    ); ?>

                </p>

            </div>

            <form method="post" enctype="multipart/form-data"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden"
                       name="action"
                       value="plot31a_complete_planting">

                <input type="hidden"
                       name="assignment_id"
                       value="<?php echo esc_attr(
                           $assignment_id
                       ); ?>">

                <?php wp_nonce_field(
                    'plot31a_complete_planting_' .
                    $assignment_id
                ); ?>

                <p>

                    <label for="actual_date">
                        <strong>Actual activity date</strong>
                    </label>

                </p>

                <input type="text"
                       id="actual_date"
                       name="actual_date"
                       value="<?php echo esc_attr(
                           wp_date( 'd/m/Y' )
                       ); ?>"
                       placeholder="DD/MM/YYYY">

                <p class="description">
                    DD/MM/YYYY, MM/YYYY or YYYY.
                </p>

                <p>

                    <label for="actual_quantity">
                        <strong>Actual quantity</strong>
                    </label>

                </p>

                <input type="number"
                       id="actual_quantity"
                       name="actual_quantity"
                       min="1"
                       max="999999999"
                       step="1"
                       value="<?php echo esc_attr(
                           $event['quantity']
                       ); ?>">

                <select name="actual_unit"
                        aria-label="Quantity unit">

                    <?php foreach (
                        $units as $key => $label
                    ) : ?>

                        <option
                            value="<?php echo esc_attr(
                                $key
                            ); ?>"
                            <?php selected(
                                $event['unit'],
                                $key
                            ); ?>>

                            <?php echo esc_html(
                                $label
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <?php plot31a_diary_fields(); ?>

                <p>

                    <button type="submit"
                            class="button button-primary">

                        Complete planned activity

                    </button>

                    <a class="button"
                       href="<?php echo esc_url(
                           plot31a_feature_overview_url(
                               $event['to_id']
                           )
                       ); ?>">

                        Cancel

                    </a>

                </p>

            </form>

        </div>

    </div>

    <?php
}
/**
 * Convert an existing planned planting to actual.
 */
add_action(
    'admin_post_plot31a_complete_planting',
    'plot31a_complete_planting'
);

function plot31a_complete_planting() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    $assignment_id = isset( $_POST['assignment_id'] ) &&
        is_string( $_POST['assignment_id'] )
        ? absint( $_POST['assignment_id'] )
        : 0;

    check_admin_referer(
        'plot31a_complete_planting_' .
        $assignment_id
    );

    foreach ( array(
        'actual_date',
        'actual_quantity',
        'actual_unit',
    ) as $field ) {

        if (
            ! isset( $_POST[ $field ] ) ||
            ! is_string( $_POST[ $field ] )
        ) {
            wp_die( 'Invalid planting information.' );
        }
    }

    plot31a_complete_planting_values(
        $assignment_id,
        sanitize_text_field( wp_unslash( $_POST['actual_date'] ) ),
        sanitize_text_field( wp_unslash( $_POST['actual_quantity'] ) ),
        sanitize_text_field( wp_unslash( $_POST['actual_unit'] ) )
    );
}

/** Shared completion path for both nonce-checked admin forms. */
function plot31a_complete_planting_values( $assignment_id, $raw_date, $quantity, $unit, $note_override = null ) {
    if ( ! current_user_can( 'manage_options' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) wp_die( 'Access denied.' );

    $date = plot31a_event_date_to_storage( $raw_date );

    if (
        false === $date ||
        ! plot31a_event_valid_date( $date ) ||
        (
            '' !== $date &&
            strcmp(
                $date,
                substr(
                    wp_date( 'Y-m-d' ),
                    0,
                    strlen( $date )
                )
            ) > 0
        )
    ) {
        wp_die(
            'Enter a valid actual date that is not in the future.',
            'Invalid planting date',
            array( 'back_link' => true )
        );
    }

    if ( '' !== $quantity ) {

        if (
            ! ctype_digit( $quantity ) ||
            strlen( $quantity ) > 9 ||
            (int) $quantity < 1 ||
            '' === $unit ||
            ! isset( plot31a_event_units()[ $unit ] )
        ) {
            wp_die(
                'Enter a valid quantity and unit.',
                'Invalid quantity',
                array( 'back_link' => true )
            );
        }

    } else {

        $unit = '';
    }

    /*
     * Prevent simultaneous completion requests.
     */
    $lock = 'plot31a_completion_lock_' .
        $assignment_id;

    if ( ! add_option(
        $lock,
        time(),
        '',
        false
    ) ) {
        wp_die(
            'This planting is already being processed.'
        );
    }

    $error = '';
    $event_id = 0;
    $original = array();
    $snapshot_added = false;
    $write_started = false;

    try {

        $details = plot31a_get_planned_planting(
            $assignment_id
        );

        if ( is_wp_error( $details ) ) {

            throw new RuntimeException(
                $details->get_error_message()
            );
        }

        $assignment = $details['assignment'];
        $event = $details['event'];

        $event_id = $assignment['start_event_id'];
if ( ! plot31a_event_location_is_available(
    $event['to_id'],
    'actual'
) ) {

    throw new RuntimeException(
        'This growing location is not yet available. ' .
        'Update its current feature type before ' .
        'marking the planting as actual.'
    );
}

if (
    $event['from_id'] &&
    ! plot31a_event_location_is_available(
        $event['from_id'],
        'actual'
    )
) {

    throw new RuntimeException(
        'The original growing location is not ' .
        'available for actual growing activities.'
    );
}
        /*
         * Prepare the revised planting event.
         */
        $candidate = $event;

        $candidate['state'] = 'actual';
        $candidate['date'] = $date;
        $candidate['quantity'] = $quantity;
        $candidate['unit'] = $unit;
/*
 * Validate the source of a planned transplant.
 */
$transplant_source_id = 0;
$transplant_scope = '';

if ( 'transplanted' === $event['type'] ) {

    $transplant_source_id = absint(
        get_post_meta(
            $event_id,
            '_plot31a_event_source_assignment_id',
            true
        )
    );

    $transplant_scope = get_post_meta(
        $event_id,
        '_plot31a_event_source_scope',
        true
    );

    if (
        ! $transplant_source_id ||
        ! in_array(
            $transplant_scope,
            array( 'partial', 'whole' ),
            true
        )
    ) {

        throw new RuntimeException(
            'The transplanting source is invalid.'
        );
    }

    $source = plot31a_get_clearance_assignment(
        $transplant_source_id
    );

    if (
        is_wp_error( $source ) ||
        'active' !== $source['status']
    ) {

        throw new RuntimeException(
            'The original plants must be recorded as growing ' .
            'before transplanting can be marked as actual.'
        );
    }

    if (
        (int) $source['batch_id'] !==
            (int) $event['batch_id'] ||
        (int) $source['location_id'] !==
            (int) $event['from_id']
    ) {

        throw new RuntimeException(
            'The original growing assignment no longer matches.'
        );
    }

    if (
        'whole' === $transplant_scope &&
        (int) $source['end_event_id'] !== $event_id
    ) {

        throw new RuntimeException(
            'The planned source ending relationship is missing.'
        );
    }

    if (
        '' !== $date &&
        '' !== $source['start_date']
    ) {

        $precision = min(
            strlen( $date ),
            strlen( $source['start_date'] )
        );

        if ( strcmp(
            substr( $date, 0, $precision ),
            substr(
                $source['start_date'],
                0,
                $precision
            )
        ) < 0 ) {

            throw new RuntimeException(
                'Transplanting cannot precede the original planting.'
            );
        }
    }
}
        /*
         * Ensure an existing ending event remains valid.
         */
        $ending = plot31a_assignment_validate_end(
            absint( $assignment['end_event_id'] ),
            $candidate,
            $event_id
        );

        if ( is_wp_error( $ending ) ) {

            throw new RuntimeException(
                $ending->get_error_message()
            );
        }

        /*
         * Preserve the original plan.
         */
        $original = array(
            'date'     => $event['date'],
            'quantity' => $event['quantity'],
            'unit'     => $event['unit'],
            'state'    => $event['state'],
        );

        if ( ! metadata_exists(
            'post',
            $event_id,
            '_plot31a_original_plan'
        ) ) {

            $snapshot_added = (bool) add_post_meta(
                $event_id,
                '_plot31a_original_plan',
                $original,
                true
            );

            if ( ! $snapshot_added ) {

                throw new RuntimeException(
                    'The original plan could not be preserved.'
                );
            }
        }

        /*
         * Update the existing event, not a new event.
         */
        $changes = array(
            'date'     => $date,
            'quantity' => $quantity,
            'unit'     => $unit,
            'state'    => 'actual',
        );

        $write_started = true;

        foreach ( $changes as $key => $value ) {

            update_post_meta(
                $event_id,
                '_plot31a_event_' . $key,
                $value
            );

            if (
                (string) $value !==
                (string) get_post_meta(
                    $event_id,
                    '_plot31a_event_' . $key,
                    true
                )
            ) {
                throw new RuntimeException(
                    'The actual planting could not be saved.'
                );
            }
        }

        /*
         * Verify the updated event and assignment.
         */
        $updated = plot31a_assignment_get_details(
            $assignment_id
        );

        if (
            is_wp_error( $updated ) ||
            'active' !== $updated['status']
        ) {
            throw new RuntimeException(
                'The updated assignment failed validation.'
            );
        }
/*
 * Verify the original growing location.
 */
if ( $transplant_source_id ) {

    $updated_source =
        plot31a_assignment_get_details(
            $transplant_source_id
        );

    $expected_source_status =
        'whole' === $transplant_scope
            ? 'completed'
            : 'active';

    if (
        is_wp_error( $updated_source ) ||
        $updated_source['status'] !==
            $expected_source_status
    ) {

        throw new RuntimeException(
            'The updated transplanting source failed validation.'
        );
    }
}
        if ( null !== $note_override ) {
            // Keep any existing diary note, rather than replacing it with a blank
            // entry or discarding it when completing from the recording form.
            $existing_note = (string) get_post_meta( $event_id, '_plot31a_diary_note', true );
            if ( '' !== $existing_note && $existing_note !== $note_override ) {
                $note_override = '' === $note_override ? $existing_note : $existing_note . "\n\n" . $note_override;
            }
        }
        $diary_saved = plot31a_diary_save_fields( $event_id, $note_override );
        if ( is_wp_error( $diary_saved ) ) {
            throw new RuntimeException( $diary_saved->get_error_message() );
        }
    } catch ( Throwable $exception ) {

        $error = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'An unexpected planting error occurred.';

        $restored = true;

        if ( $write_started && $event_id ) {

            foreach ( $original as $key => $value ) {

                update_post_meta(
                    $event_id,
                    '_plot31a_event_' . $key,
                    $value
                );

                if (
                    (string) $value !==
                    (string) get_post_meta(
                        $event_id,
                        '_plot31a_event_' . $key,
                        true
                    )
                ) {
                    $restored = false;
                }
            }
        }

        if ( $snapshot_added && $restored ) {

            delete_post_meta(
                $event_id,
                '_plot31a_original_plan'
            );
        }

        if ( ! $restored ) {

            $error .=
                ' Automatic restoration was incomplete. ' .
                'Review the original event before retrying.';
        }

    } finally {

        delete_option( $lock );
    }

    if ( '' !== $error ) {

        wp_die(
            esc_html( $error ),
            'Planting not completed',
            array( 'back_link' => true )
        );
    }

    wp_safe_redirect(
        plot31a_feature_overview_url(
            $assignment['location_id']
        )
    );

    exit;
}
/**
 * Generate expected clearance editing links.
 */
function plot31a_clearance_editor_url( $assignment_id ) {

    return add_query_arg(
        array(
            'page' => 'plot31a-planting',
            'edit_clearance' => absint(
                $assignment_id
            ),
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Retrieve an editable growing assignment.
 */
function plot31a_get_clearance_assignment(
    $assignment_id
) {

    if (
        'plot31a_assignment' !== get_post_type(
            $assignment_id
        ) ||
        'publish' !== get_post_status(
            $assignment_id
        )
    ) {

        return new WP_Error(
            'invalid_assignment',
            'The growing assignment is unavailable.'
        );
    }

    $assignment = plot31a_assignment_get_details(
        $assignment_id
    );

    if ( is_wp_error( $assignment ) ) {
        return $assignment;
    }

    if ( ! in_array(
        $assignment['status'],
        array( 'active', 'planned' ),
        true
    ) ) {

        return new WP_Error(
            'invalid_status',
            'Only active or planned growing assignments can be changed.'
        );
    }

    return $assignment;
}

/**
 * Display the expected clearance editor.
 */
function plot31a_render_clearance_editor(
    $assignment_id
) {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $assignment = plot31a_get_clearance_assignment(
        $assignment_id
    );

    if ( is_wp_error( $assignment ) ) {

        wp_die(
            esc_html(
                $assignment->get_error_message()
            )
        );
    }

    $expected = get_post_meta(
        $assignment_id,
        '_plot31a_assignment_expected_clearance',
        true
    );

    ?>

    <div class="wrap">

        <h1>Plot31a - Expected clearance</h1>

        <div style="
            max-width:650px;
            background:#fff;
            border:1px solid #ddd;
            border-top:4px solid #88ad72;
            border-radius:6px;
            padding:25px;
        ">

            <h2>

                <?php echo esc_html(
                    plot31a_growing_crop_label( $assignment['batch_id'] )
                ); ?>

            </h2>

            <p>

                <strong>Growing location:</strong>

                <?php echo esc_html(
                    get_the_title(
                        $assignment['location_id']
                    )
                ); ?>

            </p>

            <p>

                <strong>Planting date:</strong>

                <?php echo esc_html(
                    plot31a_event_display_date(
                        $assignment['start_date']
                    ) ?: 'Unknown'
                ); ?>

            </p>

            <form method="post"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden"
                       name="action"
                       value="plot31a_save_clearance">

                <input type="hidden"
                       name="assignment_id"
                       value="<?php echo esc_attr(
                           $assignment_id
                       ); ?>">

                <?php wp_nonce_field(
                    'plot31a_save_clearance_' .
                    $assignment_id
                ); ?>

                <p>

                    <label for="expected_clearance">

                        <strong>
                            Expected clearance date
                        </strong>

                    </label>

                </p>

                <input type="text"
                       id="expected_clearance"
                       name="expected_clearance"
                       value="<?php echo esc_attr(
                           plot31a_event_display_date(
                               $expected
                           )
                       ); ?>"
                       placeholder="DD/MM/YYYY">

                <p class="description">
                    Enter DD/MM/YYYY, MM/YYYY or YYYY.
                    Leave blank to remove the forecast.
                </p>

                <p class="description">
                    An expected clearance date does not
                    complete the growing assignment.
                    Recorded ending events take precedence.
                </p>

                <p>

                    <button type="submit"
                            class="button button-primary">

                        Save expected clearance

                    </button>

                    <a class="button"
                       href="<?php echo esc_url(
                           plot31a_feature_overview_url(
                               $assignment['location_id']
                           )
                       ); ?>">

                        Cancel

                    </a>

                </p>

            </form>

        </div>

    </div>

    <?php
}

/**
 * Save a revised clearance forecast.
 */
add_action(
    'admin_post_plot31a_save_clearance',
    'plot31a_save_clearance'
);

function plot31a_save_clearance() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    $assignment_id = isset( $_POST['assignment_id'] ) &&
        is_string( $_POST['assignment_id'] )
        ? absint( $_POST['assignment_id'] )
        : 0;

    check_admin_referer(
        'plot31a_save_clearance_' .
        $assignment_id
    );

    $assignment = plot31a_get_clearance_assignment(
        $assignment_id
    );

    if ( is_wp_error( $assignment ) ) {

        wp_die(
            esc_html(
                $assignment->get_error_message()
            )
        );
    }

    if (
        ! isset( $_POST['expected_clearance'] ) ||
        ! is_string( $_POST['expected_clearance'] )
    ) {
        wp_die( 'Invalid clearance date.' );
    }

    $date = plot31a_event_date_to_storage(
        sanitize_text_field(
            wp_unslash(
                $_POST['expected_clearance']
            )
        )
    );

    if (
        false === $date ||
        ! plot31a_event_valid_date( $date )
    ) {
        wp_die(
            'Enter a valid expected clearance date.',
            'Invalid date',
            array( 'back_link' => true )
        );
    }

    if (
        '' !== $date &&
        '' !== $assignment['start_date']
    ) {

        $precision = min(
            strlen( $date ),
            strlen(
                $assignment['start_date']
            )
        );

        if ( strcmp(
            substr( $date, 0, $precision ),
            substr(
                $assignment['start_date'],
                0,
                $precision
            )
        ) < 0 ) {

            wp_die(
                'Expected clearance cannot precede planting.',
                'Invalid date',
                array( 'back_link' => true )
            );
        }
    }

    if ( '' === $date ) {

        delete_post_meta(
            $assignment_id,
            '_plot31a_assignment_expected_clearance'
        );

    } else {

        update_post_meta(
            $assignment_id,
            '_plot31a_assignment_expected_clearance',
            $date
        );
    }

    if (
        $date !== get_post_meta(
            $assignment_id,
            '_plot31a_assignment_expected_clearance',
            true
        )
    ) {

        wp_die(
            'The expected clearance date could not be saved.',
            'Save unsuccessful',
            array( 'back_link' => true )
        );
    }

    wp_safe_redirect(
        plot31a_feature_overview_url(
            $assignment['location_id']
        )
    );

    exit;
}
/**
 * Generate a plan revision URL.
 */
function plot31a_plan_revision_url( $assignment_id ) {

    return add_query_arg(
        array(
            'page' => 'plot31a-planting',
            'revise_plan' => absint(
                $assignment_id
            ),
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Compare dates at their common known precision.
 */
function plot31a_plan_date_before( $a, $b ) {

    if ( '' === $a || '' === $b ) {
        return false;
    }

    $precision = min(
        strlen( $a ),
        strlen( $b )
    );

    return strcmp(
        substr( $a, 0, $precision ),
        substr( $b, 0, $precision )
    ) < 0;
}

/**
 * Display the plan revision form.
 */
function plot31a_render_plan_revision(
    $assignment_id
) {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $details = plot31a_get_planned_planting(
        $assignment_id
    );

    if ( is_wp_error( $details ) ) {

        wp_die(
            esc_html(
                $details->get_error_message()
            )
        );
    }

    $event = $details['event'];

    ?>

    <div class="wrap">

        <h1>Plot31a - Revise plan</h1>

        <div style="
            max-width:650px;
            background:#fff;
            border:1px solid #ddd;
            border-top:4px solid #88ad72;
            border-radius:6px;
            padding:25px;
        ">

            <h2>

                <?php echo esc_html(
                    plot31a_growing_crop_label( $event['batch_id'] )
                ); ?>

            </h2>



            <p>

                <?php echo esc_html(
                    ucfirst( $event['type'] )
                ); ?>

                — Planned

            </p>

            <form method="post"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden"
                       name="action"
                       value="plot31a_save_plan_revision">

                <input type="hidden"
                       name="assignment_id"
                       value="<?php echo esc_attr(
                           $assignment_id
                       ); ?>">

                <?php wp_nonce_field(
                    'plot31a_revise_plan_' .
                    $assignment_id
                ); ?>

                <p>
                    <label for="revised_destination"><strong>Growing location</strong></label>
                </p>
                <select id="revised_destination" name="revised_destination">
                    <?php
                    $locations = plot31a_event_locations( 'planned' );
                    $has_current = false;
                    foreach ( $locations as $location ) {
                        if ( (int) $location->ID === (int) $event['to_id'] ) {
                            $has_current = true;
                        }
                    }
                    if ( ! $has_current ) : ?>
                        <option value="<?php echo esc_attr( $event['to_id'] ); ?>" selected>
                            <?php echo esc_html( get_the_title( $event['to_id'] ) . ' (unavailable)' ); ?>
                        </option>
                    <?php endif; ?>
                    <?php foreach ( $locations as $location ) :
                        if ( ( 'transplanted' === $event['type'] &&
                            (int) $location->ID === (int) $event['from_id'] ) ||
                            ( (int) $location->ID !== (int) $event['to_id'] &&
                              plot31a_feature_is_composting( $location->ID ) ) ) {
                            continue;
                        }
                        ?>
                        <option value="<?php echo esc_attr( $location->ID ); ?>"
                            <?php selected( $event['to_id'], $location->ID ); ?>>
                            <?php echo esc_html( get_the_title( $location->ID ) ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <p>

                    <label for="revised_date">

                        <strong>Planned date</strong>

                    </label>

                </p>

                <input type="text"
                       id="revised_date"
                       name="revised_date"
                       value="<?php echo esc_attr(
                           plot31a_event_display_date(
                               $event['date']
                           )
                       ); ?>"
                       placeholder="DD/MM/YYYY">

                <p class="description">
                    Enter DD/MM/YYYY, MM/YYYY or YYYY.
                    Leave blank to make the activity undated.
                </p>

                <p>

                    <button type="submit"
                            name="revision"
                            value="reschedule"
                            class="button button-primary">

                        Save revised plan

                    </button>

                    <button type="submit"
                            name="revision"
                            value="cancel"
                            class="button">

                        Cancel planned activity

                    </button>

                    <a class="button"
                       href="<?php echo esc_url(
                           plot31a_feature_overview_url(
                               $event['to_id']
                           )
                       ); ?>">

                        Back

                    </a>

                </p>

                <p class="description">
                    Cancelling retains the record for
                    historical reference.
                </p>

            </form>

        </div>

    </div>

    <?php
}

/**
 * Reschedule or cancel an existing planned activity.
 */
add_action(
    'admin_post_plot31a_save_plan_revision',
    'plot31a_save_plan_revision'
);

function plot31a_save_plan_revision() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    $assignment_id = isset(
        $_POST['assignment_id']
    ) && is_string(
        $_POST['assignment_id']
    )
        ? absint( $_POST['assignment_id'] )
        : 0;

    check_admin_referer(
        'plot31a_revise_plan_' .
        $assignment_id
    );

    $revision = isset( $_POST['revision'] ) &&
        is_string( $_POST['revision'] )
        ? sanitize_key( $_POST['revision'] )
        : '';

    if ( ! in_array(
        $revision,
        array( 'reschedule', 'cancel' ),
        true
    ) ) {
        wp_die( 'Invalid revision request.' );
    }

    $lock = 'plot31a_completion_lock_' .
        $assignment_id;

    if ( ! add_option(
        $lock,
        time(),
        '',
        false
    ) ) {
        wp_die(
            'This planned activity is already being processed.'
        );
    }

    $error = '';
    $event_id = 0;
    $changed = false;
    $source_link_removed = false;
    $source_id = 0;
    $old_date = '';
    $destination_id = 0;
    $old_destination_id = 0;

    try {

        $details = plot31a_get_planned_planting(
            $assignment_id
        );

        if ( is_wp_error( $details ) ) {

            throw new RuntimeException(
                $details->get_error_message()
            );
        }

        $assignment = $details['assignment'];
        $event = $details['event'];

        $event_id = (int)
            $assignment['start_event_id'];

        $destination_id = (int)
            $event['to_id'];

        $old_destination_id = $destination_id;
        $old_date = $event['date'];

        $new_date = $old_date;

        if ( 'reschedule' === $revision ) {
            if ( isset( $_POST['revised_destination'] ) ) {
                if ( ! is_string( $_POST['revised_destination'] ) ||
                    ! ctype_digit( $_POST['revised_destination'] ) ) {
                    throw new RuntimeException( 'Select a valid growing location.' );
                }
                $destination_id = absint( $_POST['revised_destination'] );
            }

            if ( $destination_id !== $old_destination_id && plot31a_feature_is_composting( $destination_id ) ) {
                throw new RuntimeException( 'Choose a location that is not being used for compost.' );
            }

            if ( 'transplanted' === $event['type'] &&
                $destination_id === (int) $event['from_id'] ) {
                throw new RuntimeException( 'Choose a different destination from the source.' );
            }

            if (
    ! plot31a_event_location_is_available(
        $destination_id,
        'planned'
    ) ||
    (
        $event['from_id'] &&
        ! plot31a_event_location_is_available(
            $event['from_id'],
            'planned'
        )
    )
) {

    throw new RuntimeException(
        'One of the planned growing locations ' .
        'is no longer available. Cancel this plan ' .
        'and create a new one if required.'
    );
}
            if (
                ! isset( $_POST['revised_date'] ) ||
                ! is_string( $_POST['revised_date'] )
            ) {

                throw new RuntimeException(
                    'Invalid revised date.'
                );
            }

            $new_date =
                plot31a_event_date_to_storage(
                    sanitize_text_field(
                        wp_unslash(
                            $_POST['revised_date']
                        )
                    )
                );

            if (
                false === $new_date ||
                ! plot31a_event_valid_date(
                    $new_date
                )
            ) {

                throw new RuntimeException(
                    'Enter a valid revised date.'
                );
            }
        }

        /*
         * Protect any linked ending event.
         */
        if (
            'cancel' === $revision &&
            ! empty( $assignment['end_event_id'] ) &&
            'cancelled' !== get_post_meta(
                $assignment['end_event_id'],
                '_plot31a_event_state',
                true
            )
        ) {

            throw new RuntimeException(
                'This planting has a dependent ending activity. ' .
                'Cancel that activity first.'
            );
        }

        if ( 'reschedule' === $revision ) {

            $candidate = $event;
            $candidate['date'] = $new_date;
            $candidate['to_id'] = $destination_id;

            $validation =
                plot31a_assignment_validate_end(
                    absint(
                        $assignment['end_event_id']
                    ),
                    $candidate,
                    $event_id
                );

            if ( is_wp_error( $validation ) ) {

                throw new RuntimeException(
                    $validation->get_error_message()
                );
            }

            $forecast = (string) get_post_meta(
                $assignment_id,
                '_plot31a_assignment_expected_clearance',
                true
            );

            if ( plot31a_plan_date_before(
                $forecast,
                $new_date
            ) ) {

                throw new RuntimeException(
                    'Amend the expected clearance date before ' .
                    'moving the planting beyond it.'
                );
            }
        }

        /*
         * Protect activities that depend on these plants.
         */
        $dependent_events = get_posts( array(
            'post_type' => 'plot31a_event',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' =>
                '_plot31a_event_source_assignment_id',
            'meta_value' => $assignment_id,
        ) );

        foreach ( $dependent_events as $dependent_id ) {

            if ( 'cancelled' === get_post_meta(
                $dependent_id,
                '_plot31a_event_state',
                true
            ) ) {

                continue;
            }

            $dependent = plot31a_event_data(
                $dependent_id
            );

            if (
                is_wp_error( $dependent ) ||
                'cancel' === $revision ||
                $destination_id !== $old_destination_id ||
                plot31a_plan_date_before(
                    $dependent['date'],
                    $new_date
                )
            ) {

                throw new RuntimeException(
                    'Review dependent transplanting or other ' .
                    'growing activities before revising this plan.'
                );
            }
        }

        /*
         * Protect the source of a planned transplant.
         */
        $whole_transplant = false;

        if ( 'transplanted' === $event['type'] ) {

            $source_id = absint(
                get_post_meta(
                    $event_id,
                    '_plot31a_event_source_assignment_id',
                    true
                )
            );

            $source =
                plot31a_get_clearance_assignment(
                    $source_id
                );

            if (
                is_wp_error( $source ) ||
                (int) $source['batch_id'] !==
                    (int) $event['batch_id'] ||
                (int) $source['location_id'] !==
                    (int) $event['from_id']
            ) {

                throw new RuntimeException(
                    'The original growing source requires review.'
                );
            }

            if (
                'reschedule' === $revision &&
                plot31a_plan_date_before(
                    $new_date,
                    $source['start_date']
                )
            ) {

                throw new RuntimeException(
                    'Transplanting cannot precede the source planting.'
                );
            }

            $whole_transplant =
                'whole' === get_post_meta(
                    $event_id,
                    '_plot31a_event_source_scope',
                    true
                );

            if (
                $whole_transplant &&
                (
                    (int) $source['end_event_id'] !==
                        $event_id ||
                    $event_id !== absint(
                        get_post_meta(
                            $source_id,
                            '_plot31a_assignment_auto_end_event_id',
                            true
                        )
                    )
                )
            ) {

                throw new RuntimeException(
                    'The planned source ending requires review.'
                );
            }
        }

        /*
         * Update the existing event.
         */
        $key = 'reschedule' === $revision
            ? '_plot31a_event_date'
            : '_plot31a_event_state';

        $value = 'reschedule' === $revision
            ? $new_date
            : 'cancelled';

        update_post_meta(
            $event_id,
            $key,
            $value
        );

        $changed = true;

        if ( 'reschedule' === $revision && $destination_id !== $old_destination_id ) {
            update_post_meta( $event_id, '_plot31a_event_to_id', $destination_id );
            if ( absint( get_post_meta( $event_id, '_plot31a_event_to_id', true ) ) !== $destination_id ) {
                throw new RuntimeException( 'The new growing location could not be saved.' );
            }
        }

        if ( $value !== get_post_meta(
            $event_id,
            $key,
            true
        ) ) {

            throw new RuntimeException(
                'The revised plan could not be saved.'
            );
        }

        /*
         * Release a cancelled whole-transplant plan
         * from the source location.
         */
        if (
            'cancel' === $revision &&
            $whole_transplant
        ) {

            $source_link_removed = true;

            delete_post_meta(
                $source_id,
                '_plot31a_assignment_end_event_id',
                $event_id
            );

            delete_post_meta(
                $source_id,
                '_plot31a_assignment_auto_end_event_id',
                $event_id
            );

            if (
                absint(
                    get_post_meta(
                        $source_id,
                        '_plot31a_assignment_end_event_id',
                        true
                    )
                ) ||
                absint(
                    get_post_meta(
                        $source_id,
                        '_plot31a_assignment_auto_end_event_id',
                        true
                    )
                )
            ) {

                throw new RuntimeException(
                    'The planned source ending could not be removed.'
                );
            }
        }

        /*
         * Verify the updated relationships.
         */
        $updated = plot31a_assignment_get_details(
            $assignment_id
        );

        $expected_status =
            'cancel' === $revision
                ? 'cancelled'
                : 'planned';

        if (
            is_wp_error( $updated ) ||
            $updated['status'] !== $expected_status ||
            (int) $updated['location_id'] !== $destination_id
        ) {

            throw new RuntimeException(
                'The revised assignment failed validation.'
            );
        }

        if ( $source_id ) {

            $updated_source =
                plot31a_assignment_get_details(
                    $source_id
                );

            if (
                is_wp_error( $updated_source ) ||
                $updated_source['status'] !==
                    $source['status']
            ) {

                throw new RuntimeException(
                    'The revised source assignment failed validation.'
                );
            }
        }

    } catch ( Throwable $exception ) {

        $error =
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'An unexpected plan revision error occurred.';

        if ( $changed ) {

            if ( $destination_id !== $old_destination_id ) {
                update_post_meta( $event_id, '_plot31a_event_to_id', $old_destination_id );
            }

            update_post_meta(
                $event_id,
                '_plot31a_event_date',
                $old_date
            );

            update_post_meta(
                $event_id,
                '_plot31a_event_state',
                'planned'
            );
        }

        if ( $source_link_removed ) {

            update_post_meta(
                $source_id,
                '_plot31a_assignment_end_event_id',
                $event_id
            );

            update_post_meta(
                $source_id,
                '_plot31a_assignment_auto_end_event_id',
                $event_id
            );
        }

        if ( $changed && (
            absint( get_post_meta( $event_id, '_plot31a_event_to_id', true ) ) !== $old_destination_id ||
            $old_date !== get_post_meta(
                $event_id,
                '_plot31a_event_date',
                true
            ) ||
            'planned' !== get_post_meta(
                $event_id,
                '_plot31a_event_state',
                true
            )
        ) ) {

            $error .=
                ' Automatic restoration was incomplete. ' .
                'Review the relevant growing records.';
        }

    } finally {

        delete_option( $lock );
    }

    if ( '' !== $error ) {

        wp_die(
            esc_html( $error ),
            'Plan not revised',
            array( 'back_link' => true )
        );
    }

    wp_safe_redirect(
        plot31a_feature_overview_url(
            $destination_id
        )
    );

    exit;
}
/**
 * Generate a record clearance link.
 */
function plot31a_record_clearance_url(
    $assignment_id
) {

    return add_query_arg(
        array(
            'page' => 'plot31a-planting',
            'record_clearance' => absint(
                $assignment_id
            ),
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Display the actual growing clearance form.
 */
function plot31a_render_record_clearance(
    $assignment_id
) {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $assignment = plot31a_get_clearance_assignment(
        $assignment_id
    );

    if (
        is_wp_error( $assignment ) ||
        'active' !== $assignment['status']
    ) {

        wp_die(
            'Select an active growing assignment.',
            'Clearance unavailable',
            array( 'back_link' => true )
        );
    }

    ?>

    <div class="wrap">

        <h1>Plot31a - Record clearance</h1>

        <div style="
            max-width:650px;
            background:#fff;
            padding:25px;
            border:1px solid #ddd;
            border-top:4px solid #88ad72;
            border-radius:6px;
        ">

            <h2>

                <?php echo esc_html(
                    plot31a_growing_crop_label( $assignment['batch_id'] )
                ); ?>

            </h2>

            <p>

                <strong>Location:</strong>

                <?php echo esc_html(
                    get_the_title(
                        $assignment['location_id']
                    )
                ); ?>

            </p>

            <form method="post" enctype="multipart/form-data"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden"
                       name="action"
                       value="plot31a_save_clearance_event">

                <input type="hidden"
                       name="assignment_id"
                       value="<?php echo esc_attr(
                           $assignment_id
                       ); ?>">

                <?php wp_nonce_field(
                    'plot31a_record_clearance_' .
                    $assignment_id
                ); ?>

                <p>

                    <label for="clearance_date">

                        <strong>Clearance date</strong>

                    </label>

                </p>

                <input type="text"
                       name="clearance_date"
                       id="clearance_date"
                       value="<?php echo esc_attr(
                           wp_date( 'd/m/Y' )
                       ); ?>">

                <p class="description">
                    DD/MM/YYYY, MM/YYYY or YYYY.
                </p>

                <p>

                    <label for="clearance_notes">

                        <strong>Reason or notes</strong>

                    </label>

                </p>

                <textarea
                    id="clearance_notes"
                    name="clearance_notes"
                    rows="4"
                    class="large-text"></textarea>
                <?php plot31a_diary_fields( 0, false ); ?>

                <p>

                    <label>

                        <input type="checkbox"
                               name="confirm_clearance"
                               value="1"
                               required>

                        All remaining plants belonging
                        to this assignment have been removed.

                    </label>

                </p>

                <p class="description">
                    This completes only the selected
                    growing assignment, not other crops
                    occupying the same bed.
                </p>

                <p>

                    <button class="button button-primary"
                            type="submit">

                        Confirm clearance

                    </button>

                    <a class="button"
                       href="<?php echo esc_url(
                           plot31a_feature_overview_url(
                               $assignment['location_id']
                           )
                       ); ?>">

                        Cancel

                    </a>

                </p>

            </form>

        </div>

    </div>

    <?php
}

/**
 * Record actual clearance.
 */
add_action(
    'admin_post_plot31a_save_clearance_event',
    'plot31a_save_clearance_event'
);

function plot31a_save_clearance_event() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    $assignment_id = isset(
        $_POST['assignment_id']
    ) && is_string(
        $_POST['assignment_id']
    )
        ? absint( $_POST['assignment_id'] )
        : 0;

    check_admin_referer(
        'plot31a_record_clearance_' .
        $assignment_id
    );

    if (
        '1' !== ( $_POST['confirm_clearance'] ?? '' )
    ) {

        wp_die(
            'Confirm that all remaining plants have been removed.'
        );
    }

    if (
        ! isset( $_POST['clearance_date'] ) ||
        ! is_string( $_POST['clearance_date'] ) ||
        ! isset( $_POST['clearance_notes'] ) ||
        ! is_string( $_POST['clearance_notes'] )
    ) {
        wp_die( 'Invalid clearance information.' );
    }

    $date = plot31a_event_date_to_storage(
        sanitize_text_field(
            wp_unslash(
                $_POST['clearance_date']
            )
        )
    );

    $notes = sanitize_textarea_field(
        wp_unslash(
            $_POST['clearance_notes']
        )
    );

    if (
        false === $date ||
        ! plot31a_event_valid_date( $date ) ||
        (
            '' !== $date &&
            strcmp(
                $date,
                substr(
                    wp_date( 'Y-m-d' ),
                    0,
                    strlen( $date )
                )
            ) > 0
        )
    ) {

        wp_die(
            'Enter a valid clearance date that is not in the future.',
            'Invalid date',
            array( 'back_link' => true )
        );
    }

    /*
     * Prevent simultaneous movements or clearance.
     */
    $lock = 'plot31a_transplant_lock_' .
        $assignment_id;

    if ( ! add_option(
        $lock,
        time(),
        '',
        false
    ) ) {

        wp_die(
            'The assignment is already being processed.'
        );
    }

    $event_id = 0;
    $error = '';

    try {

        $assignment =
            plot31a_get_clearance_assignment(
                $assignment_id
            );

        if (
            is_wp_error( $assignment ) ||
            'active' !== $assignment['status']
        ) {

            throw new RuntimeException(
                'The selected growing assignment is no longer active.'
            );
        }

        if ( ! empty( $assignment['end_event_id'] ) ) {

            throw new RuntimeException(
                'This assignment already has an ending event. ' .
                'Review the existing ending plan before recording clearance.'
            );
        }

        /*
         * Protect dependent planned growing activities.
         */
        $dependent_events = get_posts( array(
            'post_type' => 'plot31a_event',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' =>
                '_plot31a_event_source_assignment_id',
            'meta_value' => $assignment_id,
        ) );

        foreach ( $dependent_events as $dependent_id ) {

            if ( 'planned' === get_post_meta(
                $dependent_id,
                '_plot31a_event_state',
                true
            ) ) {

                throw new RuntimeException(
                    'Review planned activities using these plants ' .
                    'before clearing the assignment.'
                );
            }
        }

        if ( plot31a_plan_date_before(
            $date,
            $assignment['start_date']
        ) ) {

            throw new RuntimeException(
                'Clearance cannot precede planting.'
            );
        }

        /*
         * Create a new clearance event.
         */
        $result = wp_insert_post(
            wp_slash( array(
                'post_type' => 'plot31a_event',
                'post_status' => 'draft',
                'post_title' =>
                    'Cleared — ' .
                    plot31a_growing_crop_label( $assignment['batch_id'] ) .
                    ' — ' .
                    get_the_title(
                        $assignment['location_id']
                    ),
                'post_content' => $notes,
                'meta_input' => array(

                    '_plot31a_event_batch_id' =>
                        $assignment['batch_id'],

                    '_plot31a_event_type' =>
                        'cleared',

                    '_plot31a_event_state' =>
                        'actual',

                    '_plot31a_event_date' =>
                        $date,

                    '_plot31a_event_quantity' =>
                        '',

                    '_plot31a_event_unit' =>
                        '',

                    '_plot31a_event_from_id' =>
                        $assignment['location_id'],

                    '_plot31a_event_to_id' => 0,

                    '_plot31a_event_source_assignment_id' =>
                        $assignment_id,

                    '_plot31a_event_source_scope' =>
                        'whole',
                ),
            ) ),
            true
        );

        if ( is_wp_error( $result ) || ! $result ) {

            throw new RuntimeException(
                'The clearance event could not be created.'
            );
        }

        $event_id = (int) $result;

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
                'The clearance event could not be published.'
            );
        }

        plot31a_end_assignment_for_saved_event(
            $event_id
        );

        $updated =
            plot31a_assignment_get_details(
                $assignment_id
            );

        if (
            is_wp_error( $updated ) ||
            'completed' !== $updated['status'] ||
            (int) $updated['end_event_id'] !==
                $event_id
        ) {

            throw new RuntimeException(
                'The growing assignment could not be completed.'
            );
        }

        $diary_saved = plot31a_diary_save_fields( $event_id, $notes );
        if ( is_wp_error( $diary_saved ) ) throw new RuntimeException( $diary_saved->get_error_message() );

    } catch ( Throwable $exception ) {

        $error =
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'An unexpected clearance error occurred.';

        if ( $event_id && get_post( $event_id ) ) {

            if ( ! wp_delete_post(
                $event_id,
                true
            ) ) {

                $error .=
                    ' Automatic cleanup was incomplete. ' .
                    'Review the growing records.';
            }
        }

    } finally {

        delete_option( $lock );
    }

    if ( '' !== $error ) {

        wp_die(
            esc_html( $error ),
            'Clearance not saved',
            array( 'back_link' => true )
        );
    }

    wp_safe_redirect(
        plot31a_feature_overview_url(
            $assignment['location_id']
        )
    );

    exit;
}

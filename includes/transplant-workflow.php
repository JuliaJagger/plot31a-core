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

    $sources = plot31a_transplant_sources();

    $locations = plot31a_event_locations();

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
                  method="post"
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

                <table class="form-table">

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
                                        <?php selected(
                                            $source_id,
                                            $source['assignment_id']
                                        ); ?>>

                                        <?php echo esc_html(
                                            get_the_title(
                                                $source['batch_id']
                                            ) .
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
                                    ?>">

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

                <button type="submit"
                        class="button button-primary"
                        disabled>

                    Save transplanting

                </button>

                <p class="description">
                    Saving will be enabled in the
                    next development step.
                </p>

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

                    const available =
                        !option.value ||
                        option.value !== location;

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
                        option.dataset.status === 'active' ||
                        (
                            state === 'planned' &&
                            option.dataset.status === 'planned'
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
            function (event) {
                event.preventDefault();
            }
        );

    })();
    </script>

    <?php
}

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
                        class="button button-primary"
                        disabled>

                    Save planting

                </button>

                <p class="description">
                    The saving functionality will be
                    enabled in the next development step.
                </p>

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
            function (event) {
                event.preventDefault();
            }
        );

    })();
    </script>

    <?php
}

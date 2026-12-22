<?php
/**
 * Plot31a - Harvest Information.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Available harvested produce quantity units.
 */
function plot31a_harvest_units() {

    return array(
        ''       => 'Not specified',
        'items'  => 'Individual items',
        'heads'  => 'Heads',
        'bulbs'  => 'Bulbs',
        'roots'  => 'Roots',
        'pods'   => 'Pods',
        'bunches'=> 'Bunches',
        'cobs'   => 'Cobs',
        'stems'  => 'Stems',
        'other'  => 'Other',
    );
}

/**
 * Register the Harvest Information box.
 */
add_action(
    'add_meta_boxes_plot31a_event',
    'plot31a_add_harvest_box'
);

function plot31a_add_harvest_box() {

    add_meta_box(
        'plot31a_harvest_information',
        'Harvest Information',
        'plot31a_render_harvest_box',
        'plot31a_event',
        'normal',
        'default'
    );
}

/**
 * Render harvest measurement fields.
 */
function plot31a_render_harvest_box( $post ) {

    wp_nonce_field(
        'plot31a_save_harvest',
        'plot31a_harvest_nonce'
    );

    $weight_grams = get_post_meta(
        $post->ID,
        '_plot31a_harvest_weight_g',
        true
    );

    $weight_kg = '' !== $weight_grams
        ? number_format(
            (float) $weight_grams / 1000,
            3,
            '.',
            ''
        )
        : '';

    $quantity = get_post_meta(
        $post->ID,
        '_plot31a_harvest_quantity',
        true
    );

    $unit = get_post_meta(
        $post->ID,
        '_plot31a_harvest_unit',
        true
    );

    $unknown = get_post_meta(
        $post->ID,
        '_plot31a_harvest_measurements_unknown',
        true
    );

    ?>

    <p>
        <label for="plot31a_harvest_weight_kg">
            <strong>Harvest weight (kg)</strong>
        </label>
    </p>

    <input type="number"
           id="plot31a_harvest_weight_kg"
           name="plot31a_harvest[weight_kg]"
           min="0.001"
           max="999999.999"
           step="0.001"
           value="<?php echo esc_attr( $weight_kg ); ?>">

    <p class="description">
        For example, enter 0.250 for 250 grams
        or 1.500 for 1.5 kilograms.
        Leave blank if not recorded.
    </p>

    <p>
        <label for="plot31a_harvest_quantity">
            <strong>Produce quantity</strong>
        </label>
    </p>

    <input type="number"
           id="plot31a_harvest_quantity"
           name="plot31a_harvest[quantity]"
           min="1"
           max="999999999"
           step="1"
           value="<?php echo esc_attr( $quantity ); ?>">

    <p>
        <label for="plot31a_harvest_unit">
            <strong>Quantity unit</strong>
        </label>
    </p>

    <select id="plot31a_harvest_unit"
            name="plot31a_harvest[unit]">

        <?php foreach (
            plot31a_harvest_units() as $key => $label
        ) : ?>

            <option
                value="<?php echo esc_attr( $key ); ?>"
                <?php selected( $unit, $key ); ?>>

                <?php echo esc_html( $label ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <hr>

    <p>

        <label>

            <input type="checkbox"
                   name="plot31a_harvest[measurements_unknown]"
                   value="1"
                   <?php checked( $unknown, '1' ); ?>>

            Harvest measurements were not recorded.

        </label>

    </p>

    <p class="description">
        Use this option for historical harvests where
        neither the weight nor quantity is known.
    </p>

    <script>
    (function () {

        const box = document.getElementById(
            'plot31a_harvest_information'
        );

        const type = document.getElementById(
            'plot31a_event_type'
        );

        if (!box || !type) {
            return;
        }

        function refreshHarvestFields() {
        
            const isHarvest = type.value === 'harvested';
        
            box.hidden = !isHarvest;
        
            box.querySelectorAll(
                'input, select'
            ).forEach(function (field) {
        
                field.disabled = !isHarvest;
            });
        
            const quantityFields = document.getElementById(
                'plot31a_event_quantity_fields'
            );
        
            if (quantityFields) {
        
                quantityFields.hidden = isHarvest;
        
                quantityFields.querySelectorAll(
                    'input, select'
                ).forEach(function (field) {
        
                    field.disabled = isHarvest;
                });
            }
        }

        type.addEventListener(
            'change',
            refreshHarvestFields
        );

        refreshHarvestFields();

    })();
    </script>

    <?php
}

/**
 * Validate submitted harvest measurements.
 */
function plot31a_harvest_submitted_measurements( $state ) {

    if (
        ! isset( $_POST['plot31a_harvest_nonce'] ) ||
        ! is_string( $_POST['plot31a_harvest_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_harvest_nonce']
                )
            ),
            'plot31a_save_harvest'
        )
    ) {

        return new WP_Error(
            'invalid_harvest_nonce',
            'Harvest measurement validation failed.'
        );
    }

    $raw = wp_unslash(
        $_POST['plot31a_harvest'] ?? array()
    );

    if ( ! is_array( $raw ) ) {

        return new WP_Error(
            'invalid_harvest_data',
            'Invalid harvest information.'
        );
    }

    $weight = $raw['weight_kg'] ?? '';
    $quantity = $raw['quantity'] ?? '';
    $unit = $raw['unit'] ?? '';
    $unknown = $raw['measurements_unknown'] ?? '0';

    foreach (
        array( $weight, $quantity, $unit, $unknown )
        as $value
    ) {

        if ( ! is_string( $value ) ) {

            return new WP_Error(
                'invalid_harvest_field',
                'Invalid harvest measurement.'
            );
        }
    }

    $weight = trim( $weight );
    $quantity = trim( $quantity );

    $grams = '';

    /*
     * Validate kilograms and convert to whole grams.
     */
    if ( '' !== $weight ) {

        if ( ! preg_match(
            '/^\d{1,6}(?:\.\d{1,3})?$/D',
            $weight
        ) ) {

            return new WP_Error(
                'invalid_harvest_weight',
                'Enter a valid weight with up to three decimal places.'
            );
        }

        $parts = explode( '.', $weight, 2 );

        $grams =
            (int) $parts[0] * 1000 +
            (int) str_pad(
                $parts[1] ?? '',
                3,
                '0'
            );

        if ( $grams <= 0 ) {

            return new WP_Error(
                'zero_harvest_weight',
                'Harvest weight must be greater than zero.'
            );
        }
    }

    /*
     * Validate produce quantity.
     */
    if ( '' !== $quantity ) {

        if (
            strlen( $quantity ) > 9 ||
            ! ctype_digit( $quantity ) ||
            (int) $quantity <= 0 ||
            '' === $unit ||
            ! array_key_exists(
                $unit,
                plot31a_harvest_units()
            )
        ) {

            return new WP_Error(
                'invalid_harvest_quantity',
                'Enter a positive whole quantity and select its unit.'
            );
        }

        $quantity = (int) $quantity;

    } else {

        $unit = '';
    }

    /*
     * Validate the unknown measurements option.
     */
    if ( ! in_array(
        $unknown,
        array( '0', '1' ),
        true
    ) ) {

        return new WP_Error(
            'invalid_unknown_measurements',
            'Invalid unknown measurements selection.'
        );
    }

    if (
        '1' === $unknown &&
        (
            '' !== $grams ||
            '' !== $quantity
        )
    ) {

        return new WP_Error(
            'conflicting_harvest_measurements',
            'Uncheck unknown measurements when recording a weight or quantity.'
        );
    }

    if (
        'actual' === $state &&
        '' === $grams &&
        '' === $quantity &&
        '1' !== $unknown
    ) {

        return new WP_Error(
            'missing_harvest_measurements',
            'Enter a harvest weight or quantity, or confirm that measurements are unknown.'
        );
    }

    return array(
        'weight_g' => $grams,
        'quantity' => $quantity,
        'unit' => $unit,
        'measurements_unknown' => $unknown,
    );
}

/**
 * Save validated harvest measurements.
 *
 * Runs after the main event and source assignment
 * details have been saved.
 */
add_action(
    'save_post_plot31a_event',
    'plot31a_save_harvest_measurements',
    45
);

function plot31a_save_harvest_measurements( $event_id ) {

    if (
        ! plot31a_event_valid_submission() ||
        wp_is_post_autosave( $event_id ) ||
        wp_is_post_revision( $event_id ) ||
        ! current_user_can( 'edit_post', $event_id )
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
        is_wp_error( $event ) ||
        $submitted !== $event ||
        'harvested' !== $event['type']
    ) {
        return;
    }

    $measurements =
        plot31a_harvest_submitted_measurements(
            $event['state']
        );

    if ( is_wp_error( $measurements ) ) {
        return;
    }

    foreach ( $measurements as $key => $value ) {

        update_post_meta(
            $event_id,
            '_plot31a_harvest_' . $key,
            $value
        );
    }
}

/**
 * Validate the submitted source assignment before
 * harvest event details are saved.
 */
function plot31a_harvest_validate_submitted_source(
    $event_id,
    $event
) {

    if (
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

        return new WP_Error(
            'invalid_harvest_source_nonce',
            'Harvest source validation failed.'
        );
    }

    $raw_source = $_POST['plot31a_event_source_id'] ?? '0';

    $raw_scope = $_POST['plot31a_event_source_scope']
        ?? 'unknown';

    if (
        ! is_string( $raw_source ) ||
        ! ctype_digit( $raw_source ) ||
        strlen( $raw_source ) > 10 ||
        ! is_string( $raw_scope )
    ) {

        return new WP_Error(
            'invalid_harvest_source',
            'Invalid source assignment.'
        );
    }

    $source_id = absint( $raw_source );

    $scope = sanitize_key(
        wp_unslash( $raw_scope )
    );

    if ( ! array_key_exists(
        $scope,
        plot31a_assignment_scope_options()
    ) ) {

        return new WP_Error(
            'invalid_harvest_scope',
            'Select a valid harvest scope.'
        );
    }

    if ( ! $source_id ) {

        if (
            'cancelled' === $event['state'] &&
            'unknown' === $scope
        ) {
            return true;
        }

        return new WP_Error(
            'missing_harvest_source',
            'Select the location assignment for this harvest.'
        );
    }

    if (
        'plot31a_assignment' !== get_post_type( $source_id ) ||
        'publish' !== get_post_status( $source_id )
    ) {

        return new WP_Error(
            'invalid_harvest_assignment',
            'Select a valid source assignment.'
        );
    }

    $start_id = absint(
        get_post_meta(
            $source_id,
            '_plot31a_assignment_start_event_id',
            true
        )
    );

    $start = plot31a_assignment_validate_start(
        $start_id,
        $source_id
    );

    if ( is_wp_error( $start ) ) {
        return $start;
    }

    /*
     * Confirm that the source belongs to this batch
     * and growing location.
     */
    if (
        $start['batch_id'] !== $event['batch_id'] ||
        $start['to_id'] !== $event['from_id']
    ) {

        return new WP_Error(
            'harvest_source_mismatch',
            'The source assignment does not match the batch and location.'
        );
    }

    $end_id = absint(
        get_post_meta(
            $source_id,
            '_plot31a_assignment_end_event_id',
            true
        )
    );

    /*
     * Preserve existing ending relationships.
     */
    if (
        'whole' === $scope &&
        'cancelled' !== $event['state'] &&
        $end_id &&
        $end_id !== $event_id
    ) {

        return new WP_Error(
            'existing_assignment_ending',
            'This assignment already has another ending event.'
        );
    }

    $details = array(
        'status' =>
            'cancelled' === $start['state']
                ? 'cancelled'
                : 'active',
        'end_event_id' => 0,
        'end_date' => '',
    );

    /*
     * Check any separate recorded ending event.
     *
     * Ignore this harvest's own ending relationship
     * while it is being edited.
     */
    if ( $end_id && $end_id !== $event_id ) {

        $end = plot31a_assignment_validate_end(
            $end_id,
            $start,
            $start_id
        );

        if ( is_wp_error( $end ) ) {
            return $end;
        }

        if ( $end ) {

            $details['end_event_id'] = $end_id;
            $details['end_date'] = $end['date'];
        }
    }

    return plot31a_validate_harvest_source(
        $event,
        $start,
        $details
    );
}

/**
 * Retrieve and validate stored harvest measurements.
 */
function plot31a_harvest_get_measurements( $event_id ) {

    $weight = get_post_meta(
        $event_id,
        '_plot31a_harvest_weight_g',
        true
    );

    $quantity = get_post_meta(
        $event_id,
        '_plot31a_harvest_quantity',
        true
    );

    $unit = get_post_meta(
        $event_id,
        '_plot31a_harvest_unit',
        true
    );

    $unknown = get_post_meta(
        $event_id,
        '_plot31a_harvest_measurements_unknown',
        true
    );

    foreach (
        array( $weight, $quantity, $unit, $unknown )
        as $value
    ) {

        if ( ! is_string( $value ) ) {

            return new WP_Error(
                'invalid_stored_harvest',
                'Invalid stored harvest measurement.'
            );
        }
    }

    if (
        '' !== $weight &&
        (
            ! ctype_digit( $weight ) ||
            strlen( $weight ) > 9 ||
            (int) $weight <= 0
        )
    ) {

        return new WP_Error(
            'invalid_stored_weight',
            'Invalid stored harvest weight.'
        );
    }

    if (
        '' !== $quantity &&
        (
            ! ctype_digit( $quantity ) ||
            strlen( $quantity ) > 9 ||
            (int) $quantity <= 0 ||
            '' === $unit ||
            ! array_key_exists(
                $unit,
                plot31a_harvest_units()
            )
        )
    ) {

        return new WP_Error(
            'invalid_stored_quantity',
            'Invalid stored harvest quantity.'
        );
    }

    if (
        '1' === $unknown &&
        (
            '' !== $weight ||
            '' !== $quantity
        )
    ) {

        return new WP_Error(
            'conflicting_stored_measurements',
            'Conflicting harvest measurements.'
        );
    }

    if (
        '' === $weight &&
        '' === $quantity &&
        '1' !== $unknown
    ) {

        return new WP_Error(
            'missing_stored_measurements',
            'Harvest measurements have not been recorded.'
        );
    }

    return array(
        'weight_g' => '' !== $weight
            ? (int) $weight
            : null,

        'quantity' => '' !== $quantity
            ? (int) $quantity
            : null,

        'unit' => '' !== $quantity
            ? $unit
            : '',

        'measurements_unknown' =>
            '1' === $unknown,
    );
}

/**
 * Retrieve a validated actual harvest record.
 */
function plot31a_harvest_get_record( $event_id ) {

    if (
        'plot31a_event' !== get_post_type( $event_id ) ||
        'publish' !== get_post_status( $event_id )
    ) {

        return new WP_Error(
            'invalid_harvest_event',
            'Invalid harvest event.'
        );
    }

    $event = plot31a_event_data( $event_id );

    if ( is_wp_error( $event ) ) {
        return $event;
    }

    if (
        'harvested' !== $event['type'] ||
        'actual' !== $event['state']
    ) {

        return new WP_Error(
            'not_actual_harvest',
            'This is not an actual harvest.'
        );
    }

    $source_id = absint(
        get_post_meta(
            $event_id,
            '_plot31a_event_source_assignment_id',
            true
        )
    );

    if (
        'plot31a_assignment' !== get_post_type(
            $source_id
        ) ||
        'publish' !== get_post_status(
            $source_id
        )
    ) {

        return new WP_Error(
            'invalid_harvest_source',
            'Harvest source assignment is unavailable.'
        );
    }

    $details = plot31a_assignment_get_details(
        $source_id
    );

    if ( is_wp_error( $details ) ) {
        return $details;
    }

    if (
        $details['batch_id'] !== $event['batch_id'] ||
        $details['location_id'] !== $event['from_id']
    ) {

        return new WP_Error(
            'harvest_source_mismatch',
            'Harvest source does not match the batch and location.'
        );
    }

    $start = plot31a_event_data(
        $details['start_event_id']
    );

    if ( is_wp_error( $start ) ) {
        return $start;
    }

    $validation = plot31a_validate_harvest_source(
        $event,
        $start,
        $details
    );

    if ( is_wp_error( $validation ) ) {
        return $validation;
    }

    $measurements = plot31a_harvest_get_measurements(
        $event_id
    );

    if ( is_wp_error( $measurements ) ) {
        return $measurements;
    }

    $batch_id = $event['batch_id'];

    return array_merge(
        $measurements,
        array(
            'event_id' => $event_id,
            'assignment_id' => $source_id,
            'batch_id' => $batch_id,
            'location_id' => $event['from_id'],
            'date' => $event['date'],

            'crop_id' => absint(
                get_post_meta(
                    $batch_id,
                    '_plot31a_batch_crop_id',
                    true
                )
            ),

            'variety_id' => absint(
                get_post_meta(
                    $batch_id,
                    '_plot31a_batch_variety_id',
                    true
                )
            ),

            'season' => get_post_meta(
                $batch_id,
                '_plot31a_batch_season',
                true
            ),
        )
    );
}

/**
 * Retrieve actual harvest records for reporting.
 */
function plot31a_harvest_get_records() {

    $events = get_posts( array(
        'post_type' => 'plot31a_event',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',

        'meta_query' => array(
            'relation' => 'AND',
            array(
                'key' => '_plot31a_event_type',
                'value' => 'harvested',
            ),
            array(
                'key' => '_plot31a_event_state',
                'value' => 'actual',
            ),
        ),
    ) );

    $records = array();
    $review = array();

    foreach ( $events as $event_id ) {

        $record = plot31a_harvest_get_record(
            $event_id
        );

        if ( is_wp_error( $record ) ) {

            $review[] = array(
                'event_id' => $event_id,
                'message' =>
                    $record->get_error_message(),
            );

            continue;
        }

        $records[] = $record;
    }

    return array(
        'records' => $records,
        'review' => $review,
    );
}
/**
 * Register the Harvests reporting page.
 */
add_action(
    'admin_menu',
    'plot31a_register_harvest_report_menu',
    20
);

function plot31a_register_harvest_report_menu() {

    add_submenu_page(
        'plot31a-dashboard',
        'Harvests',
        'Harvests',
        'manage_options',
        'plot31a-harvests',
        'plot31a_render_harvest_report'
    );
}

/**
 * Render the Harvests reporting page.
 */
function plot31a_render_harvest_report() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $data = plot31a_harvest_get_records();

    $records = $data['records'];
    $review = $data['review'];

    /**
     * Build available report filters.
     */
    $filter_options = array(
        'season'     => array(),
        'calendar_year' => array(),
        'crop_id'    => array(),
        'variety_id' => array(),
        'location_id'=> array(),
    );

foreach ( $records as $index => $record ) {

    $calendar_year = 'unknown';

    if ( preg_match(
        '/^(\d{4})(?:-\d{2}(?:-\d{2})?)?$/',
        (string) $record['date'],
        $matches
    ) ) {

        $calendar_year = $matches[1];
    }

    $records[ $index ]['calendar_year'] = $calendar_year;

    $filter_options['calendar_year'][ $calendar_year ] =
        'unknown' === $calendar_year
            ? 'Unknown harvest year'
            : $calendar_year;

    if ( '' !== (string) $record['season'] ) {

            $filter_options['season'][ $record['season'] ] =
                $record['season'];
        }

        foreach ( array(
            'crop_id',
            'variety_id',
            'location_id'
        ) as $key ) {

            if ( ! empty( $record[ $key ] ) ) {

                $filter_options[ $key ][ $record[ $key ] ] =
                    get_the_title( $record[ $key ] );
            }
        }
    }

    krsort( $filter_options['season'], SORT_NUMERIC );
    krsort( $filter_options['calendar_year'], SORT_NUMERIC );

    foreach ( array(
        'crop_id',
        'variety_id',
        'location_id'
    ) as $key ) {

        natcasesort( $filter_options[ $key ] );
    }

    /**
     * Validate selected filters.
     */
    $filters = array();

    foreach ( $filter_options as $key => $options ) {

        $parameter = 'harvest_' . $key;

        $value = isset( $_GET[ $parameter ] ) &&
                 is_string( $_GET[ $parameter ] )
            ? sanitize_text_field(
                wp_unslash( $_GET[ $parameter ] )
              )
            : '';

        $filters[ $key ] =
            array_key_exists( $value, $options )
                ? $value
                : '';
    }

    /**
     * Apply filters before calculating totals.
     */
    $records = array_values(
        array_filter(
            $records,
            function ( $record ) use ( $filters ) {

                foreach ( $filters as $key => $value ) {

                    if (
                        '' !== $value &&
                        (string) $record[ $key ] !== $value
                    ) {
                        return false;
                    }
                }

                return true;
            }
        )
    );
    
    $total_grams = 0;
    $weighed = 0;
    $crops = array();

    foreach ( $records as $record ) {

        if ( null !== $record['weight_g'] ) {

            $total_grams += $record['weight_g'];
            $weighed++;
        }

        if ( $record['crop_id'] ) {
            $crops[ $record['crop_id'] ] = true;
        }
    }

    usort(
        $records,
        function ( $a, $b ) {
            return strcmp( $b['date'], $a['date'] );
        }
    );

    $units = plot31a_harvest_units();

    ?>

    <div class="wrap">

        <h1>Plot31a - Harvests</h1>

        <p>
            Recorded harvests from across the plot.
            Only actual, validated harvest events
            are included in these totals.
        </p>
        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>"
              style="display:flex; flex-wrap:wrap;
                     align-items:flex-end;
                     gap:12px; margin:20px 0;">

            <input type="hidden"
                   name="page"
                   value="plot31a-harvests">

            <?php

            $filter_labels = array(
                'season'      => 'Growing season',
                'calendar_year' => 'Harvest calendar year',
                'crop_id'     => 'Crop',
                'variety_id'  => 'Variety',
                'location_id' => 'Growing location',
            );

            foreach ( $filter_labels as $key => $label ) :

                ?>

                <div>

                    <label for="<?php echo esc_attr(
                        'harvest_' . $key
                    ); ?>">

                        <strong>
                            <?php echo esc_html( $label ); ?>
                        </strong>

                    </label>

                    <br>

                    <select
                        id="<?php echo esc_attr(
                            'harvest_' . $key
                        ); ?>"
                        name="<?php echo esc_attr(
                            'harvest_' . $key
                        ); ?>">

                        <option value="">All</option>

                        <?php foreach (
                            $filter_options[ $key ] as
                            $value => $option_label
                        ) : ?>

                            <option
                                value="<?php echo esc_attr(
                                    $value
                                ); ?>"
                                <?php selected(
                                    $filters[ $key ],
                                    (string) $value
                                ); ?>>

                                <?php echo esc_html(
                                    $option_label
                                ); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php endforeach; ?>

            <button type="submit"
                    class="button button-primary">
                Apply filters
            </button>

            <a class="button"
               href="<?php echo esc_url(
                   admin_url(
                       'admin.php?page=plot31a-harvests'
                   )
               ); ?>">
                Reset filters
            </a>

        </form>

        <p>
            Showing
            <?php echo esc_html( count( $records ) ); ?>
            validated harvest records.
        </p>
        <div style="display:flex; flex-wrap:wrap;
                    gap:16px; margin:20px 0;">

            <div style="background:#fff;
                        border:1px solid #ddd;
                        padding:18px; min-width:180px;">

                <h3>Recorded weight</h3>

                <p style="font-size:26px; font-weight:bold;">

                    <?php echo esc_html(
                        $weighed
                            ? number_format_i18n(
                                $total_grams / 1000, 3
                              ) . ' kg'
                            : 'Not recorded'
                    ); ?>

                </p>

                <p>
                    <?php echo esc_html( $weighed ); ?>
                    of
                    <?php echo esc_html( count( $records ) ); ?>
                    harvests weighed
                </p>

            </div>

            <div style="background:#fff;
                        border:1px solid #ddd;
                        padding:18px; min-width:180px;">

                <h3>Harvest events</h3>

                <p style="font-size:26px; font-weight:bold;">
                    <?php echo esc_html( count( $records ) ); ?>
                </p>

            </div>

            <div style="background:#fff;
                        border:1px solid #ddd;
                        padding:18px; min-width:180px;">

                <h3>Crops harvested</h3>

                <p style="font-size:26px; font-weight:bold;">
                    <?php echo esc_html( count( $crops ) ); ?>
                </p>

            </div>

        </div>
    
        <?php plot31a_render_crop_harvest_summary( $records ); ?>
    
        <h2>Harvest records</h2>

        <?php if ( empty( $records ) ) : ?>

            <p>No validated harvests recorded yet.</p>

        <?php else : ?>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data widefat striped">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Crop / variety</th>
                            <th>Season</th>
                            <th>Location</th>
                            <th>Weight</th>
                            <th>Quantity</th>
                            <th>Record</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ( $records as $record ) : ?>

                        <tr>

                            <td>
                                <?php echo esc_html(
                                    plot31a_event_display_date(
                                        $record['date']
                                    ) ?: 'Unknown'
                                ); ?>
                            </td>

                            <td>

<strong>

    <?php if (
        'plot31a_crop' === get_post_type( $record['crop_id'] ) &&
        'publish' === get_post_status( $record['crop_id'] )
    ) : ?>

        <a href="<?php echo esc_url(
            plot31a_crop_overview_url(
                $record['crop_id'],
                $record['season']
            )
        ); ?>">

            <?php echo esc_html(
                get_the_title( $record['crop_id'] )
            ); ?>

        </a>

    <?php else : ?>

        <?php echo esc_html(
            get_the_title( $record['crop_id'] )
        ); ?>

    <?php endif; ?>

</strong>

                                <?php if ( $record['variety_id'] ) : ?>

                                    <br>

                                    <?php echo esc_html(
                                        get_the_title(
                                            $record['variety_id']
                                        )
                                    ); ?>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?php echo esc_html(
                                    $record['season']
                                ); ?>
                            </td>

                            <td>
                                <?php echo esc_html(
                                    get_the_title(
                                        $record['location_id']
                                    )
                                ); ?>
                            </td>

                            <td>
                                <?php echo esc_html(
                                    null !== $record['weight_g']
                                        ? number_format_i18n(
                                            $record['weight_g'] / 1000,
                                            3
                                          ) . ' kg'
                                        : 'Not recorded'
                                ); ?>
                            </td>

                            <td>
                                <?php echo esc_html(
                                    null !== $record['quantity']
                                        ? trim(
                                            $record['quantity'] . ' ' .
                                            ( $units[ $record['unit'] ] ?? '' )
                                          )
                                        : 'Not recorded'
                                ); ?>
                            </td>

                            <td>
                                <a href="<?php echo esc_url(
                                    get_edit_post_link(
                                        $record['event_id']
                                    )
                                ); ?>">View event</a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php if ( ! empty( $review ) ) : ?>

            <h2>Harvests requiring review</h2>

            <p>
                These records have been excluded from
                the harvest totals until corrected.
            </p>

            <ul>

                <?php foreach ( $review as $item ) : ?>

                    <li>

                        <a href="<?php echo esc_url(
                            get_edit_post_link(
                                $item['event_id']
                            )
                        ); ?>">

                            <?php echo esc_html(
                                get_the_title(
                                    $item['event_id']
                                )
                            ); ?>

                        </a>

                        —

                        <?php echo esc_html(
                            $item['message']
                        ); ?>

                    </li>

                <?php endforeach; ?>

            </ul>

        <?php endif; ?>

    </div>

    <?php
}
/**
 * Aggregate validated harvest records by crop.
 */
function plot31a_harvest_summarise_by_crop( $records ) {

    $summary = array();

    foreach ( $records as $record ) {

        $crop_id = absint( $record['crop_id'] );

        if ( ! isset( $summary[ $crop_id ] ) ) {

            $summary[ $crop_id ] = array(
                'crop_id'    => $crop_id,
                'crop_name'  => $crop_id
                    ? get_the_title( $crop_id )
                    : 'Unknown crop',
                'harvests'   => 0,
                'weight_g'   => 0,
                'weighed'    => 0,
                'quantities' => array(),
                'unknown'    => 0,
            );
        }

        $summary[ $crop_id ]['harvests']++;

        if ( null !== $record['weight_g'] ) {

            $summary[ $crop_id ]['weight_g'] +=
                $record['weight_g'];

            $summary[ $crop_id ]['weighed']++;
        }

        if ( null !== $record['quantity'] ) {

            $unit = $record['unit'];

            if ( ! isset(
                $summary[ $crop_id ]['quantities'][ $unit ]
            ) ) {

                $summary[ $crop_id ]['quantities'][ $unit ] = 0;
            }

            $summary[ $crop_id ]['quantities'][ $unit ] +=
                $record['quantity'];
        }

        if ( $record['measurements_unknown'] ) {
            $summary[ $crop_id ]['unknown']++;
        }
    }

    uasort(
        $summary,
        function ( $a, $b ) {

            return strnatcasecmp(
                $a['crop_name'],
                $b['crop_name']
            );
        }
    );

    return $summary;
}

/**
 * Display crop-level harvest statistics.
 */
function plot31a_render_crop_harvest_summary( $records ) {

    $summary = plot31a_harvest_summarise_by_crop(
        $records
    );

    $units = plot31a_harvest_units();

    ?>

    <h2>Harvest summary by crop</h2>

    <?php if ( empty( $summary ) ) : ?>

        <p>No harvests match the selected filters.</p>

        <?php return; ?>

    <?php endif; ?>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>
                <tr>
                    <th scope="col">Crop</th>
                    <th scope="col">Harvest events</th>
                    <th scope="col">Recorded weight</th>
                    <th scope="col">Recorded quantity</th>
                    <th scope="col">Weighed harvests</th>
                    <th scope="col">Unmeasured harvests</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ( $summary as $item ) : ?>

                    <tr>

                        <td>
                            <strong>
                                <?php echo esc_html(
                                    $item['crop_name']
                                ); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo esc_html(
                                $item['harvests']
                            ); ?>
                        </td>

                        <td>
                            <?php echo esc_html(
                                $item['weighed']
                                    ? number_format_i18n(
                                        $item['weight_g'] / 1000,
                                        3
                                      ) . ' kg'
                                    : 'Not recorded'
                            ); ?>
                        </td>

                        <td>

                            <?php if (
                                empty( $item['quantities'] )
                            ) : ?>

                                Not recorded

                            <?php else : ?>

                                <?php foreach (
                                    $item['quantities'] as
                                    $unit => $quantity
                                ) : ?>

                                    <div>
                                        <?php echo esc_html(
                                            number_format_i18n(
                                                $quantity
                                            ) . ' ' .
                                            ( $units[ $unit ]
                                                ?? 'Unspecified unit'
                                            )
                                        ); ?>
                                    </div>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?php echo esc_html(
                                $item['weighed'] . ' of ' .
                                $item['harvests']
                            ); ?>
                        </td>

                        <td>
                            <?php echo esc_html(
                                $item['unknown']
                            ); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}
/**
 * Render harvest statistics for a growing location.
 */
function plot31a_render_feature_harvest_summary( $feature_id ) {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $feature_id = absint( $feature_id );

    if ( 'plot31a_feature' !== get_post_type( $feature_id ) ) {
        return;
    }

    $feature_type = get_post_meta(
        $feature_id,
        '_plot31a_feature_type',
        true
    );

    $growing_types = array(
        'raised_bed',
        'ground_bed',
        'polytunnel',
        'greenhouse',
        'container',
        'home',
        'other',
    );

    if ( ! in_array(
        $feature_type,
        $growing_types,
        true
    ) ) {
        return;
    }

    $data = plot31a_harvest_get_records();

    $records = array_values(
        array_filter(
            $data['records'],
            function ( $record ) use ( $feature_id ) {

                return absint(
                    $record['location_id']
                ) === $feature_id;
            }
        )
    );

    $summary = plot31a_harvest_summarise_by_crop(
        $records
    );

    $total_grams = 0;
    $weighed = 0;

    foreach ( $summary as $item ) {

        $total_grams += $item['weight_g'];
        $weighed += $item['weighed'];
    }

    ?>

    <h2>Harvests from this location</h2>

    <p>
        All-time harvest statistics for this growing location.
        Only validated actual harvests are included.
    </p>

    <?php if ( empty( $records ) ) : ?>

        <p>No validated harvests recorded for this location yet.</p>

        <?php return; ?>

    <?php endif; ?>

    <div style="display:flex; flex-wrap:wrap;
                gap:16px; margin:20px 0;">

        <div style="background:#fff;
                    border:1px solid #ddd;
                    padding:18px; min-width:160px;">

            <h3>Recorded weight</h3>

            <p style="font-size:26px; font-weight:bold;">

                <?php echo esc_html(
                    $weighed
                        ? number_format_i18n(
                            $total_grams / 1000,
                            3
                          ) . ' kg'
                        : 'Not recorded'
                ); ?>

            </p>

            <p>
                <?php echo esc_html( $weighed ); ?>
                of
                <?php echo esc_html( count( $records ) ); ?>
                harvests weighed
            </p>

        </div>

        <div style="background:#fff;
                    border:1px solid #ddd;
                    padding:18px; min-width:160px;">

            <h3>Harvest events</h3>

            <p style="font-size:26px; font-weight:bold;">

                <?php echo esc_html(
                    count( $records )
                ); ?>

            </p>

        </div>

        <div style="background:#fff;
                    border:1px solid #ddd;
                    padding:18px; min-width:160px;">

            <h3>Crops harvested</h3>

            <p style="font-size:26px; font-weight:bold;">

                <?php echo esc_html(
                    count( $summary )
                ); ?>

            </p>

        </div>

    </div>

    <?php plot31a_render_crop_harvest_summary( $records ); ?>

    <p>

        <a class="button"
           href="<?php echo esc_url(
               add_query_arg(
                   array(
                       'page' => 'plot31a-harvests',
                       'harvest_location_id' => $feature_id,
                   ),
                   admin_url( 'admin.php' )
               )
           ); ?>">

            View all harvests from this location

        </a>

    </p>

    <?php
}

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

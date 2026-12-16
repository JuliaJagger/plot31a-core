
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

            box.hidden = type.value !== 'harvested';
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

            box.hidden = type.value !== 'harvested';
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

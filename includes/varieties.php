<?php
/**
 * Plot31a - Crop Varieties.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Variety custom post type.
 */
add_action(
    'init',
    'plot31a_register_variety_type'
);

function plot31a_register_variety_type() {

    $labels = array(
        'name'               => 'Crop Varieties',
        'singular_name'      => 'Variety',
        'menu_name'          => 'Crop Varieties',
        'add_new'            => 'Add Variety',
        'add_new_item'       => 'Add New Variety',
        'edit_item'          => 'Edit Variety',
        'new_item'           => 'New Variety',
        'view_item'          => 'View Variety',
        'search_items'       => 'Search Varieties',
        'not_found'          => 'No varieties found.',
        'not_found_in_trash' => 'No varieties found in Trash.',
        'all_items'          => 'Crop Varieties',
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
        'plot31a_variety',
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
 * Check whether a parent crop is valid.
 */
function plot31a_variety_valid_crop( $crop_id ) {

    return $crop_id > 0 &&
        'plot31a_crop' === get_post_type( $crop_id ) &&
        'publish' === get_post_status( $crop_id );
}

/**
 * Retrieve the available crops.
 */
function plot31a_variety_available_crops() {

    return get_posts( array(
        'post_type'      => 'plot31a_crop',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );
}

/**
 * Define the variety identification fields.
 */
function plot31a_variety_fields() {

    return array(

        'variety_type' => array(
            'label' => 'Variety type',
            'type'  => 'text',
        ),

        'seed_type' => array(
            'label' => 'Seed type',
            'type'  => 'select',
            'options' => array(
                ''               => 'Not specified',
                'open_pollinated' => 'Open-pollinated',
                'f1_hybrid'       => 'F1 hybrid',
                'not_applicable'  => 'Not applicable',
                'other'           => 'Other',
            ),
        ),

        'growing_notes' => array(
            'label' => 'Plot31a growing notes',
            'type'  => 'textarea',
        ),

    );
}

/**
 * Add the Variety Details meta box.
 */
add_action(
    'add_meta_boxes_plot31a_variety',
    'plot31a_add_variety_meta_box'
);

function plot31a_add_variety_meta_box() {

    add_meta_box(
        'plot31a_variety_details',
        'Variety Details',
        'plot31a_render_variety_meta_box',
        'plot31a_variety',
        'normal',
        'high'
    );
}

/**
 * Display the variety identification fields.
 */
function plot31a_render_variety_meta_box( $post ) {

    wp_nonce_field(
        'plot31a_save_variety_details',
        'plot31a_variety_nonce'
    );

    $crop_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_variety_crop_id',
            true
        )
    );

    ?>

    <p>
        <label for="plot31a_variety_crop_id">
            <strong>Parent crop</strong>
        </label>
    </p>

    <select name="plot31a_variety_crop_id"
            id="plot31a_variety_crop_id"
            class="widefat">

        <option value="0">Select a crop</option>

        <?php foreach (
            plot31a_variety_available_crops() as $crop
        ) : ?>

            <option value="<?php echo esc_attr(
                $crop->ID
            ); ?>"
                <?php selected(
                    $crop_id,
                    $crop->ID
                ); ?>>

                <?php echo esc_html(
                    $crop->post_title
                ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p class="description">
        Select the parent crop before publishing
        this variety.
    </p>

    <?php if (
        $crop_id &&
        ! plot31a_variety_valid_crop( $crop_id )
    ) : ?>

        <p style="color:#b32d2e;">
            The previously linked crop is no longer
            available. Please review this relationship.
        </p>

    <?php endif; ?>

    <?php

    foreach ( plot31a_variety_fields() as $key => $field ) {

        $name = 'plot31a_variety_' . $key;

        $value = get_post_meta(
            $post->ID,
            '_' . $name,
            true
        );

        printf(
            '<p><label for="%s"><strong>%s</strong></label></p>',
            esc_attr( $name ),
            esc_html( $field['label'] )
        );

        if ( 'select' === $field['type'] ) {

            printf(
                '<select name="%s" id="%s" class="widefat">',
                esc_attr( $name ),
                esc_attr( $name )
            );

            foreach ( $field['options'] as $option => $label ) {

                printf(
                    '<option value="%s" %s>%s</option>',
                    esc_attr( $option ),
                    selected( $value, $option, false ),
                    esc_html( $label )
                );
            }

            echo '</select>';

        } elseif ( 'textarea' === $field['type'] ) {

            printf(
                '<textarea name="%s" id="%s"
                    rows="5" class="widefat">%s</textarea>',
                esc_attr( $name ),
                esc_attr( $name ),
                esc_textarea( $value )
            );

        } else {

            printf(
                '<input type="text" name="%s" id="%s"
                    value="%s" class="widefat">',
                esc_attr( $name ),
                esc_attr( $name ),
                esc_attr( $value )
            );
        }
    }
}

/**
 * Validate the variety form submission.
 */
function plot31a_variety_valid_submission() {

    return current_user_can( 'manage_options' ) &&
        isset( $_POST['plot31a_variety_nonce'] ) &&
        is_string( $_POST['plot31a_variety_nonce'] ) &&
        wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_variety_nonce'] )
            ),
            'plot31a_save_variety_details'
        );
}

/**
 * Retrieve the submitted parent crop ID.
 */
function plot31a_variety_submitted_crop() {

    if (
        ! plot31a_variety_valid_submission() ||
        ! isset( $_POST['plot31a_variety_crop_id'] ) ||
        ! is_string( $_POST['plot31a_variety_crop_id'] )
    ) {
        return 0;
    }

    $value = wp_unslash(
        $_POST['plot31a_variety_crop_id']
    );

    return ctype_digit( $value )
        ? absint( $value )
        : 0;
}

/**
 * Prevent publishing a variety without a valid crop.
 */
add_filter(
    'wp_insert_post_data',
    'plot31a_validate_variety_publication',
    10,
    2
);

function plot31a_validate_variety_publication(
    $data,
    $postarr
) {

    if (
        'plot31a_variety' !== $data['post_type'] ||
        ! in_array(
            $data['post_status'],
            array( 'publish', 'future', 'private' ),
            true
        )
    ) {
        return $data;
    }

    $crop_id = plot31a_variety_submitted_crop();

    if ( ! plot31a_variety_valid_crop( $crop_id ) ) {

        $crop_id = absint(
            get_post_meta(
                absint( $postarr['ID'] ?? 0 ),
                '_plot31a_variety_crop_id',
                true
            )
        );
    }

    if ( ! plot31a_variety_valid_crop( $crop_id ) ) {
        $data['post_status'] = 'draft';
    }

    return $data;
}

/**
 * Save the variety identification fields.
 */
add_action(
    'save_post_plot31a_variety',
    'plot31a_save_variety_details'
);

function plot31a_save_variety_details( $post_id ) {

    if (
        ! plot31a_variety_valid_submission() ||
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $crop_id = plot31a_variety_submitted_crop();

    if ( plot31a_variety_valid_crop( $crop_id ) ) {

        update_post_meta(
            $post_id,
            '_plot31a_variety_crop_id',
            $crop_id
        );
    }

    foreach ( plot31a_variety_fields() as $key => $field ) {

        $name = 'plot31a_variety_' . $key;

        if (
            ! isset( $_POST[ $name ] ) ||
            ! is_string( $_POST[ $name ] )
        ) {
            continue;
        }

        $raw_value = wp_unslash( $_POST[ $name ] );

        if ( 'textarea' === $field['type'] ) {

            $value = sanitize_textarea_field( $raw_value );

        } else {

            $value = sanitize_text_field( $raw_value );
        }

        if (
            'select' === $field['type'] &&
            ! array_key_exists(
                $value,
                $field['options']
            )
        ) {
            continue;
        }

        update_post_meta(
            $post_id,
            '_' . $name,
            wp_slash( $value )
        );
    }
}
/**
 * Define the growing calendar activities.
 */
function plot31a_variety_calendar_fields() {

    return array(
        'sow_under_cover' => 'Sow under cover',
        'direct_sow'      => 'Direct sow',
        'transplant'      => 'Transplant / plant out',
        'plant_stock'     => 'Plant sets / tubers / crowns',
        'chit'            => 'Chit potatoes',
        'harvest'         => 'Harvest',
    );
}

/**
 * Define the calendar months.
 */
function plot31a_calendar_months() {

    return array(
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'May',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Aug',
        9  => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dec',
    );
}

/**
 * Validate and standardise month selections.
 */
function plot31a_clean_calendar_months( $values ) {

    $months = array();

    if ( ! is_array( $values ) ) {
        return $months;
    }

    foreach ( $values as $value ) {

        if (
            ! is_int( $value ) &&
            ! is_string( $value )
        ) {
            continue;
        }

        if ( ! ctype_digit( (string) $value ) ) {
            continue;
        }

        $month = (int) $value;

        if ( $month >= 1 && $month <= 12 ) {
            $months[] = $month;
        }
    }

    $months = array_values(
        array_unique( $months )
    );

    sort( $months, SORT_NUMERIC );

    return $months;
}

/**
 * Register the Growing Calendar meta box.
 */
add_action(
    'add_meta_boxes_plot31a_variety',
    'plot31a_add_variety_calendar'
);

function plot31a_add_variety_calendar() {

    add_meta_box(
        'plot31a_variety_calendar',
        'Growing Calendar',
        'plot31a_render_variety_calendar',
        'plot31a_variety',
        'normal',
        'default'
    );
}

/**
 * Display the variety growing calendar.
 */
function plot31a_render_variety_calendar( $post ) {

    wp_nonce_field(
        'plot31a_save_variety_calendar',
        'plot31a_calendar_nonce'
    );

    $months = plot31a_calendar_months();

    $activities = plot31a_variety_calendar_fields();

    $notes = get_post_meta(
        $post->ID,
        '_plot31a_variety_calendar_notes',
        true
    );

    ?>

    <p>
        Select the recommended months for each
        activity. Leave a row blank if not applicable
        or not yet known.
    </p>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--visual widefat striped"
               style="min-width:750px;">

            <thead>
                <tr>
                    <th scope="col">Activity</th>

                    <?php foreach ( $months as $month ) : ?>

                        <th scope="col"
                            style="text-align:center;">

                            <?php echo esc_html( $month ); ?>

                        </th>

                    <?php endforeach; ?>

                </tr>
            </thead>

            <tbody>

                <?php foreach (
                    $activities as $key => $label
                ) :

                    $saved = plot31a_clean_calendar_months(
                        get_post_meta(
                            $post->ID,
                            '_plot31a_variety_calendar_' . $key,
                            true
                        )
                    );

                    ?>

                    <tr>

                        <th scope="row">

                            <?php echo esc_html( $label ); ?>

                        </th>

                        <?php foreach (
                            $months as $number => $month
                        ) : ?>

                            <td style="text-align:center;">

                                <input
                                    type="checkbox"
                                    name="plot31a_calendar[<?php
                                        echo esc_attr( $key );
                                    ?>][]"
                                    value="<?php
                                        echo esc_attr( $number );
                                    ?>"
                                    aria-label="<?php
                                        echo esc_attr(
                                            $label . ' - ' . $month
                                        );
                                    ?>"
                                    <?php checked(
                                        in_array(
                                            $number,
                                            $saved,
                                            true
                                        )
                                    ); ?>
                                >

                            </td>

                        <?php endforeach; ?>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <p>
        <label for="plot31a_variety_calendar_notes">
            <strong>Calendar notes</strong>
        </label>
    </p>

    <textarea
        name="plot31a_variety_calendar_notes"
        id="plot31a_variety_calendar_notes"
        rows="4"
        class="widefat"><?php
            echo esc_textarea( $notes );
        ?></textarea>

    <p class="description">
        Local conditions, frost considerations,
        protected growing and other timing advice.
    </p>

    <?php
}

/**
 * Save the recommended growing calendar.
 */
add_action(
    'save_post_plot31a_variety',
    'plot31a_save_variety_calendar'
);

function plot31a_save_variety_calendar( $post_id ) {

    if (
        ! isset( $_POST['plot31a_calendar_nonce'] ) ||
        ! is_string( $_POST['plot31a_calendar_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_calendar_nonce'] )
            ),
            'plot31a_save_variety_calendar'
        )
    ) {
        return;
    }

    if (
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $submitted = $_POST['plot31a_calendar'] ?? array();

    if ( ! is_array( $submitted ) ) {
        return;
    }

    $submitted = wp_unslash( $submitted );

    foreach (
        plot31a_variety_calendar_fields() as $key => $label
    ) {

        $values = $submitted[ $key ] ?? array();

        if ( ! is_array( $values ) ) {
            continue;
        }

        $months = plot31a_clean_calendar_months(
            $values
        );

        update_post_meta(
            $post_id,
            '_plot31a_variety_calendar_' . $key,
            $months
        );
    }

    if (
        isset( $_POST['plot31a_variety_calendar_notes'] ) &&
        is_string( $_POST['plot31a_variety_calendar_notes'] )
    ) {

        update_post_meta(
            $post_id,
            '_plot31a_variety_calendar_notes',
            wp_slash(
                sanitize_textarea_field(
                    wp_unslash(
                        $_POST['plot31a_variety_calendar_notes']
                    )
                )
            )
        );
    }
}
/**
 * Define numerical growing requirements.
 */
function plot31a_variety_requirement_ranges() {

    return array(
        'plant_spacing' => array(
            'label' => 'Plant spacing (cm)',
            'step'  => '0.1',
            'min'   => '0.1',
        ),
        'row_spacing' => array(
            'label' => 'Row spacing (cm)',
            'step'  => '0.1',
            'min'   => '0.1',
        ),
        'sowing_depth' => array(
            'label' => 'Sowing depth (cm)',
            'step'  => '0.01',
            'min'   => '0',
        ),
        'maturity_days' => array(
            'label' => 'Days to maturity',
            'step'  => '1',
            'min'   => '1',
        ),
    );
}

/**
 * Define other growing requirements.
 */
function plot31a_variety_requirement_options() {

    return array(

        'maturity_basis' => array(
            'label' => 'Maturity measured from',
            'options' => array(
                ''           => 'Not specified',
                'sowing'     => 'Sowing',
                'transplant' => 'Transplanting',
                'planting'   => 'Planting',
            ),
        ),

        'environment' => array(
            'label' => 'Growing environment',
            'options' => array(
                ''          => 'Not specified',
                'outdoors'  => 'Outdoors',
                'protected' => 'Under cover',
                'either'    => 'Outdoors or under cover',
                'indoors'   => 'Indoors',
            ),
        ),

        'support' => array(
            'label' => 'Recommended support',
            'options' => array(
                ''        => 'Not specified',
                'none'    => 'None',
                'canes'   => 'Canes',
                'trellis' => 'Trellis',
                'netting' => 'Climbing netting',
                'stakes'  => 'Stakes',
                'cage'    => 'Plant cage',
                'other'   => 'Other',
            ),
        ),

    );
}

/**
 * Register growing requirements meta box.
 */
add_action(
    'add_meta_boxes_plot31a_variety',
    'plot31a_add_variety_requirements'
);

function plot31a_add_variety_requirements() {

    add_meta_box(
        'plot31a_variety_requirements',
        'Growing Requirements',
        'plot31a_render_variety_requirements',
        'plot31a_variety',
        'normal',
        'default'
    );
}

/**
 * Display the growing requirements.
 */
function plot31a_render_variety_requirements( $post ) {

    wp_nonce_field(
        'plot31a_save_variety_requirements',
        'plot31a_requirements_nonce'
    );

    $prefix = '_plot31a_variety_requirement_';

    ?>

    <p>
        All fields are optional.
        For a single value, enter it in the From column.
    </p>

    <table class="plot31a-table plot31a-table--data widefat striped">

        <thead>
            <tr>
                <th scope="col">Requirement</th>
                <th scope="col">From</th>
                <th scope="col">To</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach (
                plot31a_variety_requirement_ranges()
                as $key => $field
            ) : ?>

                <tr>

                    <th scope="row">

                        <?php echo esc_html(
                            $field['label']
                        ); ?>

                    </th>

                    <?php foreach (
                        array( 'min', 'max' ) as $bound
                    ) :

                        $name = $key . '_' . $bound;

                        $value = get_post_meta(
                            $post->ID,
                            $prefix . $name,
                            true
                        );

                        ?>

                        <td>

                            <input
                                type="number"
                                class="widefat"
                                name="plot31a_requirements[<?php
                                    echo esc_attr( $name );
                                ?>]"
                                value="<?php
                                    echo esc_attr( $value );
                                ?>"
                                step="<?php
                                    echo esc_attr( $field['step'] );
                                ?>"
                                min="<?php
                                    echo esc_attr( $field['min'] );
                                ?>"
                                aria-label="<?php
                                    echo esc_attr(
                                        $field['label'] . ' ' .
                                        ( 'min' === $bound
                                            ? 'From'
                                            : 'To' )
                                    );
                                ?>"
                            >

                        </td>

                    <?php endforeach; ?>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <?php foreach (
        plot31a_variety_requirement_options()
        as $key => $field
    ) :

        $value = get_post_meta(
            $post->ID,
            $prefix . $key,
            true
        );

        ?>

        <p>
            <label for="plot31a_requirement_<?php
                echo esc_attr( $key );
            ?>">
                <strong><?php echo esc_html(
                    $field['label']
                ); ?></strong>
            </label>
        </p>

        <select
            class="widefat"
            id="plot31a_requirement_<?php
                echo esc_attr( $key );
            ?>"
            name="plot31a_requirements[<?php
                echo esc_attr( $key );
            ?>]">

            <?php foreach (
                $field['options'] as $option => $label
            ) : ?>

                <option value="<?php
                    echo esc_attr( $option );
                ?>"
                    <?php selected( $value, $option ); ?>>

                    <?php echo esc_html( $label ); ?>

                </option>

            <?php endforeach; ?>

        </select>

    <?php endforeach; ?>

    <p>
        <label for="plot31a_requirement_instructions">
            <strong>Additional growing instructions</strong>
        </label>
    </p>

    <textarea
        id="plot31a_requirement_instructions"
        name="plot31a_requirements[instructions]"
        class="widefat"
        rows="4"><?php
            echo esc_textarea(
                get_post_meta(
                    $post->ID,
                    $prefix . 'instructions',
                    true
                )
            );
        ?></textarea>

    <?php
}

/**
 * Validate a numerical requirement.
 *
 * Blank values are allowed.
 * Null indicates an invalid value.
 */
function plot31a_validate_requirement_number(
    $value,
    $field
) {

    if ( ! is_string( $value ) ) {
        return null;
    }

    $value = trim( $value );

    if ( '' === $value ) {
        return '';
    }

    $pattern = '1' === $field['step']
        ? '/^\d+$/'
        : ( '0.1' === $field['step']
            ? '/^\d+(?:\.\d)?$/'
            : '/^\d+(?:\.\d{1,2})?$/' );

    if (
        strlen( $value ) > 10 ||
        ! preg_match( $pattern, $value ) ||
        (float) $value < (float) $field['min']
    ) {
        return null;
    }

    return $value;
}

/**
 * Save growing requirements.
 */
add_action(
    'save_post_plot31a_variety',
    'plot31a_save_variety_requirements'
);

function plot31a_save_variety_requirements( $post_id ) {

    if (
        ! isset( $_POST['plot31a_requirements_nonce'] ) ||
        ! is_string( $_POST['plot31a_requirements_nonce'] ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['plot31a_requirements_nonce']
                )
            ),
            'plot31a_save_variety_requirements'
        )
    ) {
        return;
    }

    if (
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $submitted = $_POST['plot31a_requirements'] ?? array();

    if ( ! is_array( $submitted ) ) {
        return;
    }

    $submitted = wp_unslash( $submitted );

    $prefix = '_plot31a_variety_requirement_';
    $errors = array();

    foreach (
        plot31a_variety_requirement_ranges()
        as $key => $field
    ) {

        $min = plot31a_validate_requirement_number(
            $submitted[ $key . '_min' ] ?? '',
            $field
        );

        $max = plot31a_validate_requirement_number(
            $submitted[ $key . '_max' ] ?? '',
            $field
        );

        if (
            null === $min ||
            null === $max ||
            (
                '' !== $min &&
                '' !== $max &&
                (float) $max < (float) $min
            )
        ) {

            $errors[] = $field['label'];

            continue;
        }

        update_post_meta(
            $post_id,
            $prefix . $key . '_min',
            $min
        );

        update_post_meta(
            $post_id,
            $prefix . $key . '_max',
            $max
        );
    }

    foreach (
        plot31a_variety_requirement_options()
        as $key => $field
    ) {

        $value = $submitted[ $key ] ?? '';

        if (
            is_string( $value ) &&
            array_key_exists( $value, $field['options'] )
        ) {

            update_post_meta(
                $post_id,
                $prefix . $key,
                $value
            );
        }
    }

    if (
        isset( $submitted['instructions'] ) &&
        is_string( $submitted['instructions'] )
    ) {

        update_post_meta(
            $post_id,
            $prefix . 'instructions',
            wp_slash(
                sanitize_textarea_field(
                    $submitted['instructions']
                )
            )
        );
    }

    $error_key = 'plot31a_req_errors_' .
        get_current_user_id() . '_' . $post_id;

    if ( ! empty( $errors ) ) {

        set_transient(
            $error_key,
            $errors,
            5 * MINUTE_IN_SECONDS
        );

    } else {

        delete_transient( $error_key );
    }
}

/**
 * Display requirement validation errors.
 */
add_action(
    'admin_notices',
    'plot31a_variety_requirement_notices'
);

function plot31a_variety_requirement_notices() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_variety' !== $screen->post_type ||
        'post' !== $screen->base
    ) {
        return;
    }

    $post_id = absint( $_GET['post'] ?? 0 );

    $error_key = 'plot31a_req_errors_' .
        get_current_user_id() . '_' . $post_id;

    $errors = get_transient( $error_key );

    if ( ! is_array( $errors ) || empty( $errors ) ) {
        return;
    }

    delete_transient( $error_key );

    printf(
        '<div class="notice notice-error is-dismissible">
            <p>Invalid growing requirements: %s.
            Previous values have been preserved.
            Check that the To value is not lower
            than the From value.</p>
        </div>',
        esc_html( implode( ', ', $errors ) )
    );
}
/**
 * Add Variety Catalogue columns.
 */
add_filter(
    'manage_plot31a_variety_posts_columns',
    'plot31a_variety_columns'
);

function plot31a_variety_columns( $columns ) {

    return array(
        'cb'           => $columns['cb'],
        'title'        => 'Variety',
        'parent_crop'  => 'Parent crop',
        'variety_type' => 'Variety type',
        'seed_type'    => 'Seed type',
        'harvest'      => 'Harvest months',
        'date'         => 'Date',
    );
}

/**
 * Populate the Variety Catalogue columns.
 */
add_action(
    'manage_plot31a_variety_posts_custom_column',
    'plot31a_variety_column_content',
    10,
    2
);

function plot31a_variety_column_content(
    $column,
    $post_id
) {

    if ( 'parent_crop' === $column ) {

        $crop_id = absint(
            get_post_meta(
                $post_id,
                '_plot31a_variety_crop_id',
                true
            )
        );

        if ( plot31a_variety_valid_crop( $crop_id ) ) {

            printf(
                '<a href="%s">%s</a>',
                esc_url(
                    get_edit_post_link( $crop_id )
                ),
                esc_html(
                    get_the_title( $crop_id )
                )
            );

        } elseif ( $crop_id ) {

            echo 'Crop unavailable';

        } else {

            echo 'Not assigned';
        }

        return;
    }

    if ( 'harvest' === $column ) {

        $months = plot31a_clean_calendar_months(
            get_post_meta(
                $post_id,
                '_plot31a_variety_calendar_harvest',
                true
            )
        );

        $month_names = plot31a_calendar_months();
        $labels = array();

        foreach ( $months as $month ) {

            $labels[] = $month_names[ $month ];
        }

        echo esc_html(
            ! empty( $labels )
                ? implode( ', ', $labels )
                : 'Not specified'
        );

        return;
    }

    $fields = plot31a_variety_fields();

    if ( ! isset( $fields[ $column ] ) ) {
        return;
    }

    $value = get_post_meta(
        $post_id,
        '_plot31a_variety_' . $column,
        true
    );

    if ( isset( $fields[ $column ]['options'] ) ) {

        $value = $fields[ $column ]['options'][ $value ]
            ?? 'Not specified';
    }

    echo esc_html(
        '' !== $value
            ? $value
            : 'Not specified'
    );
}

/**
 * Get the selected parent crop filter.
 */
function plot31a_variety_filter_crop_id() {

    if (
        ! isset( $_GET['plot31a_filter_crop'] ) ||
        ! is_string( $_GET['plot31a_filter_crop'] )
    ) {
        return 0;
    }

    $value = wp_unslash(
        $_GET['plot31a_filter_crop']
    );

    if ( ! ctype_digit( $value ) ) {
        return 0;
    }

    $crop_id = absint( $value );

    return plot31a_variety_valid_crop( $crop_id )
        ? $crop_id
        : 0;
}

/**
 * Display the parent crop filter.
 */
add_action(
    'restrict_manage_posts',
    'plot31a_variety_filters',
    10,
    2
);

function plot31a_variety_filters( $post_type, $which ) {

    if (
        'plot31a_variety' !== $post_type ||
        'top' !== $which
    ) {
        return;
    }

    $current_crop = plot31a_variety_filter_crop_id();

    ?>

    <select name="plot31a_filter_crop"
            aria-label="Filter by parent crop">

        <option value="0">All crops</option>

        <?php foreach (
            plot31a_variety_available_crops() as $crop
        ) : ?>

            <option
                value="<?php echo esc_attr(
                    $crop->ID
                ); ?>"
                <?php selected(
                    $current_crop,
                    $crop->ID
                ); ?>>

                <?php echo esc_html(
                    $crop->post_title
                ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <?php
}

/**
 * Apply the crop filter.
 */
add_action(
    'pre_get_posts',
    'plot31a_apply_variety_filters'
);

function plot31a_apply_variety_filters( $query ) {

    if (
        ! is_admin() ||
        ! $query->is_main_query() ||
        'plot31a_variety' !== $query->get( 'post_type' )
    ) {
        return;
    }

    $crop_id = plot31a_variety_filter_crop_id();

    if ( ! $crop_id ) {
        return;
    }

    $meta_query = array(
        'relation' => 'AND',
        array(
            'key'     => '_plot31a_variety_crop_id',
            'value'   => $crop_id,
            'compare' => '=',
            'type'    => 'NUMERIC',
        ),
    );

    $existing = $query->get( 'meta_query' );

    if ( is_array( $existing ) && ! empty( $existing ) ) {

        $meta_query[] = $existing;
    }

    $query->set( 'meta_query', $meta_query );
}

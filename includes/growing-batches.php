<?php
/**
 * Plot31a - Growing Batches.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Growing Batch custom post type.
 */
add_action(
    'init',
    'plot31a_register_batch_type'
);

function plot31a_register_batch_type() {

    $labels = array(
        'name'               => 'Growing Batches',
        'singular_name'      => 'Growing Batch',
        'menu_name'          => 'Growing Batches',
        'add_new'            => 'Add Batch',
        'add_new_item'       => 'Add New Growing Batch',
        'edit_item'          => 'Edit Growing Batch',
        'new_item'           => 'New Growing Batch',
        'view_item'          => 'View Growing Batch',
        'search_items'       => 'Search Growing Batches',
        'not_found'          => 'No growing batches found.',
        'not_found_in_trash' => 'No batches found in Trash.',
        'all_items'          => 'Growing Batches',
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
        'plot31a_batch',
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
 * Define growing batch origin options.
 */
function plot31a_batch_origin_options() {

    return array(
        'unknown'         => 'Unknown',
        'seed'            => 'Grown from seed',
        'planting_stock'  => 'Sets, tubers or crowns',
        'purchased_plant' => 'Purchased plants',
        'existing'        => 'Existing plants',
        'propagation'     => 'Cuttings or divisions',
        'other'           => 'Other',
    );
}

/**
 * Check that a variety belongs to a crop.
 */
function plot31a_batch_valid_variety(
    $variety_id,
    $crop_id
) {

    // Unspecified variety is allowed.
    if ( 0 === $variety_id ) {
        return true;
    }

    return
        'plot31a_variety' === get_post_type( $variety_id ) &&
        'publish' === get_post_status( $variety_id ) &&
        $crop_id === absint(
            get_post_meta(
                $variety_id,
                '_plot31a_variety_crop_id',
                true
            )
        );
}

/**
 * Add the Growing Batch Details meta box.
 */
add_action(
    'add_meta_boxes_plot31a_batch',
    'plot31a_add_batch_meta_box'
);

function plot31a_add_batch_meta_box() {

    add_meta_box(
        'plot31a_batch_details',
        'Growing Batch Details',
        'plot31a_render_batch_meta_box',
        'plot31a_batch',
        'normal',
        'high'
    );
}

/**
 * Display growing batch fields.
 */
function plot31a_render_batch_meta_box( $post ) {

    wp_nonce_field(
        'plot31a_save_batch_details',
        'plot31a_batch_nonce'
    );

    $crop_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_batch_crop_id',
            true
        )
    );

    $variety_id = absint(
        get_post_meta(
            $post->ID,
            '_plot31a_batch_variety_id',
            true
        )
    );

    $season = get_post_meta(
        $post->ID,
        '_plot31a_batch_season',
        true
    );

    if ( '' === $season ) {
        $season = wp_date( 'Y' );
    }

    $origin = get_post_meta(
        $post->ID,
        '_plot31a_batch_origin',
        true
    );

    if ( '' === $origin ) {
        $origin = 'unknown';
    }

    $crops = plot31a_variety_available_crops();

    $varieties = get_posts( array(
        'post_type'      => 'plot31a_variety',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    ?>

    <p>
        <label for="plot31a_batch_crop_id">
            <strong>Crop</strong>
        </label>
    </p>

    <select name="plot31a_batch_crop_id"
            id="plot31a_batch_crop_id"
            class="widefat">

        <option value="0">Select a crop</option>

        <?php foreach ( $crops as $crop ) : ?>

            <option value="<?php
                echo esc_attr( $crop->ID );
            ?>"
                <?php selected( $crop_id, $crop->ID ); ?>>

                <?php echo esc_html(
                    $crop->post_title
                ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <p>

        <label for="plot31a_batch_variety_id">
            <strong>Variety (optional)</strong>
        </label>

    </p>

    <select name="plot31a_batch_variety_id"
            id="plot31a_batch_variety_id"
            class="widefat">

        <option value="0">Not specified</option>

        <?php foreach ( $varieties as $variety ) :

            $parent_crop = absint(
                get_post_meta(
                    $variety->ID,
                    '_plot31a_variety_crop_id',
                    true
                )
            );

            if ( ! plot31a_variety_valid_crop( $parent_crop ) ) {
                continue;
            }

            ?>

            <option
                value="<?php echo esc_attr(
                    $variety->ID
                ); ?>"
                data-crop="<?php echo esc_attr(
                    $parent_crop
                ); ?>"
                <?php selected(
                    $variety_id,
                    $variety->ID
                ); ?>>

                <?php echo esc_html(
                    $variety->post_title
                ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <?php if (
        (
            $crop_id &&
            ! plot31a_variety_valid_crop( $crop_id )
        ) ||
        ! plot31a_batch_valid_variety(
            $variety_id,
            $crop_id
        )
    ) : ?>

        <p style="color:#b32d2e;">
            A previously linked crop or variety is
            unavailable. Please review this relationship.
        </p>

    <?php endif; ?>

    <p>

        <label for="plot31a_batch_season">
            <strong>Growing season</strong>
        </label>

    </p>

    <input type="number"
           name="plot31a_batch_season"
           id="plot31a_batch_season"
           min="1900"
           max="2200"
           step="1"
           value="<?php echo esc_attr( $season ); ?>">

    <p class="description">
        The season this batch belongs to, regardless of
        purchase or harvest year.
    </p>

    <p>

        <label for="plot31a_batch_origin">
            <strong>Batch origin</strong>
        </label>

    </p>

    <select name="plot31a_batch_origin"
            id="plot31a_batch_origin"
            class="widefat">

        <?php foreach (
            plot31a_batch_origin_options()
            as $value => $label
        ) : ?>

            <option value="<?php
                echo esc_attr( $value );
            ?>"
                <?php selected( $origin, $value ); ?>>

                <?php echo esc_html( $label ); ?>

            </option>

        <?php endforeach; ?>

    </select>

    <script>
        (function () {

            const crop = document.getElementById(
                'plot31a_batch_crop_id'
            );

            const variety = document.getElementById(
                'plot31a_batch_variety_id'
            );

            if (!crop || !variety) {
                return;
            }

            const options = Array.from(
                variety.options
            ).map(function (option) {
                return option.cloneNode(true);
            });

            function updateVarieties(resetSelection) {

                const previousValue = resetSelection
                    ? '0'
                    : variety.value;

                const selectedCrop = crop.value;

                variety.replaceChildren();

                options.forEach(function (option) {

                    if (
                        option.value === '0' ||
                        option.dataset.crop === selectedCrop
                    ) {
                        variety.appendChild(
                            option.cloneNode(true)
                        );
                    }

                });

                variety.value = previousValue;

                if (variety.selectedIndex < 0) {
                    variety.value = '0';
                }
            }

            crop.addEventListener('change', function () {
                updateVarieties(true);
            });

            updateVarieties(false);

        }());
    </script>

    <?php
}

/**
 * Verify the growing batch form.
 */
function plot31a_batch_valid_submission() {

    return
        current_user_can( 'manage_options' ) &&
        isset( $_POST['plot31a_batch_nonce'] ) &&
        is_string( $_POST['plot31a_batch_nonce'] ) &&
        wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['plot31a_batch_nonce'] )
            ),
            'plot31a_save_batch_details'
        );
}

/**
 * Retrieve and validate the batch identity.
 */
function plot31a_batch_identity(
    $post_id,
    $submitted = false
) {

    $identity = array();

    foreach (
        array( 'crop_id', 'variety_id', 'season' )
        as $key
    ) {

        if ( $submitted ) {

            $name = 'plot31a_batch_' . $key;

            if (
                ! isset( $_POST[ $name ] ) ||
                ! is_string( $_POST[ $name ] )
            ) {
                return false;
            }

            $value = wp_unslash( $_POST[ $name ] );

            if (
                strlen( $value ) > 10 ||
                ! ctype_digit( $value )
            ) {
                return false;
            }

            $identity[ $key ] = (int) $value;

        } else {

            $identity[ $key ] = absint(
                get_post_meta(
                    $post_id,
                    '_plot31a_batch_' . $key,
                    true
                )
            );
        }
    }

    if (
        ! plot31a_variety_valid_crop(
            $identity['crop_id']
        ) ||
        ! plot31a_batch_valid_variety(
            $identity['variety_id'],
            $identity['crop_id']
        ) ||
        $identity['season'] < 1900 ||
        $identity['season'] > 2200
    ) {
        return false;
    }

    return $identity;
}

/**
 * Prevent publishing incomplete growing batches.
 */
add_filter(
    'wp_insert_post_data',
    'plot31a_validate_batch_publication',
    10,
    2
);

function plot31a_validate_batch_publication(
    $data,
    $postarr
) {

    if (
        'plot31a_batch' !== $data['post_type'] ||
        ! in_array(
            $data['post_status'],
            array( 'publish', 'future', 'private' ),
            true
        )
    ) {
        return $data;
    }

    $post_id = absint( $postarr['ID'] ?? 0 );

    $identity = plot31a_batch_valid_submission()
        ? plot31a_batch_identity( $post_id, true )
        : false;

    if ( ! $identity ) {

        $identity = plot31a_batch_identity(
            $post_id
        );
    }

    if ( ! $identity ) {
        $data['post_status'] = 'draft';
    }

    return $data;
}

/**
 * Save growing batch details.
 */
add_action(
    'save_post_plot31a_batch',
    'plot31a_save_batch_details'
);

function plot31a_save_batch_details( $post_id ) {

    if (
        ! plot31a_batch_valid_submission() ||
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    $identity = plot31a_batch_identity(
        $post_id,
        true
    );

    $error_key = 'plot31a_batch_error_' .
        get_current_user_id() . '_' . $post_id;

    if ( $identity ) {

        foreach ( $identity as $key => $value ) {

            update_post_meta(
                $post_id,
                '_plot31a_batch_' . $key,
                $value
            );
        }

        delete_transient( $error_key );

    } else {

        set_transient(
            $error_key,
            true,
            5 * MINUTE_IN_SECONDS
        );
    }

    if (
        isset( $_POST['plot31a_batch_origin'] ) &&
        is_string( $_POST['plot31a_batch_origin'] )
    ) {

        $origin = sanitize_key(
            wp_unslash( $_POST['plot31a_batch_origin'] )
        );

        if (
            array_key_exists(
                $origin,
                plot31a_batch_origin_options()
            )
        ) {

            update_post_meta(
                $post_id,
                '_plot31a_batch_origin',
                $origin
            );
        }
    }
}

/**
 * Display growing batch validation errors.
 */
add_action(
    'admin_notices',
    'plot31a_batch_validation_notice'
);

function plot31a_batch_validation_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'plot31a_batch' !== $screen->post_type ||
        'post' !== $screen->base
    ) {
        return;
    }

    $post_id = absint( $_GET['post'] ?? 0 );

    $error_key = 'plot31a_batch_error_' .
        get_current_user_id() . '_' . $post_id;

    if ( ! get_transient( $error_key ) ) {
        return;
    }

    delete_transient( $error_key );

    echo '<div class="notice notice-error is-dismissible">
        <p>Please select a valid crop, matching variety
        (if applicable) and growing season.
        Previous identity values have been preserved.</p>
    </div>';
}

<?php
/**
 * Plot31a - Public Feature Overview.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the feature overview shortcode.
 */
add_action(
    'init',
    'plot31a_register_public_feature_shortcode'
);

function plot31a_register_public_feature_shortcode() {

    add_shortcode(
        'plot31a_feature',
        'plot31a_render_public_feature'
    );
}

/**
 * Retrieve an eligible mapped plot feature.
 */
function plot31a_public_get_feature( $feature_id ) {

    $feature_id = absint( $feature_id );

    if ( ! $feature_id ) {
        return null;
    }

    $feature = get_post( $feature_id );

    if (
        ! $feature ||
        'plot31a_feature' !== $feature->post_type ||
        'publish' !== $feature->post_status ||
        '' !== $feature->post_password
    ) {
        return null;
    }

    $type = get_post_meta(
        $feature_id,
        '_plot31a_feature_type',
        true
    );

    if ( 'home' === $type ) {
        return null;
    }

    $rect = get_post_meta(
        $feature_id,
        '_plot31a_map_rect',
        true
    );

    if ( ! is_array( $rect ) ||
         count( $rect ) !== 4 ) {
        return null;
    }

    $rect = array_map(
        'absint',
        array_values( $rect )
    );

    if ( ! $rect[2] || ! $rect[3] ) {
        return null;
    }

    return $feature;
}

/**
 * Render the public feature overview.
 */
function plot31a_public_page_url( $page_id ) {

    $page_id = absint( $page_id );

    if ( ! $page_id ) {
        return '';
    }

    $page = get_post( $page_id );

    if (
        ! $page ||
        'page' !== $page->post_type ||
        ! in_array(
            $page->post_status,
            array( 'publish', 'private' ),
            true
        )
    ) {
        return '';
    }

    return get_permalink( $page_id ) ?: '';
}

function plot31a_render_public_feature( $atts = array() ) {

    // Temporary development restriction.
    if ( 'staging' !== wp_get_environment_type() ||
         ! current_user_can( 'manage_options' ) ) {
        return '';
    }
$atts = shortcode_atts(
    array(
        'map_page' => '0',
    ),
    $atts,
    'plot31a_feature'
);

$map_url = plot31a_public_page_url(
    $atts['map_page']
);

$views = plot31a_map_views();

$view = isset( $_GET['plot31a_view'] ) &&
    is_string( $_GET['plot31a_view'] )
    ? sanitize_key( wp_unslash( $_GET['plot31a_view'] ) )
    : 'construction';

if ( ! isset( $views[$view] ) ) {
    $view = 'construction';
}

if ( $map_url ) {

    $map_url = add_query_arg(
        'plot31a_view',
        $view,
        $map_url
    );
}
    $feature_id = isset( $_GET['plot31a_feature_id'] ) &&
        is_string( $_GET['plot31a_feature_id'] )
        ? absint( wp_unslash( $_GET['plot31a_feature_id'] ) )
        : 0;

    $feature = plot31a_public_get_feature(
        $feature_id
    );

    // Display a feature selection list.
    if ( ! $feature ) {

        ob_start();

        ?>

        <div class="plot31a-feature-selection">

            <p>Select a plot feature to explore.</p>

            <ul>

                <?php foreach (
                    plot31a_map_get_features() as $item
                ) :

                    if ( ! plot31a_public_get_feature(
                        $item->ID
                    ) ) {
                        continue;
                    }

                    ?>

                    <li>

                        <a href="<?php echo esc_url(
                            add_query_arg(
                                'plot31a_feature_id',
                                $item->ID
                            )
                        ); ?>">

                            <?php echo esc_html(
                                $item->post_title
                            ); ?>

                        </a>

                    </li>

                <?php endforeach; ?>

            </ul>

        </div>

        <?php

        return ob_get_clean();
    }

    $fields = plot31a_feature_fields();
    $covers = plot31a_equipment_current_covers();

    // Only explicitly selected fields are displayed.
    $public_fields = array(
        'feature_type',
        'intended_feature_type',
        'construction_status',
        'physical_condition',
        'length_inches',
        'width_inches',
        'completion_date',
    );

    ob_start();

    ?>

    <div class="plot31a-public-feature">
<?php if ( $map_url ) : ?>

    <p>

        <a href="<?php echo esc_url(
            $map_url
        ); ?>">

            &larr; Back to Plot Map

        </a>

    </p>

<?php endif; ?>
        <p>
            <a href="<?php echo esc_url(
                remove_query_arg( 'plot31a_feature_id' )
            ); ?>">

                &larr; All plot features

            </a>
        </p>

        <h2>
            <?php echo esc_html(
                $feature->post_title
            ); ?>
        </h2>

        <div style="display:flex;
                    flex-wrap:wrap;
                    align-items:flex-start;
                    gap:30px;">

            <div style="flex:1 1 280px;">

                <?php if (
                    has_post_thumbnail( $feature_id )
                ) : ?>

                    <?php echo wp_get_attachment_image(
                        get_post_thumbnail_id( $feature_id ),
                        'medium_large',
                        false,
                        array(
                            'style' =>
                                'width:100%; height:auto;
                                 border-radius:12px;',
                        )
                    ); ?>

                <?php else : ?>

                    <div style="background:#f3f1e9;
                                border-radius:12px;
                                padding:50px 20px;
                                text-align:center;
                                color:#646970;">

                        No photograph yet.

                    </div>

                <?php endif; ?>

            </div>

            <div style="flex:1 1 340px;">

                <h3>Feature details</h3>

                <table style="width:100%;
                              border-collapse:collapse;">

                    <tbody>

                        <?php foreach (
                            $public_fields as $key
                        ) :

                            if ( ! isset( $fields[$key] ) ) {
                                continue;
                            }

                            $field = $fields[$key];

                            $value = get_post_meta(
                                $feature_id,
                                '_plot31a_' . $key,
                                true
                            );

                            if ( isset( $field['options'] ) ) {

                                $value =
                                    $field['options'][$value]
                                    ?? 'Not specified';

                            } elseif (
                                isset( $field['type'] ) &&
                                'date' === $field['type'] &&
                                '' !== $value
                            ) {

                                $value =
                                    plot31a_event_display_date(
                                        $value
                                    );
                            }

                            ?>

                            <tr>

                                <th scope="row"
                                    style="text-align:left;
                                           padding:10px 5px;
                                           border-bottom:1px solid #ddd;">

                                    <?php echo esc_html(
                                        $field['label']
                                    ); ?>

                                </th>

                                <td style="padding:10px 5px;
                                           border-bottom:1px solid #ddd;">

                                    <?php echo esc_html(
                                        '' !== $value
                                            ? $value
                                            : 'Not recorded'
                                    ); ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <tr>

                            <th scope="row"
                                style="text-align:left;
                                       padding:10px 5px;">

                                Current cover

                            </th>

                            <td style="padding:10px 5px;">

                                <?php

                                if ( isset( $covers[$feature_id] ) ) {

                                    $material = get_post_meta(
                                        $covers[$feature_id]->ID,
                                        '_plot31a_equipment_material',
                                        true
                                    );

                                    $equipment_fields =
                                        plot31a_equipment_fields();

                                    echo esc_html(
                                        $equipment_fields
                                        ['material']
                                        ['options']
                                        [$material]
                                        ?? 'Unknown'
                                    );

                                } else {

                                    echo 'No cover recorded';

                                }

                                ?>

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

        <?php
        plot31a_render_public_harvest_summary(
            $feature_id
        );

        plot31a_render_public_growing(
            $feature_id
        );
        ?>

    </div>

    <?php

    return ob_get_clean();
}

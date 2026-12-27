<?php
/**
 * Plot31a - Individual Feature Overview.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enable featured photographs for plot features.
 */
add_action( 'init', 'plot31a_enable_feature_images', 20 );

function plot31a_enable_feature_images() {

    add_post_type_support(
        'plot31a_feature',
        'thumbnail'
    );
}

/**
 * Register the Feature Overview administration page.
 */
add_action(
    'admin_menu',
    'plot31a_register_feature_overview_menu',
    25
);

function plot31a_register_feature_overview_menu() {

    add_submenu_page(
        'plot31a-dashboard',
        'Feature Overview',
        'Feature Overview',
        'manage_options',
        'plot31a-feature-overview',
        'plot31a_render_feature_overview'
    );
}

/**
 * Generate the link to an individual feature overview.
 */
function plot31a_feature_overview_url( $feature_id ) {

    return add_query_arg(
        array(
            'page' => 'plot31a-feature-overview',
            'feature_id' => absint( $feature_id ),
        ),
        admin_url( 'admin.php' )
    );
}

/**
 * Render the Feature Overview page.
 */
function plot31a_render_feature_overview() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $features = plot31a_map_get_features();

    $feature_id = isset( $_GET['feature_id'] ) &&
        is_string( $_GET['feature_id'] )
        ? absint( $_GET['feature_id'] )
        : 0;

    $feature = $feature_id
        ? get_post( $feature_id )
        : null;

    if (
        $feature &&
        (
            'plot31a_feature' !== $feature->post_type ||
            'publish' !== $feature->post_status
        )
    ) {
        $feature = null;
    }

    ?>

    <div class="wrap">

        <h1>Plot31a - Feature Overview</h1>

        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>">

            <input type="hidden" name="page"
                   value="plot31a-feature-overview">

            <label for="feature_id">Select feature:</label>

            <select name="feature_id" id="feature_id">

                <option value="0">
                    Choose a feature
                </option>

                <?php foreach ( $features as $item ) : ?>

                    <option
                        value="<?php echo esc_attr( $item->ID ); ?>"
                        <?php selected( $feature_id, $item->ID ); ?>>

                        <?php echo esc_html(
                            $item->post_title
                        ); ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <?php submit_button(
                'View feature',
                'secondary',
                'submit',
                false
            ); ?>

        </form>

        <?php if ( ! $feature ) : ?>

            <p>Select a feature to view its information.</p>

        <?php else :

            $fields = plot31a_feature_fields();

            $covers = plot31a_equipment_current_covers();

            ?>

            <h2 style="font-size:26px; margin-top:28px;">

                <?php echo esc_html(
                    $feature->post_title
                ); ?>

            </h2>

            <p>

                <a class="button button-primary"
                   href="<?php echo esc_url(
                       get_edit_post_link( $feature_id )
                   ); ?>">

                    Edit feature

                </a>

                <a class="button"
                   href="<?php echo esc_url(
                       admin_url(
                           'admin.php?page=plot31a-map'
                       )
                   ); ?>">

                    Back to Plot Map

                </a>

            </p>

            <div style="display:flex;
                        flex-wrap:wrap;
                        align-items:flex-start;
                        gap:24px;
                        max-width:1100px;
                        padding:20px;
                        margin-top:20px;
                        background:#fff;
                        border:1px solid #ccd0d4;">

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
                                     max-width:500px;
                                     border-radius:4px;',
                            )
                        ); ?>

                    <?php else : ?>

                        <div style="background:#f3f1e9;
                                    padding:50px 20px;
                                    text-align:center;
                                    color:#646970;">

                            <p>No feature photograph recorded.</p>

                            <a href="<?php echo esc_url(
                                get_edit_post_link( $feature_id )
                            ); ?>">

                                Add a featured image

                            </a>

                        </div>

                    <?php endif; ?>

                </div>

                <div style="flex:1 1 360px;">

                    <h2>Feature details</h2>

                    <table class="plot31a-table plot31a-table--data widefat striped">

                        <tbody>

                            <?php foreach (
                                $fields as $key => $field
                            ) :

                                $value = plot31a_feature_field_value( $feature_id, $key );

                                if (
                                    isset( $field['options'] )
                                ) {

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
                                        style="width:48%;">

                                        <?php echo esc_html(
                                            $field['label']
                                        ); ?>

                                    </th>

                                    <td>

                                        <?php echo esc_html(
                                            '' !== $value
                                                ? $value
                                                : 'Not recorded'
                                        ); ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <tr>

                                <th scope="row">
                                    Current cover
                                </th>

                                <td>

                                    <?php

                                    if (
                                        isset(
                                            $covers[$feature_id]
                                        )
                                    ) {

                                        $cover =
                                            $covers[$feature_id];

                                        $material = get_post_meta(
                                            $cover->ID,
                                            '_plot31a_equipment_material',
                                            true
                                        );

                                        $equipment_fields =
                                            plot31a_equipment_fields();

                                        $material_label =
                                            $equipment_fields
                                            ['material']
                                            ['options']
                                            [$material]
                                            ?? 'Unknown';

                                        ?>

                                        <a href="<?php
                                            echo esc_url(
                                                get_edit_post_link(
                                                    $cover->ID
                                                )
                                            );
                                        ?>">

                                            <?php echo esc_html(
                                                $cover->post_title
                                            ); ?>

                                        </a>

                                        —
                                        <?php echo esc_html(
                                            $material_label
                                        ); ?>

                                        <?php

                                    } else {

                                        echo 'No cover recorded';
                                    }

                                    ?>

                                </td>

                            </tr>


                            <?php if ( in_array( get_post_meta( $feature_id, '_plot31a_feature_type', true ), array( 'raised_bed', 'ground_bed' ), true ) ) : ?>
                                <tr>
                                    <th scope="row">Assigned cages</th>
                                    <td>
                                        <?php
                                        $assigned_cages = plot31a_equipment_cages_for_bed( $feature_id );
                                        $cage_labels = array();
                                        foreach ( $assigned_cages as $cage ) {
                                            $label = esc_html( $cage->post_title . ' — ' . plot31a_cage_assignment_status( $cage->ID ) );
                                            $cage_labels[] = sprintf( '<a href="%s">%s</a>', esc_url( get_edit_post_link( $cage->ID ) ), $label );
                                        }
                                        echo $cage_labels ? implode( '<br>', $cage_labels ) : 'No cage assigned';
                                        ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <?php if (
                '' !== trim( $feature->post_content )
            ) : ?>

                <div style="max-width:1100px;
                            padding:20px;
                            background:#fff;
                            border:1px solid #ccd0d4;
                            margin-top:20px;">

                    <h2>Feature notes</h2>

                    <?php echo wp_kses_post(
                        wpautop( $feature->post_content )
                    ); ?>

                </div>

            <?php endif; ?>

            <div style="max-width:1100px;
                        padding:20px;
                        background:#fff;
                        border:1px solid #ccd0d4;
                        margin-top:20px;">

                <?php

                plot31a_render_feature_expenses( $feature_id );
        
                plot31a_render_feature_harvest_summary( $feature_id );
                
                plot31a_render_growing_timeline( $feature_id );
                
                ?>
                
                <h2>Growing information</h2>

                <?php
                plot31a_render_location_growing(
                    $feature
                );
                ?>

            </div>

        <?php endif; ?>

    </div>

    <?php
}

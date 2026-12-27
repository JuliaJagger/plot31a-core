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

    if ( ! plot31a_scale_rect( $feature_id ) ) {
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
        '' !== $page->post_password
    ) {
        return '';
    }

if ( 'publish' !== $page->post_status ) {

    if (
        'private' !== $page->post_status ||
        ! plot31a_public_display_allowed() ||
        ! current_user_can( 'manage_options' ) ||
        ! current_user_can( 'read_post', $page_id )
    ) {
        return '';
    }
}

    return get_permalink( $page_id ) ?: '';
}

function plot31a_render_public_feature( $atts = array() ) {

if ( ! plot31a_public_display_allowed() ) {
    return;
}
$atts = shortcode_atts(
    array(
        'map_page'  => '0',
        'crop_page' => '0',
    ),
    $atts,
    'plot31a_feature'
);

$crop_page_url = plot31a_public_page_url(
    $atts['crop_page']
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
    $covers = plot31a_public_current_covers();

    // Only explicitly selected fields are displayed.
    $public_fields = array(
        'feature_type',
        'intended_feature_type',
        'temporary_use',
        'construction_status',
        'physical_condition',
        'length_cm',
        'width_cm',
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
                    gap:24px;
                    max-width:1100px;">

            <div style="flex:0 1 420px;
                        max-width:100%;
                        min-width:0;">

                <?php if (
                    has_post_thumbnail( $feature_id )
                ) : ?>

                    <?php echo wp_get_attachment_image(
                        get_post_thumbnail_id( $feature_id ),
                        'medium_large',
                        false,
                        array(
                            'style' =>
                                'display:block;
                                 width:auto; height:auto;
                                 max-width:100%;
                                 max-height:360px;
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

            <div style="flex:1 1 340px;
                        min-width:0;">

                <h3 style="margin-top:0;">Feature details</h3>

                <table class="plot31a-table plot31a-table--data" style="width:100%;
                              border-collapse:collapse;">

                    <tbody>

                        <?php foreach (
                            $public_fields as $key
                        ) :

                            if ( ! isset( $fields[$key] ) ) {
                                continue;
                            }

                            $field = $fields[$key];

                            $value = plot31a_feature_field_value( $feature_id, $key );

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


                            <?php if ( in_array( get_post_meta( $feature_id, '_plot31a_feature_type', true ), array( 'raised_bed', 'ground_bed' ), true ) ) : ?>
                                <tr>
                                    <th scope="row" style="text-align:left;padding:10px 5px;">Assigned cages</th>
                                    <td style="padding:10px 5px;">
                                        <?php
                                        $assigned_cages = plot31a_equipment_cages_for_bed( $feature_id, true );
                                        $cage_labels = array();
                                        foreach ( $assigned_cages as $cage ) {
                                            $label = esc_html( $cage->post_title . ' — ' . plot31a_cage_assignment_status( $cage->ID ) );
                                            $cage_labels[] = $label;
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

            <section style="max-width:1100px;
                            margin-top:24px;
                            overflow-wrap:anywhere;">

                <h3>Feature notes</h3>

                <?php echo wp_kses_post(
                    wpautop( $feature->post_content )
                ); ?>

            </section>

        <?php endif; ?>

        <?php
        plot31a_render_public_feature_expenses(
            $feature_id
        );

        plot31a_render_public_harvest_summary(
            $feature_id,
            $crop_page_url
        );

        plot31a_render_public_growing(
            $feature_id,
            $crop_page_url
        );
        ?>

    </div>

    <?php

    return ob_get_clean();
}
/**
 * Render public expenditure information for a feature.
 */
function plot31a_render_public_feature_expenses( $feature_id ) {

if ( ! plot31a_public_display_allowed() ) {
    return;
}

    if ( ! plot31a_public_get_feature( $feature_id ) ) {
        return;
    }

    $records = plot31a_get_feature_expense_records(
        $feature_id
    );

    $purposes = plot31a_feature_expense_purposes();

    $totals = array();

    $total = 0;
    $estimated = 0;
    $provisional = 0;
    $record_count = 0;

    foreach ( $records as $record ) {

        // Do not include unpublished or protected purchases.
        if (
            ! plot31a_public_growing_record(
                $record['purchase_id'],
                'plot31a_purchase'
            )
        ) {
            continue;
        }

        $purpose = $record['purpose'];
        $amount = $record['amount_pence'];

        if ( ! isset( $totals[ $purpose ] ) ) {

            $totals[ $purpose ] = 0;
        }

        $totals[ $purpose ] += $amount;

        $total += $amount;

        $record_count++;

        if ( 'estimated' === $record['basis'] ) {

            $estimated += $amount;
        }

        if ( ! $record['reconciled'] ) {

            $provisional += $amount;
        }
    }

    ?>

    <section class="plot31a-public-feature-expenses"
             style="margin-top:40px;">

        <h2>Expenditure</h2>

        <p>
            All-time expenditure directly allocated
            to this feature.
        </p>

        <?php if ( ! $record_count ) : ?>

            <p>No directly allocated expenditure recorded yet.</p>

        <?php else : ?>

            <div style="display:grid;
                        grid-template-columns:
                            repeat(auto-fit,minmax(160px,1fr));
                        gap:12px;">

                <?php foreach (
                    $purposes as $key => $label
                ) : ?>

                    <?php if (
                        ! array_key_exists( $key, $totals )
                    ) {
                        continue;
                    } ?>

                    <div style="border:1px solid #ddd;
                                border-radius:8px;
                                padding:16px;">

                        <div>

                            <?php echo esc_html(
                                $label
                            ); ?>

                        </div>

                        <strong style="font-size:24px;">

                            <?php echo esc_html(
                                '£' .
                                plot31a_expense_display_amount(
                                    $totals[ $key ]
                                )
                            ); ?>

                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

            <div style="border:1px solid #88ad72;
                        background:#f3f7ef;
                        color:#263124;
                        border-radius:8px;
                        padding:20px;
                        margin-top:12px;">

                <div>
                    Total directly allocated expenditure
                </div>

                <strong style="font-size:28px;">

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $total
                        )
                    ); ?>

                </strong>

            </div>

            <?php if ( $estimated > 0 ) : ?>

                <p style="font-size:0.85em;">

                    Includes

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $estimated
                        )
                    ); ?>

                    in estimated allocations.

                </p>

            <?php endif; ?>

            <?php if ( $provisional > 0 ) : ?>

                <p style="font-size:0.85em;">

                    Includes

                    <?php echo esc_html(
                        '£' .
                        plot31a_expense_display_amount(
                            $provisional
                        )
                    ); ?>

                    in provisional expenditure.

                </p>

            <?php endif; ?>

            <?php if (
                $estimated > 0 || $provisional > 0
            ) : ?>

                <p style="font-size:0.85em;">
                    Estimated and provisional amounts are
                    already included in the total and may overlap.
                </p>

            <?php endif; ?>

            <p style="font-size:0.85em;">
                Shared supplies and general plot expenditure
                not directly allocated to this feature
                are excluded.
            </p>

        <?php endif; ?>

    </section>

    <?php
}
/**
 * Retrieve covers suitable for public display.
 */
function plot31a_public_current_covers() {

    $covers = plot31a_equipment_current_covers();

    foreach ( $covers as $feature_id => $cover ) {

        if (
            ! plot31a_public_growing_record(
                $cover->ID
            )
        ) {
            unset( $covers[ $feature_id ] );
        }
    }

    return $covers;
}

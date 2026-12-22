<?php
/**
 * Plot31a - Individual Crop Overview.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Crop Overview administration page.
 */
add_action(
    'admin_menu',
    'plot31a_register_crop_overview_menu',
    25
);

function plot31a_register_crop_overview_menu() {

    add_submenu_page(
        'plot31a-dashboard',
        'Crop Overview',
        'Crop Overview',
        'manage_options',
        'plot31a-crop-overview',
        'plot31a_render_crop_overview'
    );
}

/**
 * Generate a Crop Overview URL.
 */
function plot31a_crop_overview_url(
    $crop_id,
    $season = null
) {

    $arguments = array(
        'page' => 'plot31a-crop-overview',
        'crop_id' => absint( $crop_id ),
    );

    if ( null !== $season && '' !== $season ) {

        $arguments['crop_season'] = $season;
    }

    return add_query_arg(
        $arguments,
        admin_url( 'admin.php' )
    );
}

/**
 * Retrieve available Crop Catalogue records.
 */
function plot31a_overview_get_crops() {

    return get_posts( array(
        'post_type' => 'plot31a_crop',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ) );
}
/**
 * Render the individual Crop Overview.
 */
function plot31a_render_crop_overview() {

    if ( ! current_user_can( 'manage_options' ) ) {

        wp_die( 'Access denied.' );
    }

    $crops = plot31a_overview_get_crops();

    $crop_id =
        isset( $_GET['crop_id'] ) &&
        is_string( $_GET['crop_id'] )
            ? absint( $_GET['crop_id'] )
            : 0;

    $season = current_time( 'Y' );

    if (
        isset( $_GET['crop_season'] ) &&
        is_string( $_GET['crop_season'] ) &&
        preg_match(
            '/^\d{4}$/D',
            $_GET['crop_season']
        ) &&
        (int) $_GET['crop_season'] >= 1900 &&
        (int) $_GET['crop_season'] <= 2200
    ) {

        $season = $_GET['crop_season'];
    }

    $crop = $crop_id
        ? get_post( $crop_id )
        : null;

    if (
        $crop &&
        (
            'plot31a_crop' !== $crop->post_type ||
            'publish' !== $crop->post_status
        )
    ) {

        $crop = null;
    }

    ?>

    <div class="wrap">

        <h1>Plot31a - Crop Overview</h1>

        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>">

            <input type="hidden"
                   name="page"
                   value="plot31a-crop-overview">

            <label for="crop_id">Select crop:</label>

            <select name="crop_id"
                    id="crop_id">

                <option value="0">
                    Choose a crop
                </option>

                <?php foreach ( $crops as $item ) : ?>

                    <option
                        value="<?php echo esc_attr(
                            $item->ID
                        ); ?>"
                        <?php selected(
                            $crop_id,
                            $item->ID
                        ); ?>>

                        <?php echo esc_html(
                            $item->post_title
                        ); ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label for="crop_season"
                   style="margin-left:12px;">

                Growing season:

            </label>

            <input type="number"
                   id="crop_season"
                   name="crop_season"
                   min="1900"
                   max="2200"
                   style="width:100px;"
                   value="<?php echo esc_attr(
                       $season
                   ); ?>">

            <?php submit_button(
                'View crop',
                'secondary',
                'submit',
                false
            ); ?>

        </form>

        <?php if ( ! $crop ) : ?>

            <p>Select a crop to view its information.</p>

            </div>

            <?php return; ?>

        <?php endif; ?>

        <h2 style="font-size:26px; margin-top:28px;">

            <?php echo esc_html(
                $crop->post_title
            ); ?>

        </h2>

        <p>

            <a class="button button-primary"
               href="<?php echo esc_url(
                   get_edit_post_link( $crop_id )
               ); ?>">

                Edit crop

            </a>

            <a class="button"
               href="<?php echo esc_url(
                   admin_url(
                       'edit.php?post_type=plot31a_crop'
                   )
               ); ?>">

                Crop Catalogue

            </a>

        </p>

        <div style="display:flex;
                    align-items:flex-start;
                    flex-wrap:wrap;
                    gap:24px;
                    background:#fff;
                    border:1px solid #ccd0d4;
                    padding:20px;
                    margin:20px 0;
                    max-width:1100px;">

            <div style="flex:1 1 250px;">

                <?php if (
                    has_post_thumbnail( $crop_id )
                ) : ?>

                    <?php echo wp_get_attachment_image(
                        get_post_thumbnail_id( $crop_id ),
                        'medium_large',
                        false,
                        array(
                            'style' =>
                                'width:100%; height:auto;
                                 max-width:450px;
                                 border-radius:4px;',
                        )
                    ); ?>

                <?php else : ?>

                    <div style="background:#f3f1e9;
                                padding:35px;
                                text-align:center;">

                        <p>No crop photograph recorded.</p>

                        <a href="<?php echo esc_url(
                            get_edit_post_link( $crop_id )
                        ); ?>">

                            Add a featured image

                        </a>

                    </div>

                <?php endif; ?>

            </div>

            <div style="flex:1 1 350px;">

                <h2>Crop information</h2>

                <?php if (
                    '' !== trim( $crop->post_content )
                ) : ?>

                    <?php echo wp_kses_post(
                        wpautop(
                            $crop->post_content
                        )
                    ); ?>

                <?php else : ?>

                    <p>No crop notes recorded yet.</p>

                <?php endif; ?>

            </div>

        </div>

        <?php plot31a_render_crop_season_summary(
            $crop_id,
            $season
        ); ?>

<?php plot31a_render_crop_growing_activity(
    $crop_id,
    $season
); ?>

    </div>

    <?php
}
/**
 * Render crop performance for a selected growing season.
 */
function plot31a_render_crop_season_summary(
    $crop_id,
    $season
) {

    $records =
        plot31a_get_crop_performance_summaries();

    $key = $crop_id . ':' . $season;

    ?>

    <h2>

        Growing season:

        <?php echo esc_html( $season ); ?>

    </h2>

    <?php if ( ! isset( $records[ $key ] ) ) : ?>

        <p>
            No expenditure or validated harvests
            recorded for this crop and growing season.
        </p>

        <?php return; ?>

    <?php endif; ?>

    <?php

    $record = $records[ $key ];

    $figures = array(
        'Direct crop expenditure' =>
            'total_pence',
        'Recorded harvest weight' =>
            'weight_g',
        'Harvest events' =>
            'harvest_count',
        'Direct cost per kilogram' =>
            'cost_per_kg',
        'Recorded quantity' =>
            'recorded_quantity',
        'Direct cost per unit' =>
            'cost_per_unit',
    );

    ?>

    <div style="display:flex;
                flex-wrap:wrap;
                gap:16px;
                margin:20px 0;">

        <?php foreach (
            $figures as $label => $field
        ) : ?>

            <div style="background:#fff;
                        border:1px solid #ccd0d4;
                        padding:16px;
                        min-width:170px;">

                <h3>

                    <?php echo esc_html(
                        $label
                    ); ?>

                </h3>

                <p style="font-size:22px;
                          font-weight:bold;">

                    <?php echo esc_html(
                        plot31a_crop_performance_value(
                            $record,
                            $field
                        )
                    ); ?>

                </p>

            </div>

        <?php endforeach; ?>

    </div>

    <p>

        <a class="button"
           href="<?php echo esc_url(
               add_query_arg(
                   array(
                       'page' => 'plot31a-crop-costs',
                       'crop_cost_crop_id' => $crop_id,
                       'crop_cost_season' => $season,
                   ),
                   admin_url( 'admin.php' )
               )
           ); ?>">

            View crop costing report

        </a>

        <?php if ( $record['harvest_count'] > 0 ) : ?>

            <a class="button"
               href="<?php echo esc_url(
                   add_query_arg(
                       array(
                           'page' => 'plot31a-harvests',
                           'harvest_crop_id' => $crop_id,
                           'harvest_season' => $season,
                       ),
                       admin_url( 'admin.php' )
                   )
               ); ?>">

                View harvest records

            </a>

        <?php endif; ?>

    </p>

    <?php plot31a_render_crop_location_productivity(
        array( $key => $record )
    ); ?>

    <?php
}
/**
 * Retrieve growing batches for a crop and season.
 */
function plot31a_crop_overview_get_batches(
    $crop_id,
    $season
) {

    return get_posts( array(

        'post_type' => 'plot31a_batch',

        'post_status' => 'publish',

        'posts_per_page' => -1,

        'orderby' => 'title',

        'order' => 'ASC',

        'meta_query' => array(

            array(
                'key' => '_plot31a_batch_crop_id',
                'value' => absint( $crop_id ),
                'compare' => '=',
                'type' => 'NUMERIC',
            ),

            array(
                'key' => '_plot31a_batch_season',
                'value' => (string) $season,
                'compare' => '=',
            ),
        ),
    ) );
}
/**
 * Retrieve location assignments for growing batches.
 */
function plot31a_crop_overview_get_assignments(
    $batches
) {

    $result = array(
        'active' => array(),
        'planned' => array(),
        'completed' => array(),
        'cancelled' => array(),
        'review' => array(),
    );

    if ( empty( $batches ) ) {

        return $result;
    }

    $batch_ids = wp_list_pluck(
        $batches,
        'ID'
    );

    /**
     * Retrieve lifecycle events belonging to these batches.
     */
    $event_ids = get_posts( array(

        'post_type' => 'plot31a_event',

        'post_status' => array(
            'publish',
            'draft',
            'pending',
            'private',
            'future',
            'trash',
        ),

        'posts_per_page' => -1,

        'fields' => 'ids',

        'meta_query' => array(

            array(
                'key' => '_plot31a_event_batch_id',
                'value' => $batch_ids,
                'compare' => 'IN',
                'type' => 'NUMERIC',
            ),
        ),
    ) );

    if ( empty( $event_ids ) ) {

        return $result;
    }

    /**
     * Retrieve assignments linked to those events.
     */
    $assignments = get_posts( array(

        'post_type' => 'plot31a_assignment',

        'post_status' => 'publish',

        'posts_per_page' => -1,

        'meta_query' => array(

            array(
                'key' =>
                    '_plot31a_assignment_start_event_id',

                'value' => $event_ids,

                'compare' => 'IN',

                'type' => 'NUMERIC',
            ),
        ),
    ) );

    foreach ( $assignments as $assignment ) {

        $details = plot31a_assignment_get_details(
            $assignment->ID
        );

        if ( is_wp_error( $details ) ) {

            $result['review'][] = array(
                'assignment_id' => $assignment->ID,
                'message' =>
                    $details->get_error_message(),
            );

            continue;
        }

        $status = $details['status'];

        if ( isset( $result[ $status ] ) ) {

            $details['assignment_id'] =
                $assignment->ID;

            $result[ $status ][] = $details;
        }
    }

    foreach ( array(
        'active',
        'planned',
        'completed',
        'cancelled'
    ) as $status ) {

        usort(
            $result[ $status ],
            function ( $a, $b ) {

                return strcmp(
                    $a['start_date'] ?: '9999',
                    $b['start_date'] ?: '9999'
                );
            }
        );
    }

    return $result;
}
/**
 * Render growing activity for a crop and season.
 */
function plot31a_render_crop_growing_activity(
    $crop_id,
    $season
) {

    $batches = plot31a_crop_overview_get_batches(
        $crop_id,
        $season
    );

    $groups = plot31a_crop_overview_get_assignments(
        $batches
    );

    ?>

    <h2>Growing activity</h2>

    <h3>

        Growing batches

        (<?php echo esc_html(
            count( $batches )
        ); ?>)

    </h3>

    <?php if ( empty( $batches ) ) : ?>

        <p>No growing batches recorded for this season.</p>

        <?php return; ?>

    <?php endif; ?>

    <ul>

        <?php foreach ( $batches as $batch ) : ?>

            <li>

                <a href="<?php echo esc_url(
                    get_edit_post_link( $batch->ID )
                ); ?>">

                    <?php echo esc_html(
                        $batch->post_title
                    ); ?>

                </a>

            </li>

        <?php endforeach; ?>

    </ul>

    <?php

    $headings = array(
        'active' => 'Currently growing',
        'planned' => 'Future planting',
        'completed' => 'Growing history',
        'cancelled' => 'Cancelled assignments',
    );

    foreach ( $headings as $status => $heading ) {

        $items = $groups[ $status ];

        ?>

        <h3>

            <?php echo esc_html( $heading ); ?>

            (<?php echo esc_html(
                count( $items )
            ); ?>)

        </h3>

        <?php if ( empty( $items ) ) : ?>

            <p>No assignments recorded.</p>

        <?php else : ?>

            <?php plot31a_render_crop_assignment_table(
                $items
            ); ?>

        <?php endif; ?>

        <?php
    }

    if ( ! empty( $groups['review'] ) ) :

        ?>

        <h3>Assignments requiring review</h3>

        <ul>

            <?php foreach (
                $groups['review'] as $item
            ) : ?>

                <li>

                    <a href="<?php echo esc_url(
                        get_edit_post_link(
                            $item['assignment_id']
                        )
                    ); ?>">

                        <?php echo esc_html(
                            get_the_title(
                                $item['assignment_id']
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

    <?php
}
/**
 * Render location assignments from a crop perspective.
 */
function plot31a_render_crop_assignment_table(
    $items
) {

    $units = plot31a_event_units();

    ?>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>

                <tr>
                    <th scope="col">Growing location</th>
                    <th scope="col">Variety</th>
                    <th scope="col">Start date</th>
                    <th scope="col">End date</th>
                    <th scope="col">Initial quantity</th>
                    <th scope="col">Bed section</th>
                    <th scope="col">Records</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ( $items as $item ) :

                    $variety_id = absint(
                        get_post_meta(
                            $item['batch_id'],
                            '_plot31a_batch_variety_id',
                            true
                        )
                    );

                    $location_id =
                        $item['location_id'];

                    $end_date =
                        plot31a_event_display_date(
                            $item['end_date']
                        );

                    if (
                        $end_date &&
                        ! empty(
                            $item['end_event_id']
                        ) &&
                        'planned' === get_post_meta(
                            $item['end_event_id'],
                            '_plot31a_event_state',
                            true
                        )
                    ) {

                        $end_date .= ' (planned)';
                    }

                    ?>

                    <tr>

                        <td>

                            <a href="<?php echo esc_url(
                                plot31a_feature_overview_url(
                                    $location_id
                                )
                            ); ?>">

                                <?php echo esc_html(
                                    get_the_title(
                                        $location_id
                                    )
                                ); ?>

                            </a>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $variety_id
                                    ? get_the_title(
                                        $variety_id
                                      )
                                    : 'Not specified'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                plot31a_event_display_date(
                                    $item['start_date']
                                ) ?: 'Unknown'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $end_date ?: 'Not recorded'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                '' !== $item['quantity']
                                    ? trim(
                                        $item['quantity'] .
                                        ' ' .
                                        (
                                            $units[ $item['unit'] ]
                                            ?? ''
                                        )
                                      )
                                    : 'Unknown'
                            ); ?>

                        </td>

                        <td>

                            <?php echo esc_html(
                                $item['section']
                                    ?: 'Not specified'
                            ); ?>

                        </td>

                        <td>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $item['batch_id']
                                )
                            ); ?>">

                                Batch

                            </a>

                            <br>

                            <a href="<?php echo esc_url(
                                get_edit_post_link(
                                    $item['assignment_id']
                                )
                            ); ?>">

                                Assignment

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}
/**
 * Add a Crop Overview link to Crop Catalogue row actions.
 */
add_filter(
    'post_row_actions',
    'plot31a_crop_overview_row_action',
    10,
    2
);

function plot31a_crop_overview_row_action( $actions, $post ) {

    if (
        'plot31a_crop' !== $post->post_type ||
        'publish' !== $post->post_status ||
        ! current_user_can( 'manage_options' )
    ) {
        return $actions;
    }

    $actions['plot31a_overview'] = sprintf(
        '<a href="%s">View overview</a>',
        esc_url(
            plot31a_crop_overview_url( $post->ID )
        )
    );

    return $actions;
}

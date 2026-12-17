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

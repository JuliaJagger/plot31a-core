<?php
/**
 * Plot31a - Public Plot Map.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the public map shortcode.
 */
add_action( 'init', 'plot31a_register_public_map_shortcode' );

function plot31a_register_public_map_shortcode() {

    add_shortcode(
        'plot31a_map',
        'plot31a_render_public_map'
    );
}

/**
 * Render the public-facing construction map.
 */
function plot31a_render_public_map( $atts = array() ) {

if ( ! plot31a_public_display_allowed() ) {
    return '';
}
$atts = shortcode_atts(
    array(
        'feature_page' => '0',
    ),
    $atts,
    'plot31a_map'
);

$feature_page_url = plot31a_public_page_url(
    $atts['feature_page']
);
    $views = plot31a_map_views();

$view = (
    isset( $_GET['plot31a_view'] ) &&
    is_string( $_GET['plot31a_view'] )
)
    ? sanitize_key( wp_unslash( $_GET['plot31a_view'] ) )
    : 'construction';

if ( ! isset( $views[$view] ) ) {
    $view = 'construction';
}

    $features = plot31a_map_get_features();
    $fields   = plot31a_feature_fields();
    $covers   = plot31a_public_current_covers();
    $legend   = plot31a_map_view_legend( $view );

    if ( 'growing' === $view ) {

        unset( $legend['review'] );
    }

    $mapped = array();

    foreach ( $features as $feature ) {

        if (
            ! plot31a_map_feature_is_visible(
                $feature->ID
            ) ||
            ! plot31a_public_get_feature(
                $feature->ID
            )
        ) {
            continue;
        }

        $summary = plot31a_map_feature_summary(
            $feature,
            'growing' === $view
                ? 'construction'
                : $view,
            $fields,
            $covers
        );

        if ( 'growing' === $view ) {

            $growing =
                plot31a_public_map_growing_summary(
                    $feature->ID
                );

            $summary['status'] = $growing['status'];
            $summary['short'] = $growing['short'];
            $summary['crop_names'] = $growing['crop_names'] ?? array();
            $summary['details'] = $growing['details'];

            $summary['repair'] = false;
        }

        if ( 'construction' === $view && 'not_applicable' === $summary['status'] ) continue;

        if ( 'home' === $summary['type'] ) {
            continue;
        }

        $geometry = plot31a_scale_geometry( $feature->ID );
        if ( ! $geometry ) continue;

        $mapped[] = array(
            'feature' => $feature,
            'summary' => $summary,
            'rect'    => $geometry['rect'],
            'geometry' => $geometry,
        );
    }

    if ( empty( $mapped ) && empty( plot31a_map_cages() ) ) {
        return '<p>No plot features have been positioned yet.</p>';
    }

    ob_start();

    ?>

        <div class="plot31a-public-map"
         style="max-width:1300px;
                margin:0 auto;">
<nav aria-label="Plot map views"
     style="display:flex;
            justify-content:center;
            flex-wrap:wrap;
            gap:10px;
            margin-bottom:20px;">

    <?php foreach ( $views as $key => $label ) : ?>

        <a href="<?php echo esc_url(
            add_query_arg( 'plot31a_view', $key )
        ); ?>"
           <?php if ( $view === $key ) : ?>
               aria-current="page"
           <?php endif; ?>
           style="display:inline-block;
                  padding:8px 20px;
                  border:1px solid #526849;
                  border-radius:6px;
                  text-decoration:none;
                  background:<?php
                      echo $view === $key
                          ? '#526849'
                          : '#f3f1e9';
                  ?>;
                  color:<?php
                      echo $view === $key
                          ? '#ffffff'
                          : '#263124';
                  ?>;">

            <?php echo esc_html( $label ); ?>

        </a>

    <?php endforeach; ?>

</nav>
        <p style="text-align:center;font-size:.9em;">Plot: <?php echo esc_html( plot31a_scale_metres( 1800 ) . ' × ' . plot31a_scale_metres( 570 ) ); ?>.
            Positions and features without measurements may be approximate.</p>
        <p style="text-align:center;margin:0 0 12px;">
            <label style="cursor:pointer;">
                <input type="checkbox" class="plot31a-public-grid-toggle" autocomplete="off">
                Show 25 cm grid (black lines every metre)
            </label>
        </p>
        <div style="overflow-x:auto;">

            <svg viewBox="<?php echo esc_attr( plot31a_scale_viewbox() ); ?>"
                 xmlns="http://www.w3.org/2000/svg"
                 aria-label="<?php echo esc_attr(
    'Plot31a ' . $views[$view] . ' map'
); ?>"
                 style="display:block; width:100%;
                        min-width:600px; height:auto;">

                <?php plot31a_scale_background(); plot31a_scale_grid( true ); ?>

                <?php foreach ( $mapped as $item ) :

                    $feature = $item['feature'];
                    $summary = $item['summary'];

                    list( $x, $y, $width, $height ) =
                        $item['rect'];

                    $fill =
                        $legend[$summary['status']]['colour']
                        ?? '#f3f1e9';

                    $stroke = $summary['repair']
                        ? '#ff0000'
                        : '#65705b';

                    ?>
<?php if (
    $feature_page_url &&
    plot31a_public_get_feature( $feature->ID )
) : ?>

    <a href="<?php echo esc_url(
        add_query_arg(
            array(
                'plot31a_feature_id' => $feature->ID,
                'plot31a_view'       => $view,
            ),
            $feature_page_url
        )
    ); ?>"
       aria-label="<?php echo esc_attr(
           'View ' . $feature->post_title
       ); ?>"
       style="cursor:pointer;">

<?php endif; ?>
                    <g transform="<?php echo esc_attr( plot31a_scale_transform( $item['geometry'] ) ); ?>">

                        <title>
                            <?php echo esc_html(
                                $feature->post_title . ': ' .
                                $summary['details']
                            ); ?>
                        </title>

                        <rect
                            x="<?php echo esc_attr( $x ); ?>"
                            y="<?php echo esc_attr( $y ); ?>"
                            width="<?php echo esc_attr( $width ); ?>"
                            height="<?php echo esc_attr( $height ); ?>"
                            fill="<?php echo esc_attr( $fill ); ?>"
                            stroke="<?php echo esc_attr( $stroke ); ?>"
                            stroke-width="<?php
                                echo $summary['repair'] ? '12.5' : '2.5';
                            ?>"
                            <?php if ( $item['geometry']['estimated'] ) echo 'stroke-dasharray="8 5"'; ?>
                            rx="7.5"/>

                        <?php

                        if (
    'construction' === $view &&
    isset( $covers[$feature->ID] )
) {

                            plot31a_render_cover_overlay(
                                $covers[$feature->ID],
                                $x,
                                $y,
                                $width,
                                $height
                            );
                        }

                        plot31a_render_fitted_map_label(
                            $feature->post_title,
                            $x,
                            $y,
                            $width,
                            $height,
                            $summary['short'],
                            '',
                            $item['geometry']['rotation'],
                            $summary['crop_names'] ?? array(),
                            'growing' === $view && plot31a_equipment_is_bed( $feature->ID, true )
                        );

                        ?>

                        <?php plot31a_render_feature_openings( $feature->ID, $x, $y, $width, $height ); ?>
                    </g>
<?php if (
    $feature_page_url &&
    plot31a_public_get_feature( $feature->ID )
) : ?>

    </a>

<?php endif; ?>
                <?php endforeach; ?>

                <?php plot31a_render_cages( $view ); plot31a_scale_annotations(); ?>
            </svg>

        </div>

<?php

wp_enqueue_script(
    'plot31a-map-labels',
    plugins_url(
        'assets/js/map-labels.js',
        dirname( __DIR__ ) . '/plot31a-core.php'
    ),
    array(),
    '1.2.15',
    true
);

?>

        <p style="font-size:.9em;">Blue dashed edge = entrance or opening. Dashed non-cage feature outline = needs measurements. Solid magenta outline = built cage. <?php if ( 'growing' !== $view ) : ?>Dotted blue outline = planned cage. <?php endif; ?>Aligned adjoining cages have open shared sides.</p>
        <h3>
    <?php echo esc_html( $views[$view] ); ?> legend
</h3>

        <div style="display:flex;
                    justify-content:center;
                    flex-wrap:wrap;
                    gap:8px;">

            <?php foreach ( $legend as $entry ) : ?>

                <span style="padding:5px 10px;
                    font-size:0.85em;
                    color:#263124;
                    border:1px solid #aaa;
                    border-radius:4px;
                    background:<?php echo esc_attr(
                        $entry['colour']
                    ); ?>;">

                    <?php echo esc_html(
                        $entry['label']
                    ); ?>

                </span>

            <?php endforeach; ?>
    <?php if ( 'growing' !== $view ) : ?>
            <span style="padding:5px 10px;
                         font-size:0.85em;
                         border:5px solid #ff0000;
                         border-radius:4px;">

                Repair or condition issue

            </span>
    <?php endif; ?>
<?php if ( 'construction' === $view ) : ?>

    <span style="display:inline-flex;
                 align-items:center;
                 gap:8px;
                 padding:6px 12px;
                 border:1px solid #aaa;
                 border-radius:4px;">

        <span aria-hidden="true"
              style="display:inline-block;
                     width:25px;
                     height:18px;
                     border:1px solid #65705b;
                     background-color:#e5eadc;
                     background-image:
                         repeating-linear-gradient(
                             45deg,
                             transparent 0px,
                             transparent 3px,
                             #65705b 3px,
                             #65705b 4px
                         ),
                         repeating-linear-gradient(
                             -45deg,
                             transparent 0px,
                             transparent 3px,
                             #65705b 3px,
                             #65705b 4px
                         );">

        </span>

        Cover fitted

    </span>

<?php endif; ?>
        </div>

    </div>

    <?php

    return ob_get_clean();
}
/**
 * Retrieve growing map information suitable for public display.
 */
function plot31a_public_map_growing_summary( $feature_id ) {

    $summary = array(
        'status'  => 'not_applicable',
        'short'   => '',
        'details' => 'Not a growing location',
    );

    if (
        ! plot31a_feature_supports_growing(
            $feature_id,
            true
        )
    ) {
        return $summary;
    }

    $active = array();
    $planned = array();

    $active_crops = array();
    $planned_crops = array();

    foreach (
        plot31a_public_growing_items( $feature_id ) as $item
    ) {

        $crop = $item['crop_name'];

        $label = $crop;

        if ( $item['variety_name'] ) {

            $label .= ' (' .
                $item['variety_name'] . ')';
        }

        if ( 'active' === $item['status'] ) {

            $active[] = $label;

            $active_crops[ $item['crop_id'] ] = $crop;

        } elseif ( 'planned' === $item['status'] ) {

            $planned[] = $label;

            $planned_crops[ $item['crop_id'] ] = $crop;
        }
    }

    $active = array_unique( $active );
    $planned = array_unique( $planned );

    $summary['status'] = 'none';

    if ( $active ) {

        $summary['status'] = 'active';

        $summary['short'] =
            count( $active_crops ) > 1
                ? count( $active_crops ) . ' crops'
                : reset( $active_crops );
        $summary['crop_names'] = array_values( $active_crops );

    } elseif ( $planned ) {

        $summary['status'] = 'planned';

        $summary['short'] =
            count( $planned_crops ) > 1
                ? count( $planned_crops ) . ' crops'
                : reset( $planned_crops );
        $summary['crop_names'] = array_values( $planned_crops );
    }

    $summary['details'] =
        'Currently growing: ' .
        (
            $active
                ? implode( ', ', $active )
                : 'None recorded'
        ) .
        ' | Future planting: ' .
        (
            $planned
                ? implode( ', ', $planned )
                : 'None recorded'
        );

    if ( plot31a_feature_is_composting( $feature_id ) ) {
        $summary['status'] = 'compost';
        $summary['short'] = 'Compost';
        unset( $summary['crop_names'] );
        $summary['details'] = 'Temporary use: composting; ' . $summary['details'];
    }

    return $summary;
}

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
function plot31a_render_public_map() {

    // Temporary restriction during development.
    if ( 'staging' !== wp_get_environment_type() ||
         ! current_user_can( 'manage_options' ) ) {
        return '';
    }

    $view = 'construction';

    $features = plot31a_map_get_features();
    $fields   = plot31a_feature_fields();
    $covers   = plot31a_equipment_current_covers();
    $legend   = plot31a_map_view_legend( $view );

    $mapped = array();

    foreach ( $features as $feature ) {

        $summary = plot31a_map_feature_summary(
            $feature,
            $view,
            $fields,
            $covers
        );

        if ( 'home' === $summary['type'] ) {
            continue;
        }

        $rect = get_post_meta(
            $feature->ID,
            '_plot31a_map_rect',
            true
        );

        if ( ! is_array( $rect ) ||
             count( $rect ) !== 4 ) {
            continue;
        }

        $rect = array_map(
            'absint',
            array_values( $rect )
        );

        if ( ! $rect[2] || ! $rect[3] ) {
            continue;
        }

        $mapped[] = array(
            'feature' => $feature,
            'summary' => $summary,
            'rect'    => $rect,
        );
    }

    if ( empty( $mapped ) ) {
        return '<p>No plot features have been positioned yet.</p>';
    }

    ob_start();

    ?>

    <div class="plot31a-public-map">

        <div style="overflow-x:auto;">

            <svg viewBox="0 0 750 220"
                 xmlns="http://www.w3.org/2000/svg"
                 aria-label="Plot31a construction map"
                 style="display:block; width:100%;
                        min-width:600px; height:auto;">

                <rect x="0" y="0"
                      width="750" height="220"
                      fill="#afd38c"
                      stroke="#6c8252"/>

                <?php foreach ( $mapped as $item ) :

                    $feature = $item['feature'];
                    $summary = $item['summary'];

                    list( $x, $y, $width, $height ) =
                        $item['rect'];

                    $fill =
                        $legend[$summary['status']]['colour']
                        ?? '#f3f1e9';

                    $stroke = $summary['repair']
                        ? '#c67b20'
                        : '#65705b';

                    ?>

                    <g>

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
                                echo $summary['repair'] ? '3' : '1';
                            ?>"
                            rx="3"/>

                        <?php

                        if ( isset( $covers[$feature->ID] ) ) {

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
                            $summary['short']
                        );

                        ?>

                    </g>

                <?php endforeach; ?>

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
    '1.0.0',
    true
);

?>

        <h3>Construction status</h3>

        <div style="display:flex;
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

            <span style="padding:5px 10px;
                         font-size:0.85em;
                         border:3px solid #c67b20;
                         border-radius:4px;">

                Repair or condition issue

            </span>

        </div>

    </div>

    <?php

    return ob_get_clean();
}

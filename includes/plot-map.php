<?php
/**
 * Plot31a - Interactive administration map.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Plot Map administration page.
 */
add_action( 'admin_menu', 'plot31a_register_map_menu', 20 );

function plot31a_register_map_menu() {
    add_submenu_page(
        'plot31a-dashboard',
        'Plot Map',
        'Plot Map',
        'manage_options',
        'plot31a-map',
        'plot31a_render_map_page'
    );
}

/**
 * Approximate initial layout.
 *
 * Each position contains x, y, width and height.
 * These are drawing units, not physical measurements.
 */
function plot31a_initial_map_layout() {

    $layout = array();

    for ( $i = 1; $i <= 7; $i++ ) {
        $layout['bed-' . $i] = array(
            72 + ( $i - 1 ) * 99, 182, 79, 36
        );
    }

    for ( $i = 8; $i <= 14; $i++ ) {
        $layout['bed-' . $i] = array(
            112 + ( $i - 8 ) * 99,
            121,
            14 === $i ? 40 : 79,
            36
        );
    }

    $layout['bed-15'] = array( 211, 60, 40, 36 );

    for ( $i = 16; $i <= 20; $i++ ) {
        $layout['bed-' . $i] = array(
            270 + ( $i - 16 ) * 99, 60, 79, 36
        );
    }

    for ( $i = 21; $i <= 26; $i++ ) {
        $layout['bed-' . $i] = array(
            211 + ( $i - 21 ) * 99,
            1,
            26 === $i ? 40 : 79,
            36
        );
    }

    $layout['polytunnel'] = array( 1, 1, 110, 101 );

    for ( $i = 1; $i <= 3; $i++ ) {
        $layout[ sprintf( 'cb%02d', $i ) ] = array(
            117, 4 + ( $i - 1 ) * 33, 56, 29
        );
    }

    return $layout;
}

/**
 * Retrieve active feature records.
 */
function plot31a_map_get_features() {
    return get_posts( array(
        'post_type' => 'plot31a_feature',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ) );
}

/**
 * Apply initial positions without overwriting saved positions.
 */
add_action(
    'admin_post_plot31a_setup_map',
    'plot31a_setup_map'
);

function plot31a_setup_map() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    check_admin_referer( 'plot31a_setup_map' );

    $layout = plot31a_initial_map_layout();

    foreach ( plot31a_map_get_features() as $feature ) {

        $name = plot31a_normalise_feature_name(
            $feature->post_title
        );

        if ( isset( $layout[ $name ] ) ) {
            add_post_meta(
                $feature->ID,
                '_plot31a_map_rect',
                $layout[ $name ],
                true
            );
        }
    }

    wp_safe_redirect(
        admin_url( 'admin.php?page=plot31a-map' )
    );

    exit;
}

/**
 * Construction status colours.
 */
function plot31a_map_colours() {
    return array(
        'unknown' => '#f3f1e9',
        'planned' => '#e5d4ae',
        'under_construction' => '#e8b964',
        'built' => '#a9c4d6',
        'filled' => '#b8a38a',
        'ready' => '#88ad72',
        'cancelled' => '#e1e1e1',
        'removed' => '#d0d0d0',
        'not_applicable' => '#eeeeee',
    );
}

/**
 * Render the administrator's map.
 */
function plot31a_render_map_page() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $features = plot31a_map_get_features();
    $colours = plot31a_map_colours();
    $fields = plot31a_feature_fields();
    $unpositioned = array();
    $covers = plot31a_equipment_current_covers();

    ?>
    <div class="wrap">
        <h1>Plot31a - Plot Map</h1>

        <p>
            Click a feature to edit its record.
            Colours reflect construction status.
        </p>

        <form method="post"
              action="<?php echo esc_url(
                  admin_url( 'admin-post.php' )
              ); ?>">

            <input type="hidden" name="action"
                   value="plot31a_setup_map">

            <?php wp_nonce_field( 'plot31a_setup_map' ); ?>

            <?php submit_button(
                'Set initial map positions',
                'secondary'
            ); ?>
        </form>

        <div style="max-width:1100px; background:#fff;
                    padding:16px; border:1px solid #ddd;">

            <svg viewBox="0 0 750 220"
                 xmlns="http://www.w3.org/2000/svg"
                 aria-label="Interactive allotment plan"
                 style="width:100%; height:auto;">

                <rect x="0" y="0" width="750" height="220"
                      fill="#afd38c" stroke="#6c8252"/>

                <!-- Existing structures for orientation. -->
                <rect x="0" y="103" width="53" height="30"
                      fill="#b2cedb" stroke="#637c89"/>

                <text x="26.5" y="120" text-anchor="middle"
                      font-size="9">Water butt</text>

                <rect x="0" y="133" width="53" height="86"
                      fill="#c7af94" stroke="#806548"/>

                <text x="26.5" y="177" text-anchor="middle"
                      font-size="12">Shed</text>

                <?php foreach ( $features as $feature ) :

                    $rect = get_post_meta(
                        $feature->ID,
                        '_plot31a_map_rect',
                        true
                    );

                    if ( ! is_array( $rect ) ||
                         count( $rect ) !== 4 ) {
                        $unpositioned[] = $feature;
                        continue;
                    }

                    list( $x, $y, $width, $height ) =
                        array_map( 'absint', array_values( $rect ) );

                    $status = get_post_meta(
                        $feature->ID,
                        '_plot31a_construction_status',
                        true
                    );

                    $condition = get_post_meta(
                        $feature->ID,
                        '_plot31a_physical_condition',
                        true
                    );

                    $fill = $colours[ $status ]
                        ?? $colours['unknown'];

                    $repair = in_array(
                        $condition,
                        array( 'needs_repair', 'under_repair', 'unusable' ),
                        true
                    );

                    $stroke = $repair ? '#c67b20' : '#65705b';

                    $status_label =
                        $fields['construction_status']['options'][$status]
                        ?? 'Unknown';

                    $condition_label =
                        $fields['physical_condition']['options'][$condition]
                        ?? 'Unknown';

                    $accessible_label =
                        $feature->post_title . ': ' .
                        $status_label . ', ' . $condition_label;
if ( isset( $covers[ $feature->ID ] ) ) {

    $cover_material = get_post_meta(
        $covers[ $feature->ID ]->ID,
        '_plot31a_equipment_material',
        true
    );

    $equipment_fields = plot31a_equipment_fields();

    $accessible_label .= ', Cover: ' .
        ( $equipment_fields['material']['options'][ $cover_material ]
            ?? 'Unknown' );
}
                    ?>

                    <a href="<?php echo esc_url(
                        get_edit_post_link( $feature->ID )
                    ); ?>"
                       aria-label="<?php echo esc_attr(
                           $accessible_label
                       ); ?>">

                        <title><?php echo esc_html(
                            $accessible_label
                        ); ?></title>

                        <rect
                            x="<?php echo esc_attr( $x ); ?>"
                            y="<?php echo esc_attr( $y ); ?>"
                            width="<?php echo esc_attr( $width ); ?>"
                            height="<?php echo esc_attr( $height ); ?>"
                            fill="<?php echo esc_attr( $fill ); ?>"
                            stroke="<?php echo esc_attr( $stroke ); ?>"
                            stroke-width="<?php echo $repair ? '3' : '1'; ?>"
                            rx="3"/>
<?php
if ( isset( $covers[ $feature->ID ] ) ) {

    plot31a_render_cover_overlay(
        $covers[ $feature->ID ],
        $x,
        $y,
        $width,
        $height
    );
}
?>
                        <text
                            x="<?php echo esc_attr( $x + $width / 2 ); ?>"
                            y="<?php echo esc_attr( $y + $height / 2 + 3 ); ?>"
                            text-anchor="middle"
                            font-size="<?php echo $width < 50 ? '8' : '11'; ?>"
                            fill="#263124">

                            <?php echo esc_html( $feature->post_title ); ?>

                        </text>

                    </a>

                <?php endforeach; ?>

            </svg>
        </div>

        <h2>Construction status</h2>

        <div style="display:flex; flex-wrap:wrap; gap:8px;">

            <?php foreach ( $colours as $status => $colour ) : ?>

                <span style="padding:6px 12px; border:1px solid #aaa;
                    background:<?php echo esc_attr( $colour ); ?>;">

                    <?php echo esc_html(
                        $fields['construction_status']['options'][$status]
                        ?? $status
                    ); ?>

                </span>

            <?php endforeach; ?>

            <span style="padding:6px 12px; border:3px solid #c67b20;">
                Repair or condition issue
            </span>

        </div>

        <?php if ( ! empty( $unpositioned ) ) : ?>

            <h2>Unpositioned features</h2>

            <ul>
                <?php foreach ( $unpositioned as $feature ) : ?>
                    <li>
                        <a href="<?php echo esc_url(
                            get_edit_post_link( $feature->ID )
                        ); ?>">
                            <?php echo esc_html(
                                $feature->post_title
                            ); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php endif; ?>

        <h2>Feature details</h2>

        <ul>
            <?php foreach ( $features as $feature ) : ?>
                <li>
                    <a href="<?php echo esc_url(
                        get_edit_post_link( $feature->ID )
                    ); ?>">
                        <?php echo esc_html( $feature->post_title ); ?>
                    </a>
                    —
                    <?php
                    $status = get_post_meta(
                        $feature->ID,
                        '_plot31a_construction_status',
                        true
                    );

                    echo esc_html(
                        $fields['construction_status']['options'][$status]
                        ?? 'Unknown'
                    );
                    ?>
                </li>
            <?php endforeach; ?>
        </ul>

    </div>
    <?php
}

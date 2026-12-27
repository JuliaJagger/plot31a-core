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
    
    $layout[ plot31a_normalise_feature_name( 'Shed' ) ] =
        array( 0, 133, 53, 86 );
    
    $layout[ plot31a_normalise_feature_name( 'Water Collection' ) ] =
        array( 0, 103, 53, 30 );
    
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
 * Available map views.
 */
function plot31a_map_views() {

    return array(
        'construction' => 'Construction',
        'development'  => 'Development',
        'growing'      => 'Growing',
    );
}

/**
 * Colours and labels for each map view.
 */
function plot31a_map_view_legend( $view ) {

    if ( 'development' === $view ) {
    
        return array(
            'matches' => array(
                'label' => 'Matches intended type',
                'colour' => '#a8c49a',
            ),
            'upgrade_planned' => array(
                'label' => 'Upgrade planned',
                'colour' => '#e8b964',
            ),
            'planned' => array(
                'label' => 'Not yet built / planned',
                'colour' => '#a9c4d6',
            ),
            'not_specified' => array(
                'label' => 'Intended type not specified',
                'colour' => '#f3f1e9',
            ),
        );
    }

    if ( 'growing' === $view ) {

        return array(
            'active' => array(
                'label' => 'Currently growing',
                'colour' => '#88ad72',
            ),
            'planned' => array(
                'label' => 'Future planting planned',
                'colour' => '#e5d4ae',
            ),
            'none' => array(
                'label' => 'No active or planned crops recorded',
                'colour' => '#f3f1e9',
            ),
            'review' => array(
                'label' => 'Assignments require review',
                'colour' => '#d8c5e6',
            ),
            'compost' => array(
                'label' => 'Compost (temporary bed use)',
                'colour' => '#bd9874',
            ),
            'not_applicable' => array(
                'label' => 'Not a growing location',
                'colour' => '#a6a6a6',
            ),
        );
    }

$fields = plot31a_feature_fields();
$colours = plot31a_map_colours();
$legend = array();

$display_statuses = array(
    'unknown',
    'planned',
    'under_construction',
    'ready',
);

foreach ( $display_statuses as $status ) {

    $legend[$status] = array(
        'label' =>
            $fields['construction_status']['options'][$status]
            ?? $status,
        'colour' => $colours[$status],
    );
}

return $legend;
}

/**
 * Retrieve growing information for the map.
 */
function plot31a_map_growing_summary( $feature_id ) {

    $summary = array(
        'status'  => 'not_applicable',
        'short'   => '',
        'details' => 'Not a growing location',
    );

    if ( ! plot31a_feature_supports_growing(
        $feature_id,
        true
    ) ) {
        return $summary;
    }

    $active = array();
    $planned = array();
    $active_crops = array();
    $planned_crops = array();
    $review = 0;

    $assignments = plot31a_get_location_assignments(
        $feature_id
    );

    foreach ( $assignments as $assignment ) {

        $details = plot31a_assignment_get_details(
            $assignment->ID
        );

        if ( is_wp_error( $details ) ) {
            $review++;
            continue;
        }

        $status = $details['status'];

        if ( ! in_array(
            $status,
            array( 'active', 'planned' ),
            true
        ) ) {
            continue;
        }

        $batch_id = $details['batch_id'];

        $crop_id = absint(
            get_post_meta(
                $batch_id,
                '_plot31a_batch_crop_id',
                true
            )
        );

        $variety_id = absint(
            get_post_meta(
                $batch_id,
                '_plot31a_batch_variety_id',
                true
            )
        );

        $crop = $crop_id
            ? get_the_title( $crop_id )
            : '';

        $crop = $crop ?: 'Unknown crop';

        $variety = $variety_id
            ? get_the_title( $variety_id )
            : '';

        $label = $crop;

        if ( $variety ) {
            $label .= ' (' . $variety . ')';
        }

        if ( 'active' === $status ) {
            $active[] = $label;
            $active_crops[] = $crop;
        } else {
            $planned[] = $label;
            $planned_crops[] = $crop;
        }
    }

    $active = array_unique( $active );
    $planned = array_unique( $planned );

    $active_crops = array_unique( $active_crops );
    $planned_crops = array_unique( $planned_crops );

    $summary['status'] = 'none';

    if ( ! empty( $active ) ) {

        $summary['status'] = 'active';

        $summary['short'] = count( $active_crops ) > 1
            ? count( $active_crops ) . ' crops'
            : reset( $active_crops );

    } elseif ( ! empty( $planned ) ) {

        $summary['status'] = 'planned';

        $summary['short'] = count( $planned_crops ) > 1
            ? count( $planned_crops ) . ' crops'
            : reset( $planned_crops );
    }

    $summary['details'] =
        'Currently growing: ' .
        ( $active ? implode( ', ', $active ) : 'None recorded' ) .
        ' | Future planting: ' .
        ( $planned ? implode( ', ', $planned ) : 'None recorded' );

    if ( $review > 0 ) {

        $summary['status'] = 'review';
        $summary['short'] = 'Review';

        $summary['details'] .=
            ' | Assignments requiring review: ' . $review;
    }

    if ( plot31a_feature_is_composting( $feature_id ) ) {
        $summary['status'] = 'compost';
        $summary['short'] = 'Compost';
        $summary['details'] = 'Temporary use: composting; ' . $summary['details'];
    }

    return $summary;
}

/**
 * Retrieve information about an individual map feature.
 */
function plot31a_map_feature_summary(
    $feature,
    $view,
    $fields,
    $covers
) {

    $id = $feature->ID;

    $status = get_post_meta(
        $id,
        '_plot31a_construction_status',
        true
    );

    $condition = get_post_meta(
        $id,
        '_plot31a_physical_condition',
        true
    );

    $current_type = get_post_meta(
        $id,
        '_plot31a_feature_type',
        true
    );

    $intended_type = get_post_meta(
        $id,
        '_plot31a_intended_feature_type',
        true
    );

    $types = $fields['feature_type']['options'];

    $current_label = $types[$current_type] ?? 'Unknown';

    $intended_label = $types[$intended_type]
        ?? 'Not specified';

    $status_label =
        $fields['construction_status']['options'][$status]
        ?? 'Unknown';

    $condition_label =
        $fields['physical_condition']['options'][$condition]
        ?? 'Unknown';

    $summary = array(
        'status' => plot31a_map_construction_display_status(
    $id,
    $status
),
        'short'  => '',
        'details' =>
            'Construction: ' . $status_label .
            ' | Condition: ' . $condition_label .
            ' | Current type: ' . $current_label .
            ' | Intended type: ' . $intended_label,
        'type' => $current_type,
        'repair' => 'growing' !== $view && in_array(
            $condition,
            array(
                'needs_repair',
                'under_repair',
                'unusable'
            ),
            true
        ),
    );

    if ( 'development' === $view ) {
    
        if ( 'not_yet_built' === $current_type ) {
    
            $summary['status'] = 'planned';
    
            $summary['short'] = 'Not yet built';
    
        } elseif ( 'planned' === $status ) {
    
            $summary['status'] = 'planned';
    
            $summary['short'] = 'Planned';
    
        } elseif ( '' === $intended_type ) {
    
            $summary['status'] = 'not_specified';
    
        } elseif ( $current_type === $intended_type ) {
    
            $summary['status'] = 'matches';
    
            $summary['short'] = $current_label;
    
        } else {
    
            $summary['status'] = 'upgrade_planned';
    
            $summary['short'] = 'Upgrade';
    
            $summary['details'] .= ' | Upgrade planned';
        }
    }

    if ( 'growing' === $view ) {

        $growing = plot31a_map_growing_summary( $id );

        $summary['status'] = $growing['status'];

        $summary['short'] = $growing['short'];

        $summary['details'] .= ' | ' . $growing['details'];
    }

    if ( isset( $covers[$id] ) ) {

        $material = get_post_meta(
            $covers[$id]->ID,
            '_plot31a_equipment_material',
            true
        );

        $equipment_fields = plot31a_equipment_fields();

        $summary['details'] .= ', Cover: ' .
            (
                $equipment_fields['material']['options'][$material]
                ?? 'Unknown'
            );
    }

    return $summary;
}

/**
 * Render an automatically fitting map label.
 */
function plot31a_render_fitted_map_label(
    $title,
    $x,
    $y,
    $width,
    $height,
    $secondary = '',
    $id = '',
    $angle = 0
) {
    // Fit an upright label inside the rotated footprint, rather than rotating its text.
    $cx = $x + $width / 2;
    $cy = $y + $height / 2;
    $r = deg2rad( $angle );
    $c = abs( cos( $r ) );
    $s = abs( sin( $r ) );
    list( $bw, $bh ) = plot31a_scale_bounds( $width, $height, $angle );
    $factor = min( $width / max( 0.0001, $c * $bw + $s * $bh ),
        $height / max( 0.0001, $s * $bw + $c * $bh ) );
    $width = $bw * $factor;
    $height = $bh * $factor;
    $x = $cx - $width / 2;
    $y = $cy - $height / 2;
    ?>

    <text
        <?php if ( $id ) : ?>
            id="<?php echo esc_attr( $id ); ?>"
        <?php endif; ?>

        class="plot31a-fitted-label"
        data-title="<?php echo esc_attr( $title ); ?>"
        data-secondary="<?php echo esc_attr( $secondary ); ?>"
        data-x="<?php echo esc_attr( $x ); ?>"
        data-y="<?php echo esc_attr( $y ); ?>"
        data-width="<?php echo esc_attr( $width ); ?>"
        data-height="<?php echo esc_attr( $height ); ?>"
        x="<?php echo esc_attr( $x + $width / 2 ); ?>"
        y="<?php echo esc_attr( $y + $height / 2 ); ?>"
        <?php if ( $angle ) : ?>
            transform="rotate(<?php echo esc_attr( -$angle ); ?> <?php echo esc_attr( $cx ); ?> <?php echo esc_attr( $cy ); ?>)"
        <?php endif; ?>
        text-anchor="middle"
        dominant-baseline="central"
        font-size="<?php echo $width < 127 ? '20' : '28'; ?>"
        fill="#263124"
        pointer-events="none">

        <?php echo esc_html( $title ); ?>

    </text>

    <?php
}

/**
 * Fit text to the available dimensions.
 */
function plot31a_map_label_script() {
    ?>

    <script>
    (function () {

        const namespace = 'http://www.w3.org/2000/svg';

        window.plot31aFitMapLabel = function (
            label, x, y, width, height
        ) {

            const title =
                label.getAttribute('data-title') || '';

            const secondary =
                label.getAttribute('data-secondary') || '';

            const availableWidth = Math.max(1, width - 10);
            const availableHeight = Math.max(1, height - 10);

            const centreX = x + width / 2;
            const centreY = y + height / 2;

            function measure(text) {

                label.textContent = text;

                return label.getComputedTextLength();
            }

            function wrap(text) {

                if (!text.trim()) {
                    return [];
                }

                const words = text.trim().split(/\s+/);

                const lines = [];

                let line = '';

                for (const word of words) {

                    if (measure(word) > availableWidth) {
                        return null;
                    }

                    const candidate = line
                        ? line + ' ' + word
                        : word;

                    if (
                        line &&
                        measure(candidate) > availableWidth
                    ) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = candidate;
                    }
                }

                if (line) {
                    lines.push(line);
                }

                return lines;
            }

            function findFit(includeSecondary) {

                const maximumSize = width < 127 ? 20 : 28;

                for (
                    let size = maximumSize;
                    size >= 10;
                    size -= 1.25
                ) {

                    label.setAttribute('font-size', size);

                    const titleLines = wrap(title);

                    if (!titleLines) {
                        continue;
                    }

                    let lines = titleLines;

                    if (includeSecondary && secondary) {

                        const extraLines = wrap(secondary);

                        if (!extraLines) {
                            continue;
                        }

                        lines = lines.concat(extraLines);
                    }

                    const lineHeight = size * 1.15;

                    if (
                        lines.length * lineHeight <=
                        availableHeight
                    ) {

                        return {
                            lines: lines,
                            size: size,
                            lineHeight: lineHeight
                        };
                    }
                }

                return null;
            }

            let result = secondary
                ? findFit(true)
                : findFit(false);

            if (secondary && (!result || result.size < 18)) {
                result = findFit(false);
            }

            if (!result) {

                label.setAttribute('font-size', 10);

                const characters = Array.from(title);

                let shortened = title;

                while (
                    characters.length &&
                    measure(shortened) > availableWidth
                ) {
                    characters.pop();
                    shortened = characters.join('') + '…';
                }

                if (
                    measure(shortened) > availableWidth ||
                    availableHeight < 11.5
                ) {
                    shortened = '';
                }

                result = {
                    lines: [shortened],
                    size: 10,
                    lineHeight: 11.5
                };
            }

            label.textContent = '';

            label.setAttribute('font-size', result.size);

            label.setAttribute('x', centreX);
            label.setAttribute('y', centreY);

            const startY =
                centreY -
                (result.lines.length - 1) *
                result.lineHeight / 2;

            result.lines.forEach(function (line, index) {

                const tspan = document.createElementNS(
                    namespace,
                    'tspan'
                );

                tspan.setAttribute('x', centreX);

                tspan.setAttribute(
                    'y',
                    startY + index * result.lineHeight
                );

                tspan.textContent = line;

                label.appendChild(tspan);
            });
        };

        document.querySelectorAll(
            '.plot31a-fitted-label'
        ).forEach(function (label) {

            window.plot31aFitMapLabel(
                label,
                Number(label.getAttribute('data-x')),
                Number(label.getAttribute('data-y')),
                Number(label.getAttribute('data-width')),
                Number(label.getAttribute('data-height'))
            );
        });

    })();
    </script>

    <?php
}

/**
 * Render the administrator's map.
 */
function plot31a_render_map_page() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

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
    $fields = plot31a_feature_fields();
    $covers = plot31a_equipment_current_covers();
    $legend = plot31a_map_view_legend( $view );

    $mapped = array();
    $unpositioned = array();
    $off_plot = array();

    foreach ( $features as $feature ) {
if ( ! plot31a_map_feature_is_visible(
    $feature->ID
) ) {
    continue;
}
        $summary = plot31a_map_feature_summary(
            $feature,
            $view,
            $fields,
            $covers
        );

        if ( 'construction' === $view && 'not_applicable' === $summary['status'] ) continue;

        $item = array(
            'feature' => $feature,
            'summary' => $summary,
        );

        if ( 'home' === $summary['type'] ) {
            $off_plot[] = $item;
            continue;
        }

        $geometry = plot31a_scale_geometry( $feature->ID );
        if ( ! $geometry ) {
            $unpositioned[] = $item;
            continue;
        }
        $item['rect'] = $geometry['rect'];
        $item['geometry'] = $geometry;
        if ( $geometry['estimated'] ) $item['summary']['details'] .= ' | Size estimated: enter feature measurements.';

        $mapped[] = $item;
    }

    $descriptions = array(
        'construction' =>
            'Construction progress, physical condition and covers.',
        'development' =>
            'Current feature types compared with intended feature types.',
        'growing' =>
            'Current crops and future planting, based on growing assignments.',
    );

    ?>

    <div class="wrap">

        <h1>Plot31a - Plot Map</h1>

        <h2 class="nav-tab-wrapper">

            <?php foreach ( $views as $key => $label ) : ?>

                <a href="<?php echo esc_url(
                    add_query_arg(
                        array(
                            'page' => 'plot31a-map',
                            'plot31a_view' => $key
                        ),
                        admin_url( 'admin.php' )
                    )
                ); ?>"
                   class="nav-tab<?php
                       echo $view === $key
                           ? ' nav-tab-active'
                           : '';
                   ?>"
                   <?php if ( $view === $key ) : ?>
                       aria-current="page"
                   <?php endif; ?>>

                    <?php echo esc_html( $label ); ?>

                </a>

            <?php endforeach; ?>

        </h2>

        <p>
            <?php echo esc_html( $descriptions[$view] ); ?>
            Click a feature to edit its overview.
        </p>

        <p>Plot: <?php echo esc_html( plot31a_scale_metres( 1800 ) . ' × ' . plot31a_scale_metres( 570 ) ); ?>.
           Edit positions and estimated feature sizes in the <a href="<?php echo esc_url( admin_url( 'admin.php?page=plot31a-layout' ) ); ?>">Layout Editor</a>.</p>

        <?php if ( 'construction' === $view ) : ?>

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

        <?php endif; ?>

        <div style="max-width:1100px; background:#fff;
                    padding:16px; border:1px solid #ddd;">

            <svg viewBox="<?php echo esc_attr( plot31a_scale_viewbox() ); ?>"
                 xmlns="http://www.w3.org/2000/svg"
                 aria-label="<?php echo esc_attr(
                     $views[$view] . ' allotment map'
                 ); ?>"
                 style="width:100%; height:auto;">

                <?php plot31a_scale_background(); ?>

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

                    $accessible_label =
                        $feature->post_title . ': ' .
                        $summary['details'];

                    ?>

                    <a href="<?php echo esc_url(
                        plot31a_feature_overview_url( $feature->ID )
                    ); ?>"
                       aria-label="<?php echo esc_attr(
                           $accessible_label
                       ); ?>">

                        <title><?php echo esc_html(
                            $accessible_label
                        ); ?></title>

                        <g transform="<?php echo esc_attr( plot31a_scale_transform( $item['geometry'] ) ); ?>">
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

                        ?>

                <?php
                
                plot31a_render_fitted_map_label(
                    $feature->post_title,
                    $x,
                    $y,
                    $width,
                    $height,
                    $summary['short'],
                    '',
                    $item['geometry']['rotation']
                );
                
                ?>

                        <?php plot31a_render_feature_openings( $feature->ID, $x, $y, $width, $height ); ?>
                        </g>
                    </a>

                <?php endforeach; ?>

                <?php plot31a_render_cages( $view ); plot31a_scale_annotations(); ?>
            </svg>
        <?php plot31a_map_label_script(); ?>
        </div>

        <p style="font-size:.9em;">Blue dashed edge = entrance or opening. Dashed non-cage feature outline = needs measurements. Solid magenta outline = built cage. <?php if ( 'growing' !== $view ) : ?>Dotted blue outline = planned cage. <?php endif; ?>Aligned adjoining cages have open shared sides.</p>
        <h2><?php echo esc_html( $views[$view] ); ?> legend</h2>

        <div style="display:flex; flex-wrap:wrap; gap:8px;">

            <?php foreach ( $legend as $entry ) : ?>

                <span style="padding:6px 12px; border:1px solid #aaa;
                    background:<?php echo esc_attr(
                        $entry['colour']
                    ); ?>;">

                    <?php echo esc_html( $entry['label'] ); ?>

                </span>

            <?php endforeach; ?>

<?php if ( 'growing' !== $view ) : ?>

    <span style="padding:6px 12px;
                 border:5px solid #ff0000;">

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

        <?php

        $groups = array(
            'Feature details' => $mapped,
            'Unpositioned features' => $unpositioned,
            'Off-plot growing locations' => $off_plot,
        );

        foreach ( $groups as $heading => $items ) :

            if ( empty( $items ) ) {
                continue;
            }

            ?>

            <h2><?php echo esc_html( $heading ); ?></h2>

            <table class="plot31a-table plot31a-table--data widefat striped">

                <thead>
                    <tr>
                        <th scope="col" style="width:18%;">
                            Feature
                        </th>
                        <th scope="col">Details</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ( $items as $item ) : ?>

                        <tr>

                            <td>

                                <a href="<?php echo esc_url(
                                    plot31a_feature_overview_url(
                                        $item['feature']->ID
                                    )
                                ); ?>">

                                    <?php echo esc_html(
                                        $item['feature']->post_title
                                    ); ?>

                                </a>

                            </td>

                            <td>

                                <?php echo esc_html(
                                    $item['summary']['details']
                                ); ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endforeach; ?>

    </div>

    <?php
}
/**
 * Determine whether a feature should appear on a map.
 */
function plot31a_map_feature_is_visible( $feature_id ) {

    $status = get_post_meta(
        $feature_id,
        '_plot31a_construction_status',
        true
    );

    return ! in_array(
        $status,
        array( 'cancelled', 'removed' ),
        true
    );
}

/**
 * Simplify construction statuses for map display.
 */
function plot31a_map_construction_display_status(
    $feature_id,
    $status
) {

    if ( 'built' === $status ) {

        return plot31a_feature_supports_growing(
            $feature_id,
            true
        )
            ? 'under_construction'
            : 'ready';
    }

    if ( 'filled' === $status ) {
        return 'under_construction';
    }

    return $status ?: 'unknown';
}

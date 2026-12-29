<?php
/**
 * Plot31a - Public Crop Catalogue.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the public crop catalogue shortcode.
 */
add_action(
    'init',
    'plot31a_register_public_crops_shortcode'
);

function plot31a_register_public_crops_shortcode() {

    add_shortcode(
        'plot31a_crops',
        'plot31a_render_public_crops'
    );
}

/**
 * Retrieve crops suitable for public display.
 */
function plot31a_public_get_crops() {

    $crops = array();

    foreach (
        plot31a_overview_get_crops() as $crop
    ) {

        if (
            plot31a_public_growing_record(
                $crop->ID,
                'plot31a_crop'
            )
        ) {

            $crops[] = $crop;
        }
    }

    return $crops;
}

/**
 * Retrieve growing activity by crop.
 */
function plot31a_public_crop_activity_index() {

    $activity = array();

    foreach (
        plot31a_map_get_features() as $feature
    ) {

        if (
            ! plot31a_public_get_feature(
                $feature->ID
            ) ||
            ! plot31a_map_feature_is_visible(
                $feature->ID
            ) ||
            ! plot31a_feature_supports_growing(
                $feature->ID,
                true
            )
        ) {
            continue;
        }

        foreach (
            plot31a_public_growing_items(
                $feature->ID
            ) as $item
        ) {

            $crop_id = $item['crop_id'];

            $status = $item['status'];

            if ( ! isset( $activity[ $crop_id ] ) ) {

                $activity[ $crop_id ] = array(
                    'active'    => 0,
                    'planned'   => 0,
                    'completed' => 0,
                );
            }

            if (
                isset(
                    $activity[ $crop_id ][ $status ]
                )
            ) {

                $activity[ $crop_id ][ $status ]++;
            }
        }
    }

    return $activity;
}

/**
 * Render the public crop catalogue.
 */
function plot31a_render_public_crops( $atts = array() ) {

if ( ! plot31a_public_display_allowed() ) {
    return '';
}
    $atts = shortcode_atts(
        array(
            'feature_page' => '0',
        ),
        $atts,
        'plot31a_crops'
    );

    $feature_page_url = plot31a_public_page_url(
        $atts['feature_page']
    );
    $crop_id = plot31a_seo_request_id( 'crop' );

    if ( $crop_id ) {

        $crop = plot31a_public_growing_record(
            $crop_id,
            'plot31a_crop'
        );

        if ( $crop ) {

            // Card links open the entire diary; row links open one growing batch.
            // Legacy general-discussion email links may still contain a batch ID.
            $general_discussion = plot31a_diary_id( 'plot31a_discussion' ) === $crop_id ||
                plot31a_diary_id( 'plot31a_comment_status' ) === $crop_id;
            if ( ! $general_discussion && ( 1 === plot31a_diary_id( 'plot31a_diary_all' ) || plot31a_diary_id( 'plot31a_diary_batch' ) ) ) {
                return plot31a_render_public_crop_diary( $crop );
            }

            return plot31a_render_public_crop_overview(
                $crop,
                $feature_page_url
            );
        }
    }

    $crops = plot31a_public_get_crops();

    $fields = plot31a_crop_fields();

    $activity = plot31a_public_crop_activity_index();

    $search =
        isset( $_GET['plot31a_crop_search'] ) &&
        is_string( $_GET['plot31a_crop_search'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['plot31a_crop_search']
                )
            )
            : '';

    $group_filter =
        isset( $_GET['plot31a_crop_group'] ) &&
        is_string( $_GET['plot31a_crop_group'] )
            ? sanitize_key(
                wp_unslash(
                    $_GET['plot31a_crop_group']
                )
            )
            : '';

    $status_filter =
        isset( $_GET['plot31a_crop_status'] ) &&
        is_string( $_GET['plot31a_crop_status'] )
            ? sanitize_key(
                wp_unslash(
                    $_GET['plot31a_crop_status']
                )
            )
            : '';

    $group_options = $fields['group']['options'];

    $group_options[''] = 'All crop groups';

    $status_options = array(
        ''          => 'All growing statuses',
        'active'    => 'Currently growing',
        'planned'   => 'Planting planned',
        'completed' => 'Previously grown',
    );

    if (
        ! isset( $group_options[$group_filter] )
    ) {

        $group_filter = '';
    }

    if (
        ! isset( $status_options[$status_filter] )
    ) {

        $status_filter = '';
    }

    $crops = array_values(
        array_filter(
            $crops,
            function ( $crop ) use (
                $search,
                $group_filter,
                $status_filter,
                $activity
            ) {

                if (
                    '' !== $search &&
                    false === stripos(
                        $crop->post_title,
                        $search
                    )
                ) {
                    return false;
                }

                if ( '' !== $group_filter ) {

                    $group = get_post_meta(
                        $crop->ID,
                        '_plot31a_crop_group',
                        true
                    );

                    if ( $group !== $group_filter ) {
                        return false;
                    }
                }

                if ( '' !== $status_filter ) {

                    if (
                        empty(
                            $activity[$crop->ID][$status_filter]
                        )
                    ) {
                        return false;
                    }
                }

                return true;
            }
        )
    );

    ob_start();

    ?>

    <div class="plot31a-public-crops">

        <form method="get"
              action="<?php echo esc_url(
                  get_permalink()
              ); ?>"
              style="display:flex;
                     flex-wrap:wrap;
                     align-items:flex-end;
                     gap:12px;
                     margin-bottom:20px;">

            <?php if (
                isset( $_GET['page_id'] ) &&
                is_string( $_GET['page_id'] )
            ) : ?>

                <input type="hidden"
                       name="page_id"
                       value="<?php echo esc_attr(
                           absint( $_GET['page_id'] )
                       ); ?>">

            <?php endif; ?>

            <div>

                <label for="plot31a_crop_search">
                    Search crops
                </label>

                <input type="search"
                       id="plot31a_crop_search"
                       name="plot31a_crop_search"
                       value="<?php echo esc_attr(
                           $search
                       ); ?>"
                       placeholder="Crop name"
                       style="display:block;
                              padding:10px;">

            </div>

            <div>

                <label for="plot31a_crop_group">
                    Crop group
                </label>

                <select id="plot31a_crop_group"
                        name="plot31a_crop_group"
                        style="display:block;
                               padding:10px;">

                    <?php foreach (
                        $group_options as $key => $label
                    ) : ?>

                        <option
                            value="<?php echo esc_attr(
                                $key
                            ); ?>"
                            <?php selected(
                                $group_filter,
                                $key
                            ); ?>>

                            <?php echo esc_html(
                                $label
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div>

                <label for="plot31a_crop_status">
                    Growing status
                </label>

                <select id="plot31a_crop_status"
                        name="plot31a_crop_status"
                        style="display:block;
                               padding:10px;">

                    <?php foreach (
                        $status_options as $key => $label
                    ) : ?>

                        <option
                            value="<?php echo esc_attr(
                                $key
                            ); ?>"
                            <?php selected(
                                $status_filter,
                                $key
                            ); ?>>

                            <?php echo esc_html(
                                $label
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit"
                    style="padding:10px 18px;
                           background:#526849;
                           color:#fff;
                           border:0;
                           border-radius:5px;
                           cursor:pointer;">

                Apply filters

            </button>

            <a href="<?php echo esc_url(
                remove_query_arg(
                    array(
                        'plot31a_crop_search',
                        'plot31a_crop_group',
                        'plot31a_crop_status',
                    )
                )
            ); ?>">

                Reset filters

            </a>

        </form>

        <p style="font-size:0.85em;">

            <?php echo esc_html(
                count( $crops )
            ); ?> crops found.

        </p>

        <?php if ( empty( $crops ) ) : ?>

            <p>No crops match the selected filters.</p>

        <?php else : ?>

            <div style="display:grid;
                        grid-template-columns:
                            repeat(auto-fill,minmax(210px,1fr));
                        gap:20px;">

                <?php foreach ( $crops as $crop ) :

                    $id = $crop->ID;

                    $group = get_post_meta(
                        $id,
                        '_plot31a_crop_group',
                        true
                    );

                    $group_label =
                        $fields['group']['options'][$group]
                        ?? '';

                    $status = $activity[$id] ?? array();

                    ?>

                    <article class="plot31a-crop-card">
                    <a class="plot31a-crop-card-main" href="<?php echo esc_url(
                        plot31a_seo_detail_url( 'crop', $id, get_permalink( get_queried_object_id() ), plot31a_seo_crop_filters() )
                    ); ?>">

                        <?php if (
                            has_post_thumbnail( $id )
                        ) : ?>

                            <?php echo wp_get_attachment_image(
                                get_post_thumbnail_id( $id ),
                                'medium_large',
                                false,
                                array(
                                    'style' =>
                                        'display:block;
                                         width:100%;
                                         height:auto;
                                         aspect-ratio:4/3;
                                         object-fit:cover;',
                                )
                            ); ?>

                        <?php else : ?>

                            <div style="aspect-ratio:4/3;
                                        display:flex;
                                        align-items:center;
                                        justify-content:center;
                                        background:#f3f1e9;
                                        color:#65705b;">

                                No photograph yet

                            </div>

                        <?php endif; ?>

                        <div style="padding:16px;">

                            <h3 style="margin:0 0 8px;">

                                <?php echo esc_html(
                                    $crop->post_title
                                ); ?>

                            </h3>

                            <?php if (
                                $group &&
                                $group_label
                            ) : ?>

                                <div style="font-size:0.85em;
                                            margin-bottom:10px;">

                                    <?php echo esc_html(
                                        $group_label
                                    ); ?>

                                </div>

                            <?php endif; ?>

                            <?php if (
                                ! empty( $status['active'] )
                            ) : ?>

                                <div style="background:#e5efdc;
                                            color:#385b30;
                                            border-radius:4px;
                                            padding:4px 8px;
                                            margin-top:5px;
                                            font-size:0.8em;">

                                    Currently growing

                                </div>

                            <?php endif; ?>

                            <?php if (
                                ! empty( $status['planned'] )
                            ) : ?>

                                <div style="background:#f1e6c9;
                                            color:#745a29;
                                            border-radius:4px;
                                            padding:4px 8px;
                                            margin-top:5px;
                                            font-size:0.8em;">

                                    Planting planned

                                </div>

                            <?php endif; ?>

                            <?php if (
                                ! empty( $status['completed'] ) &&
                                empty( $status['active'] )
                            ) : ?>

                                <div style="background:#eeeeee;
                                            color:#555;
                                            border-radius:4px;
                                            padding:4px 8px;
                                            margin-top:5px;
                                            font-size:0.8em;">

                                    Previously grown

                                </div>

                            <?php endif; ?>

                        </div>

                    </a>
                    <?php if ( ! empty( $status['active'] ) || ! empty( $status['completed'] ) ) : ?>
                        <a class="plot31a-crop-card-diary" aria-label="<?php echo esc_attr( 'Growing diary for ' . $crop->post_title ); ?>" href="<?php echo esc_url( plot31a_seo_detail_url( 'crop', $id, get_permalink( get_queried_object_id() ), array_merge( plot31a_seo_crop_filters(), array( 'plot31a_diary_all' => 1 ) ) ) . '#plot31a-diary' ); ?>">Growing diary</a>
                    <?php endif; ?>
                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

    <?php

    return ob_get_clean();
}

/** Display the selected crop's diary without repeating the general crop discussion. */
function plot31a_render_public_crop_diary( $crop ) {
    if ( ! plot31a_public_display_allowed() ) return '';
    $all_crops = plot31a_seo_crop_list_url();
    $overview = plot31a_seo_detail_url( 'crop', $crop->ID, get_permalink( get_queried_object_id() ), plot31a_seo_crop_filters() );
    $records = plot31a_public_crop_growing_records( $crop->ID );
    $all = 1 === plot31a_diary_id( 'plot31a_diary_all' );
    $selected = plot31a_diary_id( 'plot31a_diary_batch' );
    ob_start();
    echo '<div class="plot31a-public-crop">';
    echo '<nav class="plot31a-diary-nav" aria-label="Growing diary navigation"><a href="' . esc_url( $all_crops ) . '">← All crops</a> <a href="' . esc_url( $overview ) . '">Crop information</a>';
    if ( ! $all && $selected ) echo ' <a href="' . esc_url( add_query_arg( 'plot31a_diary_all', 1, $overview ) . '#plot31a-diary' ) . '">View all diary entries</a>';
    echo ' <a href="' . esc_url( $overview . '#plot31a-crop-discussion' ) . '">General crop discussion</a></nav>';
    plot31a_render_public_diary( $records, $all, $crop->post_title );
    echo '</div>';
    return ob_get_clean();
}

/**
 * Render an individual public crop overview.
 */
function plot31a_render_public_crop_overview(
    $crop,
    $feature_page_url = ''
) {

    $crop_id = $crop->ID;

    $fields = plot31a_crop_fields();

    $public_fields = array(
        'scientific_name',
        'family',
        'group',
        'lifecycle',
    );

    ob_start();

    ?>

    <div class="plot31a-public-crop">

        <p>

            <a href="<?php echo esc_url(
                plot31a_seo_crop_list_url()
            ); ?>">

                &larr; All crops

            </a>

        </p>

        <h2>

            <?php echo esc_html(
                $crop->post_title
            ); ?>

        </h2>
        <?php plot31a_quick_public_crop( $crop_id ); ?>


        <div style="display:flex;
                    flex-wrap:wrap;
                    align-items:flex-start;
                    gap:24px;">

<div style="flex:0 1 360px;
            max-width:100%;
            min-width:0;">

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
                                 border-radius:10px;',
                        )
                    ); ?>

                <?php else : ?>

                    <div style="background:#f3f1e9;
                                padding:40px 20px;
                                color:#65705b;
                                text-align:center;
                                border-radius:10px;">

                        No photograph yet.

                    </div>

                <?php endif; ?>

            </div>

            <div style="flex:1 1 280px;">

                <h3>Crop information</h3>

                <table class="plot31a-table plot31a-table--data" style="width:100%;">

                    <tbody>

                        <?php foreach (
                            $public_fields as $key
                        ) :

                            $field = $fields[$key];

                            $value = get_post_meta(
                                $crop_id,
                                '_plot31a_crop_' . $key,
                                true
                            );

                            if ( '' === $value ) {
                                continue;
                            }

                            if (
                                isset( $field['options'] )
                            ) {

                                $value =
                                    $field['options'][$value]
                                    ?? 'Not specified';
                            }

                            ?>

                            <tr>

                                <th scope="row"
                                    style="text-align:left;">

                                    <?php echo esc_html(
                                        $field['label']
                                    ); ?>

                                </th>

                                <td>

                                    <?php echo esc_html(
                                        $value
                                    ); ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <?php
        plot31a_render_public_crop_varieties(
            $crop_id
        );

        plot31a_render_public_crop_activity(
            $crop_id,
            $feature_page_url
        );

        plot31a_render_public_crop_harvests(
            $crop_id
        );

        plot31a_render_public_crop_costs(
            $crop_id
        );
        echo '<section class="plot31a-diary" id="plot31a-crop-discussion"><h2>Discuss ' . esc_html( $crop->post_title ) . '</h2>';
        echo '<p>Share general growing advice or ask a question about this crop.</p>';
        plot31a_render_diary_comments( $crop_id );
        echo '</section>';
        ?>

    </div>

    <?php

    return ob_get_clean();
}

/**
 * Retrieve published varieties for a public crop.
 */
function plot31a_public_get_varieties( $crop_id ) {

    if (
        ! plot31a_public_growing_record(
            $crop_id,
            'plot31a_crop'
        )
    ) {
        return array();
    }

    $varieties = get_posts( array(

        'post_type'      => 'plot31a_variety',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',

        'meta_query' => array(

            array(
                'key'     => '_plot31a_variety_crop_id',
                'value'   => absint( $crop_id ),
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
        ),
    ) );

    return array_values(
        array_filter(
            $varieties,
            function ( $variety ) {

                return (bool) plot31a_public_growing_record(
                    $variety->ID,
                    'plot31a_variety'
                );
            }
        )
    );
}

/**
 * Render public crop varieties.
 */
function plot31a_render_public_crop_varieties( $crop_id ) {

    $varieties = plot31a_public_get_varieties(
        $crop_id
    );

    $fields = plot31a_variety_fields();

    ?>

    <section class="plot31a-public-varieties"
             style="margin-top:40px;">

        <h2>Varieties in my catalogue</h2>

        <?php if ( empty( $varieties ) ) : ?>

            <p>No specific varieties recorded yet.</p>

        <?php else : ?>

            <?php foreach ( $varieties as $variety ) :

                $id = $variety->ID;

                $variety_type = get_post_meta(
                    $id,
                    '_plot31a_variety_variety_type',
                    true
                );

                $seed_type = get_post_meta(
                    $id,
                    '_plot31a_variety_seed_type',
                    true
                );

                $seed_label =
                    $fields['seed_type']['options'][$seed_type]
                    ?? '';

                ?>

                <article style="border:1px solid #ddd;
                                border-radius:10px;
                                padding:20px;
                                margin-bottom:16px;">

                    <div style="display:flex;
                                flex-wrap:wrap;
                                align-items:flex-start;
                                gap:20px;">

                        <?php if (
                            has_post_thumbnail( $id )
                        ) : ?>

                            <div style="flex:0 1 140px;">

                                <?php echo wp_get_attachment_image(
                                    get_post_thumbnail_id( $id ),
                                    'medium',
                                    false,
                                    array(
                                        'style' =>
                                            'width:100%;
                                             aspect-ratio:1;
                                             object-fit:cover;
                                             border-radius:8px;',
                                    )
                                ); ?>

                            </div>

                        <?php endif; ?>

                        <div style="flex:1 1 180px;">

                            <h3 style="margin-top:0;">

                                <?php echo esc_html(
                                    $variety->post_title
                                ); ?>

                            </h3>

                            <?php if ( $variety_type ) : ?>

                                <p>

                                    <strong>Variety type:</strong>

                                    <?php echo esc_html(
                                        $variety_type
                                    ); ?>

                                </p>

                            <?php endif; ?>

                            <?php if (
                                $seed_type && $seed_label
                            ) : ?>

                                <p>

                                    <strong>Seed type:</strong>

                                    <?php echo esc_html(
                                        $seed_label
                                    ); ?>

                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                    <?php
                    plot31a_render_public_variety_calendar(
                        $id
                    );

                    plot31a_render_public_variety_requirements(
                        $id
                    );
                    ?>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <?php
}
/**
 * Render a variety's recommended growing calendar.
 */
function plot31a_render_public_variety_calendar( $variety_id ) {

    if (
        ! plot31a_public_growing_record(
            $variety_id,
            'plot31a_variety'
        )
    ) {
        return;
    }

    $months = plot31a_calendar_months();

    $activities = plot31a_variety_calendar_fields();

    $colours = array(
        'sow_under_cover' => '#91b9d3',
        'direct_sow'      => '#88ad72',
        'transplant'      => '#b2c99b',
        'plant_stock'     => '#b8a38a',
        'chit'            => '#c8b6d8',
        'harvest'         => '#e8b964',
    );

    $rows = array();

    foreach ( $activities as $key => $label ) {

        $saved = plot31a_clean_calendar_months(
            get_post_meta(
                $variety_id,
                '_plot31a_variety_calendar_' . $key,
                true
            )
        );

        if ( empty( $saved ) ) {
            continue;
        }

        $rows[] = array(
            'label'  => $label,
            'months' => $saved,
            'colour' => $colours[$key] ?? '#88ad72',
        );
    }

    ?>

    <details style="margin-top:20px;">

        <summary style="cursor:pointer;
                        font-weight:bold;">

            Recommended growing calendar

        </summary>

        <?php if ( empty( $rows ) ) : ?>

            <p>No recommended growing dates recorded yet.</p>

        <?php else : ?>

            <div style="overflow-x:auto;
                        margin-top:15px;">

                <table class="plot31a-table plot31a-table--visual" style="width:100%;
                              min-width:680px;
                              border-collapse:collapse;
                              font-size:0.85em;">

                    <thead>

                        <tr>

                            <th scope="col"
                                style="text-align:left;">

                                Activity

                            </th>

                            <?php foreach ( $months as $month ) : ?>

                                <th scope="col"
                                    style="text-align:center;">

                                    <?php echo esc_html(
                                        $month
                                    ); ?>

                                </th>

                            <?php endforeach; ?>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ( $rows as $row ) : ?>

                            <tr>

                                <th scope="row"
                                    style="text-align:left;
                                           padding:8px;">

                                    <?php echo esc_html(
                                        $row['label']
                                    ); ?>

                                </th>

                                <?php foreach (
                                    $months as $number => $month
                                ) :

                                    $included = in_array(
                                        $number,
                                        $row['months'],
                                        true
                                    );

                                    ?>

                                    <td style="padding:4px;
                                               text-align:center;">

                                        <div style="padding:8px 2px;
                                                    min-width:24px;
                                                    border-radius:3px;
                                                    color:#263124;
                                                    background:<?php
                                                        echo esc_attr(
                                                            $included
                                                                ? $row['colour']
                                                                : '#eeeeee'
                                                        );
                                                    ?>;"

                                             aria-label="<?php
                                                 echo esc_attr(
                                                     $month . ': ' .
                                                     ( $included
                                                         ? 'Recommended'
                                                         : 'Not selected'
                                                     )
                                                 );
                                             ?>">

                                            <?php echo $included
                                                ? '&#10003;'
                                                : '&ndash;';
                                            ?>

                                        </div>

                                    </td>

                                <?php endforeach; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p style="font-size:0.85em;">

                Recommended timing may vary depending
                on weather and growing conditions.
                These are not actual planting or harvest records.

            </p>

        <?php endif; ?>

    </details>

    <?php
}
/**
 * Render publicly available variety growing requirements.
 */
function plot31a_render_public_variety_requirements(
    $variety_id
) {

    if (
        ! plot31a_public_growing_record(
            $variety_id,
            'plot31a_variety'
        )
    ) {
        return;
    }

    $prefix = '_plot31a_variety_requirement_';

    $requirements = array();

    foreach (
        plot31a_variety_requirement_ranges()
        as $key => $field
    ) {

        $min = get_post_meta(
            $variety_id,
            $prefix . $key . '_min',
            true
        );

        $max = get_post_meta(
            $variety_id,
            $prefix . $key . '_max',
            true
        );

        if ( '' === $min && '' === $max ) {
            continue;
        }

        if ( '' !== $min && '' !== $max ) {

            $value = (float) $min === (float) $max
                ? $min
                : $min . ' – ' . $max;

        } elseif ( '' !== $min ) {

            $value = $min;

        } else {

            $value = 'Up to ' . $max;
        }

        $requirements[] = array(
            'label' => $field['label'],
            'value' => $value,
        );
    }

    foreach (
        plot31a_variety_requirement_options()
        as $key => $field
    ) {

        $value = get_post_meta(
            $variety_id,
            $prefix . $key,
            true
        );

        if (
            '' === $value ||
            ! isset( $field['options'][$value] )
        ) {
            continue;
        }

        $requirements[] = array(
            'label' => $field['label'],
            'value' => $field['options'][$value],
        );
    }

    ?>

    <details style="margin-top:15px;">

        <summary style="cursor:pointer;
                        font-weight:bold;">

            Growing requirements

        </summary>

        <?php if ( empty( $requirements ) ) : ?>

            <p>No growing requirements recorded yet.</p>

        <?php else : ?>

            <div style="display:grid;
                        grid-template-columns:
                            repeat(auto-fit,minmax(150px,1fr));
                        gap:12px;
                        margin-top:15px;">

                <?php foreach (
                    $requirements as $requirement
                ) : ?>

                    <div style="border:1px solid #ddd;
                                border-radius:8px;
                                padding:14px;">

                        <div style="font-size:0.85em;">

                            <?php echo esc_html(
                                $requirement['label']
                            ); ?>

                        </div>

                        <strong style="font-size:1.1em;">

                            <?php echo esc_html(
                                $requirement['value']
                            ); ?>

                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </details>

    <?php
}
/**
 * Retrieve public growing assignments for a crop.
 */
function plot31a_public_crop_growing_records( $crop_id = 0 ) {

    $crop_id = absint( $crop_id );

    $records = array();

    foreach (
        plot31a_map_get_features() as $feature
    ) {

        if (
            ! plot31a_public_get_feature(
                $feature->ID
            ) ||
            ! plot31a_map_feature_is_visible(
                $feature->ID
            ) ||
            ! plot31a_feature_supports_growing(
                $feature->ID,
                true
            )
        ) {
            continue;
        }

        foreach (
            plot31a_public_growing_items(
                $feature->ID
            ) as $item
        ) {

            if (
                $crop_id &&
                absint( $item['crop_id'] ) !== $crop_id
            ) {
                continue;
            }

            $item['feature_id'] = $feature->ID;

            $item['feature_name'] =
                $feature->post_title;

            $records[] = $item;
        }
    }

    usort(
        $records,
        function ( $a, $b ) {

            return strcmp(
                $a['start_bounds'][0] ?? '9999-12-31',
                $b['start_bounds'][0] ?? '9999-12-31'
            );
        }
    );

    return $records;
}

/**
 * Render growing activity for a public crop.
 */
function plot31a_render_public_crop_activity(
    $crop_id,
    $feature_page_url = ''
) {

    $records = plot31a_public_crop_growing_records(
        $crop_id
    );

    $groups = array(
        'active'    => array(),
        'planned'   => array(),
        'completed' => array(),
    );

    foreach ( $records as $record ) {

        $status = $record['status'];

        if ( isset( $groups[$status] ) ) {

            $groups[$status][] = $record;
        }
    }

    $headings = array(
        'active'    => 'Currently growing',
        'planned'   => 'Future planting',
        'completed' => 'Growing history',
    );

    ?>

    <section class="plot31a-public-crop-activity"
             style="margin-top:40px;">

        <h2>Growing at Plot31a</h2>

        <?php foreach (
            $groups as $status => $items
        ) : ?>

            <h3>

                <?php echo esc_html(
                    $headings[$status]
                ); ?>

            </h3>

            <?php if ( empty( $items ) ) : ?>

                <p>No records yet.</p>

                <?php continue; ?>

            <?php endif; ?>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data" style="width:100%;
                              min-width:600px;
                              table-layout:fixed;
                              border-collapse:collapse;
                              text-align:left;">

                    <thead>

                        <tr style="border-bottom:1px solid #ddd;">

                            <th scope="col"
                                style="width:18%; text-align:left;">
                                Location
                            </th>

                            <th scope="col"
                                style="width:24%; text-align:left;">
                                Variety
                            </th>

                            <th scope="col"
                                style="width:12%; text-align:left;">
                                Season
                            </th>

                            <th scope="col"
                                style="width:21%; text-align:left;">
                                Start date
                            </th>

                            <th scope="col"
                                style="width:25%; text-align:left;">
                                End date
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ( $items as $item ) : ?>

                            <tr>

                                <td>

                                    <?php if (
                                        $feature_page_url
                                    ) : ?>

                                        <a href="<?php
                                            echo esc_url(
                                                plot31a_seo_detail_url( 'feature', $item['feature_id'], $feature_page_url, array( 'plot31a_view' => 'growing' ) )
                                            );
                                        ?>">

                                            <?php echo esc_html(
                                                $item['feature_name']
                                            ); ?>

                                        </a>

                                    <?php else : ?>

                                        <?php echo esc_html(
                                            $item['feature_name']
                                        ); ?>

                                    <?php endif; ?>
                                    <?php if ( in_array( $status, array( 'active', 'completed' ), true ) ) : ?>
                                        <div><a href="<?php echo esc_url( plot31a_diary_public_link( $item['batch_id'] ) ); ?>">Growing diary</a></div>
                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $item['variety_name']
                                            ?: 'Not specified'
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $item['season']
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
                                        plot31a_public_growing_end_date(
                                            $item
                                        )
                                    ); ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endforeach; ?>

    </section>

    <?php
}
/**
 * Retrieve public harvest records for an individual crop.
 */
function plot31a_public_crop_harvest_records( $crop_id = 0 ) {

    $crop_id = absint( $crop_id );

    if (
        $crop_id &&
        ! plot31a_public_growing_record(
            $crop_id,
            'plot31a_crop'
        )
    ) {
        return array();
    }

    $assignments = array();

    foreach (
        plot31a_public_crop_growing_records(
            $crop_id
        ) as $item
    ) {

        $assignments[ $item['assignment_id'] ] =
            $item['feature_id'];
    }

    if ( empty( $assignments ) ) {
        return array();
    }

    $data = plot31a_harvest_get_records();

    $records = array();

    foreach ( $data['records'] as $record ) {

        $assignment_id = $record['assignment_id'];

        if (
            (
                $crop_id &&
                absint( $record['crop_id'] ) !== $crop_id
            ) ||
            ! isset( $assignments[$assignment_id] ) ||
            absint( $record['location_id'] ) !==
                absint( $assignments[$assignment_id] )
        ) {
            continue;
        }

        if (
            ! plot31a_public_growing_record(
                $record['event_id'],
                'plot31a_event'
            )
        ) {
            continue;
        }

        $records[] = $record;
    }

    return $records;
}
/**
 * Render crop harvest statistics by growing season.
 */
function plot31a_render_public_crop_harvests( $crop_id ) {

    $records = plot31a_public_crop_harvest_records(
        $crop_id
    );

    $seasons = array();

    $total_grams = 0;
    $total_weighed = 0;

    $units = plot31a_harvest_units();

    foreach ( $records as $record ) {

        $season = $record['season'] ?: 'Unknown';

        if ( ! isset( $seasons[$season] ) ) {

            $seasons[$season] = array(
                'harvests'   => 0,
                'weight_g'   => 0,
                'weighed'    => 0,
                'quantities' => array(),
            );
        }

        $seasons[$season]['harvests']++;

        if ( null !== $record['weight_g'] ) {

            $seasons[$season]['weight_g'] +=
                $record['weight_g'];

            $seasons[$season]['weighed']++;

            $total_grams += $record['weight_g'];

            $total_weighed++;
        }

        if ( null !== $record['quantity'] ) {

            $unit = $record['unit'];

            if (
                ! isset(
                    $seasons[$season]['quantities'][$unit]
                )
            ) {

                $seasons[$season]['quantities'][$unit] = 0;
            }

            $seasons[$season]['quantities'][$unit] +=
                $record['quantity'];
        }
    }

    krsort( $seasons );

    ?>

    <section class="plot31a-public-crop-harvests"
             style="margin-top:40px;">

        <h2>Harvests at Plot31a</h2>

        <?php if ( empty( $records ) ) : ?>

            <p>No harvests recorded yet.</p>

        <?php else : ?>

            <div style="display:grid;
                        grid-template-columns:
                            repeat(auto-fit,minmax(160px,1fr));
                        gap:12px;
                        margin-bottom:20px;">

                <div style="border:1px solid #ddd;
                            border-radius:8px;
                            padding:16px;">

                    <div>All-time recorded weight</div>

                    <strong style="font-size:26px;">

                        <?php echo esc_html(
                            $total_weighed
                                ? number_format_i18n(
                                    $total_grams / 1000,
                                    3
                                ) . ' kg'
                                : 'Not recorded'
                        ); ?>

                    </strong>

                </div>

                <div style="border:1px solid #ddd;
                            border-radius:8px;
                            padding:16px;">

                    <div>Total harvest events</div>

                    <strong style="font-size:26px;">

                        <?php echo esc_html(
                            count( $records )
                        ); ?>

                    </strong>

                </div>

                <div style="border:1px solid #ddd;
                            border-radius:8px;
                            padding:16px;">

                    <div>Seasons with harvests</div>

                    <strong style="font-size:26px;">

                        <?php echo esc_html(
                            count( $seasons ) -
                            ( isset( $seasons['Unknown'] )
                                ? 1
                                : 0 )
                        ); ?>

                    </strong>

                </div>

            </div>

            <h3>Harvests by growing season</h3>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data" style="width:100%;
                              min-width:650px;
                              table-layout:fixed;
                              border-collapse:collapse;
                              text-align:left;">

                    <thead>

                        <tr style="border-bottom:1px solid #ddd;">

                            <th scope="col"
                                style="width:15%; text-align:left;">
                                Season
                            </th>

                            <th scope="col"
                                style="width:15%; text-align:left;">
                                Harvests
                            </th>

                            <th scope="col"
                                style="width:25%; text-align:left;">
                                Recorded weight
                            </th>

                            <th scope="col"
                                style="width:25%; text-align:left;">
                                Recorded quantity
                            </th>

                            <th scope="col"
                                style="width:20%; text-align:left;">
                                Harvests weighed
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $seasons as $season => $item
                        ) : ?>

                            <tr>

                                <td>

                                    <?php echo esc_html(
                                        $season
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $item['harvests']
                                    ); ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $item['weighed']
                                            ? number_format_i18n(
                                                $item['weight_g'] / 1000,
                                                3
                                            ) . ' kg'
                                            : 'Not recorded'
                                    ); ?>

                                </td>

                                <td>

                                    <?php if (
                                        empty( $item['quantities'] )
                                    ) : ?>

                                        Not recorded

                                    <?php else : ?>

                                        <?php foreach (
                                            $item['quantities']
                                            as $unit => $quantity
                                        ) : ?>

                                            <div>

                                                <?php echo esc_html(
                                                    number_format_i18n(
                                                        $quantity
                                                    ) . ' ' .
                                                    strtolower(
                                                        $units[$unit]
                                                        ?? $unit
                                                    )
                                                ); ?>

                                            </div>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php echo esc_html(
                                        $item['weighed'] . ' of ' .
                                        $item['harvests']
                                    ); ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p style="font-size:0.85em;">

                Harvests are grouped by their associated
                growing season, not necessarily the
                calendar year in which they were harvested.

                Recorded weights may not represent
                the full harvest.

            </p>

        <?php endif; ?>

    </section>

    <?php
}
/**
 * Retrieve public crop cost and performance summaries.
 */
function plot31a_public_crop_performance_summaries(
    $crop_id = 0
) {

    $crop_id = absint( $crop_id );

    if (
        $crop_id &&
        ! plot31a_public_growing_record(
            $crop_id,
            'plot31a_crop'
        )
    ) {
        return array();
    }

    $purchases = plot31a_expense_get_purchase_records();

    $public_purchases = array_values(
        array_filter(
            $purchases,
            function ( $purchase ) {

                return (bool) plot31a_public_growing_record(
                    $purchase['purchase_id'],
                    'plot31a_purchase'
                );
            }
        )
    );

    $data = plot31a_harvest_get_records();

    $complete = plot31a_get_crop_performance_summaries(
        $purchases,
        $data['records']
    );

    $public = plot31a_get_crop_performance_summaries(
        $public_purchases,
        plot31a_public_crop_harvest_records(
            $crop_id
        )
    );

    $records = array();

    foreach ( $public as $key => $record ) {

        if (
            (
                $crop_id &&
                absint( $record['crop_id'] ) !== $crop_id
            ) ||
            ! plot31a_public_growing_record(
                $record['crop_id'],
                'plot31a_crop'
            )
        ) {
            continue;
        }

        $full = $complete[$key] ?? null;

        $record['rate_comparable'] =
            $full &&
            $record['cost_recorded'] ===
                $full['cost_recorded'] &&
            $record['total_pence'] ===
                $full['total_pence'] &&
            $record['harvest_count'] ===
                $full['harvest_count'];

        $records[] = $record;
    }

    return $records;
}
/**
 * Display a public crop cost rate where comparable.
 */
function plot31a_public_crop_cost_rate(
    $record,
    $basis
) {

    if ( empty( $record['rate_comparable'] ) ) {

        return 'Not available';
    }

    if ( empty( $record['cost_recorded'] ) ) {

        return 'Not recorded';
    }

    if (
        'kg' === $basis &&
        $record['weighed'] > 0 &&
        $record['weighed'] < $record['harvest_count']
    ) {

        return 'Incomplete weight records';
    }

    if (
        'unit' === $basis &&
        $record['quantity_recorded'] > 0 &&
        $record['quantity_recorded'] <
            $record['harvest_count']
    ) {

        return 'Incomplete quantity records';
    }

    return plot31a_crop_cost_rate_display(
        $record,
        $basis
    );
}
/**
 * Render public crop expenditure by growing season.
 */
function plot31a_render_public_crop_costs( $crop_id ) {

    $records =
        plot31a_public_crop_performance_summaries(
            $crop_id
        );

    $columns = array(
        'season'             => 'Growing season',
        'seed_pence'         => 'Seeds and plants',
        'other_pence'        => 'Other direct costs',
        'total_pence'        => 'Total direct cost',
        'weight_g'           => 'Recorded weight',
        'recorded_quantity'  => 'Recorded quantity',
        'cost_per_kg'        => 'Direct cost/kg',
        'cost_per_unit'      => 'Direct cost/unit',
    );

    ?>

    <section class="plot31a-public-crop-costs"
             style="margin-top:40px;">

        <h2>Growing costs</h2>

        <p>
            Direct expenditure allocated to this crop
            by growing season.
        </p>

        <?php if ( empty( $records ) ) : ?>

            <p>No expenditure or harvests recorded yet.</p>

        <?php else : ?>

            <div style="overflow-x:auto;">

                <table class="plot31a-table plot31a-table--data" style="width:100%;
                              min-width:1000px;
                              table-layout:fixed;
                              border-collapse:collapse;
                              text-align:left;">

                    <thead>

                        <tr style="border-bottom:1px solid #ddd;">

                            <?php foreach (
                                $columns as $label
                            ) : ?>

                                <th scope="col"
                                    style="text-align:left;
                                           padding:8px;">

                                    <?php echo esc_html(
                                        $label
                                    ); ?>

                                </th>

                            <?php endforeach; ?>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ( $records as $record ) : ?>

                            <tr style="border-bottom:1px solid #eee;">

                                <?php foreach (
                                    $columns as $key => $label
                                ) :

                                    if ( 'season' === $key ) {

                                        $value = $record['season']
                                            ?: 'Unknown';

                                    } elseif (
                                        'cost_per_kg' === $key
                                    ) {

                                        $value =
                                            plot31a_public_crop_cost_rate(
                                                $record,
                                                'kg'
                                            );

                                    } elseif (
                                        'cost_per_unit' === $key
                                    ) {

                                        $value =
                                            plot31a_public_crop_cost_rate(
                                                $record,
                                                'unit'
                                            );

                                    } else {

                                        $value =
                                            plot31a_crop_performance_value(
                                                $record,
                                                $key
                                            );
                                    }

                                    ?>

                                    <td style="padding:8px;
                                               vertical-align:top;">

                                        <?php echo esc_html(
                                            $value
                                        ); ?>

                                        <?php if (
                                            'total_pence' === $key
                                        ) : ?>

                                            <?php if (
                                                $record['estimated_pence'] > 0
                                            ) : ?>

                                                <div style="font-size:0.75em;">

                                                    Includes estimated:

                                                    <?php echo esc_html(
                                                        '£' .
                                                        plot31a_expense_display_amount(
                                                            $record['estimated_pence']
                                                        )
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>

                                            <?php if (
                                                $record['unreconciled_pence'] > 0
                                            ) : ?>

                                                <div style="font-size:0.75em;">

                                                    Includes provisional:

                                                    <?php echo esc_html(
                                                        '£' .
                                                        plot31a_expense_display_amount(
                                                            $record['unreconciled_pence']
                                                        )
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p style="font-size:0.85em;">

                Direct growing costs exclude shared supplies,
                bed construction, maintenance and general
                plot expenditure.

            </p>

            <p style="font-size:0.85em;">

                Estimated and provisional expenditure is already
                included in the total and may overlap.
                Cost rates are shown only where expenditure
                and harvest records are comparable.

                Figures represent recorded expenditure and
                harvests to date.

            </p>

        <?php endif; ?>

    </section>

    <?php
}

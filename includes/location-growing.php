<?php
/**
 * Plot31a - Growing Information by Location.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrieve assignments associated with a growing location.
 */
function plot31a_get_location_assignments( $location_id ) {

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
        'fields'         => 'ids',
        'meta_key'       => '_plot31a_event_to_id',
        'meta_value'     => absint( $location_id ),
    ) );

    if ( empty( $event_ids ) ) {
        return array();
    }

    return get_posts( array(
        'post_type'      => 'plot31a_assignment',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => array(
            array(
                'key'     => '_plot31a_assignment_start_event_id',
                'value'   => $event_ids,
                'compare' => 'IN',
                'type'    => 'NUMERIC',
            ),
        ),
    ) );
}

/**
 * Register the growing information meta box.
 */
add_action(
    'add_meta_boxes_plot31a_feature',
    'plot31a_add_location_growing_box'
);

function plot31a_add_location_growing_box() {

    add_meta_box(
        'plot31a_location_growing',
        'Growing Information',
        'plot31a_render_location_growing',
        'plot31a_feature',
        'normal',
        'default'
    );
}

/**
 * Render growing information for a plot feature.
 */
function plot31a_render_location_growing( $post ) {

if ( ! plot31a_feature_supports_growing(
    $post->ID,
    true
) ) {

        echo '<p>This feature is not recorded as a growing location.</p>';

        return;
    }

echo '<div style="
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin:15px 0 25px;
">';

printf(
    '<a class="button button-primary" href="%s">
        Plan planting
    </a>',
    esc_url(
        plot31a_planting_workflow_url(
            $post->ID,
            'planned'
        )
    )
);

if ( plot31a_event_location_is_available(
    $post->ID,
    'actual'
) ) {

    printf(
        '<a class="button" href="%s">
            Record planting
        </a>',
        esc_url(
            plot31a_planting_workflow_url(
                $post->ID,
                'actual'
            )
        )
    );

} else {

    echo '<p class="description">
        This location is available for future planting
        plans only, until it becomes an existing
        growing location.
    </p>';
}

echo '</div>';
    
    $assignments = plot31a_get_location_assignments(
        $post->ID
    );

    $groups = array(
        'active'    => array(),
        'planned'   => array(),
        'completed' => array(),
        'cancelled' => array(),
    );

    $review = array();

    foreach ( $assignments as $assignment ) {

        $details = plot31a_assignment_get_details(
            $assignment->ID
        );

        if ( is_wp_error( $details ) ) {

            $review[] = array(
                'id'      => $assignment->ID,
                'message' => $details->get_error_message(),
            );

            continue;
        }

        $status = $details['status'];

        if ( isset( $groups[ $status ] ) ) {

            $details['assignment_id'] = $assignment->ID;

            $groups[ $status ][] = $details;
        }
    }

    $headings = array(
        'active'    => 'Currently growing',
        'planned'   => 'Future planting',
        'completed' => 'Growing history',
        'cancelled' => 'Cancelled planting',
    );

    foreach ( $groups as $status => $items ) {

        printf(
            '<h3>%s (%d)</h3>',
            esc_html( $headings[ $status ] ),
            count( $items )
        );

        if ( empty( $items ) ) {

            echo '<p>No growing activity recorded.</p>';

            continue;
        }

        plot31a_render_location_assignment_table(
            $items
        );
    }

    if ( ! empty( $review ) ) {

        echo '<h3>Assignments requiring review</h3>';

        echo '<ul>';

        foreach ( $review as $item ) {

            printf(
                '<li><a href="%s">%s</a> — %s</li>',
                esc_url(
                    get_edit_post_link( $item['id'] )
                ),
                esc_html(
                    get_the_title( $item['id'] )
                ),
                esc_html( $item['message'] )
            );
        }

        echo '</ul>';
    }
}

/**
 * Render a table of location assignments.
 */
function plot31a_render_location_assignment_table( $items ) {

    $units = plot31a_event_units();

    ?>

    <div style="overflow-x:auto;">

        <table class="plot31a-table plot31a-table--data widefat striped">

            <thead>
                <tr>
                    <th scope="col">Crop / variety</th>
                    <th scope="col">Season</th>
                    <th scope="col">Start date</th>
                    <th scope="col">End date</th>
                    <th scope="col">Initial quantity</th>
                    <th scope="col">Bed section</th>
                    <th scope="col">Records</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ( $items as $item ) :

                    $batch_id = $item['batch_id'];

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

                    $season = get_post_meta(
                        $batch_id,
                        '_plot31a_batch_season',
                        true
                    );

                    $crop_name = $crop_id
                        ? get_the_title( $crop_id )
                        : 'Unknown crop';

                    $variety_name = $variety_id
                        ? get_the_title( $variety_id )
                        : '';

                    $quantity = '' !== $item['quantity']
                        ? trim(
                            $item['quantity'] . ' ' .
                            ( $units[ $item['unit'] ] ?? '' )
                        )
                        : 'Unknown';

                    $end_date = plot31a_event_display_date(
                        $item['end_date']
                    );

                    if ( $item['end_event_id'] ) {

                        $end_state = get_post_meta(
                            $item['end_event_id'],
                            '_plot31a_event_state',
                            true
                        );

                        if (
                            'planned' === $end_state &&
                            $end_date
                        ) {
                            $end_date .= ' (planned)';
                        }
                    }

                    ?>

                    <tr>

                        <td>

<strong>

    <?php if (
        'plot31a_crop' === get_post_type( $crop_id ) &&
        'publish' === get_post_status( $crop_id )
    ) : ?>

        <a href="<?php echo esc_url(
            plot31a_crop_overview_url(
                $crop_id,
                $season
            )
        ); ?>">

            <?php echo esc_html( $crop_name ); ?>

        </a>

    <?php else : ?>

        <?php echo esc_html( $crop_name ); ?>

    <?php endif; ?>

</strong>

                            <?php if ( $variety_name ) : ?>

                                <br>

                                <?php echo esc_html(
                                    $variety_name
                                ); ?>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?php echo esc_html( $season ); ?>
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

    <?php if (
        in_array(
            $item['status'],
            array( 'active', 'planned' ),
            true
        )
    ) :

        $expected = get_post_meta(
            $item['assignment_id'],
            '_plot31a_assignment_expected_clearance',
            true
        );

        if ( $expected ) :
    ?>

        <br>

        <span style="color:#646970;">

            Expected:

            <?php echo esc_html(
                plot31a_event_display_date(
                    $expected
                )
            ); ?>

        </span>

        <?php endif; ?>

    <?php endif; ?>

</td>

                        <td>
                            <?php echo esc_html( $quantity ); ?>
                        </td>

                        <td>
                            <?php echo esc_html(
                                $item['section'] ?: 'Not specified'
                            ); ?>
                        </td>

                        <td>

                            <?php plot31a_diary_admin_links( $item ); ?>
                            <details>
                                <summary>Advanced records</summary>
                                <a href="<?php echo esc_url( get_edit_post_link( $batch_id ) ); ?>">Batch</a>
                                <br>
                                <a href="<?php echo esc_url( get_edit_post_link( $item['assignment_id'] ) ); ?>">Assignment</a>
                            </details>
                            <?php if ( in_array(
    $item['status'],
    array( 'active', 'planned' ),
    true
) ) : ?>

    <br>

    <a href="<?php echo esc_url(
        plot31a_transplant_workflow_url(
            $item['assignment_id'],
            'planned'
        )
    ); ?>">

        Plan transplanting

    </a>

<?php endif; ?>

<?php if (
    'active' === $item['status']
) : ?>

    <br>

    <a href="<?php echo esc_url(
        plot31a_transplant_workflow_url(
            $item['assignment_id'],
            'actual'
        )
    ); ?>">

        Record transplanting

    </a>
<br>

<a href="<?php echo esc_url(
    plot31a_record_clearance_url(
        $item['assignment_id']
    )
); ?>">

    Record clearance

</a>
<?php endif; ?>
<?php if ( in_array(
    $item['status'],
    array( 'active', 'planned' ),
    true
) ) : ?>

    <br>

    <a href="<?php echo esc_url(
        plot31a_clearance_editor_url(
            $item['assignment_id']
        )
    ); ?>">

        Edit expected clearance

    </a>

<?php endif; ?>
<?php if (
    'planned' === $item['status'] &&
    in_array(
        get_post_meta(
            $item['start_event_id'],
            '_plot31a_event_type',
            true
        ),
        array( 'sown', 'planted', 'transplanted' ),
        true
    )
) : ?>

    <br>

    <a class="button button-small"
       style="margin-top:6px;"
       href="<?php echo esc_url(
           plot31a_planting_completion_url(
               $item['assignment_id']
           )
       ); ?>">

        Mark as actual

    </a>
<br>

<a href="<?php echo esc_url(
    plot31a_plan_revision_url(
        $item['assignment_id']
    )
); ?>">

    Revise plan

</a>
<?php endif; ?>
                            
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}

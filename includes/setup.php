<?php
/**
 * Plot31a - Initial feature setup.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Display the initialisation button.
 */
add_action( 'admin_notices', 'plot31a_setup_notice' );

function plot31a_setup_notice() {

    $screen = get_current_screen();

    if ( ! $screen ||
         'edit-plot31a_feature' !== $screen->id ||
         ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( isset( $_GET['plot31a_setup_created'] ) ) {
        printf(
            '<div class="notice notice-info is-dismissible"><p>
            Plot31a setup: %d created, %d already existed, %d failed.
            </p></div>',
            absint( $_GET['plot31a_setup_created'] ),
            absint( $_GET['plot31a_setup_skipped'] ?? 0 ),
            absint( $_GET['plot31a_setup_failed'] ?? 0 )
        );
    }

    if ( get_option( 'plot31a_initial_features_complete' ) ) {
        return;
    }
    ?>
    <div class="notice notice-info">
        <h3>Set up your allotment</h3>
        <p>
            Create the initial 26 beds, polytunnel and
            three compost bins. Existing records will be preserved.
        </p>
        <form method="post"
              action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action"
                   value="plot31a_initialise_features">
            <?php wp_nonce_field( 'plot31a_initialise_features' ); ?>
            <?php submit_button( 'Create initial plot features' ); ?>
        </form>
    </div>
    <?php
}

/**
 * Normalise existing names for matching.
 * Bed 1 and Bed 01 are treated as equivalent.
 */
function plot31a_normalise_feature_name( $name ) {

    $name = strtolower( trim( $name ) );

    if ( preg_match( '/^bed\s*0*(\d+)$/', $name, $matches ) ) {
        return 'bed-' . (int) $matches[1];
    }

    return $name;
}

/**
 * Create the initial feature records.
 */
add_action(
    'admin_post_plot31a_initialise_features',
    'plot31a_initialise_features'
);

function plot31a_initialise_features() {

    if ( ! current_user_can( 'manage_options' ) ||
         'POST' !== $_SERVER['REQUEST_METHOD'] ) {
        wp_die( 'Access denied.' );
    }

    check_admin_referer( 'plot31a_initialise_features' );

    $return_url = admin_url(
        'edit.php?post_type=plot31a_feature'
    );

    if ( get_option( 'plot31a_initial_features_complete' ) ) {
        wp_safe_redirect( $return_url );
        exit;
    }

    if ( ! add_option( 'plot31a_setup_lock', time(), '', false ) ) {
        wp_die( 'Feature setup is already in progress.' );
    }

    $created = 0;
    $skipped = 0;
    $failed = 0;

    try {

        $features = array();

        for ( $i = 1; $i <= 26; $i++ ) {
            $features[] = array(
                'name' => sprintf( 'Bed %02d', $i ),
                'type' => 'raised_bed',
                'status' => 'unknown',
            );
        }

        $features[] = array(
            'name' => 'Polytunnel',
            'type' => 'polytunnel',
            'status' => 'unknown',
        );

        for ( $i = 1; $i <= 3; $i++ ) {
            $features[] = array(
                'name' => sprintf( 'CB%02d', $i ),
                'type' => 'compost_bin',
                'status' => 'planned',
            );
        }

        $existing_posts = get_posts( array(
            'post_type' => 'plot31a_feature',
            'post_status' => array(
                'publish', 'draft', 'private',
                'pending', 'future', 'trash'
            ),
            'posts_per_page' => -1,
        ) );

        $existing_names = array();

        foreach ( $existing_posts as $post ) {
            $existing_names[] = plot31a_normalise_feature_name(
                $post->post_title
            );
        }

        foreach ( $features as $feature ) {

            $normalised_name = plot31a_normalise_feature_name(
                $feature['name']
            );

            if ( in_array(
                $normalised_name,
                $existing_names,
                true
            ) ) {
                $skipped++;
                continue;
            }

            $post_id = wp_insert_post(
                array(
                    'post_title' => $feature['name'],
                    'post_type' => 'plot31a_feature',
                    'post_status' => 'publish',
                    'meta_input' => array(
                        '_plot31a_feature_type' => $feature['type'],
                        '_plot31a_construction_status' => $feature['status'],
                        '_plot31a_physical_condition' =>
                            'planned' === $feature['status']
                            ? 'not_applicable'
                            : 'unknown',
                    ),
                ),
                true
            );

            if ( is_wp_error( $post_id ) || ! $post_id ) {
                $failed++;
            } else {
                $created++;
                $existing_names[] = $normalised_name;
            }
        }

        if ( 0 === $failed ) {
            update_option(
                'plot31a_initial_features_complete',
                true,
                false
            );
        }

    } finally {
        delete_option( 'plot31a_setup_lock' );
    }

    wp_safe_redirect( add_query_arg(
        array(
            'plot31a_setup_created' => $created,
            'plot31a_setup_skipped' => $skipped,
            'plot31a_setup_failed' => $failed,
        ),
        $return_url
    ) );

    exit;
}

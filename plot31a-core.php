<?php
/**
 * Plugin Name: Plot31a Core
 * Description: Custom allotment management functionality for Plot31a.
 * Version: 1.5.5
 * Author: Plot31a
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Text Domain: plot31a-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Control access to public Plot31a displays.
 */
function plot31a_public_display_allowed() {

    $environment = wp_get_environment_type();

    $host = wp_parse_url(
        home_url(),
        PHP_URL_HOST
    );

    if (
        'staging' === $environment &&
        'staging.plot31a.co.uk' === $host
    ) {
        return current_user_can( 'manage_options' );
    }

    if (
        'production' !== $environment ||
        ! in_array(
            $host,
            array(
                'plot31a.co.uk',
                'www.plot31a.co.uk'
            ),
            true
        )
    ) {
        return false;
    }

    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }

    return defined( 'PLOT31A_PUBLIC_ENABLED' ) &&
           true === PLOT31A_PUBLIC_ENABLED;
}

require_once __DIR__ . '/includes/setup.php';
require_once __DIR__ . '/includes/plot-features.php';
require_once __DIR__ . '/includes/map-scale.php';
require_once __DIR__ . '/includes/plot-map.php';
require_once __DIR__ . '/includes/public-plot-map.php';
require_once __DIR__ . '/includes/equipment.php';
require_once __DIR__ . '/includes/cages.php';
require_once __DIR__ . '/includes/layout-editor.php';
require_once __DIR__ . '/includes/crops.php';
require_once __DIR__ . '/includes/crop-setup.php';
require_once __DIR__ . '/includes/varieties.php';
require_once __DIR__ . '/includes/growing-batches.php';
require_once __DIR__ . '/includes/growing-events.php';
require_once __DIR__ . '/includes/location-assignments.php';
require_once __DIR__ . '/includes/location-growing.php';
require_once __DIR__ . '/includes/feature-overview.php';
require_once __DIR__ . '/includes/public-feature-overview.php';
require_once __DIR__ . '/includes/growing-timeline.php';
require_once __DIR__ . '/includes/public-growing.php';
require_once __DIR__ . '/includes/harvests.php';
require_once __DIR__ . '/includes/expenses.php';
require_once __DIR__ . '/includes/expense-items.php';
require_once __DIR__ . '/includes/expense-allocations.php';
require_once __DIR__ . '/includes/expense-reports.php';
require_once __DIR__ . '/includes/crop-costs.php';
require_once __DIR__ . '/includes/crop-overview.php';
require_once __DIR__ . '/includes/public-crops.php';
require_once __DIR__ . '/includes/public-expenses.php';
require_once __DIR__ . '/includes/planting-workflow.php';
require_once __DIR__ . '/includes/transplant-workflow.php';
require_once __DIR__ . '/includes/growing-planner.php';
require_once __DIR__ . '/includes/growing-diary.php';
require_once __DIR__ . '/includes/diary-notifications.php';
require_once __DIR__ . '/includes/public-seo.php';
require_once __DIR__ . '/includes/composting.php';
require_once __DIR__ . '/includes/quick-record.php';
require_once __DIR__ . '/includes/record-growing.php';


/**
 * Shared table presentation for Plot31a tables only.
 * Normal WordPress tables and graphical calendars retain their styling.
 */
function plot31a_enqueue_table_styles() {

    wp_enqueue_style(
        'plot31a-tables',
        plugins_url( 'assets/css/tables.css', __FILE__ ),
        array(),
        '1.0.1'
    );
}

add_action( 'admin_enqueue_scripts', 'plot31a_enqueue_table_styles' );
add_action( 'wp_enqueue_scripts', 'plot31a_enqueue_table_styles' );
function plot31a_enqueue_diary_styles() {
    wp_enqueue_style( 'plot31a-diary', plugins_url( 'assets/css/diary.css', __FILE__ ), array(), '1.5.1' );
}
add_action( 'admin_enqueue_scripts', 'plot31a_enqueue_diary_styles' );
add_action( 'wp_enqueue_scripts', 'plot31a_enqueue_diary_styles' );

add_action( 'admin_menu', 'plot31a_register_admin_menu' );

function plot31a_register_admin_menu() {
    add_menu_page(
        'Plot31a Dashboard',
        'Plot31a',
        'manage_options',
        'plot31a-dashboard',
        'plot31a_render_dashboard',
        'dashicons-carrot',
        25
    );
}

function plot31a_render_dashboard() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    global $submenu;

    /*
     * Retrieve existing Plot31a administration links.
     */
    $links = array();

    foreach (
        $submenu['plot31a-dashboard'] ?? array()
        as $item
    ) {

        if ( ! current_user_can( $item[1] ) ) {
            continue;
        }

        $label = trim(
            wp_strip_all_tags( $item[0] )
        );

        $slug = $item[2];

        if ( preg_match(
            '/^[a-z0-9_-]+\.php(?:\?|$)/i',
            $slug
        ) ) {

            $url = admin_url( $slug );

        } else {

            $url = add_query_arg(
                'page',
                $slug,
                admin_url( 'admin.php' )
            );
        }

        $links[ $label ] = $url;
    }

    /*
     * Quick recording actions.
     */

    $links['Plan planting'] =
    plot31a_planting_workflow_url(
        0,
        'planned'
    );
$links['Plan transplanting'] =
    plot31a_transplant_workflow_url(
        0,
        'planned'
    );

$links['Record transplanting'] =
    plot31a_transplant_workflow_url(
        0,
        'actual'
    );
$links['Record planting'] =
    plot31a_planting_workflow_url(
        0,
        'actual'
    );
    
    $links['Record a harvest'] = admin_url(
        'post-new.php?post_type=plot31a_event'
    );

    $links['Record a purchase'] = admin_url(
        'post-new.php?post_type=plot31a_purchase'
    );

    /*
     * Existing WordPress content.
     */
    $links['Write journal entry'] = admin_url(
        'post-new.php'
    );

    $links['Manage journal entries'] = admin_url(
        'edit.php'
    );

    $links['Write a recipe'] = admin_url(
        'post-new.php'
    );

    $links['Write a building article'] = admin_url(
        'post-new.php'
    );

    /*
     * Connect to the existing Recipes category.
     */
    $recipe_category = get_category_by_slug(
        'recipes'
    );

    if ( $recipe_category ) {

        $links['Manage recipes'] = add_query_arg(
            'cat',
            $recipe_category->term_id,
            admin_url( 'edit.php' )
        );

        $recipe_url = get_category_link(
            $recipe_category->term_id
        );

        if ( ! is_wp_error( $recipe_url ) ) {

            $links['Browse recipes'] = $recipe_url;
        }
    }

    /*
     * Connect to an existing Building category,
     * if one can be identified.
     */
    $building_category = get_category_by_slug(
        'building'
    );

    if ( ! $building_category ) {

        $building_category = get_category_by_slug(
            'building-things'
        );
    }

    if ( $building_category ) {

        $links['Manage building articles'] = add_query_arg(
            'cat',
            $building_category->term_id,
            admin_url( 'edit.php' )
        );
    }

    /*
     * Dashboard sections.
     */
    $groups = array(

        'The Plot' => array(
            'icon' => 'dashicons-location-alt',
            'items' => array(
                'Plot Map',
                'Plot Features',
                'Feature Overview',
                'Equipment',
                'Layout Editor',
            ),
        ),

        'Growing' => array(
            'icon' => 'dashicons-palmtree',
            'items' => array(
                'Growing Planner',
                'Quick observation',
                'Composting',
                'Plan planting',
                'Record growing activity',
                'Plan transplanting',
                'Crop Overview',
                'Crop Catalogue',
                'Crop Varieties',

            ),
        ),

        'Harvests' => array(
            'icon' => 'dashicons-carrot',
            'items' => array(
                'Record a harvest',
                'Harvests',
            ),
            'description' =>
                'Select Harvested when recording a harvest event.',
        ),

        'Expenses' => array(
            'icon' => 'dashicons-chart-pie',
            'items' => array(
                'Record a purchase',
                'Expenses Dashboard',
                'Expenses',
                'Crop Costs',
            ),
        ),

        'Journal' => array(
            'icon' => 'dashicons-edit-page',
            'items' => array(
                'Write journal entry',
                'Manage journal entries',
            ),
        ),

        'Recipes' => array(
            'icon' => 'dashicons-food',
            'items' => array(
                'Write a recipe',
                'Manage recipes',
                'Browse recipes',
            ),
            'description' =>
                'Use your existing recipe pattern and Recipes category.',
        ),

        'Building' => array(
            'icon' => 'dashicons-hammer',
            'items' => array(
                'Write a building article',
                'Manage building articles',
            ),
            'description' =>
                'Dedicated building project records will be added later.',
        ),

    );

    ?>

    <div class="wrap">

        <h1>Welcome to Plot31a</h1>

        <p style="font-size:15px;">
            <em>
                Digging, growing, building,
                and making it up as I go!
            </em>
        </p>
<?php plot31a_render_quick_links(); plot31a_render_dashboard_activities(); ?>
        <style>
            .plot31a-dashboard-grid {
                display: grid;
                grid-template-columns:
                    repeat(auto-fit, minmax(260px, 1fr));
                gap: 20px;
                max-width: 1100px;
                margin-top: 25px;
            }

            .plot31a-dashboard-card {
                background: #fff;
                border: 1px solid #dcdcde;
                border-top: 4px solid #88ad72;
                border-radius: 6px;
                padding: 20px;
            }

            .plot31a-dashboard-card h2 {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-top: 0;
                font-size: 18px;
            }

            .plot31a-dashboard-card h2 .dashicons {
                color: #658b50;
                font-size: 24px;
                width: 24px;
                height: 24px;
            }

            .plot31a-dashboard-card ul {
                margin-bottom: 0;
            }

            .plot31a-dashboard-card li {
                margin: 0;
                border-bottom: 1px solid #eee;
            }

            .plot31a-dashboard-card li:last-child {
                border-bottom: 0;
            }

            .plot31a-dashboard-card li a {
                display: block;
                padding: 10px 0;
                text-decoration: none;
            }

            .plot31a-dashboard-card li a:hover {
                text-decoration: underline;
                color: #416b32;
            }
        </style>

        <div class="plot31a-dashboard-grid">

            <?php foreach (
                $groups as $heading => $group
            ) : ?>

                <section class="plot31a-dashboard-card">

                    <h2>

                        <span
                            class="dashicons <?php
                                echo esc_attr(
                                    $group['icon']
                                );
                            ?>"
                            aria-hidden="true">
                        </span>

                        <?php echo esc_html( $heading ); ?>

                    </h2>

                    <ul>

                        <?php foreach (
                            $group['items'] as $label
                        ) : ?>

                            <?php if (
                                isset( $links[ $label ] )
                            ) : ?>

                                <li>

                                    <a href="<?php
                                        echo esc_url(
                                            $links[ $label ]
                                        );
                                    ?>">

                                        <?php echo esc_html(
                                            $label
                                        ); ?>

                                    </a>

                                </li>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </ul>

                    <?php if (
                        ! empty( $group['description'] )
                    ) : ?>

                        <p class="description">

                            <?php echo esc_html(
                                $group['description']
                            ); ?>

                        </p>

                    <?php endif; ?>

                </section>

            <?php endforeach; ?>

        </div>

        <p style="margin-top:25px;">

            <a class="button button-secondary"
               href="<?php echo esc_url(
                   home_url( '/' )
               ); ?>">

                View Plot31a website

            </a>

        </p>

    </div>

    <?php
}
/**
 * Organise the Plot31a administration menu.
 */
add_action(
    'admin_menu',
    'plot31a_organise_admin_menu',
    999
);

function plot31a_organise_admin_menu() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $submenu;

    $parent = 'plot31a-dashboard';

    if ( empty( $submenu[ $parent ] ) ) {
        return;
    }

    /*
     * Ensure the dashboard has its own submenu entry.
     */
    $dashboard_exists = false;

    foreach ( $submenu[ $parent ] as $item ) {

        if ( $parent === $item[2] ) {
            $dashboard_exists = true;
            break;
        }
    }

    if ( ! $dashboard_exists ) {

        add_submenu_page(
            $parent,
            'Plot31a Dashboard',
            'Dashboard',
            'manage_options',
            $parent,
            'plot31a_render_dashboard'
        );
    }

    /*
     * Define the preferred display order.
     */
    $preferred_order = array(

        // Dashboard.
        'Dashboard',

        // The Plot.
        'Plot Map',
        'Plot Features',
        'Feature Overview',
        'Equipment',
        'Layout Editor',

        // Growing.
        'Quick observation',
        'Record growing activity',
        'Composting',
        'Growing Planner',
        'Planting',
        'Transplanting',
        'Crop Catalogue',
        'Crop Varieties',
        'Crop Overview',

        'Harvests',

        // Finances.
        'Expenses Dashboard',
        'Expenses',
        'Crop Costs',
        'Manage Cost Allocations',
    );

    // Keep the underlying post types and direct edit links available.
    foreach ( array( 'plot31a_batch', 'plot31a_event', 'plot31a_assignment' ) as $type ) {
        remove_submenu_page( $parent, 'edit.php?post_type=' . $type );
    }

    $remaining = $submenu[ $parent ];
    $ordered   = array();

    /*
     * Position and label the existing dashboard.
     */
    foreach ( $remaining as $key => $item ) {

        if ( $parent === $item[2] ) {
            $remaining[ $key ][0] = 'Dashboard';
        }
    }

    /*
     * Reorder existing menu entries without
     * changing their URLs or capabilities.
     */
    foreach ( $preferred_order as $label ) {

        foreach ( $remaining as $key => $item ) {

            if ( $label === trim(
                wp_strip_all_tags( $item[0] )
            ) ) {

                $ordered[] = $item;

                unset( $remaining[ $key ] );

                break;
            }
        }
    }

    /*
     * Retain any new or unrecognised menu items.
     */
    $submenu[ $parent ] = array_merge(
        $ordered,
        array_values( $remaining )
    );
}

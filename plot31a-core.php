
<?php
/**
 * Plugin Name: Plot31a Core
 * Description: Custom allotment management functionality for Plot31a.
 * Version: 0.1.0-dev.2
 * Author: Plot31a
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Text Domain: plot31a-core
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/includes/setup.php';
require_once __DIR__ . '/includes/plot-features.php';
require_once __DIR__ . '/includes/plot-map.php';
require_once __DIR__ . '/includes/equipment.php';
require_once __DIR__ . '/includes/layout-editor.php';
require_once __DIR__ . '/includes/crops.php';
require_once __DIR__ . '/includes/crop-setup.php';
require_once __DIR__ . '/includes/varieties.php';
require_once __DIR__ . '/includes/growing-batches.php';
require_once __DIR__ . '/includes/growing-events.php';
require_once __DIR__ . '/includes/location-assignments.php';
require_once __DIR__ . '/includes/location-growing.php';
require_once __DIR__ . '/includes/feature-overview.php';
require_once __DIR__ . '/includes/growing-timeline.php';
require_once __DIR__ . '/includes/harvests.php';
require_once __DIR__ . '/includes/expenses.php';
require_once __DIR__ . '/includes/expense-items.php';
require_once __DIR__ . '/includes/expense-allocations.php';
require_once __DIR__ . '/includes/expense-reports.php';
require_once __DIR__ . '/includes/crop-costs.php';
require_once __DIR__ . '/includes/crop-overview.php';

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
    ?>
    <div class="wrap">
        <h1>Welcome to Plot31a</h1>
        <p>Digging, growing, building, and making it up as I go!</p>

        <h2>Allotment Management</h2>
        <ul>
            <li>The Plot</li>
            <li>Growing</li>
            <li>Harvests</li>
            <li>Expenses</li>
            <li>Recipes</li>
            <li>Building Projects</li>
        </ul>

        <p>Plot31a Core — Version 0.1.0-dev</p>
    </div>
    <?php
}

<?php
/** Mobile-friendly shortcuts. Active assignments span all growing seasons. */
defined( 'ABSPATH' ) || exit;
function plot31a_quick_url( $crop_id = 0 ) {
    return add_query_arg( array_filter( array( 'page' => 'plot31a-quick-observation', 'crop_id' => absint( $crop_id ) ) ), admin_url( 'admin.php' ) );
}
function plot31a_quick_assignments( $crop_id = 0 ) {
    $rows = array();
    foreach ( get_posts( array( 'post_type' => 'plot31a_assignment', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
        $item = plot31a_assignment_get_details( $id );
        if ( is_wp_error( $item ) || 'active' !== $item['status'] || ! plot31a_diary_batch( $item['batch_id'] ) ) continue;
        $crop = absint( get_post_meta( $item['batch_id'], '_plot31a_batch_crop_id', true ) );
        if ( ( $crop_id && $crop !== (int) $crop_id ) || ! plot31a_public_growing_record( $crop, 'plot31a_crop' ) ) continue;
        $label = plot31a_growing_crop_label( $item['batch_id'] ) . ' — ' . get_the_title( $item['location_id'] );
        if ( $item['section'] ) $label .= ' (' . $item['section'] . ')';
        $label .= ' · ' . get_post_meta( $item['batch_id'], '_plot31a_batch_season', true ) . ' · ' . $item['start_date'];
        $rows[$id] = $label;
    }
    natcasesort( $rows );
    return $rows;
}
add_action( 'admin_menu', function () {
    add_submenu_page( 'plot31a-dashboard', 'Quick observation', 'Quick observation', 'manage_options', 'plot31a-quick-observation', 'plot31a_render_quick_observation' );
}, 30 );
function plot31a_render_quick_observation() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Access denied.' );
    $crop_id = plot31a_diary_id( 'crop_id' );
    $rows = plot31a_quick_assignments( $crop_id );
    echo '<div class="wrap plot31a-quick plot31a-diary"><h1>Quick observation</h1>';
    if ( plot31a_diary_id( 'saved' ) ) echo '<div class="notice notice-success inline"><p>Observation saved.</p></div>';
    if ( ! $rows ) {
        echo '<p>No currently growing crops found. Record planting or transplanting first.</p>';
        if ( $crop_id ) printf( '<p><a href="%s">All currently growing crops</a></p>', esc_url( plot31a_quick_url() ) );
        echo '</div>'; return;
    }
    ?>
    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="plot31a_save_diary">
        <input type="hidden" name="quick_observation" value="1">
        <?php wp_nonce_field( 'plot31a_quick_observation' ); ?>
        <input type="hidden" name="diary_request" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
        <p><label for="quick-assignment">Crop and location</label><br>
        <select id="quick-assignment" name="assignment_id" required>
        <?php if ( count( $rows ) > 1 ) echo '<option value="">Choose a crop</option>';
        foreach ( $rows as $id => $label ) printf( '<option value="%d">%s</option>', $id, esc_html( $label ) ); ?>
        </select></p>
        <p><label for="diary_date">Observation date</label><br><input required type="date" id="diary_date" name="diary_date" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></p>
        <?php plot31a_diary_fields(); ?>
        <p><button class="button button-primary" type="submit">Save observation</button></p>
    </form></div>
    <?php
}
function plot31a_quick_public_crop( $crop_id ) {
    if ( ! current_user_can( 'manage_options' ) || ! plot31a_quick_assignments( $crop_id ) ) return;
    printf( '<p><a class="plot31a-quick-button" href="%s">Add observation</a></p>', esc_url( plot31a_quick_url( $crop_id ) ) );
}
function plot31a_render_quick_links() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    echo '<section class="plot31a-quick-links"><h2>Quick record</h2><div>';
    foreach ( array(
        array( plot31a_record_growing_url(), 'Record planting / transplanting' ),
        array( plot31a_quick_url(), 'Crop observation' ),
        array( plot31a_compost_url(), 'Compost activity' ),
        array( admin_url( 'post-new.php?post_type=plot31a_event&plot31a_quick_harvest=1' ), 'Record a harvest' ),
    ) as $link ) printf( '<a class="plot31a-quick-button" href="%s">%s</a>', esc_url( $link[0] ), esc_html( $link[1] ) );
    echo '</div></section>';
}

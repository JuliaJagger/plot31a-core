<?php
/** Plot31a metric visual layout editor. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'plot31a_register_layout_menu', 21 );
function plot31a_register_layout_menu() {
    add_submenu_page( 'plot31a-dashboard', 'Layout Editor', 'Layout Editor',
        'manage_options', 'plot31a-layout', 'plot31a_render_layout_editor' );
}

function plot31a_layout_integer( $v, $max = 1800 ) {
    if ( ! is_int( $v ) && ( ! is_string( $v ) || ! ctype_digit( $v ) || strlen( $v ) > 4 ) ) return null;
    $v = (int) $v;
    return $v >= 0 && $v <= $max ? $v : null;
}
function plot31a_layout_redirect( $result ) {
    wp_safe_redirect( add_query_arg( 'layout_result', $result, admin_url( 'admin.php?page=plot31a-layout' ) ) );
    exit;
}

add_action( 'admin_post_plot31a_save_layout', 'plot31a_save_layout' );
function plot31a_save_layout() {
    if ( ! current_user_can( 'manage_options' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) wp_die( 'Access denied.' );
    check_admin_referer( 'plot31a_save_layout' );
    $raw = $_POST['layout_changes'] ?? '';
    $changes = is_string( $raw ) ? json_decode( wp_unslash( $raw ), true ) : null;
    if ( ! is_array( $changes ) || count( $changes ) > 1000 ) plot31a_layout_redirect( 'error' );
    // Validate the entire batch before writing any records.
    $validated = array();
    foreach ( $changes as $change ) {
        if ( ! is_array( $change ) ) plot31a_layout_redirect( 'error' );
        $id = absint( $change['id'] ?? 0 );
        if ( ! $id || isset( $validated[$id] ) || ( 'plot31a_feature' !== get_post_type( $id ) && ! plot31a_is_cage( $id ) ) ||
            'publish' !== get_post_status( $id ) || ! current_user_can( 'edit_post', $id ) ||
            'home' === get_post_meta( $id, '_plot31a_feature_type', true ) ) plot31a_layout_redirect( 'error' );
        if ( true === ( $change['removed'] ?? false ) ) {
            $validated[$id] = array( 'removed' => true );
            continue;
        }
        $size = plot31a_scale_measured_size( $id );
        $confirm = ! $size && true === ( $change['confirm'] ?? false );
        $w = $size ? $size[0] : plot31a_layout_integer( $change['w'] ?? null );
        $h = $size ? $size[1] : plot31a_layout_integer( $change['h'] ?? null );
        $x = plot31a_layout_integer( $change['x'] ?? null );
        $y = plot31a_layout_integer( $change['y'] ?? null, 570 );
        $a = plot31a_layout_integer( $change['angle'] ?? null, 359 );
        if ( null === $x || null === $y || null === $a || ! $w || ! $h ) plot31a_layout_redirect( 'error' );
        $rect = array( $x, $y, $w, $h );
        if ( plot31a_scale_fit( $rect, $a ) !== $rect ) plot31a_layout_redirect( 'error' );
        $openings = $change['openings'] ?? null;
        if ( ! is_array( $openings ) || count( $openings ) > 4 ) plot31a_layout_redirect( 'error' );
        foreach ( $openings as $opening ) if ( ! plot31a_opening_valid( $opening, $w, $h ) ) plot31a_layout_redirect( 'error' );
        $validated[$id] = array( 'removed' => false, 'rect' => array_merge( $rect, array( $a ) ),
            'confirm' => $confirm, 'openings' => array_values( $openings ) );
    }
    foreach ( $validated as $id => $change ) {
        $rect = $change['removed'] ? array() : $change['rect'];
        if ( ! $change['removed'] ) {
            if ( $change['confirm'] ) {
                update_post_meta( $id, '_plot31a_length_cm', (string) $rect[2] );
                update_post_meta( $id, '_plot31a_width_cm', (string) $rect[3] );
            }
            update_post_meta( $id, '_plot31a_metric_openings', $change['openings'] );
        }
        update_post_meta( $id, '_plot31a_metric_rect', $rect );
    }
    plot31a_layout_redirect( 'saved' );
}

add_action( 'admin_post_plot31a_save_surfaces', 'plot31a_save_surfaces' );
function plot31a_save_surfaces() {
    if ( ! current_user_can( 'manage_options' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) wp_die( 'Access denied.' );
    check_admin_referer( 'plot31a_save_surfaces' );
    $s = array();
    foreach ( array_keys( plot31a_scale_surfaces() ) as $key ) {
        if ( 'gate2_offset' === $key ) {
            $raw = $_POST[$key] ?? null;
            // Legacy centres with odd widths convert to half-centimetre offsets.
            $s[$key] = is_string( $raw ) && preg_match( '/^\d+(?:\.[05])?$/D', $raw ) ? (float) $raw : null;
        } else {
            $s[$key] = plot31a_layout_integer( $_POST[$key] ?? null );
        }
        if ( null === $s[$key] ) plot31a_layout_redirect( 'error' );
    }
    if ( $s['pave_w'] < 1 || $s['pave_h'] < 1 || $s['gate_w'] < 1 || $s['gate2_w'] < 1 ||
        $s['pave_x'] + $s['pave_w'] > 1800 || $s['pave_y'] + $s['pave_h'] > 570 ||
        $s['gate_x'] + $s['gate_w'] > 1800 || $s['gate2_offset'] < 0 ||
        $s['gate2_offset'] + $s['gate2_w'] > 570 ) plot31a_layout_redirect( 'error' );
    $swings = plot31a_gate_swings();
    foreach ( $swings as $key => $value ) {
        $chosen = $_POST[$key] ?? $value;
        $allowed = str_ends_with( $key, '_hinge' ) ? array( 'start', 'end' ) : ( str_ends_with( $key, '_angle' ) ? array( '90', '180' ) : array( 'inward', 'outward', 'both', 'none' ) );
        if ( ! in_array( $chosen, $allowed, true ) ) plot31a_layout_redirect( 'error' );
        $swings[$key] = $chosen;
    }
    update_option( 'plot31a_metric_surfaces', $s, false );
    update_option( 'plot31a_gate_swings', $swings, false );
    plot31a_layout_redirect( 'surfaces' );
}

function plot31a_render_layout_editor() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Access denied.' );
    $data = array();
    foreach ( array_merge( plot31a_map_get_features(), plot31a_map_cages() ) as $feature ) {
        $id = $feature->ID;
        if ( 'home' === get_post_meta( $id, '_plot31a_feature_type', true ) || ! current_user_can( 'edit_post', $id ) ) continue;
        $cage = plot31a_is_cage( $id );
        $g = plot31a_scale_geometry( $id );
        $size = plot31a_scale_measured_size( $id );
        $pos = $g ? $g['position'] : array( 0, 0, (int) ( plot31a_feature_measurement_cm( $id, 'length' ) ?: ( $cage ? 215 : 183 ) ), (int) ( plot31a_feature_measurement_cm( $id, 'width' ) ?: ( $cage ? 265 : 91 ) ) );
        $data[] = array( 'id' => (int) $id, 'name' => $feature->post_title, 'x' => $pos[0], 'y' => $pos[1],
            'w' => $pos[2], 'h' => $pos[3], 'angle' => $g ? $g['rotation'] : 0,
            'measured' => (bool) $size, 'placed' => (bool) $g,
            'cage' => $cage, 'planned' => $cage && plot31a_cage_is_planned( $id ), 'hidden' => ! $cage && ! plot31a_map_feature_is_visible( $id ), 'confirmed' => $g && $g['confirmed'],
            'openings' => plot31a_feature_openings( $id ), 'editUrl' => get_edit_post_link( $id, 'raw' ) );
    }
    $initial = isset( $_GET['feature_id'] ) && is_string( $_GET['feature_id'] ) ? absint( $_GET['feature_id'] ) : 0;
    $messages = array( 'saved' => 'Layout changes saved.', 'surfaces' => 'Paving and gates saved.',
        'error' => 'Nothing saved: check the plot boundaries, measurements and openings, then try again.' );
    $result = isset( $_GET['layout_result'] ) && is_string( $_GET['layout_result'] ) ? sanitize_key( $_GET['layout_result'] ) : '';
    ?>
    <div class="wrap">
        <h1>Plot31a – Layout Editor</h1>
        <p>18 m × 5.7 m. Drag any feature directly on the map. Click an unmeasured feature and drag its blue corner handles to resize it. Click any feature to edit its rotation or openings. Built cages have solid magenta outlines; planned cages have dotted blue outlines; matching shared edges open automatically when the cages touch precisely. Select a cage by its outline or the dropdown. Save all layout changes when you are finished.</p>
        <?php if ( isset( $messages[$result] ) ) : ?>
            <div class="notice <?php echo 'error' === $result ? 'notice-error' : 'notice-success'; ?> is-dismissible"><p><?php echo esc_html( $messages[$result] ); ?></p></div>
        <?php endif; ?>
        <p><label for="plot31a-feature-select">Find or add a feature or cage:</label>
            <select id="plot31a-feature-select"><option value="">Choose a feature</option></select>
            <button id="plot31a-add-feature" type="button" class="button" hidden>Add to map</button>
            &nbsp;<label><input id="plot31a-show-grid" type="checkbox" checked> Show 25 cm grid (black lines every metre)</label></p>
        <div style="max-width:1300px;background:white;padding:12px;border:1px solid #ddd;overflow-x:auto">
            <svg id="plot31a-editor-svg" viewBox="<?php echo esc_attr( plot31a_scale_viewbox() ); ?>" xmlns="http://www.w3.org/2000/svg" aria-label="Plot layout editor" style="width:100%;min-width:700px;height:auto;touch-action:none;user-select:none">
                <?php plot31a_scale_background( true ); ?>
                <g id="plot31a-editor-features"></g>
                <?php plot31a_scale_annotations(); ?>
            </svg>
        </div>
        <form id="plot31a-layout-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="plot31a_save_layout">
            <?php wp_nonce_field( 'plot31a_save_layout' ); ?>
            <input type="hidden" id="plot31a-layout-changes" name="layout_changes" value="[]">
            <p><button id="plot31a-save-layout" class="button button-primary" type="submit" disabled>Save all layout changes</button>
            <button id="plot31a-reset-layout" class="button" type="button" disabled>Discard unsaved changes</button>
            <span id="plot31a-layout-status" role="status"></span></p>
        </form>
        <p id="plot31a-layout-warning" role="alert" style="color:#a33124;font-weight:600"></p>
        <div id="plot31a-feature-panel" hidden style="max-width:850px">
            <h2 id="plot31a-feature-name"></h2>
            <p id="plot31a-measurement-status"></p>
            <table class="plot31a-table plot31a-table--form form-table">
                <?php foreach ( array( 'x' => 'Distance from left', 'y' => 'Distance from top', 'w' => 'Length / footprint', 'h' => 'Width / footprint' ) as $key => $label ) : ?>
                <tr><th scope="row"><label for="plot31a-field-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input id="plot31a-field-<?php echo esc_attr( $key ); ?>" type="number" min="0" max="1800" step="1" style="width:7em"> cm</td></tr>
                <?php endforeach; ?>
                <tr><th scope="row"><label for="plot31a-field-angle">Rotation</label></th><td><input id="plot31a-field-angle" type="number" min="0" max="359" step="1" style="width:6em">° <input id="plot31a-angle-slider" aria-label="Rotation in degrees" type="range" min="0" max="359" step="1"></td></tr>
            </table>
            <p id="plot31a-confirm-row"><label><input id="plot31a-confirm-size" type="checkbox"> Save the footprint as the actual measured dimensions (optional).</label></p>
            <p><a id="plot31a-edit-feature" href="#">Edit feature record</a></p>
            <details id="plot31a-opening-details" open>
                <summary><strong>Doors, gates and openings</strong></summary>
                <p>Choose the side, distance from the start of that edge (offset) and opening width in centimetres. The opening is previewed on the map as a blue dashed line with end bars. Choose the side as it appears on the map now. For diagonal features, the nearest direction is used. Offsets start from the visible left on top/bottom edges, or from the visible top on left/right edges. Doors stay attached to their physical edge when the feature rotates. Choose the hinge at the start (visible left/top) or end (visible right/bottom) of the opening. Choose a 90° or 180° swing, Both ways (90° each), or No swing for sliding doors or open access. Inward and start are defaults, not confirmed measurements. Leave unused side rows as None. Save all layout changes when finished.</p>
                <table class="widefat striped"><thead><tr><th>Side</th><th>Offset (cm)</th><th>Opening width (cm)</th><th>Hinge</th><th>Swing</th><th>Angle</th></tr></thead><tbody>
                <?php for ( $i = 0; $i < 4; $i++ ) : ?>
                    <tr><td><select class="plot31a-opening-edge" aria-label="Opening <?php echo $i + 1; ?> side"><option value="">None</option><option value="top">Top</option><option value="right">Right</option><option value="bottom">Bottom</option><option value="left">Left</option></select></td>
                    <td><input class="plot31a-opening-offset" aria-label="Opening <?php echo $i + 1; ?> offset" type="number" min="0" max="1800" step="1" style="width:7em"></td>
                    <td><input class="plot31a-opening-width" aria-label="Opening <?php echo $i + 1; ?> width" type="number" min="1" max="1800" step="1" style="width:7em"></td>
                    <td><select class="plot31a-opening-hinge" aria-label="Opening <?php echo $i + 1; ?> hinge"><option value="start">Start</option><option value="end">End</option></select></td>
                    <td><select class="plot31a-opening-swing" aria-label="Opening <?php echo $i + 1; ?> swing"><option value="inward">Inward</option><option value="outward">Outward</option><option value="both">Both ways (90° each)</option><option value="none">No swing</option></select></td><td><select class="plot31a-opening-angle" aria-label="Opening <?php echo $i + 1; ?> swing angle"><option value="90">90°</option><option value="180">180°</option></select></td></tr>
                <?php endfor; ?>
                </tbody></table>
            </details>
            <p><button id="plot31a-remove-feature" type="button" class="button">Remove from map</button></p>
        </div>
        <details style="margin-top:24px;max-width:760px">
            <summary><strong>Paving and entrance gates</strong></summary>
            <p>All measurements are in centimetres. Gate 2 is measured from the top of the right boundary to the start (top edge) of its opening. Moving paving does not move features. Both ways always shows 90° in each direction; No swing hides the arc.</p>
            <form id="plot31a-surfaces-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="plot31a_save_surfaces">
                <?php wp_nonce_field( 'plot31a_save_surfaces' ); ?>
                <table class="plot31a-table plot31a-table--form form-table">
                    <?php $s = plot31a_scale_surfaces();
                    foreach ( array( 'pave_x' => 'Paving from left', 'pave_y' => 'Paving from top', 'pave_w' => 'Paving width (left to right)', 'pave_h' => 'Paving depth (top to bottom)', 'gate_x' => 'Gate 1 from left', 'gate_w' => 'Gate 1 opening', 'gate2_offset' => 'Gate 2 opening start from top', 'gate2_w' => 'Gate 2 opening' ) as $key => $label ) : ?>
                        <tr><th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" type="number" min="0" max="<?php echo 'gate2_offset' === $key || 'gate2_w' === $key ? 570 : 1800; ?>" step="<?php echo 'gate2_offset' === $key ? '0.5' : '1'; ?>" required value="<?php echo esc_attr( $s[$key] ); ?>" style="width:7em"> cm</td></tr>
                    <?php endforeach;
                    $swings = plot31a_gate_swings();
                    foreach ( array( 'gate1_hinge' => 'Gate 1 hinge', 'gate1_swing' => 'Gate 1 swing', 'gate1_angle' => 'Gate 1 swing angle', 'gate2_hinge' => 'Gate 2 hinge', 'gate2_swing' => 'Gate 2 swing', 'gate2_angle' => 'Gate 2 swing angle' ) as $key => $label ) :
                        $choices = str_ends_with( $key, '_hinge' )
                            ? ( 'gate1_hinge' === $key ? array( 'start' => 'Left', 'end' => 'Right' ) : array( 'start' => 'Top', 'end' => 'Bottom' ) )
                            : ( str_ends_with( $key, '_angle' ) ? array( '90' => '90°', '180' => '180°' ) : array( 'inward' => 'Inward', 'outward' => 'Outward', 'both' => 'Both ways (90° each)', 'none' => 'No swing' ) ); ?>
                        <tr><th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><select name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>">
                        <?php foreach ( $choices as $value => $name ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $swings[$key], $value ); ?>><?php echo esc_html( $name ); ?></option><?php endforeach; ?>
                        </select></td></tr>
                    <?php endforeach; ?>
                </table>
                <?php submit_button( 'Save paving and gates' ); ?>
            </form>
        </details>
        <script type="application/json" id="plot31a-layout-data"><?php echo wp_json_encode( array( 'features' => $data, 'initial' => $initial ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
        <script src="<?php echo esc_url( plugins_url( 'assets/js/layout-editor.js', dirname( __DIR__ ) . '/plot31a-core.php' ) . '?ver=1.2.9' ); ?>"></script>
    </div>
    <?php
}

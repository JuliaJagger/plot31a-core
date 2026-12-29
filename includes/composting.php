<?php
/** Compost cycles and observations, independent of planting and feature construction. */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
    foreach ( array( 'plot31a_comp_cycle' => 'Compost cycles', 'plot31a_comp_entry' => 'Compost entries' ) as $type => $label ) {
        register_post_type( $type, array(
            'label' => $label, 'public' => false, 'publicly_queryable' => false, 'show_ui' => false,
            'show_in_rest' => false, 'exclude_from_search' => true, 'rewrite' => false, 'query_var' => false,
            'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => false,
            'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
                'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts',
                'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' ),
        ) );
    }
}, 10 );
add_action( 'admin_menu', function () {
    add_submenu_page( 'plot31a-dashboard', 'Composting', 'Composting', 'manage_options', 'plot31a-composting', 'plot31a_render_compost_admin' );
}, 30 );

function plot31a_compost_url( $location = 0, $edit = 0 ) {
    return add_query_arg( array_filter( array( 'page' => 'plot31a-composting', 'location_id' => absint( $location ), 'entry_id' => absint( $edit ) ) ), admin_url( 'admin.php' ) );
}
function plot31a_compost_methods() {
    return array( 'hot' => 'Hot composting', 'traditional' => 'Traditional composting', 'in_bed' => 'In-bed composting', 'trench' => 'Trench composting', 'leaf_mould' => 'Leaf mould', 'other' => 'Other composting' );
}
function plot31a_compost_types() {
    return array( 'started' => 'Cycle started', 'material' => 'Material added', 'observation' => 'Observation', 'temperature' => 'Temperature check',
        'turned' => 'Turned or mixed', 'water' => 'Water added', 'ready' => 'Compost ready', 'removed' => 'Compost removed',
        'transferred' => 'Compost transferred', 'left' => 'Compost left in place' );
}
function plot31a_compost_record( $id, $type ) {
    if ( ! absint( $id ) ) return null;
    $p = get_post( $id );
    return $p && $p->post_type === $type && 'publish' === $p->post_status && '' === $p->post_password ? $p : null;
}
function plot31a_compost_location( $id ) {
    return plot31a_compost_record( $id, 'plot31a_feature' );
}
function plot31a_compost_suitable( $id ) {
    if ( ! plot31a_compost_location( $id ) || ! plot31a_map_feature_is_visible( $id ) ) return false;
    $type = get_post_meta( $id, '_plot31a_feature_type', true );
    if ( 'not_yet_built' === $type ) $type = get_post_meta( $id, '_plot31a_intended_feature_type', true );
    return in_array( $type, array( 'raised_bed', 'ground_bed', 'compost_bin', 'container', 'polytunnel', 'greenhouse', 'other' ), true );
}
function plot31a_compost_cycles( $location ) {
    return get_posts( array( 'post_type' => 'plot31a_comp_cycle', 'post_status' => 'publish', 'numberposts' => -1,
        'meta_key' => '_plot31a_compost_location', 'meta_value' => absint( $location ), 'orderby' => 'ID', 'order' => 'DESC' ) );
}
function plot31a_compost_entries( $cycle ) {
    return get_posts( array( 'post_type' => 'plot31a_comp_entry', 'post_status' => 'publish', 'numberposts' => -1,
        'post_parent' => absint( $cycle ), 'meta_key' => '_plot31a_compost_date', 'orderby' => array( 'meta_value' => 'ASC', 'ID' => 'ASC' ) ) );
}
function plot31a_compost_entry_type( $id ) { return get_post_meta( $id, '_plot31a_compost_type', true ); }
function plot31a_compost_entry_date( $id ) { return get_post_meta( $id, '_plot31a_compost_date', true ); }
function plot31a_compost_state( $cycle ) {
    $state = array( 'status' => 'active', 'start' => '', 'ready' => '', 'end' => '', 'last' => '' );
    foreach ( plot31a_compost_entries( $cycle ) as $entry ) {
        $date = plot31a_compost_entry_date( $entry->ID );
        $type = plot31a_compost_entry_type( $entry->ID );
        $state['last'] = $date;
        if ( 'started' === $type ) $state['start'] = $date;
        if ( 'ready' === $type && 'active' === $state['status'] ) { $state['ready'] = $date; $state['status'] = 'ready'; }
        if ( in_array( $type, array( 'removed', 'transferred', 'left' ), true ) ) { $state['status'] = 'completed'; $state['end'] = $date; }
    }
    return $state;
}
function plot31a_compost_current( $location ) {
    foreach ( plot31a_compost_cycles( $location ) as $cycle ) {
        if ( 'completed' !== plot31a_compost_state( $cycle->ID )['status'] ) return $cycle;
    }
    return null;
}
function plot31a_compost_public_entry( $id ) {
    if ( ! plot31a_public_display_allowed() || '1' !== get_post_meta( $id, '_plot31a_diary_public', true ) ) return false;
    $entry = plot31a_compost_record( $id, 'plot31a_comp_entry' );
    $cycle = $entry ? plot31a_compost_record( $entry->post_parent, 'plot31a_comp_cycle' ) : null;
    if ( ! $cycle ) return false;
    $location = absint( get_post_meta( $cycle->ID, '_plot31a_compost_location', true ) );
    return (bool) plot31a_public_get_feature( $location ) && plot31a_map_feature_is_visible( $location );
}
function plot31a_compost_locations() {
    return get_posts( array( 'post_type' => 'plot31a_feature', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
}
function plot31a_compost_location_options( $selected = 0, $dest = false ) {
    foreach ( plot31a_compost_locations() as $p ) {
        if ( ! plot31a_compost_location( $p->ID ) ) continue;
        if ( ! $dest && ! plot31a_compost_suitable( $p->ID ) && ! plot31a_compost_cycles( $p->ID ) ) continue;
        if ( $dest && ! plot31a_compost_suitable( $p->ID ) ) continue;
        printf( '<option value="%d" %s>%s</option>', $p->ID, selected( $selected, $p->ID, false ), esc_html( $p->post_title ) );
    }
}
function plot31a_compost_form( $location, $cycle, $edit = null ) {
    $state = $cycle ? plot31a_compost_state( $cycle->ID ) : null;
    $start = ! $cycle;
    ?>
    <h2><?php echo $edit ? 'Edit notes, photos and sharing' : ( $start ? 'Start composting cycle' : 'Record compost activity' ); ?></h2>
    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="plot31a_save_compost">
        <input type="hidden" name="location_id" value="<?php echo esc_attr( $location ); ?>">
        <input type="hidden" name="cycle_id" value="<?php echo esc_attr( $cycle ? $cycle->ID : 0 ); ?>">
        <input type="hidden" name="entry_id" value="<?php echo esc_attr( $edit ? $edit->ID : 0 ); ?>">
        <input type="hidden" name="compost_request" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
        <?php wp_nonce_field( 'plot31a_save_compost_' . $location ); ?>
        <?php if ( ! $edit ) : ?>
            <?php if ( $start ) : ?>
                <p><label for="compost-method">Composting method</label><br><select required name="compost_method" id="compost-method"><option value="">Choose method</option>
                <?php foreach ( plot31a_compost_methods() as $key => $label ) printf( '<option value="%s">%s</option>', esc_attr( $key ), esc_html( $label ) ); ?></select></p>
            <?php else : ?>
                <p><label for="compost-type">Activity</label><br><select required name="compost_type" id="compost-type">
                <?php foreach ( plot31a_compost_types() as $key => $label ) {
                    if ( 'started' === $key || ( 'ready' === $state['status'] && in_array( $key, array( 'material', 'ready' ), true ) ) ) continue;
                    printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( 'observation', $key, false ), esc_html( $label ) );
                } ?></select></p>
            <?php endif; ?>
            <p><label for="compost-date">Date</label><br><input required id="compost-date" name="compost_date" type="date" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" min="<?php echo esc_attr( $state['start'] ?? '' ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></p>
            <div id="compost-material-fields">
                <p><label for="compost-material">Material added (optional when starting a cycle)</label><br><input id="compost-material" name="compost_material" maxlength="250" placeholder="e.g. grass clippings, shredded cardboard"></p>
            </div>
            <p><label for="compost-quantity">Quantity (optional)</label><br><input id="compost-quantity" name="compost_quantity" maxlength="100" placeholder="e.g. 2 buckets or 5 litres"></p>
            <p><label for="compost-temperature">Temperature °C (optional)</label><br><input id="compost-temperature" name="compost_temperature" type="number" step="0.1" min="-50" max="100" inputmode="decimal"></p>
            <?php if ( ! $start ) : ?>
                <div id="compost-destination-fields"><p><label for="compost-destination">Destination (for transfers)</label><br><select id="compost-destination" name="compost_destination"><option value="">Choose destination</option><?php plot31a_compost_location_options( 0, true ); ?></select></p></div>
                <p id="compost-finish-help">Recording removal, transfer or leaving in place finishes this cycle. Record an observation for partial removals until the cycle is finished.</p>
                <script>(function(){const t=document.getElementById('compost-type'),m=document.getElementById('compost-material-fields'),d=document.getElementById('compost-destination-fields'),h=document.getElementById('compost-finish-help');function update(){m.hidden=t.value!=='material';m.querySelector('input').disabled=m.hidden;m.querySelector('input').required=!m.hidden;d.hidden=t.value!=='transferred';d.querySelector('select').disabled=d.hidden;d.querySelector('select').required=!d.hidden;h.hidden=!['removed','transferred','left'].includes(t.value);}t.addEventListener('change',update);update();})();</script>
            <?php endif; ?>
        <?php endif; ?>
        <?php plot31a_diary_fields( $edit ? $edit->ID : 0 ); ?>
        <p><button class="button button-primary" type="submit"><?php echo $edit ? 'Save changes' : ( $start ? 'Start cycle' : 'Save activity' ); ?></button></p>
    </form>
    <?php
}
function plot31a_render_compost_admin() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Access denied.' );
    $location = plot31a_diary_id( 'location_id' );
    $feature = $location ? plot31a_compost_location( $location ) : null;
    echo '<div class="wrap plot31a-quick plot31a-diary"><h1>Composting</h1>';
    if ( plot31a_diary_id( 'saved' ) ) echo '<div class="notice notice-success inline"><p>Compost diary saved.</p></div>';
    if ( ! $location ) {
        $active = array();
        foreach ( plot31a_compost_locations() as $p ) if ( plot31a_compost_suitable( $p->ID ) && plot31a_compost_current( $p->ID ) ) $active[] = $p;
        if ( $active ) {
            echo '<section class="plot31a-quick-links"><h2>Current compost cycles</h2><div>';
            foreach ( $active as $p ) printf( '<a class="plot31a-quick-button" href="%s">%s</a>', esc_url( plot31a_compost_url( $p->ID ) ), esc_html( $p->post_title ) );
            echo '</div></section>';
        }
    }
    ?>
    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
        <input type="hidden" name="page" value="plot31a-composting">
        <p><label for="compost-location">Location</label><br><select required id="compost-location" name="location_id"><option value="">Choose a bin or bed</option><?php plot31a_compost_location_options( $location ); ?></select></p>
        <p><button class="button" type="submit">Open compost diary</button></p>
    </form>
    <?php
    if ( $feature ) {
        echo '<h2>' . esc_html( $feature->post_title ) . '</h2>';
        $edit_id = plot31a_diary_id( 'entry_id' );
        $edit = $edit_id ? plot31a_compost_record( $edit_id, 'plot31a_comp_entry' ) : null;
        if ( $edit ) {
            $cycle = plot31a_compost_record( $edit->post_parent, 'plot31a_comp_cycle' );
            if ( ! $cycle || $location !== absint( get_post_meta( $cycle->ID, '_plot31a_compost_location', true ) ) ) wp_die( 'Invalid compost entry.' );
            plot31a_compost_form( $location, $cycle, $edit );
        } else {
            $current = plot31a_compost_current( $location );
            if ( plot31a_compost_suitable( $location ) ) plot31a_compost_form( $location, $current );
            else echo '<p>This location is no longer suitable for new compost records. Its diary remains below.</p>';
        }
        plot31a_render_compost_history( $location, false );
    }
    echo '</div>';
}
function plot31a_compost_text( $key, $max = 250 ) {
    if ( ! isset( $_POST[$key] ) ) return '';
    if ( ! is_string( $_POST[$key] ) ) throw new RuntimeException( 'Invalid compost field.' );
    $value = sanitize_text_field( wp_unslash( $_POST[$key] ) );
    if ( strlen( $value ) > $max * 4 ) throw new RuntimeException( 'A compost field is too long.' );
    return $value;
}
function plot31a_compost_write_entry( $cycle, $type, $date, $request, $material, $quantity, $temperature, $destination ) {
    $id = wp_insert_post( wp_slash( array( 'post_type' => 'plot31a_comp_entry', 'post_status' => 'draft', 'post_parent' => $cycle,
        'post_title' => plot31a_compost_types()[$type] . ' — ' . $date, 'comment_status' => 'closed', 'meta_input' => array(
            '_plot31a_compost_type' => $type, '_plot31a_compost_date' => $date, '_plot31a_compost_request' => $request,
            '_plot31a_compost_material' => $material, '_plot31a_compost_quantity' => $quantity,
            '_plot31a_compost_temperature' => $temperature, '_plot31a_compost_destination' => $destination,
        ) ) ), true );
    if ( is_wp_error( $id ) || ! $id ) throw new RuntimeException( 'The compost entry could not be created.' );
    try {
        if ( plot31a_compost_entry_type( $id ) !== $type || plot31a_compost_entry_date( $id ) !== $date || (int) get_post_field( 'post_parent', $id ) !== $cycle ) throw new RuntimeException( 'The activity details could not be saved.' );
        $saved = plot31a_diary_save_fields( $id );
        if ( is_wp_error( $saved ) ) throw new RuntimeException( $saved->get_error_message() );
        $published = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
        if ( is_wp_error( $published ) || ! plot31a_compost_record( $id, 'plot31a_comp_entry' ) ) throw new RuntimeException( 'The compost entry could not be saved.' );
    } catch ( Throwable $e ) {
        wp_delete_post( $id, true ); throw $e;
    }
    return $id;
}
add_action( 'admin_post_plot31a_save_compost', function () {
    if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) wp_die( 'Access denied.' );
    $location = plot31a_diary_id( 'location_id', $_POST );
    check_admin_referer( 'plot31a_save_compost_' . $location );
    if ( ! plot31a_compost_location( $location ) || ! isset( $_POST['diary_note'] ) || ! is_string( $_POST['diary_note'] ) ) wp_die( 'Invalid compost entry.' );
    $cycle_id = plot31a_diary_id( 'cycle_id', $_POST );
    $entry_id = plot31a_diary_id( 'entry_id', $_POST );
    $lock = 'plot31a_compost_lock_' . $location;
    if ( ! add_option( $lock, time(), '', false ) ) wp_die( 'A compost record is already being saved. Please try again shortly.' );
    $new_cycle = 0; $new_entry = 0; $failure = '';
    try {
        $cycle = $cycle_id ? plot31a_compost_record( $cycle_id, 'plot31a_comp_cycle' ) : null;
        if ( $cycle_id && ( ! $cycle || $location !== absint( get_post_meta( $cycle_id, '_plot31a_compost_location', true ) ) ) ) throw new RuntimeException( 'Invalid compost cycle.' );
        if ( $entry_id ) {
            $entry = plot31a_compost_record( $entry_id, 'plot31a_comp_entry' );
            if ( ! $entry || ! $cycle || (int) $entry->post_parent !== $cycle_id ) throw new RuntimeException( 'Invalid compost entry.' );
            $saved = plot31a_diary_save_fields( $entry_id );
            if ( is_wp_error( $saved ) ) throw new RuntimeException( $saved->get_error_message() );
        } else {
            if ( ! plot31a_compost_suitable( $location ) ) throw new RuntimeException( 'This is not a suitable composting location.' );
            $request = plot31a_compost_text( 'compost_request', 36 );
            if ( ! preg_match( '/^[a-f0-9-]{36}$/D', $request ) ) throw new RuntimeException( 'Invalid request.' );
            if ( get_posts( array( 'post_type' => 'plot31a_comp_entry', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_plot31a_compost_request', 'meta_value' => $request ) ) ) throw new RuntimeException( 'This activity has already been saved.' );
            $date = plot31a_compost_text( 'compost_date', 10 );
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $date ) || ! plot31a_event_valid_date( $date ) || $date > wp_date( 'Y-m-d' ) ) throw new RuntimeException( 'Choose a valid activity date.' );
            $material = plot31a_compost_text( 'compost_material' );
            $quantity = plot31a_compost_text( 'compost_quantity', 100 );
            $temperature = plot31a_compost_text( 'compost_temperature', 20 );
            if ( '' !== $temperature && ( ! is_numeric( $temperature ) || (float) $temperature < -50 || (float) $temperature > 100 ) ) throw new RuntimeException( 'Enter a temperature between -50 and 100 °C.' );
            $destination = plot31a_diary_id( 'compost_destination', $_POST );
            $current = plot31a_compost_current( $location );
            if ( ! $cycle ) {
                if ( $current ) throw new RuntimeException( 'Finish the current compost cycle before starting another.' );
                $method = plot31a_compost_text( 'compost_method', 40 );
                if ( ! isset( plot31a_compost_methods()[$method] ) ) throw new RuntimeException( 'Choose a composting method.' );
                $type = 'started'; $destination = 0;
                foreach ( plot31a_compost_cycles( $location ) as $old ) {
                    $old_state = plot31a_compost_state( $old->ID );
                    if ( $old_state['end'] && $date < $old_state['end'] ) throw new RuntimeException( 'The new cycle cannot start before the previous cycle finished.' );
                }
                $created = wp_insert_post( wp_slash( array( 'post_type' => 'plot31a_comp_cycle', 'post_status' => 'draft',
                    'post_title' => get_the_title( $location ) . ' — ' . $date, 'meta_input' => array( '_plot31a_compost_location' => $location, '_plot31a_compost_method' => $method ) ) ), true );
                if ( is_wp_error( $created ) || ! $created ) throw new RuntimeException( 'The cycle could not be created.' );
                $new_cycle = $cycle_id = (int) $created;
                if ( absint( get_post_meta( $cycle_id, '_plot31a_compost_location', true ) ) !== $location || get_post_meta( $cycle_id, '_plot31a_compost_method', true ) !== $method ) throw new RuntimeException( 'The cycle details could not be saved.' );
            } else {
                if ( ! $current || (int) $current->ID !== $cycle_id ) throw new RuntimeException( 'This compost cycle has finished.' );
                $state = plot31a_compost_state( $cycle_id );
                $type = plot31a_compost_text( 'compost_type', 40 );
                if ( ! isset( plot31a_compost_types()[$type] ) || 'started' === $type || $date < $state['start'] ) throw new RuntimeException( 'Invalid activity or date.' );
                if ( 'ready' === $state['status'] && in_array( $type, array( 'ready', 'material' ), true ) ) throw new RuntimeException( 'This cycle is already ready. Finish it before adding new material.' );
                if ( in_array( $type, array( 'ready', 'removed', 'transferred', 'left' ), true ) && $date < $state['last'] ) throw new RuntimeException( 'A cycle milestone must be on or after the most recent recorded activity.' );
                if ( 'material' === $type && '' === $material ) throw new RuntimeException( 'Describe the material added.' );
                if ( 'material' !== $type ) $material = '';
                if ( 'transferred' === $type ) {
                    if ( ! $destination || $location === $destination || ! plot31a_compost_suitable( $destination ) ) throw new RuntimeException( 'Choose a different destination location.' );
                } else $destination = 0;
                if ( 'temperature' === $type && '' === $temperature ) throw new RuntimeException( 'Enter the temperature reading.' );
                if ( 'observation' === $type && '' === trim( sanitize_textarea_field( wp_unslash( $_POST['diary_note'] ) ) ) && '' === $temperature && '' === $quantity ) {
                    $has_photo = false;
                    foreach ( (array) ( $_FILES['diary_photos']['error'] ?? array() ) as $error ) if ( UPLOAD_ERR_NO_FILE !== $error ) $has_photo = true;
                    if ( ! $has_photo ) throw new RuntimeException( 'Add a note, photo or measurement.' );
                }
            }
            $new_entry = plot31a_compost_write_entry( $cycle_id, $type, $date, $request, $material, $quantity, $temperature, $destination );
            if ( $new_cycle ) {
                $published = wp_update_post( array( 'ID' => $new_cycle, 'post_status' => 'publish' ), true );
                if ( is_wp_error( $published ) || ! plot31a_compost_record( $new_cycle, 'plot31a_comp_cycle' ) ) throw new RuntimeException( 'The cycle could not be saved.' );
            }
        }
    } catch ( Throwable $e ) {
        if ( $new_entry ) wp_delete_post( $new_entry, true );
        if ( $new_cycle ) wp_delete_post( $new_cycle, true );
        $failure = $e instanceof RuntimeException ? $e->getMessage() : 'The compost diary could not be saved.';
    } finally { delete_option( $lock ); }
    if ( $failure ) wp_die( esc_html( $failure ), 'Compost diary not saved', array( 'back_link' => true ) );
    wp_safe_redirect( add_query_arg( 'saved', 1, plot31a_compost_url( $location ) ) ); exit;
} );

function plot31a_render_compost_history( $location, $public = true ) {
    if ( $public && ( ! plot31a_public_display_allowed() || ! plot31a_public_get_feature( $location ) || ! plot31a_map_feature_is_visible( $location ) ) ) return;
    if ( ! $public && ! current_user_can( 'manage_options' ) ) return;
    $shown = false;
    foreach ( plot31a_compost_cycles( $location ) as $cycle ) {
        if ( ! plot31a_compost_record( $cycle->ID, 'plot31a_comp_cycle' ) ) continue;
        $entries = array_filter( plot31a_compost_entries( $cycle->ID ), function ( $entry ) use ( $public ) {
            return plot31a_compost_record( $entry->ID, 'plot31a_comp_entry' ) && ( ! $public || plot31a_compost_public_entry( $entry->ID ) );
        } );
        if ( ! $entries ) continue;
        if ( ! $shown ) echo '<section class="plot31a-diary" id="plot31a-compost-diary"><h2>Compost diary</h2>';
        $shown = true;
        $method = plot31a_compost_methods()[ get_post_meta( $cycle->ID, '_plot31a_compost_method', true ) ] ?? 'Composting';
        echo '<h3>' . esc_html( $method ) . '</h3>';
        $start = ''; $ready = '';
        foreach ( $entries as $entry ) {
            if ( 'started' === plot31a_compost_entry_type( $entry->ID ) ) $start = plot31a_compost_entry_date( $entry->ID );
            if ( 'ready' === plot31a_compost_entry_type( $entry->ID ) ) $ready = plot31a_compost_entry_date( $entry->ID );
        }
        if ( ! $public ) {
            $state = plot31a_compost_state( $cycle->ID );
            echo '<p class="plot31a-diary-meta">' . esc_html( ucfirst( $state['status'] ) . ( $state['start'] ? ' · Started ' . plot31a_event_display_date( $state['start'] ) : '' ) ) . '</p>';
        }
        if ( $start && $ready ) {
            $days = (int) ( new DateTimeImmutable( $start ) )->diff( new DateTimeImmutable( $ready ) )->days;
            echo '<p>' . esc_html( $days . ' days from cycle start to recorded readiness.' ) . '</p>';
        } elseif ( ! $public && $start && 'completed' !== $state['status'] ) {
            $days = (int) ( new DateTimeImmutable( $start ) )->diff( new DateTimeImmutable( wp_date( 'Y-m-d' ) ) )->days;
            echo '<p>' . esc_html( $days . ' days since cycle started.' ) . '</p>';
        }
        foreach ( $entries as $entry ) {
            $id = $entry->ID;
            $title = plot31a_compost_types()[ plot31a_compost_entry_type( $id ) ] ?? 'Activity';
            echo '<article class="plot31a-diary-entry" id="plot31a-compost-entry-' . esc_attr( $id ) . '"><h4>' . esc_html( plot31a_event_display_date( plot31a_compost_entry_date( $id ) ) . ' — ' . $title ) . '</h4>';
            foreach ( array( 'material' => 'Material', 'quantity' => 'Quantity', 'temperature' => 'Temperature' ) as $key => $label ) {
                $value = get_post_meta( $id, '_plot31a_compost_' . $key, true );
                if ( '' !== $value ) echo '<p class="plot31a-diary-meta">' . esc_html( $label . ': ' . $value . ( 'temperature' === $key ? ' °C' : '' ) ) . '</p>';
            }
            $destination = absint( get_post_meta( $id, '_plot31a_compost_destination', true ) );
            if ( $destination && ( ! $public || ( plot31a_public_get_feature( $destination ) && plot31a_map_feature_is_visible( $destination ) ) ) ) {
                $url = $public ? plot31a_seo_detail_url( 'feature', $destination ) : plot31a_feature_overview_url( $destination );
                echo '<p>Destination: ' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $destination ) ) . '</a>' : esc_html( get_the_title( $destination ) ) ) . '</p>';
            }
            $note = get_post_meta( $id, '_plot31a_diary_note', true );
            if ( '' !== $note ) echo '<p>' . nl2br( esc_html( $note ) ) . '</p>';
            $photos = plot31a_diary_photo_ids( $id );
            if ( $photos ) {
                echo '<div class="plot31a-diary-gallery">';
                foreach ( $photos as $photo ) printf( '<a href="%s" target="_blank" rel="noopener"><img src="%s" loading="lazy" alt="%s"></a>', esc_url( plot31a_diary_photo_url( $photo ) ), esc_url( plot31a_diary_photo_url( $photo, true ) ), esc_attr( $title . ' photo' ) );
                echo '</div>';
            }
            if ( $public ) plot31a_render_diary_comments( $id );
            else {
                echo '<p class="plot31a-diary-meta">' . ( '1' === get_post_meta( $id, '_plot31a_diary_public', true ) ? 'Shared publicly' : 'Private entry' ) . '</p>';
                printf( '<p><a class="button" href="%s">Edit notes and photos</a>', esc_url( plot31a_compost_url( $location, $id ) ) );
                if ( '1' === get_post_meta( $id, '_plot31a_diary_public', true ) ) printf( ' <a href="%s">Moderate comments</a>', esc_url( add_query_arg( 'p', $id, admin_url( 'edit-comments.php' ) ) ) );
                echo '</p>';
            }
            echo '</article>';
        }
    }
    if ( $shown ) echo '</section>';
    elseif ( ! $public ) echo '<p>No compost diary entries yet.</p>';
}
function plot31a_compost_shortcut( $location ) {
    if ( current_user_can( 'manage_options' ) && ( plot31a_compost_suitable( $location ) || plot31a_compost_cycles( $location ) ) ) printf( '<p><a class="plot31a-quick-button" href="%s">Compost diary / record activity</a></p>', esc_url( plot31a_compost_url( $location ) ) );
}

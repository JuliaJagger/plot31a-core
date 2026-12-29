<?php
/** Plot31a growing diary: event-linked observations, optimised Media Library photos, moderated comments. */
defined( 'ABSPATH' ) || exit;

function plot31a_diary_id( $key, $source = null ) {
    $source = $source ?? $_GET;
    return isset( $source[$key] ) && is_scalar( $source[$key] ) ? absint( $source[$key] ) : 0;
}
function plot31a_diary_batch( $id ) {
    return plot31a_public_growing_record( $id, 'plot31a_batch' );
}
function plot31a_diary_event( $id ) {
    $event = plot31a_public_growing_record( $id, 'plot31a_event' );
    if ( ! $event ) return null;
    $data = plot31a_event_data( $id );
    return ! is_wp_error( $data ) && 'actual' === $data['state'] && plot31a_diary_batch( $data['batch_id'] ) ? $data : null;
}
function plot31a_diary_public_batch( $id ) {
    static $cache = array();
    if ( isset( $cache[$id] ) ) return $cache[$id];
    $cache[$id] = false;
    $batch = plot31a_diary_batch( $id );
    if ( ! $batch ) return false;
    $crop = absint( get_post_meta( $id, '_plot31a_batch_crop_id', true ) );
    $variety = absint( get_post_meta( $id, '_plot31a_batch_variety_id', true ) );
    if ( ! plot31a_public_growing_record( $crop, 'plot31a_crop' ) ||
         ( $variety && ! plot31a_public_growing_record( $variety, 'plot31a_variety' ) ) ) return false;
    // An explicitly shared entry must belong to a batch with a public current or historical assignment.
    $groups = plot31a_crop_overview_get_assignments( array( $batch ) );
    foreach ( array( 'active', 'completed' ) as $status ) foreach ( $groups[$status] ?? array() as $item ) {
        $location = absint( $item['location_id'] );
        if ( ! plot31a_public_get_feature( $location ) ) continue;
        foreach ( plot31a_public_growing_items( $location ) as $public_item ) {
            if ( (int) $public_item['batch_id'] === (int) $id && in_array( $public_item['status'], array( 'active', 'completed' ), true ) ) {
                return $cache[$id] = true;
            }
        }
    }
    return false;
}
function plot31a_diary_public_event( $id ) {
    if ( ! plot31a_public_display_allowed() || '1' !== get_post_meta( $id, '_plot31a_diary_public', true ) ) return false;
    $data = plot31a_diary_event( $id );
    return $data && plot31a_diary_public_batch( $data['batch_id'] );
}
function plot31a_diary_url( $batch_id, $assignment_id = 0, $event_id = 0, $add = false ) {
    return add_query_arg( array_filter( array(
        'page' => 'plot31a-growing-diary', 'batch_id' => absint( $batch_id ),
        'assignment_id' => absint( $assignment_id ), 'event_id' => absint( $event_id ),
        'add_observation' => $add ? 1 : 0,
    ) ), admin_url( 'admin.php' ) );
}
add_action( 'admin_menu', function () {
    add_submenu_page( null, 'Growing diary', 'Growing diary', 'manage_options', 'plot31a-growing-diary', 'plot31a_render_diary_admin' );
}, 30 );
function plot31a_diary_admin_links( $item ) {
    if ( ! in_array( $item['status'], array( 'active', 'planned', 'completed' ), true ) ) return;
    printf( '<a href="%s">View growing diary</a><br>', esc_url( plot31a_diary_url( $item['batch_id'], $item['assignment_id'] ) ) );
    if ( 'planned' !== $item['status'] ) printf( '<a href="%s">Add observation</a><br>', esc_url( plot31a_diary_url( $item['batch_id'], $item['assignment_id'], 0, true ) ) );
}
function plot31a_diary_assignment( $batch_id, $assignment_id ) {
    if ( ! $assignment_id || 'plot31a_assignment' !== get_post_type( $assignment_id ) || 'publish' !== get_post_status( $assignment_id ) ) return null;
    $item = plot31a_assignment_get_details( $assignment_id );
    return ! is_wp_error( $item ) && (int) $item['batch_id'] === (int) $batch_id ? $item : null;
}
function plot31a_diary_photo_ids( $event_id ) {
    $ids = get_post_meta( $event_id, '_plot31a_diary_photos', true );
    if ( ! is_array( $ids ) ) return array();
    return array_values( array_filter( array_unique( array_map( 'absint', $ids ) ), function ( $id ) use ( $event_id ) {
        return 'attachment' === get_post_type( $id ) && (int) get_post_meta( $id, '_plot31a_diary_photo_event', true ) === (int) $event_id;
    } ) );
}
/** Diary images use normal WordPress Media Library URLs and attachment metadata. */
function plot31a_diary_photo_url( $id, $thumb = false ) {
    return $thumb ? wp_get_attachment_image_url( $id, 'medium' ) : wp_get_attachment_url( $id );
}
function plot31a_diary_remove_photo( $id ) {
    if ( 'attachment' === get_post_type( $id ) && get_post_meta( $id, '_plot31a_diary_photo_event', true ) ) {
        wp_delete_attachment( $id, true );
    }
}
add_action( 'before_delete_post', function ( $id ) {
    if ( ! in_array( get_post_type( $id ), array( 'plot31a_event', 'plot31a_comp_entry' ), true ) ) return;
    foreach ( plot31a_diary_photo_ids( $id ) as $photo_id ) plot31a_diary_remove_photo( $photo_id );
} );
function plot31a_diary_strip_photo_metadata( $path ) {
    // GD re-encoding does not preserve EXIF. For Imagick, strip it explicitly.
    if ( class_exists( 'Imagick' ) ) {
        $image = new Imagick( $path );
        try {
            $image->stripImage();
            if ( ! $image->writeImage( $path ) ) throw new RuntimeException( 'Photo metadata could not be removed.' );
        } finally { $image->clear(); }
    }
    // Use the same file permissions as WordPress uploads.
    $perms = fileperms( dirname( $path ) );
    if ( false !== $perms ) @chmod( $path, 0666 & $perms );
}
function plot31a_diary_upload_photos( $event_id ) {
    $uploads = $_FILES['diary_photos'] ?? null;
    if ( ! $uploads ) return array();
    if ( ! isset( $uploads['error'] ) || ! is_array( $uploads['error'] ) || count( $uploads['error'] ) > 8 ) return new WP_Error( 'photos', 'Choose up to eight photos at a time.' );
    $added = array();
    $paths = array();
    try {
        foreach ( $uploads['error'] as $i => $error ) {
            if ( UPLOAD_ERR_NO_FILE === $error ) continue;
            if ( UPLOAD_ERR_OK !== $error || ! isset( $uploads['tmp_name'][$i] ) || ! is_string( $uploads['tmp_name'][$i] ) || ! is_uploaded_file( $uploads['tmp_name'][$i] ) ) throw new RuntimeException( 'A photo could not be uploaded. Please try again with smaller photos.' );
            $tmp = $uploads['tmp_name'][$i];
            if ( filesize( $tmp ) > 15 * MB_IN_BYTES || ! in_array( wp_get_image_mime( $tmp ), array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) throw new RuntimeException( 'Use JPEG, PNG or WebP photos, up to 15 MB each.' );
            $upload_dir = wp_upload_dir();
            if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['path'] ) || ! is_dir( $upload_dir['path'] ) || ! is_writable( $upload_dir['path'] ) ) {
                throw new RuntimeException( 'The WordPress uploads folder is unavailable or not writable.' );
            }
            $dir = $upload_dir['path'];
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $editor = wp_get_image_editor( $tmp );
            if ( is_wp_error( $editor ) ) throw new RuntimeException( 'The server could not process this photo.' );
            if ( method_exists( $editor, 'maybe_exif_rotate' ) ) {
                $rotated = $editor->maybe_exif_rotate();
                if ( is_wp_error( $rotated ) ) throw new RuntimeException( 'The photo could not be rotated.' );
            }
            $size = $editor->get_size();
            if ( max( $size['width'], $size['height'] ) > 1600 && is_wp_error( $editor->resize( 1600, 1600, false ) ) ) throw new RuntimeException( 'The photo could not be resized.' );
            $format = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ? 'image/webp' : 'image/jpeg';
            $ext = 'image/webp' === $format ? 'webp' : 'jpg';
            $name = wp_unique_filename( $dir, 'plot31a-diary-' . wp_generate_uuid4() . '.' . $ext );
            $path = trailingslashit( $dir ) . $name;
            $paths[] = $path;
            $editor->set_quality( 78 );
            $saved = $editor->save( $path, $format );
            if ( is_wp_error( $saved ) || ! is_file( $path ) ) throw new RuntimeException( 'The optimised photo could not be saved.' );
            plot31a_diary_strip_photo_metadata( $path );
            // Only the optimised image is registered, not the original mobile upload.
            unset( $editor );
            $id = wp_insert_attachment( array(
                'post_title' => 'plot31a_comp_entry' === get_post_type( $event_id ) ? 'Compost diary photo' : 'Growing diary photo', 'post_status' => 'inherit',
                'post_mime_type' => $format, 'post_parent' => $event_id,
                'meta_input' => array( '_plot31a_diary_photo_event' => $event_id ),
            ), $path, $event_id, true );
            if ( is_wp_error( $id ) || ! $id ) throw new RuntimeException( 'The photo could not be added to the Media Library.' );
            $added[] = (int) $id;

            // Retain only normal thumbnail and medium derivatives for diary photos.
            // Other WordPress images continue to use the site's usual image sizes.
            $sizes = static function ( $sizes, $metadata, $attachment_id ) use ( $id ) {
                return (int) $attachment_id === (int) $id ? array_intersect_key( $sizes, array_flip( array( 'thumbnail', 'medium' ) ) ) : $sizes;
            };
            $no_rescale = static function ( $threshold, $imagesize, $file, $attachment_id ) use ( $id ) {
                return (int) $attachment_id === (int) $id ? false : $threshold;
            };
            add_filter( 'intermediate_image_sizes_advanced', $sizes, PHP_INT_MAX, 3 );
            add_filter( 'big_image_size_threshold', $no_rescale, PHP_INT_MAX, 4 );
            try {
                $metadata = wp_generate_attachment_metadata( $id, $path );
                if ( ! is_array( $metadata ) || empty( $metadata['width'] ) || empty( $metadata['height'] ) || empty( $metadata['file'] ) ) {
                    throw new RuntimeException( 'WordPress could not create photo metadata.' );
                }
                wp_update_attachment_metadata( $id, $metadata );
                $stored = wp_get_attachment_metadata( $id );
                if ( ! is_array( $stored ) || empty( $stored['file'] ) ) throw new RuntimeException( 'The photo metadata could not be saved.' );
            } finally {
                remove_filter( 'intermediate_image_sizes_advanced', $sizes, PHP_INT_MAX );
                remove_filter( 'big_image_size_threshold', $no_rescale, PHP_INT_MAX );
            }
        }
    } catch ( Throwable $e ) {
        foreach ( $added as $id ) plot31a_diary_remove_photo( $id );
        foreach ( $paths as $path ) if ( is_file( $path ) ) wp_delete_file( $path );
        return new WP_Error( 'photo_error', $e instanceof RuntimeException ? $e->getMessage() : 'A photo could not be saved.' );
    }
    return $added;
}
function plot31a_diary_fields( $event_id = 0, $show_note = true, $state_name = '' ) {
    $note = $event_id ? get_post_meta( $event_id, '_plot31a_diary_note', true ) : '';
    $public = $event_id && '1' === get_post_meta( $event_id, '_plot31a_diary_public', true );
    ?>
    <fieldset class="plot31a-diary-fields" id="plot31a-diary-fields">
        <legend><strong>Growing diary</strong></legend>
        <?php if ( $show_note ) : ?>
            <p><label for="plot31a_diary_note"><strong>Notes (optional)</strong></label></p>
            <textarea id="plot31a_diary_note" name="diary_note" rows="5" maxlength="10000" class="large-text" placeholder="Condition, observations, or anything to remember"><?php echo esc_textarea( $note ); ?></textarea>
        <?php else : ?>
            <input type="hidden" name="diary_note" value="">
            <p class="description">The activity notes above will be included in this diary entry.</p>
        <?php endif; ?>
        <p><label for="plot31a_diary_photos"><strong>Add photos (optional)</strong></label></p>
        <input id="plot31a_diary_photos" type="file" name="diary_photos[]" accept="image/jpeg,image/png,image/webp" multiple>
        <p class="description">Select up to eight JPEG, PNG or WebP photos at a time, 15 MB each. Originals are not kept on the website.</p>
        <div id="plot31a-diary-preview" class="plot31a-diary-gallery" aria-live="polite"></div>
        <?php if ( $event_id ) foreach ( plot31a_diary_photo_ids( $event_id ) as $id ) : ?>
            <div class="plot31a-diary-existing"><a href="<?php echo esc_url( plot31a_diary_photo_url( $id ) ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( plot31a_diary_photo_url( $id, true ) ); ?>" alt="Diary photo"></a>
            <label><input type="checkbox" name="diary_remove[]" value="<?php echo esc_attr( $id ); ?>"> Remove photo when saved</label></div>
        <?php endforeach; ?>
        <p><label><input type="checkbox" name="diary_public" value="1" <?php checked( $public ); ?>> Share this diary entry and its photos on the public website</label></p>
        <p class="description">Unchecked entries are not displayed on the public diary. Photos are stored in the WordPress Media Library and may still be accessible by direct URL. Existing activity notes are not published automatically.</p>
    </fieldset>
    <script>
    (function(){
        const input=document.getElementById('plot31a_diary_photos'), preview=document.getElementById('plot31a-diary-preview');
        const fieldset=document.getElementById('plot31a-diary-fields'), stateName=<?php echo wp_json_encode( $state_name ); ?>;
        if (fieldset && stateName) {
            const form=fieldset.closest('form');
            function refresh(){const checked=Array.from(form.elements).find(e=>e.name===stateName&&e.checked);fieldset.hidden=!(checked&&checked.value==='actual');fieldset.disabled=fieldset.hidden;}
            form.addEventListener('change',refresh);refresh();
        }
        if(!input||!preview||typeof DataTransfer==='undefined') return;
        let files=[], urls=[];
        function draw(){
            urls.forEach(u=>URL.revokeObjectURL(u)); urls=[]; preview.replaceChildren();
            const dt=new DataTransfer(); files.forEach(f=>dt.items.add(f)); input.files=dt.files;
            files.forEach((file,i)=>{
                const box=document.createElement('div'), img=document.createElement('img'), button=document.createElement('button');
                const url=URL.createObjectURL(file); urls.push(url); img.src=url; img.alt='Selected photo '+(i+1);
                button.type='button'; button.className='button'; button.textContent='Remove'; button.addEventListener('click',()=>{files.splice(i,1);draw();});
                box.append(img,button); preview.append(box);
            });
        }
        input.addEventListener('change',()=>{
            const next=Array.from(input.files);
            next.forEach(f=>{if(!files.some(e=>e.name===f.name&&e.size===f.size&&e.lastModified===f.lastModified)) files.push(f);});
            if(files.length>8){alert('Choose up to eight photos per save. You can add more afterwards.');files=files.slice(0,8);}
            draw();
        });
    })();
    </script>
    <?php
}
/** Save only explicitly submitted diary fields; legacy event content is never overwritten. */
function plot31a_diary_save_fields( $event_id, $note_override = null ) {
    if ( ! isset( $_POST['diary_note'] ) ) return true;
    if ( ! is_string( $_POST['diary_note'] ) ) return new WP_Error( 'note', 'Invalid diary note.' );
    $note = null === $note_override ? sanitize_textarea_field( wp_unslash( $_POST['diary_note'] ) ) : sanitize_textarea_field( $note_override );
    if ( strlen( $note ) > 40000 ) return new WP_Error( 'note', 'The diary note is too long.' );
    $old = plot31a_diary_photo_ids( $event_id );
    $remove = $_POST['diary_remove'] ?? array();
    if ( ! is_array( $remove ) ) return new WP_Error( 'photos', 'Invalid photo selection.' );
    $remove = array_intersect( $old, array_map( 'absint', array_filter( $remove, 'is_scalar' ) ) );
    $added = plot31a_diary_upload_photos( $event_id );
    if ( is_wp_error( $added ) ) return $added;
    $next = array_values( array_merge( array_diff( $old, $remove ), $added ) );
    $values = array( '_plot31a_diary_note' => $note, '_plot31a_diary_photos' => $next,
        '_plot31a_diary_public' => isset( $_POST['diary_public'] ) && '1' === $_POST['diary_public'] ? '1' : '0' );
    $original = array();
    foreach ( $values as $key => $value ) $original[$key] = array( metadata_exists( 'post', $event_id, $key ), get_post_meta( $event_id, $key, true ) );
    foreach ( $values as $key => $value ) {
        update_post_meta( $event_id, $key, wp_slash( $value ) );
        if ( get_post_meta( $event_id, $key, true ) !== $value ) {
            foreach ( $original as $k => $v ) {
                if ( $v[0] ) update_post_meta( $event_id, $k, wp_slash( $v[1] ) ); else delete_post_meta( $event_id, $k );
            }
            foreach ( $added as $id ) plot31a_diary_remove_photo( $id );
            return new WP_Error( 'diary_save', 'The diary could not be saved.' );
        }
    }
    foreach ( $remove as $id ) plot31a_diary_remove_photo( $id );
    return true;
}

function plot31a_render_diary_admin() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Access denied.' );
    $batch_id = plot31a_diary_id( 'batch_id' );
    $assignment_id = plot31a_diary_id( 'assignment_id' );
    $event_id = plot31a_diary_id( 'event_id' );
    $batch = plot31a_diary_batch( $batch_id );
    $assignment = plot31a_diary_assignment( $batch_id, $assignment_id );
    $event = $event_id ? plot31a_diary_event( $event_id ) : null;
    if ( ! $batch || ( $event_id && ( ! $event || $event['batch_id'] !== $batch_id ) ) ) wp_die( 'Growing diary unavailable.' );
    $add = ! $event_id && plot31a_diary_id( 'add_observation' );
    if ( $add && ( ! $assignment || ! in_array( $assignment['status'], array( 'active', 'completed' ), true ) ) ) wp_die( 'Select a current or historical growing assignment.' );
    $season = get_post_meta( $batch_id, '_plot31a_batch_season', true );
    echo '<div class="wrap plot31a-diary"><h1>Growing diary</h1><h2>' . esc_html( plot31a_growing_crop_label( $batch_id ) . ' — ' . $season ) . '</h2>';
    if ( $assignment ) printf( '<p><a href="%s">← Back to %s</a></p>', esc_url( plot31a_feature_overview_url( $assignment['location_id'] ) ), esc_html( get_the_title( $assignment['location_id'] ) ) );
    if ( plot31a_diary_id( 'saved' ) ) echo '<div class="notice notice-success inline"><p>Growing diary saved.</p></div>';
    if ( $add || $event_id ) {
        echo '<h3>' . esc_html( $add ? 'Add observation' : 'Edit diary entry' ) . '</h3>';
        if ( $event_id ) {
            $legacy = get_post_field( 'post_content', $event_id );
            if ( trim( $legacy ) !== '' ) echo '<details><summary>Existing activity notes (private)</summary><div>' . wp_kses_post( wpautop( $legacy ) ) . '</div></details>';
        }
        ?>
        <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="plot31a_save_diary">
            <input type="hidden" name="batch_id" value="<?php echo esc_attr( $batch_id ); ?>">
            <input type="hidden" name="assignment_id" value="<?php echo esc_attr( $assignment_id ); ?>">
            <input type="hidden" name="event_id" value="<?php echo esc_attr( $event_id ); ?>">
            <?php wp_nonce_field( 'plot31a_save_diary_' . $batch_id . '_' . $event_id . '_' . $assignment_id ); ?>
            <input type="hidden" name="diary_request" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
            <?php if ( $add ) : ?><p><label for="diary_date">Observation date</label><br><input required type="date" id="diary_date" name="diary_date" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></p><?php endif; ?>
            <?php plot31a_diary_fields( $event_id ); ?>
            <p><button class="button button-primary" type="submit">Save diary entry</button> <a class="button" href="<?php echo esc_url( plot31a_diary_url( $batch_id, $assignment_id ) ); ?>">Cancel</a></p>
        </form>
        <?php
    } else {
        if ( $assignment && in_array( $assignment['status'], array( 'active', 'completed' ), true ) ) printf( '<p><a class="button button-primary" href="%s">Add observation</a></p>', esc_url( plot31a_diary_url( $batch_id, $assignment_id, 0, true ) ) );
        plot31a_render_diary_entries( $batch_id, false, $assignment_id );
    }
    echo '</div>';
}
add_action( 'admin_post_plot31a_save_diary', function () {
    if ( ! current_user_can( 'manage_options' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) wp_die( 'Access denied.' );
    $batch_id = plot31a_diary_id( 'batch_id', $_POST );
    $assignment_id = plot31a_diary_id( 'assignment_id', $_POST );
    $event_id = plot31a_diary_id( 'event_id', $_POST );
    $quick = isset( $_POST['quick_observation'] ) && '1' === $_POST['quick_observation'];
    if ( $quick ) {
        check_admin_referer( 'plot31a_quick_observation' );
        if ( $event_id || 'plot31a_assignment' !== get_post_type( $assignment_id ) || 'publish' !== get_post_status( $assignment_id ) ) wp_die( 'Select a currently growing crop.' );
        $item = plot31a_assignment_get_details( $assignment_id );
        if ( is_wp_error( $item ) || 'active' !== $item['status'] ) wp_die( 'Select a currently growing crop.' );
        $batch_id = (int) $item['batch_id'];
    } else {
        check_admin_referer( 'plot31a_save_diary_' . $batch_id . '_' . $event_id . '_' . $assignment_id );
    }
    if ( ! plot31a_diary_batch( $batch_id ) || ! isset( $_POST['diary_note'] ) || ! is_string( $_POST['diary_note'] ) ) wp_die( 'Invalid diary entry.' );
    $created = false;
    if ( $event_id ) {
        $event = plot31a_diary_event( $event_id );
        if ( ! $event || (int) $event['batch_id'] !== $batch_id ) wp_die( 'Invalid diary activity.' );
    } else {
        $item = plot31a_diary_assignment( $batch_id, $assignment_id );
        $date = isset( $_POST['diary_date'] ) && is_string( $_POST['diary_date'] ) ? sanitize_text_field( wp_unslash( $_POST['diary_date'] ) ) : '';
        if ( ! $item || ! in_array( $item['status'], array( 'active', 'completed' ), true ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $date ) || ! plot31a_event_valid_date( $date ) || $date > wp_date( 'Y-m-d' ) ) wp_die( 'Invalid observation date or growing assignment.' );
        $has_upload = false;
        foreach ( (array) ( $_FILES['diary_photos']['error'] ?? array() ) as $error ) if ( UPLOAD_ERR_NO_FILE !== $error ) $has_upload = true;
        if ( '' === trim( sanitize_textarea_field( wp_unslash( $_POST['diary_note'] ) ) ) && ! $has_upload ) wp_die( 'Enter a note or select a photo.', '', array( 'back_link' => true ) );
        $request = isset( $_POST['diary_request'] ) && is_string( $_POST['diary_request'] ) ? sanitize_text_field( wp_unslash( $_POST['diary_request'] ) ) : '';
        if ( ! preg_match( '/^[a-f0-9-]{36}$/D', $request ) ) wp_die( 'Invalid observation request.' );
        $request_key = 'plot31a_diary_request_' . $request;
        if ( get_posts( array( 'post_type' => 'plot31a_event', 'post_status' => array( 'draft', 'publish' ), 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_plot31a_diary_request', 'meta_value' => $request ) ) ) wp_die( 'This observation has already been saved.' );
        if ( ! add_option( $request_key, time(), '', false ) ) wp_die( 'This observation is already being processed or saved.' );
        if ( get_posts( array( 'post_type' => 'plot31a_event', 'post_status' => array( 'draft', 'publish' ), 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_plot31a_diary_request', 'meta_value' => $request ) ) ) { delete_option( $request_key ); wp_die( 'This observation has already been saved.' ); }
        $location = (int) $item['location_id'];
        $event_id = wp_insert_post( wp_slash( array(
            'post_type' => 'plot31a_event', 'post_status' => 'draft', 'post_title' => 'Observation — ' . plot31a_growing_crop_label( $batch_id ),
            'meta_input' => array(
                '_plot31a_event_batch_id' => $batch_id, '_plot31a_event_type' => 'observation', '_plot31a_event_state' => 'actual',
                '_plot31a_event_date' => $date, '_plot31a_event_quantity' => '', '_plot31a_event_unit' => '',
                '_plot31a_event_from_id' => plot31a_event_location_is_available( $location, 'actual' ) ? $location : 0,
                '_plot31a_event_to_id' => 0, '_plot31a_diary_location' => $location, '_plot31a_diary_assignment' => $assignment_id, '_plot31a_diary_request' => $request,
            ),
        ) ), true );
        if ( is_wp_error( $event_id ) || ! $event_id ) { delete_option( $request_key ); wp_die( 'The observation could not be created.' ); }
        $created = true;
    }
    $lock = 'plot31a_diary_lock_' . $event_id;
    if ( ! add_option( $lock, time(), '', false ) ) wp_die( 'This diary entry is already being saved.' );
    try {
        $saved = plot31a_diary_save_fields( $event_id );
        if ( ! is_wp_error( $saved ) && $created ) {
            $published = wp_update_post( array( 'ID' => $event_id, 'post_status' => 'publish' ), true );
            if ( is_wp_error( $published ) || ! plot31a_diary_event( $event_id ) ) $saved = new WP_Error( 'publish', 'The observation could not be published.' );
        }
        if ( is_wp_error( $saved ) && $created ) {
            foreach ( plot31a_diary_photo_ids( $event_id ) as $id ) plot31a_diary_remove_photo( $id );
            wp_delete_post( $event_id, true );
        }
    } finally { delete_option( $lock ); if ( isset( $request_key ) ) delete_option( $request_key ); }
    if ( is_wp_error( $saved ) ) wp_die( esc_html( $saved->get_error_message() ), 'Diary not saved', array( 'back_link' => true ) );
    wp_safe_redirect( add_query_arg( 'saved', 1, $quick ? plot31a_quick_url() : plot31a_diary_url( $batch_id, $assignment_id ) ) );
    exit;
} );

function plot31a_render_diary_entries( $batch_id, $public = false, $assignment_id = 0 ) {
    if ( $public && ! plot31a_public_display_allowed() ) return;
    if ( ! $public && ! current_user_can( 'manage_options' ) ) return;
    $shown = 0;
    foreach ( plot31a_batch_get_events( $batch_id ) as $post ) {
        $id = $post->ID;
        $event = plot31a_diary_event( $id );
        if ( ! $event || ( $public && ! plot31a_diary_public_event( $id ) ) ) continue;
        $shown++;
        $note = get_post_meta( $id, '_plot31a_diary_note', true );
        $photos = plot31a_diary_photo_ids( $id );
        $location = $event['to_id'] ?: ( $event['from_id'] ?: absint( get_post_meta( $id, '_plot31a_diary_location', true ) ) );
        $title = plot31a_event_types()[ $event['type'] ][0] ?? 'Activity';
        $label = plot31a_event_display_date( $event['date'] ) ?: 'Date not recorded';
        echo '<article class="plot31a-diary-entry" id="plot31a-diary-event-' . esc_attr( $id ) . '">';
        echo '<h3>' . esc_html( $label . ' — ' . $title ) . '</h3>';
        if ( $location && ( ! $public || plot31a_public_get_feature( $location ) ) ) echo '<p class="plot31a-diary-meta">' . esc_html( plot31a_event_location_name( $location ) ) . '</p>';
        if ( ! $public ) echo '<p class="plot31a-diary-meta">' . ( '1' === get_post_meta( $id, '_plot31a_diary_public', true ) ? 'Public diary entry' : 'Private activity' ) . '</p>';
        $measurements = array();
        if ( 'harvested' === $event['type'] ) {
            $harvest = plot31a_harvest_get_measurements( $id );
            if ( ! is_wp_error( $harvest ) ) {
                if ( null !== $harvest['weight_g'] ) $measurements[] = number_format_i18n( $harvest['weight_g'] / 1000, 3 ) . ' kg';
                if ( null !== $harvest['quantity'] ) $measurements[] = number_format_i18n( $harvest['quantity'] ) . ' ' . ( plot31a_harvest_units()[ $harvest['unit'] ] ?? '' );
            }
        } elseif ( '' !== $event['quantity'] ) {
            $measurements[] = $event['quantity'] . ' ' . ( plot31a_event_units()[ $event['unit'] ] ?? '' );
        }
        if ( $measurements ) echo '<p class="plot31a-diary-meta">' . esc_html( implode( ' · ', $measurements ) ) . '</p>';
        if ( '' !== $note ) echo '<p class="plot31a-diary-note">' . nl2br( esc_html( $note ) ) . '</p>';
        if ( ! $public && '' !== trim( $post->post_content ) && trim( $post->post_content ) !== trim( $note ) ) echo '<details><summary>Original activity notes (private)</summary>' . wp_kses_post( wpautop( $post->post_content ) ) . '</details>';
        if ( $photos ) {
            echo '<div class="plot31a-diary-gallery">';
            foreach ( $photos as $photo ) printf( '<a href="%s" target="_blank" rel="noopener"><img src="%s" loading="lazy" alt="%s"></a>', esc_url( plot31a_diary_photo_url( $photo ) ), esc_url( plot31a_diary_photo_url( $photo, true ) ), esc_attr( $title . ' photo' ) );
            echo '</div>';
        }
        if ( $public ) plot31a_render_diary_comments( $id );
        else {
            printf( '<p><a class="button" href="%s">Edit notes and photos</a>', esc_url( plot31a_diary_url( $batch_id, $assignment_id, $id ) ) );
            if ( '1' === get_post_meta( $id, '_plot31a_diary_public', true ) ) printf( ' <a href="%s">Moderate comments</a>', esc_url( add_query_arg( 'p', $id, admin_url( 'edit-comments.php' ) ) ) );
            echo '</p>';
        }
        echo '</article>';
    }
    if ( ! $shown ) echo '<p>' . ( $public ? 'No public diary entries yet.' : 'No completed activities recorded yet.' ) . '</p>';
}

/** Keep catalogue filters and location/crop IDs, but not diary selection or comment messages. */
function plot31a_diary_clean_url() {
    return remove_query_arg( array( 'plot31a_diary_all', 'plot31a_diary_batch', 'plot31a_comment_status', 'plot31a_discussion', 'plot31a_subscribe' ) );
}
function plot31a_diary_public_link( $batch_id ) {
    return add_query_arg( 'plot31a_diary_batch', absint( $batch_id ), plot31a_diary_clean_url() ) . '#plot31a-diary';
}

/** Group only the public assignments already present on this crop or feature page. */
function plot31a_diary_public_groups( $items ) {
    $groups = array();
    $statuses = array( 'active' => 'Currently growing', 'completed' => 'Previously grown' );
    foreach ( $items as $item ) {
        $id = absint( $item['batch_id'] ?? 0 );
        $status = $item['status'] ?? '';
        if ( ! $id || ! isset( $statuses[$status] ) || ! plot31a_diary_batch( $id ) ) continue;
        if ( ! isset( $groups[$id] ) ) $groups[$id] = array( 'statuses' => array(), 'locations' => array() );
        $groups[$id]['statuses'][$status] = $statuses[$status];
        if ( ! empty( $item['feature_name'] ) ) $groups[$id]['locations'][] = $item['feature_name'];
    }
    return $groups;
}

/** Display the current and historical batches; future planting belongs in the growing plan. */
function plot31a_render_public_diary( $items, $all = false, $crop_name = '' ) {
    $batch_id = plot31a_diary_id( 'plot31a_diary_batch' );
    if ( ( ! $all && ! $batch_id ) || ! plot31a_public_display_allowed() ) return;
    $groups = plot31a_diary_public_groups( $items );
    if ( ! $all ) $groups = isset( $groups[$batch_id] ) ? array( $batch_id => $groups[$batch_id] ) : array();
    if ( ! $groups && ! $crop_name ) return; // Invalid selection on a feature page.
    $title = $crop_name ?: ( $groups ? plot31a_growing_crop_label( $batch_id ) : '' );
    echo '<section class="plot31a-diary" id="plot31a-diary"><h2>Growing diary' . ( $title ? ' — ' . esc_html( $title ) : '' ) . '</h2>';
    if ( ! $groups ) echo '<p>No growing records are available for this selection.</p>';
    foreach ( $groups as $id => $group ) {
        $season = get_post_meta( $id, '_plot31a_batch_season', true );
        $label = plot31a_growing_crop_label( $id );
        if ( $all || $crop_name ) echo '<h3>' . esc_html( ( $season ? $season . ' — ' : '' ) . $label ) . '</h3>';
        elseif ( $season ) echo '<p>' . esc_html( $season . ' growing season' ) . '</p>';
        $details = array_values( $group['statuses'] );
        if ( $group['locations'] ) $details[] = implode( ', ', array_unique( $group['locations'] ) );
        echo '<p class="plot31a-diary-meta">' . esc_html( implode( ' · ', $details ) ) . '</p>';
        if ( plot31a_diary_public_batch( $id ) ) {
            plot31a_render_diary_entries( $id, true );
        } else {
            echo '<p>No public diary entries yet.</p>';
        }
    }
    echo '</section>';
}

/** WordPress comments stay closed on the private post types; only this gated form accepts submissions. */
function plot31a_diary_comment_target( $id ) {
    if ( ! plot31a_public_display_allowed() ) return false;
    if ( 'plot31a_crop' === get_post_type( $id ) ) return (bool) plot31a_public_growing_record( $id, 'plot31a_crop' );
    if ( 'plot31a_comp_entry' === get_post_type( $id ) ) return plot31a_compost_public_entry( $id );
    return (bool) plot31a_diary_public_event( $id );
}
add_filter( 'comments_open', function ( $open, $id ) {
    return in_array( get_post_type( $id ), array( 'plot31a_event', 'plot31a_crop', 'plot31a_comp_entry' ), true ) ? false : $open;
}, 20, 2 );
// Do not expose comments attached to internal records in general feeds, widgets or REST queries.
add_filter( 'comments_clauses', function ( $clauses, $query ) {
    if ( is_admin() || ! empty( $query->query_vars['plot31a_diary_comment_query'] ) ) return $clauses;
    global $wpdb;
    $clauses['where'] .= ( empty( $clauses['where'] ) ? '' : ' AND ' ) . "{$wpdb->comments}.comment_post_ID NOT IN (SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('plot31a_event','plot31a_crop','plot31a_comp_entry'))";
    return $clauses;
}, 10, 2 );
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
    if ( current_user_can( 'manage_options' ) ) return $response;
    if ( preg_match( '~^/wp/v2/comments/(\d+)/?$~D', $request->get_route(), $match ) ) {
        $comment = get_comment( (int) $match[1] );
        if ( $comment && in_array( get_post_type( $comment->comment_post_ID ), array( 'plot31a_event', 'plot31a_crop', 'plot31a_comp_entry' ), true ) ) {
            return new WP_Error( 'rest_comment_invalid_id', 'Comment not found.', array( 'status' => 404 ) );
        }
    }
    return $response;
}, 10, 3 );
function plot31a_diary_comments( $id ) {
    return get_comments( array( 'post_id' => $id, 'status' => 'approve', 'type' => 'comment', 'orderby' => 'comment_date_gmt', 'order' => 'ASC', 'plot31a_diary_comment_query' => true ) );
}
function plot31a_render_diary_comments( $id ) {
    if ( ! plot31a_diary_comment_target( $id ) ) return;
    $comments = plot31a_diary_comments( $id );
    $anchor = 'plot31a-comments-' . $id;
    $submitted = plot31a_diary_id( 'plot31a_comment_status' ) === $id;
    $open = $submitted || plot31a_diary_id( 'plot31a_discussion' ) === $id;
    $general = 'plot31a_crop' === get_post_type( $id );
    $action_label = $general ? 'Leave advice or ask a question' : 'Comment on this diary entry';
    $count = count( $comments );
    echo '<details class="plot31a-diary-comments" id="' . esc_attr( $anchor ) . '"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html( $action_label ) . ( $count ? ' (' . esc_html( $count . ( 1 === $count ? ' comment' : ' comments' ) ) . ')' : '' ) . '</summary>';
    if ( $submitted ) echo '<p role="status">' . ( current_user_can( 'manage_options' ) ? 'Thank you. Your comment has been saved.' : 'Thank you. Your comment has been submitted for moderation. If you requested reply notifications, look for a confirmation email after approval.' ) . '</p>';
    foreach ( $comments as $comment ) {
        $owner = $comment->user_id && user_can( $comment->user_id, 'manage_options' );
        echo '<div class="plot31a-diary-comment" id="plot31a-comment-' . esc_attr( $comment->comment_ID ) . '"><strong>' . esc_html( $comment->comment_author ) . '</strong>' . ( $owner ? ' — Plot owner' : '' );
        if ( $comment->comment_parent ) {
            $parent = get_comment( $comment->comment_parent );
            if ( $parent && (int) $parent->comment_post_ID === (int) $id && '1' === $parent->comment_approved ) echo ' <small>in reply to ' . esc_html( $parent->comment_author ) . '</small>';
        }
        echo '<p>' . nl2br( esc_html( $comment->comment_content ) ) . '</p></div>';
    }
    ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="plot31a-comment-form">
        <input type="hidden" name="action" value="plot31a_diary_comment">
        <input type="hidden" name="target_id" value="<?php echo esc_attr( $id ); ?>">
        <input type="hidden" name="return_url" value="<?php echo esc_url( remove_query_arg( array( 'plot31a_comment_status', 'plot31a_discussion', 'plot31a_subscribe' ) ) ); ?>">
        <?php wp_nonce_field( 'plot31a_diary_comment_' . $id, 'plot31a_comment_nonce', false ); ?>
        <?php if ( ! is_user_logged_in() ) : ?>
            <p><label>Your name <input name="author" required maxlength="100" autocomplete="name"></label></p>
            <p><label>Email (not published) <input name="email" type="email" required maxlength="200" autocomplete="email"></label></p>
        <?php endif; ?>
        <?php if ( $comments ) : ?><p><label>Reply to <select name="comment_parent"><option value="0">New comment</option>
        <?php foreach ( $comments as $comment ) printf( '<option value="%d">%s</option>', $comment->comment_ID, esc_html( $comment->comment_author . ': ' . wp_trim_words( $comment->comment_content, 8 ) ) ); ?>
        </select></label></p><?php endif; ?>
        <p><label><?php echo $general ? "Your advice or question" : "Your comment on this entry"; ?> <textarea name="comment" required rows="4" maxlength="2000"></textarea></label></p>
        <p><label class="plot31a-comment-optin"><input type="checkbox" name="notify_replies" value="1"> Notify me by email of replies to my comment.</label></p>
        <p><label class="plot31a-comment-optin"><input type="checkbox" name="subscribe_updates" value="1"> Subscribe to Plot31a for future blog updates (separate subscription step).</label></p>
        <p class="description">Both are optional. Reply notifications require email confirmation after your comment is approved. You can stop them at any time.</p>
        <?php if ( ! plot31a_diary_mail_enabled() && current_user_can( 'manage_options' ) ) : ?><p class="description">Test site: reply notification emails are not sent here.</p><?php endif; ?>
        <div style="position:absolute;left:-10000px" aria-hidden="true"><label>Leave empty <input name="website_check" tabindex="-1" autocomplete="off"></label></div>
        <p><button type="submit">Submit comment</button></p>
        <p class="description">Comments are checked before appearing publicly.</p>
    </form>
    <?php if ( $submitted && plot31a_diary_id( 'plot31a_subscribe' ) === 1 ) : ?>
        <section class="plot31a-subscribe-after-comment" aria-label="Subscribe to Plot31a">
            <h4>Subscribe to Plot31a</h4>
            <?php if ( plot31a_diary_mail_enabled() && shortcode_exists( 'jetpack_subscription_form' ) ) : ?>
                <?php echo do_shortcode( '[jetpack_subscription_form title="" subscribe_text="Follow Plot31a for new blog posts by email." subscribe_button="Subscribe" show_subscribers_total="0"]' ); ?>
            <?php elseif ( ! plot31a_diary_mail_enabled() && current_user_can( 'manage_options' ) ) : ?>
                <p>The subscription form will appear on the live site when Jetpack Newsletter is enabled. No test subscription has been created.</p>
            <?php else : ?>
                <p>Use the subscription form on <a href="<?php echo esc_url( home_url( '/' ) ); ?>">the Plot31a home page</a>.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    </details>
    <?php
}
function plot31a_save_diary_comment() {
    $id = plot31a_diary_id( 'target_id', $_POST );
    if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! plot31a_diary_comment_target( $id ) ) wp_die( 'Comments are unavailable.', '', array( 'response' => 403 ) );
    check_admin_referer( 'plot31a_diary_comment_' . $id, 'plot31a_comment_nonce' );
    if ( ! empty( $_POST['website_check'] ) ) wp_die( 'Comment not accepted.', '', array( 'response' => 400 ) );
    $text = isset( $_POST['comment'] ) && is_string( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : '';
    $user = wp_get_current_user();
    $name = $user->exists() ? $user->display_name : ( isset( $_POST['author'] ) && is_string( $_POST['author'] ) ? sanitize_text_field( wp_unslash( $_POST['author'] ) ) : '' );
    $email = $user->exists() ? $user->user_email : ( isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '' );
    if ( ! $text || strlen( $text ) > 8000 || ! $name || strlen( $name ) > 400 || ! is_email( $email ) ) wp_die( 'Please enter a valid name, email and comment.', '', array( 'back_link' => true ) );
    $parent_id = plot31a_diary_id( 'comment_parent', $_POST );
    if ( $parent_id ) {
        $parent = get_comment( $parent_id );
        if ( ! $parent || (int) $parent->comment_post_ID !== $id || '1' !== $parent->comment_approved ) wp_die( 'Invalid reply.' );
    }
    $return = plot31a_diary_discussion_url( isset( $_POST['return_url'] ) && is_string( $_POST['return_url'] ) ? wp_unslash( $_POST['return_url'] ) : home_url( '/' ) );
    $notify = isset( $_POST['notify_replies'] ) && '1' === $_POST['notify_replies'];
    $subscribe = isset( $_POST['subscribe_updates'] ) && '1' === $_POST['subscribe_updates'];
    $comment_meta = plot31a_diary_notification_meta( $email, $return, $notify );
    $moderate = static function ( $approved ) {
        return in_array( $approved, array( 'spam', 'trash' ), true ) || is_wp_error( $approved ) ? $approved : ( current_user_can( 'manage_options' ) ? 1 : 0 );
    };
    add_filter( 'pre_comment_approved', $moderate, 99 );
    try {
        $result = wp_new_comment( wp_slash( array(
            'comment_post_ID' => $id, 'comment_author' => $name, 'comment_author_email' => $email,
            'comment_author_url' => '', 'comment_content' => $text, 'comment_type' => 'comment',
            'comment_parent' => $parent_id, 'user_id' => $user->ID, 'comment_meta' => $comment_meta,
        ) ), true );
    } finally { remove_filter( 'pre_comment_approved', $moderate, 99 ); }
    if ( is_wp_error( $result ) || ! $result ) wp_die( is_wp_error( $result ) ? esc_html( $result->get_error_message() ) : 'The comment could not be saved.', '', array( 'back_link' => true ) );
    $args = array( 'plot31a_comment_status' => $id );
    if ( $subscribe ) $args['plot31a_subscribe'] = 1;
    wp_safe_redirect( add_query_arg( $args, $return ) . '#plot31a-comments-' . $id );
    exit;
}
add_action( 'admin_post_plot31a_diary_comment', 'plot31a_save_diary_comment' );
add_action( 'admin_post_nopriv_plot31a_diary_comment', 'plot31a_save_diary_comment' );

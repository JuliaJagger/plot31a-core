<?php
/** One recording entry point for sowing, planting and transplanting. */
defined( 'ABSPATH' ) || exit;
function plot31a_record_growing_url( $location = 0, $source = 0 ) {
    return add_query_arg( array_filter( array( 'page' => 'plot31a-record-growing', 'location_id' => absint( $location ), 'source_assignment' => absint( $source ) ) ), admin_url( 'admin.php' ) );
}
function plot31a_record_new_url( $kind, $location = 0, $source = 0 ) {
    return add_query_arg( array(
        'page' => 'transplant' === $kind ? 'plot31a-transplanting' : 'plot31a-planting',
        'state' => 'actual', 'new_activity' => 1,
        'location_id' => absint( $location ), 'source_assignment' => absint( $source ),
    ), admin_url( 'admin.php' ) );
}
add_action( 'admin_menu', function () {
    add_submenu_page( 'plot31a-dashboard', 'Record growing activity', 'Record growing activity', 'manage_options', 'plot31a-record-growing', 'plot31a_render_record_growing' );
}, 30 );
/** Use precisely the same eligibility check as the existing Mark as actual action. */
function plot31a_record_planned_activities() {
    static $rows = null;
    if ( null !== $rows ) return $rows;
    $rows = array();
    foreach ( get_posts( array( 'post_type' => 'plot31a_assignment', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
        $details = plot31a_get_planned_planting( $id );
        if ( is_wp_error( $details ) ) continue;
        $event = $details['event'];
        $batch_id = (int) $event['batch_id'];
        $crop_id = absint( get_post_meta( $batch_id, '_plot31a_batch_crop_id', true ) );
        if ( ! $crop_id ) continue;
        $type = $event['type'];
        $label = ( array( 'sown' => 'Sow', 'planted' => 'Plant', 'transplanted' => 'Transplant' )[$type] ?? 'Plant' ) . ' ' . plot31a_growing_crop_label( $batch_id );
        $label .= ' — ' . ( $event['from_id'] ? get_the_title( $event['from_id'] ) . ' → ' : '' ) . get_the_title( $event['to_id'] );
        if ( $details['assignment']['section'] ) $label .= ' (' . $details['assignment']['section'] . ')';
        if ( 'transplanted' === $type ) {
            $scope = get_post_meta( $details['assignment']['start_event_id'], '_plot31a_event_source_scope', true );
            if ( in_array( $scope, array( 'partial', 'whole' ), true ) ) $label .= ' · ' . ( 'whole' === $scope ? 'Move all plants' : 'Move some plants' );
        }
        $date = $event['date'];
        $season = get_post_meta( $batch_id, '_plot31a_batch_season', true );
        $date_text = plot31a_event_display_date( $date ) ?: 'Not scheduled';
        if ( '' !== $event['quantity'] ) $label .= ' · ' . $event['quantity'] . ' ' . ( plot31a_event_units()[ $event['unit'] ] ?? '' );
        $rows[] = array(
            'id' => (int) $id, 'crop' => $crop_id, 'batch' => $batch_id, 'destination' => (int) $event['to_id'],
            'source' => absint( get_post_meta( $details['assignment']['start_event_id'], '_plot31a_event_source_assignment_id', true ) ),
            'date' => $date, 'type' => $type, 'label' => $label . ' · ' . $date_text . ( $season ? ' · Season ' . $season : '' ),
            'url' => plot31a_planting_completion_url( $id ),
        );
    }
    usort( $rows, function ( $a, $b ) {
        return strcmp( $a['date'] ?: '9999', $b['date'] ?: '9999' ) ?: strnatcasecmp( $a['label'], $b['label'] ) ?: ( $a['id'] <=> $b['id'] );
    } );
    return $rows;
}
function plot31a_render_record_growing( $location = 0, $source = 0 ) {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Access denied.' );
    $location = $location ?: plot31a_diary_id( 'location_id' );
    $source = $source ?: plot31a_diary_id( 'source_assignment' );
    $rows = array_values( array_filter( plot31a_record_planned_activities(), function ( $row ) use ( $location, $source ) {
        return ( ! $location || (int) $location === $row['destination'] ) && ( ! $source || (int) $source === $row['source'] );
    } ) );
    echo '<div class="wrap plot31a-quick plot31a-diary"><h1>Record growing activity</h1><p>Have you carried out something already in your growing plan?</p>';
    if ( $location || $source ) printf( '<p><a href="%s">Show all planned activities</a></p>', esc_url( plot31a_record_growing_url() ) );
    if ( $rows ) {
        echo '<section class="plot31a-diary-entry"><h2>Complete a planned activity</h2><p>Choose the activity you have carried out. This updates the existing plan rather than creating another record.</p>';
        printf( '<form method="get" action="%s"><input type="hidden" name="page" value="plot31a-planting">', esc_url( admin_url( 'admin.php' ) ) );
        echo '<p><label for="plot31a-plan-search">Find an activity</label><br><input type="search" id="plot31a-plan-search" placeholder="Crop, bed or date"></p>';
        echo '<p><label for="plot31a-planned-activity">Planned activity</label><br><select name="complete_assignment" id="plot31a-planned-activity" required><option value="">Choose a planned activity</option>';
        foreach ( $rows as $row ) printf( '<option value="%d">%s</option>', $row['id'], esc_html( $row['label'] ) );
        echo '</select></p><p><button class="button button-primary" type="submit">Complete planned activity</button></p></form>';
        echo '<script>(function(){const search=document.getElementById("plot31a-plan-search"),select=document.getElementById("plot31a-planned-activity"),options=Array.from(select.options).slice(1);search.addEventListener("input",function(){const terms=search.value.toLowerCase().trim().split(/\s+/),chosen=select.value;select.replaceChildren(new Option("Choose a planned activity",""));options.filter(o=>terms.every(t=>o.text.toLowerCase().includes(t))).forEach(o=>select.add(o));if(Array.from(select.options).some(o=>o.value===chosen))select.value=chosen;});})();</script></section>';
    } else echo '<section class="plot31a-diary-entry"><h2>Complete a planned activity</h2><p>No matching planned sowing, planting or transplanting activities found.</p></section>';
    echo '<section class="plot31a-diary-entry"><h2>Record something not planned</h2><p>Start a new record only if the activity is not already in the plan.</p><div class="plot31a-record-actions">';
    printf( '<a class="plot31a-quick-button" href="%s">Sow or plant</a>', esc_url( plot31a_record_new_url( 'planting', $location ) ) );
    printf( '<a class="plot31a-quick-button" href="%s">Transplant existing plants</a>', esc_url( plot31a_record_new_url( 'transplant', $location, $source ) ) );
    echo '</div></section></div>';
}
/** Route authenticated actual submissions to a new record or an existing plan.
 * Called only after the originating workflow checks its permissions and nonce.
 */
function plot31a_record_route_completion( $data ) {
    if ( 'actual' !== $data['state'] ) return;
    $separate = isset( $_POST['plot31a_separate_activity'] ) && '1' === $_POST['plot31a_separate_activity'];
    $planned = isset( $_POST['plot31a_planned_activity'] ) && '1' === $_POST['plot31a_planned_activity'];
    if ( $separate === $planned ) {
        wp_die( 'Choose either a separate activity or a planned activity. Nothing has been saved.', 'Choose activity type', array( 'back_link' => true ) );
    }
    if ( $separate ) return;

    $id = $_POST['plot31a_planned_assignment'] ?? '';
    if ( ! is_string( $id ) || ! ctype_digit( $id ) || strlen( $id ) > 10 || ! absint( $id ) ) {
        wp_die( 'Choose which planned activity to complete. Nothing has been saved.', 'Choose planned activity', array( 'back_link' => true ) );
    }
    // The completion workflow revalidates the selected plan under its lock.
    // Keep the original multipart POST: diary notes and selected photos are
    // saved against that existing event, not a newly created event.
    plot31a_complete_planting_values( absint( $id ), $data['date'], $data['quantity'], $data['unit'], $data['notes'] );
    exit;
}

function plot31a_render_new_activity_guard( $kind ) {
    $rows = plot31a_record_planned_activities();
    $sources = array();
    if ( 'transplant' === $kind ) {
        foreach ( plot31a_transplant_sources() as $detail ) {
            $sources[ $detail['assignment_id'] ] = absint( get_post_meta( $detail['batch_id'], '_plot31a_batch_crop_id', true ) );
        }
    }
    ?>
    <fieldset class="plot31a-record-warning" id="plot31a-record-warning">
        <legend><strong>Is this a planned or separate activity?</strong></legend>
        <p id="plot31a-record-matches" aria-live="polite"></p>
        <p><label><input type="checkbox" name="plot31a_separate_activity" value="1" id="plot31a-separate-activity"> This is a separate activity.</label><br><span class="description">Save a new activity and leave any existing plans unchanged.</span></p>
        <p><label><input type="checkbox" name="plot31a_planned_activity" value="1" id="plot31a-complete-existing" <?php disabled( empty( $rows ) ); ?>> This is a planned activity.</label><br><span class="description">Complete an existing plan using the actual date, quantity, notes and photos entered on this form.</span></p>
        <div id="plot31a-record-choice-details">
            <p><label for="plot31a-record-plan"><strong>Which planned activity?</strong></label><br>
            <select id="plot31a-record-plan" name="plot31a_planned_assignment" style="max-width:100%">
                <option value="">Choose a planned activity</option>
                <?php foreach ( $rows as $row ) : ?>
                    <option value="<?php echo esc_attr( $row['id'] ); ?>"><?php echo esc_html( $row['label'] ); ?></option>
                <?php endforeach; ?>
            </select></p>
            <p class="description">The selected plan supplies the crop, variety, season, locations, method, section and movement scope. Check that these are correct before saving. The actual date and quantity come from this form; notes and photos are added to the existing growing diary. The sharing selection applies to the entire diary entry, including any existing diary notes and photos.</p>
            <p id="plot31a-record-plan-note" aria-live="polite"></p>
        </div>
    </fieldset>
    <script>
    (function(){
        const kind=<?php echo wp_json_encode( $kind ); ?>;
        const plans=<?php echo wp_json_encode( $rows, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT ); ?>;
        const sources=<?php echo wp_json_encode( (object) $sources, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT ); ?>;
        const box=document.getElementById('plot31a-record-warning'), summary=document.getElementById('plot31a-record-matches'),
            separate=document.getElementById('plot31a-separate-activity'), planned=document.getElementById('plot31a-complete-existing'),
            details=document.getElementById('plot31a-record-choice-details'), select=document.getElementById('plot31a-record-plan'),
            note=document.getElementById('plot31a-record-plan-note'), form=box.closest('form');
        const newRequired=(kind==='transplant'?['transplant_source','transplant_destination']:['planting_crop','planting_location','planting_season']).map(id=>document.getElementById(id)).filter(Boolean);
        let last=null, matched=new Set();
        function refresh(){
            const state=form.querySelector('input[name="'+kind+'[state]"]:checked'), actual=state&&state.value==='actual';
            const source=kind==='transplant'?Number(document.getElementById('transplant_source').value):0;
            const crop=kind==='transplant'?Number(sources[source]||0):Number(document.getElementById('planting_crop').value);
            const dest=Number(document.getElementById(kind==='transplant'?'transplant_destination':'planting_location').value);
            const matching=plans.filter(p=>dest&&p.destination===dest&&((crop&&p.crop===crop)||(source&&p.source===source)));
            // Exact source and activity type matches come before other crop/location matches.
            const type=kind==='transplant'?'transplanted':(document.getElementById('planting_method').value==='seed'?'sown':'planted');
            const score=p=>2*Number(!!source&&p.source===source)+Number(p.type===type);
            matching.sort((a,b)=>score(b)-score(a));
            const key=matching.map(p=>p.id).join(',');
            if(key!==last){
                const selected=select.value;
                matched=new Set(matching.map(p=>p.id));
                select.replaceChildren(new Option('Choose a planned activity',''));
                function group(label,rows,match){
                    if(!rows.length)return;
                    const g=document.createElement('optgroup');g.label=label;
                    rows.forEach(p=>g.append(new Option((match?'Match — ':'')+p.label,String(p.id))));
                    select.append(g);
                }
                group('Matching planned activities',matching,true);
                group(matching.length?'Other planned activities':'Planned activities',plans.filter(p=>!matched.has(p.id)),false);
                select.value=selected;
                last=key;
            }
            box.hidden=!actual;box.disabled=!actual;
            planned.disabled=!actual||!plans.length;
            const completing=actual&&planned.checked&&!planned.disabled;
            details.hidden=!completing;select.disabled=!completing;select.required=!!completing;
            newRequired.forEach(el=>{el.required=!completing;});
            separate.setCustomValidity(actual&&!separate.checked&&!completing?'Choose either a separate activity or a planned activity.':'');
            summary.textContent=matching.length?matching.length+' possible matching planned '+(matching.length===1?'activity':'activities')+' found.':(plans.length?'No matching plan found for the current selections. You can still choose an existing plan.':'There are no planned activities available to complete.');
            const chosen=plans.find(p=>String(p.id)===select.value);
            note.textContent=chosen?(matched.has(chosen.id)?'Matching plan selected.':'This plan does not match the crop/location selections above. Check that it is the intended activity.'):'';
        }
        separate.addEventListener('change',()=>{if(separate.checked)planned.checked=false;refresh();});
        planned.addEventListener('change',()=>{if(planned.checked)separate.checked=false;refresh();});
        form.addEventListener('change',refresh);
        refresh();
        // The workflow initialises its source/location options after this script.
        setTimeout(refresh,0);
    })();
    </script>
    <?php
}

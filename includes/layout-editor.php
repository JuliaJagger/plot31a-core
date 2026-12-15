
<?php
/**
 * Plot31a - Visual plot layout editor.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the layout editor menu.
 */
add_action( 'admin_menu', 'plot31a_register_layout_menu', 21 );

function plot31a_register_layout_menu() {

    add_submenu_page(
        'plot31a-dashboard',
        'Layout Editor',
        'Layout Editor',
        'manage_options',
        'plot31a-layout',
        'plot31a_render_layout_editor'
    );
}

/**
 * Save or remove a feature's map position.
 */
add_action(
    'admin_post_plot31a_save_layout',
    'plot31a_save_layout'
);

function plot31a_save_layout() {

    if ( ! current_user_can( 'manage_options' ) ||
         'POST' !== $_SERVER['REQUEST_METHOD'] ) {
        wp_die( 'Access denied.' );
    }

    $feature_id = isset( $_POST['feature_id'] ) &&
        is_string( $_POST['feature_id'] )
        ? absint( $_POST['feature_id'] )
        : 0;

    if ( 'plot31a_feature' !== get_post_type( $feature_id ) ||
         'publish' !== get_post_status( $feature_id ) ||
         ! current_user_can( 'edit_post', $feature_id ) ) {
        wp_die( 'Invalid feature.' );
    }

    check_admin_referer( 'plot31a_layout_' . $feature_id );

    $return_url = add_query_arg(
        'feature_id',
        $feature_id,
        admin_url( 'admin.php?page=plot31a-layout' )
    );

    $action = isset( $_POST['layout_action'] ) &&
        is_string( $_POST['layout_action'] )
        ? sanitize_key( wp_unslash( $_POST['layout_action'] ) )
        : '';

    $result = 'error';

    if ( 'remove' === $action ) {

        // Preserve the record and prevent automatic repositioning.
        update_post_meta(
            $feature_id,
            '_plot31a_map_rect',
            array()
        );

        $result = 'removed';

    } elseif ( 'save' === $action ) {

        $rect = array();

        foreach ( array( 'x', 'y', 'width', 'height' ) as $key ) {

            if ( ! isset( $_POST[ $key ] ) ||
                 ! is_string( $_POST[ $key ] ) ||
                 ! ctype_digit(
                     wp_unslash( $_POST[ $key ] )
                 ) ) {

                wp_safe_redirect(
                    add_query_arg(
                        'layout_result', 'error', $return_url
                    )
                );
                exit;
            }

            $rect[] = absint( $_POST[ $key ] );
        }

        list( $x, $y, $width, $height ) = $rect;

        if (
            $x <= 750 &&
            $y <= 220 &&
            $width >= 10 &&
            $height >= 10 &&
            $width <= 750 &&
            $height <= 220 &&
            $x + $width <= 750 &&
            $y + $height <= 220
        ) {

            update_post_meta(
                $feature_id,
                '_plot31a_map_rect',
                $rect
            );

            $result = 'saved';
        }
    }

    wp_safe_redirect(
        add_query_arg(
            'layout_result',
            $result,
            $return_url
        )
    );

    exit;
}

/**
 * Render the visual layout editor.
 */
function plot31a_render_layout_editor() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Access denied.' );
    }

    $features = plot31a_map_get_features();

    $selected_id = isset( $_GET['feature_id'] ) &&
        is_string( $_GET['feature_id'] )
        ? absint( $_GET['feature_id'] )
        : 0;

    $selected_feature = null;

    foreach ( $features as $feature ) {

        if ( $feature->ID === $selected_id ) {
            $selected_feature = $feature;
            break;
        }
    }

    ?>
    <div class="wrap">

        <h1>Plot31a - Layout Editor</h1>

        <p>
            Select a feature, drag or resize it,
            and save its map position.
        </p>

        <?php
        $result = isset( $_GET['layout_result'] ) &&
            is_string( $_GET['layout_result'] )
            ? sanitize_key( $_GET['layout_result'] )
            : '';

        $messages = array(
            'saved' => 'Feature map position saved.',
            'removed' => 'Feature removed from the map. Its record has been preserved.',
            'error' => 'Position not saved. Check the drawing boundaries.',
        );

        if ( isset( $messages[ $result ] ) ) :

            $class = 'error' === $result
                ? 'notice-error'
                : 'notice-success';

            ?>

            <div class="notice <?php echo esc_attr( $class ); ?>
                        is-dismissible">
                <p><?php echo esc_html( $messages[ $result ] ); ?></p>
            </div>

        <?php endif; ?>

        <form method="get"
              action="<?php echo esc_url(
                  admin_url( 'admin.php' )
              ); ?>">

            <input type="hidden" name="page"
                   value="plot31a-layout">

            <label for="feature_id">Select feature:</label>

            <select name="feature_id" id="feature_id">

                <option value="0">Choose a feature</option>

                <?php foreach ( $features as $feature ) :

                    $position = get_post_meta(
                        $feature->ID,
                        '_plot31a_map_rect',
                        true
                    );

                    $label = $feature->post_title;

                    if ( ! is_array( $position ) ||
                         count( $position ) !== 4 ) {
                        $label .= ' (Unpositioned)';
                    }

                    ?>

                    <option
                        value="<?php echo esc_attr( $feature->ID ); ?>"
                        <?php selected( $selected_id, $feature->ID ); ?>>

                        <?php echo esc_html( $label ); ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <?php submit_button(
                'Edit position',
                'secondary',
                'submit',
                false
            ); ?>

        </form>

        <?php if ( $selected_feature ) :

            $rect = get_post_meta(
                $selected_id,
                '_plot31a_map_rect',
                true
            );

            $positioned = is_array( $rect ) &&
                count( $rect ) === 4;

            if ( ! $positioned ) {
                $rect = array( 20, 20, 79, 36 );
            }

            list( $x, $y, $width, $height ) =
                array_map( 'absint', array_values( $rect ) );

            ?>

            <h2><?php echo esc_html(
                $selected_feature->post_title
            ); ?></h2>

            <?php if ( ! $positioned ) : ?>
                <p>
                    This feature has no saved position.
                    Move the blue rectangle to its intended location.
                </p>
            <?php endif; ?>

            <div style="max-width:1100px; margin:20px 0;
                        background:#fff; padding:16px;
                        border:1px solid #ddd;">

                <svg id="plot31a-editor-svg"
                     viewBox="0 0 750 220"
                     xmlns="http://www.w3.org/2000/svg"
                     aria-label="Plot layout editing area"
                     style="width:100%; height:auto;
                            touch-action:none; user-select:none;">

                    <rect x="0" y="0" width="750" height="220"
                          fill="#afd38c" stroke="#6c8252"/>

                    <rect x="0" y="103" width="53" height="30"
                          fill="#b2cedb" stroke="#637c89"/>

                    <text x="26.5" y="120" text-anchor="middle"
                          font-size="9">Water butt</text>

                    <rect x="0" y="133" width="53" height="86"
                          fill="#c7af94" stroke="#806548"/>

                    <text x="26.5" y="177" text-anchor="middle"
                          font-size="12">Shed</text>

                    <?php foreach ( $features as $feature ) :

                        if ( $feature->ID === $selected_id ) {
                            continue;
                        }

                        $position = get_post_meta(
                            $feature->ID,
                            '_plot31a_map_rect',
                            true
                        );

                        if ( ! is_array( $position ) ||
                             count( $position ) !== 4 ) {
                            continue;
                        }

                        list( $fx, $fy, $fw, $fh ) =
                            array_map(
                                'absint',
                                array_values( $position )
                            );

                        ?>

                        <rect
                            x="<?php echo esc_attr( $fx ); ?>"
                            y="<?php echo esc_attr( $fy ); ?>"
                            width="<?php echo esc_attr( $fw ); ?>"
                            height="<?php echo esc_attr( $fh ); ?>"
                            rx="2" fill="#eeeae0" stroke="#777"/>

                        <text
                            x="<?php echo esc_attr( $fx + $fw / 2 ); ?>"
                            y="<?php echo esc_attr( $fy + $fh / 2 + 3 ); ?>"
                            text-anchor="middle"
                            font-size="<?php echo $fw < 50 ? '8' : '10'; ?>">

                            <?php echo esc_html( $feature->post_title ); ?>

                        </text>

                    <?php endforeach; ?>

                    <!-- Movable selected feature. -->
                    <rect id="plot31a-selected-rect"
                          fill="#b7d5f5" stroke="#2271b1"
                          stroke-width="2" rx="2"
                          style="cursor:move;"/>

                    <text id="plot31a-selected-label"
                          text-anchor="middle"
                          font-size="10"
                          fill="#174a7c"
                          pointer-events="none">

                        <?php echo esc_html(
                            $selected_feature->post_title
                        ); ?>

                    </text>

                    <!-- Resize handle. -->
                    <rect id="plot31a-resize-handle"
                          width="8" height="8"
                          fill="#2271b1" stroke="white"
                          style="cursor:nwse-resize;"/>

                </svg>

            </div>

            <p>
                Drag the blue rectangle to move the feature.
                Drag its bottom-right handle to resize it.
                Alternatively, edit the numbers below.
            </p>

            <form method="post"
                  action="<?php echo esc_url(
                      admin_url( 'admin-post.php' )
                  ); ?>">

                <input type="hidden" name="action"
                       value="plot31a_save_layout">

                <input type="hidden" name="feature_id"
                       value="<?php echo esc_attr( $selected_id ); ?>">

                <?php wp_nonce_field(
                    'plot31a_layout_' . $selected_id
                ); ?>

                <table class="form-table">

                    <?php foreach ( array(
                        'x' => array( 'X position', $x, 0, 740 ),
                        'y' => array( 'Y position', $y, 0, 210 ),
                        'width' => array( 'Width', $width, 10, 750 ),
                        'height' => array( 'Height', $height, 10, 220 ),
                    ) as $key => $field ) : ?>

                    <tr>
                        <th>
                            <label for="layout-<?php echo esc_attr( $key ); ?>">
                                <?php echo esc_html( $field[0] ); ?>
                            </label>
                        </th>
                        <td>
                            <input type="number"
                                   id="layout-<?php echo esc_attr( $key ); ?>"
                                   name="<?php echo esc_attr( $key ); ?>"
                                   value="<?php echo esc_attr( $field[1] ); ?>"
                                   min="<?php echo esc_attr( $field[2] ); ?>"
                                   max="<?php echo esc_attr( $field[3] ); ?>"
                                   step="1"
                                   required>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                </table>

                <button type="submit"
                        name="layout_action"
                        value="save"
                        class="button button-primary">
                    Save position
                </button>

                <button type="submit"
                        name="layout_action"
                        value="remove"
                        formnovalidate
                        class="button">
                    Remove from map
                </button>

            </form>

            <script>
            (function () {

                const svg = document.getElementById('plot31a-editor-svg');
                const rect = document.getElementById('plot31a-selected-rect');
                const handle = document.getElementById('plot31a-resize-handle');
                const label = document.getElementById('plot31a-selected-label');

                const inputs = {};

                ['x', 'y', 'width', 'height'].forEach(function (key) {
                    inputs[key] = document.getElementById('layout-' + key);
                });

                const state = {
                    x: Number(inputs.x.value),
                    y: Number(inputs.y.value),
                    width: Number(inputs.width.value),
                    height: Number(inputs.height.value)
                };

                let drag = null;

                function clamp(value, minimum, maximum) {
                    return Math.max(minimum, Math.min(maximum, value));
                }

                function draw() {

                    state.width = clamp(Math.round(state.width), 10, 750);
                    state.height = clamp(Math.round(state.height), 10, 220);

                    state.x = clamp(
                        Math.round(state.x), 0, 750 - state.width
                    );

                    state.y = clamp(
                        Math.round(state.y), 0, 220 - state.height
                    );

                    Object.keys(state).forEach(function (key) {
                        rect.setAttribute(key, state[key]);
                        inputs[key].value = state[key];
                    });

                    label.setAttribute('x', state.x + state.width / 2);
                    label.setAttribute('y', state.y + state.height / 2 + 3);

                    handle.setAttribute('x', state.x + state.width - 8);
                    handle.setAttribute('y', state.y + state.height - 8);
                }

                function svgPoint(event) {

                    const point = new DOMPoint(
                        event.clientX, event.clientY
                    );

                    return point.matrixTransform(
                        svg.getScreenCTM().inverse()
                    );
                }

                function startDrag(event, mode) {

                    if (event.button !== 0) {
                        return;
                    }

                    event.preventDefault();

                    drag = {
                        pointerId: event.pointerId,
                        mode: mode,
                        point: svgPoint(event),
                        initial: Object.assign({}, state)
                    };

                    svg.setPointerCapture(event.pointerId);
                }

                rect.addEventListener('pointerdown', function (event) {
                    startDrag(event, 'move');
                });

                handle.addEventListener('pointerdown', function (event) {
                    startDrag(event, 'resize');
                });

                svg.addEventListener('pointermove', function (event) {

                    if (!drag || event.pointerId !== drag.pointerId) {
                        return;
                    }

                    const point = svgPoint(event);

                    const dx = point.x - drag.point.x;
                    const dy = point.y - drag.point.y;

                    if (drag.mode === 'move') {

                        state.x = drag.initial.x + dx;
                        state.y = drag.initial.y + dy;

                    } else {

                        state.width = clamp(
                            drag.initial.width + dx,
                            10,
                            750 - state.x
                        );

                        state.height = clamp(
                            drag.initial.height + dy,
                            10,
                            220 - state.y
                        );
                    }

                    draw();
                });

                function endDrag(event) {

                    if (drag && event.pointerId === drag.pointerId) {
                        drag = null;
                    }
                }

                svg.addEventListener('pointerup', endDrag);
                svg.addEventListener('pointercancel', endDrag);
                svg.addEventListener('lostpointercapture', endDrag);

                Object.keys(inputs).forEach(function (key) {

                    inputs[key].addEventListener('change', function () {

                        const value = Number(inputs[key].value);

                        if (Number.isFinite(value)) {
                            state[key] = value;
                        }

                        draw();
                    });
                });

                draw();

            })();
            </script>

        <?php endif; ?>

    </div>
    <?php
}

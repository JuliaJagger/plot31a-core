<?php
/**
 * Public SEO for the existing shortcode pages. Private data types remain private.
 */
defined( 'ABSPATH' ) || exit;

function plot31a_seo_configs() {
    return array(
        'crop' => array( 'page' => 'growing', 'shortcode' => 'plot31a_crops', 'arg' => 'plot31a_crop_id', 'route' => 'plot31a_route_crop' ),
        'feature' => array( 'page' => 'plot-feature', 'shortcode' => 'plot31a_feature', 'arg' => 'plot31a_feature_id', 'route' => 'plot31a_route_feature' ),
    );
}

/** Never treat administrator-only access as public indexability. */
function plot31a_seo_indexing_enabled() {
    return 'production' === wp_get_environment_type()
        && in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'plot31a.co.uk', 'www.plot31a.co.uk' ), true )
        && defined( 'PLOT31A_PUBLIC_ENABLED' ) && true === PLOT31A_PUBLIC_ENABLED
        && (bool) get_option( 'blog_public' );
}

function plot31a_seo_page( $kind, $allow_private = false ) {
    $config = plot31a_seo_configs()[ $kind ] ?? null;
    if ( ! $config ) return null;
    $page = get_page_by_path( $config['page'], OBJECT, 'page' );
    if ( ! $page || '' !== $page->post_password || ! has_shortcode( $page->post_content, $config['shortcode'] ) ) return null;
    if ( 'publish' === $page->post_status ) return $page;
    if ( $allow_private && 'private' === $page->post_status && current_user_can( 'manage_options' ) && current_user_can( 'read_post', $page->ID ) ) return $page;
    return null;
}

function plot31a_seo_record( $kind, $id ) {
    return 'crop' === $kind ? plot31a_public_growing_record( $id, 'plot31a_crop' ) : ( 'feature' === $kind ? plot31a_public_get_feature( $id ) : null );
}

/** Use the actual WordPress record slug, not an additional database ID. */
function plot31a_seo_slug( $record ) {
    $slug = (string) $record->post_name;
    // Reserve native WordPress endpoints and avoid claiming unsuitable paths.
    if ( ! preg_match( '/^(?:[a-z0-9_-]|%[a-f0-9]{2})+$/D', $slug )
        || preg_match( '/^(?:feed|rdf|rss|rss2|atom|embed|trackback|page|comment-page-[0-9]+)$/D', $slug ) ) return '';
    return $slug;
}

function plot31a_seo_route_pattern( $config ) {
    return '^' . $config['page'] . '/(?!(?:feed|rdf|rss|rss2|atom|embed|trackback|page|comment-page-[0-9]+)(?:/|$))((?:[a-z0-9_-]|%[a-f0-9]{2})+)/?$';
}

function plot31a_seo_routes_ready() {
    if ( ! get_option( 'permalink_structure' ) ) return false;
    $rules = get_option( 'rewrite_rules', array() );
    foreach ( plot31a_seo_configs() as $config ) {
        if ( ! is_array( $rules ) || ! isset( $rules[ plot31a_seo_route_pattern( $config ) ] ) ) return false;
    }
    return true;
}

function plot31a_seo_sitemap_route_pattern() {
    // Core sitemap provider routes match letters only; Plot31a has digits.
    return '^wp-sitemap-(plot31acrops|plot31afeatures)-([0-9]+)\.xml$';
}

function plot31a_seo_register_routes() {
    add_rewrite_rule( plot31a_seo_sitemap_route_pattern(), 'index.php?sitemap=$matches[1]&paged=$matches[2]', 'top' );
    foreach ( plot31a_seo_configs() as $config ) {
        add_rewrite_rule( plot31a_seo_route_pattern( $config ), 'index.php?pagename=' . $config['page'] . '&' . $config['route'] . '=$matches[1]', 'top' );
    }
}
add_action( 'init', 'plot31a_seo_register_routes', 15 );
add_filter( 'query_vars', function ( $vars ) {
    foreach ( plot31a_seo_configs() as $config ) $vars[] = $config['route'];
    return $vars;
} );

// Soft flush once on upgrade, never for every visitor and never edit .htaccess.
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) || ! get_option( 'permalink_structure' ) ) return;
    $rules = get_option( 'rewrite_rules', array() );
    if ( '3' === get_option( 'plot31a_seo_routes_version' ) && plot31a_seo_routes_ready()
        && is_array( $rules ) && isset( $rules[ plot31a_seo_sitemap_route_pattern() ] ) ) return;
    flush_rewrite_rules( false );
    update_option( 'plot31a_seo_routes_version', '3', false );
} );

/** Resolve public record slugs, with an exact match taking precedence over old numbered links. */
function plot31a_seo_id_from_slug( $kind, $route ) {
    if ( ! is_string( $route ) || '' === $route || strlen( $route ) > 250 ) return 0;
    $slug = sanitize_title_for_query( $route );
    if ( ! preg_match( '/^(?:[a-z0-9_-]|%[a-f0-9]{2})+$/D', $slug ) ) return 0;
    $type = 'crop' === $kind ? 'plot31a_crop' : 'plot31a_feature';
    static $cache = array();
    $key = $type . ':' . $slug;
    if ( isset( $cache[ $key ] ) ) return $cache[ $key ];
    $matches = get_posts( array(
        'post_type' => $type,
        'post_status' => 'publish',
        'name' => $slug,
        'posts_per_page' => 2,
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
    ) );
    // Never reinterpret a real slug (including bed-01 or a duplicate-name suffix).
    foreach ( $matches as $match ) {
        if ( $slug === $match->post_name ) {
            return $cache[ $key ] = plot31a_seo_record( $kind, $match->ID ) ? (int) $match->ID : 0;
        }
    }
    // Compatibility with v1.4.0 paths, including names changed after a link was saved.
    if ( preg_match( '/^.+-([1-9][0-9]*)$/D', $slug, $legacy ) ) {
        $id = absint( $legacy[1] );
        return $cache[ $key ] = plot31a_seo_record( $kind, $id ) ? $id : 0;
    }
    // The old rewrite cache can briefly pass a bare ID before the administrator revisits wp-admin.
    if ( ! plot31a_seo_routes_ready() && preg_match( '/^[1-9][0-9]*$/D', $slug ) ) {
        $id = absint( $slug );
        return $cache[ $key ] = plot31a_seo_record( $kind, $id ) ? $id : 0;
    }
    return $cache[ $key ] = 0;
}

function plot31a_seo_request_id( $kind ) {
    $config = plot31a_seo_configs()[ $kind ] ?? null;
    if ( ! $config ) return 0;
    $route = get_query_var( $config['route'], '' );
    if ( '' !== $route ) return plot31a_seo_id_from_slug( $kind, $route );
    $value = $_GET[ $config['arg'] ] ?? '';
    return is_scalar( $value ) && preg_match( '/^[1-9][0-9]*$/D', (string) $value ) ? absint( $value ) : 0;
}

/** Known page permalink, with fallback to the previous URL format. */
function plot31a_seo_detail_url( $kind, $id, $base = '', $args = array() ) {
    $config = plot31a_seo_configs()[ $kind ] ?? null;
    if ( ! $config ) return $base;
    $page = plot31a_seo_page( $kind, true );
    $permalink = $page ? get_permalink( $page->ID ) : '';
    $base = $base ?: $permalink;
    if ( ! $base ) return '';
    $record = plot31a_seo_record( $kind, $id );
    $slug = $record ? plot31a_seo_slug( $record ) : '';
    $pretty = $record && $slug && $permalink && untrailingslashit( $base ) === untrailingslashit( $permalink )
        && plot31a_seo_routes_ready()
        && untrailingslashit( $permalink ) === untrailingslashit( home_url( '/' . $config['page'] . '/' ) );
    $url = $pretty
        ? trailingslashit( $permalink ) . $slug . '/'
        : add_query_arg( $config['arg'], absint( $id ), $base );
    return $args ? add_query_arg( $args, $url ) : $url;
}

/** Preserve existing catalogue filters when returning from a detail or diary. */
function plot31a_seo_crop_filters() {
    $args = array();
    foreach ( array( 'plot31a_crop_search', 'plot31a_crop_group', 'plot31a_crop_status' ) as $key ) {
        if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
            $value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
            if ( '' !== $value ) $args[ $key ] = $value;
        }
    }
    return $args;
}
function plot31a_seo_crop_list_url() {
    return add_query_arg( plot31a_seo_crop_filters(), get_permalink( get_queried_object_id() ) );
}

/** Only call this on the main queried shortcode page, never a private post-type endpoint. */
function plot31a_seo_context() {
    if ( is_admin() || is_feed() || is_preview() || ! is_page() ) return null;
    $page = get_queried_object();
    foreach ( plot31a_seo_configs() as $kind => $config ) {
        if ( ! $page || ! has_shortcode( $page->post_content, $config['shortcode'] ) ) continue;
        $route = get_query_var( $config['route'], '' );
        if ( '' === $route && ! isset( $_GET[ $config['arg'] ] ) ) continue;
        $id = plot31a_seo_request_id( $kind );
        $record = plot31a_public_display_allowed() && '' === $page->post_password ? plot31a_seo_record( $kind, $id ) : null;
        return array( 'kind' => $kind, 'page' => $page, 'record' => $record, 'id' => $id, 'route' => '' !== $route );
    }
    return null;
}

/** Keep old bookmarks and comment/reply links; redirect only simple legacy overview URLs. */
add_action( 'template_redirect', function () {
    $context = plot31a_seo_context();
    if ( ! $context ) return;
    if ( ! $context['record'] ) {
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
        // Canonical guessing must not turn a missing record into a catalogue page.
        remove_action( 'template_redirect', 'redirect_canonical' );
        return;
    }
    if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) return;
    $config = plot31a_seo_configs()[ $context['kind'] ];
    if ( array_diff( array_keys( $_GET ), array( $config['arg'], 'plot31a_view' ) ) ) return;
    // The current clean route needs no redirect; an old numbered route does.
    $route = get_query_var( $config['route'], '' );
    if ( $context['route'] && is_string( $route ) && sanitize_title_for_query( $route ) === plot31a_seo_slug( $context['record'] ) ) return;
    $url = plot31a_seo_detail_url( $context['kind'], $context['id'], get_permalink( $context['page']->ID ) );
    if ( false !== strpos( $url, '?' ) ) return;
    if ( isset( $_GET['plot31a_view'] ) && is_string( $_GET['plot31a_view'] ) ) {
        $view = sanitize_key( wp_unslash( $_GET['plot31a_view'] ) );
        if ( isset( plot31a_map_views()[ $view ] ) ) $url = add_query_arg( 'plot31a_view', $view, $url );
    }
    if ( wp_safe_redirect( $url, plot31a_seo_indexing_enabled() ? 301 : 302, 'Plot31a SEO' ) ) exit;
}, 1 );

add_filter( 'redirect_canonical', function ( $redirect ) {
    return plot31a_seo_context() ? false : $redirect;
} );

/** Only shared, completed activities from public growing assignments qualify. */
function plot31a_seo_has_public_diary( $crop_id ) {
    static $cache = array();
    if ( array_key_exists( $crop_id, $cache ) ) return $cache[ $crop_id ];
    static $by_crop = null;
    if ( null === $by_crop ) {
        $by_crop = array();
        foreach ( plot31a_public_crop_growing_records() as $record ) {
            if ( in_array( $record['status'], array( 'active', 'completed' ), true ) ) $by_crop[ $record['crop_id'] ][] = $record;
        }
    }
    foreach ( plot31a_diary_public_groups( $by_crop[ $crop_id ] ?? array() ) as $batch_id => $group ) {
        foreach ( plot31a_batch_get_events( $batch_id ) as $event ) {
            if ( plot31a_diary_public_event( $event->ID ) ) return $cache[ $crop_id ] = true;
        }
    }
    return $cache[ $crop_id ] = false;
}

function plot31a_seo_diary_mode( $context ) {
    if ( 'crop' !== $context['kind'] ) return '';
    $id = $context['id'];
    if ( plot31a_diary_id( 'plot31a_discussion' ) === $id || plot31a_diary_id( 'plot31a_comment_status' ) === $id ) return '';
    if ( 1 === plot31a_diary_id( 'plot31a_diary_all' ) ) return 'all';
    return plot31a_diary_id( 'plot31a_diary_batch' ) ? 'batch' : '';
}

function plot31a_seo_canonical( $context ) {
    $url = plot31a_seo_detail_url( $context['kind'], $context['id'], get_permalink( $context['page']->ID ) );
    if ( 'all' === plot31a_seo_diary_mode( $context ) && plot31a_seo_has_public_diary( $context['id'] ) ) $url = add_query_arg( 'plot31a_diary_all', 1, $url );
    return $url;
}
add_filter( 'get_canonical_url', function ( $canonical, $post ) {
    $context = plot31a_seo_context();
    return $context && $context['record'] && (int) $post->ID === (int) $context['page']->ID ? plot31a_seo_canonical( $context ) : $canonical;
}, 20, 2 );

add_filter( 'wp_robots', function ( $robots ) {
    if ( is_admin() || ! is_page() ) return $robots;
    $context = plot31a_seo_context();
    $page = get_queried_object();
    $plugin_page = $page && ( has_shortcode( $page->post_content, 'plot31a_crops' ) || has_shortcode( $page->post_content, 'plot31a_feature' ) || has_shortcode( $page->post_content, 'plot31a_map' ) || has_shortcode( $page->post_content, 'plot31a_expenses' ) );
    $exclude = $plugin_page && ! plot31a_seo_indexing_enabled();
    if ( $context && $context['record'] ) {
        $mode = plot31a_seo_diary_mode( $context );
        $exclude = $exclude || 'batch' === $mode || ( 'all' === $mode && ! plot31a_seo_has_public_diary( $context['id'] ) )
            || ( 'feature' === $context['kind'] && ( ! plot31a_map_feature_is_visible( $context['id'] ) || plot31a_diary_id( 'plot31a_diary_batch' ) ) )
            || isset( $_GET['plot31a_comment_status'] ) || isset( $_GET['plot31a_discussion'] ) || isset( $_GET['plot31a_subscribe'] );
    } elseif ( $plugin_page && ( isset( $_GET['plot31a_crop_search'] ) || isset( $_GET['plot31a_crop_group'] ) || isset( $_GET['plot31a_crop_status'] ) ) ) {
        $exclude = true;
    }
    if ( $exclude ) {
        unset( $robots['index'] );
        $robots['noindex'] = true;
    }
    return $robots;
} );

/** Optional editorial SEO overrides for standard WordPress pages and posts. */
function plot31a_seo_external_plugin_active() {
    return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

function plot31a_seo_add_editor_fields( $post ) {
    if ( plot31a_seo_external_plugin_active() || ! current_user_can( 'edit_post', $post->ID ) ) return;
    add_meta_box( 'plot31a-page-seo', 'Plot31a SEO', 'plot31a_seo_render_editor_fields', $post->post_type, 'normal', 'high', array( '__block_editor_compatible_meta_box' => true ) );
}
add_action( 'add_meta_boxes_page', 'plot31a_seo_add_editor_fields' );
add_action( 'add_meta_boxes_post', 'plot31a_seo_add_editor_fields' );

function plot31a_seo_render_editor_fields( $post ) {
    wp_nonce_field( 'plot31a_save_page_seo_' . $post->ID, 'plot31a_page_seo_nonce' );
    ?>
    <p>Optional search result metadata. These fields do not change the page heading, navigation label, URL or visible content. Leave either field blank for the existing automatic SEO.</p>
    <p><label for="plot31a_seo_title"><strong>SEO page title</strong></label></p>
    <input type="text" id="plot31a_seo_title" name="plot31a_seo_title" class="large-text" value="<?php echo esc_attr( get_post_meta( $post->ID, '_plot31a_seo_title', true ) ); ?>" aria-describedby="plot31a-seo-title-help">
    <p class="description" id="plot31a-seo-title-help">Enter the full title, including Plot31a if desired. A custom title replaces the automatic browser title.</p>
    <p><label for="plot31a_seo_description"><strong>Meta description</strong></label></p>
    <textarea id="plot31a_seo_description" name="plot31a_seo_description" class="large-text" rows="3" aria-describedby="plot31a-seo-description-help"><?php echo esc_textarea( get_post_meta( $post->ID, '_plot31a_seo_description', true ) ); ?></textarea>
    <p class="description" id="plot31a-seo-description-help">Summarise the content in a sentence or two. Search engines may choose a different snippet. Individual crop, diary and feature pages retain their own generated metadata.</p>
    <?php
}

function plot31a_seo_save_editor_fields( $post_id, $post ) {
    if ( plot31a_seo_external_plugin_active() || ! in_array( $post->post_type, array( 'page', 'post' ), true )
        || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id )
        || ! current_user_can( 'edit_post', $post_id ) ) return;
    $nonce = $_POST['plot31a_page_seo_nonce'] ?? '';
    if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'plot31a_save_page_seo_' . $post_id ) ) return;
    foreach ( array( 'plot31a_seo_title', 'plot31a_seo_description' ) as $field ) {
        if ( ! isset( $_POST[ $field ] ) || ! is_string( $_POST[ $field ] ) ) continue;
        $value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
        if ( '' === $value ) delete_post_meta( $post_id, '_' . $field );
        else update_post_meta( $post_id, '_' . $field, wp_slash( $value ) );
    }
}
add_action( 'save_post_page', 'plot31a_seo_save_editor_fields', 10, 2 );
add_action( 'save_post_post', 'plot31a_seo_save_editor_fields', 10, 2 );

function plot31a_seo_editor_value( $field ) {
    if ( plot31a_seo_external_plugin_active() || is_admin() || is_feed() || is_preview() || is_404() || is_search()
        || ! is_singular( array( 'page', 'post' ) ) ) return '';
    $post = get_queried_object();
    if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) return '';
    return (string) get_post_meta( $post->ID, '_plot31a_seo_' . $field, true );
}

function plot31a_seo_detail_title( $context ) {
    $name = $context['record']->post_title;
    if ( 'crop' === $context['kind'] ) return plot31a_seo_diary_mode( $context ) ? $name . ' Growing Diary' : 'Growing ' . $name;
    return $name . ' – Plot Feature Overview';
}
add_filter( 'document_title_parts', function ( $parts ) {
    $context = plot31a_seo_context();
    if ( $context && $context['record'] ) {
        $parts['title'] = plot31a_seo_detail_title( $context );
        return $parts;
    }
    $custom = plot31a_seo_editor_value( 'title' );
    if ( '' !== $custom ) {
        // The editor supplies the full title; don't append the site name twice.
        $parts = array( 'title' => $custom );
    }
    return $parts;
}, 20 );

function plot31a_seo_description() {
    if ( is_admin() || is_feed() || is_preview() || is_404() || is_search() ) return '';
    if ( is_singular() ) {
        $object = get_queried_object();
        if ( ! $object || '' !== $object->post_password || 'publish' !== $object->post_status ) return '';
    }
    $context = plot31a_seo_context();
    if ( $context && $context['record'] ) {
        $name = $context['record']->post_title;
        if ( 'crop' === $context['kind'] ) {
            return plot31a_seo_diary_mode( $context )
                ? 'Follow the ' . $name . ' growing diary at Plot31a, with shared allotment observations, photographs and activity records when available.'
                : 'Explore ' . $name . ' at Plot31a, a UK allotment, with crop information, varieties, planting plans, growing history, harvests and recorded costs.';
        }
        return 'Explore ' . $name . ' at Plot31a, including its development, feature details, recorded expenditure and growing activity where applicable.';
    }
    $custom = plot31a_seo_editor_value( 'description' );
    if ( '' !== $custom ) return $custom;
    if ( is_front_page() ) return 'Follow Julia’s allotment journey in Sittingbourne, Kent, from building raised beds and growing vegetables to harvests, recipes and the real costs of growing food.';
    if ( is_page() ) {
        $descriptions = array(
            'growing' => 'Explore the crops, varieties, planting plans, growing histories, harvests and growing diaries at Plot31a, a UK allotment.',
            'the-plan' => 'Explore the interactive, to-scale Plot31a allotment map, with construction, development and growing views of the beds and other features.',
            'plot-feature' => 'Explore the beds, structures and other features at Plot31a, with their development, growing records and expenditure.',
            'expenses' => 'Explore recorded costs of developing and growing at Plot31a, including plot expenditure, crop costs and allocations.',
            'journal' => 'Follow the Plot31a allotment journal, from building and planting to harvests, successes and lessons learned.',
            'recipes' => 'Explore recipes inspired by the produce grown at Plot31a, a UK allotment.',
        );
        $page = get_queried_object();
        if ( $page && isset( $descriptions[ $page->post_name ] ) ) return $descriptions[ $page->post_name ];
    }
    // An explicitly written excerpt, or ordinary public content; no private metadata.
    if ( is_singular( array( 'page', 'post' ) ) ) {
        $page = get_queried_object();
        if ( $page ) return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $page->post_excerpt ?: $page->post_content ), true ), 27, '…' );
    }
    return '';
}
add_action( 'wp_head', function () {
    // Avoid competing metadata with common dedicated SEO plugins.
    if ( plot31a_seo_external_plugin_active() ) return;
    $description = plot31a_seo_description();
    if ( $description ) echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
    $context = plot31a_seo_context();
    if ( ! $context || ! $context['record'] || ! plot31a_seo_indexing_enabled() ) return;
    $mode = plot31a_seo_diary_mode( $context );
    if ( 'batch' === $mode || ( 'all' === $mode && ! plot31a_seo_has_public_diary( $context['id'] ) ) ||
        isset( $_GET['plot31a_comment_status'] ) || isset( $_GET['plot31a_discussion'] ) ||
        ( 'feature' === $context['kind'] && ( ! plot31a_map_feature_is_visible( $context['id'] ) || plot31a_diary_id( 'plot31a_diary_batch' ) ) ) ) return;
    $schema = array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array(
        array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
        array( '@type' => 'ListItem', 'position' => 2, 'name' => $context['page']->post_title, 'item' => get_permalink( $context['page']->ID ) ),
        array( '@type' => 'ListItem', 'position' => 3, 'name' => plot31a_seo_detail_title( $context ), 'item' => plot31a_seo_canonical( $context ) ),
    ) );
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
}, 5 );

/** WordPress sitemap index: only actual public, eligible URLs; no staging/admin bypass. */
add_action( 'init', function () {
    if ( ! plot31a_seo_indexing_enabled() || ! class_exists( 'WP_Sitemaps_Provider' ) ) return;
    foreach ( array( 'crop', 'feature' ) as $kind ) {
        if ( ! plot31a_seo_page( $kind ) ) continue;
        $provider = new class( $kind ) extends WP_Sitemaps_Provider {
            private $kind;
            private $entries = null;
            public function __construct( $kind ) {
                $this->kind = $kind;
                $this->name = 'crop' === $kind ? 'plot31acrops' : 'plot31afeatures';
                $this->object_type = 'plot31a';
            }
            private function entries() {
                if ( null !== $this->entries ) return $this->entries;
                $this->entries = array();
                if ( ! plot31a_seo_indexing_enabled() || ! plot31a_seo_page( $this->kind ) ) return $this->entries;
                $records = 'crop' === $this->kind ? plot31a_public_get_crops() : plot31a_map_get_features();
                foreach ( $records as $record ) {
                    if ( ! plot31a_seo_record( $this->kind, $record->ID ) || ( 'feature' === $this->kind && ! plot31a_map_feature_is_visible( $record->ID ) ) ) continue;
                    $url = plot31a_seo_detail_url( $this->kind, $record->ID );
                    if ( ! $url ) continue;
                    $this->entries[] = array( 'loc' => $url );
                    if ( 'crop' === $this->kind && plot31a_seo_has_public_diary( $record->ID ) ) $this->entries[] = array( 'loc' => add_query_arg( 'plot31a_diary_all', 1, $url ) );
                }
                return $this->entries;
            }
            public function get_url_list( $page_num, $object_subtype = '' ) {
                $limit = wp_sitemaps_get_max_urls( $this->object_type );
                return array_slice( $this->entries(), ( max( 1, (int) $page_num ) - 1 ) * $limit, $limit );
            }
            public function get_max_num_pages( $object_subtype = '' ) {
                return (int) ceil( count( $this->entries() ) / wp_sitemaps_get_max_urls( $this->object_type ) );
            }
        };
        wp_register_sitemap_provider( 'crop' === $kind ? 'plot31acrops' : 'plot31afeatures', $provider );
    }
}, 25 );

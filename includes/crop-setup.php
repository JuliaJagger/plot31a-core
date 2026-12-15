<?php
/**
 * Plot31a - Starter Crop Catalogue.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Initial crop reference data.
 *
 * Each row contains:
 * Name, family, scientific name, group, lifecycle.
 */
function plot31a_starter_crops() {

    return array(

        // Root vegetables.
        array( 'Carrot', 'apiaceae', 'Daucus carota', 'root', 'biennial_grown_annual' ),
        array( 'Parsnip', 'apiaceae', 'Pastinaca sativa', 'root', 'biennial_grown_annual' ),
        array( 'Beetroot', 'amaranthaceae', 'Beta vulgaris', 'root', 'biennial_grown_annual' ),
        array( 'Radish', 'brassicaceae', 'Raphanus sativus', 'root', 'annual' ),
        array( 'Turnip', 'brassicaceae', 'Brassica rapa', 'root', 'biennial_grown_annual' ),
        array( 'Swede', 'brassicaceae', 'Brassica napus', 'root', 'biennial_grown_annual' ),
        array( 'Celeriac', 'apiaceae', 'Apium graveolens', 'root', 'biennial_grown_annual' ),

        // Alliums.
        array( 'Onion', 'amaryllidaceae', 'Allium cepa', 'allium', 'biennial_grown_annual' ),
        array( 'Garlic', 'amaryllidaceae', 'Allium sativum', 'allium', 'perennial_grown_annual' ),
        array( 'Spring onion', 'amaryllidaceae', 'Allium fistulosum / Allium cepa', 'allium', 'variable' ),
        array( 'Leek', 'amaryllidaceae', 'Allium ampeloprasum', 'allium', 'biennial_grown_annual' ),
        array( 'Shallot', 'amaryllidaceae', 'Allium cepa', 'allium', 'biennial_grown_annual' ),

        // Brassicas.
        array( 'Cabbage', 'brassicaceae', 'Brassica oleracea', 'brassica', 'biennial_grown_annual' ),
        array( 'Cauliflower', 'brassicaceae', 'Brassica oleracea', 'brassica', 'variable' ),
        array( 'Calabrese', 'brassicaceae', 'Brassica oleracea', 'brassica', 'annual' ),
        array( 'Purple sprouting broccoli', 'brassicaceae', 'Brassica oleracea', 'brassica', 'biennial' ),
        array( 'Brussels sprouts', 'brassicaceae', 'Brassica oleracea', 'brassica', 'biennial_grown_annual' ),
        array( 'Kale', 'brassicaceae', 'Brassica oleracea', 'brassica', 'biennial' ),
        array( 'Pak choi', 'brassicaceae', 'Brassica rapa', 'brassica', 'biennial_grown_annual' ),
        array( 'Mizuna', 'brassicaceae', 'Brassica rapa', 'brassica', 'biennial_grown_annual' ),
        array( 'Kohlrabi', 'brassicaceae', 'Brassica oleracea', 'brassica', 'biennial_grown_annual' ),

        // Salads and leafy vegetables.
        array( 'Lettuce', 'asteraceae', 'Lactuca sativa', 'leafy', 'annual' ),
        array( 'Spinach', 'amaranthaceae', 'Spinacia oleracea', 'leafy', 'annual' ),
        array( 'Swiss chard', 'amaranthaceae', 'Beta vulgaris', 'leafy', 'biennial' ),
        array( 'Rocket', 'brassicaceae', 'Eruca vesicaria', 'leafy', 'annual' ),
        array( "Lamb's lettuce", 'caprifoliaceae', 'Valerianella locusta', 'leafy', 'annual' ),
        array( 'Winter purslane', 'montiaceae', 'Claytonia perfoliata', 'leafy', 'annual' ),

        // Fruiting vegetables.
        array( 'Tomato', 'solanaceae', 'Solanum lycopersicum', 'fruiting_vegetable', 'perennial_grown_annual' ),
        array( 'Sweet pepper', 'solanaceae', 'Capsicum annuum', 'fruiting_vegetable', 'perennial_grown_annual' ),
        array( 'Chilli', 'solanaceae', 'Capsicum spp.', 'fruiting_vegetable', 'perennial_grown_annual' ),
        array( 'Aubergine', 'solanaceae', 'Solanum melongena', 'fruiting_vegetable', 'perennial_grown_annual' ),
        array( 'Cucumber', 'cucurbitaceae', 'Cucumis sativus', 'fruiting_vegetable', 'annual' ),
        array( 'Courgette', 'cucurbitaceae', 'Cucurbita pepo', 'fruiting_vegetable', 'annual' ),
        array( 'Spaghetti squash', 'cucurbitaceae', 'Cucurbita pepo', 'fruiting_vegetable', 'annual' ),
        array( 'Butternut squash', 'cucurbitaceae', 'Cucurbita moschata', 'fruiting_vegetable', 'annual' ),
        array( 'Pumpkin', 'cucurbitaceae', 'Cucurbita spp.', 'fruiting_vegetable', 'annual' ),

        // Legumes.
        array( 'Pea', 'fabaceae', 'Pisum sativum', 'legume', 'annual' ),
        array( 'Broad bean', 'fabaceae', 'Vicia faba', 'legume', 'annual' ),
        array( 'French bean', 'fabaceae', 'Phaseolus vulgaris', 'legume', 'annual' ),
        array( 'Runner bean', 'fabaceae', 'Phaseolus coccineus', 'legume', 'perennial_grown_annual' ),
        array( 'Mung bean', 'fabaceae', 'Vigna radiata', 'legume', 'annual' ),

        // Other vegetables.
        array( 'Potato', 'solanaceae', 'Solanum tuberosum', 'tuber', 'perennial_grown_annual' ),
        array( 'Sweet potato', 'convolvulaceae', 'Ipomoea batatas', 'root', 'perennial_grown_annual' ),
        array( 'Sweetcorn', 'poaceae', 'Zea mays', 'grain', 'annual' ),
        array( 'Celery', 'apiaceae', 'Apium graveolens', 'stem', 'biennial_grown_annual' ),
        array( 'Asparagus', 'asparagaceae', 'Asparagus officinalis', 'stem', 'perennial' ),
        array( 'Rhubarb', 'polygonaceae', 'Rheum spp.', 'stem', 'perennial' ),

        // Fruit.
        array( 'Strawberry', 'rosaceae', 'Fragaria x ananassa', 'fruit', 'perennial' ),
        array( 'Raspberry', 'rosaceae', 'Rubus idaeus', 'fruit', 'perennial' ),
        array( 'Blackcurrant', 'grossulariaceae', 'Ribes nigrum', 'fruit', 'perennial' ),
        array( 'Redcurrant', 'grossulariaceae', 'Ribes rubrum', 'fruit', 'perennial' ),
        array( 'Gooseberry', 'grossulariaceae', 'Ribes uva-crispa', 'fruit', 'perennial' ),
        array( 'Blueberry', 'ericaceae', 'Vaccinium spp.', 'fruit', 'perennial' ),
        array( 'Blackberry', 'rosaceae', 'Rubus spp.', 'fruit', 'perennial' ),

        // Herbs.
        array( 'Basil', 'lamiaceae', 'Ocimum basilicum', 'herb', 'annual' ),
        array( 'Parsley', 'apiaceae', 'Petroselinum crispum', 'herb', 'biennial' ),
        array( 'Coriander', 'apiaceae', 'Coriandrum sativum', 'herb', 'annual' ),
        array( 'Dill', 'apiaceae', 'Anethum graveolens', 'herb', 'annual' ),
        array( 'Chives', 'amaryllidaceae', 'Allium schoenoprasum', 'herb', 'perennial' ),
        array( 'Mint', 'lamiaceae', 'Mentha spp.', 'herb', 'perennial' ),
        array( 'Rosemary', 'lamiaceae', 'Salvia rosmarinus', 'herb', 'perennial' ),
        array( 'Thyme', 'lamiaceae', 'Thymus vulgaris', 'herb', 'perennial' ),
        array( 'Sage', 'lamiaceae', 'Salvia officinalis', 'herb', 'perennial' ),
        array( 'Oregano', 'lamiaceae', 'Origanum vulgare', 'herb', 'perennial' ),

        // Companion flowers.
        array( 'Nasturtium', 'tropaeolaceae', 'Tropaeolum majus', 'flower', 'perennial_grown_annual' ),
        array( 'French marigold', 'asteraceae', 'Tagetes patula', 'flower', 'annual' ),
        array( 'Calendula', 'asteraceae', 'Calendula officinalis', 'flower', 'annual' ),
        array( 'Sunflower', 'asteraceae', 'Helianthus annuus', 'flower', 'annual' ),
        array( 'Borage', 'boraginaceae', 'Borago officinalis', 'flower', 'annual' ),

        // Green manure.
        array( 'Phacelia', 'boraginaceae', 'Phacelia tanacetifolia', 'green_manure', 'annual' ),
        array( 'Crimson clover', 'fabaceae', 'Trifolium incarnatum', 'green_manure', 'annual' ),
        array( 'White mustard', 'brassicaceae', 'Sinapis alba', 'green_manure', 'annual' ),
        array( 'Grazing rye', 'poaceae', 'Secale cereale', 'green_manure', 'annual' ),

    );
}
/**
 * Display the starter catalogue setup tool.
 */
add_action(
    'admin_notices',
    'plot31a_crop_setup_notice'
);

function plot31a_crop_setup_notice() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'edit' !== $screen->base ||
        'plot31a_crop' !== $screen->post_type ||
        ! current_user_can( 'manage_options' )
    ) {
        return;
    }

    if ( isset( $_GET['plot31a_crops_added'] ) ) {

        $added = absint(
            $_GET['plot31a_crops_added'] ?? 0
        );

        $skipped = absint(
            $_GET['plot31a_crops_skipped'] ?? 0
        );

        $failed = absint(
            $_GET['plot31a_crops_failed'] ?? 0
        );

        $notice_class = $failed > 0
            ? 'notice-warning'
            : 'notice-success';

        printf(
            '<div class="notice %s is-dismissible">
                <p><strong>Crop catalogue setup complete.</strong>
                Added: %d | Existing: %d | Failed: %d</p>
            </div>',
            esc_attr( $notice_class ),
            $added,
            $skipped,
            $failed
        );
    }

    ?>

    <div class="notice notice-info">

        <p><strong>Starter Crop Catalogue</strong></p>

        <p>
            Add the initial crop reference records.
            Existing matching crops will be preserved.
        </p>

        <form method="post"
              action="<?php echo esc_url(
                  admin_url( 'admin-post.php' )
              ); ?>">

            <input type="hidden"
                   name="action"
                   value="plot31a_setup_crops">

            <?php wp_nonce_field(
                'plot31a_setup_crops'
            ); ?>

            <?php submit_button(
                'Add starter crops',
                'secondary',
                'submit',
                false
            ); ?>

        </form>

        <p></p>

    </div>

    <?php
}

/**
 * Populate missing starter crop records.
 */
add_action(
    'admin_post_plot31a_setup_crops',
    'plot31a_setup_crops'
);

function plot31a_setup_crops() {

    if (
        ! current_user_can( 'manage_options' ) ||
        'POST' !== $_SERVER['REQUEST_METHOD']
    ) {
        wp_die( 'Access denied.' );
    }

    check_admin_referer( 'plot31a_setup_crops' );

    $added   = 0;
    $skipped = 0;
    $failed  = 0;

    $fields = plot31a_crop_fields();

    $existing_crops = get_posts( array(
        'post_type' => 'plot31a_crop',
        'post_status' => array(
            'publish',
            'draft',
            'pending',
            'private',
            'future',
            'trash',
        ),
        'posts_per_page' => -1,
    ) );

    $existing_names = array();

    foreach ( $existing_crops as $crop ) {

        $name_key = sanitize_title(
            $crop->post_title
        );

        $existing_names[ $name_key ] = true;

        $starter_key = get_post_meta(
            $crop->ID,
            '_plot31a_starter_crop_key',
            true
        );

        if ( $starter_key ) {
            $existing_names[ $starter_key ] = true;
        }
    }

    foreach ( plot31a_starter_crops() as $crop ) {

        list(
            $name,
            $family,
            $scientific_name,
            $group,
            $lifecycle
        ) = $crop;

        $key = sanitize_title( $name );

        // Preserve existing crops.
        if ( isset( $existing_names[ $key ] ) ) {
            $skipped++;
            continue;
        }

        // Validate the reference data.
        if (
            ! isset(
                $fields['family']['options'][ $family ]
            ) ||
            ! isset(
                $fields['group']['options'][ $group ]
            ) ||
            ! isset(
                $fields['lifecycle']['options'][ $lifecycle ]
            )
        ) {
            $failed++;
            continue;
        }

        // Create the new crop.
        $post_id = wp_insert_post(
            wp_slash( array(
                'post_type'   => 'plot31a_crop',
                'post_title'  => $name,
                'post_status' => 'publish',
                'meta_input'  => array(
                    '_plot31a_crop_family' =>
                        $family,

                    '_plot31a_crop_scientific_name' =>
                        $scientific_name,

                    '_plot31a_crop_group' =>
                        $group,

                    '_plot31a_crop_lifecycle' =>
                        $lifecycle,

                    '_plot31a_starter_crop_key' =>
                        $key,
                ),
            ) ),
            true
        );

        if ( is_wp_error( $post_id ) || ! $post_id ) {
            $failed++;
            continue;
        }

        $existing_names[ $key ] = true;
        $added++;
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'post_type' => 'plot31a_crop',
                'plot31a_crops_added' => $added,
                'plot31a_crops_skipped' => $skipped,
                'plot31a_crops_failed' => $failed,
            ),
            admin_url( 'edit.php' )
        )
    );

    exit;
}

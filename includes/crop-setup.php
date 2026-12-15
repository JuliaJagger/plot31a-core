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

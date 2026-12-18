<?php
/**
 * Plot31a - Public Expenses Dashboard.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the public expenses shortcode.
 */
add_action(
    'init',
    'plot31a_register_public_expenses_shortcode'
);

function plot31a_register_public_expenses_shortcode() {

    add_shortcode(
        'plot31a_expenses',
        'plot31a_render_public_expenses'
    );
}

/**
 * Retrieve purchase records suitable for public reporting.
 */
function plot31a_public_expense_records() {

    $records = array();

    foreach (
        plot31a_expense_get_purchase_records()
        as $record
    ) {

        if (
            ! plot31a_public_growing_record(
                $record['purchase_id'],
                'plot31a_purchase'
            )
        ) {
            continue;
        }

        $year = 'unknown';

        if (
            '' !== $record['date'] &&
            plot31a_event_valid_date(
                $record['date']
            )
        ) {

            $year = substr(
                $record['date'],
                0,
                4
            );
        }

        $record['filter_year'] = $year;

        $records[] = $record;
    }

    return $records;
}

/**
 * Render the public expenses dashboard.
 */
function plot31a_render_public_expenses( $atts = array() ) {

    // Temporary development restriction.
    if (
        'staging' !== wp_get_environment_type() ||
        ! current_user_can( 'manage_options' )
    ) {
        return '';
    }

    $records = plot31a_public_expense_records();

    $years = array();

    foreach ( $records as $record ) {

        $year = $record['filter_year'];

        $years[$year] = 'unknown' === $year
            ? 'Unknown year'
            : $year;
    }

    krsort( $years, SORT_NUMERIC );

    $years = array(
        '' => 'All years',
    ) + $years;

    $year_filter =
        isset( $_GET['plot31a_expense_year'] ) &&
        is_string( $_GET['plot31a_expense_year'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['plot31a_expense_year']
                )
            )
            : '';

    if ( ! isset( $years[$year_filter] ) ) {

        $year_filter = '';
    }

    if ( '' !== $year_filter ) {

        $records = array_values(
            array_filter(
                $records,
                function ( $record ) use (
                    $year_filter
                ) {

                    return (string)
                        $record['filter_year']
                            === $year_filter;
                }
            )
        );
    }

    $summary = plot31a_expense_report_totals(
        $records
    );

    $figures = array(

        'Total recorded expenditure' =>
            $summary['known_totals']
                ? '£' .
                    plot31a_expense_pence_to_amount(
                        $summary['total_pence']
                    )
                : 'Not recorded',

        'Purchases recorded' =>
            $summary['purchase_count'],
    );

    ob_start();

    ?>

    <div class="plot31a-public-expenses">

        <p>
            Recorded expenditure on developing,
            maintaining and growing at Plot31a.
        </p>

        <nav aria-label="Purchase calendar year"
             style="display:flex;
                    flex-wrap:wrap;
                    gap:8px;
                    margin:20px 0;">

            <?php foreach (
                $years as $key => $label
            ) :

                $selected =
                    (string) $key === $year_filter;

                $url = '' === $key
                    ? remove_query_arg(
                        'plot31a_expense_year'
                    )
                    : add_query_arg(
                        'plot31a_expense_year',
                        $key
                    );

                ?>

                <a href="<?php echo esc_url(
                    $url
                ); ?>"

                   <?php if ( $selected ) : ?>
                       aria-current="page"
                   <?php endif; ?>

                   style="display:inline-block;
                          padding:8px 18px;
                          border:1px solid #526849;
                          border-radius:6px;
                          text-decoration:none;
                          background:<?php echo $selected
                              ? '#526849'
                              : '#f3f1e9';
                          ?>;
                          color:<?php echo $selected
                              ? '#ffffff'
                              : '#263124';
                          ?>;">

                    <?php echo esc_html(
                        $label
                    ); ?>

                </a>

            <?php endforeach; ?>

        </nav>

        <div style="display:grid;
                    grid-template-columns:
                        repeat(auto-fit,minmax(200px,1fr));
                    gap:16px;
                    margin:20px 0;">

            <?php foreach (
                $figures as $label => $value
            ) : ?>

                <div style="border:1px solid #88ad72;
                            background:#f3f7ef;
                            color:#263124;
                            border-radius:10px;
                            padding:22px;">

                    <div>

                        <?php echo esc_html(
                            $label
                        ); ?>

                    </div>

                    <strong style="font-size:30px;">

                        <?php echo esc_html(
                            $value
                        ); ?>

                    </strong>

                </div>

            <?php endforeach; ?>

        </div>

        <?php if (
            $summary['unknown_totals'] > 0
        ) : ?>

            <p style="font-size:0.85em;">

                <?php echo esc_html(
                    $summary['unknown_totals']
                ); ?>

                purchase(s) have no recorded total
                and are excluded from the expenditure figure.

            </p>

        <?php endif; ?>

        <?php if (
            $summary['unreconciled_pence'] > 0
        ) : ?>

            <p style="font-size:0.85em;">

                Includes

                <?php echo esc_html(
                    '£' .
                    plot31a_expense_pence_to_amount(
                        $summary['unreconciled_pence']
                    )
                ); ?>

                awaiting a complete expenditure breakdown.

            </p>

        <?php endif; ?>

        <p style="font-size:0.85em;">

            Expenditure is reported by purchase calendar year,
            independently of the intended growing season.

        </p>

    </div>

    <?php

    return ob_get_clean();
}

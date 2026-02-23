<?php
/**
 * Plugin Name: Tupate Grade & Subject Filter
 * Description: Registers grade-level and subject taxonomies for WooCommerce products, seeds Kenyan curriculum terms, and adds a filter bar on shop pages.
 * Version:     1.0.0
 * Author:      Tupate Learnings
 */

defined( 'ABSPATH' ) || exit;

// ─────────────────────────────────────────────────────────────────────────────
// 1. Register custom taxonomies
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', 'tupate_register_taxonomies' );

function tupate_register_taxonomies(): void {

    register_taxonomy( 'product_grade', 'product', [
        'label'             => 'Grade Level',
        'labels'            => [
            'name'          => 'Grade Levels',
            'singular_name' => 'Grade Level',
            'menu_name'     => 'Grade Levels',
            'all_items'     => 'All Grades',
            'edit_item'     => 'Edit Grade',
            'add_new_item'  => 'Add New Grade',
            'search_items'  => 'Search Grades',
            'not_found'     => 'No grades found.',
        ],
        'hierarchical'      => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => true,
        'show_in_rest'      => true,
        'query_var'         => true,
        'rewrite'           => [ 'slug' => 'grade' ],
    ] );

    register_taxonomy( 'product_subject', 'product', [
        'label'             => 'Subject',
        'labels'            => [
            'name'          => 'Subjects',
            'singular_name' => 'Subject',
            'menu_name'     => 'Subjects',
            'all_items'     => 'All Subjects',
            'edit_item'     => 'Edit Subject',
            'add_new_item'  => 'Add New Subject',
            'search_items'  => 'Search Subjects',
            'not_found'     => 'No subjects found.',
        ],
        'hierarchical'      => false,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => true,
        'show_in_rest'      => true,
        'query_var'         => true,
        'rewrite'           => [ 'slug' => 'subject' ],
    ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. Seed Kenyan curriculum terms (runs once, skipped on subsequent loads)
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'init', 'tupate_seed_terms', 20 ); // priority 20 — after taxonomy registration

function tupate_seed_terms(): void {

    if ( get_option( 'tupate_terms_seeded_v1' ) ) {
        return;
    }

    // Grade levels: parent group => child grades
    $grade_tree = [
        'Early Childhood'  => [ 'PP1', 'PP2' ],
        'Lower Primary'    => [ 'Grade 1', 'Grade 2', 'Grade 3' ],
        'Upper Primary'    => [ 'Grade 4', 'Grade 5', 'Grade 6' ],
        'Junior Secondary' => [ 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10' ],
        'Senior Secondary' => [ 'Form 1', 'Form 2', 'Form 3', 'Form 4' ],
    ];

    foreach ( $grade_tree as $parent_name => $children ) {
        $result    = wp_insert_term( $parent_name, 'product_grade' );
        $parent_id = is_wp_error( $result )
            ? (int) $result->get_error_data( 'term_exists' )
            : (int) $result['term_id'];

        foreach ( $children as $child_name ) {
            wp_insert_term( $child_name, 'product_grade', [ 'parent' => $parent_id ] );
        }
    }

    // Subjects (flat list)
    $subjects = [
        'Mathematics',
        'English',
        'Kiswahili',
        'Science & Technology',
        'Social Studies',
        'Biology',
        'Chemistry',
        'Physics',
        'History & Government',
        'Geography',
        'Christian Religious Education',
        'Islamic Religious Education',
        'Business Studies',
        'Computer Science',
        'Agriculture',
        'Home Science',
        'Art & Design',
        'Music',
    ];

    foreach ( $subjects as $subject ) {
        wp_insert_term( $subject, 'product_subject' );
    }

    update_option( 'tupate_terms_seeded_v1', true );
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. Apply grade/subject URL params to the WooCommerce product query
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'woocommerce_product_query', 'tupate_apply_filter_query' );

function tupate_apply_filter_query( WP_Query $query ): void {

    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $grade   = isset( $_GET['filter_grade'] )   ? sanitize_text_field( wp_unslash( $_GET['filter_grade'] ) )   : '';
    $subject = isset( $_GET['filter_subject'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_subject'] ) ) : '';
    // phpcs:enable

    if ( ! $grade && ! $subject ) {
        return;
    }

    $tax_query = (array) ( $query->get( 'tax_query' ) ?: [] );

    if ( $grade ) {
        $tax_query[] = [
            'taxonomy' => 'product_grade',
            'field'    => 'slug',
            'terms'    => $grade,
        ];
    }

    if ( $subject ) {
        $tax_query[] = [
            'taxonomy' => 'product_subject',
            'field'    => 'slug',
            'terms'    => $subject,
        ];
    }

    $query->set( 'tax_query', $tax_query );
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. Render filter bar above the product loop
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'woocommerce_before_shop_loop', 'tupate_render_filter_bar', 15 );

function tupate_render_filter_bar(): void {

    $grade_parents = get_terms( [
        'taxonomy'   => 'product_grade',
        'parent'     => 0,
        'hide_empty' => false,
        'orderby'    => 'id',
        'order'      => 'ASC',
    ] );

    $subjects = get_terms( [
        'taxonomy'   => 'product_subject',
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ] );

    if ( ( is_wp_error( $grade_parents ) || empty( $grade_parents ) )
         && ( is_wp_error( $subjects ) || empty( $subjects ) ) ) {
        return;
    }

    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $current_grade   = isset( $_GET['filter_grade'] )   ? sanitize_text_field( wp_unslash( $_GET['filter_grade'] ) )   : '';
    $current_subject = isset( $_GET['filter_subject'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_subject'] ) ) : '';
    // phpcs:enable

    $base_url = remove_query_arg( [ 'filter_grade', 'filter_subject', 'paged' ] );

    ?>
    <form class="tupate-filter-bar" method="get" action="<?php echo esc_url( $base_url ); ?>">

        <?php if ( ! is_wp_error( $grade_parents ) && $grade_parents ) : ?>
        <div class="tupate-filter-group">
            <label for="filter_grade">Grade Level</label>
            <select name="filter_grade" id="filter_grade" onchange="this.form.submit()">
                <option value="">All Grades</option>
                <?php foreach ( $grade_parents as $parent ) :
                    $children = get_terms( [
                        'taxonomy'   => 'product_grade',
                        'parent'     => $parent->term_id,
                        'hide_empty' => false,
                        'orderby'    => 'id',
                        'order'      => 'ASC',
                    ] );
                    if ( ! is_wp_error( $children ) && $children ) : ?>
                    <optgroup label="<?php echo esc_attr( $parent->name ); ?>">
                        <?php foreach ( $children as $child ) : ?>
                        <option value="<?php echo esc_attr( $child->slug ); ?>"
                            <?php selected( $current_grade, $child->slug ); ?>>
                            <?php echo esc_html( $child->name );
                            if ( $child->count ) echo ' (' . (int) $child->count . ')'; ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php else : ?>
                    <option value="<?php echo esc_attr( $parent->slug ); ?>"
                        <?php selected( $current_grade, $parent->slug ); ?>>
                        <?php echo esc_html( $parent->name );
                        if ( $parent->count ) echo ' (' . (int) $parent->count . ')'; ?>
                    </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <?php if ( ! is_wp_error( $subjects ) && $subjects ) : ?>
        <div class="tupate-filter-group">
            <label for="filter_subject">Subject</label>
            <select name="filter_subject" id="filter_subject" onchange="this.form.submit()">
                <option value="">All Subjects</option>
                <?php foreach ( $subjects as $subject ) : ?>
                <option value="<?php echo esc_attr( $subject->slug ); ?>"
                    <?php selected( $current_subject, $subject->slug ); ?>>
                    <?php echo esc_html( $subject->name );
                    if ( $subject->count ) echo ' (' . (int) $subject->count . ')'; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <?php if ( $current_grade || $current_subject ) : ?>
        <div class="tupate-filter-group tupate-filter-clear">
            <span>&nbsp;</span><!-- spacer to align with labels -->
            <a href="<?php echo esc_url( $base_url ); ?>" class="tupate-clear-filters">
                &#x2715; Clear filters
            </a>
        </div>
        <?php endif; ?>

        <?php
        // Re-emit other existing GET params (e.g. orderby, s) so they survive submit
        $skip = [ 'filter_grade', 'filter_subject', 'paged' ];
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        foreach ( $_GET as $key => $val ) {
            if ( ! in_array( $key, $skip, true ) ) {
                echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '">';
            }
        }
        // phpcs:enable
        ?>

    </form>
    <?php
}

// ─────────────────────────────────────────────────────────────────────────────
// 5. Enqueue filter bar styles
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', 'tupate_filter_styles' );

function tupate_filter_styles(): void {

    if ( ! is_shop() && ! is_product_taxonomy() && ! is_product_category() ) {
        return;
    }

    // Attach inline CSS to the WooCommerce stylesheet so it only loads on WC pages
    wp_add_inline_style( 'woocommerce-general', '
        .tupate-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
            padding: 16px 20px;
            margin-bottom: 28px;
            background: #f9f9f9;
            border: 1px solid #e2e2e2;
            border-radius: 6px;
        }
        .tupate-filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 0 0 auto;
        }
        .tupate-filter-group label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #666;
        }
        .tupate-filter-group select {
            min-width: 180px;
            padding: 8px 10px;
            font-size: 14px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
            appearance: auto;
        }
        .tupate-filter-group select:focus {
            outline: none;
            border-color: #007cba;
            box-shadow: 0 0 0 2px rgba(0,124,186,.2);
        }
        .tupate-clear-filters {
            display: inline-block;
            padding: 8px 12px;
            font-size: 13px;
            color: #c00;
            border: 1px solid #c00;
            border-radius: 4px;
            text-decoration: none;
            line-height: 1.4;
            white-space: nowrap;
            transition: background .15s, color .15s;
        }
        .tupate-clear-filters:hover {
            background: #c00;
            color: #fff;
        }
        @media (max-width: 600px) {
            .tupate-filter-bar    { flex-direction: column; }
            .tupate-filter-group  { width: 100%; }
            .tupate-filter-group select { min-width: 100%; width: 100%; }
            .tupate-clear-filters { width: 100%; text-align: center; box-sizing: border-box; }
        }
    ' );
}

<?php
/**
 * Category hierarchy helper — reads the live taxonomy state.
 */

defined( 'ABSPATH' ) || exit;

class Tupate_Category_Hierarchy {

    /**
     * Build a nested tree of all top-level product categories created by this plugin,
     * with their children and product counts.
     *
     * @return array[]  Each entry: { term, children[], product_count }
     */
    public static function get_tree(): array {
        $schema = Tupate_Categories::get_instance()->get_schema();
        $tree   = [];

        foreach ( $schema as $top_def ) {
            $term = get_term_by( 'slug', $top_def['slug'], 'product_cat' );
            if ( ! $term ) {
                continue;
            }

            $children = get_terms( [
                'taxonomy'   => 'product_cat',
                'parent'     => $term->term_id,
                'hide_empty' => false,
                'orderby'    => 'name',
            ] );

            $tree[] = [
                'term'          => $term,
                'children'      => is_wp_error( $children ) ? [] : $children,
                'product_count' => (int) $term->count,
            ];
        }

        return $tree;
    }

    /**
     * Return statistics about the current state of the taxonomy.
     *
     * @return array{top_level: int, grade_level: int, subject_tags: int, expected_top: int, expected_grades: int, expected_tags: int, missing: string[]}
     */
    public static function get_stats(): array {
        $cached = get_transient( 'tupate_cat_stats' );
        if ( $cached ) {
            return $cached;
        }

        $manager    = Tupate_Categories::get_instance();
        $schema     = $manager->get_schema();
        $tag_schema = $manager->get_subject_tags();

        $expected_top    = count( $schema );
        $expected_grades = array_sum( array_map( fn( $s ) => count( $s['children'] ), $schema ) );
        $expected_tags   = count( $tag_schema );

        $top_level_terms = get_terms( [
            'taxonomy'   => 'product_cat',
            'parent'     => 0,
            'hide_empty' => false,
            'fields'     => 'ids',
            'slug'       => array_column( $schema, 'slug' ),
        ] );

        $top_level_count  = is_wp_error( $top_level_terms ) ? 0 : count( $top_level_terms );
        $grade_level_count = 0;
        $missing          = [];

        foreach ( $schema as $top_def ) {
            $term = get_term_by( 'slug', $top_def['slug'], 'product_cat' );
            if ( ! $term ) {
                $missing[] = $top_def['name'];
                continue;
            }

            if ( ! empty( $top_def['children'] ) ) {
                $child_count = (int) wp_count_terms( [
                    'taxonomy'   => 'product_cat',
                    'parent'     => $term->term_id,
                    'hide_empty' => false,
                ] );
                $grade_level_count += $child_count;

                $existing_slugs = [];
                $existing_terms = get_terms( [
                    'taxonomy'   => 'product_cat',
                    'parent'     => $term->term_id,
                    'hide_empty' => false,
                    'fields'     => 'slugs',
                ] );
                if ( ! is_wp_error( $existing_terms ) ) {
                    $existing_slugs = $existing_terms;
                }

                foreach ( $top_def['children'] as $child ) {
                    $expected_slug = $top_def['child_prefix'] . '-' . $child['slug'];
                    if ( ! in_array( $expected_slug, $existing_slugs, true ) ) {
                        $missing[] = $top_def['name'] . ' → ' . $child['name'];
                    }
                }
            }
        }

        $tag_count = (int) wp_count_terms( [
            'taxonomy'   => 'product_tag',
            'hide_empty' => false,
            'slug'       => array_column( $tag_schema, 'slug' ),
        ] );

        foreach ( $tag_schema as $tag ) {
            if ( ! get_term_by( 'slug', $tag['slug'], 'product_tag' ) ) {
                $missing[] = 'Tag: ' . $tag['name'];
            }
        }

        $stats = [
            'top_level'       => $top_level_count,
            'grade_level'     => $grade_level_count,
            'subject_tags'    => $tag_count,
            'expected_top'    => $expected_top,
            'expected_grades' => $expected_grades,
            'expected_tags'   => $expected_tags,
            'missing'         => $missing,
        ];

        set_transient( 'tupate_cat_stats', $stats, 5 * MINUTE_IN_SECONDS );
        return $stats;
    }

    /**
     * Validate the full structure — returns true if everything is in place.
     */
    public static function is_valid(): bool {
        $stats = self::get_stats();
        return empty( $stats['missing'] )
            && $stats['top_level']    >= $stats['expected_top']
            && $stats['subject_tags'] >= $stats['expected_tags'];
    }

    /**
     * Export the live category tree as a JSON string.
     */
    public static function export_json(): string {
        $tree = self::get_tree();

        $export = array_map( function ( array $node ) {
            return [
                'id'            => $node['term']->term_id,
                'name'          => $node['term']->name,
                'slug'          => $node['term']->slug,
                'description'   => $node['term']->description,
                'product_count' => $node['product_count'],
                'children'      => array_map( fn( \WP_Term $c ) => [
                    'id'            => $c->term_id,
                    'name'          => $c->name,
                    'slug'          => $c->slug,
                    'product_count' => (int) $c->count,
                ], $node['children'] ),
            ];
        }, $tree );

        return wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
    }
}

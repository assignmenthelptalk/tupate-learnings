<?php
/**
 * Core category & tag creation logic.
 */

defined( 'ABSPATH' ) || exit;

class Tupate_Categories {

    private static ?self $instance = null;

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    // ─────────────────────────────────────────────────────────────────────────
    // Schema definition
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Top-level content-type categories.
     * 'children' is one of the pre-defined grade/form sets.
     */
    private function top_level_schema(): array {
        return [
            [
                'slug'        => 'schemes-of-work',
                'name'        => 'Schemes of Work',
                'description' => 'Complete curriculum planning documents that outline topics, learning activities, and lesson plans for different grades and subjects.',
                'children'    => $this->grades( 1, 10, 'Form', 4 ),
                'child_prefix'=> 'sow',
            ],
            [
                'slug'        => 'jss-assessments-and-exams',
                'name'        => 'JSS Assessments and Exams',
                'description' => 'Tests, homework, revision questions, marking schemes and exam papers for junior secondary school (Grades 7–9).',
                'children'    => $this->grades( 7, 9 ),
                'child_prefix'=> 'jss-exam',
            ],
            [
                'slug'        => 'jss-notes-and-topical-booklets',
                'name'        => 'JSS Notes and Topical Booklets',
                'description' => 'Subject notes, lesson PDFs, topic-based materials and comprehensive booklets for JSS (Grades 7–9).',
                'children'    => $this->grades( 7, 9 ),
                'child_prefix'=> 'jss-notes',
            ],
            [
                'slug'        => 'primary-school-notes',
                'name'        => 'Primary School Notes',
                'description' => 'Study materials, lesson notes and topic booklets for primary school (Grades 1–6).',
                'children'    => $this->grades( 1, 6 ),
                'child_prefix'=> 'pri-notes',
            ],
            [
                'slug'        => 'secondary-school-exams',
                'name'        => 'Secondary School Exams',
                'description' => 'Exam papers, revision materials and past papers for secondary school (Forms 1–4).',
                'children'    => $this->forms( 1, 4 ),
                'child_prefix'=> 'sec-exam',
            ],
            [
                'slug'        => 'form-notes',
                'name'        => 'Form Notes',
                'description' => 'Comprehensive notes for secondary school (Forms 1–4) organised by subject.',
                'children'    => $this->forms( 1, 4 ),
                'child_prefix'=> 'form-notes',
            ],
            [
                'slug'        => 'revision-guides',
                'name'        => 'Revision Guides',
                'description' => 'Exam revision materials, summary notes and quick-reference guides.',
                'children'    => [],
                'child_prefix'=> 'rev',
            ],
            [
                'slug'        => 'other-materials',
                'name'        => 'Other Materials',
                'description' => 'Additional educational resources that do not fit the other categories.',
                'children'    => [],
                'child_prefix'=> 'other',
            ],
        ];
    }

    /** Subject tags (product_tag taxonomy). */
    private function subject_tags(): array {
        return [
            [ 'name' => 'Mathematics',                   'slug' => 'mathematics' ],
            [ 'name' => 'English',                        'slug' => 'english' ],
            [ 'name' => 'Kiswahili',                      'slug' => 'kiswahili' ],
            [ 'name' => 'Science',                        'slug' => 'science' ],
            [ 'name' => 'Chemistry',                      'slug' => 'chemistry' ],
            [ 'name' => 'Biology',                        'slug' => 'biology' ],
            [ 'name' => 'Physics',                        'slug' => 'physics' ],
            [ 'name' => 'History',                        'slug' => 'history' ],
            [ 'name' => 'Geography',                      'slug' => 'geography' ],
            [ 'name' => 'Civic Education',                'slug' => 'civic-education' ],
            [ 'name' => 'Christian Religious Education',  'slug' => 'cre' ],
            [ 'name' => 'Islamic Religious Education',    'slug' => 'ire' ],
            [ 'name' => 'Social Studies',                 'slug' => 'social-studies' ],
            [ 'name' => 'ICT / Computer Studies',         'slug' => 'ict-computer-studies' ],
            [ 'name' => 'Business Studies',               'slug' => 'business-studies' ],
            [ 'name' => 'Agriculture',                    'slug' => 'agriculture' ],
            [ 'name' => 'Home Science',                   'slug' => 'home-science' ],
            [ 'name' => 'Art & Design',                   'slug' => 'art-design' ],
            [ 'name' => 'Physical Education',             'slug' => 'physical-education' ],
            [ 'name' => 'Music',                          'slug' => 'music' ],
            [ 'name' => 'French',                         'slug' => 'french' ],
            [ 'name' => 'German',                         'slug' => 'german' ],
            [ 'name' => 'Wood Technology',                'slug' => 'wood-technology' ],
            [ 'name' => 'Power Mechanics',                'slug' => 'power-mechanics' ],
            [ 'name' => 'Theatre and Film Studies',       'slug' => 'theatre-film-studies' ],
            [ 'name' => 'Nutrition and Dietetics',        'slug' => 'nutrition-dietetics' ],
            [ 'name' => 'Health Education',               'slug' => 'health-education' ],
            [ 'name' => 'Guidance and Counselling',       'slug' => 'guidance-counselling' ],
            [ 'name' => 'Career Technology',              'slug' => 'career-technology' ],
            [ 'name' => 'Entrepreneurship',               'slug' => 'entrepreneurship' ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create (or verify existence of) the full category & tag structure.
     *
     * @return array{categories_created: int, tags_created: int, errors: string[]}
     */
    public function create_all(): array {
        $result = [
            'categories_created' => 0,
            'tags_created'       => 0,
            'errors'             => [],
        ];

        foreach ( $this->top_level_schema() as $top ) {
            $top_id = $this->upsert_term(
                $top['name'],
                'product_cat',
                [
                    'slug'        => $top['slug'],
                    'description' => $top['description'],
                    'parent'      => 0,
                ]
            );

            if ( is_wp_error( $top_id ) ) {
                $result['errors'][] = "Top-level '{$top['name']}': " . $top_id->get_error_message();
                continue;
            }

            $result['categories_created']++;

            foreach ( $top['children'] as $child ) {
                $child_id = $this->upsert_term(
                    $child['name'],
                    'product_cat',
                    [
                        'slug'   => $top['child_prefix'] . '-' . $child['slug'],
                        'parent' => $top_id,
                    ]
                );

                if ( is_wp_error( $child_id ) ) {
                    $result['errors'][] = "Child '{$child['name']}' under '{$top['name']}': " . $child_id->get_error_message();
                    continue;
                }

                $result['categories_created']++;
            }
        }

        foreach ( $this->subject_tags() as $tag ) {
            $tag_id = $this->upsert_term( $tag['name'], 'product_tag', [ 'slug' => $tag['slug'] ] );

            if ( is_wp_error( $tag_id ) ) {
                $result['errors'][] = "Tag '{$tag['name']}': " . $tag_id->get_error_message();
                continue;
            }

            $result['tags_created']++;
        }

        // Bust cached stats.
        delete_transient( 'tupate_cat_stats' );

        return $result;
    }

    /**
     * Return the full schema used for reference by other classes.
     */
    public function get_schema(): array {
        return $this->top_level_schema();
    }

    public function get_subject_tags(): array {
        return $this->subject_tags();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Insert a term if it doesn't already exist; return the term_id.
     *
     * @return int|\WP_Error
     */
    private function upsert_term( string $name, string $taxonomy, array $args = [] ): int|\WP_Error {
        $existing = term_exists( $name, $taxonomy, $args['parent'] ?? 0 );

        if ( $existing ) {
            return (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
        }

        $result = wp_insert_term( $name, $taxonomy, $args );

        if ( is_wp_error( $result ) ) {
            // "term_exists" can race; try fetching by slug.
            if ( ! empty( $args['slug'] ) ) {
                $t = get_term_by( 'slug', $args['slug'], $taxonomy );
                if ( $t ) {
                    return $t->term_id;
                }
            }
            return $result;
        }

        return (int) $result['term_id'];
    }

    /** Build an array of Grade N entries for use as children. */
    private function grades( int $from, int $to, string $also = '', int $also_count = 0 ): array {
        $items = [];
        for ( $i = $from; $i <= $to; $i++ ) {
            $items[] = [ 'name' => "Grade {$i}", 'slug' => "grade-{$i}" ];
        }
        if ( $also && $also_count > 0 ) {
            for ( $i = 1; $i <= $also_count; $i++ ) {
                $items[] = [ 'name' => "{$also} {$i}", 'slug' => strtolower( $also ) . "-{$i}" ];
            }
        }
        return $items;
    }

    /** Build an array of Form N entries. */
    private function forms( int $from, int $to ): array {
        $items = [];
        for ( $i = $from; $i <= $to; $i++ ) {
            $items[] = [ 'name' => "Form {$i}", 'slug' => "form-{$i}" ];
        }
        return $items;
    }
}

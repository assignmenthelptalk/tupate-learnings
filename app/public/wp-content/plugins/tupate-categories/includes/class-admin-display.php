<?php
/**
 * Admin UI: menu, dashboard, rebuild, and JSON export.
 */

defined( 'ABSPATH' ) || exit;

class Tupate_Admin_Display {

    private const MENU_SLUG   = 'tupate-category-manager';
    private const REBUILD_KEY = 'tupate_cat_rebuild';
    private const EXPORT_KEY  = 'tupate_cat_export';

    public static function init(): void {
        add_action( 'admin_menu',         [ self::class, 'register_menu' ] );
        add_action( 'admin_post_' . self::REBUILD_KEY, [ self::class, 'handle_rebuild' ] );
        add_action( 'admin_post_' . self::EXPORT_KEY,  [ self::class, 'handle_export' ] );
        add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue_styles' ] );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Menu
    // ─────────────────────────────────────────────────────────────────────────

    public static function register_menu(): void {
        // Top-level "Tupate" menu (adds if not yet registered by another plugin).
        if ( ! menu_page_url( 'tupate', false ) ) {
            add_menu_page(
                __( 'Tupate Learnings', 'tupate-categories' ),
                'Tupate',
                'manage_woocommerce',
                'tupate',
                [ self::class, 'render_dashboard' ],
                'dashicons-welcome-learn-more',
                56
            );
        }

        add_submenu_page(
            'tupate',
            __( 'Category Manager', 'tupate-categories' ),
            __( 'Category Manager', 'tupate-categories' ),
            'manage_woocommerce',
            self::MENU_SLUG,
            [ self::class, 'render_dashboard' ]
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Handlers
    // ─────────────────────────────────────────────────────────────────────────

    public static function handle_rebuild(): void {
        check_admin_referer( self::REBUILD_KEY );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'tupate-categories' ) );
        }

        $result = Tupate_Categories::get_instance()->create_all();
        update_option( TUPATE_CAT_SETUP_OPTION, '1' );

        $query = http_build_query( [
            'page'    => self::MENU_SLUG,
            'rebuilt' => 1,
            'cats'    => $result['categories_created'],
            'tags'    => $result['tags_created'],
            'errors'  => count( $result['errors'] ),
        ] );

        wp_safe_redirect( admin_url( 'admin.php?' . $query ) );
        exit;
    }

    public static function handle_export(): void {
        check_admin_referer( self::EXPORT_KEY );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'tupate-categories' ) );
        }

        $json     = Tupate_Category_Hierarchy::export_json();
        $filename = 'tupate-categories-' . date( 'Y-m-d' ) . '.json';

        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Content-Length: ' . strlen( $json ) );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $json;
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Dashboard page
    // ─────────────────────────────────────────────────────────────────────────

    public static function render_dashboard(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'tupate-categories' ) );
        }

        $stats   = Tupate_Category_Hierarchy::get_stats();
        $tree    = Tupate_Category_Hierarchy::get_tree();
        $healthy = Tupate_Category_Hierarchy::is_valid();

        // Post-rebuild notice.
        $rebuilt = isset( $_GET['rebuilt'] );
        ?>
        <div class="wrap tupate-cat-wrap">
            <h1 class="wp-heading-inline">
                <?php esc_html_e( 'Tupate Category Manager', 'tupate-categories' ); ?>
            </h1>
            <hr class="wp-header-end">

            <?php if ( $rebuilt ) : ?>
                <div class="notice notice-<?php echo (int) $_GET['errors'] > 0 ? 'warning' : 'success'; ?> is-dismissible">
                    <p><?php
                        printf(
                            /* translators: 1: categories, 2: tags */
                            esc_html__( 'Rebuild complete: %1$d categories and %2$d tags processed.', 'tupate-categories' ),
                            (int) ( $_GET['cats'] ?? 0 ),
                            (int) ( $_GET['tags'] ?? 0 )
                        );
                    ?></p>
                </div>
            <?php endif; ?>

            <!-- ── Stats bar ───────────────────────────────────────────── -->
            <div class="tupate-stats-bar">
                <?php self::stat_box(
                    __( 'Top-Level Categories', 'tupate-categories' ),
                    $stats['top_level'],
                    $stats['expected_top'],
                    'dashicons-category'
                ); ?>
                <?php self::stat_box(
                    __( 'Grade / Form Sub-Categories', 'tupate-categories' ),
                    $stats['grade_level'],
                    $stats['expected_grades'],
                    'dashicons-networking'
                ); ?>
                <?php self::stat_box(
                    __( 'Subject Tags', 'tupate-categories' ),
                    $stats['subject_tags'],
                    $stats['expected_tags'],
                    'dashicons-tag'
                ); ?>
                <div class="tupate-stat-box tupate-stat-health <?php echo $healthy ? 'tupate-ok' : 'tupate-warn'; ?>">
                    <span class="dashicons <?php echo $healthy ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
                    <strong><?php echo $healthy
                        ? esc_html__( 'Structure OK', 'tupate-categories' )
                        : esc_html__( 'Incomplete', 'tupate-categories' );
                    ?></strong>
                </div>
            </div>

            <?php if ( ! empty( $stats['missing'] ) ) : ?>
                <div class="notice notice-warning">
                    <p><strong><?php esc_html_e( 'Missing items:', 'tupate-categories' ); ?></strong></p>
                    <ul style="margin:.4em 0 0 1.2em;list-style:disc;">
                        <?php foreach ( $stats['missing'] as $m ) : ?>
                            <li><?php echo esc_html( $m ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- ── Actions ──────────────────────────────────────────────── -->
            <div class="tupate-actions">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                    <input type="hidden" name="action" value="<?php echo esc_attr( self::REBUILD_KEY ); ?>">
                    <?php wp_nonce_field( self::REBUILD_KEY ); ?>
                    <button type="submit" class="button button-primary">
                        <span class="dashicons dashicons-update" style="margin-top:3px;"></span>
                        <?php esc_html_e( 'Rebuild / Repair Categories', 'tupate-categories' ); ?>
                    </button>
                </form>

                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:8px;">
                    <input type="hidden" name="action" value="<?php echo esc_attr( self::EXPORT_KEY ); ?>">
                    <?php wp_nonce_field( self::EXPORT_KEY ); ?>
                    <button type="submit" class="button">
                        <span class="dashicons dashicons-download" style="margin-top:3px;"></span>
                        <?php esc_html_e( 'Export as JSON', 'tupate-categories' ); ?>
                    </button>
                </form>

                <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ); ?>"
                   class="button" style="margin-left:8px;">
                    <?php esc_html_e( 'Edit in WooCommerce', 'tupate-categories' ); ?>
                </a>
            </div>

            <!-- ── Category tree ────────────────────────────────────────── -->
            <h2><?php esc_html_e( 'Category Tree', 'tupate-categories' ); ?></h2>

            <?php if ( empty( $tree ) ) : ?>
                <p class="description"><?php esc_html_e( 'No categories found. Click "Rebuild" to create them.', 'tupate-categories' ); ?></p>
            <?php else : ?>
                <div class="tupate-tree">
                    <?php foreach ( $tree as $node ) : ?>
                        <div class="tupate-tree-parent">
                            <div class="tupate-tree-parent-label">
                                <span class="dashicons dashicons-category"></span>
                                <a href="<?php echo esc_url( admin_url( 'edit-tags.php?action=edit&taxonomy=product_cat&post_type=product&tag_ID=' . $node['term']->term_id ) ); ?>">
                                    <?php echo esc_html( $node['term']->name ); ?>
                                </a>
                                <span class="tupate-count">
                                    <?php printf(
                                        /* translators: product count */
                                        esc_html( _n( '%d product', '%d products', $node['product_count'], 'tupate-categories' ) ),
                                        (int) $node['product_count']
                                    ); ?>
                                </span>
                            </div>
                            <?php if ( ! empty( $node['children'] ) ) : ?>
                                <ul class="tupate-tree-children">
                                    <?php foreach ( $node['children'] as $child ) : ?>
                                        <li>
                                            <span class="dashicons dashicons-arrow-right-alt2"></span>
                                            <a href="<?php echo esc_url( admin_url( 'edit-tags.php?action=edit&taxonomy=product_cat&post_type=product&tag_ID=' . $child->term_id ) ); ?>">
                                                <?php echo esc_html( $child->name ); ?>
                                            </a>
                                            <span class="tupate-count">
                                                (<?php echo (int) $child->count; ?>)
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- ── Subject tags list ────────────────────────────────────── -->
            <h2><?php esc_html_e( 'Subject Tags', 'tupate-categories' ); ?></h2>
            <?php
            $tag_slugs = array_column( Tupate_Categories::get_instance()->get_subject_tags(), 'slug' );
            $live_tags = get_terms( [
                'taxonomy'   => 'product_tag',
                'slug'       => $tag_slugs,
                'hide_empty' => false,
                'orderby'    => 'name',
            ] );
            ?>
            <?php if ( is_wp_error( $live_tags ) || empty( $live_tags ) ) : ?>
                <p class="description"><?php esc_html_e( 'No subject tags found. Click "Rebuild" to create them.', 'tupate-categories' ); ?></p>
            <?php else : ?>
                <div class="tupate-tag-cloud">
                    <?php foreach ( $live_tags as $tag ) : ?>
                        <a class="tupate-tag" href="<?php echo esc_url( admin_url( 'edit-tags.php?action=edit&taxonomy=product_tag&post_type=product&tag_ID=' . $tag->term_id ) ); ?>">
                            <?php echo esc_html( $tag->name ); ?>
                            <span>(<?php echo (int) $tag->count; ?>)</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div><!-- .tupate-cat-wrap -->
        <?php
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private static function stat_box( string $label, int $actual, int $expected, string $icon ): void {
        $ok = $actual >= $expected;
        ?>
        <div class="tupate-stat-box <?php echo $ok ? 'tupate-ok' : 'tupate-warn'; ?>">
            <span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
            <strong><?php echo (int) $actual; ?> / <?php echo (int) $expected; ?></strong>
            <span class="tupate-stat-label"><?php echo esc_html( $label ); ?></span>
        </div>
        <?php
    }

    public static function enqueue_styles( string $hook ): void {
        if ( ! str_contains( $hook, self::MENU_SLUG ) && $hook !== 'toplevel_page_tupate' ) {
            return;
        }
        ?>
        <style>
            .tupate-cat-wrap { max-width: 1200px; }
            .tupate-stats-bar { display:flex; gap:12px; flex-wrap:wrap; margin:16px 0 20px; }
            .tupate-stat-box {
                display:flex; flex-direction:column; align-items:center; justify-content:center;
                padding:16px 24px; border-radius:6px; min-width:160px; text-align:center;
                border:1px solid #ddd; background:#fff;
            }
            .tupate-stat-box .dashicons { font-size:28px; width:28px; height:28px; margin-bottom:6px; color:#555; }
            .tupate-stat-box strong { font-size:1.5em; }
            .tupate-stat-label { font-size:.8em; color:#666; margin-top:4px; }
            .tupate-ok  { border-color:#46b450; }
            .tupate-ok  .dashicons { color:#46b450; }
            .tupate-warn { border-color:#ffb900; }
            .tupate-warn .dashicons { color:#ffb900; }
            .tupate-stat-health strong { margin-top:6px; }

            .tupate-actions { margin:0 0 20px; display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
            .tupate-actions .button .dashicons { vertical-align:middle; margin-right:4px; }

            .tupate-tree { margin-bottom:30px; }
            .tupate-tree-parent {
                background:#fff; border:1px solid #e0e0e0; border-radius:6px;
                margin-bottom:10px; overflow:hidden;
            }
            .tupate-tree-parent-label {
                display:flex; align-items:center; gap:8px;
                padding:10px 14px; background:#f8f8f8; border-bottom:1px solid #e0e0e0;
                font-weight:600;
            }
            .tupate-tree-parent-label .dashicons { color:#0073aa; }
            .tupate-tree-children {
                margin:0; padding:8px 14px 8px 36px; list-style:none;
                display:flex; flex-wrap:wrap; gap:6px 16px;
            }
            .tupate-tree-children li { display:flex; align-items:center; gap:4px; font-size:.9em; }
            .tupate-tree-children .dashicons { font-size:14px; width:14px; height:14px; color:#999; }
            .tupate-count { color:#888; font-size:.85em; font-weight:normal; margin-left:4px; }

            .tupate-tag-cloud { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:30px; }
            .tupate-tag {
                display:inline-block; padding:4px 10px; border-radius:20px;
                background:#e8f4fd; color:#0073aa; text-decoration:none;
                font-size:.85em; border:1px solid #c4e0f7;
            }
            .tupate-tag:hover { background:#0073aa; color:#fff; border-color:#0073aa; }
            .tupate-tag span { color:#888; margin-left:4px; }
            .tupate-tag:hover span { color:#cde; }
        </style>
        <?php
    }
}

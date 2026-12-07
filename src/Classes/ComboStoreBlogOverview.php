<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * The Blog overview (dashboard /dashboard/blog-overview): posts published,
 * the pipeline (drafts, pending review, scheduled), comments and the
 * moderation queue, categories, tags, authors, most-commented posts and
 * content gaps (no featured image, no category, no excerpt, stale drafts).
 *
 * - Posts are WP posts of type "post"; categories / tags are the WP
 *   "category" / "post_tag" taxonomies.
 * - Comments are comment_type "comment" (or empty). Order notes are comments
 *   too, on order ids that can match a post id, so they are left out by type.
 * - Dates are the site-local post_date / comment_date.
 *
 * POST with a Bearer JWT, administrators only - the dashboard's Blogs group is theirs.
 */
class ComboStoreBlogOverview
{
    /* A draft untouched this long counts as stale. */
    const STALE_DRAFT_DAYS = 30;

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        register_rest_route('combo-store/v2', '/get_blog_stats', array(
            'methods'  => 'POST',
            'callback' => array($this, 'get_blog_stats'),
            'permission_callback' => '__return_true',
        ));
    }

    private function auth($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }

        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user    = $user_id ? get_user_by('id', $user_id) : null;

        if (!$user || !in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only administrators can view the blog overview', array('status' => 403));
        }
        return $user;
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }

    /**
     * Body: from_date, to_date (yyyy-mm-dd; both empty = all time),
     * author (user id, empty = everyone), category (category term id, empty = any).
     */
    public function get_blog_stats($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        global $wpdb;
        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];

        $P  = $wpdb->posts;
        $PM = $wpdb->postmeta;
        $C  = $wpdb->comments;
        $TR = $wpdb->term_relationships;
        $TT = $wpdb->term_taxonomy;
        $T  = $wpdb->terms;

        $ymd = function ($v) {
            $v = substr(sanitize_text_field((string) $v), 0, 10);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $from_date = $ymd($body['from_date'] ?? '');
        $to_date   = $ymd($body['to_date'] ?? '');
        if ($from_date && $to_date && $from_date > $to_date) [$from_date, $to_date] = [$to_date, $from_date];
        $range = function ($col) use ($from_date, $to_date) {
            $sql = '';
            if ($from_date) $sql .= " AND $col >= '$from_date 00:00:00'";
            if ($to_date)   $sql .= " AND $col <= '$to_date 23:59:59'";
            return $sql;
        };

        $author   = absint($body['author'] ?? 0);
        $category = absint($body['category'] ?? 0);
        if ($category && !term_exists($category, 'category')) $category = 0;

        /* The posts the filters allow: "p" is always the posts alias. */
        $where = "p.post_type = 'post'";
        if ($author) $where .= " AND p.post_author = $author";
        if ($category) {
            $where .= " AND p.ID IN (SELECT tr.object_id FROM $TR tr JOIN $TT tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                                     WHERE tt.taxonomy = 'category' AND tt.term_id = $category)";
        }
        $published = "$where AND p.post_status = 'publish'";
        $comment_ok = "c.comment_type IN ('comment', '')";

        /* Headline numbers. */
        $published_in_range = (int) $wpdb->get_var("SELECT COUNT(*) FROM $P p WHERE $published" . $range('p.post_date'));
        $published_total    = (int) $wpdb->get_var("SELECT COUNT(*) FROM $P p WHERE $published");

        $status_counts = ['publish' => 0, 'future' => 0, 'draft' => 0, 'pending' => 0, 'private' => 0, 'trash' => 0];
        foreach ($wpdb->get_results("SELECT p.post_status s, COUNT(*) n FROM $P p WHERE $where GROUP BY p.post_status", ARRAY_A) as $r) {
            if (isset($status_counts[$r['s']])) $status_counts[$r['s']] = (int) $r['n'];
        }

        $comments = $wpdb->get_row(
            "SELECT SUM(c.comment_approved = '1') approved, SUM(c.comment_approved = '0') pending, SUM(c.comment_approved = 'spam') spam,
                    COUNT(DISTINCT CASE WHEN c.comment_approved IN ('0','1') THEN COALESCE(NULLIF(c.comment_author_email,''), c.comment_author) END) commenters
             FROM $C c JOIN $P p ON p.ID = c.comment_post_ID
             WHERE $where AND $comment_ok" . $range('c.comment_date'),
            ARRAY_A
        );
        /* The moderation queue right now, whatever the range. */
        $pending_now = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $C c JOIN $P p ON p.ID = c.comment_post_ID WHERE $where AND $comment_ok AND c.comment_approved = '0'"
        );
        $approved_total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $C c JOIN $P p ON p.ID = c.comment_post_ID WHERE $published AND $comment_ok AND c.comment_approved = '1'"
        );

        /* Average length of the posts published in range (at most the latest 500). */
        $words = [];
        foreach ($wpdb->get_col("SELECT p.post_content FROM $P p WHERE $published" . $range('p.post_date') . " ORDER BY p.post_date DESC LIMIT 500") as $content) {
            $text = trim(wp_strip_all_tags(strip_shortcodes((string) $content)));
            $words[] = $text === '' ? 0 : count(preg_split('/\s+/u', $text));
        }
        $avg_words = $words ? (int) round(array_sum($words) / count($words)) : null;

        /* Posts published and comments received per bucket: days, or months over long ranges. */
        $span_start = $from_date ?: substr((string) $wpdb->get_var("SELECT MIN(p.post_date) FROM $P p WHERE $published"), 0, 10);
        $span_end   = $to_date ?: current_time('Y-m-d');
        $series = []; $monthly = false;
        if ($span_start) {
            $days = (int) floor((strtotime($span_end) - strtotime($span_start)) / DAY_IN_SECONDS) + 1;
            $monthly = $days > 92;
            $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';
            $posted = array_column($wpdb->get_results(
                "SELECT DATE_FORMAT(p.post_date, '$fmt') b, COUNT(*) n FROM $P p WHERE $published" . $range('p.post_date') . " GROUP BY b", ARRAY_A
            ), 'n', 'b');
            $commented = array_column($wpdb->get_results(
                "SELECT DATE_FORMAT(c.comment_date, '$fmt') b, COUNT(*) n FROM $C c JOIN $P p ON p.ID = c.comment_post_ID
                 WHERE $where AND $comment_ok AND c.comment_approved IN ('0','1')" . $range('c.comment_date') . " GROUP BY b", ARRAY_A
            ), 'n', 'b');
            $cursor = strtotime($monthly ? substr($span_start, 0, 7) . '-01' : $span_start);
            $end = strtotime($span_end);
            for ($i = 0; $cursor <= $end && $i < 400; $i++) {
                $key = $monthly ? date('Y-m', $cursor) : date('Y-m-d', $cursor);
                $series[] = ['date' => $key, 'posts' => (int) ($posted[$key] ?? 0), 'comments' => (int) ($commented[$key] ?? 0)];
                $cursor = strtotime($monthly ? '+1 month' : '+1 day', $cursor);
            }
        }

        /* Published posts per category / tag: in range and in total. */
        $terms = function ($taxonomy, $limit) use ($wpdb, $P, $TR, $TT, $T, $published, $range) {
            $rows = $wpdb->get_results(
                "SELECT t.term_id id, t.name, t.slug, COUNT(*) total, SUM(1=1" . $range('p.post_date') . ") in_range
                 FROM $P p JOIN $TR tr ON tr.object_id = p.ID
                 JOIN $TT tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = '$taxonomy'
                 JOIN $T t ON t.term_id = tt.term_id
                 WHERE $published GROUP BY t.term_id ORDER BY in_range DESC, total DESC LIMIT $limit",
                ARRAY_A
            );
            return array_map(function ($r) {
                return ['id' => (int) $r['id'], 'name' => html_entity_decode($r['name']), 'slug' => $r['slug'], 'total' => (int) $r['total'], 'in_range' => (int) $r['in_range']];
            }, $rows ?: []);
        };
        $by_category = $terms('category', 8);
        $by_tag      = $terms('post_tag', 12);

        $person = function ($id) {
            $u = get_user_by('id', (int) $id);
            if (!$u) return ['id' => (int) $id, 'name' => 'Deleted user', 'avatar' => ''];
            return ['id' => $u->ID, 'name' => $u->display_name ?: $u->user_login, 'avatar' => get_avatar_url($u->ID, ['size' => 64]) ?: ''];
        };

        /* Authors by posts published in range, with the comments those posts got in range. */
        $top_authors = [];
        foreach ($wpdb->get_results(
            "SELECT p.post_author id, COUNT(*) posts, MAX(p.post_date) last_post,
                    (SELECT COUNT(*) FROM $C c JOIN $P p2 ON p2.ID = c.comment_post_ID
                     WHERE p2.post_author = p.post_author AND p2.post_type = 'post' AND p2.post_status = 'publish'
                       AND $comment_ok AND c.comment_approved = '1'" . $range('c.comment_date') . ") comments
             FROM $P p WHERE $published" . $range('p.post_date') . "
             GROUP BY p.post_author ORDER BY posts DESC, comments DESC LIMIT 6", ARRAY_A
        ) as $r) {
            $top_authors[] = array_merge($person($r['id']), [
                'posts' => (int) $r['posts'], 'comments' => (int) $r['comments'], 'last_post' => $r['last_post'],
            ]);
        }

        $post_row = function ($row) use ($person) {
            $id = (int) $row['ID'];
            $thumb = get_the_post_thumbnail_url($id, 'thumbnail');
            return [
                'id'       => $id,
                'title'    => html_entity_decode(get_the_title($id)),
                'status'   => $row['post_status'],
                'date'     => $row['post_date'],
                'modified' => $row['post_modified'] ?? '',
                'author'   => $person($row['post_author'])['name'],
                'thumb'    => $thumb ?: '',
                'comments' => isset($row['n']) ? (int) $row['n'] : (int) ($row['comment_count'] ?? 0),
                'link'     => $row['post_status'] === 'publish' ? (string) get_permalink($id) : '',
            ];
        };

        /* Most-discussed posts: approved comments received in range. */
        $most_commented = array_map($post_row, $wpdb->get_results(
            "SELECT p.ID, p.post_status, p.post_date, p.post_author, COUNT(*) n
             FROM $C c JOIN $P p ON p.ID = c.comment_post_ID
             WHERE $published AND $comment_ok AND c.comment_approved = '1'" . $range('c.comment_date') . "
             GROUP BY p.ID ORDER BY n DESC, p.post_date DESC LIMIT 6", ARRAY_A
        ) ?: []);

        /* Approved real comments (comment_count also counts order notes on a matching id). */
        $approved_n = "(SELECT COUNT(*) FROM $C c WHERE c.comment_post_ID = p.ID AND $comment_ok AND c.comment_approved = '1')";

        /* Latest posts in any working status (no trash / auto-drafts), newest edit first. */
        $recent = array_map($post_row, $wpdb->get_results(
            "SELECT p.ID, p.post_status, p.post_date, p.post_modified, p.post_author, $approved_n n FROM $P p
             WHERE $where AND p.post_status IN ('publish','future','draft','pending','private')
             ORDER BY p.post_modified DESC, p.ID DESC LIMIT 8", ARRAY_A
        ) ?: []);

        /* Coming up. */
        $scheduled = array_map($post_row, $wpdb->get_results(
            "SELECT p.ID, p.post_status, p.post_date, p.post_author, $approved_n n FROM $P p
             WHERE $where AND p.post_status = 'future' ORDER BY p.post_date ASC LIMIT 5", ARRAY_A
        ) ?: []);

        /* The moderation queue: newest first. */
        $moderation = [];
        foreach ($wpdb->get_results(
            "SELECT c.comment_ID, c.comment_author, c.comment_author_email, c.comment_content, c.comment_date, p.ID post_id
             FROM $C c JOIN $P p ON p.ID = c.comment_post_ID
             WHERE $where AND $comment_ok AND c.comment_approved = '0'
             ORDER BY c.comment_date DESC LIMIT 5", ARRAY_A
        ) as $r) {
            $moderation[] = [
                'id'      => (int) $r['comment_ID'],
                'author'  => $r['comment_author'] ?: 'Anonymous',
                'excerpt' => wp_trim_words(wp_strip_all_tags($r['comment_content']), 18),
                'date'    => $r['comment_date'],
                'post_id' => (int) $r['post_id'],
                'post_title' => html_entity_decode(get_the_title((int) $r['post_id'])),
            ];
        }

        /* Content gaps among published posts (and drafts gone quiet). */
        $default_cat = (int) get_option('default_category');
        $stale_before = date('Y-m-d H:i:s', current_time('timestamp') - self::STALE_DRAFT_DAYS * DAY_IN_SECONDS);
        $health = [
            'no_image' => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM $P p LEFT JOIN $PM m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id'
                 WHERE $published AND (m.meta_value IS NULL OR m.meta_value = '' OR m.meta_value = '0')"
            ),
            /* Only the default category (usually "Uncategorized"), or none at all. */
            'uncategorized' => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM $P p WHERE $published AND NOT EXISTS (
                    SELECT 1 FROM $TR tr JOIN $TT tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                    WHERE tr.object_id = p.ID AND tt.taxonomy = 'category' AND tt.term_id <> $default_cat)"
            ),
            'no_excerpt' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $P p WHERE $published AND TRIM(p.post_excerpt) = ''"),
            'no_tags' => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM $P p WHERE $published AND NOT EXISTS (
                    SELECT 1 FROM $TR tr JOIN $TT tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                    WHERE tr.object_id = p.ID AND tt.taxonomy = 'post_tag')"
            ),
            'stale_drafts' => (int) $wpdb->get_var(
                $wpdb->prepare("SELECT COUNT(*) FROM $P p WHERE $where AND p.post_status = 'draft' AND p.post_modified < %s", $stale_before)
            ),
            'stale_days' => self::STALE_DRAFT_DAYS,
        ];

        /* Filter options: everyone who wrote a post, and every category. */
        $authors = [];
        foreach ($wpdb->get_col("SELECT DISTINCT post_author FROM $P WHERE post_type = 'post' AND post_status NOT IN ('auto-draft','inherit')") as $id) {
            $authors[] = $person($id);
        }
        usort($authors, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
        $cat_terms = get_terms(['taxonomy' => 'category', 'hide_empty' => false]);
        $categories = is_array($cat_terms) ? array_map(function ($t) {
            return ['id' => (int) $t->term_id, 'name' => html_entity_decode($t->name)];
        }, $cat_terms) : [];

        $last_published = $wpdb->get_var("SELECT MAX(p.post_date) FROM $P p WHERE $published");

        $this->respond([
            'status'      => 'success',
            'from_date'   => $from_date,
            'to_date'     => $to_date,
            'author'      => $author,
            'category'    => $category,
            'published'   => $published_in_range,
            'published_total' => $published_total,
            'last_published'  => $last_published ?: '',
            'status_counts'   => $status_counts,
            'comments'    => [
                'approved'   => (int) ($comments['approved'] ?? 0),
                'pending'    => (int) ($comments['pending'] ?? 0),
                'spam'       => (int) ($comments['spam'] ?? 0),
                'commenters' => (int) ($comments['commenters'] ?? 0),
                'pending_now' => $pending_now,
            ],
            /* Approved comments per published post, all time. */
            'comments_per_post' => $published_total ? round($approved_total / $published_total, 1) : null,
            'avg_words'   => $avg_words,
            'series_unit' => $monthly ? 'month' : 'day',
            'series'      => $series,
            'by_category' => $by_category,
            'by_tag'      => $by_tag,
            'top_authors' => $top_authors,
            'most_commented' => $most_commented,
            'recent'      => $recent,
            'scheduled'   => $scheduled,
            'moderation'  => $moderation,
            'health'      => $health,
            'authors'     => $authors,
            'categories'  => $categories,
        ]);
    }
}

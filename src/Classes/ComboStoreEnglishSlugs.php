<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

/**
 * Blog post URLs in English letters only (a-z, 0-9, hyphens).
 *
 * WordPress keeps a Bangla (or any non-Latin) slug as percent-encoded UTF-8,
 * and builds one from the title when a post is published without a slug, so
 * a Bangla title gave a long, unreadable URL whichever way the post was
 * saved: Automation's create / update steps, the dashboard's post editor
 * (its toSlug drops Bangla, leaving an empty slug for WordPress to fill from
 * the title) or wp-admin.
 *
 * Every save of a blog post (post_type "post") goes through
 * wp_insert_post_data here. A slug that is not English becomes the English
 * letters it has; failing that the title's English letters; failing that
 * "post-{id}". Exception: a post that is already published keeps the slug it
 * already has, so editing an old post never changes its live URL.
 */
class ComboStoreEnglishSlugs
{
    const POST_TYPES = ['post'];

    public function __construct()
    {
        add_filter('wp_insert_post_data', array($this, 'filter_post_data'), 20, 2);
        add_action('wp_insert_post', array($this, 'after_insert'), 20, 3);
    }

    /** Only a-z, 0-9 and hyphens; accents transliterated, anything else dropped. '' when nothing is left. */
    public static function english_slug($value)
    {
        $slug = remove_accents(rawurldecode(sanitize_title((string) $value)));
        $slug = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '', $slug));
        return trim(preg_replace('/-{2,}/', '-', $slug), '-');
    }

    public static function is_english_slug($post_name)
    {
        return (string) $post_name !== '' && (bool) preg_match('/^[a-z0-9-]+$/', (string) $post_name);
    }

    /**
     * Rename a post or product to an English slug. Returns the slug saved
     * (numbered when another one has it), or a WP_Error.
     *
     * Only post_name is written: wp_update_post would also re-filter the
     * content, which outside a signed-in request (WP-Cron) strips embeds.
     * wp_check_for_changed_slugs keeps a published one's old slug in
     * _wp_old_slug, so find_by_old_slug can send old links on.
     */
    public static function rename($post_id, $slug)
    {
        $before = get_post($post_id);
        $slug = self::english_slug($slug);
        if (!$before || $slug === '') return new \WP_Error('bad_slug', 'No post or no English slug.');
        $slug = wp_unique_post_slug($slug, $before->ID, $before->post_status, $before->post_type, (int) $before->post_parent);
        if ($slug === $before->post_name) return $slug;

        global $wpdb;
        if ($wpdb->update($wpdb->posts, ['post_name' => $slug], ['ID' => $before->ID]) === false) {
            return new \WP_Error('db_error', 'Could not save the slug.');
        }
        clean_post_cache($before->ID);
        wp_check_for_changed_slugs($before->ID, get_post($before->ID), $before);
        return $slug;
    }

    /** The published post or product that used to have this slug, or null. */
    public static function find_by_old_slug($slug, $post_type)
    {
        $slug = sanitize_title_for_query(wp_basename((string) $slug));
        if ($slug === '') return null;
        $found = get_posts([
            'post_type'   => $post_type,
            'post_status' => 'publish',
            'numberposts' => 1,
            'meta_key'    => '_wp_old_slug',
            'meta_value'  => $slug,
        ]);
        return $found[0] ?? null;
    }

    public function filter_post_data($data, $postarr)
    {
        if (!in_array($data['post_type'] ?? '', self::POST_TYPES, true)) return $data;
        $name = (string) ($data['post_name'] ?? '');
        /* Empty (a draft): WordPress fills it on publish, which comes back through here. */
        if ($name === '' || self::is_english_slug($name)) return $data;

        $id = (int) ($postarr['ID'] ?? 0);
        if ($id) {
            $old = get_post($id);
            /* A live post keeps its URL. */
            if ($old && $old->post_status === 'publish' && $old->post_name === $name) return $data;
        }

        $slug = self::english_slug($name);
        if (strlen($slug) < 3) $slug = self::english_slug($data['post_title'] ?? '');
        if (strlen($slug) < 3) {
            if (!$id) {
                /* No id yet: after_insert names it post-{id}. */
                $data['post_name'] = '';
                return $data;
            }
            $slug = $data['post_type'] . '-' . $id;
        }

        $status = (string) ($data['post_status'] ?? 'draft');
        $data['post_name'] = in_array($status, ['draft', 'pending', 'auto-draft'], true)
            ? $slug
            : wp_unique_post_slug($slug, $id, $status, $data['post_type'], (int) ($data['post_parent'] ?? 0));
        return $data;
    }

    /** A new published post still without an English slug: post-{id}. */
    public function after_insert($post_id, $post, $update)
    {
        if (!$post || !in_array($post->post_type, self::POST_TYPES, true)) return;
        if (in_array($post->post_status, ['draft', 'pending', 'auto-draft', 'inherit', 'trash'], true)) return;
        /* New posts only: an update was already handled by filter_post_data (which knew the id),
           and an old live post keeping its slug must be left alone. On a new post WordPress
           fills an emptied slug from the title after inserting, past the filter. */
        if ($update || self::is_english_slug($post->post_name)) return;

        $slug = wp_unique_post_slug($post->post_type . '-' . $post_id, $post_id, $post->post_status, $post->post_type, (int) $post->post_parent);
        global $wpdb;
        /* Direct write: wp_update_post would run every save hook again. */
        $wpdb->update($wpdb->posts, ['post_name' => $slug], ['ID' => $post_id]);
        clean_post_cache($post_id);
    }
}

<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit;

/**
 * Updates this plugin from the latest GitHub release of a repo.
 *
 * The GitHub zipball extracts to "owner-repo-<sha>/". The folder is renamed to
 * the installed plugin's folder in upgrader_source_selection, before WordPress
 * copies it, and only when the upgrade is for this plugin, so other plugin and
 * theme updates are never touched.
 *
 * If a release has a .zip asset attached (e.g. a build that includes vendor/),
 * that asset is installed instead of the source zipball.
 */
class GithubPluginUpdater
{
    private $file;
    private $plugin_slug;   // e.g. combostore-server/combo-store-server.php
    private $plugin_dir;    // e.g. combostore-server
    private $version;
    private $github_repo;
    private $github_api_url;
    private $access_token;
    private $cache_key;
    private $cache_ttl = 6 * HOUR_IN_SECONDS;

    public function __construct($file, $github_repo, $version, $access_token = '')
    {
        $this->file = $file;
        $this->plugin_slug = plugin_basename($file);
        $this->plugin_dir = dirname($this->plugin_slug);
        $this->version = $version;
        $this->github_repo = $github_repo;
        $this->github_api_url = "https://api.github.com/repos/{$github_repo}/releases/latest";
        $this->access_token = $access_token;
        $this->cache_key = 'gh_updater_' . md5($github_repo);

        add_filter('pre_set_site_transient_update_plugins', [$this, 'check_update']);
        add_filter('plugins_api', [$this, 'plugin_info'], 10, 3);
        add_filter('upgrader_source_selection', [$this, 'fix_source_folder'], 10, 4);
        add_filter('http_request_args', [$this, 'auth_download'], 10, 2);
        add_action('upgrader_process_complete', [$this, 'after_update'], 10, 2);
    }

    /**
     * Add the update to the plugins update transient.
     */
    public function check_update($transient)
    {
        if (empty($transient->checked)) return $transient;

        $remote = $this->get_remote_release();
        if (!$remote || empty($remote->tag_name)) return $transient;

        $remote_version = ltrim($remote->tag_name, 'vV');
        $item = (object) [
            'id'          => $this->plugin_slug,
            'slug'        => $this->plugin_dir,
            'plugin'      => $this->plugin_slug,
            'new_version' => $remote_version,
            'url'         => $remote->html_url,
            'package'     => $this->package_url($remote),
        ];

        if (version_compare($this->version, $remote_version, '<')) {
            $transient->response[$this->plugin_slug] = $item;
        } else {
            unset($transient->response[$this->plugin_slug]);
            $transient->no_update[$this->plugin_slug] = $item;
        }

        return $transient;
    }

    /**
     * "View details" popup.
     */
    public function plugin_info($res, $action, $args)
    {
        if ($action !== 'plugin_information') return $res;
        if (empty($args->slug) || $args->slug !== $this->plugin_dir) return $res;

        $remote = $this->get_remote_release();
        if (!$remote || empty($remote->tag_name)) return $res;

        $info = new \stdClass();
        $info->name = 'Combo Store - Server';
        $info->slug = $this->plugin_dir;
        $info->version = ltrim($remote->tag_name, 'vV');
        $info->author = '<a href="https://github.com/' . esc_attr(explode('/', $this->github_repo)[0]) . '">PickPlugins</a>';
        $info->homepage = $remote->html_url;
        $info->download_link = $this->package_url($remote);
        $info->last_updated = isset($remote->published_at) ? $remote->published_at : '';
        $info->sections = [
            'changelog' => !empty($remote->body) ? wpautop(esc_html($remote->body)) : 'No description provided.',
        ];

        return $info;
    }

    /**
     * Rename the extracted folder (owner-repo-<sha>) to the plugin's folder
     * before WordPress moves it into wp-content/plugins.
     */
    public function fix_source_folder($source, $remote_source, $upgrader, $hook_extra = [])
    {
        global $wp_filesystem;

        if (is_wp_error($source) || !$wp_filesystem) return $source;

        $main_file = trailingslashit($source) . basename($this->file);

        // Only for this plugin. Updates set hook_extra['plugin']; a manual
        // "upload zip" install has none, so detect it by the main plugin file.
        $is_this_plugin = (isset($hook_extra['plugin']) && $hook_extra['plugin'] === $this->plugin_slug)
            || (empty($hook_extra['plugin']) && empty($hook_extra['theme']) && $wp_filesystem->exists($main_file));
        if (!$is_this_plugin) return $source;

        $wanted = trailingslashit($remote_source) . $this->plugin_dir . '/';
        if (untrailingslashit($source) === untrailingslashit($wanted)) return $source;

        if (!$wp_filesystem->exists($main_file)) {
            return new \WP_Error('cstore_bad_package', 'The downloaded package does not contain ' . basename($this->file) . '.');
        }

        if (!$wp_filesystem->move(untrailingslashit($source), untrailingslashit($wanted), true)) {
            return new \WP_Error('cstore_rename_failed', 'Could not rename the update folder to ' . $this->plugin_dir . '.');
        }

        return $wanted;
    }

    /**
     * Send the token when downloading a private repo's package.
     */
    public function auth_download($args, $url)
    {
        if (empty($this->access_token)) return $args;
        if (strpos($url, 'github.com/repos/' . $this->github_repo . '/') === false
            && strpos($url, 'github.com/' . $this->github_repo . '/') === false) return $args;

        if (!isset($args['headers']) || !is_array($args['headers'])) $args['headers'] = [];
        $args['headers']['Authorization'] = 'token ' . $this->access_token;
        return $args;
    }

    /**
     * Forget the cached release after this plugin is updated.
     */
    public function after_update($upgrader, $options)
    {
        if (empty($options['type']) || $options['type'] !== 'plugin') return;
        $plugins = isset($options['plugins']) ? (array) $options['plugins'] : (isset($options['plugin']) ? [$options['plugin']] : []);
        if (in_array($this->plugin_slug, $plugins, true)) {
            delete_transient($this->cache_key);
        }
    }

    /**
     * Prefer a .zip asset attached to the release, else the source zipball.
     */
    private function package_url($remote)
    {
        if (!empty($remote->assets) && is_array($remote->assets)) {
            foreach ($remote->assets as $asset) {
                if (!empty($asset->name) && substr(strtolower($asset->name), -4) === '.zip' && !empty($asset->browser_download_url)) {
                    return $asset->browser_download_url;
                }
            }
        }
        return $remote->zipball_url;
    }

    /**
     * Latest GitHub release, cached; failures are cached for an hour.
     */
    private function get_remote_release()
    {
        $cached = get_transient($this->cache_key);
        if ($cached !== false) {
            return is_object($cached) ? $cached : null;
        }

        $headers = [
            'Accept' => 'application/vnd.github.v3+json',
            'User-Agent' => 'WordPress',
        ];
        if (!empty($this->access_token)) {
            $headers['Authorization'] = 'token ' . $this->access_token;
        }

        $response = wp_remote_get($this->github_api_url, ['headers' => $headers, 'timeout' => 15]);
        $code = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        $body = $code === 200 ? json_decode(wp_remote_retrieve_body($response)) : null;

        if (!is_object($body) || empty($body->tag_name)) {
            set_transient($this->cache_key, 'error', HOUR_IN_SECONDS);
            return null;
        }

        set_transient($this->cache_key, $body, $this->cache_ttl);
        return $body;
    }
}

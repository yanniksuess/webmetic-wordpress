<?php
/**
 * The core plugin class.
 *
 * This is used to define admin-specific hooks and public-facing site hooks.
 *
 * @since      1.0.0
 * @package    Webmetic
 * @subpackage Webmetic/includes
 */

class Webmetic {

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      array    $actions    The actions registered with WordPress to fire when the plugin loads.
     */
    protected $actions;

    /**
     * Define the core functionality of the plugin.
     *
     * @since    1.0.0
     */
    public function __construct() {
        $this->actions = array();
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies() {
        // Load admin class
        require_once WEBMETIC_PLUGIN_DIR . 'includes/class-webmetic-admin.php';
    }

    /**
     * Register all of the hooks related to the admin area functionality.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks() {
        $plugin_admin = new Webmetic_Admin();

        $this->add_action( 'admin_menu', $plugin_admin, 'add_admin_menu' );
        $this->add_action( 'admin_init', $plugin_admin, 'register_settings' );
        
        // Add settings link to plugin page
        $plugin_basename = plugin_basename( WEBMETIC_PLUGIN_DIR . 'webmetic.php' );
        add_filter( 'plugin_action_links_' . $plugin_basename, array( $plugin_admin, 'add_settings_link' ) );
    }

    /**
     * Register all of the hooks related to the public-facing functionality.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_public_hooks() {
        // Get script placement option
        $placement = get_option( 'webmetic_script_placement', 'footer' );
        $hook = ( $placement === 'header' ) ? 'wp_head' : 'wp_footer';

        $this->add_action( $hook, $this, 'add_tracking_script' );

        // Exclude Webmetic script from caching/optimization plugins.
        // These filters are no-ops when the respective plugin is not installed.
        $this->register_cache_plugin_exclusions();
    }

    /**
     * Register exclusion filters for popular caching and optimization plugins.
     *
     * Caching plugins can strip the query-string account ID from the script URL
     * or otherwise mangle the tag, breaking tracking. These filters tell each
     * plugin to leave the Webmetic script alone.
     *
     * @since    1.0.3
     * @access   private
     */
    private function register_cache_plugin_exclusions() {
        // WP Rocket
        add_filter( 'rocket_exclude_js', array( $this, 'exclude_js_array' ) );
        add_filter( 'rocket_delay_js_exclusions', array( $this, 'exclude_js_array' ) );
        add_filter( 'rocket_exclude_defer_js', array( $this, 'exclude_js_array' ) );
        add_filter( 'rocket_minify_excluded_external_js', array( $this, 'exclude_js_array' ) );

        // LiteSpeed Cache
        add_filter( 'litespeed_optimize_js_excludes', array( $this, 'exclude_js_array' ) );
        add_filter( 'litespeed_optm_js_defer_exc', array( $this, 'exclude_js_array' ) );
        add_filter( 'litespeed_optm_gm_js_exc', array( $this, 'exclude_js_array' ) );

        // Perfmatters
        add_filter( 'perfmatters_delay_js_exclusions', array( $this, 'exclude_js_array' ) );
        add_filter( 'perfmatters_defer_js_exclusions', array( $this, 'exclude_js_array' ) );
        add_filter( 'perfmatters_minify_js_exclusions', array( $this, 'exclude_js_array' ) );

        // SG Optimizer (SiteGround)
        add_filter( 'sgo_javascript_combine_excluded_external_paths', array( $this, 'exclude_js_array' ) );

        // FlyingPress
        add_filter( 'flying_press_exclude_from_minify:js', array( $this, 'exclude_js_array' ) );

        // Autoptimize (comma-separated string, not array)
        add_filter( 'autoptimize_filter_js_exclude', array( $this, 'exclude_js_autoptimize' ) );

        // W3 Total Cache (per-tag filter)
        add_filter( 'w3tc_minify_js_do_tag_minification', array( $this, 'exclude_js_w3tc' ), 10, 3 );

        // Swift Performance
        add_filter( 'swift_performance_script_src', array( $this, 'exclude_js_swift' ) );
    }

    /**
     * Exclude Webmetic script by appending to an array of exclusion patterns.
     *
     * Works for: WP Rocket, LiteSpeed Cache, Perfmatters, SG Optimizer, FlyingPress.
     *
     * @since    1.0.3
     * @param    array $exclusions Existing exclusion patterns.
     * @return   array             Modified exclusion patterns.
     */
    public function exclude_js_array( $exclusions ) {
        $exclusions[] = 't.webmetic.de/iav.js';
        return $exclusions;
    }

    /**
     * Exclude Webmetic script from Autoptimize (comma-separated string).
     *
     * @since    1.0.3
     * @param    string $exclude Existing comma-separated exclusion string.
     * @return   string          Modified exclusion string.
     */
    public function exclude_js_autoptimize( $exclude ) {
        return $exclude . ', t.webmetic.de/iav.js';
    }

    /**
     * Exclude Webmetic script from W3 Total Cache minification.
     *
     * @since    1.0.3
     * @param    bool   $do_minify Whether to minify this tag.
     * @param    string $tag       The full script HTML tag.
     * @param    string $file      The script URL.
     * @return   bool              False to skip minification for Webmetic.
     */
    public function exclude_js_w3tc( $do_minify, $tag, $file ) {
        if ( strpos( $file, 't.webmetic.de/iav.js' ) !== false ) {
            return false;
        }
        return $do_minify;
    }

    /**
     * Exclude Webmetic script from Swift Performance JS merging.
     *
     * @since    1.0.3
     * @param    string $src The script source URL.
     * @return   string|false False to exclude, or the original URL.
     */
    public function exclude_js_swift( $src ) {
        if ( strpos( $src, 't.webmetic.de/iav.js' ) !== false ) {
            return false;
        }
        return $src;
    }

    /**
     * Add tracking script to the frontend.
     *
     * @since    1.0.0
     */
    public function add_tracking_script() {
        // Don't add script in admin area
        if ( is_admin() ) {
            return;
        }

        // Get account ID from options
        $account_id = get_option( 'webmetic_account_id', '' );

        // Only add script if account ID is set
        if ( ! empty( $account_id ) ) {
            $account_id        = sanitize_text_field( $account_id );
            $session_recording = ( '1' === get_option( 'webmetic_session_recording', '0' ) );
            $account_id_js     = wp_json_encode( $account_id );

            // Output IIFE bootstrap loader.
            // Sets account ID on the `webmetic` namespace before loading the SDK,
            // preventing the document.currentScript overwrite bug.
            // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- static JS, only dynamic value is $account_id_js (JSON-encoded)
            echo '<script>' . "\n";
            echo '(function(w,e,b,m,E,t,i,c){' . "\n";
            echo '  if(!w[E]){' . "\n";
            echo '    w[E]=function(){(w[E].q=w[E].q||[]).push(arguments)};' . "\n";
            if ( $session_recording ) {
                echo '    w[E].aid=t; w[E].sr=true; w[E].q=[];' . "\n";
            } else {
                echo '    w[E].aid=t; w[E].q=[];' . "\n";
            }
            echo '    c=e.createElement(b); i=e.getElementsByTagName(b)[0];' . "\n";
            echo '    c.async=1; c.src=m;' . "\n";
            echo '    i.parentNode.insertBefore(c,i);' . "\n";
            echo '  }' . "\n";
            echo '}(window,document,\'script\',\'https://t.webmetic.de/iav.js\',\'webmetic\',' . $account_id_js . '));' . "\n";
            // phpcs:enable
            echo '</script>' . "\n";
        }
    }


    /**
     * Add an action to the collection to be registered with WordPress.
     *
     * @since    1.0.0
     * @param    string               $hook             The name of the WordPress action that is being registered.
     * @param    object               $component        A reference to the instance of the object on which the action is defined.
     * @param    string               $callback         The name of the function definition on the $component.
     * @param    int                  $priority         Optional. The priority at which the function should be fired. Default is 10.
     * @param    int                  $accepted_args    Optional. The number of arguments that should be passed to the $callback. Default is 1.
     */
    protected function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->actions[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args
        );
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run() {
        foreach ( $this->actions as $hook ) {
            add_action( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
        }
    }
}
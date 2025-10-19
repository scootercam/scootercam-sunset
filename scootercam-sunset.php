<?php
/**
 * Plugin Name: Scootercam Sunset Predictor
 * Plugin URI: https://scootercam.com
 * Description: Predicts sunset beauty scores using home and horizon weather conditions. Perfect for lakeside or coastal locations.
 * Version: 1.0.0
 * Author: Scootercam
 * Author URI: https://scootercam.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SCOOTERCAM_SUNSET_VERSION', '1.0.0');
define('SCOOTERCAM_SUNSET_PATH', plugin_dir_path(__FILE__));
define('SCOOTERCAM_SUNSET_URL', plugin_dir_url(__FILE__));

// Include the predictor class
require_once SCOOTERCAM_SUNSET_PATH . 'includes/class-sunset-predictor.php';

class Scootercam_Sunset_Plugin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
        
        // Register shortcodes
        add_shortcode('sunset-score', array($this, 'sunset_score_shortcode'));
        add_shortcode('sunset-description', array($this, 'sunset_description_shortcode'));
        add_shortcode('sunset-time', array($this, 'sunset_time_shortcode'));
        add_shortcode('sunset-full', array($this, 'sunset_full_shortcode'));
    }
    
    /**
     * Enqueue plugin styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'scootercam-sunset',
            SCOOTERCAM_SUNSET_URL . 'css/sunset-styles.css',
            array(),
            SCOOTERCAM_SUNSET_VERSION
        );
        
        // Font Awesome for icons
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css',
            array(),
            '4.7.0'
        );
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            'Sunset Predictor Settings',
            'Sunset Predictor',
            'manage_options',
            'scootercam-sunset',
            array($this, 'render_admin_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // API Settings
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_api_key');
        
        // Home Location
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_home_name');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_home_lat');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_home_lon');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_home_timezone');
        
        // Horizon Location
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_horizon_name');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_horizon_lat');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_horizon_lon');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_horizon_timezone');
        
        // Scoring Weights
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_clouds');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_visibility');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_humidity');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_wind');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_weather');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_temp');
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_weight_horizon');
        
        // Horizon Settings
        register_setting('scootercam_sunset_settings', 'scootercam_sunset_enable_horizon');
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle cache clear
        if (isset($_POST['clear_cache']) && check_admin_referer('sunset_clear_cache')) {
            $this->clear_cache();
            echo '<div class="notice notice-success"><p>Cache cleared successfully!</p></div>';
        }
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('scootercam_sunset_settings');
                do_settings_sections('scootercam_sunset_settings');
                ?>
                
                <h2>API Settings</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="api_key">OpenWeatherMap API Key</label>
                        </th>
                        <td>
                            <input type="text" id="api_key" name="scootercam_sunset_api_key" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_api_key')); ?>" 
                                   class="regular-text" />
                            <p class="description">Get your free API key at <a href="https://openweathermap.org/api" target="_blank">openweathermap.org</a></p>
                        </td>
                    </tr>
                </table>
                
                <h2>Home Location (Viewing Location)</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="home_name">Location Name</label></th>
                        <td>
                            <input type="text" id="home_name" name="scootercam_sunset_home_name" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_home_name', 'South Haven, MI')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="home_lat">Latitude</label></th>
                        <td>
                            <input type="text" id="home_lat" name="scootercam_sunset_home_lat" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_home_lat', '42.4072')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="home_lon">Longitude</label></th>
                        <td>
                            <input type="text" id="home_lon" name="scootercam_sunset_home_lon" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_home_lon', '-86.2784')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="home_timezone">Timezone</label></th>
                        <td>
                            <select id="home_timezone" name="scootercam_sunset_home_timezone">
                                <?php
                                $timezones = array(
                                    'America/New_York' => 'Eastern',
                                    'America/Chicago' => 'Central',
                                    'America/Denver' => 'Mountain',
                                    'America/Los_Angeles' => 'Pacific',
                                    'America/Anchorage' => 'Alaska',
                                    'Pacific/Honolulu' => 'Hawaii'
                                );
                                $selected_tz = get_option('scootercam_sunset_home_timezone', 'America/Detroit');
                                foreach ($timezones as $value => $label) {
                                    $selected = ($selected_tz === $value) ? 'selected' : '';
                                    echo "<option value=\"$value\" $selected>$label</option>";
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                </table>
                
                <h2>Horizon Location (Across the Water)</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="enable_horizon">Enable Horizon Analysis</label></th>
                        <td>
                            <input type="checkbox" id="enable_horizon" name="scootercam_sunset_enable_horizon" value="1" 
                                   <?php checked(get_option('scootercam_sunset_enable_horizon', '1'), '1'); ?> />
                            <p class="description">Compare weather conditions at horizon location for enhanced predictions</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="horizon_name">Location Name</label></th>
                        <td>
                            <input type="text" id="horizon_name" name="scootercam_sunset_horizon_name" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_horizon_name', 'Kenosha, WI')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="horizon_lat">Latitude</label></th>
                        <td>
                            <input type="text" id="horizon_lat" name="scootercam_sunset_horizon_lat" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_horizon_lat', '42.5847')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="horizon_lon">Longitude</label></th>
                        <td>
                            <input type="text" id="horizon_lon" name="scootercam_sunset_horizon_lon" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_horizon_lon', '-87.8212')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="horizon_timezone">Timezone</label></th>
                        <td>
                            <select id="horizon_timezone" name="scootercam_sunset_horizon_timezone">
                                <?php
                                $selected_hz_tz = get_option('scootercam_sunset_horizon_timezone', 'America/Chicago');
                                foreach ($timezones as $value => $label) {
                                    $selected = ($selected_hz_tz === $value) ? 'selected' : '';
                                    echo "<option value=\"$value\" $selected>$label</option>";
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                </table>
                
                <h2>Scoring Weights</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="weight_clouds">Cloud Coverage</label></th>
                        <td>
                            <input type="number" id="weight_clouds" name="scootercam_sunset_weight_clouds" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_clouds', '40')); ?>" 
                                   min="0" max="50" /> points
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="weight_visibility">Visibility</label></th>
                        <td>
                            <input type="number" id="weight_visibility" name="scootercam_sunset_weight_visibility" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_visibility', '25')); ?>" 
                                   min="0" max="30" /> points
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="weight_humidity">Humidity</label></th>
                        <td>
                            <input type="number" id="weight_humidity" name="scootercam_sunset_weight_humidity" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_humidity', '20')); ?>" 
                                   min="0" max="25" /> points
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="weight_wind">Wind Speed</label></th>
                        <td>
                            <input type="number" id="weight_wind" name="scootercam_sunset_weight_wind" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_wind', '15')); ?>" 
                                   min="0" max="20" /> points
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="weight_weather">Weather Type</label></th>
                        <td>
                            <input type="number" id="weight_weather" name="scootercam_sunset_weight_weather" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_weather', '15')); ?>" 
                                   min="0" max="20" /> points
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="weight_temp">Temperature Bonus</label></th>
                        <td>
                            <input type="number" id="weight_temp" name="scootercam_sunset_weight_temp" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_temp', '5')); ?>" 
                                   min="0" max="10" /> points
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="weight_horizon">Horizon Contrast</label></th>
                        <td>
                            <input type="number" id="weight_horizon" name="scootercam_sunset_weight_horizon" 
                                   value="<?php echo esc_attr(get_option('scootercam_sunset_weight_horizon', '20')); ?>" 
                                   min="0" max="25" /> points
                            <p class="description">Bonus for contrasting conditions at horizon location</p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('Save Settings'); ?>
            </form>
            
            <hr>
            
            <h2>Cache Management</h2>
            <p>Weather data is cached for 30 minutes to reduce API calls.</p>
            <form method="post">
                <?php wp_nonce_field('sunset_clear_cache'); ?>
                <input type="submit" name="clear_cache" class="button" value="Clear Cache Now">
            </form>
            
            <hr>
            
            <h2>Shortcodes</h2>
            <table class="widefat">
                <thead>
                    <tr>
                        <th>Shortcode</th>
                        <th>Description</th>
                        <th>Example Output</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[sunset-score]</code></td>
                        <td>Display just the score and grade</td>
                        <td>85/100 (A-)</td>
                    </tr>
                    <tr>
                        <td><code>[sunset-time]</code></td>
                        <td>Display today's sunset time</td>
                        <td>7:42 PM</td>
                    </tr>
                    <tr>
                        <td><code>[sunset-description]</code></td>
                        <td>Brief description of conditions</td>
                        <td>Tonight's sunset looks excellent with optimal clouds...</td>
                    </tr>
                    <tr>
                        <td><code>[sunset-full]</code></td>
                        <td>Complete forecast page with 3-day outlook</td>
                        <td>(Full styled page)</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Get predictor instance
     */
    private function get_predictor() {
        $api_key = get_option('scootercam_sunset_api_key');
        if (empty($api_key)) {
            return null;
        }
        
        $config = array(
            'api_key' => $api_key,
            'home' => array(
                'name' => get_option('scootercam_sunset_home_name', 'South Haven, MI'),
                'lat' => get_option('scootercam_sunset_home_lat', '42.4072'),
                'lon' => get_option('scootercam_sunset_home_lon', '-86.2784'),
                'timezone' => get_option('scootercam_sunset_home_timezone', 'America/Detroit')
            ),
            'horizon' => array(
                'name' => get_option('scootercam_sunset_horizon_name', 'Kenosha, WI'),
                'lat' => get_option('scootercam_sunset_horizon_lat', '42.5847'),
                'lon' => get_option('scootercam_sunset_horizon_lon', '-87.8212'),
                'timezone' => get_option('scootercam_sunset_horizon_timezone', 'America/Chicago'),
                'enabled' => get_option('scootercam_sunset_enable_horizon', '1') === '1'
            ),
            'weights' => array(
                'clouds' => intval(get_option('scootercam_sunset_weight_clouds', '40')),
                'visibility' => intval(get_option('scootercam_sunset_weight_visibility', '25')),
                'humidity' => intval(get_option('scootercam_sunset_weight_humidity', '20')),
                'wind' => intval(get_option('scootercam_sunset_weight_wind', '15')),
                'weather' => intval(get_option('scootercam_sunset_weight_weather', '15')),
                'temp' => intval(get_option('scootercam_sunset_weight_temp', '5')),
                'horizon' => intval(get_option('scootercam_sunset_weight_horizon', '20'))
            )
        );
        
        return new Scootercam_Sunset_Predictor($config);
    }
    
    /**
     * Clear cache
     */
    private function clear_cache() {
        $upload_dir = wp_upload_dir();
        $cache_file = $upload_dir['basedir'] . '/sunset_cache.json';
        if (file_exists($cache_file)) {
            unlink($cache_file);
        }
    }
    
    /**
     * Shortcode: [sunset-score]
     */
    public function sunset_score_shortcode($atts) {
        $predictor = $this->get_predictor();
        if (!$predictor) {
            return '<span class="sunset-error">API key not configured</span>';
        }
        
        try {
            $forecast = $predictor->getEveningForecast();
            $weather = !empty($forecast) ? $forecast[0] : $predictor->getCurrentWeather('home');
            $prediction = $predictor->calculateSunsetScore($weather);
            
            return '<span class="sunset-score-inline">' . 
                   esc_html($prediction['score']) . '/100 (' . 
                   esc_html($prediction['grade']) . ')</span>';
        } catch (Exception $e) {
            return '<span class="sunset-error">Unable to fetch forecast</span>';
        }
    }
    
    /**
     * Shortcode: [sunset-time]
     */
    public function sunset_time_shortcode($atts) {
        $predictor = $this->get_predictor();
        if (!$predictor) {
            return '<span class="sunset-error">API key not configured</span>';
        }
        
        try {
            return '<span class="sunset-time-inline">' . 
                   esc_html($predictor->getSunsetTimeOnly()) . '</span>';
        } catch (Exception $e) {
            return '<span class="sunset-error">Unknown</span>';
        }
    }
    
    /**
     * Shortcode: [sunset-description]
     */
    public function sunset_description_shortcode($atts) {
        $predictor = $this->get_predictor();
        if (!$predictor) {
            return '<p class="sunset-error">API key not configured. Please configure in Settings → Sunset Predictor.</p>';
        }
        
        try {
            $forecast = $predictor->getEveningForecast();
            $weather = !empty($forecast) ? $forecast[0] : $predictor->getCurrentWeather('home');
            $prediction = $predictor->calculateSunsetScore($weather);
            
            $description = "Tonight's sunset looks ";
            
            if ($prediction['score'] >= 85) {
                $description .= "spectacular";
            } elseif ($prediction['score'] >= 70) {
                $description .= "very good";
            } elseif ($prediction['score'] >= 50) {
                $description .= "decent";
            } else {
                $description .= "modest";
            }
            
            $description .= " with a score of " . $prediction['score'] . "/100 (" . $prediction['grade'] . "). ";
            $description .= "Key factors: " . implode(', ', array_slice($prediction['factors'], 0, 3)) . ".";
            
            return '<p class="sunset-description">' . esc_html($description) . '</p>';
        } catch (Exception $e) {
            return '<p class="sunset-error">Unable to fetch forecast data.</p>';
        }
    }
    
    /**
     * Shortcode: [sunset-full]
     */
    public function sunset_full_shortcode($atts) {
        $predictor = $this->get_predictor();
        if (!$predictor) {
            return '<div class="sunset-card"><p class="sunset-error">API key not configured. Please configure in Settings → Sunset Predictor.</p></div>';
        }
        
        try {
            $forecast = $predictor->getEveningForecast();
            $weather = !empty($forecast) ? $forecast[0] : $predictor->getCurrentWeather('home');
            $prediction = $predictor->calculateSunsetScore($weather);
            $sunsetTime = $predictor->getSunsetTime();
            
            ob_start();
            include SCOOTERCAM_SUNSET_PATH . 'templates/full-forecast.php';
            return ob_get_clean();
        } catch (Exception $e) {
            return '<div class="sunset-card"><p class="sunset-error">Unable to fetch forecast: ' . 
                   esc_html($e->getMessage()) . '</p></div>';
        }
    }
}

// Initialize plugin
add_action('plugins_loaded', array('Scootercam_Sunset_Plugin', 'get_instance'));
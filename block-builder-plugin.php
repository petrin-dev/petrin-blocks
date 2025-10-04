<?php
/**
 * Plugin Name: Petrin Blocks
 * Description: Create your own Gutenberg blocks with a simple interface — no build tools required!
 * Version: 1.0.0
 * Author: petrin.dev
 * Website: https://petrin.dev
 * License: MIT
 * 
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */

if (!defined('ABSPATH')) exit;

class Petrin_Blocks {
    
    private $post_type = 'petrin_block';
    
    public function __construct() {
        add_action('init', [$this, 'register_post_type']);
        add_action('init', [$this, 'register_published_blocks']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post_' . $this->post_type, [$this, 'save_meta_boxes']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('transition_post_status', [$this, 'handle_publish'], 10, 3);
    }
    
    /**
     * Register the Petrin Block post type
     */
    public function register_post_type() {
        register_post_type($this->post_type, [
            'labels' => [
                'name' => 'Petrin Blocks',
                'singular_name' => 'Petrin Block',
                'add_new' => 'Add New Block',
                'add_new_item' => 'Add New Petrin Block',
                'edit_item' => 'Edit Petrin Block',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-block-default',
            'supports' => ['title'],
            'capability_type' => 'post',
            'capabilities' => [
                'edit_post' => 'edit_theme_options',
                'edit_posts' => 'edit_theme_options',
                'edit_others_posts' => 'edit_theme_options',
                'publish_posts' => 'edit_theme_options',
                'read_post' => 'edit_theme_options',
                'read_private_posts' => 'edit_theme_options',
                'delete_post' => 'edit_theme_options',
            ],
        ]);
    }
    
    /**
     * Add meta boxes for code editing
     */
    public function add_meta_boxes() {
        add_meta_box(
            'block_code_php',
            '📝 Block PHP Code (render callback)',
            [$this, 'render_php_meta_box'],
            $this->post_type,
            'normal',
            'high'
        );
        
        add_meta_box(
            'block_code_css',
            '🎨 Block CSS (optional)',
            [$this, 'render_css_meta_box'],
            $this->post_type,
            'normal',
            'default'
        );
        
        add_meta_box(
            'block_code_js',
            '⚡ Block JavaScript (optional)',
            [$this, 'render_js_meta_box'],
            $this->post_type,
            'normal',
            'default'
        );
        
        add_meta_box(
            'block_settings',
            '⚙️ Block Settings',
            [$this, 'render_settings_meta_box'],
            $this->post_type,
            'side',
            'default'
        );
    }
    
    /**
     * Render PHP meta box
     */
    public function render_php_meta_box($post) {
        wp_nonce_field('save_block_meta', 'block_meta_nonce');
        $code = get_post_meta($post->ID, '_block_php', true);
        ?>
        <p><em>Write the PHP code that renders your block. Available variables: $attributes, $content, $block</em></p>
        <textarea name="block_php" id="block_php" rows="15" style="width:100%;font-family:monospace;font-size:13px;"><?php echo esc_textarea($code); ?></textarea>
        <p><strong>Example:</strong></p>
        <pre style="background:#f5f5f5;padding:10px;overflow:auto;">
echo '&lt;h3&gt;' . esc_html($attributes['title'] ?? 'Hello World') . '&lt;/h3&gt;';
echo '&lt;p&gt;' . esc_html($content) . '&lt;/p&gt;';
        </pre>
        <p><em><strong>Note:</strong> Your block is automatically wrapped with a scoped class. No need to add outer divs!</em></p>
        <?php
    }
    
    /**
     * Render CSS meta box
     */
    public function render_css_meta_box($post) {
        $code = get_post_meta($post->ID, '_block_css', true);
        ?>
        <textarea name="block_css" id="block_css" rows="10" style="width:100%;font-family:monospace;font-size:13px;"><?php echo esc_textarea($code); ?></textarea>
        <p><em>Write CSS normally - it will be automatically scoped to only this block!</em></p>
        <p><strong>Example:</strong></p>
        <pre style="background:#f5f5f5;padding:10px;overflow:auto;">
h3 { color: #ff6b6b; }
p { font-size: 18px; }
.my-element { background: #f0f0f0; }
        </pre>
        <p><em><small>Tip: Your CSS is scoped with .pb-{block-slug} so it won't affect other blocks!</small></em></p>
        <?php
    }
    
    /**
     * Render JS meta box
     */
    public function render_js_meta_box($post) {
        $code = get_post_meta($post->ID, '_block_js', true);
        ?>
        <textarea name="block_js" id="block_js" rows="10" style="width:100%;font-family:monospace;font-size:13px;"><?php echo esc_textarea($code); ?></textarea>
        <p><em>Write JavaScript normally - it only runs when your block is on the page!</em></p>
        <p><strong>Example:</strong></p>
        <pre style="background:#f5f5f5;padding:10px;overflow:auto;">
document.querySelector('.my-button').addEventListener('click', function() {
    alert('Button clicked!');
});
        </pre>
        <p><em><small>Tip: Query elements within .pb-{block-slug} to target only your block!</small></em></p>
        <?php
    }
    
    /**
     * Render settings meta box
     */
    public function render_settings_meta_box($post) {
        $category = get_post_meta($post->ID, '_block_category', true) ?: 'common';
        $icon = get_post_meta($post->ID, '_block_icon', true) ?: 'block-default';
        $safety = get_post_meta($post->ID, '_block_safety_check', true) ?: 'yes';
        ?>
        <p>
            <label><strong>Block Category:</strong></label><br>
            <select name="block_category" style="width:100%;">
                <option value="common" <?php selected($category, 'common'); ?>>Common</option>
                <option value="formatting" <?php selected($category, 'formatting'); ?>>Formatting</option>
                <option value="layout" <?php selected($category, 'layout'); ?>>Layout</option>
                <option value="widgets" <?php selected($category, 'widgets'); ?>>Widgets</option>
                <option value="embed" <?php selected($category, 'embed'); ?>>Embed</option>
            </select>
        </p>
        <p>
            <label><strong>Block Icon:</strong></label><br>
            <input type="text" name="block_icon" value="<?php echo esc_attr($icon); ?>" style="width:100%;">
            <small>Use any <a href="https://developer.wordpress.org/resource/dashicons/" target="_blank">Dashicon</a> name</small>
        </p>
        <p>
            <label>
                <input type="checkbox" name="block_safety_check" value="yes" <?php checked($safety, 'yes'); ?>>
                <strong>Enable safety checks</strong>
            </label><br>
            <small>Automatically unpublish if code has syntax errors</small>
        </p>
        <?php
    }
    
    /**
     * Save meta box data
     */
    public function save_meta_boxes($post_id) {
        if (!isset($_POST['block_meta_nonce']) || !wp_verify_nonce($_POST['block_meta_nonce'], 'save_block_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_theme_options')) {
            return;
        }
        
        update_post_meta($post_id, '_block_php', $_POST['block_php'] ?? '');
        update_post_meta($post_id, '_block_css', $_POST['block_css'] ?? '');
        update_post_meta($post_id, '_block_js', $_POST['block_js'] ?? '');
        update_post_meta($post_id, '_block_category', sanitize_text_field($_POST['block_category'] ?? 'common'));
        update_post_meta($post_id, '_block_icon', sanitize_text_field($_POST['block_icon'] ?? 'block-default'));
        update_post_meta($post_id, '_block_safety_check', isset($_POST['block_safety_check']) ? 'yes' : 'no');
    }
    
    /**
     * Handle block publishing with safety checks
     */
    public function handle_publish($new_status, $old_status, $post) {
        if ($post->post_type !== $this->post_type) {
            return;
        }
        
        if ($new_status !== 'publish' || $old_status === 'publish') {
            return;
        }
        
        $safety_enabled = get_post_meta($post->ID, '_block_safety_check', true) === 'yes';
        
        if ($safety_enabled) {
            $php_code = get_post_meta($post->ID, '_block_php', true);
            
            if (!empty($php_code)) {
                $is_safe = $this->check_php_syntax($php_code);
                
                if (!$is_safe) {
                    // Unpublish the block
                    remove_action('transition_post_status', [$this, 'handle_publish'], 10);
                    wp_update_post([
                        'ID' => $post->ID,
                        'post_status' => 'draft'
                    ]);
                    add_action('transition_post_status', [$this, 'handle_publish'], 10, 3);
                    
                    // Add admin notice
                    set_transient('block_syntax_error_' . $post->ID, true, 45);
                    
                    add_action('admin_notices', function() use ($post) {
                        ?>
                        <div class="notice notice-error">
                            <p><strong>Block not published:</strong> PHP syntax error detected in "<?php echo esc_html($post->post_title); ?>". Please fix the code and try again.</p>
                        </div>
                        <?php
                    });
                }
            }
        }
    }
    
    /**
     * Check PHP syntax without executing
     */
    private function check_php_syntax($code) {
        $temp_file = tempnam(sys_get_temp_dir(), 'block_check_');
        file_put_contents($temp_file, '<?php ' . $code);
        
        $output = [];
        $return_var = 0;
        exec("php -l " . escapeshellarg($temp_file) . " 2>&1", $output, $return_var);
        
        unlink($temp_file);
        
        return $return_var === 0;
    }
    
    /**
     * Register all published blocks
     */
    public function register_published_blocks() {
        $blocks = get_posts([
            'post_type' => $this->post_type,
            'post_status' => 'publish',
            'posts_per_page' => -1,
        ]);
        
        foreach ($blocks as $block) {
            $this->register_single_block($block);
        }
    }
    
    /**
     * Scope CSS selectors to the block class
     */
    private function scope_css($css, $block_class) {
        if (empty(trim($css))) {
            return '';
        }
        
        // Remove comments
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        
        // Split by closing braces to get individual rules
        $rules = explode('}', $css);
        $scoped = [];
        
        foreach ($rules as $rule) {
            $rule = trim($rule);
            if (empty($rule)) continue;
            
            // Split selector from properties
            $parts = explode('{', $rule, 2);
            if (count($parts) !== 2) continue;
            
            $selectors = $parts[0];
            $properties = $parts[1];
            
            // Split multiple selectors (e.g., "h1, h2, h3")
            $selector_list = array_map('trim', explode(',', $selectors));
            $scoped_selectors = [];
            
            foreach ($selector_list as $selector) {
                // Skip @rules, :root, and other special selectors
                if (strpos($selector, '@') === 0 || $selector === ':root') {
                    $scoped_selectors[] = $selector;
                } else {
                    // Prepend the block class
                    $scoped_selectors[] = '.' . $block_class . ' ' . $selector;
                }
            }
            
            $scoped[] = implode(', ', $scoped_selectors) . ' { ' . $properties . ' }';
        }
        
        return implode("\n", $scoped);
    }
    
    /**
     * Wrap JS to only execute if block exists on page
     */
    private function scope_js($js, $block_class) {
        if (empty(trim($js))) {
            return '';
        }
        
        return sprintf(
            "(function() {\n    if (!document.querySelector('.%s')) return;\n    %s\n})();",
            $block_class,
            $js
        );
    }
    
    /**
     * Register a single block
     */
    private function register_single_block($post) {
        $block_name = 'petrin/' . $post->post_name;
        $block_class = 'pb-' . $post->post_name;
        
        $php_code = get_post_meta($post->ID, '_block_php', true);
        $css_code = get_post_meta($post->ID, '_block_css', true);
        $js_code = get_post_meta($post->ID, '_block_js', true);
        $category = get_post_meta($post->ID, '_block_category', true) ?: 'common';
        $icon = get_post_meta($post->ID, '_block_icon', true) ?: 'block-default';
        
        // Only process CSS/JS if they have content
        $has_css = !empty(trim($css_code));
        $has_js = !empty(trim($js_code));
        
        // Register the block
        register_block_type($block_name, [
            'title' => $post->post_title,
            'category' => $category,
            'icon' => $icon,
            'render_callback' => function($attributes, $content, $block) use ($php_code, $css_code, $js_code, $post, $block_class, $has_css, $has_js) {
                
                // Enqueue scoped CSS if provided
                if ($has_css) {
                    $css_id = 'petrin-block-css-' . $post->ID;
                    if (!wp_style_is($css_id, 'enqueued')) {
                        $scoped_css = $this->scope_css($css_code, $block_class);
                        wp_register_style($css_id, false);
                        wp_enqueue_style($css_id);
                        wp_add_inline_style($css_id, $scoped_css);
                    }
                }
                
                // Enqueue scoped JS if provided
                if ($has_js) {
                    $js_id = 'petrin-block-js-' . $post->ID;
                    if (!wp_script_is($js_id, 'enqueued')) {
                        $scoped_js = $this->scope_js($js_code, $block_class);
                        wp_register_script($js_id, false, [], false, true);
                        wp_enqueue_script($js_id);
                        wp_add_inline_script($js_id, $scoped_js);
                    }
                }
                
                // Start output buffer for block content
                ob_start();
                
                // Execute the PHP code
                try {
                    eval('?>' . $php_code);
                } catch (Throwable $e) {
                    if (current_user_can('edit_theme_options')) {
                        echo '<div style="background:#fee;border:1px solid #c00;padding:10px;margin:10px 0;">';
                        echo '<strong>Block Error:</strong> ' . esc_html($e->getMessage());
                        echo '</div>';
                    }
                }
                
                $block_content = ob_get_clean();
                
                // Wrap the entire block output with the scoped class
                return sprintf(
                    '<div class="%s">%s</div>',
                    esc_attr($block_class),
                    $block_content
                );
            },
        ]);
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'])) {
            return;
        }
        
        global $post;
        if (!$post || $post->post_type !== $this->post_type) {
            return;
        }
        
        // Add simple syntax highlighting or code editor improvements here if desired
        wp_enqueue_code_editor(['type' => 'text/html']);
    }
}

// Initialize the plugin
new Petrin_Blocks();

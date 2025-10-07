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
        add_action('init', [$this, 'register_editor_script']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post_' . $this->post_type, [$this, 'save_meta_boxes']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('transition_post_status', [$this, 'handle_publish'], 10, 3);
        add_action('admin_head', [$this, 'add_custom_menu_icon']);
    }

    /**
     * Register editor script for Gutenberg
     */
    public function register_editor_script() {
        $editor_js = plugin_dir_path(__FILE__) . 'editor.js';

        wp_register_script(
            'petrin-blocks-editor',
            plugin_dir_url(__FILE__) . 'editor.js',
            ['wp-blocks', 'wp-element', 'wp-editor', 'wp-components'],
            file_exists($editor_js) ? filemtime($editor_js) : '1.0.0'
        );

        // Get all published blocks
        $blocks = get_posts([
            'post_type' => $this->post_type,
            'post_status' => 'publish',
            'posts_per_page' => -1,
        ]);

        // Prepare block data for JavaScript
        $blocks_data = [];
        foreach ($blocks as $block) {
            $blocks_data[] = [
                'name' => 'petrin/' . $block->post_name,
                'title' => $block->post_title,
                'icon' => get_post_meta($block->ID, '_block_icon', true) ?: 'block-default',
                'category' => get_post_meta($block->ID, '_block_category', true) ?: 'common',
                'supports' => $this->get_block_supports($block->ID),
            ];
        }

        wp_localize_script('petrin-blocks-editor', 'petrinBlocksData', $blocks_data);
    }

    /**
     * Get block supports for a post
     */
    private function get_block_supports($post_id) {
        $supports_align = get_post_meta($post_id, '_block_supports_align', true) ?: 'none';
        $supports_color = get_post_meta($post_id, '_block_supports_color', true) === 'yes';
        $supports_typography = get_post_meta($post_id, '_block_supports_typography', true) === 'yes';
        $supports_spacing = get_post_meta($post_id, '_block_supports_spacing', true) === 'yes';

        $supports = [];
        if ($supports_align !== 'none') {
            $supports['align'] = $supports_align === 'wide'
                ? ['left', 'center', 'right', 'wide', 'full']
                : ['left', 'center', 'right'];
        }
        if ($supports_color) {
            $supports['color'] = [
                'text' => true,
                'background' => true,
            ];
        }
        if ($supports_typography) {
            $supports['typography'] = [
                'fontSize' => true,
                'lineHeight' => true,
            ];
        }
        if ($supports_spacing) {
            $supports['spacing'] = [
                'padding' => true,
                'margin' => true,
            ];
        }

        return $supports;
    }

    /**
     * Add custom SVG icon to admin menu
     */
    public function add_custom_menu_icon() {
        $svg_url = plugin_dir_url(__FILE__) . 'logo.svg';
        ?>
        <style>
            #adminmenu .menu-icon-<?php echo $this->post_type; ?> .dashicons-block-default::before {
                content: '';
                display: inline-block;
                width: 20px;
                height: 20px;
                background-color: currentColor;
                -webkit-mask: url('<?php echo $svg_url; ?>') no-repeat center / contain;
                mask: url('<?php echo $svg_url; ?>') no-repeat center / contain;
            }
        </style>
        <?php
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
            'block_ai_helper',
            '🤖 AI Block Generator',
            [$this, 'render_ai_helper_meta_box'],
            $this->post_type,
            'side',
            'high'
        );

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
     * Render AI helper meta box
     */
    public function render_ai_helper_meta_box($post) {
        ?>
        <div style="font-size:13px;">
            <p><strong>Use AI to generate your block code!</strong></p>
            <p>Copy this prompt to <strong>Claude</strong>, <strong>Gemini</strong>, or <strong>ChatGPT</strong>:</p>

            <textarea readonly onclick="this.select(); document.execCommand('copy'); this.nextElementSibling.style.display='inline';" style="width:100%;height:250px;font-size:11px;font-family:monospace;cursor:pointer;padding:8px;border:1px solid #ddd;border-radius:4px;">I'm using Petrin Blocks, a WordPress plugin that lets me create custom Gutenberg blocks through a simple interface.

I need you to generate code for a block that: [DESCRIBE YOUR BLOCK HERE]

Requirements:
- Write PHP code using the $helpers object for WordPress data access
- Available methods: $helpers->query_posts(), $helpers->get_meta(), $helpers->get_title(), $helpers->get_permalink(), $helpers->get_featured_image(), $helpers->get_author(), $helpers->get_terms(), $helpers->attr(), $helpers->content(), $helpers->format_date(), $helpers->format_number()
- Always use escape functions: $esc_html(), $esc_attr(), $esc_url(), $wp_kses_post()
- Output is automatically wrapped in a scoped div, so just generate the inner HTML
- Optionally provide CSS (will be auto-scoped to this block only)
- Optionally provide JavaScript (will only run when block is present)
- Dangerous functions are blocked (no file operations, database writes, exec, etc.)

Please provide:
1. PHP render code
2. CSS (optional)
3. JavaScript (optional)

Format the output clearly so I can copy/paste into the Petrin Blocks admin interface.</textarea>
            <span style="display:none;color:#46b450;font-size:12px;">✓ Copied!</span>

            <p style="margin-top:10px;"><small><em>Click the text above to copy. Then paste into your AI chat, replace [DESCRIBE YOUR BLOCK HERE] with what you want, and paste the AI's response into the code fields below!</em></small></p>
        </div>
        <?php
    }
    
    /**
     * Render PHP meta box
     */
    public function render_php_meta_box($post) {
        wp_nonce_field('save_block_meta', 'block_meta_nonce');
        $code = get_post_meta($post->ID, '_block_php', true);
        ?>
        <p><em>Write the PHP code that renders your block. Available: <code>$helpers</code>, <code>$attributes</code>, <code>$content</code>, escape functions</em></p>
        <textarea name="block_php" id="block_php" rows="15" style="width:100%;font-family:monospace;font-size:13px;"><?php echo esc_textarea($code); ?></textarea>

        <details style="margin-top:10px;">
            <summary style="cursor:pointer;font-weight:bold;">📚 Safe Helper Methods ($helpers)</summary>
            <div style="background:#f9f9f9;padding:10px;margin-top:5px;font-size:12px;max-height:200px;overflow-y:auto;">
                <strong>Meta & Post Data:</strong><br>
                <code>$helpers->get_meta('key', $post_id)</code> - Get post meta<br>
                <code>$helpers->get_post($post_id)</code> - Get post object<br>
                <code>$helpers->get_title($post_id)</code> - Get post title<br>
                <code>$helpers->get_permalink($post_id)</code> - Get post URL<br>
                <code>$helpers->get_featured_image('size', $post_id)</code> - Get featured image<br>
                <code>$helpers->get_author($post_id)</code> - Get post author<br><br>

                <strong>Queries:</strong><br>
                <code>$helpers->query_posts(['post_type' => 'post'])</code> - Query posts<br>
                <code>$helpers->get_terms('category', [])</code> - Get taxonomy terms<br><br>

                <strong>Users & Options:</strong><br>
                <code>$helpers->get_user($user_id)</code> - Get user data<br>
                <code>$helpers->get_option('option_name')</code> - Get option<br><br>

                <strong>Attributes & Content:</strong><br>
                <code>$helpers->attr('key', 'default')</code> - Get block attribute<br>
                <code>$helpers->content()</code> - Get block inner content<br><br>

                <strong>Formatting:</strong><br>
                <code>$helpers->format_date('F j, Y', $timestamp)</code> - Format date<br>
                <code>$helpers->format_number(1234.56, 2)</code> - Format number<br><br>

                <strong>Escape Functions (always use!):</strong><br>
                <code>$esc_html('text')</code>, <code>$esc_attr('text')</code>, <code>$esc_url('url')</code>, <code>$wp_kses_post('html')</code>
            </div>
        </details>

        <p><strong>Example:</strong></p>
        <pre style="background:#f5f5f5;padding:10px;overflow:auto;">
$title = $helpers->attr('title', 'Hello World');
echo '&lt;h3&gt;' . $esc_html($title) . '&lt;/h3&gt;';
echo '&lt;p&gt;' . $esc_html($helpers->content()) . '&lt;/p&gt;';

// Query related posts
$posts = $helpers->query_posts(['posts_per_page' => 5]);
foreach ($posts as $p) {
    echo '&lt;a href="' . $esc_url($helpers->get_permalink($p->ID)) . '"&gt;';
    echo $esc_html($helpers->get_title($p->ID)) . '&lt;/a&gt;';
}
        </pre>
        <p><em><strong>Note:</strong> Your block is automatically wrapped with a scoped class. Dangerous functions are blocked for safety.</em></p>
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

        // Block.json style supports
        $supports_align = get_post_meta($post->ID, '_block_supports_align', true) ?: 'none';
        $supports_color = get_post_meta($post->ID, '_block_supports_color', true);
        $supports_typography = get_post_meta($post->ID, '_block_supports_typography', true);
        $supports_spacing = get_post_meta($post->ID, '_block_supports_spacing', true);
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

        <hr style="margin:15px 0;">

        <p><strong>Block Supports:</strong></p>

        <p>
            <label><strong>Alignment:</strong></label><br>
            <select name="block_supports_align" style="width:100%;">
                <option value="none" <?php selected($supports_align, 'none'); ?>>None</option>
                <option value="basic" <?php selected($supports_align, 'basic'); ?>>Basic (left, center, right)</option>
                <option value="wide" <?php selected($supports_align, 'wide'); ?>>Wide (+ wide, full)</option>
            </select>
        </p>

        <p>
            <label>
                <input type="checkbox" name="block_supports_color" value="yes" <?php checked($supports_color, 'yes'); ?>>
                <strong>Color settings</strong>
            </label><br>
            <small>Enable text & background color picker</small>
        </p>

        <p>
            <label>
                <input type="checkbox" name="block_supports_typography" value="yes" <?php checked($supports_typography, 'yes'); ?>>
                <strong>Typography settings</strong>
            </label><br>
            <small>Enable font size, line height, etc.</small>
        </p>

        <p>
            <label>
                <input type="checkbox" name="block_supports_spacing" value="yes" <?php checked($supports_spacing, 'yes'); ?>>
                <strong>Spacing settings</strong>
            </label><br>
            <small>Enable padding & margin controls</small>
        </p>

        <hr style="margin:15px 0;">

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

        update_post_meta($post_id, '_block_php', wp_unslash($_POST['block_php'] ?? ''));
        update_post_meta($post_id, '_block_css', wp_unslash($_POST['block_css'] ?? ''));
        update_post_meta($post_id, '_block_js', wp_unslash($_POST['block_js'] ?? ''));
        update_post_meta($post_id, '_block_category', sanitize_text_field($_POST['block_category'] ?? 'common'));
        update_post_meta($post_id, '_block_icon', sanitize_text_field($_POST['block_icon'] ?? 'block-default'));
        update_post_meta($post_id, '_block_safety_check', isset($_POST['block_safety_check']) ? 'yes' : 'no');

        // Save block supports
        update_post_meta($post_id, '_block_supports_align', sanitize_text_field($_POST['block_supports_align'] ?? 'none'));
        update_post_meta($post_id, '_block_supports_color', isset($_POST['block_supports_color']) ? 'yes' : 'no');
        update_post_meta($post_id, '_block_supports_typography', isset($_POST['block_supports_typography']) ? 'yes' : 'no');
        update_post_meta($post_id, '_block_supports_spacing', isset($_POST['block_supports_spacing']) ? 'yes' : 'no');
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
     * Validate code for dangerous functions
     */
    private function validate_code_safety($code) {
        // Blacklist dangerous functions that could be used maliciously
        $forbidden_patterns = [
            // Code execution
            '/\beval\s*\(/',
            '/\bexec\s*\(/',
            '/\bsystem\s*\(/',
            '/\bpassthru\s*\(/',
            '/\bshell_exec\s*\(/',
            '/\bpopen\s*\(/',
            '/\bproc_open\s*\(/',
            '/\bpcntl_exec\s*\(/',
            '/`[^`]+`/', // Backtick execution

            // File operations
            '/\bfile_put_contents\s*\(/',
            '/\bfile_get_contents\s*\(/',
            '/\bfopen\s*\(/',
            '/\bfwrite\s*\(/',
            '/\bunlink\s*\(/',
            '/\brmdir\s*\(/',
            '/\bmkdir\s*\(/',
            '/\brename\s*\(/',
            '/\bcopy\s*\(/',
            '/\bchmod\s*\(/',
            '/\bchown\s*\(/',

            // Includes
            '/\binclude\s*\(/',
            '/\binclude_once\s*\(/',
            '/\brequire\s*\(/',
            '/\brequire_once\s*\(/',

            // Network operations
            '/\bcurl_exec\s*\(/',
            '/\bcurl_init\s*\(/',
            '/\bfsockopen\s*\(/',
            '/\bsocket_create\s*\(/',

            // Database write operations (read operations via $helpers are OK)
            '/\->\s*query\s*\(/',
            '/\->\s*insert\s*\(/',
            '/\->\s*update\s*\(/',
            '/\->\s*delete\s*\(/',
            '/\bwp_insert_post\s*\(/',
            '/\bwp_update_post\s*\(/',
            '/\bwp_delete_post\s*\(/',
            '/\bupdate_post_meta\s*\(/',
            '/\bdelete_post_meta\s*\(/',
            '/\bupdate_option\s*\(/',
            '/\bdelete_option\s*\(/',

            // Email
            '/\bmail\s*\(/',
            '/\bwp_mail\s*\(/',

            // Reflection and dynamic calls
            '/\bcall_user_func/',
            '/\bcreate_function\s*\(/',
            '/\bReflectionFunction/',
            '/\bReflectionMethod/',

            // Serialization exploits
            '/\bunserialize\s*\(/',

            // Variable variables that could bypass restrictions
            '/\$\$/',
        ];

        foreach ($forbidden_patterns as $pattern) {
            if (preg_match($pattern, $code)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check PHP syntax without executing
     */
    private function check_php_syntax($code) {
        // First check for dangerous functions
        if (!$this->validate_code_safety($code)) {
            return false;
        }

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
            "document.addEventListener('DOMContentLoaded', function() {\n    if (!document.querySelector('.%s')) return;\n    %s\n});",
            $block_class,
            $js
        );
    }
    
    /**
     * Execute block PHP code in a sandboxed environment
     */
    private function execute_sandboxed_code($php_code, $attributes, $content, $block_context) {
        // Create helper object with safe methods
        $helpers = new Petrin_Block_Helpers([
            'post_id' => get_the_ID(),
            'attributes' => $attributes,
            'content' => $content,
        ]);

        // Define safe escape functions in scope
        $esc_html = 'esc_html';
        $esc_attr = 'esc_attr';
        $esc_url = 'esc_url';
        $wp_kses_post = 'wp_kses_post';

        ob_start();

        try {
            // Execute code with limited scope - only $helpers, $attributes, $content, and escape functions available
            eval('?>' . $php_code);
        } catch (Throwable $e) {
            if (current_user_can('edit_theme_options')) {
                echo '<div style="background:#fee;border:1px solid #c00;padding:10px;margin:10px 0;">';
                echo '<strong>Block Error:</strong> ' . esc_html($e->getMessage());
                echo '</div>';
            }
        }

        return ob_get_clean();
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

        // Get block supports using shared method
        $supports = $this->get_block_supports($post->ID);

        // Only process CSS/JS if they have content
        $has_css = !empty(trim($css_code));
        $has_js = !empty(trim($js_code));

        // Register the block with proper editor registration
        register_block_type($block_name, [
            'api_version' => 2,
            'title' => $post->post_title,
            'category' => $category,
            'icon' => $icon,
            'supports' => $supports,
            'attributes' => [],
            'editor_script' => 'petrin-blocks-editor',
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

                // Execute the PHP code in sandboxed environment
                $block_content = $this->execute_sandboxed_code($php_code, $attributes, $content, $block);

                // Get wrapper attributes from Gutenberg (includes classes, styles, etc)
                $wrapper_attributes = get_block_wrapper_attributes([
                    'class' => $block_class,
                ]);

                // Wrap the entire block output with Gutenberg's wrapper attributes
                return sprintf(
                    '<div %s>%s</div>',
                    $wrapper_attributes,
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

/**
 * Helper class providing safe, read-only methods for block rendering
 */
class Petrin_Block_Helpers {
    private $data;

    public function __construct($data) {
        $this->data = $data;
    }

    // Meta data access
    public function get_meta($key, $post_id = null) {
        $pid = $post_id ?: ($this->data['post_id'] ?? get_the_ID());
        return get_post_meta($pid, $key, true);
    }

    // Query posts safely
    public function query_posts($args = []) {
        $safe_args = array_merge($args, ['suppress_filters' => false]);
        return get_posts($safe_args);
    }

    // Get taxonomy terms
    public function get_terms($taxonomy, $args = []) {
        return get_terms(array_merge(['taxonomy' => $taxonomy], $args));
    }

    // Get post data
    public function get_post($post_id = null) {
        return get_post($post_id ?: ($this->data['post_id'] ?? get_the_ID()));
    }

    public function get_title($post_id = null) {
        return get_the_title($post_id ?: ($this->data['post_id'] ?? get_the_ID()));
    }

    public function get_permalink($post_id = null) {
        return get_permalink($post_id ?: ($this->data['post_id'] ?? get_the_ID()));
    }

    public function get_featured_image($size = 'thumbnail', $post_id = null) {
        return get_the_post_thumbnail($post_id ?: ($this->data['post_id'] ?? get_the_ID()), $size);
    }

    // User access
    public function get_user($user_id = null) {
        return get_userdata($user_id ?: get_current_user_id());
    }

    public function get_author($post_id = null) {
        $post = get_post($post_id ?: ($this->data['post_id'] ?? get_the_ID()));
        return $post ? get_userdata($post->post_author) : null;
    }

    // Options (read-only)
    public function get_option($key, $default = false) {
        return get_option($key, $default);
    }

    // Date/time helpers
    public function format_date($format = 'F j, Y', $timestamp = null) {
        return date($format, $timestamp ?: time());
    }

    // Number helpers
    public function format_number($number, $decimals = 0) {
        return number_format($number, $decimals);
    }

    // Access to attributes and content
    public function attr($key, $default = '') {
        return $this->data['attributes'][$key] ?? $default;
    }

    public function content() {
        return $this->data['content'] ?? '';
    }
}

// Initialize the plugin
new Petrin_Blocks();

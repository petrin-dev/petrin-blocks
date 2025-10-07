# Petrin Blocks

> Create custom Gutenberg blocks without build tools - no webpack, no npm, just code!

**Petrin Blocks** is a WordPress plugin that lets you create custom Gutenberg blocks through a simple admin interface. Write PHP render code, CSS, and JavaScript directly in the WordPress admin - when you publish, your block automatically registers and becomes available in the Gutenberg editor.

## 🤖 How to Get Blocks (AI Prompt)

Don't know how to code? No problem! Use this prompt with **Claude**, **Gemini**, or **ChatGPT** to generate blocks for you:

---

**Copy and paste this prompt:**

```
I'm using Petrin Blocks, a WordPress plugin that lets me create custom Gutenberg blocks through a simple interface.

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

Format the output clearly so I can copy/paste into the Petrin Blocks admin interface.
```

---

**Example usage:**

"I need you to generate code for a block that: **displays the 5 most recent posts with thumbnails, titles, and excerpts in a card layout**"

The AI will generate ready-to-use PHP, CSS, and JavaScript code that you can paste directly into Petrin Blocks!

## Features

### 🚀 **No Build Tools Required**
- Write PHP, CSS, and JavaScript directly in meta fields
- No webpack, npm, or command line knowledge needed
- Instant block registration when published

### 🎨 **Automatic Scoping**
- CSS automatically scoped with `.pb-{slug}` prefix
- JavaScript wrapped in `DOMContentLoaded` and conditional execution
- No style or script conflicts between blocks

### 🔒 **Multi-Layered Security**
- Sandboxed PHP execution environment
- Function blacklist blocks 40+ dangerous patterns
- Read-only helper methods for safe WordPress access
- Admin-only access with `edit_theme_options` capability

### 📚 **Built-in Documentation**
- Collapsible reference panel in admin
- Example code snippets
- All available methods documented inline

## Installation

1. Download or clone this repository
2. Place in `/wp-content/plugins/petrin-blocks/`
3. Activate through WordPress admin

## Usage

### Creating Your First Block

1. Go to **Petrin Blocks** in your WordPress admin
2. Click **Add New Block**
3. Give your block a title (e.g., "My Custom Block")
4. Write your PHP render code using `$helpers`:

```php
$title = $helpers->attr('title', 'Hello World');
echo '<h3>' . $esc_html($title) . '</h3>';
echo '<p>' . $esc_html($helpers->content()) . '</p>';
```

5. Add optional CSS (automatically scoped):

```css
h3 { color: #ff6b6b; }
p { font-size: 18px; }
```

6. Add optional JavaScript (runs only when block is present):

```javascript
console.log('My block is loaded!');
```

7. Click **Publish** - your block is now available in Gutenberg!

### Available Helper Methods

Your block PHP code has access to the `$helpers` object with safe, read-only methods:

#### Post & Meta Data
```php
$helpers->get_meta('key', $post_id)        // Get post meta
$helpers->get_post($post_id)               // Get post object
$helpers->get_title($post_id)              // Get post title
$helpers->get_permalink($post_id)          // Get post URL
$helpers->get_featured_image('size', $id)  // Get featured image
$helpers->get_author($post_id)             // Get post author
```

#### Queries
```php
$helpers->query_posts(['post_type' => 'post'])  // Query posts
$helpers->get_terms('category', [])              // Get taxonomy terms
```

#### Users & Options
```php
$helpers->get_user($user_id)           // Get user data
$helpers->get_option('option_name')    // Get option (read-only)
```

#### Attributes & Content
```php
$helpers->attr('key', 'default')  // Get block attribute
$helpers->content()               // Get block inner content
```

#### Formatting
```php
$helpers->format_date('F j, Y', $timestamp)  // Format date
$helpers->format_number(1234.56, 2)          // Format number
```

#### Escape Functions
Always use these for output:
```php
$esc_html('text')      // Escape HTML
$esc_attr('text')      // Escape attributes
$esc_url('url')        // Escape URLs
$wp_kses_post('html')  // Allow safe HTML
```

## Security Features

Petrin Blocks includes **defense-in-depth security** to prevent malicious code while keeping it useful for block development:

### 1. Sandboxed Execution
User PHP code runs in a limited scope with only safe variables (`$helpers`, `$attributes`, `$content`, escape functions). No access to global WordPress state.

### 2. Function Blacklist
Blocks 40+ dangerous PHP patterns including:
- Code execution: `eval`, `exec`, `system`, `shell_exec`
- File operations: `file_put_contents`, `fopen`, `unlink`
- Includes: `require`, `include`
- Network operations: `curl_exec`, `fsockopen`
- Database writes: `wp_insert_post`, `update_option`
- Email: `mail`, `wp_mail`
- Reflection: `call_user_func`, `ReflectionFunction`

### 3. Read-Only Helpers
The `$helpers` class provides safe, read-only access to WordPress data without modification capabilities.

### 4. Optional Syntax Checking
Enable syntax validation with `php -l` before publishing to catch errors early.

### 5. Admin-Only Access
Requires `edit_theme_options` capability (typically administrators only).

## Use Cases

### ✅ **Recommended For:**
- Learning Gutenberg block development
- WordPress evangelism and education
- Hobby sites and personal projects
- Rapid prototyping of block ideas
- Teaching PHP/WordPress concepts

### ⚠️ **Not Recommended For:**
- Enterprise production environments
- Multi-tenant untrusted environments
- Sites requiring strict security audits
- Any situation where arbitrary code execution is unacceptable

## Example Blocks

### Recent Posts Block
```php
$posts = $helpers->query_posts(['posts_per_page' => 5]);
echo '<ul>';
foreach ($posts as $post) {
    echo '<li>';
    echo '<a href="' . $esc_url($helpers->get_permalink($post->ID)) . '">';
    echo $esc_html($helpers->get_title($post->ID));
    echo '</a>';
    echo '</li>';
}
echo '</ul>';
```

### Author Info Block
```php
$author = $helpers->get_author();
if ($author) {
    echo '<div class="author-info">';
    echo '<h4>' . $esc_html($author->display_name) . '</h4>';
    echo '<p>' . $esc_html($author->description) . '</p>';
    echo '</div>';
}
```

### Custom Meta Display
```php
$custom_value = $helpers->get_meta('my_custom_field');
if ($custom_value) {
    echo '<div class="custom-meta">';
    echo '<strong>Custom Value:</strong> ';
    echo $esc_html($custom_value);
    echo '</div>';
}
```

## License

MIT License

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.

## Credits

Created by [petrin.dev](https://petrin.dev)

Built with ❤️ for the WordPress community to make Gutenberg block development accessible to everyone.

## Support

This is an educational tool provided as-is. For issues or questions, please file an issue on the project repository.

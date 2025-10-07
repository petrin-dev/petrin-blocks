From Claude browser to your "eyes"

**Petrin Blocks** is a WordPress plugin that lets users create custom Gutenberg blocks through a CPT interface without build tools - they write PHP render code, CSS, and JavaScript directly in meta fields. When a block post is published, it auto-registers as a Gutenberg block with automatic CSS/JS scoping (prepending .pb-{slug} to selectors and wrapping JS in DOMContentLoaded to only run when the block exists).

## Security Features (Implemented)

The plugin now includes **multi-layered security** to neuter arbitrary PHP while keeping it useful:

1. **Sandboxed Execution Environment**: User PHP code runs in a limited scope with only safe variables:
   - `$helpers` - Safe helper object with read-only methods
   - `$attributes` - Block attributes
   - `$content` - Block content
   - Escape functions: `$esc_html`, `$esc_attr`, `$esc_url`, `$wp_kses_post`

2. **Petrin_Block_Helpers Class**: Provides 15+ safe, read-only WordPress methods:
   - Post/meta access: `get_meta()`, `get_title()`, `get_permalink()`, etc.
   - Queries: `query_posts()`, `get_terms()`
   - User data: `get_user()`, `get_author()`
   - Options: `get_option()` (read-only)
   - Formatting: `format_date()`, `format_number()`

3. **Function Blacklist Validation**: Blocks 40+ dangerous PHP patterns including:
   - Code execution: `eval`, `exec`, `system`, `shell_exec`, backticks
   - File operations: `file_put_contents`, `fopen`, `unlink`, `chmod`
   - Includes: `require`, `include`
   - Network: `curl_exec`, `fsockopen`
   - Database writes: `wpdb->query`, `wp_insert_post`, `update_option`
   - Email: `mail`, `wp_mail`
   - Reflection & dynamic calls: `call_user_func`, `ReflectionFunction`
   - Variable variables: `$$`

4. **Optional Syntax Checking**: Uses `php -l` to validate code before publishing

5. **Admin-Only Access**: Requires `edit_theme_options` capability

6. **UI Documentation**: Collapsible reference panel shows all available safe methods with examples

## Status: ✅ GOOD TO GO

This is now a **hardened educational tool** suitable for teaching Gutenberg block development to hobbyists. The multi-layered approach provides:
- Defense in depth (blacklist + sandboxing + capability checks)
- Useful WordPress functionality (queries, meta, posts, terms)
- Clear documentation of safe patterns
- MIT license with "no warranty" disclaimers

**Recommended for**: Learning environments, hobby sites, WordPress evangelism
**Not recommended for**: Enterprise production, untrusted multi-tenant environments
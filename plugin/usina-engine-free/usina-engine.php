<?php
/**
 * Plugin Name: Usina Engine
 * Description: Connect Claude, ChatGPT or Codex to WordPress via MCP to inspect your site and prepare drafts.
 * Version: 1.0.0
 * Author: Vortix Creative
 * Author URI: https://usina.vortixcreative.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: usina-engine
 * Requires at least: 6.9
 * Requires PHP: 8.0
 *
 * @package UsinaEngine
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-usina-free-content.php';
require_once __DIR__ . '/includes/class-usina-free-oauth.php';
require_once __DIR__ . '/includes/class-usina-free-mcp.php';
require_once __DIR__ . '/includes/class-usina-free-admin.php';

Usina_Free_OAuth::register();
Usina_Free_MCP::register();
Usina_Free_Admin::register();

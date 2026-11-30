=== MC Server Status ===
Tags:              Minecraft, Server, Gutenberg
Contributors:      MarcDK, satmaar
Tested up to:      7.0
Stable tag:        1.7.0
Requires PHP:      8.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html
Donate link:       https://marc.tv/out/donate

Displays the Minecraft server status along with the active players. 

== Description ==

This plugin provides a dynamic display of your Minecraft server's status, including current active players. Simply input your server's address and port to get started.

= Key Features =

- Real-time Server Status: Instantly view whether your Minecraft server is online or offline.
- Active Player Display: See a list of currently active players on your server.
- Player List Controls: Hide the player list, offline players, or player heads, and set separate limits for all displayed players and offline players.
- Optional Server Details: Add a custom server name, description, icon, and modpack download link.
- Improved Frontend Actions: Copy the full server address with port and open Dynmap fullscreen without inline JavaScript handlers.
- Supports only Java Minecraft. Bedrock may be supported on popular demand.

= Technology =

Utilizes the robust PHP-Minecraft-Query library for retrieving server information. More details can be found on [Packagist](https://packagist.org/packages/xpaw/php-minecraft-query).

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/mc-server-status` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress

== Screenshots ==

1. The Minecraft Server Block.

== Changelog ==
= 1.7.0 =
* Added per-block options to hide the player list, offline players, or player heads and to limit the number of all/offline displayed players.
* The player counter now reflects the displayed rows.

= 1.6.2 =
* Replace deprecated clipboard fallback with manual copying when clipboard access is unavailable or denied.
* Show copy success only after the Clipboard API confirms it and translate clipboard messages.

= 1.6.1 =
* Prepared release for WordPress 7.0 compatibility.


= 1.6.0 =
* Added optional server name, description, icon, and modpack download URL fields.
* Improved output escaping for server data and Dynmap embeds.
* Improved copy-to-clipboard behavior to include the server port.
* Replaced inline frontend click handlers with delegated JavaScript handlers.

= 1.5.3 =
* Bugfix: Avoid PHP warnings when the Dynmap URL does not contain a host.

= 1.5.2 =
* Added offline failure message from server ping when server cannot be reached.
* Bugfix: Added safe null/array handling to avoid PHP warnings for malformed responses.
* Block now shows offline status with error text when ping fails.
* Dependencies updated.
* Tested compatibility with WordPress 6.9

= 1.5.1 = 
* Dependencies updated. 
* Tested compatibility with WordPress 6.8

= 1.3.0 = 
* Better Dynmap and styling.

= 1.1.0 = 
* Added prefix to generic function names.
* Tested up to WordPress 6.4.
* Added fix to prevent Direct File Access to plugin files.

= 1.0.0 =
* Initial Release

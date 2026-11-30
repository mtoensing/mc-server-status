<?php
/**
 * Plugin Name:       MC Server Status
 * Plugin URI:        https://toensing.com
 * Description:       Show information about a Minecraft Server in a block.
 * Requires at least: 6.1
 * Requires PHP:      7.0
 * Version:           1.7.0
 * Author:            Marc Tönsing
 * Author URI: 		  https://toensing.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mc-server-status
 *
 * @package           mc-server-status
 */

if (! defined('ABSPATH')) {
    exit;
} // Exit if accessed directly

require __DIR__ . '/inc/MinecraftData.php';

/**
 * Retrieves Minecraft server data and updates cached information.
 */
function mcsi_retrieveData($hostname, $attributes, $port = 25565)
{
    // Sanitize the hostname and port
    $hostname = sanitize_text_field($hostname);
    $port = intval($port);

    // Generate the unique cache key for this server
    $serverDataKey = mcsi_get_server_cache_key($hostname, $port, 'server_data_');
    $playerDataKey = mcsi_get_server_cache_key($hostname, $port, 'player_data_');

    $errorMessage = '';
    try {
        $data = new MCSI\MinecraftData($hostname, $port);
        $isOnline = $data->IsOnline ?? false;
    } catch (\Throwable $e) {
        $isOnline = false;
        $errorMessage = $e->getMessage();
        $data = null;
    }

    if ($isOnline) {
        // Update and cache server and player data using the salted keys
        $serverData = [
            'IsOnline' => $isOnline,
            'Motd' => $data->Motd ?? 'N/A',
            'ServerVersion' => $data->ServerVersion ?? 'N/A',
            'PlayersMax' => $data->PlayersMax ?? 0,
            'PlayersOnline' => $data->PlayersOnline ?? 0,
            'timestamp' => time(),
            'ErrorMessage' => ''
        ];
        update_option($serverDataKey, serialize($serverData));
        mcsi_updatePlayerData($data->Players ?? [], $playerDataKey);
    } else {
        // Retrieve cached server data if available
        $serverData = unserialize(get_option($serverDataKey, '')) ?: [
            'IsOnline' => false,
            'Motd' => 'N/A',
            'ServerVersion' => 'N/A',
            'PlayersMax' => 0,
            'PlayersOnline' => 0,
            'timestamp' => time(),
            'ErrorMessage' => ''
        ];
        if ($errorMessage) {
            $serverData['ErrorMessage'] = $errorMessage;
        }
    }

    // Add 'IsOnline' status dynamically to the serverData array
    $serverData['IsOnline'] = $isOnline;

    return mcsi_renderServerData($serverData, $isOnline ? $data->Players : [], $hostname, $port, $attributes);

}

/**
 * Updates or initializes the player data including their last seen time.
 */
function mcsi_updatePlayerData($currentPlayers, $playerDataKey)
{
    $savedPlayers = get_option($playerDataKey, []);
    if (!is_array($savedPlayers)) {
        $savedPlayers = [];
    }

    $currentPlayerIds = array_column($currentPlayers, 'id');
    $now = time();

    foreach ($currentPlayers as $player) {
        $savedPlayers[$player['id']] = [
            'name' => $player['name'],
            'lastSeen' => $now,
        ];
    }

    foreach ($savedPlayers as $id => $player) {
        if (!in_array($id, $currentPlayerIds) && (!isset($player['lastSeen']) || $player['lastSeen'] == $now)) {
            $savedPlayers[$id]['lastSeen'] = $now;
        }
    }

    update_option($playerDataKey, $savedPlayers);
}

/**
 * Renders the server data including player information.
 */
function mcsi_renderServerData($serverData, $currentPlayers, $hostname, $port, $attributes)
{

    enqueue_msib_frontend();

    $wpTimezone = wp_timezone();

    $dynurl = '';
    $dynurl_domain = '';
    if (isset($attributes['dynurl'])) {
        $dynurl = esc_url($attributes['dynurl']);
        $parsedUrl = wp_parse_url($dynurl);
        $dynurl_domain = is_array($parsedUrl) && isset($parsedUrl['host']) ? $parsedUrl['host'] : '';
    }


    $align_class = isset($attributes['align']) ? 'align' . $attributes['align'] : '';
    $serverName = isset($attributes['serverName']) && $attributes['serverName'] !== '' ? sanitize_text_field($attributes['serverName']) : '';
    $serverDescription = isset($attributes['serverDescription']) && $attributes['serverDescription'] !== '' ? wp_kses_post($attributes['serverDescription']) : '';
    $serverIcon = isset($attributes['serverIcon']) && $attributes['serverIcon'] !== '' ? esc_url($attributes['serverIcon']) : '';
    $modpackUrl = isset($attributes['modpackUrl']) && $attributes['modpackUrl'] !== '' ? esc_url($attributes['modpackUrl']) : '';

    $hidePlayerList = wp_validate_boolean($attributes['hidePlayerList'] ?? false);
    $hideOfflinePlayers = wp_validate_boolean($attributes['hideOfflinePlayers'] ?? false);
    $hidePlayerHeads = wp_validate_boolean($attributes['hidePlayerHeads'] ?? false);
    $maxPlayers = isset($attributes['maxPlayers']) ? absint($attributes['maxPlayers']) : 0;
    $maxOfflinePlayers = isset($attributes['maxOfflinePlayers']) ? absint($attributes['maxOfflinePlayers']) : 0;

    // Generate the unique cache key for player data of this server
    $playerDataKey = mcsi_get_server_cache_key($hostname, $port, 'player_data_');

    // Use the unique key to retrieve player data for the current server
    $savedPlayers = get_option($playerDataKey, []);
    if (!is_array($savedPlayers)) {
        $savedPlayers = [];
    }

    // Determine currently online players
    $onlinePlayerIds = array_column($currentPlayers, 'id');

    // Separate players into online and offline for sorting and counting
    $onlinePlayers = [];
    $offlinePlayers = [];
    foreach ($savedPlayers as $id => $player) {
        if (in_array($id, $onlinePlayerIds, true)) {
            $onlinePlayers[$id] = $player;
        } else {
            $offlinePlayers[$id] = $player;
        }
    }

    // Sort offline players by "last seen" in descending order
    uasort($offlinePlayers, function ($a, $b) {
        return ($b['lastSeen'] ?? 0) <=> ($a['lastSeen'] ?? 0);
    });

    if (!$hideOfflinePlayers && $maxOfflinePlayers > 0) {
        $offlinePlayers = array_slice($offlinePlayers, 0, $maxOfflinePlayers, true);
    }

    $visiblePlayers = [];
    if (!$hidePlayerList) {
        foreach ($onlinePlayers as $id => $player) {
            $visiblePlayers[$id] = $player;
        }

        if (!$hideOfflinePlayers) {
            foreach ($offlinePlayers as $id => $player) {
                $visiblePlayers[$id] = $player;
            }
        }

        if ($maxPlayers > 0) {
            $visiblePlayers = array_slice($visiblePlayers, 0, $maxPlayers, true);
        }
    }

    // Server metadata output
    $output = "<figure class='wp-block-table is-style-stripes ". $align_class . "'><table class='minecraftserverinfo " . ($serverData['IsOnline'] ? "isonline" : "") . "'>";
    if ($serverName !== '') {
        $output .= "<tr><td><strong>" . __('Server Name', 'mc-server-status') . "</strong></td><td>" . esc_html($serverName) . "</td></tr>";
    }
    if ($serverIcon !== '') {
        $output .= "<tr><td><strong>" . __('Icon', 'mc-server-status') . "</strong></td><td><img src='" . esc_url($serverIcon) . "' alt='" . esc_attr($serverName !== '' ? $serverName : $hostname) . "' width='32' height='32'></td></tr>";
    }
    $output .= "<tr><td><strong>" . __('Status', 'mc-server-status') . "</strong></td><td class='status'>" . ($serverData['IsOnline'] ? esc_html__('Online', 'mc-server-status') : esc_html__('Offline', 'mc-server-status')) . "</td></tr>";
    if (!$serverData['IsOnline'] && !empty($serverData['ErrorMessage'])) {
        $output .= "<tr><td><strong>" . __('Error', 'mc-server-status') . "</strong></td><td>" . esc_html($serverData['ErrorMessage']) . "</td></tr>";
    }
    $output .= "<tr><td><strong>" . __('Address', 'mc-server-status') . "</strong></td><td>" . esc_html($hostname) . " <small><a href='#' class='mcsi-copy-address' data-address='" . esc_attr($hostname) . "' data-port='" . esc_attr($port) . "'>" . __('Copy', 'mc-server-status') . "</a></small></td></tr>";
    $output .= "<tr><td><strong>" . __('MOTD', 'mc-server-status') . "</strong></td><td>" . esc_html($serverData['Motd']) . "</td></tr>";
    $output .= "<tr><td><strong>" . __('Version', 'mc-server-status') . "</strong></td><td>" . esc_html($serverData['ServerVersion']) . "</td></tr>";
    if ($serverDescription !== '') {
        $output .= "<tr><td><strong>" . __('Description', 'mc-server-status') . "</strong></td><td>" . $serverDescription . "</td></tr>";
    }
    if ($modpackUrl !== '') {
        $output .= "<tr><td><strong>" . __('Modpack', 'mc-server-status') . "</strong></td><td><a href='" . esc_url($modpackUrl) . "' target='_blank' rel='noopener noreferrer'>" . __('Download Modpack', 'mc-server-status') . "</a></td></tr>";
    }

    if ($dynurl != '') {
        $output .= "<tr><td colspan='2'><iframe height='250' width='100%' src='" . esc_url($dynurl) . "' id='dynmap' title='" . esc_attr__('Dynmap', 'mc-server-status') . "'></iframe>";        
        $output .= "<p><div class='wp-block-button has-custom-font-size has-small-font-size'><a href='#' class='wp-block-button__link wp-element-button mcsi-fullscreen-toggle' data-target='dynmap'>" . __('Show map in fullscreen', 'mc-server-status') . "</a></div></p>";
    }
    
    $output .= "</table></figure>";

    if (count($visiblePlayers) > 0) {
        $visibleOnlineCount = 0;
        foreach ($visiblePlayers as $id => $player) {
            if (in_array($id, $onlinePlayerIds, true)) {
                $visibleOnlineCount++;
            }
        }
        $visiblePlayerCount = count($visiblePlayers);

        $output .= "<figure class='wp-block-table is-style-stripes ". $align_class . "'><table class='minecraftserverinfo " . ($serverData['IsOnline'] ? "isonline" : "") . "'>";
        $output .= "<tr class='playerhead'><th><strong>" . __('Players', 'mc-server-status') . "</strong><span class='text-muted'> ($visibleOnlineCount/$visiblePlayerCount)</span></th><th>" . __('Last seen', 'mc-server-status') . "</th></tr>";

        foreach ($visiblePlayers as $id => $player) {
            $isOnline = in_array($id, $onlinePlayerIds, true);
            $output .= mcsi_formatPlayerRow($id, $player, $isOnline, $wpTimezone, $hidePlayerHeads);
        }

        $output .= "</table></figure>";
    }

    return $output;
}



/**
 * Helper function to format a player row.
 */
function mcsi_formatPlayerRow($id, $player, $isOnline, $wpTimezone, $hidePlayerHeads = false)
{
    // Sanitize the ID since it's used in the URL
    $id = sanitize_key($id); // Assuming $id is a string/alphanumeric key
    $playerName = esc_html($player['name']);

    $playerHead = '';
    if (!$hidePlayerHeads) {
        $avatarURL = esc_url("https://mc-heads.net/avatar/{$id}");
        $playerHead = "<img src='{$avatarURL}' alt='{$playerName}s Avatar' width='18' height='18'> ";
    }

    // Ensure you have the current timestamp in the WordPress-configured timezone
    $current_time = new DateTime("now", $wpTimezone);

    // Assuming $player['lastSeen'] is a Unix timestamp, convert it to a DateTime object in the WordPress-configured timezone
    $last_seen_time = new DateTime("@{$player['lastSeen']}");
    $last_seen_time->setTimezone($wpTimezone);

    // Calculate the human-readable time difference
    $last_seen_diff = human_time_diff($last_seen_time->getTimestamp(), $current_time->getTimestamp());

    // Prepare the display format
    $lastSeenFormat = $isOnline ? "<span class='playeronline'>Online</span>" : sprintf(
        /* translators: %s: human-readable time difference */
        __('%s ago', 'mc-server-status'),
        $last_seen_diff
    );

    // Modify the row class based on the online status
    $rowClass = $isOnline ? " class='player'" : " class='player text-muted'";

    $row = "<tr{$rowClass}>";
    $row .= "<td>{$playerHead}{$playerName}</td>";
    $row .= "<td>{$lastSeenFormat}</td>";
    $row .= "</tr>";

    return $row;
}


/**
 * Renders a Table of Contents block for a post.
 */
function mcsi_render_status($attributes)
{
    $address = $attributes['address'] ?? '';
    $port = $attributes['port'] ?? '25565';
    $html = mcsi_retrieveData($address, $attributes, $port);
    return $html;
}

function mcsi_get_server_cache_key($hostname, $port, $prefix = '')
{
    $sanitizedHostname = preg_replace('#^https?://#', '', rtrim($hostname, '/'));
    $cacheKey = $prefix . 'minecraft_data_' . md5($sanitizedHostname . '_' . $port);
    return $cacheKey;
}

function enqueue_msib_frontend()
{
    wp_enqueue_script(
        'msib-script',
        plugin_dir_url(__FILE__) . 'inc/copy2clip.js',
        array( 'wp-i18n' ),
        (string) filemtime( __DIR__ . '/inc/copy2clip.js' ),
        true
    );

    wp_set_script_translations( 'msib-script', 'mc-server-status' );

    wp_enqueue_script(
        'fullscreen-script',
         plugin_dir_url(__FILE__) . 'inc/iframe_fullscreen.js', 
         array(), '1.3.0',
          true
    );

}


if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Registers the block using the metadata loaded from the `block.json` file.
 * Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://developer.wordpress.org/reference/functions/register_block_type/
 */
function minecraft_server_info_init()
{

    register_block_type(plugin_dir_path(__FILE__) . 'build/mc-status', [
        'render_callback' => 'mcsi_render_status'
    ]);

    /*
    register_block_type(plugin_dir_path(__FILE__) . 'build/mc-players', [
        'render_callback' => 'render_players'
    ]);
    */

}
add_action('init', 'minecraft_server_info_init');

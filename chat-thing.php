<?php
/**
 * Plugin Name:       Chat Thing
 * Plugin URI:        https://chatthing.ai/docs/channels/website/install
 * Description:       Add your Chat Thing AI chatbot to your WordPress site. Paste your Bot ID and the chat widget appears on every page.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Chat Thing
 * Author URI:        https://chatthing.ai
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       chat-thing
 *
 * @package ChatThing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CHAT_THING_VERSION', '1.0.0' );
define( 'CHAT_THING_OPTION', 'chat_thing_settings' );
define( 'CHAT_THING_WIDGET_URL', 'https://chatthing.ai/chat-widget.js' );
define( 'CHAT_THING_APP_URL', 'https://app.chatthing.ai' );

/**
 * The saved settings, with defaults for anything not saved yet.
 *
 * @return array{bot_id: string, show_widget: bool, config: array}
 */
function chat_thing_get_settings() {
	$saved = get_option( CHAT_THING_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();

	return array(
		'bot_id'      => isset( $saved['bot_id'] ) ? (string) $saved['bot_id'] : '',
		'show_widget' => isset( $saved['show_widget'] ) ? (bool) $saved['show_widget'] : true,
		'config'      => isset( $saved['config'] ) && is_array( $saved['config'] ) ? $saved['config'] : array(),
	);
}

/**
 * Pull a Bot ID out of whatever was pasted.
 *
 * A Bot ID is a UUID. People often paste the whole widget code or the bot's
 * page link instead, so take the first UUID found and ignore the rest.
 *
 * @param mixed $value Text from the settings form or a shortcode attribute.
 * @return string The Bot ID in lower case, or an empty string.
 */
function chat_thing_extract_bot_id( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$pattern = '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i';

	return preg_match( $pattern, $value, $matches ) ? strtolower( $matches[0] ) : '';
}

/**
 * Whether the pasted text is the widget code from Chat Thing's Embed dialog.
 *
 * @param string $value Pasted text.
 * @return bool
 */
function chat_thing_is_widget_code( $value ) {
	return false !== stripos( $value, '<script' );
}

/**
 * Read a widget configuration from pasted text.
 *
 * The Embed dialog gives the configuration two ways: on its own, as the
 * "Configuration JSON", or inside the widget code as
 * <script>window.chatThingConfig = {...}</script>.
 *
 * @param string $value Pasted text.
 * @return array|null The configuration, or null when the text is not one.
 */
function chat_thing_extract_config( $value ) {
	if ( preg_match( '/window\.chatThingConfig\s*=\s*(\{.*\})\s*;?\s*<\/script>/is', $value, $matches ) ) {
		$value = $matches[1];
	}

	// A configuration is a JSON object. A JSON list also decodes to an array, so
	// check the text itself.
	$value = trim( $value );
	if ( '' === $value || '{' !== $value[0] ) {
		return null;
	}

	$decoded = json_decode( $value, true );

	return is_array( $decoded ) ? $decoded : null;
}

/**
 * Clean one text value from a pasted configuration without changing what it says.
 *
 * A greeting can legitimately contain "<", ">", "%" and quotes, which
 * WordPress's text sanitisers remove or rewrite. The value is only ever
 * printed as hex-escaped JSON (see chat_thing_enqueue_widget), so it is made
 * valid here and escaped there.
 *
 * @param string $value Text from the decoded configuration.
 * @return string
 */
function chat_thing_clean_text( $value ) {
	$value = wp_check_invalid_utf8( $value );

	// Drop control characters, keeping tabs and line breaks.
	return (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value );
}

/**
 * Keep only plain values in a pasted configuration, a few levels deep.
 *
 * @param array $config Decoded configuration.
 * @param int   $depth  How many levels of nesting are left.
 * @return array
 */
function chat_thing_clean_config( $config, $depth = 4 ) {
	$clean = array();

	foreach ( $config as $key => $value ) {
		$key = sanitize_text_field( (string) $key );

		if ( is_array( $value ) ) {
			if ( $depth > 1 ) {
				$clean[ $key ] = chat_thing_clean_config( $value, $depth - 1 );
			}
		} elseif ( is_string( $value ) ) {
			$clean[ $key ] = chat_thing_clean_text( $value );
		} elseif ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
			$clean[ $key ] = $value;
		}
	}

	return $clean;
}

/**
 * Clean the settings form before it is saved.
 *
 * Anything that can't be read keeps its saved value, so a slip in the form
 * never takes a working chat off the site. Emptying a box clears it.
 *
 * @param mixed $input Raw form values.
 * @return array{bot_id: string, show_widget: bool, config: array}
 */
function chat_thing_sanitize_settings( $input ) {
	$input        = is_array( $input ) ? $input : array();
	$saved        = chat_thing_get_settings();
	// WordPress has already removed the slashes it adds to form data before it
	// calls this, so the values are used as they are. Unslashing again would
	// strip the escapes out of pasted JSON.
	$pasted_id    = isset( $input['bot_id'] ) && is_string( $input['bot_id'] ) ? trim( $input['bot_id'] ) : '';
	$pasted_extra = isset( $input['config'] ) && is_string( $input['config'] ) ? trim( $input['config'] ) : '';
	$widget_code  = chat_thing_is_widget_code( $pasted_id );

	if ( isset( $input['config'] ) && is_array( $input['config'] ) ) {
		// WordPress runs this callback a second time, on its own output, the
		// first time the option is saved. Then the configuration is already an array.
		$config = $input['config'];
	} elseif ( $widget_code ) {
		// Widget code is the whole of what the Embed dialog says the widget
		// should be now, so it replaces the configuration, even with none in it.
		$config = false === stripos( $pasted_id, 'chatThingConfig' ) ? array() : chat_thing_extract_config( $pasted_id );
	} elseif ( '' !== $pasted_extra ) {
		$config = chat_thing_extract_config( $pasted_extra );
	} else {
		$config = array();
	}

	if ( null === $config ) {
		$config = $saved['config'];
		add_settings_error(
			CHAT_THING_OPTION,
			'chat_thing_invalid_config',
			__( 'The widget configuration could not be read, so the saved one was kept. Copy the Configuration JSON from Embed in Chat Thing and paste it again.', 'chat-thing' )
		);
	}
	$config = chat_thing_clean_config( $config );

	// In widget code the Bot ID is on the script tag that loads the widget.
	// Look outside the configuration, whose values (an icon address, say) can
	// contain IDs of their own. Failing that, the configuration names the bot.
	$id_text = $widget_code ? (string) preg_replace( '/window\.chatThingConfig\s*=.*?<\/script>/is', '', $pasted_id ) : $pasted_id;
	$bot_id  = chat_thing_extract_bot_id( $id_text );
	if ( '' === $bot_id && isset( $config['botId'] ) ) {
		$bot_id = chat_thing_extract_bot_id( $config['botId'] );
	}
	if ( '' === $bot_id && '' !== $pasted_id ) {
		$bot_id = $saved['bot_id'];
		add_settings_error(
			CHAT_THING_OPTION,
			'chat_thing_invalid_bot_id',
			__( 'That does not look like a Bot ID, so the saved one was kept. Copy it from Embed in your bot\'s dashboard in Chat Thing.', 'chat-thing' )
		);
	}
	unset( $config['botId'] );

	return array(
		'bot_id'      => $bot_id,
		'show_widget' => ! empty( $input['show_widget'] ),
		'config'      => $config,
	);
}

/**
 * Register the setting and its fields.
 */
function chat_thing_register_settings() {
	register_setting(
		'chat_thing',
		CHAT_THING_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'chat_thing_sanitize_settings',
			'default'           => array(
				'bot_id'      => '',
				'show_widget' => true,
				'config'      => array(),
			),
		)
	);

	add_settings_section( 'chat_thing_main', '', '__return_false', 'chat-thing' );

	add_settings_field(
		'chat_thing_bot_id',
		__( 'Bot ID', 'chat-thing' ),
		'chat_thing_render_bot_id_field',
		'chat-thing',
		'chat_thing_main',
		array( 'label_for' => 'chat_thing_bot_id' )
	);

	add_settings_field(
		'chat_thing_config',
		__( 'Widget configuration', 'chat-thing' ),
		'chat_thing_render_config_field',
		'chat-thing',
		'chat_thing_main',
		array( 'label_for' => 'chat_thing_config' )
	);

	add_settings_field(
		'chat_thing_show_widget',
		__( 'Chat widget', 'chat-thing' ),
		'chat_thing_render_show_widget_field',
		'chat-thing',
		'chat_thing_main'
	);
}
add_action( 'admin_init', 'chat_thing_register_settings' );

/**
 * The Bot ID field.
 */
function chat_thing_render_bot_id_field() {
	$settings = chat_thing_get_settings();
	?>
	<input
		type="text"
		class="regular-text code"
		id="chat_thing_bot_id"
		name="<?php echo esc_attr( CHAT_THING_OPTION ); ?>[bot_id]"
		value="<?php echo esc_attr( $settings['bot_id'] ); ?>"
		placeholder="00000000-0000-0000-0000-000000000000"
		autocomplete="off"
		spellcheck="false"
	/>
	<p class="description">
		<?php esc_html_e( 'In Chat Thing, open your bot and click Embed. Your Bot ID is under "Other embed methods". You can also paste the whole widget code here: the ID and any configuration in it are picked out for you.', 'chat-thing' ); ?>
	</p>
	<?php
}

/**
 * The optional widget configuration box.
 */
function chat_thing_render_config_field() {
	$settings = chat_thing_get_settings();
	$json     = empty( $settings['config'] ) ? '' : wp_json_encode( $settings['config'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	?>
	<textarea
		class="large-text code"
		rows="6"
		id="chat_thing_config"
		name="<?php echo esc_attr( CHAT_THING_OPTION ); ?>[config]"
		spellcheck="false"
	><?php echo esc_textarea( (string) $json ); ?></textarea>
	<p class="description">
		<?php esc_html_e( 'Optional. Only needed if you turned on custom theming, a language or the first message preview for the chat button. In Chat Thing, click Embed and copy the Configuration JSON from "Other embed methods". Paste it again after changing those settings.', 'chat-thing' ); ?>
	</p>
	<?php
}

/**
 * The "show the widget" checkbox.
 */
function chat_thing_render_show_widget_field() {
	$settings = chat_thing_get_settings();
	?>
	<label for="chat_thing_show_widget">
		<input
			type="checkbox"
			id="chat_thing_show_widget"
			name="<?php echo esc_attr( CHAT_THING_OPTION ); ?>[show_widget]"
			value="1"
			<?php checked( $settings['show_widget'] ); ?>
		/>
		<?php esc_html_e( 'Show the chat button on every page of my site', 'chat-thing' ); ?>
	</label>
	<p class="description">
		<?php esc_html_e( 'Untick this if you only want the chat inside a page, using the shortcode below.', 'chat-thing' ); ?>
	</p>
	<?php
}

/**
 * Add Settings > Chat Thing.
 */
function chat_thing_add_settings_page() {
	add_options_page(
		__( 'Chat Thing', 'chat-thing' ),
		__( 'Chat Thing', 'chat-thing' ),
		'manage_options',
		'chat-thing',
		'chat_thing_render_settings_page'
	);
}
add_action( 'admin_menu', 'chat_thing_add_settings_page' );

/**
 * The settings page.
 */
function chat_thing_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p>
			<?php esc_html_e( 'Connect this site to a bot you have built in Chat Thing. The bot, its knowledge and its appearance are all managed in your Chat Thing account.', 'chat-thing' ); ?>
			<a href="https://chatthing.ai/app/auth/register" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'No account yet? Create one for free.', 'chat-thing' ); ?></a>
		</p>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'chat_thing' );
			do_settings_sections( 'chat-thing' );
			submit_button();
			?>
		</form>
		<h2><?php esc_html_e( 'Put the chat inside a page', 'chat-thing' ); ?></h2>
		<p>
			<?php esc_html_e( 'To show the chat inside a page or post, such as a help page, add this shortcode to it:', 'chat-thing' ); ?>
			<code>[chat_thing]</code>
		</p>
		<p>
			<?php esc_html_e( 'Change its height in pixels with', 'chat-thing' ); ?>
			<code>[chat_thing height="700"]</code>
		</p>
	</div>
	<?php
}

/**
 * Link to the settings page from the Plugins list.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function chat_thing_plugin_action_links( $links ) {
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'options-general.php?page=chat-thing' ) ),
		esc_html__( 'Settings', 'chat-thing' )
	);
	array_unshift( $links, $settings_link );

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'chat_thing_plugin_action_links' );

/**
 * Load the chat widget on the public site.
 *
 * The widget script is served by Chat Thing and reads the Bot ID and any
 * saved configuration from window.chatThingConfig. A config object already on
 * the page (from a theme or another snippet) is kept and wins.
 */
function chat_thing_enqueue_widget() {
	$settings = chat_thing_get_settings();

	if ( '' === $settings['bot_id'] || ! $settings['show_widget'] ) {
		return;
	}

	// No version: WordPress would add ?ver= to the URL, and the script is hosted
	// and updated by Chat Thing, which tells browsers to revalidate it on every
	// load. A query string must not be added to this URL.
	wp_enqueue_script(
		'chat-thing-widget',
		CHAT_THING_WIDGET_URL,
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Hosted by the service; see above.
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	// The hex flags keep the JSON from closing the script tag it sits in.
	$config = wp_json_encode(
		array_merge( $settings['config'], array( 'botId' => $settings['bot_id'] ) ),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);

	wp_add_inline_script(
		'chat-thing-widget',
		sprintf( 'window.chatThingConfig = Object.assign(%s, window.chatThingConfig || {});', $config ),
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'chat_thing_enqueue_widget' );

/**
 * [chat_thing] shows the chat inside a page, in an iframe.
 *
 * @param array|string $atts Shortcode attributes: height (pixels) and bot (a Bot ID, if different from the saved one).
 * @return string
 */
function chat_thing_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'height' => '600',
			'bot'    => '',
		),
		$atts,
		'chat_thing'
	);

	$settings = chat_thing_get_settings();
	$bot_id   = chat_thing_extract_bot_id( $atts['bot'] );
	$bot_id   = '' !== $bot_id ? $bot_id : $settings['bot_id'];

	if ( '' === $bot_id ) {
		// Tell the site owner what is missing, and show visitors nothing.
		return current_user_can( 'manage_options' )
			? '<p>' . esc_html__( 'Chat Thing: add your Bot ID under Settings > Chat Thing to show the chat here.', 'chat-thing' ) . '</p>'
			: '';
	}

	$height = max( 200, min( 2000, absint( $atts['height'] ) ) );

	return sprintf(
		'<iframe class="chat-thing-embed" src="%s" title="%s" width="100%%" height="%d" style="border:0;max-width:100%%;" loading="lazy" allow="clipboard-write; microphone"></iframe>',
		esc_url( CHAT_THING_APP_URL . '/bots/' . $bot_id . '/embed' ),
		esc_attr__( 'Chat', 'chat-thing' ),
		$height
	);
}
add_shortcode( 'chat_thing', 'chat_thing_shortcode' );

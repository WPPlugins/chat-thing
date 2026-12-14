=== Chat Thing – AI Chatbot & Customer Support Agent ===
Contributors: chatthing
Tags: chatbot, ai chatbot, AI, customer support, live chat
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free AI chatbot for WordPress, trained on your website, docs and files. It answers customer questions 24/7 from your own content. No code.

== Description ==

Chat Thing is an AI support agent that answers your visitors' questions using your own content: your website pages, documents, Notion pages, YouTube videos and more. This plugin adds a bot you have built in Chat Thing to your WordPress site.

You need a Chat Thing account. The Free plan needs no credit card and includes one bot, the website chat widget and 100,000 message tokens a month. Paid plans add more bots, a larger monthly allowance and more features. See [Chat Thing pricing](https://chatthing.ai/pricing).

= What the plugin does =

* Adds the Chat Thing chat button to every page of your site. No theme files to edit and no header and footer plugin to install.
* Adds a `[chat_thing]` shortcode that shows the chat inside a page or post, such as a help or contact page.
* Lets you paste either your Bot ID or the whole widget code. The plugin picks out the ID and any widget configuration in the code.

= What you manage in Chat Thing =

Everything about the bot itself is set up in your Chat Thing account, not in WordPress:

* What the bot knows. Add your website, files and other sources, and the bot answers from them.
* How the chat looks: colours, icon, greeting and example questions.
* What happens when the bot can't help. On paid plans it can hand the conversation to a person.
* Every conversation your visitors have, in one place.

On the Standard plan and above, the same bot can also answer on WhatsApp, Slack, Discord, Telegram and email, and by phone with a voice add-on.

= Set up in three steps =

1. Create a bot at [chatthing.ai](https://chatthing.ai) and add your content to it.
2. In Chat Thing, open the bot, click **Embed** and copy the **Bot ID**.
3. In WordPress, go to **Settings > Chat Thing**, paste the Bot ID and save.

The full guide is in the [Chat Thing docs](https://chatthing.ai/docs/channels/website/install).

== Installation ==

1. In your WordPress dashboard, go to **Plugins > Add Plugin** and search for "Chat Thing".
2. Click **Install Now**, then **Activate**.
3. Go to **Settings > Chat Thing**.
4. Paste your Bot ID and click **Save Changes**.
5. Open your site. The chat button is in the bottom corner of every page.

To show the chat inside one page, add the `[chat_thing]` shortcode to that page. Set the height in pixels with `[chat_thing height="700"]`.

== Frequently Asked Questions ==

= Do I need a Chat Thing account? =

Yes. The plugin connects your site to a bot you build in Chat Thing. You can start on the Free plan without a credit card.

= Is it free? =

The plugin is free. Chat Thing has a Free plan with one bot, the website chat widget and 100,000 message tokens a month. Larger allowances and extra features are on paid plans, listed on the [pricing page](https://chatthing.ai/pricing).

= Where do I find my Bot ID? =

Open your bot in Chat Thing and click **Embed** at the top right. The Bot ID is under **Other embed methods**. You can also copy the whole widget code from that dialog and paste it into the plugin's Bot ID box.

= How do I change how the chat looks? =

In Chat Thing, in your bot's web channel settings. Changes to the chat window itself, such as its greeting and example questions, appear on your site without touching WordPress.

The chat button is different. If you turn on custom theming, set a language or turn on the first message preview, those settings are part of the widget code. After changing them, click **Embed** in Chat Thing, copy the **Configuration JSON** and paste it into **Widget configuration** under **Settings > Chat Thing**.

= Can I show the chat on one page only? =

Yes. Go to **Settings > Chat Thing**, untick **Show the chat button on every page of my site** and add the `[chat_thing]` shortcode to the page you want.

= Can I use a different bot on one page? =

Yes. Pass its Bot ID to the shortcode: `[chat_thing bot="YOUR-BOT-ID"]`.

= The chat button doesn't appear. What should I check? =

Check the Bot ID is saved under **Settings > Chat Thing** and the box to show the chat button is ticked. If you use a caching plugin, clear its cache and reload the page.

= Does the plugin slow my site down? =

The widget script is loaded with `defer` in the footer, so it does not block your page from rendering.

== External services ==

This plugin connects your site to Chat Thing, a service run by Chat Thing Ltd. The chat cannot work without it: the bot, its knowledge and its answers all live in your Chat Thing account.

= What is loaded =

* When the chat button is switched on and a Bot ID is saved, every public page of your site loads the widget script from `https://chatthing.ai/chat-widget.js`. The script then loads the chat from `https://app.chatthing.ai` and from Chat Thing's API.
* A page that uses the `[chat_thing]` shortcode loads the chat in an iframe from `https://app.chatthing.ai`.

Nothing is loaded from Chat Thing until you save a Bot ID, or add the shortcode to a page with a `bot` value of its own. The plugin itself sends no data from your WordPress dashboard, and it does not send your WordPress users' details.

= What is sent, and when =

* When a visitor's browser loads the script or the iframe, Chat Thing receives the technical details any web request carries, such as the visitor's IP address, browser type and the page they are on, together with your Bot ID.
* When a visitor uses the chat, the messages they type, and anything they choose to give the bot, are sent to Chat Thing to produce an answer. Conversations are stored in your Chat Thing account.

= Terms and privacy =

* [Chat Thing Terms of Service](https://chatthing.ai/legal/terms)
* [Chat Thing Privacy Policy](https://chatthing.ai/legal/privacy)
* [Security and data handling](https://chatthing.ai/docs/account/security-and-data)

== Screenshots ==

1. The settings page: paste your Bot ID and save.
2. The Chat Thing chat button on a WordPress site.
3. A conversation in the chat window.

== Changelog ==

= 1.0.0 =
* First release: the chat widget on every page, and the `[chat_thing]` shortcode.

== Upgrade Notice ==

= 1.0.0 =
First release.

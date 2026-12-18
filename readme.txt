=== Polar Bear Traffic Sources ===
Contributors: abehnia
Tags: analytics, traffic sources, ai traffic, referrer, statistics
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See how many visitors come from ChatGPT, Perplexity, Gemini and other AI assistants, plus search, social, email and ads. Cookie-free.

== Description ==

**Polar Bear Traffic Sources** shows exactly where your visitors come from, with a clean dashboard inside WordPress. No Google Analytics account, no third-party services and no cookies are needed: everything is stored in your own database.

= See your AI traffic =

AI assistants are a fast-growing source of visitors, but most analytics tools lump them into "referral" or "direct". Polar Bear Traffic Sources gives them their own channel and tells you which assistant sent each visit:

* ChatGPT, Perplexity, Gemini, Claude, Copilot, DeepSeek, Grok, Meta AI, Mistral, You.com, Poe, Kimi, Qwen and more.
* Which pages AI assistants send people to.
* An "AI referrals over time" chart per assistant.

= Every channel, broken down =

* **Organic search:** Google, Bing, DuckDuckGo, Yandex, Yahoo, Baidu, Ecosia, Brave Search and more.
* **Social and messengers:** Instagram, LinkedIn, X, Facebook, Telegram, WhatsApp, Reddit, YouTube, TikTok, Pinterest, Threads and more.
* **Paid ads:** detected from click IDs (gclid, msclkid, ttclid…) or `utm_medium=cpc`.
* **Email**, **UTM campaigns**, **referring sites** and **direct** visits.
* Landing pages per channel, devices, and visitors, visits and pageviews compared with the previous period.

= Know which AI crawlers read your content =

See how often GPTBot, ClaudeBot, PerplexityBot, OAI-SearchBot, ChatGPT-User, Google's AI crawlers, Meta, ByteDance and others request your pages, and which pages they read most. Crawlers are grouped by purpose: model training, AI search indexing, and user-triggered fetches (a person asked the AI about your page).

= Privacy-friendly by design =

* No cookies and nothing stored in the visitor's browser beyond the current tab session.
* IP addresses are never stored. Unique visitors are counted with a one-way hash of IP + user agent + a key that changes every day, so visitors can't be followed across days.
* No data leaves your site. Suggested text is added to your privacy policy guide.

= Works with caching =

Visits are recorded by a ~1 KB script that sends one request per pageview to your site's REST API, so it keeps working with page caching plugins and CDNs.

= Smooth, minimal dashboard =

Curved line charts with hover details, sparklines, a date range picker (today by the hour, yesterday, 7, 30, 90 days or a custom range) and CSV export. Built without any external libraries.

= For developers =

The plugin is built to be extended. Useful hooks include:

* `pbctst_host_rules` and `pbctst_crawlers` filters: add or change sources and crawlers.
* `pbctst_classify` filter: change how a visit is classified.
* `pbctst_should_track` filter: skip specific pageviews.
* `pbctst_session_started` and `pbctst_pageview` actions: react to new visits.
* `pbctst_report` filter and the `pbctst:rendered` DOM event: add your own data and cards to the dashboard.
* `pbctst_settings_fields` action and `pbctst_sanitize_settings` filter: add settings.
* `pbctst_capability` filter: choose who can view the reports.
* In the browser, the `pbctst:session` DOM event and `sessionStorage.pbctst_sid` expose the current visit ID, and `PBCTST_Collector::get_session()` returns its source on the server, so you can attribute later actions such as purchases to a traffic source.

Polar Bear Traffic Sources is developed by Ali Behnia at [Polar Bear Creative](https://polarbearcreative.com).

== Installation ==

1. In your WordPress admin, go to **Plugins → Add New** and search for "Polar Bear Traffic Sources", or upload the plugin zip file.
2. Activate the plugin.
3. Open **Traffic Sources** in the admin menu. Data starts appearing as soon as people visit your site.

== Frequently Asked Questions ==

= Do I need a Google Analytics account or any other service? =

No. Everything runs inside your WordPress site and the data stays in your database.

= Does it set cookies? Do I need a cookie banner for it? =

The plugin sets no cookies and does not store IP addresses. It only uses the browser's sessionStorage for the current tab, to group pageviews into a visit. Whether you need consent depends on the laws that apply to your site, so check with your legal advisor.

= Why do some visits from Telegram, WhatsApp or other apps show as Direct? =

Many apps open links without telling the website where the visitor came from. Add UTM tags to the links you share, for example `?utm_source=telegram&utm_medium=social`, and those visits will be attributed correctly.

= Is traffic from Google's AI Overviews counted as AI? =

Google sends those visitors as regular Google search traffic, so they are counted under Organic Search → Google.

= Are my own visits counted? =

By default, logged-in users are ignored. You can change this in **Traffic Sources → Settings**.

= How do I add a source that isn't detected? =

Go to **Traffic Sources → Settings** and add a custom rule, one per line, for example `forum.example.org = social / Example Forum`. The channel can be ai, search, social, paid, email, referral, campaign or direct.

= Why are no crawler visits recorded? =

If your pages are served entirely from a page cache or a CDN, crawler requests never reach WordPress. Visitor tracking is not affected because it runs in the browser.

= The dashboard says it could not load stats. =

The dashboard reads data from the WordPress REST API. If a security plugin blocks the REST API, allow the `pbctst/v1` routes.

= How long is data kept? =

13 months by default. You can change this in the settings. Older data is removed automatically once a day.

= What happens to my data if I delete the plugin? =

Deleting the plugin from the Plugins screen removes its tables and settings. Deactivating it keeps your data.

== Screenshots ==

1. Dashboard overview: visitors, visits, pageviews and AI visits, with visits by channel over time.
2. AI assistants, search engines and social networks broken down by source.
3. Landing pages per channel and referring sites.
4. AI crawler activity and the pages AI bots read most.
5. Settings, including custom source rules.

== Changelog ==

= 1.0.1 =
* Renamed to Polar Bear Traffic Sources.
* The admin menu no longer sets a custom position.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.1 =
New name and admin menu position fix.

= 1.0.0 =
First release.

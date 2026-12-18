<?php
/**
 * Decides which channel (AI, search, social…) and source (ChatGPT, Google…)
 * a session belongs to, from click IDs, UTM tags and the referrer.
 *
 * @package PolarBearTrafficSources
 */

defined( 'ABSPATH' ) || exit;

/**
 * Traffic source classifier.
 */
class PBCTST_Classifier {

	/**
	 * Channel keys => labels, in display order.
	 *
	 * @return array
	 */
	public static function channels() {
		return array(
			'ai'       => __( 'AI Assistants', 'polar-bear-traffic-sources' ),
			'search'   => __( 'Organic Search', 'polar-bear-traffic-sources' ),
			'social'   => __( 'Social', 'polar-bear-traffic-sources' ),
			'paid'     => __( 'Paid Ads', 'polar-bear-traffic-sources' ),
			'email'    => __( 'Email', 'polar-bear-traffic-sources' ),
			'referral' => __( 'Referral', 'polar-bear-traffic-sources' ),
			'campaign' => __( 'Campaigns', 'polar-bear-traffic-sources' ),
			'direct'   => __( 'Direct', 'polar-bear-traffic-sources' ),
		);
	}

	/**
	 * Known referrer domains. Order matters: more specific entries come first.
	 * "name.*" matches any TLD (google.com, google.co.uk, google.de …).
	 * Each entry: domain => array( channel, source ).
	 *
	 * @return array
	 */
	public static function host_rules() {
		return array(
			// Google properties that are not web search.
			'gemini.google.com'                       => array( 'ai', 'Gemini' ),
			'bard.google.com'                         => array( 'ai', 'Gemini' ),
			'aistudio.google.com'                     => array( 'ai', 'Gemini' ),
			'notebooklm.google.com'                   => array( 'ai', 'NotebookLM' ),
			'mail.google.com'                         => array( 'email', 'Gmail' ),
			'news.google.com'                         => array( 'search', 'Google News' ),
			'edgeservices.bing.com'                   => array( 'ai', 'Copilot' ),

			// AI assistants and answer engines.
			'chatgpt.com'                             => array( 'ai', 'ChatGPT' ),
			'chat.openai.com'                         => array( 'ai', 'ChatGPT' ),
			'openai.com'                              => array( 'ai', 'ChatGPT' ),
			'perplexity.ai'                           => array( 'ai', 'Perplexity' ),
			'copilot.microsoft.com'                   => array( 'ai', 'Copilot' ),
			'copilot.cloud.microsoft'                 => array( 'ai', 'Copilot' ),
			'm365.cloud.microsoft'                    => array( 'ai', 'Copilot' ),
			'claude.ai'                               => array( 'ai', 'Claude' ),
			'deepseek.com'                            => array( 'ai', 'DeepSeek' ),
			'grok.com'                                => array( 'ai', 'Grok' ),
			'x.ai'                                    => array( 'ai', 'Grok' ),
			'meta.ai'                                 => array( 'ai', 'Meta AI' ),
			'chat.mistral.ai'                         => array( 'ai', 'Mistral' ),
			'you.com'                                 => array( 'ai', 'You.com' ),
			'phind.com'                               => array( 'ai', 'Phind' ),
			'poe.com'                                 => array( 'ai', 'Poe' ),
			'kimi.com'                                => array( 'ai', 'Kimi' ),
			'kimi.moonshot.cn'                        => array( 'ai', 'Kimi' ),
			'chat.qwen.ai'                            => array( 'ai', 'Qwen' ),
			'tongyi.aliyun.com'                       => array( 'ai', 'Qwen' ),
			'doubao.com'                              => array( 'ai', 'Doubao' ),
			'character.ai'                            => array( 'ai', 'Character.AI' ),
			'pi.ai'                                   => array( 'ai', 'Pi' ),
			'felo.ai'                                 => array( 'ai', 'Felo' ),
			'andisearch.com'                          => array( 'ai', 'Andi' ),
			'komo.ai'                                 => array( 'ai', 'Komo' ),

			// Email web clients.
			'outlook.live.com'                        => array( 'email', 'Outlook' ),
			'outlook.office.com'                      => array( 'email', 'Outlook' ),
			'outlook.office365.com'                   => array( 'email', 'Outlook' ),
			'mail.yahoo.com'                          => array( 'email', 'Yahoo Mail' ),
			'mail.proton.me'                          => array( 'email', 'Proton Mail' ),
			'mail.aol.com'                            => array( 'email', 'AOL Mail' ),
			'mail.yandex.ru'                          => array( 'email', 'Yandex Mail' ),
			'mail.zoho.com'                           => array( 'email', 'Zoho Mail' ),
			'icloud.com'                              => array( 'email', 'iCloud Mail' ),

			// Social networks and messengers.
			'facebook.com'                            => array( 'social', 'Facebook' ),
			'fb.me'                                   => array( 'social', 'Facebook' ),
			'fb.com'                                  => array( 'social', 'Facebook' ),
			'messenger.com'                           => array( 'social', 'Facebook' ),
			'instagram.com'                           => array( 'social', 'Instagram' ),
			'threads.net'                             => array( 'social', 'Threads' ),
			'threads.com'                             => array( 'social', 'Threads' ),
			't.co'                                    => array( 'social', 'X (Twitter)' ),
			'twitter.com'                             => array( 'social', 'X (Twitter)' ),
			'x.com'                                   => array( 'social', 'X (Twitter)' ),
			'linkedin.com'                            => array( 'social', 'LinkedIn' ),
			'lnkd.in'                                 => array( 'social', 'LinkedIn' ),
			'youtube.com'                             => array( 'social', 'YouTube' ),
			'youtu.be'                                => array( 'social', 'YouTube' ),
			't.me'                                    => array( 'social', 'Telegram' ),
			'telegram.org'                            => array( 'social', 'Telegram' ),
			'telegram.me'                             => array( 'social', 'Telegram' ),
			'whatsapp.com'                            => array( 'social', 'WhatsApp' ),
			'wa.me'                                   => array( 'social', 'WhatsApp' ),
			'reddit.com'                              => array( 'social', 'Reddit' ),
			'redd.it'                                 => array( 'social', 'Reddit' ),
			'pinterest.*'                             => array( 'social', 'Pinterest' ),
			'pin.it'                                  => array( 'social', 'Pinterest' ),
			'tiktok.com'                              => array( 'social', 'TikTok' ),
			'snapchat.com'                            => array( 'social', 'Snapchat' ),
			'quora.com'                               => array( 'social', 'Quora' ),
			'discord.com'                             => array( 'social', 'Discord' ),
			'discord.gg'                              => array( 'social', 'Discord' ),
			'bsky.app'                                => array( 'social', 'Bluesky' ),
			'mastodon.social'                         => array( 'social', 'Mastodon' ),
			'news.ycombinator.com'                    => array( 'social', 'Hacker News' ),
			'vk.com'                                  => array( 'social', 'VK' ),
			'tumblr.com'                              => array( 'social', 'Tumblr' ),
			'eitaa.com'                               => array( 'social', 'Eitaa' ),
			'rubika.ir'                               => array( 'social', 'Rubika' ),
			'virgool.io'                              => array( 'social', 'Virgool' ),
			'aparat.com'                              => array( 'social', 'Aparat' ),

			// Android apps send "android-app://<package>" as referrer.
			'com.google.android.googlequicksearchbox' => array( 'search', 'Google' ),
			'com.google.android.gm'                   => array( 'email', 'Gmail' ),
			'com.google.android.apps.bard'            => array( 'ai', 'Gemini' ),
			'com.openai.chatgpt'                      => array( 'ai', 'ChatGPT' ),
			'ai.perplexity.app.android'               => array( 'ai', 'Perplexity' ),
			'com.anthropic.claude'                    => array( 'ai', 'Claude' ),
			'org.telegram.messenger'                  => array( 'social', 'Telegram' ),
			'org.telegram.plus'                       => array( 'social', 'Telegram' ),
			'com.instagram.android'                   => array( 'social', 'Instagram' ),
			'com.facebook.katana'                     => array( 'social', 'Facebook' ),
			'com.twitter.android'                     => array( 'social', 'X (Twitter)' ),
			'com.linkedin.android'                    => array( 'social', 'LinkedIn' ),
			'com.reddit.frontpage'                    => array( 'social', 'Reddit' ),
			'com.whatsapp'                            => array( 'social', 'WhatsApp' ),

			// Search engines.
			'google.*'                                => array( 'search', 'Google' ),
			'bing.com'                                => array( 'search', 'Bing' ),
			'search.yahoo.com'                        => array( 'search', 'Yahoo' ),
			'yahoo.*'                                 => array( 'search', 'Yahoo' ),
			'duckduckgo.com'                          => array( 'search', 'DuckDuckGo' ),
			'yandex.*'                                => array( 'search', 'Yandex' ),
			'ya.ru'                                   => array( 'search', 'Yandex' ),
			'baidu.com'                               => array( 'search', 'Baidu' ),
			'ecosia.org'                              => array( 'search', 'Ecosia' ),
			'search.brave.com'                        => array( 'search', 'Brave Search' ),
			'startpage.com'                           => array( 'search', 'Startpage' ),
			'qwant.com'                               => array( 'search', 'Qwant' ),
			'naver.com'                               => array( 'search', 'Naver' ),
			'seznam.cz'                               => array( 'search', 'Seznam' ),
			'ask.com'                                 => array( 'search', 'Ask' ),
			'aol.com'                                 => array( 'search', 'AOL' ),
			'kagi.com'                                => array( 'search', 'Kagi' ),
			'mojeek.com'                              => array( 'search', 'Mojeek' ),
			'search.aol.com'                          => array( 'search', 'AOL' ),
		);
	}

	/**
	 * Known utm_source keywords that are not domains.
	 *
	 * @return array keyword => array( channel, source )
	 */
	public static function source_keywords() {
		return array(
			'chatgpt'    => array( 'ai', 'ChatGPT' ),
			'openai'     => array( 'ai', 'ChatGPT' ),
			'perplexity' => array( 'ai', 'Perplexity' ),
			'gemini'     => array( 'ai', 'Gemini' ),
			'bard'       => array( 'ai', 'Gemini' ),
			'copilot'    => array( 'ai', 'Copilot' ),
			'claude'     => array( 'ai', 'Claude' ),
			'deepseek'   => array( 'ai', 'DeepSeek' ),
			'grok'       => array( 'ai', 'Grok' ),
			'mistral'    => array( 'ai', 'Mistral' ),
			'facebook'   => array( 'social', 'Facebook' ),
			'fb'         => array( 'social', 'Facebook' ),
			'instagram'  => array( 'social', 'Instagram' ),
			'ig'         => array( 'social', 'Instagram' ),
			'twitter'    => array( 'social', 'X (Twitter)' ),
			'x'          => array( 'social', 'X (Twitter)' ),
			'linkedin'   => array( 'social', 'LinkedIn' ),
			'youtube'    => array( 'social', 'YouTube' ),
			'telegram'   => array( 'social', 'Telegram' ),
			'whatsapp'   => array( 'social', 'WhatsApp' ),
			'tiktok'     => array( 'social', 'TikTok' ),
			'reddit'     => array( 'social', 'Reddit' ),
			'pinterest'  => array( 'social', 'Pinterest' ),
			'threads'    => array( 'social', 'Threads' ),
			'google'     => array( 'search', 'Google' ),
			'bing'       => array( 'search', 'Bing' ),
			'yahoo'      => array( 'search', 'Yahoo' ),
			'duckduckgo' => array( 'search', 'DuckDuckGo' ),
			'yandex'     => array( 'search', 'Yandex' ),
			'newsletter' => array( 'email', 'Newsletter' ),
			'mailchimp'  => array( 'email', 'Mailchimp' ),
		);
	}

	/**
	 * Compiled regex rules cache.
	 *
	 * @var array|null
	 */
	private static $compiled = null;

	/**
	 * Rules from settings ("domain = channel / Source") go first,
	 * so the site owner can override or extend anything.
	 *
	 * @return array
	 */
	private static function rules() {
		if ( null !== self::$compiled ) {
			return self::$compiled;
		}
		$custom = self::parse_custom_rules( pbctst_settings()['custom_rules'] );

		/**
		 * Filters the referrer domain rules used to classify traffic.
		 * Earlier entries win. Format: 'domain' => array( channel, source name ).
		 *
		 * @param array $rules Domain rules.
		 */
		$rules    = apply_filters( 'pbctst_host_rules', array_merge( $custom, self::host_rules() ) );
		$compiled = array();
		foreach ( (array) $rules as $domain => $rule ) {
			if ( ! is_array( $rule ) || count( $rule ) < 2 ) {
				continue;
			}
			$domain = strtolower( trim( $domain ) );
			if ( '.*' === substr( $domain, -2 ) ) {
				$base  = preg_quote( substr( $domain, 0, -2 ), '/' );
				$regex = '/(^|\.)' . $base . '\.(com?\.)?[a-z]{2,3}$/';
			} else {
				$regex = '/(^|\.)' . preg_quote( $domain, '/' ) . '$/';
			}
			$compiled[] = array( $regex, $rule[0], $rule[1] );
		}
		self::$compiled = $compiled;
		return $compiled;
	}

	/**
	 * Parse the custom rules setting.
	 *
	 * @param string $text One rule per line: "example.com = social / Example".
	 * @return array domain => array( channel, source )
	 */
	public static function parse_custom_rules( $text ) {
		$rules    = array();
		$channels = self::channels();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || '#' === $line[0] || false === strpos( $line, '=' ) ) {
				continue;
			}
			list( $domain, $rest ) = array_map( 'trim', explode( '=', $line, 2 ) );
			$parts                 = array_map( 'trim', explode( '/', $rest, 2 ) );
			$channel               = strtolower( $parts[0] );
			if ( '' === $domain || ! isset( $channels[ $channel ] ) ) {
				continue;
			}
			$source           = isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : $domain;
			$rules[ $domain ] = array( $channel, substr( $source, 0, 64 ) );
		}
		return $rules;
	}

	/**
	 * Lower-case a host and strip common mobile/link-shim subdomains.
	 *
	 * @param string $host Host name.
	 * @return string
	 */
	public static function normalize_host( $host ) {
		$host = strtolower( trim( (string) $host, ". \t\n\r" ) );
		return preg_replace( '/^(www|m|l|lm|mobile|out)\./', '', $host );
	}

	/**
	 * Find the rule matching a host.
	 *
	 * @param string $host Host name.
	 * @return array|null array( channel, source )
	 */
	public static function match_host( $host ) {
		$host = self::normalize_host( $host );
		if ( '' === $host ) {
			return null;
		}
		foreach ( self::rules() as $r ) {
			if ( preg_match( $r[0], $host ) ) {
				return array( $r[1], $r[2] );
			}
		}
		return null;
	}

	/**
	 * Match a utm_source value, which may be a domain or a keyword.
	 *
	 * @param string $value utm_source value.
	 * @return array|null array( channel, source )
	 */
	public static function match_utm_source( $value ) {
		$value = strtolower( trim( $value ) );
		if ( '' === $value ) {
			return null;
		}
		$as_host = preg_replace( '#^https?://#', '', $value );
		$as_host = explode( '/', $as_host )[0];
		if ( false !== strpos( $as_host, '.' ) ) {
			$m = self::match_host( $as_host );
			if ( $m ) {
				return $m;
			}
		}
		$keywords = self::source_keywords();
		$key      = preg_replace( '/[^a-z0-9]/', '', explode( '.', $as_host )[0] );
		return isset( $keywords[ $key ] ) ? $keywords[ $key ] : null;
	}

	/**
	 * Classify a landing.
	 *
	 * @param string $referrer  document.referrer of the landing page.
	 * @param string $page_url  Full URL of the landing page (with query string).
	 * @param string $site_host Host of this site.
	 * @return array channel, source, referrer_host, utm_source, utm_medium, utm_campaign
	 */
	public static function classify( $referrer, $page_url, $site_host ) {
		/**
		 * Filters the classification of a new session.
		 *
		 * @param array  $result   channel, source, referrer_host, utm_source, utm_medium, utm_campaign.
		 * @param string $referrer Referrer URL.
		 * @param string $page_url Landing page URL.
		 */
		return apply_filters( 'pbctst_classify', self::detect( $referrer, $page_url, $site_host ), $referrer, $page_url );
	}

	/**
	 * Built-in classification logic.
	 *
	 * @param string $referrer  Referrer URL.
	 * @param string $page_url  Landing page URL.
	 * @param string $site_host Host of this site.
	 * @return array
	 */
	private static function detect( $referrer, $page_url, $site_host ) {
		$query = array();
		$qs    = wp_parse_url( $page_url, PHP_URL_QUERY );
		if ( $qs ) {
			parse_str( $qs, $query );
		}
		$q = function ( $k ) use ( $query ) {
			return isset( $query[ $k ] ) && is_string( $query[ $k ] ) ? substr( trim( $query[ $k ] ), 0, 150 ) : '';
		};

		$utm_source   = strtolower( $q( 'utm_source' ) );
		$utm_medium   = strtolower( $q( 'utm_medium' ) );
		$utm_campaign = $q( 'utm_campaign' );

		$ref_host = '';
		if ( $referrer ) {
			$ref_host = (string) wp_parse_url( $referrer, PHP_URL_HOST );
			$ref_host = self::normalize_host( $ref_host );
		}
		$site_host = self::normalize_host( $site_host );
		$internal  = '' !== $ref_host && ( $ref_host === $site_host || self::ends_with( $ref_host, '.' . $site_host ) );

		$result = array(
			'channel'       => 'direct',
			'source'        => '',
			'referrer_host' => $internal ? '' : substr( $ref_host, 0, 191 ),
			'utm_source'    => substr( $utm_source, 0, 100 ),
			'utm_medium'    => substr( $utm_medium, 0, 100 ),
			'utm_campaign'  => $utm_campaign,
		);
		$set    = function ( $channel, $source ) use ( &$result ) {
			$result['channel'] = $channel;
			$result['source']  = substr( (string) $source, 0, 64 );
			return $result;
		};

		$ref_match = ( '' !== $ref_host && ! $internal ) ? self::match_host( $ref_host ) : null;
		$utm_match = self::match_utm_source( $utm_source );

		// 1. Paid click IDs.
		if ( $q( 'gclid' ) || $q( 'gbraid' ) || $q( 'wbraid' ) || $q( 'dclid' ) ) {
			return $set( 'paid', 'Google Ads' );
		}
		if ( $q( 'msclkid' ) ) {
			return $set( 'paid', 'Microsoft Ads' );
		}
		if ( $q( 'ttclid' ) ) {
			return $set( 'paid', 'TikTok Ads' );
		}
		if ( $q( 'twclid' ) ) {
			return $set( 'paid', 'X Ads' );
		}
		if ( $q( 'li_fat_id' ) ) {
			return $set( 'paid', 'LinkedIn Ads' );
		}

		// 2. Paid by utm_medium.
		if ( $utm_medium && preg_match( '/^(cpc|ppc|cpm|cpv|cpa|paid|paid[_\- ]?(search|social|media)|display|banner|ads?|retargeting|sponsored)$/', $utm_medium ) ) {
			$name = $utm_match ? $utm_match[1] : ( $utm_source ? $utm_source : ( $ref_match ? $ref_match[1] : 'Unknown' ) );
			return $set( 'paid', $name );
		}

		// 3. AI always wins when either signal says AI (ChatGPT tags links with utm_source=chatgpt.com).
		if ( $utm_match && 'ai' === $utm_match[0] ) {
			return $set( 'ai', $utm_match[1] );
		}
		if ( $ref_match && 'ai' === $ref_match[0] ) {
			return $set( 'ai', $ref_match[1] );
		}

		// 4. Email by medium.
		if ( $utm_medium && preg_match( '/^(e[\-_]?mail|newsletter|mail)$/', $utm_medium ) ) {
			return $set( 'email', $utm_match ? $utm_match[1] : ( $utm_source ? $utm_source : 'Email' ) );
		}

		// 5. Other tagged traffic.
		if ( $utm_source ) {
			if ( $utm_match ) {
				$channel = $utm_match[0];
				if ( 'search' === $channel && $utm_medium && 'organic' !== $utm_medium ) {
					$channel = 'campaign';
				}
				return $set( $channel, $utm_match[1] );
			}
			if ( $utm_medium && preg_match( '/^(social|social[\-_]?(network|media)|sm|sns)$/', $utm_medium ) ) {
				return $set( 'social', $utm_source );
			}
			if ( $ref_match ) {
				return $set( $ref_match[0], $ref_match[1] );
			}
			return $set( 'campaign', $utm_source );
		}

		// 6. Plain referrer.
		if ( $ref_match ) {
			return $set( $ref_match[0], $ref_match[1] );
		}
		if ( '' !== $ref_host && ! $internal ) {
			return $set( 'referral', $ref_host );
		}

		return $set( 'direct', '' );
	}

	/**
	 * Rough device class from the user agent (+ touch points hint for iPadOS).
	 *
	 * @param string $ua           User agent.
	 * @param int    $touch_points navigator.maxTouchPoints.
	 * @return string desktop|mobile|tablet
	 */
	public static function device( $ua, $touch_points = 0 ) {
		if ( preg_match( '/iPad|Tablet|PlayBook|Silk|Kindle|Android(?!.*Mobi)/i', $ua ) ) {
			return 'tablet';
		}
		if ( preg_match( '/Mobi|iPhone|iPod|Windows Phone|Opera Mini|IEMobile/i', $ua ) ) {
			return 'mobile';
		}
		if ( false !== stripos( $ua, 'Macintosh' ) && (int) $touch_points > 1 ) {
			return 'tablet';
		}
		return 'desktop';
	}

	/**
	 * Whether a user agent belongs to a bot that should never count as a visit.
	 *
	 * @param string $ua User agent.
	 * @return bool
	 */
	public static function is_bot( $ua ) {
		if ( '' === trim( $ua ) ) {
			return true;
		}
		/**
		 * Filters whether a user agent is treated as a bot.
		 *
		 * @param bool   $is_bot Detected value.
		 * @param string $ua     User agent.
		 */
		return (bool) apply_filters( 'pbctst_is_bot', (bool) preg_match( '/bot\b|bot\/|crawl|spider|slurp|headless|phantomjs|puppeteer|playwright|selenium|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|facebookexternalhit|embedly|^whatsapp\/|python-|curl\/|wget|httpclient|java\/|go-http|okhttp|axios|node-fetch|scrapy|preview/i', $ua ), $ua );
	}

	/**
	 * Known AI (and major search) crawlers, matched by user agent.
	 * kind: training | search | user (fetched live because a person asked the AI) | engine
	 *
	 * @return array User-agent token => array( operator, kind ).
	 */
	public static function crawler_list() {
		/**
		 * Filters the crawler list. Earlier entries win.
		 *
		 * @param array $crawlers User-agent token => array( operator, kind ).
		 */
		return apply_filters(
			'pbctst_crawlers',
			array(
				'ChatGPT-User'          => array( 'OpenAI', 'user' ),
				'OAI-SearchBot'         => array( 'OpenAI', 'search' ),
				'GPTBot'                => array( 'OpenAI', 'training' ),
				'Claude-User'           => array( 'Anthropic', 'user' ),
				'Claude-SearchBot'      => array( 'Anthropic', 'search' ),
				'ClaudeBot'             => array( 'Anthropic', 'training' ),
				'anthropic-ai'          => array( 'Anthropic', 'training' ),
				'Perplexity-User'       => array( 'Perplexity', 'user' ),
				'PerplexityBot'         => array( 'Perplexity', 'search' ),
				'Gemini-Deep-Research'  => array( 'Google', 'user' ),
				'Google-CloudVertexBot' => array( 'Google', 'training' ),
				'MistralAI-User'        => array( 'Mistral', 'user' ),
				'DuckAssistBot'         => array( 'DuckDuckGo', 'user' ),
				'meta-externalfetcher'  => array( 'Meta', 'user' ),
				'meta-externalagent'    => array( 'Meta', 'training' ),
				'FacebookBot'           => array( 'Meta', 'training' ),
				'Bytespider'            => array( 'ByteDance', 'training' ),
				'Amazonbot'             => array( 'Amazon', 'search' ),
				'Applebot'              => array( 'Apple', 'search' ),
				'cohere-ai'             => array( 'Cohere', 'user' ),
				'YouBot'                => array( 'You.com', 'search' ),
				'CCBot'                 => array( 'Common Crawl', 'training' ),
				'AI2Bot'                => array( 'Allen AI', 'training' ),
				'Diffbot'               => array( 'Diffbot', 'training' ),
				'Timpibot'              => array( 'Timpi', 'training' ),
				'Googlebot'             => array( 'Google', 'engine' ),
				'bingbot'               => array( 'Microsoft', 'engine' ),
			)
		);
	}

	/**
	 * Find the crawler matching a user agent.
	 *
	 * @param string $ua User agent.
	 * @return array|null array( bot, operator, kind )
	 */
	public static function match_crawler( $ua ) {
		foreach ( (array) self::crawler_list() as $bot => $info ) {
			if ( false !== stripos( $ua, $bot ) ) {
				return array( $bot, $info[0], $info[1] );
			}
		}
		return null;
	}

	/**
	 * String ends-with helper (PHP 7.4 compatible).
	 *
	 * @param string $haystack Haystack.
	 * @param string $needle   Needle.
	 * @return bool
	 */
	private static function ends_with( $haystack, $needle ) {
		return '' !== $needle && substr( $haystack, -strlen( $needle ) ) === $needle;
	}
}

<?php
/**
 * WP-CLI command that fills a fresh WordPress with the site structure:
 * pages at the addresses from HANDOFF section 2, menus, languages and photos.
 *
 * Safe to run again: it finds what already exists and only adds what is missing.
 * For local copies, previews and the test copy only; never run it on the live site.
 *
 * @package Amour
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seed the site structure.
 */
class Amour_Seed_Command {

	/**
	 * Pages: slug => [ title, parent slug ]. Addresses from HANDOFF, section 2.
	 *
	 * @var array<string, array{0: string, 1: string}>
	 */
	const PAGES = array(
		'home'                => array( 'Home', '' ),
		'rooms'               => array( 'Rooms', '' ),
		'standard-queen-room' => array( 'Standard Queen Room', 'rooms' ),
		'deluxe-queen-room'   => array( 'Deluxe Queen Room', 'rooms' ),
		'superior-queen-room' => array( 'Superior Queen Room', 'rooms' ),
		'villa-eudora'        => array( 'Villa Eudora', '' ),
		'court-and-pool'      => array( 'Court and pool', '' ),
		'crete-guide'         => array( 'Crete guide', '' ),
		'questions'           => array( 'Questions and house rules', '' ),
		'contacts'            => array( 'Contact', '' ),
		'book'                => array( 'Book your stay', '' ),
		'about-us'            => array( 'About us', '' ),
		'privacy-policy'      => array( 'Privacy policy', '' ),
		'cookies'             => array( 'Cookies', '' ),
		'booking-terms'       => array( 'Booking terms', '' ),
		'thank-you'           => array( 'Thank you', '' ),
	);

	/**
	 * German addresses of the pages (decision 24.11, HANDOFF section 19). Polylang without Pro cannot give two
	 * languages the same address, so the German pages have German ones; the rooms keep theirs under /de/zimmer/.
	 * The German home page is /de/ (startseite, made in languages()).
	 *
	 * @var array<string, string>
	 */
	const GERMAN = array(
		'rooms'               => 'zimmer',
		'standard-queen-room' => 'standard-queen-room',
		'deluxe-queen-room'   => 'deluxe-queen-room',
		'superior-queen-room' => 'superior-queen-room',
		'villa-eudora'        => 'ferienvilla-eudora',
		'court-and-pool'      => 'tennisplatz-und-pool',
		'crete-guide'         => 'kreta-reisefuehrer',
		'questions'           => 'fragen',
		'contacts'            => 'kontakt',
		'book'                => 'buchen',
		'about-us'            => 'ueber-uns',
		'privacy-policy'      => 'datenschutz',
		'cookies'             => 'cookie-richtlinie',
		'booking-terms'       => 'buchungsbedingungen',
		'thank-you'           => 'danke',
	);

	/**
	 * Polish addresses of the pages (decision 25.11, HANDOFF section 19), Polish words as for German. Pages on one
	 * level may not share an address, so Contact is kontakt-z-nami (the German one is kontakt). The rooms keep
	 * theirs under /pl/pokoje/; the Polish home page is /pl/ (strona-glowna, made in languages()).
	 *
	 * @var array<string, string>
	 */
	const POLISH = array(
		'rooms'               => 'pokoje',
		'standard-queen-room' => 'standard-queen-room',
		'deluxe-queen-room'   => 'deluxe-queen-room',
		'superior-queen-room' => 'superior-queen-room',
		'villa-eudora'        => 'willa-eudora',
		'court-and-pool'      => 'kort-i-basen',
		'crete-guide'         => 'przewodnik-po-krecie',
		'questions'           => 'pytania',
		'contacts'            => 'kontakt-z-nami',
		'book'                => 'rezerwacja',
		'about-us'            => 'o-nas',
		'privacy-policy'      => 'polityka-prywatnosci',
		'cookies'             => 'polityka-cookies',
		'booking-terms'       => 'warunki-rezerwacji',
		'thank-you'           => 'dziekujemy',
	);

	/**
	 * The languages besides English (decisions 24.11 and 25.11): the Polylang language, the home page (title and
	 * address), the addresses of the other pages; their texts are in data/<code>.json.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	const TRANSLATIONS = array(
		'de' => array(
			'name'   => 'Deutsch',
			'locale' => 'de_DE',
			'flag'   => 'de',
			'order'  => 1,
			'home'   => array( 'Startseite', 'startseite' ),
			'pages'  => self::GERMAN,
		),
		'pl' => array(
			'name'   => 'Polski',
			'locale' => 'pl_PL',
			'flag'   => 'pl',
			'order'  => 2,
			'home'   => array( 'Strona główna', 'strona-glowna' ),
			'pages'  => self::POLISH,
		),
	);

	/**
	 * Menus: location => [ menu name, items ]. Item: [ label, page slug or "#anchor" on the home page,
	 * photo id from the boards (/_blob/<id>, see assets/manifest.csv), line under the photo ].
	 * Labels, photos and lines from the Menu-list board; footer labels from the footer on the boards.
	 *
	 * @var array<string, array{0: string, 1: array<int, array<int, string>>}>
	 */
	const MENUS = array(
		'primary'         => array(
			'Main',
			array(
				array( 'Rooms', 'rooms', 'd727d557c1b81f70ef2da9c77753cec0', 'Nine rooms, each with its own kitchen and terrace.' ),
				array( 'Villa Eudora', 'villa-eudora', '5a3bd934ace28fc571185ce354dcf308', 'Five bedrooms and its own pool, four minutes from the hotel.' ),
				array( 'A day at Amour', '#a-day-at-amour', 'deb2647ed7b0e40eb233a905c0be42ac', 'The breakfast basket, the court at sunset, evenings on the terraces.' ),
				array( 'Court and pool', 'court-and-pool', '94833f4f7f37f38c5ee6ed7578db4a52', 'Stone terraces, a pool and our own court among olive groves.' ),
				array( 'Crete guide', 'crete-guide', '6388b6418cdb641f6bd8e7b2792479ef', 'Beaches, villages and gorges, with drive times from the hotel.' ),
				array( 'About us', 'about-us', '16e92c844577adb7ca466250469281b0', 'Who looks after you in Almyrida.' ),
				array( 'Contact', 'contacts', 'eb955df83df1fb9544e16d9e70a299c1', 'Directions, phone and WhatsApp.' ),
			),
		),
		// Footer columns: the menu name is the column title on the site (boards About and Villa-v2-b).
		'footer-stay'     => array(
			'Stay',
			array(
				array( 'Rooms', 'rooms' ),
				array( 'Villa Eudora', 'villa-eudora' ),
				array( 'Court and pool', 'court-and-pool' ),
			),
		),
		'footer-discover' => array(
			'Discover',
			array(
				array( 'Crete guide', 'crete-guide' ),
				array( 'About us', 'about-us' ),
				array( 'FAQ', 'questions' ),
			),
		),
		'footer-villa'    => array(
			'The villa',
			array(
				array( 'The house', 'villa-eudora#the-house' ),
				array( 'Weddings and gatherings', 'villa-eudora#gatherings' ),
				array( 'Check dates', 'book' ),
			),
		),
		'footer-around'   => array(
			'Around',
			array(
				array( 'Court and pool at the hotel', 'court-and-pool' ),
				array( 'Crete guide', 'crete-guide' ),
				array( 'Questions', 'questions' ),
				array( 'Amour Relax Hotel', 'home' ),
			),
		),
		'legal'           => array(
			'Legal',
			array(
				array( 'Privacy', 'privacy-policy' ),
				array( 'Cookies', 'cookies' ),
				array( 'Terms', 'booking-terms' ),
			),
		),
	);

	/**
	 * Menu names used by earlier versions of this command, removed on the next run.
	 */
	const OLD_MENUS = array( 'Footer: Stay', 'Footer: Discover', 'Footer: legal links' );

	/**
	 * Fill the site with pages, menus, languages and photos.
	 *
	 * ## OPTIONS
	 *
	 * [--media=<dir>]
	 * : Folder with the photos from assets/images; manifest.csv is read from its parent folder.
	 *
	 * ## EXAMPLES
	 *
	 *     wp amour seed --media=/var/www/html/amour-assets/images
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Named arguments.
	 */
	public function __invoke( $args, $assoc_args ) {
		if ( 'production' === wp_get_environment_type() ) {
			WP_CLI::error( 'This command fills a site with structure and test content. It does not run on production.' );
		}

		$this->theme();
		$this->settings();
		$this->remove_default_content();
		$ids               = $this->pages();
		$ids['styleguide'] = $this->styleguide();
		$this->front_page( $ids['home'] );
		$this->languages( $ids );
		foreach ( array_keys( self::TRANSLATIONS ) as $lang ) {
			$this->translated_pages( $ids, $lang );
		}

		// Photos first: the menu items point at them.
		if ( ! empty( $assoc_args['media'] ) ) {
			$this->media( rtrim( $assoc_args['media'], '/' ) );
		}

		$this->menus( $ids );
		$this->hotel_settings();
		$this->home_content( $ids['home'] );
		$this->cards( $ids );
		$this->rooms( $ids );
		$this->villa( $ids['villa-eudora'] ?? 0 );
		$this->estate( $ids['court-and-pool'] ?? 0 );
		$this->guide( $ids['crete-guide'] ?? 0 );
		$this->faq_contact( $ids );
		$this->about_legal_thanks( $ids );
		$this->booking( $ids );
		$this->consent();
		$this->seo( $ids );
		$this->places();
		$this->home_map( $ids );
		$this->reviews( $ids );
		foreach ( array_keys( self::TRANSLATIONS ) as $lang ) {
			$this->translated_texts( $ids, $lang );
		}

		flush_rewrite_rules( false );
		WP_CLI::success( 'Site structure is in place.' );
	}

	/**
	 * Switch to the Amour theme (menu locations are stored per theme, so this goes first).
	 */
	private function theme() {
		if ( 'amour' === get_stylesheet() ) {
			return;
		}
		if ( ! wp_get_theme( 'amour' )->exists() ) {
			WP_CLI::error( 'The amour theme is not installed.' );
		}
		switch_theme( 'amour' );
		WP_CLI::log( 'Theme Amour' );
	}

	/**
	 * Basic settings: pretty addresses, site name, time zone.
	 */
	private function settings() {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		update_option( 'blogname', 'Amour Relax Hotel' );
		update_option( 'blogdescription', 'A nine-room hotel in Almyrida, Crete' );
		update_option( 'timezone_string', 'Europe/Athens' );
		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
		// Photos in one folder, not by year and month: the test copy gets its photos from a fill on GitHub and its
		// database from a fill on the Mac (docs/test-copy.md), and both must name the same files.
		update_option( 'uploads_use_yearmonth_folders', 0 );
	}

	/**
	 * Remove the sample post and page that come with WordPress.
	 */
	private function remove_default_content() {
		$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( $hello ) {
			wp_delete_post( $hello->ID, true );
		}
		$sample = get_page_by_path( 'sample-page' );
		if ( $sample ) {
			wp_delete_post( $sample->ID, true );
		}
	}

	/**
	 * Create the pages that are missing; publish the default privacy policy draft.
	 *
	 * @return array<string, int> Page ids by slug.
	 */
	private function pages() {
		$ids = array();
		foreach ( self::PAGES as $slug => $page ) {
			list( $title, $parent ) = $page;
			$path                   = $parent ? $parent . '/' . $slug : $slug;
			$existing               = get_page_by_path( $path );

			if ( $existing ) {
				if ( 'publish' !== $existing->post_status ) {
					wp_update_post(
						array(
							'ID'          => $existing->ID,
							'post_status' => 'publish',
							'post_title'  => $title,
						)
					);
				}
				$ids[ $slug ] = $existing->ID;
				continue;
			}

			$ids[ $slug ] = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $title,
					'post_name'   => $slug,
					'post_parent' => $parent ? $ids[ $parent ] : 0,
				),
				true
			);

			if ( is_wp_error( $ids[ $slug ] ) ) {
				WP_CLI::error( 'Could not create the page ' . $path . ': ' . $ids[ $slug ]->get_error_message() );
			}
			WP_CLI::log( 'Page /' . $path . '/' );
		}
		return $ids;
	}

	/**
	 * The styleguide page (theme template page-styleguide.php): private, so only logged-in editors see it.
	 *
	 * @return int Page id.
	 */
	private function styleguide() {
		$existing = get_page_by_path( 'styleguide' );
		if ( $existing ) {
			return $existing->ID;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'private',
				'post_title'  => 'Styleguide',
				'post_name'   => 'styleguide',
			)
		);
		WP_CLI::log( 'Page /styleguide/ (private)' );
		return $id;
	}

	/**
	 * Show the Home page at the root address.
	 *
	 * @param int $home_id Home page id.
	 */
	private function front_page( $home_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
		update_option( 'page_for_posts', 0 );
		update_option( 'wp_page_for_privacy_policy', (int) get_page_by_path( 'privacy-policy' )->ID );
	}

	/**
	 * Polylang: English by default at /, German at /de/, Polish at /pl/ (HANDOFF, section 1). Their other pages: translated_pages().
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function languages( $ids ) {
		if ( ! function_exists( 'PLL' ) || ! function_exists( 'pll_set_post_language' ) ) {
			WP_CLI::warning( 'Polylang is not active: languages skipped.' );
			return;
		}

		$model = PLL()->model;
		$known = wp_list_pluck( $this->language_list( $model ), 'slug' );

		$languages = array(
			array(
				'name'       => 'English',
				'slug'       => 'en',
				'locale'     => 'en_US',
				'rtl'        => false,
				'term_group' => 0,
				'flag'       => 'gb',
			),
		);
		foreach ( self::TRANSLATIONS as $code => $translation ) {
			$languages[] = array(
				'name'       => $translation['name'],
				'slug'       => $code,
				'locale'     => $translation['locale'],
				'rtl'        => false,
				'term_group' => $translation['order'],
				'flag'       => $translation['flag'],
			);
		}

		foreach ( $languages as $language ) {
			if ( in_array( $language['slug'], $known, true ) ) {
				continue;
			}
			$result = $this->add_language( $model, $language );
			if ( is_wp_error( $result ) ) {
				WP_CLI::error( 'Polylang: ' . $result->get_error_message() );
			}
			WP_CLI::log( 'Language ' . $language['name'] );
		}

		$model->clean_languages_cache();

		// WordPress's own German and Polish (month and day names in the booking calendar, dates): the language packs
		// from wordpress.org, as Polylang fetches them when a language is added in the admin.
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		foreach ( self::TRANSLATIONS as $translation ) {
			if ( in_array( $translation['locale'], get_available_languages(), true ) ) {
				continue;
			}
			if ( wp_download_language_pack( $translation['locale'] ) ) {
				WP_CLI::log( 'WordPress in ' . $translation['name'] );
			} else {
				WP_CLI::warning( 'The language pack ' . $translation['locale'] . ' could not be downloaded: month names stay in English.' );
			}
		}

		// Addresses: /de/… and /pl/…, no prefix for English; each home page lives at /de/ and /pl/
		// (redirect_lang: the front page address is the language code, not the page name); no redirects by browser language.
		$this->polylang_options(
			array(
				'default_lang'  => 'en',
				'force_lang'    => 1,
				'hide_default'  => true,
				'rewrite'       => true,
				'redirect_lang' => true,
				'browser'       => false,
			)
		);

		foreach ( $ids as $id ) {
			if ( ! pll_get_post_language( $id ) ) {
				pll_set_post_language( $id, 'en' );
			}
		}

		// A home page in each language, so that /de/ and /pl/ answer.
		foreach ( self::TRANSLATIONS as $code => $translation ) {
			if ( pll_get_post( $ids['home'], $code ) ) {
				continue;
			}
			$home = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $translation['home'][0],
					'post_name'   => $translation['home'][1],
				)
			);
			pll_set_post_language( $home, $code );
			pll_save_post_translations(
				array_merge(
					pll_get_post_translations( $ids['home'] ),
					array(
						'en'  => $ids['home'],
						$code => $home,
					)
				)
			);
			WP_CLI::log( 'Page /' . $code . '/' );
		}

		// Polylang caches each language with its home page. The cache was built before these home pages
		// existed, so without this /de/ shows a post list instead of the page on a fresh site.
		$model->clean_languages_cache();
	}

	/**
	 * The pages of a language (decisions 24.11 and 25.11): each page gets its translation at its address in that
	 * language (GERMAN, POLISH above), with the English title for now; translated_texts() gives it its title and texts.
	 * A translation without its own fields shows the English ones (amour_page_field()), and a legal page without
	 * its own text the English text (page-legal.php). Never changes a page that exists.
	 *
	 * @param array<string, int> $ids  Page ids by slug.
	 * @param string             $lang Language code, de or pl.
	 */
	private function translated_pages( $ids, $lang ) {
		if ( ! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_get_post' ) ) {
			return;
		}
		foreach ( self::TRANSLATIONS[ $lang ]['pages'] as $slug => $address ) {
			$id = $ids[ $slug ] ?? 0;
			if ( ! $id || pll_get_post( $id, $lang ) ) {
				continue;
			}
			$source = get_post( $id );
			$parent = $source->post_parent ? (int) pll_get_post( $source->post_parent, $lang ) : 0;
			$page   = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $source->post_title,
					'post_name'   => $address,
					'post_parent' => $parent,
					'menu_order'  => $source->menu_order,
				),
				true
			);
			if ( is_wp_error( $page ) ) {
				WP_CLI::warning( 'Page ' . $lang . '/' . $address . ': ' . $page->get_error_message() );
				continue;
			}
			pll_set_post_language( $page, $lang );
			pll_save_post_translations(
				array_merge(
					pll_get_post_translations( $id ),
					array(
						'en'  => $id,
						$lang => $page,
					)
				)
			);
			WP_CLI::log( 'Page ' . wp_make_link_relative( get_permalink( $page ) ) );
		}
		PLL()->model->clean_languages_cache();
	}

	/**
	 * Polylang languages across Polylang versions (3.7+ keeps them in $model->languages).
	 *
	 * @param object $model Polylang model.
	 * @return array
	 */
	private function language_list( $model ) {
		if ( isset( $model->languages ) && is_object( $model->languages ) && method_exists( $model->languages, 'get_list' ) ) {
			return $model->languages->get_list();
		}
		return $model->get_languages_list();
	}

	/**
	 * Save Polylang settings across Polylang versions (3.7+ has an options object that saves itself).
	 *
	 * @param array<string, mixed> $settings Settings by key.
	 */
	private function polylang_options( $settings ) {
		$options = PLL()->options;
		if ( is_object( $options ) && method_exists( $options, 'set' ) ) {
			foreach ( $settings as $key => $value ) {
				$result = $options->set( $key, $value );
				if ( is_wp_error( $result ) && $result->has_errors() ) {
					WP_CLI::warning( 'Polylang option ' . $key . ': ' . $result->get_error_message() );
				}
			}
			if ( method_exists( $options, 'save' ) ) {
				$options->save();
			}
			return;
		}
		update_option( 'polylang', array_merge( (array) get_option( 'polylang', array() ), $settings ) );
	}

	/**
	 * Add a Polylang language across Polylang versions.
	 *
	 * @param object $model    Polylang model.
	 * @param array  $language Language arguments.
	 * @return true|WP_Error
	 */
	private function add_language( $model, $language ) {
		if ( isset( $model->languages ) && is_object( $model->languages ) && method_exists( $model->languages, 'add' ) ) {
			return $model->languages->add( $language );
		}
		if ( method_exists( $model, 'add_language' ) ) {
			return $model->add_language( $language );
		}
		return new WP_Error( 'amour_polylang', 'This Polylang version has no known way to add a language.' );
	}

	/**
	 * Build the menus again from the list above and assign them to the theme locations: the English menus, and the
	 * German ones when the German pages are there (the same labels until the German texts, week 7; the links lead
	 * to the German pages). Polylang keeps the menu of each location per language.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function menus( $ids ) {
		$locations = get_theme_mod( 'nav_menu_locations', array() );

		foreach ( self::OLD_MENUS as $old ) {
			$old_menu = wp_get_nav_menu_object( $old );
			if ( $old_menu ) {
				wp_delete_nav_menu( $old_menu->term_id );
			}
		}

		$languages = array( 'en' => '' );
		foreach ( self::TRANSLATIONS as $code => $translation ) {
			if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_home_url' ) && pll_get_post( $ids['home'], $code ) ) {
				$languages[ $code ] = ' · ' . $translation['name'];
			}
		}
		// The footer shows a menu's name as its column title, so the menus of a language are named in it (Stay →
		// Wohnen, Pobyt); a name the dictionary does not know keeps the " · Deutsch" ending, as menu names must differ.
		$menu_name = function ( $name, $lang ) use ( $languages ) {
			if ( 'en' === $lang ) {
				return $name;
			}
			$translated = $this->translate( $name, $lang );
			return $translated !== $name ? $translated : $name . $languages[ $lang ];
		};

		$by_language = array();
		foreach ( $languages as $lang => $suffix ) {
			$page = static fn( $slug ) => 'en' === $lang ? (int) $ids[ $slug ] : (int) pll_get_post( $ids[ $slug ], $lang );
			$home = 'en' === $lang ? home_url( '/' ) : pll_home_url( $lang );

			foreach ( self::MENUS as $location => $menu ) {
				list( $name, $items ) = $menu;

				// The menu of an earlier seed, under its old name too (the German ones were "Stay · Deutsch").
				foreach ( array_unique( array( $name . $suffix, $menu_name( $name, $lang ) ) ) as $old_name ) {
					$existing = wp_get_nav_menu_object( $old_name );
					if ( $existing ) {
						wp_delete_nav_menu( $existing->term_id );
					}
				}
				$name    = $menu_name( $name, $lang );
				$menu_id = wp_create_nav_menu( $name );

				foreach ( $items as $position => $item ) {
					list( $label, $target ) = $item;
					$label                  = 'en' === $lang ? $label : $this->translate( $label, $lang );
					$data                   = array(
						'menu-item-title'    => $label,
						'menu-item-status'   => 'publish',
						'menu-item-position' => $position + 1,
					);
					if ( str_starts_with( $target, '#' ) ) {
						$data['menu-item-type'] = 'custom';
						$data['menu-item-url']  = $home . $target;
					} elseif ( str_contains( $target, '#' ) ) {
						// A section of another page, e.g. villa-eudora#the-house (the section ids come with the page).
						list( $slug, $anchor )  = explode( '#', $target, 2 );
						$data['menu-item-type'] = 'custom';
						$data['menu-item-url']  = get_permalink( $page( $slug ) ) . '#' . $anchor;
					} else {
						if ( ! $page( $target ) ) {
							continue;
						}
						$data['menu-item-type']      = 'post_type';
						$data['menu-item-object']    = 'page';
						$data['menu-item-object-id'] = $page( $target );
					}
					$item_id = wp_update_nav_menu_item( $menu_id, 0, $data );

					// WordPress drops a label equal to the page's title and then shows whatever the page is called;
					// the pages get their full names further down (Cookies becomes Cookie policy). Keep the board's label.
					if ( 'post_type' === $data['menu-item-type'] && ! is_wp_error( $item_id ) ) {
						wp_update_post(
							array(
								'ID'         => $item_id,
								'post_title' => $label,
							)
						);
					}

					// Photo in the arch and the line under it (Menu-list board).
					if ( isset( $item[3] ) && function_exists( 'update_field' ) && ! is_wp_error( $item_id ) ) {
						$photo = $this->attachment_by_blob( $item[2] );
						if ( $photo ) {
							update_field( 'field_amour_menu_photo', $photo, $item_id );
						}
						update_field( 'field_amour_menu_line', 'en' === $lang ? $item[3] : $this->translate( $item[3], $lang ), $item_id );
					}
				}

				$by_language[ $location ][ $lang ] = $menu_id;
				WP_CLI::log( 'Menu ' . $name );
			}
		}

		set_theme_mod( 'nav_menu_locations', array_merge( $locations, array_map( static fn( $menus ) => $menus['en'], $by_language ) ) );

		if ( function_exists( 'PLL' ) ) {
			$nav_menus                     = (array) ( PLL()->options['nav_menus'] ?? array() );
			$nav_menus[ get_stylesheet() ] = $by_language;
			$this->polylang_options( array( 'nav_menus' => $nav_menus ) );
		}
	}

	/**
	 * Import the photos (WebP and JPG) and videos (MP4) with alt text and notes from assets/manifest.csv.
	 * Logos, maps and patterns are theme files.
	 *
	 * @param string $dir Folder with the photos.
	 */
	private function media( $dir ) {
		$manifest = dirname( $dir ) . '/manifest.csv';
		if ( ! is_readable( $manifest ) ) {
			WP_CLI::warning( 'No manifest at ' . $manifest . ': photos skipped.' );
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$rows   = array_map( 'str_getcsv', file( $manifest, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) );
		$header = array_shift( $rows );
		$added  = 0;

		foreach ( $rows as $cells ) {
			if ( count( $cells ) !== count( $header ) ) {
				continue;
			}
			$row = array_combine( $header, $cells );
			if ( ! in_array( $row['type'], array( 'webp', 'jpg', 'mp4' ), true ) ) {
				continue;
			}

			$name = basename( $row['file'] );
			$file = $dir . '/' . $name;
			if ( ! is_readable( $file ) || $this->attachment_by_source( $name ) ) {
				continue;
			}

			$tmp = wp_tempnam( $name );
			copy( $file, $tmp );
			$id = media_handle_sideload(
				array(
					'name'     => $name,
					'tmp_name' => $tmp,
				),
				0,
				null,
				array( 'post_content' => $row['note'] )
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $name . ': ' . $id->get_error_message() );
				continue;
			}

			// The manifest can list several alts for one file (one per use); the first one is the general one.
			$alt = trim( explode( ' | ', $row['alt_en'] )[0] );
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			update_post_meta( $id, '_amour_source', $name );
			update_post_meta( $id, '_amour_blob', $row['blob_id'] );
			++$added;
		}

		WP_CLI::log( 'Photos added: ' . $added );
	}

	/**
	 * Find a photo imported earlier from the same file.
	 *
	 * @param string $name File name.
	 * @return int Attachment id or 0.
	 */
	private function attachment_by_source( $name ) {
		return $this->attachment_by_meta( '_amour_source', $name );
	}

	/**
	 * Find a photo by its id on the boards (/_blob/<id>).
	 *
	 * @param string $blob Board id.
	 * @return int Attachment id or 0.
	 */
	private function attachment_by_blob( $blob ) {
		return $this->attachment_by_meta( '_amour_blob', $blob );
	}

	/**
	 * "Hotel" settings page: only what is already public — the social links of the old site and the Booking.com
	 * score (docs/09, section 2), the place name and the villa score from the boards, contacts, address and the hotel
	 * licence from public pages. Company details and the villa licence stay empty until the hosts give them.
	 * Never overwrites a value.
	 */
	private function hotel_settings() {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}

		// Phone, email and the map link as on the old site (amourrelaxhotel.com, 25.11); the address as on Google Maps,
		// the licence number and the Booking.com pages as Booking.com lists them (30.11); WhatsApp on the same mobile
		// number. For now, until the hosts confirm them in the questionnaire (open questions 21, 22 and 31).
		$simple = array(
			'field_amour_place'               => array( 'amour_place', 'Almyrida, Crete' ),
			'field_amour_booking_score'       => array( 'amour_booking_score', '9.1' ),
			'field_amour_villa_booking_score' => array( 'amour_villa_booking_score', '9.5' ),
			'field_amour_phone'               => array( 'amour_phone', '+30 697 333 8667' ),
			'field_amour_whatsapp'            => array( 'amour_whatsapp', '+30 697 333 8667' ),
			'field_amour_email'               => array( 'amour_email', 'info.amourhotel@gmail.com' ),
			'field_amour_address'             => array( 'amour_address', 'Epar.Od. Kalivon-Kefalas, Almyrida 730 08, Crete, Greece' ),
			'field_amour_maps_url'            => array( 'amour_maps_url', 'https://maps.app.goo.gl/wmRV75BGYVUVA2f88' ),
			'field_amour_mhte_hotel'          => array( 'amour_mhte_hotel', '1359042' ),
			'field_amour_booking_url'         => array( 'amour_booking_url', 'https://www.booking.com/hotel/gr/amour-relax.html' ),
			'field_amour_villa_booking_url'   => array( 'amour_villa_booking_url', 'https://www.booking.com/hotel/gr/eudora-luxury-stone-villa-close-to-beach.html' ),
		);
		foreach ( $simple as $key => $field ) {
			if ( ! get_field( $field[0], 'option' ) ) {
				update_field( $key, $field[1], 'option' );
			}
		}

		if ( get_field( 'amour_social', 'option' ) ) {
			return;
		}
		update_field(
			'field_amour_social',
			array(
				array(
					'field_amour_social_label'   => 'Instagram',
					'field_amour_social_url'     => 'https://www.instagram.com/amourrelax/',
					'field_amour_social_in_menu' => 1,
				),
				array(
					'field_amour_social_label'   => 'Facebook',
					'field_amour_social_url'     => 'https://m.facebook.com/people/Amour-Relax-Hotel/61561312883178/',
					'field_amour_social_in_menu' => 1,
				),
				array(
					'field_amour_social_label'   => 'TikTok',
					'field_amour_social_url'     => 'https://www.tiktok.com/@amourrelax',
					'field_amour_social_in_menu' => 0,
				),
			),
			'option'
		);
		WP_CLI::log( 'Hotel settings: social links' );
	}

	/**
	 * Home page fields with the texts and pictures of the boards Main-v2 and Main-v2-b.
	 * Fills only empty fields, so edits in the admin survive a new run.
	 *
	 * @param int $home_id Home page id.
	 */
	private function home_content( $home_id ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		$values = array(
			'field_amour_home_hero_line'        => 'A nine-room hotel with its own court, among olive groves above Almyrida bay, Crete.',
			'field_amour_home_hero_note'        => 'Open from March to October.',
			'field_amour_home_hero_video_label' => 'Drone view of Amour Relax Hotel among olive groves above Almyrida bay',
			'field_amour_home_hero_poster'      => $this->attachment_by_blob( 'e9a2a1196453b8875bd0d496802f1fb9' ),
			'field_amour_home_hero_video'       => $this->attachment_by_blob( 'b0bf041382d31b29afb9ccc9eb79bcef' ),
			'field_amour_home_hero_video_phone' => $this->attachment_by_blob( 'b0bf041382d31b29afb9ccc9eb79bcef-phone' ),
			'field_amour_home_phrase'           => 'Nine rooms among olive groves. Your own kitchen, your own terrace, your own slow morning.',
			'field_amour_home_estate_label'     => 'The estate',
			'field_amour_home_estate_title'     => 'Stone terraces among olive groves',
			'field_amour_home_estate_photo'     => $this->attachment_by_blob( 'c7c14ed99aa8d9c4132d959c37050de9' ),
			'field_amour_home_day_title'        => 'A day at Amour',
			'field_amour_home_day_frames'       => $this->day_frames(),
			'field_amour_home_rooms_title'      => "Stay like\nyou live here",
			'field_amour_home_villa_words'      => "Room for\neveryone",
			'field_amour_home_villa_captions'   => "The villa next door\n4 minutes from the hotel",
			'field_amour_home_villa_title'      => "Five bedrooms,\none long table",
			'field_amour_home_villa_meta'       => 'Up to 11 guests · own pool · 256 m²',
			'field_amour_home_villa_button'     => 'Discover the villa',
			'field_amour_home_villa_link'       => 'Weddings and gatherings',
			'field_amour_home_reviews_title'    => 'Guest reviews',
			'field_amour_home_direct_label'     => 'Book direct',
			'field_amour_home_direct_title'     => 'Same price, straight to us',
			'field_amour_home_direct_text'      => 'The same price as on Booking.com, with the hosts a message away.',
			'field_amour_home_direct_link'      => array(
				'title'  => 'Check dates',
				'url'    => '#book',
				'target' => '',
			),
			'field_amour_home_direct_photo'     => $this->attachment_by_blob( '16e92c844577adb7ca466250469281b0' ),
		);
		foreach ( $values as $key => $value ) {
			$field = acf_get_field( $key );
			if ( $value && $field && ! get_field( $field['name'], $home_id, false ) ) {
				update_field( $key, $value, $home_id );
			}
		}
		WP_CLI::log( 'Home page: texts and pictures' );
	}

	/**
	 * A day at Amour: the five frames of the board Main-v2 (photo, time of day, line, focus).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function day_frames() {
		$frames = array(
			array( '5cb390922657fafc5eb5043328074546', 'Morning', 'A basket from the village bakery at your door, coffee on your own terrace.', '42% 50%' ),
			array( '16175242e07136a77226dd8cb574b487', 'Midday', 'Then the island: Seitan Limania, Arkadi, the White Mountains.', '50% 50%' ),
			array( 'deb2647ed7b0e40eb233a905c0be42ac', 'Golden hour', 'Back when the light turns gold. The court is yours.', '50% 45%' ),
			array( '3d4fe371301d6eb1243e6659e55b94e1', 'Sunset', 'The sky turns pink over the bay.', '50% 50%' ),
			array( '3e03be045ef749e0d13cdb0ef58aa776', 'Evening', 'The stone wall glows by the pool, and the wine is Cretan.', '50% 60%' ),
		);
		$rows   = array();
		foreach ( $frames as $frame ) {
			$photo = $this->attachment_by_blob( $frame[0] );
			if ( ! $photo ) {
				continue;
			}
			$rows[] = array(
				'field_amour_home_day_photo' => $photo,
				'field_amour_home_day_label' => $frame[1],
				'field_amour_home_day_line'  => $frame[2],
				'field_amour_home_day_focus' => $frame[3],
			);
		}
		return $rows;
	}

	/**
	 * Cards of the rooms and the villa, as on the board Main-v2 (rooms grid). Prices stay empty:
	 * they are filled in at the content stage, the site shows "from €[price]" until then.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function cards( $ids ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		// The card fields attach to the pages under /rooms/ and the villa page. On a fresh site those pages are
		// created by this very run, after the fields were set up, so set them up again now that the pages exist.
		if ( function_exists( 'amour_register_card_fields' ) ) {
			amour_register_card_fields();
		}
		$fact  = static fn( $icon, $text ) => array(
			'field_amour_card_fact_icon' => $icon,
			'field_amour_card_fact_text' => $text,
		);
		$cards = array(
			'standard-queen-room' => array( 'Standard', array( $fact( 'area', '20 m²' ), $fact( 'guests', '2' ) ), '80e77fe1010b549279e89e9a35d5b698', '2b59c90b2750bdb3ac2476355da8d974' ),
			'deluxe-queen-room'   => array( 'Deluxe', array( $fact( 'area', '32 m²' ), $fact( 'water', 'Pool view' ) ), 'fd095be6630808380801bf1a11f4b2b1', 'd727d557c1b81f70ef2da9c77753cec0' ),
			'superior-queen-room' => array( 'Superior', array( $fact( 'water', 'Sea view' ), $fact( 'guests', '2' ) ), 'c52dc0b422d93e5648121425daaa19a4', '0b0dc5985e0129c7969b7aad231dd75f' ),
			'villa-eudora'        => array( 'Villa Eudora', array( $fact( 'bed', '5' ), $fact( 'guests', '11' ), $fact( 'water', 'Own pool' ) ), '8c07121482921ffe3be6f861ce5e82fe', '2aac80822b69d3836096e30d8c7de6da' ),
		);
		// Order of the rooms in lists and on the home page: Standard, Deluxe, Superior (Page attributes → Order).
		$order = 0;
		foreach ( array_keys( $cards ) as $slug ) {
			if ( ! empty( $ids[ $slug ] ) && 'villa-eudora' !== $slug && 0 === (int) get_post_field( 'menu_order', $ids[ $slug ] ) ) {
				wp_update_post(
					array(
						'ID'         => $ids[ $slug ],
						'menu_order' => ++$order,
					)
				);
			}
		}
		// The translated rooms: on a fresh site they are made (translated_pages()) before this order is set, so a translated room
		// without its own order takes the English one; otherwise they would stand in the order of their titles.
		foreach ( array_keys( $cards ) as $slug ) {
			if ( empty( $ids[ $slug ] ) || ! function_exists( 'pll_get_post_translations' ) ) {
				continue;
			}
			$english = (int) get_post_field( 'menu_order', $ids[ $slug ] );
			foreach ( pll_get_post_translations( $ids[ $slug ] ) as $translation ) {
				if ( (int) $translation !== (int) $ids[ $slug ] && 0 === (int) get_post_field( 'menu_order', $translation ) && $english ) {
					wp_update_post(
						array(
							'ID'         => (int) $translation,
							'menu_order' => $english,
						)
					);
				}
			}
		}

		foreach ( $cards as $slug => $card ) {
			$id = $ids[ $slug ] ?? 0;
			if ( ! $id || get_field( 'card_name', $id, false ) ) {
				continue;
			}
			update_field( 'field_amour_card_name', $card[0], $id );
			update_field( 'field_amour_card_facts', $card[1], $id );
			update_field( 'field_amour_card_photo', $this->attachment_by_blob( $card[2] ), $id );
			update_field( 'field_amour_card_photo_hover', $this->attachment_by_blob( $card[3] ), $id );
		}
		WP_CLI::log( 'Cards: rooms and villa' );
	}

	/**
	 * Reviews: the five placeholders of the board Main-v2-b, in square brackets, until the real ones from
	 * Booking.com are copied in word for word. Never made up (CLAUDE.md, HANDOFF section 19).
	 * Runs only when there are no reviews yet.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function reviews( $ids ) {
		if ( ! function_exists( 'update_field' ) || ! post_type_exists( 'amour_review' ) ) {
			return;
		}
		$any = get_posts(
			array(
				'post_type'      => 'amour_review',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $any ) {
			return;
		}
		$reviews = array(
			array( 'deluxe-queen-room', '[A real review from Booking.com, word for word: about the court and an early game before breakfast.]' ),
			array( 'superior-queen-room', '[A real review, word for word: about the kitchen, the terrace and slow mornings.]' ),
			array( 'standard-queen-room', '[A real review, word for word: about the hosts and their tips for the area.]' ),
			array( 'deluxe-queen-room', '[A real review, word for word: about the walk down to Almyrida beach and the tavernas.]' ),
			array( 'villa-eudora', '[A real review from a family or group at Villa Eudora, word for word.]' ),
		);
		foreach ( $reviews as $i => $review ) {
			$id = wp_insert_post(
				array(
					'post_type'   => 'amour_review',
					'post_status' => 'publish',
					'post_title'  => '[Name]',
					'menu_order'  => $i + 1,
				)
			);
			update_field( 'field_amour_review_text', $review[1], $id );
			update_field( 'field_amour_review_room', $ids[ $review[0] ] ?? 0, $id );
			update_field( 'field_amour_review_home', 1, $id );
		}
		WP_CLI::log( 'Reviews: placeholders from the board' );
	}

	/**
	 * Room pages (data/rooms.json, from the boards Room-standard, Room-deluxe and Room-superior): label, line,
	 * photos with captions, description and details; and in Hotel settings the rules for every room and the
	 * location card of the room map.
	 * Fills only empty pages, so edits in the admin survive a new run.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function rooms( $ids ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		if ( function_exists( 'amour_register_room_fields' ) ) {
			amour_register_room_fields(); // the room pages may have been created by this very run
		}
		$data = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/rooms.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		if ( ! get_field( 'amour_location_title', 'option' ) ) {
			update_field( 'field_amour_location_title', 'Almyrida, Crete', 'option' );
			update_field( 'field_amour_location_text', 'Above the bay of Almyrida in Apokoronas, between Chania and Rethymno.', 'option' );
			update_field(
				'field_amour_location_near',
				array_map(
					static fn( $near ) => array(
						'field_amour_location_near_place' => $near[0],
						'field_amour_location_near_value' => $near[1],
					),
					array( array( 'Almyrida beach', '1.2 km on foot' ), array( 'Chania old town', '40 min' ), array( 'Rethymno', '55 min' ), array( 'Chania airport', '[… min]' ) )
				),
				'option'
			);
		}

		if ( ! get_field( 'amour_checkin', 'option' ) ) {
			update_field( 'field_amour_checkin', '14:00', 'option' );
			update_field( 'field_amour_checkout', '11:00', 'option' );
			update_field(
				'field_amour_stay_rules',
				array_map(
					static fn( $rule ) => array(
						'field_amour_stay_rule_label' => $rule['label'],
						'field_amour_stay_rule_value' => $rule['value'],
					),
					$data['stay']
				),
				'option'
			);
		}

		foreach ( $data['rooms'] as $slug => $room ) {
			$id = $ids[ $slug ] ?? 0;
			// The price from, as on the old site (25.11): until the hosts confirm it in the questionnaire.
			if ( $id && ! empty( $room['price_from'] ) && ! get_field( 'price_from', $id, false ) ) {
				update_field( 'field_amour_price_from', $room['price_from'], $id );
			}
			if ( $id && ! get_field( 'list_name', $id, false ) ) {
				update_field( 'field_amour_room_list_name', $room['list']['name'], $id );
				update_field( 'field_amour_room_list_text', $room['list']['text'], $id );
				update_field(
					'field_amour_room_list_facts',
					array_map(
						static fn( $fact ) => array(
							'field_amour_room_list_fact_label' => $fact['label'],
							'field_amour_room_list_fact_value' => $fact['value'],
						),
						$room['list']['facts']
					),
					$id
				);
			}
			if ( ! $id || get_field( 'room_kicker', $id, false ) ) {
				continue;
			}
			update_field( 'field_amour_room_kicker', $room['kicker'], $id );
			update_field( 'field_amour_room_meta', $room['meta'], $id );
			update_field( 'field_amour_room_cue', 'Scroll to see the room', $id );
			update_field( 'field_amour_room_details_title', 'Room details', $id );
			update_field( 'field_amour_room_desc_label', 'The room', $id );
			update_field( 'field_amour_room_description', $room['description'], $id );
			$photos = array();
			foreach ( $room['photos'] as $photo ) {
				$photo_id = $this->attachment_by_blob( $photo['blob'] );
				if ( $photo_id ) {
					$photos[] = array(
						'field_amour_room_photo'         => $photo_id,
						'field_amour_room_photo_caption' => $photo['caption'],
						'field_amour_room_photo_shape'   => $photo['shape'],
					);
				}
			}
			update_field( 'field_amour_room_gallery', $photos, $id );
			update_field(
				'field_amour_room_facts',
				array_map(
					static fn( $fact ) => array(
						'field_amour_room_fact_label' => $fact['label'],
						'field_amour_room_fact_value' => $fact['value'],
					),
					$room['facts']
				),
				$id
			);
		}
		$this->rooms_page( $ids['rooms'] ?? 0, $data['page'] );
		WP_CLI::log( 'Rooms: pages and stay rules' );
	}

	/**
	 * The Rooms page (board Rooms): opening, In every room, families and groups, Good to know. Only when empty.
	 *
	 * @param int                  $id   Rooms page id.
	 * @param array<string, mixed> $page Texts from data/rooms.json.
	 */
	private function rooms_page( $id, $page ) {
		if ( ! $id || get_field( 'rooms_title', $id, false ) ) {
			return;
		}
		if ( function_exists( 'amour_register_rooms_page_fields' ) ) {
			amour_register_rooms_page_fields();
		}
		$pairs  = static fn( $rows, $key ) => array_map(
			static fn( $row ) => array(
				$key . '_label' => $row['label'],
				$key . '_value' => $row['value'],
			),
			$rows
		);
		$values = array(
			'field_amour_rooms_title'          => $page['title'],
			'field_amour_rooms_text'           => $page['text'],
			'field_amour_rooms_every_title'    => $page['every_title'],
			'field_amour_rooms_every'          => array_map( static fn( $line ) => array( 'field_amour_rooms_every_text' => $line ), $page['every'] ),
			'field_amour_rooms_family_title'   => $page['family']['title'],
			'field_amour_rooms_family_text'    => $page['family']['text'],
			'field_amour_rooms_family_facts'   => $pairs( $page['family']['facts'], 'field_amour_rooms_family_fact' ),
			'field_amour_rooms_family_bg'      => $this->attachment_by_blob( $page['family']['bg'] ),
			'field_amour_rooms_family_photo'   => $this->attachment_by_blob( $page['family']['photo'] ),
			'field_amour_rooms_family_caption' => $page['family']['caption'],
			'field_amour_rooms_know_title'     => $page['know_title'],
			'field_amour_rooms_know'           => array_map(
				static fn( $note ) => array(
					'field_amour_rooms_know_label'  => $note['label'],
					'field_amour_rooms_know_figure' => $note['figure'],
					'field_amour_rooms_know_text'   => $note['text'],
				),
				$page['know']
			),
		);
		foreach ( $values as $key => $value ) {
			update_field( $key, $value, $id );
		}
	}

	/**
	 * The villa page (data/villa.json, from design/generators/gen_villa.py and the boards Villa-v2, Villa-v2-b):
	 * the room fields (first screen, photos, the house, details with the villa's own stay rules) and the villa's
	 * own (bedrooms, floor by floor, weddings and gatherings, the map card). Only when the page is empty.
	 * The bedroom photos are the villa's own, from its listing on pafos-ike.gr (11.12), until the villa bedrooms are shot.
	 *
	 * @param int $id Villa page id.
	 */
	private function villa( $id ) {
		if ( ! $id || ! function_exists( 'update_field' ) || get_field( 'villa_beds_title', $id, false ) ) {
			return;
		}
		if ( function_exists( 'amour_register_villa_fields' ) ) {
			amour_register_villa_fields();
		}
		$v      = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/villa.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$rows   = static fn( $items, $map ) => array_map(
			static function ( $item ) use ( $map ) {
				$row = array();
				foreach ( $map as $key => $from ) {
					$row[ $key ] = is_callable( $from ) ? $from( $item ) : $item[ $from ];
				}
				return $row;
			},
			$items
		);
		$blob   = fn( $item ) => $this->attachment_by_blob( $item['blob'] );
		$values = array(
			'field_amour_room_name'            => 'Eudora',
			'field_amour_room_kicker'          => $v['kicker'],
			'field_amour_room_meta'            => $v['meta'],
			'field_amour_room_cue'             => $v['cue'],
			'field_amour_room_details_title'   => $v['details_title'],
			'field_amour_room_desc_label'      => $v['desc_label'],
			'field_amour_room_description'     => $v['description'],
			'field_amour_room_gallery'         => $rows(
				$v['photos'],
				array(
					'field_amour_room_photo'         => $blob,
					'field_amour_room_photo_caption' => 'caption',
					'field_amour_room_photo_shape'   => 'shape',
				)
			),
			'field_amour_room_facts'           => $rows(
				$v['facts'],
				array(
					'field_amour_room_fact_label' => 'label',
					'field_amour_room_fact_value' => 'value',
				)
			),
			'field_amour_villa_beds_title'     => $v['beds_title'],
			'field_amour_villa_beds_text'      => $v['beds_text'],
			'field_amour_villa_bedrooms'       => $rows(
				$v['bedrooms'],
				array(
					'field_amour_villa_bedroom_name'  => 'name',
					'field_amour_villa_bedroom_text'  => 'text',
					'field_amour_villa_bedroom_photo' => $blob,
				)
			),
			'field_amour_villa_floors_label'   => $v['floors_label'],
			'field_amour_villa_floors_title'   => $v['floors_title'],
			'field_amour_villa_floors'         => $rows(
				$v['floors'],
				array(
					'field_amour_villa_floor_name' => 'name',
					'field_amour_villa_floor_text' => 'text',
				)
			),
			'field_amour_villa_floors_caption' => $v['floors_caption'],
			'field_amour_villa_events_label'   => $v['events_label'],
			'field_amour_villa_events_title'   => $v['events_title'],
			'field_amour_villa_events_text'    => $v['events_text'],
			'field_amour_villa_events_button'  => array(
				'title'  => 'Plan a gathering',
				'url'    => get_permalink( get_page_by_path( 'contacts' ) ),
				'target' => '',
			),
			'field_amour_villa_events_bg'      => $this->attachment_by_blob( $v['events_bg'] ),
			'field_amour_villa_events_photo'   => $this->attachment_by_blob( $v['events_photo'] ),
			'field_amour_villa_events_caption' => $v['events_caption'],
			'field_amour_villa_near'           => $rows(
				$v['near'],
				array(
					'field_amour_villa_near_place' => 'place',
					'field_amour_villa_near_value' => 'value',
				)
			),
			'field_amour_villa_others_title'   => $v['others_title'],
		);
		foreach ( $values as $key => $value ) {
			update_field( $key, $value, $id );
		}
		WP_CLI::log( 'Villa: page' );
	}

	/**
	 * The Court and pool page (data/estate.json, from the board Estate). Only when the page is empty.
	 *
	 * @param int $id Court and pool page id.
	 */
	private function estate( $id ) {
		if ( ! $id || ! function_exists( 'update_field' ) || get_field( 'estate_title', $id, false ) ) {
			return;
		}
		if ( function_exists( 'amour_register_estate_fields' ) ) {
			amour_register_estate_fields();
		}
		$e     = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/estate.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$photo = fn( $blob ) => $blob ? $this->attachment_by_blob( $blob ) : 0;
		$rows  = fn( $key, $items ) => array_map(
			static function ( $item ) use ( $key, $photo ) {
				$row = array();
				foreach ( $item as $name => $value ) {
					$row[ 'field_amour_estate_' . $key . '_' . $name ] = 'photo' === $name ? $photo( $value ) : $value;
				}
				return $row;
			},
			$items
		);
		foreach ( $e as $name => $value ) {
			if ( is_array( $value ) ) {
				$value = $rows( $name, $value );
			} elseif ( in_array( $name, array( 'video', 'poster', 'court_day', 'court_night', 'plan_photo' ), true ) ) {
				$value = $photo( $value );
			}
			update_field( 'field_amour_estate_' . $name, $value, $id );
		}
		WP_CLI::log( 'Court and pool: page' );
	}

	/**
	 * The Crete guide (data/guide.json, from the board Guide). Only when the page is empty.
	 *
	 * @param int $id Guide page id.
	 */
	private function guide( $id ) {
		if ( ! $id || ! function_exists( 'update_field' ) || get_field( 'guide_title', $id, false ) ) {
			return;
		}
		if ( function_exists( 'amour_register_guide_fields' ) ) {
			amour_register_guide_fields();
		}
		$g = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/guide.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		foreach ( $g as $name => $value ) {
			if ( is_array( $value ) ) {
				$value = array_map(
					static fn( $pair ) => array(
						'field_amour_guide_' . $name . '_a' => $pair[0],
						'field_amour_guide_' . $name . '_b' => $pair[1],
					),
					$value
				);
			} elseif ( str_ends_with( $name, '_photo' ) ) {
				$value = $this->attachment_by_blob( $value );
			}
			update_field( 'field_amour_guide_' . $name, $value, $id );
		}
		WP_CLI::log( 'Crete guide: page' );
	}

	/**
	 * The FAQ (topics and questions from the board FAQ) and the texts of the FAQ and Contact pages
	 * (data/pages.json). Questions only when there are none; page texts only when empty.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function faq_contact( $ids ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		if ( function_exists( 'amour_register_page_fields' ) ) {
			amour_register_page_fields();
		}
		$data = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/pages.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		$any = get_posts(
			array(
				'post_type'      => 'amour_question',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! $any && taxonomy_exists( 'amour_topic' ) ) {
			foreach ( $data['faq']['topics'] as $t => $topic ) {
				$term = term_exists( $topic['slug'], 'amour_topic' );
				$term = $term ? $term : wp_insert_term( $topic['name'], 'amour_topic', array( 'slug' => $topic['slug'] ) );
				if ( is_wp_error( $term ) ) {
					continue;
				}
				$term_id = (int) $term['term_id'];
				update_field( 'field_amour_topic_order', $t + 1, 'amour_topic_' . $term_id );
				if ( function_exists( 'pll_set_term_language' ) ) {
					pll_set_term_language( $term_id, 'en' );
				}
				foreach ( $topic['questions'] as $q => $question ) {
					$id = wp_insert_post(
						array(
							'post_type'   => 'amour_question',
							'post_status' => 'publish',
							'post_title'  => $question['q'],
							'menu_order'  => $q + 1,
						)
					);
					wp_set_object_terms( $id, $term_id, 'amour_topic' );
					update_field( 'field_amour_question_answer', $question['a'], $id );
					if ( function_exists( 'pll_set_post_language' ) ) {
						pll_set_post_language( $id, 'en' );
					}
				}
			}
			WP_CLI::log( 'Questions: from the board' );
		}

		$faq = $ids['questions'] ?? 0;
		if ( $faq && ! get_field( 'faq_title', $faq, false ) ) {
			foreach ( array( 'title', 'text', 'note', 'cta' ) as $key ) {
				update_field( 'field_amour_faq_' . $key, $data['faq'][ $key ], $faq );
			}
		}

		$contact = $ids['contacts'] ?? 0;
		$c       = $data['contact'];
		if ( $contact && ! get_field( 'ct_title', $contact, false ) ) {
			foreach ( array( 'title', 'hosts_line', 'text', 'routes_title', 'form_title', 'form_text' ) as $key ) {
				update_field( 'field_amour_ct_' . $key, $c[ $key ], $contact );
			}
			update_field(
				'field_amour_ct_routes',
				array_map(
					static fn( $r ) => array(
						'field_amour_ct_route_by'   => $r['by'],
						'field_amour_ct_route_from' => $r['from'],
						'field_amour_ct_route_text' => $r['text'],
					),
					$c['routes']
				),
				$contact
			);
		}
		WP_CLI::log( 'FAQ and Contact: pages' );
	}

	/**
	 * About, the three legal pages (the drafts of the board Legal, as headings and paragraphs in the editor, the
	 * cookie list as a table), the thank-you page and the photo of the error page. Only what is still empty.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function about_legal_thanks( $ids ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		if ( function_exists( 'amour_register_page_fields' ) ) {
			amour_register_page_fields();
		}
		$data = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/pages.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		$about = $ids['about-us'] ?? 0;
		$a     = $data['about'];
		if ( $about && ! get_field( 'ab_title', $about, false ) ) {
			foreach ( array( 'title', 'text', 'label', 'phrase', 'cta' ) as $key ) {
				update_field( 'field_amour_ab_' . $key, $a[ $key ], $about );
			}
			update_field( 'field_amour_ab_photo', $this->attachment_by_blob( $a['photo'] ), $about );
			update_field(
				'field_amour_ab_gallery',
				array_map(
					fn( $g ) => array(
						'field_amour_ab_gallery_photo'   => $this->attachment_by_blob( $g[0] ),
						'field_amour_ab_gallery_caption' => $g[1],
					),
					$a['gallery']
				),
				$about
			);
		}

		$docs  = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/legal.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$pages = array(
			'privacy' => 'privacy-policy',
			'cookies' => 'cookies',
			'terms'   => 'booking-terms',
		);
		foreach ( $pages as $key => $slug ) {
			$id = $ids[ $slug ] ?? 0;
			if ( ! $id || get_field( 'lg_lead', $id, false ) ) {
				continue;
			}
			$blocks = '';
			foreach ( $docs[ $key ]['sections'] as $section ) {
				$blocks .= sprintf( "<!-- wp:heading {\"anchor\":\"%1\$s\"} -->\n<h2 class=\"wp-block-heading\" id=\"%1\$s\">%2\$s</h2>\n<!-- /wp:heading -->\n\n", esc_attr( $section['id'] ), esc_html( $section['h'] ) );
				foreach ( $section['ps'] as $paragraph ) {
					$blocks .= sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->\n\n", esc_html( $paragraph['t'] ) );
				}
				if ( $section['rows'] ) {
					$head    = array_shift( $section['rows'] );
					$cell    = static fn( $row, $tag ) => '<tr>' . implode( '', array_map( static fn( $k ) => "<{$tag}>" . esc_html( $row[ $k ] ) . "</{$tag}>", array( 'n', 'p', 'u', 'd' ) ) ) . '</tr>';
					$body    = implode( '', array_map( static fn( $row ) => $cell( $row, 'td' ), $section['rows'] ) );
					$blocks .= "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table><thead>" . $cell( $head, 'th' ) . '</thead><tbody>' . $body . "</tbody></table></figure>\n<!-- /wp:table -->\n\n";
				}
			}
			wp_update_post(
				array(
					'ID'           => $id,
					'post_title'   => $docs[ $key ]['title'],
					'post_content' => trim( $blocks ),
				)
			);
			update_field( 'field_amour_lg_lead', $docs[ $key ]['lead'], $id );
		}

		$thanks = $ids['thank-you'] ?? 0;
		$t      = $data['thanks'];
		if ( $thanks && ! get_field( 'th_label', $thanks, false ) ) {
			foreach ( array( 'label', 'text', 'next_title' ) as $key ) {
				update_field( 'field_amour_th_' . $key, $t[ $key ], $thanks );
			}
			update_field( 'field_amour_th_photo', $this->attachment_by_blob( $t['photo'] ), $thanks );
			update_field(
				'field_amour_th_next',
				array_map(
					static fn( $n ) => array(
						'field_amour_th_step_title' => $n[0],
						'field_amour_th_step_text'  => $n[1],
					),
					$t['next']
				),
				$thanks
			);
		}

		if ( ! get_field( 'amour_404_photo', 'option' ) ) {
			update_field( 'field_amour_404_photo', $this->attachment_by_blob( $data['error_photo'] ), 'option' );
		}
		WP_CLI::log( 'About, legal pages, thank-you: pages' );
	}

	/**
	 * The booking page (board Book): its two lines, how each room and the villa shows in the search, and the season
	 * the board sells (first night 1 March, last 31 October 2027). The cancellation days, the climate fee, the prices
	 * and the engine address stay empty: they are placeholders until the engine and the price list are in.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function booking( $ids ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		// The fields attach to pages this very run may have created (see cards()).
		if ( function_exists( 'amour_register_booking_fields' ) ) {
			amour_register_booking_fields();
		}
		$data = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/pages.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$book = $data['book'];

		$page = $ids['book'] ?? 0;
		if ( $page && ! get_field( 'bk_lead', $page, false ) ) {
			update_field( 'field_amour_bk_lead', $book['lead'], $page );
			update_field( 'field_amour_bk_hint', $book['hint'], $page );
		}

		if ( ! get_field( 'amour_season_first', 'option', false ) ) {
			update_field( 'field_amour_season_first', $book['season'][0], 'option' );
			update_field( 'field_amour_season_last', $book['season'][1], 'option' );
		}

		foreach ( $book['units'] as $slug => $unit ) {
			$id = $ids[ $slug ] ?? 0;
			if ( ! $id || get_field( 'max_guests', $id, false ) ) {
				continue;
			}
			update_field( 'field_amour_max_guests', $unit['guests'], $id );
			update_field( 'field_amour_book_facts', $unit['facts'], $id );
			update_field( 'field_amour_book_text', $unit['text'], $id );
			update_field( 'field_amour_book_photo', $this->attachment_by_blob( $unit['photo'] ), $id );
		}
		WP_CLI::log( 'Booking: page, season, rooms and villa in the search' );
	}

	/**
	 * The cookie banner's text, from the CookieBanner component of the design system. The Tag Manager container
	 * stays empty until the company account exists (question 30).
	 */
	private function consent() {
		if ( function_exists( 'update_field' ) && ! get_field( 'amour_cookie_text', 'option', false ) ) {
			update_field( 'field_amour_cookie_text', 'We use cookies to understand which pages help guests plan their stay. Analytics and ads stay off until you agree.', 'option' );
			WP_CLI::log( 'Cookie banner: text' );
		}
	}

	/**
	 * Search and sharing: the titles that differ from "page · Amour Relax Hotel" (the page titles of the prototype,
	 * design/prototype-shell/build_site.py), the home page poster as the picture pages share, the old checkout page
	 * leading to the booking page (HANDOFF, section 2), and the 1200 × 630 cut of the photos pages share.
	 * The descriptions come with the texts (week 7).
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function seo( $ids ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		if ( function_exists( 'amour_register_seo_fields' ) ) {
			amour_register_seo_fields();
		}
		$titles = array(
			'home'         => 'Amour Relax Hotel · Almyrida, Crete',
			'villa-eudora' => 'Villa Eudora · Almyrida, Crete',
			'crete-guide'  => 'Almyrida and Crete guide · Amour Relax Hotel',
		);
		foreach ( $titles as $slug => $title ) {
			$id = $ids[ $slug ] ?? 0;
			if ( $id && ! get_field( 'seo_title', $id, false ) ) {
				update_field( 'field_amour_seo_title', $title, $id );
			}
		}

		// Descriptions in Google (week 7): one or two sentences, up to about 155 characters, only facts that are checked.
		$descriptions = array(
			'home'                => 'A nine-room hotel with its own tennis court and pool among olive groves above Almyrida bay, Crete. Every room has a kitchen and a terrace.',
			'rooms'               => 'Nine rooms in three kinds, each with its own kitchen and terrace, among olive groves above Almyrida bay. The same price as on Booking.com.',
			'standard-queen-room' => 'A compact room for two with a queen bed, a kitchenette and a private terrace, a short walk from the pool and the court.',
			'deluxe-queen-room'   => '32 m² for two: a queen bed, a sitting corner, a full kitchen and a terrace looking over the pool, in Almyrida, Crete.',
			'superior-queen-room' => 'A room for two with a queen bed, a kitchen and a terrace looking over the olive groves to the bay of Almyrida, Crete.',
			'villa-eudora'        => 'Villa Eudora in Almyrida, Crete: five bedrooms for up to 11 guests, a private pool and a long table on the terrace, about 250 m from the sea.',
			'court-and-pool'      => 'Our own tennis court, lit in the evening, and a pool with a sun terrace, free for every guest of the hotel and of Villa Eudora.',
			'crete-guide'         => 'Beaches, gorges and harbours of west Crete with honest drive times from Almyrida: the village beach 1.2 km on foot, Chania 23 km.',
			'questions'           => 'Check-in and check-out, children, pets, the breakfast basket, the court, the pool and the villa: what guests ask us before they arrive.',
			'contacts'            => 'How to reach us in Almyrida, Crete: WhatsApp, phone and email, and the way from Chania and Heraklion airports and Souda port.',
			'about-us'            => 'A small hotel on stone terraces above Almyrida bay and a villa four minutes away, built around one idea: stay like you live here.',
			'book'                => 'Choose your dates and book a room or Villa Eudora directly with the hosts, at the same price as on Booking.com.',
		);
		foreach ( $descriptions as $slug => $description ) {
			$id = $ids[ $slug ] ?? 0;
			if ( $id && ! get_field( 'seo_description', $id, false ) ) {
				update_field( 'field_amour_seo_description', $description, $id );
			}
		}
		if ( ! get_field( 'amour_share_image', 'option', false ) ) {
			$poster = (int) get_field( 'home_hero_poster', $ids['home'], false );
			if ( $poster ) {
				update_field( 'field_amour_share_image', $poster, 'option' );
			}
		}
		if ( ! get_field( 'amour_redirects', 'option', false ) ) {
			update_field(
				'field_amour_redirects',
				array(
					array(
						'field_amour_redirect_from' => '/checkout-page/',
						'field_amour_redirect_to'   => '/book/',
					),
					// The old site's sitemaps (Yoast), as Search Console may still know them.
					array(
						'field_amour_redirect_from' => '/sitemap_index.xml',
						'field_amour_redirect_to'   => '/wp-sitemap.xml',
					),
					array(
						'field_amour_redirect_from' => '/page-sitemap.xml',
						'field_amour_redirect_to'   => '/wp-sitemap.xml',
					),
					array(
						'field_amour_redirect_from' => '/rooms-sitemap.xml',
						'field_amour_redirect_to'   => '/wp-sitemap.xml',
					),
				),
				'option'
			);
		}

		// New uploads get the 1200 × 630 cut by themselves; the photos already in the library get it here.
		$photos = array( (int) get_field( 'amour_share_image', 'option', false ) );
		foreach ( array( 'standard-queen-room', 'deluxe-queen-room', 'superior-queen-room', 'villa-eudora' ) as $slug ) {
			$photos[] = (int) get_field( 'card_photo', $ids[ $slug ] ?? 0, false );
		}
		foreach ( array_unique( array_filter( $photos ) ) as $photo ) {
			$meta = wp_get_attachment_metadata( $photo );
			$file = get_attached_file( $photo );
			if ( ! $meta || ! $file || isset( $meta['sizes']['amour-share'] ) ) {
				continue;
			}
			$size = image_make_intermediate_size( $file, 1200, 630, true );
			if ( $size ) {
				$meta['sizes']['amour-share'] = $size;
				wp_update_attachment_metadata( $photo, $meta );
			}
		}
		WP_CLI::log( 'Search and sharing: titles, descriptions, picture, old addresses' );
	}

	/**
	 * Places of the home map and the guide (data/home-map.json, taken from the board Main-v2-b):
	 * the hotel, the villa, six day trips with their roads, and the far label Heraklion.
	 * Adds the places that are missing; never changes a place that exists.
	 */
	private function places() {
		if ( ! function_exists( 'update_field' ) || ! post_type_exists( 'amour_place' ) ) {
			return;
		}
		if ( function_exists( 'amour_register_place_fields' ) ) {
			amour_register_place_fields();
		}
		$data  = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/home-map.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$all   = array_merge(
			array_map( static fn( $p ) => $p + array( 'kind' => 'trip' ), $data['places'] ),
			$data['special']
		);
		$added = 0;
		foreach ( $all as $place ) {
			$existing = get_posts(
				array(
					'post_type'      => 'amour_place',
					'title'          => $place['name'],
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( $existing ) {
				// Places from before the room map: mark the ones it shows, once.
				if ( ! empty( $place['on_rooms'] ) && '' === get_post_meta( $existing[0], 'on_rooms', true ) ) {
					update_field( 'field_amour_place_rooms', 1, $existing[0] );
				}
				if ( ! empty( $place['note'] ) && '' === (string) get_post_meta( $existing[0], 'note', true ) ) {
					update_field( 'field_amour_place_note', $place['note'], $existing[0] );
					update_field( 'field_amour_place_guide_dir', $place['guide_dir'] ?? '', $existing[0] );
					update_field( 'field_amour_place_guide_dir_phone', $place['guide_dir_phone'] ?? '', $existing[0] );
				}
				if ( ! empty( $place['on_villa'] ) && '' === get_post_meta( $existing[0], 'on_villa', true ) ) {
					update_field( 'field_amour_place_villa', 1, $existing[0] );
					update_field( 'field_amour_place_villa_label', $place['villa_label'] ?? '', $existing[0] );
				}
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'   => 'amour_place',
					'post_status' => 'publish',
					'post_title'  => $place['name'],
					'menu_order'  => (int) $place['order'],
				)
			);
			if ( function_exists( 'pll_set_post_language' ) ) {
				pll_set_post_language( $id, 'en' );
			}
			$values = array(
				'field_amour_place_kind'            => $place['kind'],
				'field_amour_place_label'           => $place['label'],
				'field_amour_place_short'           => $place['short'],
				'field_amour_place_x'               => $place['x'],
				'field_amour_place_y'               => $place['y'],
				'field_amour_place_dir'             => $place['dir'],
				'field_amour_place_dir_phone'       => $place['dir_phone'] ?? $place['dir'],
				'field_amour_place_meta'            => $place['meta'],
				'field_amour_place_text'            => $place['text'],
				'field_amour_place_note'            => $place['note'] ?? '',
				'field_amour_place_guide_dir'       => $place['guide_dir'] ?? '',
				'field_amour_place_guide_dir_phone' => $place['guide_dir_phone'] ?? '',
				'field_amour_place_route'           => $place['route'] ?? '',
				'field_amour_place_home'            => isset( $place['on_home'] ) ? (int) $place['on_home'] : 1,
				'field_amour_place_rooms'           => empty( $place['on_rooms'] ) ? 0 : 1,
				'field_amour_place_villa'           => empty( $place['on_villa'] ) ? 0 : 1,
				'field_amour_place_villa_label'     => $place['villa_label'] ?? '',
			);
			if ( ! empty( $place['photo'] ) ) {
				$values['field_amour_place_photo'] = $this->attachment_by_blob( $place['photo'] );
			}
			foreach ( $values as $key => $value ) {
				update_field( $key, $value, $id );
			}
			++$added;
		}
		WP_CLI::log( 'Places added: ' . $added );
	}

	/**
	 * Home map texts (board Main-v2-b): the opening and the four views with their cards.
	 *
	 * @param array<string, int> $ids Page ids by slug.
	 */
	private function home_map( $ids ) {
		$home = $ids['home'];
		if ( ! function_exists( 'update_field' ) || get_field( 'home_map_views', $home, false ) ) {
			return;
		}
		$guide = array(
			'title'  => 'Open the Crete guide',
			'url'    => get_permalink( $ids['crete-guide'] ),
			'target' => '',
		);
		$view  = static fn( $tab, $eyebrow, $title, $meta, $text, $text_phone, $link, $photo ) => array(
			'field_amour_home_map_view_tab'        => $tab,
			'field_amour_home_map_view_eyebrow'    => $eyebrow,
			'field_amour_home_map_view_title'      => $title,
			'field_amour_home_map_view_meta'       => $meta,
			'field_amour_home_map_view_text'       => $text,
			'field_amour_home_map_view_text_phone' => $text_phone,
			'field_amour_home_map_view_link'       => $link,
			'field_amour_home_map_view_photo'      => $photo,
		);
		update_field( 'field_amour_home_map_intro_label', 'From our door', $home );
		update_field( 'field_amour_home_map_intro_title', 'West Crete', $home );
		$photos = array();
		foreach ( array(
			array( '2484380ac652a93e6f6b883171323ca7', 'Seitan Limania' ),
			array( '6388b6418cdb641f6bd8e7b2792479ef', 'Arkadi Monastery' ),
			array( '5d62234bcd2c3732bd843737474dc29b', 'Almyrida' ),
			array( '167426f58d62fe435700966790505f2a', '' ),
			array( '86e186194bfcc48918d797e665471892', '' ),
			array( '16e92c844577adb7ca466250469281b0', '' ),
		) as $photo ) {
			$photos[] = array(
				'field_amour_home_map_intro_photo'   => $this->attachment_by_blob( $photo[0] ),
				'field_amour_home_map_intro_caption' => $photo[1],
			);
		}
		update_field( 'field_amour_home_map_intro_photos', $photos, $home );
		update_field(
			'field_amour_home_map_views',
			array(
				$view( '', 'Where we are', 'Above Almyrida bay', 'Chania 40 min · Rethymno 55 min by car', 'Nine rooms and a villa among olive groves, a 15-minute walk from the village beach.', '', $guide, 0 ),
				$view(
					'The hotel',
					'The hotel',
					'Amour Relax Hotel',
					'9 rooms · pool · our own court',
					'Stone terraces among olive groves, with the bay of Almyrida below. The beach and tavernas are 1.2 km on foot.',
					'',
					array(
						'title'  => 'See the rooms',
						'url'    => home_url( '/#rooms' ),
						'target' => '',
					),
					$this->attachment_by_blob( 'c7c14ed99aa8d9c4132d959c37050de9' )
				),
				$view(
					'Villa Eudora',
					'The villa',
					'Villa Eudora',
					'5 bedrooms · own pool · 4 min from the hotel',
					'A whole house for a family or friends, up to 11 guests, with a private pool and a long table outside.',
					'',
					array(
						'title'  => 'Discover the villa',
						'url'    => get_permalink( $ids['villa-eudora'] ),
						'target' => '',
					),
					$this->attachment_by_blob( '2aac80822b69d3836096e30d8c7de6da' )
				),
				$view( 'Day trips', 'Day trips', 'A base for west Crete', 'Drive times from the hotel', 'Point at a place on the map to see the road there.', 'Tap a place on the map to see the road there.', $guide, 0 ),
			),
			$home
		);
		WP_CLI::log( 'Home page: map' );
	}

	/**
	 * The dictionaries (data/de.json, data/pl.json): page titles and English text → text in the language.
	 *
	 * @var array<string, array{titles: array<string, string>, strings: array<string, string>}>
	 */
	private $dictionaries = array();

	/**
	 * The dictionary of a language, read once.
	 *
	 * @param string $lang Language code.
	 * @return array{titles: array<string, string>, strings: array<string, string>}
	 */
	private function dictionary( $lang ) {
		if ( ! isset( $this->dictionaries[ $lang ] ) ) {
			$file = AMOUR_CORE_DIR . '/data/' . $lang . '.json';
			$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local data file.

			$this->dictionaries[ $lang ] = ( is_array( $data ) ? $data : array() ) + array(
				'titles'  => array(),
				'strings' => array(),
			);
		}
		return $this->dictionaries[ $lang ];
	}

	/**
	 * A text in a language: its translation from data/<code>.json, or the text itself (names, placeholders in
	 * square brackets).
	 *
	 * @param string $text English text.
	 * @param string $lang Language code.
	 * @return string
	 */
	private function translate( $text, $lang ) {
		return $this->dictionary( $lang )['strings'][ $text ] ?? $text;
	}

	/**
	 * A field value in a language: every text through the dictionary, every link to an English page to its page in
	 * that language; photos, numbers and choices stay as they are.
	 *
	 * @param mixed  $value Raw field value (repeaters and groups are arrays).
	 * @param string $lang  Language code.
	 * @return mixed
	 */
	private function translated_value( $value, $lang ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $key => $part ) {
				$out[ $key ] = 'url' === $key && is_string( $part ) ? $this->translated_url( $part, $lang ) : $this->translated_value( $part, $lang );
			}
			return $out;
		}
		if ( ! is_string( $value ) ) {
			return $value;
		}
		return preg_match( '#^(https?:|/)#', $value ) ? $this->translated_url( $value, $lang ) : $this->translate( $value, $lang );
	}

	/**
	 * A link to an English page, as the link to its page in the language (with the same #section); other links stay.
	 *
	 * @param string $url  Link.
	 * @param string $lang Language code.
	 * @return string
	 */
	private function translated_url( $url, $lang ) {
		$anchor     = (string) strstr( $url, '#' );
		$id         = url_to_postid( '' === $anchor ? $url : strstr( $url, '#', true ) );
		$translated = $id && function_exists( 'pll_get_post' ) ? (int) pll_get_post( $id, $lang ) : 0;
		return $translated ? get_permalink( $translated ) . $anchor : $url;
	}

	/**
	 * Whether a raw field value is empty (an empty translated field shows the English one, amour_page_field()).
	 *
	 * @param mixed $value Raw field value.
	 * @return bool
	 */
	private function empty_value( $value ) {
		return null === $value || false === $value || '' === $value || array() === $value;
	}

	/**
	 * Copy the fields of an English post to its translation, in that language: only fields where the translation has
	 * nothing yet and the dictionary changed something (the others keep showing the English value).
	 *
	 * @param int    $en          English post id.
	 * @param int    $translation Translated post id.
	 * @param string $lang        Language code.
	 * @return int Fields written.
	 */
	private function translated_fields( $en, $translation, $lang ) {
		$skip    = array( 'image', 'file', 'gallery', 'number', 'true_false', 'date_picker', 'select', 'radio', 'checkbox', 'post_object', 'relationship', 'page_link', 'email', 'color_picker' );
		$written = 0;
		$fields  = get_field_objects( $en, false );
		foreach ( $fields ? $fields : array() as $name => $field ) {
			if ( in_array( $field['type'], $skip, true ) || $this->empty_value( $field['value'] ) ) {
				continue;
			}
			if ( ! $this->empty_value( get_field( $name, $translation, false ) ) ) {
				continue;
			}
			$value = $this->translated_value( $field['value'], $lang );
			if ( $value === $field['value'] ) {
				continue;
			}
			update_field( $field['key'], $value, $translation );
			++$written;
		}
		return $written;
	}

	/**
	 * The texts of a language (decisions 25.11, HANDOFF section 19), from data/<code>.json: the page titles, the fields
	 * of every page except the legal ones (they stay in English until the lawyer has checked them), the questions
	 * with their topics, the map places, the texts of Hotel settings and the photo descriptions (Polylang strings).
	 * Never changes a text that is already there, so edits in the admin stay.
	 *
	 * @param array<string, int> $ids  Page ids by slug.
	 * @param string             $lang Language code.
	 */
	private function translated_texts( $ids, $lang ) {
		if ( ! function_exists( 'pll_get_post' ) || ! function_exists( 'update_field' ) ) {
			return;
		}
		$dictionary = $this->dictionary( $lang );
		$legal      = array( 'privacy-policy', 'cookies', 'booking-terms' );
		$name       = self::TRANSLATIONS[ $lang ]['name'];

		// Page titles and fields.
		$fields = 0;
		foreach ( array_merge( array( 'home' ), array_keys( self::TRANSLATIONS[ $lang ]['pages'] ) ) as $slug ) {
			$en          = (int) ( $ids[ $slug ] ?? 0 );
			$translation = $en ? (int) pll_get_post( $en, $lang ) : 0;
			if ( ! $translation ) {
				continue;
			}
			$title = $dictionary['titles'][ $slug ] ?? '';
			if ( $title && get_the_title( $translation ) === get_the_title( $en ) ) {
				wp_update_post(
					array(
						'ID'         => $translation,
						'post_title' => $title,
					)
				);
			}
			if ( ! in_array( $slug, $legal, true ) ) {
				$fields += $this->translated_fields( $en, $translation, $lang );
			}
		}

		// Topics, then the questions in them.
		$topics = 0;
		if ( taxonomy_exists( 'amour_topic' ) && function_exists( 'pll_get_term' ) ) {
			foreach ( get_terms(
				array(
					'taxonomy'   => 'amour_topic',
					'hide_empty' => false,
					'lang'       => 'en',
				)
			) as $term ) {
				// Polylang does not always filter terms by language from the command line: English ones only.
				if ( 'en' !== pll_get_term_language( $term->term_id ) || pll_get_term( $term->term_id, $lang ) ) {
					continue;
				}
				$topic = $this->translate( $term->name, $lang );
				$slug  = sanitize_title( $topic ) . '-' . $lang;
				$made  = wp_insert_term( $topic, 'amour_topic', array( 'slug' => $slug ) );
				if ( is_wp_error( $made ) && 'term_exists' === $made->get_error_code() ) {
					// A name another language has already (Villa Eudora): topics are nested, so WordPress wants a
					// name of its own; give it one for a moment, then the real one.
					$made = wp_insert_term( $topic . ' (' . $lang . ')', 'amour_topic', array( 'slug' => $slug ) );
					if ( ! is_wp_error( $made ) ) {
						wp_update_term( $made['term_id'], 'amour_topic', array( 'name' => $topic ) );
					}
				}
				if ( is_wp_error( $made ) ) {
					WP_CLI::warning( $name . ' topic ' . $topic . ': ' . $made->get_error_message() );
					continue;
				}
				pll_set_term_language( $made['term_id'], $lang );
				pll_save_term_translations(
					array_merge(
						pll_get_term_translations( $term->term_id ),
						array(
							'en'  => $term->term_id,
							$lang => $made['term_id'],
						)
					)
				);
				update_field( 'order', get_field( 'order', 'amour_topic_' . $term->term_id ), 'amour_topic_' . $made['term_id'] );
				++$topics;
			}
		}
		$posts = $this->translated_posts( 'amour_question', 'amour_topic', $lang ) + $this->translated_posts( 'amour_place', '', $lang );

		// Texts of Hotel settings and photo descriptions, as Polylang strings.
		$strings = 0;
		if ( class_exists( 'PLL_MO' ) && function_exists( 'amour_option_strings' ) ) {
			$language = PLL()->model->get_language( $lang );
			$mo       = new PLL_MO();
			$mo->import_from_db( $language );
			$texts = array_merge( wp_list_pluck( amour_option_strings(), 'text' ), function_exists( 'amour_photo_alts' ) ? amour_photo_alts() : array() );
			foreach ( array_unique( $texts ) as $text ) {
				$translated = $this->translate( $text, $lang );
				if ( $translated === $text || $mo->translate( $text ) !== $text ) {
					continue;
				}
				$mo->add_entry( $mo->make_entry( $text, $translated ) );
				++$strings;
			}
			$mo->export_to_db( $language );
		}

		WP_CLI::log( sprintf( '%s texts: %d page fields, %d topics, %d questions and places, %d settings texts and photo descriptions', $name, $fields, $topics, $posts, $strings ) );
	}

	/**
	 * Translations of the posts of a type (questions, map places): a post in the language with the translated title
	 * and text fields, in the translated terms of the taxonomy given.
	 *
	 * @param string $type     Post type.
	 * @param string $taxonomy Taxonomy to carry over, or "".
	 * @param string $lang     Language code.
	 * @return int Posts created.
	 */
	private function translated_posts( $type, $taxonomy, $lang ) {
		if ( ! post_type_exists( $type ) ) {
			return 0;
		}
		$created = 0;
		foreach ( get_posts(
			array(
				'post_type'      => $type,
				'posts_per_page' => -1,
				'lang'           => 'en',
			)
		) as $post ) {
			if ( 'en' !== pll_get_post_language( $post->ID ) ) {
				continue; // English posts only, whatever Polylang's filter does from the command line
			}
			$translation = (int) pll_get_post( $post->ID, $lang );
			if ( ! $translation ) {
				$translation = wp_insert_post(
					array(
						'post_type'   => $type,
						'post_status' => 'publish',
						'post_title'  => $this->translate( $post->post_title, $lang ),
						'menu_order'  => $post->menu_order,
					),
					true
				);
				if ( is_wp_error( $translation ) ) {
					WP_CLI::warning( $type . ' (' . $lang . '): ' . $translation->get_error_message() );
					continue;
				}
				pll_set_post_language( $translation, $lang );
				pll_save_post_translations(
					array_merge(
						pll_get_post_translations( $post->ID ),
						array(
							'en'  => $post->ID,
							$lang => $translation,
						)
					)
				);
				if ( $taxonomy ) {
					$terms = array_filter( array_map( static fn( $id ) => (int) pll_get_term( $id, $lang ), wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) ) ) );
					wp_set_object_terms( $translation, array_values( $terms ), $taxonomy );
				}
				++$created;
			}
			$this->translated_fields( $post->ID, $translation, $lang );
		}
		return $created;
	}

	/**
	 * Find an attachment by one of the meta values the photo import writes.
	 *
	 * @param string $key   Meta key.
	 * @param string $value Meta value.
	 * @return int Attachment id or 0.
	 */
	private function attachment_by_meta( $key, $value ) {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off CLI seed.
				'meta_value'     => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off CLI seed.
			)
		);
		return $found ? (int) $found[0] : 0;
	}
}

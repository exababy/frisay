<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

/**
 * Antepli Vitrin ayarları, kategori vitrin stilleri ve otomatik şema göçü.
 */
require_once __DIR__ . '/AntepliMenuService.php';

class AntepliVitrinService
{
	/** Modül sürümü — her yayında artırın; boot() farkı görüp migrate() çalıştırır. */
	public const VERSION = '1.5.8';

	/** Mağaza (e-ticaret vitrinleri) sayfasının adresi: /magaza */
	public const SHOP_ROUTE = 'magaza';

	/** Şema sürümü — tablo/kolon değişince artırın. */
	public const SCHEMA_VERSION = 1;

	public const THEME = 'antepli';
	/** FriSay 3.2+: altyapı teması "default" (eski adı theme4) */
	public const FALLBACK_THEME = 'default';

	/** Kurulu FriSay sürümündeki altyapı teması klasörü (3.2+: default, öncesi: theme4). */
	public static function baseTheme(): string
	{
		static $base = null;

		if ($base === null) {
			$root = dirname(__DIR__, 3) . '/templates/';
			$base = is_file($root . self::FALLBACK_THEME . '/css/shopmore.css') || !is_dir($root . 'theme4') ? self::FALLBACK_THEME : 'theme4';
		}

		return $base;
	}
	public const KEY_SCHEMA = 'AU_SCHEMA_VERSION';
	public const KEY_HTACCESS = 'AU_HTACCESS_MTIME';

	/** Hazır metinlerin sürümü; artınca refreshCopyOnce() yeniden çalışır */
	private const COPY_VERSION = '3';
	public const TABLE = 'antepli_vitrin_styles';

	/** @var array<string, mixed>|null */
	private static ?array $frontConfig = null;

	/** @var callable|null */
	private static $previousTemplateHandler = null;

	private static bool $fallbackRegistered = false;

	/* ------------------------------------------------------------------ */
	/* Şema / güncelleme                                                   */
	/* ------------------------------------------------------------------ */

	/**
	 * Hızlı kontrol: şema sürümü güncelse hiçbir şey yapmaz (tek SELECT).
	 */
	public static function migrateIfNeeded(): void
	{
		self::syncRewriteBase();

		$stored = (string) Settings::get(self::KEY_SCHEMA);

		if ($stored === self::SCHEMA_VERSION . '@' . self::VERSION) {
			return;
		}

		self::migrate();
	}

	/**
	 * Depo güncellemesi (git pull / Plesk dağıtımı) kökteki .htaccess dosyasını depodaki
	 * haliyle geri yazar. RewriteBase kurulumdaki değerden (env REWRITE_BASE) saparsa
	 * /admin, /menu, /magaza gibi tüm adresler 404 verir; burada kurulum değerine çekilir.
	 * Dosya değişmediği sürece tek bir filemtime çağrısından ibarettir.
	 */
	public static function syncRewriteBase(): void
	{
		$htaccess = dirname(__DIR__, 3) . '/.htaccess';
		$mtime = (string) @filemtime($htaccess);

		if ($mtime === '' || $mtime === (string) Settings::get(self::KEY_HTACCESS)) {
			return;
		}

		$base = class_exists('App', false) ? (string) App::env('REWRITE_BASE', '') : '';

		if (preg_match('#^/(?:[A-Za-z0-9_.-]+/)*$#', $base)) {
			$content = (string) @file_get_contents($htaccess);
			$next = preg_replace('/^(\s*RewriteBase[ \t]+)\S+[ \t]*$/m', '${1}' . $base, $content, 1);

			if (is_string($next) && $next !== $content) {
				if (!is_writable($htaccess) || @file_put_contents($htaccess, $next, LOCK_EX) === false) {
					return;
				}

				clearstatcache(true, $htaccess);
				$mtime = (string) @filemtime($htaccess);
			}
		}

		Settings::set(self::KEY_HTACCESS, $mtime);
	}

	/**
	 * İdempotent göç: tabloyu oluşturur, eksik kolonları ekler, varsayılan ayarları yazar,
	 * modules tablosundaki sürümü günceller. Kaç kez çalışırsa çalışsın güvenlidir.
	 */
	public static function migrate(): void
	{
		DB::execute(
			'CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` (
			  `id_category` int(11) NOT NULL,
			  `palette` varchar(32) NOT NULL DEFAULT \'\',
			  `emoji` varchar(16) NOT NULL DEFAULT \'\',
			  `tagline` varchar(190) NOT NULL DEFAULT \'\',
			  `ribbon` varchar(64) NOT NULL DEFAULT \'\',
			  `date_upd` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			  PRIMARY KEY (`id_category`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
		);

		// Sonraki sürümlerde yeni kolonlar buraya eklenir (yeniden kurulum gerekmez).
		$columns = [
			'ribbon' => "ALTER TABLE `" . self::TABLE . "` ADD COLUMN `ribbon` varchar(64) NOT NULL DEFAULT '' AFTER `tagline`",
		];

		foreach ($columns as $column => $ddl) {
			$exists = DB::execute('SHOW COLUMNS FROM `' . self::TABLE . "` LIKE '" . preg_replace('/[^a-z0-9_]/', '', $column) . "'");

			if (!$exists) {
				DB::execute($ddl);
			}
		}

		foreach (self::settingDefaults() as $key => $default) {
			$current = DB::getValue('SELECT id FROM settings WHERE title = ? LIMIT 1', [$key]);

			if ($current === false) {
				Settings::set($key, $default);
			}
		}

		// Önceki sürümlerin varsayılan metinleri hiç değiştirilmemişse yenileriyle güncelle
		// (kullanıcının kendi yazdığı metinlere dokunulmaz).
		$defaults = self::settingDefaults();

		foreach (self::legacyDefaults() as $key => $oldValues) {
			$value = (string) Settings::get($key);

			if (in_array($value, $oldValues, true) && isset($defaults[$key])) {
				Settings::set($key, $defaults[$key]);
			}
		}

		// QR menü tabloları ve kurumsal sayfalar (Hakkımızda taslağı, Vizyon & Misyon)
		AntepliMenuService::migrate();
		self::seedMenuOnce();
		self::seedMenuPricesOnce();
		self::seedDrinksOnce();
		self::ensureCorporatePages();
		self::refreshCopyOnce();
		self::applyBusinessInfoOnce();

		// Instagram linki boşsa bir kereliğine markanın hesabını yaz (admin'den değiştirilebilir)
		if (trim((string) Settings::get('INSTAGRAM_LINK')) === '' && Settings::get('AU_IG_PREFILLED') === '') {
			Settings::set('INSTAGRAM_LINK', 'https://www.instagram.com/antepliustalar/');
			Settings::set('AU_IG_PREFILLED', '1');
		}

		DB::execute('UPDATE modules SET version = ? WHERE name = ?', [self::VERSION, 'antepli-vitrin']);
		Settings::set(self::KEY_SCHEMA, self::SCHEMA_VERSION . '@' . self::VERSION);
	}

	/* ------------------------------------------------------------------ */
	/* Tema yedeği (template fallback)                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * antepli temasında olmayan bir .tpl istenirse (ör. FriSay güncellemesiyle gelen yeni
	 * bir sayfa) aynı dosyayı altyapı temasından (default) yükler. Böylece güncellemeden sonra
	 * tema "şablon bulunamadı" hatası vermez.
	 */
	public static function registerTemplateFallback(): void
	{
		global $smarty;

		if (self::$fallbackRegistered || !is_object($smarty) || !method_exists($smarty, 'registerDefaultTemplateHandler')) {
			return;
		}

		$previous = $smarty->default_template_handler_func ?? null;
		self::$previousTemplateHandler = is_callable($previous) ? $previous : null;
		$smarty->registerDefaultTemplateHandler([self::class, 'templateFallback']);
		self::$fallbackRegistered = true;
	}

	/**
	 * @param mixed $content
	 * @param mixed $modified
	 * @return string|bool
	 */
	public static function templateFallback($type, $name, &$content, &$modified, $smarty)
	{
		if ($type === 'file' && is_string($name)) {
			// _THEME_BASE_DIR_ göreli ("templates/antepli/x.tpl") veya mutlak olabilir
			$normalized = '/' . ltrim(str_replace('\\', '/', $name), '/');
			$needle = '/templates/' . self::THEME . '/';
			$pos = strrpos($normalized, $needle);

			// Şablon klasörüne göre adlar: "antepli/plugin/x.tpl" (FriSay 3.2 tema adıyla include eder)
			if ($pos === false && strpos($normalized, '/' . self::THEME . '/') === 0) {
				$needle = '/' . self::THEME . '/';
				$pos = 0;
			}

			if ($pos !== false) {
				$rest = substr($normalized, $pos + strlen($needle));
				$candidate = dirname(__DIR__, 3) . '/templates/' . self::baseTheme() . '/' . $rest;

				if ($rest !== '' && strpos($rest, '..') === false && is_file($candidate)) {
					return $candidate;
				}
			}
		}

		if (self::$previousTemplateHandler) {
			return call_user_func_array(self::$previousTemplateHandler, [$type, $name, &$content, &$modified, $smarty]);
		}

		return false;
	}

	/* ------------------------------------------------------------------ */
	/* Ayarlar                                                             */
	/* ------------------------------------------------------------------ */

	/** @return array<string, string> */
	public static function settingDefaults(): array
	{
		return [
			'AU_ANNOUNCE' => 'Kuru pasta, kurabiye, kahke ve kerebiç çeşitlerimizi sitemizden sipariş verebilirsiniz.',
			'AU_HERO_EYEBROW' => 'Kuru Pasta & Kurabiye',
			'AU_HERO_TITLE' => 'Antep usulü kuru pasta, kahke ve kerebiç',
			'AU_HERO_TEXT' => 'Antepli Ustalar olarak kerebiç, kahke, şekerli ve tuzlu kuru pasta çeşitlerini kendi fırınımızda günlük olarak üretiyoruz.',
			'AU_HERO_IMAGES' => '',
			'AU_HERO_CTA' => 'Ürünlere bak',
			'AU_HERO_CTA2' => 'Kurumsal ve toplu sipariş',
			'AU_HERO_CTA2_URL' => 'contact',
			'AU_BADGE_1' => 'Günlük üretim',
			'AU_BADGE_2' => 'Toplu ve kurumsal sipariş',
			'AU_BADGE_3' => 'Kargo ile gönderim',
			'AU_SHOWCASE_TITLE' => 'Vitrinlerimiz',
			'AU_SHOWCASE_TEXT' => 'Ürünlerimiz çeşitlerine göre gruplandırılmıştır. İlgili vitrinden ürün seçerek sipariş verebilirsiniz.',
			'AU_WHATSAPP' => '',
			'AU_WHATSAPP_TEXT' => 'Merhaba, sipariş vermek istiyorum.',
			// Google işletme kaydı / harita bağlantısı ("Yol tarifi")
			'AU_MAP_URL' => 'https://share.google/Z5kEMBrKe3xQx0NZh',
			'AU_SHOW_HOME_SLIDER' => '1',
			'AU_SHOW_SPRINKLES' => '1',
			'AU_SHOW_MARQUEE' => '1',
			'AU_MARQUEE' => 'Fıstıklı Kerebiç • Köylü Kahkesi • Çubuk Kahke • Tahinli • Tarsus Çöreği • Kömbe • İzmir Bombası • Şekerli Kuru Pasta • Tuzlu Kuru Pasta',
			// Üst menü: 'kurumsal' = Ana Sayfa / Hakkımızda / Vizyon & Misyon / Menü, 'magaza' = vitrin (kategori) listesi
			'AU_NAV_MODE' => 'kurumsal',
			'AU_MENU_TITLE' => 'Menü',
			'AU_MENU_INTRO' => 'Mağazamızda satışa sunulan ürünler ve güncel fiyatları.',
			'AU_MENU_NOTE' => 'Fiyatlarımıza KDV dahildir.',
			'AU_FOOTER_TEXT' => 'Antepli Ustalar, Antep usulü kuru pasta, kurabiye, kahke ve kerebiç üretimi yapmaktadır. Ürünlerimize mağazamızdan ve online sipariş ile ulaşabilirsiniz.',
		];
	}

	/** @return array<string, list<string>> Eski sürümlerin varsayılanları */
	private static function legacyDefaults(): array
	{
		return [
			'AU_ANNOUNCE' => [
				'Sıcak fırından, her gün taze · Kerebiç, kahke ve kuru pasta çeşitleri 🍪',
				'Sıcak fırından, her gün taze · Kerebiç, kahke ve kuru pasta',
			],
			'AU_HERO_EYEBROW' => ['Sıcak Fırından · Patisserie'],
			'AU_HERO_TITLE' => ['Antep\'in ustalığı her gün taze', 'Antep\'in ustalığı, her gün taze.'],
			'AU_HERO_TEXT' => [
				'Fıstıklı kerebiçten köylü kahkesine, şekerli ve tuzlu kuru pastadan İzmir bombasına; her lezzet kendi vitrininde. Kaydır, seç, sepete at.',
				'Fıstıklı kerebiçten köylü kahkesine, şekerli ve tuzlu kuru pastadan İzmir bombasına; ustalarımızın elinden, her gün sıcak fırından.',
				'Kerebiç, köylü kahkesi, çubuk kahke, şekerli ve tuzlu kuru pasta yapıyoruz. Hepsi kendi fırınımızda, günlük çıkıyor.',
			],
			'AU_HERO_CTA' => ['Vitrine göz at', 'Vitrini keşfet'],
			'AU_HERO_CTA2' => ['Bayram & toplu sipariş'],
			'AU_BADGE_1' => ['Bol Antep fıstığı'],
			'AU_BADGE_2' => ['Günlük üretim'],
			'AU_BADGE_3' => ['Kiloyla & kutuyla'],
			'AU_SHOWCASE_TEXT' => [
				'Mağazamızdaki gibi: her çeşit kendi vitrininde, tepsi tepsi. Rafları kaydırarak keşfet.',
				'Mağazamızdaki gibi: her çeşit kendi vitrininde, tepsi tepsi.',
				'Ürünleri çeşidine göre ayırdık. İstediğiniz bölüme bakıp sipariş verebilirsiniz.',
			],
			'AU_MENU_INTRO' => ['Fırından taze çıkan çeşitlerimiz ve güncel fiyatlarımız.', 'Mağazamızda satılan ürünler ve fiyatları.'],
			'AU_FOOTER_TEXT' => [
				'Antep\'in köklü fırın geleneğini; kerebiçten köylü kahkesine, şekerli ve tuzlu kuru pastalara kadar her gün taze üretip özenle kutuluyoruz.',
				'Antep usulü kuru pasta, kurabiye, kahke ve kerebiç yapıyoruz. Mağazamıza bekleriz, kargoyla da gönderiyoruz.',
			],
		];
	}

	/** @return array<string, string> */
	public static function getSettings(): array
	{
		$rows = DB::execute("SELECT title, value FROM settings WHERE title LIKE 'AU\\_%'") ?: [];
		$stored = [];

		foreach ($rows as $row) {
			$stored[(string) $row['title']] = (string) $row['value'];
		}

		$out = [];

		foreach (self::settingDefaults() as $key => $default) {
			$out[$key] = array_key_exists($key, $stored) ? $stored[$key] : $default;
		}

		return $out;
	}

	/** @param array<string, string> $values */
	public static function saveSettings(array $values): void
	{
		$checkboxes = ['AU_SHOW_HOME_SLIDER', 'AU_SHOW_SPRINKLES', 'AU_SHOW_MARQUEE'];

		foreach (self::settingDefaults() as $key => $default) {
			if (in_array($key, $checkboxes, true)) {
				Settings::set($key, !empty($values[$key]) ? '1' : '0');
				continue;
			}

			$value = trim((string) ($values[$key] ?? ''));

			if ($key === 'AU_WHATSAPP') {
				$value = preg_replace('/\D+/', '', $value) ?? '';
			}

			if ($key === 'AU_NAV_MODE') {
				$value = $value === 'magaza' ? 'magaza' : 'kurumsal';
			}

			if ($key === 'AU_HERO_CTA2_URL') {
				$value = self::sanitizeLink($value);
			}

			if ($key === 'AU_MAP_URL') {
				$value = self::sanitizeMapLink($value);
			}

			Settings::set($key, mb_substr(strip_tags($value), 0, 1200));
		}

		self::$frontConfig = null;
	}

	/** Harita bağlantısı: yalnızca http(s) adresi kabul edilir */
	public static function sanitizeMapLink(string $url): string
	{
		$url = trim($url);

		return preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
	}

	private static function sanitizeLink(string $url): string
	{
		$url = trim($url);

		if ($url === '') {
			return '';
		}

		if (preg_match('#^https?://#i', $url)) {
			return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
		}

		return preg_replace('#[^a-zA-Z0-9/_\-\?=&\.\#]#', '', ltrim($url, '/')) ?? '';
	}

	/* ------------------------------------------------------------------ */
	/* Vitrin paletleri                                                    */
	/* ------------------------------------------------------------------ */

	/** @return array<string, array{label: string, swatch: string, accent: string}> */
	public static function palettes(): array
	{
		return [
			'susam' => ['label' => 'Susam (açık kum)', 'swatch' => '#f2e8d6', 'accent' => '#a8804a'],
			'fistik' => ['label' => 'Fıstık (adaçayı yeşili)', 'swatch' => '#e6e9dc', 'accent' => '#7a8a55'],
			'kakao' => ['label' => 'Kakao (koyu)', 'swatch' => '#3a2216', 'accent' => '#e3c28d'],
			'tereyagi' => ['label' => 'Tereyağı (krem)', 'swatch' => '#f6efdf', 'accent' => '#b8955a'],
			'karamel' => ['label' => 'Ceviz', 'swatch' => '#ead9c3', 'accent' => '#9c6b3f'],
			'nane' => ['label' => 'Mağaza yeşili', 'swatch' => '#e0e8e2', 'accent' => '#6e8b78'],
			'visne' => ['label' => 'Bordo (koyu)', 'swatch' => '#4a1b21', 'accent' => '#e0b7a8'],
			'tahin' => ['label' => 'Tahin', 'swatch' => '#ede6db', 'accent' => '#9a8468'],
			'bogurtlen' => ['label' => 'Mürdüm', 'swatch' => '#e8e0e6', 'accent' => '#8a6a86'],
			'bayram' => ['label' => 'Espresso (koyu)', 'swatch' => '#2b160a', 'accent' => '#f5d7a1'],
		];
	}

	/**
	 * Kategori adına göre akıllı varsayılan palet (ayar yapılmasa da vitrinler farklı görünür).
	 */
	public static function guessPalette(string $categoryName, int $index = 0): string
	{
		$name = mb_strtolower($categoryName, 'UTF-8');
		$map = [
			'kerebiç' => 'fistik',
			'kerebic' => 'fistik',
			'fıstık' => 'fistik',
			'fistik' => 'fistik',
			'bomba' => 'visne',
			'vişne' => 'visne',
			'visne' => 'visne',
			'frambuaz' => 'bogurtlen',
			'böğürtlen' => 'bogurtlen',
			'bayram' => 'bayram',
			'paket' => 'bayram',
			'kutu' => 'bayram',
			'hediye' => 'bayram',
			'kurumsal' => 'bayram',
			'tahin' => 'tahin',
			'kahke' => 'susam',
			'susam' => 'susam',
			'simit' => 'susam',
			'çubuk' => 'susam',
			'tuzlu' => 'tereyagi',
			'peynir' => 'tereyagi',
			'poğaça' => 'tereyagi',
			'tarsus' => 'karamel',
			'kömbe' => 'karamel',
			'kombe' => 'karamel',
			'çörek' => 'karamel',
			'ceviz' => 'karamel',
			'spesiyal' => 'nane',
			'tartolet' => 'nane',
			'pasta' => 'kakao',
			'şekerli' => 'kakao',
			'çikolata' => 'kakao',
			'kakao' => 'kakao',
			'kurabiye' => 'kakao',
		];

		foreach ($map as $needle => $palette) {
			if (mb_strpos($name, $needle) !== false) {
				return $palette;
			}
		}

		$keys = ['susam', 'fistik', 'kakao', 'tereyagi', 'karamel', 'nane', 'tahin', 'visne'];

		return $keys[$index % count($keys)];
	}

	/** @return list<string> */
	private static function parseImageList(string $raw): array
	{
		$out = [];

		foreach (preg_split('/[\r\n,]+/', $raw) ?: [] as $url) {
			$url = trim($url);

			if ($url !== '' && preg_match('#^(https?://|/)#i', $url)) {
				$out[] = $url;
			}

			if (count($out) >= 3) {
				break;
			}
		}

		return $out;
	}

	/**
	 * Logo: admin › Ayarlar › Logo'dan yüklenmiş özel logo varsa o, yoksa temanın Antepli Ustalar logosu.
	 */
	public static function logoUrl(): string
	{
		global $domain;

		$stored = trim((string) Settings::get('LOGO_HEADER'));

		if ($stored !== '' && class_exists('SiteAssets', false) && SiteAssets::logoExists('header')) {
			// Görseller tarayıcıda uzun süre önbelleklenir; logo değişince hemen görünsün diye sürüm eki
			$url = SiteAssets::resolveLogoUrl('header');
			$mtime = @filemtime(dirname(__DIR__, 3) . '/img/' . basename((string) parse_url($url, PHP_URL_PATH)));

			return $mtime ? $url . '?v=' . $mtime : $url;
		}

		return rtrim((string) $domain, '/') . '/templates/' . self::THEME . '/img/logo.png';
	}

	/** @var array<int, string>|null */
	private static ?array $autoPalettes = null;

	/**
	 * Tüm kategoriler için ada göre otomatik palet (admin ve mağaza aynı sonucu görür).
	 *
	 * @return array<int, string>
	 */
	public static function autoPalettes(): array
	{
		if (self::$autoPalettes !== null) {
			return self::$autoPalettes;
		}

		$rows = DB::execute('SELECT id_category, category_name FROM categories ORDER BY id_category ASC') ?: [];
		$out = [];
		$index = 0;

		foreach ($rows as $row) {
			$out[(int) $row['id_category']] = self::guessPalette((string) $row['category_name'], $index);
			$index++;
		}

		self::$autoPalettes = $out;

		return $out;
	}

	/** @return array<int, array<string, string>> */
	public static function getStyles(): array
	{
		$rows = DB::execute('SELECT * FROM `' . self::TABLE . '`') ?: [];
		$out = [];

		foreach ($rows as $row) {
			$out[(int) $row['id_category']] = [
				'palette' => (string) $row['palette'],
				'emoji' => (string) $row['emoji'],
				'tagline' => (string) $row['tagline'],
				'ribbon' => (string) ($row['ribbon'] ?? ''),
			];
		}

		return $out;
	}

	/** @param array<int|string, mixed> $rows */
	public static function saveStyles(array $rows): void
	{
		$palettes = self::palettes();

		foreach ($rows as $idCategory => $row) {
			$idCategory = (int) $idCategory;

			if ($idCategory <= 0 || !is_array($row)) {
				continue;
			}

			$palette = (string) ($row['palette'] ?? '');
			$palette = isset($palettes[$palette]) ? $palette : '';
			$emoji = mb_substr(trim(strip_tags((string) ($row['emoji'] ?? ''))), 0, 8);
			$tagline = mb_substr(trim(strip_tags((string) ($row['tagline'] ?? ''))), 0, 190);
			$ribbon = mb_substr(trim(strip_tags((string) ($row['ribbon'] ?? ''))), 0, 64);

			DB::execute(
				'INSERT INTO `' . self::TABLE . '` (id_category, palette, emoji, tagline, ribbon, date_upd)
				 VALUES (?, ?, ?, ?, ?, NOW())
				 ON DUPLICATE KEY UPDATE palette = VALUES(palette), emoji = VALUES(emoji),
				 tagline = VALUES(tagline), ribbon = VALUES(ribbon), date_upd = NOW()',
				[$idCategory, $palette, $emoji, $tagline, $ribbon]
			);

			if (array_key_exists('show_on_home', $row) || isset($row['_home_present'])) {
				Category::setShowOnHome($idCategory, !empty($row['show_on_home']));
			}
		}

		self::$frontConfig = null;
		self::$autoPalettes = null;
	}

	/**
	 * Ana sayfada "Ana sayfada göster" işaretli dolu kategori yoksa (ör. ürünler XML ile
	 * yeni kategorilere aktarıldığında) menüdeki ürünlü kategorilerden vitrin blokları üretir.
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function fallbackHomeBlocks(int $limit = 10): array
	{
		if (!class_exists('Category') || !class_exists('Product')) {
			return [];
		}

		$blocks = [];

		try {
			foreach (Category::getMenuList() as $cat) {
				$id = (int) ($cat['id_category'] ?? 0);

				if ($id <= 0 || empty($cat['active'])) {
					continue;
				}

				$products = Product::getActiveList($id, $limit);

				if (!$products) {
					continue;
				}

				$cat['image_url'] = $cat['image_url'] ?? Category::getImageUrl($id);
				$blocks[] = [
					'category' => $cat,
					'products' => $products,
					'url' => Category::getUrl($cat),
				];
			}
		} catch (Throwable $e) {
			error_log('antepli-vitrin fallback: ' . $e->getMessage());

			return [];
		}

		return $blocks;
	}

	/** @return list<array<string, mixed>> */
	public static function getAdminCategories(): array
	{
		$rows = DB::execute(
			'SELECT id_category, id_parent, category_name, category_link, active, show_on_home, home_position
			 FROM categories ORDER BY show_on_home DESC, home_position ASC, category_name ASC'
		) ?: [];
		$styles = self::getStyles();
		$auto = self::autoPalettes();
		$rootId = class_exists('Category', false) ? Category::getRootId() : 0;
		$out = [];

		foreach ($rows as $row) {
			$id = (int) $row['id_category'];

			if ($id === $rootId) {
				continue;
			}

			$style = $styles[$id] ?? ['palette' => '', 'emoji' => '', 'tagline' => '', 'ribbon' => ''];
			$row['style'] = $style;
			$row['auto_palette'] = $auto[$id] ?? self::guessPalette((string) $row['category_name']);
			$out[] = $row;
		}

		return $out;
	}

	/**
	 * Mağaza şablonuna verilen {$antepli} dizisi.
	 *
	 * @return array<string, mixed>
	 */
	public static function getFrontConfig(): array
	{
		if (self::$frontConfig !== null) {
			return self::$frontConfig;
		}

		$settings = self::getSettings();
		$styles = self::getStyles();

		// Ayar yapılmamış kategoriler için ada göre otomatik palet
		foreach (self::autoPalettes() as $id => $autoPalette) {
			$current = $styles[$id] ?? ['palette' => '', 'emoji' => '', 'tagline' => '', 'ribbon' => ''];

			if ($current['palette'] === '') {
				$current['palette'] = $autoPalette;
			}

			$styles[$id] = $current;
		}

		$whatsapp = (string) ($settings['AU_WHATSAPP'] ?? '');
		$waLink = '';

		if ($whatsapp !== '') {
			$waLink = 'https://wa.me/' . $whatsapp . '?text=' . rawurlencode((string) ($settings['AU_WHATSAPP_TEXT'] ?? ''));
		}

		$marquee = array_values(array_filter(array_map('trim', explode('•', (string) ($settings['AU_MARQUEE'] ?? '')))));

		self::$frontConfig = [
			'enabled' => true,
			'version' => self::VERSION,
			'announce' => $settings['AU_ANNOUNCE'],
			'hero_eyebrow' => $settings['AU_HERO_EYEBROW'],
			'hero_title' => $settings['AU_HERO_TITLE'],
			'hero_text' => $settings['AU_HERO_TEXT'],
			'hero_cta' => $settings['AU_HERO_CTA'],
			'hero_cta2' => $settings['AU_HERO_CTA2'],
			'hero_cta2_url' => $settings['AU_HERO_CTA2_URL'],
			'badges' => array_values(array_filter([$settings['AU_BADGE_1'], $settings['AU_BADGE_2'], $settings['AU_BADGE_3']])),
			'showcase_title' => $settings['AU_SHOWCASE_TITLE'],
			'showcase_text' => $settings['AU_SHOWCASE_TEXT'],
			'whatsapp_link' => $waLink,
			'map_url' => self::sanitizeMapLink((string) ($settings['AU_MAP_URL'] ?? '')),
			'show_home_slider' => $settings['AU_SHOW_HOME_SLIDER'] === '1',
			'show_sprinkles' => $settings['AU_SHOW_SPRINKLES'] === '1',
			'show_marquee' => $settings['AU_SHOW_MARQUEE'] === '1',
			'marquee' => $marquee,
			'footer_text' => $settings['AU_FOOTER_TEXT'],
			'nav_mode' => $settings['AU_NAV_MODE'] === 'magaza' ? 'magaza' : 'kurumsal',
			'nav_links' => self::navLinks(),
			'menu_url' => AntepliMenuService::menuUrl(),
			'shop_url' => rtrim((string) ($GLOBALS['domain'] ?? ''), '/') . '/' . self::SHOP_ROUTE,
			'menu_title' => $settings['AU_MENU_TITLE'] !== '' ? $settings['AU_MENU_TITLE'] : 'Menü',
			'menu_intro' => $settings['AU_MENU_INTRO'],
			'menu_note' => $settings['AU_MENU_NOTE'],
			'logo_url' => self::logoUrl(),
			'hero_images' => self::parseImageList((string) ($settings['AU_HERO_IMAGES'] ?? '')),
			'styles' => $styles,
		];

		return self::$frontConfig;
	}

	/* ------------------------------------------------------------------ */
	/* Kurumsal menü ve sayfalar                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Kurumsal üst menü: ana sayfa tek sayfadır (bölümlere çapa ile gidilir),
	 * QR menü ve mağaza ayrı sayfalardır.
	 *
	 * @return list<array{label: string, url: string, slug: string}>
	 */
	public static function navLinks(): array
	{
		global $domain;

		$base = rtrim((string) $domain, '/') . '/';
		$menuTitle = trim((string) Settings::get('AU_MENU_TITLE'));

		return [
			['label' => 'Ana Sayfa', 'url' => $base, 'slug' => 'home'],
			['label' => 'Hakkımızda', 'url' => $base . '#hakkimizda', 'slug' => 'hakkimizda'],
			['label' => 'Vizyon & Misyon', 'url' => $base . '#vizyon-misyon', 'slug' => 'vizyon-misyon'],
			['label' => $menuTitle !== '' ? $menuTitle : 'Menü', 'url' => $base . AntepliMenuService::ROUTE, 'slug' => AntepliMenuService::ROUTE],
			['label' => 'Online Sipariş', 'url' => $base . self::SHOP_ROUTE, 'slug' => self::SHOP_ROUTE],
			['label' => 'İletişim', 'url' => $base . '#iletisim', 'slug' => 'iletisim'],
		];
	}

	/**
	 * Tek sayfalık ana sayfanın içerikleri: Hakkımızda ve Vizyon & Misyon metinleri
	 * (Sayfalar/CMS'ten), menü bölümlerinin önizlemesi.
	 *
	 * @return array{about: array{title: string, html: string}, vision: list<array{title: string, html: string}>, menu: list<array<string, mixed>>, menu_count: int}
	 */
	public static function onePage(): array
	{
		$out = ['about' => ['title' => 'Hakkımızda', 'html' => ''], 'vision' => [], 'menu' => [], 'menu_count' => 0];

		try {
			if (class_exists('Cms')) {
				$about = Cms::getBySlug('hakkimizda');

				if ($about && (int) ($about['active'] ?? 1) === 1) {
					$out['about'] = ['title' => (string) ($about['title'] ?? 'Hakkımızda'), 'html' => (string) ($about['content'] ?? '')];
				}

				$vision = Cms::getBySlug('vizyon-misyon');

				if ($vision && (int) ($vision['active'] ?? 1) === 1) {
					$out['vision'] = self::splitByHeadings((string) ($vision['content'] ?? ''), (string) ($vision['title'] ?? 'Vizyon & Misyon'));
				}
			}

			foreach (AntepliMenuService::getMenu(true) as $section) {
				$image = '';

				foreach ($section['items'] as $item) {
					if ((string) $item['image_url'] !== '') {
						$image = (string) $item['image_url'];
						break;
					}
				}

				$count = count($section['items']);
				$out['menu_count'] += $count;
				$out['menu'][] = [
					'id' => (int) $section['id_section'],
					'name' => (string) $section['name'],
					'note' => (string) $section['note'],
					'count' => $count,
					'image' => $image,
				];
			}
		} catch (Throwable $e) {
			error_log('antepli-vitrin onepage: ' . $e->getMessage());
		}

		return $out;
	}

	/**
	 * CMS içeriğini h2/h3 başlıklarına göre kartlara böler ("Misyonumuz", "Vizyonumuz"…).
	 *
	 * @return list<array{title: string, html: string}>
	 */
	private static function splitByHeadings(string $html, string $fallbackTitle): array
	{
		$html = trim($html);

		if ($html === '') {
			return [];
		}

		$parts = preg_split('#<h[23][^>]*>(.*?)</h[23]>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

		if (!is_array($parts) || count($parts) < 3) {
			return [['title' => $fallbackTitle, 'html' => $html]];
		}

		$blocks = [];
		$intro = trim((string) $parts[0]);

		if ($intro !== '') {
			$blocks[] = ['title' => $fallbackTitle, 'html' => $intro];
		}

		for ($i = 1; $i + 1 < count($parts); $i += 2) {
			$title = trim(html_entity_decode(strip_tags((string) $parts[$i]), ENT_QUOTES, 'UTF-8'));
			$body = trim((string) $parts[$i + 1]);

			if ($title !== '' || $body !== '') {
				$blocks[] = ['title' => $title, 'html' => $body];
			}
		}

		return $blocks;
	}

	/** Menü boşsa hazır kafe çeşitlerini (fotoğraflarıyla, fiyatsız) bir kez yükler. */
	private static function seedMenuOnce(): void
	{
		if (Settings::get('AU_MENU_SEEDED') === '1') {
			return;
		}

		try {
			if (AntepliMenuService::isEmpty()) {
				require_once __DIR__ . '/AntepliMenuSeed.php';
				$dir = 'modules/antepli-vitrin/assets/menu/';

				foreach (AntepliMenuSeed::data() as [$name, $note, $items]) {
					$section = AntepliMenuService::saveSection(['name' => $name, 'note' => $note, 'active' => 1]);

					if (empty($section['id'])) {
						continue;
					}

					foreach ($items as [$itemName, $description, $image, $price, $unit]) {
						AntepliMenuService::saveItem([
							'id_section' => (int) $section['id'],
							'name' => $itemName,
							'description' => $description,
							'price' => (string) $price,
							'unit' => $unit,
							'image' => $dir . $image,
							'active' => 1,
						]);
					}
				}
			}
		} catch (Throwable $e) {
			error_log('antepli-vitrin menu seed: ' . $e->getMessage());

			return;
		}

		Settings::set('AU_MENU_SEEDED', '1');
	}

	/**
	 * Hazır menü çeşitlerine tahmini (piyasa ortalaması) fiyat ve birim yazar. Yalnızca fiyatı
	 * boş olan çeşitlere dokunur; yönetimden girilmiş fiyatı ezmez. Bir kez çalışır
	 * (AU_MENU_PRICES_SEEDED). Çeşit, hazır görseliyle ya da adıyla eşleştirilir.
	 */
	private static function seedMenuPricesOnce(): void
	{
		if (Settings::get('AU_MENU_PRICES_SEEDED') === '1') {
			return;
		}

		try {
			require_once __DIR__ . '/AntepliMenuSeed.php';
			$dir = 'modules/antepli-vitrin/assets/menu/';

			foreach (AntepliMenuSeed::data() as [, , $items]) {
				foreach ($items as [$itemName, , $image, $price, $unit]) {
					DB::execute(
						'UPDATE `' . AntepliMenuService::T_ITEMS . '`'
						. ' SET price = ?, unit = IF(unit = \'\', ?, unit)'
						. ' WHERE price = 0 AND (image = ? OR name = ?)',
						[(float) $price, $unit, $dir . $image, $itemName]
					);
				}
			}
		} catch (Throwable $e) {
			error_log('antepli-vitrin menu prices: ' . $e->getMessage());

			return;
		}

		Settings::set('AU_MENU_PRICES_SEEDED', '1');
	}

	/**
	 * İçecek ve atıştırmalık bölümlerini menünün sonuna bir kez ekler (AU_MENU_DRINKS_SEEDED).
	 * Aynı adlı bölüm varsa onu kullanır; bölümde aynı adlı çeşit varsa atlar (fiyatına dokunmaz).
	 */
	private static function seedDrinksOnce(): void
	{
		if (Settings::get('AU_MENU_DRINKS_SEEDED') === '1') {
			return;
		}

		try {
			require_once __DIR__ . '/AntepliMenuSeed.php';

			foreach (AntepliMenuSeed::drinks() as [$name, $items]) {
				$idSection = (int) DB::getValue('SELECT id_section FROM `' . AntepliMenuService::T_SECTIONS . '` WHERE name = ? LIMIT 1', [$name]);

				if ($idSection <= 0) {
					$section = AntepliMenuService::saveSection(['name' => $name, 'note' => '', 'active' => 1]);
					$idSection = (int) ($section['id'] ?? 0);
				}

				if ($idSection <= 0) {
					continue;
				}

				foreach ($items as [$itemName, $price]) {
					$exists = DB::getValue('SELECT id_item FROM `' . AntepliMenuService::T_ITEMS . '` WHERE id_section = ? AND name = ? LIMIT 1', [$idSection, $itemName]);

					if ($exists) {
						continue;
					}

					AntepliMenuService::saveItem(['id_section' => $idSection, 'name' => $itemName, 'price' => (string) $price, 'active' => 1]);
				}
			}
		} catch (Throwable $e) {
			error_log('antepli-vitrin drinks seed: ' . $e->getMessage());

			return;
		}

		Settings::set('AU_MENU_DRINKS_SEEDED', '1');
	}

	/**
	 * "Vizyon & Misyon" sayfası yoksa taslak olarak oluşturur; "Hakkımızda" hâlâ FriSay'in
	 * hazır metnindeyse markaya uygun bir taslakla değiştirir. Elle düzenlenmiş içeriğe dokunmaz.
	 * Bir kez çalışır (AU_PAGES_SEEDED).
	 */
	private static function ensureCorporatePages(): void
	{
		if (Settings::get('AU_PAGES_SEEDED') === '1' || !class_exists('Cms') || !class_exists('Lang')) {
			return;
		}

		try {
			Cms::ensureSchema();
			$langs = Lang::getAvailable();

			if (!Cms::exists('vizyon-misyon')) {
				$content = self::visionDraft();
				$entries = [];

				foreach ($langs as $lang) {
					$entries[$lang] = ['title' => 'Vizyon & Misyon', 'slug' => 'vizyon-misyon', 'summary' => 'Antepli Ustalar\'ın vizyonu, misyonu ve değerleri.', 'content' => $content];
				}

				Cms::save(0, ['active' => 1, 'show_footer' => 1, 'position' => 2, 'langs' => $entries]);
			}

			// Hakkımızda: yalnızca FriSay'in hazır metni duruyorsa değiştir
			$about = self::aboutDraft();

			DB::execute(
				"UPDATE cms_lang cl JOIN cms_pages cp ON cp.id_cms = cl.id_cms
				 SET cl.content = ?, cl.summary = ?
				 WHERE cp.slug = 'hakkimizda' AND (cl.content LIKE '<p>FShop, açık kaynak e-ticaret%' OR cl.content LIKE '<p>PrinceX, açık kaynak e-ticaret%')",
				[$about, 'Antepli Ustalar: Antep usulü kuru pasta, kurabiye, kahke ve kerebiç.']
			);
		} catch (Throwable $e) {
			error_log('antepli-vitrin pages: ' . $e->getMessage());

			return;
		}

		Settings::set('AU_PAGES_SEEDED', '1');
	}

	/**
	 * İşletme bilgileri (Google işletme kaydından, Aralık 2026): telefon, adres, çalışma saatleri.
	 * Bir kez yazılır (AU_BIZ_INFO); sonrasında Ayarlar'dan yapılan değişikliklere dokunulmaz.
	 * WhatsApp numarası yalnızca kurulumdan kalan örnek numaraysa değiştirilir.
	 */
	private static function applyBusinessInfoOnce(): void
	{
		if (Settings::get('AU_BIZ_INFO') === '1') {
			return;
		}

		Settings::set('CONTACT_PHONE', '0531 432 74 24');
		Settings::set('CONTACT_PHONE_TEL', '+905314327424');
		Settings::set('CONTACT_ADDRESS', 'Fıstıklı Mahallesi, 152072 Nolu Sokak No: 31/B, Şehitkamil / Gaziantep');
		Settings::set('CONTACT_CITY', 'Gaziantep');
		Settings::set('POSTAL_CODE', '27100');
		Settings::set('OPEN_HOUR', '06:00');
		Settings::set('CLOSE_HOUR', '22:00');

		$placeholders = ['905551112233', '905550000000'];

		foreach (['AU_WHATSAPP', 'WHATSAPP_PHONE'] as $key) {
			if (in_array(preg_replace('/\D+/', '', (string) Settings::get($key)), $placeholders, true)) {
				Settings::set($key, '905314327424');
			}
		}

		Settings::set('AU_BIZ_INFO', '1');
		self::$frontConfig = null;
	}

	/** Hakkımızda taslağı */
	private static function aboutDraft(): string
	{
		return '<p>Antepli Ustalar, Antep usulü kuru pasta, kurabiye, kahke ve kerebiç üretimi yapan bir fırın işletmesidir. Ürünlerimiz kendi fırınımızda günlük olarak üretilmektedir.</p>'
			. '<p>Ürünlerimizi mağazamızdan kilo veya kutu olarak satın alabilir, kargoya uygun çeşitleri sitemiz üzerinden sipariş edebilirsiniz. Bayram, özel gün ve kurumsal ihtiyaçlarınız için toplu sipariş kabul ediyoruz.</p>'
			. '<p class="mb-0 mt-4">Bilgi ve sipariş için <a href="contact">iletişim</a> sayfamızdan bize ulaşabilirsiniz.</p>';
	}

	/** Vizyon & Misyon taslağı */
	private static function visionDraft(): string
	{
		return '<h2 class="fs-6">Misyonumuz</h2>'
			. '<p>Antep usulü kahke, kerebiç ve kuru pasta çeşitlerini geleneksel tarifine bağlı kalarak günlük üretmek ve müşterilerimize uygun fiyatla sunmak.</p>'
			. '<h2 class="fs-6 mt-4">Vizyonumuz</h2>'
			. '<p>Kuru pasta ve kahke alanında tanınan ve tercih edilen bir marka olmak, ürünlerimizi Türkiye genelinde müşterilerimize ulaştırmak.</p>'
			. '<h2 class="fs-6 mt-4">Kalite İlkelerimiz</h2>'
			. '<ul><li>Ürünlerimiz günlük olarak üretilir.</li>'
			. '<li>Tariflerde ve kullanılan malzemede değişiklik yapılmaz.</li>'
			. '<li>Fiyat ve gramaj bilgisi açık olarak belirtilir.</li>'
			. '<li>Üretim ve paketleme hijyen kurallarına uygun yapılır.</li></ul>';
	}

	/**
	 * Önceki sürümlerin hazır metinleri hiç düzenlenmemişse yenileriyle değiştirir: Hakkımızda,
	 * Vizyon & Misyon, menü bölüm notları, /sosyal tanıtım yazısı. Birebir eşleşme arar; elle
	 * düzenlenmiş içeriğe dokunmaz. Metin sürümü başına bir kez çalışır (AU_COPY_REFRESHED).
	 */
	private static function refreshCopyOnce(): void
	{
		if (Settings::get('AU_COPY_REFRESHED') === self::COPY_VERSION) {
			return;
		}

		$oldAbout = [
			'<p>Antepli Ustalar, Gaziantep\'in fırın geleneğini sofralarınıza taşıyan bir kuru pasta ve kurabiye fırınıdır. '
				. 'Kerebiçten köylü kahkesine, çubuk kahkeden şekerli ve tuzlu kuru pastaya kadar bütün çeşitlerimizi her gün taze üretiyoruz.</p>'
				. '<p>Mağazamızda vitrinden seçtiğiniz çeşitleri çayınızın yanında tadabilir, dilerseniz kiloyla ya da kutuyla alabilirsiniz. '
				. 'Kargoya uygun ürünlerimizi sitemizden sipariş verebilir; bayram, misafir ve kurumsal ikramlarınız için toplu sipariş oluşturabilirsiniz.</p>'
				. '<p class="mb-0 mt-4">Sorularınız ve toplu siparişleriniz için <a href="contact">iletişim</a> sayfamızdan bize ulaşabilirsiniz.</p>',
			'<p>Antepli Ustalar bir kuru pasta ve kurabiye fırınıdır. Kerebiç, köylü kahkesi, çubuk kahke, şekerli ve tuzlu kuru pasta yapıyoruz. Ürünlerimiz günlük çıkar.</p>'
				. '<p>Mağazamızdan kiloyla ya da kutuyla alabilirsiniz. Kargoya uygun olanları sitemizden de sipariş verebilirsiniz. Bayram ve misafir için toplu sipariş de alıyoruz.</p>'
				. '<p class="mb-0 mt-4">Sormak istediğiniz bir şey olursa <a href="contact">iletişim</a> sayfasından bize ulaşabilirsiniz.</p>',
		];
		$oldVision = [
			'<h2 class="fs-6">Misyonumuz</h2>'
				. '<p>Antep\'in yöresel fırın lezzetlerini usta elinden çıktığı gibi; taze, özenli ve dürüst fiyatla sofralarınıza ulaştırmak.</p>'
				. '<h2 class="fs-6 mt-4">Vizyonumuz</h2>'
				. '<p>Kahke, kerebiç ve kuru pastada güvenle tercih edilen bir marka olmak; geleneksel tarifleri bozmadan Türkiye\'nin her yerine ulaştırmak.</p>'
				. '<h2 class="fs-6 mt-4">Değerlerimiz</h2>'
				. '<ul><li><strong>Tazelik:</strong> Her gün üretim, bekletilmiş ürün yok.</li>'
				. '<li><strong>Ustalık:</strong> Tarifler ustalarımızın elinden, ölçüsü bozulmadan.</li>'
				. '<li><strong>Dürüstlük:</strong> Ne görüyorsanız o; açık fiyat, doğru gramaj.</li>'
				. '<li><strong>Temizlik:</strong> Üretimden paketlemeye kadar hijyen önceliğimiz.</li></ul>',
			'<h2 class="fs-6">Misyonumuz</h2>'
				. '<p>Antep usulü kahke, kerebiç ve kuru pastayı tarifini bozmadan, günlük yapıp uygun fiyata satmak.</p>'
				. '<h2 class="fs-6 mt-4">Vizyonumuz</h2>'
				. '<p>Kuru pasta ve kahke denince ilk akla gelen fırınlardan biri olmak ve ürünlerimizi Türkiye\'nin her yerine gönderebilmek.</p>'
				. '<h2 class="fs-6 mt-4">Dikkat ettiklerimiz</h2>'
				. '<ul><li>Ürünler günlük çıkar, bayat ürün satmayız.</li>'
				. '<li>Tarifi ve malzemeyi değiştirmeyiz.</li>'
				. '<li>Fiyat ve gramaj etikette ne yazıyorsa odur.</li>'
				. '<li>Üretim ve paketleme temiz ortamda yapılır.</li></ul>',
		];

		try {
			foreach (['hakkimizda' => [$oldAbout, self::aboutDraft()], 'vizyon-misyon' => [$oldVision, self::visionDraft()]] as $slug => [$olds, $new]) {
				foreach ($olds as $old) {
					DB::execute(
						'UPDATE cms_lang cl JOIN cms_pages cp ON cp.id_cms = cl.id_cms SET cl.content = ? WHERE cp.slug = ? AND cl.content = ?',
						[$new, $slug, $old]
					);
				}
			}

			foreach (['Her sabah taze, sıcak fırından' => 'Her sabah taze çıkar', 'Taze ekmek, günlük yeşillik' => ''] as $old => $new) {
				DB::execute('UPDATE `' . AntepliMenuService::T_SECTIONS . '` SET note = ? WHERE note = ?', [$new, $old]);
			}

			if (class_exists('AntepliSocialService') && in_array(trim((string) Settings::get(AntepliSocialService::KEY_BIO)), AntepliSocialService::OLD_BIOS, true)) {
				Settings::set(AntepliSocialService::KEY_BIO, AntepliSocialService::DEFAULT_BIO);
			}
		} catch (Throwable $e) {
			error_log('antepli-vitrin copy: ' . $e->getMessage());

			return;
		}

		Settings::set('AU_COPY_REFRESHED', self::COPY_VERSION);
	}
}

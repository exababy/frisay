<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

/**
 * /sosyal — sosyal medya profiline konan tek bağlantı sayfası ("link in bio").
 * Sitenin menülerinde yer almaz; üst/alt bilgi olmadan, kendi hafif şablonuyla açılır.
 *
 * Bağlantılar yönetimden kaydedilene kadar site ayarlarından (menü, mağaza, WhatsApp,
 * Instagram, telefon, adres) kendiliğinden üretilir; kaydedildikten sonra kayıtlı liste geçerlidir.
 */
class AntepliSocialService
{
	public const ROUTE = 'sosyal';
	public const KEY_LINKS = 'AU_SOCIAL_LINKS';
	public const KEY_TITLE = 'AU_SOCIAL_TITLE';
	public const KEY_BIO = 'AU_SOCIAL_BIO';
	public const MAX_LINKS = 20;
	public const DEFAULT_BIO = 'Antep usulü kuru pasta, kurabiye, kahke ve kerebiç üretimi.';

	/** Önceki sürümlerin hazır tanıtım yazıları (elle değiştirilmediyse yenisiyle değişir) */
	public const OLD_BIOS = [
		'Kerebiç, kahke ve kuru pasta. Sıcak fırından, her gün taze.',
		'Kuru pasta, kurabiye, kahke ve kerebiç.',
	];

	public static function url(): string
	{
		return self::base() . self::ROUTE;
	}

	private static function base(): string
	{
		return rtrim((string) ($GLOBALS['domain'] ?? ''), '/') . '/';
	}

	/** @return array<string, string> simge anahtarı => yönetimde görünen ad */
	public static function iconNames(): array
	{
		return [
			'link' => 'Bağlantı',
			'menu' => 'Menü',
			'bag' => 'Sipariş / mağaza',
			'whatsapp' => 'WhatsApp',
			'instagram' => 'Instagram',
			'phone' => 'Telefon',
			'pin' => 'Konum',
			'globe' => 'Web sitesi',
			'mail' => 'E-posta',
			'gift' => 'Hediye / kampanya',
			'star' => 'Yıldız',
			'facebook' => 'Facebook',
			'tiktok' => 'TikTok',
			'youtube' => 'YouTube',
			'x' => 'X',
		];
	}

	/** Sabit (güvenilir) SVG içeriği; şablonda nofilter ile basılır. */
	public static function iconSvg(string $name): string
	{
		$stroke = ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
		$paths = [
			'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
			'menu' => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4Z"/><path d="M9 9h6M9 13h6"/>',
			'bag' => '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/>',
			'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
			'phone' => '<path d="M6.6 3h3l1.5 4.5-2 1.5a12 12 0 0 0 5.9 5.9l1.5-2 4.5 1.5v3A2.6 2.6 0 0 1 18.4 21 15.4 15.4 0 0 1 3 5.6 2.6 2.6 0 0 1 5.6 3h1Z"/>',
			'pin' => '<path d="M12 21s7-6.1 7-11.5A7 7 0 0 0 5 9.5C5 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
			'mail' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/>',
			'gift' => '<rect x="3.5" y="9" width="17" height="11" rx="2"/><path d="M3.5 13h17M12 9v11M12 9c-1.5-4-6-3.5-5 0M12 9c1.5-4 6-3.5 5 0"/>',
			'star' => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9L12 3.5Z"/>',
			'tiktok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.3 2.6 2 4.5 4.8 4.8"/>',
			'youtube' => '<rect x="2.5" y="6" width="19" height="12" rx="4"/><path d="m10 9.5 5 2.5-5 2.5v-5Z" fill="currentColor"/>',
			'x' => '<path d="M5 4l14 16M19 4 5 20"/>',
		];
		$filled = [
			'whatsapp' => '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 13.8c-.2.6-1.3 1.2-1.8 1.3-.5 0-1 .3-3.3-.7a11.4 11.4 0 0 1-4.5-4 5.2 5.2 0 0 1-1.1-2.7 3 3 0 0 1 .9-2.2c.3-.3.6-.3.8-.3h.6c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6-.4.4c-.1.2-.3.3-.1.6a8.5 8.5 0 0 0 1.6 2 7.7 7.7 0 0 0 2.3 1.4c.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3a2.4 2.4 0 0 1-.1 1.4Z"/>',
			'facebook' => '<path d="M13.5 21v-8h2.7l.4-3.2h-3.1V7.8c0-.9.3-1.5 1.6-1.5h1.7V3.4a22 22 0 0 0-2.4-.1c-2.4 0-4.1 1.5-4.1 4.2v2.3H7.6V13h2.7v8h3.2Z"/>',
		];

		if (isset($filled[$name])) {
			return '<svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true">' . $filled[$name] . '</svg>';
		}

		return '<svg viewBox="0 0 24 24" width="22" height="22"' . $stroke . ' aria-hidden="true">' . ($paths[$name] ?? $paths['link']) . '</svg>';
	}

	/**
	 * Site ayarlarından üretilen hazır liste.
	 *
	 * @return list<array{title: string, sub: string, url: string, icon: string}>
	 */
	public static function defaults(): array
	{
		$menuTitle = trim((string) Settings::get('AU_MENU_TITLE')) ?: 'Menü';
		$links = [
			['title' => $menuTitle, 'sub' => 'Ürünler ve güncel fiyatlar', 'url' => AntepliMenuService::ROUTE, 'icon' => 'menu'],
			['title' => 'Online Sipariş', 'sub' => 'Kargo ile gönderim', 'url' => AntepliVitrinService::SHOP_ROUTE, 'icon' => 'bag'],
		];

		$whatsapp = preg_replace('/\D+/', '', (string) Settings::get('AU_WHATSAPP')) ?? '';

		if ($whatsapp !== '') {
			$links[] = [
				'title' => 'WhatsApp',
				'sub' => 'Sipariş ve bilgi',
				'url' => 'https://wa.me/' . $whatsapp . '?text=' . rawurlencode((string) Settings::get('AU_WHATSAPP_TEXT')),
				'icon' => 'whatsapp',
			];
		}

		$instagram = trim((string) Settings::get('INSTAGRAM_LINK'));

		if ($instagram !== '') {
			$links[] = ['title' => 'Instagram', 'sub' => self::handle($instagram), 'url' => $instagram, 'icon' => 'instagram'];
		}

		$phone = trim((string) Settings::get('CONTACT_PHONE'));
		$phoneTel = trim((string) Settings::get('CONTACT_PHONE_TEL')) ?: $phone;

		if ($phone !== '') {
			$links[] = ['title' => 'Telefon', 'sub' => $phone, 'url' => 'tel:' . preg_replace('/[^\d+]/', '', $phoneTel), 'icon' => 'phone'];
		}

		$address = trim((string) Settings::get('CONTACT_ADDRESS'));

		$mapUrl = AntepliVitrinService::sanitizeMapLink((string) Settings::get('AU_MAP_URL'));

		if ($address !== '' || $mapUrl !== '') {
			$links[] = [
				'title' => 'Adres ve yol tarifi',
				'sub' => mb_substr($address, 0, 80),
				'url' => $mapUrl !== '' ? $mapUrl : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address),
				'icon' => 'pin',
			];
		}

		$links[] = ['title' => 'Kurumsal web sitemiz', 'sub' => self::host(), 'url' => '/', 'icon' => 'globe'];

		return $links;
	}

	public static function isCustomized(): bool
	{
		return trim((string) Settings::get(self::KEY_LINKS)) !== '';
	}

	/**
	 * Kayıtlı liste; hiç kaydedilmemişse hazır liste.
	 *
	 * @return list<array{title: string, sub: string, url: string, icon: string}>
	 */
	public static function links(): array
	{
		$stored = json_decode((string) Settings::get(self::KEY_LINKS), true);

		if (!is_array($stored)) {
			return self::defaults();
		}

		$links = [];

		foreach ($stored as $row) {
			if (is_array($row) && ($link = self::cleanLink($row)) !== null) {
				$links[] = $link;
			}
		}

		return $links;
	}

	public static function title(): string
	{
		$title = trim((string) Settings::get(self::KEY_TITLE));

		if ($title !== '') {
			return $title;
		}

		return trim((string) Settings::get('SITE_NAME')) ?: 'Antepli Ustalar';
	}

	public static function bio(): string
	{
		return self::isCustomized() ? trim((string) Settings::get(self::KEY_BIO)) : self::DEFAULT_BIO;
	}

	/**
	 * Yönetim formunu kaydeder: links[n][title|sub|url|icon|pos|delete].
	 *
	 * @param array<string, mixed> $post
	 * @return array{success: bool, message: string}
	 */
	public static function save(array $post): array
	{
		$rows = is_array($post['links'] ?? null) ? $post['links'] : [];
		$links = [];
		$order = 0;

		foreach ($rows as $row) {
			$order++;

			if (!is_array($row) || !empty($row['delete'])) {
				continue;
			}

			$link = self::cleanLink($row);

			if ($link === null) {
				continue;
			}

			$pos = trim((string) ($row['pos'] ?? ''));
			$links[] = [is_numeric($pos) ? (float) $pos : 1000 + $order, $order, $link];
		}

		usort($links, static function (array $a, array $b): int {
			return [$a[0], $a[1]] <=> [$b[0], $b[1]];
		});

		$links = array_slice(array_column($links, 2), 0, self::MAX_LINKS);

		Settings::set(self::KEY_LINKS, (string) json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
		Settings::set(self::KEY_TITLE, self::text((string) ($post['social_title'] ?? ''), 80));
		Settings::set(self::KEY_BIO, self::text((string) ($post['social_bio'] ?? ''), 200));

		return ['success' => true, 'message' => 'Sosyal bağlantı sayfası kaydedildi (' . count($links) . ' bağlantı).'];
	}

	/** Kayıtlı listeyi siler; sayfa yeniden site ayarlarından üretilir. */
	public static function reset(): void
	{
		Settings::set(self::KEY_LINKS, '');
		Settings::set(self::KEY_TITLE, '');
		Settings::set(self::KEY_BIO, '');
	}

	/**
	 * Şablon verisi.
	 *
	 * @return array<string, mixed>
	 */
	public static function page(): array
	{
		$links = [];

		foreach (self::links() as $link) {
			$href = self::href($link['url']);
			$links[] = $link + [
				'href' => $href,
				'external' => strpos($href, self::base()) !== 0 && preg_match('#^https?://#i', $href) === 1,
				'svg' => self::iconSvg($link['icon']),
			];
		}

		$socials = [];
		$map = [
			'instagram' => 'INSTAGRAM_LINK',
			'facebook' => 'FACEBOOK_LINK',
			'tiktok' => 'TIKTOK_LINK',
			'youtube' => 'YOUTUBE_LINK',
			'x' => 'X_LINK',
		];

		foreach ($map as $icon => $key) {
			$url = self::cleanUrl((string) Settings::get($key));

			if ($url !== '' && preg_match('#^https?://#i', $url)) {
				$socials[] = ['label' => self::iconNames()[$icon], 'href' => $url, 'svg' => self::iconSvg($icon)];
			}
		}

		return [
			'title' => self::title(),
			'bio' => self::bio(),
			'logo' => AntepliVitrinService::logoUrl(),
			'links' => $links,
			'socials' => $socials,
			'url' => self::url(),
			'site_url' => self::base(),
			'host' => self::host(),
			'css' => self::base() . 'modules/antepli-vitrin/assets/css/sosyal.css?v=' . AntepliVitrinService::VERSION,
			'favicon' => self::base() . 'img/favicon.ico?v=' . AntepliVitrinService::VERSION,
		];
	}

	/** Göreli adresi (ör. "menu", "/") site adresine tamamlar. */
	public static function href(string $url): string
	{
		if (preg_match('#^(https?://|tel:|mailto:)#i', $url)) {
			return $url;
		}

		return self::base() . ltrim($url, '/');
	}

	/**
	 * @param array<string, mixed> $row
	 * @return array{title: string, sub: string, url: string, icon: string}|null
	 */
	private static function cleanLink(array $row): ?array
	{
		$title = self::text((string) ($row['title'] ?? ''), 80);
		$url = self::cleanUrl((string) ($row['url'] ?? ''));

		if ($title === '' || $url === '') {
			return null;
		}

		$icon = (string) ($row['icon'] ?? 'link');

		return [
			'title' => $title,
			'sub' => self::text((string) ($row['sub'] ?? ''), 120),
			'url' => $url,
			'icon' => isset(self::iconNames()[$icon]) ? $icon : 'link',
		];
	}

	/** http(s), tel:, mailto: ya da site içi göreli yol; diğer şemalar (javascript: vb.) reddedilir. */
	private static function cleanUrl(string $url): string
	{
		$url = trim(preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '');

		if ($url === '' || strlen($url) > 500) {
			return '';
		}

		if (preg_match('#^https?://[^\s"\'<>]+$#i', $url) || preg_match('#^tel:\+?[0-9]{3,20}$#', $url) || preg_match('#^mailto:[^\s"\'<>@]+@[^\s"\'<>@]+$#i', $url)) {
			return $url;
		}

		if (preg_match('#^/?[A-Za-z0-9_\-./]*([?\#][A-Za-z0-9_\-./=&%\#]*)?$#', $url) && strpos($url, '//') === false) {
			return $url;
		}

		return '';
	}

	private static function text(string $value, int $max): string
	{
		return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? ''), 0, $max);
	}

	private static function host(): string
	{
		$host = (string) parse_url(self::base(), PHP_URL_HOST);

		return preg_replace('/^www\./', '', $host) ?? $host;
	}

	/** instagram.com/antepliustalar/ → @antepliustalar */
	private static function handle(string $url): string
	{
		$path = trim((string) parse_url($url, PHP_URL_PATH), '/');

		return $path !== '' && strpos($path, '/') === false ? '@' . $path : '';
	}
}

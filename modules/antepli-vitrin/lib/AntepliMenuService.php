<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

/**
 * QR menü: mağaza ürünlerinden bağımsız, sade "bölüm → çeşit → fiyat" listesi.
 *
 * - /menu adresinde yayınlanır (masalardaki QR kod bu adrese gider)
 * - Sepet / stok yok; yalnızca ad, açıklama, fiyat, birim ve görsel
 * - Yönetim: Antepli Vitrin › QR Menü sekmesi
 */
class AntepliMenuService
{
	public const T_SECTIONS = 'antepli_menu_sections';
	public const T_ITEMS = 'antepli_menu_items';
	public const ROUTE = 'menu';

	private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp'];
	private const IMAGE_MAX_BYTES = 6291456; // 6 MB

	/** İdempotent: tablolar yoksa oluşturur. */
	public static function migrate(): void
	{
		DB::execute(
			'CREATE TABLE IF NOT EXISTS `' . self::T_SECTIONS . '` (
			  `id_section` int(11) NOT NULL AUTO_INCREMENT,
			  `name` varchar(120) NOT NULL,
			  `note` varchar(255) NOT NULL DEFAULT \'\',
			  `position` int(11) NOT NULL DEFAULT 0,
			  `active` tinyint(1) NOT NULL DEFAULT 1,
			  PRIMARY KEY (`id_section`),
			  KEY `position` (`position`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
		);

		DB::execute(
			'CREATE TABLE IF NOT EXISTS `' . self::T_ITEMS . '` (
			  `id_item` int(11) NOT NULL AUTO_INCREMENT,
			  `id_section` int(11) NOT NULL,
			  `name` varchar(160) NOT NULL,
			  `description` varchar(400) NOT NULL DEFAULT \'\',
			  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
			  `unit` varchar(32) NOT NULL DEFAULT \'\',
			  `badge` varchar(40) NOT NULL DEFAULT \'\',
			  `image` varchar(255) NOT NULL DEFAULT \'\',
			  `position` int(11) NOT NULL DEFAULT 0,
			  `active` tinyint(1) NOT NULL DEFAULT 1,
			  PRIMARY KEY (`id_item`),
			  KEY `id_section` (`id_section`, `position`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
		);
	}

	public static function uploadDir(): string
	{
		return dirname(__DIR__) . '/assets/uploads/menu';
	}

	/** Site köküne göre yol (uploadDir'in web karşılığı). */
	private static function uploadWebPath(): string
	{
		return 'modules/antepli-vitrin/assets/uploads/menu';
	}

	public static function menuUrl(): string
	{
		global $domain;

		return rtrim((string) $domain, '/') . '/' . self::ROUTE;
	}

	/** Kayıtlı görsel değerini tam adrese çevirir (tam URL ya da site köküne göre yol). */
	public static function imageUrl(string $image): string
	{
		global $domain;

		$image = trim($image);

		if ($image === '') {
			return '';
		}

		if (preg_match('#^https?://#i', $image)) {
			return $image;
		}

		return rtrim((string) $domain, '/') . '/' . ltrim($image, '/');
	}

	public static function isEmpty(): bool
	{
		return (int) DB::getValue('SELECT COUNT(*) FROM `' . self::T_SECTIONS . '`') === 0;
	}

	/**
	 * Bölümler ve çeşitleri.
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function getMenu(bool $activeOnly = true): array
	{
		$sections = DB::execute(
			'SELECT * FROM `' . self::T_SECTIONS . '`' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY position ASC, id_section ASC'
		) ?: [];
		$items = DB::execute(
			'SELECT * FROM `' . self::T_ITEMS . '`' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY position ASC, id_item ASC'
		) ?: [];
		$bySection = [];

		foreach ($items as $item) {
			$price = (float) $item['price'];
			$item['price'] = $price;
			$item['price_formatted'] = $price > 0 ? Tools::displayPrice($price) : '';
			$item['image_url'] = self::imageUrl((string) $item['image']);
			$bySection[(int) $item['id_section']][] = $item;
		}

		$out = [];

		foreach ($sections as $section) {
			$id = (int) $section['id_section'];
			$section['items'] = $bySection[$id] ?? [];

			if ($activeOnly && $section['items'] === []) {
				continue;
			}

			$out[] = $section;
		}

		return $out;
	}

	/** @return array{success: bool, message: string, id?: int} */
	public static function saveSection(array $data): array
	{
		$id = (int) ($data['id_section'] ?? 0);
		$name = self::clean((string) ($data['name'] ?? ''), 120);

		if ($name === '') {
			return ['success' => false, 'message' => 'Bölüm adı boş olamaz.'];
		}

		$fields = [
			'name' => $name,
			'note' => self::clean((string) ($data['note'] ?? ''), 255),
			'position' => (int) ($data['position'] ?? 0),
			'active' => !empty($data['active']) ? 1 : 0,
		];

		if ($id > 0) {
			DB::update(self::T_SECTIONS, $fields, 'id_section = :where_id', ['where_id' => $id]);

			return ['success' => true, 'message' => 'Bölüm güncellendi.', 'id' => $id];
		}

		if ($fields['position'] === 0) {
			$fields['position'] = 1 + (int) DB::getValue('SELECT COALESCE(MAX(position), 0) FROM `' . self::T_SECTIONS . '`');
		}

		$newId = (int) DB::insert(self::T_SECTIONS, $fields);

		return ['success' => $newId > 0, 'message' => $newId > 0 ? 'Bölüm eklendi.' : 'Bölüm eklenemedi.', 'id' => $newId];
	}

	/** @return array{success: bool, message: string} */
	public static function deleteSection(int $id): array
	{
		if ($id <= 0) {
			return ['success' => false, 'message' => 'Bölüm bulunamadı.'];
		}

		$items = DB::execute('SELECT id_item FROM `' . self::T_ITEMS . '` WHERE id_section = ?', [$id]) ?: [];

		foreach ($items as $item) {
			self::deleteItem((int) $item['id_item']);
		}

		DB::execute('DELETE FROM `' . self::T_SECTIONS . '` WHERE id_section = ?', [$id]);

		return ['success' => true, 'message' => 'Bölüm ve içindeki çeşitler silindi.'];
	}

	/**
	 * @param array<string, mixed> $data
	 * @param array<string, mixed>|null $file $_FILES biçiminde tek dosya
	 * @return array{success: bool, message: string, id?: int}
	 */
	public static function saveItem(array $data, ?array $file = null): array
	{
		$id = (int) ($data['id_item'] ?? 0);
		$idSection = (int) ($data['id_section'] ?? 0);
		$name = self::clean((string) ($data['name'] ?? ''), 160);

		if ($name === '') {
			return ['success' => false, 'message' => 'Çeşit adı boş olamaz.'];
		}

		if ($idSection <= 0 || DB::getValue('SELECT id_section FROM `' . self::T_SECTIONS . '` WHERE id_section = ?', [$idSection]) === false) {
			return ['success' => false, 'message' => 'Bölüm bulunamadı.'];
		}

		$existing = $id > 0 ? DB::getRowSafe(self::T_ITEMS, 'id_item = ?', [$id]) : null;
		$fields = [
			'id_section' => $idSection,
			'name' => $name,
			'description' => self::clean((string) ($data['description'] ?? ''), 400),
			'price' => self::parsePrice((string) ($data['price'] ?? '0')),
			'unit' => self::clean((string) ($data['unit'] ?? ''), 32),
			'badge' => self::clean((string) ($data['badge'] ?? ''), 40),
			'position' => (int) ($data['position'] ?? 0),
			'active' => !empty($data['active']) ? 1 : 0,
		];

		if (array_key_exists('image', $data)) {
			$fields['image'] = self::clean((string) $data['image'], 255);
		}

		if (!empty($data['remove_image']) && $existing) {
			self::removeUploadedImage((string) $existing['image']);
			$fields['image'] = '';
		}

		if ($file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
			$upload = self::storeUpload($file);

			if (!$upload['success']) {
				return ['success' => false, 'message' => $name . ': ' . $upload['message']];
			}

			if ($existing) {
				self::removeUploadedImage((string) $existing['image']);
			}

			$fields['image'] = $upload['path'];
		}

		if ($existing) {
			DB::update(self::T_ITEMS, $fields, 'id_item = :where_id', ['where_id' => $id]);

			return ['success' => true, 'message' => 'Çeşit güncellendi.', 'id' => $id];
		}

		if ($fields['position'] === 0) {
			$fields['position'] = 1 + (int) DB::getValue('SELECT COALESCE(MAX(position), 0) FROM `' . self::T_ITEMS . '` WHERE id_section = ?', [$idSection]);
		}

		$newId = (int) DB::insert(self::T_ITEMS, $fields);

		return ['success' => $newId > 0, 'message' => $newId > 0 ? 'Çeşit eklendi.' : 'Çeşit eklenemedi.', 'id' => $newId];
	}

	/** @return array{success: bool, message: string} */
	public static function deleteItem(int $id): array
	{
		$row = $id > 0 ? DB::getRowSafe(self::T_ITEMS, 'id_item = ?', [$id]) : null;

		if (!$row) {
			return ['success' => false, 'message' => 'Çeşit bulunamadı.'];
		}

		self::removeUploadedImage((string) $row['image']);
		DB::execute('DELETE FROM `' . self::T_ITEMS . '` WHERE id_item = ?', [$id]);

		return ['success' => true, 'message' => 'Çeşit silindi.'];
	}

	/**
	 * Mağazadaki kategori ve ürünlerden menü taslağı çıkarır. Aynı adlı bölüm varsa atlar,
	 * var olan menüye dokunmaz.
	 *
	 * @return array{success: bool, message: string}
	 */
	public static function importFromShop(): array
	{
		if (!class_exists('Category') || !class_exists('Product')) {
			return ['success' => false, 'message' => 'Mağaza sınıfları yüklenemedi.'];
		}

		global $domain;

		$base = rtrim((string) $domain, '/') . '/';
		$sections = 0;
		$count = 0;

		foreach (Category::getMenuList() as $cat) {
			$name = trim((string) ($cat['category_name'] ?? ''));

			if ($name === '' || DB::getValue('SELECT id_section FROM `' . self::T_SECTIONS . '` WHERE name = ? LIMIT 1', [$name]) !== false) {
				continue;
			}

			$products = Product::getActiveList((int) $cat['id_category'], 200);

			if (!$products) {
				continue;
			}

			$section = self::saveSection(['name' => $name, 'active' => 1]);

			if (empty($section['id'])) {
				continue;
			}

			$sections++;

			foreach ($products as $p) {
				$title = trim((string) ($p['product_name'] ?? ''));
				$unit = '';

				// "Fıstıklı Kerebiç (1 kg)" → ad: "Fıstıklı Kerebiç", birim: "1 kg"
				if (preg_match('/^(.*\S)\s*\(([^()]{1,24})\)\s*$/u', $title, $m)) {
					$title = $m[1];
					$unit = $m[2];
				}

				$image = (string) ($p['image_url'] ?? '');

				if ($image !== '' && strpos($image, 'favicon') !== false) {
					$image = '';
				}

				// Kendi sitemizdeki görseller köke göre yol olarak saklanır (alan adı değişse de çalışır)
				if ($image !== '' && strpos($image, $base) === 0) {
					$image = substr($image, strlen($base));
				}

				$saved = self::saveItem([
					'id_section' => (int) $section['id'],
					'name' => $title,
					'description' => trim(strip_tags((string) ($p['short_description'] ?? $p['description_short'] ?? ''))),
					'price' => (string) ($p['price'] ?? '0'),
					'unit' => $unit,
					'image' => $image,
					'active' => 1,
				]);

				if (!empty($saved['success'])) {
					$count++;
				}
			}
		}

		if ($sections === 0) {
			return ['success' => false, 'message' => 'Aktarılacak yeni kategori bulunamadı (aynı adlı bölümler atlanır).'];
		}

		return ['success' => true, 'message' => $sections . ' bölüm, ' . $count . ' çeşit mağaza ürünlerinden aktarıldı. Ad ve fiyatları aşağıdan düzenleyebilirsiniz.'];
	}

	/** "1.250,50", "1250.5", "45" → 1250.50 */
	public static function parsePrice(string $value): float
	{
		$value = trim(str_replace(['₺', 'TL', 'tl', ' '], '', $value));

		if ($value === '') {
			return 0.0;
		}

		if (strpos($value, ',') !== false) {
			$value = str_replace('.', '', $value);
			$value = str_replace(',', '.', $value);
		}

		return is_numeric($value) ? max(0.0, round((float) $value, 2)) : 0.0;
	}

	private static function clean(string $value, int $max): string
	{
		$value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');

		return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
	}

	/** @return array{success: bool, message: string, path?: string} */
	private static function storeUpload(array $file): array
	{
		if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
			return ['success' => false, 'message' => 'Görsel yüklenemedi (dosya çok büyük olabilir).'];
		}

		if ((int) ($file['size'] ?? 0) > self::IMAGE_MAX_BYTES) {
			return ['success' => false, 'message' => 'Görsel 6 MB sınırını aşıyor.'];
		}

		$info = @getimagesize((string) $file['tmp_name']);
		$types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

		if (!$info || !isset($types[$info[2]])) {
			return ['success' => false, 'message' => 'Yalnızca JPG, PNG veya WEBP görsel yüklenebilir.'];
		}

		$dir = self::uploadDir();

		if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
			return ['success' => false, 'message' => 'Görsel klasörü oluşturulamadı (modules/antepli-vitrin/assets/uploads yazılabilir olmalı).'];
		}

		if (!is_file($dir . '/index.php')) {
			@file_put_contents($dir . '/index.php', "<?php\nhttp_response_code(404);\n");
		}

		$ext = $types[$info[2]];
		$filename = 'menu_' . date('Ymd_His') . '_' . substr(bin2hex(random_bytes(6)), 0, 10);
		$target = $dir . '/' . $filename . '.' . $ext;

		// Büyük fotoğrafları (telefon çekimi) menü için yeterli boyuta küçült
		if (!self::resizeTo((string) $file['tmp_name'], $info, $dir . '/' . $filename . '.jpg')) {
			if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
				return ['success' => false, 'message' => 'Görsel kaydedilemedi.'];
			}

			return ['success' => true, 'message' => '', 'path' => self::uploadWebPath() . '/' . $filename . '.' . $ext];
		}

		return ['success' => true, 'message' => '', 'path' => self::uploadWebPath() . '/' . $filename . '.jpg'];
	}

	/** GD varsa görseli en fazla 1000 px'e indirip JPEG olarak kaydeder. */
	private static function resizeTo(string $source, array $info, string $target, int $max = 1000): bool
	{
		if (!function_exists('imagecreatetruecolor')) {
			return false;
		}

		$loaders = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
		$loader = $loaders[$info[2]] ?? '';

		if ($loader === '' || !function_exists($loader)) {
			return false;
		}

		$src = @$loader($source);

		if (!$src) {
			return false;
		}

		$w = imagesx($src);
		$h = imagesy($src);
		$scale = min(1, $max / max($w, $h));
		$nw = max(1, (int) round($w * $scale));
		$nh = max(1, (int) round($h * $scale));
		$dst = imagecreatetruecolor($nw, $nh);
		// Saydam PNG'ler beyaz zemine oturur
		imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
		imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
		$ok = imagejpeg($dst, $target, 84);
		imagedestroy($src);
		imagedestroy($dst);

		return (bool) $ok;
	}

	/** Yalnızca bu modülün yükleme klasöründeki dosyaları siler (repo ile gelen ya da ürün görsellerine dokunmaz). */
	private static function removeUploadedImage(string $image): void
	{
		$prefix = self::uploadWebPath() . '/';

		if ($image === '' || strpos($image, $prefix) !== 0) {
			return;
		}

		$name = basename($image);

		// Aynı dosyayı başka bir çeşit kullanıyorsa bırak
		if ((int) DB::getValue('SELECT COUNT(*) FROM `' . self::T_ITEMS . '` WHERE image = ?', [$image]) > 1) {
			return;
		}

		$path = self::uploadDir() . '/' . $name;

		if (is_file($path)) {
			@unlink($path);
		}
	}
}

<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

/**
 * QR menünün ilk içeriği: mağazanın kafe / tuzlu çeşitleri (fotoğraflar assets/menu altında).
 * Adlar fotoğraflardan çıkarılmış taslaktır; fiyatlar piyasa ortalamasına göre TAHMİNİDİR
 * (2026 sonu, TL) ve yönetimden düzenlenir.
 * Menü yalnızca boşken ve bir kez yüklenir (AntepliVitrinService::seedMenuOnce); fiyatlar
 * yalnızca fiyatı boş olan çeşitlere bir kez yazılır (seedMenuPricesOnce).
 */
class AntepliMenuSeed
{
	/** @return list<array{0: string, 1: string, 2: list<array{0: string, 1: string, 2: string, 3: int, 4: string}>}> [bölüm, not, [[ad, açıklama, görsel, fiyat, birim]]] */
	public static function data(): array
	{
		return [
			['Poğaçalar', 'Her sabah taze çıkar', [
				['Sade Poğaça', '', 'sade-pogaca.jpg', 20, 'adet'],
				['Peynirli Poğaça', 'Beyaz peynirli', 'peynirli-pogaca.jpg', 25, 'adet'],
				['Susamlı Poğaça', 'Susam ve çörek otlu', 'susamli-pogaca.jpg', 25, 'adet'],
				['Bol Susamlı Poğaça', '', 'bol-susamli-pogaca.jpg', 25, 'adet'],
				['Çörek Otlu Poğaça', '', 'corek-otlu-pogaca.jpg', 25, 'adet'],
				['Haşhaşlı Poğaça', '', 'hashasli-pogaca.jpg', 25, 'adet'],
				['Dereotlu Poğaça', '', 'dereotlu-pogaca.jpg', 25, 'adet'],
				['Ispanaklı Poğaça', '', 'ispanakli-pogaca.jpg', 30, 'adet'],
				['Kurabiye Poğaça', 'Kıyır hamur, peynirli', 'kurabiye-pogaca.jpg', 30, 'adet'],
				['Oval Susamlı Poğaça', '', 'oval-susamli-pogaca.jpg', 25, 'adet'],
				['Simit Poğaça', 'Bol susamlı', 'simit-pogaca.jpg', 25, 'adet'],
				['Papatya Poğaça', 'Koparmalık, susamlı', 'papatya-pogaca.jpg', 60, 'adet'],
				['Sandviç Ekmeği', 'Yumuşak, susamlı', 'sandvic-ekmegi.jpg', 15, 'adet'],
			]],
			['Börekler', 'El açması ve milföy çeşitleri', [
				['Peynirli Çıtır Börek', '', 'peynirli-citir-borek.jpg', 60, 'adet'],
				['Ispanaklı Çıtır Börek', '', 'ispanakli-citir-borek.jpg', 60, 'adet'],
				['Patatesli Çıtır Börek', '', 'patatesli-citir-borek.jpg', 55, 'adet'],
				['Kol Böreği', '', 'kol-boregi.jpg', 80, 'porsiyon'],
				['Susamlı Kol Böreği', '', 'susamli-kol-boregi.jpg', 80, 'porsiyon'],
				['Rulo Börek', '', 'rulo-borek.jpg', 50, 'adet'],
				['Peynirli Halka Börek', '', 'peynirli-halka-borek.jpg', 70, 'adet'],
				['Ispanaklı Halka Börek', '', 'ispanakli-halka-borek.jpg', 70, 'adet'],
				['Susamlı Halka Börek', '', 'susamli-halka-borek.jpg', 70, 'adet'],
				['Üçgen Milföy Börek', '', 'ucgen-milfoy-borek.jpg', 45, 'adet'],
			]],
			['Simit & Açma', '', [
				['Simit', '', 'simit.jpg', 20, 'adet'],
				['Simit Tabağı', 'Simit, beyaz peynir, domates, salatalık, yeşillik', 'simit-tabagi.jpg', 120, 'porsiyon'],
				['Susamlı Açma', '', 'susamli-acma.jpg', 25, 'adet'],
				['Tahıllı Açma', 'Ay çekirdeği, susam ve keten tohumlu', 'tahilli-acma.jpg', 30, 'adet'],
			]],
			['Sandviçler', '', [
				['Somun Sandviç', 'Peynir, domates, salatalık, marul', 'somun-sandvic.jpg', 90, 'adet'],
				['Çıtır Ekmek Sandviç', 'Kaşar, beyaz peynir, domates, salatalık, marul', 'citir-ekmek-sandvic.jpg', 110, 'adet'],
				['Zeytinli Ekmek Sandviç', 'Peynir, domates, salatalık, marul', 'zeytinli-ekmek-sandvic.jpg', 110, 'adet'],
				['Tam Buğday Sandviç', 'Kaşar, domates, salatalık, marul', 'tam-bugday-sandvic.jpg', 100, 'adet'],
			]],
			['Pizza', '', [
				['Pizza', 'Kaşar, sucuk, zeytin, biber', 'pizza.jpg', 120, 'adet'],
				['Mini Pizza', 'Kaşar, sucuk, zeytin, mısır', 'mini-pizza.jpg', 45, 'adet'],
			]],
			['Tatlı Çeşitler', '', [
				['Fıstıklı Katmer', 'Antep fıstıklı', 'fistikli-katmer.jpg', 220, 'porsiyon'],
				['Çikolatalı Çörek', '', 'cikolatali-corek.jpg', 45, 'adet'],
				['Kremalı Çörek', '', 'kremali-corek.jpg', 45, 'adet'],
			]],
		];
	}

	/**
	 * İçecekler ve atıştırmalıklar (işletmenin verdiği liste, Aralık 2026). Görselsiz çeşitlerdir.
	 * Menüye bir kez eklenir (AntepliVitrinService::seedDrinksOnce); aynı adlı bölüm ya da çeşit varsa atlanır.
	 *
	 * @return list<array{0: string, 1: list<array{0: string, 1: int}>}> [bölüm, [[ad, fiyat]]]
	 */
	public static function drinks(): array
	{
		return [
			['Sıcak İçecekler', [
				['Çay', 15],
				['Türk Kahvesi', 120],
			]],
			['Sıcak Kahveler', [
				['Espresso', 180],
				['Double Espresso', 180],
				['Americano', 180],
				['Ristretto', 180],
				['Lungo', 180],
				['Caffè Latte', 220],
				['Cappuccino', 220],
				['Flat White', 220],
				['Caffè Mocha', 220],
				['White Chocolate Mocha', 220],
				['Caramel Macchiato', 220],
				['Espresso Macchiato', 220],
				['Vanilla Latte', 220],
				['Caramel Latte', 220],
				['Hazelnut Latte', 220],
				['Cortado', 220],
			]],
			['Soğuk Kahveler', [
				['Iced Espresso', 180],
				['Iced Americano', 180],
				['Iced Latte', 220],
				['Iced Mocha', 220],
				['Iced White Chocolate Mocha', 220],
				['Iced Caramel Macchiato', 220],
				['Iced Vanilla Latte', 220],
				['Iced Caramel Latte', 220],
				['Iced Hazelnut Latte', 220],
				['Iced Flat White', 220],
				['Frappe', 220],
				['Caramel Frappe', 220],
				['Chocolate Frappe', 220],
			]],
			['Gazlı İçecekler', [
				['Beypazarı Sade Soda', 15],
				['Limonlu Soda', 20],
				['Elmalı Soda', 20],
				['Çilekli Soda', 20],
				['Karadutlu Soda', 20],
				['Mandalinalı Soda', 20],
				['Cam Şişe Kola', 30],
				['Niğde Gazozu', 30],
				['Sarıyer Kola 330 ml', 45],
				['Sarıyer Kola 1 L', 55],
				['Sarıyer Kola 2,5 L', 75],
			]],
			['Meyve Suları', [
				['DİMES Şeftali', 20],
				['DİMES Vişne', 20],
				['DİMES Kayısı', 20],
				['DİMES Karışık', 20],
				['DİMES Portakal', 20],
				['Teneke Şeftali 250 ml', 40],
				['Teneke Vişne 250 ml', 40],
				['Teneke Kayısı 250 ml', 40],
				['Teneke Karışık 250 ml', 40],
				['DİMES Şeftali 1 L', 70],
				['DİMES Vişne 1 L', 70],
				['DİMES Kayısı 1 L', 70],
				['DİMES Karışık 1 L', 70],
				['DİMES Portakal 1 L', 70],
			]],
			['Soğuk Çaylar', [
				['Didi Şeftali 330 ml', 40],
				['Didi Limon 330 ml', 40],
				['Didi Bergamot 330 ml', 40],
				['Didi Şeftali 2,5 L', 75],
				['Didi Limon 2,5 L', 75],
				['Didi Bergamot 2,5 L', 75],
			]],
			['Süt ve Ayran', [
				['Çilekli Süt 200 ml', 25],
				['Muzlu Süt 200 ml', 25],
				['Kakaolu Süt 200 ml', 25],
				['Ayran', 25],
			]],
			['Limonata ve Portakal Suyu', [
				['Limonata', 70],
				['Portakal Suyu', 90],
			]],
			['Su', [
				['Su', 10],
				['Su 1 L', 15],
			]],
			['Atıştırmalıklar', [
				['Söğüş', 50],
			]],
		];
	}
}

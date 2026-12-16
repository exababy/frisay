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
			['Poğaçalar', 'Her sabah taze, sıcak fırından', [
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
			['Sandviçler', 'Taze ekmek, günlük yeşillik', [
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
}

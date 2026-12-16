<?php

if (!defined('IN_SCRIPT') && !defined('IN_ADMIN')) {
	exit;
}

/**
 * QR menünün ilk içeriği: mağazanın kafe / tuzlu çeşitleri (fotoğraflar assets/menu altında).
 * Adlar fotoğraflardan çıkarılmış taslaktır, fiyatlar boştur; yönetimden düzenlenir.
 * Yalnızca menü boşken ve bir kez yüklenir (AntepliVitrinService::seedMenuOnce).
 */
class AntepliMenuSeed
{
	/** @return list<array{0: string, 1: string, 2: list<array{0: string, 1: string, 2: string}>}> [bölüm, not, [[ad, açıklama, görsel]]] */
	public static function data(): array
	{
		return [
			['Poğaçalar', 'Her sabah taze, sıcak fırından', [
				['Sade Poğaça', '', 'sade-pogaca.jpg'],
				['Peynirli Poğaça', 'Beyaz peynirli', 'peynirli-pogaca.jpg'],
				['Susamlı Poğaça', 'Susam ve çörek otlu', 'susamli-pogaca.jpg'],
				['Bol Susamlı Poğaça', '', 'bol-susamli-pogaca.jpg'],
				['Çörek Otlu Poğaça', '', 'corek-otlu-pogaca.jpg'],
				['Haşhaşlı Poğaça', '', 'hashasli-pogaca.jpg'],
				['Dereotlu Poğaça', '', 'dereotlu-pogaca.jpg'],
				['Ispanaklı Poğaça', '', 'ispanakli-pogaca.jpg'],
				['Kurabiye Poğaça', 'Kıyır hamur, peynirli', 'kurabiye-pogaca.jpg'],
				['Oval Susamlı Poğaça', '', 'oval-susamli-pogaca.jpg'],
				['Simit Poğaça', 'Bol susamlı', 'simit-pogaca.jpg'],
				['Papatya Poğaça', 'Koparmalık, susamlı', 'papatya-pogaca.jpg'],
				['Sandviç Ekmeği', 'Yumuşak, susamlı', 'sandvic-ekmegi.jpg'],
			]],
			['Börekler', 'El açması ve milföy çeşitleri', [
				['Peynirli Çıtır Börek', '', 'peynirli-citir-borek.jpg'],
				['Ispanaklı Çıtır Börek', '', 'ispanakli-citir-borek.jpg'],
				['Patatesli Çıtır Börek', '', 'patatesli-citir-borek.jpg'],
				['Kol Böreği', '', 'kol-boregi.jpg'],
				['Susamlı Kol Böreği', '', 'susamli-kol-boregi.jpg'],
				['Rulo Börek', '', 'rulo-borek.jpg'],
				['Peynirli Halka Börek', '', 'peynirli-halka-borek.jpg'],
				['Ispanaklı Halka Börek', '', 'ispanakli-halka-borek.jpg'],
				['Susamlı Halka Börek', '', 'susamli-halka-borek.jpg'],
				['Üçgen Milföy Börek', '', 'ucgen-milfoy-borek.jpg'],
			]],
			['Simit & Açma', '', [
				['Simit', '', 'simit.jpg'],
				['Simit Tabağı', 'Simit, beyaz peynir, domates, salatalık, yeşillik', 'simit-tabagi.jpg'],
				['Susamlı Açma', '', 'susamli-acma.jpg'],
				['Tahıllı Açma', 'Ay çekirdeği, susam ve keten tohumlu', 'tahilli-acma.jpg'],
			]],
			['Sandviçler', 'Taze ekmek, günlük yeşillik', [
				['Somun Sandviç', 'Peynir, domates, salatalık, marul', 'somun-sandvic.jpg'],
				['Çıtır Ekmek Sandviç', 'Kaşar, beyaz peynir, domates, salatalık, marul', 'citir-ekmek-sandvic.jpg'],
				['Zeytinli Ekmek Sandviç', 'Peynir, domates, salatalık, marul', 'zeytinli-ekmek-sandvic.jpg'],
				['Tam Buğday Sandviç', 'Kaşar, domates, salatalık, marul', 'tam-bugday-sandvic.jpg'],
			]],
			['Pizza', '', [
				['Pizza', 'Kaşar, sucuk, zeytin, biber', 'pizza.jpg'],
				['Mini Pizza', 'Kaşar, sucuk, zeytin, mısır', 'mini-pizza.jpg'],
			]],
			['Tatlı Çeşitler', '', [
				['Fıstıklı Katmer', 'Antep fıstıklı', 'fistikli-katmer.jpg'],
				['Çikolatalı Çörek', '', 'cikolatali-corek.jpg'],
				['Kremalı Çörek', '', 'kremali-corek.jpg'],
			]],
		];
	}
}

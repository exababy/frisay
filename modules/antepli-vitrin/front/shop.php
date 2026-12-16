<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

// Mağaza sayfası (/magaza): kargoyla satılan ürünlerin vitrinleri.
// Veriler FriSay'in ana sayfa denetleyicisinden gelir (categoryBlocks, newProducts, dealProducts…),
// böylece çekirdek güncellendiğinde bu sayfa da güncel kalır. Şablon: templates/antepli/magaza.tpl

require dirname(__DIR__, 3) . '/container/front/home.php';

$pageTitle = 'Online Sipariş';
$pageDesc = 'Kargoyla gönderdiğimiz kuru pasta, kurabiye, kahke ve kerebiç çeşitleri.';
$css = false;
$js = false;

<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

// QR menü sayfası (/menu). Şablon: templates/antepli/menu.tpl
// $smarty, $domain vb. index.php tarafından yüklenmiştir.

require_once dirname(__DIR__) . '/lib/AntepliVitrinService.php';

$auSettings = AntepliVitrinService::getSettings();
$auMenuTitle = trim((string) ($auSettings['AU_MENU_TITLE'] ?? '')) ?: 'Menü';
$auMenuIntro = trim((string) ($auSettings['AU_MENU_INTRO'] ?? ''));

$pageTitle = $auMenuTitle;
$pageDesc = $auMenuIntro !== '' ? $auMenuIntro : $auMenuTitle;
$css = false;
$js = false;

$smarty->assign([
	'auMenu' => AntepliMenuService::getMenu(true),
	'auMenuTitle' => $auMenuTitle,
	'auMenuIntro' => $auMenuIntro,
	'auMenuNote' => trim((string) ($auSettings['AU_MENU_NOTE'] ?? '')),
	'breadcrumb' => [
		['name' => translate('Home Page'), 'url' => $domain],
		['name' => $auMenuTitle, 'url' => ''],
	],
]);

<?php

if (!defined('IN_SCRIPT')) {
	exit;
}

// Sosyal bağlantı sayfası (/sosyal). Sitenin üst/alt bilgisi olmadan, kendi şablonuyla açılır.
// Şablon: modules/antepli-vitrin/assets/templates/front/sosyal.tpl

require_once dirname(__DIR__) . '/lib/AntepliVitrinService.php';
require_once dirname(__DIR__) . '/lib/AntepliSocialService.php';

$skipPageRender = true;

header('X-Robots-Tag: noindex, follow');
$smarty->assign('auSocial', AntepliSocialService::page());
$smarty->display('file:' . dirname(__DIR__) . '/assets/templates/front/sosyal.tpl');

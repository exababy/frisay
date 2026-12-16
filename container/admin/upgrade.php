<?php

	if (!defined('IN_ADMIN')) {
		exit;
	}

	$flash = '';
	$flashType = 'success';
	$upgradeLogs = [];

	// Uzaktan güncelleme (denetim + tek tıkla kurulum) kaldırıldı: güncellemeler git ile gelir.
	// Bu sayfa yalnızca bekleyen veritabanı adımlarını uygular.

	if (Tools::isSubmit('runUpgrade')) {
		$postToken = (string) Tools::getValue('token');

		if (!hash_equals((string) $adminToken, $postToken)) {
			$flash = adminT('Invalid request');
			$flashType = 'danger';
		} else {
			$result = Upgrade::runPending();
			$flash = (string) ($result['message'] ?? '');
			$flashType = !empty($result['success']) ? 'success' : 'danger';
			$upgradeLogs = is_array($result['logs'] ?? null) ? $result['logs'] : [];
		}
	}

	$installed = Upgrade::getInstalledVersion();
	$code = Upgrade::getCodeVersion();
	$pending = Upgrade::getPending();
	$upToDate = Upgrade::isUpToDate();
	$changelog = Upgrade::parseChangelogBetween($installed, $code);

	$smarty->assign([
		'flash' => $flash,
		'flashType' => $flashType,
		'upgradeLogs' => $upgradeLogs,
		'upgradeInstalled' => $installed,
		'upgradeCode' => $code,
		'upgradePending' => $pending,
		'upgradeUpToDate' => $upToDate,
		'upgradeChangelog' => $changelog,
	]);

	AdminPage::add('upgrade', 'System update');

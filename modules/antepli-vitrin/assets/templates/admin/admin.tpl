{if $cvFlash}
<div class="alert alert-{$cvFlashType|escape} cv-admin-flash">{$cvFlash|escape}</div>
{/if}

<div class="cv-admin">
	<div class="cv-admin__head">
		<div class="cv-admin__brand">
			<span class="cv-admin__logo" aria-hidden="true"><img src="{$cvLogoUrl|escape}" alt=""></span>
			<div>
				<h2 class="cv-admin__title">Antepli Vitrin <small>v{$cvVersion|escape}</small></h2>
				<p class="cv-admin__lead">Her ürün grubu ayrı bir vitrin. Vitrin tonlarını, sloganları ve ana sayfa metinlerini buradan yönetin.</p>
			</div>
		</div>
		<div class="cv-admin__status">
			{if !$cvThemeExists}
				<span class="badge bg-danger">templates/antepli bulunamadı</span>
			{elseif $cvThemeActive}
				<span class="badge bg-success">Antepli Ustalar teması aktif</span>
			{else}
				<form method="post" class="d-inline">
					<input type="hidden" name="token" value="{$adminToken}">
					<button type="submit" name="cvActivateTheme" value="1" class="btn btn-sm btn-primary">Antepli Ustalar temasını etkinleştir</button>
				</form>
			{/if}
		</div>
	</div>

	<ul class="nav nav-tabs cv-admin__tabs" role="tablist">
		<li class="nav-item"><a class="nav-link{if $cvTab == 'vitrin'} active{/if}" href="{$moduleConfigUrl}?tab=vitrin">Kategori vitrinleri</a></li>
		<li class="nav-item"><a class="nav-link{if $cvTab == 'genel'} active{/if}" href="{$moduleConfigUrl}?tab=genel">Ana sayfa &amp; genel</a></li>
		<li class="nav-item"><a class="nav-link{if $cvTab == 'menu'} active{/if}" href="{$moduleConfigUrl}?tab=menu">QR Menü</a></li>
		<li class="nav-item"><a class="nav-link{if $cvTab == 'sosyal'} active{/if}" href="{$moduleConfigUrl}?tab=sosyal">Sosyal (bağlantı sayfası)</a></li>
		<li class="nav-item"><a class="nav-link{if $cvTab == 'moduller'} active{/if}" href="{$moduleConfigUrl}?tab=moduller">Modüller (toplu kurulum)</a></li>
	</ul>

	{if $cvTab == 'vitrin'}
	<div class="admin-panel p-3 cv-admin__panel">
		<p class="text-muted small mb-3">
			Ana sayfada yalnızca <strong>“Ana sayfada göster”</strong> işaretli kategoriler vitrin olarak listelenir (sıra: Kategoriler sayfasındaki ana sayfa sırası).
			Palet seçmezseniz kategori adına göre otomatik renk atanır (ör. “Kerebiç” → fıstık yeşili, “Kahke” → susam, “İzmir Bombası” → vişne).
		</p>
		<form method="post">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="table-responsive">
				<table class="table align-middle cv-admin__table">
					<thead>
						<tr>
							<th>Kategori</th>
							<th class="text-center">Ana sayfada</th>
							<th>Vitrin paleti</th>
							<th>Slogan</th>
							<th>Kurdele</th>
						</tr>
					</thead>
					<tbody>
					{foreach $cvCategories as $c}
						{assign var=_pal value=$c.style.palette|default:''}
						{assign var=_effective value=$_pal}
						{if $_effective == ''}{assign var=_effective value=$c.auto_palette}{/if}
						<tr{if !$c.active} class="opacity-50"{/if}>
							<td>
								<div class="d-flex align-items-center gap-2">
									<span class="cv-swatch" style="background:{$cvPalettes[$_effective].swatch|default:'#eee'|escape};border-color:{$cvPalettes[$_effective].accent|default:'#ccc'|escape}"></span>
									<div>
										<strong>{$c.category_name|escape}</strong>
										<div class="small text-muted">/{$c.category_link|escape}{if !$c.active} · pasif{/if}</div>
									</div>
								</div>
							</td>
							<td class="text-center">
								<input type="hidden" name="styles[{$c.id_category}][_home_present]" value="1">
								<div class="form-check form-switch d-inline-block">
									<input class="form-check-input" type="checkbox" name="styles[{$c.id_category}][show_on_home]" value="1"{if $c.show_on_home} checked{/if}>
								</div>
							</td>
							<td>
								<select name="styles[{$c.id_category}][palette]" class="form-select form-select-sm">
									<option value="">Otomatik ({$cvPalettes[$c.auto_palette].label|default:$c.auto_palette|escape})</option>
									{foreach $cvPalettes as $key => $p}
									<option value="{$key|escape}"{if $_pal == $key} selected{/if}>{$p.label|escape}</option>
									{/foreach}
								</select>
							</td>
							<td><input type="text" name="styles[{$c.id_category}][tagline]" value="{$c.style.tagline|escape}" class="form-control form-control-sm" maxlength="190" placeholder="Kısa vitrin açıklaması"></td>
							<td><input type="text" name="styles[{$c.id_category}][ribbon]" value="{$c.style.ribbon|escape}" class="form-control form-control-sm" maxlength="64" placeholder="Günün favorisi"></td>
						</tr>
					{foreachelse}
						<tr><td colspan="5" class="text-muted">Henüz kategori yok. “Ana sayfa &amp; genel” sekmesinden demo vitrini yükleyebilirsiniz.</td></tr>
					{/foreach}
					</tbody>
				</table>
			</div>
			<div class="cv-palette-legend">
				{foreach $cvPalettes as $key => $p}
				<span class="cv-palette-legend__item"><span class="cv-swatch" style="background:{$p.swatch|escape};border-color:{$p.accent|escape}"></span>{$p.label|escape}</span>
				{/foreach}
			</div>
			<button type="submit" name="cvSaveStyles" value="1" class="btn btn-dark mt-3">Vitrinleri kaydet</button>
		</form>
	</div>
	{/if}

	{if $cvTab == 'genel'}
	<div class="row g-4">
		<div class="col-lg-8">
			<div class="admin-panel p-3 cv-admin__panel">
				<form method="post" class="row g-3">
					<input type="hidden" name="token" value="{$adminToken}">
					<div class="col-12"><h3 class="h6 mb-0">Duyuru bandı</h3></div>
					<div class="col-12">
						<input type="text" name="AU_ANNOUNCE" value="{$cvSettings.AU_ANNOUNCE|escape}" class="form-control" placeholder="Boş bırakırsanız gizlenir">
					</div>

					<div class="col-12 mt-4"><h3 class="h6 mb-0">Ana sayfa hero</h3></div>
					<div class="col-md-6">
						<label class="form-label">Üst küçük başlık</label>
						<input type="text" name="AU_HERO_EYEBROW" value="{$cvSettings.AU_HERO_EYEBROW|escape}" class="form-control">
					</div>
					<div class="col-md-6">
						<label class="form-label">Başlık</label>
						<input type="text" name="AU_HERO_TITLE" value="{$cvSettings.AU_HERO_TITLE|escape}" class="form-control">
					</div>
					<div class="col-12">
						<label class="form-label">Açıklama</label>
						<textarea name="AU_HERO_TEXT" class="form-control" rows="2">{$cvSettings.AU_HERO_TEXT|escape}</textarea>
					</div>
					<div class="col-12">
						<label class="form-label">Hero görselleri (en fazla 3 adres, her satıra bir tane)</label>
						<textarea name="AU_HERO_IMAGES" class="form-control" rows="3" placeholder="https://…/kerebic.jpg">{$cvSettings.AU_HERO_IMAGES|escape}</textarea>
						<div class="form-text">Boş bırakırsanız her vitrinin ilk ürün fotoğrafı kullanılır. Dikey (portre) fotoğraflar en iyi sonucu verir.</div>
					</div>
					<div class="col-md-4">
						<label class="form-label">Ana buton</label>
						<input type="text" name="AU_HERO_CTA" value="{$cvSettings.AU_HERO_CTA|escape}" class="form-control">
					</div>
					<div class="col-md-4">
						<label class="form-label">İkinci buton</label>
						<input type="text" name="AU_HERO_CTA2" value="{$cvSettings.AU_HERO_CTA2|escape}" class="form-control">
					</div>
					<div class="col-md-4">
						<label class="form-label">İkinci buton linki</label>
						<input type="text" name="AU_HERO_CTA2_URL" value="{$cvSettings.AU_HERO_CTA2_URL|escape}" class="form-control" placeholder="contact veya https://…">
					</div>
					<div class="col-md-4">
						<label class="form-label">Rozet 1</label>
						<input type="text" name="AU_BADGE_1" value="{$cvSettings.AU_BADGE_1|escape}" class="form-control">
					</div>
					<div class="col-md-4">
						<label class="form-label">Rozet 2</label>
						<input type="text" name="AU_BADGE_2" value="{$cvSettings.AU_BADGE_2|escape}" class="form-control">
					</div>
					<div class="col-md-4">
						<label class="form-label">Rozet 3</label>
						<input type="text" name="AU_BADGE_3" value="{$cvSettings.AU_BADGE_3|escape}" class="form-control">
					</div>

					<div class="col-12 mt-4"><h3 class="h6 mb-0">Vitrin bölümü</h3></div>
					<div class="col-md-5">
						<label class="form-label">Başlık</label>
						<input type="text" name="AU_SHOWCASE_TITLE" value="{$cvSettings.AU_SHOWCASE_TITLE|escape}" class="form-control">
					</div>
					<div class="col-md-7">
						<label class="form-label">Açıklama</label>
						<input type="text" name="AU_SHOWCASE_TEXT" value="{$cvSettings.AU_SHOWCASE_TEXT|escape}" class="form-control">
					</div>
					<div class="col-12">
						<label class="form-label">Kayan yazı (• ile ayırın)</label>
						<input type="text" name="AU_MARQUEE" value="{$cvSettings.AU_MARQUEE|escape}" class="form-control">
					</div>

					<div class="col-12 mt-4"><h3 class="h6 mb-0">Üst menü ve QR menü</h3></div>
					<div class="col-md-5">
						<label class="form-label">Üst menü (üç çizgi) içeriği</label>
						<select name="AU_NAV_MODE" class="form-select">
							<option value="kurumsal"{if $cvSettings.AU_NAV_MODE != 'magaza'} selected{/if}>Kurumsal: Ana Sayfa, Hakkımızda, Vizyon &amp; Misyon, Menü</option>
							<option value="magaza"{if $cvSettings.AU_NAV_MODE == 'magaza'} selected{/if}>Mağaza: vitrin (kategori) listesi</option>
						</select>
						<div class="form-text">Hakkımızda ve Vizyon &amp; Misyon metinleri: Sayfalar (CMS) bölümünden düzenlenir.</div>
					</div>
					<div class="col-md-3">
						<label class="form-label">Menü sayfası başlığı</label>
						<input type="text" name="AU_MENU_TITLE" value="{$cvSettings.AU_MENU_TITLE|escape}" class="form-control">
					</div>
					<div class="col-md-4">
						<label class="form-label">Menü alt notu</label>
						<input type="text" name="AU_MENU_NOTE" value="{$cvSettings.AU_MENU_NOTE|escape}" class="form-control">
					</div>
					<div class="col-12">
						<label class="form-label">Menü sayfası açıklaması</label>
						<input type="text" name="AU_MENU_INTRO" value="{$cvSettings.AU_MENU_INTRO|escape}" class="form-control">
					</div>

					<div class="col-12 mt-4"><h3 class="h6 mb-0">WhatsApp sipariş butonu</h3></div>
					<div class="col-md-5">
						<label class="form-label">Numara (ülke koduyla)</label>
						<input type="text" name="AU_WHATSAPP" value="{$cvSettings.AU_WHATSAPP|escape}" class="form-control" placeholder="905xxxxxxxxx">
					</div>
					<div class="col-md-7">
						<label class="form-label">Hazır mesaj</label>
						<input type="text" name="AU_WHATSAPP_TEXT" value="{$cvSettings.AU_WHATSAPP_TEXT|escape}" class="form-control">
					</div>

					<div class="col-12 mt-4"><h3 class="h6 mb-0">Footer</h3></div>
					<div class="col-12">
						<textarea name="AU_FOOTER_TEXT" class="form-control" rows="2">{$cvSettings.AU_FOOTER_TEXT|escape}</textarea>
					</div>

					<div class="col-12 mt-4"><h3 class="h6 mb-2">Görünüm</h3>
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" id="cvMarquee" name="AU_SHOW_MARQUEE" value="1"{if $cvSettings.AU_SHOW_MARQUEE == '1'} checked{/if}>
							<label class="form-check-label" for="cvMarquee">Kayan ürün bandı</label>
						</div>
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" id="cvSlider" name="AU_SHOW_HOME_SLIDER" value="1"{if $cvSettings.AU_SHOW_HOME_SLIDER == '1'} checked{/if}>
							<label class="form-check-label" for="cvSlider">Slider / Story modüllerini hero altında göster</label>
						</div>
					</div>

					<div class="col-12">
						<button type="submit" name="cvSaveSettings" value="1" class="btn btn-dark">Kaydet</button>
					</div>
				</form>
			</div>
		</div>
		<div class="col-lg-4">
			<div class="admin-panel p-3 cv-admin__panel mb-4">
				<h3 class="h6">Demo vitrin</h3>
				<p class="small text-muted">8 kategori (Kerebiç, Yöresel Kahkeler, Şekerli / Tuzlu Kuru Pasta, Tahinli &amp; Çörekler, İzmir Bombası, Spesiyal &amp; Tartolet, Bayram Paketleri) ve videolarınızdan alınmış görsellerle örnek ürünler ekler. Fiyatlar örnektir. Var olan kayıtlar tekrar eklenmez.</p>
				<form method="post" onsubmit="return confirm('Demo kategoriler ve ürünler eklensin mi?');">
					<input type="hidden" name="token" value="{$adminToken}">
					<button type="submit" name="cvLoadDemo" value="1" class="btn btn-outline-primary w-100">Demo vitrini yükle</button>
				</form>
			</div>
			<div class="admin-panel p-3 cv-admin__panel">
				<h3 class="h6">Güncellemeler</h3>
				<ul class="small text-muted ps-3 mb-0">
					<li>Tema <code>templates/antepli/</code>, modül <code>modules/antepli-vitrin/</code> klasöründedir; FriSay çekirdek güncellemesi bu klasörlere dokunmaz.</li>
					<li>Modül yeni sürüme geçince tablo/ayarlar otomatik güncellenir — yeniden kurmanız gerekmez.</li>
					<li>Temada bulunmayan yeni bir sayfa şablonu gelirse otomatik olarak FriSay'in <code>default</code> şablonu kullanılır.</li>
				</ul>
			</div>
		</div>
	</div>
	{/if}

	{if $cvTab == 'menu'}
	<div class="admin-panel p-3 cv-admin__panel">
		<div class="row g-4 mb-2">
			<div class="col-lg-8">
				<h3 class="h6">QR menü</h3>
				<p class="text-muted small mb-3">
					Masalardaki QR kod şu adrese gider: <a href="{$cvMenuUrl|escape}" target="_blank" rel="noopener">{$cvMenuUrl|escape}</a><br>
					Buradaki çeşitler mağaza ürünlerinden bağımsızdır: sepete eklenmez, yalnızca ad, açıklama, fiyat ve görsel gösterilir.
					Fiyatı <strong>0</strong> bırakılan çeşitte fiyat görünmez. İçinde aktif çeşit olmayan bölüm menüde listelenmez.
				</p>
				<form method="post" class="row g-2 align-items-end mb-3">
					<input type="hidden" name="token" value="{$adminToken}">
					<div class="col-sm-4">
						<label class="form-label small mb-1">Yeni bölüm adı</label>
						<input type="text" name="section_name" class="form-control form-control-sm" placeholder="ör. İçecekler" required maxlength="120">
					</div>
					<div class="col-sm-5">
						<label class="form-label small mb-1">Kısa not (isteğe bağlı)</label>
						<input type="text" name="section_note" class="form-control form-control-sm" maxlength="255">
					</div>
					<div class="col-sm-3">
						<button type="submit" name="cvMenuAddSection" value="1" class="btn btn-sm btn-primary w-100">Bölüm ekle</button>
					</div>
				</form>
				<form method="post" onsubmit="return confirm('Mağazadaki kategoriler ve ürünler menüye bölüm olarak eklensin mi? Aynı adlı bölümler atlanır.');">
					<input type="hidden" name="token" value="{$adminToken}">
					<button type="submit" name="cvMenuImport" value="1" class="btn btn-sm btn-outline-secondary">Mağaza ürünlerinden aktar</button>
					<span class="text-muted small ms-2">Kargoyla satılan ürünleri de menüde göstermek isterseniz.</span>
				</form>
			</div>
			<div class="col-lg-4">
				<div class="cv-admin__qr">
					<div id="cvQr" data-url="{$cvMenuUrl|escape}"></div>
					<a id="cvQrDownload" class="btn btn-sm btn-outline-secondary mt-2" download="antepli-ustalar-menu-qr.png" href="#">QR kodu indir (PNG)</a>
					<div class="form-text">Baskı için: en az 3 × 3 cm.</div>
				</div>
			</div>
		</div>

		{foreach $cvMenu as $sec}
		<form method="post" enctype="multipart/form-data" class="cv-admin__menu-sec">
			<input type="hidden" name="token" value="{$adminToken}">
			<input type="hidden" name="id_section" value="{$sec.id_section}">
			<div class="row g-2 align-items-end cv-admin__menu-head">
				<div class="col-md-3">
					<label class="form-label small mb-1">Bölüm</label>
					<input type="text" name="section_name" value="{$sec.name|escape}" class="form-control fw-semibold" required maxlength="120">
				</div>
				<div class="col-md-4">
					<label class="form-label small mb-1">Not</label>
					<input type="text" name="section_note" value="{$sec.note|escape}" class="form-control" maxlength="255">
				</div>
				<div class="col-4 col-md-1">
					<label class="form-label small mb-1">Sıra</label>
					<input type="number" name="section_position" value="{$sec.position}" class="form-control" min="0">
				</div>
				<div class="col-8 col-md-1">
					<div class="form-check mb-2">
						<input type="checkbox" class="form-check-input" name="section_active" value="1" id="cvSecAct{$sec.id_section}"{if $sec.active} checked{/if}>
						<label class="form-check-label small" for="cvSecAct{$sec.id_section}">Aktif</label>
					</div>
				</div>
				<div class="col-md-3 text-md-end">
					<button type="submit" name="cvMenuSaveSection" value="1" class="btn btn-sm btn-primary">Bölümü kaydet</button>
					<button type="submit" name="cvMenuDeleteSection" value="1" class="btn btn-sm btn-outline-danger" formnovalidate onclick="return confirm('“{$sec.name|escape}” bölümü ve içindeki tüm çeşitler silinsin mi?');">Sil</button>
				</div>
			</div>
			<div class="table-responsive">
				<table class="table table-sm align-middle cv-admin__menu-table">
					<thead>
						<tr>
							<th style="width:150px">Görsel</th>
							<th>Ad</th>
							<th>Açıklama</th>
							<th style="width:110px">Fiyat (₺)</th>
							<th style="width:100px">Birim</th>
							<th style="width:110px">Etiket</th>
							<th style="width:70px">Sıra</th>
							<th style="width:60px" class="text-center">Aktif</th>
							<th style="width:50px"></th>
						</tr>
					</thead>
					<tbody>
					{foreach $sec.items as $it}
						<tr{if !$it.active} class="opacity-50"{/if}>
							<td>
								<div class="d-flex align-items-center gap-2">
									{if $it.image_url != ''}<img src="{$it.image_url|escape}" alt="" class="cv-admin__menu-thumb" loading="lazy">{else}<span class="cv-admin__menu-thumb"></span>{/if}
									<input type="file" name="item_image[{$it.id_item}]" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm cv-admin__menu-file">
								</div>
							</td>
							<td><input type="text" name="items[{$it.id_item}][name]" value="{$it.name|escape}" class="form-control form-control-sm" required maxlength="160"></td>
							<td><input type="text" name="items[{$it.id_item}][description]" value="{$it.description|escape}" class="form-control form-control-sm" maxlength="400"></td>
							<td><input type="text" inputmode="decimal" name="items[{$it.id_item}][price]" value="{if $it.price > 0}{$it.price|string_format:'%.2f'}{/if}" class="form-control form-control-sm text-end" placeholder="0,00"></td>
							<td><input type="text" name="items[{$it.id_item}][unit]" value="{$it.unit|escape}" class="form-control form-control-sm" placeholder="adet" maxlength="32"></td>
							<td><input type="text" name="items[{$it.id_item}][badge]" value="{$it.badge|escape}" class="form-control form-control-sm" placeholder="Yeni" maxlength="40"></td>
							<td><input type="number" name="items[{$it.id_item}][position]" value="{$it.position}" class="form-control form-control-sm" min="0"></td>
							<td class="text-center"><input type="checkbox" class="form-check-input" name="items[{$it.id_item}][active]" value="1"{if $it.active} checked{/if}></td>
							<td class="text-end"><button type="submit" name="cvMenuDeleteItem" value="{$it.id_item}" class="btn btn-sm btn-link text-danger p-0" formnovalidate onclick="return confirm('“{$it.name|escape}” silinsin mi?');">Sil</button></td>
						</tr>
					{/foreach}
						<tr class="cv-admin__menu-new">
							<td><input type="file" name="new_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm"></td>
							<td><input type="text" name="new[name]" class="form-control form-control-sm" placeholder="Yeni çeşit adı" maxlength="160"></td>
							<td><input type="text" name="new[description]" class="form-control form-control-sm" placeholder="Açıklama" maxlength="400"></td>
							<td><input type="text" inputmode="decimal" name="new[price]" class="form-control form-control-sm text-end" placeholder="0,00"></td>
							<td><input type="text" name="new[unit]" class="form-control form-control-sm" placeholder="adet" maxlength="32"></td>
							<td><input type="text" name="new[badge]" class="form-control form-control-sm" maxlength="40"></td>
							<td colspan="3" class="text-muted small">Adı yazıp “Bölümü kaydet”e basın</td>
						</tr>
					</tbody>
				</table>
			</div>
		</form>
		{foreachelse}
			<p class="text-muted">Henüz bölüm yok. Yukarıdan bir bölüm ekleyin.</p>
		{/foreach}
	</div>
	<script src="{$cvQrLib|escape}"></script>
	{literal}
	<script>
	(function () {
		var el = document.getElementById('cvQr');
		var link = document.getElementById('cvQrDownload');
		if (!el || typeof qrcode === 'undefined') { return; }
		var qr = qrcode(0, 'M');
		qr.addData(el.getAttribute('data-url'));
		qr.make();
		var n = qr.getModuleCount(), cell = 12, margin = cell * 4, size = n * cell + margin * 2;
		var canvas = document.createElement('canvas');
		canvas.width = canvas.height = size;
		var ctx = canvas.getContext('2d');
		ctx.fillStyle = '#ffffff';
		ctx.fillRect(0, 0, size, size);
		ctx.fillStyle = '#000000';
		for (var r = 0; r < n; r++) {
			for (var c = 0; c < n; c++) {
				if (qr.isDark(r, c)) { ctx.fillRect(margin + c * cell, margin + r * cell, cell, cell); }
			}
		}
		el.appendChild(canvas);
		if (link) { link.href = canvas.toDataURL('image/png'); }
	})();
	</script>
	{/literal}
	{/if}

	{if $cvTab == 'sosyal'}
	<div class="admin-panel p-3 cv-admin__panel">
		<h3 class="h6">Sosyal bağlantı sayfası</h3>
		<p class="text-muted small mb-3">
			Instagram, TikTok vb. profilinize koyacağınız tek bağlantı: <a href="{$cvSocial.url|escape}" target="_blank" rel="noopener">{$cvSocial.url|escape}</a><br>
			Bu sayfa sitenin menülerinde yer almaz ve arama motorlarına kapalıdır. İlk bağlantı koyu (öne çıkan) düğme olarak gösterilir.
			{if !$cvSocial.customized}<br><strong>Şu an hazır liste gösteriliyor</strong> (WhatsApp, Instagram, telefon ve adres site ayarlarından gelir). Kaydettiğinizde buradaki liste geçerli olur.{/if}
		</p>
		<form method="post">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="row g-3 mb-3">
				<div class="col-md-4">
					<label class="form-label small mb-1">Başlık</label>
					<input type="text" name="social_title" value="{$cvSocial.title|escape}" class="form-control" maxlength="80">
				</div>
				<div class="col-md-8">
					<label class="form-label small mb-1">Kısa açıklama</label>
					<input type="text" name="social_bio" value="{$cvSocial.bio|escape}" class="form-control" maxlength="200">
				</div>
			</div>
			<div class="table-responsive">
				<table class="table table-sm align-middle cv-admin__table">
					<thead>
						<tr>
							<th style="width:96px">Sıra</th>
							<th>Başlık</th>
							<th>Alt yazı</th>
							<th>Adres</th>
							<th style="width:170px">Simge</th>
							<th style="width:48px">Sil</th>
						</tr>
					</thead>
					<tbody>
						{assign var=cvSocialRows value=$cvSocial.links|@count}
						{section name=r loop=$cvSocialRows+3}
						{assign var=i value=$smarty.section.r.index}
						{if $i < $cvSocialRows}{assign var=l value=$cvSocial.links[$i]}{else}{assign var=l value=['title' => '', 'sub' => '', 'url' => '', 'icon' => 'link']}{/if}
						<tr{if $i >= $cvSocialRows} class="table-light"{/if}>
							<td><input type="number" name="links[{$i}][pos]" value="{if $i < $cvSocialRows}{$i+1}{/if}" class="form-control form-control-sm px-2 text-center" style="min-width:64px" min="0" step="1"></td>
							<td><input type="text" name="links[{$i}][title]" value="{$l.title|escape}" class="form-control form-control-sm" maxlength="80"{if $i >= $cvSocialRows} placeholder="Yeni bağlantı"{/if}></td>
							<td><input type="text" name="links[{$i}][sub]" value="{$l.sub|escape}" class="form-control form-control-sm" maxlength="120"></td>
							<td><input type="text" name="links[{$i}][url]" value="{$l.url|escape}" class="form-control form-control-sm" maxlength="500"{if $i >= $cvSocialRows} placeholder="https://… ya da menu"{/if}></td>
							<td>
								<select name="links[{$i}][icon]" class="form-select form-select-sm">
									{foreach $cvSocial.icons as $iconKey => $iconLabel}
									<option value="{$iconKey|escape}"{if $l.icon == $iconKey} selected{/if}>{$iconLabel|escape}</option>
									{/foreach}
								</select>
							</td>
							<td class="text-center">{if $i < $cvSocialRows}<input type="checkbox" name="links[{$i}][delete]" value="1" class="form-check-input" aria-label="Sil">{/if}</td>
						</tr>
						{/section}
					</tbody>
				</table>
			</div>
			<p class="form-text">
				Adres: tam bağlantı (<code>https://…</code>), telefon (<code>tel:+905…</code>), e-posta (<code>mailto:…</code>) ya da site içi yol (<code>menu</code>, <code>magaza</code>, <code>/</code>).
				Başlığı ya da adresi boş satır kaydedilmez. Alttaki boş satırlar yeni bağlantı eklemek içindir; daha fazlası için kaydedip devam edin.
				Sayfanın altındaki sosyal medya simgeleri Ayarlar › sosyal medya bağlantılarından gelir.
			</p>
			<button type="submit" name="cvSocialSave" value="1" class="btn btn-dark">Kaydet</button>
			{if $cvSocial.customized}
			<button type="submit" name="cvSocialReset" value="1" class="btn btn-outline-secondary ms-2" formnovalidate onclick="return confirm('Kayıtlı bağlantılar silinip hazır listeye dönülsün mü?');">Hazır listeye dön</button>
			{/if}
		</form>
	</div>
	{/if}

	{if $cvTab == 'moduller'}
	<div class="admin-panel p-3 cv-admin__panel">
		{if $cvBulkLog}
		<div class="alert alert-light border small cv-admin__log">
			{foreach $cvBulkLog as $line}<div>{$line|escape}</div>{/foreach}
		</div>
		{/if}
		<p class="small text-muted">
			Seçili modüller tek seferde kurulur. <strong>Ödeme ve API anahtarı gerektiren modüller pasif kurulur</strong> — ayarlarını girdikten sonra
			Modüller sayfasından etkinleştirin. Böylece kimlik bilgisi girilmemiş bir ödeme yöntemi müşteriye görünmez.
		</p>
		<form method="post">
			<input type="hidden" name="token" value="{$adminToken}">
			<div class="d-flex gap-2 mb-3 flex-wrap">
				<button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.cv-mod-check:not(:disabled)').forEach(function(c){ c.checked = true; })">Kurulu olmayanların hepsini seç</button>
				<button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.cv-mod-check').forEach(function(c){ c.checked = false; })">Seçimi temizle</button>
			</div>
			{assign var=_grp value=''}
			<div class="row g-2">
			{foreach $cvModules as $m}
				{if $m.group_label != $_grp}
					{assign var=_grp value=$m.group_label}
					<div class="col-12 mt-3"><h3 class="h6 mb-1">{$_grp|escape}</h3></div>
				{/if}
				<div class="col-md-6 col-xl-4">
					<label class="cv-mod{if $m.installed} is-installed{/if}">
						<input type="checkbox" class="form-check-input cv-mod-check" name="modules[]" value="{$m.name|escape}"{if $m.installed || $m.skip} disabled{elseif !$m.skip} checked{/if}>
						<span class="cv-mod__body">
							<strong>{$m.title|escape}</strong>
							<span class="cv-mod__meta">
								{$m.name|escape} · v{$m.version|escape}
								{if $m.installed}
									· {if $m.active}<span class="text-success">kurulu, etkin</span>{else}<span class="text-warning">kurulu, pasif</span>{/if}
								{elseif $m.skip}
									· <span class="text-muted">atlanır</span>
								{elseif $m.passive_default}
									· <span class="text-warning">pasif kurulacak</span>
								{else}
									· <span class="text-primary">etkin kurulacak</span>
								{/if}
							</span>
						</span>
					</label>
				</div>
			{/foreach}
			</div>
			<button type="submit" name="cvInstallAll" value="1" class="btn btn-dark mt-4" onclick="return confirm('Seçili modüller kurulsun mu?');">Seçili modülleri kur</button>
		</form>
	</div>
	{/if}
</div>

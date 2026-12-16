{* QR menü (/menu): sade bölüm → çeşit → fiyat listesi. Veri: Antepli Vitrin › QR Menü *}
{assign var=_menu value=$auMenu|default:[]}
<div class="cv-menu">
	<header class="cv-menu__head" data-cv-reveal>
		<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>{$siteName|escape}</p>
		<h1 class="cv-menu__title">{$auMenuTitle|default:'Menü'|escape}</h1>
		{if $auMenuIntro|default:'' != ''}<p class="cv-menu__intro">{$auMenuIntro|escape}</p>{/if}
	</header>

	{if $_menu|@count}
		{if $_menu|@count > 1}
		<nav class="cv-picker cv-menu__picker" data-cv-picker aria-label="Menü bölümleri">
			<div class="cv-picker__track" data-cv-picker-track>
				<span class="cv-picker__indicator" data-cv-picker-indicator aria-hidden="true"></span>
				{foreach $_menu as $sec}
					<a href="#menu-{$sec.id_section}" class="cv-picker__pill" data-cv-pill="menu-{$sec.id_section}">{$sec.name|escape}</a>
				{/foreach}
			</div>
		</nav>
		{/if}

		<div class="cv-menu__sections">
			{foreach $_menu as $sec}
			<section class="cv-menu__section" id="menu-{$sec.id_section}" data-cv-reveal>
				<header class="cv-menu__section-head">
					<h2 class="cv-menu__section-title">{$sec.name|escape}</h2>
					<span class="cv-menu__count">{$sec.items|@count} çeşit</span>
					{if $sec.note != ''}<p class="cv-menu__section-note">{$sec.note|escape}</p>{/if}
				</header>
				<ul class="cv-menu__list">
					{foreach $sec.items as $it}
					<li class="cv-menu__item{if $it.image_url == ''} cv-menu__item--plain{/if}">
						{if $it.image_url != ''}
						<span class="cv-menu__thumb"><img src="{$it.image_url|escape}" alt="{$it.name|escape}" loading="lazy" decoding="async" width="160" height="160"></span>
						{/if}
						<div class="cv-menu__body">
							<h3 class="cv-menu__name">{$it.name|escape}{if $it.badge != ''} <span class="cv-menu__badge">{$it.badge|escape}</span>{/if}</h3>
							{if $it.description != ''}<p class="cv-menu__desc">{$it.description|escape}</p>{/if}
						</div>
						{if $it.price_formatted != '' || $it.unit != ''}
						<div class="cv-menu__price">
							{if $it.price_formatted != ''}<strong>{$it.price_formatted}</strong>{/if}
							{if $it.unit != ''}<small>{$it.unit|escape}</small>{/if}
						</div>
						{/if}
					</li>
					{/foreach}
				</ul>
			</section>
			{/foreach}
		</div>

		{if $auMenuNote|default:'' != ''}<p class="cv-menu__note">{$auMenuNote|escape}</p>{/if}

		<aside class="cv-menu__shop" data-cv-reveal>
			<div>
				<h2>Kargoyla gönderdiklerimiz</h2>
				<p>Kuru pasta, kurabiye, kahke ve kerebiç çeşitlerimizi sitemizden sipariş verebilirsiniz.</p>
			</div>
			<a href="{$antepli.shop_url|default:($domain|cat:'magaza')|escape}" class="cv-btn cv-btn--light">Online siparişe git</a>
		</aside>
	{else}
		<div class="cv-empty">
			<p>Menümüz hazırlanıyor.</p>
			<a href="{$domain}" class="cv-btn cv-btn--primary">{'Home Page'|translate}</a>
		</div>
	{/if}
</div>

{assign var=cv value=$antepli|default:[]}
{* Hiçbir kategori "Ana sayfada göster" ile işaretli değilse ürünlü tüm kategoriler vitrin olur *}
{if isset($antepli) && (!isset($categoryBlocks) || !$categoryBlocks|@count)}
	{assign var=categoryBlocks value=AntepliVitrinService::fallbackHomeBlocks()}
{/if}
{* Hero görselleri: admin'den girilenler, yoksa her vitrinin ilk ürün fotoğrafı *}
{assign var=_heroImgs value=$cv.hero_images|default:[]}
{* Görseller vitrinlerden geliyorsa her birinin altına vitrin adı yazılır *}
{assign var=_heroCaps value=[]}
{assign var=_heroOwn value=$_heroImgs|@count}
{if $_heroImgs|@count < 3 && isset($categoryBlocks)}
	{foreach $categoryBlocks as $block}
		{if $_heroImgs|@count >= 3}{break}{/if}
		{foreach $block.products as $p}
			{assign var=_u value=$p.image_url|default:''}
			{if $_u != '' && ($_u|replace:'favicon.png':'') == $_u}
				{append var='_heroImgs' value=$_u}
				{append var='_heroCaps' value=['t'=>$block.category.category_name,'u'=>$block.url]}
				{break}
			{/if}
		{/foreach}
	{/foreach}
{/if}

<div class="cv-home">

	{* ================= HERO ================= *}
	<section class="cv-hero" data-cv-hero>
		<div class="cv-container">
			<div class="cv-bento">
				<div class="cv-tile cv-tile--line cv-bento__main">
					<svg class="cv-bento__mark" viewBox="0 0 200 200" aria-hidden="true"><path d="M100 4 196 100 100 196 4 100Z"/><path d="M100 22 178 100 100 178 22 100Z"/></svg>
					<p class="cv-kicker cv-anim" style="--d:.05s"><span class="cv-rule" aria-hidden="true"></span>{$cv.hero_eyebrow|default:'Kuru Pasta & Kurabiye'|escape}</p>
					<h1 class="cv-hero__title" data-cv-split>{$cv.hero_title|default:'Antep usulü kuru pasta, kahke ve kerebiç'|escape}</h1>
					<p class="cv-hero__text cv-anim" style="--d:.5s">{$cv.hero_text|default:'Antepli Ustalar olarak kerebiç, kahke, şekerli ve tuzlu kuru pasta çeşitlerini kendi fırınımızda günlük olarak üretiyoruz.'|escape}</p>
					<div class="cv-hero__cta cv-anim" style="--d:.6s">
						<a href="{$cv.menu_url|default:($domain|cat:'menu')|escape}" class="cv-btn cv-btn--primary">Menüyü gör</a>
						<a href="{$cv.shop_url|default:($domain|cat:'magaza')|escape}" class="cv-hero__more">Online sipariş</a>
					</div>
					{assign var=_badges value=$cv.badges|default:['Günlük üretim','Toplu ve kurumsal sipariş','Kargo ile gönderim']}
					{if $_badges|@count}
					<ul class="cv-hero__facts cv-anim" style="--d:.7s">
						{foreach $_badges as $b}<li>{$b|escape}</li>{/foreach}
					</ul>
					{/if}
				</div>

				{section name=hg loop=3}
					{assign var=_hi value=$smarty.section.hg.index}
					{assign var=_cap value=$_heroCaps[$_hi - $_heroOwn]|default:null}
					<figure class="cv-tile cv-bento__img cv-bento__img--{$_hi}" style="--d:{0.2 + $_hi * 0.12}s">
						{if isset($_heroImgs[$_hi])}
							<img src="{$_heroImgs[$_hi]|escape}" alt="{if $_cap}{$_cap.t|escape}{/if}" {if $_hi == 0}fetchpriority="high"{else}loading="lazy"{/if} decoding="async">
						{else}
							<span class="cv-bento__art">{include file='./partials/product-svg.tpl' variant=$_hi label=''}</span>
						{/if}
						{if $_cap}
						<a href="{$_cap.u|escape}" class="cv-bento__cap"><span>{$_cap.t|escape}</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>
						{/if}
					</figure>
				{/section}

				<div class="cv-tile cv-tile--accent cv-bento__seal">
					<span class="cv-seal" aria-hidden="true">
						<svg viewBox="0 0 120 120"><defs><path id="cvSealPath" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0"/></defs><text><textPath href="#cvSealPath">SICAK FIRINDAN · ANTEPLİ USTALAR · </textPath></text></svg>
						<svg class="cv-seal__mark" viewBox="0 0 40 40"><path d="M20 3 37 20 20 37 3 20Z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M20 11 29 20 20 29 11 20Z" fill="currentColor"/></svg>
					</span>
					<p class="cv-bento__seal-text"><strong>Her gün</strong> taze üretim</p>
				</div>

				<a href="{$cv.shop_url|default:($domain|cat:'magaza')|escape}" class="cv-tile cv-tile--line cv-bento__go">
					<span class="cv-bento__go-num">{if isset($categoryBlocks)}{$categoryBlocks|@count}{else}0{/if}</span>
					<span class="cv-bento__go-label">vitrin, online sipariş</span>
					<span class="cv-bento__go-ico" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg></span>
				</a>
			</div>
		</div>
	</section>

	{* ================= ÜRÜN BANDI ================= *}
	{if $cv.show_marquee|default:true}
	{assign var=_mq value=$cv.marquee|default:['Fıstıklı Kerebiç','Köylü Kahkesi','Çubuk Kahke','Tahinli','Tarsus Çöreği','Kömbe','İzmir Bombası','Şekerli Kuru Pasta','Tuzlu Kuru Pasta']}
	<div class="cv-marquee" aria-hidden="true">
		<div class="cv-marquee__track">
			{for $rep=1 to 3}
			{foreach $_mq as $word}<span>{$word|escape}</span><i></i>{/foreach}
			{/for}
		</div>
	</div>
	{/if}

	{if $cv.show_home_slider|default:true && $hooks.home_slider}
	<div class="cv-container cv-home__hook cv-home__hook--slider" data-cv-reveal>{$hooks.home_slider nofilter}</div>
	{/if}

	{* ================= HAKKIMIZDA ================= *}
	{assign var=op value=AntepliVitrinService::onePage()}
	<section class="cv-op cv-op--about" id="hakkimizda">
		<div class="cv-container cv-op__about">
			<div class="cv-op__about-copy" data-cv-reveal>
				<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>Kurumsal</p>
				<h2 class="cv-section-head__title">{$op.about.title|default:'Hakkımızda'|escape}</h2>
				<div class="cv-prose">
					{if $op.about.html != ''}{$op.about.html nofilter}{else}<p>{$cv.footer_text|default:''|escape}</p>{/if}
				</div>
			</div>
			<div class="cv-op__about-media" data-cv-reveal>
				{foreach $op.menu as $ms name=am}
					{if $smarty.foreach.am.index > 3}{break}{/if}
					{if $ms.image != ''}<figure class="cv-op__shot cv-op__shot--{$smarty.foreach.am.index}"><img src="{$ms.image|escape}" alt="{$ms.name|escape}" loading="lazy" decoding="async"></figure>{/if}
				{/foreach}
			</div>
		</div>
	</section>

	{* ================= VİZYON & MİSYON ================= *}
	{if $op.vision|@count}
	<section class="cv-op cv-op--vision" id="vizyon-misyon">
		<div class="cv-container">
			<header class="cv-section-head" data-cv-reveal>
				<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>Hedef ve ilkelerimiz</p>
				<h2 class="cv-section-head__title">Vizyon &amp; Misyon</h2>
			</header>
			<div class="cv-op__vision">
				{foreach $op.vision as $vb name=vb}
				<article class="cv-op__card cv-op__card--{$smarty.foreach.vb.index % 3}" data-cv-reveal style="--i:{$smarty.foreach.vb.index}">
					<span class="cv-op__card-num" aria-hidden="true">{$smarty.foreach.vb.iteration|string_format:'%02d'}</span>
					<h3>{$vb.title|escape}</h3>
					<div class="cv-prose">{$vb.html nofilter}</div>
				</article>
				{/foreach}
			</div>
		</div>
	</section>
	{/if}

	{* ================= MENÜ (önizleme → /menu) ================= *}
	{if $op.menu|@count}
	<section class="cv-op cv-op--menu" id="menu">
		<div class="cv-container">
			<header class="cv-op__head" data-cv-reveal>
				<div>
					<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>Mağazada · {$op.menu_count} çeşit</p>
					<h2 class="cv-section-head__title">{$cv.menu_title|default:'Menü'|escape}</h2>
					{if $cv.menu_intro|default:'' != ''}<p class="cv-section-head__text">{$cv.menu_intro|escape}</p>{/if}
				</div>
				<a href="{$cv.menu_url|escape}" class="cv-link">Tüm menü<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
			</header>
			{* Görseli olan bölümler kart, görselsiz bölümler (içecekler vb.) altta bağlantı olarak listelenir *}
			{assign var=_menuPlain value=0}
			<div class="cv-op__menu">
				{foreach $op.menu as $ms}
				{if $ms.image == ''}{assign var=_menuPlain value=$_menuPlain+1}{continue}{/if}
				<a href="{$cv.menu_url|escape}#menu-{$ms.id}" class="cv-op__menu-tile" data-cv-reveal>
					<span class="cv-op__menu-img"><img src="{$ms.image|escape}" alt="" loading="lazy" decoding="async"></span>
					<span class="cv-op__menu-name">{$ms.name|escape}</span>
					<span class="cv-op__menu-count">{$ms.count} çeşit</span>
				</a>
				{/foreach}
			</div>
			{if $_menuPlain > 0}
			<ul class="cv-op__menu-more" data-cv-reveal>
				{foreach $op.menu as $ms}
				{if $ms.image == ''}<li><a href="{$cv.menu_url|escape}#menu-{$ms.id}">{$ms.name|escape}<small>{$ms.count}</small></a></li>{/if}
				{/foreach}
			</ul>
			{/if}
		</div>
	</section>
	{/if}

	{* ================= ONLINE SİPARİŞ (önizleme → /magaza) ================= *}
	{assign var=_shopItems value=$newProducts|default:[]}
	{if !$_shopItems|@count && isset($featuredProducts)}{assign var=_shopItems value=$featuredProducts}{/if}
	{if $_shopItems|@count}
	<section class="cv-op cv-op--shop" id="online-siparis">
		<div class="cv-container">
			{include file='./partials/vitrin.tpl' products=$_shopItems title='Online Sipariş' url=$cv.shop_url pal='susam' tagline='Kargo ile gönderilebilen ürünlerimizi sitemiz üzerinden sipariş edebilirsiniz.' ribbon='Kargo ile gönderim' vid='vitrin-online' mode='shelf' idx=0}
		</div>
	</section>
	{/if}

	{if $hooks.home_bottom}
	<div class="cv-container cv-home__hook" data-cv-reveal>{$hooks.home_bottom nofilter}</div>
	{/if}

	{* ================= İLETİŞİM ================= *}
	<section class="cv-cta cv-op--contact" id="iletisim" data-cv-reveal>
		<div class="cv-container cv-cta__inner">
			<div class="cv-cta__copy">
				<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>İletişim</p>
				<h2>Kurumsal ve toplu siparişleriniz için <em>bize ulaşın</em></h2>
				<ul class="cv-op__contact">
					{if $contactPhone|default:'' != ''}<li><span>Telefon</span><a href="tel:{$contactPhoneTel|default:$contactPhone|escape}">{$contactPhone|escape}</a></li>{/if}
					{if $contactEmail|default:'' != ''}<li><span>E-posta</span><a href="mailto:{$contactEmail|escape}">{$contactEmail|escape}</a></li>{/if}
					{if $contactAddress|default:'' != ''}<li><span>Adres</span>{if $cv.map_url|default:'' != ''}<a href="{$cv.map_url|escape}" target="_blank" rel="noopener">{$contactAddress|escape}</a>{else}{$contactAddress|escape}{/if}</li>{/if}
					{if $openHour|default:'' != ''}<li><span>Çalışma saatleri</span>{$openHour|escape} – {$closeHour|default:''|escape}</li>{/if}
				</ul>
			</div>
			<div class="cv-cta__actions">
				<a href="{$domain}contact" class="cv-btn cv-btn--light">Mesaj gönderin</a>
				{if $cv.whatsapp_link|default:'' != ''}
				<a href="{$cv.whatsapp_link|escape}" class="cv-btn cv-btn--ghost-light" target="_blank" rel="noopener">WhatsApp</a>
				{/if}
				{if $cv.map_url|default:'' != ''}
				<a href="{$cv.map_url|escape}" class="cv-btn cv-btn--ghost-light" target="_blank" rel="noopener">Yol tarifi</a>
				{/if}
			</div>
		</div>
	</section>
</div>

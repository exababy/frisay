{* Vitrinler: yapışkan sekmeler + her kategori için ayrı vitrin (mağaza sayfası) *}
{assign var=cv value=$antepli|default:[]}
	{* ================= VİTRİNLER ================= *}
	<div class="cv-showcases" id="cvVitrinler">
		<div class="cv-container">
			<header class="cv-section-head" data-cv-reveal>
				<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>{$categoryBlocks|@count} vitrin</p>
				<h2 class="cv-section-head__title">{$cv.showcase_title|default:'Vitrinlerimiz'|escape}</h2>
				<p class="cv-section-head__text">{$cv.showcase_text|default:'Ürünlerimiz çeşitlerine göre gruplandırılmıştır. İlgili vitrinden ürün seçerek sipariş verebilirsiniz.'|escape}</p>
			</header>
		</div>

		{if $categoryBlocks|@count > 1}
		<nav class="cv-picker" data-cv-picker aria-label="Vitrin seçici">
			<div class="cv-picker__track" data-cv-picker-track>
				<span class="cv-picker__indicator" data-cv-picker-indicator aria-hidden="true"></span>
				{foreach $categoryBlocks as $block name=pick}
					{assign var=_cid value=$block.category.id_category}
					<a href="#vitrin-{$_cid}" class="cv-picker__pill" data-cv-pill="vitrin-{$_cid}">{$block.category.category_name|escape}</a>
				{/foreach}
			</div>
		</nav>
		{/if}

		<div class="cv-container cv-showcases__list">
			{foreach $categoryBlocks as $block name=vit}
				{assign var=_cid value=$block.category.id_category}
				{assign var=_st value=$cv.styles[$_cid]|default:[]}
				{include file='./pal.tpl' id=$_cid idx=$smarty.foreach.vit.index assign=_pal}
				{include file='./vitrin.tpl'
					products=$block.products
					title=$block.category.category_name
					url=$block.url
					pal=$_pal
					tagline=$_st.tagline|default:''
					ribbon=$_st.ribbon|default:''
					vid="vitrin-{$_cid}"
					mode='shelf'
					idx=$smarty.foreach.vit.index
					eagerFirst=false}
			{foreachelse}
				{if isset($featuredProducts) && $featuredProducts|@count > 0}
					{include file='./vitrin.tpl' products=$featuredProducts title='Günün vitrini' url=$domain|cat:'special' pal='susam' tagline='Kategorilerinizi “Ana sayfada göster” olarak işaretleyince her biri ayrı vitrin olur.' vid='vitrin-gunun' mode='shelf' idx=0}
				{else}
					<div class="cv-empty" data-cv-reveal>
						<p>Vitrinler hazırlanıyor. Yönetim panelinden kategorileri “Ana sayfada göster” olarak işaretleyin.</p>
					</div>
				{/if}
			{/foreach}

			{if isset($newProducts) && $newProducts|@count > 0 && $categoryBlocks|@count > 0}
				{include file='./vitrin.tpl' products=$newProducts title='Yeni Ürünler' url='' pal='tereyagi' tagline='Ürünlerimiz arasına yeni eklenen çeşitler' vid='vitrin-yeni' mode='shelf' idx=$categoryBlocks|@count}
			{/if}

			{if isset($dealProducts) && $dealProducts|@count > 0}
				{include file='./vitrin.tpl' products=$dealProducts title='Kampanyalı Ürünler' url=$domain|cat:'special' pal='bayram' tagline='İndirimli olarak satışa sunulan ürünler' vid='vitrin-firsat' mode='shelf' idx=$categoryBlocks|@count + 1}
			{/if}
		</div>
	</div>

	{if $hooks.home_promo_slider}
	<div class="cv-container cv-home__hook" data-cv-reveal>{$hooks.home_promo_slider nofilter}</div>
	{/if}

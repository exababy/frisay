{* Mağaza (/magaza): kargoyla satılan ürünlerin vitrinleri. Veri: container/front/home.php *}
{assign var=cv value=$antepli|default:[]}
{if isset($antepli) && (!isset($categoryBlocks) || !$categoryBlocks|@count)}
	{assign var=categoryBlocks value=AntepliVitrinService::fallbackHomeBlocks()}
{/if}
<div class="cv-home cv-shop">
	<header class="cv-shop__head">
		<div class="cv-container">
			<div class="cv-shop__panel" data-cv-reveal>
				<div>
					<p class="cv-kicker"><span class="cv-rule" aria-hidden="true"></span>Online sipariş</p>
					<h1 class="cv-shop__title">Online Sipariş</h1>
					<p class="cv-shop__text">Kuru pasta, kurabiye, kahke ve kerebiç çeşitlerimizi sitemiz üzerinden sipariş edebilirsiniz. Siparişleriniz paketlenerek kargo ile gönderilir.</p>
				</div>
				<ul class="cv-shop__facts">
					<li><strong>{if isset($categoryBlocks)}{$categoryBlocks|@count}{else}0{/if}</strong> vitrin</li>
					<li><strong>Günlük</strong> üretim</li>
					<li><strong>Kargo</strong> ile gönderim</li>
				</ul>
			</div>
		</div>
	</header>

{include file='./partials/showcases.tpl'}

{include file='./partials/craft.tpl'}

	{if $hooks.home_bottom}
	<div class="cv-container cv-home__hook" data-cv-reveal>{$hooks.home_bottom nofilter}</div>
	{/if}
</div>

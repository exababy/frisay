{* Ürün sayfası: theme4 ürün altyapısı (varyasyon, kişiselleştirme, modül hook'ları) + Antepli Ustalar vitrin sahnesi *}
{assign var=cv value=$antepli|default:[]}
{assign var=_pcid value=$product.id_category|default:0}
{include file='./partials/pal.tpl' id=$_pcid idx=$_pcid assign=_pal}
{assign var=_pst value=$cv.styles[$_pcid]|default:[]}
<div class="cv-product cv-pal--{$_pal}">
	<span class="cv-product__backdrop" aria-hidden="true"></span>
	<div class="cv-container cv-product__inner">
		{include file='default/product.tpl'}
	</div>
	<div class="cv-product__promise cv-container" data-cv-reveal>
		<div class="cv-promise"><span class="cv-promise__num">01</span><strong>Günlük üretim</strong><small>Kendi fırınımızda</small></div>
		<div class="cv-promise"><span class="cv-promise__num">02</span><strong>Antep usulü</strong><small>Kendi tarifimizle</small></div>
		<div class="cv-promise"><span class="cv-promise__num">03</span><strong>Kutulu gönderim</strong><small>Kargoyla adresinize</small></div>
	</div>
</div>

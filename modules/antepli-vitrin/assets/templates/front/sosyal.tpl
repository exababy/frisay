{assign var=s value=$auSocial}<!doctype html>
<html lang="tr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<title>{$s.title|escape} · Bağlantılar</title>
	<meta name="description" content="{$s.bio|default:$s.title|escape}">
	<meta name="robots" content="noindex, follow">
	<meta name="theme-color" content="#f6ecdc">
	<link rel="canonical" href="{$s.url|escape}">
	<meta property="og:type" content="website">
	<meta property="og:title" content="{$s.title|escape}">
	<meta property="og:description" content="{$s.bio|default:$s.title|escape}">
	<meta property="og:url" content="{$s.url|escape}">
	<meta property="og:image" content="{$s.logo|escape}">
	<link rel="icon" href="{$s.favicon|escape}">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Manrope:wght@500;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="{$s.css|escape}">
</head>
<body class="sl">
<main class="sl__wrap">
	<button type="button" class="sl__share" data-sl-share data-url="{$s.url|escape}" data-title="{$s.title|escape}" aria-label="Sayfayı paylaş">
		<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V4M8 7.5 12 3.5l4 4M6 12v6a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-6"/></svg>
		<span class="sl__share-tip" aria-live="polite"></span>
	</button>

	<header class="sl__head">
		<a class="sl__logo" href="{$s.site_url|escape}" aria-label="{$s.title|escape} ana sayfa">
			<img src="{$s.logo|escape}" alt="{$s.title|escape}" width="112" height="112" decoding="async">
		</a>
		<h1 class="sl__title">{$s.title|escape}</h1>
		{if $s.bio != ''}<p class="sl__bio">{$s.bio|escape}</p>{/if}
	</header>

	<nav class="sl__links" aria-label="Bağlantılar">
		{foreach $s.links as $l}
		<a class="sl__link{if $l@first} sl__link--primary{/if}" href="{$l.href|escape}"{if $l.external} target="_blank" rel="noopener"{/if} style="--i:{$l@index}">
			<span class="sl__icon">{$l.svg nofilter}</span>
			<span class="sl__text">
				<strong>{$l.title|escape}</strong>
				{if $l.sub != ''}<small>{$l.sub|escape}</small>{/if}
			</span>
			<svg class="sl__arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
		</a>
		{/foreach}
	</nav>

	{if $s.socials|@count > 0}
	<ul class="sl__socials" aria-label="Sosyal medya">
		{foreach $s.socials as $so}
		<li><a href="{$so.href|escape}" target="_blank" rel="noopener" aria-label="{$so.label|escape}">{$so.svg nofilter}</a></li>
		{/foreach}
	</ul>
	{/if}

	<footer class="sl__foot"><a href="{$s.site_url|escape}">{$s.host|escape}</a></footer>
</main>
{literal}
<script>
(function () {
	var btn = document.querySelector('[data-sl-share]');
	if (!btn) { return; }
	var tip = btn.querySelector('.sl__share-tip');
	function say(text) {
		if (!tip) { return; }
		tip.textContent = text;
		btn.classList.add('is-tip');
		setTimeout(function () { btn.classList.remove('is-tip'); }, 1800);
	}
	btn.addEventListener('click', function () {
		var url = btn.getAttribute('data-url'), title = btn.getAttribute('data-title');
		if (navigator.share) {
			navigator.share({ title: title, url: url }).catch(function () {});
		} else if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(url).then(function () { say('Bağlantı kopyalandı'); }, function () { say(url); });
		} else {
			say(url);
		}
	});
})();
</script>
{/literal}
</body>
</html>

{* Antepli tema stil sırası: renkler → FriSay varsayılan tema CSS (sepet/ödeme/hesap sayfaları için) → sayfa CSS → antepli → kullanıcı CSS *}
{assign var=_t4css value=$domain|cat:'templates/default/css/'}
<link rel="stylesheet" href="{($css_dir|cat:'colors.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'style.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'pages.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'account-orders.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'account-hub.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'auth.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'notifications.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'cart-modal.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'shopmore.css')|asset_url}" />
{if $css && $css != 'pages.css'}
<link rel="stylesheet" href="{($_t4css|cat:$css)|asset_url}" />
{/if}
{* FriSay 3.2: ürün, üyelik ve liste sayfalarının yeni bileşenleri (ms-*) *}
<link rel="stylesheet" href="{($_t4css|cat:'modernstore.css')|asset_url}" />
<link rel="stylesheet" href="{($_t4css|cat:'bella.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'antepli-skin.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'antepli.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'custom.css')|asset_url}" />

<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }
/**
 * VCard Pro - Cards List (admin overview)
 * Included by VCardPro_admin_page() when vc_view is not 'edit'
 */

$cards = VCardPro_get_cards();
$vcp_nonce = VCardPro_get_token();
?>

<style>
.vcp-admin{font-family:inherit}
.vcp-admin h3{margin:0 0 .5rem;font-family: "Segoe UI",Arial,sans-serif;font-style: normal;font-weight: 600;color:#2764e7}
.vcp-admin .vcp-toolbar{margin:.75rem 0 1rem}
.vcp-admin hr{margin:0 0 30px;border: 0;height: 1px; background-image: linear-gradient(to right, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.35), rgba(0, 0, 0, 0));}
.vcp-admin .vcp-btn{display:inline-flex;align-items:center;gap:.4rem;background:#f4f6f9;color:#1a1a2e;border:1px solid #d0d5dd;text-decoration:none;padding:.55rem 1.1rem;border-radius:6px;font-size:.9rem;font-weight:600;cursor:pointer;line-height:1.2}
.vcp-admin .vcp-btn:hover{background:#e9edf3}
.vcp-admin .vcp-btn-primary{background:#2764e7;border-color:#2764e7;color:#fff !important;text-decoration:none !important}
.vcp-admin .vcp-btn-primary:hover{background:#0094f0;border-color:#0094f0}
.vcp-admin .vcp-btn-sm{padding:.35rem .75rem;font-size:.8125rem;text-decoration:none !important}
.vcp-admin .vcp-btn-warning{color:#fff !important;border-color:#FF9900;background:#FFAD33}
.vcp-admin .vcp-btn-warning:hover{background:#FFC266}
.vcp-admin .vcp-btn-info{color:#fff !important;border-color:#2764e7;background:#3b82f6}
.vcp-admin .vcp-btn-info:hover{background:#2563eb}
.vcp-admin .vcp-btn-danger{color:#fff !important;border-color:#FF0000;background:#FF3333}
.vcp-admin .vcp-btn-danger:hover{background:#FF6666}
.vcp-admin .vcp-row-actions{display:flex;gap:.5rem;white-space:nowrap}

.vcp-admin .vcp-table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden}
.vcp-admin .vcp-table th,.vcp-admin .vcp-table td{text-align:left;padding:.65rem .85rem;border-bottom:1px solid #eef0f3;font-size:.875rem}
.vcp-admin .vcp-table th{background:#f9fafb;font-weight:700;color:#1a1a2e}
.vcp-admin .vcp-table tr:last-child td{border-bottom:none}
.vcp-admin .vcp-table code{font-size:.8125rem;background:#f4f6f9;padding:.15rem .4rem;border-radius:4px}
.vcp-admin .vcp-empty{color:#6b7280}

.vcp-admin .vcp-accordion{margin-top:1.5rem;border:1px solid #e5e7eb;border-radius:8px;background:#fff}
.vcp-admin .vcp-accordion summary{cursor:pointer;padding:.85rem 1.1rem;font-weight:700;color:#1a1a2e;list-style:none}
.vcp-admin .vcp-accordion summary::-webkit-details-marker{display:none}
.vcp-admin .vcp-accordion summary::after{content:'▸ ';color:#2764e7}
.vcp-admin .vcp-accordion[open] summary::after{content:'▾ '}
.vcp-admin .vcp-accordion-body{padding:0 1.1rem 1.1rem;font-size:.875rem;color:#4b5563}
.vcp-admin .vcp-code{background:#1a1a2e;color:#e5e7eb;padding:1rem;border-radius:6px;overflow-x:auto;font-size:.8125rem;line-height:1.5;margin-bottom:10px}
.vcp-admin .vcp-help-list{margin:.75rem 0 0;padding-left:1.25rem}
.vcp-admin .vcp-help-list li{margin-bottom:.4rem}
.vcp-admin footer{text-align:center; margin-top: 20px; margin-bottom: -20px;}
.vcp-admin footer a{text-decoration:none!important;}
</style>

<div class="vcp-admin" data-nonce="<?= htmlspecialchars($vcp_nonce) ?>">

<h3><?php i18n('VCardPro/lang_Overview_Title'); ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="28" height="28" viewBox="0 0 28 28"><path d="M0 0h28v28H0z" fill="none"/><g fill="none"><rect x="2" y="6" width="24" height="17" rx="3" fill="url(#SVGvcpA)"/><circle cx="9" cy="14.5" r="3" fill="#fff" opacity=".9"/><path d="M4.5 20c0-2.5 2-4 4.5-4s4.5 1.5 4.5 4" stroke="#fff" stroke-width="1.4" stroke-linecap="round" opacity=".9" fill="none"/><rect x="16" y="11" width="7" height="1.6" rx=".8" fill="#fff" opacity=".85"/><rect x="16" y="14.5" width="7" height="1.6" rx=".8" fill="#fff" opacity=".85"/><rect x="16" y="18" width="4.5" height="1.6" rx=".8" fill="#fff" opacity=".85"/><defs><linearGradient id="SVGvcpA" x1="2" x2="26" y1="6" y2="23" gradientUnits="userSpaceOnUse"><stop stop-color="#0094f0"/><stop offset="1" stop-color="#2764e7"/></linearGradient></defs></g></svg></h3>
<hr>
<div class="vcp-toolbar">
	<a class="vcp-btn vcp-btn-primary" href="?id=<?= VCardPro_SLUG ?>&amp;vc_view=edit">+ <?php i18n('VCardPro/lang_AddCard'); ?></a>
</div>

<?php if (!$cards): ?>
	<p class="vcp-empty"><?php i18n('VCardPro/lang_NoCards'); ?></p>
<?php else: ?>
<table class="vcp-table">
	<thead>
		<tr>
			<th><?php i18n('VCardPro/lang_Th_Name'); ?></th>
			<th><?php i18n('VCardPro/lang_Th_Slug'); ?></th>
			<th><?php i18n('VCardPro/lang_Th_Enabled'); ?></th>
			<th><?php i18n('VCardPro/lang_Th_Updated'); ?></th>
			<th><?php i18n('VCardPro/lang_Th_Actions'); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ($cards as $card):
		$settings = json_decode($card['settings'], true) ?: [];
		$name     = $settings['name'] ?? '';
	?>
		<tr data-id="<?= (int)$card['id'] ?>">
			<td><?= htmlspecialchars($name ?: '(' . strip_tags(i18n_r('VCardPro/lang_Untitled')) . ')') ?></td>
			<td><code>'page_slug' => '<span style="color:orangered"><?= htmlspecialchars($card['slug']) ?></span>'</code></td>
			<td><?= $card['enabled'] ? '<span class="OKmsg">' . strip_tags(i18n_r('VCardPro/lang_Yes')) . '</span>' : '<span class="ERRmsg">' . strip_tags(i18n_r('VCardPro/lang_No')) . '</span>' ?></td>
			<td><?= htmlspecialchars(date('Y-m-d H:i', (int)$card['updated'])) ?></td>
			<td class="vcp-row-actions">
				<a class="vcp-btn vcp-btn-sm vcp-btn-warning" href="?id=<?= VCardPro_SLUG ?>&amp;vc_view=edit&amp;vc_id=<?= (int)$card['id'] ?>" title="<?php i18n('VCardPro/lang_Edit'); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="1.35em" height="1.2em" viewBox="0 0 576 512"><path d="M0 0h576v512H0z" fill="none"/><path fill="currentColor" d="m402.6 83.2l90.2 90.2c3.8 3.8 3.8 10 0 13.8L274.4 405.6l-92.8 10.3c-12.4 1.4-22.9-9.1-21.5-21.5l10.3-92.8L388.8 83.2c3.8-3.8 10-3.8 13.8 0m162-22.9l-48.8-48.8c-15.2-15.2-39.9-15.2-55.2 0l-35.4 35.4c-3.8 3.8-3.8 10 0 13.8l90.2 90.2c3.8 3.8 10 3.8 13.8 0l35.4-35.4c15.2-15.3 15.2-40 0-55.2M384 346.2V448H64V128h229.8c3.2 0 6.2-1.3 8.5-3.5l40-40c7.6-7.6 2.2-20.5-8.5-20.5H48C21.5 64 0 85.5 0 112v352c0 26.5 21.5 48 48 48h352c26.5 0 48-21.5 48-48V306.2c0-10.7-12.9-16-20.5-8.5l-40 40c-2.2 2.3-3.5 5.3-3.5 8.5"/></svg></a>
				<a href="#" class="vcp-btn vcp-btn-sm vcp-btn-info vcp-duplicate" data-id="<?= (int)$card['id'] ?>" title="<?php i18n('VCardPro/lang_Duplicate'); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M14 8H4c-1.103 0-2 .897-2 2v10c0 1.103.897 2 2 2h10c1.103 0 2-.897 2-2V10c0-1.103-.897-2-2-2"/><path fill="currentColor" d="M20 2H10a2 2 0 0 0-2 2v2h8a2 2 0 0 1 2 2v8h2a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2"/></svg></a>
				<a href="#" class="vcp-btn vcp-btn-sm vcp-btn-danger vcp-delete" data-id="<?= (int)$card['id'] ?>" title="<?php i18n('VCardPro/lang_Delete'); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="1.2em" height="1.2em" viewBox="0 0 12 12"><path d="M0 0h12v12H0z" fill="none"/><path fill="currentColor" d="M5 3h2a1 1 0 0 0-2 0M4 3a2 2 0 1 1 4 0h2.5a.5.5 0 0 1 0 1h-.441l-.443 5.17A2 2 0 0 1 7.623 11H4.377a2 2 0 0 1-1.993-1.83L1.941 4H1.5a.5.5 0 0 1 0-1zm3.5 3a.5.5 0 0 0-1 0v2a.5.5 0 0 0 1 0zM5 5.5a.5.5 0 0 0-.5.5v2a.5.5 0 0 0 1 0V6a.5.5 0 0 0-.5-.5"/></svg></a>
			</td>
		</tr>
	<?php endforeach ?>
	</tbody>
</table>
<?php endif ?>

<details class="vcp-accordion">
	<summary><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M8 1a7 7 0 1 1 0 14A7 7 0 0 1 8 1m0 10a1 1 0 1 0 0 2a1 1 0 0 0 0-2m.585-7.942a3 3 0 0 0-3.08 1.275a1 1 0 0 0 1.663 1.111a1.001 1.001 0 0 1 1.756.939a1 1 0 0 1-.445.495c-.31.17-.66.412-.94.741C7.251 7.953 7 8.42 7 9l.005.103a1 1 0 0 0 1.99 0L9 9.01c-.001.004 0-.025.058-.091a1.4 1.4 0 0 1 .381-.287a3 3 0 0 0 1.333-1.485a3 3 0 0 0-2.186-4.09"/></svg> <?php i18n('VCardPro/lang_HelpTitle'); ?></summary>
	<div class="vcp-accordion-body">
		<p><?php i18n('VCardPro/lang_HelpIntro'); ?></p>
		<pre class="vcp-code"><code>&lt;!DOCTYPE html>
&lt;html>
&lt;head>
	&lt;meta name="viewport" content="width=device-width, initial-scale=1">
	&lt;link rel="icon" type="image/png" sizes="96x96" href="&lt;?php get_site_url(); ?>plugins/VCardPro/assets/favicon.png">
	&lt;title>&lt;?php get_page_clean_title(); ?> | &lt;?php get_site_name(); ?>&lt;/title>
<span style="color:#FF66B3">
	&lt;?php
		$vcard_map = [<span style="color:#62F572">
			// array: page_slug => vcard_slug
			'tom'   => 'tom',
			'dick'  => 'dick',
			'harry' => 'harry-smith',</span>
		];
		$vcard_slug = $vcard_map[$id] ?? null;

		if ($vcard_slug) {get_vcard_head($vcard_slug);}
	?></span>
&lt;/head>

&lt;body>

	<span style="color:#FF66B3">&lt;?php if ($vcard_slug) {get_vcard($vcard_slug);}?></span>

	&lt;?php get_footer(); ?>

&lt;/body>
&lt;/html></code></pre>
		<ul class="vcp-help-list">
			<li><?php i18n('VCardPro/lang_HelpTag1'); ?></li>
			<li><?php i18n('VCardPro/lang_HelpTag2'); ?></li>
			<li><?php i18n('VCardPro/lang_HelpTag3'); ?></li>
		</ul>
	</div>
</details>

<footer class="donate">
	<p>Support my plugin development: <a href="https://ko-fi.com/ericmontgomery" target="_blank"><svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 36 36"><path d="M0 0h36v36H0z" fill="none"/><ellipse cx="18" cy="30.54" fill="#3b88c3" rx="18" ry="5.36"/><path fill="#88c9f9" d="M33.812 28.538c0 1.616-2.5 2.587-14.482 2.587c-10.925 0-13.612-.971-13.612-2.587s5.683-2.926 13.612-2.926s14.482 1.31 14.482 2.926"/><path fill="#f4900c" d="M7 28.25c0-1 1-5 11-5c12 0 15 4 15 5s0 2-14 2c-12 0-12-1-12-2"/><circle cx="7" cy="6.25" r="5" fill="#ffcc4d"/><circle cx="7" cy="6.25" r="4" fill="#ffac33"/><path fill="#c1694f" d="M26.949 14.467a21 21 0 0 0-.524-3.459a22 22 0 0 0-1.001-3.158c-.377-.929-.674-1.46-.674-1.46l-2.583.333s.298.622.621 1.841c.131.495.265 1.09.386 1.784a26 26 0 0 1 .343 2.948q.036.555.053 1.158c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422q-.081.644-.223 1.279a19 19 0 0 1-.479 1.77c-.149.46-.308.901-.468 1.316a35 35 0 0 1-.707 1.687c-.358.798-.622 1.33-.622 1.441c0 .351.25 1.007 2 1.444c2.736.684 3-.444 3-.444s.174-.528.376-1.567c.1-.513.206-1.147.303-1.915q.088-.689.158-1.513a44 44 0 0 0 .157-3.478c.002-.176.006-.346.006-.527c0-.459-.021-.903-.051-1.339"/><path fill="#d99e82" d="M24.324 21.362c-1.003-.175-1.643-.467-1.994-.686a35 35 0 0 1-.707 1.687c.655.356 1.487.64 2.389.796a9 9 0 0 0 1.523.136c.296 0 .574-.023.841-.057c.1-.513.206-1.147.303-1.915c-.318.113-1.107.257-2.355.039m.758-3.342c-.782-.077-1.383-.249-1.805-.43a19 19 0 0 1-.479 1.77a8.4 8.4 0 0 0 2.106.476q.462.045.908.045c.359 0 .7-.028 1.026-.071q.074-.857.118-1.863c-.45.098-1.08.152-1.874.073m.221-1.524c.588 0 1.165-.059 1.692-.163c.001-.176.005-.346.005-.527c0-.458-.021-.902-.051-1.339c-.378.099-.919.194-1.682.205c-.775-.003-1.32-.111-1.698-.219c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422a9 9 0 0 0 1.76.184zm-.178-3.273a8.7 8.7 0 0 0 1.648-.418a22 22 0 0 0-.347-1.797a6.4 6.4 0 0 1-1.56.409a6.5 6.5 0 0 1-1.522.055q.109.838.173 1.823c.109.004.207.021.319.021c.42 0 .857-.031 1.289-.093m.909-3.658a22 22 0 0 0-.61-1.715a6.7 6.7 0 0 1-1.242.471a6.6 6.6 0 0 1-1.395.243c.131.495.265 1.09.386 1.784a9 9 0 0 0 1.497-.269a9 9 0 0 0 1.364-.514"/><path fill="#3e721d" d="M34.549 2.943c-.032-.042-3.202-4.283-7.313-2.423c-1.847.835-3.038 2.2-3.469 3.963c-.804-1.125-2.026-1.839-3.644-2.127c-4.421-.788-7.092 4.123-7.118 4.172a.174.174 0 0 0 .256.224c.02-.015 2.037-1.427 5.396-.828a97 97 0 0 1 5.864 1.217a.18.18 0 0 0 .172-.051c.022-.024 2.303-2.475 4.4-3.423c3.104-1.404 5.221-.472 5.24-.462a.176.176 0 0 0 .216-.262"/><path fill="#5c913b" d="M31.129 5.401c-3.134-1.655-5.57-.831-7.083.174c-1.813-.351-5.201-.357-8.072 3.324c-3.525 4.518-.433 10.152-.402 10.209c.031.056.09.089.153.089l.021-.001a.18.18 0 0 0 .147-.128c.011-.039 1.097-3.967 3.843-7.27c1.501-1.805 3.293-3.474 4.554-4.573c1.27.211 3.136.678 4.969 1.702c3.573 1.998 5.212 5.379 5.228 5.413c.032.066.101.112.177.099a.17.17 0 0 0 .151-.134c.014-.063 1.392-6.222-3.686-8.904"/></svg> RisingIsland</a></p>
</footer>

</div><!-- .vcp-admin -->

<script>
(function(){
	var ajaxUrl = 'load.php?id=<?= VCardPro_SLUG ?>';
	var nonce = document.querySelector('.vcp-admin').dataset.nonce;

	document.querySelectorAll('.vcp-duplicate').forEach(function(btn){
		btn.addEventListener('click', function(e){
			e.preventDefault();
			var id = btn.dataset.id;
			btn.style.pointerEvents = 'none';
			btn.style.opacity = '0.6';

			var fd = new FormData();
			fd.append('vc_action', 'duplicate_card');
			fd.append('id', id);
			fd.append('vcp_nonce', nonce);

			fetch(ajaxUrl, {method: 'POST', body: fd})
				.then(function(r){ return r.json(); })
				.then(function(res){
					if (res.ok) {
						window.location = '?id=<?= VCardPro_SLUG ?>&vc_view=edit&vc_id=' + res.id;
					} else {
						alert(res.msg || 'Duplication failed.');
						btn.style.pointerEvents = '';
						btn.style.opacity = '';
					}
				})
				.catch(function(){
					alert('Duplication failed.');
					btn.style.pointerEvents = '';
					btn.style.opacity = '';
				});
		});
	});

	document.querySelectorAll('.vcp-delete').forEach(function(btn){
		btn.addEventListener('click', function(e){
			e.preventDefault();
			if (!confirm(<?= json_encode(strip_tags(i18n_r('VCardPro/lang_ConfirmDelete'))) ?>)) return;
			var id = btn.dataset.id;
			var fd = new FormData();
			fd.append('vc_action', 'delete_card');
			fd.append('id', id);
			fd.append('vcp_nonce', nonce);
			fetch(ajaxUrl, {method: 'POST', body: fd})
				.then(function(r){ return r.json(); })
				.then(function(res){
					if (res.ok) {
						var row = document.querySelector('tr[data-id="' + id + '"]');
						if (row) row.remove();
					}
				});
		});
	});
})();
</script>

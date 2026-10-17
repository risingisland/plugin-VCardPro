<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }
/**
 * VCard Pro - Add/Edit Card
 * Included by VCardPro_admin_page() when vc_view=edit
 */

$s = array_merge(VCardPro_default_settings(), $card ? (json_decode($card['settings'], true) ?: []) : []);
$card_id = $card['id'] ?? 0;
$slug    = $card['slug'] ?? '';
$enabled = $card ? (bool)$card['enabled'] : true;
$vcp_nonce = VCardPro_get_token();

$first_name = $s['first_name'];
$last_name  = $s['last_name'];
if ($first_name === '' && $last_name === '' && $s['name'] !== '') {
	$parts      = explode(' ', trim($s['name']), 2);
	$first_name = $parts[0] ?? '';
	$last_name  = $parts[1] ?? '';
}

if (!function_exists('vcp_thumb_url')) {
	function vcp_thumb_url($filename) {
		if (!$filename) return '';
		return VCardPro_thumb_url($filename, true);
	}
}

if (!function_exists('vcp_add_thumbs')) {
	function vcp_add_thumbs($items, $key) {
		$items = is_array($items) ? array_values($items) : [];
		foreach ($items as $i => $item) {
			$items[$i]['thumb'] = !empty($item[$key]) ? vcp_thumb_url($item[$key]) : '';
		}
		return $items;
	}
}

$section_order = VCardPro_sanitize_section_order($s['section_order'] ?? []);
?>
<!-- Autumn-Note Styles -->
<link rel="stylesheet" href="<?= VCardPro_PLUGIN_URL ?>vendor/autumnnote/autumnnote.css">

<div class="vcp-admin" data-nonce="<?= htmlspecialchars($vcp_nonce) ?>">

<form id="vcp-form" class="vcp-form">

	<div class="vcp-topbar">
		<h3><?= $card_id ? strip_tags(i18n_r('VCardPro/lang_EditCard')) : strip_tags(i18n_r('VCardPro/lang_AddCard')) ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="#2764e7" d="m13 18.9l6.1-6.1l2.1 2.1l-6.1 6.1H13zm8.4-7.6l1.3 1.3c.2.2.2.5 0 .7l-1 1l-2.1-2l1-1c.1-.1.2-.2.4-.2s.3.1.4.2M11 18H4v-6h13.1L22 7.1V6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h7zM4 6h16v2H4z"/></svg></h3>

		<div class="vcp-actions">
			<button type="submit" class="vcp-btn vcp-btn-primary"><?php i18n('VCardPro/lang_Save'); ?></button>
			<a class="vcp-btn" href="?id=<?= VCardPro_SLUG ?>"><?php i18n('VCardPro/lang_BackToList'); ?></a>
		</div>
	</div>
	
	<hr>
	
	<input type="hidden" name="id" value="<?= (int)$card_id ?>">
	<input type="hidden" name="section_order" id="vcp-section-order-input" value="<?= htmlspecialchars(json_encode($section_order)) ?>">

	<!-- Card Settings -->
	<fieldset>
		<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="m16.9 22l-.3-1.5q-.3-.125-.562-.262T15.5 19.9l-1.45.45l-1-1.7l1.15-1q-.05-.325-.05-.65t.05-.65l-1.15-1l1-1.7l1.45.45q.275-.2.538-.337t.562-.263l.3-1.5h2l.3 1.5q.3.125.563.263t.537.337l1.45-.45l1 1.7l-1.15 1q.05.325.05.65t-.05.65l1.15 1l-1 1.7l-1.45-.45q-.275.2-.537.338t-.563.262l-.3 1.5zm2.413-3.588q.587-.587.587-1.412t-.587-1.412T17.9 15t-1.412.588T15.9 17t.588 1.413T17.9 19t1.413-.587M4 20q-.825 0-1.412-.587T2 18V6q0-.825.588-1.412T4 4h16q.825 0 1.413.588T22 6v5.325q-.45-.325-.95-.575T20 10.325V8H4v4h9q-.975.95-1.537 2.238T10.9 17q0 .8.175 1.563t.5 1.437z"/></svg> <?php i18n('VCardPro/lang_Section_CardSettings'); ?></legend>
		<div class="vcp-field-row">
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Slug'); ?></span>
				<input type="text" name="slug" value="<?= htmlspecialchars($slug) ?>" placeholder="jane-doe" required>
				<small><?php i18n('VCardPro/lang_Slug_Help'); ?></small>

				<label class="vcp-inline" style="margin-top:15px">
					<input type="checkbox" name="enabled" <?= $enabled ? 'checked' : '' ?>>
					<?php i18n('VCardPro/lang_Enabled'); ?>
				</label>
			</label>
			<label class="vcp-field vcp-color-field">
				<span><?php i18n('VCardPro/lang_ThemeColor'); ?></span>
				<span class="vcp-color-row">
					<input type="color" id="vcp-theme-color-picker" value="<?= htmlspecialchars($s['theme_color']) ?>">
					<input type="text" name="theme_color" id="vcp-theme-color-text" class="vcp-color-text-input" value="<?= htmlspecialchars($s['theme_color']) ?>" maxlength="7" placeholder="#2764e7">
				</span>
				<small><?php i18n('VCardPro/lang_ThemeColor_Help'); ?></small>
			</label>
		</div>
	</fieldset>

	<!-- Header -->
	<fieldset>
		<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M3 2.75C3 1.784 3.784 1 4.75 1h6.5c.966 0 1.75.784 1.75 1.75v10.5A1.75 1.75 0 0 1 11.25 15h-6.5A1.75 1.75 0 0 1 3 13.25zM6 3a1 1 0 0 0 0 2h4a1 1 0 1 0 0-2z"/></svg> <?php i18n('VCardPro/lang_Section_Header'); ?></legend>
		<label class="vcp-field">
			<span><?php i18n('VCardPro/lang_HeaderType'); ?></span>
			<select name="header_type" id="vcp-header-type">
				<option value="none" <?= $s['header_type'] === 'none' ? 'selected' : '' ?>><?php i18n('VCardPro/lang_HeaderType_None'); ?></option>
				<option value="image" <?= $s['header_type'] === 'image' ? 'selected' : '' ?>><?php i18n('VCardPro/lang_HeaderType_Image'); ?></option>
				<option value="youtube" <?= $s['header_type'] === 'youtube' ? 'selected' : '' ?>><?php i18n('VCardPro/lang_HeaderType_Youtube'); ?></option>
			</select>
		</label>
		<div class="vcp-header-opt" data-show-for="image" style="<?= $s['header_type'] === 'image' ? '' : 'display:none;' ?>">
			<div class="vcp-picker" data-target="header_image">
				<img class="vcp-preview" src="<?= htmlspecialchars(vcp_thumb_url($s['header_image'])) ?>" style="<?= $s['header_image'] ? '' : 'display:none;' ?>">
				<input type="hidden" name="header_image" value="<?= htmlspecialchars($s['header_image']) ?>">
				<button type="button" class="vcp-btn vcp-choose-btn"><?php i18n('VCardPro/lang_ChooseImage'); ?></button>
			</div>
		</div>
		<label class="vcp-field vcp-header-opt" data-show-for="youtube" style="<?= $s['header_type'] === 'youtube' ? '' : 'display:none;' ?>">
			<span><?php i18n('VCardPro/lang_YoutubeUrl'); ?></span>
			<input type="text" name="header_youtube" value="<?= htmlspecialchars($s['header_youtube']) ?>" placeholder="https://youtube.com/watch?v=...">
		</label>
	</fieldset>

	<!-- Identity & About -->
	<fieldset>
		<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M14 13h5v-2h-5zm0-3h5V8h-5zm-9 6h8v-.55q0-1.125-1.1-1.787T9 13t-2.9.663T5 15.45zm5.413-4.587Q11 10.825 11 10t-.587-1.412T9 8t-1.412.588T7 10t.588 1.413T9 12t1.413-.587M4 20q-.825 0-1.412-.587T2 18V6q0-.825.588-1.412T4 4h16q.825 0 1.413.588T22 6v12q0 .825-.587 1.413T20 20z"/></svg> <?php i18n('VCardPro/lang_Section_Identity'); ?></legend>
		<div class="vcp-field-row">
			<label class="vcp-field">
				<div class="vcp-picker" data-target="logo">
					<img class="vcp-preview" src="<?= htmlspecialchars(vcp_thumb_url($s['logo'])) ?>" style="<?= $s['logo'] ? '' : 'display:none;' ?>">
					<input type="hidden" name="logo" value="<?= htmlspecialchars($s['logo']) ?>">
					<div class="vcp-picker-actions">
						<button type="button" class="vcp-btn vcp-choose-btn"><?php i18n('VCardPro/lang_ChooseLogo'); ?></button>
						<button type="button" class="vcp-btn vcp-btn-sm vcp-remove-picker" style="<?= $s['logo'] ? '' : 'display:none;' ?>"><?php i18n('VCardPro/lang_Remove'); ?></button>
					</div>
				</div>
				<small><?php i18n('VCardPro/lang_Logo_Help'); ?></small>
			</label>
			<label class="vcp-field">
				<div class="vcp-picker" data-target="photo">
					<img class="vcp-preview vcp-preview-round" src="<?= htmlspecialchars(vcp_thumb_url($s['photo'])) ?>" style="<?= $s['photo'] ? '' : 'display:none;' ?>">
					<input type="hidden" name="photo" value="<?= htmlspecialchars($s['photo']) ?>">
					<div class="vcp-picker-actions">
						<button type="button" class="vcp-btn vcp-choose-btn"><?php i18n('VCardPro/lang_ChoosePhoto'); ?></button>
						<button type="button" class="vcp-btn vcp-btn-sm vcp-remove-picker" style="<?= $s['photo'] ? '' : 'display:none;' ?>"><?php i18n('VCardPro/lang_Remove'); ?></button>
					</div>
				</div>
			</label>
		</div>
		
		<hr>
		
		<div class="vcp-field-row">
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_FirstName'); ?></span>
				<input type="text" name="first_name" value="<?= htmlspecialchars($first_name) ?>">
			</label>
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Company'); ?></span>
				<input type="text" name="company" value="<?= htmlspecialchars($s['company']) ?>">
			</label>
		</div>
		
		<div class="vcp-field-row">
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_LastName'); ?></span>
				<input type="text" name="last_name" value="<?= htmlspecialchars($last_name) ?>" placeholder="<?php echo strip_tags(i18n_r('VCardPro/lang_LastName_Placeholder')); ?>">
			</label>
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Slogan'); ?></span>
				<input type="text" name="slogan" value="<?= htmlspecialchars($s['slogan']) ?>" placeholder="<?php echo strip_tags(i18n_r('VCardPro/lang_Slogan_Placeholder')); ?>">
			</label>
		</div>
		
		<div class="vcp-field-row">
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_JobTitle'); ?></span>
				<input type="text" name="title" value="<?= htmlspecialchars($s['title']) ?>">
			</label>
		</div>

		<div class="vcp-field">
			<span><?php i18n('VCardPro/lang_Section_About'); ?></span>
			<textarea id="vcp-desc-editor" name="description" class="vcp-textarea-tall vcp-autumn-note" placeholder="<?php echo strip_tags(i18n_r('VCardPro/lang_About_Placeholder')); ?>"><?= htmlspecialchars($s['description']) ?></textarea>
		</div>
	</fieldset>

	<!-- Sortable Sections Container -->
	<div class="vcp-sortable-sections-hint">
		<strong><?php i18n('VCardPro/lang_SortableSections_Title'); ?></strong>
		<p><?php i18n('VCardPro/lang_SortableSections_Help'); ?></p>
	</div>

	<div id="vcp-sections-container">
		<?php
		foreach ($section_order as $sec_name):
			if ($sec_name === 'custom_links'): ?>
				<!-- Custom Links -->
				<fieldset class="vcp-sortable-section" data-section-name="custom_links">
					<div class="vcp-section-drag-bar">
						<span class="vcp-drag-handle" title="<?php i18n('VCardPro/lang_DragToReorder'); ?>">&#10021;</span>
						<span class="vcp-section-tag"><?php i18n('VCardPro/lang_Section_CustomLinks'); ?></span>
						<span class="vcp-card-item-controls">
							<button type="button" class="vcp-sec-move-up">&uarr;</button>
							<button type="button" class="vcp-sec-move-down">&darr;</button>
						</span>
					</div>
					<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M10.6 13.4a1 1 0 0 1-1.4 1.4a4.8 4.8 0 0 1 0-7l3.5-3.6a5.1 5.1 0 0 1 7.1 0a5.1 5.1 0 0 1 0 7.1l-1.5 1.5a6.4 6.4 0 0 0-.4-2.4l.5-.5a3.2 3.2 0 0 0 0-4.3a3.2 3.2 0 0 0-4.3 0l-3.5 3.6a2.9 2.9 0 0 0 0 4.2M23 18v2h-3v3h-2v-3h-3v-2h3v-3h2v3m-3.8-4.3a4.8 4.8 0 0 0-1.4-4.5a1 1 0 0 0-1.4 1.4a2.9 2.9 0 0 1 0 4.2l-3.5 3.6a3.2 3.2 0 0 1-4.3 0a3.2 3.2 0 0 1 0-4.3l.5-.4a7.3 7.3 0 0 1-.4-2.5l-1.5 1.5a5.1 5.1 0 0 0 0 7.1a5.1 5.1 0 0 0 7.1 0l1.8-1.8a6 6 0 0 1 3.1-4.3"/></svg> <?php i18n('VCardPro/lang_Section_CustomLinks'); ?></legend>
					<label class="vcp-field">
						<span><?php i18n('VCardPro/lang_CustomLinks_Title'); ?></span>
						<input type="text" name="custom_links_title" value="<?= htmlspecialchars($s['custom_links_title']) ?>" placeholder="<?php i18n('VCardPro/lang_Section_CustomLinks_Info'); ?>">
						<small><?php i18n('VCardPro/lang_CustomLinks_Title_Help'); ?></small>
					</label>
					<p class="vcp-note"><?php i18n('VCardPro/lang_CustomLinks_Note'); ?></p>
					<button style="margin:.5rem 0 1.5rem" type="button" class="vcp-btn" id="vcp-add-link"><?php i18n('VCardPro/lang_AddLink'); ?></button>
					<input type="hidden" name="custom_links_json" id="vcp-links-json">
					<div id="vcp-links-rows" class="vcp-card-grid vcp-gallery-grid"></div>
				</fieldset>

			<?php elseif ($sec_name === 'services'): ?>
				<!-- Services -->
				<fieldset class="vcp-sortable-section" data-section-name="services">
					<div class="vcp-section-drag-bar">
						<span class="vcp-drag-handle" title="<?php i18n('VCardPro/lang_DragToReorder'); ?>">&#10021;</span>
						<span class="vcp-section-tag"><?php i18n('VCardPro/lang_Section_Services'); ?></span>
						<span class="vcp-card-item-controls">
							<button type="button" class="vcp-sec-move-up">&uarr;</button>
							<button type="button" class="vcp-sec-move-down">&darr;</button>
						</span>
					</div>
					<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 14 14"><path d="M0 0h14v14H0z" fill="none"/><path fill="currentColor" fill-rule="evenodd" d="M9.336.918c.328-.8 1.46-.8 1.789 0l.472 1.151l1.289.113c.862.076 1.198 1.16.529 1.71l-.931.765l.31 1.433c.183.849-.76 1.49-1.483 1.007l-1.08-.723l-1.081.723c-.723.483-1.666-.158-1.482-1.007l.31-1.433l-.932-.765c-.669-.55-.333-1.634.53-1.71l1.288-.113zm1.669 8.578l-2.488.59l-1.456.363a2.5 2.5 0 0 1-1.103.023l-2.533-.517a.5.5 0 0 1 .196-.98l1.133.221l.243.043a.87.87 0 0 0 .367-1.7L3.06 6.951a4.6 4.6 0 0 0-1.46-.13l-.905.065a.5.5 0 0 0-.465.498v4.357a.5.5 0 0 0 .334.471l3.024 1.071a6.95 6.95 0 0 0 4.933-.113l3.238-1.315a1.242 1.242 0 0 0-.754-2.359" clip-rule="evenodd"/></svg> <?php i18n('VCardPro/lang_Section_Services'); ?></legend>
					<button type="button" class="vcp-btn" id="vcp-add-service"><?php i18n('VCardPro/lang_AddService'); ?></button>
					<input type="hidden" name="services_json" id="vcp-services-json">
					<label class="vcp-inline vcp-carousel-toggle">
						<input type="checkbox" name="services_carousel" <?= !empty($s['services_carousel']) ? 'checked' : '' ?>>
						<?php i18n('VCardPro/lang_ShowAsCarousel'); ?>
					</label><hr>
					<div id="vcp-services-rows" class="vcp-card-grid"></div>
				</fieldset>

			<?php elseif ($sec_name === 'products'): ?>
				<!-- Products -->
				<fieldset class="vcp-sortable-section" data-section-name="products">
					<div class="vcp-section-drag-bar">
						<span class="vcp-drag-handle" title="<?php i18n('VCardPro/lang_DragToReorder'); ?>">&#10021;</span>
						<span class="vcp-section-tag"><?php i18n('VCardPro/lang_Section_Products'); ?></span>
						<span class="vcp-card-item-controls">
							<button type="button" class="vcp-sec-move-up">&uarr;</button>
							<button type="button" class="vcp-sec-move-down">&darr;</button>
						</span>
					</div>
					<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 48 48"><path d="M0 0h48v48H0z" fill="none"/><path fill="currentColor" fill-rule="evenodd" d="M31.413 1.5c-1.342 0-2.482.419-3.337 1.169c-.842.738-1.317 1.715-1.493 2.688c-.201 1.107-.025 2.409.612 3.452a4.58 4.58 0 0 0-1.572 3.184A59 59 0 0 0 25.5 16c0 1.657.053 2.98.123 4.007c.164 2.394 2.031 4.16 4.368 4.316c1.131.076 2.623.143 4.509.168V12.043a1.5 1.5 0 1 1 3 0v12.448a84 84 0 0 0 4.509-.168c2.337-.156 4.204-1.922 4.368-4.316c.07-1.026.123-2.35.123-4.007s-.053-2.98-.123-4.007a4.58 4.58 0 0 0-1.572-3.184c.637-1.043.813-2.345.612-3.452c-.176-.973-.651-1.95-1.493-2.688c-.855-.75-1.995-1.169-3.337-1.169c-2.174 0-3.658 1.11-4.587 2.45c-.929-1.34-2.413-2.45-4.587-2.45m10.44 6.166l-.024-.055c.362-.148.805-.792.637-1.718c-.073-.402-.256-.737-.52-.968c-.25-.219-.663-.425-1.36-.425c-1.094 0-1.806.563-2.323 1.484a6 6 0 0 0-.577 1.528a84 84 0 0 1 4.166.154Zm-7.54-.154a6 6 0 0 0-.576-1.528c-.516-.92-1.23-1.484-2.324-1.484c-.697 0-1.11.206-1.36.425c-.263.23-.446.566-.519.968c-.168.926.274 1.57.637 1.718l-.023.055a84 84 0 0 1 4.166-.154Zm-31.01 18.36a2.78 2.78 0 0 0-1.939 2.388C1.201 29.904 1 32.452 1 35c0 2.366.174 4.733.33 6.375a2.844 2.844 0 0 0 2.398 2.54C7.962 44.596 17.526 46 24.284 46c5.116 0 15.352-3.444 20.138-5.161c1.559-.56 2.705-2.087 2.199-3.663c-.679-2.11-2.12-2.91-3.116-3.213c-.68-.207-1.393-.123-2.093-.002c-3.275.569-13.348 2.261-17.128 2.261c-1.783 0-4.217-.326-5.642-.543a1.39 1.39 0 0 1-1.173-1.38c0-.83.708-1.482 1.535-1.415l7.715.63c1.747.142 3.284-1.257 2.884-2.964c-.214-.917-.5-1.68-.784-2.29c-.594-1.273-1.833-2.036-3.194-2.386c-2.81-.723-8.022-1.874-12.7-1.874c-3.115 0-7.3 1.15-9.622 1.872" clip-rule="evenodd"/></svg> <?php i18n('VCardPro/lang_Section_Products'); ?></legend>
					<button type="button" class="vcp-btn" id="vcp-add-product"><?php i18n('VCardPro/lang_AddProduct'); ?></button>
					<input type="hidden" name="products_json" id="vcp-products-json">
					<label class="vcp-inline vcp-carousel-toggle">
						<input type="checkbox" name="products_carousel" <?= !empty($s['products_carousel']) ? 'checked' : '' ?>>
						<?php i18n('VCardPro/lang_ShowAsCarousel'); ?>
					</label><hr>
					<div id="vcp-products-rows" class="vcp-card-grid"></div>
				</fieldset>

			<?php elseif ($sec_name === 'gallery'): ?>
				<!-- Gallery -->
				<fieldset class="vcp-sortable-section" data-section-name="gallery">
					<div class="vcp-section-drag-bar">
						<span class="vcp-drag-handle" title="<?php i18n('VCardPro/lang_DragToReorder'); ?>">&#10021;</span>
						<span class="vcp-section-tag"><?php i18n('VCardPro/lang_Section_Gallery'); ?></span>
						<span class="vcp-card-item-controls">
							<button type="button" class="vcp-sec-move-up">&uarr;</button>
							<button type="button" class="vcp-sec-move-down">&darr;</button>
						</span>
					</div>
					<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 36 36"><path d="M0 0h36v36H0z" fill="none"/><path fill="currentColor" d="M30.14 3a1 1 0 0 0-1-1h-22a1 1 0 0 0-1 1v1h24Z" class="clr-i-solid clr-i-solid-path-1"/><path fill="currentColor" d="M32.12 7a1 1 0 0 0-1-1h-26a1 1 0 0 0-1 1v1h28Z" class="clr-i-solid clr-i-solid-path-2"/><path fill="currentColor" d="M32.12 10H3.88A1.88 1.88 0 0 0 2 11.88v18.24A1.88 1.88 0 0 0 3.88 32h28.24A1.88 1.88 0 0 0 34 30.12V11.88A1.88 1.88 0 0 0 32.12 10M8.56 13.45a3 3 0 1 1-3 3a3 3 0 0 1 3-3M30 28H6l7.46-7.47a.71.71 0 0 1 1 0l3.68 3.68L23.21 19a.71.71 0 0 1 1 0L30 24.79Z" class="clr-i-solid clr-i-solid-path-3"/><path fill="none" d="M0 0h36v36H0z"/></svg> <?php i18n('VCardPro/lang_Section_Gallery'); ?></legend>
					<button type="button" class="vcp-btn" id="vcp-add-gallery-image"><?php i18n('VCardPro/lang_AddImage'); ?></button>
					<input type="hidden" name="gallery_json" id="vcp-gallery-json">
					<label class="vcp-inline vcp-carousel-toggle">
						<input type="checkbox" name="gallery_carousel" <?= !empty($s['gallery_carousel']) ? 'checked' : '' ?>>
						<?php i18n('VCardPro/lang_ShowAsCarousel'); ?>
					</label><hr>
					<div id="vcp-gallery-rows" class="vcp-card-grid vcp-gallery-grid"></div>
				</fieldset>

			<?php elseif ($sec_name === 'additional_info'): ?>
				<!-- Additional Information -->
				<fieldset class="vcp-sortable-section" data-section-name="additional_info">
					<div class="vcp-section-drag-bar">
						<span class="vcp-drag-handle" title="<?php i18n('VCardPro/lang_DragToReorder'); ?>">&#10021;</span>
						<span class="vcp-section-tag"><?php i18n('VCardPro/lang_Section_AdditionalInfo'); ?></span>
						<span class="vcp-card-item-controls">
							<button type="button" class="vcp-sec-move-up">&uarr;</button>
							<button type="button" class="vcp-sec-move-down">&darr;</button>
						</span>
					</div>
					<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M11 17h2v-6h-2zm1-8q.425 0 .713-.288T13 8t-.288-.712T12 7t-.712.288T11 8t.288.713T12 9m0 13q-2.075 0-3.9-.788t-3.175-2.137T2.788 15.9T2 12t.788-3.9t2.137-3.175T8.1 2.788T12 2t3.9.788t3.175 2.137T21.213 8.1T22 12t-.788 3.9t-2.137 3.175t-3.175 2.138T12 22"/></svg> <?php i18n('VCardPro/lang_Section_AdditionalInfo'); ?></legend>
					<label class="vcp-field">
						<span><?php i18n('VCardPro/lang_AdditionalTitle'); ?></span>
						<input type="text" name="additional_title" value="<?= htmlspecialchars($s['additional_title']) ?>" placeholder="<?php i18n('VCardPro/lang_AdditionalTitle_Placeholder'); ?>">
					</label>
					<div class="vcp-field">
						<span><?php i18n('VCardPro/lang_AdditionalContent'); ?></span>
						<textarea id="vcp-additional-editor" name="additional_info" class="vcp-textarea-tall vcp-autumn-note" placeholder="<?php i18n('VCardPro/lang_AdditionalContent_Placeholder'); ?>"><?= htmlspecialchars($s['additional_info']) ?></textarea>
					</div>
				</fieldset>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>

	<!-- Contact -->
	<fieldset>
		<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M2 21q-.825 0-1.412-.587T0 19V5q0-.825.588-1.412T2 3h20q.825 0 1.413.588T24 5v14q0 .825-.587 1.413T22 21zm9.125-7.875Q12 12.25 12 11t-.875-2.125T9 8t-2.125.875T6 11t.875 2.125T9 14t2.125-.875M19 18l2-2l-1.5-2h-1.65q-.15-.45-.25-.962T17.5 12t.1-1.012t.25-.988h1.65L21 8l-2-2q-1.35 1.05-2.175 2.663T16 12t.825 3.338T19 18M2.1 19h13.8q-1.05-1.875-2.9-2.937T9 15t-4 1.063T2.1 19"/></svg> <?php i18n('VCardPro/lang_Section_Contact'); ?></legend>
		<div class="vcp-field-row">
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Phone'); ?></span>
				<input type="text" name="phone" value="<?= htmlspecialchars($s['phone']) ?>">
			</label>
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Mobile'); ?></span>
				<input type="text" name="mobile" value="<?= htmlspecialchars($s['mobile']) ?>">
			</label>
		</div>
		<div class="vcp-field-row">
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Email'); ?></span>
				<input type="text" name="email" value="<?= htmlspecialchars($s['email']) ?>" placeholder="you@example.com">
			</label>
			<label class="vcp-field">
				<span><?php i18n('VCardPro/lang_Whatsapp'); ?></span>
				<input type="text" name="whatsapp" value="<?= htmlspecialchars($s['whatsapp']) ?>" placeholder="15551234567">
				<small><?php i18n('VCardPro/lang_Whatsapp_Help'); ?></small>
			</label>
		</div>
	</fieldset>

	<!-- Address -->
	<fieldset>
		<legend><?php i18n('VCardPro/lang_Section_Address'); ?></legend>
		<label class="vcp-field">
			<textarea name="address" class="vcp-textarea-tall" rows="3"><?= htmlspecialchars($s['address']) ?></textarea>
		</label>
		<label class="vcp-inline">
			<input type="checkbox" name="show_map" <?= !empty($s['show_map']) ? 'checked' : '' ?>>
			<?php i18n('VCardPro/lang_ShowMap'); ?>
		</label>
		<small><?php i18n('VCardPro/lang_ShowMap_Help'); ?></small>
	</fieldset>

	<!-- Social Links -->
	<fieldset>
		<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 512 512"><path d="M0 0h512v512H0z" fill="none"/><path fill="currentColor" d="M378 324a69.78 69.78 0 0 0-48.83 19.91L202 272.41a69.7 69.7 0 0 0 0-32.82l127.13-71.5A69.76 69.76 0 1 0 308.87 129l-130.13 73.2a70 70 0 1 0 0 107.56L308.87 383A70 70 0 1 0 378 324"/></svg> <?php i18n('VCardPro/lang_Section_Social'); ?></legend>
		<div class="vcp-field-row">
			<label class="vcp-field"><span><?php i18n('VCardPro/lang_Social_Web'); ?></span><input type="text" name="social_web" value="<?= htmlspecialchars($s['social_web']) ?>" placeholder="https://"></label>
			<label class="vcp-field"><span><?php i18n('VCardPro/lang_Social_Facebook'); ?></span><input type="text" name="social_fb" value="<?= htmlspecialchars($s['social_fb']) ?>" placeholder="https://facebook.com/..."></label>
		</div>
		<div class="vcp-field-row">
			<label class="vcp-field"><span><?php i18n('VCardPro/lang_Social_Instagram'); ?></span><input type="text" name="social_insta" value="<?= htmlspecialchars($s['social_insta']) ?>" placeholder="https://instagram.com/..."></label>
			<label class="vcp-field"><span><?php i18n('VCardPro/lang_Social_LinkedIn'); ?></span><input type="text" name="social_linkedin" value="<?= htmlspecialchars($s['social_linkedin']) ?>" placeholder="https://linkedin.com/in/..."></label>
		</div>
		<div class="vcp-field-row">
			<label class="vcp-field"><span><?php i18n('VCardPro/lang_Social_Youtube'); ?></span><input type="text" name="social_youtube" value="<?= htmlspecialchars($s['social_youtube']) ?>" placeholder="https://youtube.com/@..."></label>
			<label class="vcp-field"><span><?php i18n('VCardPro/lang_Social_X'); ?></span><input type="text" name="social_x" value="<?= htmlspecialchars($s['social_x']) ?>" placeholder="https://x.com/..."></label>
		</div>
		<p class="vcp-note"><?php i18n('VCardPro/lang_Social_Wa_Note'); ?></p>
	</fieldset>

	<!-- Hours -->
	<fieldset>
		<legend><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.5em" height="1.5em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M18 4H2V2h16zm-.5 9H16v5l3.61 2.16l.75-1.22l-2.86-1.69zm6.5 4c0 3.87-3.13 7-7 7c-3.53 0-6.43-2.61-6.92-6H2v-6H1v-2l1-5h16l1 5v.29c2.89.87 5 3.54 5 6.71M4 16h6v-4H4zm18 1c0-2.76-2.24-5-5-5s-5 2.24-5 5s2.24 5 5 5s5-2.24 5-5"/></svg> <?php i18n('VCardPro/lang_Section_Hours'); ?></legend>
		<p class="vcp-note"><?php i18n('VCardPro/lang_Hours_SplitNote'); ?></p>
		<table class="vcp-hours-table">
			<?php foreach (VCardPro_hours_days() as $day_key => $lang_key):
				$day    = $s['hours'][$day_key] ?? ['closed' => false, 'ranges' => [['open' => '', 'close' => ''], ['open' => '', 'close' => '']]];
				$ranges = $day['ranges'] ?? [['open' => '', 'close' => ''], ['open' => '', 'close' => '']];
			?>
			<tr>
				<td class="vcp-hours-label"><?= htmlspecialchars(strip_tags(i18n_r($lang_key))) ?></td>
				<td><label class="vcp-inline"><input type="checkbox" class="vcp-hours-closed" name="hours[<?= $day_key ?>][closed]" <?= !empty($day['closed']) ? 'checked' : '' ?>> <?php i18n('VCardPro/lang_Closed'); ?></label></td>
				<td class="vcp-hours-ranges" <?= !empty($day['closed']) ? 'style="display:none;"' : '' ?>>
					<?php for ($i = 0; $i < 2; $i++):
						$r = $ranges[$i] ?? ['open' => '', 'close' => ''];
					?>
					<div class="vcp-hours-range">
						<input type="time" name="hours[<?= $day_key ?>][ranges][<?= $i ?>][open]" value="<?= htmlspecialchars($r['open']) ?>" <?= !empty($day['closed']) ? 'disabled' : '' ?>>
						<span>&ndash;</span>
						<input type="time" name="hours[<?= $day_key ?>][ranges][<?= $i ?>][close]" value="<?= htmlspecialchars($r['close']) ?>" <?= !empty($day['closed']) ? 'disabled' : '' ?>>
					</div>
					<?php endfor ?>
				</td>
			</tr>
			<?php endforeach ?>
		</table>
	</fieldset>
</form>

</div><!-- .vcp-admin -->

<!-- Toast notification -->
<div id="vcp-toast" class="vcp-toast" role="status" aria-live="polite"></div>

<!-- Image picker modal -->
<div class="vcp-modal" id="vcp-modal" style="display:none;">
	<div class="vcp-modal-inner">
		<div class="vcp-modal-head">
			<h4><?php i18n('VCardPro/lang_PickImage'); ?></h4>
			<button type="button" class="vcp-modal-close" id="vcp-modal-close">&times;</button>
		</div>

		<div class="vcp-modal-nav">
			<span class="vcp-breadcrumb" id="vcp-breadcrumb"></span>
		</div>

		<div class="vcp-modal-tabs">
			<button type="button" class="vcp-tab active" data-tab="browse"><?php i18n('VCardPro/lang_BrowseUploads'); ?></button>
			<button type="button" class="vcp-tab" data-tab="upload"><?php i18n('VCardPro/lang_UploadNew'); ?></button>
		</div>
		<div id="vcp-tab-browse">
			<input type="text" id="vcp-search" placeholder="<?php echo strip_tags(i18n_r('VCardPro/lang_FilterImages')); ?>">
			<div class="vcp-grid" id="vcp-grid"></div>
		</div>
		<div id="vcp-tab-upload" style="display:none;">
			<div class="vcp-upload-target-info">
				Target folder: <strong id="vcp-upload-target-folder">/</strong>
			</div>
			<input type="file" id="vcp-upload-input" accept="image/jpeg,image/png,image/gif,image/webp">
			<p id="vcp-upload-status"></p>
		</div>
	</div>
</div>

<!-- Autumn-Note Script -->
<script src="<?= VCardPro_PLUGIN_URL ?>vendor/autumnnote/autumnnote.umd.js"></script>

<style>
.vcp-admin{font-family:inherit}
.vcp-admin .vcp-topbar{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem;position:sticky;top:0;background:#fff;padding:.5rem 0;z-index:10}
.vcp-admin .vcp-topbar h3{margin:0;font-family: "Segoe UI",Arial,sans-serif;font-style: normal;font-weight: 600;color:#2764e7}
.vcp-admin hr{margin:0 0 30px;border: 0;height: 1px; background-image: linear-gradient(to right, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.35), rgba(0, 0, 0, 0));}

.vcp-admin .vcp-btn{display:inline-flex;align-items:center;gap:.4rem;background:#f4f6f9;color:#1a1a2e;border:1px solid #d0d5dd;text-decoration:none !important;padding:.55rem 1.1rem;border-radius:6px;font-size:.9rem;font-weight:600;cursor:pointer;line-height:1.2}
.vcp-admin .vcp-btn:hover{background:#e9edf3}
.vcp-admin .vcp-btn-primary{background:#23AD48;border-color:#23AD48;color:#fff}
.vcp-admin .vcp-btn-primary:hover{background:#2dd55b}

.vcp-admin .vcp-form fieldset{border:1px solid #e5e7eb;border-radius:8px;margin-bottom:1rem;padding:1rem 1.25rem;background:#fff;position:relative}
.vcp-admin .vcp-form legend{font-weight:700;padding:0 .4rem;color:#2764e7;font-size:.85rem}
.vcp-admin .vcp-field{display:block;margin-bottom:.85rem}
.vcp-admin .vcp-field span{display:block;font-weight:600;font-size:.875rem;margin-bottom:.3rem}
.vcp-admin .vcp-field input[type=text],
.vcp-admin .vcp-field textarea,
.vcp-admin .vcp-field select{width:100%;max-width:420px;box-sizing:border-box;padding:.5rem .65rem;border:1px solid #d0d5dd;border-radius:5px;font-family:inherit;font-size:.9rem;background:#fff;color:#1a1a2e}
.vcp-admin .vcp-field textarea{resize:vertical}
.vcp-admin .vcp-textarea-tall{height:120px}
.vcp-admin .vcp-field .an-container{max-width:100%}
.vcp-admin .vcp-field .an-container textarea.an-codeview{width:100%;max-width:none;height:auto;min-height:200px;margin:0;padding:12px 14px;border:none;border-radius:0;background:#1e1e2e;color:#cdd6f4;font-family:SFMono-Regular,Consolas,"Liberation Mono",Menlo,monospace;font-size:13px;line-height:1.5;box-sizing:border-box;resize:vertical}
.vcp-admin .vcp-field .an-container span{margin-bottom:0;font-weight:inherit;font-size:inherit}
.vcp-admin .vcp-field small,.vcp-admin small {display:block;color:#6b7280;margin:.7rem 0 ;font-size:.74rem;font-weight:normal;max-width:420px}
.vcp-admin .vcp-field-row{display:flex;gap:1rem;flex-wrap:wrap}
.vcp-admin .vcp-field-row .vcp-field{flex:1;min-width:180px}
.vcp-admin .vcp-inline{display:flex;align-items:center;gap:.4rem;font-weight:600}
.vcp-admin .vcp-color-row{display:flex;align-items:center;gap:.6rem}
.vcp-admin .vcp-color-row input[type=color]{width:44px;height:36px;padding:2px;border:1px solid #d0d5dd;border-radius:5px;cursor:pointer;background:#fff}
.vcp-admin .vcp-color-row input.vcp-color-text-input{width:105px !important;padding:.45rem .6rem;border:1px solid #d0d5dd;border-radius:5px;font-family:monospace;font-size:.875rem;text-transform:lowercase;background:#fff;color:#1a1a2e}
.vcp-admin .vcp-carousel-toggle{margin:.85rem 0 1.5rem}
.vcp-admin .vcp-note{color:#6b7280;font-size:.8125rem;margin:.75rem 0}
.vcp-admin .vcp-picker{display:flex;align-items:center;gap:.85rem;margin-bottom:1rem}
.vcp-admin .vcp-picker-actions{display:flex;flex-direction:column;gap:.4rem}
.vcp-admin .vcp-preview{width:72px;height:72px;object-fit:cover;border-radius:6px;border:1px solid #e5e7eb;background:#f4f6f9}
.vcp-admin .vcp-preview-round{border-radius:50%}
.vcp-admin .vcp-actions{margin-top:1rem;display:flex;gap:.6rem;align-items:center}

/* Sortable Sections Dragging Bar */
.vcp-sortable-sections-hint{background:#f8fafc;border-left:4px solid #2764e7;padding:.75rem 1rem;margin:1.5rem 0 1rem;border-radius:0 6px 6px 0}
.vcp-sortable-sections-hint strong{color:#1a1a2e;font-size:.9rem}
.vcp-sortable-sections-hint p{margin:.25rem 0 0;font-size:.8rem;color:#6b7280}
.vcp-sortable-section{transition:box-shadow .2s,border-color .2s;cursor:default}
.vcp-sortable-section.vcp-section-dragging{opacity:.4;border:2px dashed #2764e7}
.vcp-section-drag-bar{display:flex;align-items:center;justify-content:space-between;background:#f4f6f9;padding:.4rem .75rem;border-radius:6px;margin-bottom:.85rem;border:1px solid #e2e8f0}
.vcp-section-drag-bar .vcp-drag-handle{font-size:1.1rem;color:#64748b;cursor:grab}
.vcp-section-tag{font-size:.8rem;font-weight:700;color:#334155;text-transform:uppercase;letter-spacing:.03em}

.vcp-toast{position:fixed;bottom:1.5rem;right:1.5rem;min-width:220px;max-width:360px;padding:.85rem 1.1rem;border-radius:8px;font-size:.9rem;font-weight:600;box-shadow:0 6px 24px rgba(0,0,0,.18);z-index:99999;opacity:0;transform:translateY(8px);pointer-events:none;transition:opacity .2s,transform .2s}
.vcp-toast.vcp-toast-show{opacity:1;transform:translateY(0)}
.vcp-toast.vcp-toast-ok{background:#23AD48;color:#fff}
.vcp-toast.vcp-toast-err{background:#b91c1c;color:#fff}

.vcp-modal{position:fixed;inset:0;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;z-index:99998}
.vcp-modal-inner{background:#fff;border-radius:10px;width:min(640px,92vw);max-height:80vh;display:flex;flex-direction:column;overflow:hidden}
.vcp-modal-head{display:flex;justify-content:space-between;align-items:center;padding:.85rem 1.1rem;border-bottom:1px solid #eef0f3}
.vcp-modal-head h4{margin:0}
.vcp-modal-close{background:none;border:none;font-size:1.4rem;cursor:pointer;line-height:1;color:#6b7280}
.vcp-modal-nav{padding:.5rem 1.1rem 0;font-size:.85rem;color:#4b5563;white-space:nowrap;overflow-x:auto}
.vcp-breadcrumb a{color:#2764e7;text-decoration:none;cursor:pointer}
.vcp-breadcrumb a:hover{text-decoration:underline}
.vcp-breadcrumb span.sep{margin:0 .35rem;color:#9ca3af}
.vcp-upload-target-info{margin-bottom:.75rem;font-size:.85rem;color:#4b5563}

.vcp-modal-tabs{display:flex;gap:.4rem;padding:.6rem 1.1rem 0}
.vcp-tab{background:#f4f6f9;border:none;border-radius:6px 6px 0 0;padding:.45rem .9rem;cursor:pointer;font-size:.875rem}
.vcp-tab.active{background:#2764e7;color:#fff}
#vcp-tab-browse,#vcp-tab-upload{padding:.85rem 1.1rem 1.1rem;overflow-y:auto}
#vcp-search{width:100%;box-sizing:border-box;padding:.45rem .65rem;border:1px solid #d0d5dd;border-radius:5px;margin-bottom:.75rem}
.vcp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:.5rem}
.vcp-grid-img{cursor:pointer;border:1px solid #eef0f3;border-radius:6px;overflow:hidden;aspect-ratio:1/1}
.vcp-grid-img img{width:100%;height:100%;object-fit:cover;display:block}

.vcp-grid-folder{cursor:pointer;border:1px dashed #cbd5e1;border-radius:6px;aspect-ratio:1/1;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#f8fafc;padding:.4rem;text-align:center;box-sizing:border-box}
.vcp-grid-folder:hover{background:#e2e8f0;border-color:#94a3b8}
.vcp-grid-folder svg{width:32px;height:32px;fill:#f59e0b;margin-bottom:.25rem;flex-shrink:0}
.vcp-grid-folder-name{font-size:.75rem;word-break:break-word;line-height:1.2;color:#334155;font-weight:500;max-height:2.4em;overflow:hidden}

.vcp-admin .vcp-card-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.85rem;margin-bottom:.85rem}
.vcp-admin .vcp-gallery-grid{grid-template-columns:repeat(auto-fill,minmax(170px,1fr))}
.vcp-admin .vcp-card-item{border:1px solid #eef0f3;border-radius:8px;padding:.75rem;background:#fafbfc;cursor:grab}
.vcp-admin .vcp-card-item.vcp-dragging{opacity:.4}
.vcp-admin .vcp-card-item-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:.5rem}
.vcp-admin .vcp-drag-handle{color:#9ca3af;font-size:.9rem;cursor:grab;user-select:none}
.vcp-admin .vcp-card-item-controls{display:flex;gap:.25rem}
.vcp-admin .vcp-card-item-controls button{background:#f4f6f9;border:1px solid #e5e7eb;border-radius:5px;width:24px;height:24px;cursor:pointer;font-size:.8rem;line-height:1;color:#4b5563}
.vcp-admin .vcp-card-item-controls button:hover{background:#e5e7eb}
.vcp-admin .vcp-card-item .vcp-picker{flex-direction:column;align-items:stretch;gap:.4rem;margin-bottom:.5rem}
.vcp-admin .vcp-preview-wide{width:100%;height:110px;border-radius:6px}
.vcp-admin .vcp-card-item input[type=text],.vcp-admin .vcp-card-item textarea{width:100%;box-sizing:border-box;padding:.45rem .6rem;border:1px solid #d0d5dd;border-radius:5px;margin-bottom:.4rem;font-size:.875rem;font-family:inherit}
.vcp-admin .vcp-card-item textarea{margin-bottom:0}
.vcp-admin .vcp-remove-row{color:#b91c1c!important}

@media (max-width: 640px){
	.vcp-admin .vcp-card-grid{grid-template-columns:1fr}
}

.vcp-admin .vcp-hours-table{width:auto;border-collapse:collapse}
.vcp-admin .vcp-hours-table td{padding:.5rem .5rem .5rem 0;vertical-align:middle;border-bottom:1px solid #f1f3f5}
.vcp-admin .vcp-hours-label{font-weight:600;width:90px}
.vcp-admin .vcp-hours-ranges{display:flex;flex-wrap:wrap;gap:1rem}
.vcp-admin .vcp-hours-range{display:flex;align-items:center;gap:.4rem}
.vcp-admin .vcp-hours-range span{color:#9ca3af}
.vcp-admin .vcp-hours-table input[type=time]{padding:.35rem .5rem;border:1px solid #d0d5dd;border-radius:5px;font-family:inherit}
.vcp-admin .vcp-hours-table input[type=time]:disabled{background:#f4f6f9;color:#9ca3af}
</style>

<script>
(function(){
	var ajaxUrl   = 'load.php?id=<?= VCardPro_SLUG ?>';
	var form      = document.getElementById('vcp-form');
	var toast     = document.getElementById('vcp-toast');
	var headerSel = document.getElementById('vcp-header-type');
	var nonce     = document.querySelector('.vcp-admin').dataset.nonce;
	var toastTimer = null;

	function showMsg(text, ok) {
		toast.textContent = text;
		toast.className = 'vcp-toast vcp-toast-show ' + (ok ? 'vcp-toast-ok' : 'vcp-toast-err');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function(){ toast.classList.remove('vcp-toast-show'); }, 4000);
	}

	function toggleHeaderOpts() {
		var val = headerSel.value;
		document.querySelectorAll('.vcp-header-opt').forEach(function(el){
			el.style.display = (el.dataset.showFor === val) ? '' : 'none';
		});
	}
	if (headerSel) {
		headerSel.addEventListener('change', toggleHeaderOpts);
		toggleHeaderOpts();
	}

	var colorPicker = document.getElementById('vcp-theme-color-picker');
	var colorText   = document.getElementById('vcp-theme-color-text');

	if (colorPicker && colorText) {
		colorPicker.addEventListener('input', function() {
			colorText.value = colorPicker.value;
		});

		colorText.addEventListener('input', function() {
			var val = colorText.value.trim();
			if (val && val[0] !== '#') val = '#' + val;
			if (/^#[0-9A-Fa-f]{6}$/.test(val)) colorPicker.value = val;
		});

		colorText.addEventListener('blur', function() {
			var val = colorText.value.trim();
			if (val && val[0] !== '#') val = '#' + val;
			if (/^#([0-9A-Fa-f])([0-9A-Fa-f])([0-9A-Fa-f])$/.test(val)) {
				val = '#' + val[1] + val[1] + val[2] + val[2] + val[3] + val[3];
			}
			if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
				colorText.value = val.toLowerCase();
				colorPicker.value = val;
			}
		});
	}

	// ── Repeatable Services / Products rows ───────────────────────────────────
	var uploadBaseUrl   = <?= json_encode(VCardPro_UPLOAD_URL) ?>;
	var initialServices = <?= json_encode(vcp_add_thumbs($s['services'], 'image')) ?>;
	var initialProducts = <?= json_encode(vcp_add_thumbs($s['products'], 'image')) ?>;

	function escapeAttr(str) {
		return String(str || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;');
	}
	function escapeHtml(str) {
		return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
	}
	function encodePath(path) {
		return String(path || '').split('/').map(function(seg){ return encodeURIComponent(seg); }).join('/');
	}

	function makeRepeatRow(data) {
		data = data || {image: '', title: '', description: ''};
		var row = document.createElement('div');
		row.className = 'vcp-card-item';
		row.draggable = true;
		var imgUrl = data.thumb || (data.image ? (uploadBaseUrl + encodePath(data.image)) : '');
		row.innerHTML =
			'<div class="vcp-card-item-head">' +
				'<span class="vcp-drag-handle" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_DragToReorder'))) ?> + '">&#10021;</span>' +
				'<span class="vcp-card-item-controls">' +
					'<button type="button" class="vcp-move-up" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_MoveUp'))) ?> + '">&uarr;</button>' +
					'<button type="button" class="vcp-move-down" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_MoveDown'))) ?> + '">&darr;</button>' +
					'<button type="button" class="vcp-remove-row" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_RemoveRow'))) ?> + '">&times;</button>' +
				'</span>' +
			'</div>' +
			'<div class="vcp-picker" data-target="repeat">' +
				'<img class="vcp-preview vcp-preview-wide" src="' + escapeAttr(imgUrl) + '" style="' + (data.image ? '' : 'display:none;') + '">' +
				'<input type="hidden" class="vcp-repeat-image" value="' + escapeAttr(data.image) + '">' +
				'<button type="button" class="vcp-btn vcp-btn-sm vcp-choose-btn">' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_ChooseImage'))) ?> + '</button>' +
			'</div>' +
			'<input type="text" class="vcp-repeat-title" placeholder="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_RepeatTitle'))) ?> + '" value="' + escapeAttr(data.title) + '">' +
			'<textarea class="vcp-repeat-desc vcp-textarea-tall" placeholder="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_RepeatDescription'))) ?> + '" rows="2">' + escapeHtml(data.description) + '</textarea>';
		return row;
	}

	function hydrateRepeatList(containerId, items) {
		var container = document.getElementById(containerId);
		if (!container) return;
		(items || []).forEach(function(item){ container.appendChild(makeRepeatRow(item)); });
	}
	hydrateRepeatList('vcp-services-rows', initialServices);
	hydrateRepeatList('vcp-products-rows', initialProducts);

	// ── Gallery rows ─────────────────────────────────────────────────────────
	var initialGallery = <?= json_encode(vcp_add_thumbs($s['gallery'], 'image')) ?>;

	function makeGalleryRow(data) {
		data = data || {image: '', caption: ''};
		var row = document.createElement('div');
		row.className = 'vcp-card-item vcp-gallery-card';
		row.draggable = true;
		var imgUrl = data.thumb || (data.image ? (uploadBaseUrl + encodePath(data.image)) : '');
		row.innerHTML =
			'<div class="vcp-card-item-head">' +
				'<span class="vcp-drag-handle" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_DragToReorder'))) ?> + '">&#10021;</span>' +
				'<span class="vcp-card-item-controls">' +
					'<button type="button" class="vcp-move-up" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_MoveUp'))) ?> + '">&uarr;</button>' +
					'<button type="button" class="vcp-move-down" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_MoveDown'))) ?> + '">&darr;</button>' +
					'<button type="button" class="vcp-remove-row" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_RemoveRow'))) ?> + '">&times;</button>' +
				'</span>' +
			'</div>' +
			'<div class="vcp-picker" data-target="repeat">' +
				'<img class="vcp-preview vcp-preview-wide" src="' + escapeAttr(imgUrl) + '" style="' + (data.image ? '' : 'display:none;') + '">' +
				'<input type="hidden" class="vcp-repeat-image" value="' + escapeAttr(data.image) + '">' +
				'<button type="button" class="vcp-btn vcp-btn-sm vcp-choose-btn">' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_ChooseImage'))) ?> + '</button>' +
			'</div>' +
			'<input type="text" class="vcp-gallery-caption" placeholder="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_Caption'))) ?> + '" value="' + escapeAttr(data.caption) + '">';
		return row;
	}
	(initialGallery || []).forEach(function(item){
		var c = document.getElementById('vcp-gallery-rows');
		if (c) c.appendChild(makeGalleryRow(item));
	});
	var addGalleryBtn = document.getElementById('vcp-add-gallery-image');
	if (addGalleryBtn) addGalleryBtn.addEventListener('click', function(){
		document.getElementById('vcp-gallery-rows').appendChild(makeGalleryRow());
	});

	function serializeGalleryList(containerId) {
		var rows = document.querySelectorAll('#' + containerId + ' .vcp-card-item');
		var out = [];
		rows.forEach(function(row){
			out.push({
				image:   row.querySelector('.vcp-repeat-image').value,
				caption: row.querySelector('.vcp-gallery-caption').value
			});
		});
		return out;
	}

	// ── Custom Links rows ─────────────────────────────────────────────────────
	var initialLinks = <?= json_encode(vcp_add_thumbs($s['custom_links'], 'icon')) ?>;

	function makeLinkRow(data) {
		data = data || {label: '', url: '', icon: ''};
		var row = document.createElement('div');
		row.className = 'vcp-card-item';
		row.draggable = true;
		var imgUrl = data.thumb || (data.icon ? (uploadBaseUrl + encodePath(data.icon)) : '');
		row.innerHTML =
			'<div class="vcp-card-item-head">' +
				'<span class="vcp-drag-handle" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_DragToReorder'))) ?> + '">&#10021;</span>' +
				'<span class="vcp-card-item-controls">' +
					'<button type="button" class="vcp-move-up" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_MoveUp'))) ?> + '">&uarr;</button>' +
					'<button type="button" class="vcp-move-down" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_MoveDown'))) ?> + '">&darr;</button>' +
					'<button type="button" class="vcp-remove-row" title="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_RemoveRow'))) ?> + '">&times;</button>' +
				'</span>' +
			'</div>' +
			'<div class="vcp-picker" data-target="repeat">' +
				'<img class="vcp-preview" src="' + escapeAttr(imgUrl) + '" style="' + (data.icon ? '' : 'display:none;') + '">' +
				'<input type="hidden" class="vcp-link-icon" value="' + escapeAttr(data.icon) + '">' +
				'<button type="button" class="vcp-btn vcp-btn-sm vcp-choose-btn">' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_ChooseIconOptional'))) ?> + '</button>' +
			'</div>' +
			'<input type="text" class="vcp-link-label" placeholder="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_LinkLabel'))) ?> + '" value="' + escapeAttr(data.label) + '">' +
			'<input type="text" class="vcp-link-url" placeholder="' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_LinkUrl'))) ?> + '" value="' + escapeAttr(data.url) + '">';
		return row;
	}
	(initialLinks || []).forEach(function(item){
		var c = document.getElementById('vcp-links-rows');
		if (c) c.appendChild(makeLinkRow(item));
	});
	var addLinkBtn = document.getElementById('vcp-add-link');
	if (addLinkBtn) addLinkBtn.addEventListener('click', function(){
		document.getElementById('vcp-links-rows').appendChild(makeLinkRow());
	});

	function serializeLinksList(containerId) {
		var rows = document.querySelectorAll('#' + containerId + ' .vcp-card-item');
		var out = [];
		rows.forEach(function(row){
			out.push({
				icon:  row.querySelector('.vcp-link-icon').value,
				label: row.querySelector('.vcp-link-label').value,
				url:   row.querySelector('.vcp-link-url').value
			});
		});
		return out;
	}

	var addServiceBtn = document.getElementById('vcp-add-service');
	var addProductBtn = document.getElementById('vcp-add-product');
	if (addServiceBtn) addServiceBtn.addEventListener('click', function(){
		document.getElementById('vcp-services-rows').appendChild(makeRepeatRow());
	});
	if (addProductBtn) addProductBtn.addEventListener('click', function(){
		document.getElementById('vcp-products-rows').appendChild(makeRepeatRow());
	});

	// Item controls within cards
	document.addEventListener('click', function(e){
		var row = e.target.closest('.vcp-card-item');
		if (!row) return;
		if (e.target.closest('.vcp-remove-row')) {
			row.remove();
		} else if (e.target.closest('.vcp-move-up')) {
			var prev = row.previousElementSibling;
			if (prev) row.parentNode.insertBefore(row, prev);
		} else if (e.target.closest('.vcp-move-down')) {
			var next = row.nextElementSibling;
			if (next) row.parentNode.insertBefore(next, row);
		}
	});

	// Drag-and-drop reordering for items inside repeaters
	var draggedCard = null;
	document.addEventListener('dragstart', function(e){
		var card = e.target.closest('.vcp-card-item');
		if (!card) return;
		draggedCard = card;
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', ''); } catch (err) {}
		setTimeout(function(){ card.classList.add('vcp-dragging'); }, 0);
	});
	document.addEventListener('dragend', function(){
		if (draggedCard) draggedCard.classList.remove('vcp-dragging');
		draggedCard = null;
	});
	document.addEventListener('dragover', function(e){
		if (!draggedCard) return;
		var card = e.target.closest('.vcp-card-item');
		if (!card || card === draggedCard) return;
		if (card.parentNode !== draggedCard.parentNode) return;
		e.preventDefault();
		var rect = card.getBoundingClientRect();
		var before = (e.clientY - rect.top) < (rect.height / 2);
		card.parentNode.insertBefore(draggedCard, before ? card : card.nextSibling);
	});

	function serializeRepeatList(containerId) {
		var rows = document.querySelectorAll('#' + containerId + ' .vcp-card-item');
		var out = [];
		rows.forEach(function(row){
			out.push({
				image:       row.querySelector('.vcp-repeat-image').value,
				title:       row.querySelector('.vcp-repeat-title').value,
				description: row.querySelector('.vcp-repeat-desc').value
			});
		});
		return out;
	}

	// ── Sortable Sections Logic ───────────────────────────────────────────────
	var sectionsContainer = document.getElementById('vcp-sections-container');
	var draggedSection = null;

	function updateSectionOrderInput() {
		var secs = document.querySelectorAll('#vcp-sections-container .vcp-sortable-section');
		var order = [];
		secs.forEach(function(sec){
			if (sec.dataset.sectionName) order.push(sec.dataset.sectionName);
		});
		document.getElementById('vcp-section-order-input').value = JSON.stringify(order);
	}

	if (sectionsContainer) {
		sectionsContainer.addEventListener('click', function(e){
			var sec = e.target.closest('.vcp-sortable-section');
			if (!sec) return;

			if (e.target.closest('.vcp-sec-move-up')) {
				var prev = sec.previousElementSibling;
				if (prev && prev.classList.contains('vcp-sortable-section')) {
					sectionsContainer.insertBefore(sec, prev);
					updateSectionOrderInput();
				}
			} else if (e.target.closest('.vcp-sec-move-down')) {
				var next = sec.nextElementSibling;
				if (next && next.classList.contains('vcp-sortable-section')) {
					sectionsContainer.insertBefore(next, sec);
					updateSectionOrderInput();
				}
			}
		});

		sectionsContainer.addEventListener('mousedown', function(e){
			var sec = e.target.closest('.vcp-sortable-section');
			if (!sec) return;
			sec.draggable = !!e.target.closest('.vcp-section-drag-bar') && !e.target.closest('button');
		});

		sectionsContainer.addEventListener('dragstart', function(e){
			var sec = e.target.closest('.vcp-sortable-section');
			if (!sec || e.target.closest('.vcp-card-item') || e.target.closest('.an-container') || e.target.closest('.autumn-note')) return;
			draggedSection = sec;
			e.dataTransfer.effectAllowed = 'move';
			try { e.dataTransfer.setData('text/plain', ''); } catch (err) {}
			setTimeout(function(){ sec.classList.add('vcp-section-dragging'); }, 0);
		});

		sectionsContainer.addEventListener('dragend', function(){
			if (draggedSection) { draggedSection.classList.remove('vcp-section-dragging'); draggedSection.draggable = false; }
			draggedSection = null;
			updateSectionOrderInput();
		});

		sectionsContainer.addEventListener('dragover', function(e){
			if (!draggedSection) return;
			var sec = e.target.closest('.vcp-sortable-section');
			if (!sec || sec === draggedSection) return;
			e.preventDefault();
			var rect = sec.getBoundingClientRect();
			var before = (e.clientY - rect.top) < (rect.height / 2);
			sectionsContainer.insertBefore(draggedSection, before ? sec : sec.nextSibling);
		});
	}

	// ── Business Hours ────────────────────────────────────────────────────────
	document.addEventListener('change', function(e){
		if (!e.target.classList.contains('vcp-hours-closed')) return;
		var tr = e.target.closest('tr');
		if (!tr) return;
		var rangesCell = tr.querySelector('.vcp-hours-ranges');
		tr.querySelectorAll('input[type=time]').forEach(function(input){
			input.disabled = e.target.checked;
		});
		if (rangesCell) rangesCell.style.display = e.target.checked ? 'none' : '';
	});

	// ── Autumn-Note Rich Text Editor Initialization ───────────────────────────
	var autumnEditors = [];
	function createAutumnEditor(el, opts) {
		var AN = window.AutumnNote;
		if (AN && typeof AN.create === 'function') return AN.create(el, opts);
		if (typeof AN === 'function') return new AN(el, opts);
		if (AN && typeof AN.default === 'function') return new AN.default(el, opts);
		if (AN && AN.default && typeof AN.default.create === 'function') return AN.default.create(el, opts);
		return null;
	}
	// Custom toolbar.
	function buildAutumnToolbar() {
		var B = (window.AutumnNote && window.AutumnNote.buttons) || {};
		var layout = [
			['undoBtn', 'redoBtn'],
			['boldBtn', 'italicBtn', 'underlineBtn', 'strikeBtn'],
			['foreColorBtn', 'backColorBtn'],
			['alignLeftBtn', 'alignCenterBtn', 'alignRightBtn', 'alignJustifyBtn'],
			['ulBtn', 'olBtn', 'checklistBtn', 'indentBtn', 'outdentBtn'],
			['hrBtn', 'linkBtn'],
			['codeviewBtn'],
		];
		return layout.map(function(group){
			return group.map(function(name){
				if (!B[name]) console.warn('VCardPro: AutumnNote button not found: ' + name);
				return B[name];
			}).filter(Boolean);
		}).filter(function(group){ return group.length; });
	}

	function initAutumnNote() {
		if (typeof window.AutumnNote === 'undefined') {
			console.error('VCardPro: AutumnNote script not loaded (check vendor/autumnnote/autumnnote.umd.js).');
			return;
		}
		var toolbar = buildAutumnToolbar();
		['#vcp-desc-editor', '#vcp-additional-editor'].forEach(function(sel){
			var el = document.querySelector(sel);
			if (!el) return;
			try {
				var ed = createAutumnEditor(el, {
					placeholder: el.getAttribute('placeholder') || '',
					height: 220,
					toolbar: toolbar
				});
				if (ed) autumnEditors.push({el: el, instance: ed});
			} catch (err) {
				console.error('VCardPro: AutumnNote init failed for ' + sel, err);
			}
		});
	}
	// Remove HTML comments
	function stripHtmlComments(html) {
		return String(html).replace(/<!--[\s\S]*?-->/g, '');
	}
	function removeCommentNodes(root) {
		var walker = document.createTreeWalker(root, NodeFilter.SHOW_COMMENT, null);
		var nodes = [];
		while (walker.nextNode()) nodes.push(walker.currentNode);
		nodes.forEach(function(n){ n.parentNode.removeChild(n); });
	}
	document.addEventListener('paste', function(e){
		var area = e.target && e.target.closest ? e.target.closest('.an-container [contenteditable]') : null;
		if (!area) return;
		[0, 60].forEach(function(delay){
			setTimeout(function(){ removeCommentNodes(area); }, delay);
		});
	}, true);

	// Ask the browser to create <p> (not <div>) when Enter is pressed.
	document.addEventListener('focusin', function(e){
		if (e.target && e.target.closest && e.target.closest('.an-container [contenteditable]')) {
			try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (err) {}
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAutumnNote);
	} else {
		initAutumnNote();
	}

	// ── Save Form Submission ──────────────────────────────────────────────────
	form.addEventListener('submit', function(e){
		e.preventDefault();

		// Sync AutumnNote content back to textareas prior to FormData construction
		autumnEditors.forEach(function(item){
			var inst = item.instance;
			if (!inst) return;
			if (typeof inst.getHTML === 'function') {
				item.el.value = stripHtmlComments(inst.getHTML());
			} else if (typeof inst.sync === 'function') {
				inst.sync();
			} else if (typeof inst.getContent === 'function') {
				item.el.value = stripHtmlComments(inst.getContent());
			}
		});

		updateSectionOrderInput();

		document.getElementById('vcp-services-json').value = JSON.stringify(serializeRepeatList('vcp-services-rows'));
		document.getElementById('vcp-products-json').value = JSON.stringify(serializeRepeatList('vcp-products-rows'));
		document.getElementById('vcp-gallery-json').value = JSON.stringify(serializeGalleryList('vcp-gallery-rows'));
		document.getElementById('vcp-links-json').value = JSON.stringify(serializeLinksList('vcp-links-rows'));

		var fd = new FormData(form);
		fd.append('vc_action', 'save_card');
		fd.append('vcp_nonce', nonce);
		if (!form.elements.enabled.checked) fd.delete('enabled'); else fd.set('enabled', '1');
		if (!form.elements.show_map.checked) fd.delete('show_map'); else fd.set('show_map', '1');
		if (!form.elements.services_carousel.checked) fd.delete('services_carousel'); else fd.set('services_carousel', '1');
		if (!form.elements.products_carousel.checked) fd.delete('products_carousel'); else fd.set('products_carousel', '1');
		if (!form.elements.gallery_carousel.checked) fd.delete('gallery_carousel'); else fd.set('gallery_carousel', '1');

		fetch(ajaxUrl, {method: 'POST', body: fd})
			.then(function(r){ return r.json(); })
			.then(function(res){
				if (res.ok) {
					showMsg(<?= json_encode(strip_tags(i18n_r('VCardPro/lang_Saved'))) ?>, true);
					form.elements.id.value = res.id;
					if (!<?= json_encode((bool)$card_id) ?>) {
						window.location = '?id=<?= VCardPro_SLUG ?>&vc_view=edit&vc_id=' + res.id;
					}
				} else {
					showMsg(res.msg || <?= json_encode(strip_tags(i18n_r('VCardPro/lang_SaveFailed'))) ?>, false);
				}
			})
			.catch(function(){ showMsg(<?= json_encode(strip_tags(i18n_r('VCardPro/lang_SaveFailed'))) ?>, false); });
	});

	// ── Image picker (Folder & Path Aware) ───────────────────────────────────
	var modal        = document.getElementById('vcp-modal');
	var closeBtn     = document.getElementById('vcp-modal-close');
	var grid         = document.getElementById('vcp-grid');
	var search       = document.getElementById('vcp-search');
	var uploadIn     = document.getElementById('vcp-upload-input');
	var uploadSt     = document.getElementById('vcp-upload-status');
	var breadcrumb   = document.getElementById('vcp-breadcrumb');
	var targetPathEl = document.getElementById('vcp-upload-target-folder');

	var images        = [];
	var folders       = [];
	var currentFolder = '';
	var currentPicker = null;

	document.addEventListener('click', function(e){
		var btn = e.target.closest('.vcp-choose-btn');
		if (!btn) return;
		currentPicker = btn.closest('.vcp-picker');
		document.querySelectorAll('.vcp-tab').forEach(function(t, i){ t.classList.toggle('active', i === 0); });
		document.getElementById('vcp-tab-browse').style.display = '';
		document.getElementById('vcp-tab-upload').style.display = 'none';
		modal.style.display = 'flex';
		loadFolder(currentFolder);
	});

	if (closeBtn) closeBtn.addEventListener('click', function(){ modal.style.display = 'none'; });
	if (modal) modal.addEventListener('click', function(e){ if (e.target === modal) modal.style.display = 'none'; });

	document.addEventListener('click', function(e){
		var btn = e.target.closest('.vcp-remove-picker');
		if (!btn) return;
		var picker = btn.closest('.vcp-picker');
		if (!picker) return;
		var input = picker.querySelector('input[type=hidden]');
		var preview = picker.querySelector('.vcp-preview');
		if (input) input.value = '';
		if (preview) { preview.style.display = 'none'; preview.src = ''; }
		btn.style.display = 'none';
	});

	document.querySelectorAll('.vcp-tab').forEach(function(btn){
		btn.addEventListener('click', function(){
			document.querySelectorAll('.vcp-tab').forEach(function(b){ b.classList.remove('active'); });
			btn.classList.add('active');
			var tab = btn.dataset.tab;
			document.getElementById('vcp-tab-browse').style.display = tab === 'browse' ? '' : 'none';
			document.getElementById('vcp-tab-upload').style.display = tab === 'upload' ? '' : 'none';
		});
	});

	function updateBreadcrumb() {
		if (targetPathEl) {
			targetPathEl.textContent = '/' + (currentFolder ? currentFolder + '/' : '');
		}
		var parts = currentFolder ? currentFolder.split('/') : [];
		var html = '<a data-path="">Home</a>';
		var accumulated = '';

		parts.forEach(function(p){
			accumulated += (accumulated ? '/' : '') + p;
			html += '<span class="sep">/</span><a data-path="' + escapeAttr(accumulated) + '">' + escapeHtml(p) + '</a>';
		});
		breadcrumb.innerHTML = html;
	}

	breadcrumb.addEventListener('click', function(e){
		var link = e.target.closest('a');
		if (!link) return;
		loadFolder(link.dataset.path || '');
	});

	function loadFolder(folderPath) {
		currentFolder = folderPath || '';
		updateBreadcrumb();
		grid.innerHTML = '<p>' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_Loading'))) ?> + '</p>';

		fetch(ajaxUrl + '&vc_action=list_uploads&vcp_nonce=' + encodeURIComponent(nonce) + '&folder=' + encodeURIComponent(currentFolder))
			.then(function(r){ return r.json(); })
			.then(function(res){
				folders = res.folders || [];
				images  = res.images  || [];
				renderGrid();
			})
			.catch(function(){
				grid.innerHTML = '<p>' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_SaveFailed'))) ?> + '</p>';
			});
	}

	function renderGrid() {
		var filter = (search.value || '').toLowerCase().trim();
		var out = '';

		if (currentFolder && !filter) {
			var upParts = currentFolder.split('/');
			upParts.pop();
			var upPath = upParts.join('/');
			out += '<div class="vcp-grid-folder" data-folder="' + escapeAttr(upPath) + '">'
				+ '<svg viewBox="0 0 24 24"><path d="M19 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H19z"/></svg>'
				+ '<span class="vcp-grid-folder-name"></span></div>';
		}

		folders.forEach(function(f){
			var folderName = typeof f === 'object' ? f.name : f;
			var folderPath = typeof f === 'object' ? f.path : (currentFolder ? currentFolder + '/' + folderName : folderName);
			if (filter && folderName.toLowerCase().indexOf(filter) === -1) return;

			out += '<div class="vcp-grid-folder" data-folder="' + escapeAttr(folderPath) + '">'
				+ '<svg viewBox="0 0 24 24"><path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8z"/></svg>'
				+ '<span class="vcp-grid-folder-name">' + escapeHtml(folderName) + '</span></div>';
		});

		var filteredImgs = filter ? images.filter(function(img){ return img.filename.toLowerCase().indexOf(filter) !== -1; }) : images;
		filteredImgs.forEach(function(img){
			out += '<div class="vcp-grid-img" data-filename="' + escapeAttr(img.filename) + '" title="' + escapeAttr(img.filename) + '">'
				+ '<img src="' + (img.thumb || img.url) + '" loading="lazy">'
				+ '</div>';
		});

		if (!out) {
			grid.innerHTML = '<p>' + <?= json_encode(strip_tags(i18n_r('VCardPro/lang_NoImages'))) ?> + '</p>';
			return;
		}
		grid.innerHTML = out;
	}

	if (search) search.addEventListener('input', function(){ renderGrid(); });

	if (grid) grid.addEventListener('click', function(e){
		var folderEl = e.target.closest('.vcp-grid-folder');
		if (folderEl) {
			loadFolder(folderEl.dataset.folder);
			return;
		}

		var imgEl = e.target.closest('.vcp-grid-img');
		if (!imgEl || !currentPicker) return;
		applyImage(imgEl.dataset.filename, imgEl.querySelector('img').src);
	});

	function applyImage(filename, url) {
		if (!currentPicker) return;
		currentPicker.querySelector('input[type=hidden]').value = filename;
		var img = currentPicker.querySelector('.vcp-preview');
		img.src = url;
		img.style.display = '';
		var removeBtn = currentPicker.querySelector('.vcp-remove-picker');
		if (removeBtn) removeBtn.style.display = '';
		modal.style.display = 'none';
	}

	if (uploadIn) uploadIn.addEventListener('change', function(){
		var file = uploadIn.files && uploadIn.files[0];
		if (!file || !currentPicker) return;

		var fd = new FormData();
		fd.append('vc_action', 'upload_image');
		fd.append('image', file);
		fd.append('folder', currentFolder);
		fd.append('vcp_nonce', nonce);

		uploadSt.textContent = <?= json_encode(strip_tags(i18n_r('VCardPro/lang_Uploading'))) ?>;
		fetch(ajaxUrl, {method: 'POST', body: fd})
			.then(function(r){ return r.json(); })
			.then(function(res){
				uploadSt.textContent = '';
				uploadIn.value = '';
				if (res.ok) {
					loadFolder(currentFolder);
					applyImage(res.image.filename, res.image.thumb || res.image.url);
				} else {
					uploadSt.textContent = res.msg || <?= json_encode(strip_tags(i18n_r('VCardPro/lang_SaveFailed'))) ?>;
				}
			})
			.catch(function(){
				uploadSt.textContent = <?= json_encode(strip_tags(i18n_r('VCardPro/lang_SaveFailed'))) ?>;
			});
	});
})();
</script>
<!--- contact preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Kontakt</div>
			<span class="acf-preview__slug">acf/contact</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_contact_1['header'] ?? null,
			'html' => $g_contact_1['txt'] ?? null,
			'lines' => [$g_contact_1['phone'] ?? null, $g_contact_1['mail'] ?? null],
			'image' => $g_contact_1['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_contact_2['header'] ?? null,
			'lines' => [$g_contact_2['address'] ?? null, $g_contact_2['phone'] ?? null, $g_contact_2['mail'] ?? null, $g_contact_2['data'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_contact_3['header'] ?? null,
			'text' => $g_contact_3['txt'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

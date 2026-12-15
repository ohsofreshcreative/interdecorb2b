<!--- order preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Zamów online</div>
			<span class="acf-preview__slug">acf/order</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'eyebrow' => $g_order['subtitle'] ?? null,
			'header' => $g_order['header'] ?? null,
			'buttons' => [$g_order['button'] ?? null],
			'image' => $g_order['icon'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => [$g_order['image'] ?? null],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
	</div>
</div>

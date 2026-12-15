<!--- offer preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Oferta</div>
			<span class="acf-preview__slug">acf/offer</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_offer['header'] ?? null,
			'html' => $g_offer['txt'] ?? null,
			'image' => $g_offer['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => [$g_offer['image2'] ?? null],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
		@include('partials.block-preview-items', [
			'previewItems' => array_map(fn ($item) => ['title' => get_the_title($item)], $offer ?? []),
			'previewLabel' => 'Oferta',
		])
	</div>
</div>

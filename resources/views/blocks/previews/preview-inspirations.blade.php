<!--- inspirations preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Inspiracje</div>
			<span class="acf-preview__slug">acf/inspirations</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_inspirations['title'] ?? null,
			'html' => $g_inspirations['txt'] ?? null,
			'buttons' => [$g_inspirations['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => [$g_photos['image1'] ?? null, $g_photos['image2'] ?? null, $g_photos['image3'] ?? null, $g_photos['image4'] ?? null],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
	</div>
</div>

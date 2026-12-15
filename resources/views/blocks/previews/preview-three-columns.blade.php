<!--- three-columns preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Trzy kolumny</div>
			<span class="acf-preview__slug">acf/three-columns</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $threecols['header'] ?? null,
			'text' => $threecols['text'] ?? null,
			'lines' => [$threecols['text2'] ?? null],
			'buttons' => [$threecols['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => [$threecols['image1'] ?? null, $threecols['image2'] ?? null, $threecols['image3'] ?? null],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
	</div>
</div>

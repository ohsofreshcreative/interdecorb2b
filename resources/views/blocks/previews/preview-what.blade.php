<!--- what preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Co to jest?</div>
			<span class="acf-preview__slug">acf/what</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $what['header'] ?? null,
			'html' => $what['txt'] ?? null,
			'buttons' => [$what['button'] ?? null],
			'image' => $what['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => [$what['image2'] ?? null],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
	</div>
</div>

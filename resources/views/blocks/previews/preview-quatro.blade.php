<!--- quatro preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Treść oraz 4 zdjęcia</div>
			<span class="acf-preview__slug">acf/quatro</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_quatro['title'] ?? null,
			'html' => $g_quatro['txt'] ?? null,
			'buttons' => [$g_quatro['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $g_quatro['gallery'] ?? [],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
	</div>
</div>

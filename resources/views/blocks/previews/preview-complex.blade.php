<!--- complex preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Kompleksowe instalacje</div>
			<span class="acf-preview__slug">acf/complex</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_complex['header'] ?? null,
			'html' => $g_complex['text'] ?? null,
			'buttons' => [$g_complex['button'] ?? null],
			'image' => $g_complex['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_complex ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

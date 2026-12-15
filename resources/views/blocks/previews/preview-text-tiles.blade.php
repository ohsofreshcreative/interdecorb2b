<!--- text-tiles preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Treść + Kafelki (pionowo)</div>
			<span class="acf-preview__slug">acf/text-tiles</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_tiles['header'] ?? null,
			'text' => $g_tiles['text'] ?? null,
			'buttons' => [$g_tiles['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $repeater ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

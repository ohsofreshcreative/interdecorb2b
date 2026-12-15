<!--- how preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Jak pracujemy</div>
			<span class="acf-preview__slug">acf/how</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_how['header'] ?? null,
			'text' => $g_how['text'] ?? null,
			'buttons' => [$g_how['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_how ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

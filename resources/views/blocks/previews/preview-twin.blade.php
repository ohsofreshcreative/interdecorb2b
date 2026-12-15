<!--- twin preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Najlepiej działają razem</div>
			<span class="acf-preview__slug">acf/twin</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_twin['header'] ?? null,
			'text' => $g_twin['text'] ?? null,
			'buttons' => [$g_twin['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_twin ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

<!--- partners preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Slider - Partnerzy</div>
			<span class="acf-preview__slug">acf/partners</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_partners['header'] ?? null,
			'text' => $g_partners['txt'] ?? null,
			'buttons' => [$g_partners['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_partners ?? [],
			'previewLabel' => 'Partnerzy',
		])
	</div>
</div>

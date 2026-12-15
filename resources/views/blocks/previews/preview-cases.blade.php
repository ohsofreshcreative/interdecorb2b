<!--- cases preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Realizacje - Treść</div>
			<span class="acf-preview__slug">acf/cases</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-items', [
			'previewItems' => $g_cases['r_cases'] ?? [],
			'previewLabel' => 'Realizacje',
		])
	</div>
</div>

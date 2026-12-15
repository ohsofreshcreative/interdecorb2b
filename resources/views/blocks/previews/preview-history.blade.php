<!--- history preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Historia</div>
			<span class="acf-preview__slug">acf/history</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'eyebrow' => $subtitle ?? null,
			'header' => $title ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $g_history['r_history'] ?? [],
			'previewLabel' => 'Wydarzenia',
		])
	</div>
</div>

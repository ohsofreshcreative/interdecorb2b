<!--- steps preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Proces - Kafelki po prawej</div>
			<span class="acf-preview__slug">acf/steps</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_steps['title'] ?? null,
			'html' => $g_steps['txt'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_steps ?? [],
			'previewLabel' => 'Kroki',
		])
	</div>
</div>

<!--- tlc preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">O TLC</div>
			<span class="acf-preview__slug">acf/tlc</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_tlc['header'] ?? null,
			'html' => $g_tlc['txt'] ?? null,
			'buttons' => [$g_tlc['button'] ?? null],
			'image' => $g_tlc['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => [$g_tlc['image2'] ?? null],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
		@include('partials.block-preview-items', [
			'previewItems' => $r_tlc ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

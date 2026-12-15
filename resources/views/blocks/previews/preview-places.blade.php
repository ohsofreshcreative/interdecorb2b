<!--- places preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Gabinety</div>
			<span class="acf-preview__slug">acf/places</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_places1['title'] ?? null,
			'html' => $g_places1['txt'] ?? null,
			'buttons' => [$g_places1['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $g_places1['gallery'] ?? [],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_places2['title'] ?? null,
			'html' => $g_places2['txt'] ?? null,
			'buttons' => [$g_places2['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $g_places2['gallery'] ?? [],
			'previewLabel' => 'Zdjęcia',
			'previewIcons' => true,
		])
	</div>
</div>

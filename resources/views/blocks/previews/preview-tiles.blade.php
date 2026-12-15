<!--- tiles preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Tekst oraz lista</div>
			<span class="acf-preview__slug">acf/tiles</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_tiles['header'] ?? null,
			'html' => $g_tiles['txt'] ?? null,
			'buttons' => [$g_tiles['button'] ?? null, $g_tiles['button2'] ?? null],
			'image' => $g_tiles['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_tiles ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

<!--- map preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Mapa oddziałów</div>
			<span class="acf-preview__slug">acf/map</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_map['header'] ?? null,
			'html' => $g_map['txt'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_map ?? [],
			'previewLabel' => 'Oddziały',
		])
	</div>
</div>

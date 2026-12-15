<!--- catalogues preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Katalogi</div>
			<span class="acf-preview__slug">acf/catalogues</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_catalogues['header'] ?? null,
			'text' => $g_catalogues['text'] ?? null,
			'buttons' => [$g_catalogues['button'] ?? null, $g_catalogues['button2'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_catalogues ?? [],
			'previewLabel' => 'Pliki',
		])
		@include('partials.block-preview-items', [
			'previewItems' => $r_catalogues_2 ?? [],
			'previewLabel' => 'Pliki',
		])
	</div>
</div>

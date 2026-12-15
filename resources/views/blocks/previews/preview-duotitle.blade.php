<!--- duotitle preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Treść oraz zdjęcie (duotitle)</div>
			<span class="acf-preview__slug">acf/duotitle</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_duotitle['header'] ?? null,
			'html' => $g_duotitle['txt'] ?? null,
			'lines' => [$g_duotitle['title'] ?? null, $g_duotitle['header1'] ?? null, $g_duotitle['header2'] ?? null],
			'buttons' => [$g_duotitle['button'] ?? null],
			'image' => $g_duotitle['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

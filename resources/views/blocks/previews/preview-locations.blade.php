<!--- locations preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Lokalizacje</div>
			<span class="acf-preview__slug">acf/locations</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_locations['title'] ?? null,
			'html' => $g_locations['txt'] ?? null,
			'buttons' => [$g_locations['button'] ?? null],
			'flip' => $flip ?? false,
		]])
	</div>
</div>

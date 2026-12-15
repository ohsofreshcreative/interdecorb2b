<!--- hero-cat preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Hero - Kategoria</div>
			<span class="acf-preview__slug">acf/hero-cat</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_herocat['title'] ?? null,
			'html' => $g_herocat['txt'] ?? null,
			'buttons' => [$g_herocat['button'] ?? null],
			'image' => $g_herocat['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

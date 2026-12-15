<!--- cta preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Wezwanie do działania - Blog</div>
			<span class="acf-preview__slug">acf/cta</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_cta['header'] ?? null,
			'html' => $g_cta['text'] ?? null,
			'buttons' => [$g_cta['button'] ?? null],
			'image' => $g_cta['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

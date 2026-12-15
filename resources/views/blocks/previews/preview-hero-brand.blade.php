<!--- hero-brand preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Hero - Brand</div>
			<span class="acf-preview__slug">acf/hero-brand</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_hero_brand['title'] ?? null,
			'html' => $g_hero_brand['txt'] ?? null,
			'buttons' => [$g_hero_brand['button1'] ?? null, $g_hero_brand['button2'] ?? null],
			'image' => $g_hero_brand['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

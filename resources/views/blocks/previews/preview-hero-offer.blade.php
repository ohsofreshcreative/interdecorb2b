<!--- hero-offer preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Hero - Oferta</div>
			<span class="acf-preview__slug">acf/hero-offer</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_hero_offer['header'] ?? null,
			'text' => $g_hero_offer['txt'] ?? null,
			'buttons' => [$g_hero_offer['button1'] ?? null, $g_hero_offer['button2'] ?? null],
			'image' => $g_hero_offer['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

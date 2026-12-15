<!--- hero-job preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Hero - Oferta pracy</div>
			<span class="acf-preview__slug">acf/hero-job</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_herojob['title'] ?? null,
			'lines' => [$g_herojob['reg'] ?? null, $g_herojob['city'] ?? null],
			'buttons' => [$g_herojob['button'] ?? null],
			'image' => $g_herojob['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

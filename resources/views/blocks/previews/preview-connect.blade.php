<!--- connect preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Kontakt - Stopka</div>
			<span class="acf-preview__slug">acf/connect</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $bottom['header'] ?? null,
			'html' => $bottom['txt'] ?? null,
			'buttons' => [$bottom['button'] ?? null, $bottom['button2'] ?? null],
			'flip' => $flip ?? false,
		]])
	</div>
</div>

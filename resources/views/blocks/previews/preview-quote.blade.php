<!--- quote preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Cytat</div>
			<span class="acf-preview__slug">acf/quote</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_quote['title'] ?? null,
			'html' => $g_quote['txt'] ?? null,
			'lines' => [$g_quote['signature'] ?? null],
			'image' => $g_quote['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

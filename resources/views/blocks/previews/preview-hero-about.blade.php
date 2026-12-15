<!--- hero-about preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Hero - O nas</div>
			<span class="acf-preview__slug">acf/hero-about</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_heroabout['header'] ?? null,
			'html' => $g_heroabout['txt'] ?? null,
			'image' => $g_heroabout['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'html' => $g_heroabout_2['txt1'] ?? null,
			'lines' => [$g_heroabout_2['txt2'] ?? null],
			'flip' => $flip ?? false,
		]])
	</div>
</div>

<!--- duo preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Systemy / Pojedyncze komponenty</div>
			<span class="acf-preview__slug">acf/duo</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => wp_strip_all_tags($g_duo1['header'] ?? ''),
			'buttons' => [$g_duo1['button'] ?? null],
			'image' => $g_duo1['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => wp_strip_all_tags($g_duo2['header'] ?? ''),
			'buttons' => [$g_duo2['button'] ?? null],
			'image' => $g_duo2['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

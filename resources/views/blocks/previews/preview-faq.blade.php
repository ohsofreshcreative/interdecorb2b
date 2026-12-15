<!--- faq preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Najczęściej zadawane pytania</div>
			<span class="acf-preview__slug">acf/faq</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $faq['title'] ?? null,
			'html' => $faq['content'] ?? null,
			'buttons' => [$faq['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_faq_box['title'] ?? null,
			'html' => $g_faq_box['content'] ?? null,
			'buttons' => [$g_faq_box['button'] ?? null],
			'image' => $g_faq_box['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $repeater ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

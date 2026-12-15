<!--- content-cards preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Treść + Kafelki</div>
			<span class="acf-preview__slug">acf/content-cards</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $textimg['title'] ?? null,
			'html' => $textimg['content'] ?? null,
			'image' => $textimg['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $tiles['title'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $tiles['repeater'] ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

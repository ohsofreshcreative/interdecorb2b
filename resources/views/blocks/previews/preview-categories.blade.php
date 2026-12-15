<!--- categories preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Kategorie produktów</div>
			<span class="acf-preview__slug">acf/categories</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_categories['title'] ?? null,
			'html' => $g_categories['txt'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $categories ?? [],
			'previewLabel' => 'Kategorie',
		])
	</div>
</div>

<!--- category-posts preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Baza wiedzy - Ostatnie wpisy</div>
			<span class="acf-preview__slug">acf/category-posts</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'text' => 'Ostatnie wpisy – pobierane automatycznie',
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $posts_settings['title'] ?? null,
			'text' => $posts_settings['text'] ?? null,
			'buttons' => [$posts_settings['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => array_map(fn ($item) => ['title' => get_the_title($item)], $posts ?? []),
			'previewLabel' => 'Ostatnie wpisy',
		])
	</div>
</div>

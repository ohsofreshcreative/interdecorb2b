<!--- help preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Pomagamy w</div>
			<span class="acf-preview__slug">acf/help</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_help['header'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => array_map(fn ($item) => ['title' => get_the_title($item)], $help_posts ?? []),
			'previewLabel' => 'Wpisy',
		])
	</div>
</div>

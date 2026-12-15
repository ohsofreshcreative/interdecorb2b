<!--- jobs preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Oferty pracy</div>
			<span class="acf-preview__slug">acf/jobs</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_jobs['title'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => array_map(fn ($item) => ['title' => get_the_title($item)], $jobs ?? []),
			'previewLabel' => 'Oferty pracy',
		])
	</div>
</div>

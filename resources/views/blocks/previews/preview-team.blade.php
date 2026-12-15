<!--- team preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Nasz zespół</div>
			<span class="acf-preview__slug">acf/team</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_team['header'] ?? null,
			'html' => $g_team['content'] ?? null,
			'image' => $g_team['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => array_map(fn ($item) => ['title' => get_the_title($item)], $team_posts ?? []),
			'previewLabel' => 'Zespół',
		])
	</div>
</div>

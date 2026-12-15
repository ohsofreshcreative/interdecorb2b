<!--- who preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Kim jesteśmy</div>
			<span class="acf-preview__slug">acf/who</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => wp_strip_all_tags($g_who['header'] ?? ''),
			'html' => $g_who['txt'] ?? null,
			'lines' => [$g_who['title'] ?? null],
			'buttons' => [$g_who['button'] ?? null],
			'image' => $g_who['image1'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_who ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

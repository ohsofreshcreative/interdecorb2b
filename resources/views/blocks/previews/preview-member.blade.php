<!--- member preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Członek zespołu</div>
			<span class="acf-preview__slug">acf/member</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_member['title'] ?? null,
			'html' => $g_member['txt'] ?? null,
			'buttons' => [$g_member['button'] ?? null],
			'image' => $g_member['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-items', [
			'previewItems' => $r_member ?? [],
			'previewLabel' => 'Elementy',
		])
	</div>
</div>

<!--- job preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Oferta pracy</div>
			<span class="acf-preview__slug">acf/job</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'html' => $g_job['txt'] ?? null,
			'buttons' => [$g_job['button'] ?? null],
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_job_2['title'] ?? null,
			'html' => $g_job_2['txt'] ?? null,
			'buttons' => [$g_job_2['button'] ?? null],
			'image' => $g_job_2['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $g_job_3['title'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

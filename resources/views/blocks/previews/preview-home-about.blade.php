<!--- home-about preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Strona główna - O nas</div>
			<span class="acf-preview__slug">acf/home-about</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $about1['title'] ?? null,
			'html' => $about1['content'] ?? null,
			'buttons' => [$about1['cta'] ?? null],
			'image' => $about1['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'header' => $about2['title2'] ?? null,
			'html' => $about2['content2'] ?? null,
			'buttons' => [$about2['cta2'] ?? null],
			'image' => $about2['image2'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

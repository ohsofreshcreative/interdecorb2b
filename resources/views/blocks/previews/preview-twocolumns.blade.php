<!--- twocolumns preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Dwie kolumny</div>
			<span class="acf-preview__slug">acf/twocolumns</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'eyebrow' => $col1['subtitle'] ?? null,
			'header' => $col1['title'] ?? null,
			'text' => $col1['text'] ?? null,
			'lines' => [$col1['content'] ?? null],
			'buttons' => [$col1['button'] ?? null],
			'image' => $col1['image'] ?? null,
			'flip' => $flip ?? false,
		]])
		@include('partials.block-preview-intro', ['preview' => [
			'eyebrow' => $col2['subtitle'] ?? null,
			'header' => $col2['title'] ?? null,
			'text' => $col2['text'] ?? null,
			'lines' => [$col2['content'] ?? null],
			'buttons' => [$col2['cta'] ?? null],
			'image' => $col2['image'] ?? null,
			'flip' => $flip ?? false,
		]])
	</div>
</div>

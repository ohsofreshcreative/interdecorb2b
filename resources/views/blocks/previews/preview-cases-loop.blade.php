<!--- cases-loop preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Lista realizacji</div>
			<span class="acf-preview__slug">acf/cases-loop</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'text' => 'Lista realizacji – pobierana automatycznie',
		]])
	</div>
</div>

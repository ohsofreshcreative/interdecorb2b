<!--- products preview --->

<div class="acf-preview" @if(!empty($nomt)) data-acf-nomt @endif>
	<div class="acf-preview__meta">
		<div class="acf-preview__heading">
			<div class="acf-preview__title">Produkty</div>
			<span class="acf-preview__slug">acf/products</span>
		</div>
		@include('partials.block-preview-settings')
	</div>
	<div class="acf-preview__content">
		@include('partials.block-preview-intro', ['preview' => [
			'text' => 'Produkty ze sklepu – pobierane automatycznie',
		]])
	</div>
</div>

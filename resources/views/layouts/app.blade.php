<!doctype html>
<html @php(language_attributes())>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	@php(do_action('get_header'))
	@php(wp_head())

	{{-- Fonts --}}
	<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Marcellus&display=swap" rel="stylesheet">

	@vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body @php(body_class())>
	@php(wp_body_open())

	<div id="app">

		@include('sections.header')

		@if (function_exists('is_woocommerce') && (is_shop() || is_product_category() || is_product_tag()))

		<main class="main -menu-mt">
			@yield('content')
		</main>

		@elseif (function_exists('is_order_received_page') && is_order_received_page())

		<main class="main c-main -menu-mt">
			@yield('content')
		</main>

		@elseif (function_exists('is_product') && is_product())

		<main id="main" class="main -menu-mt">
			@yield('content')
		</main>

		@else

		<main id="main" class="main -menu-mt">
			@yield('content')
		</main>

		@endif
@include('sections.bottom')
		@include('sections.footer')
	</div>

	@php(do_action('get_footer'))
	@php(wp_footer())

</body>

</html>
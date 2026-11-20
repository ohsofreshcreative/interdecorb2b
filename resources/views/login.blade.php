<!doctype html>
<html @php(language_attributes())>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title>Zaloguj się – {{ $siteName }}</title>

	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Marcellus&display=swap" rel="stylesheet">

	@vite(['resources/css/app.css'])
</head>

<body class="p-login">

	<main class="p-login__main">
		<span class="p-login__glow p-login__glow--top" aria-hidden="true"></span>
		<span class="p-login__glow p-login__glow--bottom" aria-hidden="true"></span>
		<span class="p-login__ring" aria-hidden="true"></span>

		<section class="p-login__wrapper">
			<a class="p-login__logo" href="{{ home_url('/') }}">
				<img src="{{ $logoFile }}" alt="{{ $siteName }}" width="450" height="126">
			</a>

			<div class="p-login__frame">
				<div class="p-login__content">
					<h4 class="p-login__title">Zaloguj się do platformy B2B</h4>

					<form class="p-login__form" method="post" action="" autocomplete="on">
						<span class="p-login__corner p-login__corner--tl" aria-hidden="true"></span>
						<span class="p-login__corner p-login__corner--br" aria-hidden="true"></span>

						@if ($error)
						<p class="p-login__error" role="alert">{{ $error }}</p>
						@endif

						<div class="p-login__field">
							<label for="app-login">Login</label>
							<input type="text" id="app-login" name="log" autocomplete="username" required autofocus>
						</div>

						<div class="p-login__field">
							<label for="app-pwd">Hasło</label>
							<input type="password" id="app-pwd" name="pwd" autocomplete="current-password" required>
						</div>

						<div class="p-login__bottom">
							<button type="submit" class="btn btn-primary p-login__submit">Zaloguj się</button>
							<a class="p-login__lost" href="{{ $lostPassUrl }}">Zapomniałeś hasła?</a>
						</div>

						<label class="p-login__remember">
							<input type="checkbox" name="rememberme" value="1">
							<span>Zapamiętaj mnie</span>
						</label>

						<input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
						{!! wp_nonce_field('app_login', 'app_login_nonce', true, false) !!}
					</form>
				</div>

				<p class="p-login__note">Nie masz konta? <a href="mailto:{{ $contactMail }}">Skontaktuj się z nami</a></p>
			</div>
		</section>
	</main>

</body>

</html>

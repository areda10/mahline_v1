<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer mon compte — MAHLINE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
      *{box-sizing:border-box}
      body{margin:0;min-height:100vh;display:grid;place-items:center;padding:clamp(12px,3vw,32px);background:linear-gradient(145deg,#edf4ef,#f7faf8 55%,#e8f1ec);color:#20332d;font-family:Arial,sans-serif}
      main{width:100%;max-width:560px;margin:0;padding:clamp(22px,5vw,40px);background:#fff;border:1px solid #dfe9e3;border-radius:20px;box-shadow:0 16px 44px rgba(21,61,48,.09)}
      main>a:first-child{display:inline-flex;margin-bottom:22px;color:#176b57;font-weight:800;letter-spacing:.08em;text-decoration:none}
      h1{margin:0 0 12px;color:#153d34;font-size:clamp(25px,5vw,32px);line-height:1.2;letter-spacing:-.02em}
      p{color:#65736e;line-height:1.6}
      label{display:block;margin:16px 0 7px;font-weight:650;color:#29483d}
      input{display:block;width:100%;min-height:46px;padding:12px;border:1px solid #cbd7d0;border-radius:9px;background:#fff;font:inherit;color:#20332d}
      input:focus{outline:3px solid rgba(67,133,109,.15);border-color:#43856d}
      button{display:flex;align-items:center;justify-content:center;width:100%;min-height:48px;margin-top:22px;padding:12px 16px;border:1px solid #176b57;border-radius:9px;background:#176b57;color:#fff;font:inherit;font-weight:700;cursor:pointer}
      button:hover{background:#105342}
      .errors,.error{padding:14px;background:#fff1ef;color:#982d35;border:1px solid #f0d2cd;border-radius:10px}
      .notice{padding:14px;background:#eaf5ee;color:#18583a;border:1px solid #d3e9db;border-radius:10px}
      .field-error{display:block;color:#982d35;font-size:13px;line-height:1.45}
      a{color:#176b57}
      @media(max-width:480px){body{padding:10px}main{padding:22px 17px;border-radius:15px}button{min-height:48px}}
    </style>
    @include('layouts.partials.responsive-ui')
</head>
<body>
<main>
    <a href="{{ url('/') }}">MAHLINE</a>
    <h1>Créer mon espace client</h1>
    <p>Inscrivez-vous pour découvrir les produits des coopératives et passer vos commandes.</p>

    @if ($errors->any())
        <div class="errors" role="alert">
            <strong>Veuillez vérifier les informations saisies.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.register.store') }}">
        @csrf
        <label for="first_name">Prénom</label>
        <input id="first_name" name="first_name" value="{{ old('first_name') }}" maxlength="100" autocomplete="given-name" required>

        <label for="last_name">Nom</label>
        <input id="last_name" name="last_name" value="{{ old('last_name') }}" maxlength="100" autocomplete="family-name" required>

        <label for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" required>

        <label for="telephone">Téléphone</label>
        <input id="telephone" type="tel" name="telephone" value="{{ old('telephone') }}" maxlength="30" autocomplete="tel" placeholder="+212 6..." required>

        <label for="password">Mot de passe</label>
        <input id="password" type="password" name="password" minlength="12" maxlength="128" autocomplete="new-password" required>
        <p>12 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</p>

        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input id="password_confirmation" type="password" name="password_confirmation" minlength="12" maxlength="128" autocomplete="new-password" required>

        <button type="submit">Créer mon compte</button>
    </form>

    <p>Vous avez déjà un compte ? <a href="{{ route('customer.login') }}">Se connecter</a></p>
</main>
</body>
</html>

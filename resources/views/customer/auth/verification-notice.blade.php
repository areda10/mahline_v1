<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification e-mail — MAHLINE</title>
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
    <h1>Vérifiez votre adresse e-mail</h1>

    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="error" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    <p>Consultez votre boîte de réception. Le lien de vérification expire après 24 heures et ne peut être utilisé qu'une seule fois.</p>

    <form method="POST" action="{{ route('customer.verification.resend') }}">
        @csrf
        <label for="email">Adresse e-mail utilisée lors de l'inscription</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" required>
        <button type="submit">Renvoyer le lien</button>
    </form>

    <p><a href="{{ route('customer.login') }}">Retour à la connexion</a></p>
</main>
</body>
</html>

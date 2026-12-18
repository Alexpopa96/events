<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Dezabonare mementouri — EventsHub</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 16px; box-sizing: border-box; background: #F6F6FD; color: #0B1020; font: 15px/1.6 -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        main { max-width: 420px; padding: 32px 28px; background: #fff; border: 1px solid #EBEBFA; border-radius: 20px; text-align: center; }
        h1 { margin: 0 0 12px; font-size: 22px; line-height: 1.3; }
        p { margin: 0 0 20px; color: #535873; }
        button, a.button { display: inline-block; padding: 13px 28px; border: 0; border-radius: 999px; background: #5A18D6; color: #fff; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
    </style>
</head>
<body>
    <main>
        @if ($done)
            <h1>Mementourile sunt oprite</h1>
            <p>Nu mai primești mesaje despre zilele libere. Le poți porni oricând din pagina Calendar.</p>
            <a class="button" href="{{ route('provider.availability.index') }}">Deschide calendarul</a>
        @else
            <h1>Oprești mementourile?</h1>
            <p>Nu vei mai primi mesaje despre zilele libere pe care le poți promova. Celelalte notificări rămân neschimbate.</p>
            <form method="post" action="{{ request()->fullUrl() }}">
                <button type="submit">Da, oprește-le</button>
            </form>
        @endif
    </main>
</body>
</html>

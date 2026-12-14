<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Ваша учётная запись EcoCity создана</title>
</head>
<body>
    <h1>Здравствуйте, {{ $name }}!</h1>

    <p>Ваша заявка волонтёра одобрена, и учётная запись EcoCity создана.</p>

    <p>
        Ваш адрес для входа: <strong>{{ $email }}</strong><br>
        Временный пароль: <strong>{{ $temporaryPassword }}</strong>
    </p>

    <p>При первом входе система потребует сменить пароль.</p>

    <p><a href="{{ url('/login') }}">Войти в EcoCity</a></p>
</body>
</html>

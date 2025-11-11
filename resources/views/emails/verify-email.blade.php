<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Подтверждение e-mail</title>
</head>
<body>
<p>Здравствуйте, {{ $user->name ?? 'пользователь' }}!</p>
<p>Спасибо за регистрацию. Для завершения регистрации подтвердите ваш e-mail, перейдя по ссылке ниже:</p>
<p><a href="{{ $verificationUrl }}">Подтвердить e-mail</a></p>
</body>
</html>



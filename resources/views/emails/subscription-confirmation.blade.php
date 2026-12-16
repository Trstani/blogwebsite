<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background-color: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; margin: 0 0 20px; font-size: 22px; }
        .btn { display: inline-block; background: #22d3ee; color: #000; font-weight: bold; text-decoration: none; padding: 12px 24px; border-radius: 8px; margin: 20px 0; }
        .footer { margin-top: 30px; font-size: 12px; color: #888; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Confirm your subscription</h1>
        <p>Thanks for subscribing to the Create Eve weekly digest. Please confirm your email address to start receiving our best stories.</p>
        <p><a class="btn" href="{{ $confirmUrl }}">Confirm subscription</a></p>
        <p>If you did not request this, you can ignore this email or <a href="{{ $unsubscribeUrl }}">unsubscribe</a>.</p>
        <div class="footer">&copy; {{ date('Y') }} Create Eve</div>
    </div>
</body>
</html>

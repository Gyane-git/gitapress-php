<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GitaPress API · Swagger UI</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        body { margin: 0; background: #fafafa; }
        .topbar { display: none; }
        .swagger-ui .info { margin: 28px 0; }
        .local-note { max-width: 1460px; margin: 16px auto 0; padding: 0 20px; color: #555; font: 14px/1.5 system-ui, sans-serif; }
    </style>
</head>
<body>
    <p class="local-note">All registered API routes are listed below, including both /api and /api/v1 prefixes. Use “Try it out” to send requests to this app. Login returns a bearer token for the protected customer endpoints. Registration, OTP, password reset, and account removal can change data or send SMS messages.</p>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.onload = () => SwaggerUIBundle({
            url: '/openapi.json',
            dom_id: '#swagger-ui',
            deepLinking: true,
            displayRequestDuration: true,
            filter: true,
            tryItOutEnabled: true,
            presets: [SwaggerUIBundle.presets.apis],
            layout: 'BaseLayout'
        });
    </script>
</body>
</html>

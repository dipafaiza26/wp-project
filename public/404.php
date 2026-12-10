<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>404 - Page Not Found | HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        :root {
            --primary: #0F8790;
            --dark: #164E63;
            --secondary: #E5F3F1;
            --background: #F1F7F7;
            --text: #263449;
            --muted: #718096;
            --border: #DCE7E8;
            --surface: #FFFFFF;
        }

        [data-theme="dark"] {
            --primary: #65C2BA;
            --dark: #9FE5D9;
            --secondary: #263F49;
            --background: #111F25;
            --text: #F1F7F7;
            --muted: #A9C1C5;
            --border: #34505A;
            --surface: #1C3038;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--background);
            color: var(--text);
            font-family: "Segoe UI", Arial, sans-serif;
            transition: 0.25s;
        }

        .error-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
        }

        .error-card {
            width: 100%;
            max-width: 620px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 55px 35px;
            text-align: center;
            box-shadow: 0 12px 35px rgba(22, 78, 99, 0.09);
        }

        .error-icon {
            width: 95px;
            height: 95px;
            margin: 0 auto 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 24px;
            background: var(--secondary);
            color: var(--primary);
            font-size: 45px;
        }

        .error-number {
            font-size: clamp(75px, 15vw, 115px);
            font-weight: 800;
            line-height: 1;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .error-title {
            color: var(--dark);
            font-size: 27px;
            font-weight: 750;
            margin-bottom: 14px;
        }

        .error-description {
            color: var(--muted);
            line-height: 1.8;
            margin-bottom: 30px;
        }

        .btn-home {
            background: var(--primary);
            border: 1px solid var(--primary);
            color: #FFFFFF;
            padding: 11px 25px;
            border-radius: 9px;
            font-weight: 650;
            text-decoration: none;
            display: inline-block;
            transition: 0.2s;
        }

        .btn-home:hover {
            background: #164E63;
            border-color: #164E63;
            color: #FFFFFF;
            transform: translateY(-2px);
        }

        .btn-login {
            color: var(--primary);
            border: 1px solid var(--primary);
            padding: 11px 25px;
            border-radius: 9px;
            font-weight: 650;
            text-decoration: none;
            display: inline-block;
            transition: 0.2s;
        }

        .btn-login:hover {
            background: var(--primary);
            color: #FFFFFF;
        }

        .error-footer {
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 13px;
        }

        @media (max-width: 576px) {
            .error-card {
                padding: 38px 20px;
            }

            .error-title {
                font-size: 23px;
            }

            .error-actions {
                display: flex;
                flex-direction: column;
                gap: 12px;
            }

            .error-actions a {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="error-container">

        <div class="error-card">

            <div class="error-icon">
                <span>!</span>
            </div>

            <h1 class="error-number">404</h1>

            <h2 class="error-title">Page Not Found</h2>

            <p class="error-description">
                Sorry! The page you are looking for
                does not exist or may have been moved.
                Please check the URL or return to the login page.
            </p>

            <div class="error-actions">
                <a href="login.php" class="btn-home">
                    Back to Login
                </a>

                <a href="javascript:history.back()" class="btn-login">
                    Go Back
                </a>
            </div>

            <div class="error-footer">
                <strong>HearEase</strong>
                <p class="mb-0">
                    Deaf Community Support System
                </p>
            </div>

        </div>

    </div>

    <script>
        const savedTheme = localStorage.getItem('hearease-theme');

        if (savedTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>

</body>
</html>
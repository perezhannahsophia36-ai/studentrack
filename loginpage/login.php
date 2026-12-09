<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentRack Login</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #eaf3ff, #f7faff);
        }

        .login-card {
            width: min(380px, calc(100% - 32px));
            padding: 36px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 12px 35px rgba(37, 99, 235, 0.15);
        }

        h1 {
            margin: 0 0 8px;
            color: #1e293b;
            font-size: 28px;
        }

        .subtitle {
            margin: 0 0 28px;
            color: #64748b;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-weight: 600;
        }

        input {
            width: 100%;
            height: 46px;
            margin-bottom: 18px;
            padding: 0 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 16px;
        }

        input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        button {
            width: 100%;
            height: 46px;
            border: 0;
            border-radius: 8px;
            background: #2563eb;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .register-btn {
            margin-top: 14px;
            background: #fff;
            color: #2563eb;
            border: 1.5px solid #2563eb;
        }

        .register-btn:hover {
            background: #eff4ff;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0 14px;
            color: #94a3b8;
            font-size: 12px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }
    </style>
</head>
<body>
    <main class="login-card">
        <h1>Welcome back</h1>
        <p class="subtitle">Sign in to StudentRack</p>

        <form action="" method="post">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="you@example.com" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Enter your password" required>

            <button type="submit">Sign in</button>
        </form>

        <div class="divider">or</div>
        <a href="register.php"><button type="button" class="register-btn">Create an account</button></a>
    </main>
</body>
</html>
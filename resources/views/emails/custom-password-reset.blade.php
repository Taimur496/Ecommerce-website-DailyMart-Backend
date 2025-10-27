<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $appName }} - Reset Your Password</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f6f9fc;
            color: #333;
            line-height: 1.7;
        }

        .email-wrapper {
            width: 100%;
            margin: 0 auto;
            background-color: #f6f9fc;
            padding: 40px 20px;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .email-header {
            background: linear-gradient(135deg, #ff9a56 0%, #ff6b6b 50%, #feca57 100%);
            padding: 25px 20px;
            text-align: center;
            color: white;
            position: relative;
        }

        .logo-container {
            position: relative;
            z-index: 1;
            width: 80px;
            height: 80px;
            /* background-color: rgba(255, 255, 255, 0.2); */
            border-radius: 20px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
            /* border: 1px solid rgba(255, 255, 255, 0.3); */
            overflow: hidden;
        }

        .logo-container img {
            border-radius: 15px;
            width: 75px;
            height: 75px;
            object-fit: contain;
        }

        .email-header h1 {
            position: relative;
            z-index: 1;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .email-header p {
            position: relative;
            z-index: 1;
            font-size: 18px;
            opacity: 0.95;
            font-weight: 300;
        }

        .email-body {
            padding: 35px 40px;
        }

        .greeting {
            font-size: 28px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 15px;
        }

        .message {
            font-size: 17px;
            color: #4a5568;
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .message strong {
            color: #2d3748;
        }

        .cta-container {
            text-align: center;
            margin: 30px 0 40px 0;
        }

        .cta-button {
            display: inline-block;
            background: linear-gradient(135deg, #ff9a56 0%, #ff6b6b 50%, #feca57 100%);
            color: white;
            text-decoration: none;
            padding: 18px 40px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 18px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(255, 154, 86, 0.4);
            position: relative;
            overflow: hidden;
        }

        .cta-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .cta-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(255, 154, 86, 0.5);
            text-decoration: none;
            color: white;
        }

        .cta-button:hover::before {
            left: 100%;
        }

        .info-box {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left: 4px solid #f39c12;
            border-radius: 8px;
            padding: 15px;
            margin: 30px 0;
            position: relative;
        }

        .info-box::before {
            content: '⏰';
            font-size: 20px;
            margin-right: 10px;
        }

        .info-box-text {
            font-size: 15px;
            color: #856404;
            margin: 0;
        }

        .security-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
            border-radius: 8px;
            padding: 15px;
            margin: 30px 0;
            position: relative;
        }

        .security-box::before {
            content: '🔒';
            font-size: 20px;
            margin-right: 10px;
        }

        .security-box-text {
            font-size: 15px;
            color: #1565c0;
            margin: 0;
        }

        .footer {
            background-color: #f8f9fa;
            padding: 40px;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }

        .footer-text {
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 15px;
        }

        .url-box {
            background-color: #ffffff;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 15px;
            font-size: 13px;
            color: #495057;
            word-break: break-all;
            margin-top: 20px;
            font-family: 'Monaco', 'Menlo', 'Consolas', monospace;
        }

        .signature {
            margin-top: 30px;
            font-size: 16px;
            font-weight: 500;
            color: #2d3748;
        }

        .copyright {
            margin-top: 25px;
            font-size: 13px;
            color: #8e8e93;
        }

        @media (max-width: 640px) {
            .email-wrapper {
                padding: 5px 5px;
            }

            .email-container {
                border-radius: 12px;
            }

            .email-header,
            .email-body,
            .footer {
                padding: 30px 25px;
            }

            .email-header h1 {
                font-size: 26px;
            }

            .greeting {
                font-size: 24px;
            }

            .cta-button {
                display: block;
                width: 100%;
                padding: 16px;
                font-size: 16px;
            }

            .logo-container img {
                width: 70px;
                height: 70px;
                object-fit: contain;
            }
        }
    </style>
</head>

<body>
    <div class="email-wrapper">
        <div class="email-container">
            <!-- Header -->
            <div class="email-header">
                <div class="logo-container">
                    <img src="{{ config('mail.logo_url') }}" alt="{{ $appName }} Logo">
                </div>
                <h1>{{ $appName }}</h1>
                <p>Secure & Trusted Platform</p>
            </div>

            <!-- Body -->
            <div class="email-body">
                <div class="greeting">Hello{{ $user->name ? ', ' . $user->name : '' }}!</div>

                <div class="message">
                    You are receiving this email because we received a <strong>password reset request</strong> for your
                    account.
                </div>

                <div class="message">
                    Click the button below to reset your password. This link has been specially generated for your
                    account security.
                </div>

                <div class="cta-container">
                    <a href="{{ $resetUrl }}" class="cta-button">Reset Password</a>
                </div>

                <div class="info-box">
                    <p class="info-box-text">
                        <strong>Important:</strong> This password reset link will expire in <strong>60 minutes</strong>
                        for your security.
                    </p>
                </div>

                <div class="security-box">
                    <p class="security-box-text">
                        <strong>Security Notice:</strong> If you did not request a password reset, please ignore this
                        email. No further action is required and your account remains secure.
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <div class="footer-text">
                    If you're having trouble clicking the "Reset My Password" button, copy and paste the URL below into
                    your web browser:
                </div>

                <div class="url-box">{{ $resetUrl }}</div>

                <div class="signature">
                    Best regards,<br>
                    <strong>{{ $appName }} Security Team</strong>
                </div>

                <div class="copyright">
                    © {{ date('Y') }} {{ $appName }}. All rights reserved.
                </div>
            </div>
        </div>
    </div>
</body>

</html>

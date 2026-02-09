<!DOCTYPE html>
<html>
<head>
    <title>Welcome to the Client Portal</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background-color: #007bff; color: #fff; text-decoration: none; border-radius: 5px; }
        .footer { margin-top: 20px; font-size: 0.9em; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Welcome, {{ $clientName }}!</h2>
        <p>An account has been created for you in our Client Portal.</p>
        <p>You can now log in to view your project details and progress.</p>
        
        <h3>Your Login Credentials:</h3>
        <p><strong>Email:</strong> {{ $email }}</p>
        <p><strong>Password:</strong> {{ $password }}</p>
        
        <p>Please change your password after your first login.</p>
        
        <p style="text-align: center;">
            <a href="{{ route('portal.login') }}" class="btn">Login to Portal</a>
        </p>
        
        <div class="footer">
            <p>If you have any questions, please contact our support team.</p>
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html>
<head>
    <title>Project Confirmation</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background-color: #28a745; color: #fff; text-decoration: none; border-radius: 5px; }
        .footer { margin-top: 20px; font-size: 0.9em; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Project Confirmed: {{ $projectName }}</h2>
        <p>Hello {{ $clientName }},</p>
        <p>We are excited to inform you that your project <strong>{{ $projectName }}</strong> has been officially confirmed and is now in progress.</p>
        
        <p>You can track the progress, view tasks, and check the status through our Client Portal.</p>
        
        <p style="text-align: center;">
            <a href="{{ route('portal.project.show', $projectId) }}" class="btn">View Project Details</a>
        </p>
        
        <div class="footer">
            <p>Thank you for choosing us!</p>
        </div>
    </div>
</body>
</html>

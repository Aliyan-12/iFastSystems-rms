<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Quote - {{ $quoteData['project']->name }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
            color: #333;
        }
        
        .quote-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .quote-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .quote-title {
            font-size: 28px;
            font-weight: bold;
            margin: 0 0 10px 0;
        }
        
        .quote-number {
            font-size: 16px;
            opacity: 0.9;
            margin: 0;
        }
        
        .quote-body {
            padding: 30px;
        }
        
        .project-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .info-section h3 {
            color: #667eea;
            font-size: 18px;
            margin: 0 0 15px 0;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 8px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #6c757d;
        }
        
        .info-value {
            color: #333;
        }
        
        .services-section {
            margin: 30px 0;
        }
        
        .services-section h3 {
            color: #667eea;
            font-size: 18px;
            margin: 0 0 20px 0;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 8px;
        }
        
        .service-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .service-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .service-details {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            font-size: 14px;
            color: #6c757d;
        }
        
        .cost-breakdown {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 30px 0;
        }
        
        .cost-breakdown h3 {
            color: #667eea;
            font-size: 18px;
            margin: 0 0 20px 0;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 8px;
        }
        
        .cost-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .cost-item:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 16px;
            color: #667eea;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 2px solid #667eea;
        }
        
        .cost-label {
            color: #6c757d;
        }
        
        .cost-value {
            color: #333;
            font-weight: 600;
        }
        
        .quote-footer {
            background: #f8f9fa;
            padding: 20px 30px;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }
        
        .validity-info {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .print-button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .print-button:hover {
            background: #5a6fd8;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .quote-container {
                box-shadow: none;
                border-radius: 0;
            }
            
            .print-button {
                display: none;
            }
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-planned {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-in-progress {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
    </style>
</head>
<body>
    <div class="quote-container">
        <div class="quote-header">
            <h1 class="quote-title">Project Quote</h1>
            <p class="quote-number">{{ $quoteData['quoteNumber'] }}</p>
        </div>
        
        <div class="quote-body">
            <div class="project-info">
                <div class="info-section">
                    <h3>Project Details</h3>
                    <div class="info-item">
                        <span class="info-label">Project Name:</span>
                        <span class="info-value">{{ $quoteData['project']->name }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Project ID:</span>
                        <span class="info-value">#{{ $quoteData['project']->id }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-{{ $quoteData['project']->status }}">
                                {{ ucfirst(str_replace('_', ' ', $quoteData['project']->status)) }}
                            </span>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Country:</span>
                        <span class="info-value">{{ $quoteData['project']->country ?? 'Not specified' }}</span>
                    </div>
                </div>
                
                <div class="info-section">
                    <h3>Timeline</h3>
                    <div class="info-item">
                        <span class="info-label">Start Date:</span>
                        <span class="info-value">{{ $quoteData['project']->start_date ? \Carbon\Carbon::parse($quoteData['project']->start_date)->format('M d, Y') : 'Not set' }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">End Date:</span>
                        <span class="info-value">{{ $quoteData['project']->end_date ? \Carbon\Carbon::parse($quoteData['project']->end_date)->format('M d, Y') : 'Not set' }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Project Manager:</span>
                        <span class="info-value">{{ $quoteData['project']->projectManager->name ?? 'Not assigned' }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Company:</span>
                        <span class="info-value">{{ $quoteData['project']->company->name ?? 'Not assigned' }}</span>
                    </div>
                </div>
            </div>
            
            @if($quoteData['project']->projectServices->count() > 0)
            <div class="services-section">
                <h3>Services Included</h3>
                @foreach($quoteData['project']->projectServices as $projectService)
                    @if($projectService->service)
                    <div class="service-item">
                        <div class="service-name">{{ $projectService->service->name }}</div>
                        <div class="service-details">
                            <div>
                                <strong>Planned Hours:</strong> {{ $projectService->service->planned_hours ?? 0 }}h
                            </div>
                            <div>
                                <strong>Equipment:</strong> {{ $projectService->projectServiceEquipments->count() }} items
                            </div>
                            <div>
                                <strong>Description:</strong> {{ $projectService->service->description ?? 'No description' }}
                            </div>
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
            @endif
            
            @if($quoteData['project']->work_plan && count($quoteData['project']->work_plan) > 0)
            <div class="services-section">
                <h3>Work Plan Summary</h3>
                <div class="service-item">
                    <div class="service-name">Project Tasks</div>
                    <div class="service-details">
                        <div>
                            <strong>Total Tasks:</strong> {{ count($quoteData['project']->work_plan) }}
                        </div>
                        <div>
                            <strong>Estimated Duration:</strong> {{ $quoteData['total_hours'] }} hours
                        </div>
                        <div>
                            <strong>Work Plan Notes:</strong> {{ $quoteData['project']->work_plan_notes ?? 'No additional notes' }}
                        </div>
                    </div>
                </div>
            </div>
            @endif
            
            @php
                $excludePricing = $quoteData['excludePricing'] ?? false;
            @endphp
            
            @if(!$excludePricing)
            <div class="cost-breakdown">
                <h3>Quote Summary</h3>
                <div class="cost-item">
                    <span class="cost-label">Total Amount:</span>
                    <span class="cost-value">{{ App\Helpers\CurrencyHelper::format($quoteData['selling_price'], 2) }}</span>
                </div>
            </div>
            @else
            <div class="cost-breakdown">
                <h3>Project Scope</h3>
                <div class="cost-item">
                    <span class="cost-label">Total Estimated Hours:</span>
                    <span class="cost-value">{{ $quoteData['total_hours'] }} hours</span>
                </div>
                <div class="cost-item">
                    <span class="cost-label">Total Tasks:</span>
                    <span class="cost-value">{{ count($quoteData['project']->work_plan ?? []) }}</span>
                </div>
                <p style="text-align: center; color: #6c757d; margin-top: 20px; font-style: italic;">
                    Pricing details are available upon request. Please contact us for a detailed quote.
                </p>
            </div>
            @endif
        </div>
        
        <div class="quote-footer">
            <div class="validity-info">
                Quote generated on {{ $quoteData['generatedAt']->format('M d, Y \a\t g:i A') }}<br>
                Valid until {{ $quoteData['validUntil']->format('M d, Y') }}
                @if($excludePricing)
                <br><small style="color: #6c757d;">(Pricing details excluded)</small>
                @endif
            </div>
            <button class="print-button" onclick="window.print()">Print Quote</button>
        </div>
    </div>
</body>
</html>

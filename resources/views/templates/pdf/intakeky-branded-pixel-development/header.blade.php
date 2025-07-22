<style>
    .header {
      border-bottom: 3px solid #e24149;
      min-height: 60px;
      padding: 0 10px 0 10px;  
      width: calc(100% - 40px);
      margin: 0 20px 0 20px;
      box-sizing: border-box;
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    }
    
    .logo-container {
      display: flex;
      align-items: center;
      gap: 12px;
      height: 30px;
    }
    
    .logo-container img {
      height: 30px;
      width: auto;
    }
    
    .company-info {
      display: flex;
      flex-direction: column;
    }
    
    .company-name {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
      font-size: 18px;
      font-weight: 700;
      color: #e24149;
      letter-spacing: -0.025em;
      margin: 0;
      line-height: 1.2;
    }
    
    .company-subtitle {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
      font-size: 11px;
      font-weight: 500;
      color: #64748b;
      margin: 0;
      line-height: 1.2;
    }
    
    .report-title {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
      font-size: 12px;
      font-weight: 600;
      color: #334155;
      margin: 0;
    }
  </style>
  <div class="header">
    <div class="logo-container">
      @inlinedImage(public_path('storage/tennant-logos/pixel-development.png'), 'logo')
      </div>
    <div class="report-title">{{ $title ?? 'Project Intake Report' }}</div>
  </div>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <style>
    @page {
      size: A4;
      margin-top: 100px;
      margin-bottom: 80px;
    }

    body {
      font-family: 'Inter', 'Segoe UI', 'Roboto', sans-serif;
      font-size: 13px;
      color: #1f2937;
      line-height: 1.8;
      background-color: #ffffff;
      margin: 0;
      padding: 0;
    }

    .content {
      margin-top: 100px !important;
      margin-left: 56px;
      margin-right: 56px;
    }

    h1, h2, h3, h4 {
      color: #111827;
      font-weight: 800;
      line-height: 1.3;
      margin-top: 2.5rem;
      margin-bottom: 1.25rem;
    }

    h1 {
      font-size: 30px;
      border-bottom: 4px solid #e14048;
      padding-bottom: 0.5rem;
    }

    h2 {
      font-size: 24px;
      border-left: 4px solid #e14048;
      padding-left: 0.75rem;
    }

    h3 {
      font-size: 18px;
      color: #374151;
    }

    h4 {
      font-size: 16px;
      color: #4b5563;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin: 1.5rem 0 2rem;
      font-size: 12.5px;
      box-shadow: 0 0 0 1px #e5e7eb;
    }

    th {
      background-color: #f3f4f6;
      padding: 10px 12px;
      text-align: left;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 11px;
      border-bottom: 1px solid #d1d5db;
    }

    td {
      padding: 10px 12px;
      border-bottom: 1px solid #e5e7eb;
    }

    tr:nth-child(even) {
      background-color: #fafafa;
    }

    p {
      margin-bottom: 1.25rem;
      font-size: 13.5px;
    }

    ul {
      list-style: none;
      margin-left: 0;
      padding-left: 1.25rem;
      margin-bottom: 1.5rem;
    }

    ul li {
      position: relative;
      padding-left: 1rem;
      margin-bottom: 0.75rem;
    }

    ul li::before {
      content: '';
      position: absolute;
      top: 0.5rem;
      left: 0;
      width: 6px;
      height: 6px;
      background-color: #e14048;
      border-radius: 50%;
    }

    strong, b {
      color: #1f2937;
      font-weight: 700;
    }

    blockquote {
      margin: 2rem 0;
      padding: 1rem 1.5rem;
      background-color: #fef3c7;
      border-left: 6px solid #f59e0b;
      font-style: italic;
      color: #78350f;
    }

    .section {
      margin-top: 3rem;
      margin-bottom: 3rem;
      padding: 1.5rem;
      background-color: #f9fafb;
      border-radius: 0.5rem;
      border-left: 5px solid #3b82f6;
    }

    .highlight {
      background-color: #ecfdf5;
      border-left: 5px solid #10b981;
      padding: 1rem 1.5rem;
      margin: 2rem 0;
    }

    hr {
      border: none;
      height: 1px;
      background-color: #e5e7eb;
      margin: 2rem 0;
    }

    .header, .footer {
      position: fixed;
      left: 0;
      right: 0;
      color: #6b7280;
    }

    .header {
      top: 0;
      background-color: #e14048;
      color: #fff;
      padding: 1rem 2rem;
      font-size: 16px;
      font-weight: bold;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .footer {
      bottom: 0;
      height: 60px;
      font-size: 11px;
      text-align: center;
      color: #9ca3af;
      background-color: #f9fafb;
      border-top: 1px solid #e5e7eb;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* diagram image is a bit too large, so we need to scale it down */
    .diagram-image {
      width: 50%;
      height: auto;
    }



    .signature-page-break {
  page-break-before: always;
}

.signature-container {
  height: 100vh;
  position: relative;
  padding: 0 56px;
  box-sizing: border-box;
}

.signature-wrapper {
  position: absolute;
  bottom: 100px; /* 80px footer + 20px spacing */
  left: 0;
  right: 0;
  display: flex;
  justify-content: space-between;
}

.signature-column {
  width: 45%;
  text-align: center;
}

.signature-label {
  font-weight: bold;
  font-size: 14px;
  color: #1f2937;
}

.signature-image img {
  max-height: 60px;
  margin-bottom: 0.5rem;
}

.signature-placeholder {
  height: 60px;
  width: 100%;
  background-color: #f3f4f6;
  border: 1px dashed #d1d5db;
  margin-bottom: 0.5rem;
}

.signature-line {
  width: 100%;
  border-top: 2px solid #e14048;
  margin: 1rem 0 0.5rem;
}

.signature-date {
  font-size: 11px;
  color: #6b7280;
}




  </style>
</head>
<body>
  <div class="content">
    @if(isset($content))
    {!! $content !!}
    @endif
    @if (isset($diagrams) && !empty($diagrams))
      <h2>{{ $diagram_title }}</h2>

      @foreach ($diagrams as $diagram)
        <h3>{{ $diagram['title'] }}</h3>
        <p>{{ $diagram['subtitle'] }}</p>
        <img class="diagram-image" src="{{ public_path($diagram['svg_path']) }}" alt="{{ $diagram['title'] }}">
      @endforeach
    @endif
    <div class="signature-page-break">
      <div class="signature-container">
        <div class="signature-wrapper">
          <!-- Left -->
          <div class="signature-column">
            <div class="signature-label">Pixel Development</div>
            <div class="signature-image">
             
                <img src="{{ public_path('storage/signatures/pixel-development.png') }}" alt="Agency Signature">
              
            </div>
            <div class="signature-line"></div>
            <div class="signature-date">
      
                Ondertekend op {{ \Carbon\Carbon::parse(now())->format('d-m-Y') }}
    
             
            </div>
          </div>
    
          <!-- Right -->
          <div class="signature-column">
            <div class="signature-label">Klant</div>
            <div class="signature-image">
              @if(isset($client_signature))
                <img src="{{ public_path($client_signature) }}" alt="Client Signature">
              @else
                <div class="signature-placeholder"></div>
              @endif
            </div>
            <div class="signature-line"></div>
            <div class="signature-date">
              @if(isset($client_signed_at))
                Ondertekend op {{ \Carbon\Carbon::parse($client_signed_at)->format('d-m-Y') }}
              @else
                Nog niet ondertekend
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>
    
    
  </div>
</body>
</html>

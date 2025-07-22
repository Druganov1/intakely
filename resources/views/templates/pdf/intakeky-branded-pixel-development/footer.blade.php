<style>
    .footer {
      width: 100%;
      height: 50px; /* total height */
      box-sizing: border-box;
      font-size: 10px;
      display: flex;
      flex-direction: column;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
  
    .footer-line {
      height: 3px;
      background-color: #e24149 !important;
      width: calc(100% - 40px);
      margin: 0 20px;
      flex-shrink: 0;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
  
    .footer-content {
  position: relative;
  height: 42px;
  width: 100%;
  box-sizing: border-box;
  padding: 0 12px;
}

.footer-text {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, 49%); /* <-- adjust from -50% to -48% */
  white-space: nowrap;
}

.pagination {
  position: absolute;
  top: 50%;
  right: 12px;
  transform: translate(-50%, 49%); /* <-- adjust from -50% to -48% */
  white-space: nowrap;
}

.footer-text a {
  color: #e24149;
  text-decoration: none;
}


  </style>
  
  <div class="footer">
    <div class="footer-line"></div>
    <div class="footer-content">
      <div class="footer-text">This document was generated with <a href="https://intakely.com" target="_blank">Intakely</a> • Generated on {{ now()->format('F j, Y') }}</div>
      <div class="pagination">Page @pageNumber of @totalPages</div>
    </div>
  </div>
  
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Invoice Generator</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">

  <!-- Google Fonts: Jost (English & Numbers) + IBM Plex Sans Thai (Thai) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@300;400;500;600;700&family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            // วาง Jost ไว้ก่อนเพื่อให้ภาษาอังกฤษและตัวเลขใช้ Jost และภาษาไทยใช้ IBM Plex Sans Thai อัตโนมัติ
            sans: ['"Jost"', '"IBM Plex Sans Thai"', 'sans-serif'],
            display: ['"Jost"', '"IBM Plex Sans Thai"', 'sans-serif'],
          },
          colors: {
            brand: {
              50: '#eef2ff',
              100: '#e0e7ff',
              500: '#6366f1',
              600: '#4f46e5',
              700: '#4338ca',
              900: '#312e81',
            }
          }
        }
      }
    }
  </script>

  <!-- Libraries: html2canvas, jsPDF, Lucide Icons, Google Identity Services -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://accounts.google.com/gsi/client" async defer></script>

  <style>
    /* ตั้งค่าฟอนต์หลักและการเรนเดอร์ตัวอักษรให้คมชัด */
    body {
      font-family: 'Jost', 'IBM Plex Sans Thai', sans-serif;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    /* ตกแต่ง Scrollbar */
    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    ::-webkit-scrollbar-track {
      background: #f1f5f9;
    }
    ::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 9999px;
    }
    ::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }

    /* กำหนดขนาดกระดาษ A4 มาตรฐานสำหรับการพรีวิวและส่งออก (96 DPI = 794 x 1123 px) */
    .a4-paper {
      width: 794px;
      min-height: 1123px;
      background: #ffffff;
      box-sizing: border-box;
      font-family: 'Jost', 'IBM Plex Sans Thai', sans-serif;
    }

    /* คอนเทนเนอร์ย่อขนาด A4 ให้พอดีหน้าจอในโหมดพรีวิวโดยไม่เกิดการล้น */
    #preview-scale-wrapper {
      transform-origin: top center;
      transition: transform 0.15s ease-out;
    }

    /* รองรับการสั่งพิมพ์โดยตรง (Ctrl+P) */
    @media print {
      body * {
        visibility: hidden;
      }
      #invoice-paper, #invoice-paper * {
        visibility: visible;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      #invoice-paper {
        position: absolute;
        left: 0;
        top: 0;
        width: 210mm !important;
        min-height: 297mm !important;
        box-shadow: none !important;
        margin: 0 !important;
      }
    }
  </style>
</head>
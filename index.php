<!DOCTYPE html>
<html lang="th">

<?php include 'inc/inc_headTag.php';?>

<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">

  <!-- =====================================================================
       TOP NAVIGATION BAR
       ===================================================================== -->
  <header class="sticky top-0 z-30 bg-white/90 backdrop-blur-md border-b border-slate-200 shadow-sm">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      <!-- Brand -->
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-sm">
          <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
        </div>
        <div>
          <h1 class="font-semibold text-base sm:text-lg leading-tight tracking-tight text-slate-900">
            Invoice Generator
          </h1>
          <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block">
            ระบบออกใบแจ้งหนี้
          </p>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center gap-2">
        <!-- Google Drive Status Button -->
        <button onclick="openDriveModal()" id="drive-status-btn"
          class="flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs sm:text-sm font-medium text-slate-700 transition">
          <span id="drive-dot" class="w-2 h-2 rounded-full bg-slate-300"></span>
          <i data-lucide="hard-drive" class="w-4 h-4 text-slate-500"></i>
          <span id="drive-status-text" class="hidden md:inline">เชื่อมต่อ Google Drive</span>
        </button>

        <!-- History Button -->
        <button onclick="openHistoryModal()"
          class="flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs sm:text-sm font-medium text-slate-700 transition">
          <i data-lucide="folder-clock" class="w-4 h-4 text-indigo-600"></i>
          <span class="hidden sm:inline">ประวัติใบแจ้งหนี้</span>
        </button>

        <!-- Save Button -->
        <button onclick="saveCurrentInvoice()"
          class="flex items-center gap-2 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-medium shadow-sm transition">
          <i data-lucide="save" class="w-4 h-4"></i>
          <span class="hidden sm:inline">บันทึก</span>
        </button>

        <!-- Export PNG -->
        <button onclick="exportInvoice('png')"
          class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-medium shadow-sm transition"
          title="บันทึกเป็นรูปภาพ PNG">
          <i data-lucide="image" class="w-4 h-4"></i>
          <span class="hidden lg:inline">PNG</span>
        </button>

        <!-- Export PDF -->
        <button onclick="exportInvoice('pdf')"
          class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-medium shadow-sm transition"
          title="บันทึกเป็นไฟล์ PDF (A4)">
          <i data-lucide="file-down" class="w-4 h-4"></i>
          <span class="hidden lg:inline">PDF</span>
        </button>
      </div>
    </div>

    <!-- Mobile View Switcher (แสดงเฉพาะจอมือถือ/แท็บเล็ต) -->
    <div class="xl:hidden flex border-t border-slate-200 bg-slate-50 p-1.5 gap-1.5">
      <button id="tab-editor-btn" onclick="switchMobileTab('editor')"
        class="flex-1 py-2 text-sm font-medium rounded-lg bg-white text-slate-900 shadow-sm transition">
        แก้ไขข้อมูล
      </button>
      <button id="tab-preview-btn" onclick="switchMobileTab('preview')"
        class="flex-1 py-2 text-sm font-medium rounded-lg text-slate-600 hover:text-slate-900 transition">
        ดูตัวอย่างเอกสาร (A4)
      </button>
    </div>
  </header>

  <!-- =====================================================================
       MAIN WORKSPACE (2 COLUMNS ON DESKTOP)
       ===================================================================== -->
  <main class="flex-1 max-w-[1600px] w-full mx-auto p-4 sm:p-6 grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

    <!-- LEFT COLUMN: EDITOR FORM -->
    <section id="editor-panel" class="xl:col-span-5 space-y-5">

      <!-- 1. Document Type & Theme -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
            <i data-lucide="sliders-horizontal" class="w-4 h-4 text-indigo-600"></i>
            ตั้งค่าเอกสาร
          </h2>
          <button onclick="resetNewInvoice()" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
            สร้างใบใหม่
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">ประเภทเอกสาร</label>
            <select id="doc-type" onchange="updateStateFromForm()"
              class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
              <option value="INVOICE|ใบแจ้งหนี้">ใบแจ้งหนี้ (INVOICE)</option>
              <option value="TAX INVOICE|ใบกำกับภาษี / ใบแจ้งหนี้">ใบกำกับภาษี / ใบแจ้งหนี้</option>
              <option value="RECEIPT|ใบเสร็จรับเงิน">ใบเสร็จรับเงิน (RECEIPT)</option>
              <option value="QUOTATION|ใบเสนอราคา">ใบเสนอราคา (QUOTATION)</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">สีธีมเอกสาร</label>
            <div class="flex flex-wrap items-center gap-2 pt-1">
              <button type="button" onclick="setAccentColor('#1e293b')" class="w-6 h-6 rounded-full bg-slate-800 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#1e293b" title="Slate"></button>
              <button type="button" onclick="setAccentColor('#4f46e5')" class="w-6 h-6 rounded-full bg-indigo-600 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#4f46e5" title="Indigo"></button>
              <button type="button" onclick="setAccentColor('#1d4ed8')" class="w-6 h-6 rounded-full bg-blue-700 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#1d4ed8" title="Blue"></button>
              <button type="button" onclick="setAccentColor('#0f766e')" class="w-6 h-6 rounded-full bg-teal-700 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#0f766e" title="Teal"></button>
              <button type="button" onclick="setAccentColor('#047857')" class="w-6 h-6 rounded-full bg-emerald-700 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#047857" title="Emerald"></button>
              <button type="button" onclick="setAccentColor('#7e22ce')" class="w-6 h-6 rounded-full bg-purple-700 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#7e22ce" title="Purple"></button>
              <button type="button" onclick="setAccentColor('#be123c')" class="w-6 h-6 rounded-full bg-rose-700 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#be123c" title="Rose"></button>
              <button type="button" onclick="setAccentColor('#b45309')" class="w-6 h-6 rounded-full bg-amber-700 ring-2 ring-offset-2 ring-transparent hover:scale-110 transition color-swatch" data-color="#b45309" title="Amber"></button>
              <!-- ปุ่มเลือกสีเอง (Custom Color Picker) -->
              <label id="custom-color-label" class="relative inline-flex items-center gap-1.5 pl-1.5 pr-2.5 py-0.5 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition ring-2 ring-offset-1 ring-transparent" title="เลือกสีที่ต้องการเอง">
                <span id="custom-color-dot" class="w-4 h-4 rounded-full border border-black/10 shrink-0" style="background: conic-gradient(from 0deg, #ef4444, #f59e0b, #10b981, #3b82f6, #8b5cf6, #ef4444);"></span>
                <span id="custom-color-hex" class="text-[11px] font-medium text-slate-600">เลือกสีเอง</span>
                <input type="color" id="custom-accent-color" value="#1e293b" oninput="setAccentColor(this.value)" class="opacity-0 absolute inset-0 w-full h-full cursor-pointer" />
              </label>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่เอกสาร</label>
            <input type="text" id="doc-number" oninput="updateStateFromForm()"
              class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none font-medium" />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">วันที่ออกเอกสาร</label>
            <input type="date" id="doc-date" onchange="updateStateFromForm()"
              class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">ครบกำหนดชำระ</label>
            <input type="date" id="doc-due-date" onchange="updateStateFromForm()"
              class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
          </div>
        </div>
      </div>

      <!-- 2. Issuer (From) & Logo -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
            <i data-lucide="building-2" class="w-4 h-4 text-indigo-600"></i>
            ข้อมูลผู้ออกเอกสาร (ผู้ขาย / ฟรีแลนซ์)
          </h2>
          <button onclick="saveIssuerDefaults()" class="text-xs font-medium text-slate-500 hover:text-indigo-600 transition">
            จำค่านี้ไว้ใช้ครั้งถัดไป
          </button>
        </div>

        <!-- Logo Upload -->
        <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-dashed border-slate-300">
          <div id="logo-thumb-wrap" class="w-12 h-12 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
            <i data-lucide="image-plus" class="w-5 h-5 text-slate-400"></i>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-medium text-slate-700">โลโก้บริษัท / แบรนด์ (ไม่บังคับ)</p>
            <p class="text-[11px] text-slate-500">รองรับ PNG, JPG ขนาดไม่เกิน 2MB</p>
          </div>
          <div class="flex items-center gap-1.5">
            <label class="cursor-pointer px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700 transition">
              เลือกไฟล์
              <input type="file" id="logo-input" accept="image/*" class="hidden" onchange="handleLogoUpload(event)" />
            </label>
            <button id="remove-logo-btn" onclick="removeLogo()" class="hidden p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition" title="ลบโลโก้">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <input type="text" id="issuer-name" placeholder="ชื่อบริษัท / ชื่อ-นามสกุล ผู้ออกเอกสาร" oninput="updateStateFromForm()"
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
        <textarea id="issuer-address" rows="2" placeholder="ที่อยู่สำนักงาน / ที่อยู่ตามบัตรประชาชน" oninput="updateStateFromForm()"
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none resize-none"></textarea>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <input type="text" id="issuer-tax" placeholder="เลขประจำตัวผู้เสียภาษี (13 หลัก)" oninput="updateStateFromForm()"
            class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
          <input type="text" id="issuer-contact" placeholder="เบอร์โทร / อีเมล" oninput="updateStateFromForm()"
            class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
        </div>
      </div>

      <!-- 3. Client (Bill To) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
        <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
          <i data-lucide="user-check" class="w-4 h-4 text-indigo-600"></i>
          ข้อมูลลูกค้า (Bill To)
        </h2>
        <input type="text" id="client-name" placeholder="ชื่อบริษัทลูกค้า / ชื่อ-นามสกุล" oninput="updateStateFromForm()"
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
        <textarea id="client-address" rows="2" placeholder="ที่อยู่ลูกค้า" oninput="updateStateFromForm()"
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none resize-none"></textarea>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <input type="text" id="client-tax" placeholder="เลขประจำตัวผู้เสียภาษีลูกค้า" oninput="updateStateFromForm()"
            class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
          <input type="text" id="client-contact" placeholder="ผู้ติดต่อ / เบอร์โทร" oninput="updateStateFromForm()"
            class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
        </div>
      </div>

      <!-- 4. Line Items -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
            <i data-lucide="list-ordered" class="w-4 h-4 text-indigo-600"></i>
            รายการสินค้า / บริการ
          </h2>
          <button onclick="addItemRow()"
            class="flex items-center gap-1 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            เพิ่มรายการ
          </button>
        </div>

        <div id="items-editor-list" class="space-y-3">
          <!-- Dynamic item rows will be rendered here -->
        </div>
      </div>

      <!-- 5. Tax, Withholding Tax 3%, Discount -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
          <i data-lucide="calculator" class="w-4 h-4 text-indigo-600"></i>
          ภาษีและส่วนลด
        </h2>

        <!-- Withholding Tax 3% Prominent Toggle -->
        <label class="flex items-center justify-between p-3.5 rounded-xl border-2 border-indigo-100 bg-indigo-50/50 cursor-pointer hover:bg-indigo-50 transition">
          <div class="pr-3">
            <div class="text-sm font-semibold text-slate-900 flex items-center gap-2">
              หักภาษี ณ ที่จ่าย 3%
              <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-indigo-600 text-white">WHT 3%</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">คำนวณ 3% จากยอดก่อนภาษีมูลค่าเพิ่ม (ค่าบริการ / จ้างทำของ)</p>
          </div>
          <input type="checkbox" id="opt-wht" onchange="updateStateFromForm()"
            class="w-5 h-5 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer accent-indigo-600" />
        </label>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <!-- VAT 7% Toggle -->
          <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition">
            <div>
              <div class="text-sm font-medium text-slate-800">ภาษีมูลค่าเพิ่ม 7%</div>
              <p class="text-[11px] text-slate-500">VAT 7% (กรณีจดทะเบียน)</p>
            </div>
            <input type="checkbox" id="opt-vat" onchange="updateStateFromForm()"
              class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer accent-indigo-600" />
          </label>

          <!-- Discount -->
          <div class="p-3 rounded-xl border border-slate-200">
            <label class="block text-xs font-medium text-slate-600 mb-1">ส่วนลดพิเศษ (บาท)</label>
            <input type="number" id="opt-discount" min="0" step="0.01" value="0" oninput="updateStateFromForm()"
              class="w-full px-2.5 py-1 text-sm rounded-lg border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none text-right font-medium" />
          </div>
        </div>
      </div>

      <!-- 6. Payment Details & Signer -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
        <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
          <i data-lucide="landmark" class="w-4 h-4 text-indigo-600"></i>
          ข้อมูลการชำระเงิน & หมายเหตุ
        </h2>
        <textarea id="payment-info" rows="3" placeholder="เช่น ธนาคารกสิกรไทย สาขาสยาม&#10;เลขที่บัญชี: 012-3-45678-9&#10;ชื่อบัญชี: บริษัท ตัวอย่าง จำกัด" oninput="updateStateFromForm()"
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none"></textarea>
        <input type="text" id="doc-note" placeholder="หมายเหตุเพิ่มเติม (เช่น กรุณาส่งหลักฐานการโอนเงินมาที่อีเมล...)" oninput="updateStateFromForm()"
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
      </div>

    </section>

    <!-- RIGHT COLUMN: LIVE A4 PREVIEW -->
    <section id="preview-panel" class="xl:col-span-7 hidden xl:block">
      <div class="sticky top-20">
        <!-- Preview Toolbar -->
        <div class="flex items-center justify-between mb-3 px-1">
          <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
            <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
            ตัวอย่างเอกสารจริง (A4 Portrait · 210 × 297 mm)
          </div>
          <div class="flex items-center gap-2">
            <button onclick="window.print()" class="text-xs font-medium text-slate-600 hover:text-slate-900 flex items-center gap-1 px-2.5 py-1 rounded-lg hover:bg-slate-200/70 transition">
              <i data-lucide="printer" class="w-3.5 h-3.5"></i>
              สั่งพิมพ์
            </button>
          </div>
        </div>

        <!-- Viewport-fitted A4 Container -->
        <div id="preview-outer-container" class="w-full overflow-hidden flex justify-center pb-8">
          <div id="preview-scale-wrapper">

            <!-- =========================================================
                 ACTUAL A4 INVOICE PAPER (CAPTURED FOR PNG & PDF)
                 ========================================================= -->
            <div id="invoice-paper" class="a4-paper shadow-xl rounded-sm p-[48px] flex flex-col justify-between text-slate-800 relative">

              <!-- Top Accent Bar -->
              <div id="pv-accent-bar" class="absolute top-0 left-0 right-0 h-2 bg-slate-800"></div>

              <div>
                <!-- Header Section -->
                <div class="flex justify-between items-start gap-6 pb-7 border-b border-slate-200">
                  <!-- Issuer Info + Logo -->
                  <div class="w-[56%] min-w-0">
                    <div id="pv-logo-container" class="hidden mb-3">
                      <img id="pv-logo-img" src="" alt="Logo" class="max-h-14 max-w-[180px] object-contain" />
                    </div>
                    <h2 id="pv-issuer-name" class="text-xl font-bold text-slate-900 leading-snug"></h2>
                    <p id="pv-issuer-address" class="text-[13px] text-slate-600 whitespace-pre-line leading-relaxed mt-1"></p>
                    <div class="mt-2 space-y-0.5 text-[12.5px] text-slate-500">
                      <p id="pv-issuer-tax-wrap" class="hidden">เลขประจำตัวผู้เสียภาษี: <span id="pv-issuer-tax" class="font-medium text-slate-700"></span></p>
                      <p id="pv-issuer-contact-wrap" class="hidden">ติดต่อ: <span id="pv-issuer-contact" class="text-slate-700"></span></p>
                    </div>
                  </div>

                  <!-- Document Title & Meta -->
                  <div class="w-[41%] shrink-0 text-right">
                    <div id="pv-doc-en" class="text-[32px] font-bold tracking-[0.06em] leading-none text-slate-800 uppercase">INVOICE</div>

                    <div class="mt-5 block w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-[13px] text-left">
                      <div class="flex justify-between items-center mb-1.5">
                        <span class="text-slate-500">เลขที่เอกสาร</span>
                        <span id="pv-doc-number" class="font-semibold text-slate-900 tracking-wide"></span>
                      </div>
                      <div class="flex justify-between items-center mb-1.5">
                        <span class="text-slate-500">วันที่ออกเอกสาร</span>
                        <span id="pv-doc-date" class="font-medium text-slate-800"></span>
                      </div>
                      <div class="flex justify-between items-center">
                        <span class="text-slate-500">ครบกำหนดชำระ</span>
                        <span id="pv-doc-due-date" class="font-medium text-slate-800"></span>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Client Info (Bill To) -->
                <div class="py-6 border-b border-slate-100">
                  <div class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-400 mb-1.5">
                    ลูกค้า / BILL TO
                  </div>
                  <h3 id="pv-client-name" class="text-[16px] font-semibold text-slate-900 leading-snug"></h3>
                  <p id="pv-client-address" class="text-[13px] text-slate-600 whitespace-pre-line leading-relaxed mt-1 max-w-[85%]"></p>
                  <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-[12.5px] text-slate-500">
                    <p id="pv-client-tax-wrap" class="hidden">เลขประจำตัวผู้เสียภาษี: <span id="pv-client-tax" class="font-medium text-slate-700"></span></p>
                    <p id="pv-client-contact-wrap" class="hidden">ติดต่อ: <span id="pv-client-contact" class="text-slate-700"></span></p>
                  </div>
                </div>

                <!-- Items Table -->
                <div class="mt-6">
                  <table class="w-full border-collapse text-[13px]">
                    <thead>
                      <tr id="pv-table-header" class="bg-slate-800 text-white">
                        <th class="py-2.5 px-3 text-center font-medium w-[44px] rounded-tl-md">#</th>
                        <th class="py-2.5 px-3 text-left font-medium">รายการสินค้า / บริการ (Description)</th>
                        <th class="py-2.5 px-3 text-right font-medium w-[68px]">จำนวน</th>
                        <th class="py-2.5 px-3 text-center font-medium w-[68px]">หน่วย</th>
                        <th class="py-2.5 px-3 text-right font-medium w-[112px]">ราคา/หน่วย</th>
                        <th class="py-2.5 px-3 text-right font-medium w-[118px] rounded-tr-md">จำนวนเงิน</th>
                      </tr>
                    </thead>
                    <tbody id="pv-items-body" class="divide-y divide-slate-200 border-b border-slate-200">
                      <!-- Rendered dynamically -->
                    </tbody>
                  </table>
                </div>

                <!-- Summary & Thai Baht Text (Flexbox for reliable PNG/PDF export) -->
                <div class="mt-6 flex justify-between items-start gap-8">
                  <!-- Left: Thai Baht Text + Payment Info + Note -->
                  <div class="flex-1 min-w-0 space-y-4">
                    <!-- Thai Baht Text Box -->
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-3">
                      <div class="text-[11px] font-medium text-slate-500">
                        จำนวนเงินตัวอักษร <span id="pv-baht-label"></span>
                      </div>
                      <div id="pv-baht-text" class="text-[14px] font-semibold text-slate-900 mt-1"></div>
                    </div>

                    <!-- Payment Info -->
                    <div id="pv-payment-wrap" class="hidden pt-1">
                      <div class="text-[11.5px] font-semibold text-slate-500 uppercase tracking-wider mb-1">
                        ช่องทางการชำระเงิน / Payment Details
                      </div>
                      <p id="pv-payment-info" class="text-[12.5px] text-slate-700 whitespace-pre-line leading-relaxed"></p>
                    </div>

                    <!-- Note -->
                    <div id="pv-note-wrap" class="hidden">
                      <div class="text-[11.5px] font-semibold text-slate-500 mb-0.5">หมายเหตุ:</div>
                      <p id="pv-note" class="text-[12px] text-slate-600 whitespace-pre-line leading-relaxed"></p>
                    </div>
                  </div>

                  <!-- Right: Totals Breakdown -->
                  <div class="w-[270px] shrink-0 text-[13px] space-y-2">
                    <div class="flex justify-between items-center text-slate-600 px-1">
                      <span>รวมเป็นเงิน (Subtotal)</span>
                      <span id="pv-subtotal" class="font-medium text-slate-900">0.00</span>
                    </div>

                    <div id="pv-discount-row" class="hidden justify-between items-center text-rose-600 px-1">
                      <span>ส่วนลด (Discount)</span>
                      <span id="pv-discount" class="font-medium">-0.00</span>
                    </div>

                    <div id="pv-after-discount-row" class="hidden justify-between items-center text-slate-600 px-1 pt-1 border-t border-slate-100">
                      <span>ยอดหลังหักส่วนลด</span>
                      <span id="pv-after-discount" class="font-medium text-slate-900">0.00</span>
                    </div>

                    <div id="pv-vat-row" class="hidden justify-between items-center text-slate-600 px-1">
                      <span>ภาษีมูลค่าเพิ่ม 7% (VAT)</span>
                      <span id="pv-vat" class="font-medium text-slate-900">0.00</span>
                    </div>

                    <div id="pv-grand-total-row" class="hidden justify-between items-center text-slate-800 font-semibold px-1 pt-2 border-t border-slate-200">
                      <span>ยอดรวมทั้งสิ้น (Grand Total)</span>
                      <span id="pv-grand-total">0.00</span>
                    </div>

                    <div id="pv-wht-row" class="hidden justify-between items-center text-amber-700 px-1">
                      <span>หักภาษี ณ ที่จ่าย 3% (WHT)</span>
                      <span id="pv-wht" class="font-medium">-0.00</span>
                    </div>

                    <!-- Net Payable Highlight Box -->
                    <div id="pv-net-box" class="mt-2 bg-slate-800 text-white rounded-lg px-3.5 py-3 flex justify-between items-center">
                      <span class="text-[13px] font-medium">ยอดชำระสุทธิ (THB)</span>
                      <span id="pv-net-total" class="text-[17px] font-bold tracking-wide">0.00</span>
                    </div>
                  </div>
                </div>
              </div>

            </div>
            <!-- END ACTUAL A4 INVOICE PAPER -->

          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- =====================================================================
       MODAL: HISTORY (LOCAL STORAGE + GOOGLE DRIVE)
       ===================================================================== -->
  <div id="history-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
      <!-- Modal Header -->
      <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h3 class="text-base font-semibold text-slate-900">ประวัติใบแจ้งหนี้ที่บันทึกไว้</h3>
          <p class="text-xs text-slate-500">เลือกเอกสารเพื่อเรียกกลับมาดู แก้ไข หรือส่งออกใหม่</p>
        </div>
        <button onclick="closeModal('history-modal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Tabs & Search -->
      <div class="px-6 pt-4 pb-3 border-b border-slate-100 space-y-3">
        <div class="flex gap-2 bg-slate-100 p-1 rounded-xl">
          <button id="hist-tab-drive" onclick="switchHistoryTab('drive')"
            class="flex-1 py-2 text-xs sm:text-sm font-medium rounded-lg flex items-center justify-center gap-2 transition bg-white text-slate-900 shadow-sm">
            <i data-lucide="hard-drive" class="w-4 h-4 text-indigo-600"></i>
            Google Drive
          </button>
          <button id="hist-tab-local" onclick="switchHistoryTab('local')"
            class="flex-1 py-2 text-xs sm:text-sm font-medium rounded-lg flex items-center justify-center gap-2 transition text-slate-600 hover:text-slate-900">
            <i data-lucide="laptop" class="w-4 h-4"></i>
            ในเครื่อง (Local)
          </button>
        </div>

        <div class="relative">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input type="text" id="history-search" placeholder="ค้นหาเลขที่เอกสาร หรือ ชื่อลูกค้า..." oninput="renderHistoryList()"
            class="w-full pl-10 pr-4 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none" />
        </div>
      </div>

      <!-- List Container -->
      <div id="history-list-body" class="flex-1 overflow-y-auto p-6 space-y-3 bg-slate-50/50">
        <!-- Populated dynamically -->
      </div>
    </div>
  </div>

  <!-- =====================================================================
       MODAL: GOOGLE DRIVE CONFIGURATION & CONNECTION
       ===================================================================== -->
  <div id="drive-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <i data-lucide="hard-drive" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-slate-900">เชื่อมต่อ Google Drive</h3>
            <p class="text-xs text-slate-500">จัดเก็บและเรียกดูไฟล์ใบแจ้งหนี้ในโฟลเดอร์ส่วนตัว</p>
          </div>
        </div>
        <button onclick="closeModal('drive-modal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <div class="p-6 space-y-4 overflow-y-auto text-sm">
        <!-- Connection Status Banner -->
        <div id="drive-connected-box" class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <div>
              <p class="font-semibold text-emerald-900 text-sm">เชื่อมต่อ Google Drive แล้ว</p>
              <p class="text-xs text-emerald-700">บันทึกอัตโนมัติในโฟลเดอร์ <span class="font-semibold">Thai_Invoice_Studio</span></p>
            </div>
          </div>
          <button onclick="disconnectGoogleDrive()" class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 text-xs font-medium">
            ออกจากระบบ
          </button>
        </div>

        <!-- Client ID Input -->
        <div class="space-y-2">
          <label class="block text-xs font-semibold text-slate-700">Google OAuth 2.0 Client ID</label>
          <input type="text" id="gdrive-client-id" placeholder="xxxxxxxxxxxx-xxxxxxxxxxxxxxxx.apps.googleusercontent.com"
            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 outline-none font-mono text-xs" />
          <p class="text-xs text-slate-500">
            ระบบใช้สิทธิ์ <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">drive.file</code> เพื่อเข้าถึงเฉพาะไฟล์ใบแจ้งหนี้ที่สร้างจากเว็บนี้เท่านั้น ปลอดภัย 100%
          </p>
        </div>

        <button onclick="connectGoogleDrive()"
          class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm flex items-center justify-center gap-2 transition">
          <i data-lucide="log-in" class="w-4 h-4"></i>
          เข้าสู่ระบบและเชื่อมต่อ Google Drive
        </button>

        <!-- Setup Guide Accordion -->
        <details class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600">
          <summary class="font-semibold text-slate-800 cursor-pointer select-none">
            วิธีสร้าง Google Client ID ฟรี (ใช้เวลา 2 นาที)
          </summary>
          <ol class="list-decimal list-inside space-y-1.5 mt-3 leading-relaxed">
            <li>ไปที่ <span class="font-medium text-slate-800">console.cloud.google.com</span> และสร้าง Project ใหม่</li>
            <li>ไปที่เมนู <span class="font-medium text-slate-800">APIs & Services &gt; Library</span> ค้นหาและกด Enable <span class="font-medium text-indigo-700">Google Drive API</span></li>
            <li>ไปที่ <span class="font-medium text-slate-800">OAuth consent screen</span> เลือก External และเพิ่มอีเมลของคุณใน Test users</li>
            <li>ไปที่ <span class="font-medium text-slate-800">Credentials &gt; Create Credentials &gt; OAuth client ID</span> เลือกประเภท <span class="font-medium text-slate-800">Web application</span></li>
            <li>ใส่ URL เว็บนี้ในช่อง <span class="font-medium text-slate-800">Authorized JavaScript origins</span> แล้วคัดลอก Client ID มาวางด้านบน</li>
          </ol>
        </details>

        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-xs text-amber-800">
          <strong>หมายเหตุ:</strong> แม้ยังไม่ได้เชื่อมต่อ Google Drive คุณสามารถกด <strong>"บันทึก"</strong> เพื่อเก็บประวัติใบแจ้งหนี้ไว้ในเครื่อง (Local Storage) และเรียกดูย้อนหลังได้ทันที
        </div>
      </div>
    </div>
  </div>

  <!-- =====================================================================
       CUSTOM CONFIRM MODAL (แทนที่ confirm() ของเบราว์เซอร์)
       ===================================================================== -->
  <div id="confirm-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6 space-y-4">
      <h4 id="confirm-title" class="text-base font-semibold text-slate-900">ยืนยันการทำรายการ</h4>
      <p id="confirm-message" class="text-sm text-slate-600"></p>
      <div class="flex justify-end gap-2 pt-2">
        <button onclick="resolveConfirm(false)" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
          ยกเลิก
        </button>
        <button onclick="resolveConfirm(true)" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-sm font-medium text-white transition">
          ยืนยัน
        </button>
      </div>
    </div>
  </div>

  <!-- =====================================================================
       LOADING OVERLAY & TOAST NOTIFICATION
       ===================================================================== -->
  <div id="loading-overlay" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/40 backdrop-blur-xs">
    <div class="bg-white rounded-2xl px-6 py-5 shadow-xl flex items-center gap-3.5">
      <div class="w-5 h-5 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
      <span id="loading-text" class="text-sm font-medium text-slate-800">กำลังประมวลผล...</span>
    </div>
  </div>

  <div id="toast-container" class="fixed bottom-5 right-5 z-[80] flex flex-col gap-2 max-w-sm"></div>

  <!-- =====================================================================
       APPLICATION JAVASCRIPT
       ===================================================================== -->

  <?php include 'inc/inc_script.php';?>     
 
</body>
</html>
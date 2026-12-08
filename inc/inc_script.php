 <script>
    /* =========================================================================
       1. STATE & CONSTANTS
       ========================================================================= */
    const STORAGE_KEY_INVOICES = 'thai_invoice_studio_local_v1';
    const STORAGE_KEY_DEFAULTS = 'thai_invoice_studio_defaults_v1';
    const STORAGE_KEY_CLIENT_ID = 'thai_invoice_studio_gdrive_client_id';
    const DRIVE_FOLDER_NAME = 'Thai_Invoice_Studio';

    let invoiceState = createDefaultInvoice();
    let driveAccessToken = null;
    let driveFolderId = null;
    let driveFilesCache = [];
    let currentHistoryTab = 'local'; // 'drive' | 'local'
    let confirmCallback = null;

    /**
     * สร้างโครงสร้างข้อมูลใบแจ้งหนี้เริ่มต้น
     */
    function createDefaultInvoice() {
      const today = new Date();
      const due = new Date(today);
      due.setDate(due.getDate() + 14);

      const y = today.getFullYear();
      const m = String(today.getMonth() + 1).padStart(2, '0');
      const d = String(today.getDate()).padStart(2, '0');
      const rand = String(Math.floor(100 + Math.random() * 900));

      // โหลดข้อมูลผู้ออกเอกสารที่เคยบันทึกเป็นค่าเริ่มต้น
      let defaults = {};
      try {
        defaults = JSON.parse(localStorage.getItem(STORAGE_KEY_DEFAULTS) || '{}');
      } catch (e) { defaults = {}; }

      return {
        id: 'inv_' + Date.now(),
        driveFileId: null,
        docType: 'INVOICE|ใบแจ้งหนี้',
        accentColor: defaults.accentColor || '#1e293b',
        docNumber: `INV-${y}${m}-${rand}`,
        docDate: `${y}-${m}-${d}`,
        docDueDate: due.toISOString().split('T')[0],
        logo: defaults.logo || '',
        issuer: {
          name: defaults.name || 'บริษัท ครีเอทีฟ สตูดิโอ จำกัด',
          address: defaults.address || '123 อาคารสาทรสแควร์ ชั้น 12 แขวงสีลม เขตบางรัก กรุงเทพฯ 10500',
          tax: defaults.tax || '0105560012345',
          contact: defaults.contact || '02-123-4567 | hello@creativestudio.co.th'
        },
        client: {
          name: 'บริษัท ตัวอย่างลูกค้า จำกัด (สำนักงานใหญ่)',
          address: '456 ถนนสุขุมวิท แขวงคลองตัน เขตคลองเตย กรุงเทพฯ 10110',
          tax: '0105561098765',
          contact: 'คุณสมชาย ใจดี (081-234-5678)'
        },
        items: [
          { description: 'บริการออกแบบและพัฒนาเว็บไซต์ (UI/UX & Web Development)', qty: 1, unit: 'งาน', price: 210 }
        ],
        options: {
          wht: true,       // หักภาษี ณ ที่จ่าย 3%
          vat: false,      // ภาษีมูลค่าเพิ่ม 7%
          discount: 0
        },
        paymentInfo: defaults.paymentInfo || 'ธนาคารกสิกรไทย (KBANK)\nเลขที่บัญชี: 012-3-45678-9\nชื่อบัญชี: บริษัท ครีเอทีฟ สตูดิโอ จำกัด',
        note: 'กรุณาส่งหลักฐานการโอนเงินและหนังสือรับรองหัก ณ ที่จ่าย (ถ้ามี) กลับมาที่อีเมล',
        signerName: defaults.signerName || 'นางสาวพิมพ์ชนก สวัสดี'
      };
    }

    /* =========================================================================
       2. THAI BAHT TEXT ALGORITHM (แปลงตัวเลขเป็นตัวอักษรภาษาไทยมาตรฐาน)
       ========================================================================= */
    function numberToThaiBahtText(amount) {
      if (isNaN(amount) || amount === null) return 'ศูนย์บาทถ้วน';

      const isNegative = amount < 0;
      const absAmount = Math.abs(amount);
      // ปัดเศษทศนิยม 2 ตำแหน่งอย่างแม่นยำด้วยจำนวนเต็มสตางค์
      const totalSatang = Math.round(absAmount * 100);
      const baht = Math.floor(totalSatang / 100);
      const satang = totalSatang % 100;

      if (baht === 0 && satang === 0) return 'ศูนย์บาทถ้วน';

      const digits = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
      const positions = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

      // แปลงตัวเลขชุดละไม่เกิน 6 หลัก (รองรับหลักล้านขึ้นไป)
      function convertChunk(numStr) {
        let result = '';
        const len = numStr.length;
        for (let i = 0; i < len; i++) {
          const digit = parseInt(numStr[i], 10);
          const pos = len - i - 1;
          if (digit === 0) continue;

          if (pos === 1 && digit === 1) {
            result += 'สิบ';
          } else if (pos === 1 && digit === 2) {
            result += 'ยี่สิบ';
          } else if (pos === 0 && digit === 1 && len > 1 && parseInt(numStr.slice(0, len - 1), 10) > 0) {
            result += 'เอ็ด';
          } else {
            result += digits[digit] + positions[pos];
          }
        }
        return result;
      }

      function convertInteger(num) {
        const str = String(num);
        if (str.length <= 6) return convertChunk(str);

        // แบ่งกลุ่มละ 6 หลักจากขวาไปซ้าย
        const chunks = [];
        for (let i = str.length; i > 0; i -= 6) {
          chunks.unshift(str.slice(Math.max(0, i - 6), i));
        }

        let text = '';
        chunks.forEach((chunk, idx) => {
          const chunkVal = parseInt(chunk, 10);
          if (chunkVal > 0) {
            text += convertChunk(String(chunkVal));
          }
          if (idx < chunks.length - 1) {
            text += 'ล้าน';
          }
        });
        return text;
      }

      let output = isNegative ? 'ลบ' : '';
      if (baht > 0) {
        output += convertInteger(baht) + 'บาท';
      }
      if (satang === 0) {
        output += 'ถ้วน';
      } else {
        output += convertChunk(String(satang)) + 'สตางค์';
      }
      return output;
    }

    /* =========================================================================
       3. CALCULATIONS & FORMATTING HELPERS
       ========================================================================= */
    function calculateTotals(state) {
      const subtotal = state.items.reduce((sum, item) => {
        const q = parseFloat(item.qty) || 0;
        const p = parseFloat(item.price) || 0;
        return sum + (q * p);
      }, 0);

      const discount = Math.max(0, Math.min(subtotal, parseFloat(state.options.discount) || 0));
      const afterDiscount = Math.max(0, subtotal - discount);
      const vat = state.options.vat ? afterDiscount * 0.07 : 0;
      const grandTotal = afterDiscount + vat;
      // หักภาษี ณ ที่จ่าย 3% คำนวณจากยอดก่อน VAT (afterDiscount) ตามหลักสรรพากรไทย
      const wht = state.options.wht ? afterDiscount * 0.03 : 0;
      const netPayable = Math.max(0, grandTotal - wht);

      return { subtotal, discount, afterDiscount, vat, grandTotal, wht, netPayable };
    }

    function formatMoney(num) {
      return Number(num || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function formatThaiDate(dateStr) {
      if (!dateStr) return '-';
      const parts = dateStr.split('-');
      if (parts.length !== 3) return dateStr;
      const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
      const yearBE = parseInt(parts[0], 10) + 543;
      const monthIdx = parseInt(parts[1], 10) - 1;
      const day = parseInt(parts[2], 10);
      return `${day} ${months[monthIdx] || ''} ${yearBE}`;
    }

    /* =========================================================================
       4. UI RENDERING (FORM <-> STATE <-> A4 PREVIEW)
       ========================================================================= */
    function handleLogoUpload(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        showToast('ไฟล์โลโก้มีขนาดใหญ่เกิน 2MB กรุณาเลือกไฟล์ที่เล็กลง', 'warning');
        event.target.value = '';
        return;
      }
      const reader = new FileReader();
      reader.onload = (e) => {
        invoiceState.logo = e.target.result;
        updateLogoUI();
        renderPreview();
      };
      reader.readAsDataURL(file);
    }

    function removeLogo() {
      invoiceState.logo = '';
      const input = document.getElementById('logo-input');
      if (input) input.value = '';
      updateLogoUI();
      renderPreview();
    }

    function updateLogoUI() {
      const wrap = document.getElementById('logo-thumb-wrap');
      const removeBtn = document.getElementById('remove-logo-btn');
      if (!wrap || !removeBtn) return;

      if (invoiceState.logo) {
        wrap.innerHTML = `<img src="${invoiceState.logo}" alt="Logo" class="w-full h-full object-contain p-1" />`;
        removeBtn.classList.remove('hidden');
      } else {
        wrap.innerHTML = '<i data-lucide="image-plus" class="w-5 h-5 text-slate-400"></i>';
        removeBtn.classList.add('hidden');
        if (window.lucide) lucide.createIcons();
      }
    }

    function escapeHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function populateFormFromState() {
      document.getElementById('doc-type').value = invoiceState.docType || 'INVOICE|ใบแจ้งหนี้';
      document.getElementById('doc-number').value = invoiceState.docNumber || '';
      document.getElementById('doc-date').value = invoiceState.docDate || '';
      document.getElementById('doc-due-date').value = invoiceState.docDueDate || '';

      document.getElementById('issuer-name').value = invoiceState.issuer?.name || '';
      document.getElementById('issuer-address').value = invoiceState.issuer?.address || '';
      document.getElementById('issuer-tax').value = invoiceState.issuer?.tax || '';
      document.getElementById('issuer-contact').value = invoiceState.issuer?.contact || '';

      document.getElementById('client-name').value = invoiceState.client?.name || '';
      document.getElementById('client-address').value = invoiceState.client?.address || '';
      document.getElementById('client-tax').value = invoiceState.client?.tax || '';
      document.getElementById('client-contact').value = invoiceState.client?.contact || '';

      document.getElementById('opt-wht').checked = Boolean(invoiceState.options?.wht);
      document.getElementById('opt-vat').checked = Boolean(invoiceState.options?.vat);
      document.getElementById('opt-discount').value = invoiceState.options?.discount ?? 0;

      document.getElementById('payment-info').value = invoiceState.paymentInfo || '';
      document.getElementById('doc-note').value = invoiceState.note || '';

      updateLogoUI();
      updateColorSwatchUI(invoiceState.accentColor || '#1e293b');
      renderItemsEditor();
      renderPreview();
    }

    function updateStateFromForm() {
      invoiceState.docType = document.getElementById('doc-type').value;
      invoiceState.docNumber = document.getElementById('doc-number').value;
      invoiceState.docDate = document.getElementById('doc-date').value;
      invoiceState.docDueDate = document.getElementById('doc-due-date').value;

      invoiceState.issuer = {
        name: document.getElementById('issuer-name').value,
        address: document.getElementById('issuer-address').value,
        tax: document.getElementById('issuer-tax').value,
        contact: document.getElementById('issuer-contact').value
      };

      invoiceState.client = {
        name: document.getElementById('client-name').value,
        address: document.getElementById('client-address').value,
        tax: document.getElementById('client-tax').value,
        contact: document.getElementById('client-contact').value
      };

      invoiceState.options = {
        wht: document.getElementById('opt-wht').checked,
        vat: document.getElementById('opt-vat').checked,
        discount: parseFloat(document.getElementById('opt-discount').value) || 0
      };

      invoiceState.paymentInfo = document.getElementById('payment-info').value;
      invoiceState.note = document.getElementById('doc-note').value;

      renderPreview();
    }

    function setAccentColor(color) {
      invoiceState.accentColor = color;
      updateColorSwatchUI(color);
      renderPreview();
    }

    function updateColorSwatchUI(color) {
      const normalized = (color || '#1e293b').toLowerCase();
      let matchedPreset = false;

      document.querySelectorAll('.color-swatch').forEach((btn) => {
        const swatchColor = (btn.getAttribute('data-color') || '').toLowerCase();
        if (swatchColor === normalized) {
          matchedPreset = true;
          btn.classList.remove('ring-transparent');
          btn.classList.add('ring-slate-900', 'scale-110');
        } else {
          btn.classList.add('ring-transparent');
          btn.classList.remove('ring-slate-900', 'scale-110');
        }
      });

      const customInput = document.getElementById('custom-accent-color');
      const customLabel = document.getElementById('custom-color-label');
      const customDot = document.getElementById('custom-color-dot');
      const customHex = document.getElementById('custom-color-hex');

      if (customInput) customInput.value = normalized;
      if (customLabel && customDot && customHex) {
        if (!matchedPreset) {
          customLabel.classList.remove('ring-transparent');
          customLabel.classList.add('ring-slate-900', 'bg-white');
          customDot.style.background = normalized;
          customHex.textContent = normalized.toUpperCase();
        } else {
          customLabel.classList.add('ring-transparent');
          customLabel.classList.remove('ring-slate-900', 'bg-white');
          customDot.style.background = 'conic-gradient(from 0deg, #ef4444, #f59e0b, #10b981, #3b82f6, #8b5cf6, #ef4444)';
          customHex.textContent = 'เลือกสีเอง';
        }
      }
    }

    function renderItemsEditor() {
      const container = document.getElementById('items-editor-list');
      if (!container) return;

      container.innerHTML = invoiceState.items.map((item, idx) => `
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-500">รายการที่ ${idx + 1}</span>
            ${invoiceState.items.length > 1 ? `
              <button type="button" onclick="removeItemRow(${idx})" class="text-xs text-rose-500 hover:text-rose-700 flex items-center gap-1 transition">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                ลบ
              </button>
            ` : ''}
          </div>
          <input type="text" value="${escapeHtml(item.description)}" placeholder="รายละเอียดสินค้า / บริการ"
            oninput="updateItemField(${idx}, 'description', this.value)"
            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 bg-white focus:ring-2 focus:ring-indigo-500 outline-none" />
          <div class="grid grid-cols-3 gap-2">
            <div>
              <label class="block text-[11px] text-slate-500 mb-1">จำนวน</label>
              <input type="number" min="0" step="any" value="${item.qty}"
                oninput="updateItemField(${idx}, 'qty', this.value)"
                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-slate-200 bg-white focus:ring-2 focus:ring-indigo-500 outline-none text-right" />
            </div>
            <div>
              <label class="block text-[11px] text-slate-500 mb-1">หน่วย</label>
              <input type="text" value="${escapeHtml(item.unit)}" placeholder="งาน/ชิ้น"
                oninput="updateItemField(${idx}, 'unit', this.value)"
                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-slate-200 bg-white focus:ring-2 focus:ring-indigo-500 outline-none text-center" />
            </div>
            <div>
              <label class="block text-[11px] text-slate-500 mb-1">ราคา/หน่วย (บาท)</label>
              <input type="number" min="0" step="0.01" value="${item.price}"
                oninput="updateItemField(${idx}, 'price', this.value)"
                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-slate-200 bg-white focus:ring-2 focus:ring-indigo-500 outline-none text-right font-medium" />
            </div>
          </div>
        </div>
      `).join('');

      if (window.lucide) lucide.createIcons();
    }

    function addItemRow() {
      invoiceState.items.push({ description: '', qty: 1, unit: 'งาน', price: 0 });
      renderItemsEditor();
      renderPreview();
    }

    function removeItemRow(index) {
      if (invoiceState.items.length <= 1) return;
      invoiceState.items.splice(index, 1);
      renderItemsEditor();
      renderPreview();
    }

    function updateItemField(index, field, value) {
      if (!invoiceState.items[index]) return;
      if (field === 'qty' || field === 'price') {
        invoiceState.items[index][field] = parseFloat(value) || 0;
      } else {
        invoiceState.items[index][field] = value;
      }
      renderPreview();
    }

    function renderPreview() {
      const accent = invoiceState.accentColor || '#1e293b';

      // สีธีมเอกสาร
      document.getElementById('pv-accent-bar').style.backgroundColor = accent;
      document.getElementById('pv-doc-en').style.color = accent;
      document.getElementById('pv-table-header').style.backgroundColor = accent;
      document.getElementById('pv-net-box').style.backgroundColor = accent;

      // หัวข้อเอกสาร (ภาษาอังกฤษ)
      const [docEn] = (invoiceState.docType || 'INVOICE|ใบแจ้งหนี้').split('|');
      document.getElementById('pv-doc-en').textContent = docEn || 'INVOICE';

      // เลขที่และวันที่
      document.getElementById('pv-doc-number').textContent = invoiceState.docNumber || '-';
      document.getElementById('pv-doc-date').textContent = formatThaiDate(invoiceState.docDate);
      document.getElementById('pv-doc-due-date').textContent = formatThaiDate(invoiceState.docDueDate);

      // โลโก้
      const logoContainer = document.getElementById('pv-logo-container');
      const logoImg = document.getElementById('pv-logo-img');
      if (invoiceState.logo) {
        logoImg.src = invoiceState.logo;
        logoContainer.classList.remove('hidden');
      } else {
        logoImg.src = '';
        logoContainer.classList.add('hidden');
      }

      // ข้อมูลผู้ออกเอกสาร
      document.getElementById('pv-issuer-name').textContent = invoiceState.issuer?.name || 'ชื่อบริษัท / ผู้ออกเอกสาร';
      document.getElementById('pv-issuer-address').textContent = invoiceState.issuer?.address || '';

      const issuerTaxWrap = document.getElementById('pv-issuer-tax-wrap');
      if (invoiceState.issuer?.tax?.trim()) {
        document.getElementById('pv-issuer-tax').textContent = invoiceState.issuer.tax.trim();
        issuerTaxWrap.classList.remove('hidden');
      } else {
        issuerTaxWrap.classList.add('hidden');
      }

      const issuerContactWrap = document.getElementById('pv-issuer-contact-wrap');
      if (invoiceState.issuer?.contact?.trim()) {
        document.getElementById('pv-issuer-contact').textContent = invoiceState.issuer.contact.trim();
        issuerContactWrap.classList.remove('hidden');
      } else {
        issuerContactWrap.classList.add('hidden');
      }

      // ข้อมูลลูกค้า
      document.getElementById('pv-client-name').textContent = invoiceState.client?.name || 'ชื่อลูกค้า';
      document.getElementById('pv-client-address').textContent = invoiceState.client?.address || '';

      const clientTaxWrap = document.getElementById('pv-client-tax-wrap');
      if (invoiceState.client?.tax?.trim()) {
        document.getElementById('pv-client-tax').textContent = invoiceState.client.tax.trim();
        clientTaxWrap.classList.remove('hidden');
      } else {
        clientTaxWrap.classList.add('hidden');
      }

      const clientContactWrap = document.getElementById('pv-client-contact-wrap');
      if (invoiceState.client?.contact?.trim()) {
        document.getElementById('pv-client-contact').textContent = invoiceState.client.contact.trim();
        clientContactWrap.classList.remove('hidden');
      } else {
        clientContactWrap.classList.add('hidden');
      }

      // ตารางรายการสินค้า/บริการ
      const tbody = document.getElementById('pv-items-body');
      tbody.innerHTML = invoiceState.items.map((item, idx) => {
        const lineTotal = (parseFloat(item.qty) || 0) * (parseFloat(item.price) || 0);
        return `
          <tr>
            <td class="py-3 px-3 text-center text-slate-500 align-top">${idx + 1}</td>
            <td class="py-3 px-3 text-slate-800 align-top whitespace-pre-line">${escapeHtml(item.description || '-')}</td>
            <td class="py-3 px-3 text-right text-slate-700 align-top">${Number(item.qty || 0).toLocaleString('en-US')}</td>
            <td class="py-3 px-3 text-center text-slate-600 align-top">${escapeHtml(item.unit || '-')}</td>
            <td class="py-3 px-3 text-right text-slate-700 align-top">${formatMoney(item.price)}</td>
            <td class="py-3 px-3 text-right font-medium text-slate-900 align-top">${formatMoney(lineTotal)}</td>
          </tr>
        `;
      }).join('');

      // สรุปยอดเงินและภาษี
      const totals = calculateTotals(invoiceState);
      document.getElementById('pv-subtotal').textContent = formatMoney(totals.subtotal);

      const discountRow = document.getElementById('pv-discount-row');
      const afterDiscountRow = document.getElementById('pv-after-discount-row');
      if (totals.discount > 0) {
        document.getElementById('pv-discount').textContent = '-' + formatMoney(totals.discount);
        document.getElementById('pv-after-discount').textContent = formatMoney(totals.afterDiscount);
        discountRow.classList.remove('hidden');
        discountRow.classList.add('flex');
        afterDiscountRow.classList.remove('hidden');
        afterDiscountRow.classList.add('flex');
      } else {
        discountRow.classList.add('hidden');
        discountRow.classList.remove('flex');
        afterDiscountRow.classList.add('hidden');
        afterDiscountRow.classList.remove('flex');
      }

      const vatRow = document.getElementById('pv-vat-row');
      if (invoiceState.options?.vat) {
        document.getElementById('pv-vat').textContent = formatMoney(totals.vat);
        vatRow.classList.remove('hidden');
        vatRow.classList.add('flex');
      } else {
        vatRow.classList.add('hidden');
        vatRow.classList.remove('flex');
      }

      document.getElementById('pv-grand-total').textContent = formatMoney(totals.grandTotal);

      const whtRow = document.getElementById('pv-wht-row');
      const grandTotalRow = document.getElementById('pv-grand-total-row');
      if (invoiceState.options?.wht) {
        document.getElementById('pv-wht').textContent = '-' + formatMoney(totals.wht);
        whtRow.classList.remove('hidden');
        whtRow.classList.add('flex');
        grandTotalRow.classList.remove('hidden');
        grandTotalRow.classList.add('flex');
      } else {
        whtRow.classList.add('hidden');
        whtRow.classList.remove('flex');
        if (invoiceState.options?.vat || totals.discount > 0) {
          grandTotalRow.classList.remove('hidden');
          grandTotalRow.classList.add('flex');
        } else {
          grandTotalRow.classList.add('hidden');
          grandTotalRow.classList.remove('flex');
        }
      }

      document.getElementById('pv-net-total').textContent = formatMoney(totals.netPayable);

      // จำนวนเงินตัวอักษรภาษาไทย
      document.getElementById('pv-baht-label').textContent = invoiceState.options?.wht ? '(ยอดชำระสุทธิหลังหัก ณ ที่จ่าย)' : '(ยอดรวมสุทธิ)';
      document.getElementById('pv-baht-text').textContent = `( ${numberToThaiBahtText(totals.netPayable)} )`;

      // ข้อมูลการชำระเงินและหมายเหตุ
      const paymentWrap = document.getElementById('pv-payment-wrap');
      if (invoiceState.paymentInfo?.trim()) {
        document.getElementById('pv-payment-info').textContent = invoiceState.paymentInfo.trim();
        paymentWrap.classList.remove('hidden');
      } else {
        paymentWrap.classList.add('hidden');
      }

      const noteWrap = document.getElementById('pv-note-wrap');
      if (invoiceState.note?.trim()) {
        document.getElementById('pv-note').textContent = invoiceState.note.trim();
        noteWrap.classList.remove('hidden');
      } else {
        noteWrap.classList.add('hidden');
      }

      scalePreviewToFit();
    }

    function scalePreviewToFit() {
      const outer = document.getElementById('preview-outer-container');
      const wrapper = document.getElementById('preview-scale-wrapper');
      const paper = document.getElementById('invoice-paper');
      if (!outer || !wrapper || !paper) return;

      const availableWidth = outer.clientWidth;
      if (availableWidth <= 0) return;

      const paperWidth = 794;
      const scale = Math.min(1, availableWidth / paperWidth);
      wrapper.style.transform = `scale(${scale})`;

      // ปรับความสูงของกรอบนอกให้พอดีกับกระดาษที่ย่อขนาด
      const scaledHeight = paper.offsetHeight * scale;
      outer.style.height = `${scaledHeight + 32}px`;
    }

    function switchMobileTab(tab) {
      const editorPanel = document.getElementById('editor-panel');
      const previewPanel = document.getElementById('preview-panel');
      const tabEditorBtn = document.getElementById('tab-editor-btn');
      const tabPreviewBtn = document.getElementById('tab-preview-btn');

      if (tab === 'preview') {
        editorPanel.classList.add('hidden', 'xl:block');
        previewPanel.classList.remove('hidden');
        tabPreviewBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        tabPreviewBtn.classList.remove('text-slate-600');
        tabEditorBtn.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
        tabEditorBtn.classList.add('text-slate-600');
        requestAnimationFrame(() => scalePreviewToFit());
      } else {
        editorPanel.classList.remove('hidden');
        previewPanel.classList.add('hidden', 'xl:block');
        tabEditorBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        tabEditorBtn.classList.remove('text-slate-600');
        tabPreviewBtn.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
        tabPreviewBtn.classList.add('text-slate-600');
      }
    }

    /* =========================================================================
       5. EXPORT TO PNG & PDF (A4 HIGH-RESOLUTION)
       ========================================================================= */
    async function exportInvoice(format) {
      showLoading(format === 'pdf' ? 'กำลังสร้างไฟล์ PDF ขนาด A4...' : 'กำลังสร้างไฟล์รูปภาพ PNG...');
      let cloneHost = null;

      try {
        if (document.fonts && document.fonts.ready) {
          await document.fonts.ready;
        }

        const originalPaper = document.getElementById('invoice-paper');
        cloneHost = document.createElement('div');
        cloneHost.style.position = 'absolute';
        cloneHost.style.left = '-9999px';
        cloneHost.style.top = '0';
        cloneHost.style.width = '794px';
        cloneHost.style.background = '#ffffff';
        cloneHost.style.zIndex = '-1';

        const clone = originalPaper.cloneNode(true);
        clone.style.boxShadow = 'none';
        clone.style.borderRadius = '0';
        clone.style.margin = '0';
        cloneHost.appendChild(clone);
        document.body.appendChild(cloneHost);

        // รอให้เบราว์เซอร์จัดเลย์เอาต์ของโหนดที่โคลนเสร็จสมบูรณ์
        await new Promise((r) => setTimeout(r, 150));

        const canvas = await html2canvas(clone, {
          scale: 2,
          useCORS: true,
          backgroundColor: '#ffffff',
          width: 794,
          windowWidth: 794,
          scrollX: 0,
          scrollY: 0
        });

        const safeFileName = (invoiceState.docNumber || 'invoice').replace(/[^a-zA-Z0-9ก-๙_-]/g, '_');

        if (format === 'png') {
          const link = document.createElement('a');
          link.download = `${safeFileName}.png`;
          link.href = canvas.toDataURL('image/png');
          link.click();
          showToast('บันทึกรูปภาพ PNG เรียบร้อยแล้ว', 'success');
        } else if (format === 'pdf') {
          const { jsPDF } = window.jspdf;
          const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
          const pdfWidth = 210;
          const pdfHeight = 297;
          const imgData = canvas.toDataURL('image/jpeg', 0.96);
          const imgProps = pdf.getImageProperties(imgData);
          const imgHeight = (imgProps.height * pdfWidth) / imgProps.width;

          let heightLeft = imgHeight;
          let position = 0;

          pdf.addImage(imgData, 'JPEG', 0, position, pdfWidth, imgHeight);
          heightLeft -= pdfHeight;

          while (heightLeft > 2) {
            position = heightLeft - imgHeight;
            pdf.addPage();
            pdf.addImage(imgData, 'JPEG', 0, position, pdfWidth, imgHeight);
            heightLeft -= pdfHeight;
          }

          pdf.save(`${safeFileName}.pdf`);
          showToast('บันทึกไฟล์ PDF (A4) เรียบร้อยแล้ว', 'success');
        }
      } catch (err) {
        console.error('Export error:', err);
        showToast('เกิดข้อผิดพลาดในการส่งออกไฟล์ กรุณาลองใหม่อีกครั้ง', 'error');
      } finally {
        if (cloneHost && cloneHost.parentNode) {
          cloneHost.parentNode.removeChild(cloneHost);
        }
        hideLoading();
      }
    }

    /* =========================================================================
       6. LOCAL STORAGE & DEFAULTS
       ========================================================================= */
    function getLocalInvoices() {
      try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY_INVOICES) || '[]');
      } catch (e) {
        return [];
      }
    }

    function saveLocalInvoices(list) {
      localStorage.setItem(STORAGE_KEY_INVOICES, JSON.stringify(list));
    }

    function saveIssuerDefaults() {
      const defaults = {
        name: invoiceState.issuer.name,
        address: invoiceState.issuer.address,
        tax: invoiceState.issuer.tax,
        contact: invoiceState.issuer.contact,
        paymentInfo: invoiceState.paymentInfo,
        logo: invoiceState.logo,
        accentColor: invoiceState.accentColor
      };
      try {
        localStorage.setItem(STORAGE_KEY_DEFAULTS, JSON.stringify(defaults));
        showToast('บันทึกข้อมูลผู้ออกเอกสารและสีธีมเป็นค่าเริ่มต้นแล้ว', 'success');
      } catch (e) {
        showToast('ไม่สามารถบันทึกค่าเริ่มต้นได้ (พื้นที่จัดเก็บอาจเต็ม)', 'error');
      }
    }

    async function resetNewInvoice() {
      const ok = await showConfirm('สร้างใบแจ้งหนี้ใหม่', 'ต้องการล้างข้อมูลปัจจุบันเพื่อสร้างใบแจ้งหนี้ใบใหม่ใช่หรือไม่?');
      if (!ok) return;
      invoiceState = createDefaultInvoice();
      populateFormFromState();
      showToast('สร้างใบแจ้งหนี้ฉบับใหม่แล้ว', 'info');
    }

    async function saveCurrentInvoice() {
      updateStateFromForm();
      const totals = calculateTotals(invoiceState);
      const record = {
        ...JSON.parse(JSON.stringify(invoiceState)),
        savedAt: new Date().toISOString(),
        netPayable: totals.netPayable
      };

      // 1. บันทึกลง Local Storage เสมอ
      const list = getLocalInvoices();
      const existingIdx = list.findIndex((item) => item.id === record.id);
      if (existingIdx >= 0) {
        list[existingIdx] = record;
      } else {
        list.unshift(record);
      }
      saveLocalInvoices(list);

      // 2. หากเชื่อมต่อ Google Drive อยู่ ให้ซิงค์ขึ้น Google Drive ด้วย
      if (driveAccessToken) {
        showLoading('กำลังบันทึกขึ้น Google Drive...');
        try {
          const driveFileId = await uploadInvoiceToDrive(record);
          invoiceState.driveFileId = driveFileId;
          record.driveFileId = driveFileId;

          const updatedList = getLocalInvoices();
          const idx = updatedList.findIndex((item) => item.id === record.id);
          if (idx >= 0) {
            updatedList[idx].driveFileId = driveFileId;
            saveLocalInvoices(updatedList);
          }
          showToast(`บันทึก "${record.docNumber}" ลงเครื่องและ Google Drive แล้ว`, 'success');
        } catch (err) {
          console.error('Drive save error:', err);
          showToast('บันทึกในเครื่องแล้ว แต่ไม่สามารถซิงค์ขึ้น Google Drive ได้', 'warning');
        } finally {
          hideLoading();
        }
      } else {
        showToast(`บันทึก "${record.docNumber}" ลงประวัติในเครื่องแล้ว`, 'success');
      }
    }

    /* =========================================================================
       7. GOOGLE DRIVE INTEGRATION (OAUTH 2.0 + DRIVE REST API v3)
       ========================================================================= */
    function openDriveModal() {
      const savedClientId = localStorage.getItem(STORAGE_KEY_CLIENT_ID) || '';
      const input = document.getElementById('gdrive-client-id');
      if (input && !input.value) input.value = savedClientId;

      updateDriveStatusUI();
      const modal = document.getElementById('drive-modal');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function updateDriveStatusUI() {
      const dot = document.getElementById('drive-dot');
      const text = document.getElementById('drive-status-text');
      const connectedBox = document.getElementById('drive-connected-box');

      if (driveAccessToken) {
        dot.classList.remove('bg-slate-300');
        dot.classList.add('bg-emerald-500');
        text.textContent = 'Google Drive เชื่อมต่อแล้ว';
        if (connectedBox) connectedBox.classList.remove('hidden');
      } else {
        dot.classList.add('bg-slate-300');
        dot.classList.remove('bg-emerald-500');
        text.textContent = 'เชื่อมต่อ Google Drive';
        if (connectedBox) connectedBox.classList.add('hidden');
      }
    }

    function connectGoogleDrive() {
      const clientId = document.getElementById('gdrive-client-id').value.trim();
      if (!clientId) {
        showToast('กรุณากรอก Google OAuth 2.0 Client ID ก่อนเชื่อมต่อ', 'warning');
        return;
      }
      if (!window.google || !google.accounts || !google.accounts.oauth2) {
        showToast('กำลังโหลดไลบรารี Google กรุณารอสักครู่แล้วลองใหม่', 'warning');
        return;
      }

      localStorage.setItem(STORAGE_KEY_CLIENT_ID, clientId);

      try {
        const tokenClient = google.accounts.oauth2.initTokenClient({
          client_id: clientId,
          scope: 'https://www.googleapis.com/auth/drive.file',
          callback: async (resp) => {
            if (resp.error) {
              showToast('ไม่สามารถเข้าสู่ระบบ Google Drive ได้', 'error');
              return;
            }
            driveAccessToken = resp.access_token;
            driveFolderId = null;
            updateDriveStatusUI();
            closeModal('drive-modal');
            showToast('เชื่อมต่อ Google Drive สำเร็จแล้ว!', 'success');
          }
        });
        tokenClient.requestAccessToken({ prompt: 'consent' });
      } catch (err) {
        console.error('OAuth init error:', err);
        showToast('Client ID ไม่ถูกต้อง หรือไม่อนุญาตโดเมนนี้ใน Google Cloud Console', 'error');
      }
    }

    function disconnectGoogleDrive() {
      if (driveAccessToken && window.google?.accounts?.oauth2) {
        google.accounts.oauth2.revoke(driveAccessToken, () => {});
      }
      driveAccessToken = null;
      driveFolderId = null;
      driveFilesCache = [];
      updateDriveStatusUI();
      showToast('ยกเลิกการเชื่อมต่อ Google Drive แล้ว', 'info');
    }

    async function ensureDriveFolder() {
      if (driveFolderId) return driveFolderId;

      const query = encodeURIComponent(`name='${DRIVE_FOLDER_NAME}' and mimeType='application/vnd.google-apps.folder' and trashed=false`);
      const searchRes = await fetch(`https://www.googleapis.com/drive/v3/files?q=${query}&fields=files(id,name)`, {
        headers: { Authorization: `Bearer ${driveAccessToken}` }
      });
      if (!searchRes.ok) throw new Error('Drive search failed');
      const searchData = await searchRes.json();

      if (searchData.files && searchData.files.length > 0) {
        driveFolderId = searchData.files[0].id;
        return driveFolderId;
      }

      const createRes = await fetch('https://www.googleapis.com/drive/v3/files', {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${driveAccessToken}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          name: DRIVE_FOLDER_NAME,
          mimeType: 'application/vnd.google-apps.folder'
        })
      });
      if (!createRes.ok) throw new Error('Drive folder creation failed');
      const folderData = await createRes.json();
      driveFolderId = folderData.id;
      return driveFolderId;
    }

    async function uploadInvoiceToDrive(record) {
      const folderId = await ensureDriveFolder();
      const fileName = `${record.docNumber || record.id}__${(record.client?.name || 'Client').slice(0, 30)}.json`;
      const metadata = {
        name: fileName,
        mimeType: 'application/json',
        description: JSON.stringify({
          docNumber: record.docNumber,
          clientName: record.client?.name || '',
          docDate: record.docDate,
          netPayable: record.netPayable
        })
      };

      if (!record.driveFileId) {
        metadata.parents = [folderId];
      }

      const boundary = '-------thaiInvoiceBoundary314159';
      const body = [
        `--${boundary}`,
        'Content-Type: application/json; charset=UTF-8\r\n',
        JSON.stringify(metadata),
        `--${boundary}`,
        'Content-Type: application/json; charset=UTF-8\r\n',
        JSON.stringify(record),
        `--${boundary}--`
      ].join('\r\n');

      const url = record.driveFileId
        ? `https://www.googleapis.com/upload/drive/v3/files/${record.driveFileId}?uploadType=multipart`
        : 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart';

      const res = await fetch(url, {
        method: record.driveFileId ? 'PATCH' : 'POST',
        headers: {
          Authorization: `Bearer ${driveAccessToken}`,
          'Content-Type': `multipart/related; boundary=${boundary}`
        },
        body
      });
      if (!res.ok) throw new Error('Drive upload failed');
      const data = await res.json();
      return data.id;
    }

    async function fetchDriveInvoices() {
      if (!driveAccessToken) return [];
      const folderId = await ensureDriveFolder();
      const query = encodeURIComponent(`'${folderId}' in parents and mimeType='application/json' and trashed=false`);
      const res = await fetch(
        `https://www.googleapis.com/drive/v3/files?q=${query}&orderBy=modifiedTime desc&fields=files(id,name,modifiedTime,description)`,
        { headers: { Authorization: `Bearer ${driveAccessToken}` } }
      );
      if (!res.ok) throw new Error('Drive list failed');
      const data = await res.json();
      driveFilesCache = (data.files || []).map((file) => {
        let meta = {};
        try { meta = JSON.parse(file.description || '{}'); } catch (e) {}
        return {
          id: file.id,
          driveFileId: file.id,
          docNumber: meta.docNumber || file.name.replace(/\.json$/, ''),
          clientName: meta.clientName || '-',
          docDate: meta.docDate || '',
          netPayable: meta.netPayable || 0,
          savedAt: file.modifiedTime
        };
      });
      return driveFilesCache;
    }

    /* =========================================================================
       8. HISTORY MODAL & COMMON UI HELPERS
       ========================================================================= */
    async function openHistoryModal() {
      const modal = document.getElementById('history-modal');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      document.getElementById('history-search').value = '';
      await switchHistoryTab(driveAccessToken ? 'drive' : 'local');
    }

    async function switchHistoryTab(tab) {
      currentHistoryTab = tab;
      const driveBtn = document.getElementById('hist-tab-drive');
      const localBtn = document.getElementById('hist-tab-local');

      if (tab === 'drive') {
        driveBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        driveBtn.classList.remove('text-slate-600');
        localBtn.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
        localBtn.classList.add('text-slate-600');

        if (driveAccessToken) {
          document.getElementById('history-list-body').innerHTML = `
            <div class="py-12 text-center text-sm text-slate-500">กำลังโหลดรายการจาก Google Drive...</div>
          `;
          try {
            await fetchDriveInvoices();
          } catch (err) {
            showToast('ไม่สามารถดึงข้อมูลจาก Google Drive ได้', 'error');
          }
        }
      } else {
        localBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        localBtn.classList.remove('text-slate-600');
        driveBtn.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
        driveBtn.classList.add('text-slate-600');
      }

      renderHistoryList();
    }

    function renderHistoryList() {
      const container = document.getElementById('history-list-body');
      const keyword = (document.getElementById('history-search').value || '').trim().toLowerCase();

      if (currentHistoryTab === 'drive' && !driveAccessToken) {
        container.innerHTML = `
          <div class="py-10 text-center space-y-3">
            <p class="text-sm text-slate-600">ยังไม่ได้เชื่อมต่อ Google Drive</p>
            <button onclick="closeModal('history-modal'); openDriveModal();"
              class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">
              ตั้งค่าและเชื่อมต่อ Google Drive
            </button>
          </div>
        `;
        return;
      }

      const rawList = currentHistoryTab === 'drive'
        ? driveFilesCache
        : getLocalInvoices().map((item) => ({
            id: item.id,
            docNumber: item.docNumber,
            clientName: item.client?.name || '-',
            docDate: item.docDate,
            netPayable: item.netPayable ?? calculateTotals(item).netPayable,
            savedAt: item.savedAt
          }));

      const filtered = rawList.filter((item) => {
        if (!keyword) return true;
        return (item.docNumber || '').toLowerCase().includes(keyword) ||
               (item.clientName || '').toLowerCase().includes(keyword);
      });

      if (filtered.length === 0) {
        container.innerHTML = `
          <div class="py-12 text-center text-sm text-slate-400">
            ไม่พบใบแจ้งหนี้ที่บันทึกไว้
          </div>
        `;
        return;
      }

      container.innerHTML = filtered.map((item) => `
        <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-4 hover:border-indigo-300 transition">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-semibold text-sm text-slate-900 truncate">${escapeHtml(item.docNumber)}</span>
              <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">${formatThaiDate(item.docDate)}</span>
            </div>
            <p class="text-xs text-slate-500 truncate mt-0.5">${escapeHtml(item.clientName)}</p>
            <p class="text-xs font-semibold text-indigo-600 mt-1">ยอดสุทธิ: ${formatMoney(item.netPayable)} บาท</p>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button onclick="loadInvoiceFromHistory('${item.id}', '${currentHistoryTab}')"
              class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition">
              เปิดดู
            </button>
            <button onclick="deleteInvoiceFromHistory('${item.id}', '${currentHistoryTab}')"
              class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="ลบเอกสาร">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
          </div>
        </div>
      `).join('');

      if (window.lucide) lucide.createIcons();
    }

    async function loadInvoiceFromHistory(id, source) {
      if (source === 'local') {
        const found = getLocalInvoices().find((item) => item.id === id);
        if (!found) {
          showToast('ไม่พบข้อมูลเอกสารนี้', 'error');
          return;
        }
        invoiceState = JSON.parse(JSON.stringify(found));
        populateFormFromState();
        closeModal('history-modal');
        showToast(`เปิดใบแจ้งหนี้ "${invoiceState.docNumber}" แล้ว`, 'success');
      } else {
        showLoading('กำลังโหลดเอกสารจาก Google Drive...');
        try {
          const res = await fetch(`https://www.googleapis.com/drive/v3/files/${id}?alt=media`, {
            headers: { Authorization: `Bearer ${driveAccessToken}` }
          });
          if (!res.ok) throw new Error('Drive download failed');
          const data = await res.json();
          invoiceState = { ...data, driveFileId: id };
          populateFormFromState();
          closeModal('history-modal');
          showToast(`เปิดใบแจ้งหนี้ "${invoiceState.docNumber}" จาก Google Drive แล้ว`, 'success');
        } catch (err) {
          console.error('Drive load error:', err);
          showToast('ไม่สามารถเปิดไฟล์จาก Google Drive ได้', 'error');
        } finally {
          hideLoading();
        }
      }
    }

    async function deleteInvoiceFromHistory(id, source) {
      const ok = await showConfirm('ลบใบแจ้งหนี้', 'คุณต้องการลบใบแจ้งหนี้รายการนี้ใช่หรือไม่? (ไม่สามารถกู้คืนได้)');
      if (!ok) return;

      if (source === 'local') {
        const list = getLocalInvoices().filter((item) => item.id !== id);
        saveLocalInvoices(list);
        renderHistoryList();
        showToast('ลบใบแจ้งหนี้เรียบร้อยแล้ว', 'info');
      } else {
        showLoading('กำลังลบไฟล์จาก Google Drive...');
        try {
          const res = await fetch(`https://www.googleapis.com/drive/v3/files/${id}`, {
            method: 'DELETE',
            headers: { Authorization: `Bearer ${driveAccessToken}` }
          });
          if (!res.ok) throw new Error('Drive delete failed');
          driveFilesCache = driveFilesCache.filter((f) => f.id !== id);
          renderHistoryList();
          showToast('ลบไฟล์จาก Google Drive เรียบร้อยแล้ว', 'info');
        } catch (err) {
          showToast('ไม่สามารถลบไฟล์จาก Google Drive ได้', 'error');
        } finally {
          hideLoading();
        }
      }
    }

    function closeModal(id) {
      const modal = document.getElementById(id);
      if (!modal) return;
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    function showConfirm(title, message) {
      return new Promise((resolve) => {
        confirmCallback = resolve;
        document.getElementById('confirm-title').textContent = title;
        document.getElementById('confirm-message').textContent = message;
        const modal = document.getElementById('confirm-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      });
    }

    function resolveConfirm(result) {
      closeModal('confirm-modal');
      if (confirmCallback) {
        const cb = confirmCallback;
        confirmCallback = null;
        cb(result);
      }
    }

    function showLoading(text) {
      document.getElementById('loading-text').textContent = text || 'กำลังประมวลผล...';
      const el = document.getElementById('loading-overlay');
      el.classList.remove('hidden');
      el.classList.add('flex');
    }

    function hideLoading() {
      const el = document.getElementById('loading-overlay');
      el.classList.add('hidden');
      el.classList.remove('flex');
    }

    function showToast(message, type = 'info') {
      const container = document.getElementById('toast-container');
      if (!container) return;

      const styles = {
        success: 'bg-emerald-600 text-white',
        error: 'bg-rose-600 text-white',
        warning: 'bg-amber-500 text-white',
        info: 'bg-slate-800 text-white'
      };

      const toast = document.createElement('div');
      toast.className = `${styles[type] || styles.info} px-4 py-3 rounded-xl shadow-lg text-sm font-medium transition-all duration-200`;
      toast.textContent = message;
      container.appendChild(toast);

      setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(8px)';
        setTimeout(() => toast.remove(), 220);
      }, 3200);
    }

    /* =========================================================================
       9. INITIALIZATION
       ========================================================================= */
    window.addEventListener('DOMContentLoaded', () => {
      const savedClientId = localStorage.getItem(STORAGE_KEY_CLIENT_ID);
      const clientIdInput = document.getElementById('gdrive-client-id');
      if (savedClientId && clientIdInput) {
        clientIdInput.value = savedClientId;
      }

      if (window.lucide) lucide.createIcons();
      populateFormFromState();
      window.addEventListener('resize', scalePreviewToFit);
    });
  </script>
@props(['orderId' => null])

<!-- Add QR Code Library from CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<!-- Payment Modal -->
<div id="paymentModal" 
     class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    
    <!-- Selection View -->
    <div id="paymentSelectionView" class="bg-white rounded-lg shadow-lg max-w-md w-full mx-4" @click.stop>
        <!-- Header -->
        <div class="bg-[#5A81FA] text-white p-4 rounded-t-lg flex justify-between items-center">
            <h2 class="text-xl font-bold">Pilih Metode Pembayaran</h2>
            <button onclick="closePaymentModal()" class="text-white hover:text-gray-200 text-2xl">&times;</button>
        </div>

        <!-- Loading State -->
        <div id="paymentLoading" class="hidden p-8 text-center">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-[#5A81FA]"></div>
            <p class="mt-4 text-gray-600">Loading...</p>
        </div>

        <!-- Main Content -->
        <div id="paymentContent" class="hidden p-6">
            <!-- Order Info -->
            <div id="orderInfo" class="mb-6 p-4 bg-blue-50 rounded-lg">
                <p class="text-sm text-gray-600">Pesanan:</p>
                <p id="orderCakeName" class="font-bold text-lg"></p>
                <p id="orderQty" class="text-sm text-gray-600"></p>
                <p id="orderTotal" class="text-sm font-bold text-[#5A81FA] mt-2"></p>
            </div>

            <!-- Payment Methods -->
            <div id="paymentMethods" class="space-y-3">
                <!-- Will be populated by JavaScript -->
            </div>

            <!-- Error Message -->
            <div id="errorMessage" class="hidden mt-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm"></div>

            <!-- Action Buttons -->
            <div class="mt-6 flex gap-3">
                <button onclick="closePaymentModal()" class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                    Batal
                </button>
                <button id="payButton" onclick="goToPaymentForm()" 
                        class="flex-1 px-4 py-2 bg-[#5A81FA] text-white rounded-lg hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition flex items-center justify-center gap-2">
                    <span id="payButtonText">Lanjut ke Pembayaran</span>
                    <span id="payButtonLoading" class="hidden animate-spin h-4 w-4">
                        <svg fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Payment Form View -->
    <div id="paymentFormView" class="hidden bg-white rounded-lg shadow-lg max-w-md w-full mx-4">
        <!-- Header -->
        <div class="bg-[#5A81FA] text-white p-4 rounded-t-lg flex justify-between items-center">
            <h2 class="text-xl font-bold">Detail Pembayaran</h2>
            <button onclick="backToMethodSelection()" class="text-white hover:text-gray-200 text-2xl">&times;</button>
        </div>

        <div class="p-6">
            <!-- Payment Form -->
            <form id="paymentForm" onsubmit="submitPayment(event)">
                <!-- Method Info -->
                <div id="methodInfo" class="mb-6 p-3 bg-blue-50 rounded-lg text-sm">
                    <p class="text-gray-600">Metode: <span id="selectedMethodName" class="font-bold text-blue-600"></span></p>
                </div>

                <!-- Dynamic Form Fields -->
                <div id="formFields" class="space-y-4">
                    
                </div>

                <!-- Error Message -->
                <div id="formErrorMessage" class="hidden mt-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm"></div>

                <!-- Submit Button -->
                <div class="mt-6 flex gap-3">
                    <button type="button" onclick="backToMethodSelection()" class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                        Kembali
                    </button>
                    <button type="submit" id="submitPayButton" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 disabled:bg-gray-400 transition flex items-center justify-center gap-2">
                        <span id="submitPayText">Bayar Sekarang</span>
                        <span id="submitPayLoading" class="hidden animate-spin h-4 w-4">
                            <svg fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const PaymentModalApp = {
  data: {
    orderId: null,
    selectedOrder: null,
    selectedMethod: null,
    loading: false,
    errorMessage: '',
    // fokus QRIS dulu
    paymentMethods: ['QRIS'],
    methodLabels: { 'QRIS': 'QRIS' },
    methodDesc: { 'QRIS': 'Scan QR untuk membayar' },
  },

  async openModal(orderId = null) {
    if (orderId) this.data.orderId = orderId;

    const modal = document.getElementById('paymentModal');
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    document.getElementById('paymentSelectionView').classList.remove('hidden');
    document.getElementById('paymentFormView').classList.add('hidden');

    await this.loadOrders();
  },

  closeModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    this.data.selectedMethod = null;
    this.data.errorMessage = '';
    this.data.selectedOrder = null;

    document.getElementById('paymentSelectionView').classList.remove('hidden');
    document.getElementById('paymentFormView').classList.add('hidden');
  },

  async loadOrders() {
    this.showLoadingState(true);
    this.data.errorMessage = '';

    try {
      const response = await fetch('/api/orders/pending', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      });

      const data = await response.json();

      if (data.orders && data.orders.length > 0) {
        this.data.selectedOrder = this.data.orderId
          ? data.orders.find(o => o.id == this.data.orderId) || data.orders[0]
          : data.orders[0];

        this.renderPaymentMethods();
        this.updateOrderInfo();
        this.showLoadingState(false);
      } else {
        this.data.errorMessage = 'Tidak ada pesanan yang pending untuk dibayar.';
        this.showLoadingState(false);
      }
    } catch (e) {
      this.data.errorMessage = 'Gagal memuat pesanan: ' + e.message;
      this.showLoadingState(false);
    }
  },

  renderPaymentMethods() {
    const container = document.getElementById('paymentMethods');
    container.innerHTML = '';

    this.data.paymentMethods.forEach(method => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'w-full p-4 border border-gray-300 rounded-lg text-left transition hover:bg-gray-50';
      button.onclick = () => this.selectMethod(method);

      button.innerHTML = `
        <div class="flex items-center">
          <div class="w-6 h-6 rounded-full border-2 mr-3 flex items-center justify-center" id="radio-${method}"
              style="${this.data.selectedMethod === method ? 'border-color: rgb(90, 129, 250); background-color: rgb(90, 129, 250);' : 'border-color: rgb(209, 213, 219);'}">
            ${this.data.selectedMethod === method ? '<svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>' : ''}
          </div>
          <div>
            <p class="font-bold text-gray-800">${this.data.methodLabels[method]}</p>
            <p class="text-xs text-gray-500">${this.data.methodDesc[method]}</p>
          </div>
        </div>
      `;

      container.appendChild(button);
    });
  },

  updateOrderInfo() {
    if (!this.data.selectedOrder) return;

    document.getElementById('orderCakeName').textContent = this.data.selectedOrder.cake_name;
    document.getElementById('orderQty').textContent = `Qty: ${this.data.selectedOrder.quantity}`;
    document.getElementById('orderTotal').textContent = `Total: Rp ${new Intl.NumberFormat('id-ID').format(this.data.selectedOrder.total_price)}`;
  },

  selectMethod(method) {
    this.data.selectedMethod = method;
    document.getElementById('errorMessage').classList.add('hidden');
    this.renderPaymentMethods();
  },

  showLoadingState(show) {
    document.getElementById('paymentLoading').classList.toggle('hidden', !show);
    document.getElementById('paymentContent').classList.toggle('hidden', show);
  }
};

function openPaymentModal(orderId = null) { PaymentModalApp.openModal(orderId); }
function closePaymentModal() { PaymentModalApp.closeModal(); }

function backToMethodSelection() {
  document.getElementById('paymentSelectionView').classList.remove('hidden');
  document.getElementById('paymentFormView').classList.add('hidden');
}

function goToPaymentForm() {
  if (!PaymentModalApp.data.selectedMethod || !PaymentModalApp.data.selectedOrder) {
    document.getElementById('errorMessage').textContent = 'Silakan pilih metode pembayaran terlebih dahulu.';
    document.getElementById('errorMessage').classList.remove('hidden');
    return;
  }

  document.getElementById('paymentSelectionView').classList.add('hidden');
  document.getElementById('paymentFormView').classList.remove('hidden');

  document.getElementById('selectedMethodName').textContent = PaymentModalApp.data.methodLabels[PaymentModalApp.data.selectedMethod];

  const formFields = document.getElementById('formFields');
  formFields.innerHTML = `
    <div class="p-3 bg-blue-50 rounded-lg text-sm text-gray-700">
      QRIS akan dibuat oleh sistem. Setelah QR muncul, silakan scan untuk melakukan pembayaran.
    </div>
  `;

  // sembunyikan error form
  document.getElementById('formErrorMessage').classList.add('hidden');
}

async function submitPayment(event) {
  event.preventDefault();

  const submitButton = document.getElementById('submitPayButton');
  const submitText = document.getElementById('submitPayText');
  const submitLoading = document.getElementById('submitPayLoading');

  submitButton.disabled = true;
  submitText.classList.add('hidden');
  submitLoading.classList.remove('hidden');

  try {
    const paymentData = {
      order_id: PaymentModalApp.data.selectedOrder.id,
      payment_method: 'QRIS',
    };

    const response = await fetch('/api/payment/process', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify(paymentData)
    });

    const result = await response.json();

    if (!response.ok) {
      document.getElementById('formErrorMessage').textContent = result.error || 'Gagal memproses pembayaran.';
      document.getElementById('formErrorMessage').classList.remove('hidden');
      submitButton.disabled = false;
      submitText.classList.remove('hidden');
      submitLoading.classList.add('hidden');
      return;
    }

    if (result.success) {
      showQris(result);
    }

  } catch (e) {
    document.getElementById('formErrorMessage').textContent = 'Terjadi kesalahan: ' + e.message;
    document.getElementById('formErrorMessage').classList.remove('hidden');
  } finally {
    submitButton.disabled = false;
    submitText.classList.remove('hidden');
    submitLoading.classList.add('hidden');
  }
}

function showQris(result) {
  const overlay = document.createElement('div');
  overlay.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';

  const svgB64 = result.qr_svg_base64 || null;
  const svgRaw = (typeof result.qr_svg === 'string') ? result.qr_svg : null;
  const qrString = result.qr_string || null;

  // Determine QR HTML content
  let qrHtml;
  if (svgB64) {
    qrHtml = `<img class="mx-auto mb-4 w-64 h-64" alt="QRIS" src="data:image/svg+xml;base64,${svgB64}" />`;
  } else if (svgRaw) {
    qrHtml = `<div class="mx-auto mb-4 flex justify-center">${svgRaw}</div>`;
  } else if (qrString) {
    // Generate QR using JavaScript library
    qrHtml = `<div id="qrCodeContainer" class="mx-auto mb-4 flex justify-center"></div>`;
  } else {
    qrHtml = `
      <p class="text-sm text-red-600 mb-4">
        QR tidak tersedia. Silakan gunakan link pembayaran atau hubungi support.
      </p>
    `;
  }

  overlay.innerHTML = `
    <div class="bg-white rounded-lg shadow-lg p-6 max-w-md w-full mx-4 text-center">
      <h2 class="text-xl font-bold text-gray-800 mb-2">Scan QRIS</h2>
      <p class="text-gray-600 mb-4">
        Silakan scan QR untuk membayar. Status akan berubah setelah webhook diterima.
      </p>

      ${qrHtml}

      <button onclick="location.reload()"
        class="w-full border border-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-50 transition">
        Tutup & Refresh
      </button>
    </div>
  `;

  document.body.appendChild(overlay);

  // Generate QR code using JavaScript if qrString is available
  if (qrString && !svgB64 && !svgRaw) {
    setTimeout(() => {
      const container = document.getElementById('qrCodeContainer');
      if (container) {
        try {
          new QRCode(container, {
            text: qrString,
            width: 260,
            height: 260,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
          });
        } catch (e) {
          console.error('QR generation error:', e);
          container.innerHTML = '<p class="text-sm text-red-600">Error generating QR code</p>';
        }
      }
    }, 100);
  }
}
</script>

{{-- Form pembayaran tagihan. Dipakai di halaman Tindak Lanjut Penagihan (On Going). --}}
<x-modal id="paymentModal" title="Bayar Tagihan IWKBU">
    <form action="{{ route('transaction.payments.store') }}" method="POST" enctype="multipart/form-data" id="paymentForm">
        @csrf
        <input type="hidden" name="billing_id" value="{{ $billing->id }}">
        @isset($visit)
            <input type="hidden" name="visit_id" value="{{ $visit->id }}">
        @endisset
        
        <div class="mb-3">
            <label class="form-label">Sisa Tagihan</label>
            <input type="text" class="form-control" value="{{ $billing->formatted_outstanding }}" readonly disabled>
            <small class="text-muted d-block mt-1">Anda dapat membayar lunas atau sebagian dari nominal sisa tagihan.</small>
        </div>

        <div class="mb-3">
            <label for="amount" class="form-label">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="amount" name="amount" value="{{ old('amount', (int)$billing->outstanding_amount) }}" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="payment_date" class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required max="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-6 mb-3">
                <label for="payment_method" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                <select class="form-select" id="payment_method" name="payment_method" required>
                    @foreach(\App\Enums\PaymentMethod::cases() as $method)
                        <option value="{{ $method->value }}" {{ old('payment_method', 'CASH') === $method->value ? 'selected' : '' }}>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Opsi Transfer (ditampilkan via JS jika metode transfer) -->
        <div id="transferDetails" class="d-none border p-3 mb-3 bg-light rounded">
            <h6 class="fw-bold mb-3">Detail Transfer</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="bank_name" class="form-label">Nama Bank Asal <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="bank_name" name="bank_name" value="{{ old('bank_name') }}" placeholder="Contoh: BCA">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="account_number" class="form-label">Nomor Rekening <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="account_number" name="account_number" value="{{ old('account_number') }}">
                </div>
                <div class="col-md-12 mb-3">
                    <label for="account_name" class="form-label">Nama Pemilik Rekening <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="account_name" name="account_name" value="{{ old('account_name') }}">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="reference_number" class="form-label">No. Referensi / Bukti (Opsional)</label>
            <input type="text" class="form-control" id="reference_number" name="reference_number" value="{{ old('reference_number') }}">
        </div>

        <div class="mb-3">
            <label for="proof_file" class="form-label">Upload Bukti Bayar (Opsional)</label>
            <input type="file" class="form-control" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf">
            <small class="text-muted d-block mt-1">Format: JPG/PNG/PDF. Max 5MB.</small>
        </div>

        <div class="mb-3">
            <label for="notes" class="form-label">Catatan Tambahan (Opsional)</label>
            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            {{-- Footer modal berada di luar <form>, jadi tombol dihubungkan lewat atribut form --}}
            <button type="submit" form="paymentForm" class="btn btn-success">Proses Pembayaran</button>
        </x-slot>
    </form>
</x-modal>

@push('scripts')
<script>
    $(function () {
        // Format Rupiah function
        function formatRupiah(angka, prefix) {
            var number_string = angka.replace(/[^,\d]/g, '').toString(),
            split   		= number_string.split(','),
            sisa     		= split[0].length % 3,
            rupiah     		= split[0].substr(0, sisa),
            ribuan     		= split[0].substr(sisa).match(/\d{3}/gi);
            if(ribuan){
                separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return prefix == undefined ? rupiah : (rupiah ? 'Rp ' + rupiah : '');
        }

        // Apply format on load
        let amtInput = $('#amount');
        if(amtInput.val()) {
            amtInput.val(formatRupiah(amtInput.val()));
        }

        // Apply format on keyup
        $('#amount').on('keyup', function() {
            this.value = formatRupiah(this.value);
        });

        // Toggle transfer details
        function toggleTransferDetails() {
            let isTransfer = $('#payment_method').val() === 'TRANSFER';
            $('#transferDetails').toggleClass('d-none', !isTransfer);
            $('#bank_name, #account_number, #account_name').prop('required', isTransfer);
        }

        $('#payment_method').on('change', toggleTransferDetails);
        toggleTransferDetails(); // run on load
    });
</script>
@endpush

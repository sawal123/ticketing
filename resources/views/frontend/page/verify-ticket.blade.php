@extends('frontend.index')
@section('content')
<style>
    .tverify-page {
        min-height: 82vh;
        padding: 112px 20px 80px;
        background: var(--bg);
        color: var(--text);
    }
    .tverify-wrap {
        max-width: 820px;
        margin: 0 auto;
    }
    .tverify-card {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 20px;
        padding: 26px;
        margin-bottom: 22px;
    }
    .tverify-form-row {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .tverify-input {
        flex: 1;
        min-width: 240px;
        height: 46px;
        padding: 0 14px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--surface2);
        color: var(--text);
        font-size: 14px;
    }
    .tverify-btn {
        height: 46px;
        padding: 0 22px;
        border-radius: 12px;
        border: 0;
        background: var(--indigo);
        color: #fff;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .tverify-btn.secondary {
        background: var(--surface2);
        color: var(--text);
        border: 1px solid var(--border);
        height: 40px;
        padding: 0 16px;
        font-size: 13px;
    }
    .tverify-status {
        border-radius: 18px;
        padding: 22px;
        border: 1px solid var(--border);
        margin-bottom: 22px;
    }
    .tverify-status.valid {
        background: rgba(46, 204, 113, 0.1);
        border-color: rgba(46, 204, 113, 0.4);
    }
    .tverify-status.used {
        background: rgba(245, 200, 66, 0.12);
        border-color: rgba(245, 200, 66, 0.45);
    }
    .tverify-status.invalid {
        background: rgba(232, 84, 122, 0.12);
        border-color: rgba(232, 84, 122, 0.4);
    }
    .tverify-badge {
        display: inline-flex;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        margin-bottom: 10px;
    }
    .tverify-status.valid .tverify-badge { background: var(--green); color: #091315; }
    .tverify-status.used .tverify-badge { background: var(--gold); color: #171324; }
    .tverify-status.invalid .tverify-badge { background: var(--rose); color: #fff; }
    .tverify-meta {
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid var(--border);
        display: grid;
        gap: 8px;
        font-size: 13.5px;
    }
    .tverify-warning {
        margin-top: 16px;
        padding: 12px 14px;
        border-radius: 12px;
        background: rgba(245, 200, 66, 0.12);
        border: 1px solid rgba(245, 200, 66, 0.3);
        font-size: 12.5px;
        color: var(--text);
        line-height: 1.55;
    }
</style>

<div class="tverify-page">
    <div class="tverify-wrap">
        <div style="margin-bottom:24px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:8px;">Anti-Scam · Verifikasi Tiket</div>
            <h1 style="font-size:clamp(24px,4vw,34px);font-weight:800;margin-bottom:8px;">Cek Keaslian QR Code / Kode Tiket</h1>
            <p style="color:var(--muted);font-size:15px;line-height:1.6;">
                Membeli tiket dari pihak lain? Pastikan kode QR atau kode manual tiket terdaftar resmi di GoTik dan cek apakah tiket masih aktif atau sudah pernah digunakan check-in.
            </p>
        </div>

        <div class="tverify-card">
            <form action="{{ route('tickets.verify.check') }}" method="POST" id="ticketVerifyForm">
                @csrf
                <label for="ticketCodeInput" style="display:block;font-size:13px;font-weight:700;margin-bottom:8px;">
                    Kode Manual (8 digit, mis. ABCD-EFGH) atau Token QR Code
                </label>
                <div class="tverify-form-row">
                    <input id="ticketCodeInput" type="text" name="code" class="tverify-input"
                        placeholder="Masukkan kode manual atau hasil scan QR..." required autocomplete="off">
                    <button type="submit" class="tverify-btn">Cek Keaslian</button>
                </div>
            </form>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;align-items:center;">
                <button type="button" class="tverify-btn secondary" onclick="startTicketQrCamera()">📷 Scan via Kamera</button>
                <label class="tverify-btn secondary" style="cursor:pointer;margin:0;">
                    🖼️ Upload Gambar QR
                    <input type="file" id="qrImageFileInput" accept="image/*" style="display:none;" onchange="decodeQrFromFile(this)">
                </label>
                <span id="qrScanFeedback" style="font-size:12.5px;color:var(--muted);"></span>
            </div>

            <div id="qrCameraReader" style="display:none;margin-top:16px;max-width:360px;border-radius:14px;overflow:hidden;"></div>
        </div>

        @if ($errors->any())
            <div class="tverify-status invalid">
                <div class="tverify-badge">Input Tidak Valid</div>
                <p style="margin:0;font-size:14px;">{{ $errors->first() }}</p>
            </div>
        @endif

        @if (!empty($result))
            <div class="tverify-status {{ $result['status'] }}">
                <div class="tverify-badge">
                    {{ $result['status'] === 'valid' ? 'Valid · Belum Digunakan' : ($result['status'] === 'used' ? 'Sudah Check-In' : 'Tidak Valid') }}
                </div>
                <h2 style="font-size:19px;font-weight:800;margin:0 0 6px;">{{ $result['headline'] }}</h2>
                <p style="margin:0;font-size:14px;color:var(--muted);">{{ $result['message'] }}</p>

                @if ($result['status'] !== 'invalid')
                    <div class="tverify-meta">
                        <div><span style="color:var(--muted);">Event:</span> <strong>{{ $result['event_name'] }}</strong></div>
                        @if (!empty($result['event_date']))
                            <div><span style="color:var(--muted);">Jadwal:</span> <strong>{{ date('d M Y, H:i', strtotime($result['event_date'])) }}</strong></div>
                        @endif
                        @if (!empty($result['event_location']))
                            <div><span style="color:var(--muted);">Lokasi:</span> <strong>{{ $result['event_location'] }}</strong></div>
                        @endif
                        @if (!empty($result['categories']))
                            <div>
                                <span style="color:var(--muted);">Kategori Tiket:</span>
                                <strong>
                                    @foreach ($result['categories'] as $idx => $cat)
                                        {{ $idx > 0 ? ', ' : '' }}{{ $cat['kategori'] }} ({{ $cat['quantity'] }}x)
                                    @endforeach
                                </strong>
                            </div>
                        @endif
                        @if (!empty($result['scanned_at']))
                            <div><span style="color:var(--muted);">Waktu Check-In:</span> <strong>{{ $result['scanned_at'] }}</strong></div>
                        @endif
                    </div>

                    <div class="tverify-warning">
                        <strong>Catatan Keamanan Transaksi Pihak Ketiga:</strong> Demi privasi, data pembeli asli tidak ditampilkan. Harap diingat bahwa tiket yang berstatus <em>Belum Digunakan</em> saat ini tetap memiliki risiko jika penjual menyimpan salinan QR Code dan melakukan check-in lebih dulu di venue.
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
<script>
    var gotikQrScanner = null;

    function applyDecodedQr(decodedText) {
        var input = document.getElementById('ticketCodeInput');
        if (!input) return;
        input.value = String(decodedText || '').trim();
        if (gotikQrScanner) {
            gotikQrScanner.stop().catch(function () {});
        }
        document.getElementById('ticketVerifyForm').submit();
    }

    function startTicketQrCamera() {
        var feedback = document.getElementById('qrScanFeedback');
        var container = document.getElementById('qrCameraReader');
        if (typeof Html5Qrcode === 'undefined') {
            feedback.textContent = 'Library scanner belum siap, silakan muat ulang halaman atau ketik kode manual.';
            return;
        }
        container.style.display = 'block';
        feedback.textContent = 'Arahkan kamera ke QR Code tiket...';
        gotikQrScanner = new Html5Qrcode('qrCameraReader');
        gotikQrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            function (decodedText) { applyDecodedQr(decodedText); },
            function () {}
        ).catch(function () {
            feedback.textContent = 'Kamera tidak dapat diakses. Gunakan upload gambar QR atau ketik kode manual.';
        });
    }

    function decodeQrFromFile(inputEl) {
        var feedback = document.getElementById('qrScanFeedback');
        var file = inputEl.files && inputEl.files[0];
        if (!file) return;
        if (typeof Html5Qrcode === 'undefined') {
            feedback.textContent = 'Library scanner belum siap, silakan muat ulang halaman.';
            return;
        }
        feedback.textContent = 'Membaca QR Code dari gambar...';
        var html5Qr = new Html5Qrcode('qrCameraReader');
        html5Qr.scanFile(file, true)
            .then(function (decodedText) { applyDecodedQr(decodedText); })
            .catch(function () {
                feedback.textContent = 'QR Code tidak terbaca pada gambar tersebut. Coba gambar lebih jelas atau ketik kode manual.';
            });
    }
</script>
@endsection

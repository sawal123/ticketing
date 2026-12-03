@extends('frontend.index')
@section('content')
<style>
    .verify-page {
        min-height: 82vh;
        padding: 112px 20px 80px;
        background: var(--bg);
        color: var(--text);
    }
    .verify-container {
        max-width: 860px;
        margin: 0 auto;
    }
    .verify-card {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 20px;
        padding: 26px;
        margin-bottom: 22px;
    }
    .verify-form {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .verify-input {
        flex: 1;
        min-width: 220px;
        height: 44px;
        padding: 0 14px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--surface2);
        color: var(--text);
    }
    .verify-btn {
        height: 44px;
        padding: 0 22px;
        border-radius: 12px;
        border: 0;
        background: var(--indigo);
        color: #fff;
        font-weight: 700;
        cursor: pointer;
    }
    .verify-result {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        padding: 16px 0;
        border-top: 1px solid var(--border);
        flex-wrap: wrap;
    }
    .verify-result:first-child { border-top: 0; padding-top: 0; }
</style>

<div class="verify-page">
    <div class="verify-container">
        <div style="margin-bottom:24px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:8px;">Keamanan Pembeli · Anti-Scam</div>
            <h1 style="font-size:clamp(24px,4vw,34px);font-weight:800;margin-bottom:8px;">Verifikasi Event Resmi GoTik</h1>
            <p style="color:var(--muted);font-size:15px;">Cek apakah suatu event atau nama penyelenggara terdaftar dan terverifikasi resmi menjual tiket melalui GoTik.</p>
        </div>

        <div class="verify-card">
            <form action="{{ route('events.verify') }}" method="GET" class="verify-form">
                <input type="text" name="q" value="{{ $queryText }}" class="verify-input" placeholder="Masukkan nama event atau nama organizer..." required>
                <button type="submit" class="verify-btn">Cek Keaslian</button>
            </form>
        </div>

        @if ($queryText !== '')
            <div class="verify-card">
                <h2 style="font-size:17px;font-weight:700;margin-bottom:16px;">Hasil Pencarian untuk "{{ $queryText }}"</h2>
                @forelse ($results as $ev)
                    <div class="verify-result">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <span style="font-weight:700;font-size:16px;">{{ $ev->event }}</span>
                                <span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;background:rgba(46,204,113,0.16);color:var(--green);">Terverifikasi Resmi</span>
                            </div>
                            <div style="font-size:13px;color:var(--muted);margin-top:4px;">
                                Penyelenggara: <strong style="color:var(--text);">{{ $ev->user->name ?? 'Official Partner' }}</strong> · {{ date('d M Y', strtotime($ev->tanggal)) }}
                            </div>
                        </div>
                        <a href="{{ url('/ticket/' . $ev->slug) }}" style="padding:9px 16px;border-radius:10px;background:var(--surface2);border:1px solid var(--border);color:var(--text);font-size:13px;font-weight:700;">Lihat Event →</a>
                    </div>
                @empty
                    <p style="color:var(--muted);margin:0;">Tidak ditemukan event terverifikasi dengan kata kunci tersebut. Pastikan ejaan benar atau hubungi CS kami sebelum bertransaksi.</p>
                @endforelse
            </div>
        @endif
    </div>
</div>
@endsection

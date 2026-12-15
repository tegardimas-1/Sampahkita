@extends('layouts.app')

@section('title', 'Bank Sampah Kampung Darakan Barat')

@section('body')

{{-- Sprite ikon (dipakai ulang lewat <use>) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></symbol>
        <symbol id="i-recycle" viewBox="0 0 24 24"><path d="M20 12a8 8 0 0 0-14-5.3M4 4v4h4M4 12a8 8 0 0 0 14 5.3M20 20v-4h-4"/></symbol>
        <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15M5 19c2-4 5-7 9-9"/></symbol>
        <symbol id="i-bottle" viewBox="0 0 24 24"><path d="M10 3h4v3l2 3v11a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V9l2-3V3zM8 13h8"/></symbol>
        <symbol id="i-paper" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></symbol>
        <symbol id="i-can" viewBox="0 0 24 24"><path d="M7 5c0-1.1 2.2-2 5-2s5 .9 5 2-2.2 2-5 2-5-.9-5-2zM7 5v14c0 1.1 2.2 2 5 2s5-.9 5-2V5M7 12c0 1.1 2.2 2 5 2s5-.9 5-2"/></symbol>
        <symbol id="i-glass" viewBox="0 0 24 24"><path d="M12 3l8 9-8 9-8-9zM8 12l4-9 4 9"/></symbol>
        <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M4 7a2 2 0 0 1 2-2h11v4M4 7v10a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2zM16 14h2"/></symbol>
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7M6 10v10h12V10M10 20v-5h4v5"/></symbol>
        <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-sparkle" viewBox="0 0 24 24"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7z"/></symbol>
    </defs>
</svg>

<div class="gf-landing">

    {{-- ============ NAVIGASI ============ --}}
    <header class="gf-nav">
        <a class="gf-brand" href="{{ route('home') }}">
            <x-brand-mark class="gf-brand-mark" />
            <span class="gf-brand-text">Sampah<b>Kita</b><small>Bank Sampah Darakan Barat</small></span>
        </a>
        <nav class="gf-links" aria-label="Navigasi utama">
            <a class="is-current" href="{{ route('home') }}">Beranda</a>
            <a href="#kategori">Jenis sampah</a>
            <a href="#cara-kerja">Cara kerja</a>
            <a href="#manfaat">Manfaat</a>
            <a href="#faq">Tanya jawab</a>
        </nav>
        <div class="gf-nav-actions">
            <a class="gf-btn gf-btn-ghost" href="{{ route('login') }}">Masuk</a>
            <a class="gf-btn gf-btn-lime" href="{{ route('register') }}"><span class="gf-join-full">Gabung sekarang</span><span class="gf-join-short">Daftar</span> <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
        </div>
    </header>

    <main>
        {{-- ============ HERO ============ --}}
        <section class="gf-hero">
            <div class="gf-hero-copy" data-reveal>
                <span class="gf-pill"><span class="gf-dot"></span> Bank Sampah Kampung Darakan Barat</span>
                <h1>Pilah hari ini,<br><em>bernilai</em> untuk esok.</h1>
                <p class="gf-lead">Setorkan sampah terpilah, pantau tabunganmu, dan ikut menjaga lingkungan kampung tetap bersih.</p>
                <div class="gf-hero-actions">
                    <a class="gf-btn gf-btn-orange gf-btn-lg" href="{{ route('register') }}">Mulai menabung <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
                    <a class="gf-btn gf-btn-outline gf-btn-lg" href="#cara-kerja">Kenali caranya</a>
                </div>
                <ul class="gf-trust">
                    <li><span><svg class="gf-ico"><use href="#i-check"/></svg></span> Mudah</li>
                    <li><span><svg class="gf-ico"><use href="#i-check"/></svg></span> Tercatat</li>
                    <li><span><svg class="gf-ico"><use href="#i-check"/></svg></span> Transparan</li>
                </ul>
                <p class="gf-scope">Untuk warga RT 31, RT 57, dan RT 35</p>
            </div>

            @php
                $documentationSlides = [
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.17.jpeg', 'alt' => 'Warga memilah botol plastik dan kardus di lokasi bank sampah.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.18.jpeg', 'alt' => 'Warga mengumpulkan botol plastik untuk ditimbang.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.18 (1).jpeg', 'alt' => 'Petugas mengangkut karung berisi sampah anorganik.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.18 (2).jpeg', 'alt' => 'Warga menimbang tumpukan kardus hasil pilahan.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.18 (3).jpeg', 'alt' => 'Warga bergotong royong menyiapkan barang untuk didaur ulang.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.19.jpeg', 'alt' => 'Warga mengumpulkan sampah di titik bank sampah kampung.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.19 (1).jpeg', 'alt' => 'Nasabah membawa kardus dan botol untuk ditimbang.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.19 (2).jpeg', 'alt' => 'Warga memilah dan mengelompokkan barang bekas daur ulang.'],
                    ['file' => 'WhatsApp Image 2026-12-14 at 08.23.19 (3).jpeg', 'alt' => 'Warga menyiapkan karung berisi sampah untuk disetor.'],
                ];
            @endphp
            <figure class="gf-scene" data-reveal data-parallax-scene data-photo-carousel tabindex="0" role="group" aria-roledescription="carousel" aria-label="Dokumentasi Bank Sampah Kampung Darakan Barat">
                <div class="gf-scene-slides" aria-live="off">
                    @foreach ($documentationSlides as $slide)
                        <img
                            class="gf-scene-photo{{ $loop->first ? ' is-active' : '' }}"
                            data-carousel-slide
                            src="{{ asset('images/' . $slide['file']) }}"
                            alt="{{ $slide['alt'] }}"
                            aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                            decoding="async"
                            @if ($loop->first) fetchpriority="high" @endif
                        >
                    @endforeach
                </div>
                <figcaption class="gf-scene-caption">
                    <strong>Bank Sampah Kampung Darakan Barat</strong>
                    <small>Dokumentasi kegiatan pilah, timbang, dan setor sampah bersama warga.</small>
                    <div class="gf-scene-controls" aria-label="Kontrol galeri foto">
                        <button class="gf-scene-control gf-scene-control-previous" type="button" data-carousel-previous aria-label="Foto sebelumnya">
                            <svg class="gf-ico" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                        <div class="gf-scene-dots" aria-label="Pilih foto">
                            @foreach ($documentationSlides as $slide)
                                <button
                                    class="gf-scene-dot"
                                    type="button"
                                    data-carousel-dot="{{ $loop->index }}"
                                    aria-label="Tampilkan foto {{ $loop->iteration }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                ></button>
                            @endforeach
                        </div>
                        <span class="gf-scene-counter" data-carousel-counter>{{ sprintf('01 / %02d', count($documentationSlides)) }}</span>
                        <button class="gf-scene-control" type="button" data-carousel-next aria-label="Foto berikutnya">
                            <svg class="gf-ico" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                        <button class="gf-scene-control gf-scene-rotation" type="button" data-carousel-rotation aria-label="Jeda putar otomatis" aria-pressed="false">Ⅱ</button>
                    </div>
                </figcaption>
            </figure>
        </section>

        {{-- ============ TICKER ============ --}}
        <div class="gf-ticker" aria-hidden="true">
            <div class="gf-ticker-track">
                @for ($i = 0; $i < 2; $i++)
                    <span>Plastik</span><i></i><span>Kertas</span><i></i><span>Logam</span><i></i><span>Kaca</span><i></i><span>Pilah</span><i></i><span>Setor</span><i></i><span>Tabung</span><i></i>
                @endfor
            </div>
        </div>

        {{-- ============ KATEGORI ============ --}}
        <section class="gf-section" id="kategori">
            <div class="gf-heading" data-reveal>
                <div>
                    <span class="gf-kicker">Pilah dan setorkan</span>
                    <h2>Sampah terpilah punya nilai.</h2>
                    <p>Pisahkan berdasarkan jenisnya agar lebih mudah dikelola dan didaur ulang.</p>
                </div>
                <a class="gf-link" href="{{ route('register') }}">Lihat cara bergabung <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
            </div>

            <div class="gf-cards">
                <article class="gf-card c-mint" data-reveal>
                    <span class="gf-card-no">01</span>
                    <figure class="gf-card-art">
                        <img src="{{ asset('images/category-plastic.jpg') }}" alt="Balok botol PET plastik yang siap diproses di fasilitas daur ulang" loading="lazy" decoding="async">
                        <figcaption class="gf-card-credit">Foto: <a href="https://commons.wikimedia.org/wiki/File:Bales_of_PET_bottles_closeup.jpg" target="_blank" rel="noopener noreferrer">Grendelkhan</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a></figcaption>
                    </figure>
                    <h3>Plastik</h3>
                    <p>Botol dan kemasan bersih</p>
                    <a href="{{ route('register') }}">Setor plastik <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
                </article>
                <article class="gf-card c-sun" data-reveal>
                    <span class="gf-card-no">02</span>
                    <figure class="gf-card-art">
                        <img src="{{ asset('images/category-paper.jpg') }}" alt="Tumpukan kertas bekas yang siap dikumpulkan untuk didaur ulang" loading="lazy" decoding="async">
                        <figcaption class="gf-card-credit">Foto: <a href="https://commons.wikimedia.org/wiki/File:20080826_Waste_Paper.jpg" target="_blank" rel="noopener noreferrer">Wutsje</a> · <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a></figcaption>
                    </figure>
                    <h3>Kertas</h3>
                    <p>Kardus, koran, dan kertas</p>
                    <a href="{{ route('register') }}">Setor kertas <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
                </article>
                <article class="gf-card c-peach" data-reveal>
                    <span class="gf-card-no">03</span>
                    <figure class="gf-card-art">
                        <img src="{{ asset('images/category-metal.jpg') }}" alt="Tumpukan kaleng aluminium untuk didaur ulang" loading="lazy" decoding="async">
                        <figcaption class="gf-card-credit">Foto: <a href="https://commons.wikimedia.org/wiki/Special:Redirect/page/16926250" target="_blank" rel="noopener noreferrer">David Hiser / NARA</a> · <a href="https://commons.wikimedia.org/wiki/Commons:Licensing#Material_in_the_public_domain" target="_blank" rel="noopener noreferrer">Public domain</a></figcaption>
                    </figure>
                    <h3>Logam</h3>
                    <p>Kaleng dan barang berbahan logam</p>
                    <a href="{{ route('register') }}">Setor logam <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
                </article>
                <article class="gf-card c-sky" data-reveal>
                    <span class="gf-card-no">04</span>
                    <figure class="gf-card-art">
                        <img src="{{ asset('images/kaca.jpg') }}" alt="Botol-botol kaca bekas yang siap dipilah untuk didaur ulang" loading="lazy" decoding="async">
                        <figcaption class="gf-card-credit">Botol kaca siap dipilah untuk didaur ulang.</figcaption>
                    </figure>
                    <h3>Kaca &amp; lainnya</h3>
                    <p>Pilahan lain sesuai kategori aktif</p>
                    <a href="{{ route('register') }}">Setor lainnya <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
                </article>
            </div>
        </section>

        {{-- ============ MANFAAT (bento) ============ --}}
        <section class="gf-section" id="manfaat">
            <div class="gf-heading" data-reveal>
                <div>
                    <span class="gf-kicker">Manfaatnya terasa di sekitar kita</span>
                    <h2>Dari pilahan kecil, jadi kebaikan untuk kampung.</h2>
                </div>
            </div>

            <div class="gf-bento">
                <article class="gf-bento-main" data-reveal>
                    <div class="gf-bento-copy">
                        <span class="gf-bento-ico"><svg class="gf-ico"><use href="#i-wallet"/></svg></span>
                        <span class="gf-bento-kicker">SETIAP SETORAN PUNYA CATATAN</span>
                        <h3>Tabunganmu tercatat dengan jelas.</h3>
                        <p>Setoran yang disetujui masuk ke riwayat, jadi kamu tahu kapan saldo bertambah.</p>
                        <a class="gf-bento-link" href="#cara-kerja">Lihat cara kerjanya <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
                    </div>
                    <figure class="gf-bento-photo">
                        <img src="{{ asset('images/WhatsApp Image 2026-12-14 at 08.23.19 (2).jpeg') }}" alt="Warga memilah dan menimbang sampah anorganik di Kampung Darakan Barat" loading="lazy" decoding="async">
                        <figcaption><span>KEGIATAN WARGA</span><strong>Darakan Barat, bergerak bersama</strong></figcaption>
                    </figure>
                </article>

                <article class="gf-bento-card b-lime" data-reveal>
                    <span class="gf-bento-ico"><svg class="gf-ico"><use href="#i-recycle"/></svg></span>
                    <h3>Pilah sesuai jenisnya</h3>
                    <p>Plastik, kertas, dan logam lebih mudah dikelola saat dipisah.</p>
                    <div class="gf-bento-tags" aria-label="Jenis sampah"><span>Plastik</span><span>Kertas</span><span>Logam</span></div>
                </article>
                <article class="gf-bento-card b-peach" data-reveal>
                    <span class="gf-bento-ico"><svg class="gf-ico"><use href="#i-home"/></svg></span>
                    <h3>Kampung bergerak bersama</h3>
                    <p>Warga ikut menjaga lingkungan lewat kebiasaan setor yang rutin.</p>
                    <div class="gf-bento-tags" aria-label="Wilayah layanan"><span>RT 31</span><span>RT 57</span><span>RT 35</span></div>
                </article>
            </div>
        </section>

        {{-- ============ CARA KERJA ============ --}}
        <section class="gf-section gf-how" id="cara-kerja">
            <div class="gf-heading gf-heading-center" data-reveal>
                <div>
                    <span class="gf-kicker">Mulai dari rumah, lanjut ke bank sampah</span>
                    <h2>Ikut menabung? Tiga langkah saja.</h2>
                    <p>Pilah, ajukan setoran, lalu pantau saldo dari akunmu.</p>
                </div>
            </div>
            <div class="gf-steps">
                <article class="gf-step" data-reveal>
                    <figure class="gf-step-photo">
                        <img src="{{ asset('images/WhatsApp Image 2026-12-14 at 08.23.17.jpeg') }}" alt="Warga memilah botol, kardus, dan barang bekas untuk bank sampah" loading="lazy" decoding="async">
                        <figcaption>Kegiatan pilah sampah warga</figcaption>
                    </figure>
                    <div class="gf-step-content">
                        <div class="gf-step-top">
                            <span class="gf-step-no">Langkah 01</span>
                            <span class="gf-step-ico s-mint"><svg class="gf-ico"><use href="#i-leaf"/></svg></span>
                        </div>
                        <h3>Pilah dari rumah</h3>
                        <p>Pisahkan sampah berdasarkan jenisnya dan pastikan kondisinya bersih.</p>
                    </div>
                </article>
                <article class="gf-step" data-reveal>
                    <figure class="gf-step-photo">
                        <img src="{{ asset('images/WhatsApp Image 2026-12-14 at 08.23.18 (2).jpeg') }}" alt="Warga berkumpul membawa barang daur ulang di kegiatan bank sampah" loading="lazy" decoding="async">
                        <figcaption>Setor bersama warga</figcaption>
                    </figure>
                    <div class="gf-step-content">
                        <div class="gf-step-top">
                            <span class="gf-step-no">Langkah 02</span>
                            <span class="gf-step-ico s-peach"><svg class="gf-ico"><use href="#i-plus"/></svg></span>
                        </div>
                        <h3>Ajukan setoran</h3>
                        <p>Pilih jenis sampah yang disetor dan masukkan perkiraan beratnya lewat akunmu.</p>
                    </div>
                </article>
                <article class="gf-step" data-reveal>
                    <figure class="gf-step-photo">
                        <img src="{{ asset('images/WhatsApp Image 2026-12-14 at 08.23.19 (1).jpeg') }}" alt="Nasabah membawa kardus dan botol ke bank sampah" loading="lazy" decoding="async">
                        <figcaption>Barang terpilah siap disetor</figcaption>
                    </figure>
                    <div class="gf-step-content">
                        <div class="gf-step-top">
                            <span class="gf-step-no">Langkah 03</span>
                            <span class="gf-step-ico s-sun"><svg class="gf-ico"><use href="#i-wallet"/></svg></span>
                        </div>
                        <h3>Pantau tabungan</h3>
                        <p>Setelah diverifikasi, saldo dan riwayat setoran tersedia di akunmu.</p>
                    </div>
                </article>
            </div>
        </section>

        {{-- ============ FAQ ============ --}}
        <section class="gf-section gf-faq" id="faq">
            <div class="gf-heading gf-heading-center" data-reveal>
                <div>
                    <span class="gf-kicker">Tanya jawab</span>
                    <h2>Yang sering ditanyakan.</h2>
                </div>
            </div>
            <div class="gf-faq-list" data-reveal>
                <details open>
                    <summary>Siapa yang bisa bergabung?</summary>
                    <p>Layanan ini untuk warga RT 31, RT 57, dan RT 35 Kampung Darakan Barat. Daftar sebagai nasabah lalu masuk ke akunmu.</p>
                </details>
                <details>
                    <summary>Sampah apa saja yang bisa disetor?</summary>
                    <p>Plastik, kertas, logam, kaca, dan pilahan lain sesuai kategori yang sedang aktif. Pastikan sampah sudah dipilah dan bersih.</p>
                </details>
                <details>
                    <summary>Kapan saldo tabungan bertambah?</summary>
                    <p>Saldo diperbarui setelah setoranmu diverifikasi. Riwayat setoran dan saldo bisa kamu lihat kapan saja di akun.</p>
                </details>
                <details>
                    <summary>Apakah harus menimbang sendiri?</summary>
                    <p>Tidak. Kamu cukup memasukkan perkiraan berat saat mengajukan setoran, lalu data diverifikasi.</p>
                </details>
            </div>
        </section>

        {{-- ============ CTA ============ --}}
        <section class="gf-cta" data-reveal>
            <span class="gf-cta-leaf"><svg class="gf-ico"><use href="#i-leaf"/></svg></span>
            <div>
                <span class="gf-kicker gf-kicker-light">Mulai dari lingkungan kita</span>
                <h2>Satu pilahan baik, banyak manfaatnya.</h2>
                <p>Jadi bagian dari gerakan bersih Kampung Darakan Barat.</p>
            </div>
            <a class="gf-btn gf-btn-lime gf-btn-lg" href="{{ route('register') }}">Daftar jadi nasabah <svg class="gf-ico"><use href="#i-arrow"/></svg></a>
        </section>
    </main>

    <footer class="gf-footer">
        <a class="gf-brand" href="{{ route('home') }}">
            <x-brand-mark class="gf-brand-mark" />
            <span class="gf-brand-text">Sampah<b>Kita</b><small>Bank Sampah Darakan Barat</small></span>
        </a>
        <span>Pilah, setor, dan tumbuh bersama.</span>
        <span>© {{ date('Y') }} SampahKita</span>
    </footer>

    <a
        class="gf-whatsapp-float"
        href="https://wa.me/6285712444689?text={{ rawurlencode('Halo, saya ingin bertanya tentang Bank Sampah Kampung Darakan Barat.') }}"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Hubungi Bank Sampah Kampung Darakan Barat melalui WhatsApp"
    >
        <span class="gf-whatsapp-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><path d="M20.5 11.8a8.3 8.3 0 0 1-12.3 7.3L4 20l.9-4.1a8.3 8.3 0 1 1 15.6-4.1Z"/><path d="M9 8.8c.2-.4.4-.4.7-.4h.5c.2 0 .4 0 .5.4l.7 1.6c.1.3.1.5-.1.7l-.5.6c-.2.2-.2.4 0 .6.5.8 1.2 1.5 2 1.9.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.7-.1l1.5.7c.3.1.4.3.4.5 0 .3-.2 1.1-.7 1.5-.5.5-1.2.7-1.9.5-1.1-.3-2.5-1-3.8-2.2-1.1-1-1.9-2.3-2.2-3.2-.3-.9 0-1.7.4-2.2Z"/></svg>
        </span>
        <span class="gf-whatsapp-copy"><small>Punya pertanyaan?</small><strong>WhatsApp kami</strong></span>
    </a>
</div>

<script>
    (function () {
        var root = document.querySelector('.gf-landing');
        if (!root || !('IntersectionObserver' in window)) return;
        root.classList.add('gf-js');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.12 });
        root.querySelectorAll('[data-reveal]').forEach(function (el, i) {
            el.style.transitionDelay = (i % 4) * 70 + 'ms';
            io.observe(el);
        });
    })();
</script>
@endsection

{{-- Location details and operating schedule from confirmed business settings. --}}
@if (!empty($businessLocation['address']) || !empty($businessLocation['operating_hours']))
    @php($hours = preg_split('/\r?\n/', trim((string) ($businessLocation['operating_hours'] ?? '')), -1, PREG_SPLIT_NO_EMPTY))
    <section aria-labelledby="contact-location-title" class="bg-[#F8F8F8]">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <h2 id="contact-location-title" class="text-2xl font-black text-[#17383B] sm:text-3xl">Kunjungi atau hubungi kami</h2>
            <div class="mt-6 grid gap-5 lg:grid-cols-[1.15fr_0.85fr]">
                @if (!empty($businessLocation['address']))
                    <article class="rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm sm:p-8">
                        <div class="flex items-start gap-4">
                            <span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#DDF4F1] text-xl text-[#124f53]">⌖</span>
                            <div><h3 class="text-lg font-extrabold text-[#17383B]">Lokasi YOLOO Merch</h3><address class="mt-2 max-w-xl not-italic leading-7 text-[#17383B]/75">{{ $businessLocation['address'] }}</address></div>
                        </div>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <button type="button" data-map-open class="inline-flex min-h-11 items-center justify-center rounded-full bg-[#17383B] px-5 text-sm font-bold text-white hover:bg-[#245358]">Lihat peta <span aria-hidden="true" class="ml-2">↗</span></button>
                            <a href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($businessLocation['address']) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center rounded-full border border-[#17383B]/20 px-5 text-sm font-bold text-[#17383B] hover:bg-[#DDF4F1]">Buka di Google Maps</a>
                        </div>
                    </article>
                @endif

                @if (!empty($hours))
                    <article class="rounded-3xl border border-[#17383B]/10 bg-[#DDF4F1] p-6 sm:p-8">
                        <div class="flex items-start gap-4">
                            <span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-xl text-[#124f53]">◷</span>
                            <div class="w-full">
                                <h3 class="text-lg font-extrabold text-[#17383B]">Jam operasional</h3>
                                <p class="mt-1 text-sm leading-6 text-[#17383B]/70">Waktu setempat Makassar (WITA)</p>
                                <dl class="mt-5 space-y-3">
                                    @foreach ($hours as $line)
                                        @php($parts = array_map('trim', explode(':', $line, 2)))
                                        <div class="flex items-center justify-between gap-4 rounded-xl bg-white/85 px-4 py-3">
                                            <dt class="font-semibold text-[#17383B]">{{ rtrim($parts[0] ?? $line, ' :') }}</dt>
                                            <dd class="text-right text-sm font-bold {{ str_contains(strtolower($line), 'tutup') ? 'text-[#6b4c43]' : 'text-[#124f53]' }}">{{ trim($parts[1] ?? '') }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        </div>
                    </article>
                @endif
            </div>
        </div>
    </section>

    @if (!empty($businessLocation['address']))
        <dialog data-map-dialog aria-labelledby="map-dialog-title" class="m-auto w-[min(94vw,58rem)] max-w-none rounded-3xl border border-white/70 bg-white p-0 text-[#17383B] shadow-2xl backdrop:bg-[#17383B]/70 backdrop:backdrop-blur-sm">
            <div class="flex items-center justify-between gap-4 border-b border-[#17383B]/10 px-5 py-4 sm:px-6">
                <div><h2 id="map-dialog-title" class="text-lg font-extrabold">Peta lokasi</h2><p class="mt-1 text-sm text-[#17383B]/70">{{ $businessLocation['address'] }}</p></div>
                <button type="button" data-map-close class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#DDF4F1] text-xl font-bold hover:bg-[#58C0C8]" aria-label="Tutup peta">×</button>
            </div>
            <iframe title="Peta lokasi YOLOO Merch di Google Maps" src="https://www.google.com/maps?q={{ urlencode($businessLocation['address']) }}&amp;output=embed" class="h-[min(65vh,34rem)] w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        </dialog>
    @endif
@endif

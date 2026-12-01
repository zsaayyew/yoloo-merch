{{-- Ulasan berizin yang tampil di pratinjau berasal dari data ADM. --}}
@if ($testimonialPreview->isNotEmpty())
    <section aria-labelledby="home-testimonials-title" class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#c75d1d]">Cerita pelanggan</p>
                    <h2 id="home-testimonials-title" class="mt-2 text-3xl font-black tracking-tight text-[#17383B] sm:text-4xl">Yang mereka ceritakan</h2>
                </div>
                <a href="{{ route('reviews') }}#testimonials" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#124f53] transition hover:bg-[#DDF4F1] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#14747b]">
                    Baca ulasan <span aria-hidden="true" class="ml-2">→</span>
                </a>
            </div>

            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonialPreview as $testimonial)
                    <article class="flex h-full flex-col rounded-3xl border border-[#17383B]/10 bg-[#F8F8F8] p-6">
                        @if (!empty($testimonial['rating']))
                            <p class="text-lg tracking-wide text-[#9b5c0b]" aria-label="Rating {{ $testimonial['rating'] }} dari 5">{{ str_repeat('★', max(0, min(5, (int) $testimonial['rating']))) }}</p>
                        @endif
                        <blockquote class="mt-3 flex-1 leading-7 text-[#17383B]/80">“{{ $testimonial['review_text'] }}”</blockquote>
                        @if (!empty($testimonial['image_url']))
                            <img src="{{ $testimonial['image_url'] }}" alt="{{ $testimonial['image_alt'] ?? '' }}" loading="lazy" class="mt-5 aspect-[16/9] w-full rounded-2xl object-cover">
                        @endif
                        <p class="mt-5 font-extrabold text-[#17383B]">{{ $testimonial['display_name'] }}</p>
                        @if (!empty($testimonial['ordered_product']))<p class="mt-1 text-sm text-[#17383B]/65">{{ $testimonial['ordered_product'] }}</p>@endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

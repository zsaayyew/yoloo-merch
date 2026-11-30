<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\TestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class TestimonialController extends Controller
{
    public function index(): View { return view('admin.content.testimonials.index', ['testimonials' => Testimonial::orderBy('sort_order')->orderByDesc('id')->paginate(20)]); }
    public function create(): View { return view('admin.content.testimonials.form', ['testimonial' => new Testimonial]); }
    public function store(TestimonialRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['photo']);
        $path = $request->file('photo')?->store('testimonials', 'public');
        if ($request->hasFile('photo') && ! $path) return back()->withInput()->with('error', 'Foto ulasan gagal disimpan.');
        if ($path) $data['photo_path'] = $path;
        try {
            DB::transaction(fn () => Testimonial::create($data));
        } catch (Throwable $exception) {
            if ($path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.content.testimonials.index')->with('success', 'Ulasan tersimpan.');
    }
    public function edit(Testimonial $testimonial): View { return view('admin.content.testimonials.form', compact('testimonial')); }
    public function update(TestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->validated();
        unset($data['photo']);
        $oldPath = $testimonial->photo_path;
        $newPath = $request->file('photo')?->store('testimonials', 'public');
        if ($request->hasFile('photo') && ! $newPath) return back()->withInput()->with('error', 'Foto ulasan gagal disimpan.');
        if ($newPath) $data['photo_path'] = $newPath;
        elseif ($request->boolean('remove_photo')) $data['photo_path'] = null;
        try {
            DB::transaction(fn () => $testimonial->update($data));
        } catch (Throwable $exception) {
            if ($newPath) Storage::disk('public')->delete($newPath);
            throw $exception;
        }
        if ($oldPath && $oldPath !== $testimonial->photo_path) Storage::disk('public')->delete($oldPath);

        return back()->with('success', 'Ulasan diperbarui.');
    }
    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['status' => 'archived']);
        return redirect()->route('admin.content.testimonials.index')->with('success', 'Ulasan diarsipkan.');
    }
}

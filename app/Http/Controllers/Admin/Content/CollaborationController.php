<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\CollaborationRequest;
use App\Models\Collaboration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CollaborationController extends Controller
{
    public function index(): View { return view('admin.content.collaborations.index', ['collaborations' => Collaboration::orderBy('sort_order')->orderByDesc('id')->paginate(20)]); }
    public function create(): View { return view('admin.content.collaborations.form', ['collaboration' => new Collaboration]); }
    public function store(CollaborationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['logo'], $data['result_images']);
        $storedPaths = [];
        try {
            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('collaborations', 'public');
                if (! $path) throw new RuntimeException('Logo kolaborasi gagal disimpan.');
                $data['logo_path'] = $path;
                $storedPaths[] = $path;
            }
            $data['result_images'] = [];
            foreach ($request->file('result_images', []) as $file) {
                $path = $file->store('collaborations/results', 'public');
                if (! $path) throw new RuntimeException('Foto hasil kolaborasi gagal disimpan.');
                $data['result_images'][] = $path;
                $storedPaths[] = $path;
            }
            DB::transaction(fn () => Collaboration::create($data));
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.content.collaborations.index')->with('success', 'Kolaborasi tersimpan.');
    }
    public function edit(Collaboration $collaboration): View { return view('admin.content.collaborations.form', compact('collaboration')); }
    public function update(CollaborationRequest $request, Collaboration $collaboration): RedirectResponse
    {
        $data = $request->validated();
        unset($data['logo'], $data['result_images']);
        $images = $collaboration->result_images ?? [];
        $removedPaths = [];
        foreach ($request->input('remove_result_images', []) as $index) {
            if (isset($images[$index])) { $removedPaths[] = $images[$index]; unset($images[$index]); }
        }
        $images = array_values($images);
        $addedPaths = [];
        $oldLogoPath = $collaboration->logo_path;
        if ($request->boolean('remove_logo') && $oldLogoPath) {
            $data['logo_path'] = null;
            $removedPaths[] = $oldLogoPath;
        }
        try {
            foreach ($request->file('result_images', []) as $file) {
                $path = $file->store('collaborations/results', 'public');
                if (! $path) throw new RuntimeException('Foto hasil kolaborasi gagal disimpan.');
                $images[] = $path;
                $addedPaths[] = $path;
            }
            $data['result_images'] = $images;
            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('collaborations', 'public');
                if (! $path) throw new RuntimeException('Logo kolaborasi gagal disimpan.');
                $data['logo_path'] = $path;
                $addedPaths[] = $path;
                if ($oldLogoPath) $removedPaths[] = $oldLogoPath;
            }
            DB::transaction(fn () => $collaboration->update($data));
        } catch (Throwable $exception) {
            foreach ($addedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }
        foreach (array_unique($removedPaths) as $path) Storage::disk('public')->delete($path);

        return back()->with('success', 'Kolaborasi diperbarui.');
    }
    public function destroy(Collaboration $collaboration): RedirectResponse
    {
        $collaboration->update(['status' => 'archived']);
        return redirect()->route('admin.content.collaborations.index')->with('success', 'Kolaborasi diarsipkan.');
    }
}

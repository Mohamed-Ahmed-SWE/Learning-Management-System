<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    private const FILE_RULES = 'nullable|file|mimes:pdf,mp4,mov,avi,wmv|max:51200'; // 50 MB

    /** All materials for an admin, and only their own courses' materials for a teacher. */
    public function index(Request $request)
    {
        $user = $request->user();

        return Material::with('course')
            ->when(! $user->hasRole('admin'), fn ($q) => $q->whereRelation('course', 'teacher_id', $user->id))
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'file' => self::FILE_RULES,
        ]);

        Gate::authorize('manage-course', Course::findOrFail($data['course_id']));

        $material = Material::create([
            ...collect($data)->except('file'),
            ...$this->saveFile($request->file('file')),
        ]);

        return response()->json($material, 201);
    }

    public function show(Material $material)
    {
        Gate::authorize('view-course', $material->course);

        return $material;
    }

    public function update(Request $request, Material $material)
    {
        Gate::authorize('manage-course', $material->course);

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'nullable|string',
            'file' => self::FILE_RULES,
        ]);

        $oldFile = $material->pdf_path;
        $newFile = $this->saveFile($request->file('file'));

        $material->update([...collect($data)->except('file'), ...$newFile]);

        if ($newFile && $oldFile) {
            Storage::delete($oldFile);
        }

        return response()->json($material);
    }

    public function destroy(Material $material)
    {
        Gate::authorize('manage-course', $material->course);

        $material->delete();

        if ($material->pdf_path) {
            Storage::delete($material->pdf_path);
        }

        return response()->json(['message' => 'Material deleted successfully']);
    }

    public function download(Material $material)
    {
        Gate::authorize('view-course', $material->course);

        return $this->sendFile($material->pdf_path, $material->title);
    }

    private function saveFile(?UploadedFile $file): array
    {
        if (! $file) {
            return [];
        }

        return [
            'pdf_path' => $file->store('materials'),
            'file_type' => $file->extension() === 'pdf' ? 'pdf' : 'video',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\EduModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// POST and PUT /admin/modules (API.md §12.6).
class StoreEduModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            // unique across soft-deleted rows too, matching the database index
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('edu_modules', 'slug')->ignore($this->route('module'))],
            'category' => ['required', Rule::in(EduModule::CATEGORIES)],
            'summary' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            // optional, but never null: the columns are NOT NULL with defaults
            'reading_minutes' => ['sometimes', 'required', 'integer', 'between:1,60'],
            'sort_order' => ['sometimes', 'required', 'integer', 'between:0,255'],
            'is_published' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'title.max' => 'Judul maksimal 150 karakter.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.max' => 'Slug maksimal 160 karakter.',
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ini sudah dipakai materi lain.',
            'category.*' => 'Pilih kategori materi.',
            'summary.required' => 'Ringkasan wajib diisi.',
            'summary.max' => 'Ringkasan maksimal 255 karakter.',
            'content.required' => 'Isi materi wajib diisi.',
            'reading_minutes.*' => 'Waktu baca harus 1 sampai 60 menit.',
            'sort_order.*' => 'Urutan harus bilangan bulat 0 sampai 255.',
            'is_published.*' => 'Pilih tampil atau tidak.',
        ];
    }
}

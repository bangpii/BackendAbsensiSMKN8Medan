<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\CmsHomeSection;

class CmsHomeController extends Controller
{
    public function index()
    {
        $sections = CmsHomeSection::where('is_active', true)
            ->orderBy('urutan')
            ->get()
            ->map(function ($section) {
                return [
                    'section_id' => $section->id,
                    'type'       => $section->section_type,
                    'urutan'     => $section->urutan,
                    'data'       => $section->data(),
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $sections
        ]);
    }
}

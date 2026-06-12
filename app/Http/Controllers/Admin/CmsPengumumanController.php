<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPengumuman;
use App\Events\CmsPengumumanUpdated;
use Illuminate\Http\Request;
use App\Models\CmsHomeSection;
use App\Events\CmsHomeUpdated;

class CmsPengumumanController extends Controller
{
    public function index()
    {
        $data = CmsPengumuman::with('admin')
            ->orderBy('is_pinned', 'desc')
            ->orderBy('urutan')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi'   => 'required|string',
            'icon'  => 'nullable|string',
        ]);

        $data = $request->all();
        $data['admin_id'] = auth()->user()->admin?->id;
        $data['warna'] = $data['warna'] ?? '#2563EB';
        $data['icon'] = $data['icon'] ?? 'info';
        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_pinned'] = $request->boolean('is_pinned', false);

        $pengumuman = CmsPengumuman::create($data);

        // 🔥 otomatis tampil di home siswa
        CmsHomeSection::create([
            'section_type' => 'pengumuman',
            'ref_id'       => $pengumuman->id,
            'is_active'    => true,
            'urutan'       => $pengumuman->urutan ?? 0,
        ]);

        // 🔥 realtime
        broadcast(new CmsPengumumanUpdated('created', $pengumuman))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil dibuat',
            'data'    => $pengumuman
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $pengumuman = CmsPengumuman::findOrFail($id);
        $pengumuman->update($request->all());

        // 🔥 sync home section
        CmsHomeSection::where([
            'section_type' => 'pengumuman',
            'ref_id'       => $pengumuman->id
        ])->update([
            'is_active' => $pengumuman->is_active,
            'urutan'    => $pengumuman->urutan,
        ]);

        // 🔥 realtime
        broadcast(new CmsPengumumanUpdated('updated', $pengumuman))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil diupdate',
            'data'    => $pengumuman
        ]);
    }

    public function destroy($id)
    {
        $pengumuman = CmsPengumuman::findOrFail($id);
        // 🔥 hapus dari home
        CmsHomeSection::where([
            'section_type' => 'pengumuman',
            'ref_id'       => $pengumuman->id
        ])->delete();

        $pengumuman->delete();

        // 🔥 realtime
        broadcast(new CmsPengumumanUpdated('deleted', $pengumuman))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil dihapus'
        ]);
    }

    public function toggle($id)
    {
        $pengumuman = CmsPengumuman::findOrFail($id);

        $pengumuman->update([
            'is_active' => !$pengumuman->is_active
        ]);

        // 🔥 sync home section
        CmsHomeSection::where([
            'section_type' => 'pengumuman',
            'ref_id'       => $pengumuman->id
        ])->update([
            'is_active' => $pengumuman->is_active
        ]);

        // 🔥 realtime
        broadcast(new CmsPengumumanUpdated('updated', $pengumuman))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json($pengumuman);
    }
}

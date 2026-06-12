<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsEvent;
use App\Events\CmsEventUpdated;
use Illuminate\Http\Request;
use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\Log;
use App\Models\CmsHomeSection;
use App\Events\CmsHomeUpdated;

class CmsEventController extends Controller
{
    protected $cloudinary;

    public function __construct()
    {
        $this->cloudinary = new Cloudinary([
            'cloud' => [
                'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                'api_key'    => env('CLOUDINARY_API_KEY'),
                'api_secret' => env('CLOUDINARY_API_SECRET'),
            ],
        ]);
    }

    public function index()
    {
        $events = CmsEvent::with('admin')
            ->orderBy('urutan')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($events);
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul'           => 'required|string|max:255',
            'deskripsi'       => 'nullable|string',
            'kategori'        => 'nullable|string',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'gambar'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'warna'           => 'nullable|string',
        ]);

        $data = $request->except('gambar');
        $data['admin_id'] = auth()->user()->admin?->id;
        $data['warna'] = $data['warna'] ?? '#2563EB';
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('gambar')) {
            try {
                $upload = $this->cloudinary->uploadApi()->upload(
                    $request->file('gambar')->getRealPath(),
                    ['folder' => 'cms/events']
                );
                $data['gambar_url'] = $upload['secure_url'];
            } catch (\Exception $e) {
                Log::error('Cloudinary Event Error: ' . $e->getMessage());
                return response()->json(['message' => 'Gagal upload gambar ke Cloudinary'], 500);
            }
        }

        $event = CmsEvent::create($data);

        // 🔥 otomatis tampil di home siswa
        CmsHomeSection::create([
            'section_type' => 'event',
            'ref_id'       => $event->id,
            'is_active'    => true,
            'urutan'       => $event->urutan ?? 0,
        ]);

        // realtime
        broadcast(new CmsEventUpdated('created', $event))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dibuat',
            'data'    => $event
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $event = CmsEvent::findOrFail($id);

        $request->validate([
            'judul'           => 'required|string|max:255',
            'deskripsi'       => 'nullable|string',
            'kategori'        => 'nullable|string',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'gambar'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $data = $request->except('gambar');
        $data['admin_id'] = auth()->user()->admin?->id;

        if ($request->hasFile('gambar')) {
            try {
                $upload = $this->cloudinary->uploadApi()->upload(
                    $request->file('gambar')->getRealPath(),
                    ['folder' => 'cms/events']
                );
                $data['gambar_url'] = $upload['secure_url'];
            } catch (\Exception $e) {
                Log::error('Cloudinary Update Error: ' . $e->getMessage());
            }
        }

        $event->update($data);
        // 🔥 sync home section
        CmsHomeSection::where([
            'section_type' => 'event',
            'ref_id'       => $event->id
        ])->update([
            'is_active' => $event->is_active,
            'urutan'    => $event->urutan,
        ]);

        broadcast(new CmsEventUpdated('updated', $event))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil diupdate',
            'data'    => $event
        ]);
    }

    public function destroy($id)
    {
        $event = CmsEvent::findOrFail($id);
        // 🔥 hapus dari home
        CmsHomeSection::where([
            'section_type' => 'event',
            'ref_id'       => $event->id
        ])->delete();
        $event->delete();

        broadcast(new CmsEventUpdated('deleted', $event))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dihapus'
        ]);
    }

    public function toggle($id)
    {
        $event = CmsEvent::findOrFail($id);

        $event->update([
            'is_active' => !$event->is_active
        ]);

        // 🔥 sync home section
        CmsHomeSection::where([
            'section_type' => 'event',
            'ref_id'       => $event->id
        ])->update([
            'is_active' => $event->is_active
        ]);

        broadcast(new CmsEventUpdated('updated', $event))->toOthers();
        broadcast(new CmsHomeUpdated())->toOthers();

        return response()->json($event);
    }
}

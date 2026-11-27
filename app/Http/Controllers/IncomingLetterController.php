<?php

namespace App\Http\Controllers;

use App\Enums\LetterType;
use App\Http\Requests\StoreLetterRequest;
use App\Http\Requests\UpdateLetterRequest;
use App\Models\Attachment;
use App\Models\Classification;
use App\Models\Config;
use App\Models\Letter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Exception;

class IncomingLetterController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $query = Letter::incoming();
        $query = $this->applyFilters($request, $query);

        return view('pages.transaction.incoming.index', [
            'data' => $query->render($request->search),
            'search' => $request->search,
            'classification_code' => $request->classification_code,
            'classifications' => Classification::all(),
        ]);
    }

    /**
     * Display a listing of the incoming letter agenda.
     *
     * @param Request $request
     * @return View
     */
    public function agenda(Request $request): View
    {
        $query = Letter::incoming();
        $query = $this->applyFilters($request, $query);

        return view('pages.transaction.incoming.agenda', [
            'data' => $query->agenda($request->since, $request->until, $request->filter)->render($request->search),
            'search' => $request->search,
            'since' => $request->since,
            'until' => $request->until,
            'filter' => $request->filter,
            'classification_code' => $request->classification_code,
            'classifications' => Classification::all(),
            'query' => $request->getQueryString(),
        ]);
    }

    /**
     * @param Request $request
     * @return View
     */
    public function print(Request $request): View
    {
        $agenda = __('menu.agenda.menu');
        $letter = __('menu.agenda.incoming_letter');
        $title = App::getLocale() == 'id' ? "$agenda $letter" : "$letter $agenda";

        $query = Letter::incoming();
        $query = $this->applyFilters($request, $query);

        return view('pages.transaction.incoming.print', [
            'data' => $query->agenda($request->since, $request->until, $request->filter)->get(),
            'search' => $request->search,
            'since' => $request->since,
            'until' => $request->until,
            'filter' => $request->filter,
            'classification_code' => $request->classification_code,
            'config' => Config::pluck('value', 'code')->toArray(),
            'title' => $title,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create(): View
    {
        return view('pages.transaction.incoming.create', [
            'classifications' => Classification::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param StoreLetterRequest $request
     * @return RedirectResponse
     */
    public function store(StoreLetterRequest $request): RedirectResponse
    {
        try {
            $user = auth()->user();

            if ($request->type != LetterType::INCOMING->type()) throw new Exception(__('menu.transaction.incoming_letter'));
            $newLetter = $request->validated();
            $newLetter['user_id'] = $user->id;
            $letter = Letter::create($newLetter);
            if ($request->hasFile('attachments')) {
                foreach ($request->attachments as $attachment) {
                    $extension = $attachment->getClientOriginalExtension();
                    if (!in_array($extension, ['png', 'jpg', 'jpeg', 'pdf'])) continue;
                    $filename = time() . '-' . $attachment->getClientOriginalName();
                    $filename = str_replace(' ', '-', $filename);
                    $attachment->storeAs('public/attachments', $filename);
                    Attachment::create([
                        'filename' => $filename,
                        'extension' => $extension,
                        'user_id' => $user->id,
                        'letter_id' => $letter->id,
                    ]);
                }
            }
            return redirect()
                ->route('transaction.incoming.index')
                ->with('success', __('menu.general.success'));
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @param Letter $incoming
     * @return View
     */
    public function show(Letter $incoming): View
    {
        return view('pages.transaction.incoming.show', [
            'data' => $incoming->load(['classification', 'user', 'attachments']),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Letter $incoming
     * @return View
     */
    public function edit(Letter $incoming): View
    {
        return view('pages.transaction.incoming.edit', [
            'data' => $incoming,
            'classifications' => Classification::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param UpdateLetterRequest $request
     * @param Letter $incoming
     * @return RedirectResponse
     */
    public function update(UpdateLetterRequest $request, Letter $incoming): RedirectResponse
    {
        try {
            $incoming->update($request->validated());
            if ($request->hasFile('attachments')) {
                foreach ($request->attachments as $attachment) {
                    $extension = $attachment->getClientOriginalExtension();
                    if (!in_array($extension, ['png', 'jpg', 'jpeg', 'pdf'])) continue;
                    $filename = time() . '-' . $attachment->getClientOriginalName();
                    $filename = str_replace(' ', '-', $filename);
                    $attachment->storeAs('public/attachments', $filename);
                    Attachment::create([
                        'filename' => $filename,
                        'extension' => $extension,
                        'user_id' => auth()->user()->id,
                        'letter_id' => $incoming->id,
                    ]);
                }
            }
            return back()->with('success', __('menu.general.success'));
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param Letter $incoming
     * @return RedirectResponse
     */
    public function destroy(Letter $incoming): RedirectResponse
    {
        try {
            $incoming->delete();
            return redirect()
                ->route('transaction.incoming.index')
                ->with('success', __('menu.general.success'));
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Mengunduh semua lampiran surat masuk sesuai dengan filter pencarian.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function downloadAll(Request $request)
    {
        $lettersQuery = Letter::incoming();
        $lettersQuery = $this->applyFilters($request, $lettersQuery);
        $letters = $lettersQuery->with('attachments')->get();

        if ($letters->isEmpty()) {
            return back()->with('error', 'Tidak ada surat yang ditemukan dengan filter tersebut.');
        }

        $zipFileName = 'surat_masuk_' . now()->format('Ymd_His') . '.zip';
        $zipFilePath = storage_path('app/' . $zipFileName);

        try {
            $zip = new ZipArchive;
            if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
                $filesAddedCount = 0;
                foreach ($letters as $letter) {
                    foreach ($letter->attachments as $attachment) {
                        $filePathOnDisk = 'attachments/' . $attachment->filename;
                        
                        if (Storage::disk('public')->exists($filePathOnDisk)) {
                            $absoluteFilePath = Storage::disk('public')->path($filePathOnDisk);
                            $fileNameInZip = 'surat_' . $letter->reference_number . '/' . $attachment->filename;
                            
                            $zip->addFile($absoluteFilePath, $fileNameInZip);
                            $filesAddedCount++;
                        } else {
                            Log::warning("File lampiran tidak ditemukan: {$filePathOnDisk} (Surat ID: {$letter->id}, Nomor: {$letter->reference_number})");
                        }
                    }
                }
                $zip->close();
    
                if ($filesAddedCount === 0) {
                    if (file_exists($zipFilePath)) {
                        unlink($zipFilePath);
                    }
                    return back()->with('error', 'Tidak ada lampiran yang ditemukan untuk diunduh. Periksa log aplikasi untuk detailnya.');
                }
            } else {
                return back()->with('error', "Gagal membuka/membuat file ZIP. Pastikan izin folder 'storage/app' benar.");
            }
        } catch (\Throwable $e) {
            Log::error('DownloadAll error: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan fatal saat membuat file ZIP. Silakan periksa log aplikasi.');
        }

        return response()->download($zipFilePath)->deleteFileAfterSend(true);
    }

    /**
     * Apply filters to the letter query.
     *
     * @param Request $request
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function applyFilters(Request $request, $query)
    {
        if ($request->filled('search_reference')) {
            $query->where('reference_number', 'like', '%' . $request->search_reference . '%');
        }

        if ($request->filled('search_subject')) {
            $query->where('description', 'like', '%' . $request->search_subject . '%');
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('letter_date', [$request->start_date, $request->end_date]);
        }

        if ($request->filled('classification_code') && $request->classification_code != 'all') {
            $query->where('classification_code', $request->classification_code);
        }

        return $query;
    }
}
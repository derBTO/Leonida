<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TextProposal;
use App\Services\TextCorrections;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Textkorrektur: Export, Vorschläge hochladen, alt/neu prüfen, übernehmen oder verwerfen (nur Admin). */
class TextCorrectionController extends Controller
{
    public function export(TextCorrections $texts): Response
    {
        $name = 'leonida-texte-'.now()->format('Y-m-d-His').'.json';

        return response()->json($texts->export(), 200, [
            'Content-Disposition' => "attachment; filename=\"$name\"",
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function index(): JsonResponse
    {
        $items = TextProposal::query()->with('creator:id,username')->latest('id')->limit(50)->get()
            ->map(fn (TextProposal $p) => $this->summary($p));

        return response()->json(['items' => $items]);
    }

    public function show(TextProposal $proposal): JsonResponse
    {
        return response()->json(['item' => $this->summary($proposal) + ['items' => $proposal->items]]);
    }

    public function store(Request $request, TextCorrections $texts): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:20480']], ['file.required' => 'Bitte eine Korrekturdatei wählen.']);
        $file = $request->file('file');
        $data = json_decode((string) file_get_contents($file->getRealPath()), true);
        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist kein gültiges JSON.']);
        }
        $proposal = $texts->propose($data, $file->getClientOriginalName());

        return response()->json(['item' => $this->summary($proposal->fresh('creator')) + ['items' => $proposal->items]], 201);
    }

    public function decide(Request $request, TextProposal $proposal, TextCorrections $texts): JsonResponse
    {
        $data = $request->validate([
            'keys' => ['required', 'array', 'min:1'],
            'keys.*' => ['string'],
            'accept' => ['required', 'boolean'],
        ]);
        $result = $texts->decide($proposal, $data['keys'], (bool) $data['accept']);
        $proposal->refresh()->load('creator:id,username');

        return response()->json(['result' => $result, 'item' => $this->summary($proposal) + ['items' => $proposal->items]]);
    }

    public function destroy(TextProposal $proposal): JsonResponse
    {
        $proposal->delete();

        return response()->json(['deleted' => true]);
    }

    private function summary(TextProposal $p): array
    {
        $count = fn (string $status) => collect($p->items)->where('status', $status)->count();

        return [
            'id' => $p->id, 'name' => $p->name, 'status' => $p->status, 'created_at' => $p->created_at?->toIso8601String(),
            'created_by' => $p->creator?->username,
            'counts' => ['pending' => $count('pending'), 'conflict' => $count('conflict'), 'applied' => $count('applied'), 'rejected' => $count('rejected')],
        ];
    }
}

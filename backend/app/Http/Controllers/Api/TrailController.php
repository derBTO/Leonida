<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trail;
use App\Models\TrailStep;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Puzzle (früher „Spuren“; A → B → C → Belohnung). Schritte zeigen nur auf Hinweise. Lesen ist öffentlich, Fortschritt gibt es nur angemeldet und pro Person.
 * Schritte werden beim Speichern als Ganzes übergeben; vorhandene Schritte behalten über ihre id
 * den Fortschritt. „parallel“ = gleiche Nummer wie der vorige Schritt.
 */
class TrailController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100'], 'author' => ['nullable', 'integer']]);
        $query = Trail::query()->with(['steps', 'createdBy', 'weapons:id,name', 'vehicles:id,name'])->orderByRaw('lower(name)');
        if ($q = trim((string) $request->query('q'))) {
            $query->whereRaw('lower(name) LIKE ?', ['%'.mb_strtolower(addcslashes($q, '\\%_')).'%']);
        }
        if ($request->filled('author')) {
            $query->where('created_by', (int) $request->query('author'));
        }
        $trails = $query->get();
        $done = Trail::doneSteps(Auth::id(), $trails->flatMap->steps->pluck('id')->all());

        return response()->json(['items' => $trails->map(fn (Trail $t) => $t->toSummary($done))->all()]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['item' => Trail::query()->findOrFail($id)->toApi(Auth::id())]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $trail = DB::transaction(function () use ($data) {
            $trail = Trail::query()->create([
                'uuid' => (string) Str::uuid(),
                'name' => $data['name'],
                'description' => $data['description'],
                'branches' => $data['branches'],
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
            $this->syncSteps($trail, $data['steps']);
            $this->syncRewards($trail, $data);
            AuditLogger::log('create', 'trail', $trail->id, $trail->name, ['steps' => count($data['steps'])]);

            return $trail;
        });

        return response()->json(['item' => $trail->fresh()->toApi(Auth::id())], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $trail = Trail::query()->findOrFail($id);
        $this->ensureOwner($trail->created_by);
        $data = $this->validated($request);
        DB::transaction(function () use ($trail, $data) {
            $before = ['name' => $trail->name, 'steps' => $trail->steps()->count()];
            $trail->fill(['name' => $data['name'], 'description' => $data['description'], 'branches' => $data['branches'], 'updated_by' => Auth::id()]);
            $trail->touch();
            $trail->save();
            $this->syncSteps($trail, $data['steps']);
            $this->syncRewards($trail, $data);
            AuditLogger::log('update', 'trail', $trail->id, $trail->name, AuditLogger::diff($before, ['name' => $trail->name, 'steps' => count($data['steps'])]));
        });

        return response()->json(['item' => $trail->fresh()->toApi(Auth::id())]);
    }

    public function destroy(int $id): JsonResponse
    {
        $trail = Trail::query()->findOrFail($id);
        $this->ensureOwner($trail->created_by);
        $trail->delete();
        AuditLogger::log('delete', 'trail', $id, $trail->name);

        return response()->json(['deleted' => true]);
    }

    /** Schritt für die angemeldete Person als erledigt markieren oder zurücksetzen. */
    public function progress(Request $request, int $id, int $step): JsonResponse
    {
        $data = $request->validate(['done' => ['required', 'boolean']]);
        $trail = Trail::query()->findOrFail($id);
        $stepModel = TrailStep::query()->where('trail_id', $trail->id)->findOrFail($step);
        $key = ['user_id' => Auth::id(), 'trail_step_id' => $stepModel->id];
        if ($data['done']) {
            DB::table('trail_step_progress')->insertOrIgnore($key + ['done_at' => now()]);
        } else {
            DB::table('trail_step_progress')->where($key)->delete();
        }

        return response()->json(['item' => $trail->toApi(Auth::id())]);
    }

    /** Eigenen Fortschritt im Puzzle löschen. */
    public function resetProgress(int $id): JsonResponse
    {
        $trail = Trail::query()->findOrFail($id);
        DB::table('trail_step_progress')->where('user_id', Auth::id())
            ->whereIn('trail_step_id', $trail->steps()->pluck('id'))->delete();

        return response()->json(['item' => $trail->toApi(Auth::id())]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'regex:/\S/u'],
            'description' => ['nullable', 'string', 'max:20000'],
            'steps' => ['present', 'array', 'max:200'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.title' => ['required', 'string', 'max:200', 'regex:/\S/u'],
            'steps.*.description' => ['nullable', 'string', 'max:5000'],
            'steps.*.pin_id' => ['nullable', 'integer', Rule::exists('pins', 'id')->where('kind', 'hint')],
            'weapon_ids' => ['nullable', 'array', 'max:100'],
            'weapon_ids.*' => ['distinct', 'integer', 'exists:weapons,id'],
            'vehicle_ids' => ['nullable', 'array', 'max:100'],
            'vehicle_ids.*' => ['distinct', 'integer', 'exists:vehicles,id'],
            'steps.*.parallel' => ['nullable', 'boolean'],
            'steps.*.branch' => ['nullable', 'integer', 'min:0', 'max:3'],
            'branches' => ['nullable', 'array', 'max:4'],
            'branches.*' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Der Name fehlt.',
            'name.regex' => 'Der Name darf nicht leer sein.',
            'steps.*.title.required' => 'Jeder Schritt braucht eine kurze Beschreibung.',
            'steps.*.title.regex' => 'Jeder Schritt braucht eine kurze Beschreibung.',
            'steps.*.pin_id.exists' => 'Ein Puzzle-Schritt kann nur auf einen vorhandenen Hinweis zeigen.',
        ]);
        $blank = fn ($v) => is_string($v) && trim($v) !== '' ? $v : null;

        // Verzweigung: entweder keine oder 2–4 Stränge, jeder Strang hat Schritte. Reihenfolge: gemeinsame
        // Schritte, dann die Stränge, optional danach wieder gemeinsame Schritte (Zusammenführung)
        $branches = array_values($data['branches'] ?? []);
        $steps = array_values($data['steps']);
        $problems = [];
        if (count($branches) === 1) {
            $problems['branches'] = 'Eine Verzweigung braucht mindestens zwei Stränge.';
        }
        $seenBranch = false;
        $merged = false;
        foreach ($steps as $i => $s) {
            $b = $s['branch'] ?? null;
            if ($b !== null && $b >= count($branches)) {
                $problems["steps.$i.branch"] = 'Diesen Strang gibt es nicht.';
            } elseif ($b !== null && $merged) {
                $problems["steps.$i.branch"] = 'Nach der Zusammenführung gibt es keine Stränge mehr.';
            }
            $merged = $merged || ($b === null && $seenBranch);
            $seenBranch = $seenBranch || $b !== null;
        }
        foreach (array_keys($branches) as $b) {
            if (! collect($steps)->contains(fn ($s) => ($s['branch'] ?? null) === $b)) {
                $problems['branches'] = 'Jeder Strang braucht mindestens einen Schritt.';
            }
        }
        if ($problems) {
            throw ValidationException::withMessages($problems);
        }

        return [
            'name' => trim($data['name']),
            'description' => $blank($data['description'] ?? null),
            'weapon_ids' => array_values($data['weapon_ids'] ?? []),
            'vehicle_ids' => array_values($data['vehicle_ids'] ?? []),
            'branches' => array_map(fn ($n, $i) => is_string($n) && trim($n) !== '' ? trim($n) : 'Strang '.chr(65 + $i), $branches, array_keys($branches)),
            'steps' => array_map(fn ($s) => [
                'id' => $s['id'] ?? null,
                'title' => trim($s['title']),
                'description' => $blank($s['description'] ?? null),
                'pin_id' => $s['pin_id'] ?? null,
                'parallel' => (bool) ($s['parallel'] ?? false),
                'branch' => $s['branch'] ?? null,
            ], $steps),
        ];
    }

    private function syncRewards(Trail $trail, array $data): void
    {
        $order = fn (array $ids) => collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->all();
        $trail->weapons()->sync($order($data['weapon_ids']));
        $trail->vehicles()->sync($order($data['vehicle_ids']));
    }

    private function syncSteps(Trail $trail, array $steps): void
    {
        $existing = $trail->steps()->get()->keyBy('id');
        $keep = [];
        // Nummern: gemeinsamer Teil zählt hoch, jeder Strang zählt ab dem letzten gemeinsamen Schritt weiter;
        // nach der Zusammenführung geht es nach dem längsten Strang weiter (A3, B3, B4 → 5)
        $common = 0;
        $last = [];
        $merged = false;
        foreach ($steps as $i => $s) {
            $b = $s['branch'] ?? null;
            $merge = $b === null && $last && ! $merged;
            $prev = $merge ? max($last) : ($b === null ? $common : ($last[$b] ?? $common));
            $first = $merge || ($b === null ? $common === 0 : ! isset($last[$b]));
            $merged = $merged || $merge;
            // Erster Schritt (eines Strangs) ist nie parallel; parallel = gleiche Nummer wie der vorige
            $position = ($s['parallel'] && ! $first) ? $prev : $prev + 1;
            if ($b === null) {
                $common = $position;
            } else {
                $last[$b] = $position;
            }
            $attrs = ['position' => $position, 'sort_order' => $i, 'title' => $s['title'], 'description' => $s['description'], 'pin_id' => $s['pin_id'], 'branch' => $b];
            $step = $s['id'] ? $existing->get($s['id']) : null;
            if ($step) {
                $step->update($attrs);
            } else {
                $step = $trail->steps()->create($attrs);
            }
            $keep[] = $step->id;
        }
        $trail->steps()->whereNotIn('id', $keep ?: [0])->delete();
    }
}

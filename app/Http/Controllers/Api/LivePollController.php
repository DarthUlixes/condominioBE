<?php

namespace App\Http\Controllers\Api;

use App\Events\LivePollUpdated;
use App\Http\Controllers\Controller;
use App\Models\LivePoll;
use App\Models\LivePollOption;
use App\Models\LivePollVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LivePollController extends Controller
{
    public function active(): JsonResponse
    {
        $poll = LivePoll::query()
            ->where('is_active', true)
            ->with(['options', 'assemblyEvent'])
            ->latest()
            ->first();

        if (! $poll) {
            return response()->json(null);
        }

        return response()->json($this->formatPoll($poll));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede publicar encuestas.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string', 'max:255'],
            'assembly_event_id' => ['nullable', 'integer', 'exists:condo_assembly_events,id'],
        ]);

        $poll = DB::transaction(function () use ($data, $request) {
            LivePoll::query()->where('is_active', true)->update(['is_active' => false]);

            $poll = LivePoll::query()->create([
                'title' => $data['title'],
                'is_active' => true,
                'created_by' => $request->user()->id,
                'assembly_event_id' => $data['assembly_event_id'] ?? null,
            ]);

            foreach ($data['options'] as $i => $label) {
                LivePollOption::query()->create([
                    'live_poll_id' => $poll->id,
                    'label' => $label,
                    'sort_order' => $i,
                ]);
            }

            return $poll->load(['options', 'assemblyEvent']);
        });

        broadcast(new LivePollUpdated(
            pollId: $poll->id,
            title: $poll->title,
            options: $this->optionsPayload($poll),
        ));

        return response()->json($this->formatPoll($poll), 201);
    }

    public function vote(Request $request, int $pollId): JsonResponse
    {
        $data = $request->validate([
            'live_poll_option_id' => ['required', 'integer', 'exists:live_poll_options,id'],
        ]);

        $poll = LivePoll::query()->where('id', $pollId)->where('is_active', true)->firstOrFail();

        $option = LivePollOption::query()
            ->where('id', $data['live_poll_option_id'])
            ->where('live_poll_id', $poll->id)
            ->firstOrFail();

        $userId = $request->user()->id;

        $unchanged = false;

        DB::transaction(function () use ($poll, $option, $userId, &$unchanged) {
            $existing = LivePollVote::query()
                ->where('user_id', $userId)
                ->where('live_poll_id', $poll->id)
                ->first();

            if ($existing) {
                if ((int) $existing->live_poll_option_id === (int) $option->id) {
                    $unchanged = true;

                    return;
                }
                LivePollOption::query()->whereKey($existing->live_poll_option_id)->decrement('votes_count');
                $existing->update(['live_poll_option_id' => $option->id]);
                LivePollOption::query()->whereKey($option->id)->increment('votes_count');

                return;
            }

            LivePollVote::query()->create([
                'user_id' => $userId,
                'live_poll_id' => $poll->id,
                'live_poll_option_id' => $option->id,
            ]);
            LivePollOption::query()->whereKey($option->id)->increment('votes_count');
        });

        $poll->refresh()->load(['options', 'assemblyEvent']);

        if (! $unchanged) {
            broadcast(new LivePollUpdated(
                pollId: $poll->id,
                title: $poll->title,
                options: $this->optionsPayload($poll),
            ));
        }

        return response()->json($this->formatPoll($poll));
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede listar encuestas.');

        $rows = LivePoll::query()
            ->with(['assemblyEvent:id,title', 'options'])
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(fn (LivePoll $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'is_active' => $p->is_active,
                'assembly_event_id' => $p->assembly_event_id,
                'assembly_event_title' => $p->assemblyEvent?->title,
                'total_votes' => (int) $p->options->sum('votes_count'),
                'options_preview' => $p->options->pluck('label')->implode(' · '),
                'options' => $p->options->map(fn (LivePollOption $o) => [
                    'id' => $o->id,
                    'label' => $o->label,
                ])->values()->all(),
            ]);

        return response()->json($rows);
    }

    public function update(Request $request, LivePoll $poll): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede editar encuestas.');

        $wasActive = $poll->is_active;

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'assembly_event_id' => ['sometimes', 'nullable', 'integer', 'exists:condo_assembly_events,id'],
            'options' => ['sometimes', 'array', 'min:2'],
            'options.*' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($poll, $data): void {
            if (array_key_exists('is_active', $data) && $data['is_active'] === true) {
                LivePoll::query()->whereKeyNot($poll->id)->update(['is_active' => false]);
            }

            if (array_key_exists('title', $data)) {
                $poll->title = $data['title'];
            }
            if (array_key_exists('assembly_event_id', $data)) {
                $poll->assembly_event_id = $data['assembly_event_id'];
            }
            if (array_key_exists('is_active', $data)) {
                $poll->is_active = $data['is_active'];
            }

            $poll->save();

            if (isset($data['options'])) {
                LivePollVote::query()->where('live_poll_id', $poll->id)->delete();
                LivePollOption::query()->where('live_poll_id', $poll->id)->delete();
                foreach ($data['options'] as $i => $label) {
                    LivePollOption::query()->create([
                        'live_poll_id' => $poll->id,
                        'label' => $label,
                        'sort_order' => $i,
                    ]);
                }
            }
        });

        $poll->refresh()->load(['options', 'assemblyEvent']);

        if ($poll->is_active) {
            broadcast(new LivePollUpdated(
                pollId: $poll->id,
                title: $poll->title,
                options: $this->optionsPayload($poll),
            ));
        } elseif ($wasActive && ! $poll->is_active) {
            $this->broadcastActiveOrCleared();
        }

        return response()->json($this->formatPoll($poll));
    }

    public function destroy(Request $request, LivePoll $poll): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede eliminar encuestas.');

        $wasActive = $poll->is_active;

        $poll->delete();

        if ($wasActive) {
            $this->broadcastActiveOrCleared();
        }

        return response()->json(null, 204);
    }

    private function broadcastActiveOrCleared(): void
    {
        $active = LivePoll::query()
            ->where('is_active', true)
            ->with(['options', 'assemblyEvent'])
            ->latest('id')
            ->first();

        if ($active) {
            broadcast(new LivePollUpdated(
                pollId: $active->id,
                title: $active->title,
                options: $this->optionsPayload($active),
            ));

            return;
        }

        broadcast(new LivePollUpdated(0, '', [], cleared: true));
    }

    private function formatPoll(LivePoll $poll): array
    {
        $out = [
            'id' => $poll->id,
            'title' => $poll->title,
            'is_active' => $poll->is_active,
            'assembly_event_id' => $poll->assembly_event_id,
            'options' => $poll->options->map(fn (LivePollOption $o) => [
                'id' => $o->id,
                'label' => $o->label,
                'votes_count' => $o->votes_count,
            ])->values()->all(),
        ];

        if ($poll->relationLoaded('assemblyEvent') && $poll->assemblyEvent) {
            $out['assembly_event'] = [
                'id' => $poll->assemblyEvent->id,
                'title' => $poll->assemblyEvent->title,
                'starts_at' => $poll->assemblyEvent->starts_at?->toIso8601String(),
            ];
        } else {
            $out['assembly_event'] = null;
        }

        return $out;
    }

    private function optionsPayload(LivePoll $poll): array
    {
        return $poll->options->map(fn (LivePollOption $o) => [
            'id' => $o->id,
            'label' => $o->label,
            'votes_count' => $o->votes_count,
        ])->values()->all();
    }
}

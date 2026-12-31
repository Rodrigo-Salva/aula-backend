<?php

namespace App\Http\Controllers\API\v1\Communication;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\AnnouncementResource;
use App\Http\Resources\v1\ClassroomResource;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Classroom;
use App\Services\AnnouncementPublisher;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function classrooms()
    {
        return ClassroomResource::collection(Classroom::query()->with('academicYear')->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->get());
    }

    public function index(Request $request)
    {
        $manage = $request->user()->hasPermission('communications.manage');
        $query = Announcement::query()->with(['creator', 'classroom'])->withCount(['deliveries', 'reads'])
            ->withExists(['reads as read_by_user' => fn ($reads) => $reads->where('user_id', $request->user()->id)]);
        if (! $manage || $request->boolean('published_only')) {
            $query->where('status', 'published')->whereHas('deliveries', fn ($delivery) => $delivery->where('user_id', $request->user()->id)->where('channel', 'in_app'))
                ->where(fn ($active) => $active->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        }
        // Para la campana: solo lo publicado para este usuario que aún no abrió.
        $query->when($request->boolean('unread'), fn ($q) => $q->whereDoesntHave('reads', fn ($reads) => $reads->where('user_id', $request->user()->id)));
        $query->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status));

        return AnnouncementResource::collection($query->latest()->paginate(min(100, max(1, $request->integer('per_page', 20)))));
    }

    public function store(Request $request): JsonResponse
    {
        $this->manage($request);
        $data = $this->validated($request);
        $announcement = Announcement::create($data + ['created_by' => $request->user()->id, 'status' => ($data['scheduled_for'] ?? null) ? 'scheduled' : 'draft']);

        return response()->json(['message' => 'Comunicado guardado.', 'data' => new AnnouncementResource($announcement->load(['creator', 'classroom']))], 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $this->manage($request);
        abort_if($announcement->status === 'published', 422, 'Un comunicado publicado no puede editarse.');
        $data = $this->validated($request);
        $announcement->update($data + ['status' => ($data['scheduled_for'] ?? null) ? 'scheduled' : 'draft']);

        return response()->json(['message' => 'Comunicado actualizado.', 'data' => new AnnouncementResource($announcement->refresh()->load(['creator', 'classroom']))]);
    }

    public function publish(Request $request, Announcement $announcement, AnnouncementPublisher $publisher): JsonResponse
    {
        $this->manage($request);
        abort_if($announcement->status === 'published', 422, 'El comunicado ya fue publicado.');
        $announcement = $publisher->publish($announcement);

        return response()->json(['message' => 'Comunicado publicado.', 'data' => new AnnouncementResource($announcement->load(['creator', 'classroom'])->loadCount(['deliveries', 'reads']))]);
    }

    public function read(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status === 'published' && $announcement->deliveries()->where('user_id', $request->user()->id)->exists(), 404);
        AnnouncementRead::updateOrCreate(['announcement_id' => $announcement->id, 'user_id' => $request->user()->id], ['read_at' => now()]);

        return response()->json(['message' => 'Comunicado marcado como leído.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', Rule::in(Announcement::AUDIENCES)],
            'classroom_id' => [Rule::requiredIf($request->input('audience') === 'classroom'), 'nullable', Rule::exists('classrooms', 'id')->where('school_id', app(TenantContext::class)->id())],
            'channels' => ['required', 'array', 'min:1'], 'channels.*' => ['required', Rule::in(['in_app', 'email'])],
            'scheduled_for' => ['nullable', 'date', 'after:now'], 'expires_at' => ['nullable', 'date', 'after:now'],
        ]);
    }

    private function manage(Request $request): void
    {
        abort_unless($request->user()->hasPermission('communications.manage'), 403);
    }
}

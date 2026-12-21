<?php

namespace App\Http\Controllers;

use App\Models\DesignDraft;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\Drafts\DesignDraftWriter;
use App\Http\Requests\SaveDesignDraftRequest;

class DesignDraftController extends Controller
{
    public function store(SaveDesignDraftRequest $request, DesignDraftWriter $writer): JsonResponse
    {
        if ($request->user()->designDrafts()->count() >= DesignDraft::MAX_PER_USER) {
            return response()->json([
                'message' => __('site.drafts_limit', ['count' => DesignDraft::MAX_PER_USER]),
            ], 422);
        }

        $draft = $writer->save(null, $request->user()->id, $request->draftData());

        return response()->json(['data' => $this->payload($draft)], 201);
    }

    public function update(SaveDesignDraftRequest $request, DesignDraft $draft, DesignDraftWriter $writer): JsonResponse
    {
        $this->authorizeOwner($request, $draft);

        $draft = $writer->save($draft, $request->user()->id, $request->draftData());

        return response()->json(['data' => $this->payload($draft)]);
    }

    public function destroy(Request $request, DesignDraft $draft, DesignDraftWriter $writer): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeOwner($request, $draft);

        $writer->delete($draft);

        return $request->expectsJson()
            ? response()->json(null, 204)
            : back()->with('status', __('site.drafts_deleted'));
    }

    private function authorizeOwner(Request $request, DesignDraft $draft): void
    {
        // 404 rather than 403, so ids of other users' drafts are not confirmed.
        abort_unless($draft->user_id === $request->user()->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(DesignDraft $draft): array
    {
        return [
            'id' => $draft->id,
            'title' => $draft->title,
            'preview_url' => $draft->preview_url,
            'sides' => $draft->sides,
            'updated_at' => $draft->updated_at?->toIso8601String(),
        ];
    }
}

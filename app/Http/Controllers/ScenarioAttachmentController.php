<?php

namespace App\Http\Controllers;

use App\Models\ScenarioAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScenarioAttachmentController extends Controller
{
    public function __invoke(ScenarioAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->scenario);

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}

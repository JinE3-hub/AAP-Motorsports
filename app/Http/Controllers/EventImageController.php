<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Event header photos sent by the Mobility X CMS, which runs on another server. Each request is signed
 * with the key both apps share (MOTORSPORTS_MEDIA_KEY) over "{timestamp}|{action}|{subject}".
 */
class EventImageController extends Controller
{
    public const FOLDER = 'motorsports/events';

    public const PATH_PATTERN = '#^motorsports/events/[A-Za-z0-9_-]+\.(jpe?g|png|webp)$#';

    private const MAX_CLOCK_SKEW_SECONDS = 300;

    public static function signature(int $timestamp, string $action, string $subject): string
    {
        return hash_hmac('sha256', $timestamp.'|'.$action.'|'.$subject, (string) config('services.motorsports.media_key'));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);

        $file = $request->file('image');
        $this->authorizeSigned($request, 'store', hash_file('sha256', $file->getRealPath()));

        $path = Storage::disk('public')->putFileAs(self::FOLDER, $file, Str::uuid().'.'.$file->extension());

        return response()->json(['path' => $path], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $path = (string) $request->input('path');
        abort_unless(preg_match(self::PATH_PATTERN, $path) === 1, 422);
        $this->authorizeSigned($request, 'delete', $path);

        Storage::disk('public')->delete($path);

        return response()->json(['deleted' => true]);
    }

    private function authorizeSigned(Request $request, string $action, string $subject): void
    {
        $timestamp = (int) $request->header('X-Motorsports-Timestamp');

        abort_if(blank(config('services.motorsports.media_key')), 403);
        abort_if(abs(now()->timestamp - $timestamp) > self::MAX_CLOCK_SKEW_SECONDS, 403);
        abort_unless(hash_equals(self::signature($timestamp, $action, $subject), (string) $request->header('X-Motorsports-Signature')), 403);
    }
}

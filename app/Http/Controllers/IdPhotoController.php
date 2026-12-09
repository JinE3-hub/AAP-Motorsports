<?php

namespace App\Http\Controllers;

use App\Models\MotorsportApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An applicant's ID photo for the Mobility X CMS. The CMS signs "{reference_no}|{expires}" with the
 * key both apps share (MOTORSPORTS_MEDIA_KEY), so staff see the photo without the secret license link.
 */
class IdPhotoController extends Controller
{
    public static function signature(string $referenceNo, int $expires): string
    {
        return hash_hmac('sha256', $referenceNo.'|'.$expires, (string) config('services.motorsports.media_key'));
    }

    public function __invoke(Request $request, MotorsportApplication $application): StreamedResponse
    {
        $expires = (int) $request->query('expires');

        abort_if(blank(config('services.motorsports.media_key')), 403);
        abort_if($expires < now()->timestamp, 403);
        abort_unless(hash_equals(self::signature($application->reference_no, $expires), (string) $request->query('signature')), 403);
        abort_unless(Storage::disk('local')->exists($application->id_photo_path), 404);

        return Storage::disk('local')->response($application->id_photo_path, null, ['Cache-Control' => 'private, max-age=600']);
    }
}

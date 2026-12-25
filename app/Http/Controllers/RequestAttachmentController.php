<?php

namespace App\Http\Controllers;

use App\Models\ServiceOffer;
use App\Models\ServiceRequestAttachment;
use App\Services\ServiceRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fotos de una solicitud (disco privado). Las ven: el cliente dueño, los
 * profesionales que pueden ver la solicitud o que ya ofertaron en ella, y administración.
 */
class RequestAttachmentController extends Controller
{
    public function __invoke(Request $request, ServiceRequestAttachment $attachment, ServiceRequestService $service): StreamedResponse
    {
        $user = $request->user();
        $serviceRequest = $attachment->request;
        $profile = $user->professionalProfile;

        $allowed = $user->isAdmin()
            || $serviceRequest->client_id === $user->id
            || ($profile && ($service->canSee($profile, $serviceRequest)
                || ServiceOffer::where('professional_profile_id', $profile->id)->where('service_request_id', $serviceRequest->id)->exists()));

        abort_unless($allowed, 404);

        return Storage::disk('local')->response($attachment->path);
    }
}

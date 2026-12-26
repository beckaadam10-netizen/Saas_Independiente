<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HiringStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Payment;
use App\Models\ProfessionalCertification;
use App\Models\ProfessionalProfile;
use App\Models\Review;
use App\Models\ServiceHiring;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ComplaintService;
use App\Services\Notifier;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Panel administrativo. Cada acción que cambia datos queda auditada. */
class AdminPanelController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function dashboard(): Response
    {
        return Inertia::render('admin/Home', [
            'stats' => [
                'clients' => User::where('role', 'client')->count(),
                'professionals' => User::where('role', 'professional')->count(),
                'open_requests' => ServiceRequest::whereIn('status', array_map(fn ($s) => $s->value, RequestStatus::open()))->count(),
                'active_hirings' => ServiceHiring::whereIn('status', [HiringStatus::Confirmed->value, HiringStatus::InProgress->value])->count(),
                'pending_payments' => Payment::where('status', 'pending')->count(),
                'pending_verifications' => ProfessionalProfile::whereNotNull('verification_requested_at')->whereNull('verified_at')->count(),
                'open_complaints' => Complaint::where('status', 'open')->count(),
            ],
        ]);
    }

    // ----- Usuarios -----

    public function users(Request $request): Response
    {
        $q = trim((string) $request->query('q'));
        $role = in_array($request->query('role'), ['client', 'professional', 'admin'], true) ? $request->query('role') : null;

        return Inertia::render('admin/Users', [
            'users' => User::query()
                ->when($q, fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
                ->when($role, fn ($b) => $b->where('role', $role))
                ->latest()->paginate(30)->withQueryString()
                ->through(fn (User $u) => [
                    'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role->value, 'role_label' => $u->role->label(),
                    'suspended' => $u->isSuspended(), 'created_at' => $u->created_at->toIso8601String(),
                ]),
            'filters' => ['q' => $q, 'role' => $role],
        ]);
    }

    public function toggleSuspension(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin() || $user->id === $request->user()->id) {
            return back()->with('error', 'No se puede suspender a un administrador.');
        }
        $suspend = ! $user->isSuspended();
        $reason = $suspend ? $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'] : null;

        DB::transaction(function () use ($user, $suspend, $reason) {
            $user->forceFill(['suspended_at' => $suspend ? now() : null])->save();
            $this->audit->record($suspend ? 'user.suspended' : 'user.reactivated', $user, null, ['reason' => $reason]);
        });

        return back()->with('success', $suspend ? 'Usuario suspendido.' : 'Usuario reactivado.');
    }

    // ----- Verificaciones (no se venden) -----

    public function verifications(): Response
    {
        return Inertia::render('admin/Verifications', [
            'profiles' => ProfessionalProfile::whereNotNull('verification_requested_at')->whereNull('verified_at')
                ->with(['user:id,name,email', 'certifications'])->oldest('verification_requested_at')->get()
                ->map(fn (ProfessionalProfile $p) => [
                    'id' => $p->id, 'name' => $p->user->name, 'email' => $p->user->email, 'headline' => $p->headline,
                    'requested_at' => $p->verification_requested_at->toIso8601String(),
                    'certifications' => $p->certifications->map(fn (ProfessionalCertification $c) => [
                        'id' => $c->id, 'title' => $c->title, 'issuer' => $c->issuer, 'verified' => $c->verified_at !== null, 'has_file' => $c->file_path !== null,
                    ])->values(),
                ]),
        ]);
    }

    public function decideVerification(Request $request, ProfessionalProfile $profile): RedirectResponse
    {
        $data = $request->validate(['approve' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:255']]);
        if (! $data['approve'] && empty($data['note'])) {
            throw ValidationException::withMessages(['note' => 'Indica el motivo del rechazo.']);
        }

        DB::transaction(function () use ($profile, $data) {
            $profile->forceFill($data['approve']
                ? ['verified_at' => now(), 'verification_note' => null]
                : ['verification_requested_at' => null, 'verification_note' => $data['note']])->save();
            $this->audit->record($data['approve'] ? 'verification.approved' : 'verification.rejected', $profile, null, ['note' => $data['note'] ?? null]);
        });
        Notifier::send($profile->user, $data['approve'] ? 'Perfil verificado' : 'Verificación rechazada', $data['approve'] ? 'Tu perfil ahora muestra la insignia de verificado.' : "Motivo: {$data['note']}");

        return back()->with('success', $data['approve'] ? 'Perfil verificado.' : 'Verificación rechazada.');
    }

    public function toggleCertification(ProfessionalCertification $certification): RedirectResponse
    {
        DB::transaction(function () use ($certification) {
            $verified = $certification->verified_at === null;
            $certification->forceFill(['verified_at' => $verified ? now() : null])->save();
            $this->audit->record($verified ? 'certification.verified' : 'certification.unverified', $certification);
        });

        return back()->with('success', 'Certificación actualizada.');
    }

    // ----- Reclamos -----

    public function complaints(Request $request): Response
    {
        $status = in_array($request->query('status'), ['open', 'resolved', 'rejected'], true) ? $request->query('status') : 'open';

        return Inertia::render('admin/Complaints', [
            'status' => $status,
            'complaints' => Complaint::where('status', $status)->with(['complainant:id,name,email', 'hiring.request:id,title', 'hiring.charge'])
                ->oldest()->paginate(25)->withQueryString()
                ->through(fn (Complaint $c) => [
                    'id' => $c->id, 'type' => Complaint::TYPES[$c->type] ?? $c->type, 'description' => $c->description,
                    'complainant' => $c->complainant->only(['name', 'email']),
                    'by_professional' => $c->complainant_id !== $c->hiring->client_id,
                    'request_title' => $c->hiring->request->title, 'credits_charged' => $c->hiring->credits_charged,
                    'already_refunded' => $c->hiring->charge->refund()->exists(),
                    'resolution' => $c->resolution, 'credits_refunded' => $c->credits_refunded, 'created_at' => $c->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function resolveComplaint(Request $request, Complaint $complaint, ComplaintService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:resolved,rejected'],
            'resolution' => ['required', 'string', 'min:5', 'max:2000'],
            'refund' => ['required', 'boolean'],
        ], [], ['resolution' => 'resolución']);

        $service->resolve($complaint, $request->user(), $data['status'], $data['resolution'], (bool) $data['refund']);

        return back()->with('success', 'Reclamo cerrado.');
    }

    // ----- Reseñas -----

    public function reviews(): Response
    {
        return Inertia::render('admin/Reviews', [
            'reviews' => Review::with(['reviewer:id,name', 'reviewee:id,name'])->latest()->paginate(30)->through(fn (Review $r) => [
                'id' => $r->id, 'rating' => $r->rating, 'comment' => $r->comment, 'reviewer' => $r->reviewer->name, 'reviewee' => $r->reviewee->name,
                'hidden' => $r->hidden_at !== null, 'hidden_reason' => $r->hidden_reason, 'created_at' => $r->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function toggleReview(Request $request, Review $review, ReviewService $service): RedirectResponse
    {
        $hide = $review->hidden_at === null;
        $reason = $hide ? $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'] : null;
        $service->setHidden($review, $hide, $reason);

        return back()->with('success', $hide ? 'Reseña ocultada.' : 'Reseña visible nuevamente.');
    }

    // ----- Auditoría -----

    public function audit(Request $request): Response
    {
        $action = trim((string) $request->query('action'));

        return Inertia::render('admin/Audit', [
            'logs' => AuditLog::query()->when($action, fn ($q) => $q->where('action', 'like', "$action%"))
                ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
                ->select('audit_logs.*', 'users.name as user_name')
                ->orderByDesc('audit_logs.id')->paginate(50)->withQueryString()
                ->through(fn ($l) => [
                    'id' => $l->id, 'action' => $l->action, 'user' => $l->user_name, 'subject' => $l->subject_type ? "{$l->subject_type} #{$l->subject_id}" : null,
                    'old' => $l->old_values, 'new' => $l->new_values, 'ip' => $l->ip_address, 'created_at' => $l->created_at->toIso8601String(),
                ]),
            'action' => $action,
        ]);
    }
}

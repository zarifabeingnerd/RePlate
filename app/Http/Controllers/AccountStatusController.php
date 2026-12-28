<?php

namespace App\Http\Controllers;

use App\Models\VerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Verification workflow for participants: upload identity/organization
 * documents (stored on the private disk) and see review status.
 */
class AccountStatusController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('account.status', [
            'user' => $user->load('organization'),
            'requests' => $user->verificationRequests()->latest()->get(),
        ]);
    }

    public function storeVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        if ($user->verificationRequests()->where('status', 'pending')->exists()) {
            return back()->with('error', 'You already have a document under review.');
        }

        $data = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(VerificationRequest::DOCUMENT_TYPES))],
            'document_number' => ['nullable', 'string', 'max:64'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('replate.uploads.max_document_kb')],
        ]);

        $user->verificationRequests()->create([
            'document_type' => $data['document_type'],
            'document_number' => $data['document_number'] ?? null,
            'document_path' => $request->file('document')->store('verifications/'.$user->id, 'local'),
        ]);

        if ($user->status->value === 'rejected') {
            $user->forceFill(['status' => 'pending', 'status_reason' => null])->save();
        }

        return back()->with('success', 'Document submitted. An administrator will review it shortly.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function show(Request $request, string $path): StreamedResponse
    {
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            abort(404);
        }

        $isPrivateProof = str_starts_with($cleanPath, 'payment-proofs/');

        if ($isPrivateProof) {
            $user = $request->user();

            if (! $user) {
                abort(403, 'Anda harus masuk untuk mengakses bukti pembayaran.');
            }

            if (! $user->hasRole(User::ROLE_ADMIN, User::ROLE_RECEPTIONIST)) {
                $ownsProof = Payment::query()
                    ->where('proof_image', $cleanPath)
                    ->whereHas('reservation', fn ($q) => $q->where('user_id', $user->id))
                    ->exists();

                if (! $ownsProof) {
                    abort(403, 'Anda tidak memiliki izin untuk mengakses bukti pembayaran ini.');
                }
            }
        }

        if (! Storage::disk('public')->exists($cleanPath)) {
            abort(404);
        }

        $headers = $isPrivateProof
            ? ['Cache-Control' => 'private, no-store']
            : [];

        return Storage::disk('public')->response($cleanPath, null, $headers);
    }
}

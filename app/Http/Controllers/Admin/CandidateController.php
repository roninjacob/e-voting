<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCandidateRequest;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class CandidateController extends Controller
{
    public function index(Election $election): View
    {
        $election->load('positions.candidates');
        $canManageCandidates = $this->canManageCandidates($election);

        return view('admin.candidates', compact('election', 'canManageCandidates'));
    }

    public function store(StoreCandidateRequest $request, Election $election, Position $position): RedirectResponse
    {
        abort_unless($position->election_id === $election->id && $this->canManageCandidates($election), 404);
        $data = $request->safe()->except(['photo', 'remove_photo']);
        $data['is_active'] = $request->boolean('is_active', true);
        if ($request->hasFile('photo')) {
            try {
                $photoPath = $request->file('photo')->store('candidate-photos', 'public');
            } catch (Throwable $exception) {
                report($exception);

                return back()->withErrors(['photo' => 'The photo could not be saved. Please try again or add the candidate without a photo.'])->withInput();
            }

            if (! is_string($photoPath) || $photoPath === '') {
                return back()->withErrors(['photo' => 'The photo could not be saved. Please try again or add the candidate without a photo.'])->withInput();
            }

            $data['photo_path'] = $photoPath;
        }
        $position->candidates()->create($data);

        return back()->with('status', 'Candidate added.');
    }

    public function update(StoreCandidateRequest $request, Election $election, Candidate $candidate): RedirectResponse
    {
        abort_unless($candidate->position->election_id === $election->id && $this->canManageCandidates($election), 404);

        $data = $request->safe()->except(['photo', 'remove_photo']);
        $previousPhotoPath = $candidate->photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('photo')) {
            try {
                $newPhotoPath = $request->file('photo')->store('candidate-photos', 'public');
            } catch (Throwable $exception) {
                report($exception);

                return back()->withErrors(['photo' => 'The new photo could not be saved. Please try again or save the candidate details without changing the photo.'])->withInput();
            }

            if (! is_string($newPhotoPath) || $newPhotoPath === '') {
                return back()->withErrors(['photo' => 'The new photo could not be saved. Please try again or save the candidate details without changing the photo.'])->withInput();
            }

            $data['photo_path'] = $newPhotoPath;
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }

        $candidate->update($data);

        if ($previousPhotoPath && $candidate->photo_path !== $previousPhotoPath) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return back()->with('status', 'Candidate updated.');
    }

    public function destroy(Election $election, Candidate $candidate): RedirectResponse
    {
        abort_unless($candidate->position->election_id === $election->id && $this->canManageCandidates($election), 404);
        if ($candidate->photo_path) {
            Storage::disk('public')->delete($candidate->photo_path);
        }
        $candidate->delete();

        return back()->with('status', 'Candidate removed.');
    }

    private function canManageCandidates(Election $election): bool
    {
        return in_array($election->status, ['draft', 'configured'], true)
            && ! $election->voteReceipts()->exists();
    }
}

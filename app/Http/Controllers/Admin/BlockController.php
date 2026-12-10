<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlockRequest;
use App\Models\Block;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BlockController extends Controller
{
    public function index(): View
    {
        return view('admin.blocks', [
            'blocks' => Block::query()
                ->withCount([
                    'users',
                    'electionEligibilities',
                    'elections as locked_elections_count' => fn ($query) => $query->where('status', '!=', 'draft'),
                ])
                ->orderBy('year_level')
                ->orderBy('semester')
                ->orderByRaw("CASE WHEN track = 'BA' THEN 0 WHEN track = 'NT' THEN 1 ELSE 2 END")
                ->orderBy('section')
                ->get(),
        ]);
    }

    public function store(StoreBlockRequest $request): RedirectResponse
    {
        Block::create($request->safe()->except('block_number'));

        return back()->with('status', 'Block created.');
    }

    public function update(StoreBlockRequest $request, Block $block): RedirectResponse
    {
        if ($block->elections()->where('status', '!=', 'draft')->exists() || $block->electionEligibilities()->exists()) {
            return back()->with('error', 'This block is linked to an election. Its details are locked to preserve election records.');
        }

        $block->update($request->safe()->except('block_number'));

        return back()->with('status', 'Block updated.');
    }

    public function destroy(Block $block): RedirectResponse
    {
        if ($block->elections()->exists() || $block->electionEligibilities()->exists()) {
            return back()->with('error', 'Blocks linked to an election cannot be deleted.');
        }
        if ($block->users()->exists()) {
            return back()->with('error', 'Blocks assigned to students cannot be deleted. Reassign or remove the students first.');
        }

        $block->delete();

        return back()->with('status', 'Block removed.');
    }
}

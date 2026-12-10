<?php

namespace App\Services;

use App\Models\Election;
use Illuminate\Support\Facades\DB;

class ElectionResultsPdfService
{
    private const PAGE_WIDTH = 595;
    private const PAGE_HEIGHT = 842;

    /** @var array<int, string> */
    private array $pages = [];

    private int $pageIndex = 0;

    private float $cursorY = 0;

    public function render(Election $election): string
    {
        $report = $this->collectResults($election);
        $this->pages = [];
        $this->newPage($election, true);
        $this->drawSummary($election, $report);

        $this->newPage($election);
        $this->drawDetailedResults($report['positions'], $election->status === 'published');

        return $this->buildPdf();
    }

    /** @return array{eligible: int, ballots: int, turnout: float, reconciles: bool, positions: array<int, array<string, mixed>>} */
    private function collectResults(Election $election): array
    {
        $eligible = $election->eligibilities()->count();
        $ballots = $election->voteReceipts()->where('status', 'confirmed')->count();
        $positions = [];
        $reconciles = true;

        foreach ($election->positions()->with('candidates')->get() as $position) {
            $voteCounts = DB::table('ballot_votes')
                ->select('candidate_id', DB::raw('COUNT(*) as votes'))
                ->where('election_id', $election->id)
                ->where('position_id', $position->id)
                ->groupBy('candidate_id')
                ->pluck('votes', 'candidate_id');

            $candidates = $position->candidates
                ->map(fn ($candidate): array => [
                    'name' => (string) $candidate->full_name,
                    'party' => (string) ($candidate->party ?: 'Independent'),
                    'votes' => (int) ($voteCounts[$candidate->id] ?? 0),
                ])
                ->sort(function (array $left, array $right): int {
                    $byVotes = $right['votes'] <=> $left['votes'];

                    return $byVotes !== 0 ? $byVotes : strcasecmp($left['name'], $right['name']);
                })
                ->values();

            $selectionCount = (int) $candidates->sum('votes');
            $topVotes = (int) ($candidates->first()['votes'] ?? 0);
            $leaders = $topVotes > 0 ? $candidates->filter(fn (array $candidate): bool => $candidate['votes'] === $topVotes)->values() : collect();
            $isTie = $leaders->count() > 1;
            $maxAllowed = $ballots * max(1, (int) $position->max_votes);
            $positionReconciles = $selectionCount <= $maxAllowed;
            $reconciles = $reconciles && $positionReconciles;

            $positions[] = [
                'name' => (string) $position->name,
                'max_votes' => (int) $position->max_votes,
                'selection_count' => $selectionCount,
                'reconciles' => $positionReconciles,
                'top_votes' => $topVotes,
                'leaders' => $leaders,
                'is_tie' => $isTie,
                'candidates' => $candidates->map(fn (array $candidate, int $index): array => $candidate + [
                    'rank' => $index + 1,
                    'share' => $selectionCount > 0 ? round(($candidate['votes'] / $selectionCount) * 100, 1) : 0.0,
                    'is_winner' => $election->status === 'published' && $positionReconciles && $topVotes > 0 && ! $isTie && $index === 0,
                    'is_leader' => $election->status !== 'published' && $positionReconciles && $topVotes > 0 && ! $isTie && $index === 0,
                    'is_tied_leader' => $isTie && $topVotes > 0 && $candidate['votes'] === $topVotes,
                    'needs_review' => ! $positionReconciles,
                ])->all(),
            ];
        }

        return [
            'eligible' => $eligible,
            'ballots' => $ballots,
            'turnout' => $eligible > 0 ? round(($ballots / $eligible) * 100, 2) : 0.0,
            'reconciles' => $reconciles,
            'positions' => $positions,
        ];
    }

    /** @param array{eligible: int, ballots: int, turnout: float, reconciles: bool, positions: array<int, array<string, mixed>>} $report */
    private function drawSummary(Election $election, array $report): void
    {
        $cardY = 172;
        $cardWidth = 122;
        $gap = 10;
        $cards = [
            ['Eligible voters', number_format($report['eligible']), 'Students cleared to vote'],
            ['Ballots cast', number_format($report['ballots']), 'Confirmed submissions'],
            ['Turnout', number_format($report['turnout'], 2).'%', 'Of eligible voters'],
            ['Tally check', $report['reconciles'] ? 'PASS' : 'REVIEW', $report['reconciles'] ? 'Vote limits reconciled' : 'Committee review needed'],
        ];

        foreach ($cards as $index => [$label, $value, $note]) {
            $x = 38 + ($cardWidth + $gap) * $index;
            $this->rect($x, $cardY, $cardWidth, 72, '#F3F7F4', '#DCE8E1');
            $this->text($x + 12, $cardY + 20, strtoupper($label), 7, 'F2', '#648071');
            $this->text($x + 12, $cardY + 44, $value, 17, 'F2', $label === 'Tally check' && ! $report['reconciles'] ? '#A64E3B' : '#20594D');
            $this->text($x + 12, $cardY + 60, $this->shorten($note, 26), 6.5, 'F1', '#6F8278');
        }

        $published = $election->status === 'published';
        $heading = $published ? 'NEWLY ELECTED BY POSITION' : 'PROVISIONAL LEADERS - PENDING OFFICIAL PUBLICATION';
        $this->rect(38, 266, 519, 30, '#E7F1EB');
        $this->text(50, 285, $heading, 9, 'F2', '#20594D');
        $this->cursorY = 307;

        if ($report['positions'] === []) {
            $this->rect(38, $this->cursorY, 519, 48, '#FAFBFA', '#E3EBE6');
            $this->text(51, $this->cursorY + 29, 'No positions were found for this election.', 9, 'F1', '#61756A');
            $this->cursorY += 59;

            return;
        }

        foreach ($report['positions'] as $position) {
            if ($this->cursorY + 43 > 785) {
                $this->newPage($election);
                $this->rect(38, 92, 519, 28, '#E7F1EB');
                $this->text(50, 111, $heading.' - CONTINUED', 8.5, 'F2', '#20594D');
                $this->cursorY = 128;
            }

            $this->rect(38, $this->cursorY, 519, 42, '#FAFBFA', '#E3EBE6');
            $this->text(50, $this->cursorY + 17, $this->shorten(mb_strtoupper($position['name']), 22), 7.5, 'F2', '#587265');
            $this->text(208, $this->cursorY + 17, $this->summaryLeader($position, $published), 8.5, 'F2', '#284B3F');
            $this->text(208, $this->cursorY + 32, $this->summaryStatus($position, $published), 6.5, 'F1', '#70847A');
            if ($position['top_votes'] > 0) {
                $this->text(493, $this->cursorY + 17, number_format($position['top_votes']), 9, 'F2', '#20594D');
                $this->text(493, $this->cursorY + 31, 'VOTES', 6, 'F2', '#70847A');
            }
            $this->cursorY += 49;
        }

        $this->cursorY += 8;
        $this->text(40, min($this->cursorY, 790), 'Only aggregate vote totals are included. Individual ballot selections are never shown.', 7, 'F1', '#71847A');
    }

    /** @param array<int, array<string, mixed>> $positions */
    private function drawDetailedResults(array $positions, bool $published): void
    {
        $this->text(38, 98, 'POSITION-BY-POSITION RESULTS', 10, 'F2', '#20594D');
        $this->text(38, 116, $published ? 'Final rankings and official elected candidates.' : 'Current leaders are provisional until results are published.', 7.5, 'F1', '#70847A');
        $this->cursorY = 140;

        if ($positions === []) {
            $this->text(40, $this->cursorY + 20, 'No position results are available.', 9, 'F1', '#61756A');

            return;
        }

        foreach ($positions as $position) {
            if ($this->cursorY > 705) {
                $this->newPageFromCurrentTitle();
                $this->text(38, 98, 'POSITION-BY-POSITION RESULTS - CONTINUED', 10, 'F2', '#20594D');
                $this->cursorY = 126;
            }

            $this->rect(38, $this->cursorY, 519, 31, '#E7F1EB');
            $this->text(50, $this->cursorY + 20, $this->shorten($position['name'], 52), 10, 'F2', '#20594D');
            $positionMeta = number_format($position['selection_count']).' selections recorded';
            if (! $position['reconciles']) {
                $positionMeta .= ' - tally needs review';
            }
            $this->text(365, $this->cursorY + 19, $this->shorten($positionMeta, 28), 6.5, 'F1', $position['reconciles'] ? '#6F8278' : '#A64E3B');
            $this->cursorY += 36;
            $this->drawCandidateTableHeader();

            if ($position['candidates'] === []) {
                $this->rect(38, $this->cursorY, 519, 34, '#FAFBFA', '#E3EBE6');
                $this->text(50, $this->cursorY + 22, 'No candidates are recorded for this position.', 8, 'F1', '#6F8278');
                $this->cursorY += 44;

                continue;
            }

            foreach ($position['candidates'] as $candidate) {
                if ($this->cursorY + 42 > 790) {
                    $this->newPageFromCurrentTitle();
                    $this->text(38, 98, $this->shorten($position['name'], 45).' - RESULTS CONTINUED', 9.5, 'F2', '#20594D');
                    $this->cursorY = 124;
                    $this->drawCandidateTableHeader();
                }

                $this->drawCandidateRow($candidate);
                $this->cursorY += 42;
            }

            $this->cursorY += 17;
        }
    }

    private function drawCandidateTableHeader(): void
    {
        $this->rect(38, $this->cursorY, 519, 24, '#F3F7F4');
        $this->text(50, $this->cursorY + 16, 'RANK', 6.5, 'F2', '#657D70');
        $this->text(101, $this->cursorY + 16, 'CANDIDATE / PARTY', 6.5, 'F2', '#657D70');
        $this->text(368, $this->cursorY + 16, 'VOTES', 6.5, 'F2', '#657D70');
        $this->text(423, $this->cursorY + 16, 'SHARE', 6.5, 'F2', '#657D70');
        $this->text(482, $this->cursorY + 16, 'RESULT', 6.5, 'F2', '#657D70');
        $this->cursorY += 24;
    }

    /** @param array{name: string, party: string, votes: int, rank: int, share: float, is_winner: bool, is_leader: bool, is_tied_leader: bool, needs_review: bool} $candidate */
    private function drawCandidateRow(array $candidate): void
    {
        $background = $candidate['is_winner'] ? '#EDF7F0' : (($candidate['rank'] % 2) === 0 ? '#FAFBFA' : '#FFFFFF');
        $border = $candidate['is_winner'] ? '#BFDCC8' : '#E4ECE7';
        $this->rect(38, $this->cursorY, 519, 38, $background, $border);
        $this->text(50, $this->cursorY + 19, str_pad((string) $candidate['rank'], 2, '0', STR_PAD_LEFT), 8, 'F2', '#347B68');
        $this->text(101, $this->cursorY + 15, $this->shorten($candidate['name'], 40), 8, 'F2', '#294A3E');
        $this->text(101, $this->cursorY + 29, $this->shorten($candidate['party'], 42), 6.5, 'F1', '#71847A');
        $this->text(368, $this->cursorY + 22, number_format($candidate['votes']), 8.5, 'F2', '#294A3E');
        $this->text(423, $this->cursorY + 22, number_format($candidate['share'], 1).'%', 8, 'F1', '#526D60');

        $result = '—';
        $resultColor = '#87968D';
        if ($candidate['needs_review']) {
            $result = 'REVIEW';
            $resultColor = '#A64E3B';
        } elseif ($candidate['is_winner']) {
            $result = 'ELECTED';
            $resultColor = '#26734E';
        } elseif ($candidate['is_leader']) {
            $result = 'LEADING';
            $resultColor = '#55764B';
        } elseif ($candidate['is_tied_leader']) {
            $result = 'TIED';
            $resultColor = '#9A6C2C';
        }
        $this->text(482, $this->cursorY + 22, $result, 6.5, 'F2', $resultColor);
    }

    private function summaryLeader(array $position, bool $published): string
    {
        if ($position['top_votes'] === 0) {
            return 'No votes recorded';
        }

        if (! $position['reconciles']) {
            return 'Tally requires committee review';
        }

        if ($position['is_tie']) {
            return 'Tie - committee review required';
        }

        $leader = $position['leaders']->first();

        return $leader ? $this->shorten($leader['name'].' - '.$leader['party'], 38) : ($published ? 'No elected candidate' : 'No provisional leader');
    }

    private function summaryStatus(array $position, bool $published): string
    {
        if ($position['top_votes'] === 0) {
            return 'No candidate received a vote';
        }

        if (! $position['reconciles']) {
            return 'Totals exceed ballot limits';
        }

        if ($position['is_tie']) {
            return 'Highest vote total is shared';
        }

        return $published ? 'NEWLY ELECTED' : 'Provisional leader - results not yet published';
    }

    private function newPage(Election $election, bool $cover = false): void
    {
        $this->pages[] = '';
        $this->pageIndex = array_key_last($this->pages);

        if ($cover) {
            $this->rect(0, 0, self::PAGE_WIDTH, 151, '#17483F');
            $this->text(38, 35, 'CICS E-VOTING SYSTEM', 9, 'F2', '#BDE2D0');
            $status = strtoupper(str_replace('_', ' ', $election->status));
            $this->rect(465, 19, 92, 24, '#286655');
            $this->text(477, 35, $status, 7, 'F2', '#FFFFFF');

            $titleLines = $this->wrap((string) $election->title, 48);
            if (count($titleLines) > 2) {
                $titleLines[1] = $this->shorten($titleLines[1], 45).'...';
            }
            $titleY = 72;
            foreach (array_slice($titleLines, 0, 2) as $line) {
                $this->text(38, $titleY, $line, 20, 'F2', '#FFFFFF');
                $titleY += 25;
            }
            $scope = $election->scopeLabel();
            $start = $election->starts_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? 'Not scheduled';
            $end = $election->ends_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? 'Not scheduled';
            $this->text(38, 133, $this->shorten($scope.'  |  '.$start.' to '.$end, 88), 7.5, 'F1', '#D9EEE4');
            $this->text(38, 163, 'Report generated: '.now()->timezone(config('app.timezone'))->format('M j, Y g:i A'), 6.5, 'F1', '#71847A');
            $this->cursorY = 170;

            return;
        }

        $this->rect(0, 0, self::PAGE_WIDTH, 68, '#17483F');
        $this->text(38, 29, 'CICS E-VOTING SYSTEM', 8, 'F2', '#BDE2D0');
        $this->text(38, 49, $this->shorten((string) $election->title, 65), 11, 'F2', '#FFFFFF');
        $this->text(463, 37, 'RESULTS REPORT', 7, 'F2', '#D9EEE4');
        $this->cursorY = 92;
    }

    private function newPageFromCurrentTitle(): void
    {
        $this->pages[] = '';
        $this->pageIndex = array_key_last($this->pages);
        $this->rect(0, 0, self::PAGE_WIDTH, 68, '#17483F');
        $this->text(38, 29, 'CICS E-VOTING SYSTEM', 8, 'F2', '#BDE2D0');
        $this->text(38, 49, 'POSITION RESULTS CONTINUED', 11, 'F2', '#FFFFFF');
        $this->text(463, 37, 'OFFICIAL REPORT', 7, 'F2', '#D9EEE4');
    }

    private function rect(float $x, float $y, float $width, float $height, string $fill, ?string $stroke = null): void
    {
        $bottom = self::PAGE_HEIGHT - $y - $height;
        $command = $this->color($fill, false).' '.$this->number($x).' '.$this->number($bottom).' '.$this->number($width).' '.$this->number($height).' re ';
        if ($stroke !== null) {
            $command .= $this->color($stroke, true).' 0.7 w B';
        } else {
            $command .= 'f';
        }
        $this->append($command."\n");
    }

    private function text(float $x, float $baselineFromTop, string $text, float $size, string $font, string $color): void
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if (! is_string($encoded)) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }
        $encoded = str_replace(["\\", '(', ')', "\r", "\n"], ["\\\\", '\\(', '\\)', '', ' '], $encoded);
        $pdfY = self::PAGE_HEIGHT - $baselineFromTop;
        $this->append(sprintf(
            "BT /%s %s Tf %s 1 0 0 1 %s %s Tm (%s) Tj ET\n",
            $font,
            $this->number($size),
            $this->color($color, false),
            $this->number($x),
            $this->number($pdfY),
            $encoded,
        ));
    }

    private function color(string $hex, bool $stroke): string
    {
        $hex = ltrim($hex, '#');
        $red = hexdec(substr($hex, 0, 2)) / 255;
        $green = hexdec(substr($hex, 2, 2)) / 255;
        $blue = hexdec(substr($hex, 4, 2)) / 255;

        return sprintf('%.3F %.3F %.3F %s', $red, $green, $blue, $stroke ? 'RG' : 'rg');
    }

    private function append(string $command): void
    {
        $this->pages[$this->pageIndex] .= $command;
    }

    private function number(float $number): string
    {
        return rtrim(rtrim(number_format($number, 3, '.', ''), '0'), '.');
    }

    /** @return array<int, string> */
    private function wrap(string $text, int $maxLength): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            if ($line !== '' && mb_strlen($line.' '.$word) > $maxLength) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $line === '' ? $word : $line.' '.$word;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines ?: ['Election results'];
    }

    private function shorten(string $text, int $maxLength): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, max(1, $maxLength - 3))).'...';
    }

    private function buildPdf(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageRefs = [];
        foreach ($this->pages as $index => $pageContent) {
            $pageNumber = $index + 1;
            $footer = sprintf("0.86 0.91 0.88 rg 38 31 519 0.7 re f\n");
            $footer .= sprintf("BT /F1 7 Tf 0.42 0.51 0.46 rg 1 0 0 1 38 18 Tm (CICS E-Voting - BatStateU ARASOF Campus) Tj ET\n");
            $footer .= sprintf("BT /F1 7 Tf 0.42 0.51 0.46 rg 1 0 0 1 480 18 Tm (Page %d of %d) Tj ET\n", $pageNumber, count($this->pages));
            $stream = $pageContent.$footer;
            $contentId = 5 + ($index * 2);
            $pageId = $contentId + 1;
            $pageRefs[] = $pageId.' 0 R';
            $objects[$contentId] = "<< /Length ".strlen($stream)." >>\nstream\n".$stream."endstream";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>';
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageRefs).'] /Count '.count($pageRefs).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n% CICS Election Results\n";
        $offsets = [0];

        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 ".$size."\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }
        $pdf .= "trailer\n<< /Size ".$size." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }
}

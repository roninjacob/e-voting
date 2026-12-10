<x-layouts.app title="My Dashboard">
@php
    $user = auth()->user();
    $readyCount = $elections->filter(fn($el) => $el->isOpenForVoting() && !in_array($el->id, $votedElectionIds))->count();
    $submittedCount = count($votedElectionIds);
    $firstName = explode(' ', trim($user->name))[0];
    $studentBlock = $user->block;
    $dashboardDate = now()->timezone('Asia/Manila');
@endphp

<div class="dashboard-topline"><span><i class="bi bi-grid" aria-hidden="true"></i> Student workspace <span>/</span> My dashboard</span><time datetime="{{ $dashboardDate->format('Y-m-d') }}">{{ $dashboardDate->format('M d, Y') }}</time></div>

<section class="dashboard-hero dashboard-hero--student">
    <div class="dashboard-hero-content">
        <span class="dashboard-eyebrow">HELLO, {{ strtoupper($firstName) }}.</span>
        <h1>Your voice <em>makes a difference.</em></h1>
        <p>A stronger campus starts with you. Meet your future leaders and take part in shaping our community.</p>
        @if($studentBlock)
        <div class="student-hero-context"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i><span>BSIT {{ $studentBlock->section }}</span><span class="student-hero-context-divider" aria-hidden="true"></span><span>{{ $studentBlock->yearLabel() }} · Semester {{ $studentBlock->semester }}@if($studentBlock->track) · {{ $studentBlock->majorName() }}@endif</span></div>
        @endif
        <a class="dashboard-button" href="#student-election-list">{{ $readyCount > 0 ? 'Explore your ballots' : 'Explore your elections' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="student-hero-art" aria-hidden="true"><div class="student-hero-orbit"></div><span class="student-hero-ballot"><i class="bi bi-check2-square"></i></span><span class="student-hero-spark"><i class="bi bi-stars"></i></span><span class="student-hero-art-label">ONE VOTE. A SHARED FUTURE.</span></div>
</section>

<div class="dashboard-stats dashboard-stats--student">
    @php $cards = [
        ['label'=>'Ready to vote', 'value'=>$readyCount, 'icon'=>'bi-check2-square', 'tone'=>'teal', 'note'=>'Open ballots waiting for you'],
        ['label'=>'Votes submitted', 'value'=>$submittedCount, 'icon'=>'bi-check-circle', 'tone'=>'green', 'note'=>'Your participation so far'],
        ['label'=>'Available elections', 'value'=>$elections->count(), 'icon'=>'bi-stack', 'tone'=>'blue', 'note'=>'Elections available to you'],
    ]; @endphp
    @foreach ($cards as $card)
    <article class="dashboard-stat"><div class="dashboard-stat-top"><span>{{ $card['label'] }}</span><span class="dashboard-icon dashboard-icon--{{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}" aria-hidden="true"></i></span></div><strong>{{ $card['value'] }}</strong><small>{{ $card['note'] }}</small></article>
    @endforeach
</div>

<div class="dashboard-columns dashboard-columns--student">
    <section id="student-election-list" aria-labelledby="student-elections-heading">
        <div class="dashboard-section-head"><div><span class="dashboard-eyebrow">YOUR ELECTIONS</span><h2 id="student-elections-heading">Available elections</h2><p>Review the details, then cast your vote when an election is open.</p></div><span class="dashboard-soft-label">{{ $elections->count() }} election{{ $elections->count() !== 1 ? 's' : '' }}</span></div>
        @if ($elections->isEmpty())
        <div class="dashboard-panel dashboard-empty"><span class="dashboard-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span><h3>Something good is on the way.</h3><p>No elections are available for your block yet. Check back here when your campus is ready to vote.</p><span class="dashboard-soft-label"><i class="bi bi-clock" aria-hidden="true"></i> Stay tuned</span></div>
        @else
        <div class="student-election-grid">
            @foreach ($elections as $el)
            @php
                $hasVoted = in_array($el->id, $votedElectionIds);
                $isOpenForVoting = $el->isOpenForVoting();
                $statusClasses = ['draft'=>'badge-draft','configured'=>'badge-configured','open'=>'badge-open','closed'=>'badge-closed','published'=>'badge-published'];
                $statusClass = $statusClasses[$el->status] ?? 'badge-draft';
            @endphp
            <article class="student-election-card{{ $isOpenForVoting && !$hasVoted ? ' is-open' : '' }}">
                <div class="student-election-top"><span class="dashboard-icon dashboard-icon--{{ $hasVoted ? 'green' : 'teal' }}"><i class="bi {{ $hasVoted ? 'bi-check-circle' : 'bi-check2-square' }}" aria-hidden="true"></i></span><span class="badge-status {{ $statusClass }}{{ $isOpenForVoting && !$hasVoted ? ' status-live' : '' }}">{{ $isOpenForVoting && !$hasVoted ? 'Voting open' : ucfirst($el->status) }}</span></div>
                <span class="student-election-block">
                    @if($el->block)
                        BSIT {{ $el->block->section }} &middot; {{ $el->block->yearLabel() }} &middot; Sem {{ $el->block->semester }}@if($el->block->track) &middot; {{ $el->block->majorName() }}@endif
                    @else
                        College-wide &middot; All CICS students
                    @endif
                </span>
                <h3>{{ $el->title }}</h3>
                <p class="student-election-description">{{ $el->description ?: 'Help choose the representatives who will lead your block and serve your community.' }}</p>
                <div class="student-election-dates"><div><span><i class="bi bi-calendar2" aria-hidden="true"></i> Opens</span><strong>{{ $el->starts_at?->format('M d, Y') }}</strong><small>{{ $el->starts_at?->format('g:i A') }}</small></div><div><span><i class="bi bi-calendar2-check" aria-hidden="true"></i> Closes</span><strong>{{ $el->ends_at?->format('M d, Y') }}</strong><small>{{ $el->ends_at?->format('g:i A') }}</small></div></div>
                <div class="student-election-action">
                    @if ($hasVoted)
                    <div class="student-vote-submitted"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Vote submitted<small>Thank you for taking part.</small></span></div>
                    @elseif ($isOpenForVoting)
                    <a href="{{ route('voter.ballot.show', $el) }}" class="dashboard-button">Vote now <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    @elseif (!$user->is_verified)
                    <span class="student-voting-closed"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Account pending verification</span>
                    @elseif ($el->status === 'published')
                    <a href="{{ route('voter.results.show', $el) }}" class="dashboard-button">View results <i class="bi bi-bar-chart" aria-hidden="true"></i></a>
                    @elseif ($el->status === 'open' && $el->starts_at->isFuture())
                    <span class="student-voting-closed"><i class="bi bi-clock" aria-hidden="true"></i> Voting is scheduled</span>
                    @elseif ($el->status === 'configured')
                    <span class="student-voting-closed"><i class="bi bi-calendar2-check" aria-hidden="true"></i> Election is being prepared</span>
                    @else
                    <span class="student-voting-closed"><i class="bi bi-lock" aria-hidden="true"></i> Voting has closed</span>
                    @endif
                </div>
            </article>
            @endforeach
        </div>
        @endif
    </section>

    <aside class="dashboard-stack" aria-label="Student voting guide">
        <section class="dashboard-panel student-guide"><div class="dashboard-panel-head"><div><span class="dashboard-eyebrow">A LITTLE GUIDANCE</span><h2>Make your vote count.</h2></div></div><div class="dashboard-panel-body"><ol><li><span>01</span><div><strong>Get to know the candidates</strong><p>Read their platforms and see what they stand for.</p></div></li><li><span>02</span><div><strong>Choose your representatives</strong><p>Select the people you want to lead your block.</p></div></li><li><span>03</span><div><strong>Review, then submit</strong><p>Check your choices before sending your ballot.</p></div></li></ol><div class="student-guide-tip"><i class="bi bi-lightbulb" aria-hidden="true"></i><p>Take your time. Your choices help shape the CICS community.</p></div></div></section>
        <section class="dashboard-panel student-receipts-panel" aria-labelledby="student-receipts-heading">
            <div class="dashboard-panel-head">
                <div><span class="dashboard-eyebrow">YOUR ACTIVITY</span><h2 id="student-receipts-heading">Ballot receipts</h2></div>
                <span class="dashboard-icon dashboard-icon--teal"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i></span>
            </div>
            <div class="dashboard-panel-body">
                <div class="student-receipts-count"><strong>{{ number_format($submittedCount) }}</strong><span>confirmed ballot{{ $submittedCount !== 1 ? 's' : '' }}</span></div>
                <p>{{ $submittedCount > 0 ? 'Your submission receipts are saved here. Your candidate choices remain private.' : 'After you vote, your confirmation receipt will be saved here. Your candidate choices remain private.' }}</p>
                <ol class="student-receipt-steps" aria-label="What happens after voting">
                    <li><span>1</span><div><strong>Ballot submitted</strong><small>{{ $submittedCount > 0 ? 'Your ballot was received successfully.' : 'Submit your ballot during the voting period.' }}</small></div></li>
                    <li><span>2</span><div><strong>Receipt saved</strong><small>Review your confirmation in My Voting Record.</small></div></li>
                    <li><span>3</span><div><strong>Results published</strong><small>View the official totals when results are released.</small></div></li>
                </ol>
                <a href="{{ route('voter.records') }}" class="dashboard-button">View voting record <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </section>
    </aside>
</div>

<section class="student-community-card student-community-card--compact" aria-label="Your CICS community">
    <img src="{{ asset('assets/img/cics-logo.png') }}" alt="CICS">
    <div><span class="dashboard-eyebrow">YOUR COMMUNITY</span><h2>{{ $studentBlock ? 'BSIT ' . $studentBlock->section : 'CICS student community' }}</h2></div>
    <p>{{ $studentBlock ? $studentBlock->yearLabel() . ', Semester ' . $studentBlock->semester . ($studentBlock->track ? ' · ' . $studentBlock->majorName() : '') : 'Your block elections will appear here once a block is assigned.' }}</p>
</section>
</x-layouts.app>

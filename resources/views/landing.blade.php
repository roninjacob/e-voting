<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17483f">
    <meta name="description" content="CICS E-Voting is the official electronic voting portal for BatStateU ARASOF CICS student elections.">
    <title>CICS E-Voting | BatStateU ARASOF</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}">
</head>
<body class="landing-page">
<a class="landing-skip-link" href="#main-content">Skip to main content</a>

<header class="landing-header">
    <div class="landing-container landing-nav-wrap">
        <a class="landing-brand" href="#home" aria-label="CICS E-Voting home">
            <span class="landing-brand-logos">
                <img src="{{ asset('assets/img/batstate-logo-seal.png') }}" alt="Batangas State University seal">
                <img src="{{ asset('assets/img/cics-logo.png') }}" alt="CICS logo">
            </span>
            <span class="landing-brand-copy"><strong>E-VOTING SYSTEM</strong><small>BatStateU ARASOF · CICS</small></span>
        </a>

        <button class="landing-menu-toggle" type="button" aria-controls="landingNav" aria-expanded="false" aria-label="Open navigation">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <nav class="landing-nav" id="landingNav" aria-label="Main navigation">
            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#elections">Election Information</a>
            <a href="#candidates">Candidates</a>
            <a href="#contact">Contact</a>
            <a class="landing-nav-login" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Login</a>
        </nav>
    </div>
</header>

<main id="main-content">
    <section class="landing-hero" id="home" aria-labelledby="hero-title">
        <div class="landing-container landing-hero-grid">
            <div class="landing-hero-copy">
                <span class="landing-kicker"><span class="landing-kicker-dot"></span> BATSTATEU ARASOF · CICS</span>
                <h1 id="hero-title">Your Vote, Your Voice, <span>Your Future!</span></h1>
                <p>A secure, convenient, and transparent electronic voting platform designed to empower every CICS voter.</p>
                <div class="landing-hero-actions">
                    <a class="landing-button landing-button-primary" href="{{ route('login') }}">Get Started <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <a class="landing-button landing-button-secondary" href="#about">Learn More <i class="bi bi-chevron-down" aria-hidden="true"></i></a>
                </div>
                <div class="landing-trust-note"><i class="bi bi-shield-check" aria-hidden="true"></i><span>For eligible, approved CICS student accounts</span></div>
            </div>

            <div class="landing-hero-art" role="img" aria-label="Animated preview of a CICS student election ballot with President and Secretary positions, marked ready for review">
                <div class="landing-art-orbit landing-art-orbit-one"></div>
                <div class="landing-art-orbit landing-art-orbit-two"></div>
                <div class="landing-art-card">
                    <div class="landing-art-card-head">
                        <span class="landing-art-card-icon"><i class="bi bi-check2-square" aria-hidden="true"></i></span>
                        <span class="landing-art-status"><i class="bi bi-circle-fill" aria-hidden="true"></i> BALLOT PREVIEW</span>
                    </div>
                    <div class="landing-art-card-content">
                        <span class="landing-art-overline">CICS STUDENT ELECTION</span>
                        <strong>Student Council Election</strong>
                        <p>Review each position before you submit your vote.</p>
                        <div class="landing-art-position-list">
                            <div class="landing-art-position">
                                <span class="landing-art-position-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                                <span class="landing-art-position-copy"><b>President</b><small>Choose 1 candidate</small></span>
                                <span class="landing-art-position-count">01</span>
                            </div>
                            <div class="landing-art-position">
                                <span class="landing-art-position-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                                <span class="landing-art-position-copy"><b>Secretary</b><small>Choose 1 candidate</small></span>
                                <span class="landing-art-position-count">02</span>
                            </div>
                        </div>
                    </div>
                    <div class="landing-art-card-footer"><span><i class="bi bi-shield-lock" aria-hidden="true"></i> Private ballot</span><span class="landing-art-check"><i class="bi bi-check-lg" aria-hidden="true"></i></span></div>
                </div>
                <span class="landing-art-seal"><i class="bi bi-shield-lock" aria-hidden="true"></i> SECURE · ACCOUNTABLE · ACCESSIBLE</span>
            </div>
        </div>
    </section>

    <section class="landing-section landing-about" id="about" aria-labelledby="about-title">
        <div class="landing-container landing-about-grid">
            <div>
                <span class="landing-eyebrow">A BETTER WAY TO PARTICIPATE</span>
                <h2 id="about-title">A trusted campus election, made easier.</h2>
            </div>
            <p>CICS E-Voting brings election information, candidate profiles, and ballot access into one clear online experience. Eligible students can sign in with their registered account and vote during their election period.</p>
        </div>
        <div class="landing-container landing-about-points">
            <article><span class="landing-small-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span><div><strong>Student-focused</strong><p>Designed for CICS elections and eligible student voters.</p></div></article>
            <article><span class="landing-small-icon"><i class="bi bi-lock" aria-hidden="true"></i></span><div><strong>Protected access</strong><p>Account verification and administrator approval help protect voter access.</p></div></article>
            <article><span class="landing-small-icon"><i class="bi bi-card-checklist" aria-hidden="true"></i></span><div><strong>Clear process</strong><p>Review election details and candidate information before voting.</p></div></article>
        </div>
    </section>

    <section class="landing-section landing-section-tinted" id="elections" aria-labelledby="elections-title">
        <div class="landing-container">
            <div class="landing-section-heading">
                <div><span class="landing-eyebrow">STAY INFORMED</span><h2 id="elections-title">Election information</h2><p>Review the published schedule and current status before signing in to vote.</p></div>
                <a class="landing-text-link" href="{{ route('login') }}">Go to login <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>

            @if ($elections->isEmpty())
                <div class="landing-empty-state"><span class="landing-empty-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span><div><strong>No public election schedule yet</strong><p>Election information will appear here after it is published by the election administrator.</p></div></div>
            @else
                <div class="landing-election-grid">
                    @foreach ($elections as $election)
                        @php($statusClass = strtolower($election->public_status))
                        <article class="landing-election-card">
                            <div class="landing-election-top"><span class="landing-election-icon"><i class="bi bi-ballot2" aria-hidden="true"></i></span><span class="landing-status landing-status-{{ $statusClass }}"><span></span>{{ $election->public_status }}</span></div>
                            <span class="landing-card-overline">{{ $election->scopeLabel() }}</span>
                            <h3>{{ $election->title }}</h3>
                            <p class="landing-election-description">{{ $election->description ?: 'Official CICS election. Sign in to review your eligible ballot and voting instructions.' }}</p>
                            <dl class="landing-election-dates">
                                <div><dt><i class="bi bi-calendar-event" aria-hidden="true"></i> Voting starts</dt><dd><time datetime="{{ $election->starts_at->toIso8601String() }}">{{ $election->starts_at->timezone('Asia/Manila')->format('M d, Y · g:i A') }}</time></dd></div>
                                <div><dt><i class="bi bi-calendar-check" aria-hidden="true"></i> Voting ends</dt><dd><time datetime="{{ $election->ends_at->toIso8601String() }}">{{ $election->ends_at->timezone('Asia/Manila')->format('M d, Y · g:i A') }}</time></dd></div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="landing-section" id="candidates" aria-labelledby="candidates-title">
        <div class="landing-container">
            <div class="landing-section-heading">
                <div><span class="landing-eyebrow">MEET YOUR REPRESENTATIVES</span><h2 id="candidates-title">Featured candidates</h2><p>Learn about candidates listed for published CICS elections.</p></div>
            </div>

            @if ($candidates->isEmpty())
                <div class="landing-empty-state"><span class="landing-empty-icon"><i class="bi bi-people" aria-hidden="true"></i></span><div><strong>Candidate profiles will appear here</strong><p>There are no active candidate profiles for public elections right now.</p></div></div>
            @else
                <div class="landing-candidate-grid">
                    @foreach ($candidates as $candidate)
                        <article class="landing-candidate-card">
                            <div class="landing-candidate-heading">
                                @if ($candidate->photo_path)
                                    <img class="landing-candidate-photo" src="{{ asset('storage/'.$candidate->photo_path) }}" alt="Photo of {{ $candidate->full_name }}" loading="lazy">
                                @else
                                    <span class="landing-candidate-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($candidate->full_name, 0, 1)) }}</span>
                                @endif
                                <div><span class="landing-candidate-position">{{ $candidate->position->name }}</span><h3>{{ $candidate->full_name }}</h3><span class="landing-candidate-party">{{ $candidate->party ?: 'Independent' }}</span></div>
                            </div>
                            <p class="landing-candidate-bio">{{ $candidate->platform ? \Illuminate\Support\Str::limit($candidate->platform, 135) : 'Candidate platform information has not been provided.' }}</p>
                            <details class="landing-candidate-details">
                                <summary>View Profile <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                                <div class="landing-candidate-profile">
                                    <p><strong>Election:</strong> {{ $candidate->position->election->title }}</p>
                                    <p><strong>Partylist:</strong> {{ $candidate->party ?: 'Independent' }}</p>
                                    <p><strong>Platform:</strong> {{ $candidate->platform ?: 'Not provided yet' }}</p>
                                </div>
                            </details>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="landing-section landing-section-tinted" id="how-it-works" aria-labelledby="how-title">
        <div class="landing-container">
            <div class="landing-section-heading landing-section-heading-centered"><div><span class="landing-eyebrow">SIMPLE AND CLEAR</span><h2 id="how-title">How voting works</h2><p>Three steps to participate in your CICS election.</p></div></div>
            <div class="landing-steps">
                <article class="landing-step"><span class="landing-step-number">01</span><span class="landing-step-icon"><i class="bi bi-person-lock" aria-hidden="true"></i></span><h3>Log in</h3><p>Sign in with your registered account after your student account is verified and approved.</p></article>
                <article class="landing-step"><span class="landing-step-number">02</span><span class="landing-step-icon"><i class="bi bi-ui-checks" aria-hidden="true"></i></span><h3>Select candidates</h3><p>Review candidate details and choose your preferred representatives for each position.</p></article>
                <article class="landing-step"><span class="landing-step-number">03</span><span class="landing-step-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><h3>Review and submit</h3><p>Check your selections carefully, then submit your ballot during the voting period.</p></article>
            </div>
        </div>
    </section>

    <section class="landing-section" id="features" aria-labelledby="features-title">
        <div class="landing-container">
            <div class="landing-section-heading landing-section-heading-centered"><div><span class="landing-eyebrow">BUILT FOR TRUST</span><h2 id="features-title">A dependable election experience</h2><p>Tools and safeguards that support a clear, accountable process.</p></div></div>
            <div class="landing-feature-grid">
                <article><span><i class="bi bi-shield-lock" aria-hidden="true"></i></span><h3>Secure access</h3><p>Registered accounts and student approval help limit access to eligible voters.</p></article>
                <article><span><i class="bi bi-person-vcard" aria-hidden="true"></i></span><h3>Voter authentication</h3><p>Each voter signs in with their own verified account.</p></article>
                <article><span><i class="bi bi-incognito" aria-hidden="true"></i></span><h3>Confidential ballots</h3><p>Public pages do not expose voter identities or individual voting records.</p></article>
                <article><span><i class="bi bi-phone" aria-hidden="true"></i></span><h3>Convenient voting</h3><p>Access election information and eligible ballots from desktop or mobile.</p></article>
                <article><span><i class="bi bi-universal-access" aria-hidden="true"></i></span><h3>Accessible interface</h3><p>Clear labels, keyboard-friendly controls, and responsive layouts.</p></article>
                <article><span><i class="bi bi-journal-check" aria-hidden="true"></i></span><h3>Accountable management</h3><p>Election administrators manage schedules, access, and recorded status changes.</p></article>
            </div>
        </div>
    </section>

    <section class="landing-section landing-section-tinted" id="announcements" aria-labelledby="announcements-title">
        <div class="landing-container">
            <div class="landing-section-heading"><div><span class="landing-eyebrow">IMPORTANT INFORMATION</span><h2 id="announcements-title">Election announcements</h2><p>Keep these reminders in mind as you prepare to vote.</p></div></div>
            <div class="landing-announcement-grid">
                <article><span class="landing-announcement-icon"><i class="bi bi-card-checklist" aria-hidden="true"></i></span><div><span class="landing-announcement-label">GUIDELINES</span><h3>Use your own student account</h3><p>Keep your login details private and vote only through your own approved account.</p></div></article>
                <article><span class="landing-announcement-icon"><i class="bi bi-calendar2-week" aria-hidden="true"></i></span><div><span class="landing-announcement-label">VOTING SCHEDULE</span><h3>Check the election dates</h3><p>@if($elections->isNotEmpty())The next listed election begins {{ $elections->first()->starts_at->timezone('Asia/Manila')->format('M d, Y \a\t g:i A') }}. Review its status above.@else Official voting dates will be posted in Election Information when available.@endif</p></div></article>
                <article><span class="landing-announcement-icon"><i class="bi bi-check2-square" aria-hidden="true"></i></span><div><span class="landing-announcement-label">REMINDER</span><h3>Review before submitting</h3><p>Make sure your choices are correct before you submit your ballot.</p></div></article>
                <article><span class="landing-announcement-icon"><i class="bi bi-megaphone" aria-hidden="true"></i></span><div><span class="landing-announcement-label">OFFICIAL UPDATES</span><h3>Follow committee guidance</h3><p>For clarifications or official notices, contact the CICS election administrator.</p></div></article>
            </div>
        </div>
    </section>

    <section class="landing-cta" aria-labelledby="cta-title">
        <div class="landing-container landing-cta-inner">
            <div><span class="landing-eyebrow">CICS E-VOTING</span><h2 id="cta-title">Make Your Voice Count!</h2><p>Participate in the election and help shape the future of your organization.</p></div>
            <a class="landing-button landing-button-white" href="{{ route('login') }}">Login to Vote <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </section>

    <section class="landing-legal landing-container" aria-label="Privacy and terms">
        <article id="privacy-policy"><span class="landing-eyebrow">PRIVACY POLICY</span><h2>Privacy Policy</h2><p>This public page does not display voter identities, individual ballots, or personal voting records. Account access and eligibility are handled inside the sign-in system by authorized election administrators.</p></article>
        <article id="terms"><span class="landing-eyebrow">TERMS AND CONDITIONS</span><h2>Terms and Conditions</h2><p>Use only your own approved account, keep your credentials private, follow official election guidance, and review your selections before submitting a ballot.</p></article>
    </section>
</main>

<footer class="landing-footer" id="contact">
    <div class="landing-container landing-footer-grid">
        <div class="landing-footer-brand">
            <a class="landing-brand" href="#home">
                <span class="landing-brand-logos"><img src="{{ asset('assets/img/batstate-logo-seal.png') }}" alt=""><img src="{{ asset('assets/img/cics-logo.png') }}" alt=""></span>
                <span class="landing-brand-copy"><strong>CICS E-VOTING</strong><small>BatStateU ARASOF Campus</small></span>
            </a>
            <p>A school election platform for CICS students to review election information and participate in eligible ballots.</p>
        </div>
        <div class="landing-footer-links"><h2>Quick links</h2><a href="#about">About</a><a href="#elections">Election Information</a><a href="#candidates">Candidates</a><a href="#announcements">Announcements</a></div>
        <div class="landing-footer-links"><h2>Voter access</h2><a href="{{ route('login') }}">Login</a><a href="{{ route('register') }}">Create an account</a><a href="#privacy-policy">Privacy Policy</a><a href="#terms">Terms and Conditions</a></div>
        <div class="landing-footer-contact"><h2>Contact</h2><p>For account or election questions, contact the CICS election administrator.</p><a href="mailto:civixsystem@gmail.com"><i class="bi bi-envelope" aria-hidden="true"></i> civixsystem@gmail.com</a></div>
    </div>
    <div class="landing-container landing-footer-bottom"><span>© {{ now()->year }} BatStateU ARASOF · CICS E-Voting</span><a href="#home">Back to top <i class="bi bi-arrow-up" aria-hidden="true"></i></a></div>
</footer>

<script src="{{ asset('assets/js/landing.js') }}?v={{ filemtime(public_path('assets/js/landing.js')) }}" defer></script>
</body>
</html>

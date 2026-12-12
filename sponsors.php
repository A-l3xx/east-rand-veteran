<?php

$pageTitle = 'Sponsors & Partners';
$pageStyles = ['sponsors.css'];

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo=erv_try_database();
$confirmedSponsors=[];
if($pdo){foreach(erv_public_sponsors($pdo,50) as $sp){$logo=(string)($sp['logo_path']??'');$confirmedSponsors[]=['name'=>$sp['name'],'category'=>ucfirst((string)$sp['tier']).' Partner','logo'=>$logo?(preg_match('#^https?://#i',$logo)?$logo:BASE_URL.'/'.ltrim($logo,'/')):BASE_URL.'/assets/images/logo.png'];}}

$partnershipTiers = [
    [
        'number' => '01',
        'name' => 'Principal Partner',
        'tag' => 'Flagship partnership',
        'featured' => true,
        'description' => 'A high-visibility relationship for a business that wants to align closely with the club across the season.',
        'benefits' => [
            'Priority brand placement across the club website',
            'Recognition across selected club and tournament communication',
            'Premium match-day and event visibility opportunities',
            'Potential category exclusivity, subject to agreement',
            'Dedicated partnership launch and ongoing recognition'
        ]
    ],
    [
        'number' => '02',
        'name' => 'Club Partner',
        'tag' => 'Season-long visibility',
        'featured' => false,
        'description' => 'A flexible partnership for organisations supporting club operations, fixtures, training or member experiences.',
        'benefits' => [
            'Partner profile on the club website',
            'Selected match-day and competition visibility',
            'Recognition in relevant digital club communication',
            'Activation opportunities at selected club events',
            'Official club-partner acknowledgement'
        ]
    ],
    [
        'number' => '03',
        'name' => 'Community Partner',
        'tag' => 'Local impact',
        'featured' => false,
        'description' => 'A practical entry point for local businesses that want to support football and build stronger community relationships.',
        'benefits' => [
            'Community-partner listing on the website',
            'Recognition around selected club initiatives',
            'Local networking and activation opportunities',
            'Association with club community programmes',
            'Flexible support options based on business goals'
        ]
    ]
];

$partnerOpportunities = [
    [
        'code' => 'KIT',
        'title' => 'Kit & Equipment',
        'description' => 'Support match kits, training wear, footballs, bibs and essential playing equipment.'
    ],
    [
        'code' => 'TRN',
        'title' => 'Transport & Logistics',
        'description' => 'Help the club move players and equipment to external fixtures and tournaments.'
    ],
    [
        'code' => 'MAT',
        'title' => 'Match-Day Partner',
        'description' => 'Align your business with selected home fixtures and club match-day experiences.'
    ],
    [
        'code' => 'TMT',
        'title' => 'Tournament Partner',
        'description' => 'Support internal leagues, indoor tournaments and selected external competitions.'
    ],
    [
        'code' => 'DIG',
        'title' => 'Digital & Media Partner',
        'description' => 'Support club photography, video, website content and digital communication.'
    ],
    [
        'code' => 'COM',
        'title' => 'Community Partner',
        'description' => 'Back initiatives that strengthen participation, friendship and community around the club.'
    ]
];

$visibilityChannels = [
    ['number' => '01', 'title' => 'Club Website', 'copy' => 'Partner recognition across relevant public club pages and campaign placements.'],
    ['number' => '02', 'title' => 'Match Days', 'copy' => 'Brand exposure opportunities around selected fixtures, signage and club activity.'],
    ['number' => '03', 'title' => 'Competitions', 'copy' => 'Visibility linked to the four-team league, indoor events and external tournaments.'],
    ['number' => '04', 'title' => 'Club Media', 'copy' => 'Recognition in selected announcements, photography, video and social content.'],
    ['number' => '05', 'title' => 'Equipment', 'copy' => 'Relevant brand integration on supported equipment or assets where appropriate.'],
    ['number' => '06', 'title' => 'Community', 'copy' => 'Association with a football community rooted in Primrose and the wider East Rand.']
];

$processSteps = [
    ['number' => '01', 'title' => 'Understand Your Goals', 'copy' => 'We discuss your audience, objectives, preferred activation and the type of support you want to provide.'],
    ['number' => '02', 'title' => 'Build the Partnership', 'copy' => 'The club proposes a practical package based on the agreed visibility, deliverables and partnership period.'],
    ['number' => '03', 'title' => 'Confirm & Launch', 'copy' => 'Once agreed, brand assets and activation details are confirmed before the partnership is announced.'],
    ['number' => '04', 'title' => 'Deliver & Review', 'copy' => 'The club delivers the agreed benefits and keeps the relationship focused on long-term mutual value.']
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sponsors-hero">
    <div class="sponsors-hero-overlay"></div>
    <div class="sponsors-shell sponsors-hero-inner">
        <div class="sponsors-hero-copy">
            <span class="sponsors-kicker">East Rand Veteran · Partnerships</span>
            <h1 class="site-hero-title">Sponsors &amp; <span class="site-hero-accent">Partners</span></h1>
            <p>
                Support the club, connect with our football community and build meaningful visibility
                through a partnership shaped around clear goals and practical value.
            </p>
            <div class="sponsors-hero-actions">
                <a class="sponsors-button sponsors-button-primary" href="#partnership-options">Explore Partnerships</a>
                <a class="sponsors-button sponsors-button-ghost" href="<?= BASE_URL; ?>/contact.php">Contact the Club</a>
            </div>
        </div>

        <aside class="sponsors-hero-card" aria-label="Club partnership overview">
            <span class="sponsors-hero-card-label">Partnership Platform</span>
            <strong>Support.<br>Connect.<br>Grow.</strong>
            <div class="sponsors-hero-card-meta">
                <span>Primrose</span>
                <span>East Rand</span>
                <span>Gauteng</span>
            </div>
        </aside>
    </div>
</section>

<section class="sponsors-snapshot" aria-label="Club partnership snapshot">
    <div class="sponsors-shell sponsors-snapshot-grid">
        <article>
            <strong>2</strong>
            <span>Club Squads</span>
        </article>
        <article>
            <strong>4</strong>
            <span>Internal League Teams</span>
        </article>
        <article>
            <strong>3</strong>
            <span>Competition Formats</span>
        </article>
        <article>
            <strong>1</strong>
            <span>East Rand Community</span>
        </article>
    </div>
</section>

<section class="sponsors-story-section">
    <div class="sponsors-shell sponsors-story-grid">
        <div class="sponsors-story-copy">
            <span class="sponsors-kicker sponsors-kicker-dark">Stronger Together</span>
            <h2>Partnerships Built Around Real Club Impact</h2>
            <p class="sponsors-lead">
                East Rand Veteran creates a platform where businesses can support local football
                while building authentic relationships with players, members, families and the wider community.
            </p>
            <p>
                Partnerships can support equipment, transport, match days, tournaments, digital media and
                club programmes. Every package should be shaped around genuine business goals rather than a
                one-size-fits-all sponsorship list.
            </p>
            <a class="sponsors-text-link" href="#partnership-process">How partnerships work <span>→</span></a>
        </div>

        <div class="sponsors-story-panel">
            <span>Home of the Club</span>
            <h3>Club Home Ground</h3>
            <p>Venue address to be configured</p>
            <div class="sponsors-story-panel-rule"></div>
            <small>Partnership opportunities are open to local, regional and national businesses.</small>
        </div>
    </div>
</section>

<section class="partner-status-section">
    <div class="sponsors-shell">
        <div class="sponsors-section-heading sponsors-section-heading-split">
            <div>
                <span class="sponsors-kicker sponsors-kicker-dark">Partner Network</span>
                <h2>Club Partners</h2>
            </div>
            <p>Confirmed partner brands will appear here once official club agreements and brand assets are approved.</p>
        </div>

        <?php if (!empty($confirmedSponsors)): ?>
            <div class="confirmed-sponsors-grid">
                <?php foreach ($confirmedSponsors as $sponsor): ?>
                    <article class="confirmed-sponsor-card">
                        <div class="confirmed-sponsor-logo">
                            <img src="<?= htmlspecialchars($sponsor['logo']); ?>" alt="<?= htmlspecialchars($sponsor['name']); ?> logo">
                        </div>
                        <div>
                            <span><?= htmlspecialchars($sponsor['category']); ?></span>
                            <h3><?= htmlspecialchars($sponsor['name']); ?></h3>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="partner-open-card">
                <div class="partner-open-mark">ERV</div>
                <div class="partner-open-copy">
                    <span>Founding Partnership Opportunities</span>
                    <h3>Your Brand Could Be Part of the Club’s Next Chapter</h3>
                    <p>
                        East Rand Veteran is currently presenting partnership opportunities to businesses
                        that want to support the club and build visibility around its football community.
                    </p>
                </div>
                <a class="sponsors-button sponsors-button-dark" href="#partnership-options">View Opportunities</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="partnership-options-section" id="partnership-options">
    <div class="sponsors-shell">
        <div class="sponsors-section-heading">
            <span class="sponsors-kicker sponsors-kicker-light">Partnership Options</span>
            <h2>Choose the Right Level of Involvement</h2>
            <p>Packages are tailored around the partner’s goals, agreed deliverables and the period of support.</p>
        </div>

        <div class="partnership-tier-grid">
            <?php foreach ($partnershipTiers as $tier): ?>
                <article class="partnership-tier-card <?= $tier['featured'] ? 'is-featured' : ''; ?>">
                    <div class="partnership-tier-topline">
                        <span><?= htmlspecialchars($tier['number']); ?></span>
                        <small><?= htmlspecialchars($tier['tag']); ?></small>
                    </div>
                    <h3><?= htmlspecialchars($tier['name']); ?></h3>
                    <p><?= htmlspecialchars($tier['description']); ?></p>
                    <ul>
                        <?php foreach ($tier['benefits'] as $benefit): ?>
                            <li><span aria-hidden="true">✓</span><?= htmlspecialchars($benefit); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="<?= BASE_URL; ?>/contact.php">Discuss This Partnership <span>→</span></a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="sponsor-opportunities-section">
    <div class="sponsors-shell">
        <div class="sponsors-section-heading sponsors-section-heading-split">
            <div>
                <span class="sponsors-kicker sponsors-kicker-dark">Targeted Support</span>
                <h2>Specific Ways to Back the Club</h2>
            </div>
            <p>A partnership can be focused on one clear need instead of a full-season package.</p>
        </div>

        <div class="sponsor-opportunities-grid">
            <?php foreach ($partnerOpportunities as $opportunity): ?>
                <article class="sponsor-opportunity-card">
                    <span class="sponsor-opportunity-code"><?= htmlspecialchars($opportunity['code']); ?></span>
                    <h3><?= htmlspecialchars($opportunity['title']); ?></h3>
                    <p><?= htmlspecialchars($opportunity['description']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="visibility-section">
    <div class="sponsors-shell visibility-layout">
        <div class="visibility-copy">
            <span class="sponsors-kicker sponsors-kicker-light">Partner Visibility</span>
            <h2>Where a Partnership Can Come to Life</h2>
            <p>
                Visibility is agreed per partnership. The aim is to place a brand where it makes sense for
                the club, the audience and the partner—not simply everywhere possible.
            </p>
            <a class="sponsors-button sponsors-button-primary" href="<?= BASE_URL; ?>/contact.php">Start a Conversation</a>
        </div>

        <div class="visibility-grid">
            <?php foreach ($visibilityChannels as $channel): ?>
                <article>
                    <span><?= htmlspecialchars($channel['number']); ?></span>
                    <h3><?= htmlspecialchars($channel['title']); ?></h3>
                    <p><?= htmlspecialchars($channel['copy']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="partnership-process-section" id="partnership-process">
    <div class="sponsors-shell">
        <div class="sponsors-section-heading">
            <span class="sponsors-kicker sponsors-kicker-dark">Simple Process</span>
            <h2>From First Conversation to Partnership</h2>
            <p>A clear process helps both the club and the business understand what success should look like.</p>
        </div>

        <div class="partnership-process-grid">
            <?php foreach ($processSteps as $step): ?>
                <article class="partnership-process-card">
                    <span><?= htmlspecialchars($step['number']); ?></span>
                    <h3><?= htmlspecialchars($step['title']); ?></h3>
                    <p><?= htmlspecialchars($step['copy']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="sponsor-final-cta">
    <div class="sponsor-final-cta-overlay"></div>
    <div class="sponsors-shell sponsor-final-cta-inner">
        <div>
            <span class="sponsors-kicker">Build With <span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span></span>
            <h2>Put Your Business Behind the Next Chapter.</h2>
            <p>
                Speak to the club about a partnership built around your objectives,
                your audience and the areas of East Rand Veteran you want to support.
            </p>
        </div>
        <div class="sponsor-final-cta-actions">
            <a class="sponsors-button sponsors-button-primary" href="<?= BASE_URL; ?>/contact.php">Contact the Club</a>
            <a class="sponsors-button sponsors-button-ghost" href="<?= BASE_URL; ?>/tournaments.php">View Competitions</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

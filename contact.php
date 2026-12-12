<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/site-data.php';
$contactPdo=erv_try_database();
$contactGround=$contactPdo?erv_setting($contactPdo,'home_ground','Club Home Ground'):'Club Home Ground';
$contactAddress=$contactPdo?erv_setting($contactPdo,'club_address','Venue address to be configured'):'Venue address to be configured';
$contactPhone=$contactPdo?erv_setting($contactPdo,'public_phone',''):'';
$contactEmail=$contactPdo?erv_setting($contactPdo,'public_email',''):'';
$contactMap='https://www.google.com/maps/search/?api=1&query='.rawurlencode($contactGround.', '.$contactAddress);
$contactNotice = $_SESSION['contact_notice'] ?? null; unset($_SESSION['contact_notice']);

$pageTitle = 'Contact';
$pageStyles = ['contact.css'];

$enquiryRoutes = [
    [
        'code' => 'MEM',
        'eyebrow' => 'Membership',
        'title' => 'Join East Rand Veteran',
        'description' => 'Questions about active-player membership, non-playing membership and the registration process.',
        'link' => BASE_URL . '/join.php',
        'linkLabel' => 'Membership details'
    ],
    [
        'code' => 'FIX',
        'eyebrow' => 'Football Operations',
        'title' => 'Fixtures & Friendlies',
        'description' => 'For clubs arranging friendly matches, confirming venues or discussing upcoming fixtures.',
        'link' => '#contact-form',
        'linkLabel' => 'Start a fixture enquiry'
    ],
    [
        'code' => 'SPN',
        'eyebrow' => 'Commercial',
        'title' => 'Sponsors & Partners',
        'description' => 'Partnership, activation and sponsorship enquiries from businesses and community organisations.',
        'link' => BASE_URL . '/sponsors.php',
        'linkLabel' => 'Partnership opportunities'
    ],
    [
        'code' => 'HQ',
        'eyebrow' => 'Club Base',
        'title' => $contactGround,
        'description' => 'The club is based at ' . $contactGround . ', ' . $contactAddress . '.',
        'link' => $contactMap,
        'linkLabel' => 'Open location',
        'external' => true
    ]
];

$contactReasons = [
    'membership' => 'Membership',
    'fixture' => 'Arrange a Fixture',
    'tournament' => 'Tournament Enquiry',
    'sponsorship' => 'Sponsorship & Partnership',
    'media' => 'Media & Photography',
    'community' => 'Community / Club Activity',
    'general' => 'General Enquiry'
];

$faqs = [
    [
        'question' => 'How do I join East Rand Veteran?',
        'answer' => 'Use the Join the Club page to register your interest as an active player or non-playing member. The club can then review the application and complete the membership process.'
    ],
    [
        'question' => 'Can another football club arrange a friendly?',
        'answer' => 'Yes. Choose “Arrange a Fixture” in the enquiry form and include your club name, preferred date, age or squad category, venue preference and a contact person.'
    ],
    [
        'question' => 'Can a business sponsor the club?',
        'answer' => 'Yes. East Rand Veteran has principal, club and community partnership opportunities, as well as support options around kits, transport, tournaments, match days and digital media.'
    ],
    [
        'question' => 'Where is East Rand Veteran based?',
        'answer' => 'The club base and venue address are configured by club administrators. Confirm fixture and training times before travelling.'
    ],
    [
        'question' => 'Where can I confirm upcoming matches?',
        'answer' => 'Use the Fixtures page for the latest published match schedule and the Tournaments page for competition-specific information.'
    ]
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="contact-hero">
    <div class="contact-hero-shade"></div>
    <div class="contact-shell contact-hero-inner">
        <div class="contact-hero-copy">
            <span class="contact-kicker">Club Enquiries · Primrose, Gauteng</span>
            <h1 class="site-hero-title">Contact the <span class="site-hero-accent">Club.</span></h1>
            <p>
                Membership, fixtures, tournaments, partnerships and general club enquiries —
                routed through one clear point of contact.
            </p>
            <div class="contact-hero-actions">
                <a class="contact-button contact-button-primary" href="#contact-form">Start an Enquiry</a>
                <a class="contact-button contact-button-ghost" href="<?= BASE_URL; ?>/join.php">Join the Club</a>
            </div>
        </div>

        <div class="contact-hero-panel" aria-label="East Rand Veteran club base">
            <span class="contact-panel-label">Club Base</span>
            <strong><?= htmlspecialchars($contactGround); ?></strong>
            <p><?= nl2br(htmlspecialchars(str_replace(', ', "\n", $contactAddress))); ?></p>
            <a
                href="<?= htmlspecialchars($contactMap); ?>"
                target="_blank"
                rel="noopener noreferrer"
            >
                Get Directions <span aria-hidden="true">↗</span>
            </a>
        </div>
    </div>
</section>

<section class="contact-routing-section">
    <div class="contact-shell">
        <div class="contact-section-heading contact-section-heading-split">
            <div>
                <span class="contact-kicker contact-kicker-dark">Choose the Right Route</span>
                <h2>How can we help?</h2>
            </div>
            <p>
                Start with the enquiry type that best matches what you need. This helps the club
                direct each request to the right person or team.
            </p>
        </div>

        <div class="contact-route-grid">
            <?php foreach ($enquiryRoutes as $route): ?>
                <article class="contact-route-card">
                    <div class="contact-route-topline">
                        <span class="contact-route-code"><?= htmlspecialchars($route['code']); ?></span>
                        <span class="contact-route-eyebrow"><?= htmlspecialchars($route['eyebrow']); ?></span>
                    </div>
                    <h3><?= htmlspecialchars($route['title']); ?></h3>
                    <p><?= htmlspecialchars($route['description']); ?></p>
                    <a
                        href="<?= htmlspecialchars($route['link']); ?>"
                        <?php if (!empty($route['external'])): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>
                    >
                        <?= htmlspecialchars($route['linkLabel']); ?> <span aria-hidden="true">→</span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="contact-main" id="contact-form">
    <div class="contact-shell contact-main-grid">
        <div class="contact-form-card">
            <div class="contact-form-heading">
                <span class="contact-kicker contact-kicker-dark">Send an Enquiry</span>
                <h2>Tell us what you need.</h2>
                <p>
                    Complete the details below. Your enquiry is stored securely in the club administration portal so it can be reviewed and followed up.
                </p>
            </div>

            <form id="clubContactForm" class="contact-form" method="post" action="<?= BASE_URL; ?>/contact-submit.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                <?php if ($contactNotice): ?><div class="contact-form-status contact-form-status-info"><strong><?= htmlspecialchars($contactNotice); ?></strong></div><?php endif; ?>
                <div class="contact-form-grid">
                    <div class="contact-field">
                        <label for="contactName">Full Name</label>
                        <input id="contactName" name="name" type="text" autocomplete="name" placeholder="Your full name" required>
                    </div>

                    <div class="contact-field">
                        <label for="contactPhone">Phone Number</label>
                        <input id="contactPhone" name="phone" type="tel" autocomplete="tel" placeholder="e.g. +27 82 000 0000" required>
                    </div>

                    <div class="contact-field">
                        <label for="contactEmail">Email Address</label>
                        <input id="contactEmail" name="email" type="email" autocomplete="email" placeholder="you@example.com" required>
                    </div>

                    <div class="contact-field">
                        <label for="contactSubject">Enquiry Type</label>
                        <select id="contactSubject" name="subject" required>
                            <option value="">Select an enquiry type</option>
                            <?php foreach ($contactReasons as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value); ?>"><?= htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="contact-field contact-field-full">
                        <label for="contactMessage">Message</label>
                        <textarea
                            id="contactMessage"
                            name="message"
                            rows="7"
                            maxlength="1500"
                            placeholder="Include the key details the club will need to respond to your enquiry."
                            required
                        ></textarea>
                        <span class="contact-field-note"><span id="contactCharacterCount">0</span>/1500 characters</span>
                    </div>

                    <div class="contact-field-full contact-consent">
                        <label>
                            <input type="checkbox" name="consent" required>
                            <span>I consent to East Rand Veteran using these details to respond to this enquiry.</span>
                        </label>
                    </div>
                </div>

                <div class="contact-form-actions">
                    <button class="contact-button contact-button-primary" type="submit">Send Enquiry</button>
                    <span class="contact-form-security">No payment or sensitive identity information is requested here.</span>
                </div>

                <div class="contact-form-status" id="contactFormStatus" role="status" hidden></div>
            </form>
        </div>

        <aside class="contact-visit-card" id="club-location">
            <div class="contact-visit-image" aria-hidden="true">
                <div class="contact-map-marker"><span></span></div>
                <div class="contact-visit-image-label">
                    <small>Home Base</small>
                    <strong><?= htmlspecialchars($contactGround); ?></strong>
                </div>
            </div>

            <div class="contact-visit-content">
                <span class="contact-kicker">Visit the Club</span>
                <h2><?= htmlspecialchars($contactGround); ?></h2>
                <p class="contact-address"><?= nl2br(htmlspecialchars(str_replace(', ', "\n", $contactAddress))); ?></p>
                <p class="contact-visit-note">
                    Training, fixture and event times can change. Check the published fixture or
                    tournament information before travelling to the stadium.
                </p>
                <div class="contact-visit-links">
                    <a
                        href="<?= htmlspecialchars($contactMap); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >Directions <span aria-hidden="true">↗</span></a>
                    <a href="<?= BASE_URL; ?>/fixtures.php">View Fixtures <span aria-hidden="true">→</span></a>
                </div>
            </div>

            <div class="contact-visit-footnote">
                <strong>Official phone & email</strong>
                <span><?= $contactPhone ? htmlspecialchars($contactPhone) : 'Phone not published'; ?><?= ($contactPhone && $contactEmail) ? ' · ' : ''; ?><?= $contactEmail ? htmlspecialchars($contactEmail) : ''; ?></span>
            </div>
        </aside>
    </div>
</section>

<section class="contact-support-section">
    <div class="contact-shell">
        <div class="contact-support-grid">
            <article class="contact-support-feature">
                <span class="contact-kicker">For Players & Members</span>
                <h2>Ready to become part of East Rand Veteran?</h2>
                <p>
                    Start with the membership application instead of a general enquiry. It gives
                    the club the information needed to review your registration properly.
                </p>
                <a class="contact-text-link" href="<?= BASE_URL; ?>/join.php">Start Membership <span aria-hidden="true">→</span></a>
            </article>

            <article class="contact-support-card">
                <span>01</span>
                <h3>Match Enquiries</h3>
                <p>Friendly match proposals, opponent coordination, fixture confirmation and venue questions.</p>
                <a href="#contact-form" data-contact-reason="fixture">Arrange a Fixture</a>
            </article>

            <article class="contact-support-card">
                <span>02</span>
                <h3>Tournament Enquiries</h3>
                <p>External tournament invitations, indoor competitions and club competition coordination.</p>
                <a href="#contact-form" data-contact-reason="tournament">Tournament Enquiry</a>
            </article>

            <article class="contact-support-card">
                <span>03</span>
                <h3>Commercial Enquiries</h3>
                <p>Sponsorship packages, local partnerships, match-day support and community activations.</p>
                <a href="<?= BASE_URL; ?>/sponsors.php">View Sponsorship</a>
            </article>
        </div>
    </div>
</section>

<section class="contact-faq-section">
    <div class="contact-shell contact-faq-grid">
        <div class="contact-faq-intro">
            <span class="contact-kicker contact-kicker-dark">Before You Contact Us</span>
            <h2>Frequently asked questions.</h2>
            <p>
                Quick answers to common membership, fixture, sponsorship and venue questions.
            </p>
            <a class="contact-text-link contact-text-link-dark" href="<?= BASE_URL; ?>/about.php">About the Club <span aria-hidden="true">→</span></a>
        </div>

        <div class="contact-faq-list">
            <?php foreach ($faqs as $index => $faq): ?>
                <article class="contact-faq-item<?= $index === 0 ? ' active' : ''; ?>">
                    <button
                        class="contact-faq-question"
                        type="button"
                        aria-expanded="<?= $index === 0 ? 'true' : 'false'; ?>"
                    >
                        <span><?= htmlspecialchars($faq['question']); ?></span>
                        <strong aria-hidden="true"><?= $index === 0 ? '−' : '+'; ?></strong>
                    </button>
                    <div class="contact-faq-answer">
                        <p><?= htmlspecialchars($faq['answer']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="contact-final-cta">
    <div class="contact-final-cta-shade"></div>
    <div class="contact-shell contact-final-cta-inner">
        <div>
            <span class="contact-kicker brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> FC</span>
            <h2>Football. Friendship. Community.</h2>
        </div>
        <div class="contact-final-cta-actions">
            <a class="contact-button contact-button-primary" href="<?= BASE_URL; ?>/join.php">Join the Club</a>
            <a class="contact-button contact-button-ghost" href="<?= BASE_URL; ?>/fixtures.php">Next Fixtures</a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('clubContactForm');
    const subject = document.getElementById('contactSubject');
    const message = document.getElementById('contactMessage');
    const characterCount = document.getElementById('contactCharacterCount');
    const status = document.getElementById('contactFormStatus');

    document.querySelectorAll('[data-contact-reason]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (subject) {
                subject.value = link.getAttribute('data-contact-reason') || '';
            }
        });
    });

    if (message && characterCount) {
        const updateCount = function () {
            characterCount.textContent = String(message.value.length);
        };
        message.addEventListener('input', updateCount);
        updateCount();
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    }

    document.querySelectorAll('.contact-faq-question').forEach(function (button) {
        button.addEventListener('click', function () {
            const item = button.closest('.contact-faq-item');
            const isOpen = item && item.classList.contains('active');

            document.querySelectorAll('.contact-faq-item').forEach(function (faqItem) {
                faqItem.classList.remove('active');
                const faqButton = faqItem.querySelector('.contact-faq-question');
                const symbol = faqItem.querySelector('.contact-faq-question strong');
                if (faqButton) faqButton.setAttribute('aria-expanded', 'false');
                if (symbol) symbol.textContent = '+';
            });

            if (item && !isOpen) {
                item.classList.add('active');
                button.setAttribute('aria-expanded', 'true');
                const symbol = button.querySelector('strong');
                if (symbol) symbol.textContent = '−';
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

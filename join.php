<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/csrf.php';

$joinSuccess = isset($_SESSION['join_success']) ? (string) $_SESSION['join_success'] : null;
$joinError = isset($_SESSION['join_error']) ? (string) $_SESSION['join_error'] : null;
$old = isset($_SESSION['join_old']) && is_array($_SESSION['join_old']) ? $_SESSION['join_old'] : [];
unset($_SESSION['join_success'], $_SESSION['join_error'], $_SESSION['join_old']);

$value = static fn(string $key, string $default = ''): string => htmlspecialchars((string)($old[$key] ?? $default));
$selectedMembership = (string)($old['membership_type'] ?? 'active_player');
if (!in_array($selectedMembership, ['active_player', 'non_playing_member'], true)) {
    $selectedMembership = 'active_player';
}
$selectedCategory = (string)($old['player_category'] ?? '');
if (!in_array($selectedCategory, ['youth', 'veteran'], true)) {
    $selectedCategory = '';
}
$selectedJersey = (string)($old['jersey_number'] ?? '');
$selectedSecondaryPosition = (string)($old['secondary_position'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f2f5f8">
    <meta name="description" content="Apply to join East Rand Veteran Football Club as an Active Player or Club Member.">
    <title>Join the Club | <?= htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/auth-v52.css')); ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/auth-responsive.css')); ?>">
</head>
<body class="auth-body">
<main class="auth-shell auth-shell--wide">
    <a class="auth-back" href="<?= BASE_URL; ?>/index.php">← Back to club website</a>

    <section class="auth-card auth-card--wide" aria-labelledby="joinTitle">
        <div class="auth-card-inner">
            <div class="auth-brand">
                <div class="auth-brand-logo">
                    <img src="<?= htmlspecialchars(erv_asset('images/logo.png')); ?>" alt="East Rand Veteran Football Club crest">
                </div>
                <span class="auth-brand-name"><span class="auth-brand-east">East Rand</span> <span class="auth-brand-veteran">Veteran</span> FC</span>
            </div>

            <header class="auth-heading">
                <h1 id="joinTitle">Join East Rand Veteran</h1>
                <p>Choose how you want to be part of the club, then complete your membership application.</p>
            </header>

            <div class="signup-progress" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

            <?php if ($joinSuccess): ?>
                <div class="auth-alert auth-alert--success" role="status">
                    <strong>Application received</strong>
                    <span><?= htmlspecialchars($joinSuccess); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($joinError): ?>
                <div class="auth-alert auth-alert--error" role="alert">
                    <strong>Application not submitted</strong>
                    <span><?= htmlspecialchars($joinError); ?></span>
                </div>
            <?php endif; ?>

            <div class="signup-intro">
                <strong>How membership works</strong>
                <p>Choose Active Player or Club Member, create your portal password, and submit your application. Your account stays locked while administration reviews the membership. Once approved, you can sign in immediately with the email and password you chose.</p>
            </div>

            <div class="membership-choice" role="radiogroup" aria-label="Membership type">
                <button class="membership-option<?= $selectedMembership === 'active_player' ? ' is-selected' : ''; ?>" type="button" data-membership="active_player" role="radio" aria-checked="<?= $selectedMembership === 'active_player' ? 'true' : 'false'; ?>">
                    <span class="membership-radio" aria-hidden="true"></span>
                    <small>Playing membership</small>
                    <strong>Active Player</strong>
                    <span>For players who want to train, compete and represent East Rand Veteran.</span>
                </button>
                <button class="membership-option<?= $selectedMembership === 'non_playing_member' ? ' is-selected' : ''; ?>" type="button" data-membership="non_playing_member" role="radio" aria-checked="<?= $selectedMembership === 'non_playing_member' ? 'true' : 'false'; ?>">
                    <span class="membership-radio" aria-hidden="true"></span>
                    <small>Club membership</small>
                    <strong>Club Member</strong>
                    <span>For members supporting club activities, events and the wider community.</span>
                </button>
            </div>

            <form class="auth-form" id="membershipApplicationForm" action="<?= BASE_URL; ?>/auth/register-process.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" id="membershipType" name="membership_type" value="<?= htmlspecialchars($selectedMembership); ?>">

                <section class="auth-form-section">
                    <div class="auth-section-heading">
                        <span class="auth-section-number">01</span>
                        <div><h2>Personal details</h2><p>Tell us who you are.</p></div>
                    </div>
                    <div class="auth-grid">
                        <div class="auth-field">
                            <label for="firstName">First name <span class="required">*</span></label>
                            <input class="auth-input" id="firstName" name="first_name" type="text" autocomplete="given-name" value="<?= $value('first_name'); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="lastName">Last name <span class="required">*</span></label>
                            <input class="auth-input" id="lastName" name="last_name" type="text" autocomplete="family-name" value="<?= $value('last_name'); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="dateOfBirth">Date of birth <span class="required">*</span></label>
                            <input class="auth-input" id="dateOfBirth" name="date_of_birth" type="date" value="<?= $value('date_of_birth'); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="residentialArea">Residential area <span class="required">*</span></label>
                            <input class="auth-input" id="residentialArea" name="residential_area" type="text" autocomplete="address-level2" value="<?= $value('residential_area'); ?>" placeholder="e.g. Primrose" required>
                        </div>
                    </div>
                </section>

                <section class="auth-form-section">
                    <div class="auth-section-heading">
                        <span class="auth-section-number">02</span>
                        <div><h2>Contact details</h2><p>How the club can contact you about your application.</p></div>
                    </div>
                    <div class="auth-grid">
                        <div class="auth-field">
                            <label for="phone">Mobile number <span class="required">*</span></label>
                            <input class="auth-input" id="phone" name="phone" type="tel" autocomplete="tel" value="<?= $value('phone'); ?>" placeholder="Enter your phone number" required>
                        </div>
                        <div class="auth-field">
                            <label for="email">Email address <span class="required">*</span></label>
                            <input class="auth-input" id="email" name="email" type="email" autocomplete="email" value="<?= $value('email'); ?>" placeholder="name@example.com" required>
                        </div>
                        <div class="auth-field auth-field--full">
                            <label for="preferredContact">Preferred contact method <span class="required">*</span></label>
                            <select class="auth-select" id="preferredContact" name="preferred_contact" required>
                                <option value="">Select contact method</option>
                                <option value="phone" <?= ($old['preferred_contact'] ?? '') === 'phone' ? 'selected' : ''; ?>>Phone call</option>
                                <option value="whatsapp" <?= ($old['preferred_contact'] ?? '') === 'whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                                <option value="email" <?= ($old['preferred_contact'] ?? '') === 'email' ? 'selected' : ''; ?>>Email</option>
                            </select>
                        </div>
                    </div>
                </section>

                <section class="auth-form-section player-fields" id="playerFields" <?= $selectedMembership === 'active_player' ? '' : 'hidden'; ?>>
                    <div class="auth-section-heading">
                        <span class="auth-section-number">03</span>
                        <div><h2>Player profile</h2><p>Choose your player category, jersey number and playing position.</p></div>
                    </div>
                    <div class="auth-field auth-field--full">
                        <span>Player category <span class="required">*</span></span>
                        <div class="player-category-choice" role="radiogroup" aria-label="Player category">
                            <label class="player-category-option">
                                <input type="radio" name="player_category" value="youth" data-player-required <?= $selectedCategory === 'youth' ? 'checked' : ''; ?>>
                                <span><small>Player category</small><strong>Youth</strong><em>Register to play in the Youth team.</em></span>
                            </label>
                            <label class="player-category-option">
                                <input type="radio" name="player_category" value="veteran" data-player-required <?= $selectedCategory === 'veteran' ? 'checked' : ''; ?>>
                                <span><small>Player category</small><strong>Veteran</strong><em>Register to play in the Veteran team.</em></span>
                            </label>
                        </div>
                    </div>
                    <div class="auth-grid">
                        <div class="auth-field">
                            <label for="jerseyNumber">Selected jersey number <span class="required">*</span></label>
                            <input class="auth-input" id="jerseyNumber" name="jersey_number" type="number" min="1" max="99" inputmode="numeric" value="<?= htmlspecialchars($selectedJersey); ?>" placeholder="e.g. 10" data-player-required>
                            <small class="auth-field-help">Choose a number from 1–99. The number must be available in your selected Youth or Veteran category.</small>
                        </div>
                        <div class="auth-field">
                            <label for="preferredPosition">Primary playing position <span class="required">*</span></label>
                            <select class="auth-select" id="preferredPosition" name="preferred_position" data-player-required>
                                <option value="">Select position</option>
                                <?php
                                $positions = [
                                    'GK' => 'Goalkeeper', 'CB' => 'Centre Back', 'LB' => 'Left Back', 'RB' => 'Right Back',
                                    'LWB' => 'Left Wing Back', 'RWB' => 'Right Wing Back', 'CDM' => 'Defensive Midfielder',
                                    'CM' => 'Central Midfielder', 'CAM' => 'Attacking Midfielder', 'LM' => 'Left Midfielder',
                                    'RM' => 'Right Midfielder', 'LW' => 'Left Wing', 'RW' => 'Right Wing', 'CF' => 'Centre Forward',
                                    'ST' => 'Striker'
                                ];
                                foreach ($positions as $key => $label): ?>
                                    <option value="<?= htmlspecialchars($key); ?>" <?= ($old['preferred_position'] ?? '') === $key ? 'selected' : ''; ?>><?= htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="auth-field">
                            <label for="secondaryPosition">Secondary position</label>
                            <select class="auth-select" id="secondaryPosition" name="secondary_position">
                                <option value="">No secondary position</option>
                                <?php foreach ($positions as $key => $label): ?>
                                    <option value="<?= htmlspecialchars($key); ?>" <?= $selectedSecondaryPosition === $key ? 'selected' : ''; ?>><?= htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="auth-field">
                            <label for="playingExperience">Playing experience <span class="required">*</span></label>
                            <select class="auth-select" id="playingExperience" name="playing_experience" data-player-required>
                                <option value="">Select experience</option>
                                <option value="recreational" <?= ($old['playing_experience'] ?? '') === 'recreational' ? 'selected' : ''; ?>>Recreational football</option>
                                <option value="club" <?= ($old['playing_experience'] ?? '') === 'club' ? 'selected' : ''; ?>>Club football</option>
                                <option value="competitive" <?= ($old['playing_experience'] ?? '') === 'competitive' ? 'selected' : ''; ?>>Competitive football</option>
                                <option value="former_professional" <?= ($old['playing_experience'] ?? '') === 'former_professional' ? 'selected' : ''; ?>>Former professional</option>
                            </select>
                        </div>
                        <div class="auth-field auth-field--full">
                            <label for="playerAvailability">Current availability <span class="required">*</span></label>
                            <select class="auth-select" id="playerAvailability" name="player_availability" data-player-required>
                                <option value="">Select availability</option>
                                <option value="most_sessions" <?= ($old['player_availability'] ?? '') === 'most_sessions' ? 'selected' : ''; ?>>Available for most training and matches</option>
                                <option value="weekends" <?= ($old['player_availability'] ?? '') === 'weekends' ? 'selected' : ''; ?>>Mainly weekends</option>
                                <option value="limited" <?= ($old['player_availability'] ?? '') === 'limited' ? 'selected' : ''; ?>>Limited / rotating availability</option>
                            </select>
                        </div>
                        <div class="auth-field auth-field--full">
                            <label for="footballBackground">Previous club or football background</label>
                            <textarea class="auth-textarea" id="footballBackground" name="football_background" placeholder="Briefly tell us about your football background."><?= $value('football_background'); ?></textarea>
                        </div>
                    </div>
                    <div class="signup-note"><strong>Your football identity follows your registration:</strong> If approved, your Youth/Veteran category, selected jersey number and playing positions are saved to your player account automatically. Coaches can view these details but do not choose them for you.</div>
                </section>

                <section class="auth-form-section member-fields" id="memberFields" <?= $selectedMembership === 'non_playing_member' ? '' : 'hidden'; ?>>
                    <div class="auth-section-heading">
                        <span class="auth-section-number">03</span>
                        <div><h2>Club contribution</h2><p>Tell us how you would like to contribute.</p></div>
                    </div>
                    <div class="auth-grid">
                        <div class="auth-field auth-field--full">
                            <label for="memberInterest">Area of interest <span class="required">*</span></label>
                            <select class="auth-select" id="memberInterest" name="member_interest" data-member-required>
                                <option value="">Select an area</option>
                                <option value="administration" <?= ($old['member_interest'] ?? '') === 'administration' ? 'selected' : ''; ?>>Club administration</option>
                                <option value="events" <?= ($old['member_interest'] ?? '') === 'events' ? 'selected' : ''; ?>>Events and tournaments</option>
                                <option value="media" <?= ($old['member_interest'] ?? '') === 'media' ? 'selected' : ''; ?>>Media and photography</option>
                                <option value="equipment" <?= ($old['member_interest'] ?? '') === 'equipment' ? 'selected' : ''; ?>>Equipment and match-day support</option>
                                <option value="community" <?= ($old['member_interest'] ?? '') === 'community' ? 'selected' : ''; ?>>Community activities</option>
                                <option value="general" <?= ($old['member_interest'] ?? '') === 'general' ? 'selected' : ''; ?>>General membership</option>
                            </select>
                        </div>
                        <div class="auth-field auth-field--full">
                            <label for="memberSkills">Skills or experience</label>
                            <textarea class="auth-textarea" id="memberSkills" name="member_skills" placeholder="Tell us about any skills or support you can contribute."><?= $value('member_skills'); ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="auth-form-section">
                    <div class="auth-section-heading">
                        <span class="auth-section-number">04</span>
                        <div><h2>Create your portal password</h2><p>This is the password you will use after your membership is approved.</p></div>
                    </div>
                    <div class="auth-grid">
                        <div class="auth-field">
                            <label for="joinPassword">Password <span class="required">*</span></label>
                            <div class="auth-input-wrap">
                                <input class="auth-input" id="joinPassword" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                                <button class="auth-password-toggle" type="button" data-password-toggle="joinPassword" aria-label="Show password">Show</button>
                            </div>
                            <small class="auth-field-help">At least 12 characters, including a letter and a number.</small>
                        </div>
                        <div class="auth-field">
                            <label for="joinPasswordConfirm">Confirm password <span class="required">*</span></label>
                            <div class="auth-input-wrap">
                                <input class="auth-input" id="joinPasswordConfirm" name="password_confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                                <button class="auth-password-toggle" type="button" data-password-toggle="joinPasswordConfirm" aria-label="Show password confirmation">Show</button>
                            </div>
                        </div>
                    </div>
                    <div class="signup-note"><strong>How access works:</strong> Your password is stored securely as a one-way hash. You cannot sign in until club administration approves your membership application.</div>
                </section>

                <section class="auth-form-section">
                    <div class="auth-section-heading">
                        <span class="auth-section-number">05</span>
                        <div><h2>Emergency contact</h2><p>A contact person for club activities after approval.</p></div>
                    </div>
                    <div class="auth-grid">
                        <div class="auth-field">
                            <label for="emergencyName">Contact name <span class="required">*</span></label>
                            <input class="auth-input" id="emergencyName" name="emergency_name" type="text" value="<?= $value('emergency_name'); ?>" required>
                        </div>
                        <div class="auth-field">
                            <label for="emergencyRelationship">Relationship <span class="required">*</span></label>
                            <input class="auth-input" id="emergencyRelationship" name="emergency_relationship" type="text" value="<?= $value('emergency_relationship'); ?>" required>
                        </div>
                        <div class="auth-field auth-field--full">
                            <label for="emergencyPhone">Contact number <span class="required">*</span></label>
                            <input class="auth-input" id="emergencyPhone" name="emergency_phone" type="tel" value="<?= $value('emergency_phone'); ?>" required>
                        </div>
                    </div>
                </section>

                <section class="auth-form-section">
                    <div class="auth-section-heading">
                        <span class="auth-section-number">06</span>
                        <div><h2>Confirm your application</h2><p>Please confirm the membership terms before submitting.</p></div>
                    </div>
                    <div class="auth-check-stack">
                        <label class="auth-check"><input type="checkbox" required><span>I confirm that the information provided in this application is accurate.</span></label>
                        <label class="auth-check"><input type="checkbox" required><span>I understand that submitting an application does not automatically confirm membership or match selection.</span></label>
                        <label class="auth-check"><input type="checkbox" required><span>I consent to East Rand Veteran contacting me about this membership application.</span></label>
                    </div>
                </section>

                <button class="auth-submit" type="submit">Create account &amp; submit application</button>
                <p class="signup-footer-note">Your account remains pending until club administration approves your membership. After approval, sign in directly with your email and password.</p>
            </form>

            <div class="auth-divider">Already have an approved account?</div>
            <div class="auth-secondary">
                <a class="auth-secondary-link" href="<?= BASE_URL; ?>/login.php">Sign in to the Club Portal</a>
            </div>
        </div>
    </section>
</main>

<script>
(() => {
    const buttons = [...document.querySelectorAll('[data-membership]')];
    const hidden = document.getElementById('membershipType');
    const player = document.getElementById('playerFields');
    const member = document.getElementById('memberFields');

    function apply(type) {
        hidden.value = type;
        buttons.forEach(button => {
            const selected = button.dataset.membership === type;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-checked', selected ? 'true' : 'false');
        });
        const isPlayer = type === 'active_player';
        player.hidden = !isPlayer;
        member.hidden = isPlayer;
        player.querySelectorAll('[data-player-required]').forEach(field => field.required = isPlayer);
        member.querySelectorAll('[data-member-required]').forEach(field => field.required = !isPlayer);
    }

    buttons.forEach(button => button.addEventListener('click', () => apply(button.dataset.membership)));
    apply(hidden.value || 'active_player');

    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Hide' : 'Show';
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        });
    });
})();
</script>
</body>
</html>

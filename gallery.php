<?php
$pageTitle = 'Club Media';
$pageStyles = ['gallery.css'];
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo=erv_try_database();
$mediaItems=[];
if($pdo){foreach(erv_public_media($pdo,60) as $m){
    $path=(string)$m['file_path'];$src=preg_match('#^https?://#i',$path)?$path:BASE_URL.'/'.ltrim($path,'/');
    $mediaItems[]=['image'=>$src,'category'=>$m['category'],'category_label'=>match($m['category']){'matches'=>'Match Day','training'=>'Training','tournaments'=>'Tournament','community'=>'Club Life',default=>'Media'},'title'=>$m['title'],'date'=>$m['media_date']?date('d F Y',strtotime($m['media_date'])):'Club Media','description'=>$m['caption']?:'Published club media.'];
}}
$collectionMeta=[
'matches'=>['number'=>'01','title'=>'Match Days','copy'=>'Official fixtures, preparation and matchday moments.'],
'training'=>['number'=>'02','title'=>'Training','copy'=>'Technical work, fitness and squad preparation.'],
'tournaments'=>['number'=>'03','title'=>'Tournaments','copy'=>'Internal, external and indoor competition moments.'],
'community'=>['number'=>'04','title'=>'Club Life','copy'=>'Members, community and moments beyond the final whistle.']];
$collections=[];foreach($collectionMeta as $key=>$meta){$meta['category']=$key;$meta['count']=count(array_filter($mediaItems,static fn(array $m):bool=>$m['category']===$key));$collections[]=$meta;}
require_once __DIR__ . '/includes/header.php';
?>

<section class="media-hero">
    <div class="media-hero__shade"></div>
    <div class="media-shell media-hero__inner">
        <span class="media-eyebrow media-eyebrow--light brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> FC</span>
        <h1 class="site-hero-title">Club <span class="site-hero-accent">Media</span></h1>
        <p>Matchday emotion, training work, tournament journeys and the people behind the badge — collected in one professional club archive.</p>

        <div class="media-hero__meta" aria-label="Media archive summary">
            <div><strong>04</strong><span>Media collections</span></div>
            <div><strong><?= count($mediaItems); ?></strong><span>Published moments</span></div>
            <div><strong><?= htmlspecialchars($siteSeason); ?></strong><span>Current archive</span></div>
        </div>
    </div>
</section>

<section class="media-feature">
    <div class="media-shell">
        <article class="feature-story">
            <div class="feature-story__image">
                <img src="<?= BASE_URL; ?>/assets/images/youth-team.png" alt="East Rand Veteran Youth Team on the football field">
                <div class="feature-story__stamp">
                    <span>Featured</span>
                    <strong>Club Story</strong>
                </div>
            </div>

            <div class="feature-story__copy">
                <span class="media-eyebrow">Inside East Rand Veteran</span>
                <h2>More Than Ninety Minutes</h2>
                <p class="feature-story__lead">The club story is built before, during and after every match.</p>
                <p>Our media archive documents the preparation, competition, friendships and community that define East Rand Veteran Football Club. As new photography and video are added through the club administration system, this page becomes the public record of the season.</p>

                <div class="feature-story__facts">
                    <div><span>Home</span><strong>Club Home Ground</strong></div>
                    <div><span>Focus</span><strong>Football & community</strong></div>
                    <div><span>Archive</span><strong>Season by season</strong></div>
                </div>

                <a href="#mediaArchive" class="media-button media-button--dark">Explore the archive</a>
            </div>
        </article>
    </div>
</section>

<section class="media-collections" aria-labelledby="collectionHeading">
    <div class="media-shell">
        <div class="media-section-heading">
            <div>
                <span class="media-eyebrow">Browse by story</span>
                <h2 id="collectionHeading">Media Collections</h2>
            </div>
            <p>Use the collections to move quickly between football, preparation, competition and club-community moments.</p>
        </div>

        <div class="collection-grid">
            <?php foreach ($collections as $collection): ?>
                <button
                    class="collection-card"
                    type="button"
                    data-collection-filter="<?= htmlspecialchars($collection['category']); ?>"
                >
                    <span class="collection-card__number"><?= htmlspecialchars($collection['number']); ?></span>
                    <div>
                        <span class="collection-card__count"><?= (int)$collection['count']; ?> moments</span>
                        <h3><?= htmlspecialchars($collection['title']); ?></h3>
                        <p><?= htmlspecialchars($collection['copy']); ?></p>
                        <span class="collection-card__action">View collection <span aria-hidden="true">→</span></span>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="media-archive" id="mediaArchive" aria-labelledby="archiveHeading">
    <div class="media-shell">
        <div class="archive-toolbar">
            <div>
                <span class="media-eyebrow"><?= htmlspecialchars($siteSeason); ?> season</span>
                <h2 id="archiveHeading">Latest Club Moments</h2>
            </div>

            <div class="media-filters" role="group" aria-label="Filter club media">
                <button class="media-filter active" type="button" data-gallery-filter="all">All</button>
                <button class="media-filter" type="button" data-gallery-filter="matches">Matches</button>
                <button class="media-filter" type="button" data-gallery-filter="training">Training</button>
                <button class="media-filter" type="button" data-gallery-filter="tournaments">Tournaments</button>
                <button class="media-filter" type="button" data-gallery-filter="community">Club Life</button>
            </div>
        </div>

        <div class="media-grid" id="mediaGrid">
            <?php foreach ($mediaItems as $index => $item): ?>
                <article class="media-card" data-gallery-category="<?= htmlspecialchars($item['category']); ?>">
                    <button
                        class="media-card__image"
                        type="button"
                        data-lightbox-index="<?= (int)$index; ?>"
                        aria-label="Open <?= htmlspecialchars($item['title']); ?>"
                    >
                        <img src="<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['title']); ?>">
                        <span class="media-card__view" aria-hidden="true"><span>+</span> View</span>
                    </button>

                    <div class="media-card__body">
                        <div class="media-card__meta">
                            <span><?= htmlspecialchars($item['category_label']); ?></span>
                            <time><?= htmlspecialchars($item['date']); ?></time>
                        </div>
                        <h3><?= htmlspecialchars($item['title']); ?></h3>
                        <p><?= htmlspecialchars($item['description']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="media-empty" id="mediaEmptyState" hidden>
            <strong>No media in this collection yet.</strong>
            <span>New club moments will appear here when they are published.</span>
        </div>
    </div>
</section>

<section class="video-room" aria-labelledby="videoRoomHeading">
    <div class="media-shell">
        <div class="video-room__header">
            <div>
                <span class="media-eyebrow media-eyebrow--light">Video archive</span>
                <h2 id="videoRoomHeading">Club Video Room</h2>
            </div>
            <p>The video area is prepared for match clips, training sessions and coach-approved club footage once videos are uploaded.</p>
        </div>

        <div class="video-grid">
            <article class="video-card video-card--featured">
                <div class="video-card__poster">
                    <img src="<?= BASE_URL; ?>/assets/images/hero-stadium.png" alt="Football stadium">
                    <span class="video-status">Awaiting video</span>
                </div>
                <div class="video-card__body">
                    <span>Match Highlights</span>
                    <h3>Youth Team Matchday</h3>
                    <p>Reserved for edited match highlights and key moments from official fixtures.</p>
                </div>
            </article>

            <article class="video-card">
                <div class="video-card__poster">
                    <img src="<?= BASE_URL; ?>/assets/images/youth-team.png" alt="East Rand Veteran training and match preparation">
                    <span class="video-status">Awaiting video</span>
                </div>
                <div class="video-card__body">
                    <span>Training</span>
                    <h3>Inside Training</h3>
                    <p>Space for drills, tactical sessions and approved training footage.</p>
                </div>
            </article>

            <article class="video-card">
                <div class="video-card__poster">
                    <img src="<?= BASE_URL; ?>/assets/images/veteran-team.png" alt="East Rand Veteran veteran squad">
                    <span class="video-status">Awaiting video</span>
                </div>
                <div class="video-card__body">
                    <span>Club Stories</span>
                    <h3>People Behind the Badge</h3>
                    <p>Future player, coach and club-member stories can be published here.</p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="media-publishing">
    <div class="media-shell media-publishing__inner">
        <div>
            <span class="media-eyebrow">Built for growth</span>
            <h2>A Media Archive That Can Grow With the Club</h2>
            <p>The public gallery is now structured so the admin dashboard can later publish real albums, captions, categories and videos without another visual redesign.</p>
        </div>
        <div class="publishing-points" aria-label="Media publishing capabilities">
            <span>Match albums</span>
            <span>Training photos</span>
            <span>Tournament media</span>
            <span>Video library</span>
        </div>
    </div>
</section>

<section class="media-cta">
    <div class="media-shell media-cta__inner">
        <div>
            <span>East Rand Veteran FC</span>
            <h2>Be Part of the Next Club Story.</h2>
            <p>Join the club and take part in our football, tournaments, training sessions and East Rand community.</p>
        </div>
        <div class="media-cta__actions">
            <a href="<?= BASE_URL; ?>/join.php" class="media-button media-button--light">Join the club</a>
            <a href="<?= BASE_URL; ?>/contact.php" class="media-button media-button--outline">Contact us</a>
        </div>
    </div>
</section>

<div
    class="media-lightbox"
    id="mediaLightbox"
    role="dialog"
    aria-modal="true"
    aria-label="Club media viewer"
    hidden
>
    <button class="media-lightbox__close" type="button" data-lightbox-close aria-label="Close media viewer">×</button>
    <button class="media-lightbox__nav media-lightbox__nav--prev" type="button" data-lightbox-prev aria-label="Previous photograph">‹</button>

    <div class="media-lightbox__content">
        <img id="mediaLightboxImage" src="" alt="">
        <div class="media-lightbox__caption">
            <span id="mediaLightboxCategory"></span>
            <h3 id="mediaLightboxTitle"></h3>
            <p id="mediaLightboxDescription"></p>
            <time id="mediaLightboxDate"></time>
        </div>
    </div>

    <button class="media-lightbox__nav media-lightbox__nav--next" type="button" data-lightbox-next aria-label="Next photograph">›</button>
</div>

<script>
window.eastRandMediaItems = <?= json_encode(
    array_map(
        static function (array $item): array {
            return [
                'image' => $item['image'],
                'category' => $item['category_label'],
                'title' => $item['title'],
                'date' => $item['date'],
                'description' => $item['description'],
            ];
        },
        $mediaItems
    ),
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
); ?>;
</script>
<script src="<?= BASE_URL; ?>/assets/js/gallery.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

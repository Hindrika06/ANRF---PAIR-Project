<?php
$bodyClass = 'page-homepage-courses';
require_once 'config.php';
date_default_timezone_set('Asia/Kolkata');

// Default fallback slide (Original ANRF-PAIR Group Photo)
$defaultSlide = [
    [
        'src' => 'assets/img/1.jpg',
        'alt' => 'ANRF PAIR Group Photo',
        'caption' => ''
    ]
];

$sliderImages = $defaultSlide;
$nowStr = date('Y-m-d H:i:s');

try {
    $reqPrefix = isset($_GET['prefix']) ? strtolower(trim($_GET['prefix'])) : null;
    $validPrefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];

    if ($reqPrefix && in_array($reqPrefix, $validPrefixes, true)) {
        $stmt = $pdo->prepare("
            SELECT * FROM `homepage_banners`
            WHERE status = 'Active'
              AND LOWER(TRIM(COALESCE(institute_prefix, ''))) IN (:prefix, 'all', '')
              AND (start_datetime IS NULL OR start_datetime = '0000-00-00 00:00:00' OR start_datetime <= :now1)
              AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :now2)
            ORDER BY display_order ASC, start_datetime DESC, id DESC
        ");
        $stmt->execute([':prefix' => $reqPrefix, ':now1' => $nowStr, ':now2' => $nowStr]);
    } else {
        $stmt = $pdo->prepare("
            SELECT * FROM `homepage_banners`
            WHERE status = 'Active'
              AND (start_datetime IS NULL OR start_datetime = '0000-00-00 00:00:00' OR start_datetime <= :now1)
              AND (end_datetime IS NULL OR end_datetime = '0000-00-00 00:00:00' OR end_datetime >= :now2)
            ORDER BY display_order ASC, start_datetime DESC, id DESC
        ");
        $stmt->execute([':now1' => $nowStr, ':now2' => $nowStr]);
    }
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($banners)) {
        $activeSlides = [];
        foreach ($banners as $b) {
            $imgPath = trim((string)($b['image_path'] ?? ''));
            if ($imgPath === '') {
                continue;
            }
            $isRemote = preg_match('#^https?://#i', $imgPath) === 1;
            if (!$isRemote && !is_file(__DIR__ . '/' . ltrim($imgPath, '/'))) {
                continue;
            }
            $titleText = !empty($b['title']) ? $b['title'] : (!empty($b['caption']) ? $b['caption'] : 'ANRF PAIR Event Poster');
            $activeSlides[] = [
                'src' => $imgPath,
                'alt' => $titleText,
                'caption' => '',
                'is_poster' => true
            ];
        }
        $sliderImages = array_merge($defaultSlide, $activeSlides);
    }
} catch (PDOException $e) {
    $sliderImages = $defaultSlide;
}

foreach ($sliderImages as &$__sl) {
    $__sl['w'] = null;
    $__sl['h'] = null;
    $__src = trim((string)($__sl['src'] ?? ''));
    if ($__src !== '' && preg_match('#^https?://#i', $__src) !== 1) {
        $__abs = __DIR__ . '/' . ltrim($__src, '/');
        if (is_file($__abs)) {
            $__dim = @getimagesize($__abs);
            if (!empty($__dim[0]) && !empty($__dim[1])) {
                $__sl['w'] = (int)$__dim[0];
                $__sl['h'] = (int)$__dim[1];
            }
        }
    }
}
unset($__sl);
$firstSlideAspect = (!empty($sliderImages[0]['w']) && !empty($sliderImages[0]['h']))
    ? ($sliderImages[0]['w'] . ' / ' . $sliderImages[0]['h'])
    : '2 / 1';
?>

<?php include 'header.php'; ?>

<?php if (!empty($sliderImages)): ?>
<!-- MAIN HOME SLIDER (HORIZONTAL SLIDING CAROUSEL) -->
<section id="homepage-slider">
    <div class="main-slider">
        <div class="slider-track" id="slider-track" style="aspect-ratio: <?= htmlspecialchars($firstSlideAspect) ?>;">
            <?php foreach ($sliderImages as $idx => $slide): ?>
                <div class="slide <?= $idx === 0 ? 'active' : '' ?>">
                    <img class="slide-bg"
                         src="<?= htmlspecialchars($slide['src']) ?>"
                         alt=""
                         aria-hidden="true"
                         loading="eager"
                         decoding="async">
                    <img class="slide-fg"
                         src="<?= htmlspecialchars($slide['src']) ?>"
                         data-at2x="<?= htmlspecialchars($slide['src']) ?>"
                         alt="<?= htmlspecialchars($slide['alt']) ?>"
                         <?= (!empty($slide['w']) && !empty($slide['h'])) ? ('width="' . (int)$slide['w'] . '" height="' . (int)$slide['h'] . '"') : '' ?>
                         loading="eager"<?= $idx === 0 ? ' fetchpriority="high"' : '' ?>
                         decoding="async">

                    <?php if (!empty($slide['caption'])): ?>
                        <div class="slide-overlay">
                            <h2><?= htmlspecialchars($slide['caption']) ?></h2>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($sliderImages) > 1): ?>
            <!-- Slide Indicators/Dots -->
            <div class="slider-indicators">
                <?php foreach ($sliderImages as $idx => $slide): ?>
                    <span class="indicator <?= $idx === 0 ? 'active' : '' ?>" data-slide-to="<?= $idx ?>"></span>
                <?php endforeach; ?>
            </div>

            <button class="slider-btn prev" aria-label="Previous Slide">&#10094;</button>
            <button class="slider-btn next" aria-label="Next Slide">&#10095;</button>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php include 'whatsnew.php'; ?>

<?php include 'logoscroll.php'; ?>

<?php include 'about-1.php'; ?>

<?php include 'stats.php'; ?>

<!-- ======= END CALENDAR ======= -->

<?php include 'gallery-1.php'; ?>

<?php include 'footer.php'; ?>

<!-- HORIZONTAL SLIDER SCRIPT -->
<script>
    (function () {
        const sliderRoot = document.getElementById("homepage-slider");
        if (!sliderRoot) return;
        const sliderTrack = sliderRoot.querySelector("#slider-track");
        const slides = sliderRoot.querySelectorAll(".slide");
        const indicators = sliderRoot.querySelectorAll(".indicator");
        const next = sliderRoot.querySelector(".slider-btn.next");
        const prev = sliderRoot.querySelector(".slider-btn.prev");
        const sliderContainer = sliderRoot.querySelector(".main-slider");
        let index = 0;
        let autoplayTimer = null;
        const intervalTime = 5000; // 5 seconds

    function syncSliderHeight() {
        if (!sliderTrack || !slides || slides.length === 0) return;
        const activeSlide = slides[index] || slides[0];
        const fg = activeSlide.querySelector("img.slide-fg") || activeSlide.querySelector("img");
        const trackW = sliderTrack.clientWidth || (sliderContainer ? sliderContainer.clientWidth : window.innerWidth);
        if (!fg || !trackW) return;
        const nw = fg.naturalWidth || parseInt(fg.getAttribute("width") || "0", 10);
        const nh = fg.naturalHeight || parseInt(fg.getAttribute("height") || "0", 10);
        if (!nw || !nh) return;
        const capVh = window.matchMedia("(max-width: 768px)").matches ? 0.60 : 0.80;
        const maxCapPx = window.innerHeight * capVh;
        const finalH = Math.max(120, Math.min(trackW * (nh / nw), maxCapPx));
        sliderTrack.style.aspectRatio = "auto";
        sliderTrack.style.height = Math.round(finalH) + "px";
    }

    function showSlide(i) {
        if (!slides || slides.length === 0) return;
        index = (i + slides.length) % slides.length;

        if (sliderTrack) {
            sliderTrack.style.transform = `translateX(-${index * 100}%)`;
        }

        slides.forEach((slide, idx) => {
            if (idx === index) {
                slide.classList.add("active");
            } else {
                slide.classList.remove("active");
            }
        });

        indicators.forEach((ind, idx) => {
            if (idx === index) {
                ind.classList.add("active");
            } else {
                ind.classList.remove("active");
            }
        });

        syncSliderHeight();
    }

    function nextSlide() {
        if (slides.length <= 1) return;
        showSlide(index + 1);
    }

    function prevSlide() {
        if (slides.length <= 1) return;
        showSlide(index - 1);
    }

    function startAutoplay() {
        if (slides.length <= 1) return;
        if (autoplayTimer) clearInterval(autoplayTimer);
        autoplayTimer = setInterval(nextSlide, intervalTime);
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    if (next) {
        next.addEventListener("click", () => {
            nextSlide();
            startAutoplay(); // Reset timer on manual click
        });
    }
    if (prev) {
        prev.addEventListener("click", () => {
            prevSlide();
            startAutoplay(); // Reset timer on manual click
        });
    }

    if (indicators.length > 0) {
        indicators.forEach((indicator) => {
            indicator.addEventListener("click", (e) => {
                const slideTo = parseInt(e.target.getAttribute("data-slide-to"));
                showSlide(slideTo);
                startAutoplay(); // Reset timer on indicator click
            });
        });
    }

    // Touch / Swipe support
    let touchStartX = 0;
    let touchEndX = 0;
    if (sliderContainer) {
        sliderContainer.addEventListener("touchstart", (e) => {
            touchStartX = e.changedTouches[0].screenX;
            stopAutoplay();
        }, { passive: true });

        sliderContainer.addEventListener("touchend", (e) => {
            touchEndX = e.changedTouches[0].screenX;
            if (touchStartX - touchEndX > 50) {
                nextSlide();
            } else if (touchEndX - touchStartX > 50) {
                prevSlide();
            }
            startAutoplay();
        }, { passive: true });

        // Pause autoplay on hover to allow reading content
        if (slides.length > 1) {
            sliderContainer.addEventListener("mouseenter", stopAutoplay);
            sliderContainer.addEventListener("mouseleave", startAutoplay);
        }
    }

    // Callback triggered by preloader when loading is finished
    window.startSliderAutoplay = function() {
        if (slides.length > 1) {
            startAutoplay();
        }
    };

    // Fail-safe: ensure autoplay starts once preloader is absent or window finishes loading
    function ensureAutoplayStarted() {
        if (slides.length > 1 && !document.getElementById("preloader") && !autoplayTimer) {
            startAutoplay();
        }
    }

    slides.forEach((slide) => {
        const fg = slide.querySelector("img.slide-fg") || slide.querySelector("img");
        if (fg && !fg.complete) {
            fg.addEventListener("load", syncSliderHeight);
        }
    });

    syncSliderHeight();

    window.addEventListener("resize", syncSliderHeight);

    document.addEventListener("DOMContentLoaded", () => {
        syncSliderHeight();
        ensureAutoplayStarted();
    });

    window.addEventListener("load", () => {
        syncSliderHeight();
        ensureAutoplayStarted();
    });

    document.addEventListener("visibilitychange", () => {
        if (slides.length <= 1) return;
        if (document.hidden) {
            stopAutoplay();
        } else if (!document.getElementById("preloader")) {
            startAutoplay();
        }
    });
    })();
</script>
</body>
